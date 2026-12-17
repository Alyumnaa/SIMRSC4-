<?php
declare(strict_types=1);

if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (!defined('IGD_BOOTSTRAPPED')) {
    define('IGD_BOOTSTRAPPED', true);
}
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/core/helpers.php';

$configFile = __DIR__ . '/config/local.php';
if (!is_file($configFile)) {
    http_response_code(503);
    echo 'Konfigurasi lokal belum tersedia. Salin app/config/example.php menjadi app/config/local.php, '
        . 'lalu isi koneksi database secara privat. Untuk langkah lengkap, baca README.md.';
    exit;
}

$config = require $configFile;
if (!is_array($config) || !isset($config['db'], $config['app'])) {
    http_response_code(503);
    echo 'Konfigurasi aplikasi tidak valid. Periksa file lokal sesuai README.md.';
    exit;
}

$debug = (bool) ($config['app']['debug'] ?? true);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');

date_default_timezone_set((string) ($config['app']['timezone'] ?? 'Asia/Jakarta'));

$httpsRequest = request_is_https($_SERVER);
if (($config['app']['require_https'] ?? false) && !$httpsRequest && PHP_SAPI !== 'cli') {
    http_response_code(400);
    header('Cache-Control: no-store');
    exit('Koneksi HTTPS diperlukan.');
}

foreach ([
    'session.use_strict_mode' => '1',
    'session.use_only_cookies' => '1',
    'session.use_trans_sid' => '0',
] as $setting => $value) {
    $previous = ini_set($setting, $value);
    if ($previous === false && ini_get($setting) !== $value) {
        error_log('SIMRS IGD could not enable required session setting: ' . $setting);
        http_response_code(503);
        exit('Pengaturan sesi server tidak memenuhi persyaratan keamanan.');
    }
}

$secureCookie = $httpsRequest || (bool) ($config['app']['secure_cookies'] ?? false);
session_name('SIMRS_IGD');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secureCookie,
    'httponly' => true,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/Security.php';

try {
    $pdo = Database::connect($config['db']);
} catch (PDOException $exception) {
    error_log('SIMRS IGD database connection failed: ' . $exception->getMessage());
    http_response_code(503);
    echo 'Database belum dapat dihubungi. Periksa MySQL dan konfigurasi lokal, kemudian coba lagi.';
    exit;
}
