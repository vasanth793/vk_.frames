<?php
declare(strict_types=1);

/**
 * Shared helpers: escaping, formatting, validation, activity logging,
 * notifications, financial recalculation (authoritative, server-side).
 */

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float|int|string|null $n): string
{
    $n = (float) $n;
    $symbol = setting('currency_symbol', '₹');
    return $symbol . number_format($n, 2);
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (DB::all('SELECT setting_key, setting_value FROM business_settings') as $row) {
                $cache[$row['setting_key']] = (string) $row['setting_value'];
            }
        } catch (Throwable) { $cache = []; }
    }
    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}

function set_setting(string $key, string $value): void
{
    DB::run('INSERT INTO business_settings (setting_key, setting_value) VALUES (?,?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value]);
}

function fmt_date(?string $d, string $format = 'd M Y'): string
{
    if (!$d) return '—';
    $ts = strtotime($d);
    return $ts ? date($format, $ts) : '—';
}

function fmt_datetime(?string $d): string
{
    return $d ? fmt_date($d, 'd M Y, h:i A') : '—';
}

/** Trim + validate; returns null when empty. */
function str_param(array $src, string $key, int $max = 255): ?string
{
    if (!isset($src[$key])) return null;
    $v = trim((string) $src[$key]);
    if ($v === '') return null;
    if (mb_strlen($v) > $max) $v = mb_substr($v, 0, $max);
    return $v;
}

function int_param(array $src, string $key): ?int
{
    if (!isset($src[$key]) || $src[$key] === '' || $src[$key] === null) return null;
    return (int) $src[$key];
}

function dec_param(array $src, string $key): ?float
{
    if (!isset($src[$key]) || $src[$key] === '') return null;
    $v = filter_var($src[$key], FILTER_VALIDATE_FLOAT);
    return $v === false ? null : round($v, 2);
}

function date_param(array $src, string $key): ?string
{
    $v = str_param($src, $key, 20);
    if ($v === null) return null;
    $ts = strtotime($v);
    return $ts ? date('Y-m-d', $ts) : null;
}

function datetime_param(array $src, string $key): ?string
{
    $v = str_param($src, $key, 30);
    if ($v === null) return null;
    $ts = strtotime($v);
    return $ts ? date('Y-m-d H:i:s', $ts) : null;
}

function enum_param(array $src, string $key, array $allowed, ?string $default = null): ?string
{
    $v = str_param($src, $key, 40);
    return in_array($v, $allowed, true) ? $v : $default;
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_fail(string $message, int $status = 400, array $extra = []): never
{
    json_out(array_merge(['ok' => false, 'error' => $message], $extra), $status);
}

function activity_log(?int $userId, string $action, ?string $entity = null, ?int $entityId = null, ?string $details = null): void
{
    try {
        DB::insert('activity_logs', [
            'user_id'    => $userId,
            'action'     => mb_substr($action, 0, 120),
            'entity'     => $entity,
            'entity_id'  => $entityId,
            'details'    => $details ? mb_substr($details, 0, 500) : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable) { /* logging must never break a request */ }
}

function notify_user(?int $userId, string $category, string $title, ?string $body = null, ?string $link = null): void
{
    try {
        DB::insert('notifications', [
            'user_id'  => $userId,
            'category' => mb_substr($category, 0, 60),
            'title'    => mb_substr($title, 0, 190),
            'body'     => $body ? mb_substr($body, 0, 500) : null,
            'link'     => $link,
        ]);
    } catch (Throwable) { }
}

function notify_admins(string $category, string $title, ?string $body = null, ?string $link = null): void
{
    $ids = DB::all('SELECT id FROM users WHERE role_id IN (1,2,3) AND is_active = 1');
    foreach ($ids as $u) notify_user((int) $u['id'], $category, $title, $body, $link);
}

/** WhatsApp deep link — opens a chat with a pre-filled, URL-encoded message. */
function whatsapp_link(?string $phone, string $message): ?string
{
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === '') return null;
    if (strlen($digits) === 10) $digits = '91' . $digits;
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
}

/**
 * Recalculate an invoice's totals from its items. Authoritative source:
 * client-side numbers are never trusted.
 */
function recalc_invoice(int $invoiceId): void
{
    DB::transaction(function () use ($invoiceId) {
        $inv = DB::one('SELECT * FROM invoices WHERE id = ?', [$invoiceId]);
        if (!$inv) throw new RuntimeException('Invoice not found');

        $items = DB::all('SELECT COALESCE(SUM(amount),0) AS s FROM invoice_items WHERE invoice_id = ?', [$invoiceId]);
        $subtotal = (float) $items[0]['s'] + (float) $inv['additional_charges'];

        $discount = (float) $inv['discount'];
        if ($inv['discount_type'] === 'percent') {
            $discount = round($subtotal * $discount / 100, 2);
        }
        $taxable  = max(0, $subtotal - $discount);
        $taxAmt   = round($taxable * ((float) $inv['tax_percent']) / 100, 2);
        $grand    = round($taxable + $taxAmt, 2);

        $paid   = (float) DB::value(
            'SELECT COALESCE(SUM(CASE WHEN kind = "refund" THEN -amount ELSE amount END),0)
             FROM payments WHERE invoice_id = ?', [$invoiceId]);
        $balance = round($grand - $paid, 2);

        $status = $inv['status'];
        if ($status !== 'cancelled') {
            if ($paid <= 0)            $status = $status === 'draft' ? 'draft' : 'sent';
            elseif ($balance <= 0.009) $status = 'paid';
            else                       $status = 'partial';
            if ($status !== 'paid' && $inv['due_date'] && strtotime($inv['due_date']) < time()) {
                $status = 'overdue';
            }
        }

        DB::update('invoices', [
            'subtotal'    => $subtotal,
            'discount'    => $inv['discount'],
            'tax_amount'  => $taxAmt,
            'grand_total' => $grand,
            'amount_paid' => $paid,
            'balance'     => max(0, $balance),
            'status'      => $status,
        ], 'id = ?', [$invoiceId]);
    });
}

/** Recalculate quotation totals from its items. */
function recalc_quotation(int $quotationId): void
{
    $q = DB::one('SELECT * FROM quotations WHERE id = ?', [$quotationId]);
    if (!$q) return;
    $subtotal = (float) DB::value('SELECT COALESCE(SUM(amount),0) FROM quotation_items WHERE quotation_id = ?', [$quotationId]);
    $discount = (float) $q['discount'];
    if ($q['discount_type'] === 'percent') $discount = round($subtotal * $discount / 100, 2);
    $taxable = max(0, $subtotal - $discount);
    $taxAmt  = round($taxable * ((float) $q['tax_percent']) / 100, 2);
    DB::update('quotations', [
        'subtotal'   => $subtotal,
        'tax_amount' => $taxAmt,
        'total'      => round($taxable + $taxAmt, 2),
    ], 'id = ?', [$quotationId]);
}

/** Random URL-safe token. */
function random_token(int $bytes = 20): string
{
    return bin2hex(random_bytes($bytes));
}

/** Next sequential document number, e.g. INV-0007. */
function next_doc_number(string $counterKey, string $prefix): string
{
    return DB::transaction(function () use ($counterKey, $prefix) {
        $n = (int) setting($counterKey, '1');
        set_setting($counterKey, (string) ($n + 1));
        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    });
}
