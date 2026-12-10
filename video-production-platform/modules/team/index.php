<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('team.manage');
render_header('Team Management', 'team', '../..');
?>
<div class="page-head">
  <div><h1>Team Management</h1>
    <p class="subtitle">Employees, freelancers, workload and payments.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ New Team Member</button>
  </div>
</div>

<div class="card">
  <div class="card-head"><h2>Current workload</h2></div>
  <div id="workload"></div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const ETYPES = ['full_time','part_time','freelancer','intern'];
const PTYPES = ['fixed','per_video','custom'];
const ROLES = ['Video Editor','Graphic Designer','Cinematographer','Project Manager','Colorist','Sound Designer','Assistant'];

async function loadWorkload() {
  const d = await U.api.list('dashboard');
  qs('#workload').innerHTML = d.team_load.length ? `<div class="table-wrap"><table class="data">
    <thead><tr><th>Member</th><th>Active videos</th><th>Estimated hours</th><th></th></tr></thead><tbody>
    ${d.team_load.map((t) => `<tr><td><strong>${U.esc(t.name)}</strong></td><td>${t.active_videos}</td>
      <td>${Number(t.est_hours).toFixed(1)}h</td>
      <td><div class="progress thin" style="width:180px"><span style="width:${Math.min(100, t.active_videos * 18)}%"></span></div></td></tr>`).join('')}
    </tbody></table></div>` : '<div class="empty-state">No active team data.</div>';
}

function teamActions(row) {
  return [
    C.rowAction('Edit', 'btn-outline', () => C.openEditor(PAGE, row)),
    C.rowAction('Deactivate', 'btn-danger', async () => {
      if (!(await U.confirmDialog(`Deactivate ${row.name}?`))) return;
      try { await U.api.update('team_members', row.id, { status: 'inactive' }); window.__table.reload(); }
      catch (e) { U.toast('error', 'Failed', e.message); }
    }),
  ];
}

const PAGE = {
  resource: 'team_members', singular: 'team member',
  columns: [
    { key: 'name', label: 'Name' },
    { key: 'role', label: 'Role' },
    { key: 'email', label: 'Email' },
    { key: 'phone', label: 'Phone' },
    { key: 'employment_type', label: 'Type', render: (r) => U.badge(r.employment_type) },
    { key: 'payment_type', label: 'Payment', render: (r) => U.humanize(r.payment_type) +
      (r.payment_type === 'fixed' ? ' · ' + U.fmtMoney(r.salary_amount) + '/mo'
        : r.payment_type === 'per_video' ? ' · ' + U.fmtMoney(r.per_video_rate) + '/video' : '') },
    { key: 'skills', label: 'Skills', render: (r) => (r.skills || '').split(',').map((s) => `<span class="tag">${U.esc(s.trim())}</span>`).join('') },
    { key: 'status', label: 'Status', render: (r) => U.badge(r.status) },
    { key: 'actions', label: 'Actions', sort: false, render: (r) => C.actionsCell(teamActions(r)) },
  ],
  filters: [
    { name: 'status', label: 'Status', options: ['active', 'inactive'] },
    { name: 'employment_type', label: 'Type', options: ETYPES },
  ],
  fields: [
    { name: 'name', label: 'Name', required: true },
    { name: 'role', label: 'Role', type: 'select', options: ROLES.map((r) => ({ value: r, label: r })) },
    { name: 'email', label: 'Email', type: 'email' },
    { name: 'phone', label: 'Phone' },
    { name: 'joining_date', label: 'Joining Date', type: 'date' },
    { name: 'employment_type', label: 'Employment Type', type: 'select',
      options: ETYPES.map((t) => ({ value: t, label: U.humanize(t) })) },
    { name: 'payment_type', label: 'Payment Type', type: 'select',
      options: PTYPES.map((t) => ({ value: t, label: U.humanize(t) })) },
    { name: 'salary_amount', label: 'Fixed Salary (monthly)', type: 'number', step: '0.01' },
    { name: 'per_video_rate', label: 'Per-Video Rate', type: 'number', step: '0.01' },
    { name: 'skills', label: 'Skills (comma-separated)', span: 2 },
    { name: 'status', label: 'Status', type: 'select', options: [
      { value: 'active', label: 'Active' }, { value: 'inactive', label: 'Inactive' }] },
  ],
};

C.crudPage(PAGE);
loadWorkload();
});
</script>
<?php render_footer('../..'); ?>
