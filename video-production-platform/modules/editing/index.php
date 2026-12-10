<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('editing.manage');
render_header('Editing Workspace', 'editing', '../..');
?>
<div class="page-head">
  <div><h1>Editing Workspace</h1>
    <p class="subtitle">Assign editors, track revision feedback and monitor workload.</p></div>
  <div class="page-actions">
    <a class="btn btn-outline" href="../production/index.php">Full production board</a>
  </div>
</div>

<div class="kpi-grid" id="editStats"></div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const ESTATUS = ['not_started','assigned','in_progress','internal_review','client_review','revision_required','completed'];
const STAGES = ['brief_received','script','shoot_planning','shooting','footage_received','editing','internal_review','client_review','revision','final_approval','export','delivered'];
const opts = await U.api.list('options');
const editorOpts = [{ value: '', label: '— Unassigned —' },
  ...opts.team.map((t) => ({ value: t.id, label: t.name + (t.role ? ' (' + t.role + ')' : '') }))];
const projectOpts = opts.projects.map((p) => ({ value: p.id, label: p.name }));

async function loadStats() {
  const { rows } = await U.api.list('videos', { per_page: 200 });
  const byStatus = Object.fromEntries(ESTATUS.map((s) => [s, rows.filter((r) => r.editing_status === s).length]));
  const estTotal = rows.reduce((a, r) => a + Number(r.estimated_hours || 0), 0);
  const actTotal = rows.reduce((a, r) => a + Number(r.actual_hours || 0), 0);
  qs('#editStats').innerHTML = `
    <div class="kpi"><div class="kpi-label">Videos in queue</div><div class="kpi-value">${rows.filter((r) => r.editing_status !== 'completed').length}</div></div>
    <div class="kpi warning"><div class="kpi-label">Revision required</div><div class="kpi-value">${byStatus.revision_required || 0}</div></div>
    <div class="kpi"><div class="kpi-label">Client review</div><div class="kpi-value">${(byStatus.client_review || 0) + (byStatus.internal_review || 0)}</div></div>
    <div class="kpi success"><div class="kpi-label">Completed</div><div class="kpi-value">${byStatus.completed || 0}</div></div>
    <div class="kpi"><div class="kpi-label">Hours logged</div><div class="kpi-value">${actTotal.toFixed(1)}h</div><div class="kpi-sub">of ${estTotal.toFixed(1)}h estimated</div></div>`;
}

function editActions(row) {
  return [
    C.rowAction('Assign', 'btn-outline', () => assignEditor(row)),
    C.rowAction('Notes', 'btn-outline', () => editorNotes(row)),
    C.rowAction('Hours', 'btn-outline', () => logHours(row)),
  ];
}

function assignEditor(row) {
  const form = U.buildForm([
    { name: 'editor_id', label: 'Editor', type: 'select', options: editorOpts, value: row.editor_id || '' },
    { name: 'deadline', label: 'Deadline', type: 'date', value: row.deadline || '' },
    { name: 'editing_status', label: 'Editing Status', type: 'select',
      options: ESTATUS.map((s) => ({ value: s, label: U.humanize(s) })), value: row.editing_status },
    { name: 'instructions', label: 'Instructions for editor', type: 'textarea', span: 2, value: row.instructions || '' },
  ]);
  U.openModal({
    title: 'Assign editor — ' + row.title, body: form,
    footer: (m) => {
      const save = U.mkBtn('Save assignment', 'btn-primary');
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      cancel.onclick = () => m.remove();
      save.onclick = async () => {
        try {
          const v = form.collect();
          if (v.editing_status === 'assigned' && row.stage === 'brief_received') v.stage = 'footage_received';
          await U.api.update('videos', row.id, v);
          m.remove(); U.toast('success', 'Assignment saved'); window.__table.reload(); loadStats();
        } catch (e) { U.toast('error', 'Save failed', e.message); }
      };
      return [cancel, save];
    },
  });
}

function editorNotes(row) {
  const form = U.buildForm([
    { name: 'editor_notes', label: 'Internal editor notes', type: 'textarea', span: 2, value: row.editor_notes || '' },
  ]);
  U.openModal({
    title: 'Editor notes — ' + row.title, body: form,
    footer: (m) => {
      const save = U.mkBtn('Save notes', 'btn-primary');
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      cancel.onclick = () => m.remove();
      save.onclick = async () => {
        try { await U.api.update('videos', row.id, form.collect()); m.remove(); U.toast('success', 'Notes saved'); }
        catch (e) { U.toast('error', 'Save failed', e.message); }
      };
      return [cancel, save];
    },
  });
}

function logHours(row) {
  const form = U.buildForm([
    { name: 'hours', label: 'Hours', type: 'number', step: '0.5', required: true },
    { name: 'note', label: 'What was done', span: 2 },
  ]);
  U.openModal({
    title: 'Log hours — ' + row.title, body: form,
    footer: (m) => {
      const save = U.mkBtn('Log', 'btn-primary');
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      cancel.onclick = () => m.remove();
      save.onclick = async () => {
        try {
          const v = form.collect();
          await U.api.create('editing_logs', { ...v, video_id: row.id, editor_id: row.editor_id });
          m.remove(); U.toast('success', 'Hours logged'); window.__table.reload(); loadStats();
        } catch (e) { U.toast('error', 'Failed', e.message); }
      };
      return [cancel, save];
    },
  });
}

const PAGE = {
  resource: 'videos', singular: 'video', defaultSort: 'v.deadline',
  params: { per_page: 50 },
  columns: [
    { key: 'title', label: 'Video' },
    { key: 'project_name', label: 'Project' },
    { key: 'editor_name', label: 'Editor', render: (r) => U.esc(r.editor_name || 'Unassigned') },
    { key: 'editing_status', label: 'Editing Status', render: (r) => U.badge(r.editing_status) },
    { key: 'estimated_hours', label: 'Est / Act (h)', render: (r) =>
      `${Number(r.estimated_hours || 0).toFixed(1)} / ${Number(r.actual_hours || 0).toFixed(1)}` },
    { key: 'revision_count', label: 'Revisions', render: (r) =>
      `${r.revision_count}/${r.revision_limit}${r.revision_count > r.revision_limit ? ' ⚠' : ''}` },
    { key: 'deadline', label: 'Deadline', render: (r) => U.fmtDate(r.deadline) },
    { key: 'actions', label: 'Actions', sort: false, render: (r) => C.actionsCell(editActions(r)) },
  ],
  filters: [
    { name: 'editing_status', label: 'Status', options: ESTATUS },
  ],
  fields: [],
  onRowClick: (row) => assignEditor(row),
};

C.crudPage(PAGE);
loadStats();
});
</script>
<?php render_footer('../..'); ?>
