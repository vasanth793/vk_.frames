<?php
declare(strict_types=1);

/**
 * System handlers: notifications, files, users, settings, dashboard,
 * reports, backup/restore, cron scheduler.
 */

/* =====================================================================
   NOTIFICATIONS
   ===================================================================== */
function handle_notifications(string $method, array $body): void
{
    $uid = Auth::id();
    if ($method === 'GET') {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = min(100, max(5, (int) ($_GET['per_page'] ?? 15)));
        $offset = ($page - 1) * $perPage;
        $total = (int) DB::value('SELECT COUNT(*) FROM notifications WHERE user_id = ?', [$uid]);
        $unread = (int) DB::value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$uid]);
        $rows = DB::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?',
            [$uid, $perPage, $offset]);
        json_out(['ok' => true, 'rows' => $rows, 'total' => $total, 'unread' => $unread,
                  'pages' => (int) ceil($total / $perPage), 'page' => $page]);
        return;
    }
    if ($method === 'POST' && ($body['action'] ?? '') === 'mark_all_read') {
        DB::update('notifications', ['is_read' => 1], 'user_id = ?', [$uid]);
        json_out(['ok' => true]);
    }
    if ($method === 'PUT') {
        DB::update('notifications', ['is_read' => !empty($body['is_read']) ? 1 : 0],
            'id = ? AND user_id = ?', [(int) ($_GET['id'] ?? 0), $uid]);
        json_out(['ok' => true]);
    }
    if ($method === 'DELETE') {
        DB::run('DELETE FROM notifications WHERE id = ? AND user_id = ?', [(int) ($_GET['id'] ?? 0), $uid]);
        json_out(['ok' => true]);
    }
    json_fail('Method not allowed.', 405);
}

/* =====================================================================
   FILE MANAGER
   ===================================================================== */
function handle_files(string $method, array $body): void
{
    if ($method === 'GET') {
        $where = ['1=1']; $params = [];
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') { $where[] = 'original_name LIKE ?'; $params[] = "%$q%"; }
        if (!empty($_GET['category'])) { $where[] = 'category = ?'; $params[] = $_GET['category']; }
        if (Auth::isClient()) { $where[] = 'client_id = ?'; $params[] = Auth::clientId(); }
        $whereSql = implode(' AND ', $where);
        $rows = DB::all("SELECT f.*, p.name AS project_name FROM media_files f
                         LEFT JOIN projects p ON p.id = f.project_id
                         WHERE $whereSql ORDER BY f.created_at DESC LIMIT 200", $params);
        $usage = (int) DB::value("SELECT COALESCE(SUM(size_bytes),0) FROM media_files WHERE $whereSql", $params);
        json_out(['ok' => true, 'rows' => $rows, 'usage' => $usage]);
        return;
    }
    if ($method === 'POST' && ($_POST['action'] ?? '') === 'upload') {
        Auth::verifyCsrf();
        if (Auth::isClient()) json_fail('Clients cannot upload files.', 403);
        $cfg = require __DIR__ . '/../../config/config.php';
        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) json_fail('Upload failed. Please retry.');
        if ($f['size'] > $cfg['uploads']['max_mb'] * 1024 * 1024) {
            json_fail('File exceeds the ' . $cfg['uploads']['max_mb'] . ' MB limit.');
        }
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $cfg['uploads']['allowed_ext'], true)) {
            json_fail('File type not allowed: .' . $ext);
        }
        $category = in_array($_POST['category'] ?? '', ['client_asset', 'footage', 'reference', 'image', 'audio', 'export', 'invoice', 'contract', 'document'], true)
            ? $_POST['category'] : 'document';
        $sub = preg_replace('/[^a-z0-9_\-]/', '', (string) ($_POST['subdir'] ?? 'general')) ?: 'general';
        $dir = $cfg['uploads']['dir'] . '/' . $sub;
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) json_fail('Could not create upload directory.');
        $stored = $sub . '/' . bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $cfg['uploads']['dir'] . '/' . $stored)) {
            json_fail('Could not store the uploaded file.');
        }
        $id = DB::insert('media_files', [
            'category' => $category,
            'original_name' => mb_substr((string) $f['name'], 0, 255),
            'stored_path' => $stored,
            'mime_type' => mb_substr((string) ($f['type'] ?? ''), 0, 120),
            'size_bytes' => (int) $f['size'],
            'project_id' => int_param($_POST, 'project_id'),
            'client_id' => int_param($_POST, 'client_id'),
            'uploaded_by' => Auth::id(),
        ]);
        activity_log(Auth::id(), 'file.upload', 'media_files', $id, (string) $f['name']);
        json_out(['ok' => true, 'id' => $id]);
    }
    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? 0);
        $f = DB::one('SELECT * FROM media_files WHERE id = ?', [$id]);
        if (!$f) json_fail('File not found.', 404);
        $cfg = require __DIR__ . '/../../config/config.php';
        $path = realpath($cfg['uploads']['dir'] . '/' . $f['stored_path']);
        $base = realpath($cfg['uploads']['dir']);
        if ($path && $base && str_starts_with($path, $base) && is_file($path)) unlink($path);
        DB::run('DELETE FROM media_files WHERE id = ?', [$id]);
        activity_log(Auth::id(), 'file.delete', 'media_files', $id);
        json_out(['ok' => true]);
    }
    json_fail('Method not allowed.', 405);
}

/* =====================================================================
   USERS
   ===================================================================== */
function handle_users(string $method, array $body): void
{
    if ($method === 'GET') {
        $rows = DB::all('SELECT u.id, u.name, u.email, u.phone, u.role_id, u.is_active,
                         u.last_login_at, u.client_id, u.team_member_id, r.name AS role, r.slug AS role_slug
                         FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.name');
        $roles = DB::all('SELECT id, slug, name FROM roles ORDER BY id');
        json_out(['ok' => true, 'rows' => $rows, 'roles' => $roles]);
        return;
    }
    if ($method === 'POST') {
        $name = str_param($body, 'name', 120);
        $email = mb_strtolower((string) str_param($body, 'email', 190));
        $roleId = int_param($body, 'role_id');
        if (!$name || !$email || !$roleId) json_fail('Name, email and role are required.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_fail('Invalid email address.');
        if (DB::value('SELECT COUNT(*) FROM users WHERE email = ?', [$email])) json_fail('Email already exists.');
        $password = (string) ($body['password'] ?? '');
        if (strlen($password) < 8) json_fail('Password must be at least 8 characters.');
        $id = DB::insert('users', [
            'name' => $name, 'email' => $email, 'role_id' => $roleId,
            'phone' => str_param($body, 'phone', 30),
            'client_id' => int_param($body, 'client_id'),
            'team_member_id' => int_param($body, 'team_member_id'),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        activity_log(Auth::id(), 'user.create', 'users', $id);
        json_out(['ok' => true, 'id' => $id]);
    }
    if ($method === 'PUT') {
        $id = (int) ($_GET['id'] ?? 0);
        $data = [];
        if (isset($body['name'])) $data['name'] = str_param($body, 'name', 120);
        if (isset($body['phone'])) $data['phone'] = str_param($body, 'phone', 30);
        if (isset($body['role_id'])) $data['role_id'] = int_param($body, 'role_id');
        if (isset($body['is_active'])) $data['is_active'] = !empty($body['is_active']) ? 1 : 0;
        if (isset($body['client_id'])) $data['client_id'] = int_param($body, 'client_id');
        if (isset($body['team_member_id'])) $data['team_member_id'] = int_param($body, 'team_member_id');
        if (!empty($body['password'])) {
            if (strlen((string) $body['password']) < 8) json_fail('Password must be at least 8 characters.');
            $data['password_hash'] = password_hash((string) $body['password'], PASSWORD_DEFAULT);
        }
        if ($data) DB::update('users', $data, 'id = ?', [$id]);
        activity_log(Auth::id(), 'user.update', 'users', $id);
        json_out(['ok' => true]);
    }
    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id === Auth::id()) json_fail('You cannot delete your own account.');
        DB::update('users', ['is_active' => 0], 'id = ?', [$id]);
        activity_log(Auth::id(), 'user.deactivate', 'users', $id);
        json_out(['ok' => true]);
    }
    json_fail('Method not allowed.', 405);
}

/* =====================================================================
   SETTINGS
   ===================================================================== */
function handle_settings(string $method, array $body): void
{
    if ($method === 'GET') {
        json_out(['ok' => true, 'settings' => DB::all('SELECT * FROM business_settings ORDER BY setting_key')]);
        return;
    }
    if ($method === 'PUT') {
        $allowed = ['business_name', 'business_tagline', 'business_address', 'business_phone',
            'business_email', 'business_website', 'business_gstin', 'gst_enabled', 'gst_percent',
            'currency', 'currency_symbol', 'timezone', 'date_format', 'invoice_prefix',
            'quotation_prefix', 'project_prefix', 'default_revision_limit', 'extra_revision_fee',
            'upload_max_mb', 'allowed_file_types', 'whatsapp_default_message', 'smtp_enabled', 'demo_mode'];
        $count = 0;
        foreach ($body as $k => $v) {
            if (!in_array($k, $allowed, true) || !is_scalar($v)) continue;
            set_setting($k, mb_substr((string) $v, 0, 500));
            $count++;
        }
        activity_log(Auth::id(), 'settings.update', 'business_settings', null, "$count keys");
        json_out(['ok' => true, 'updated' => $count]);
    }
    json_fail('Method not allowed.', 405);
}

/* =====================================================================
   DASHBOARD
   ===================================================================== */
function handle_dashboard(): void
{
    $kpis = [
        'total_clients'    => (int) DB::value('SELECT COUNT(*) FROM clients WHERE status = "active"'),
        'active_projects'  => (int) DB::value('SELECT COUNT(*) FROM projects WHERE status NOT IN ("completed","cancelled")'),
        'total_videos'     => (int) DB::value('SELECT COUNT(*) FROM videos'),
        'videos_completed' => (int) DB::value('SELECT COUNT(*) FROM videos WHERE stage = "delivered"'),
        'videos_pending'   => (int) DB::value('SELECT COUNT(*) FROM videos WHERE stage NOT IN ("delivered","export")'),
        'total_revenue'    => (float) DB::value('SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE status != "cancelled"'),
        'amount_collected' => (float) DB::value('SELECT COALESCE(SUM(CASE WHEN kind = "refund" THEN -amount ELSE amount END),0) FROM payments'),
        'pending_payments' => (float) DB::value('SELECT COALESCE(SUM(balance),0) FROM invoices WHERE status NOT IN ("paid","cancelled","draft")'),
        'monthly_expenses' => (float) DB::value('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE MONTH(expense_date) = MONTH(CURDATE()) AND YEAR(expense_date) = YEAR(CURDATE())'),
        'upcoming_deliveries' => (int) DB::value('SELECT COUNT(*) FROM deliveries WHERE status IN ("preparing","uploaded","sent")'),
        'overdue_tasks'    => (int) DB::value('SELECT COUNT(*) FROM tasks WHERE status != "done" AND due_date < CURDATE()'),
        'overdue_invoices' => (int) DB::value('SELECT COUNT(*) FROM invoices WHERE status = "overdue"'),
    ];
    $kpis['net_profit'] = round($kpis['amount_collected'] - $kpis['monthly_expenses'], 2);

    $labels = months_back(6);
    $rev = array_fill_keys($labels, 0.0);
    foreach (DB::all("SELECT DATE_FORMAT(payment_date,'%b') AS lbl,
        SUM(CASE WHEN kind = 'refund' THEN -amount ELSE amount END) AS v
        FROM payments WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY YEAR(payment_date), MONTH(payment_date)") as $r) {
        if (isset($rev[$r['lbl']])) $rev[$r['lbl']] = (float) $r['v'];
    }
    $exp = array_fill_keys($labels, 0.0);
    foreach (DB::all("SELECT DATE_FORMAT(expense_date,'%b') AS lbl, SUM(amount) AS v
        FROM expenses WHERE expense_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY YEAR(expense_date), MONTH(expense_date)") as $r) {
        if (isset($exp[$r['lbl']])) $exp[$r['lbl']] = (float) $r['v'];
    }

    json_out(['ok' => true, 'kpis' => $kpis,
        'revenue_series' => ['labels' => $labels, 'revenue' => array_values($rev), 'expenses' => array_values($exp)],
        'recent_payments' => DB::all('SELECT p.amount, p.payment_date, p.payment_method, c.name AS client_name
            FROM payments p JOIN clients c ON c.id = p.client_id ORDER BY p.created_at DESC LIMIT 6'),
        'upcoming' => DB::all('SELECT s.title, s.start_at, s.category, p.name AS project_name
            FROM schedules s LEFT JOIN projects p ON p.id = s.project_id
            WHERE s.start_at >= NOW() ORDER BY s.start_at ASC LIMIT 6'),
        'recent_activity' => DB::all('SELECT a.action, a.entity, a.details, a.created_at, u.name AS user_name
            FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 8'),
        'team_load' => DB::all('SELECT tm.name, COUNT(v.id) AS active_videos,
            COALESCE(SUM(v.estimated_hours),0) AS est_hours
            FROM team_members tm LEFT JOIN videos v ON v.editor_id = tm.id AND v.stage NOT IN ("delivered")
            WHERE tm.status = "active" GROUP BY tm.id ORDER BY active_videos DESC LIMIT 6'),
        'project_status' => DB::all('SELECT status, COUNT(*) AS n FROM projects GROUP BY status'),
    ]);
}

function months_back(int $n): array
{
    $out = [];
    for ($i = $n - 1; $i >= 0; $i--) $out[] = date('M', strtotime("-$i months"));
    return $out;
}

/* =====================================================================
   REPORTS
   ===================================================================== */
function handle_reports(): void
{
    $type = $_GET['type'] ?? 'monthly_revenue';
    $year = (int) ($_GET['year'] ?? date('Y'));
    switch ($type) {
        case 'monthly_revenue':
            json_out(['ok' => true, 'rows' => DB::all(
                "SELECT MONTH(payment_date) AS m, DATE_FORMAT(payment_date,'%b') AS lbl,
                 SUM(CASE WHEN kind = 'refund' THEN -amount ELSE amount END) AS collected
                 FROM payments WHERE YEAR(payment_date) = ?
                 GROUP BY MONTH(payment_date) ORDER BY m", [$year])]);
            break;
        case 'annual_revenue':
            json_out(['ok' => true, 'rows' => DB::all(
                "SELECT YEAR(issue_date) AS y, SUM(grand_total) AS invoiced
                 FROM invoices WHERE status != 'cancelled' GROUP BY YEAR(issue_date) ORDER BY y")]);
            break;
        case 'client_growth':
            json_out(['ok' => true, 'rows' => DB::all(
                "SELECT DATE_FORMAT(created_at,'%b %Y') AS lbl, COUNT(*) AS n FROM clients
                 GROUP BY YEAR(created_at), MONTH(created_at) ORDER BY created_at")]);
            break;
        case 'project_performance':
            json_out(['ok' => true, 'rows' => DB::all(
                'SELECT p.id, p.name, c.name AS client, p.status, p.budget,
                 (SELECT COALESCE(SUM(x.amount),0) FROM expenses x WHERE x.project_id = p.id) AS expenses,
                 (SELECT COALESCE(SUM(i.grand_total),0) FROM invoices i
                  WHERE i.project_id = p.id AND i.status != "cancelled") AS billed
                 FROM projects p JOIN clients c ON c.id = p.client_id
                 ORDER BY p.created_at DESC LIMIT 100')]);
            break;
        case 'video_production':
            json_out(['ok' => true, 'rows' => DB::all('SELECT stage, COUNT(*) AS n FROM videos GROUP BY stage')]);
            break;
        case 'team_productivity':
            json_out(['ok' => true, 'rows' => DB::all(
                'SELECT tm.name, tm.role, COUNT(v.id) AS videos, COALESCE(SUM(v.actual_hours),0) AS hours,
                 (SELECT COUNT(*) FROM tasks t WHERE t.assignee_id = tm.id AND t.status = "done") AS tasks_done
                 FROM team_members tm LEFT JOIN videos v ON v.editor_id = tm.id
                 WHERE tm.status = "active" GROUP BY tm.id ORDER BY hours DESC')]);
            break;
        case 'expense_analysis':
            json_out(['ok' => true, 'rows' => DB::all(
                'SELECT category, SUM(amount) AS total, COUNT(*) AS n FROM expenses
                 GROUP BY category ORDER BY total DESC')]);
            break;
        case 'payment_collection':
            json_out(['ok' => true, 'rows' => DB::all(
                'SELECT payment_method, COUNT(*) AS n, SUM(amount) AS total FROM payments
                 GROUP BY payment_method ORDER BY total DESC')]);
            break;
        case 'outstanding':
            json_out(['ok' => true, 'rows' => DB::all(
                "SELECT i.id, i.invoice_no, c.name AS client, i.grand_total, i.amount_paid, i.balance,
                 i.due_date, GREATEST(0, DATEDIFF(CURDATE(), i.due_date)) AS days_overdue
                 FROM invoices i JOIN clients c ON c.id = i.client_id
                 WHERE i.status NOT IN ('paid','cancelled','draft') ORDER BY i.due_date")]);
            break;
        case 'profitability':
            $collected = (float) DB::value('SELECT COALESCE(SUM(CASE WHEN kind = "refund" THEN -amount ELSE amount END),0) FROM payments');
            $invoiced = (float) DB::value('SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE status != "cancelled"');
            $expenses = (float) DB::value('SELECT COALESCE(SUM(amount),0) FROM expenses');
            json_out(['ok' => true, 'totals' => [
                'invoiced' => $invoiced, 'collected' => $collected,
                'outstanding' => round($invoiced - $collected, 2),
                'expenses' => $expenses,
                'salaries' => (float) DB::value('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE category = "salary"'),
                'freelancers' => (float) DB::value('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE category = "freelancer"'),
                'net_profit' => round($collected - $expenses, 2),
            ]]);
            break;
        default: json_fail('Unknown report type.', 404);
    }
}

/* =====================================================================
   BACKUP / RESTORE
   ===================================================================== */
function handle_backup(string $method, array $body): void
{
    if ($method === 'GET') {
        $rows = DB::all('SELECT b.*, u.name AS created_by_name FROM backups b
                         LEFT JOIN users u ON u.id = b.created_by ORDER BY b.created_at DESC LIMIT 50');
        json_out(['ok' => true, 'rows' => $rows]);
        return;
    }
    if ($method === 'POST' && ($_POST['action'] ?? ($body['action'] ?? '')) === 'export') {
        $kind = (($_POST['kind'] ?? $body['kind'] ?? 'json')) === 'sql' ? 'sql' : 'json';
        $data = export_payload($kind);
        $name = 'vkf-backup-' . date('Ymd-His') . '.' . $kind;
        $cfg = require __DIR__ . '/../../config/config.php';
        $dir = $cfg['uploads']['dir'] . '/backups';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        file_put_contents($dir . '/' . $name, $data);
        DB::insert('backups', ['file_name' => 'backups/' . $name, 'size_bytes' => strlen($data),
            'kind' => $kind, 'created_by' => Auth::id()]);
        activity_log(Auth::id(), 'backup.export', 'backups', null, $name);
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . strlen($data));
        echo $data;
        exit;
    }
    if ($method === 'POST' && ($_POST['action'] ?? '') === 'restore_upload') {
        Auth::verifyCsrf();
        $f = $_FILES['file'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) json_fail('Restore file missing.');
        $json = json_decode((string) file_get_contents($f['tmp_name']), true);
        if (!is_array($json) || empty($json['tables'])) json_fail('Invalid backup file.');
        restore_payload($json);
        activity_log(Auth::id(), 'backup.restore', 'backups', null);
        json_out(['ok' => true]);
    }
    json_fail('Method not allowed.', 405);
}

function export_payload(string $kind): string
{
    $tables = ['roles', 'permissions', 'role_permissions', 'users', 'clients', 'leads', 'lead_history',
        'projects', 'project_services', 'project_team', 'videos', 'editing_logs', 'team_members',
        'tasks', 'task_comments', 'task_checklists', 'schedules', 'deliveries', 'approvals',
        'revisions', 'quotations', 'quotation_items', 'invoices', 'invoice_items', 'payments',
        'expenses', 'reminders', 'notifications', 'media_files', 'activity_logs', 'business_settings'];
    $payload = ['meta' => ['exported_at' => date('c'), 'by' => Auth::user()['email'] ?? ''], 'tables' => []];
    if ($kind === 'json') {
        foreach ($tables as $t) $payload['tables'][$t] = DB::all("SELECT * FROM `$t`");
        return (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
    $out = "-- VK.Frames SQL backup " . date('c') . "\nSET FOREIGN_KEY_CHECKS=0;\n";
    foreach ($tables as $t) {
        $out .= "\n-- table $t\n";
        foreach (DB::all("SELECT * FROM `$t`") as $row) {
            $cols = array_keys($row);
            $vals = array_map(fn($v) => $v === null ? 'NULL' : DB::pdo()->quote((string) $v), array_values($row));
            $out .= "INSERT INTO `$t` (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', $vals) . ");\n";
        }
    }
    return $out . "SET FOREIGN_KEY_CHECKS=1;\n";
}

function restore_payload(array $json): void
{
    DB::transaction(function () use ($json) {
        DB::run('SET FOREIGN_KEY_CHECKS=0');
        foreach ($json['tables'] as $table => $rows) {
            if (!preg_match('/^[a-z_]+$/', (string) $table) || !is_array($rows)) continue;
            DB::run("DELETE FROM `$table`");
            foreach ($rows as $row) {
                if (!is_array($row) || !$row) continue;
                $cols = array_keys($row);
                DB::run("INSERT INTO `$table` (`" . implode('`,`', $cols) . "`) VALUES ("
                    . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($row));
            }
        }
        DB::run('SET FOREIGN_KEY_CHECKS=1');
    });
}

/* =====================================================================
   CRON: reminders + overdue invoices. Token authenticated.
   Set up a cron job every 5 minutes:
     curl -s "https://yoursite/api/index.php?resource=cron&token=YOUR_CRON_TOKEN" >/dev/null
   ===================================================================== */
function handle_cron(): void
{
    $cfg = require __DIR__ . '/../../config/config.php';
    if (($_GET['token'] ?? '') !== $cfg['security']['cron_token']) json_fail('Invalid cron token.', 403);

    $fired = 0;
    $windows = ['15m' => 900, '1h' => 3600, '1d' => 86400];
    foreach (DB::all("SELECT * FROM reminders WHERE status = 'pending'
                      AND (snoozed_until IS NULL OR snoozed_until <= NOW())") as $r) {
        $due = strtotime($r['remind_at']);
        $offsetsRaw = trim((string) $r['alert_offsets'], '{}');
        $offsets = array_map('trim', explode(',', $offsetsRaw));
        $types = in_array('exact', $offsets, true) || $offsetsRaw === '' ? ['exact'] : [];
        foreach ($windows as $type => $sec) {
            if (in_array($type, $offsets, true)) $types[] = $type;
        }
        foreach ($types as $type) {
            $fireAt = $due - ($type === 'exact' ? 0 : $windows[$type]);
            if ($fireAt <= time() && !DB::value(
                'SELECT COUNT(*) FROM reminder_log WHERE reminder_id = ? AND alert_type = ?',
                [$r['id'], $type])) {
                notify_admins('reminder', 'Reminder: ' . $r['title'],
                    ($r['notes'] ?: 'Due ' . fmt_datetime($r['remind_at'])), '?m=reminders');
                DB::insert('reminder_log', ['reminder_id' => (int) $r['id'], 'alert_type' => $type,
                    'fired_at' => date('Y-m-d H:i:s')]);
                $fired++;
            }
        }
        if ($r['repeat_rule'] !== 'none' && time() >= $due + 60) {
            $inc = ['daily' => '+1 day', 'weekly' => '+7 days', 'monthly' => '+1 month'][$r['repeat_rule']];
            $next = $r['remind_at'];
            while (strtotime($next) <= time()) $next = date('Y-m-d H:i:s', strtotime($next . ' ' . $inc));
            DB::update('reminders', ['remind_at' => $next], 'id = ?', [$r['id']]);
            DB::run('DELETE FROM reminder_log WHERE reminder_id = ?', [$r['id']]);
        }
    }

    $overdue = DB::run("UPDATE invoices SET status = 'overdue'
        WHERE status IN ('sent','partial') AND due_date IS NOT NULL AND due_date < CURDATE()")->rowCount();
    foreach (DB::all("SELECT i.invoice_no, i.balance, c.name AS client FROM invoices i
                      JOIN clients c ON c.id = i.client_id WHERE i.status = 'overdue'
                      AND NOT EXISTS (SELECT 1 FROM notifications n WHERE n.category = 'payment_overdue'
                      AND n.title LIKE CONCAT('%', i.invoice_no, '%')
                      AND n.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY))") as $inv) {
        notify_admins('payment_overdue', 'Invoice overdue: ' . $inv['invoice_no'],
            $inv['client'] . ' — balance ' . money((float) $inv['balance']), '?m=invoices');
    }
    json_out(['ok' => true, 'reminders_fired' => $fired, 'invoices_marked_overdue' => $overdue]);
}
