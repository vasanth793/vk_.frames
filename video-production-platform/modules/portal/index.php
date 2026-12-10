<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('clients.manage');
render_header('Client Portal', 'portal', '../..');
?>
<div class="page-head">
  <div><h1>Client Portal</h1>
    <p class="subtitle">Portal accounts, credentials and what clients can see. Clients are always isolated to their own data.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ New Portal User</button>
    <a class="btn btn-outline" href="../../client-portal/login.php">Open client portal ↗</a>
  </div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const [users, opts, roles] = await Promise.all([
  U.api.list('users'),
  U.api.list('options'),
  Promise.resolve(null),
]);
const roleList = await fetch(new URL('../../api/index.php?resource=users', location.href), { credentials: 'same-origin' })
  .then((r) => r.json());
const clientRole = (roleList.roles || []).find((r) => r.slug === 'client');
const clientOpts = opts.clients.map((c) => ({ value: c.id, label: c.name }));

function userActions(row) {
  return [
    C.rowAction('Reset password', 'btn-outline', async () => {
      const pw = prompt('New password (min 8 characters) for ' + row.name + ':');
      if (!pw) return;
      try { await U.api.update('users', row.id, { password: pw }); U.toast('success', 'Password reset'); }
      catch (e) { U.toast('error', 'Failed', e.message); }
    }),
    C.rowAction(row.is_active ? 'Disable' : 'Enable', row.is_active ? 'btn-danger' : 'btn-success', async () => {
      try { await U.api.update('users', row.id, { is_active: row.is_active ? 0 : 1 }); window.__table.reload(); }
      catch (e) { U.toast('error', 'Failed', e.message); }
    }),
  ];
}

const PAGE = {
  resource: 'users', singular: 'portal user', perPage: 20,
  params: {},
  columns: [
    { key: 'name', label: 'User' },
    { key: 'email', label: 'Email' },
    { key: 'role', label: 'Role' },
    { key: 'client_id', label: 'Linked client', render: (r) =>
      U.esc((opts.clients.find((c) => c.id === Number(r.client_id)) || {}).name || (r.client_id ? 'Client #' + r.client_id : '—')) },
    { key: 'is_active', label: 'Active', render: (r) => U.badge(r.is_active ? 'active' : 'inactive') },
    { key: 'last_login_at', label: 'Last login', render: (r) => U.fmtDT(r.last_login_at) },
    { key: 'actions', label: '', sort: false, render: (r) => C.actionsCell(userActions(r)) },
  ],
  fields: [],
};

function openUser() {
  const form = U.buildForm([
    { name: 'name', label: 'Full Name', required: true },
    { name: 'email', label: 'Email', type: 'email', required: true },
    { name: 'password', label: 'Password (min 8 chars)', required: true },
    { name: 'client_id', label: 'Linked Client', type: 'select', required: true, options: clientOpts },
  ]);
  U.openModal({
    title: 'New client portal user', body: form,
    footer: (m) => {
      const save = U.mkBtn('Create account', 'btn-primary');
      const cancel = U.mkBtn('Cancel', 'btn-outline');
      cancel.onclick = () => m.remove();
      save.onclick = async () => {
        try {
          const v = form.collect();
          v.role_id = clientRole?.id;
          await U.api.create('users', v);
          m.remove(); U.toast('success', 'Portal user created', 'Share the credentials securely.');
          window.__table.reload();
        } catch (e) { U.toast('error', 'Failed', e.message); }
      };
      return [cancel, save];
    },
  });
}

C.crudPage(PAGE);
qs('#addBtn').addEventListener('click', openUser);
});
</script>
<?php render_footer('../..'); ?>
