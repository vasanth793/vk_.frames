<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('production.manage');
render_header('Video Production', 'production', '../..');
?>
<div class="page-head">
  <div><h1>Video Production</h1>
    <p class="subtitle">Track every video independently through the 12 production stages.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ New Video</button>
  </div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const STAGES = ['brief_received','script','shoot_planning','shooting','footage_received','editing','internal_review','client_review','revision','final_approval','export','delivered'];
const PRIORITIES = ['low','medium','high','urgent'];
const TYPES = ['Instagram Reels','YouTube Shorts','YouTube Long Videos','Product Commercial','Corporate Film','Wedding Film','Event Highlights','Cinematic Video','Explainer'];
const opts = await U.api.list('options');
const projectOpts = opts.projects.map((p) => ({ value: p.id, label: p.name }));
const editorOpts = [{ value: '', label: '— Unassigned —' },
  ...opts.team.filter((t) => /editor|designer|manager/i.test(t.role || '') || true)
    .map((t) => ({ value: t.id, label: t.name + (t.role ? ' (' + t.role + ')' : '') }))];

const presetProject = new URLSearchParams(location.search).get('project_id');

function videoActions(row) {
  return [
    C.rowAction('Edit', 'btn-outline', () => C.openEditor(PAGE, row)),
    C.rowAction('Advance →', 'btn-success', () => advanceStage(row)),
    C.rowAction('Delete', 'btn-danger', async () => {
      if (!(await U.confirmDialog(`Delete video "${row.title}"?`))) return;
      try { await U.api.delete('videos', row.id); U.toast('success', 'Video deleted'); window.__table.reload(); }
      catch (e) { U.toast('error', 'Delete failed', e.message); }
    }),
  ];
}

async function advanceStage(row) {
  const i = STAGES.indexOf(row.stage);
  if (i < 0 || i >= STAGES.length - 1) { U.toast('warn', 'Already delivered'); return; }
  const next = STAGES[i + 1];
  try {
    await U.api.update('videos', row.id, { stage: next });
    U.toast('success', 'Stage updated', row.title + ' → ' + U.humanize(next));
    window.__table.reload();
  } catch (e) { U.toast('error', 'Update failed', e.message); }
}

const PAGE = {
  resource: 'videos', singular: 'video', defaultSort: 'v.deadline',
  params: presetProject ? { project_id: presetProject } : {},
  columns: [
    { key: 'title', label: 'Video' },
    { key: 'project_name', label: 'Project' },
    { key: 'client_name', label: 'Client' },
    { key: 'video_type', label: 'Type' },
    { key: 'editor_name', label: 'Editor', render: (r) => U.esc(r.editor_name || 'Unassigned') },
    { key: 'stage', label: 'Stage', render: (r) => stageCell(r) },
    { key: 'priority', label: 'Priority', render: (r) => U.badge(r.priority) },
    { key: 'deadline', label: 'Deadline', render: (r) => U.fmtDate(r.deadline) },
    { key: 'actions', label: 'Actions', sort: false, render: (r) => C.actionsCell(videoActions(r)) },
  ],
  filters: [
    { name: 'stage', label: 'Stage', options: STAGES },
    { name: 'priority', label: 'Priority', options: PRIORITIES },
  ],
  fields: [
    { name: 'title', label: 'Video Title', required: true, span: 2 },
    { name: 'project_id', label: 'Project', type: 'select', required: true, options: projectOpts,
      value: presetProject || '' },
    { name: 'video_type', label: 'Video Type', type: 'select',
      options: [{ value: '', label: '—' }, ...TYPES.map((t) => ({ value: t, label: t }))] },
    { name: 'duration_seconds', label: 'Duration (seconds)', type: 'number' },
    { name: 'aspect_ratio', label: 'Aspect Ratio', type: 'select',
      options: [{ value: '', label: '—' }, ...['9:16', '16:9', '1:1', '4:5'].map((a) => ({ value: a, label: a }))] },
    { name: 'resolution', label: 'Resolution', type: 'select',
      options: [{ value: '', label: '—' }, ...['1080x1920', '1920x1080', '3840x2160'].map((a) => ({ value: a, label: a }))] },
    { name: 'platform', label: 'Platform', type: 'select',
      options: [{ value: '', label: '—' }, ...['Instagram', 'YouTube', 'LinkedIn', 'Website', 'Other'].map((a) => ({ value: a, label: a }))] },
    { name: 'editor_id', label: 'Editor', type: 'select', options: editorOpts },
    { name: 'priority', label: 'Priority', type: 'select', options: PRIORITIES.map((p) => ({ value: p, label: U.humanize(p) })) },
    { name: 'stage', label: 'Production Stage', type: 'select',
      options: STAGES.map((s) => ({ value: s, label: U.humanize(s) })) },
    { name: 'deadline', label: 'Deadline', type: 'date' },
    { name: 'estimated_hours', label: 'Estimated Hours', type: 'number', step: '0.5' },
    { name: 'revision_limit', label: 'Included Revisions', type: 'number', value: 2 },
    { name: 'extra_revision_fee', label: 'Extra Revision Fee', type: 'number', step: '0.01' },
    { name: 'preview_link', label: 'Preview Link', span: 2 },
    { name: 'instructions', label: 'Instructions / Brief', type: 'textarea', span: 2 },
  ],
  onRowClick: (row) => openVideoDetail(row),
};

function stageCell(row) {
  const i = STAGES.indexOf(row.stage);
  const pct = Math.round(((i + 1) / STAGES.length) * 100);
  return `<div style="min-width:170px">${U.badge(row.stage)}
    <div class="progress thin" style="margin-top:5px"><span style="width:${pct}%"></span></div>
    <small class="muted">Step ${i + 1}/12</small></div>`;
}

async function openVideoDetail(row) {
  U.openModal({
    title: row.title, wide: true,
    body: `<div class="stages" style="margin-bottom:16px">
        ${STAGES.map((s, i) => `<span class="stage-pill ${
          STAGES.indexOf(row.stage) > i ? 'done' : (s === row.stage ? 'current' : '')}">${U.humanize(s)}</span>`).join('')}
      </div>
      <div class="split">
        <div><h3>Specs</h3>
          <p><strong>Project:</strong> ${U.esc(row.project_name)}<br>
          <strong>Type:</strong> ${U.esc(row.video_type || '—')} · ${U.esc(row.aspect_ratio || '—')} · ${U.esc(row.resolution || '—')}<br>
          <strong>Platform:</strong> ${U.esc(row.platform || '—')}<br>
          <strong>Editor:</strong> ${U.esc(row.editor_name || 'Unassigned')}<br>
          <strong>Revisions:</strong> ${row.revision_count}/${row.revision_limit}
          ${row.revision_count > row.revision_limit ? ' <span class="badge red">extra fees apply</span>' : ''}<br>
          <strong>Hours:</strong> ${row.actual_hours || 0} of ${row.estimated_hours || '—'} estimated</p>
          <h3>Instructions</h3><p>${U.esc(row.instructions || '—')}</p></div>
        <div><h3>Editing log</h3><div id="vdLog"><small class="muted">Loading…</small></div>
          <h3>Preview</h3>
          ${row.preview_link ? `<a href="${U.esc(row.preview_link)}" target="_blank" rel="noopener">Open preview link →</a>` : '<small class="muted">No preview link yet.</small>'}
        </div>
      </div>`,
    footer: (m) => {
      const logBtn = U.mkBtn('Log hours', 'btn-outline');
      const close = U.mkBtn('Close', 'btn-outline');
      logBtn.onclick = () => {
        const form = U.buildForm([
          { name: 'hours', label: 'Hours worked', type: 'number', step: '0.5', required: true },
          { name: 'note', label: 'Note', span: 2 },
        ]);
        U.openModal({
          title: 'Log editing hours', body: form,
          footer: (m2) => {
            const save = U.mkBtn('Save', 'btn-primary');
            const cancel = U.mkBtn('Cancel', 'btn-outline');
            cancel.onclick = () => m2.remove();
            save.onclick = async () => {
              try {
                const v = form.collect();
                await U.api.create('editing_logs', { ...v, video_id: row.id, editor_id: row.editor_id });
                m2.remove(); m.remove(); window.__table.reload();
                U.toast('success', 'Hours logged');
              } catch (e) { U.toast('error', 'Failed', e.message); }
            };
            return [cancel, save];
          },
        });
      };
      close.onclick = () => m.remove();
      return [logBtn, close];
    },
    onOpen: async (m) => {
      try {
        const { rows } = await U.api.list('editing_logs', { video_id: row.id });
        qs('#vdLog', m.body).innerHTML = rows.length ? rows.map((l) =>
          `<div class="timeline-item"><strong>${l.hours}h</strong> — ${U.esc(l.note || 'work session')}<br>
           <small class="muted">${U.esc(l.editor_name || '')} · ${U.fmtDate(l.log_date)}</small></div>`).join('')
          : '<small class="muted">No time logged yet.</small>';
      } catch { qs('#vdLog', m.body).textContent = 'Log unavailable.'; }
    },
  });
}

C.crudPage(PAGE);
});
</script>
<?php render_footer('../..'); ?>
