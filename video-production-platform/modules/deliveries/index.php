<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('deliveries.manage');
render_header('Deliveries', 'deliveries', '../..');
?>
<div class="page-head">
  <div><h1>Deliveries</h1>
    <p class="subtitle">Versioned client deliveries with secure, expiring links.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ New Delivery</button>
  </div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const STATUS = ['preparing','uploaded','sent','viewed','approved','revision_requested','final_delivery'];
const opts = await U.api.list('options');
const projectOpts = opts.projects.map((p) => ({ value: p.id, label: p.name }));
const videoOpts = opts.videos.map((v) => ({ value: v.id, label: v.title }));

function delActions(row) {
  return [
    C.rowAction('Edit', 'btn-outline', () => C.openEditor(PAGE, row)),
    C.rowAction('Share link', 'btn-primary', () => shareLink(row)),
    C.rowAction('Mark sent', 'btn-success', async () => {
      try { await U.api.update('deliveries', row.id, { status: 'sent' }); U.toast('success', 'Marked as sent to client'); window.__table.reload(); }
      catch (e) { U.toast('error', 'Failed', e.message); }
    }),
    C.rowAction('Final', 'btn-outline', async () => {
      try { await U.api.update('deliveries', row.id, { status: 'final_delivery' }); U.toast('success', 'Marked as final delivery'); window.__table.reload(); }
      catch (e) { U.toast('error', 'Failed', e.message); }
    }),
  ];
}

function shareLink(row) {
  const url = row.access_token
    ? (window.location.origin + window.location.pathname.replace(/modules\/deliveries\/index\.php$/, '')
       + 'client-portal/delivery.php?token=' + row.access_token)
    : null;
  U.openModal({
    title: 'Secure delivery link — ' + (row.video_title || row.project_name), width: '520px',
    body: `<p class="muted" style="margin-top:0">Send this link to the client. It works without a portal login and
           ${row.link_expires_at ? 'expires ' + U.fmtDT(row.link_expires_at) : 'never expires (set an expiry in Edit)'}.</p>
           ${url ? `<div class="field"><label>Delivery link</label><input class="input" id="dlLink" readonly value="${U.esc(url)}"></div>`
                 : '<div class="empty-state">⚠ No access token yet — save the delivery first.</div>'}
           <div class="field"><label>Client message</label><textarea id="dlMsg" rows="4">Hello ${row.client_name || ''}, your video ${(row.video_title || '')} (${row.version}) is ready for review: ${url || '[link]'}</textarea></div>`,
    footer: (m) => {
      const copy = U.mkBtn('Copy link', 'btn-outline');
      const wa = U.mkBtn('WhatsApp', 'wa-btn');
      copy.onclick = () => { navigator.clipboard?.writeText(qs('#dlLink', m)?.value || ''); U.toast('success', 'Link copied'); };
      wa.onclick = () => {
        const phone = null;
        window.open('https://wa.me/?text=' + encodeURIComponent(qs('#dlMsg', m).value), '_blank', 'noopener');
      };
      return [copy, wa];
    },
  });
}

const PAGE = {
  resource: 'deliveries', singular: 'delivery',
  columns: [
    { key: 'video_title', label: 'Video', render: (r) => U.esc(r.video_title || '—') },
    { key: 'project_name', label: 'Project' },
    { key: 'client_name', label: 'Client' },
    { key: 'version', label: 'Version' },
    { key: 'status', label: 'Status', render: (r) => U.badge(r.status) },
    { key: 'delivery_date', label: 'Date', render: (r) => U.fmtDate(r.delivery_date) },
    { key: 'link_expires_at', label: 'Link expires', render: (r) => U.fmtDT(r.link_expires_at) },
    { key: 'actions', label: 'Actions', sort: false, render: (r) => C.actionsCell(delActions(r)) },
  ],
  filters: [{ name: 'status', label: 'Status', options: STATUS }],
  fields: [
    { name: 'project_id', label: 'Project', type: 'select', required: true, options: projectOpts },
    { name: 'video_id', label: 'Video', type: 'select', options: [{ value: '', label: '— None —' }, ...videoOpts] },
    { name: 'version', label: 'Version', value: 'v1' },
    { name: 'delivery_date', label: 'Delivery Date', type: 'date' },
    { name: 'status', label: 'Status', type: 'select', options: STATUS.map((s) => ({ value: s, label: U.humanize(s) })) },
    { name: 'link_expires_at', label: 'Link Expires At', type: 'datetime-local' },
    { name: 'file_link', label: 'File Link (preview URL)', span: 2 },
    { name: 'download_link', label: 'Download Link', span: 2 },
    { name: 'client_notes', label: 'Notes for client', type: 'textarea', span: 2 },
  ],
};

C.crudPage(PAGE);
});
</script>
<?php render_footer('../..'); ?>
