<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
Auth::startSession();
Auth::logout();
header('Location: login.php');
exit;
