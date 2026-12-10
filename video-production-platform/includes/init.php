<?php
declare(strict_types=1);

/**
 * Application bootstrap. Include this at the top of every entry point.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';

$APP_CONFIG = require __DIR__ . '/../config/config.php';
date_default_timezone_set($APP_CONFIG['app']['timezone']);

if ($APP_CONFIG['app']['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
    set_exception_handler(function (Throwable $e) use ($APP_CONFIG): void {
        error_log('VKF error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        if (Auth::isApiCall()) {
            json_fail('A server error occurred. Please try again.', 500);
        }
        http_response_code(500);
        echo '<!doctype html><meta charset="utf-8"><title>Error</title>'
           . '<body style="font-family:sans-serif;background:#260707;color:#FFF0D1;'
           . 'display:grid;place-items:center;height:100vh;margin:0">'
           . '<div><h1>Something went wrong</h1><p>Please try again or contact support.</p></div></body>';
    });
}

/** Base URL helper for links inside pages. */
function base_url(string $path = ''): string
{
    global $APP_CONFIG;
    $base = rtrim($APP_CONFIG['app']['base_url'], '/');
    if ($base === '') {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
    }
    return $base . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

/** Absolute URL of this deployment (used in emails / WhatsApp messages). */
function app_base_url(): string
{
    global $APP_CONFIG;
    if ($APP_CONFIG['app']['base_url'] !== '') return rtrim($APP_CONFIG['app']['base_url'], '/');
    $scheme = (($_SERVER['HTTPS'] ?? '') === 'on') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
    return $scheme . '://' . $host . $dir;
}
