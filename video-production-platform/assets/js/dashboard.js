/* Dashboard page logic: KPIs, charts, widgets. */
(() => {
const { api, qs, fmtMoney, fmtDT, esc, barChart, donutChart, badge, humanize } = window.UI;
const K = [
  ['total_clients', 'Total Clients', '', ''],
  ['active_projects', 'Active Projects', '', ''],
  ['total_videos', 'Total Videos', '', ''],
  ['videos_completed', 'Videos Completed', 'success', ''],
  ['videos_pending', 'Videos Pending', 'warning', ''],
  ['total_revenue', 'Total Revenue', '', 'money'],
  ['amount_collected', 'Amount Collected', 'success', 'money'],
  ['pending_payments', 'Pending Payments', 'danger', 'money'],
  ['monthly_expenses', 'Monthly Expenses', 'warning', 'money'],
  ['net_profit', 'Net Profit', 'success', 'money'],
  ['upcoming_deliveries', 'Upcoming Deliveries', '', ''],
  ['overdue_tasks', 'Overdue Tasks', 'danger', ''],
];

async function load() {
  try {
    const d = await api.list('dashboard');
    qs('#kpiGrid').innerHTML = K.map(([key, label, cls, fmt]) => `
      <div class="kpi ${cls}">
        <div class="kpi-label">${esc(label)}</div>
        <div class="kpi-value">${fmt === 'money' ? fmtMoney(d.kpis[key]) : esc(d.kpis[key])}</div>
        <div class="kpi-sub">&nbsp;</div>
      </div>`).join('');

    barChart(qs('#revenueChart'), d.revenue_series.labels, [
      { name: 'Collected', color: '#D92332', values: d.revenue_series.revenue },
      { name: 'Expenses', color: '#F2B84B', values: d.revenue_series.expenses },
    ], { money: true });

    const palette = ['#D92332', '#A81726', '#F2B84B', '#35C98B', '#70121C', '#FF5364', '#D4BDBD', '#FFF0D1', '#570D14', '#8a1520'];
    donutChart(qs('#projectDonut'), (d.project_status || []).map((p, i) => ({
      name: humanize(p.status), value: Number(p.n), color: palette[i % palette.length],
    })));

    qs('#recentPayments').innerHTML = (d.recent_payments || []).length
      ? d.recent_payments.map((p) => `
        <div class="split" style="padding:8px 0;border-bottom:1px solid var(--border)">
          <span>${esc(p.client_name)}<br><small class="muted">${esc(p.payment_method)} · ${esc(window.UI.fmtDate(p.payment_date))}</small></span>
          <strong style="text-align:right;color:var(--success)">${fmtMoney(p.amount)}</strong>
        </div>`).join('')
      : '<div class="empty-state">No payments yet.</div>';

    qs('#upcomingList').innerHTML = (d.upcoming || []).length
      ? d.upcoming.map((s) => `
        <div style="padding:8px 0;border-bottom:1px solid var(--border)">
          ${badge(s.category)} <strong>${esc(s.title)}</strong><br>
          <small class="muted">${esc(fmtDT(s.start_at))}${s.project_name ? ' · ' + esc(s.project_name) : ''}</small>
        </div>`).join('')
      : '<div class="empty-state">Nothing scheduled.</div>';

    qs('#teamLoad').innerHTML = (d.team_load || []).length
      ? d.team_load.map((t) => `
        <div style="padding:8px 0">
          <div class="split" style="justify-content:space-between"><span>${esc(t.name)}</span>
          <small class="muted">${esc(t.active_videos)} active · ${esc(t.est_hours)}h est.</small></div>
          <div class="progress thin"><span style="width:${Math.min(100, t.active_videos * 20)}%"></span></div>
        </div>`).join('')
      : '<div class="empty-state">No team data.</div>';

    qs('#activityList').innerHTML = (d.recent_activity || []).length
      ? d.recent_activity.map((a) => `
        <div class="timeline-item">
          <strong>${esc(humanize(a.action))}</strong>
          ${a.entity ? `<span class="tag">${esc(a.entity)}</span>` : ''}
          <br><small class="muted">${esc(a.user_name || 'System')} · ${esc(fmtDT(a.created_at))}</small>
        </div>`).join('')
      : '<div class="empty-state">No activity yet.</div>';
  } catch (err) {
    window.UI.toast('error', 'Dashboard failed to load', err.message);
  }
}
qs('#rangeSelect')?.addEventListener('change', load);
load();
})();
