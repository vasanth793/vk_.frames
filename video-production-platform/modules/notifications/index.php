<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
render_header('Notifications', 'notifications', '../..');
?>
<div class="page-head">
  <div><h1>Notification Center</h1><p class="subtitle">Everything that happened while you were working — and while you were away.</p></div>
  <div class="page-actions">
    <button class="btn btn-outline" id="markAll">Mark all read</button>
  </div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
const U = window.UI, C = window.CrudPage;

function notifActions(row) {
  return [
    !row.is_read ? C.rowAction('Read', 'btn-outline', async () => {
      await U.api.update('notifications', row.id, { is_read: 1 }); window.__table.reload();
    }) : null,
    C.rowAction('Go', 'btn-primary', () => { if (row.link) window.location.href = row.link; }),
    C.rowAction('Delete', 'btn-danger', async () => {
      await U.api.delete('notifications', row.id); window.__table.reload();
    }),
  ].filter(Boolean);
}

const PAGE = {
  resource: 'notifications', singular: 'notification', perPage: 20,
  columns: [
    { key: 'title', label: 'Notification', render: (r) =>
      (r.is_read ? '' : '<span class="badge red">new</span> ') + '<strong>' + U.esc(r.title) + '</strong>' },
    { key: 'body', label: 'Details', render: (r) => U.esc(r.body || '—') },
    { key: 'category', label: 'Category', render: (r) => `<span class="tag">${U.esc(r.category)}</span>` },
    { key: 'created_at', label: 'When', render: (r) => U.fmtDT(r.created_at) },
    { key: 'actions', label: '', sort: false, render: (r) => C.actionsCell(notifActions(r)) },
  ],
  fields: [],
};
C.crudPage(PAGE);

qs('#markAll').addEventListener('click', async () => {
  await U.api.create('notifications', { action: 'mark_all_read' });
  U.toast('success', 'All notifications marked read');
  window.__table.reload();
});
});
</script>
<?php render_footer('../..'); ?>
