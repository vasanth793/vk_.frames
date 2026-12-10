<?php
/**
 * VK.Frames platform configuration.
 * Copy to config.php on deployment and adjust values.
 * Values here are safe defaults for a fresh install.
 */
return [
    'db' => [
        'host'    => getenv('DB_HOST') ?: 'localhost',
        'port'    => getenv('DB_PORT') ?: '3306',
        'name'    => getenv('DB_NAME') ?: 'vkframes',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name'      => 'VK.Frames',
        'base_url'  => getenv('APP_URL') ?: '',      // e.g. https://vkframes.test/video-production-platform
        'timezone'  => 'Asia/Kolkata',
        'env'       => getenv('APP_ENV') ?: 'production', // production | development
        'debug'     => (getenv('APP_DEBUG') ?: '0') === '1',
        'demo_mode' => false,
    ],
    'security' => [
        'session_name'      => 'VKFSESSID',
        'session_lifetime'  => 60 * 60 * 8,        // 8 hours
        'remember_lifetime' => 60 * 60 * 24 * 30, // 30 days
        'login_max_attempts'=> 8,                 // per IP+email window
        'login_window_min'  => 15,
        'cron_token'        => getenv('CRON_TOKEN') ?: 'change-this-cron-token',
    ],
    'uploads' => [
        'dir'         => dirname(__DIR__) . '/uploads',
        'max_mb'      => 512,
        'allowed_ext' => ['mp4','mov','m4v','zip','pdf','jpg','jpeg','png','gif','webp','mp3','wav','psd','aep','prproj','doc','docx','xlsx','csv'],
    ],
];
