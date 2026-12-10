<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('files.manage');
render_header('File Manager', 'files', '../..');
?>
<div class="page-head">
  <div><h1>File & Media Manager</h1>
    <p class="subtitle">Footage, references, exports, invoices and contracts — validated and access-controlled.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="uploadBtn">⬆ Upload File</button>
  </div>
</div>
<div class="kpi-grid" id="fileStats"></div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const CATS = ['client_asset','footage','reference','image','audio','export','invoice','contract','document'];
const opts = await U.api.list('options');
const projectOpts = [{ value: '', label: '— None —' }, ...opts.projects.map((p) => ({ value: p.id, label: p.name }))];
const clientOpts = [{ value: '', label: '— None —' }, ...opts.clients.map((c) => ({ value: c.id, label: c.name }))];

const fmtSize = (b) => {
  b = Number(b || 0);
  if (b > 1073741824) return (b / 1073741824).toFixed(2) + ' GB';
  if (b > 1048576) return (b / 1048576).toFixed(1) + ' MB';
  if (b > 1024) return (b / 1024).toFixed(1) + ' KB';
  return b + ' B';
};

async function loadStats() {
  const { usage, rows } = await U.api.list('files');
  const byCat = {};
  rows.forEach((r) => { byCat[r.category] = (byCat[r.category] || 0) + 1; });
  qs('#fileStats').innerHTML = `
    <div class="kpi"><div class="kpi-label">Files stored</div><div class="kpi-value">${rows.length}</div></div>
    <div class="kpi"><div class="kpi-label">Storage used</div><div class="kpi-value">${fmtSize(usage)}</div></div>
    <div class="kpi warning"><div class="kpi-label">Footage & references</div>
      <div class="kpi-value">${(byCat.footage || 0) + (byCat.reference || 0)}</div></div>
    <div class="kpi success"><div class="kpi-label">Final exports</div><div class="kpi-value">${byCat.export || 0}</div></div>`;
}

function fileActions(row) {
  return [
    C.rowAction('Download', 'btn-outline', () => {
      window.open('../../uploads/' + row.stored_path, '_blank', 'noopener');
    }),
    C.rowAction('Delete', 'btn-danger', async () => {
      if (!(await U.confirmDialog(`Delete "${row.original_name}" from storage?`))) return;
      try { await U.api.delete('files', row.id); U.toast('success', 'File deleted'); window.__table.reload(); loadStats(); }
      catch (e) { U.toast('error', 'Delete failed', e.message); }
    }),
  ];
}

const PAGE = {
  resource: 'files', singular: 'file', perPage: 20,
  columns: [
    { key: 'original_name', label: 'File' },
    { key: 'category', label: 'Category', render: (r) => U.badge(r.category) },
    { key: 'project_name', label: 'Project', render: (r) => U.esc(r.project_name || '—') },
    { key: 'size_bytes', label: 'Size', render: (r) => fmtSize(r.size_bytes) },
    { key: 'created_at', label: 'Uploaded', render: (r) => U.fmtDate(r.created_at) },
    { key: 'actions', label: '', sort: false, render: (r) => C.actionsCell(fileActions(r)) },
  ],
  filters: [{ name: 'category', label: 'Category', options: CATS }],
  fields: [],
};

function openUpload() {
  const wrap = document.createElement('form');
  wrap.innerHTML = `
    <div class="field"><label>File</label><input type="file" name="file" required class="input"></div>
    <div class="field"><label>Category</label>
      <select name="category" class="input">${CATS.map((c) => `<option value="${c}">${U.humanize(c)}</option>`).join('')}</select></div>
    <div class="form-grid">
      <div class="field"><label>Project (optional)</label>
        <select name="project_id" class="input"><option value="">— None —</option>
          ${opts.projects.map((p) => `<option value="${p.id}">${U.esc(p.name)}</option>`).join('')}</select></div>
      <div class="field"><label>Client (optional)</label>
        <select name="client_id" class="input"><option value="">— None —</option>
          ${opts.clients.map((c) => `<option value="${c.id}">${U.esc(c.name)}</option>`).join('')}</select></div>
    </div>
    <div class="field"><label>Storage folder</label>
      <input name="subdir" class="input" placeholder="e.g. footage, exports (letters/numbers only)"></div>`;
  U.openModal({
    title: 'Upload file', body: wrap,
    footer: (m) => {
      const save = U.mkBtn('Upload', 'btn-primary');
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      cancel.onclick = () => m.remove();
      save.onclick = async () => {
        const fd = new FormData(wrap);
        fd.append('action', 'upload');
        try {
          const res = await fetch(new URL('../../api/index.php?resource=files', location.href), {
            method: 'POST', headers: { 'X-CSRF-Token': window.VKF.csrf }, body: fd, credentials: 'same-origin',
          });
          const data = await res.json();
          if (!res.ok || data.ok === false) throw new Error(data.error || 'Upload failed');
          m.remove(); U.toast('success', 'File uploaded');
          window.__table.reload(); loadStats();
        } catch (e) { U.toast('error', 'Upload failed', e.message); }
      };
      return [cancel, save];
    },
  });
}

C.crudPage(PAGE);
loadStats();
qs('#uploadBtn').addEventListener('click', openUpload);
});
</script>
<?php render_footer('../..'); ?>
