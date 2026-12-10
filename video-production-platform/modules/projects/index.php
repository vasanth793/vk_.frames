<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('projects.manage');
render_header('Projects', 'projects', '../..');
?>
<div class="page-head">
  <div><h1>Projects</h1>
    <p class="subtitle">Every production engagement, from planning to delivery.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ New Project</button>
  </div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const STATUS = ['new','planning','scheduled','production','editing','review','revision','approved','delivered','completed','cancelled'];
const PRIORITIES = ['low','medium','high','urgent'];
const CATEGORIES = ['Instagram Reels','YouTube Shorts','YouTube Long Videos','Product Commercials','Corporate Films','Wedding Films','Event Highlights','Cinematic Videos','Social Media Campaigns','Advertisement Campaigns','Custom Project'];
const { clients } = await U.api.list('options');
const clientOpts = clients.map((c) => ({ value: c.id, label: c.name }));

function projActions(row) {
  return [
    C.rowAction('Edit', 'btn-outline', () => C.openEditor(PAGE, row)),
    C.rowAction('Videos', 'btn-outline', () => { window.location.href = '../production/index.php?project_id=' + row.id; }),
    C.rowAction('Delete', 'btn-danger', async () => {
      if (!(await U.confirmDialog(`Delete project "${row.name}"? Videos under it will be removed too.`))) return;
      try { await U.api.delete('projects', row.id); U.toast('success', 'Project deleted'); window.__table.reload(); }
      catch (e) { U.toast('error', 'Delete failed', e.message); }
    }),
  ];
}

const PAGE = {
  resource: 'projects', singular: 'project', defaultSort: 'p.created_at',
  columns: [
    { key: 'project_code', label: 'Code', render: (r) => U.esc(r.project_code || '—') },
    { key: 'name', label: 'Project' },
    { key: 'client_name', label: 'Client' },
    { key: 'category', label: 'Category' },
    { key: 'budget', label: 'Budget', render: (r) => U.fmtMoney(r.budget) },
    { key: 'status', label: 'Status', render: (r) => U.badge(r.status) },
    { key: 'priority', label: 'Priority', render: (r) => U.badge(r.priority) },
    { key: 'deadline', label: 'Deadline', render: (r) => U.fmtDate(r.deadline) },
    { key: 'actions', label: 'Actions', sort: false, render: (r) => C.actionsCell(projActions(r)) },
  ],
  filters: [
    { name: 'status', label: 'Status', options: STATUS },
    { name: 'priority', label: 'Priority', options: PRIORITIES },
  ],
  fields: [
    { name: 'name', label: 'Project Name', required: true, span: 2 },
    { name: 'client_id', label: 'Client', type: 'select', required: true, options: clientOpts },
    { name: 'category', label: 'Category', type: 'select',
      options: [{ value: '', label: '—' }, ...CATEGORIES.map((c) => ({ value: c, label: c }))] },
    { name: 'start_date', label: 'Start Date', type: 'date' },
    { name: 'deadline', label: 'Deadline', type: 'date' },
    { name: 'budget', label: 'Budget', type: 'number', step: '0.01' },
    { name: 'priority', label: 'Priority', type: 'select', options: PRIORITIES.map((p) => ({ value: p, label: U.humanize(p) })) },
    { name: 'status', label: 'Status', type: 'select', options: STATUS.map((s) => ({ value: s, label: U.humanize(s) })) },
    { name: 'description', label: 'Description', type: 'textarea', span: 2 },
  ],
  onRowClick: (row) => openProjectDetail(row),
};

async function openProjectDetail(row) {
  U.openModal({
    title: row.name, wide: true,
    body: `<div class="split">
        <div><h3>Details</h3>
          <p><strong>Code:</strong> ${U.esc(row.project_code || '—')}<br>
          <strong>Client:</strong> ${U.esc(row.client_name)}<br>
          <strong>Category:</strong> ${U.esc(row.category || '—')}<br>
          <strong>Budget:</strong> ${U.fmtMoney(row.budget)}<br>
          <strong>Status:</strong> ${U.badge(row.status)} ${U.badge(row.priority)}<br>
          <strong>Timeline:</strong> ${U.fmtDate(row.start_date)} → ${U.fmtDate(row.deadline)}<br>
          <strong>Manager:</strong> ${U.esc(row.manager_name || '—')}</p>
          <p>${U.esc(row.description || '')}</p></div>
        <div><h3>Services</h3><div id="pjServices"><small class="muted">Loading…</small></div>
          <h3>Videos</h3><div id="pjVideos"><small class="muted">Loading…</small></div></div>
      </div>`,
    footer: (m) => { const b = U.mkBtn('Close', 'btn-outline'); b.onclick = () => m.remove(); return [b]; },
    onOpen: async (m) => {
      try {
        const [videos] = await Promise.all([U.api.list('videos', { project_id: row.id, per_page: 100 })]);
        qs('#pjVideos', m.body).innerHTML = videos.rows.length
          ? videos.rows.map((v) => `<div style="padding:7px 0;border-bottom:1px solid var(--border)">
              <strong>${U.esc(v.title)}</strong> ${U.badge(v.stage)}<br>
              <small class="muted">${U.esc(v.editor_name || 'Unassigned')} · due ${U.fmtDate(v.deadline)}</small></div>`).join('')
          : '<small class="muted">No videos yet.</small>';
        const svc = await U.api.list('project_services', { project_id: row.id }).catch(() => ({ rows: [] }));
        qs('#pjServices', m.body).innerHTML = svc.rows.length
          ? svc.rows.map((s) => `<div class="split" style="padding:5px 0"><span>${U.esc(s.service_name)} × ${s.quantity}</span>
              <strong>${U.fmtMoney(s.rate)}</strong></div>`).join('')
          : '<small class="muted">No services listed.</small>';
      } catch (e) { U.toast('error', 'Load failed', e.message); }
    },
  });
}

C.crudPage(PAGE);
});
</script>
<?php render_footer('../..'); ?>
