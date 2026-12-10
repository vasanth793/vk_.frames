<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/layout.php';
Auth::requirePermission('reports.view');
render_header('Reports', 'reports', '../..');
?>
<div class="page-head">
  <div><h1>Reports & Business Analytics</h1>
    <p class="subtitle">Every number comes straight from your database records.</p></div>
  <div class="page-actions">
    <select id="reportSelect" class="input">
      <option value="monthly_revenue">Monthly Revenue</option>
      <option value="annual_revenue">Annual Revenue</option>
      <option value="client_growth">Client Growth</option>
      <option value="project_performance">Project Performance</option>
      <option value="video_production">Video Production</option>
      <option value="team_productivity">Team Productivity</option>
      <option value="expense_analysis">Expense Analysis</option>
      <option value="payment_collection">Payment Collection</option>
      <option value="outstanding">Outstanding Payments</option>
    </select>
    <input type="number" id="yearInput" class="input" style="max-width:110px" value="<?= e(date('Y')) ?>" aria-label="Year">
    <button class="btn btn-outline" id="exportBtn">Export CSV</button>
  </div>
</div>
<div class="card">
  <div class="card-head"><h2 id="reportTitle">Monthly Revenue</h2></div>
  <div id="chartArea"></div>
  <div class="table-wrap" style="margin-top:16px"><table class="data" id="reportTable">
    <thead></thead><tbody><tr><td class="muted">Loading…</td></tr></tbody></table></div>
</div>

<script defer src="../../assets/js/crud-page.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
const U = window.UI;
let currentRows = [], currentType = 'monthly_revenue';
const palettes = { revenue: '#D92332', green: '#35C98B', amber: '#F2B84B' };

async function load() {
  currentType = qs('#reportSelect').value;
  const year = qs('#yearInput').value;
  qs('#reportTitle').textContent = U.humanize(currentType);
  const { rows } = await U.api.list('reports', { type: currentType, year });
  currentRows = rows;
  const chart = qs('#chartArea');
  const table = qs('#reportTable');
  chart.innerHTML = '';

  if (!rows.length) { table.querySelector('tbody').innerHTML = '<tr><td><div class="empty-state">No data for this period.</div></td></tr>'; return; }

  if (currentType === 'monthly_revenue') {
    U.barChart(chart, rows.map((r) => r.lbl), [{ name: 'Collected', color: palettes.revenue, values: rows.map((r) => Number(r.collected)) }], { money: true });
    renderTable(['Month', 'Collected'], rows.map((r) => [r.lbl, U.fmtMoney(r.collected)]));
  } else if (currentType === 'annual_revenue') {
    U.barChart(chart, rows.map((r) => r.y), [{ name: 'Invoiced', color: palettes.revenue, values: rows.map((r) => Number(r.invoiced)) }], { money: true });
    renderTable(['Year', 'Invoiced'], rows.map((r) => [r.y, U.fmtMoney(r.invoiced)]));
  } else if (currentType === 'client_growth') {
    U.lineChart(chart, rows.map((r) => r.lbl), [{ name: 'New clients', color: palettes.green, values: rows.map((r) => Number(r.n)) }]);
    renderTable(['Month', 'New clients'], rows.map((r) => [r.lbl, r.n]));
  } else if (currentType === 'video_production') {
    U.barChart(chart, rows.map((r) => U.humanize(r.stage)), [{ name: 'Videos', color: palettes.amber, values: rows.map((r) => Number(r.n)) }]);
    renderTable(['Stage', 'Videos'], rows.map((r) => [U.humanize(r.stage), r.n]));
  } else if (currentType === 'expense_analysis') {
    U.barChart(chart, rows.map((r) => U.humanize(r.category)), [{ name: 'Total', color: palettes.revenue, values: rows.map((r) => Number(r.total)) }], { money: true });
    renderTable(['Category', 'Total', 'Entries'], rows.map((r) => [U.humanize(r.category), U.fmtMoney(r.total), r.n]));
  } else if (currentType === 'payment_collection') {
    U.barChart(chart, rows.map((r) => U.humanize(r.payment_method)), [{ name: 'Total', color: palettes.green, values: rows.map((r) => Number(r.total)) }], { money: true });
    renderTable(['Method', 'Total', 'Payments'], rows.map((r) => [U.humanize(r.payment_method), U.fmtMoney(r.total), r.n]));
  } else if (currentType === 'project_performance') {
    renderTable(['Project', 'Client', 'Status', 'Budget', 'Billed', 'Expenses', 'Margin'],
      rows.map((r) => { const m = Number(r.billed) ? Math.round((Number(r.billed) - Number(r.expenses)) / Number(r.billed) * 100) : 0;
        return [U.esc(r.name), U.esc(r.client), U.humanize(r.status), U.fmtMoney(r.budget), U.fmtMoney(r.billed), U.fmtMoney(r.expenses), m + '%']; }));
  } else if (currentType === 'team_productivity') {
    U.barChart(chart, rows.map((r) => r.name), [
      { name: 'Hours', color: palettes.green, values: rows.map((r) => Number(r.hours)) },
      { name: 'Videos', color: palettes.amber, values: rows.map((r) => Number(r.videos)) },
    ]);
    renderTable(['Member', 'Role', 'Videos', 'Hours', 'Tasks done'],
      rows.map((r) => [U.esc(r.name), U.esc(r.role || '—'), r.videos, Number(r.hours).toFixed(1), r.tasks_done]));
  } else if (currentType === 'outstanding') {
    renderTable(['Invoice', 'Client', 'Total', 'Paid', 'Balance', 'Due', 'Days overdue'],
      rows.map((r) => [U.esc(r.invoice_no), U.esc(r.client), U.fmtMoney(r.grand_total), U.fmtMoney(r.amount_paid),
        `<strong style="color:var(--danger)">${U.fmtMoney(r.balance)}</strong>`, U.fmtDate(r.due_date), r.days_overdue]));
  }
}

function renderTable(headers, rows) {
  qs('#reportTable thead').innerHTML = '<tr>' + headers.map((h) => `<th>${h}</th>`).join('') + '</tr>';
  qs('#reportTable tbody').innerHTML = rows.map((r) => '<tr>' + r.map((c) => `<td>${c}</td>`).join('') + '</tr>').join('');
}

qs('#exportBtn').addEventListener('click', () => {
  if (!currentRows.length) { U.toast('warn', 'Nothing to export'); return; }
  let csv = '';
  qsa('#reportTable th').forEach((th) => csv += '"' + th.textContent + '";');
  csv += '\n';
  qsa('#reportTable tbody tr').forEach((tr) => {
    qsa('td', tr).forEach((td) => csv += '"' + td.textContent.trim().replaceAll('"', '""') + '";');
    csv += '\n';
  });
  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = currentType + '-report.csv';
  a.click();
  U.toast('success', 'CSV exported');
});
const qsa = (s, el = document) => [...el.querySelectorAll(s)];

qs('#reportSelect').addEventListener('change', load);
qs('#yearInput').addEventListener('change', load);
load();
});
</script>
<?php render_footer('../..'); ?>
