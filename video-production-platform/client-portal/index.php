<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/_portal.php';

$u = portal_user();
$cid = Auth::clientId();

$projects = DB::all('SELECT * FROM projects WHERE client_id = ? ORDER BY created_at DESC', [$cid]);
$active = array_filter($projects, fn($p) => !in_array($p['status'], ['completed', 'cancelled'], true));
$videos = DB::all('SELECT v.*, p.name AS project_name FROM videos v JOIN projects p ON p.id = v.project_id
                   WHERE v.client_id = ? ORDER BY v.deadline ASC', [$cid]);
$invoices = DB::all('SELECT * FROM invoices WHERE client_id = ? AND status != "draft" ORDER BY issue_date DESC', [$cid]);
$balance = array_sum(array_column(array_filter($invoices, fn($i) => !in_array($i['status'], ['paid', 'cancelled'], true)), 'balance'));
$paid = array_sum(array_column($invoices, 'amount_paid'));
$upcoming = DB::all('SELECT s.* FROM schedules s WHERE s.client_id = ? AND s.start_at >= NOW() ORDER BY s.start_at LIMIT 5', [$cid]);
$pendingApprovals = DB::all('SELECT d.*, v.title AS video_title FROM deliveries d
    JOIN projects p ON p.id = d.project_id LEFT JOIN videos v ON v.id = d.video_id
    WHERE p.client_id = ? AND d.status IN ("sent","viewed","uploaded") ORDER BY d.created_at DESC', [$cid]);

portal_header('Overview', 'index');
?>
<div class="page-head">
  <div><h1>Welcome, <?= e(explode(' ', $u['name'])[0]) ?></h1>
    <p class="subtitle">Your projects, videos and billing — all in one place.</p></div>
  <?php portal_contact_button(); ?>
</div>

<?php if ($pendingApprovals): ?>
<div class="card" style="border-left:4px solid var(--accent)">
  <div class="card-head"><h2><?= count($pendingApprovals) ?> video<?= count($pendingApprovals) > 1 ? 's' : '' ?> awaiting your review</h2></div>
  <?php foreach ($pendingApprovals as $d): ?>
    <div class="split" style="align-items:center;padding:9px 0;border-bottom:1px solid var(--border)">
      <span><strong><?= e($d['video_title'] ?: $d['version']) ?></strong>
        <small class="muted" style="display:block">Delivered <?= e(fmt_date($d['delivery_date'])) ?></small></span>
      <a class="btn btn-primary" href="deliveries.php#d<?= (int) $d['id'] ?>">Review & approve →</a>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="kpi-grid">
  <div class="kpi"><div class="kpi-label">Total Projects</div><div class="kpi-value"><?= count($projects) ?></div></div>
  <div class="kpi success"><div class="kpi-label">Active Projects</div><div class="kpi-value"><?= count($active) ?></div></div>
  <div class="kpi"><div class="kpi-label">Videos</div><div class="kpi-value"><?= count($videos) ?></div></div>
  <div class="kpi <?= $balance > 0 ? 'warning' : 'success' ?>">
    <div class="kpi-label">Outstanding Balance</div><div class="kpi-value"><?= e(money($balance)) ?></div></div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Your projects</h2></div>
    <?php if (!$projects): ?><p class="muted">No projects yet.</p><?php endif; ?>
    <?php foreach (array_slice($projects, 0, 6) as $p): ?>
      <div style="padding:10px 0;border-bottom:1px solid var(--border)">
        <div class="split" style="justify-content:space-between;align-items:center">
          <strong><?= e($p['name']) ?></strong><?= e(badge_html($p['status'])) ?>
        </div>
        <small class="muted">Deadline <?= e(fmt_date($p['deadline'])) ?></small>
      </div>
    <?php endforeach; ?>
    <p style="margin-top:12px"><a href="projects.php">All projects →</a></p>
  </div>
  <div class="card">
    <div class="card-head"><h2>Upcoming schedule</h2></div>
    <?php if (!$upcoming): ?><p class="muted">Nothing scheduled right now.</p><?php endif; ?>
    <?php foreach ($upcoming as $s): ?>
      <div style="padding:9px 0;border-bottom:1px solid var(--border)">
        <strong><?= e($s['title']) ?></strong><br>
        <small class="muted"><?= e(fmt_datetime($s['start_at'])) ?></small>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <div class="card-head"><h2>Video progress</h2><a class="link-btn" href="deliveries.php">Review videos →</a></div>
  <div class="table-wrap"><table class="data">
    <thead><tr><th>Video</th><th>Project</th><th>Stage</th><th>Progress</th></tr></thead><tbody>
    <?php
    $STAGES = ['brief_received','script','shoot_planning','shooting','footage_received','editing','internal_review','client_review','revision','final_approval','export','delivered'];
    foreach (array_slice($videos, 0, 8) as $v):
        $i = array_search($v['stage'], $STAGES, true);
        $pct = $i === false ? 0 : round((($i + 1) / count($STAGES)) * 100);
    ?>
    <tr><td><strong><?= e($v['title']) ?></strong></td><td><?= e($v['project_name']) ?></td>
      <td><?= e(ucwords(str_replace('_', ' ', $v['stage']))) ?></td>
      <td style="min-width:140px"><div class="progress thin"><span style="width:<?= $pct ?>%"></span></div></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<?php
portal_footer();

/** Server-rendered badge (mirrors the JS badge styles). */
function badge_html(string $value): string
{
    $map = ['completed' => 'green', 'paid' => 'green', 'delivered' => 'green', 'approved' => 'green',
        'new' => 'cream', 'planning' => 'amber', 'scheduled' => 'amber', 'production' => 'amber',
        'editing' => 'amber', 'review' => 'amber', 'revision' => 'red', 'overdue' => 'red', 'sent' => 'amber'];
    $cls = $map[$value] ?? 'gray';
    return '<span class="badge ' . $cls . '">' . e(ucwords(str_replace('_', ' ', $value))) . '</span>';
}
