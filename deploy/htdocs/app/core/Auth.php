<?php
declare(strict_types=1);

if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

final class Auth
{
    private const TRIAGE_ROLES = ['admin', 'perawat', 'dokter'];
    private const CLINICAL_VIEW_ROLES = ['admin', 'perawat', 'dokter', 'kepala_igd'];
    private const CLINICAL_EDIT_ROLES = ['admin', 'perawat', 'dokter'];
    private const DIAGNOSIS_EDIT_ROLES = ['admin', 'dokter'];
    private const ROOM_MOVE_ROLES = ['admin', 'perawat', 'dokter'];
    private const VISIT_COMPLETE_ROLES = ['admin', 'dokter'];
    private const FILE_CONFIRM_ROLES = ['admin', 'administrasi'];

    public static function user(): ?array
    {
        return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
    }

    public static function isLoggedIn(): bool
    {
        return self::user() !== null;
    }

    public static function homePage(): string
    {
        return (self::user()['role'] ?? '') === 'petugas_ambulans' ? 'ambulans' : 'ruangan';
    }

    public static function canTriage(): bool
    {
        $user = self::user();
        return $user !== null && in_array($user['role'] ?? '', self::TRIAGE_ROLES, true);
    }

    private static function hasRole(array $roles): bool
    {
        $user = self::user();
        return $user !== null && in_array($user['role'] ?? '', $roles, true);
    }

    public static function canViewClinical(): bool
    {
        return self::hasRole(self::CLINICAL_VIEW_ROLES);
    }

    public static function canViewReports(): bool
    {
        return self::hasRole(['admin', 'kepala_igd', 'dokter', 'perawat', 'administrasi']);
    }

    public static function canViewClinicalReportDetails(): bool
    {
        return self::hasRole(['admin', 'kepala_igd', 'dokter', 'perawat']);
    }

    public static function canViewRooms(): bool
    {
        return self::hasRole(['admin', 'administrasi', 'perawat', 'dokter', 'kepala_igd']);
    }

    public static function canEditClinical(): bool
    {
        return self::hasRole(self::CLINICAL_EDIT_ROLES);
    }

    public static function canEditDiagnosis(): bool
    {
        return self::hasRole(self::DIAGNOSIS_EDIT_ROLES);
    }

    public static function canMoveVisit(): bool
    {
        return self::hasRole(self::ROOM_MOVE_ROLES);
    }

    public static function canCompleteVisit(): bool
    {
        return self::hasRole(self::VISIT_COMPLETE_ROLES);
    }

    public static function canConfirmFile(): bool
    {
        return self::hasRole(self::FILE_CONFIRM_ROLES);
    }

    public static function canManageAmbulance(): bool
    {
        return self::hasRole(['admin', 'administrasi', 'petugas_ambulans']);
    }

    public static function canOperateQueue(): bool
    {
        return self::hasRole(['admin', 'administrasi', 'petugas_ambulans']);
    }

    public static function isAdmin(): bool
    {
        return self::hasRole(['admin']);
    }

    public static function requirePermission(bool $allowed, PDO $pdo, string $resource): void
    {
        if (!$allowed) {
            self::recordPermissionDenial($pdo, $resource);
            http_response_code(403);
            render('errors/403');
            exit;
        }
    }

    public static function requireLogin(PDO $pdo, int $idleMinutes): void
    {
        $user = self::user();
        if ($user === null) {
            flash('warning', 'Silakan masuk untuk melanjutkan.');
            redirect(url('login'));
        }

        $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
        if ($lastActivity > 0 && time() - $lastActivity > $idleMinutes * 60) {
            self::logout();
            flash('warning', 'Sesi berakhir karena tidak aktif. Silakan masuk kembali.');
            redirect(url('login'));
        }

        $statement = $pdo->prepare(
            'SELECT id, username, full_name, role, is_active FROM igd_users WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => (int) $user['id']]);
        $currentUser = $statement->fetch();
        if (!is_array($currentUser) || (int) $currentUser['is_active'] !== 1) {
            self::logout();
            flash('danger', 'Akun tidak aktif atau tidak ditemukan.');
            redirect(url('login'));
        }

        unset($currentUser['is_active']);
        if ((string) ($user['role'] ?? '') !== (string) $currentUser['role']) {
            if (!session_regenerate_id(true)) {
                error_log('SIMRS IGD could not regenerate a session after a role change.');
                self::logout();
                http_response_code(503);
                exit('Sesi tidak dapat diperbarui. Silakan masuk kembali.');
            }
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $_SESSION['user'] = $currentUser;
        $_SESSION['last_activity'] = time();
    }

    public static function requireTriagePermission(PDO $pdo, string $resource): void
    {
        if (!self::canTriage()) {
            self::recordPermissionDenial($pdo, $resource);
            http_response_code(403);
            render('errors/403');
            exit;
        }
    }

    private static function recordPermissionDenial(PDO $pdo, string $resource): void
    {
        $user = self::user();
        if ($user === null) {
            return;
        }

        $statement = $pdo->prepare(
            'INSERT INTO igd_audit_logs (user_id, action, object_type, object_id, occurred_at)
             VALUES (:user, "authorization.denied", :type, 0, :at)'
        );
        $statement->execute([
            'user' => (int) $user['id'],
            'type' => 'route:' . substr($resource, 0, 34),
            'at' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s'),
        ]);
    }

    public static function login(PDO $pdo, string $username, string $password, array $config): bool
    {
        $username = trim($username);
        $windowMinutes = max(1, (int) ($config['login_window_minutes'] ?? 15));
        $maxAttempts = max(1, (int) ($config['login_max_attempts'] ?? 5));
        $ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'local'));
        $cutoff = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))
            ->modify('-' . $windowMinutes . ' minutes')->format('Y-m-d H:i:s');

        $attempts = $pdo->prepare(
            'SELECT COUNT(*) FROM igd_login_attempts
             WHERE username_key = :username AND ip_hash = :ip AND attempted_at >= :cutoff AND succeeded = 0'
        );
        $attempts->execute([
            'username' => hash('sha256', strtolower($username)),
            'ip' => $ipHash,
            'cutoff' => $cutoff,
        ]);
        if ((int) $attempts->fetchColumn() >= $maxAttempts) {
            return false;
        }

        $statement = $pdo->prepare(
            'SELECT id, username, password_hash, full_name, role, is_active
             FROM igd_users WHERE username = :username LIMIT 1'
        );
        $statement->execute(['username' => $username]);
        $user = $statement->fetch();
        $valid = is_array($user) && (int) $user['is_active'] === 1
            && password_verify($password, (string) $user['password_hash']);

        $record = $pdo->prepare(
            'INSERT INTO igd_login_attempts (username_key, ip_hash, attempted_at, succeeded)
             VALUES (:username, :ip, :at, :success)'
        );
        $record->execute([
            'username' => hash('sha256', strtolower($username)),
            'ip' => $ipHash,
            'at' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s'),
            'success' => $valid ? 1 : 0,
        ]);

        if (!$valid) {
            return false;
        }

        session_regenerate_id(true);
        unset($user['password_hash'], $user['is_active']);
        $_SESSION['user'] = $user;
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $update = $pdo->prepare('UPDATE igd_users SET last_login_at = :at WHERE id = :id');
        $update->execute([
            'at' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s'),
            'id' => (int) $user['id'],
        ]);
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            $cookie = [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ];
            if (($params['domain'] ?? '') !== '') {
                $cookie['domain'] = $params['domain'];
            }
            setcookie(session_name(), '', $cookie);
        }
        session_destroy();
    }
}
