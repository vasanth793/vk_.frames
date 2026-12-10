<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/_portal.php';

$u = portal_user();
$cid = Auth::clientId();
$done = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(Auth::csrfToken(), (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(419); exit('Session expired. Please reload.');
    }
    $deliveryId = (int) ($_POST['delivery_id'] ?? 0);
    $decision = $_POST['decision'] === 'approved' ? 'approved' : 'revision_requested';
    $feedback = trim((string) ($_POST['feedback'] ?? ''));
    // ownership check: the delivery must belong to this client's project
    $own = DB::value('SELECT COUNT(*) FROM deliveries d JOIN projects p ON p.id = d.project_id
                      WHERE d.id = ? AND p.client_id = ?', [$deliveryId, $cid]);
    if ($own) {
        $body = ['delivery_id' => $deliveryId, 'decision' => $decision, 'feedback' => $feedback];
        require_api_approval($body);
        $done = $decision === 'approved'
            ? 'Thank you! The video is approved and moves to final export.'
            : 'Revision requested. Our team has been notified with your feedback.';
    }
}

/** Invoke the same approval workflow the staff API uses. */
function require_api_approval(array $body): void
{
    $deliveryId = (int) $body['delivery_id'];
    $decision = $body['decision'];
    $feedback = $body['feedback'] ?? null;
    $d = DB::one('SELECT d.id, d.video_id, p.client_id, v.revision_count, v.revision_limit,
                  v.extra_revision_fee, v.title AS video_title
                  FROM deliveries d JOIN projects p ON p.id = d.project_id
                  LEFT JOIN videos v ON v.id = d.video_id WHERE d.id = ?', [$deliveryId]);
    if (!$d) return;
    DB::transaction(function () use ($d, $decision, $feedback) {
        DB::insert('approvals', [
            'delivery_id' => (int) $d['id'], 'client_id' => (int) $d['client_id'],
            'decision' => $decision, 'feedback' => $feedback ?: null,
            'decided_at' => date('Y-m-d H:i:s'),
        ]);
        if ($decision === 'approved') {
            DB::update('deliveries', ['status' => 'approved'], 'id = ?', [$d['id']]);
            if ($d['video_id']) {
                DB::update('videos', ['stage' => 'final_approval', 'editing_status' => 'client_review'], 'id = ?', [$d['video_id']]);
            }
        } else {
            DB::update('deliveries', ['status' => 'revision_requested'], 'id = ?', [$d['id']]);
            if ($d['video_id']) {
                $count = (int) $d['revision_count'] + 1;
                $charge = $count > (int) $d['revision_limit'] ? (float) $d['extra_revision_fee'] : 0;
                DB::update('videos', ['stage' => 'revision', 'editing_status' => 'revision_required',
                    'revision_count' => $count], 'id = ?', [$d['video_id']]);
                DB::insert('revisions', [
                    'video_id' => (int) $d['video_id'], 'delivery_id' => (int) $d['id'],
                    'revision_no' => $count, 'feedback' => $feedback ?: null,
                    'requested_by' => Auth::id(), 'charge_applied' => $charge,
                ]);
            }
        }
    });
    notify_admins('approval', $decision === 'approved' ? 'Video approved' : 'Revision requested',
        ($d['video_title'] ?: 'A delivery') . ' — action from the client portal.', '?m=approvals');
    activity_log(Auth::id(), 'portal.' . $decision, 'deliveries', $deliveryId);
}

$deliveries = DB::all('SELECT d.*, v.title AS video_title, p.name AS project_name
    FROM deliveries d JOIN projects p ON p.id = d.project_id
    LEFT JOIN videos v ON v.id = d.video_id
    WHERE p.client_id = ? AND d.status != "preparing"
    ORDER BY d.created_at DESC', [$cid]);

portal_header('Videos & Approvals', 'deliveries');
?>
<div class="page-head">
  <div><h1>Videos & Approvals</h1><p class="subtitle">Review each version, approve it, or request changes.</p></div>
  <?php portal_contact_button(); ?>
</div>

<?php if ($done): ?>
  <div class="card" style="border-left:4px solid var(--success)"><strong><?= e($done) ?></strong></div>
<?php endif; ?>

<?php if (!$deliveries): ?>
  <div class="card"><div class="empty-state"><div class="es-icon">📼</div>No videos have been shared with you yet.</div></div>
<?php endif; ?>

<?php foreach ($deliveries as $d): ?>
<div class="card hoverable" id="d<?= (int) $d['id'] ?>">
  <div class="card-head">
    <div><h2><?= e($d['video_title'] ?: $d['project_name']) ?> <small class="muted">(<?= e($d['version']) ?>)</small></h2>
      <small class="muted"><?= e($d['project_name']) ?> · delivered <?= e(fmt_date($d['delivery_date'])) ?></small></div>
    <div>
      <?php
      $smap = ['sent' => 'amber', 'viewed' => 'amber', 'approved' => 'green',
               'revision_requested' => 'red', 'final_delivery' => 'green', 'uploaded' => 'gray'];
      $scls = $smap[$d['status']] ?? 'gray';
      $slabel = ['sent' => 'Sent to you', 'viewed' => 'Viewed', 'approved' => 'Approved',
                 'revision_requested' => 'Revision requested', 'final_delivery' => 'Final delivery', 'uploaded' => 'Uploaded'][$d['status']] ?? $d['status'];
      ?>
      <span class="badge <?= $scls ?>"><?= e($slabel) ?></span>
    </div>
  </div>
  <?php if ($d['client_notes']): ?><p class="muted"><?= e($d['client_notes']) ?></p><?php endif; ?>
  <?php if ($d['file_link'] && in_array($d['status'], ['sent', 'viewed', 'uploaded', 'revision_requested'], true)): ?>
    <p><a class="btn btn-outline" href="<?= e($d['file_link']) ?>" target="_blank" rel="noopener">▶ Watch / download this version</a></p>
  <?php elseif ($d['download_link'] && $d['status'] === 'final_delivery'): ?>
    <p><a class="btn btn-outline" href="<?= e($d['download_link']) ?>" target="_blank" rel="noopener">⬇ Download final files</a></p>
  <?php endif; ?>
  <?php if (in_array($d['status'], ['sent', 'viewed', 'uploaded', 'revision_requested'], true)): ?>
  <form method="post" style="margin-top:10px">
    <input type="hidden" name="csrf_token" value="<?= e(Auth::csrfToken()) ?>">
    <input type="hidden" name="delivery_id" value="<?= (int) $d['id'] ?>">
    <div class="field"><label for="fb<?= (int) $d['id'] ?>">Your feedback (required when requesting changes)</label>
      <textarea id="fb<?= (int) $d['id'] ?>" name="feedback" placeholder="e.g. Please make the intro 2 seconds shorter and warm up the colors."></textarea></div>
    <div class="page-actions">
      <button class="btn btn-success" type="submit" name="decision" value="approved">✓ Approve this version</button>
      <button class="btn btn-danger" type="submit" name="decision" value="revision_requested">↺ Request revision</button>
    </div>
  </form>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php portal_footer(); ?>
