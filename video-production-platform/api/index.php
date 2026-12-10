<?php
declare(strict_types=1);

/**
 * REST API router. All endpoints: /api/index.php?resource=<name>
 * Auth: session cookie. Mutations require X-CSRF-Token header.
 * Client-role users are scoped to their own client_id automatically.
 * Domain handlers live in api/handlers/: finance, workflow, system.
 */

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/handlers/finance.php';
require_once __DIR__ . '/handlers/workflow.php';
require_once __DIR__ . '/handlers/system.php';

Auth::startSession();
$me = Auth::user();
$method = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? '';

const CLIENT_ALLOWED = ['projects', 'videos', 'deliveries', 'invoices', 'payments',
    'quotations', 'clients', 'approvals', 'notifications', 'profile', 'auth'];

$isClient = $me && $me['role_slug'] === 'client';
if ($isClient && !in_array($resource, CLIENT_ALLOWED, true)) {
    json_fail('Access denied for client accounts.', 403);
}

if ($resource === 'auth') { handle_auth($method, request_body()); }
if (!$me) json_fail('Authentication required.', 401);

if (in_array($method, ['POST', 'PUT', 'DELETE'], true) && $resource !== 'cron') {
    Auth::verifyCsrf();
}

try {
    switch ($resource) {
        case 'profile':       handle_profile($method, request_body()); break;
        case 'dashboard':     require_perm('dashboard.view'); handle_dashboard(); break;
        case 'search':        handle_search(); break;
        case 'activity':      require_perm('dashboard.view'); handle_activity(); break;
        case 'options':       handle_options(); break;
        case 'leads':         require_perm('leads.manage'); leads_resource($method); break;
        case 'lead_history':  require_perm('leads.manage'); handle_lead_history($method); break;
        case 'clients':       require_perm('clients.manage'); crud('clients', $method); break;
        case 'projects':      require_perm(['projects.manage', 'clients.manage'], $isClient); crud('projects', $method); break;
        case 'project_services': require_perm('projects.manage'); handle_project_services($method, request_body()); break;
        case 'videos':        require_perm(['production.manage', 'editing.manage', 'projects.manage'], $isClient); crud('videos', $method); break;
        case 'team':
        case 'team_members': require_perm('team.manage'); crud('team_members', $method); break;
        case 'tasks':         require_perm('tasks.manage'); crud('tasks', $method); break;
        case 'schedules':     require_perm('schedule.manage'); crud('schedules', $method); break;
        case 'deliveries':    require_perm(['deliveries.manage', 'clients.manage'], $isClient); crud('deliveries', $method); break;
        case 'quotations':    require_perm(['quotations.manage', 'clients.manage'], $isClient); handle_quotations($method, request_body()); break;
        case 'quotation_items': require_perm('quotations.manage'); handle_quotation_items($method); break;
        case 'invoices':      require_perm(['invoices.manage', 'clients.manage'], $isClient); handle_invoices($method, request_body()); break;
        case 'invoice_items': require_perm('invoices.manage'); handle_invoice_items($method); break;
        case 'payments':      require_perm(['payments.manage', 'clients.manage'], $isClient); handle_payments($method, request_body()); break;
        case 'approvals':     require_perm(['approvals.manage', 'clients.manage'], $isClient); handle_approvals($method, request_body()); break;
        case 'revisions':     require_perm('approvals.manage'); crud('revisions', $method); break;
        case 'editing_logs':  require_perm(['editing.manage', 'production.manage']); handle_editing_logs($method, request_body()); break;
        case 'task_comments': require_perm('tasks.manage'); handle_task_comments($method, request_body()); break;
        case 'checklists':    require_perm('tasks.manage'); handle_checklists($method, request_body()); break;
        case 'expenses':      require_perm('expenses.manage'); crud('expenses', $method); break;
        case 'reminders':     require_perm('reminders.manage'); crud('reminders', $method); break;
        case 'notifications': handle_notifications($method, request_body()); break;
        case 'files':         require_perm(['files.manage', 'editing.manage'], $isClient); handle_files($method, request_body()); break;
        case 'users':         require_perm('settings.manage'); handle_users($method, request_body()); break;
        case 'settings':      require_perm('settings.manage'); handle_settings($method, request_body()); break;
        case 'reports':       require_perm('reports.view'); handle_reports(); break;
        case 'backup':        require_perm('backup.manage'); handle_backup($method, request_body()); break;
        case 'cron':          handle_cron(); break;
        default: json_fail('Unknown resource.', 404);
    }
} catch (PDOException $e) {
    error_log('VKF API: ' . $e->getMessage());
    json_fail('Database error. The operation was not completed.', 500);
}

function require_perm(string|array $perm, bool $clientOk = false): void
{
    if ($clientOk && Auth::isClient()) return;
    foreach ((array) $perm as $p) { if (Auth::can($p)) return; }
    json_fail('You do not have permission for this action.', 403);
}

/* =====================================================================
   AUTH + PROFILE
   ===================================================================== */
function handle_auth(string $method, array $body): void
{
    if ($method === 'POST' && ($body['action'] ?? '') === 'login') {
        try {
            $user = Auth::attempt((string) ($body['email'] ?? ''), (string) ($body['password'] ?? ''),
                (bool) ($body['remember'] ?? false), (bool) ($body['portal'] ?? false));
            json_out(['ok' => true, 'user' => $user]);
        } catch (RuntimeException $e) {
            json_fail($e->getMessage(), 401);
        }
    }
    if ($method === 'POST' && ($body['action'] ?? '') === 'logout') {
        Auth::logout();
        json_out(['ok' => true]);
    }
    json_fail('Unsupported auth action.', 400);
}

function handle_profile(string $method, array $body): void
{
    $id = Auth::id();
    if ($method === 'GET') {
        $u = DB::one('SELECT id, name, email, phone, theme, date_format, timezone, notif_email,
                      notif_browser, last_login_at, created_at FROM users WHERE id = ?', [$id]);
        $history = DB::all('SELECT ip_address, user_agent, success, created_at FROM user_login_history
                            WHERE user_id = ? ORDER BY created_at DESC LIMIT 20', [$id]);
        json_out(['ok' => true, 'user' => $u, 'history' => $history]);
    }
    if ($method === 'PUT') {
        $data = [];
        foreach (['name' => 120, 'phone' => 30] as $f => $max) {
            if (array_key_exists($f, $body)) $data[$f] = str_param($body, $f, $max);
        }
        if (!empty($body['theme']) && in_array($body['theme'], ['dark', 'light'], true)) $data['theme'] = $body['theme'];
        if (!empty($body['date_format'])) $data['date_format'] = str_param($body, 'date_format', 20);
        if (!empty($body['timezone'])) $data['timezone'] = str_param($body, 'timezone', 60);
        foreach (['notif_email', 'notif_browser'] as $f) {
            if (isset($body[$f])) $data[$f] = !empty($body[$f]) ? 1 : 0;
        }
        if (!empty($body['new_password'])) {
            $cur = DB::one('SELECT password_hash FROM users WHERE id = ?', [$id]);
            if (!password_verify((string) ($body['current_password'] ?? ''), $cur['password_hash'])) {
                json_fail('Current password is incorrect.');
            }
            if (strlen((string) $body['new_password']) < 8) json_fail('New password must be at least 8 characters.');
            $data['password_hash'] = password_hash((string) $body['new_password'], PASSWORD_DEFAULT);
        }
        if ($data) DB::update('users', $data, 'id = ?', [$id]);
        activity_log($id, 'profile.update', 'users', $id);
        json_out(['ok' => true]);
    }
    json_fail('Method not allowed.', 405);
}

/* =====================================================================
   GENERIC CRUD ENGINE
   ===================================================================== */
function registry(): array
{
    return [
        'clients' => [
            'perm' => 'clients.manage',
            'select' => 'c.*', 'from' => 'clients c', 'alias' => 'c',
            'search' => ['name', 'brand_name', 'email', 'phone', 'city'],
            'filters' => ['status'],
            'sort' => ['created_at', 'name'],
            'fields' => [
                'name' => ['str', true], 'brand_name' => 'str', 'email' => 'str', 'phone' => 'str',
                'whatsapp' => 'str', 'address' => 'str', 'city' => 'str', 'business_category' => 'str',
                'website' => 'str', 'instagram' => 'str', 'youtube' => 'str', 'gstin' => 'str',
                'notes' => ['str', 2000],
                'status' => ['enum', ['active', 'inactive']],
            ],
        ],
        'projects' => [
            'perm' => 'projects.manage',
            'select' => 'p.*, c.name AS client_name, c.brand_name, tm.name AS manager_name',
            'from' => 'projects p JOIN clients c ON c.id = p.client_id
                       LEFT JOIN team_members tm ON tm.id = p.manager_id',
            'alias' => 'p',
            'search' => ['p.name', 'p.project_code', 'c.name'],
            'filters' => ['p.status', 'p.priority', 'p.client_id'],
            'sort' => ['p.created_at', 'p.deadline', 'p.budget', 'p.name'],
            'fields' => [
                'name' => ['str', true], 'client_id' => ['int', true], 'description' => ['str', 4000],
                'category' => 'str', 'start_date' => 'date', 'deadline' => 'date', 'budget' => 'dec',
                'priority' => ['enum', ['low', 'medium', 'high', 'urgent']],
                'status' => ['enum', ['new', 'planning', 'scheduled', 'production', 'editing', 'review', 'revision', 'approved', 'delivered', 'completed', 'cancelled']],
                'manager_id' => 'int',
            ],
            'client_scope' => 'p.client_id',
        ],
        'videos' => [
            'perm' => 'production.manage',
            'select' => 'v.*, p.name AS project_name, c.name AS client_name, tm.name AS editor_name',
            'from' => 'videos v JOIN projects p ON p.id = v.project_id
                       LEFT JOIN clients c ON c.id = v.client_id
                       LEFT JOIN team_members tm ON tm.id = v.editor_id',
            'alias' => 'v',
            'search' => ['v.title', 'p.name', 'v.video_type'],
            'filters' => ['v.stage', 'v.editing_status', 'v.project_id', 'v.editor_id', 'v.priority'],
            'sort' => ['v.deadline', 'v.created_at', 'v.title', 'v.priority'],
            'fields' => [
                'title' => ['str', true], 'project_id' => ['int', true], 'video_type' => 'str',
                'duration_seconds' => 'int', 'aspect_ratio' => 'str', 'resolution' => 'str',
                'platform' => 'str', 'editor_id' => 'int',
                'priority' => ['enum', ['low', 'medium', 'high', 'urgent']],
                'deadline' => 'date', 'instructions' => ['str', 4000], 'editor_notes' => ['str', 4000],
                'estimated_hours' => 'dec', 'final_file_path' => 'str', 'preview_link' => 'str',
                'revision_limit' => 'int', 'extra_revision_fee' => 'dec',
                'stage' => ['enum', ['brief_received', 'script', 'shoot_planning', 'shooting', 'footage_received', 'editing', 'internal_review', 'client_review', 'revision', 'final_approval', 'export', 'delivered']],
            ],
            'client_scope' => 'v.client_id',
            'before_insert' => function (array &$data): void {
                if (empty($data['client_id']) && !empty($data['project_id'])) {
                    $data['client_id'] = (int) DB::value(
                        'SELECT client_id FROM projects WHERE id = ?', [(int) $data['project_id']]);
                }
            },
            'before_update' => function (int $id, array &$data): void {
                $stageMap = [
                    'editing' => 'in_progress', 'internal_review' => 'internal_review',
                    'client_review' => 'client_review', 'revision' => 'revision_required',
                    'final_approval' => 'client_review', 'export' => 'completed',
                    'delivered' => 'completed', 'footage_received' => 'assigned',
                    'shoot_planning' => 'assigned', 'script' => 'not_started',
                    'shooting' => 'not_started', 'brief_received' => 'not_started',
                ];
                if (isset($data['stage']) && isset($stageMap[$data['stage']])) {
                    $data['editing_status'] = $stageMap[$data['stage']];
                }
            },
        ],
        'team_members' => [
            'perm' => 'team.manage',
            'select' => 't.*', 'from' => 'team_members t', 'alias' => 't',
            'search' => ['name', 'email', 'role', 'skills'],
            'filters' => ['status', 'employment_type', 'role'],
            'sort' => ['name', 'created_at'],
            'fields' => [
                'name' => ['str', true], 'email' => 'str', 'phone' => 'str', 'role' => 'str',
                'skills' => 'str', 'joining_date' => 'date',
                'employment_type' => ['enum', ['full_time', 'part_time', 'freelancer', 'intern']],
                'payment_type' => ['enum', ['fixed', 'per_video', 'custom']],
                'salary_amount' => 'dec', 'per_video_rate' => 'dec',
                'status' => ['enum', ['active', 'inactive']],
            ],
        ],
        'tasks' => [
            'perm' => 'tasks.manage',
            'select' => 't.*, tm.name AS assignee_name, p.name AS project_name',
            'from' => 'tasks t LEFT JOIN team_members tm ON tm.id = t.assignee_id
                       LEFT JOIN projects p ON p.id = t.project_id',
            'alias' => 't',
            'search' => ['t.title', 't.description'],
            'filters' => ['t.status', 't.priority', 't.assignee_id', 't.project_id'],
            'sort' => ['t.due_date', 't.created_at', 't.priority', 't.position'],
            'fields' => [
                'title' => ['str', true], 'description' => ['str', 4000], 'project_id' => 'int',
                'video_id' => 'int', 'assignee_id' => 'int', 'due_date' => 'date',
                'priority' => ['enum', ['low', 'medium', 'high', 'urgent']],
                'status' => ['enum', ['todo', 'in_progress', 'review', 'done']],
                'position' => 'int',
            ],
            'before_update' => function (int $id, array &$data): void {
                if (($data['status'] ?? '') === 'done') $data['completed_at'] = date('Y-m-d H:i:s');
                if (isset($data['status']) && $data['status'] !== 'done') $data['completed_at'] = null;
            },
        ],
        'schedules' => [
            'perm' => 'schedule.manage',
            'select' => 's.*, p.name AS project_name, c.name AS client_name',
            'from' => 'schedules s LEFT JOIN projects p ON p.id = s.project_id
                       LEFT JOIN clients c ON c.id = s.client_id',
            'alias' => 's',
            'search' => ['s.title', 's.location'],
            'filters' => ['s.category', 's.project_id'],
            'sort' => ['s.start_at', 's.created_at'],
            'fields' => [
                'title' => ['str', true],
                'category' => ['enum', ['client_meeting', 'video_shoot', 'editing_deadline', 'review_meeting', 'payment_followup', 'final_delivery', 'team_meeting']],
                'start_at' => ['dt', true], 'end_at' => 'dt', 'location' => 'str',
                'project_id' => 'int', 'client_id' => 'int', 'notes' => ['str', 2000],
            ],
        ],
        'deliveries' => [
            'perm' => 'deliveries.manage',
            'select' => 'd.*, p.name AS project_name, c.name AS client_name, v.title AS video_title',
            'from' => 'deliveries d JOIN projects p ON p.id = d.project_id
                       LEFT JOIN clients c ON c.id = p.client_id
                       LEFT JOIN videos v ON v.id = d.video_id',
            'alias' => 'd',
            'search' => ['d.version', 'p.name', 'v.title'],
            'filters' => ['d.status', 'd.project_id'],
            'sort' => ['d.created_at', 'd.delivery_date'],
            'fields' => [
                'project_id' => ['int', true], 'video_id' => 'int',
                'version' => ['str', false, 'v1'], 'delivery_date' => 'date',
                'status' => ['enum', ['preparing', 'uploaded', 'sent', 'viewed', 'approved', 'revision_requested', 'final_delivery']],
                'file_link' => 'str', 'download_link' => 'str', 'client_notes' => ['str', 2000],
                'link_expires_at' => 'dt',
            ],
            'client_scope' => 'p.client_id',
            'before_insert' => function (array &$data): void {
                $data['access_token'] = bin2hex(random_bytes(20));
            },
        ],
        'revisions' => [
            'perm' => 'approvals.manage',
            'select' => 'r.*, v.title AS video_title',
            'from' => 'revisions r JOIN videos v ON v.id = r.video_id',
            'alias' => 'r',
            'search' => ['v.title', 'r.feedback'],
            'filters' => ['r.status', 'r.video_id'],
            'sort' => ['r.created_at'],
            'fields' => [
                'video_id' => ['int', true], 'delivery_id' => 'int', 'revision_no' => 'int',
                'feedback' => ['str', 4000], 'requested_by' => 'int',
                'status' => ['enum', ['requested', 'in_progress', 'completed']],
                'charge_applied' => 'dec',
            ],
        ],
        'expenses' => [
            'perm' => 'expenses.manage',
            'select' => 'x.*, p.name AS project_name, tm.name AS team_member_name',
            'from' => 'expenses x LEFT JOIN projects p ON p.id = x.project_id
                       LEFT JOIN team_members tm ON tm.id = x.team_member_id',
            'alias' => 'x',
            'search' => ['x.title', 'x.notes'],
            'filters' => ['x.category', 'x.payment_method', 'x.project_id'],
            'sort' => ['x.expense_date', 'x.amount', 'x.created_at'],
            'fields' => [
                'category' => ['enum', ['salary', 'freelancer', 'software', 'equipment', 'travel', 'internet', 'office_rent', 'marketing', 'transport', 'other']],
                'title' => ['str', true], 'amount' => ['dec', true], 'expense_date' => ['date', true],
                'payment_method' => ['enum', ['cash', 'upi', 'bank_transfer', 'card', 'other']],
                'project_id' => 'int', 'team_member_id' => 'int', 'notes' => ['str', 500],
            ],
        ],
        'reminders' => [
            'perm' => 'reminders.manage',
            'select' => 'r.*', 'from' => 'reminders r', 'alias' => 'r',
            'search' => ['title', 'notes'],
            'filters' => ['status', 'category'],
            'sort' => ['remind_at', 'created_at'],
            'fields' => [
                'title' => ['str', true],
                'category' => ['enum', ['shoot', 'editing_deadline', 'client_followup', 'payment', 'invoice_due', 'final_delivery', 'team_task', 'custom']],
                'remind_at' => ['dt', true],
                'repeat_rule' => ['enum', ['none', 'daily', 'weekly', 'monthly']],
                'related_type' => 'str', 'related_id' => 'int', 'notes' => ['str', 500],
                'snoozed_until' => 'dt',
                'status' => ['enum', ['pending', 'completed', 'dismissed']],
            ],
        ],
    ];
}

function crud(string $table, string $method): void
{
    $reg = registry()[$table] ?? null;
    if (!$reg) json_fail('Unknown resource.', 404);
    if (!Auth::can($reg['perm']) && !(Auth::isClient() && isset($reg['client_scope']))) {
        json_fail('You do not have permission for this action.', 403);
    }
    $id = isset($_GET['id']) ? (int) $_GET['id'] : null;

    if ($method === 'GET') { crud_list($reg, $table); return; }
    if (Auth::isClient()) json_fail('Clients have read-only access here. Use the approval actions.', 403);
    if ($method === 'POST') { crud_create($reg, $table); return; }
    if ($method === 'PUT') { if (!$id) json_fail('Missing id.'); crud_update($reg, $table, $id); return; }
    if ($method === 'DELETE') { if (!$id) json_fail('Missing id.'); crud_delete($table, $id); return; }
    json_fail('Method not allowed.', 405);
}

function crud_list(array $reg, string $table): void
{
    $where = ['1=1']; $params = [];
    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '' && !empty($reg['search'])) {
        $parts = [];
        foreach ($reg['search'] as $col) { $parts[] = "$col LIKE ?"; $params[] = "%$q%"; }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }
    foreach ($reg['filters'] as $f) {
        $alt = str_contains($f, '.') ? substr($f, strrpos($f, '.') + 1) : null;
        $v = $_GET[$f] ?? ($alt !== null ? ($_GET[$alt] ?? null) : null);
        if ($v !== null && $v !== '') { $where[] = "$f = ?"; $params[] = $v; }
    }
    if (!empty($_GET['id'])) {
        $where[] = ($reg['alias'] ?? $table) . '.id = ?';
        $params[] = (int) $_GET['id'];
    }
    if (Auth::isClient() && isset($reg['client_scope'])) {
        $where[] = $reg['client_scope'] . ' = ?';
        $params[] = Auth::clientId();
    }
    $sortWhitelist = $reg['sort'] ?? [];
    $sort = in_array($_GET['sort'] ?? '', $sortWhitelist, true) ? $_GET['sort'] : ($sortWhitelist[0] ?? 'id');
    $dir = strtolower($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = min(200, max(5, (int) ($_GET['per_page'] ?? 15)));
    $offset = ($page - 1) * $perPage;

    $whereSql = implode(' AND ', $where);
    $total = (int) DB::value("SELECT COUNT(*) FROM {$reg['from']} WHERE {$whereSql}", $params);
    $rows = DB::all("SELECT {$reg['select']} FROM {$reg['from']} WHERE {$whereSql}
                     ORDER BY {$sort} {$dir} LIMIT {$perPage} OFFSET {$offset}", $params);
    json_out(['ok' => true, 'rows' => $rows, 'total' => $total,
              'pages' => (int) ceil($total / $perPage), 'page' => $page]);
}

function crud_create(array $reg, string $table): void
{
    $data = extract_fields($reg, request_body());
    if (isset($reg['before_insert'])) $reg['before_insert']($data);
    if (in_array('created_by', get_table_cols($table), true)) $data['created_by'] = Auth::id();
    $id = DB::insert($table, $data);
    if (isset($reg['after_save'])) $reg['after_save']($id, $data);
    activity_log(Auth::id(), $table . '.create', $table, $id);
    after_write_notify($table, $data);
    json_out(['ok' => true, 'id' => $id]);
}

function crud_update(array $reg, string $table, int $id): void
{
    $data = extract_fields($reg, request_body());
    if (isset($reg['before_update'])) $reg['before_update']($id, $data);
    if (!$data) json_fail('No changes submitted.');
    DB::update($table, $data, 'id = ?', [$id]);
    if (isset($reg['after_save'])) $reg['after_save']($id, $data);
    activity_log(Auth::id(), $table . '.update', $table, $id);
    json_out(['ok' => true]);
}

function crud_delete(string $table, int $id): void
{
    DB::run("DELETE FROM `$table` WHERE id = ?", [$id]);
    activity_log(Auth::id(), $table . '.delete', $table, $id);
    json_out(['ok' => true]);
}

function request_body(): array
{
    static $body = null;
    if ($body === null) {
        $raw = file_get_contents('php://input');
        $body = json_decode($raw ?: '[]', true);
        if (!is_array($body)) $body = $_POST;
    }
    return $body;
}

function get_table_cols(string $table): array
{
    return array_column(DB::all("SHOW COLUMNS FROM `$table`"), 'Field');
}

function extract_fields(array $reg, array $body): array
{
    $data = [];
    foreach ($reg['fields'] as $name => $spec) {
        $required = false; $type = $spec;
        if (is_array($spec)) { $type = $spec[0]; $required = $spec[1] ?? false; }
        if (!array_key_exists($name, $body)) continue;
        $val = $body[$name];
        if ($required && ($val === null || $val === '')) {
            json_fail(ucfirst(str_replace('_', ' ', $name)) . ' is required.');
        }
        switch ($type) {
            case 'str':   $data[$name] = str_param($body, $name, 4000); break;
            case 'int':   $data[$name] = int_param($body, $name); break;
            case 'dec':   $data[$name] = dec_param($body, $name); break;
            case 'date':  $data[$name] = date_param($body, $name); break;
            case 'dt':    $data[$name] = datetime_param($body, $name); break;
            case 'enum':
                $allowed = $spec[1] ?? [];
                $data[$name] = in_array($val, $allowed, true) ? $val : null;
                if ($val !== null && $val !== '' && $data[$name] === null) {
                    json_fail('Invalid value for ' . str_replace('_', ' ', $name) . '.');
                }
                break;
        }
    }
    return $data;
}

function after_write_notify(string $table, array $data): void
{
    switch ($table) {
        case 'clients':
            notify_admins('new_client', 'New client added',
                ($data['name'] ?? 'A client') . ' was added to the CRM.', '?m=clients');
            break;
        case 'projects':
            notify_admins('new_project', 'New project created',
                ($data['name'] ?? 'A project') . ' was created.', '?m=projects');
            break;
        case 'schedules':
            if (in_array($data['category'] ?? '', ['video_shoot', 'final_delivery'], true)) {
                notify_admins('schedule', ucfirst(str_replace('_', ' ', (string) $data['category'])) . ' scheduled',
                    (string) ($data['title'] ?? ''), '?m=schedule');
            }
            break;
    }
}

/* =====================================================================
   LEADS + SHARED LOOKUPS
   ===================================================================== */
function leads_resource(string $method): void
{
    if ($method === 'GET') {
        crud_list([
            'perm' => 'leads.manage',
            'select' => 'l.*, u.name AS owner_name',
            'from' => 'leads l LEFT JOIN users u ON u.id = l.owner_id',
            'alias' => 'l',
            'search' => ['contact_name', 'business_name', 'email', 'phone', 'service_required'],
            'filters' => ['status', 'lead_source'],
            'sort' => ['created_at', 'follow_up_date', 'estimated_budget', 'contact_name', 'status'],
            'fields' => [],
        ], 'leads');
        return;
    }
    $body = request_body();
    if ($method === 'POST' && ($body['action'] ?? '') === 'convert') {
        $lead = DB::one('SELECT * FROM leads WHERE id = ?', [(int) ($body['id'] ?? 0)]);
        if (!$lead) json_fail('Lead not found.', 404);
        if ($lead['converted_client_id']) json_fail('Lead already converted.');
        $clientId = DB::transaction(function () use ($lead) {
            $clientId = DB::insert('clients', [
                'name' => $lead['contact_name'],
                'brand_name' => $lead['business_name'],
                'email' => $lead['email'],
                'phone' => $lead['phone'],
                'whatsapp' => $lead['whatsapp'] ?: $lead['phone'],
                'business_category' => $lead['service_required'],
                'notes' => $lead['notes'] ? 'Converted from lead. ' . $lead['notes'] : 'Converted from lead.',
                'created_by' => Auth::id(),
            ]);
            DB::update('leads', ['status' => 'converted', 'converted_client_id' => $clientId], 'id = ?', [$lead['id']]);
            DB::insert('lead_history', ['lead_id' => (int) $lead['id'], 'user_id' => Auth::id(),
                'action' => 'Converted to client', 'notes' => 'Client #' . $clientId]);
            return $clientId;
        });
        notify_admins('new_client', 'Lead converted', $lead['contact_name'] . ' is now a client.', '?m=clients');
        activity_log(Auth::id(), 'lead.convert', 'leads', (int) $lead['id']);
        json_out(['ok' => true, 'client_id' => $clientId]);
    }
    $reg = [
        'perm' => 'leads.manage',
        'select' => 'l.*', 'from' => 'leads l', 'alias' => 'l',
        'search' => [], 'filters' => [], 'sort' => ['created_at'],
        'fields' => [
            'contact_name' => ['str', true], 'business_name' => 'str', 'phone' => 'str',
            'whatsapp' => 'str', 'email' => 'str', 'service_required' => 'str',
            'estimated_budget' => 'dec', 'lead_source' => 'str', 'notes' => ['str', 2000],
            'status' => ['enum', ['new', 'contacted', 'interested', 'quotation_sent', 'negotiation', 'converted', 'lost']],
            'follow_up_date' => 'date', 'owner_id' => 'int',
        ],
    ];
    if ($method === 'POST') { crud_create($reg, 'leads'); return; }
    if ($method === 'PUT') { crud_update($reg, 'leads', (int) ($_GET['id'] ?? 0)); return; }
    if ($method === 'DELETE') { crud_delete('leads', (int) ($_GET['id'] ?? 0)); return; }
    json_fail('Method not allowed.', 405);
}

function handle_lead_history(string $method): void
{
    $leadId = (int) ($_GET['lead_id'] ?? 0);
    if ($method === 'GET') {
        $rows = DB::all('SELECT lh.*, u.name AS user_name FROM lead_history lh
                         LEFT JOIN users u ON u.id = lh.user_id
                         WHERE lh.lead_id = ? ORDER BY lh.created_at DESC', [$leadId]);
        json_out(['ok' => true, 'rows' => $rows]);
        return;
    }
    if ($method === 'POST') {
        $body = request_body();
        $action = str_param($body, 'action_text', 120) ?: str_param($body, 'action', 120);
        if (!$leadId || !$action) json_fail('Lead and action are required.');
        $id = DB::insert('lead_history', ['lead_id' => $leadId, 'user_id' => Auth::id(),
            'action' => $action, 'notes' => str_param($body, 'notes', 500)]);
        activity_log(Auth::id(), 'lead.note', 'leads', $leadId);
        json_out(['ok' => true, 'id' => $id]);
    }
    json_fail('Method not allowed.', 405);
}

function handle_project_services(string $method, array $body): void
{
    if ($method === 'GET') {
        $rows = DB::all('SELECT ps.* FROM project_services ps
                         WHERE ps.project_id = ? ORDER BY ps.sort_order, ps.id',
            [(int) ($_GET['project_id'] ?? 0)]);
        json_out(['ok' => true, 'rows' => $rows]);
        return;
    }
    if ($method === 'POST') {
        $projectId = int_param($body, 'project_id');
        $name = str_param($body, 'service_name', 120);
        if (!$projectId || !$name) json_fail('Project and service name are required.');
        $id = DB::insert('project_services', [
            'project_id' => $projectId, 'service_name' => $name,
            'quantity' => max(1, int_param($body, 'quantity') ?? 1),
            'rate' => dec_param($body, 'rate') ?? 0,
        ]);
        activity_log(Auth::id(), 'project.service.add', 'projects', $projectId);
        json_out(['ok' => true, 'id' => $id]);
    }
    if ($method === 'DELETE') {
        DB::run('DELETE FROM project_services WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
        json_out(['ok' => true]);
    }
    json_fail('Method not allowed.', 405);
}

function handle_quotation_items(string $method): void
{
    if ($method === 'GET') {
        $rows = DB::all('SELECT qi.* FROM quotation_items qi
                         WHERE qi.quotation_id = ? ORDER BY qi.sort_order, qi.id',
            [(int) ($_GET['quotation_id'] ?? 0)]);
        json_out(['ok' => true, 'rows' => $rows]);
        return;
    }
    json_fail('Method not allowed.', 405);
}

function handle_invoice_items(string $method): void
{
    if ($method === 'GET') {
        $rows = DB::all('SELECT ii.* FROM invoice_items ii
                         WHERE ii.invoice_id = ? ORDER BY ii.sort_order, ii.id',
            [(int) ($_GET['invoice_id'] ?? 0)]);
        json_out(['ok' => true, 'rows' => $rows]);
        return;
    }
    json_fail('Method not allowed.', 405);
}

function handle_activity(): void
{
    $rows = DB::all('SELECT a.*, u.name AS user_name FROM activity_logs a
                     LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 50');
    json_out(['ok' => true, 'rows' => $rows]);
}

function handle_search(): void
{
    $q = trim((string) ($_GET['q'] ?? ''));
    if (mb_strlen($q) < 2) json_out(['ok' => true, 'groups' => []]);
    $like = "%$q%";
    $groups = [];
    $add = function (string $label, array $rows, string $urlBase) use (&$groups) {
        if ($rows) $groups[] = ['label' => $label, 'items' => array_map(
            fn($r) => ['title' => $r['title'], 'sub' => $r['sub'] ?? null, 'url' => $urlBase . $r['id']], $rows)];
    };
    if (Auth::can('clients.manage')) {
        $add('Clients', DB::all("SELECT id, name AS title, brand_name AS sub FROM clients
            WHERE name LIKE ? OR brand_name LIKE ? LIMIT 5", [$like, $like]), '../modules/clients/index.php?id=');
    }
    if (Auth::can('projects.manage')) {
        $add('Projects', DB::all("SELECT p.id, p.name AS title, c.name AS sub FROM projects p
            JOIN clients c ON c.id = p.client_id WHERE p.name LIKE ? OR p.project_code LIKE ? LIMIT 5", [$like, $like]),
            '../modules/projects/index.php?id=');
    }
    if (Auth::can('production.manage')) {
        $add('Videos', DB::all("SELECT id, title AS title, video_type AS sub FROM videos
            WHERE title LIKE ? LIMIT 5", [$like]), '../modules/production/index.php?id=');
    }
    if (Auth::can('invoices.manage')) {
        $add('Invoices', DB::all("SELECT i.id, i.invoice_no AS title, c.name AS sub FROM invoices i
            JOIN clients c ON c.id = i.client_id WHERE i.invoice_no LIKE ? LIMIT 5", [$like]),
            '../modules/invoices/index.php?id=');
    }
    if (Auth::can('quotations.manage')) {
        $add('Quotations', DB::all("SELECT q.id, q.quotation_no AS title, c.name AS sub FROM quotations q
            JOIN clients c ON c.id = q.client_id WHERE q.quotation_no LIKE ? LIMIT 5", [$like]),
            '../modules/quotations/index.php?id=');
    }
    if (Auth::can('leads.manage')) {
        $add('Leads', DB::all("SELECT id, contact_name AS title, business_name AS sub FROM leads
            WHERE contact_name LIKE ? OR business_name LIKE ? LIMIT 5", [$like, $like]),
            '../modules/leads/index.php?id=');
    }
    json_out(['ok' => true, 'groups' => $groups]);
}

function handle_options(): void
{
    json_out(['ok' => true,
        'clients' => DB::all('SELECT id, name FROM clients ORDER BY name'),
        'projects' => DB::all('SELECT id, name, client_id FROM projects ORDER BY name'),
        'team' => DB::all('SELECT id, name, role FROM team_members WHERE status = "active" ORDER BY name'),
        'videos' => DB::all('SELECT id, title, project_id FROM videos ORDER BY title'),
        'invoices' => DB::all('SELECT id, invoice_no, balance, client_id FROM invoices WHERE status NOT IN ("paid","cancelled") ORDER BY invoice_no'),
        'quotations' => DB::all('SELECT id, quotation_no, client_id FROM quotations ORDER BY quotation_no'),
        'leads' => DB::all('SELECT id, contact_name FROM leads WHERE status != "converted" ORDER BY contact_name'),
    ]);
}

function portal_list(string $kind): void
{
    $cid = Auth::clientId();
    if (!$cid) json_fail('No client profile linked to this account.', 403);
    switch ($kind) {
        case 'invoices':
            $rows = DB::all('SELECT i.*, c.name AS client_name FROM invoices i JOIN clients c ON c.id = i.client_id
                             WHERE i.client_id = ? AND i.status != "draft" ORDER BY i.issue_date DESC', [$cid]);
            break;
        case 'payments':
            $rows = DB::all('SELECT p.*, c.name AS client_name, i.invoice_no FROM payments p
                             JOIN clients c ON c.id = p.client_id LEFT JOIN invoices i ON i.id = p.invoice_id
                             WHERE p.client_id = ? ORDER BY p.payment_date DESC', [$cid]);
            break;
        case 'quotations':
            $rows = DB::all('SELECT q.*, c.name AS client_name FROM quotations q JOIN clients c ON c.id = q.client_id
                             WHERE q.client_id = ? AND q.status != "draft" ORDER BY q.issue_date DESC', [$cid]);
            break;
        default:
            $rows = [];
    }
    json_out(['ok' => true, 'rows' => $rows, 'total' => count($rows), 'pages' => 1, 'page' => 1]);
}
