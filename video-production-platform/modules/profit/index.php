<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('reports.view');
render_header('Revenue & Profit', 'profit', '../..');
?>
<div class="page-head">
  <div><h1>Revenue & Profit</h1>
    <p class="subtitle">Invoiced vs collected cash, expenses and true profitability.</p></div>
  <div class="page-actions">
    <a class="btn btn-outline" href="../reports/index.php">All reports →</a>
  </div>
</div>

<div class="kpi-grid" id="plKpis"></div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Collected revenue vs expenses</h2></div>
    <div id="plChart"></div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Where the money goes</h2></div>
    <div id="plDonut"></div>
  </div>
</div>

<div class="card">
  <div class="card-head"><h2>Project profitability</h2></div>
  <div class="table-wrap"><table class="data" id="projTable">
    <thead><tr><th>Project</th><th>Client</th><th>Billed</th><th>Expenses</th><th>Margin</th></tr></thead>
    <tbody><tr><td colspan="5" class="muted">Loading…</td></tr></tbody></table></div>
</div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', async () => {
const U = window.UI;
const [pl, expenses] = await Promise.all([
  U.api.list('reports', { type: 'profitability' }),
  U.api.list('reports', { type: 'expense_analysis' }),
]);
const t = pl.totals;
const kpi = (label, value, cls = '', sub = '') =>
  `<div class="kpi ${cls}"><div class="kpi-label">${U.esc(label)}</div>
   <div class="kpi-value">${U.fmtMoney(value)}</div>${sub ? `<div class="kpi-sub">${U.esc(sub)}</div>` : ''}</div>`;
qs('#plKpis').innerHTML =
  kpi('Total Invoiced', t.invoiced) +
  kpi('Collected Revenue', t.collected, 'success') +
  kpi('Outstanding Receivables', t.outstanding, 'danger') +
  kpi('Total Expenses', t.expenses, 'warning') +
  kpi('Employee Payments', t.salaries, 'warning') +
  kpi('Freelancer Payments', t.freelancers, 'warning') +
  kpi('Net Profit', t.net_profit, t.net_profit >= 0 ? 'success' : 'danger');

const dash = await U.api.list('dashboard');
U.barChart(qs('#plChart'), dash.revenue_series.labels, [
  { name: 'Collected', color: '#35C98B', values: dash.revenue_series.revenue },
  { name: 'Expenses', color: '#D92332', values: dash.revenue_series.expenses },
], { money: true });

const palette = ['#D92332','#A81726','#F2B84B','#35C98B','#70121C','#FF5364','#FFF0D1','#8a1520','#D4BDBD','#570D14'];
U.donutChart(qs('#plDonut'), expenses.rows.map((r, i) => ({
  name: U.humanize(r.category), value: Number(r.total), color: palette[i % palette.length],
})), { money: true });

const perf = await U.api.list('reports', { type: 'project_performance' });
qs('#projTable tbody').innerHTML = perf.rows.length ? perf.rows.map((p) => {
  const billed = Number(p.billed || 0), exp = Number(p.expenses || 0);
  const margin = billed > 0 ? Math.round(((billed - exp) / billed) * 100) : 0;
  return `<tr><td><strong>${U.esc(p.name)}</strong></td><td>${U.esc(p.client)}</td>
    <td>${U.fmtMoney(billed)}</td><td>${U.fmtMoney(exp)}</td>
    <td><span class="badge ${margin >= 30 ? 'green' : margin >= 10 ? 'amber' : 'red'}">${margin}%</span></td></tr>`;
}).join('') : '<tr><td colspan="5"><div class="empty-state">No projects yet.</div></td></tr>';
});
</script>
<?php render_footer('../..'); ?>
