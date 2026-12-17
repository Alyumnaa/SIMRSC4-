<?php
declare(strict_types=1);

if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function text_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }
    $count = preg_match_all('/./us', $value);
    return $count === false ? strlen($value) : $count;
}

function first_character(string $value): string
{
    if (preg_match('/^./us', $value, $match) === 1) {
        return $match[0];
    }
    return '?';
}

function url(string $page, array $parameters = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $parameters);
}

function request_is_https(array $server): bool
{
    $https = strtolower(trim((string) ($server['HTTPS'] ?? '')));
    return ($https !== '' && $https !== 'off' && $https !== '0')
        || (int) ($server['SERVER_PORT'] ?? 0) === 443;
}

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** @return list<array{type:string,message:string}> */
function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($messages) ? $messages : [];
}

function format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    try {
        $date = new DateTimeImmutable($value, new DateTimeZone('Asia/Jakarta'));
        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        return $date->format('j') . ' ' . $months[(int) $date->format('n')] . ' '
            . $date->format('Y, H.i') . ' WIB';
    } catch (Throwable) {
        return '—';
    }
}

function age_on(?string $birthDate, string $at): ?int
{
    if ($birthDate === null || $birthDate === '') {
        return null;
    }
    try {
        return (new DateTimeImmutable($birthDate))->diff(new DateTimeImmutable($at))->y;
    } catch (Throwable) {
        return null;
    }
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . '/../views/' . $view . '.php';
}
