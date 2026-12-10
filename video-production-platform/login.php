<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/auth.php';

Auth::startSession();
if (Auth::check()) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals(Auth::csrfToken(), (string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Session expired. Please try again.');
        }
        Auth::attempt((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''),
            !empty($_POST['remember']));
        header('Location: index.php'); exit;
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}
$csrf = Auth::csrfToken();
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · VK.Frames</title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><rect width='24' height='24' rx='5' fill='%23570D14'/><path d='M8 7l8 5-8 5z' fill='%23D92332'/></svg>">
<link rel="stylesheet" href="assets/css/app.css">
<style>
.login-wrap { min-height: 100vh; display: grid; grid-template-columns: 1.1fr 1fr; }
.login-hero {
  position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: flex-end;
  padding: 60px; color: var(--cream);
  background: linear-gradient(140deg, #3B090C 0%, #570D14 45%, #A81726 130%);
}
.login-hero::after { content: "▶"; position: absolute; right: -40px; top: 30%; font-size: 340px; opacity: .06; }
.login-hero h1 { font-size: 44px; line-height: 1.15; color: #fff; max-width: 480px; }
.login-panel { display: grid; place-items: center; padding: 40px 24px; }
.login-card { width: 100%; max-width: 400px; }
.login-card .card { padding: 30px; }
.err { background: rgba(255, 83, 100, .12); border: 1px solid rgba(255, 83, 100, .35); color: #FF7A85;
  border-radius: 10px; padding: 10px 14px; margin-bottom: 14px; font-size: 13px; }
.demo-note { margin-top: 16px; font-size: 12px; color: var(--text-secondary); border: 1px dashed var(--border-strong);
  border-radius: 10px; padding: 10px 12px; }
.demo-note code { color: var(--cream); background: var(--surface); padding: 1px 5px; border-radius: 5px; }
@media (max-width: 860px) { .login-wrap { grid-template-columns: 1fr; } .login-hero { display: none; } }
</style>
</head>
<body>
<div class="login-wrap">
  <div class="login-hero">
    <small style="letter-spacing:3px;text-transform:uppercase;opacity:.75">VK.Frames · Business Platform</small>
    <h1>Every frame of your video business, in one place.</h1>
    <p style="max-width:460px;opacity:.85">Leads, clients, projects, editing workflows, deliveries, invoices, payments and profit — managed end to end.</p>
  </div>
  <div class="login-panel">
    <div class="login-card">
      <div class="card">
        <h2 style="margin-bottom:4px">Welcome back</h2>
        <p class="muted" style="margin:0 0 20px">Sign in to your workspace.</p>
        <?php if ($error): ?><div class="err"><?= e($error) ?></div><?php endif; ?>
        <form method="post" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
          <div class="field"><label for="email">Email</label>
            <input id="email" name="email" type="email" required autofocus autocomplete="username"></div>
          <div class="field"><label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"></div>
          <label style="display:flex;gap:8px;align-items:center;font-size:13px;margin-bottom:16px">
            <input type="checkbox" name="remember" style="width:auto"> Remember me for 30 days</label>
          <button class="btn btn-primary" style="width:100%;justify-content:center" type="submit">Sign in</button>
        </form>
        <div class="demo-note">
          <strong>Demo logins</strong> (from database/seed.sql):<br>
          Owner <code>owner@vkframes.test</code> / <code>Owner@123</code><br>
          Editor <code>editor@vkframes.test</code> / <code>Editor@123</code><br>
          Finance <code>finance@vkframes.test</code> / <code>Finance@123</code><br>
          Client portal <code>client@airestudio.test</code> / <code>Client@123</code>
        </div>
        <p style="margin:14px 0 0;text-align:center">
          <a class="link-btn" href="client-portal/login.php">Client portal sign-in →</a></p>
      </div>
    </div>
  </div>
</div>
</body>
</html>
