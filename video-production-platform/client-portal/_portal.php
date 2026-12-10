<?php
declare(strict_types=1);

/**
 * Client portal bootstrap + shell. Clients only ever see their own records:
 * every query is scoped by users.client_id.
 */

require_once __DIR__ . '/../includes/init.php';

function portal_user(): array
{
    $u = Auth::user();
    if (!$u) { header('Location: login.php'); exit; }
    if ($u['role_slug'] !== 'client') {
        http_response_code(403);
        exit('403 — This portal is for client accounts. Staff should use the main application.');
    }
    if (!$u['client_id']) {
        http_response_code(403);
        exit('403 — Your account is not linked to a client profile. Please contact us.');
    }
    return $u;
}

function portal_header(string $title, string $active): void
{
    $u = portal_user();
    $client = DB::one('SELECT name, brand_name FROM clients WHERE id = ?', [Auth::clientId()]);
    $nav = [
        'index'      => ['Overview', 'index.php'],
        'projects'   => ['My Projects', 'projects.php'],
        'deliveries' => ['Videos & Approvals', 'deliveries.php'],
        'invoices'   => ['Invoices & Billing', 'invoices.php'],
    ];
    ?>
<!doctype html>
<html lang="en" data-theme="<?= e($u['theme']) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Client Portal</title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' rx='5' fill='%23570D14'/><path d='M8 7l8 5-8 5z' fill='%23D92332'/></svg>">
<link rel="stylesheet" href="../assets/css/app.css">
<style>
.portal-top { background: linear-gradient(120deg, #3B090C, #570D14); border-bottom: 1px solid var(--border);
  color: #fff; padding: 18px 26px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
.portal-nav { display: flex; gap: 6px; flex-wrap: wrap; margin-left: auto; }
.portal-nav a { color: #D4BDBD; padding: 7px 13px; border-radius: 9px; font-size: 13.5px; font-weight: 600; }
.portal-nav a:hover { color: #fff; text-decoration: none; background: rgba(255, 240, 209, .08); }
.portal-nav a.active { background: var(--accent); color: #fff; }
.portal-main { max-width: 1100px; margin: 0 auto; padding: 26px 20px 60px; }
@media (max-width: 720px) { .portal-nav { margin-left: 0; width: 100%; } }
</style>
</head>
<body>
<div class="portal-top">
  <div>
    <strong style="font-family:var(--font-serif);font-size:19px">▶ <?= e(setting('business_name', 'VK.Frames')) ?></strong>
    <div style="font-size:12px;color:#D4BDBD">Client Portal · <?= e($client['brand_name'] ?: $client['name']) ?></div>
  </div>
  <nav class="portal-nav">
    <?php foreach ($nav as $key => [$label, $href]): ?>
      <a class="<?= $active === $key ? 'active' : '' ?>" href="<?= $href ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="logout.php">Sign out</a>
  </nav>
</div>
<div class="portal-main">
    <?php
}

function portal_footer(): void
{
    ?>
    <p style="text-align:center;color:var(--text-secondary);font-size:12.5px;margin-top:40px">
      <?= e(setting('business_name', 'VK.Frames')) ?> · <?= e(setting('business_email', '')) ?> · <?= e(setting('business_phone', '')) ?>
    </p>
    </div>
    <div id="toasts" class="toasts" aria-live="polite"></div>
    <script>window.VKF = { base: '..', csrf: '<?= e(Auth::csrfToken()) ?>' };</script>
    <script src="../assets/js/app.js" defer></script>
    </body></html>
    <?php
}

function portal_contact_button(): void
{
    $link = whatsapp_link(setting('business_phone', ''), 'Hello ' . setting('business_name', 'VK.Frames') . ', I have a question about my project.');
    if ($link): ?>
      <a class="btn wa-btn" href="<?= e($link) ?>" target="_blank" rel="noopener">💬 Contact us on WhatsApp</a>
    <?php endif;
}
