<?php
declare(strict_types=1);

if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'simrs_igd_demo',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'timezone' => 'Asia/Jakarta',
        'session_idle_minutes' => 30,
        'login_max_attempts' => 5,
        'login_window_minutes' => 15,
        'debug' => true,
        'secure_cookies' => false,
        'require_https' => false,
    ],
];
