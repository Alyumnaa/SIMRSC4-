<?php
declare(strict_types=1);

if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

return [
    'db' => [
        'host' => 'REPLACE_WITH_MYSQL_HOST_FROM_INFINITYFREE_PANEL',
        'port' => 3306,
        'name' => 'REPLACE_WITH_FULL_DATABASE_NAME',
        'username' => 'REPLACE_WITH_DATABASE_USERNAME',
        'password' => 'REPLACE_WITH_DATABASE_PASSWORD',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'timezone' => 'Asia/Jakarta',
        'session_idle_minutes' => 30,
        'login_max_attempts' => 5,
        'login_window_minutes' => 15,
        'debug' => false,
        'secure_cookies' => true,
        'require_https' => true,
    ],
];
