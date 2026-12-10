<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';

/**
 * Token-based delivery review page. Shared with clients who do not have a
 * portal account. The token identifies exactly one delivery; nothing else
 * about the client or account is exposed.
 */

Auth::startSession();
$token = (string) ($_GET['token'] ?? '');
$d = $token !== '' ? DB::one(
    'SELECT d.*, v.title AS video_title, p.name AS project_name, c.name AS client_name
     FROM deliveries d JOIN projects p ON p.id = d.project_id
     JOIN clients c ON c.id = p.client_id
     LEFT JOIN videos v ON v.id = d.video_id
     WHERE d.access_token = ?', [$token]) : null;
$expired = $d && $d['link_expires_at'] && strtotime($d['link_expires_at']) < time();
$msg = '';
if ($d && !$expired && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(Auth::csrfToken(), (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(419); exit('Session expired. Please reload.');
    }
    $decision = $_POST['decision'] === 'approved' ? 'approved' : 'revision_requested';
    $feedback = trim((string) ($_POST['feedback'] ?? ''));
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
                $v = DB::one('SELECT revision_count, revision_limit, extra_revision_fee FROM videos WHERE id = ?', [$d['video_id']]);
                $count = (int) $v['revision_count'] + 1;
                $charge = $count > (int) $v['revision_limit'] ? (float) $v['extra_revision_fee'] : 0;
                DB::update('videos', ['stage' => 'revision', 'editing_status' => 'revision_required',
                    'revision_count' => $count], 'id = ?', [$d['video_id']]);
                DB::insert('revisions', [
                    'video_id' => (int) $d['video_id'], 'delivery_id' => (int) $d['id'],
                    'revision_no' => $count, 'feedback' => $feedback ?: null,
                    'requested_by' => null, 'charge_applied' => $charge,
                ]);
            }
        }
    });
    if ($decision !== 'approved' && $d['video_id']) {
        DB::update('videos', ['stage' => 'revision'], 'id = ?', [$d['video_id']]);
    }
    notify_admins('approval', $decision === 'approved' ? 'Video approved' : 'Revision requested',
        ($d['video_title'] ?: 'A delivery') . ' — via secure review link.', '?m=approvals');
    $msg = $decision === 'approved'
        ? 'Thank you! Your approval has been recorded.'
        : 'Revision requested. The team will get back to you shortly.';
}
$csrf = Auth::csrfToken();
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Video Review · <?= e(setting('business_name', 'VK.Frames')) ?></title>
<link rel="stylesheet" href="../assets/css/app.css">
</head>
<body>
<div style="max-width:760px;margin:0 auto;padding:30px 18px 60px">
<?php if (!$d): ?>
  <div class="card"><div class="empty-state"><div class="es-icon">🔒</div>
    This review link is invalid or has been removed. Please contact us for a fresh link.</div></div>
<?php elseif ($expired): ?>
  <div class="card"><div class="empty-state"><div class="es-icon">⏳</div>
    This review link expired on <?= e(fmt_datetime($d['link_expires_at'])) ?>. Please contact us for a fresh link.</div></div>
<?php else: ?>
  <div class="hero-card">
    <small style="letter-spacing:2px;text-transform:uppercase;opacity:.8"><?= e(setting('business_name', 'VK.Frames')) ?> · Video Review</small>
    <h1 style="font-size:28px;margin-top:6px"><?= e($d['video_title'] ?: $d['project_name']) ?></h1>
    <p style="opacity:.85;margin:4px 0 0">For <?= e($d['client_name']) ?> · version <?= e($d['version']) ?></p>
  </div>

  <?php if ($msg): ?>
    <div class="card" style="border-left:4px solid var(--success)"><strong><?= e($msg) ?></strong></div>
  <?php endif; ?>

  <?php if ($d['client_notes']): ?><p class="muted"><?= e($d['client_notes']) ?></p><?php endif; ?>

  <div class="card">
    <div class="card-head"><h2>Watch this version</h2></div>
    <?php if ($d['file_link']): ?>
      <p><a class="btn btn-primary" href="<?= e($d['file_link']) ?>" target="_blank" rel="noopener">▶ Open video</a></p>
    <?php else: ?>
      <p class="muted">No file link was attached — please use the version shared directly with you.</p>
    <?php endif; ?>
  </div>

  <?php if (!in_array($d['status'], ['approved', 'final_delivery'], true)): ?>
  <div class="card">
    <div class="card-head"><h2>Your decision</h2></div>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
      <div class="field"><label for="feedback">Feedback (required when requesting changes)</label>
        <textarea id="feedback" name="feedback" placeholder="Tell us what you would like changed…"></textarea></div>
      <div class="page-actions">
        <button class="btn btn-success" type="submit" name="decision" value="approved">✓ Approve</button>
        <button class="btn btn-danger" type="submit" name="decision" value="revision_requested">↺ Request revision</button>
      </div>
    </form>
  </div>
  <?php else: ?>
    <div class="card" style="text-align:center"><span class="badge green" style="font-size:14px">
      <?= $d['status'] === 'final_delivery' ? 'Final delivery' : 'Approved' ?></span></div>
  <?php endif; ?>

  <p style="text-align:center;margin-top:24px">
    <a class="link-btn" href="<?= e(rtrim(app_base_url(), '/')) ?>/client-portal/login.php">Client portal sign-in →</a></p>
<?php endif; ?>
</div>
</body>
</html>
