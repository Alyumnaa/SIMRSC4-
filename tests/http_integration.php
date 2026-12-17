<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Jalankan tes ini melalui CLI saja.\n");
    exit(1);
}

$baseUrl = getenv('SIMRS_TEST_BASE_URL') ?: 'http://127.0.0.1:8080';
$base = parse_url($baseUrl);
if (!is_array($base) || ($base['scheme'] ?? '') !== 'http'
    || !in_array($base['host'] ?? '', ['127.0.0.1', 'localhost'], true)) {
    fwrite(STDERR, "Tes HTTP hanya diizinkan ke server lokal HTTP.\n");
    exit(1);
}
$baseUrl = rtrim($baseUrl, '/');

define('IGD_BOOTSTRAPPED', true);
require __DIR__ . '/../web/app/core/Database.php';
require __DIR__ . '/../web/app/core/helpers.php';
$localConfig = __DIR__ . '/../web/app/config/local.php';
if (!is_file($localConfig)) {
    fwrite(STDERR, "Buat konfigurasi lokal dari example.php terlebih dahulu.\n");
    exit(1);
}
$config = require $localConfig;
$pdo = Database::connect($config['db']);

$suffix = bin2hex(random_bytes(4));
$nurseUsername = 'test_nurse_' . $suffix;
$adminStaffUsername = 'test_staff_' . $suffix;
$doctorUsername = 'test_doctor_' . $suffix;
$adminUsername = 'test_admin_' . $suffix;
$managedUsername = 'managed_' . $suffix;
$testRoomCode = 'TST-' . strtoupper($suffix);
$testName = '=SIMRS,Pasien Demo ' . strtoupper($suffix);
$testIds = [];
$testPasswords = [];
$passed = 0;
$failed = 0;

function check(bool $condition, string $label): void
{
    global $passed, $failed;
    fwrite(STDOUT, ($condition ? 'PASS' : 'FAIL') . ' ' . $label . PHP_EOL);
    if ($condition) {
        $passed++;
    } else {
        $failed++;
    }
}

/**
 * @return array{status:int,body:string,headers:list<string>,cookie:?string}
 */
function http_request(string $path, string $method = 'GET', array $data = [], ?string $cookie = null): array
{
    global $baseUrl;
    $headers = ['Accept: text/html'];
    if ($cookie !== null) {
        $headers[] = 'Cookie: ' . $cookie;
    }
    if ($method === 'POST') {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $method === 'POST' ? http_build_query($data) : '',
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 10,
        ],
    ]);
    $body = file_get_contents($baseUrl . $path, false, $context);
    $responseHeaders = $http_response_header ?? [];
    preg_match('/\s(\d{3})\s/', $responseHeaders[0] ?? '', $statusMatch);
    $newCookie = null;
    foreach ($responseHeaders as $header) {
        if (stripos($header, 'Set-Cookie: SIMRS_IGD=') === 0) {
            preg_match('/SIMRS_IGD=([^;]+)/', $header, $cookieMatch);
            if (isset($cookieMatch[1]) && $cookieMatch[1] !== '') {
                $newCookie = 'SIMRS_IGD=' . $cookieMatch[1];
            }
        }
    }
    return [
        'status' => (int) ($statusMatch[1] ?? 0),
        'body' => is_string($body) ? $body : '',
        'headers' => $responseHeaders,
        'cookie' => $newCookie ?? $cookie,
    ];
}

function csrf_token(string $html): ?string
{
    return preg_match('/name="_csrf" value="([a-f0-9]{64})"/', $html, $match) === 1 ? $match[1] : null;
}

function sign_in(string $username, string $password): array
{
    $loginPage = http_request('/index.php?page=login');
    $token = csrf_token($loginPage['body']);
    $cookie = $loginPage['cookie'];
    $response = http_request('/index.php?page=login-submit', 'POST', [
        '_csrf' => (string) $token,
        'username' => $username,
        'password' => $password,
    ], $cookie);
    return [$response, $response['cookie']];
}

function make_test_user(PDO $pdo, string $username, string $role, string $password): void
{
    $statement = $pdo->prepare(
        'INSERT INTO igd_users (username, password_hash, full_name, role, is_active, created_at, updated_at)
         VALUES (:username, :hash, :name, :role, 1, :created, :updated)'
    );
    $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
    $statement->execute([
        'username' => $username,
        'hash' => password_hash($password, PASSWORD_DEFAULT),
        'name' => 'Akun Tes ' . $role,
        'role' => $role,
        'created' => $now,
        'updated' => $now,
    ]);
}

function audit_token(string $html): ?string
{
    return csrf_token($html);
}

try {
    $password = bin2hex(random_bytes(16));
    $staffPassword = bin2hex(random_bytes(16));
    $doctorPassword = bin2hex(random_bytes(16));
    $adminPassword = bin2hex(random_bytes(16));
    make_test_user($pdo, $nurseUsername, 'perawat', $password);
    make_test_user($pdo, $adminStaffUsername, 'administrasi', $staffPassword);
    make_test_user($pdo, $doctorUsername, 'dokter', $doctorPassword);
    make_test_user($pdo, $adminUsername, 'admin', $adminPassword);
    $testPasswords = [
        $nurseUsername => $password,
        $adminStaffUsername => $staffPassword,
        $doctorUsername => $doctorPassword,
        $adminUsername => $adminPassword,
    ];

    $configResponse = http_request('/app/config/local.php');
    check($configResponse['status'] === 404 && trim($configResponse['body']) === '', 'direct local config request is blocked without revealing contents');

    [$failedLogin] = sign_in($nurseUsername, 'wrong-' . $password);
    check($failedLogin['status'] === 303, 'invalid credentials are rejected with redirect');

    [$login, $nurseCookie] = sign_in($nurseUsername, $password);
    check($login['status'] === 303 && is_string($nurseCookie), 'valid nurse credentials start a session');
    $loginCookieHeaders = array_values(array_filter(
        $login['headers'],
        static fn(string $header): bool => stripos($header, 'Set-Cookie: SIMRS_IGD=') === 0
    ));
    $loginCookieHeader = implode(';', $loginCookieHeaders);
    check(
        stripos($loginCookieHeader, 'httponly') !== false
            && stripos($loginCookieHeader, 'samesite=lax') !== false
            && stripos($loginCookieHeader, 'secure') === false,
        'localhost HTTP session cookie keeps HttpOnly/SameSite without Secure'
    );
    $nurseIdQuery = $pdo->prepare('SELECT id FROM igd_users WHERE username = :username');
    $nurseIdQuery->execute(['username' => $nurseUsername]);
    $nurseId = (int) $nurseIdQuery->fetchColumn();
    $loginAudit = $pdo->prepare(
        'SELECT COUNT(*) FROM igd_audit_logs WHERE user_id = :user AND action = "auth.login.succeeded"'
    );
    $loginAudit->execute(['user' => $nurseId]);
    check((int) $loginAudit->fetchColumn() === 1, 'successful login is recorded without storing credential values');

    $triagePage = http_request('/index.php?page=triage', 'GET', [], $nurseCookie);
    $triageToken = csrf_token($triagePage['body']);
    check($triagePage['status'] === 200 && $triageToken !== null, 'authorized role can open triage and receives CSRF token');

    $badCsrf = http_request('/index.php?page=triage-save', 'POST', ['_csrf' => str_repeat('0', 64)], $nurseCookie);
    check($badCsrf['status'] === 419, 'invalid CSRF token is rejected');

    $admitted = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->modify('-2 minutes');
    $createVisit = http_request('/index.php?page=triage-save', 'POST', [
        '_csrf' => (string) $triageToken,
        'full_name' => $testName,
        'date_of_birth' => '1990-01-01',
        'sex' => 'P',
        'address' => 'Alamat Demo Integrasi',
        'admitted_date' => $admitted->format('Y-m-d'),
        'admitted_time' => $admitted->format('H:i'),
        'arrival_method' => 'Jalan sendiri',
        'triage_category' => 'P1',
        'chief_complaint' => 'Keluhan uji otomatis',
        'room_id' => '1',
        'blood_pressure' => '',
        'pulse' => '',
        'respiratory_rate' => '',
        'temperature' => '',
        'spo2' => '',
    ], $nurseCookie);
    check($createVisit['status'] === 303, 'new fictional patient and visit are accepted');
    $nurseCookie = $createVisit['cookie'];

    $patientQuery = $pdo->prepare('SELECT id, medical_record_number, address FROM igd_patients WHERE full_name = :name');
    $patientQuery->execute(['name' => $testName]);
    $patient = $patientQuery->fetch();
    $patientId = is_array($patient) ? (int) $patient['id'] : 0;
    if ($patientId > 0) {
        $testIds['patient'] = $patientId;
    }
    $visitQuery = $pdo->prepare('SELECT id FROM igd_visits WHERE patient_id = :patient AND status = "active"');
    $visitQuery->execute(['patient' => $patientId]);
    $visitId = (int) ($visitQuery->fetchColumn() ?: 0);
    if ($visitId > 0) {
        $testIds['visit'] = $visitId;
    }
    $triageQuery = $pdo->prepare(
        'SELECT blood_pressure, pulse, respiratory_rate, temperature, spo2
         FROM igd_triage WHERE visit_id = :visit'
    );
    $triageQuery->execute(['visit' => $visitId]);
    $vitals = $triageQuery->fetch();
    $medicalRecordNumber = is_array($patient) ? (string) $patient['medical_record_number'] : '';
    check($medicalRecordNumber !== '' && str_starts_with($medicalRecordNumber, 'RM-'), 'new patient receives generated unique RM');
    check(is_array($patient) && $patient['address'] === 'Alamat Demo Integrasi', 'optional fictional patient address persists');
    check(is_array($vitals) && count(array_filter($vitals, static fn($value): bool => $value !== null)) === 0, 'empty optional vital values are stored as NULL');
    $placementCount = $visitId > 0
        ? (int) $pdo->query('SELECT COUNT(*) FROM igd_room_transfers WHERE visit_id = ' . $visitId)->fetchColumn()
        : 0;
    check($visitId > 0 && $placementCount === 1, 'initial room placement is stored in movement history');

    $roomPage = $medicalRecordNumber === ''
        ? ['status' => 0, 'body' => '']
        : http_request('/index.php?page=ruangan&q=' . rawurlencode($medicalRecordNumber), 'GET', [], $nurseCookie);
    check($roomPage['status'] === 200 && str_contains($roomPage['body'], e($testName)), 'new patient remains searchable after a separate page reload');

    $duplicatePage = http_request('/index.php?page=triage&patient_id=' . $patientId, 'GET', [], $nurseCookie);
    $duplicateToken = csrf_token($duplicatePage['body']);
    $duplicate = http_request('/index.php?page=triage-save', 'POST', [
        '_csrf' => (string) $duplicateToken,
        'patient_id' => (string) $patientId,
        'admitted_date' => $admitted->format('Y-m-d'),
        'admitted_time' => $admitted->format('H:i'),
        'arrival_method' => 'Jalan sendiri',
        'triage_category' => 'P2',
        'chief_complaint' => 'Percobaan duplikasi aktif',
        'room_id' => '1',
    ], $nurseCookie);
    $activeCount = $pdo->prepare('SELECT COUNT(*) FROM igd_visits WHERE patient_id = :patient AND status = "active"');
    $activeCount->execute(['patient' => $patientId]);
    $duplicateLocation = '';
    foreach ($duplicate['headers'] as $header) {
        if (stripos($header, 'Location:') === 0) {
            $duplicateLocation = $header;
        }
    }
    check(
        $duplicate['status'] === 303
            && (int) $activeCount->fetchColumn() === 1
            && str_contains($duplicateLocation, 'highlight=' . $visitId),
        'duplicate active visit is prevented and the existing card is highlighted'
    );

    [$staffLogin, $staffCookie] = sign_in($adminStaffUsername, $staffPassword);
    $staffTriage = http_request('/index.php?page=triage', 'GET', [], $staffCookie);
    check($staffLogin['status'] === 303 && $staffTriage['status'] === 403, 'administration role is denied triage access');
    $staffIdQuery = $pdo->prepare('SELECT id FROM igd_users WHERE username = :username');
    $staffIdQuery->execute(['username' => $adminStaffUsername]);
    $deniedAudit = $pdo->prepare(
        'SELECT COUNT(*) FROM igd_audit_logs
         WHERE user_id = :user AND action = "authorization.denied"
           AND object_type = "route:triage" AND object_id = 0'
    );
    $deniedAudit->execute(['user' => (int) $staffIdQuery->fetchColumn()]);
    check((int) $deniedAudit->fetchColumn() === 1, 'authenticated permission denial is recorded with its route');

    $roomsPage = http_request('/index.php?page=ruangan', 'GET', [], $staffCookie);
    $confirmToken = csrf_token($roomsPage['body']);
    check(str_contains($roomsPage['body'], 'Konfirmasi File Rekam Medis'), 'patient room card provides the file confirmation modal');
    $confirm = http_request('/index.php?page=konfirmasi-rm', 'POST', [
        '_csrf' => (string) $confirmToken,
        'visit_id' => (string) $visitId,
        'note' => 'Berkas simulasi diperiksa',
        'return_to' => 'ruangan',
    ], $staffCookie);
    $confirmationQuery = $pdo->prepare('SELECT confirmed_by, note FROM igd_file_confirmations WHERE visit_id = :visit');
    $confirmationQuery->execute(['visit' => $visitId]);
    $confirmation = $confirmationQuery->fetch();
    $confirmedBy = is_array($confirmation) ? (int) $confirmation['confirmed_by'] : 0;
    $confirmLocation = '';
    foreach ($confirm['headers'] as $header) {
        if (stripos($header, 'Location:') === 0) {
            $confirmLocation = $header;
        }
    }
    $roomAfterConfirmation = http_request('/index.php?page=ruangan&room=1&highlight=' . $visitId, 'GET', [], $staffCookie);
    check(
        $confirm['status'] === 303 && $confirmedBy > 0
            && is_array($confirmation) && $confirmation['note'] === 'Berkas simulasi diperiksa'
            && str_contains($confirmLocation, 'page=ruangan')
            && str_contains($roomAfterConfirmation['body'], 'File RM: Sudah dikonfirmasi'),
        'administration role can record file confirmation metadata without uploading a document'
    );

    $nurseExamPage = http_request('/index.php?page=pemeriksaan&id=' . $visitId, 'GET', [], $nurseCookie);
    $nurseExamToken = csrf_token($nurseExamPage['body']);
    check(
        $nurseExamPage['status'] === 200
            && str_contains($nurseExamPage['body'], 'Identitas Pasien')
            && str_contains($nurseExamPage['body'], 'Subjective')
            && str_contains($nurseExamPage['body'], 'Objective')
            && str_contains($nurseExamPage['body'], 'Assessment')
            && str_contains($nurseExamPage['body'], 'Plan')
            && str_contains($nurseExamPage['body'], 'role="tab"')
            && str_contains($nurseExamPage['body'], 'Riwayat ruangan'),
        'authorized clinical roles can view patient identity, SOAP sections, and movement chronology'
    );
    $nurseExamSave = http_request('/index.php?page=pemeriksaan-simpan', 'POST', [
        '_csrf' => (string) $nurseExamToken,
        'visit_id' => (string) $visitId,
        'version' => '1',
        'chief_complaint' => 'Keluhan uji tahap dua',
        'findings' => 'Temuan simulasi dari perawat',
        'primary_diagnosis' => 'Tidak boleh ditulis perawat',
        'present_illness_history' => 'Riwayat sekarang simulasi',
        'past_medical_history' => 'Riwayat dahulu simulasi',
        'allergies' => 'Tidak ada catatan alergi',
        'supporting_examinations' => 'Pemeriksaan penunjang simulasi',
        'actions' => 'Catatan tindakan demo',
        'follow_up' => 'Catatan tindak lanjut demo',
    ], $nurseCookie);
    $versionQuery = $pdo->prepare('SELECT version FROM igd_visits WHERE id = :id');
    $versionQuery->execute(['id' => $visitId]);
    $versionAfterNurse = (int) $versionQuery->fetchColumn();
    $examQuery = $pdo->prepare('SELECT primary_diagnosis FROM igd_examinations WHERE visit_id = :visit ORDER BY id DESC LIMIT 1');
    $examQuery->execute(['visit' => $visitId]);
    $nurseDiagnosis = $examQuery->fetchColumn();
    check($nurseExamSave['status'] === 303 && $versionAfterNurse === 2, 'nurse examination notes append atomically and increment visit version');
    check($nurseDiagnosis === null, 'nurse cannot write diagnosis fields even when posting them directly');

    $staleTransfer = http_request('/index.php?page=pindah-ruangan', 'POST', [
        '_csrf' => (string) $nurseExamToken,
        'visit_id' => (string) $visitId,
        'version' => '1',
        'room_id' => '12',
        'reason' => 'Perpindahan uji stale',
        'moved_date' => $admitted->format('Y-m-d'),
        'moved_time' => $admitted->format('H:i'),
        'note' => 'Perpindahan stale yang harus ditolak',
    ], $nurseCookie);
    $roomQuery = $pdo->prepare('SELECT current_room_id FROM igd_visits WHERE id = :visit');
    $roomQuery->execute(['visit' => $visitId]);
    $roomAfterStale = (int) $roomQuery->fetchColumn();
    check($staleTransfer['status'] === 303 && $roomAfterStale === 1, 'stale concurrent update is rejected without changing room');

    [$doctorLogin, $doctorCookie] = sign_in($doctorUsername, $doctorPassword);
    $doctorExamPage = http_request('/index.php?page=pemeriksaan&id=' . $visitId, 'GET', [], $doctorCookie);
    $doctorExamToken = csrf_token($doctorExamPage['body']);
    $doctorExamSave = http_request('/index.php?page=pemeriksaan-simpan', 'POST', [
        '_csrf' => (string) $doctorExamToken,
        'visit_id' => (string) $visitId,
        'version' => '2',
        'chief_complaint' => 'Catatan dokter simulasi',
        'findings' => 'Pemeriksaan demo',
        'primary_diagnosis' => 'Diagnosis simulasi',
        'additional_diagnosis' => 'Catatan diagnosis tambahan demo',
        'present_illness_history' => 'Riwayat penyakit sekarang simulasi',
        'past_medical_history' => 'Riwayat penyakit dahulu simulasi',
        'allergies' => 'Alergi simulasi',
        'supporting_examinations' => 'Hasil penunjang simulasi',
        'actions' => 'Tindakan simulasi',
        'follow_up' => 'Tindak lanjut simulasi',
    ], $doctorCookie);
    $examQuery->execute(['visit' => $visitId]);
    $doctorDiagnosis = $examQuery->fetchColumn();
    $versionQuery->execute(['id' => $visitId]);
    $versionAfterDoctor = (int) $versionQuery->fetchColumn();
    check($doctorLogin['status'] === 303 && $doctorExamSave['status'] === 303 && $doctorDiagnosis === 'Diagnosis simulasi', 'doctor can record diagnosis as an append-only examination note');
    check($versionAfterDoctor === 3, 'doctor note uses the same database visit and increments optimistic version');
    $soapQuery = $pdo->prepare(
        'SELECT present_illness_history, past_medical_history, allergies, supporting_examinations
         FROM igd_examinations WHERE visit_id = :visit ORDER BY id DESC LIMIT 1'
    );
    $soapQuery->execute(['visit' => $visitId]);
    $soapFields = $soapQuery->fetch();
    check(
        is_array($soapFields)
            && $soapFields['present_illness_history'] === 'Riwayat penyakit sekarang simulasi'
            && $soapFields['past_medical_history'] === 'Riwayat penyakit dahulu simulasi'
            && $soapFields['allergies'] === 'Alergi simulasi'
            && $soapFields['supporting_examinations'] === 'Hasil penunjang simulasi',
        'SOAP subjective and objective details persist as an examination snapshot'
    );

    $doctorIdQuery = $pdo->prepare('SELECT id FROM igd_users WHERE username = :username');
    $doctorIdQuery->execute(['username' => $doctorUsername]);
    $doctorId = (int) $doctorIdQuery->fetchColumn();
    $actionAt = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $actionSave = http_request('/index.php?page=tindakan-simpan', 'POST', [
        '_csrf' => (string) $doctorExamToken,
        'visit_id' => (string) $visitId,
        'version' => '3',
        'action_name' => 'Tindakan simulasi',
        'description' => 'Keterangan tindakan awal',
        'performed_date' => $actionAt->format('Y-m-d'),
        'performed_time' => $actionAt->format('H:i'),
        'performed_by' => (string) $doctorId,
        'note' => 'Catatan tindakan awal',
    ], $doctorCookie);
    $actionQuery = $pdo->prepare('SELECT id FROM igd_medical_actions WHERE visit_id = :visit');
    $actionQuery->execute(['visit' => $visitId]);
    $actionId = (int) $actionQuery->fetchColumn();
    check($actionSave['status'] === 303 && $actionId > 0, 'authorized clinician can add a timestamped medical action');
    $actionCorrection = http_request('/index.php?page=tindakan-perbarui', 'POST', [
        '_csrf' => (string) $doctorExamToken,
        'visit_id' => (string) $visitId,
        'action_id' => (string) $actionId,
        'version' => '4',
        'action_name' => 'Tindakan simulasi dikoreksi',
        'description' => 'Keterangan tindakan terkoreksi',
        'performed_date' => $actionAt->format('Y-m-d'),
        'performed_time' => $actionAt->format('H:i'),
        'performed_by' => (string) $doctorId,
        'note' => 'Catatan tindakan terkoreksi',
    ], $doctorCookie);
    $actionHistoryCount = (int) $pdo->query(
        'SELECT COUNT(*) FROM igd_medical_action_history WHERE action_id = ' . $actionId
    )->fetchColumn();
    check($actionCorrection['status'] === 303 && $actionHistoryCount === 2, 'action corrections preserve a created and corrected history snapshot');

    $transferPage = http_request('/index.php?page=pemeriksaan&id=' . $visitId, 'GET', [], $nurseCookie);
    $transferToken = csrf_token($transferPage['body']);
    check(
        str_contains($transferPage['body'], 'Tindakan simulasi dikoreksi')
            && str_contains($transferPage['body'], 'Riwayat perubahan (2)'),
        'examination detail renders action data and its correction history'
    );
    $transfer = http_request('/index.php?page=pindah-ruangan', 'POST', [
        '_csrf' => (string) $transferToken,
        'visit_id' => (string) $visitId,
        'version' => '5',
        'room_id' => '12',
        'reason' => 'Pemantauan simulasi',
        'moved_date' => $actionAt->format('Y-m-d'),
        'moved_time' => $actionAt->format('H:i'),
        'note' => 'Pindah observasi untuk simulasi',
    ], $nurseCookie);
    $roomQuery->execute(['visit' => $visitId]);
    $roomAfterMove = (int) $roomQuery->fetchColumn();
    $transferCount = $pdo->prepare('SELECT COUNT(*) FROM igd_room_transfers WHERE visit_id = :visit');
    $transferCount->execute(['visit' => $visitId]);
    check($transfer['status'] === 303 && $roomAfterMove === 12 && (int) $transferCount->fetchColumn() === 2, 'room transfer updates current room and preserves complete movement history');

    $doctorExamPage = http_request('/index.php?page=pemeriksaan&id=' . $visitId, 'GET', [], $doctorCookie);
    $completeToken = csrf_token($doctorExamPage['body']);
    $exitTime = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $complete = http_request('/index.php?page=selesaikan-kunjungan', 'POST', [
        '_csrf' => (string) $completeToken,
        'visit_id' => (string) $visitId,
        'version' => '6',
        'disposition' => 'Pulang',
        'final_diagnosis' => 'Diagnosis akhir simulasi',
        'last_condition' => 'Kondisi stabil simulasi',
        'exit_date' => $exitTime->format('Y-m-d'),
        'exit_time' => $exitTime->format('H:i'),
        'completion_note' => 'Penyelesaian simulasi akademik',
        'follow_up_note' => 'Tindak lanjut simulasi',
        'responsible_doctor_id' => (string) $doctorId,
    ], $doctorCookie);
    $completedQuery = $pdo->prepare('SELECT status, disposition, current_room_id, completion_note, final_diagnosis, responsible_doctor_id FROM igd_visits WHERE id = :visit');
    $completedQuery->execute(['visit' => $visitId]);
    $completedVisit = $completedQuery->fetch();
    check(
        $complete['status'] === 303 && is_array($completedVisit)
            && $completedVisit['status'] === 'completed'
            && $completedVisit['disposition'] === 'Pulang'
            && (int) $completedVisit['current_room_id'] === 12
            && $completedVisit['final_diagnosis'] === 'Diagnosis akhir simulasi'
            && (int) $completedVisit['responsible_doctor_id'] === $doctorId,
        'doctor completes visit with disposition, exit time, note, and final room retained'
    );
    $completedDetail = http_request('/index.php?page=pemeriksaan&id=' . $visitId, 'GET', [], $doctorCookie);
    check($completedDetail['status'] === 200 && !str_contains($completedDetail['body'], 'Selesaikan Kunjungan'), 'completed visit detail becomes read-only');
    $completedNoteCount = (int) $pdo->query('SELECT COUNT(*) FROM igd_examinations WHERE visit_id = ' . $visitId)->fetchColumn();
    $completedWrite = http_request('/index.php?page=pemeriksaan-simpan', 'POST', [
        '_csrf' => (string) csrf_token($completedDetail['body']),
        'visit_id' => (string) $visitId,
        'version' => '5',
        'findings' => 'Percobaan perubahan setelah selesai',
    ], $doctorCookie);
    $noteCountAfterClosedWrite = (int) $pdo->query('SELECT COUNT(*) FROM igd_examinations WHERE visit_id = ' . $visitId)->fetchColumn();
    check($completedWrite['status'] === 303 && $completedNoteCount === $noteCountAfterClosedWrite, 'server rejects examination writes after the visit is completed');

    $historyPage = http_request('/index.php?page=histori&q=' . rawurlencode((string) $patient['medical_record_number']), 'GET', [], $doctorCookie);
    check(
        $historyPage['status'] === 200
            && str_contains($historyPage['body'], (string) $patient['medical_record_number'])
            && str_contains($historyPage['body'], 'OBSERVASI')
            && str_contains($historyPage['body'], 'Akun Tes dokter'),
        'history shows visit locations and the examining doctor'
    );
    $historyCsv = http_request('/index.php?page=histori-export&q=' . rawurlencode((string) $patient['medical_record_number']), 'GET', [], $doctorCookie);
    check(
        $historyCsv['status'] === 200
            && str_starts_with($historyCsv['body'], "\xEF\xBB\xBF")
            && str_contains($historyCsv['body'], $testName)
            && str_contains($historyCsv['body'], '"' . "'" . $testName . '"')
            && str_contains($historyCsv['body'], 'Diagnosis akhir simulasi'),
        'history CSV includes filtered rows, UTF-8 BOM, CSV quoting, and formula protection'
    );

    $secondTriagePage = http_request('/index.php?page=triage&patient_id=' . $patientId, 'GET', [], $nurseCookie);
    $secondTriageToken = csrf_token($secondTriagePage['body']);
    $secondArrival = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $secondVisitResponse = http_request('/index.php?page=triage-save', 'POST', [
        '_csrf' => (string) $secondTriageToken,
        'patient_id' => (string) $patientId,
        'admitted_date' => $secondArrival->format('Y-m-d'),
        'admitted_time' => $secondArrival->format('H:i'),
        'arrival_method' => 'Jalan sendiri',
        'triage_category' => 'P2',
        'chief_complaint' => 'Kunjungan kedua dengan nomor RM yang sama',
        'room_id' => '2',
    ], $nurseCookie);
    $allVisits = $pdo->prepare('SELECT COUNT(*) FROM igd_visits WHERE patient_id = :patient');
    $allVisits->execute(['patient' => $patientId]);
    $activeCount->execute(['patient' => $patientId]);
    check($secondVisitResponse['status'] === 303 && (int) $allVisits->fetchColumn() === 2 && (int) $activeCount->fetchColumn() === 1, 'completed patient can return in a second visit while retaining the same RM');
    $secondVisitQuery = $pdo->prepare(
        'SELECT id FROM igd_visits WHERE patient_id = :patient AND status = "active"'
    );
    $secondVisitQuery->execute(['patient' => $patientId]);
    $secondVisitId = (int) $secondVisitQuery->fetchColumn();
    $secondVisitPage = http_request('/index.php?page=pemeriksaan&id=' . $secondVisitId, 'GET', [], $doctorCookie);
    $secondCompleteToken = csrf_token($secondVisitPage['body']);
    $secondExit = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $missingInpatientRoom = http_request('/index.php?page=selesaikan-kunjungan', 'POST', [
        '_csrf' => (string) $secondCompleteToken,
        'visit_id' => (string) $secondVisitId,
        'version' => '1',
        'disposition' => 'Rawat Inap',
        'exit_date' => $secondExit->format('Y-m-d'),
        'exit_time' => $secondExit->format('H:i'),
        'responsible_doctor_id' => (string) $doctorId,
    ], $doctorCookie);
    $secondVisitStatus = $pdo->prepare('SELECT status FROM igd_visits WHERE id = :id');
    $secondVisitStatus->execute(['id' => $secondVisitId]);
    check(
        $missingInpatientRoom['status'] === 303 && $secondVisitStatus->fetchColumn() === 'active',
        'inpatient completion requires a destination room and leaves visit active on validation failure'
    );
    $inpatientComplete = http_request('/index.php?page=selesaikan-kunjungan', 'POST', [
        '_csrf' => (string) $secondCompleteToken,
        'visit_id' => (string) $secondVisitId,
        'version' => '1',
        'disposition' => 'Rawat Inap',
        'destination_room_id' => '12',
        'exit_date' => $secondExit->format('Y-m-d'),
        'exit_time' => $secondExit->format('H:i'),
        'final_diagnosis' => 'Diagnosis rawat inap simulasi',
        'last_condition' => 'Kondisi simulasi',
        'responsible_doctor_id' => (string) $doctorId,
    ], $doctorCookie);
    $inpatientDetails = $pdo->prepare('SELECT disposition, destination_room_id FROM igd_visits WHERE id = :id');
    $inpatientDetails->execute(['id' => $secondVisitId]);
    $inpatientResult = $inpatientDetails->fetch();
    check(
        $inpatientComplete['status'] === 303 && is_array($inpatientResult)
            && $inpatientResult['disposition'] === 'Rawat Inap'
            && (int) $inpatientResult['destination_room_id'] === 12,
        'inpatient disposition stores its active destination room'
    );
    $thirdTriagePage = http_request('/index.php?page=triage&patient_id=' . $patientId, 'GET', [], $nurseCookie);
    $thirdArrival = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $thirdVisitResponse = http_request('/index.php?page=triage-save', 'POST', [
        '_csrf' => (string) csrf_token($thirdTriagePage['body']),
        'patient_id' => (string) $patientId,
        'admitted_date' => $thirdArrival->format('Y-m-d'),
        'admitted_time' => $thirdArrival->format('H:i'),
        'arrival_method' => 'Jalan sendiri',
        'triage_category' => 'P3',
        'chief_complaint' => 'Kunjungan rujukan simulasi',
        'room_id' => '3',
    ], $nurseCookie);
    $thirdVisitQuery = $pdo->prepare(
        'SELECT id FROM igd_visits WHERE patient_id = :patient AND status = "active"'
    );
    $thirdVisitQuery->execute(['patient' => $patientId]);
    $thirdVisitId = (int) $thirdVisitQuery->fetchColumn();
    $thirdVisitPage = http_request('/index.php?page=pemeriksaan&id=' . $thirdVisitId, 'GET', [], $doctorCookie);
    $thirdCompleteToken = csrf_token($thirdVisitPage['body']);
    $referralExit = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $missingReferralHospital = http_request('/index.php?page=selesaikan-kunjungan', 'POST', [
        '_csrf' => (string) $thirdCompleteToken,
        'visit_id' => (string) $thirdVisitId,
        'version' => '1',
        'disposition' => 'Rujuk',
        'exit_date' => $referralExit->format('Y-m-d'),
        'exit_time' => $referralExit->format('H:i'),
        'responsible_doctor_id' => (string) $doctorId,
    ], $doctorCookie);
    $thirdVisitStatus = $pdo->prepare('SELECT status FROM igd_visits WHERE id = :id');
    $thirdVisitStatus->execute(['id' => $thirdVisitId]);
    check(
        $thirdVisitResponse['status'] === 303 && $missingReferralHospital['status'] === 303
            && $thirdVisitStatus->fetchColumn() === 'active',
        'referral completion requires a destination hospital'
    );
    $referralComplete = http_request('/index.php?page=selesaikan-kunjungan', 'POST', [
        '_csrf' => (string) $thirdCompleteToken,
        'visit_id' => (string) $thirdVisitId,
        'version' => '1',
        'disposition' => 'Rujuk',
        'referral_hospital' => 'Rumah Sakit Demo',
        'exit_date' => $referralExit->format('Y-m-d'),
        'exit_time' => $referralExit->format('H:i'),
        'responsible_doctor_id' => (string) $doctorId,
    ], $doctorCookie);
    $thirdVisitDetail = $pdo->prepare('SELECT disposition, referral_hospital FROM igd_visits WHERE id = :id');
    $thirdVisitDetail->execute(['id' => $thirdVisitId]);
    $referralResult = $thirdVisitDetail->fetch();
    check(
        $referralComplete['status'] === 303 && is_array($referralResult)
            && $referralResult['disposition'] === 'Rujuk'
            && $referralResult['referral_hospital'] === 'Rumah Sakit Demo',
        'referral disposition stores the destination hospital'
    );
    $fourthTriagePage = http_request('/index.php?page=triage&patient_id=' . $patientId, 'GET', [], $nurseCookie);
    $fourthArrival = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $fourthVisitResponse = http_request('/index.php?page=triage-save', 'POST', [
        '_csrf' => (string) csrf_token($fourthTriagePage['body']),
        'patient_id' => (string) $patientId,
        'admitted_date' => $fourthArrival->format('Y-m-d'),
        'admitted_time' => $fourthArrival->format('H:i'),
        'arrival_method' => 'Jalan sendiri',
        'triage_category' => 'P3',
        'chief_complaint' => 'Kunjungan lainnya simulasi',
        'room_id' => '3',
    ], $nurseCookie);
    $fourthVisitQuery = $pdo->prepare(
        'SELECT id FROM igd_visits WHERE patient_id = :patient AND status = "active"'
    );
    $fourthVisitQuery->execute(['patient' => $patientId]);
    $fourthVisitId = (int) $fourthVisitQuery->fetchColumn();
    $fourthVisitPage = http_request('/index.php?page=pemeriksaan&id=' . $fourthVisitId, 'GET', [], $doctorCookie);
    $fourthExit = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $otherDisposition = http_request('/index.php?page=selesaikan-kunjungan', 'POST', [
        '_csrf' => (string) csrf_token($fourthVisitPage['body']),
        'visit_id' => (string) $fourthVisitId,
        'version' => '1',
        'disposition' => 'Lainnya',
        'exit_date' => $fourthExit->format('Y-m-d'),
        'exit_time' => $fourthExit->format('H:i'),
        'responsible_doctor_id' => (string) $doctorId,
    ], $doctorCookie);
    $otherVisitStatus = $pdo->prepare('SELECT status, disposition FROM igd_visits WHERE id = :id');
    $otherVisitStatus->execute(['id' => $fourthVisitId]);
    $otherResult = $otherVisitStatus->fetch();
    check(
        $fourthVisitResponse['status'] === 303 && $otherDisposition['status'] === 303
            && is_array($otherResult) && $otherResult['status'] === 'completed'
            && $otherResult['disposition'] === 'Lainnya',
        'other disposition can complete a visit without a conditional destination'
    );

    [$adminLogin, $adminCookie] = sign_in($adminUsername, $adminPassword);
    $adminUsersPage = http_request('/index.php?page=pengguna', 'GET', [], $adminCookie);
    $reportExport = http_request('/index.php?page=statistik-csv&period=1', 'GET', [], $adminCookie);
    $adminIdQuery = $pdo->prepare('SELECT id FROM igd_users WHERE username = :username');
    $adminIdQuery->execute(['username' => $adminUsername]);
    $exportAudit = $pdo->prepare(
        'SELECT COUNT(*) FROM igd_audit_logs
         WHERE user_id = :user AND action = "report.export.statistics-csv" AND object_type = "report"'
    );
    $exportAudit->execute(['user' => (int) $adminIdQuery->fetchColumn()]);
    check($reportExport['status'] === 200 && (int) $exportAudit->fetchColumn() === 1, 'report export is recorded in the audit log');
    $adminToken = csrf_token($adminUsersPage['body']);
    $managedPassword = bin2hex(random_bytes(16));
    $createManagedUser = http_request('/index.php?page=pengguna-simpan', 'POST', [
        '_csrf' => (string) $adminToken,
        'username' => $managedUsername,
        'full_name' => 'Akun Demo Terkelola',
        'role' => 'administrasi',
        'password' => $managedPassword,
    ], $adminCookie);
    $managedQuery = $pdo->prepare('SELECT id FROM igd_users WHERE username = :username');
    $managedQuery->execute(['username' => $managedUsername]);
    $managedUserId = (int) ($managedQuery->fetchColumn() ?: 0);
    if ($managedUserId > 0) {
        $testIds['managed_user'] = $managedUserId;
        $testPasswords[$managedUsername] = $managedPassword;
    }
    check($adminLogin['status'] === 303 && $adminUsersPage['status'] === 200 && $createManagedUser['status'] === 303 && $managedUserId > 0, 'admin can create role-based accounts using password hashes');

    $resetPassword = bin2hex(random_bytes(16));
    $resetResponse = http_request('/index.php?page=pengguna-sandi', 'POST', [
        '_csrf' => (string) $adminToken,
        'user_id' => (string) $managedUserId,
        'password' => $resetPassword,
    ], $adminCookie);
    [$oldPasswordLogin] = sign_in($managedUsername, $managedPassword);
    [$managedLogin, $managedCookie] = sign_in($managedUsername, $resetPassword);
    check($resetResponse['status'] === 303 && $oldPasswordLogin['status'] === 303 && $managedLogin['status'] === 303, 'admin password reset replaces the previous credential without exposing its value');
    $managedRoomPage = http_request('/index.php?page=ruangan', 'GET', [], $managedCookie);
    check($managedRoomPage['status'] === 200, 'created active staff account can sign in');
    $managedCookieBeforeRoleChange = $managedCookie;
    $managedCsrfBeforeRoleChange = csrf_token($managedRoomPage['body']);

    $editManaged = http_request('/index.php?page=pengguna-perbarui', 'POST', [
        '_csrf' => (string) $adminToken,
        'user_id' => (string) $managedUserId,
        'full_name' => 'Dokter Demo Terkelola',
        'role' => 'dokter',
    ], $adminCookie);
    $updatedRolePage = http_request('/index.php?page=histori', 'GET', [], $managedCookie);
    check(
        $editManaged['status'] === 303 && $updatedRolePage['status'] === 200
            && $updatedRolePage['cookie'] !== $managedCookieBeforeRoleChange
            && csrf_token($updatedRolePage['body']) !== $managedCsrfBeforeRoleChange,
        'role changes take effect after rotating the session ID and CSRF token'
    );
    $managedCookie = $updatedRolePage['cookie'];

    $disableManaged = http_request('/index.php?page=pengguna-status', 'POST', [
        '_csrf' => (string) csrf_token($adminUsersPage['body']),
        'user_id' => (string) $managedUserId,
        'is_active' => '0',
    ], $adminCookie);
    $disabledPage = http_request('/index.php?page=ruangan', 'GET', [], $managedCookie);
    $managedActiveQuery = $pdo->prepare('SELECT is_active FROM igd_users WHERE id = :id');
    $managedActiveQuery->execute(['id' => $managedUserId]);
    check($disableManaged['status'] === 303 && $disabledPage['status'] === 303 && (int) $managedActiveQuery->fetchColumn() === 0, 'deactivated user loses an existing session on the next request');

    $nurseAdminPage = http_request('/index.php?page=pengguna', 'GET', [], $nurseCookie);
    check($nurseAdminPage['status'] === 403, 'non-admin cannot open account management by direct URL');

    $adminRoomsPage = http_request('/index.php?page=master-ruangan', 'GET', [], $adminCookie);
    $roomAdminToken = csrf_token($adminRoomsPage['body']);
    $createRoom = http_request('/index.php?page=master-ruangan-simpan', 'POST', [
        '_csrf' => (string) $roomAdminToken,
        'room_id' => '0',
        'code' => $testRoomCode,
        'name' => 'Ruang Tes Sementara',
        'display_order' => '900',
        'capacity' => '4',
    ], $adminCookie);
    $testRoomQuery = $pdo->prepare('SELECT id, is_active, capacity FROM igd_rooms WHERE code = :code');
    $testRoomQuery->execute(['code' => $testRoomCode]);
    $testRoom = $testRoomQuery->fetch();
    $testRoomId = is_array($testRoom) ? (int) $testRoom['id'] : 0;
    if ($testRoomId > 0) {
        $testIds['room'] = $testRoomId;
    }
    check($adminRoomsPage['status'] === 200 && $createRoom['status'] === 303 && $testRoomId > 0 && (int) $testRoom['capacity'] === 4, 'admin can add a room with an optional capacity');
    $deactivateRoom = http_request('/index.php?page=master-ruangan-status', 'POST', [
        '_csrf' => (string) $roomAdminToken,
        'room_id' => (string) $testRoomId,
        'is_active' => '0',
    ], $adminCookie);
    $testRoomQuery->execute(['code' => $testRoomCode]);
    $inactiveRoom = $testRoomQuery->fetch();
    check($deactivateRoom['status'] === 303 && is_array($inactiveRoom) && (int) $inactiveRoom['is_active'] === 0, 'admin can deactivate an unused room without deleting its record');
    $deactivateOccupiedRoom = http_request('/index.php?page=master-ruangan-status', 'POST', [
        '_csrf' => (string) $roomAdminToken,
        'room_id' => '13',
        'is_active' => '0',
    ], $adminCookie);
    $occupiedRoomStatus = $pdo->query('SELECT is_active FROM igd_rooms WHERE id = 13')->fetchColumn();
    check($deactivateOccupiedRoom['status'] === 303 && (int) $occupiedRoomStatus === 1, 'admin cannot deactivate a room while an active visit occupies it');

    $nurseHistori = http_request('/index.php?page=histori', 'GET', [], $nurseCookie);
    check($nurseHistori['status'] === 200 && str_contains($nurseHistori['body'], 'Histori Transaksi'), 'nurse can access paginated visit history');

    $logoutPage = http_request('/index.php?page=ruangan', 'GET', [], $nurseCookie);
    $logout = http_request('/index.php?page=logout', 'POST', [
        '_csrf' => (string) csrf_token($logoutPage['body']),
    ], $nurseCookie);
    $afterLogout = http_request('/index.php?page=ruangan', 'GET', [], $logout['cookie']);
    $logoutAudit = $pdo->prepare(
        'SELECT COUNT(*) FROM igd_audit_logs WHERE user_id = :user AND action = "auth.logout"'
    );
    $logoutAudit->execute(['user' => $nurseId]);
    check(
        $logout['status'] === 303 && $afterLogout['status'] === 303
            && (int) $logoutAudit->fetchColumn() === 1,
        'logout invalidates the session and records the event'
    );
} catch (Throwable $exception) {
    fwrite(STDERR, 'Integration test error: ' . $exception->getMessage() . PHP_EOL);
    $failed++;
} finally {
    $patientLookup = $pdo->prepare('SELECT id FROM igd_patients WHERE full_name = :name');
    $patientLookup->execute(['name' => $testName]);
    $patientId = (int) ($patientLookup->fetchColumn() ?: ($testIds['patient'] ?? 0));
    if ($patientId > 0) {
        $visitLookup = $pdo->prepare('SELECT id FROM igd_visits WHERE patient_id = :patient');
        $visitLookup->execute(['patient' => $patientId]);
        $visitIds = array_map('intval', $visitLookup->fetchAll(PDO::FETCH_COLUMN));
        if ($visitIds !== []) {
            $placeholders = implode(',', array_fill(0, count($visitIds), '?'));
            foreach ([
                'DELETE FROM igd_audit_logs WHERE object_type = "visit" AND object_id IN (' . $placeholders . ')',
                'DELETE FROM igd_file_confirmations WHERE visit_id IN (' . $placeholders . ')',
                'DELETE FROM igd_medical_action_history WHERE action_id IN (SELECT id FROM igd_medical_actions WHERE visit_id IN (' . $placeholders . '))',
                'DELETE FROM igd_audit_logs WHERE object_type = "medical_action" AND object_id IN (SELECT id FROM igd_medical_actions WHERE visit_id IN (' . $placeholders . '))',
                'DELETE FROM igd_medical_actions WHERE visit_id IN (' . $placeholders . ')',
                'DELETE FROM igd_examinations WHERE visit_id IN (' . $placeholders . ')',
                'DELETE FROM igd_room_transfers WHERE visit_id IN (' . $placeholders . ')',
                'DELETE FROM igd_triage WHERE visit_id IN (' . $placeholders . ')',
                'DELETE FROM igd_visits WHERE id IN (' . $placeholders . ')',
            ] as $sql) {
                $statement = $pdo->prepare($sql);
                $statement->execute($visitIds);
            }
        }
        $pdo->prepare('DELETE FROM igd_patients WHERE id = :id')->execute(['id' => $patientId]);
    }
    if (isset($testIds['room'])) {
        $pdo->prepare('DELETE FROM igd_audit_logs WHERE object_type = "room" AND object_id = :id')
            ->execute(['id' => $testIds['room']]);
        $pdo->prepare('DELETE FROM igd_rooms WHERE id = :id')->execute(['id' => $testIds['room']]);
    }
    $usernames = [$nurseUsername, $adminStaffUsername, $doctorUsername, $adminUsername, $managedUsername];
    foreach ($usernames as $username) {
        $userQuery = $pdo->prepare('SELECT id FROM igd_users WHERE username = :username');
        $userQuery->execute(['username' => $username]);
        $userId = (int) ($userQuery->fetchColumn() ?: 0);
        if ($userId > 0) {
            $pdo->prepare('DELETE FROM igd_audit_logs WHERE user_id = :user_id OR (object_type = "user" AND object_id = :object_id)')
                ->execute(['user_id' => $userId, 'object_id' => $userId]);
        }
        $pdo->prepare('DELETE FROM igd_login_attempts WHERE username_key = :username')
            ->execute(['username' => hash('sha256', strtolower($username))]);
        $pdo->prepare('DELETE FROM igd_users WHERE username = :username')->execute(['username' => $username]);
    }
}

fwrite(STDOUT, sprintf("%d passed; %d failed.\n", $passed, $failed));
exit($failed === 0 ? 0 : 1);
