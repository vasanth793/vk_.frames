<?php
declare(strict_types=1);

/**
 * Application shell: sidebar navigation, topbar (global search, notification
 * center, theme toggle), page container. Every back-office page includes this.
 */

function vkf_icons(): array
{
    return [
        'overview'   => 'M3 13h8V3H3v10zm10 8h8V11h-8v10zM3 21h8v-6H3v6zm10-18v6h8V3h-8z',
        'leads'      => 'M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6a2.5 2.5 0 0 1 0 5.5z',
        'clients'    => 'M16 11a4 4 0 1 0-4-4 4 4 0 0 0 4 4zm-8 1a3 3 0 1 0-3-3 3 3 0 0 0 3 3zm8 1c-2.7 0-8 1.3-8 4v3h16v-3c0-2.7-5.3-4-8-4zm-8 1.5c-.7 0-1.5.1-2.4.3C4.2 15.3 3 16.4 3 17.5V20h4v-3a5.5 5.5 0 0 1 1-3.4z',
        'projects'   => 'M10 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-8l-2-2z',
        'production' => 'M17 10.5V7a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-3.5l4 4v-11l-4 4z',
        'editing'    => 'M20.7 5.6l-2.3-2.3a1 1 0 0 0-1.4 0L3 17.2V21h3.8L20.7 7a1 1 0 0 0 0-1.4zM8 19l-3 0v-3l9.9-9.9 3 3L8 19z',
        'team'       => 'M12 12a4 4 0 1 0-4-4 4 4 0 0 0 4 4zm0 2c-3.3 0-10 1.7-10 5v3h20v-3c0-3.3-6.7-5-10-5z',
        'tasks'      => 'M9 16.2l-3.5-3.5L4 14.2 9 19 20 8l-1.4-1.4L9 16.2zM19 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2z',
        'schedule'   => 'M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V10h14v10zM5 8V6h14v2H5z',
        'deliveries' => 'M20 8h-3V4H3v13h2a3 3 0 0 0 6 0h4a3 3 0 0 0 6 0h2v-6l-3-3zM8 19a1.5 1.5 0 1 1 1.5-1.5A1.5 1.5 0 0 1 8 19zm9 0a1.5 1.5 0 1 1 1.5-1.5A1.5 1.5 0 0 1 17 19zm-1-9V5h2l2.4 5H16z',
        'approvals'  => 'M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm-2 15l-5-5 1.4-1.4L10 14.2l7.6-7.6L19 8l-9 9z',
        'quotations' => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z',
        'invoices'   => 'M19 3H5a2 2 0 0 0-2 2v16l3-2 2 2 2-2 2 2 2-2 2 2 2-2 3 2V5a2 2 0 0 0-2-2zm-3 10H8v-2h8v2zm0-4H8V7h8v2z',
        'payments'   => 'M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 14H4v-4h16v4zm0-8H4V6h16v4z',
        'expenses'   => 'M11.8 10.9c-2.3-.6-3-1.2-3-2.2 0-1.1 1.1-1.9 2.8-1.9 1.8 0 2.5.9 2.6 2.1h2.3c-.1-1.7-1.1-3.3-3.3-3.8V3h-3v2.1C7.9 5.5 6.3 6.9 6.3 8.7c0 2.2 1.8 3.3 4.4 3.9 2.4.6 2.9 1.4 2.9 2.4 0 .7-.5 1.9-2.8 1.9-2.1 0-3-1-3.1-2.1H5.4c.1 2.2 1.8 3.4 3.7 3.8V21h3v-2.1c2.2-.4 3.9-1.7 3.9-3.9 0-2.8-2.4-3.7-4.2-4.1z',
        'profit'     => 'M4 20h16v2H4v-2zM4 3l6 5-3.5 1.5L13 16l-2.5 1L4 10l3-1.5L4 3zm7 13.5L18 8l2 1.5-7 8.5-2-1.5z',
        'reminders'  => 'M12 22a2 2 0 0 0 2-2h-4a2 2 0 0 0 2 2zm6-6v-5a6 6 0 0 0-5-5.9V4a1 1 0 0 0-2 0v1.1A6 6 0 0 0 6 11v5l-2 2v1h16v-1l-2-2z',
        'notifications' => 'M12 22a2 2 0 0 0 2-2h-4a2 2 0 0 0 2 2zm7-6v-5a7 7 0 0 0-5.5-6.8V3a1.5 1.5 0 0 0-3 0v1.2A7 7 0 0 0 5 11v5l-2 2v1h18v-1l-2-2z',
        'files'      => 'M4 8V4a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v2H4zm0 2h16l-1.5 10.1a2 2 0 0 1-2 1.9H7.5a2 2 0 0 1-2-1.9L4 10z',
        'reports'    => 'M5 21V9h4v12H5zm5 0V3h4v18h-4zm5 0v-7h4v7h-4z',
        'portal'     => 'M12 2a5 5 0 0 1 5 5v3h1a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h1V7a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v3h6V7a3 3 0 0 0-3-3z',
        'settings'   => 'M19.4 13a7.6 7.6 0 0 0 0-2l2-1.6a.5.5 0 0 0 .1-.6l-1.9-3.3a.5.5 0 0 0-.6-.2l-2.4 1a7.6 7.6 0 0 0-1.7-1l-.4-2.5a.5.5 0 0 0-.5-.4h-3.8a.5.5 0 0 0-.5.4L9.3 5.3a7.6 7.6 0 0 0-1.7 1l-2.4-1a.5.5 0 0 0-.6.2L2.7 8.8a.5.5 0 0 0 .1.6L4.8 11a7.6 7.6 0 0 0 0 2l-2 1.6a.5.5 0 0 0-.1.6l1.9 3.3c.1.2.4.3.6.2l2.4-1a7.6 7.6 0 0 0 1.7 1l.4 2.5c0 .2.2.4.5.4h3.8c.2 0 .4-.2.5-.4l.4-2.5a7.6 7.6 0 0 0 1.7-1l2.4 1c.2.1.5 0 .6-.2l1.9-3.3a.5.5 0 0 0-.1-.6L19.4 13zM12 15.5A3.5 3.5 0 1 1 15.5 12 3.5 3.5 0 0 1 12 15.5z',
    ];
}

function vkf_nav(): array
{
    return [
        ['overview',    'Overview',            'index.php',              'dashboard.view'],
        ['leads',       'Leads & Enquiries',   'modules/leads/index.php','leads.manage'],
        ['clients',     'Clients',             'modules/clients/index.php','clients.manage'],
        ['projects',    'Projects',            'modules/projects/index.php','projects.manage'],
        ['production',  'Video Production',    'modules/production/index.php','production.manage'],
        ['editing',     'Editing Workspace',   'modules/editing/index.php','editing.manage'],
        ['team',        'Team Management',     'modules/team/index.php', 'team.manage'],
        ['tasks',       'Tasks',               'modules/tasks/index.php','tasks.manage'],
        ['schedule',    'Calendar & Schedule', 'modules/schedule/index.php','schedule.manage'],
        ['deliveries',  'Deliveries',          'modules/deliveries/index.php','deliveries.manage'],
        ['approvals',   'Client Approvals',    'modules/approvals/index.php','approvals.manage'],
        ['quotations',  'Quotations',          'modules/quotations/index.php','quotations.manage'],
        ['invoices',    'Invoices',            'modules/invoices/index.php','invoices.manage'],
        ['payments',    'Payments',            'modules/payments/index.php','payments.manage'],
        ['expenses',    'Expenses',            'modules/expenses/index.php','expenses.manage'],
        ['profit',      'Revenue & Profit',    'modules/profit/index.php','reports.view'],
        ['reminders',   'Reminders',           'modules/reminders/index.php','reminders.manage'],
        ['notifications','Notifications',      'modules/notifications/index.php','notifications.manage'],
        ['files',       'File Manager',        'modules/files/index.php','files.manage'],
        ['reports',     'Reports',             'modules/reports/index.php','reports.view'],
        ['portal',      'Client Portal',       'modules/portal/index.php','clients.manage'],
        ['settings',    'Settings',            'modules/settings/index.php','settings.manage'],
    ];
}

function render_header(string $title, string $active, string $base = '..'): void
{
    $u = Auth::requireLogin();
    $csrf = Auth::csrfToken();
    $icons = vkf_icons();
    $initials = mb_strtoupper(mb_substr($u['name'], 0, 1) . (str_contains($u['name'], ' ')
        ? mb_substr(explode(' ', trim($u['name']))[1] ?? '', 0, 1) : ''));
    ?>
<!doctype html>
<html lang="en" data-theme="<?= e($u['theme']) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e($csrf) ?>">
<title><?= e($title) ?> · <?= e(setting('business_name', 'VK.Frames')) ?></title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' rx='5' fill='%23570D14'/><path d='M8 7l8 5-8 5z' fill='%23D92332'/></svg>">
<link rel="stylesheet" href="<?= $base ?>/assets/css/app.css">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<div class="app-shell" id="appShell">
  <aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <div class="sidebar-brand">
      <span class="brand-mark">▶</span>
      <span class="brand-text"><?= e(setting('business_name', 'VK.Frames')) ?></span>
      <button class="sidebar-collapse" id="sidebarCollapse" aria-label="Collapse sidebar">⟨</button>
    </div>
    <nav class="sidebar-nav">
      <p class="nav-section">Workspace</p>
      <?php
      $i = 0;
      foreach (vkf_nav() as $item):
          if (!Auth::can(match ($item[0]) {
              'overview' => 'dashboard.view',
              'leads' => 'leads.manage', 'clients' => 'clients.manage',
              'projects' => 'projects.manage', 'production' => 'production.manage',
              'editing' => 'editing.manage', 'team' => 'team.manage',
              'tasks' => 'tasks.manage', 'schedule' => 'schedule.manage',
              'deliveries' => 'deliveries.manage', 'approvals' => 'approvals.manage',
              'quotations' => 'quotations.manage', 'invoices' => 'invoices.manage',
              'payments' => 'payments.manage', 'expenses' => 'expenses.manage',
              'profit' => 'reports.view', 'reminders' => 'reminders.manage',
              'notifications' => 'notifications.manage', 'files' => 'files.manage',
              'reports' => 'reports.view', 'portal' => 'clients.manage',
              'settings' => 'settings.manage',
              default => 'dashboard.view',
          })) continue;
          $i++;
          $cls = 'nav-item' . ($active === $item[0] ? ' active' : '');
      ?>
      <a class="<?= $cls ?>" href="<?= $base ?>/<?= $item[2] ?>">
        <span class="nav-num"><?= str_pad((string) $i, 2, '0', STR_PAD_LEFT) ?></span>
        <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $icons[$item[0]] ?>"/></svg>
        <span class="nav-label"><?= e($item[1]) ?></span>
      </a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <a class="nav-item" href="<?= $base ?>/logout.php"><svg class="nav-icon" viewBox="0 0 24 24"><path d="M10 17v-2H4v-2h6v-2l3 3-3 3zM9 4h10a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H9v-2h10V6H9V4z"/></svg><span class="nav-label">Sign out</span></a>
    </div>
  </aside>

  <div class="main-wrap">
    <header class="topbar">
      <button class="btn-icon menu-toggle" id="menuToggle" aria-label="Toggle menu">☰</button>
      <form class="global-search" role="search" onsubmit="return false;">
        <svg viewBox="0 0 24 24" class="search-icon"><path d="M15.5 14h-.8l-.3-.3a6.5 6.5 0 1 0-.7.7l.3.3v.8l5 5 1.5-1.5-5-5zm-6 0a4.5 4.5 0 1 1 4.5-4.5 4.5 4.5 0 0 1-4.5 4.5z"/></svg>
        <input type="search" id="globalSearch" placeholder="Search clients, projects, invoices…" autocomplete="off" aria-label="Global search">
        <div class="search-results" id="searchResults" hidden></div>
      </form>
      <div class="topbar-actions">
        <button class="btn-icon" id="themeToggle" aria-label="Toggle theme" title="Toggle theme">◐</button>
        <div class="notif-wrap">
          <button class="btn-icon" id="notifBell" aria-label="Notifications">
            <svg viewBox="0 0 24 24"><path d="M12 22a2 2 0 0 0 2-2h-4a2 2 0 0 0 2 2zm7-6v-5a7 7 0 0 0-5.5-6.8V3a1.5 1.5 0 0 0-3 0v1.2A7 7 0 0 0 5 11v5l-2 2v1h18v-1l-2-2z"/></svg>
            <span class="notif-badge" id="notifBadge" hidden>0</span>
          </button>
          <div class="notif-panel" id="notifPanel" hidden>
            <div class="notif-head"><strong>Notifications</strong>
              <button class="link-btn" id="markAllRead">Mark all read</button></div>
            <div class="notif-list" id="notifList"></div>
            <a class="notif-foot" href="<?= $base ?>/modules/notifications/index.php">View all notifications</a>
          </div>
        </div>
        <div class="user-chip" title="<?= e($u['role_name']) ?>">
          <span class="avatar"><?= e($initials) ?></span>
          <span class="user-meta"><strong><?= e($u['name']) ?></strong><small><?= e($u['role_name']) ?></small></span>
        </div>
      </div>
    </header>
    <main class="page" id="main">
    <?php
}

function render_footer(string $base = '..'): void
{
    ?>
    </main>
    <footer class="app-foot">
      <span><?= e(setting('business_name', 'VK.Frames')) ?> · Business Management Platform</span>
      <span><?= e(date('l, d F Y')) ?></span>
    </footer>
  </div>
</div>
<div id="toasts" class="toasts" aria-live="polite"></div>
<script>
  window.VKF = { base: '<?= $base ?>', csrf: '<?= e(Auth::csrfToken()) ?>',
                 user: { name: '<?= e(Auth::user()['name']) ?>', role: '<?= e(Auth::user()['role_slug']) ?>',
                         theme: '<?= e(Auth::user()['theme']) ?>' } };
</script>
<script src="<?= $base ?>/assets/js/app.js" defer></script>
</body>
</html>
    <?php
}
