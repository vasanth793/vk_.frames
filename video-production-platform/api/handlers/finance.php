<?php
declare(strict_types=1);

/**
 * Finance handlers: quotations, invoices, payments.
 * All totals are recalculated server-side; client-side numbers are never trusted.
 */

/* =====================================================================
   QUOTATIONS
   ===================================================================== */
function handle_quotations(string $method, array $body): void
{
    if (!Auth::can('quotations.manage')) {
        if ($method === 'GET') { portal_list('quotations'); return; }
        json_fail('Clients have read-only access to quotations.', 403);
    }
    $id = isset($_GET['id']) ? (int) $_GET['id'] : null;

    if ($method === 'GET') {
        crud_list([
            'perm' => 'quotations.manage',
            'select' => 'q.*, c.name AS client_name',
            'from' => 'quotations q JOIN clients c ON c.id = q.client_id',
            'alias' => 'q',
            'search' => ['q.quotation_no', 'c.name'],
            'filters' => ['q.status', 'q.client_id'],
            'sort' => ['q.created_at', 'q.issue_date', 'q.total'],
            'fields' => [],
        ], 'quotations');
        return;
    }

    if ($method === 'POST' && !empty($body['action'])) { quotation_action($body); return; }

    if ($method === 'POST') {
        $clientId = int_param($body, 'client_id');
        if (!$clientId) json_fail('Client is required.');
        $no = next_doc_number('quotation_counter', setting('quotation_prefix', 'QT-'));
        $qid = DB::transaction(function () use ($body, $clientId, $no) {
            $qid = DB::insert('quotations', [
                'quotation_no' => $no,
                'client_id' => $clientId,
                'project_id' => int_param($body, 'project_id'),
                'issue_date' => date_param($body, 'issue_date') ?? date('Y-m-d'),
                'valid_until' => date_param($body, 'valid_until'),
                'discount' => dec_param($body, 'discount') ?? 0,
                'discount_type' => in_array($body['discount_type'] ?? '', ['flat', 'percent'], true) ? $body['discount_type'] : 'flat',
                'tax_percent' => dec_param($body, 'tax_percent') ?? 0,
                'status' => 'draft',
                'terms' => str_param($body, 'terms', 4000),
                'notes' => str_param($body, 'notes', 2000),
                'created_by' => Auth::id(),
            ]);
            save_quotation_items($qid, $body['items'] ?? []);
            return $qid;
        });
        recalc_quotation($qid);
        activity_log(Auth::id(), 'quotation.create', 'quotations', $qid);
        json_out(['ok' => true, 'id' => $qid]);
    }

    if ($method === 'PUT' && $id) {
        DB::transaction(function () use ($body, $id) {
            $data = array_filter([
                'client_id' => int_param($body, 'client_id'),
                'project_id' => int_param($body, 'project_id'),
                'issue_date' => date_param($body, 'issue_date'),
                'valid_until' => date_param($body, 'valid_until'),
                'discount' => dec_param($body, 'discount'),
                'discount_type' => in_array($body['discount_type'] ?? '', ['flat', 'percent'], true) ? $body['discount_type'] : null,
                'tax_percent' => dec_param($body, 'tax_percent'),
                'terms' => array_key_exists('terms', $body) ? str_param($body, 'terms', 4000) : null,
                'notes' => array_key_exists('notes', $body) ? str_param($body, 'notes', 2000) : null,
            ], fn($v) => $v !== null);
            if ($data) DB::update('quotations', $data, 'id = ?', [$id]);
            if (isset($body['items'])) {
                DB::run('DELETE FROM quotation_items WHERE quotation_id = ?', [$id]);
                save_quotation_items($id, $body['items']);
            }
        });
        recalc_quotation($id);
        activity_log(Auth::id(), 'quotation.update', 'quotations', $id);
        json_out(['ok' => true]);
    }
    json_fail('Method not allowed.', 405);
}

function save_quotation_items(int $qid, array $items): void
{
    $i = 0;
    foreach ($items as $it) {
        $desc = str_param($it, 'description', 255);
        $count = max(1, int_param($it, 'video_count') ?? 1);
        $rate = dec_param($it, 'rate_per_video') ?? 0;
        if (!$desc) json_fail('Every quotation item needs a description.');
        DB::insert('quotation_items', [
            'quotation_id' => $qid, 'description' => $desc,
            'video_count' => $count, 'rate_per_video' => $rate,
            'amount' => round($count * $rate, 2), 'sort_order' => $i++,
        ]);
    }
}

function quotation_action(array $body): void
{
    $id = (int) ($body['id'] ?? 0);
    $q = DB::one('SELECT q.*, c.name AS client_name FROM quotations q
                  JOIN clients c ON c.id = q.client_id WHERE q.id = ?', [$id]);
    if (!$q) json_fail('Quotation not found.', 404);
    switch ($body['action']) {
        case 'send':
            DB::update('quotations', ['status' => 'sent'], 'id = ?', [$id]);
            notify_admins('quotation', 'Quotation sent',
                $q['quotation_no'] . ' marked as sent to ' . $q['client_name'], '?m=quotations');
            break;
        case 'approve':
            DB::update('quotations', ['status' => 'approved'], 'id = ?', [$id]);
            break;
        case 'reject':
            DB::update('quotations', ['status' => 'rejected'], 'id = ?', [$id]);
            break;
        case 'convert':
            if ($q['status'] !== 'approved') json_fail('Only approved quotations can be converted.');
            if ($q['project_id']) json_fail('Quotation already converted to a project.');
            $pid = DB::transaction(function () use ($q, $id) {
                $code = next_doc_number('project_counter', setting('project_prefix', 'VKF-'));
                $pid = DB::insert('projects', [
                    'project_code' => $code, 'name' => 'Project from ' . $q['quotation_no'],
                    'client_id' => $q['client_id'],
                    'description' => 'Converted from quotation ' . $q['quotation_no'],
                    'start_date' => date('Y-m-d'), 'budget' => $q['total'],
                    'status' => 'new', 'created_by' => Auth::id(),
                ]);
                foreach (DB::all('SELECT * FROM quotation_items WHERE quotation_id = ?', [$id]) as $it) {
                    DB::insert('project_services', [
                        'project_id' => $pid, 'service_name' => $it['description'],
                        'quantity' => (int) $it['video_count'], 'rate' => (float) $it['rate_per_video'],
                    ]);
                }
                DB::update('quotations', ['status' => 'converted', 'project_id' => $pid], 'id = ?', [$id]);
                return $pid;
            });
            notify_admins('project', 'Quotation converted',
                $q['quotation_no'] . ' became project ' . $q['quotation_no'], '?m=projects');
            activity_log(Auth::id(), 'quotation.convert', 'projects', $pid);
            json_out(['ok' => true, 'project_id' => $pid]);
            return;
        default: json_fail('Unsupported action.');
    }
    activity_log(Auth::id(), 'quotation.' . $body['action'], 'quotations', $id);
    json_out(['ok' => true]);
}

/* =====================================================================
   INVOICES
   ===================================================================== */
function handle_invoices(string $method, array $body): void
{
    if (!Auth::can('invoices.manage')) {
        if ($method === 'GET') { portal_list('invoices'); return; }
        json_fail('Clients have read-only access to invoices.', 403);
    }
    $id = isset($_GET['id']) ? (int) $_GET['id'] : null;

    if ($method === 'GET') {
        crud_list([
            'perm' => 'invoices.manage',
            'select' => 'i.*, c.name AS client_name, p.name AS project_name',
            'from' => 'invoices i JOIN clients c ON c.id = i.client_id
                       LEFT JOIN projects p ON p.id = i.project_id',
            'alias' => 'i',
            'search' => ['i.invoice_no', 'c.name'],
            'filters' => ['i.status', 'i.client_id'],
            'sort' => ['i.issue_date', 'i.due_date', 'i.grand_total', 'i.created_at'],
            'fields' => [],
        ], 'invoices');
        return;
    }
    if ($method === 'POST' && !empty($body['action'])) { invoice_action($body); return; }

    if ($method === 'POST') {
        $clientId = int_param($body, 'client_id');
        if (!$clientId) json_fail('Client is required.');
        $no = next_doc_number('invoice_counter', setting('invoice_prefix', 'INV-'));
        $iid = DB::transaction(function () use ($body, $clientId, $no) {
            $iid = DB::insert('invoices', [
                'invoice_no' => $no, 'client_id' => $clientId,
                'project_id' => int_param($body, 'project_id'),
                'issue_date' => date_param($body, 'issue_date') ?? date('Y-m-d'),
                'due_date' => date_param($body, 'due_date'),
                'additional_charges' => dec_param($body, 'additional_charges') ?? 0,
                'discount' => dec_param($body, 'discount') ?? 0,
                'discount_type' => in_array($body['discount_type'] ?? '', ['flat', 'percent'], true) ? $body['discount_type'] : 'flat',
                'tax_percent' => dec_param($body, 'tax_percent') ?? (float) setting('gst_percent', '0'),
                'status' => 'draft',
                'notes' => str_param($body, 'notes', 2000),
                'created_by' => Auth::id(),
            ]);
            save_invoice_items($iid, $body['items'] ?? []);
            return $iid;
        });
        recalc_invoice($iid);
        activity_log(Auth::id(), 'invoice.create', 'invoices', $iid);
        json_out(['ok' => true, 'id' => $iid]);
    }

    if ($method === 'PUT' && $id) {
        DB::transaction(function () use ($body, $id) {
            $data = array_filter([
                'client_id' => int_param($body, 'client_id'),
                'project_id' => int_param($body, 'project_id'),
                'issue_date' => date_param($body, 'issue_date'),
                'due_date' => date_param($body, 'due_date'),
                'additional_charges' => dec_param($body, 'additional_charges'),
                'discount' => dec_param($body, 'discount'),
                'discount_type' => in_array($body['discount_type'] ?? '', ['flat', 'percent'], true) ? $body['discount_type'] : null,
                'tax_percent' => dec_param($body, 'tax_percent'),
                'notes' => array_key_exists('notes', $body) ? str_param($body, 'notes', 2000) : null,
            ], fn($v) => $v !== null);
            if ($data) DB::update('invoices', $data, 'id = ?', [$id]);
            if (isset($body['items'])) {
                DB::run('DELETE FROM invoice_items WHERE invoice_id = ?', [$id]);
                save_invoice_items($id, $body['items']);
            }
        });
        recalc_invoice($id);
        activity_log(Auth::id(), 'invoice.update', 'invoices', $id);
        json_out(['ok' => true]);
    }
    json_fail('Method not allowed.', 405);
}

function save_invoice_items(int $iid, array $items): void
{
    $i = 0;
    foreach ($items as $it) {
        $desc = str_param($it, 'description', 255);
        if (!$desc) json_fail('Every invoice item needs a description.');
        $qty = (float) (dec_param($it, 'quantity') ?? 1);
        $price = dec_param($it, 'unit_price') ?? 0;
        DB::insert('invoice_items', [
            'invoice_id' => $iid, 'description' => $desc,
            'quantity' => $qty, 'unit_price' => $price,
            'amount' => round($qty * $price, 2), 'sort_order' => $i++,
        ]);
    }
}

function invoice_action(array $body): void
{
    $id = (int) ($body['id'] ?? 0);
    $inv = DB::one('SELECT i.*, c.name AS client_name FROM invoices i
                    JOIN clients c ON c.id = i.client_id WHERE i.id = ?', [$id]);
    if (!$inv) json_fail('Invoice not found.', 404);
    switch ($body['action']) {
        case 'send':
            if ($inv['status'] === 'draft') DB::update('invoices', ['status' => 'sent'], 'id = ?', [$id]);
            notify_admins('invoice', 'Invoice sent',
                $inv['invoice_no'] . ' sent to ' . $inv['client_name'], '?m=invoices');
            break;
        case 'duplicate':
            $newId = DB::transaction(function () use ($inv) {
                $no = next_doc_number('invoice_counter', setting('invoice_prefix', 'INV-'));
                $newId = DB::insert('invoices', [
                    'invoice_no' => $no, 'client_id' => $inv['client_id'], 'project_id' => $inv['project_id'],
                    'issue_date' => date('Y-m-d'), 'due_date' => $inv['due_date'],
                    'additional_charges' => $inv['additional_charges'], 'discount' => $inv['discount'],
                    'discount_type' => $inv['discount_type'], 'tax_percent' => $inv['tax_percent'],
                    'status' => 'draft', 'notes' => $inv['notes'], 'created_by' => Auth::id(),
                ]);
                foreach (DB::all('SELECT * FROM invoice_items WHERE invoice_id = ?', [$inv['id']]) as $it) {
                    DB::insert('invoice_items', [
                        'invoice_id' => $newId, 'description' => $it['description'],
                        'quantity' => $it['quantity'], 'unit_price' => $it['unit_price'],
                        'amount' => $it['amount'], 'sort_order' => $it['sort_order'],
                    ]);
                }
                return $newId;
            });
            recalc_invoice($newId);
            json_out(['ok' => true, 'id' => $newId]);
        case 'cancel':
            DB::update('invoices', ['status' => 'cancelled'], 'id = ?', [$id]);
            break;
        default: json_fail('Unsupported action.');
    }
    activity_log(Auth::id(), 'invoice.' . $body['action'], 'invoices', $id);
    json_out(['ok' => true]);
}

/* =====================================================================
   PAYMENTS
   ===================================================================== */
function handle_payments(string $method, array $body): void
{
    if (!Auth::can('payments.manage')) {
        if ($method === 'GET') { portal_list('payments'); return; }
        json_fail('Clients have read-only access to payments.', 403);
    }
    if ($method === 'GET') {
        crud_list([
            'perm' => 'payments.manage',
            'select' => 'p.*, c.name AS client_name, i.invoice_no',
            'from' => 'payments p JOIN clients c ON c.id = p.client_id
                       LEFT JOIN invoices i ON i.id = p.invoice_id',
            'alias' => 'p',
            'search' => ['p.transaction_ref', 'c.name', 'i.invoice_no'],
            'filters' => ['p.payment_method', 'p.client_id', 'p.kind', 'p.invoice_id'],
            'sort' => ['p.payment_date', 'p.amount', 'p.created_at'],
            'fields' => [],
        ], 'payments');
        return;
    }
    if ($method === 'POST') {
        $invoiceId = int_param($body, 'invoice_id');
        $clientId = int_param($body, 'client_id');
        $amount = dec_param($body, 'amount');
        $kind = in_array($body['kind'] ?? '', ['payment', 'refund', 'advance'], true) ? $body['kind'] : 'payment';
        if (!$amount || $amount <= 0) json_fail('Payment amount must be greater than zero.');
        if ($kind === 'refund') $amount = -abs($amount);
        if (!$clientId && $invoiceId) {
            $clientId = (int) DB::value('SELECT client_id FROM invoices WHERE id = ?', [$invoiceId]);
        }
        if (!$clientId) json_fail('A client or invoice is required.');
        $payId = 0;
        DB::transaction(function () use ($body, $invoiceId, $clientId, $amount, $kind, &$payId) {
            if ($invoiceId && $kind !== 'refund') {
                $inv = DB::one('SELECT grand_total FROM invoices WHERE id = ?', [$invoiceId]);
                if (!$inv) json_fail('Invoice not found.', 404);
                $paid = (float) DB::value(
                    'SELECT COALESCE(SUM(CASE WHEN kind = "refund" THEN -amount ELSE amount END),0)
                     FROM payments WHERE invoice_id = ?', [$invoiceId]);
                if (round($paid + $amount, 2) > (float) $inv['grand_total'] + 0.009) {
                    json_fail('Payment exceeds the invoice balance.');
                }
            }
            $payId = DB::insert('payments', [
                'invoice_id' => $invoiceId, 'client_id' => $clientId, 'amount' => $amount,
                'payment_date' => date_param($body, 'payment_date') ?? date('Y-m-d'),
                'payment_method' => in_array($body['payment_method'] ?? '', ['cash', 'upi', 'bank_transfer', 'card', 'other'], true) ? $body['payment_method'] : 'upi',
                'transaction_ref' => str_param($body, 'transaction_ref', 120),
                'kind' => $kind,
                'notes' => str_param($body, 'notes', 500),
                'created_by' => Auth::id(),
            ]);
            if ($invoiceId) recalc_invoice($invoiceId);
        });
        activity_log(Auth::id(), 'payment.create', 'payments', $payId);
        notify_admins('new_payment', 'Payment recorded',
            'A payment of ' . money(abs($amount)) . ' was recorded.', '?m=payments');
        json_out(['ok' => true, 'id' => $payId]);
    }
    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? 0);
        $invId = DB::value('SELECT invoice_id FROM payments WHERE id = ?', [$id]);
        DB::run('DELETE FROM payments WHERE id = ?', [$id]);
        if ($invId) recalc_invoice((int) $invId);
        activity_log(Auth::id(), 'payment.delete', 'payments', $id);
        json_out(['ok' => true]);
    }
    json_fail('Method not allowed.', 405);
}
