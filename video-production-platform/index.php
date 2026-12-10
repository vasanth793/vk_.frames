<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

render_header('Overview', 'overview', '.');
?>
<div class="page-head">
  <div>
    <h1>Good <?= e((int) date('H') < 12 ? 'morning' : ((int) date('H') < 17 ? 'afternoon' : 'evening')) ?>, <?= e(explode(' ', Auth::user()['name'])[0]) ?></h1>
    <p class="subtitle">Here is how the studio is performing today.</p>
  </div>
  <div class="page-actions">
    <select id="rangeSelect" class="input" aria-label="Date range">
      <option value="this_month">This Month</option>
      <option value="today">Today</option>
      <option value="this_week">This Week</option>
      <option value="last_month">Last Month</option>
      <option value="this_year">This Year</option>
    </select>
    <a class="btn btn-primary" href="modules/projects/index.php">+ New Project</a>
  </div>
</div>

<div class="kpi-grid" id="kpiGrid"></div>

<div class="grid-2-1">
  <div class="card">
    <div class="card-head"><h2>Revenue vs Expenses</h2><small class="muted">Last 6 months</small></div>
    <div id="revenueChart"></div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Projects by Status</h2></div>
    <div id="projectDonut"></div>
  </div>
</div>

<div class="grid-3">
  <div class="card">
    <div class="card-head"><h3>Recent Payments</h3></div>
    <div id="recentPayments"></div>
  </div>
  <div class="card">
    <div class="card-head"><h3>Upcoming Schedule</h3></div>
    <div id="upcomingList"></div>
  </div>
  <div class="card">
    <div class="card-head"><h3>Team Workload</h3></div>
    <div id="teamLoad"></div>
  </div>
</div>

<div class="card">
  <div class="card-head"><h3>Recent Activity</h3><a class="link-btn" href="modules/notifications/index.php">View all</a></div>
  <div id="activityList" class="timeline"></div>
</div>

<script defer src="assets/js/dashboard.js"></script>
<?php render_footer('.'); ?>
