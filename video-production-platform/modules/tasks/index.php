<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('tasks.manage');
render_header('Tasks', 'tasks', '../..');
?>
<div class="page-head">
  <div><h1>Tasks</h1><p class="subtitle">Kanban board, list view and my tasks.</p></div>
  <div class="page-actions">
    <button class="btn btn-outline" id="viewToggle">List view</button>
    <button class="btn btn-primary" id="addBtn">+ New Task</button>
  </div>
</div>
<div class="card" id="kanbanCard"><div id="kanban"></div></div>
<div class="card" id="listCard" hidden><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const COLS = [
  { key: 'todo', label: 'To Do' },
  { key: 'in_progress', label: 'In Progress' },
  { key: 'review', label: 'Review' },
  { key: 'done', label: 'Done' },
];
const PRIORITIES = ['low','medium','high','urgent'];
const opts = await U.api.list('options');
const assigneeOpts = [{ value: '', label: '— Unassigned —' },
  ...opts.team.map((t) => ({ value: t.id, label: t.name }))];
const projectOpts = [{ value: '', label: '— None —' }, ...opts.projects.map((p) => ({ value: p.id, label: p.name }))];
const videoOpts = [{ value: '', label: '— None —' }, ...opts.videos.map((v) => ({ value: v.id, label: v.title }))];

let items = [];
async function loadAll() {
  const { rows } = await U.api.list('tasks', { per_page: 200 });
  items = rows;
  renderKanban();
}
function renderKanban() {
  U.kanban(qs('#kanban'), COLS, items, {
    onDrop: async (id, status) => {
      await U.api.update('tasks', id, { status });
      const t = items.find((i) => String(i.id) === id);
      if (t) t.status = status;
      U.toast('success', 'Task moved', t ? t.title : '');
      if (window.__table) window.__table.reload();
    },
    cardRender: (t) => `<strong>${U.esc(t.title)}</strong><br>
      ${U.badge(t.priority)}
      ${t.assignee_name ? `<span class="tag">${U.esc(t.assignee_name)}</span>` : '<span class="tag">Unassigned</span>'}
      ${t.due_date ? `<small class="muted" style="display:block;margin-top:5px">Due ${U.fmtDate(t.due_date)}
        ${t.status !== 'done' && new Date(t.due_date) < new Date() ? ' <span class="badge red">overdue</span>' : ''}</small>` : ''}
      ${t.project_name ? `<small class="muted" style="display:block">${U.esc(t.project_name)}</small>` : ''}`,
  });
}

function openTaskModal(row = null) {
  const form = U.buildForm([
    { name: 'title', label: 'Task Title', required: true, span: 2 },
    { name: 'description', label: 'Description', type: 'textarea', span: 2 },
    { name: 'project_id', label: 'Project', type: 'select', options: projectOpts },
    { name: 'video_id', label: 'Related Video', type: 'select', options: videoOpts },
    { name: 'assignee_id', label: 'Assignee', type: 'select', options: assigneeOpts },
    { name: 'due_date', label: 'Due Date', type: 'date' },
    { name: 'priority', label: 'Priority', type: 'select', options: PRIORITIES.map((p) => ({ value: p, label: U.humanize(p) })), value: 'medium' },
    ...(row ? [{ name: 'status', label: 'Status', type: 'select', options: COLS.map((c) => ({ value: c.key, label: c.label })), value: row.status }] : []),
  ], row || {});
  U.openModal({
    title: row ? 'Edit task' : 'New task', wide: true, body: form,
    footer: (m) => {
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      const save = U.mkBtn(row ? 'Save' : 'Create', 'btn-primary');
      const checklist = U.mkBtn('Checklist & comments', 'btn-outline');
      cancel.onclick = () => m.remove();
      checklist.onclick = () => { if (row) { m.remove(); openTaskDetail(row); } };
      save.onclick = async () => {
        let v;
        try { v = form.collect(); } catch (e) { U.toast('warn', 'Check the form', e.message); return; }
        try {
          if (row) await U.api.update('tasks', row.id, v);
          else await U.api.create('tasks', v);
          m.remove(); U.toast('success', 'Task saved'); loadAll();
          if (window.__table) window.__table.reload();
        } catch (e) { U.toast('error', 'Save failed', e.message); }
      };
      return [checklist, cancel, save];
    },
  });
}

async function openTaskDetail(row) {
  U.openModal({
    title: row.title, wide: true,
    body: `<p>${U.esc(row.description || 'No description.')}</p>
      <p>${U.badge(row.priority)} ${U.badge(row.status)}
      ${row.assignee_name ? 'Assigned to <strong>' + U.esc(row.assignee_name) + '</strong>' : 'Unassigned'}
      ${row.due_date ? ' · due ' + U.fmtDate(row.due_date) : ''}</p>
      <div class="grid-2">
        <div><h3>Checklist</h3><div id="clList"></div>
          <div class="split" style="margin-top:8px"><input class="input" id="clItem" placeholder="Add checklist item">
          <button class="btn btn-outline" id="clAdd">Add</button></div></div>
        <div><h3>Comments</h3><div id="cmList"></div>
          <div class="split" style="margin-top:8px"><input class="input" id="cmText" placeholder="Write a comment…">
          <button class="btn btn-outline" id="cmAdd">Post</button></div></div>
      </div>`,
    footer: (m) => { const b = U.mkBtn('Close', 'btn-outline'); b.onclick = () => m.remove(); return [b]; },
    onOpen: async (m) => {
      const loadChecklist = async () => {
        const { rows } = await U.api.list('checklists', { task_id: row.id });
        qs('#clList', m.body).innerHTML = rows.length ? rows.map((c) => `
          <label style="display:flex;gap:8px;align-items:center;padding:4px 0">
            <input type="checkbox" data-cl="${c.id}" ${c.is_done ? 'checked' : ''} style="width:auto">
            <span style="${c.is_done ? 'text-decoration:line-through;opacity:.6' : ''}">${U.esc(c.item)}</span>
            <button class="link-btn" data-cldel="${c.id}" style="margin-left:auto">✕</button></label>`).join('')
          : '<small class="muted">No checklist items.</small>';
        qsa('input[data-cl]', m.body).forEach((cb) => cb.addEventListener('change', async () => {
          await U.api.update('checklists', cb.dataset.cl, { is_done: cb.checked ? 1 : 0 });
        }));
        qsa('[data-cldel]', m.body).forEach((b) => b.addEventListener('click', async () => {
          await U.api.delete('checklists', b.dataset.cldel); loadChecklist();
        }));
      };
      const loadComments = async () => {
        const { rows } = await U.api.list('task_comments', { task_id: row.id });
        qs('#cmList', m.body).innerHTML = rows.length ? rows.map((c) => `
          <div style="padding:7px 0;border-bottom:1px solid var(--border)">
            <strong>${U.esc(c.user_name || 'User')}</strong>
            <small class="muted"> · ${U.fmtDT(c.created_at)}</small><br>${U.esc(c.comment)}</div>`).join('')
          : '<small class="muted">No comments yet.</small>';
      };
      qs('#clAdd', m.body).onclick = async () => {
        const v = qs('#clItem', m.body).value.trim();
        if (!v) return;
        await U.api.create('checklists', { task_id: row.id, item: v });
        qs('#clItem', m.body).value = ''; loadChecklist();
      };
      qs('#cmAdd', m.body).onclick = async () => {
        const v = qs('#cmText', m.body).value.trim();
        if (!v) return;
        await U.api.create('task_comments', { task_id: row.id, comment: v });
        qs('#cmText', m.body).value = ''; loadComments();
      };
      loadChecklist(); loadComments();
    },
  });
}

const qsa = (s, el = document) => [...el.querySelectorAll(s)];

const PAGE = {
  resource: 'tasks', singular: 'task', defaultSort: 't.due_date',
  columns: [
    { key: 'title', label: 'Task' },
    { key: 'project_name', label: 'Project', render: (r) => U.esc(r.project_name || '—') },
    { key: 'assignee_name', label: 'Assignee', render: (r) => U.esc(r.assignee_name || 'Unassigned') },
    { key: 'priority', label: 'Priority', render: (r) => U.badge(r.priority) },
    { key: 'status', label: 'Status', render: (r) => U.badge(r.status) },
    { key: 'due_date', label: 'Due', render: (r) => U.fmtDate(r.due_date) },
    { key: 'actions', label: '', sort: false, render: (r) => C.actionsCell([
      C.rowAction('Open', 'btn-outline', () => openTaskDetail(r)),
      C.rowAction('Edit', 'btn-outline', () => openTaskModal(r)),
    ]) },
  ],
  filters: [
    { name: 'status', label: 'Status', options: COLS.map((c) => c.key) },
    { name: 'priority', label: 'Priority', options: PRIORITIES },
  ],
  fields: [],
  onRowClick: (row) => openTaskDetail(row),
};

qs('#addBtn').addEventListener('click', () => openTaskModal());
qs('#viewToggle').addEventListener('click', () => {
  const kanbanHidden = qs('#kanbanCard').hidden;
  qs('#kanbanCard').hidden = !kanbanHidden;
  qs('#listCard').hidden = kanbanHidden;
  qs('#viewToggle').textContent = kanbanHidden ? 'List view' : 'Board view';
});

C.crudPage(PAGE);
loadAll();
});
</script>
<?php render_footer('../..'); ?>
