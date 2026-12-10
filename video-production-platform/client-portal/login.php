<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/_portal.php';

Auth::startSession();
if (Auth::check() && Auth::isClient()) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals(Auth::csrfToken(), (string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Session expired. Please try again.');
        }
        Auth::attempt((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''), false, true);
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
<title>Client Portal Sign in</title>
<link rel="stylesheet" href="../assets/css/app.css">
</head>
<body>
<div style="min-height:100vh;display:grid;place-items:center;padding:20px">
  <div class="card" style="max-width:420px;width:100%">
    <h1 style="font-size:26px">▶ <?= e(setting('business_name', 'VK.Frames')) ?></h1>
    <p class="muted">Client portal — view your projects, approve videos, and see invoices.</p>
    <?php if ($error): ?>
      <div style="background:rgba(255,83,100,.12);border:1px solid rgba(255,83,100,.35);color:#FF7A85;border-radius:10px;padding:10px 14px;margin-bottom:14px;font-size:13px"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
      <div class="field"><label for="email">Email</label>
        <input id="email" name="email" type="email" required autofocus autocomplete="username"></div>
      <div class="field"><label for="password">Password</label>
        <input id="password" name="password" type="password" required autocomplete="current-password"></div>
      <button class="btn btn-primary" style="width:100%;justify-content:center" type="submit">Sign in</button>
    </form>
    <p style="margin-top:14px"><a class="link-btn" href="../login.php">Staff sign-in →</a></p>
  </div>
</div>
</body>
</html>
