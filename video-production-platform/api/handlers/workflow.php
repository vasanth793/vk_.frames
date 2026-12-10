<?php
declare(strict_types=1);

/**
 * Workflow handlers: client approvals & revisions, editing time logs,
 * task comments and checklists.
 */

/* =====================================================================
   APPROVALS (client + staff)
   ===================================================================== */
function handle_approvals(string $method, array $body): void
{
    $isClient = Auth::isClient();
    if ($method === 'GET') {
        crud_list([
            'perm' => 'approvals.manage',
            'select' => 'a.*, d.version, c.name AS client_name, v.title AS video_title',
            'from' => 'approvals a JOIN deliveries d ON d.id = a.delivery_id
                       JOIN clients c ON c.id = a.client_id
                       LEFT JOIN videos v ON v.id = d.video_id',
            'alias' => 'a',
            'search' => ['v.title', 'c.name'],
            'filters' => ['a.decision'],
            'sort' => ['a.created_at'],
            'fields' => [],
        ], 'approvals');
        return;
    }
    if ($method !== 'POST') json_fail('Method not allowed.', 405);

    $deliveryId = (int) ($body['delivery_id'] ?? 0);
    $decision = $body['decision'] ?? '';
    $feedback = str_param($body, 'feedback', 4000);
    if (!in_array($decision, ['approved', 'revision_requested'], true)) json_fail('Invalid decision.');
    $d = DB::one('SELECT d.id, d.video_id, p.client_id, v.revision_count, v.revision_limit,
                  v.extra_revision_fee, v.title AS video_title
                  FROM deliveries d JOIN projects p ON p.id = d.project_id
                  LEFT JOIN videos v ON v.id = d.video_id WHERE d.id = ?', [$deliveryId]);
    if (!$d) json_fail('Delivery not found.', 404);
    if ($isClient && (int) $d['client_id'] !== Auth::clientId()) json_fail('This delivery is not yours.', 403);
    if (!$isClient && !Auth::can('approvals.manage')) json_fail('Permission denied.', 403);

    DB::transaction(function () use ($d, $decision, $feedback) {
        DB::insert('approvals', [
            'delivery_id' => (int) $d['id'], 'client_id' => (int) $d['client_id'],
            'decision' => $decision, 'feedback' => $feedback,
            'decided_at' => date('Y-m-d H:i:s'),
        ]);
        if ($decision === 'approved') {
            DB::update('deliveries', ['status' => 'approved'], 'id = ?', [$d['id']]);
            if ($d['video_id']) {
                DB::update('videos', ['stage' => 'final_approval', 'editing_status' => 'client_review'],
                    'id = ?', [$d['video_id']]);
            }
            notify_admins('approval', 'Video approved',
                'Client approved ' . ($d['video_title'] ?? 'a delivery') . '.', '?m=approvals');
        } else {
            DB::update('deliveries', ['status' => 'revision_requested'], 'id = ?', [$d['id']]);
            if ($d['video_id']) {
                $count = (int) $d['revision_count'] + 1;
                $charge = $count > (int) $d['revision_limit'] ? (float) $d['extra_revision_fee'] : 0;
                DB::update('videos', ['stage' => 'revision', 'editing_status' => 'revision_required',
                    'revision_count' => $count], 'id = ?', [$d['video_id']]);
                DB::insert('revisions', [
                    'video_id' => (int) $d['video_id'], 'delivery_id' => (int) $d['id'],
                    'revision_no' => $count, 'feedback' => $feedback,
                    'requested_by' => Auth::id(), 'charge_applied' => $charge,
                ]);
                notify_admins('revision', 'Revision requested',
                    'Revision ' . $count . ' on ' . ($d['video_title'] ?? 'video')
                    . ($charge > 0 ? ' — extra revision fee ' . money($charge) . ' applies.' : '.'),
                    '?m=editing');
            }
        }
    });
    activity_log(Auth::id(), 'approval.' . $decision, 'deliveries', $deliveryId);
    json_out(['ok' => true]);
}

/* =====================================================================
   EDITING TIME LOGS
   ===================================================================== */
function handle_editing_logs(string $method, array $body): void
{
    if ($method === 'GET') {
        $rows = DB::all('SELECT el.*, tm.name AS editor_name FROM editing_logs el
                         LEFT JOIN team_members tm ON tm.id = el.editor_id
                         WHERE el.video_id = ? ORDER BY el.log_date DESC, el.id DESC',
            [(int) ($_GET['video_id'] ?? 0)]);
        json_out(['ok' => true, 'rows' => $rows]);
        return;
    }
    if ($method === 'POST') {
        $videoId = int_param($body, 'video_id');
        $hours = dec_param($body, 'hours');
        if (!$videoId || !$hours || $hours <= 0) json_fail('Video and positive hours are required.');
        DB::transaction(function () use ($body, $videoId, $hours) {
            DB::insert('editing_logs', [
                'video_id' => $videoId, 'editor_id' => int_param($body, 'editor_id') ?: null,
                'hours' => $hours, 'note' => str_param($body, 'note', 500),
                'log_date' => date_param($body, 'log_date') ?? date('Y-m-d'),
            ]);
            DB::run('UPDATE videos SET actual_hours = COALESCE(actual_hours,0) + ? WHERE id = ?', [$hours, $videoId]);
        });
        activity_log(Auth::id(), 'editing_log.create', 'videos', $videoId);
        json_out(['ok' => true]);
    }
    json_fail('Method not allowed.', 405);
}

/* =====================================================================
   TASK COMMENTS & CHECKLISTS
   ===================================================================== */
function handle_task_comments(string $method, array $body): void
{
    if ($method === 'GET') {
        $rows = DB::all('SELECT tc.*, u.name AS user_name FROM task_comments tc
                         LEFT JOIN users u ON u.id = tc.user_id
                         WHERE tc.task_id = ? ORDER BY tc.created_at ASC', [(int) ($_GET['task_id'] ?? 0)]);
        json_out(['ok' => true, 'rows' => $rows]);
        return;
    }
    if ($method === 'POST') {
        $taskId = int_param($body, 'task_id');
        $comment = str_param($body, 'comment', 4000);
        if (!$taskId || !$comment) json_fail('Task and comment are required.');
        $cid = DB::insert('task_comments', ['task_id' => $taskId, 'user_id' => Auth::id(), 'comment' => $comment]);
        activity_log(Auth::id(), 'task.comment', 'tasks', $taskId);
        json_out(['ok' => true, 'id' => $cid]);
        return;
    }
    json_fail('Method not allowed.', 405);
}

function handle_checklists(string $method, array $body): void
{
    if ($method === 'GET') {
        $rows = DB::all('SELECT * FROM task_checklists WHERE task_id = ? ORDER BY id',
            [(int) ($_GET['task_id'] ?? 0)]);
        json_out(['ok' => true, 'rows' => $rows]);
        return;
    }
    if ($method === 'POST') {
        $taskId = int_param($body, 'task_id');
        $item = str_param($body, 'item', 255);
        if (!$taskId || !$item) json_fail('Task and item are required.');
        $cid = DB::insert('task_checklists', ['task_id' => $taskId, 'item' => $item]);
        json_out(['ok' => true, 'id' => $cid]);
        return;
    }
    if ($method === 'PUT') {
        DB::update('task_checklists', ['is_done' => !empty($body['is_done']) ? 1 : 0],
            'id = ?', [(int) ($_GET['id'] ?? 0)]);
        json_out(['ok' => true]);
        return;
    }
    if ($method === 'DELETE') {
        DB::run('DELETE FROM task_checklists WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
        json_out(['ok' => true]);
        return;
    }
    json_fail('Method not allowed.', 405);
}
