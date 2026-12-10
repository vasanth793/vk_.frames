<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('expenses.manage');
render_header('Expenses', 'expenses', '../..');
?>
<div class="page-head">
  <div><h1>Expenses</h1>
    <p class="subtitle">Salaries, freelancers, software, equipment and running costs.</p></div>
  <div class="page-actions" id="pageActions">
    <button class="btn btn-primary" id="addBtn">+ Add Expense</button>
  </div>
</div>
<div class="card">
  <div class="card-head"><h2>This month by category</h2></div>
  <div id="expDonut"></div>
</div>
<div class="card"><div id="tableContainer"></div></div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI, C = window.CrudPage;
const CATS = ['salary','freelancer','software','equipment','travel','internet','office_rent','marketing','transport','other'];
const METHODS = ['cash','upi','bank_transfer','card','other'];
const opts = await U.api.list('options');
const projectOpts = [{ value: '', label: '— None —' }, ...opts.projects.map((p) => ({ value: p.id, label: p.name }))];
const memberOpts = [{ value: '', label: '— None —' }, ...opts.team.map((t) => ({ value: t.id, label: t.name }))];

const palette = ['#D92332','#A81726','#F2B84B','#35C98B','#70121C','#FF5364','#FFF0D1','#8a1520','#D4BDBD','#570D14'];
U.donutChart(qs('#expDonut'), CATS.map((c, i) => ({
  name: U.humanize(c), value: 0, color: palette[i],
})));

function expActions(row) {
  return [
    C.rowAction('Edit', 'btn-outline', () => C.openEditor(PAGE, row)),
    C.rowAction('Delete', 'btn-danger', async () => {
      if (!(await U.confirmDialog(`Delete expense "${row.title}"?`))) return;
      try { await U.api.delete('expenses', row.id); U.toast('success', 'Expense deleted'); window.__table.reload(); }
      catch (e) { U.toast('error', 'Delete failed', e.message); }
    }),
  ];
}

const PAGE = {
  resource: 'expenses', singular: 'expense', defaultSort: 'x.expense_date',
  columns: [
    { key: 'expense_date', label: 'Date', render: (r) => U.fmtDate(r.expense_date) },
    { key: 'title', label: 'Expense' },
    { key: 'category', label: 'Category', render: (r) => U.badge(r.category) },
    { key: 'amount', label: 'Amount', render: (r) => `<strong>${U.fmtMoney(r.amount)}</strong>` },
    { key: 'payment_method', label: 'Method', render: (r) => U.humanize(r.payment_method) },
    { key: 'project_name', label: 'Project', render: (r) => U.esc(r.project_name || '—') },
    { key: 'team_member_name', label: 'Member', render: (r) => U.esc(r.team_member_name || '—') },
    { key: 'actions', label: '', sort: false, render: (r) => C.actionsCell(expActions(r)) },
  ],
  filters: [{ name: 'category', label: 'Category', options: CATS }],
  fields: [
    { name: 'title', label: 'Expense Title', required: true, span: 2 },
    { name: 'category', label: 'Category', type: 'select', required: true,
      options: CATS.map((c) => ({ value: c, label: U.humanize(c) })) },
    { name: 'amount', label: 'Amount (₹)', type: 'number', step: '0.01', required: true },
    { name: 'expense_date', label: 'Expense Date', type: 'date', required: true, value: new Date().toISOString().slice(0, 10) },
    { name: 'payment_method', label: 'Payment Method', type: 'select',
      options: METHODS.map((m) => ({ value: m, label: U.humanize(m) })) },
    { name: 'project_id', label: 'Project (optional)', type: 'select', options: projectOpts },
    { name: 'team_member_id', label: 'Team Member (optional)', type: 'select', options: memberOpts },
    { name: 'notes', label: 'Notes', type: 'textarea', span: 2 },
  ],
};

C.crudPage(PAGE);

(async () => {
  const { rows } = await U.api.list('reports', { type: 'expense_analysis' });
  const palette2 = ['#D92332','#A81726','#F2B84B','#35C98B','#70121C','#FF5364','#FFF0D1','#8a1520','#D4BDBD','#570D14'];
  U.donutChart(qs('#expDonut'), rows.map((r, i) => ({
    name: U.humanize(r.category), value: Number(r.total), color: palette2[i % palette2.length],
  })), { money: true });
})();
});
</script>
<?php render_footer('../..'); ?>
