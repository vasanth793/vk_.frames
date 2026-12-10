<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
if (!Auth::can('settings.manage')) { http_response_code(403); exit('403 — Settings are restricted to administrators.'); }
render_header('Settings', 'settings', '../..');
?>
<div class="page-head">
  <div><h1>Settings & Customization</h1><p class="subtitle">Business identity, application defaults, users and backups.</p></div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Business settings</h2></div>
    <form id="bizForm" class="form-grid"></form>
  </div>

  <div>
    <div class="card">
      <div class="card-head"><h2>Application defaults</h2></div>
      <form id="appForm" class="form-grid"></form>
    </div>
    <div class="card">
      <div class="card-head"><h2>Backup & restore</h2></div>
      <p class="muted">Download full JSON or SQL backups. Restore replaces current data — export first.</p>
      <div class="page-actions">
        <button class="btn btn-outline" id="dlJson">⬇ JSON backup</button>
        <button class="btn btn-outline" id="dlSql">⬇ SQL backup</button>
        <label class="btn btn-danger" style="cursor:pointer">⬆ Restore JSON
          <input type="file" id="restoreFile" accept=".json" hidden></label>
      </div>
      <div class="table-wrap" style="margin-top:14px"><table class="data" id="backupTable">
        <thead><tr><th>Backup</th><th>Size</th><th>Kind</th><th>When</th></tr></thead>
        <tbody><tr><td colspan="4" class="muted">Loading…</td></tr></tbody></table></div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-head"><h2>Users & roles</h2>
    <button class="btn btn-primary" id="addUser">+ New User</button></div>
  <div class="table-wrap"><table class="data" id="userTable">
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Active</th><th>Last login</th><th></th></tr></thead>
    <tbody><tr><td colspan="6" class="muted">Loading…</td></tr></tbody></table></div>
</div>

<div class="card">
  <div class="card-head"><h2>My account</h2></div>
  <form id="profileForm" class="form-grid"></form>
</div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI;
const settings = await U.api.list('settings');
const S = Object.fromEntries(settings.settings.map((s) => [s.setting_key, s.setting_value]));

const bizFields = [
  { name: 'business_name', label: 'Business Name' },
  { name: 'business_tagline', label: 'Tagline' },
  { name: 'business_email', label: 'Email' },
  { name: 'business_phone', label: 'Phone' },
  { name: 'business_website', label: 'Website' },
  { name: 'business_gstin', label: 'GSTIN' },
  { name: 'business_address', label: 'Address', span: 2 },
];
const appFields = [
  { name: 'gst_enabled', label: 'GST Enabled (1/0)' },
  { name: 'gst_percent', label: 'GST %' },
  { name: 'currency_symbol', label: 'Currency Symbol' },
  { name: 'timezone', label: 'Timezone' },
  { name: 'date_format', label: 'Date Format (PHP)' },
  { name: 'invoice_prefix', label: 'Invoice Prefix' },
  { name: 'quotation_prefix', label: 'Quotation Prefix' },
  { name: 'project_prefix', label: 'Project Prefix' },
  { name: 'default_revision_limit', label: 'Default Revisions Included' },
  { name: 'extra_revision_fee', label: 'Extra Revision Fee (₹)' },
  { name: 'upload_max_mb', label: 'Max Upload (MB)' },
  { name: 'allowed_file_types', label: 'Allowed Extensions', span: 2 },
  { name: 'whatsapp_default_message', label: 'Default WhatsApp Message', span: 2 },
];
function fillForm(formId, fields) {
  const f = U.buildForm(fields, S);
  qs(formId).replaceWith(f);
  f.id = formId.slice(1);
  return f;
}
const bizF = fillForm('#bizForm', bizFields);
const appF = fillForm('#appForm', appFields);
const saveBtn = (f, keys) => {
  const b = U.mkBtn('Save settings', 'btn-primary');
  b.addEventListener('click', async () => {
    try {
      const v = f.collect();
      const payload = {};
      keys.forEach((k) => { if (v[k] !== null && v[k] !== undefined) payload[k] = v[k]; });
      const r = await fetch(new URL('../../api/index.php?resource=settings', location.href), {
        method: 'PUT', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.VKF.csrf },
        body: JSON.stringify(payload),
      });
      const data = await r.json();
      if (!r.ok || data.ok === false) throw new Error(data.error || 'Save failed');
      U.toast('success', 'Settings saved', data.updated + ' keys updated.');
    } catch (e) { U.toast('error', 'Save failed', e.message); }
  });
  f.appendChild(b);
};
saveBtn(bizF, bizFields.map((f) => f.name));
saveBtn(appF, appFields.map((f) => f.name));

// backups
const qsa = (s, el = document) => [...el.querySelectorAll(s)];
async function loadBackups() {
  const { rows } = await U.api.list('backup');
  qs('#backupTable tbody').innerHTML = rows.length ? rows.map((b) => `<tr>
    <td>${U.esc(b.file_name)}</td><td>${(Number(b.size_bytes) / 1024).toFixed(1)} KB</td>
    <td>${U.esc(b.kind)}</td><td>${U.fmtDT(b.created_at)}</td></tr>`).join('')
    : '<tr><td colspan="4" class="muted">No backups yet.</td></tr>';
}
qs('#dlJson').addEventListener('click', () => downloadBackup('json'));
qs('#dlSql').addEventListener('click', () => downloadBackup('sql'));
async function downloadBackup(kind) {
  const res = await fetch(new URL('../../api/index.php?resource=backup', location.href), {
    method: 'POST', credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.VKF.csrf },
    body: JSON.stringify({ action: 'export', kind }),
  });
  if (!res.ok) { U.toast('error', 'Backup failed'); return; }
  const blob = await res.blob();
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'vkf-backup.' + kind;
  a.click();
  loadBackups();
}
qs('#restoreFile').addEventListener('change', async (e) => {
  const file = e.target.files[0];
  if (!file) return;
  if (!(await U.confirmDialog('Restore will REPLACE all current data with the backup. Continue?', { okLabel: 'Restore' }))) return;
  const fd = new FormData();
  fd.append('action', 'restore_upload');
  fd.append('file', file);
  const res = await fetch(new URL('../../api/index.php?resource=backup', location.href), {
    method: 'POST', headers: { 'X-CSRF-Token': window.VKF.csrf }, body: fd, credentials: 'same-origin',
  });
  const data = await res.json();
  if (data.ok) U.toast('success', 'Data restored', 'Reloading…'), setTimeout(() => location.reload(), 1200);
  else U.toast('error', 'Restore failed', data.error);
});
loadBackups();

// users
const users = await U.api.list('users');
const opts = await U.api.list('options');
qs('#userTable tbody').innerHTML = users.rows.map((u) => `<tr>
  <td><strong>${U.esc(u.name)}</strong></td><td>${U.esc(u.email)}</td><td>${U.esc(u.role)}</td>
  <td>${U.badge(u.is_active ? 'active' : 'inactive')}</td><td>${U.fmtDT(u.last_login_at)}</td>
  <td><div class="row-actions">
    <button class="btn btn-sm btn-outline" data-upw="${u.id}">Reset password</button>
    <button class="btn btn-sm ${u.is_active ? 'btn-danger' : 'btn-success'}" data-utoggle="${u.id}">${u.is_active ? 'Disable' : 'Enable'}</button>
  </div></td></tr>`).join('');
qsa('[data-upw]').forEach((b) => b.addEventListener('click', async () => {
  const pw = prompt('New password (min 8 chars):');
  if (!pw) return;
  try {
    await fetch(new URL('../../api/index.php?resource=users&id=' + b.dataset.upw, location.href), {
      method: 'PUT', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.VKF.csrf },
      body: JSON.stringify({ password: pw }),
    });
    U.toast('success', 'Password updated');
  } catch (e) { U.toast('error', 'Failed', e.message); }
}));
qsa('[data-utoggle]').forEach((b) => b.addEventListener('click', async () => {
  const u = users.rows.find((x) => String(x.id) === b.dataset.utoggle);
  await fetch(new URL('../../api/index.php?resource=users&id=' + u.id, location.href), {
    method: 'PUT', credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.VKF.csrf },
    body: JSON.stringify({ is_active: u.is_active ? 0 : 1 }),
  });
  location.reload();
}));
qs('#addUser').addEventListener('click', () => {
  const form = U.buildForm([
    { name: 'name', label: 'Full Name', required: true },
    { name: 'email', label: 'Email', type: 'email', required: true },
    { name: 'password', label: 'Password (min 8 chars)', required: true },
    { name: 'role_id', label: 'Role', type: 'select', required: true,
      options: users.roles.map((r) => ({ value: r.id, label: r.name })) },
    { name: 'client_id', label: 'Linked Client (portal users)', type: 'select',
      options: [{ value: '', label: '— None —' }, ...opts.clients.map((c) => ({ value: c.id, label: c.name }))] },
    { name: 'team_member_id', label: 'Linked Team Member (optional)', type: 'select',
      options: [{ value: '', label: '— None —' }, ...opts.team.map((t) => ({ value: t.id, label: t.name }))] },
  ]);
  U.openModal({
    title: 'New user', body: form,
    footer: (m) => {
      const save = U.mkBtn('Create user', 'btn-primary');
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      cancel.onclick = () => m.remove();
      save.onclick = async () => {
        try {
          await U.api.create('users', form.collect());
          m.remove(); U.toast('success', 'User created'); setTimeout(() => location.reload(), 800);
        } catch (e) { U.toast('error', 'Failed', e.message); }
      };
      return [cancel, save];
    },
  });
});

// profile
const prof = await fetch(new URL('../../api/index.php?resource=profile', location.href), { credentials: 'same-origin' })
  .then((r) => r.json());
const pf = U.buildForm([
  { name: 'name', label: 'Name', value: prof.user?.name || '' },
  { name: 'phone', label: 'Phone', value: prof.user?.phone || '' },
  { name: 'theme', label: 'Theme', type: 'select',
    options: [{ value: 'dark', label: 'Dark' }, { value: 'light', label: 'Light' }], value: prof.user?.theme || 'dark' },
  { name: 'timezone', label: 'Timezone', value: prof.user?.timezone || '' },
  { name: 'current_password', label: 'Current password (to change)', type: 'password' },
  { name: 'new_password', label: 'New password', type: 'password' },
]);
const pb = U.mkBtn('Update profile', 'btn-primary');
pb.addEventListener('click', async () => {
  try {
    const v = pf.collect();
    const r = await fetch(new URL('../../api/index.php?resource=profile', location.href), {
      method: 'PUT', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.VKF.csrf },
      body: JSON.stringify(v),
    });
    const data = await r.json();
    if (!r.ok || data.ok === false) throw new Error(data.error || 'Failed');
    U.toast('success', 'Profile updated');
    if (v.theme && v.theme !== document.documentElement.dataset.theme) location.reload();
  } catch (e) { U.toast('error', 'Update failed', e.message); }
});
pf.appendChild(pb);
const history = document.createElement('div');
history.className = 'span-2';
history.innerHTML = '<h3 style="margin-top:10px">Session history</h3><div class="table-wrap"><table class="data"><thead><tr><th>When</th><th>IP</th><th>Device</th><th>Result</th></tr></thead><tbody>'
  + (prof.history || []).map((h) => `<tr><td>${U.fmtDT(h.created_at)}</td><td>${U.esc(h.ip_address || '—')}</td>
    <td><small>${U.esc((h.user_agent || '').slice(0, 70))}</small></td>
    <td>${U.badge(h.success ? 'active' : 'inactive')}</td></tr>`).join('')
  + '</tbody></table></div>';
pf.appendChild(history);
qs('#profileForm')?.replaceWith(pf);
});
</script>
<?php render_footer('../..'); ?>
