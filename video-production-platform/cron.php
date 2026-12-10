<?php
declare(strict_types=1);

/**
 * Cron wrapper for shared hosting (cPanel: every 5 minutes):
 *   /usr/local/bin/php /home/USER/public_html/video-production-platform/cron.php
 * Or via HTTP with the token from config:
 *   curl -s "https://site/video-production-platform/api/index.php?resource=cron&token=YOUR_CRON_TOKEN"
 * Fires due reminders and flags overdue invoices even when no user is online.
 */

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/api/handlers/system.php';

Auth::startSession();
$cfg = require __DIR__ . '/config/config.php';
$_GET['token'] = $_GET['token'] ?? $cfg['security']['cron_token'];
handle_cron();
