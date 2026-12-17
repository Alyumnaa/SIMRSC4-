<?php
declare(strict_types=1);

if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

final class Database
{
    /** @param array<string, mixed> $settings */
    public static function connect(array $settings): PDO
    {
        $host = (string) ($settings['host'] ?? '');
        $port = (int) ($settings['port'] ?? 3306);
        $name = (string) ($settings['name'] ?? '');
        $charset = (string) ($settings['charset'] ?? 'utf8mb4');

        if ($host === '' || $name === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $charset)) {
            throw new InvalidArgumentException('Pengaturan database tidak lengkap.');
        }

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);
        return new PDO($dsn, (string) ($settings['username'] ?? ''), (string) ($settings['password'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+07:00'",
        ]);
    }
}
