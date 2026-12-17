<?php
declare(strict_types=1);

define('IGD_BOOTSTRAPPED', true);
require __DIR__ . '/app/bootstrap.php';

$page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'ruangan';
$routes = [
    'login' => ['GET', 'login'],
    'informasi' => ['GET', 'information'],
    'login-submit' => ['POST', 'login-submit'],
    'logout' => ['POST', 'logout'],
    'ruangan' => ['GET', 'ruangan'],
    'histori' => ['GET', 'history'],
    'histori-export' => ['GET', 'history-export'],
    'statistik' => ['GET', 'statistics'],
    'statistik-csv' => ['GET', 'statistics-csv'],
    'statistik-xlsx' => ['GET', 'statistics-xlsx'],
    'morning-report' => ['GET', 'morning-report'],
    'morning-report-csv' => ['GET', 'morning-report-csv'],
    'morning-report-xlsx' => ['GET', 'morning-report-xlsx'],
    'pemeriksaan' => ['GET', 'examination'],
    'pemeriksaan-simpan' => ['POST', 'examination-save'],
    'tindakan-simpan' => ['POST', 'medical-action-save'],
    'tindakan-perbarui' => ['POST', 'medical-action-update'],
    'konfirmasi-rm' => ['POST', 'file-confirm'],
    'pindah-ruangan' => ['POST', 'room-transfer'],
    'selesaikan-kunjungan' => ['POST', 'visit-complete'],
    'pengguna' => ['GET', 'users'],
    'pengguna-simpan' => ['POST', 'user-save'],
    'pengguna-perbarui' => ['POST', 'user-update'],
    'pengguna-status' => ['POST', 'user-status'],
    'pengguna-sandi' => ['POST', 'user-password'],
    'master-ruangan' => ['GET', 'room-management'],
    'master-ruangan-simpan' => ['POST', 'room-save'],
    'master-ruangan-status' => ['POST', 'room-status'],
    'triage' => ['GET', 'triage'],
    'triage-save' => ['POST', 'triage-save'],
    'ambulans' => ['GET', 'ambulance-list'],
    'ambulans-tambah' => ['GET', 'ambulance-form'],
    'ambulans-edit' => ['GET', 'ambulance-form'],
    'ambulans-simpan' => ['POST', 'ambulance-save'],
    'ambulans-perbarui' => ['POST', 'ambulance-update'],
    'ambulans-detail' => ['GET', 'ambulance-detail'],
    'ambulans-status' => ['POST', 'ambulance-status'],
    'drm80' => ['GET', 'drm-form'],
    'drm80-simpan' => ['POST', 'drm-save'],
    'drm80-tautkan' => ['POST', 'drm-link'],
    'ambulans-master' => ['GET', 'ambulance-master'],
    'ambulans-master-simpan' => ['POST', 'ambulance-master-save'],
    'ambulans-master-status' => ['POST', 'ambulance-master-status'],
    'antrian-mesin' => ['GET', 'queue-machine'],
    'antrian-operator' => ['GET', 'queue-operator'],
    'antrian-list' => ['GET', 'queue-list'],
    'antrian-layar' => ['GET', 'queue-tv'],
    'antrian-layar-baru' => ['GET', 'queue-tv-new'],
    'antrian-json' => ['GET', 'queue-json'],
    'antrian-ambil' => ['POST', 'queue-take'],
    'antrian-aksi' => ['POST', 'queue-action'],
    'antrian-tautkan' => ['POST', 'queue-link'],
];

if (!isset($routes[$page])) {
    http_response_code(404);
    render('errors/404');
    exit;
}

[$method, $handler] = $routes[$page];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== $method) {
    http_response_code(405);
    header('Allow: ' . $method);
    render('errors/405');
    exit;
}

require_once __DIR__ . '/app/controllers/stage3.php';
require_once __DIR__ . '/app/controllers/stage4.php';
stage3_public_dispatch($handler, $pdo);

if ($handler === 'login') {
    if (Auth::isLoggedIn()) {
        redirect(url(Auth::homePage()));
    }
    render('auth/login', ['flashes' => take_flashes()]);
    exit;
}

if ($handler === 'information') {
    render('info/index');
    exit;
}

if ($handler === 'login-submit') {
    Security::requirePost();
    Security::requireCsrf();
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($username === '' || $password === '' || strlen($username) > 80 || strlen($password) > 4096) {
        flash('danger', 'Nama pengguna atau kata sandi tidak valid.');
        redirect(url('login'));
    }
    if (!Auth::login($pdo, $username, $password, $config['app'])) {
        flash('danger', 'Nama pengguna atau kata sandi salah, atau percobaan masuk dibatasi.');
        redirect(url('login'));
    }
    audit_action($pdo, 'auth.login.succeeded', 'user', (int) Auth::user()['id']);
    redirect(url(Auth::homePage()));
}

Auth::requireLogin($pdo, (int) ($config['app']['session_idle_minutes'] ?? 30));

stage4_dispatch($handler, $pdo);
stage3_dispatch($handler, $pdo);

if ($handler === 'logout') {
    Security::requirePost();
    Security::requireCsrf();
    try {
        audit_action($pdo, 'auth.logout', 'user', (int) Auth::user()['id']);
    } finally {
        Auth::logout();
    }
    redirect(url('login'));
}

if ($handler === 'ruangan') {
    Auth::requirePermission(Auth::canViewRooms(), $pdo, $handler);
    $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
    $includeEmpty = isset($_GET['empty']) && $_GET['empty'] === '1';

    $rooms = $pdo->query(
        'SELECT r.id, r.code, r.name, r.display_order,
                COUNT(v.id) AS active_count
         FROM igd_rooms r
         LEFT JOIN igd_visits v ON v.current_room_id = r.id AND v.status = "active"
         WHERE r.is_active = 1
         GROUP BY r.id, r.code, r.name, r.display_order
         ORDER BY r.display_order, r.id'
    )->fetchAll();

    $sql = 'SELECT v.id, v.visit_number, v.admitted_at, v.updated_at, v.triage_category,
                   p.medical_record_number, p.full_name, p.date_of_birth, p.sex,
                   r.id AS room_id, r.code AS room_code, r.name AS room_name,
                   t.confirmed_at, t.note AS confirmation_note, confirmer.full_name AS confirmer_name
            FROM igd_visits v
            JOIN igd_patients p ON p.id = v.patient_id
            JOIN igd_rooms r ON r.id = v.current_room_id
            LEFT JOIN igd_file_confirmations t ON t.visit_id = v.id
            LEFT JOIN igd_users confirmer ON confirmer.id = t.confirmed_by
            WHERE v.status = "active"';
    $parameters = [];
    if ($search !== '') {
        $sql .= ' AND (p.full_name LIKE :name OR p.medical_record_number LIKE :mrn)';
        $parameters['name'] = '%' . $search . '%';
        $parameters['mrn'] = '%' . $search . '%';
    }
    $sql .= ' ORDER BY r.display_order, v.admitted_at, v.id';
    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);
    $visitsByRoom = [];
    foreach ($statement->fetchAll() as $visit) {
        $visitsByRoom[(int) $visit['room_id']][] = $visit;
    }
    if ($search !== '') {
        $rooms = array_values(array_filter($rooms, static fn(array $room): bool =>
            isset($visitsByRoom[(int) $room['id']])
        ));
    } elseif (!$includeEmpty) {
        $rooms = array_values(array_filter($rooms, static fn(array $room): bool =>
            (int) $room['active_count'] > 0
        ));
    }

    render('rooms/index', [
        'rooms' => $rooms,
        'visitsByRoom' => $visitsByRoom,
        'search' => $search,
        'includeEmpty' => $includeEmpty,
        'flashes' => take_flashes(),
    ]);
    exit;
}

if (in_array($handler, ['history', 'history-export'], true)) {
    Auth::requirePermission(Auth::canViewClinical(), $pdo, $handler);
    $keyword = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
    $fromDate = isset($_GET['from']) && is_string($_GET['from']) ? trim($_GET['from']) : '';
    $toDate = isset($_GET['to']) && is_string($_GET['to']) ? trim($_GET['to']) : '';
    $status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
    $roomId = filter_var($_GET['room'] ?? '', FILTER_VALIDATE_INT);
    $pageNumber = filter_var($_GET['p'] ?? 1, FILTER_VALIDATE_INT);
    $pageNumber = $pageNumber === false || $pageNumber < 1 ? 1 : min(100000, $pageNumber);
    $pageSize = 25;
    $filters = [];
    $where = [];

    if ($keyword !== '') {
        $where[] = '(v.visit_number LIKE :visit_number OR p.medical_record_number LIKE :mrn OR p.full_name LIKE :name)';
        $filters['visit_number'] = '%' . $keyword . '%';
        $filters['mrn'] = '%' . $keyword . '%';
        $filters['name'] = '%' . $keyword . '%';
    }
    if ($fromDate !== '' && valid_date($fromDate)) {
        $where[] = 'v.admitted_at >= :from_date';
        $filters['from_date'] = $fromDate . ' 00:00:00';
    } elseif ($fromDate !== '') {
        $fromDate = '';
        flash('warning', 'Filter tanggal awal tidak valid dan diabaikan.');
    }
    if ($toDate !== '' && valid_date($toDate)) {
        $where[] = 'v.admitted_at < :to_date';
        $filters['to_date'] = (new DateTimeImmutable($toDate, new DateTimeZone('Asia/Jakarta')))
            ->modify('+1 day')->format('Y-m-d 00:00:00');
    } elseif ($toDate !== '') {
        $toDate = '';
        flash('warning', 'Filter tanggal akhir tidak valid dan diabaikan.');
    }
    if ($fromDate !== '' && $toDate !== '' && $fromDate > $toDate) {
        $where = array_values(array_filter($where, static fn(string $clause): bool =>
            !str_contains($clause, ':from_date') && !str_contains($clause, ':to_date')
        ));
        unset($filters['from_date'], $filters['to_date']);
        $fromDate = '';
        $toDate = '';
        flash('warning', 'Rentang tanggal terbalik diabaikan.');
    }
    if (in_array($status, ['active', 'completed'], true)) {
        $where[] = 'v.status = :status';
        $filters['status'] = $status;
    } else {
        $status = '';
    }
    if ($roomId !== false && $roomId !== null && $roomId > 0) {
        $where[] = 'v.current_room_id = :room';
        $filters['room'] = $roomId;
    } else {
        $roomId = null;
    }

    $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
    $countQuery = $pdo->prepare(
        'SELECT COUNT(*) FROM igd_visits v
         JOIN igd_patients p ON p.id = v.patient_id' . $whereSql
    );
    $countQuery->execute($filters);
    $total = (int) $countQuery->fetchColumn();
    $pageCount = max(1, (int) ceil($total / $pageSize));
    $pageNumber = min($pageNumber, $pageCount);
    $offset = ($pageNumber - 1) * $pageSize;
    $querySql =
        'SELECT v.id, v.visit_number, v.admitted_at, v.discharged_at, v.status, v.disposition,
                p.medical_record_number, p.full_name, p.sex, p.date_of_birth,
                r0.name AS initial_room, r1.name AS current_room,
                COALESCE(v.final_diagnosis, latest_diagnosis.primary_diagnosis) AS primary_diagnosis,
                examiner.full_name AS examiner_name,
                TIMESTAMPDIFF(MINUTE, v.admitted_at, COALESCE(v.discharged_at, :now_wib)) AS duration_minutes
         FROM igd_visits v
         JOIN igd_patients p ON p.id = v.patient_id
         JOIN igd_rooms r0 ON r0.id = v.initial_room_id
         JOIN igd_rooms r1 ON r1.id = v.current_room_id
         LEFT JOIN igd_examinations latest_diagnosis ON latest_diagnosis.id = (
             SELECT x.id FROM igd_examinations x
             WHERE x.visit_id = v.id AND x.primary_diagnosis IS NOT NULL
             ORDER BY x.recorded_at DESC, x.id DESC LIMIT 1
         )
         LEFT JOIN igd_examinations doctor_examination ON doctor_examination.id = (
             SELECT x.id FROM igd_examinations x
             JOIN igd_users doctor_user ON doctor_user.id = x.recorded_by AND doctor_user.role = \'dokter\'
             WHERE x.visit_id = v.id ORDER BY x.recorded_at DESC, x.id DESC LIMIT 1
         )
         LEFT JOIN igd_users examiner ON examiner.id = doctor_examination.recorded_by'
        . $whereSql
        . ' ORDER BY v.admitted_at DESC, v.id DESC';
    $query = $pdo->prepare(
        $querySql . ($handler === 'history' ? ' LIMIT ' . $pageSize . ' OFFSET ' . $offset : '')
    );
    $queryParameters = $filters;
    $queryParameters['now_wib'] = now_wib();
    $query->execute($queryParameters);
    if ($handler === 'history-export') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="simrs-igd-histori.csv"');
        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new RuntimeException('CSV output stream is unavailable.');
        }
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, [
            'Nomor', 'Nomor kunjungan', 'Nomor RM', 'Nama pasien', 'Jenis kelamin', 'Usia',
            'Tanggal dan jam masuk', 'Tanggal dan jam keluar', 'Ruangan awal', 'Ruangan terakhir',
            'Diagnosis utama', 'Dokter pemeriksa', 'Durasi pelayanan (menit)', 'Status kunjungan',
        ], ',', '"', '\\');
        $rowNumber = 0;
        while ($row = $query->fetch()) {
            $rowNumber++;
            $csvRow = [
                (string) $rowNumber,
                (string) $row['visit_number'],
                (string) $row['medical_record_number'],
                (string) $row['full_name'],
                $row['sex'] === 'L' ? 'Laki-laki' : 'Perempuan',
                (string) (age_on($row['date_of_birth'], $row['admitted_at']) ?? ''),
                (string) $row['admitted_at'],
                (string) ($row['discharged_at'] ?? ''),
                (string) $row['initial_room'],
                (string) $row['current_room'],
                (string) ($row['primary_diagnosis'] ?? ''),
                (string) ($row['examiner_name'] ?? ''),
                (string) max(0, (int) $row['duration_minutes']),
                $row['status'] === 'active' ? 'Aktif' : 'Selesai',
            ];
            fputcsv($output, array_map('csv_safe_cell', $csvRow), ',', '"', '\\');
        }
        fclose($output);
        exit;
    }
    $rooms = $pdo->query('SELECT id, name FROM igd_rooms ORDER BY display_order, id')->fetchAll();

    render('history/index', [
        'rows' => $query->fetchAll(),
        'rooms' => $rooms,
        'filters' => ['q' => $keyword, 'from' => $fromDate, 'to' => $toDate, 'status' => $status, 'room' => $roomId],
        'pageNumber' => $pageNumber,
        'pageCount' => $pageCount,
        'total' => $total,
        'flashes' => take_flashes(),
    ]);
    exit;
}

if ($handler === 'examination') {
    Auth::requirePermission(Auth::canViewClinical(), $pdo, $handler);
    $visitId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    $visit = $visitId !== false && $visitId !== null && $visitId > 0
        ? find_visit($pdo, $visitId)
        : null;
    if ($visit === null) {
        http_response_code(404);
        render('errors/404', ['flashes' => take_flashes()]);
        exit;
    }

    $triageQuery = $pdo->prepare(
        'SELECT t.*, u.full_name AS recorder_name FROM igd_triage t
         LEFT JOIN igd_users u ON u.id = t.recorded_by WHERE t.visit_id = :visit LIMIT 1'
    );
    $triageQuery->execute(['visit' => $visitId]);
    $triage = $triageQuery->fetch() ?: null;
    $examQuery = $pdo->prepare(
        'SELECT x.*, u.full_name AS recorder_name, u.role AS recorder_role FROM igd_examinations x
         LEFT JOIN igd_users u ON u.id = x.recorded_by
         WHERE x.visit_id = :visit ORDER BY x.recorded_at DESC, x.id DESC'
    );
    $examQuery->execute(['visit' => $visitId]);
    $examinations = $examQuery->fetchAll();
    $doctorExaminerName = null;
    foreach ($examinations as $examination) {
        if ($examination['recorder_role'] === 'dokter') {
            $doctorExaminerName = $examination['recorder_name'];
            break;
        }
    }
    $actionsQuery = $pdo->prepare(
        'SELECT a.*, performer.full_name AS performer_name, creator.full_name AS creator_name,
                updater.full_name AS updater_name
         FROM igd_medical_actions a
         LEFT JOIN igd_users performer ON performer.id = a.performed_by
         LEFT JOIN igd_users creator ON creator.id = a.created_by
         LEFT JOIN igd_users updater ON updater.id = a.updated_by
         WHERE a.visit_id = :visit ORDER BY a.performed_at DESC, a.id DESC'
    );
    $actionsQuery->execute(['visit' => $visitId]);
    $medicalActions = $actionsQuery->fetchAll();
    $actionHistoryQuery = $pdo->prepare(
        'SELECT h.*, changed_by.full_name AS changed_by_name, performer.full_name AS performer_name
         FROM igd_medical_action_history h
         LEFT JOIN igd_users changed_by ON changed_by.id = h.changed_by
         LEFT JOIN igd_users performer ON performer.id = h.performed_by
         JOIN igd_medical_actions a ON a.id = h.action_id
         WHERE a.visit_id = :visit ORDER BY h.changed_at DESC, h.id DESC'
    );
    $actionHistoryQuery->execute(['visit' => $visitId]);
    $medicalActionHistory = $actionHistoryQuery->fetchAll();
    $transferQuery = $pdo->prepare(
        'SELECT t.moved_at, t.reason, t.note, fr.name AS from_room, tr.name AS to_room, u.full_name AS moved_by_name
         FROM igd_room_transfers t
         LEFT JOIN igd_rooms fr ON fr.id = t.from_room_id
         JOIN igd_rooms tr ON tr.id = t.to_room_id
         LEFT JOIN igd_users u ON u.id = t.moved_by
         WHERE t.visit_id = :visit ORDER BY t.moved_at, t.id'
    );
    $transferQuery->execute(['visit' => $visitId]);
    $transfers = $transferQuery->fetchAll();
    $confirmationQuery = $pdo->prepare(
        'SELECT c.confirmed_at, c.note, u.full_name AS confirmer_name
         FROM igd_file_confirmations c LEFT JOIN igd_users u ON u.id = c.confirmed_by
         WHERE c.visit_id = :visit LIMIT 1'
    );
    $confirmationQuery->execute(['visit' => $visitId]);
    $confirmation = $confirmationQuery->fetch() ?: null;
    $rooms = $pdo->query('SELECT id, name FROM igd_rooms WHERE is_active = 1 ORDER BY display_order')->fetchAll();
    $staff = $pdo->query(
        "SELECT id, full_name FROM igd_users
         WHERE is_active = 1 AND role IN ('admin', 'perawat', 'dokter')
         ORDER BY full_name, id"
    )->fetchAll();
    $doctors = $pdo->query(
        "SELECT id, full_name FROM igd_users
         WHERE is_active = 1 AND role = 'dokter' ORDER BY full_name, id"
    )->fetchAll();
    $timelineEvents = [];
    if (is_array($triage)) {
        $timelineEvents[] = [
            'at' => $triage['recorded_at'],
            'title' => 'Triase dicatat',
            'detail' => 'Kategori ' . $visit['triage_category'] . ' · ' . $visit['arrival_method'],
            'user' => $triage['recorder_name'] ?? 'Petugas IGD',
        ];
    }
    if (is_array($confirmation)) {
        $timelineEvents[] = [
            'at' => $confirmation['confirmed_at'],
            'title' => 'Berkas RM dikonfirmasi',
            'detail' => $confirmation['note'] ?? '',
            'user' => $confirmation['confirmer_name'] ?? 'Petugas IGD',
        ];
    }
    foreach ($transfers as $transfer) {
        $timelineEvents[] = [
            'at' => $transfer['moved_at'],
            'title' => $transfer['from_room'] === null
                ? 'Penempatan awal: ' . $transfer['to_room']
                : 'Perpindahan: ' . $transfer['from_room'] . ' → ' . $transfer['to_room'],
            'detail' => trim(implode(' · ', array_filter([
                $transfer['reason'] ?? '',
                $transfer['note'] ?? '',
            ]))),
            'user' => $transfer['moved_by_name'] ?? 'Petugas IGD',
        ];
    }
    foreach ($examinations as $examination) {
        $timelineEvents[] = [
            'at' => $examination['recorded_at'],
            'title' => 'Pemeriksaan dicatat',
            'detail' => $examination['primary_diagnosis'] ?? '',
            'user' => $examination['recorder_name'] ?? 'Petugas IGD',
        ];
    }
    foreach ($medicalActions as $medicalAction) {
        $timelineEvents[] = [
            'at' => $medicalAction['performed_at'],
            'title' => 'Tindakan: ' . $medicalAction['action_name'],
            'detail' => $medicalAction['description'] ?? '',
            'user' => $medicalAction['performer_name'] ?? 'Petugas IGD',
        ];
    }
    if ($visit['status'] === 'completed') {
        $timelineEvents[] = [
            'at' => $visit['discharged_at'],
            'title' => 'Kunjungan selesai · ' . $visit['disposition'],
            'detail' => $visit['final_diagnosis'] ?? '',
            'user' => $visit['updater_name'] ?? 'Petugas IGD',
        ];
    }
    usort($timelineEvents, static fn(array $first, array $second): int =>
        strcmp((string) $first['at'], (string) $second['at'])
    );
    render('examination/show', [
        'visit' => $visit,
        'triage' => $triage,
        'examinations' => $examinations,
        'doctorExaminerName' => $doctorExaminerName,
        'medicalActions' => $medicalActions,
        'medicalActionHistory' => $medicalActionHistory,
        'transfers' => $transfers,
        'timelineEvents' => $timelineEvents,
        'confirmation' => $confirmation,
        'rooms' => $rooms,
        'staff' => $staff,
        'doctors' => $doctors,
        'canEdit' => Auth::canEditClinical() && $visit['status'] === 'active',
        'canEditDiagnosis' => Auth::canEditDiagnosis() && $visit['status'] === 'active',
        'canMove' => Auth::canMoveVisit() && $visit['status'] === 'active',
        'canComplete' => Auth::canCompleteVisit() && $visit['status'] === 'active',
        'canConfirmFile' => Auth::canConfirmFile() && $visit['status'] === 'active' && $confirmation === null,
        'flashes' => take_flashes(),
    ]);
    exit;
}

if ($handler === 'triage') {
    Auth::requireTriagePermission($pdo, $handler);
    $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
    $selectedPatientId = filter_var($_GET['patient_id'] ?? null, FILTER_VALIDATE_INT);
    $patients = [];
    if ($search !== '') {
        $statement = $pdo->prepare(
            'SELECT id, medical_record_number, full_name, date_of_birth, sex, address
             FROM igd_patients
             WHERE full_name LIKE :name OR medical_record_number LIKE :mrn
             ORDER BY full_name LIMIT 20'
        );
        $statement->execute(['name' => '%' . $search . '%', 'mrn' => '%' . $search . '%']);
        $patients = $statement->fetchAll();
    }
    $selectedPatient = null;
    if ($selectedPatientId !== false && $selectedPatientId !== null) {
        $statement = $pdo->prepare(
            'SELECT id, medical_record_number, full_name, date_of_birth, sex, address
             FROM igd_patients WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $selectedPatientId]);
        $selectedPatient = $statement->fetch() ?: null;
    }
    $rooms = $pdo->query('SELECT id, name FROM igd_rooms WHERE is_active = 1 ORDER BY display_order')->fetchAll();
    render('triage/form', [
        'patients' => $patients,
        'search' => $search,
        'selectedPatient' => $selectedPatient,
        'rooms' => $rooms,
        'errors' => $_SESSION['form_errors'] ?? [],
        'old' => $_SESSION['form_old'] ?? [],
        'flashes' => take_flashes(),
    ]);
    unset($_SESSION['form_errors'], $_SESSION['form_old']);
    exit;
}

if ($handler === 'triage-save') {
    Auth::requireTriagePermission($pdo, $handler);
    Security::requirePost();
    Security::requireCsrf();

    $old = $_POST;
    $errors = [];
    $existingId = filter_var($_POST['patient_id'] ?? '', FILTER_VALIDATE_INT);
    $isNewPatient = $existingId === false || $existingId === null;
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $birthDate = trim((string) ($_POST['date_of_birth'] ?? ''));
    $sex = (string) ($_POST['sex'] ?? '');
    $address = trim((string) ($_POST['address'] ?? ''));
    $roomId = filter_var($_POST['room_id'] ?? '', FILTER_VALIDATE_INT);
    $category = (string) ($_POST['triage_category'] ?? '');
    $arrivalMethod = (string) ($_POST['arrival_method'] ?? '');
    $admittedDate = trim((string) ($_POST['admitted_date'] ?? ''));
    $admittedTime = trim((string) ($_POST['admitted_time'] ?? ''));
    $complaint = trim((string) ($_POST['chief_complaint'] ?? ''));

    if ($isNewPatient && ($name === '' || text_length($name) > 150)) {
        $errors[] = 'Nama pasien wajib diisi maksimal 150 karakter.';
    }
    if ($isNewPatient && $birthDate !== '' && !valid_date($birthDate)) {
        $errors[] = 'Tanggal lahir tidak valid.';
    }
    if ($isNewPatient && !in_array($sex, ['L', 'P'], true)) {
        $errors[] = 'Pilih jenis kelamin pasien.';
    }
    if ($isNewPatient && text_length($address) > 500) {
        $errors[] = 'Alamat maksimal 500 karakter.';
    }
    if (!$isNewPatient && $existingId < 1) {
        $errors[] = 'Pasien yang dipilih tidak valid.';
    }
    if ($roomId === false || $roomId < 1) {
        $errors[] = 'Pilih ruang awal.';
    }
    if (!in_array($category, ['P1', 'P2', 'P3'], true)) {
        $errors[] = 'Pilih kategori triase.';
    }
    if (!in_array($arrivalMethod, ['Jalan sendiri', 'Ambulans', 'Rujukan', 'Lainnya'], true)) {
        $errors[] = 'Pilih cara datang.';
    }
    if (!valid_date($admittedDate) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $admittedTime)) {
        $errors[] = 'Tanggal dan jam masuk tidak valid.';
    }
    if ($complaint === '' || text_length($complaint) > 2000) {
        $errors[] = 'Keluhan utama wajib diisi maksimal 2.000 karakter.';
    }
    $vitals = [];
    foreach ([
        'blood_pressure' => ['Tekanan darah', '/^\d{2,3}\/\d{2,3}$/'],
        'pulse' => ['Nadi', '/^\d{1,3}$/'],
        'respiratory_rate' => ['Frekuensi napas', '/^\d{1,2}$/'],
        'temperature' => ['Suhu', '/^(?:\d{1,2})(?:\.\d)?$/'],
        'spo2' => ['SpO₂', '/^\d{1,3}$/'],
    ] as $key => [$label, $pattern]) {
        $value = trim((string) ($_POST[$key] ?? ''));
        if ($value !== '' && !preg_match($pattern, $value)) {
            $errors[] = $label . ' memiliki format yang tidak valid.';
        }
        $vitals[$key] = $value === '' ? null : $value;
    }
    if ($vitals['pulse'] !== null && ((int) $vitals['pulse'] < 1 || (int) $vitals['pulse'] > 300)) {
        $errors[] = 'Nadi harus berada pada rentang 1–300 x/menit.';
    }
    if ($vitals['respiratory_rate'] !== null && ((int) $vitals['respiratory_rate'] < 1 || (int) $vitals['respiratory_rate'] > 100)) {
        $errors[] = 'Frekuensi napas harus berada pada rentang 1–100 x/menit.';
    }
    if ($vitals['temperature'] !== null && ((float) $vitals['temperature'] < 20 || (float) $vitals['temperature'] > 50)) {
        $errors[] = 'Suhu harus berada pada rentang 20–50 °C.';
    }
    if ($vitals['spo2'] !== null && ((int) $vitals['spo2'] < 1 || (int) $vitals['spo2'] > 100)) {
        $errors[] = 'SpO₂ harus berada pada rentang 1–100%.';
    }
    if ($vitals['blood_pressure'] !== null) {
        $pressure = array_map('intval', explode('/', $vitals['blood_pressure']));
        if (count($pressure) !== 2 || $pressure[0] < 1 || $pressure[0] > 300 || $pressure[1] < 1 || $pressure[1] > 250) {
            $errors[] = 'Tekanan darah harus berisi nilai sistolik/diastolik yang valid.';
        }
    }
    $admittedAt = $admittedDate . ' ' . $admittedTime . ':00';
    if (!$errors && $admittedAt > now_wib()) {
        $errors[] = 'Waktu masuk tidak boleh berada di masa depan.';
    }
    if (!$errors && $isNewPatient && $birthDate !== '' && $birthDate > $admittedDate) {
        $errors[] = 'Tanggal lahir tidak boleh setelah tanggal masuk.';
    }
    if (!$errors) {
        $roomCheck = $pdo->prepare('SELECT COUNT(*) FROM igd_rooms WHERE id = :id AND is_active = 1');
        $roomCheck->execute(['id' => $roomId]);
        if ((int) $roomCheck->fetchColumn() !== 1) {
            $errors[] = 'Ruang tidak tersedia. Muat ulang halaman dan pilih ruang aktif.';
        }
    }
    if ($errors) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_old'] = $old;
        $query = is_int($existingId) ? ['patient_id' => $existingId] : [];
        redirect(url('triage', $query));
    }

    $pdo->beginTransaction();
    try {
        if ($isNewPatient) {
            $counter = $pdo->query("SELECT next_value FROM igd_sequences WHERE sequence_key = 'medical_record' FOR UPDATE");
            $nextValue = (int) $counter->fetchColumn();
            if ($nextValue < 1) {
                throw new RuntimeException('Penghitung nomor rekam medis belum tersedia.');
            }
            $pdo->prepare("UPDATE igd_sequences SET next_value = next_value + 1 WHERE sequence_key = 'medical_record'")
                ->execute();
            $medicalRecordNumber = 'RM-' . str_pad((string) $nextValue, 4, '0', STR_PAD_LEFT);
            $patient = $pdo->prepare(
                'INSERT INTO igd_patients (medical_record_number, full_name, date_of_birth, sex, address, created_at, updated_at)
                 VALUES (:mrn, :name, :dob, :sex, :address, :created, :updated)'
            );
            $patient->execute([
                'mrn' => $medicalRecordNumber,
                'name' => $name,
                'dob' => $birthDate === '' ? null : $birthDate,
                'sex' => $sex,
                'address' => $address === '' ? null : $address,
                'created' => now_wib(),
                'updated' => now_wib(),
            ]);
            $patientId = (int) $pdo->lastInsertId();
        } else {
            $patientLock = $pdo->prepare('SELECT id, date_of_birth FROM igd_patients WHERE id = :id FOR UPDATE');
            $patientLock->execute(['id' => $existingId]);
            $lockedPatient = $patientLock->fetch();
            $patientId = is_array($lockedPatient) ? (int) $lockedPatient['id'] : 0;
            if ($patientId < 1) {
                throw new RuntimeException('Pasien tidak ditemukan.');
            }
            if ($lockedPatient['date_of_birth'] !== null && $lockedPatient['date_of_birth'] > $admittedDate) {
                throw new RuntimeException('Tanggal masuk tidak boleh sebelum tanggal lahir pasien.');
            }
        }

        $active = $pdo->prepare(
            'SELECT id, current_room_id FROM igd_visits
             WHERE patient_id = :patient AND status = "active" LIMIT 1 FOR UPDATE'
        );
        $active->execute(['patient' => $patientId]);
        $activeVisit = $active->fetch();
        if (is_array($activeVisit)) {
            $pdo->commit();
            flash('warning', 'Pasien ini sudah memiliki kunjungan aktif. Membuka kunjungan yang tersedia.');
            redirect(url('ruangan', [
                'room' => (int) $activeVisit['current_room_id'],
                'highlight' => (int) $activeVisit['id'],
            ]));
        }

        $visitSeq = $pdo->query("SELECT next_value FROM igd_sequences WHERE sequence_key = 'visit' FOR UPDATE");
        $visitNumberValue = (int) $visitSeq->fetchColumn();
        $pdo->prepare("UPDATE igd_sequences SET next_value = next_value + 1 WHERE sequence_key = 'visit'")
            ->execute();
        $visitNumber = 'IGD-' . date('Ymd', strtotime($admittedAt)) . '-' . str_pad((string) $visitNumberValue, 4, '0', STR_PAD_LEFT);

        $visit = $pdo->prepare(
            'INSERT INTO igd_visits
             (visit_number, patient_id, admitted_at, arrival_method, chief_complaint, triage_category,
              initial_room_id, current_room_id, status, created_by, updated_by, created_at, updated_at, version)
             VALUES (:number, :patient, :admitted, :arrival, :complaint, :category,
                     :initial_room, :current_room, "active", :created_by, :updated_by, :created, :updated, 1)'
        );
        $visit->execute([
            'number' => $visitNumber,
            'patient' => $patientId,
            'admitted' => $admittedAt,
            'arrival' => $arrivalMethod,
            'complaint' => $complaint,
            'category' => $category,
            'initial_room' => $roomId,
            'current_room' => $roomId,
            'created_by' => (int) Auth::user()['id'],
            'updated_by' => (int) Auth::user()['id'],
            'created' => now_wib(),
            'updated' => now_wib(),
        ]);
        $visitId = (int) $pdo->lastInsertId();

        $triage = $pdo->prepare(
            'INSERT INTO igd_triage
             (visit_id, blood_pressure, pulse, respiratory_rate, temperature, spo2, recorded_by, recorded_at)
             VALUES (:visit, :bp, :pulse, :rr, :temperature, :spo2, :user, :at)'
        );
        $triage->execute([
            'visit' => $visitId,
            'bp' => $vitals['blood_pressure'],
            'pulse' => $vitals['pulse'] === null ? null : (int) $vitals['pulse'],
            'rr' => $vitals['respiratory_rate'] === null ? null : (int) $vitals['respiratory_rate'],
            'temperature' => $vitals['temperature'] === null ? null : (float) $vitals['temperature'],
            'spo2' => $vitals['spo2'] === null ? null : (int) $vitals['spo2'],
            'user' => (int) Auth::user()['id'],
            'at' => now_wib(),
        ]);
        $movement = $pdo->prepare(
            'INSERT INTO igd_room_transfers (visit_id, from_room_id, to_room_id, moved_by, moved_at, note)
             VALUES (:visit, NULL, :room, :user, :at, :note)'
        );
        $movement->execute([
            'visit' => $visitId,
            'room' => $roomId,
            'user' => (int) Auth::user()['id'],
            'at' => $admittedAt,
            'note' => 'Penempatan awal saat triase',
        ]);
        $audit = $pdo->prepare(
            'INSERT INTO igd_audit_logs (user_id, action, object_type, object_id, occurred_at)
             VALUES (:user, "visit.created", "visit", :object, :at)'
        );
        $audit->execute([
            'user' => (int) Auth::user()['id'],
            'object' => $visitId,
            'at' => now_wib(),
        ]);
        $pdo->commit();
        flash('success', 'Triase tersimpan. Nomor kunjungan ' . $visitNumber . ' dan pasien baru ditambahkan ke ruangan.');
        redirect(url('ruangan', ['room' => (int) $roomId, 'highlight' => $visitId]));
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SIMRS IGD triage save failed: ' . $exception->getMessage());
        $_SESSION['form_errors'] = ['Data belum tersimpan. Periksa koneksi database dan coba lagi.'];
        $_SESSION['form_old'] = $old;
        $query = is_int($existingId) ? ['patient_id' => $existingId] : [];
        redirect(url('triage', $query));
    }
}

if ($handler === 'examination-save') {
    Auth::requirePermission(Auth::canEditClinical(), $pdo, $handler);
    Security::requirePost();
    Security::requireCsrf();
    $visitId = filter_var($_POST['visit_id'] ?? null, FILTER_VALIDATE_INT);
    $expectedVersion = filter_var($_POST['version'] ?? null, FILTER_VALIDATE_INT);
    if ($visitId === false || $visitId === null || $visitId < 1 || $expectedVersion === false || $expectedVersion === null) {
        http_response_code(400);
        exit('Permintaan pemeriksaan tidak valid.');
    }

    $fields = [
        'chief_complaint' => ['Keluhan', 4000],
        'present_illness_history' => ['Riwayat penyakit sekarang', 6000],
        'past_medical_history' => ['Riwayat penyakit dahulu', 6000],
        'allergies' => ['Riwayat alergi', 3000],
        'findings' => ['Temuan pemeriksaan', 10000],
        'supporting_examinations' => ['Pemeriksaan penunjang', 6000],
        'actions' => ['Tindakan', 6000],
        'follow_up' => ['Catatan tindak lanjut', 6000],
    ];
    $values = [];
    $errors = [];
    foreach ($fields as $key => [$label, $maximum]) {
        $value = trim((string) ($_POST[$key] ?? ''));
        if (text_length($value) > $maximum) {
            $errors[] = $label . ' maksimal ' . number_format($maximum, 0, ',', '.') . ' karakter.';
        }
        $values[$key] = $value === '' ? null : $value;
    }
    $primaryDiagnosis = Auth::canEditDiagnosis() ? trim((string) ($_POST['primary_diagnosis'] ?? '')) : '';
    $additionalDiagnosis = Auth::canEditDiagnosis() ? trim((string) ($_POST['additional_diagnosis'] ?? '')) : '';
    if (text_length($primaryDiagnosis) > 500) {
        $errors[] = 'Diagnosis utama maksimal 500 karakter.';
    }
    if (text_length($additionalDiagnosis) > 6000) {
        $errors[] = 'Diagnosis tambahan maksimal 6.000 karakter.';
    }
    if (count(array_filter($values, static fn(?string $value): bool => $value !== null)) === 0
        && $primaryDiagnosis === '' && $additionalDiagnosis === '') {
        $errors[] = 'Isi setidaknya satu catatan pemeriksaan sebelum menyimpan.';
    }
    if ($errors !== []) {
        flash('danger', implode(' ', $errors));
        redirect(url('pemeriksaan', ['id' => $visitId]));
    }

    try {
        $pdo->beginTransaction();
        $visit = lock_visit($pdo, $visitId);
        if ($visit === null || $visit['status'] !== 'active') {
            throw new DomainException('Kunjungan tidak aktif atau tidak ditemukan.');
        }
        if ((int) $visit['version'] !== $expectedVersion) {
            throw new DomainException('Data berubah sejak halaman dibuka. Muat ulang sebelum menyimpan agar perubahan petugas lain tidak tertimpa.');
        }
        $note = $pdo->prepare(
            'INSERT INTO igd_examinations
             (visit_id, chief_complaint, present_illness_history, past_medical_history, allergies,
              findings, supporting_examinations, primary_diagnosis, additional_diagnosis,
              actions, follow_up, recorded_by, recorded_at)
             VALUES (:visit, :complaint, :present_illness_history, :past_medical_history, :allergies,
                     :findings, :supporting_examinations, :primary_diagnosis, :additional_diagnosis,
                     :actions, :follow_up, :user, :at)'
        );
        $note->execute([
            'visit' => $visitId,
            'complaint' => $values['chief_complaint'],
            'present_illness_history' => $values['present_illness_history'],
            'past_medical_history' => $values['past_medical_history'],
            'allergies' => $values['allergies'],
            'findings' => $values['findings'],
            'supporting_examinations' => $values['supporting_examinations'],
            'primary_diagnosis' => $primaryDiagnosis === '' ? null : $primaryDiagnosis,
            'additional_diagnosis' => $additionalDiagnosis === '' ? null : $additionalDiagnosis,
            'actions' => $values['actions'],
            'follow_up' => $values['follow_up'],
            'user' => (int) Auth::user()['id'],
            'at' => now_wib(),
        ]);
        update_visit_version($pdo, $visitId, $expectedVersion);
        audit_action($pdo, 'examination.created', 'visit', $visitId);
        $pdo->commit();
        flash('success', 'Catatan pemeriksaan tersimpan.');
    } catch (DomainException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('warning', $exception->getMessage());
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SIMRS IGD examination save failed: ' . $exception->getMessage());
        flash('danger', 'Catatan belum tersimpan. Periksa koneksi database dan coba lagi.');
    }
    redirect(url('pemeriksaan', ['id' => $visitId]));
}

if (in_array($handler, ['medical-action-save', 'medical-action-update'], true)) {
    Auth::requirePermission(Auth::canEditClinical(), $pdo, $handler);
    Security::requirePost();
    Security::requireCsrf();
    $visitId = filter_var($_POST['visit_id'] ?? null, FILTER_VALIDATE_INT);
    $expectedVersion = filter_var($_POST['version'] ?? null, FILTER_VALIDATE_INT);
    $actionId = $handler === 'medical-action-update'
        ? filter_var($_POST['action_id'] ?? null, FILTER_VALIDATE_INT)
        : 0;
    $actionName = trim((string) ($_POST['action_name'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $note = trim((string) ($_POST['note'] ?? ''));
    $performedDate = trim((string) ($_POST['performed_date'] ?? ''));
    $performedTime = trim((string) ($_POST['performed_time'] ?? ''));
    $performerId = filter_var($_POST['performed_by'] ?? null, FILTER_VALIDATE_INT);
    $performedAt = $performedDate . ' ' . $performedTime . ':00';
    if ($visitId === false || $visitId === null || $visitId < 1
        || $expectedVersion === false || $expectedVersion === null || $expectedVersion < 1
        || $actionId === false || $actionId === null
        || $actionName === '' || text_length($actionName) > 200
        || text_length($description) > 6000 || text_length($note) > 6000
        || !valid_date($performedDate)
        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $performedTime)
        || $performerId === false || $performerId === null || $performerId < 1) {
        flash('danger', 'Data tindakan medis tidak valid.');
        redirect(url('pemeriksaan', ['id' => max(0, (int) $visitId)]));
    }
    if ($performedAt > now_wib()) {
        flash('danger', 'Waktu tindakan tidak boleh berada di masa depan.');
        redirect(url('pemeriksaan', ['id' => $visitId]));
    }

    try {
        $pdo->beginTransaction();
        $visit = lock_visit($pdo, $visitId);
        if ($visit === null || $visit['status'] !== 'active') {
            throw new DomainException('Kunjungan tidak aktif atau tidak ditemukan.');
        }
        if ((int) $visit['version'] !== $expectedVersion) {
            throw new DomainException('Data berubah sejak halaman dibuka. Muat ulang sebelum menyimpan tindakan.');
        }
        if ($performedAt < $visit['admitted_at']) {
            throw new DomainException('Waktu tindakan tidak boleh sebelum waktu masuk.');
        }
        $performerCheck = $pdo->prepare(
            "SELECT id FROM igd_users WHERE id = :id AND is_active = 1
             AND role IN ('admin', 'perawat', 'dokter') FOR UPDATE"
        );
        $performerCheck->execute(['id' => $performerId]);
        if ($performerCheck->fetchColumn() === false) {
            throw new DomainException('Petugas pelaksana tidak aktif atau tidak berwenang.');
        }
        $actionValues = [
            'visit' => $visitId,
            'action_name' => $actionName,
            'description' => $description === '' ? null : $description,
            'performed_at' => $performedAt,
            'performed_by' => $performerId,
            'note' => $note === '' ? null : $note,
            'user' => (int) Auth::user()['id'],
            'now' => now_wib(),
        ];
        if ($handler === 'medical-action-save') {
            $save = $pdo->prepare(
                'INSERT INTO igd_medical_actions
                 (visit_id, action_name, description, performed_at, performed_by, note,
                  created_by, updated_by, created_at, updated_at)
                 VALUES (:visit, :action_name, :description, :performed_at, :performed_by, :note,
                         :created_by, :updated_by, :created_at, :updated_at)'
            );
            $save->execute([
                'visit' => $actionValues['visit'],
                'action_name' => $actionValues['action_name'],
                'description' => $actionValues['description'],
                'performed_at' => $actionValues['performed_at'],
                'performed_by' => $actionValues['performed_by'],
                'note' => $actionValues['note'],
                'created_by' => $actionValues['user'],
                'updated_by' => $actionValues['user'],
                'created_at' => $actionValues['now'],
                'updated_at' => $actionValues['now'],
            ]);
            $actionId = (int) $pdo->lastInsertId();
            $changeType = 'created';
            $auditName = 'medical_action.created';
        } else {
            $actionLock = $pdo->prepare(
                'SELECT id FROM igd_medical_actions WHERE id = :id AND visit_id = :visit FOR UPDATE'
            );
            $actionLock->execute(['id' => $actionId, 'visit' => $visitId]);
            if ($actionLock->fetchColumn() === false) {
                throw new DomainException('Tindakan tidak ditemukan pada kunjungan ini.');
            }
            $save = $pdo->prepare(
                'UPDATE igd_medical_actions
                 SET action_name = :action_name, description = :description, performed_at = :performed_at,
                     performed_by = :performed_by, note = :note, updated_by = :user, updated_at = :now
                 WHERE id = :id AND visit_id = :visit'
            );
            $save->execute($actionValues + ['id' => $actionId]);
            $changeType = 'corrected';
            $auditName = 'medical_action.corrected';
        }
        $history = $pdo->prepare(
            'INSERT INTO igd_medical_action_history
             (action_id, change_type, action_name, description, performed_at, performed_by,
              note, changed_by, changed_at)
             VALUES (:action, :change_type, :action_name, :description, :performed_at, :performed_by,
                     :note, :user, :now)'
        );
        $history->execute([
            'action' => $actionId,
            'change_type' => $changeType,
            'action_name' => $actionValues['action_name'],
            'description' => $actionValues['description'],
            'performed_at' => $actionValues['performed_at'],
            'performed_by' => $actionValues['performed_by'],
            'note' => $actionValues['note'],
            'user' => $actionValues['user'],
            'now' => $actionValues['now'],
        ]);
        update_visit_version($pdo, $visitId, $expectedVersion);
        audit_action($pdo, $auditName, 'medical_action', $actionId);
        $pdo->commit();
        flash('success', $changeType === 'created'
            ? 'Tindakan medis tersimpan.'
            : 'Koreksi tindakan tersimpan dan riwayat perubahan dicatat.');
    } catch (DomainException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('warning', $exception->getMessage());
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SIMRS IGD medical action save failed: ' . $exception->getMessage());
        flash('danger', 'Tindakan belum tersimpan. Periksa koneksi database dan coba lagi.');
    }
    redirect(url('pemeriksaan', ['id' => $visitId]));
}

if ($handler === 'file-confirm') {
    Auth::requirePermission(Auth::canConfirmFile(), $pdo, $handler);
    Security::requirePost();
    Security::requireCsrf();
    $visitId = filter_var($_POST['visit_id'] ?? null, FILTER_VALIDATE_INT);
    $confirmationNote = is_string($_POST['note'] ?? null) ? trim($_POST['note']) : '';
    $returnToRoom = ($_POST['return_to'] ?? '') === 'ruangan';
    $confirmationRoomId = null;
    if ($visitId === false || $visitId === null || $visitId < 1) {
        http_response_code(400);
        exit('ID kunjungan tidak valid.');
    }
    if (text_length($confirmationNote) > 1000) {
        flash('danger', 'Catatan konfirmasi maksimal 1.000 karakter.');
        redirect(url('ruangan'));
    }
    try {
        $pdo->beginTransaction();
        $visit = lock_visit($pdo, $visitId);
        if ($visit === null || $visit['status'] !== 'active') {
            throw new DomainException('Kunjungan tidak aktif atau tidak ditemukan.');
        }
        $confirmationRoomId = (int) $visit['current_room_id'];
        $insert = $pdo->prepare(
            'INSERT INTO igd_file_confirmations (visit_id, confirmed_by, confirmed_at, note)
             VALUES (:visit, :user, :at, :note)'
        );
        $insert->execute([
            'visit' => $visitId,
            'user' => (int) Auth::user()['id'],
            'at' => now_wib(),
            'note' => $confirmationNote === '' ? null : $confirmationNote,
        ]);
        audit_action($pdo, 'file.confirmed', 'visit', $visitId);
        $pdo->commit();
        flash('success', 'Konfirmasi berkas RM tercatat. Tidak ada dokumen yang diunggah.');
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception->getCode() === '23000') {
            flash('warning', 'Berkas RM sudah dikonfirmasi sebelumnya.');
        } else {
            error_log('SIMRS IGD file confirmation failed: ' . $exception->getMessage());
            flash('danger', 'Konfirmasi belum tersimpan. Periksa koneksi database dan coba lagi.');
        }
    } catch (DomainException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('warning', $exception->getMessage());
    }
    if ($returnToRoom && $confirmationRoomId !== null) {
        redirect(url('ruangan', ['room' => $confirmationRoomId, 'highlight' => $visitId]));
    }
    redirect(url('pemeriksaan', ['id' => $visitId]));
}

if ($handler === 'room-transfer') {
    Auth::requirePermission(Auth::canMoveVisit(), $pdo, $handler);
    Security::requirePost();
    Security::requireCsrf();
    $visitId = filter_var($_POST['visit_id'] ?? null, FILTER_VALIDATE_INT);
    $expectedVersion = filter_var($_POST['version'] ?? null, FILTER_VALIDATE_INT);
    $roomId = filter_var($_POST['room_id'] ?? null, FILTER_VALIDATE_INT);
    $reason = trim((string) ($_POST['reason'] ?? ''));
    $note = trim((string) ($_POST['note'] ?? ''));
    $movedDate = trim((string) ($_POST['moved_date'] ?? ''));
    $movedTime = trim((string) ($_POST['moved_time'] ?? ''));
    $movedAt = $movedDate . ' ' . $movedTime . ':00';
    if ($visitId === false || $visitId === null || $visitId < 1
        || $expectedVersion === false || $expectedVersion === null
        || $roomId === false || $roomId === null || $roomId < 1
        || $reason === '' || text_length($reason) > 255 || text_length($note) > 255
        || !valid_date($movedDate) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $movedTime)) {
        flash('danger', 'Data perpindahan tidak valid.');
        redirect(url('ruangan'));
    }
    if ($movedAt > now_wib()) {
        flash('danger', 'Waktu perpindahan tidak boleh berada di masa depan.');
        redirect(url('pemeriksaan', ['id' => $visitId]));
    }
    try {
        $pdo->beginTransaction();
        $visit = lock_visit($pdo, $visitId);
        if ($visit === null || $visit['status'] !== 'active') {
            throw new DomainException('Kunjungan tidak aktif atau tidak ditemukan.');
        }
        if ((int) $visit['version'] !== $expectedVersion) {
            throw new DomainException('Data berubah sejak halaman dibuka. Muat ulang sebelum memindahkan pasien.');
        }
        if ($movedAt < $visit['admitted_at']) {
            throw new DomainException('Waktu perpindahan tidak boleh sebelum waktu masuk.');
        }
        if ((int) $visit['current_room_id'] === $roomId) {
            throw new DomainException('Pasien sudah berada di ruangan tersebut.');
        }
        $roomCheck = $pdo->prepare('SELECT id FROM igd_rooms WHERE id = :id AND is_active = 1 FOR UPDATE');
        $roomCheck->execute(['id' => $roomId]);
        if ($roomCheck->fetchColumn() === false) {
            throw new DomainException('Ruang tujuan tidak aktif atau tidak tersedia.');
        }
        $update = $pdo->prepare(
            'UPDATE igd_visits SET current_room_id = :room, updated_by = :user,
                    updated_at = :at, version = version + 1
             WHERE id = :visit AND version = :version AND status = "active"'
        );
        $update->execute([
            'room' => $roomId,
            'user' => (int) Auth::user()['id'],
            'at' => now_wib(),
            'visit' => $visitId,
            'version' => $expectedVersion,
        ]);
        if ($update->rowCount() !== 1) {
            throw new DomainException('Data berubah sejak halaman dibuka. Muat ulang sebelum memindahkan pasien.');
        }
        $transfer = $pdo->prepare(
            'INSERT INTO igd_room_transfers
             (visit_id, from_room_id, to_room_id, reason, moved_by, moved_at, note)
             VALUES (:visit, :from_room, :to_room, :reason, :user, :at, :note)'
        );
        $transfer->execute([
            'visit' => $visitId,
            'from_room' => (int) $visit['current_room_id'],
            'to_room' => $roomId,
            'reason' => $reason,
            'user' => (int) Auth::user()['id'],
            'at' => $movedAt,
            'note' => $note === '' ? null : $note,
        ]);
        audit_action($pdo, 'visit.room_transferred', 'visit', $visitId);
        $pdo->commit();
        flash('success', 'Lokasi pasien diperbarui dan riwayat perpindahan tercatat.');
        redirect(url('ruangan', ['room' => $roomId, 'highlight' => $visitId]));
    } catch (DomainException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('warning', $exception->getMessage());
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SIMRS IGD room transfer failed: ' . $exception->getMessage());
        flash('danger', 'Perpindahan belum tersimpan. Periksa koneksi database dan coba lagi.');
    }
    redirect(url('pemeriksaan', ['id' => $visitId]));
}

if ($handler === 'visit-complete') {
    Auth::requirePermission(Auth::canCompleteVisit(), $pdo, $handler);
    Security::requirePost();
    Security::requireCsrf();
    $visitId = filter_var($_POST['visit_id'] ?? null, FILTER_VALIDATE_INT);
    $expectedVersion = filter_var($_POST['version'] ?? null, FILTER_VALIDATE_INT);
    $disposition = is_string($_POST['disposition'] ?? null) ? trim($_POST['disposition']) : '';
    $completionNote = is_string($_POST['completion_note'] ?? null) ? trim($_POST['completion_note']) : '';
    $finalDiagnosis = is_string($_POST['final_diagnosis'] ?? null) ? trim($_POST['final_diagnosis']) : '';
    $lastCondition = is_string($_POST['last_condition'] ?? null) ? trim($_POST['last_condition']) : '';
    $followUpNote = is_string($_POST['follow_up_note'] ?? null) ? trim($_POST['follow_up_note']) : '';
    $referralHospital = is_string($_POST['referral_hospital'] ?? null) ? trim($_POST['referral_hospital']) : '';
    $destinationRoomId = filter_var($_POST['destination_room_id'] ?? '', FILTER_VALIDATE_INT);
    $responsibleDoctorId = filter_var($_POST['responsible_doctor_id'] ?? '', FILTER_VALIDATE_INT);
    if (($responsibleDoctorId === false || $responsibleDoctorId === null || $responsibleDoctorId < 1)
        && (Auth::user()['role'] ?? '') === 'dokter') {
        $responsibleDoctorId = (int) Auth::user()['id'];
    }
    $exitDate = is_string($_POST['exit_date'] ?? null) ? trim($_POST['exit_date']) : '';
    $exitTime = is_string($_POST['exit_time'] ?? null) ? trim($_POST['exit_time']) : '';
    if ($visitId === false || $visitId === null || $visitId < 1 || $expectedVersion === false || $expectedVersion === null
        || !in_array($disposition, ['Pulang', 'Rawat Inap', 'Rujuk', 'Lainnya'], true)
        || !valid_date($exitDate) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $exitTime)
        || text_length($completionNote) > 6000 || text_length($finalDiagnosis) > 500
        || text_length($lastCondition) > 1000 || text_length($followUpNote) > 6000
        || text_length($referralHospital) > 200) {
        flash('danger', 'Data penyelesaian kunjungan tidak valid.');
        redirect(url('pemeriksaan', ['id' => (int) $visitId]));
    }
    if ($disposition === 'Rawat Inap' && ($destinationRoomId === false || $destinationRoomId === null || $destinationRoomId < 1)) {
        flash('danger', 'Pilih ruangan tujuan rawat inap.');
        redirect(url('pemeriksaan', ['id' => $visitId]));
    }
    if ($disposition !== 'Rawat Inap') {
        $destinationRoomId = null;
    }
    if ($disposition === 'Rujuk' && $referralHospital === '') {
        flash('danger', 'Isi rumah sakit tujuan rujukan.');
        redirect(url('pemeriksaan', ['id' => $visitId]));
    }
    if ($responsibleDoctorId === false || $responsibleDoctorId === null || $responsibleDoctorId < 1) {
        flash('danger', 'Pilih dokter penanggung jawab.');
        redirect(url('pemeriksaan', ['id' => $visitId]));
    }
    $dischargedAt = $exitDate . ' ' . $exitTime . ':00';
    if ($dischargedAt > now_wib()) {
        flash('danger', 'Waktu keluar tidak boleh berada di masa depan.');
        redirect(url('pemeriksaan', ['id' => $visitId]));
    }
    try {
        $pdo->beginTransaction();
        $visit = lock_visit($pdo, $visitId);
        if ($visit === null || $visit['status'] !== 'active') {
            throw new DomainException('Kunjungan sudah selesai atau tidak ditemukan.');
        }
        if ((int) $visit['version'] !== $expectedVersion) {
            throw new DomainException('Data berubah sejak halaman dibuka. Muat ulang sebelum menyelesaikan kunjungan.');
        }
        if ($dischargedAt < $visit['admitted_at']) {
            throw new DomainException('Waktu keluar tidak boleh sebelum waktu masuk.');
        }
        $doctorCheck = $pdo->prepare(
            "SELECT id FROM igd_users WHERE id = :id AND is_active = 1 AND role = 'dokter' FOR UPDATE"
        );
        $doctorCheck->execute(['id' => $responsibleDoctorId]);
        if ($doctorCheck->fetchColumn() === false) {
            throw new DomainException('Dokter penanggung jawab tidak aktif atau tidak tersedia.');
        }
        if ($destinationRoomId !== null) {
            $destinationCheck = $pdo->prepare(
                'SELECT id FROM igd_rooms WHERE id = :id AND is_active = 1 FOR UPDATE'
            );
            $destinationCheck->execute(['id' => $destinationRoomId]);
            if ($destinationCheck->fetchColumn() === false) {
                throw new DomainException('Ruangan tujuan rawat inap tidak aktif atau tidak tersedia.');
            }
        }
        $update = $pdo->prepare(
            'UPDATE igd_visits SET status = "completed", disposition = :disposition,
                    discharged_at = :discharged, completion_note = :note, updated_by = :user,
                    final_diagnosis = :final_diagnosis, last_condition = :last_condition,
                    destination_room_id = :destination_room, referral_hospital = :referral_hospital,
                    follow_up_note = :follow_up_note, responsible_doctor_id = :doctor,
                    updated_at = :updated, version = version + 1
             WHERE id = :visit AND status = "active" AND version = :version'
        );
        $update->execute([
            'disposition' => $disposition,
            'discharged' => $dischargedAt,
            'note' => $completionNote === '' ? null : $completionNote,
            'final_diagnosis' => $finalDiagnosis === '' ? null : $finalDiagnosis,
            'last_condition' => $lastCondition === '' ? null : $lastCondition,
            'destination_room' => $destinationRoomId,
            'referral_hospital' => $referralHospital === '' ? null : $referralHospital,
            'follow_up_note' => $followUpNote === '' ? null : $followUpNote,
            'doctor' => $responsibleDoctorId,
            'user' => (int) Auth::user()['id'],
            'updated' => now_wib(),
            'visit' => $visitId,
            'version' => $expectedVersion,
        ]);
        if ($update->rowCount() !== 1) {
            throw new DomainException('Data berubah sejak halaman dibuka. Muat ulang sebelum menyelesaikan kunjungan.');
        }
        audit_action($pdo, 'visit.completed', 'visit', $visitId);
        $pdo->commit();
        flash('success', 'Kunjungan selesai dan dipindahkan dari daftar pasien aktif.');
        redirect(url('histori', ['q' => $visit['visit_number']]));
    } catch (DomainException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('warning', $exception->getMessage());
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SIMRS IGD visit completion failed: ' . $exception->getMessage());
        flash('danger', 'Kunjungan belum selesai. Periksa koneksi database dan coba lagi.');
    }
    redirect(url('pemeriksaan', ['id' => $visitId]));
}

if ($handler === 'users') {
    Auth::requirePermission(Auth::isAdmin(), $pdo, $handler);
    $users = $pdo->query(
        'SELECT id, username, full_name, role, is_active, last_login_at, created_at
         FROM igd_users ORDER BY is_active DESC, full_name, id'
    )->fetchAll();
    render('admin/users', ['users' => $users, 'flashes' => take_flashes()]);
    exit;
}

if ($handler === 'user-save') {
    Auth::requirePermission(Auth::isAdmin(), $pdo, $handler);
    Security::requirePost();
    Security::requireCsrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $role = (string) ($_POST['role'] ?? '');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!preg_match('/^[A-Za-z0-9._-]{3,80}$/', $username)
        || $fullName === '' || text_length($fullName) > 150
        || !in_array($role, ['admin', 'administrasi', 'perawat', 'dokter', 'kepala_igd', 'petugas_ambulans'], true)
        || strlen($password) < 12 || strlen($password) > 4096) {
        flash('danger', 'Data akun tidak valid. Nama pengguna 3–80 karakter dan kata sandi minimal 12 karakter.');
        redirect(url('pengguna'));
    }
    try {
        $pdo->beginTransaction();
        $insert = $pdo->prepare(
            'INSERT INTO igd_users (username, password_hash, full_name, role, is_active, created_at, updated_at)
             VALUES (:username, :hash, :name, :role, 1, :created, :updated)'
        );
        $now = now_wib();
        $insert->execute([
            'username' => $username,
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'name' => $fullName,
            'role' => $role,
            'created' => $now,
            'updated' => $now,
        ]);
        $newUserId = (int) $pdo->lastInsertId();
        audit_action($pdo, 'user.created', 'user', $newUserId);
        $pdo->commit();
        flash('success', 'Akun ' . $username . ' berhasil dibuat. Kata sandi tidak dicatat.');
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception->getCode() === '23000') {
            flash('warning', 'Nama pengguna tersebut sudah digunakan.');
        } else {
            error_log('SIMRS IGD user creation failed: ' . $exception->getMessage());
            flash('danger', 'Akun belum tersimpan. Periksa koneksi database dan coba lagi.');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SIMRS IGD user creation failed: ' . $exception->getMessage());
        flash('danger', 'Akun belum tersimpan. Periksa koneksi database dan coba lagi.');
    }
    redirect(url('pengguna'));
}

if ($handler === 'user-status') {
    Auth::requirePermission(Auth::isAdmin(), $pdo, $handler);
    Security::requirePost();
    Security::requireCsrf();
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $active = filter_var($_POST['is_active'] ?? null, FILTER_VALIDATE_INT);
    if ($userId === false || $userId === null || $userId < 1 || !in_array($active, [0, 1], true)) {
        flash('danger', 'Perubahan status akun tidak valid.');
        redirect(url('pengguna'));
    }
    if ($userId === (int) Auth::user()['id'] && $active === 0) {
        flash('warning', 'Anda tidak dapat menonaktifkan akun yang sedang digunakan.');
        redirect(url('pengguna'));
    }
    try {
        $pdo->beginTransaction();
        $pdo->query("SELECT next_value FROM igd_sequences WHERE sequence_key = 'admin_guard' FOR UPDATE")->fetchColumn();
        $userQuery = $pdo->prepare('SELECT role, is_active FROM igd_users WHERE id = :id FOR UPDATE');
        $userQuery->execute(['id' => $userId]);
        $targetUser = $userQuery->fetch();
        if (!is_array($targetUser)) {
            throw new DomainException('Akun tidak ditemukan.');
        }
        if ($active === 0 && $targetUser['role'] === 'admin' && (int) $targetUser['is_active'] === 1) {
            $admins = (int) $pdo->query("SELECT COUNT(*) FROM igd_users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
            if ($admins <= 1) {
                throw new DomainException('Akun ini adalah administrator aktif terakhir dan tidak dapat dinonaktifkan.');
            }
        }
        $update = $pdo->prepare('UPDATE igd_users SET is_active = :active, updated_at = :at WHERE id = :id');
        $update->execute(['active' => $active, 'at' => now_wib(), 'id' => $userId]);
        audit_action($pdo, $active === 1 ? 'user.activated' : 'user.deactivated', 'user', $userId);
        $pdo->commit();
        flash('success', $active === 1 ? 'Akun diaktifkan.' : 'Akun dinonaktifkan; sesi berikutnya akan ditolak.');
    } catch (DomainException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('warning', $exception->getMessage());
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SIMRS IGD user status update failed: ' . $exception->getMessage());
        flash('danger', 'Status akun belum berubah. Coba lagi.');
    }
    redirect(url('pengguna'));
}

if ($handler === 'user-update') {
    Auth::requirePermission(Auth::isAdmin(), $pdo, $handler);
    Security::requirePost();
    Security::requireCsrf();
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $role = (string) ($_POST['role'] ?? '');
    if ($userId === false || $userId === null || $userId < 1
        || $fullName === '' || text_length($fullName) > 150
        || !in_array($role, ['admin', 'administrasi', 'perawat', 'dokter', 'kepala_igd', 'petugas_ambulans'], true)) {
        flash('danger', 'Nama atau peran akun tidak valid.');
        redirect(url('pengguna'));
    }
    if ($userId === (int) Auth::user()['id'] && $role !== (string) Auth::user()['role']) {
        flash('warning', 'Anda tidak dapat mengubah peran akun yang sedang digunakan.');
        redirect(url('pengguna'));
    }
    try {
        $pdo->beginTransaction();
        $pdo->query("SELECT next_value FROM igd_sequences WHERE sequence_key = 'admin_guard' FOR UPDATE")->fetchColumn();
        $userQuery = $pdo->prepare('SELECT role, is_active FROM igd_users WHERE id = :id FOR UPDATE');
        $userQuery->execute(['id' => $userId]);
        $targetUser = $userQuery->fetch();
        if (!is_array($targetUser)) {
            throw new DomainException('Akun tidak ditemukan.');
        }
        if ((int) $targetUser['is_active'] === 1 && $targetUser['role'] === 'admin' && $role !== 'admin') {
            $admins = (int) $pdo->query("SELECT COUNT(*) FROM igd_users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
            if ($admins <= 1) {
                throw new DomainException('Administrator aktif terakhir tidak dapat dipindahkan ke peran lain.');
            }
        }
        $update = $pdo->prepare(
            'UPDATE igd_users SET full_name = :name, role = :role, updated_at = :at WHERE id = :id'
        );
        $update->execute(['name' => $fullName, 'role' => $role, 'at' => now_wib(), 'id' => $userId]);
        audit_action($pdo, 'user.updated', 'user', $userId);
        $pdo->commit();
        flash('success', 'Nama dan peran akun diperbarui. Perubahan izin aktif berlaku pada permintaan berikutnya.');
    } catch (DomainException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('warning', $exception->getMessage());
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SIMRS IGD user update failed: ' . $exception->getMessage());
        flash('danger', 'Akun belum diperbarui. Coba lagi.');
    }
    redirect(url('pengguna'));
}

if ($handler === 'user-password') {
    Auth::requirePermission(Auth::isAdmin(), $pdo, $handler);
    Security::requirePost();
    Security::requireCsrf();
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($userId === false || $userId === null || $userId < 1 || strlen($password) < 12 || strlen($password) > 4096) {
        flash('danger', 'Kata sandi baru harus memiliki 12–4096 karakter dan akun harus valid.');
        redirect(url('pengguna'));
    }
    try {
        $pdo->beginTransaction();
        $update = $pdo->prepare('UPDATE igd_users SET password_hash = :hash, updated_at = :at WHERE id = :id');
        $update->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'at' => now_wib(), 'id' => $userId]);
        if ($update->rowCount() < 1) {
            $pdo->rollBack();
            flash('warning', 'Akun tidak ditemukan.');
        } else {
            audit_action($pdo, 'user.password_reset', 'user', $userId);
            $pdo->commit();
            flash('success', 'Kata sandi diubah. Nilai kata sandi tidak dicatat.');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SIMRS IGD password reset failed: ' . $exception->getMessage());
        flash('danger', 'Kata sandi belum diubah. Coba lagi.');
    }
    redirect(url('pengguna'));
}

if ($handler === 'room-management') {
    Auth::requirePermission(Auth::isAdmin(), $pdo, $handler);
    $rooms = $pdo->query(
        'SELECT r.id, r.code, r.name, r.capacity, r.display_order, r.is_active, COUNT(v.id) AS active_count
         FROM igd_rooms r LEFT JOIN igd_visits v ON v.current_room_id = r.id AND v.status = "active"
         GROUP BY r.id, r.code, r.name, r.display_order, r.is_active
         ORDER BY r.display_order, r.id'
    )->fetchAll();
    render('admin/rooms', ['rooms' => $rooms, 'flashes' => take_flashes()]);
    exit;
}

if ($handler === 'room-save') {
    Auth::requirePermission(Auth::isAdmin(), $pdo, $handler);
    Security::requirePost();
    Security::requireCsrf();
    $roomId = filter_var($_POST['room_id'] ?? null, FILTER_VALIDATE_INT);
    $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
    $name = trim((string) ($_POST['name'] ?? ''));
    $capacityInput = trim((string) ($_POST['capacity'] ?? ''));
    $capacity = $capacityInput === '' ? null : filter_var($capacityInput, FILTER_VALIDATE_INT);
    $order = filter_var($_POST['display_order'] ?? null, FILTER_VALIDATE_INT);
    if ($roomId === false || $roomId === null || $roomId < 0
        || !preg_match('/^[A-Z0-9-]{1,32}$/', $code)
        || $name === '' || text_length($name) > 100
        || ($capacityInput !== '' && ($capacity === false || $capacity === null || $capacity < 1 || $capacity > 65535))
        || $order === false || $order === null || $order < 1 || $order > 999) {
        flash('danger', 'Kode, nama, atau urutan ruangan tidak valid.');
        redirect(url('master-ruangan'));
    }
    try {
        $pdo->beginTransaction();
        if ($roomId === 0) {
            $statement = $pdo->prepare(
                'INSERT INTO igd_rooms (code, name, capacity, display_order, is_active, created_at, updated_at)
                 VALUES (:code, :name, :capacity, :ordering, 1, :created, :updated)'
            );
            $statement->execute([
                'code' => $code, 'name' => $name, 'capacity' => $capacity, 'ordering' => $order,
                'created' => now_wib(), 'updated' => now_wib(),
            ]);
            $roomId = (int) $pdo->lastInsertId();
            audit_action($pdo, 'room.created', 'room', $roomId);
            $pdo->commit();
            flash('success', 'Ruangan baru ditambahkan.');
        } else {
            $statement = $pdo->prepare(
                'UPDATE igd_rooms SET code = :code, name = :name, capacity = :capacity,
                     display_order = :ordering, updated_at = :at
                 WHERE id = :id'
            );
            $statement->execute([
                'code' => $code, 'name' => $name, 'capacity' => $capacity, 'ordering' => $order,
                'at' => now_wib(), 'id' => $roomId,
            ]);
            if ($statement->rowCount() > 0) {
                audit_action($pdo, 'room.updated', 'room', $roomId);
            }
            $pdo->commit();
            flash('success', 'Data ruangan diperbarui. Riwayat kunjungan tetap tersimpan.');
        }
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception->getCode() === '23000') {
            flash('warning', 'Kode ruangan sudah digunakan.');
        } else {
            error_log('SIMRS IGD room save failed: ' . $exception->getMessage());
            flash('danger', 'Ruangan belum tersimpan. Coba lagi.');
        }
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SIMRS IGD room save failed: ' . $exception->getMessage());
        flash('danger', 'Ruangan belum tersimpan. Coba lagi.');
    }
    redirect(url('master-ruangan'));
}

if ($handler === 'room-status') {
    Auth::requirePermission(Auth::isAdmin(), $pdo, $handler);
    Security::requirePost();
    Security::requireCsrf();
    $roomId = filter_var($_POST['room_id'] ?? null, FILTER_VALIDATE_INT);
    $active = filter_var($_POST['is_active'] ?? null, FILTER_VALIDATE_INT);
    if ($roomId === false || $roomId === null || $roomId < 1 || !in_array($active, [0, 1], true)) {
        flash('danger', 'Perubahan status ruangan tidak valid.');
        redirect(url('master-ruangan'));
    }
    try {
        $pdo->beginTransaction();
        $roomLock = $pdo->prepare('SELECT id FROM igd_rooms WHERE id = :id FOR UPDATE');
        $roomLock->execute(['id' => $roomId]);
        if ($roomLock->fetchColumn() === false) {
            throw new DomainException('Ruangan tidak ditemukan.');
        }
        if ($active === 0) {
            $useCount = $pdo->prepare('SELECT COUNT(*) FROM igd_visits WHERE current_room_id = :room AND status = "active"');
            $useCount->execute(['room' => $roomId]);
            if ((int) $useCount->fetchColumn() > 0) {
                throw new DomainException('Ruangan yang masih ditempati pasien aktif tidak dapat dinonaktifkan.');
            }
        }
        $update = $pdo->prepare('UPDATE igd_rooms SET is_active = :active, updated_at = :at WHERE id = :id');
        $update->execute(['active' => $active, 'at' => now_wib(), 'id' => $roomId]);
        if ($update->rowCount() > 0) {
            audit_action($pdo, $active === 1 ? 'room.activated' : 'room.deactivated', 'room', $roomId);
        }
        $pdo->commit();
        flash('success', $active === 1 ? 'Ruangan diaktifkan.' : 'Ruangan dinonaktifkan tanpa menghapus histori.');
    } catch (DomainException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('warning', $exception->getMessage());
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('SIMRS IGD room status update failed: ' . $exception->getMessage());
        flash('danger', 'Status ruangan belum berubah. Coba lagi.');
    }
    redirect(url('master-ruangan'));
}

function valid_date(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

function now_wib(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
}

function find_visit(PDO $pdo, int $visitId): ?array
{
    $statement = $pdo->prepare(
        'SELECT v.*, p.medical_record_number, p.full_name, p.date_of_birth, p.sex, p.address,
                r0.name AS initial_room_name, r1.name AS current_room_name,
                creator.full_name AS creator_name, updater.full_name AS updater_name,
                responsible.full_name AS responsible_doctor_name, destination.name AS destination_room_name
         FROM igd_visits v
         JOIN igd_patients p ON p.id = v.patient_id
         JOIN igd_rooms r0 ON r0.id = v.initial_room_id
         JOIN igd_rooms r1 ON r1.id = v.current_room_id
         LEFT JOIN igd_users creator ON creator.id = v.created_by
         LEFT JOIN igd_users updater ON updater.id = v.updated_by
         LEFT JOIN igd_users responsible ON responsible.id = v.responsible_doctor_id
         LEFT JOIN igd_rooms destination ON destination.id = v.destination_room_id
         WHERE v.id = :id LIMIT 1'
    );
    $statement->execute(['id' => $visitId]);
    $visit = $statement->fetch();
    return is_array($visit) ? $visit : null;
}

function lock_visit(PDO $pdo, int $visitId): ?array
{
    $statement = $pdo->prepare(
        'SELECT id, visit_number, patient_id, admitted_at, status, current_room_id, version
         FROM igd_visits WHERE id = :id FOR UPDATE'
    );
    $statement->execute(['id' => $visitId]);
    $visit = $statement->fetch();
    return is_array($visit) ? $visit : null;
}

function update_visit_version(PDO $pdo, int $visitId, int $expectedVersion): void
{
    $update = $pdo->prepare(
        'UPDATE igd_visits SET updated_by = :user, updated_at = :at, version = version + 1
         WHERE id = :visit AND version = :version AND status = "active"'
    );
    $update->execute([
        'user' => (int) Auth::user()['id'],
        'at' => now_wib(),
        'visit' => $visitId,
        'version' => $expectedVersion,
    ]);
    if ($update->rowCount() !== 1) {
        throw new DomainException('Data berubah sejak halaman dibuka. Muat ulang sebelum menyimpan.');
    }
}

function audit_action(PDO $pdo, string $action, string $objectType, int $objectId): void
{
    $statement = $pdo->prepare(
        'INSERT INTO igd_audit_logs (user_id, action, object_type, object_id, occurred_at)
         VALUES (:user, :action, :type, :object, :at)'
    );
    $statement->execute([
        'user' => (int) Auth::user()['id'],
        'action' => $action,
        'type' => $objectType,
        'object' => $objectId,
        'at' => now_wib(),
    ]);
}

function csv_safe_cell(string $value): string
{
    if (preg_match('/^[\s]*[=+\-@]/u', $value) === 1) {
        return "'" . $value;
    }
    return $value;
}
