<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Skrip ini hanya boleh dijalankan melalui CLI.\n");
    exit(1);
}

$roles = [
    'admin' => 'Administrator',
    'administrasi' => 'Petugas administrasi',
    'perawat' => 'Perawat',
    'dokter' => 'Dokter',
    'kepala_igd' => 'Kepala IGD',
    'petugas_ambulans' => 'Petugas ambulans',
];

function prompt(string $label): string
{
    fwrite(STDOUT, $label);
    return trim((string) fgets(STDIN));
}

function prompt_hidden_password(): string
{
    if (PHP_OS_FAMILY === 'Windows') {
        $script = '$s=Read-Host "Kata sandi (input tersembunyi)" -AsSecureString; '
            . '$b=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($s); '
            . 'try {[Runtime.InteropServices.Marshal]::PtrToStringBSTR($b)} '
            . 'finally {[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b)}';
        $process = proc_open(
            ['powershell.exe', '-NoLogo', '-NoProfile', '-Command', $script],
            [0 => STDIN, 1 => ['pipe', 'w'], 2 => STDERR],
            $pipes
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Tidak dapat membuka prompt sandi aman PowerShell.');
        }
        $password = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $status = proc_close($process);
        if ($status !== 0 || !is_string($password)) {
            throw new RuntimeException('Input sandi aman gagal.');
        }
        return rtrim($password, "\r\n");
    }

    $isTerminal = function_exists('stream_isatty') && stream_isatty(STDIN);
    if ($isTerminal) {
        exec('stty -echo');
        fwrite(STDOUT, "Kata sandi (input tersembunyi): ");
    } else {
        fwrite(STDOUT, "Kata sandi (stdin tidak interaktif): ");
    }
    $password = rtrim((string) fgets(STDIN), "\r\n");
    if ($isTerminal) {
        exec('stty echo');
        fwrite(STDOUT, PHP_EOL);
    }
    return $password;
}

try {
    $username = prompt('Nama pengguna (huruf, angka, titik, garis bawah, atau strip): ');
    if (!preg_match('/^[A-Za-z0-9._-]{3,80}$/', $username)) {
        throw new InvalidArgumentException('Nama pengguna harus 3–80 karakter dan hanya memakai huruf, angka, titik, garis bawah, atau strip.');
    }
    $fullName = prompt('Nama tampilan (gunakan identitas demo fiktif): ');
    if ($fullName === '' || preg_match_all('/./us', $fullName) > 150) {
        throw new InvalidArgumentException('Nama tampilan wajib diisi dan maksimal 150 karakter.');
    }

    fwrite(STDOUT, "Peran tersedia: " . implode(', ', array_keys($roles)) . PHP_EOL);
    $role = prompt('Peran: ');
    if (!isset($roles[$role])) {
        throw new InvalidArgumentException('Peran tidak dikenal.');
    }

    $password = prompt_hidden_password();
    $confirmation = prompt_hidden_password();
    if (strlen($password) < 12 || strlen($password) > 4096) {
        throw new InvalidArgumentException('Kata sandi harus memiliki 12–4096 karakter.');
    }
    if (!hash_equals($password, $confirmation)) {
        throw new InvalidArgumentException('Konfirmasi kata sandi tidak cocok.');
    }

    $quote = static fn(string $value): string => "'" . str_replace("'", "''", $value) . "'";
    $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
    $sql = "INSERT INTO igd_users (username, password_hash, full_name, role, is_active, created_at, updated_at) VALUES ("
        . $quote($username) . ', '
        . $quote(password_hash($password, PASSWORD_DEFAULT)) . ', '
        . $quote($fullName) . ', '
        . $quote($role) . ', 1, '
        . $quote($now) . ', '
        . $quote($now) . ");\n";
    unset($password, $confirmation);

    $outputDir = __DIR__ . '/private';
    if (!is_dir($outputDir) && !mkdir($outputDir, 0700, true) && !is_dir($outputDir)) {
        throw new RuntimeException('Folder privat untuk file SQL tidak dapat dibuat.');
    }
    $outputFile = $outputDir . DIRECTORY_SEPARATOR . 'create-user-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sql';
    $handle = fopen($outputFile, 'x');
    if ($handle === false) {
        throw new RuntimeException('File SQL privat tidak dapat dibuat.');
    }
    fwrite($handle, "-- Akun demo lokal; impor sekali melalui phpMyAdmin, lalu hapus file ini.\n" . $sql);
    fclose($handle);
    @chmod($outputFile, 0600);

    fwrite(STDOUT, "INSERT akun ber-hash dibuat di:\n" . $outputFile . PHP_EOL);
    fwrite(STDOUT, "Impor file tersebut ke database demo yang benar, kemudian hapus file privat setelah berhasil.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Gagal membuat akun: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
