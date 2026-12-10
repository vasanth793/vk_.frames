<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/_portal.php';

$u = portal_user();
$cid = Auth::clientId();
$projects = DB::all('SELECT * FROM projects WHERE client_id = ? ORDER BY created_at DESC', [$cid]);
$videos = DB::all('SELECT v.*, p.name AS project_name FROM videos v JOIN projects p ON p.id = v.project_id
                   WHERE v.client_id = ? ORDER BY v.deadline ASC', [$cid]);
$byProject = [];
foreach ($videos as $v) $byProject[$v['project_id']][] = $v;

portal_header('My Projects', 'projects');
?>
<div class="page-head">
  <div><h1>My Projects</h1><p class="subtitle">Progress on every project we are producing for you.</p></div>
  <?php portal_contact_button(); ?>
</div>

<?php if (!$projects): ?>
  <div class="card"><div class="empty-state"><div class="es-icon">🎬</div>No projects yet — we are probably setting your first one up.</div></div>
<?php endif; ?>

<?php foreach ($projects as $p): ?>
<div class="card hoverable">
  <div class="card-head">
    <div><h2><?= e($p['name']) ?></h2>
      <small class="muted"><?= e($p['category'] ?: 'Video project') ?> · Deadline <?= e(fmt_date($p['deadline'])) ?></small></div>
    <div><?= e(badge_html($p['status'])) ?></div>
  </div>
  <?php if ($p['description']): ?><p class="muted"><?= e($p['description']) ?></p><?php endif; ?>
  <?php $vs = $byProject[$p['id']] ?? []; ?>
  <?php if ($vs): ?>
  <div class="table-wrap"><table class="data">
    <thead><tr><th>Video</th><th>Type</th><th>Stage</th><th>Progress</th></tr></thead><tbody>
    <?php
    $STAGES = ['brief_received','script','shoot_planning','shooting','footage_received','editing','internal_review','client_review','revision','final_approval','export','delivered'];
    foreach ($vs as $v):
        $i = array_search($v['stage'], $STAGES, true);
        $pct = $i === false ? 0 : round((($i + 1) / count($STAGES)) * 100);
    ?>
    <tr><td><strong><?= e($v['title']) ?></strong></td><td><?= e($v['video_type'] ?: '—') ?></td>
      <td><?= e(ucwords(str_replace('_', ' ', $v['stage']))) ?></td>
      <td style="min-width:140px"><div class="progress thin"><span style="width:<?= $pct ?>%"></span></div></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
  <?php else: ?>
    <p class="muted">No individual videos tracked yet for this project.</p>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php
portal_footer();

function badge_html(string $value): string
{
    $map = ['completed' => 'green', 'paid' => 'green', 'delivered' => 'green', 'approved' => 'green',
        'new' => 'cream', 'planning' => 'amber', 'scheduled' => 'amber', 'production' => 'amber',
        'editing' => 'amber', 'review' => 'amber', 'revision' => 'red', 'overdue' => 'red', 'sent' => 'amber'];
    $cls = $map[$value] ?? 'gray';
    return '<span class="badge ' . $cls . '">' . e(ucwords(str_replace('_', ' ', $value))) . '</span>';
}
