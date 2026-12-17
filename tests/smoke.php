<?php
declare(strict_types=1);

define('IGD_BOOTSTRAPPED', true);
require __DIR__ . '/../web/app/core/helpers.php';
require_once __DIR__ . '/../web/app/core/Auth.php';
require_once __DIR__ . '/../web/app/services/ReportService.php';
require_once __DIR__ . '/../web/app/services/XlsxExport.php';
require_once __DIR__ . '/../web/app/controllers/stage3.php';

$checks = [
    'HTML output is escaped' => e('<script>') === '&lt;script&gt;',
    'route URL encodes query values' => url('ruangan', ['q' => 'Pasien A']) === 'index.php?page=ruangan&q=Pasien+A',
    'HTTPS detection uses server TLS state and ignores untrusted forwarding headers' =>
        request_is_https(['HTTPS' => 'on'])
        && request_is_https(['SERVER_PORT' => '443'])
        && !request_is_https(['HTTPS' => 'off', 'SERVER_PORT' => '80', 'HTTP_X_FORWARDED_PROTO' => 'https']),
    'WIB datetime display is stable' => format_datetime('2026-11-25 19:47:00') === '25 November 2026, 19.47 WIB',
    'age is calculated on visit date' => age_on('2000-12-18', '2026-12-17 09:00:00') === 25,
    'missing datetime has a safe placeholder' => format_datetime(null) === '—',
    'stage 3 datetime input is parsed as WIB' => stage3_datetime_input('2026-12-17T18:21') === '2026-12-17 18:21:00',
    'invalid stage 3 datetime is rejected' => stage3_datetime_input('2026-02-31T12:00') === null,
    'ambulance workflow only permits sequential transitions' => stage3_ambulance_transition_allowed('permintaan', 'dikonfirmasi')
        && stage3_ambulance_transition_allowed('berangkat', 'tiba_di_lokasi')
        && stage3_ambulance_transition_allowed('tiba_di_lokasi', 'selesai')
        && stage3_ambulance_transition_allowed('dikonfirmasi', 'dibatalkan')
        && !stage3_ambulance_transition_allowed('berangkat', 'selesai')
        && !stage3_ambulance_transition_allowed('selesai', 'dikonfirmasi'),
    'public queue payload strips patient fields' => array_keys(stage3_public_call([
        'event_id' => '8', 'ticket_number' => '12', 'counter_number' => '2',
        'occurred_at' => '2026-12-17 18:00:00', 'patient_name' => 'Fiktif', 'medical_record_number' => 'SECRET',
    ])) === ['event_id', 'ticket', 'counter', 'occurred_at'],
    'report period uses WIB calendar boundaries' => (static function (): bool {
        $period = ReportService::resolvePeriod('6', '', '', new DateTimeImmutable('2026-12-17', new DateTimeZone('Asia/Jakarta')));
        return $period['from'] === '2026-07-01' && $period['to'] === '2026-12-17'
            && $period['end_exclusive'] === '2026-12-18 00:00:00'
            && $period['previous_end'] === $period['start'];
    })(),
    'custom report period rejects impossible dates' => ReportService::resolvePeriod(
        'custom', '2026-02-31', '2026-03-01', new DateTimeImmutable('2026-12-17', new DateTimeZone('Asia/Jakarta'))
    )['warning'] !== null,
    'morning report defaults to yesterday and today' => (static function (): bool {
        $range = ReportService::morningPeriod('', '', new DateTimeImmutable('2026-12-17', new DateTimeZone('Asia/Jakarta')));
        return $range['from'] === '2026-12-16' && $range['to'] === '2026-12-17'
            && $range['end_exclusive'] === '2026-12-18 00:00:00' && $range['warning'] === null;
    })(),
    'room percentage handles denominator and zero data' => ReportService::percentage(3, 4) === 75.0
        && ReportService::percentage(0, 0) === null,
    'period comparison handles zero and nonzero baselines' => ReportService::comparison(3, 2) === 50.0
        && ReportService::comparison(4, 0) === null,
    'disposition denominator excludes other outcomes' => ReportService::dispositionSummary(4, 1, 1)
        === ['eligible' => 2, 'excluded' => 2],
    'spreadsheet text is safe from CSV formulas' => ReportService::exportText('=1+1') === "'=1+1"
        && ReportService::exportText('Nama Demo') === 'Nama Demo',
    'minimal XLSX package has a ZIP signature' => (static function (): bool {
        $xlsx = XlsxExport::bytes([['Kolom'], ['Data demo']]);
        return str_starts_with($xlsx, "PK\x03\x04") && substr($xlsx, -22, 4) === "PK\x05\x06";
    })(),
    'report roles exclude ambulance operators' => (static function (): bool {
        $reportRoles = ['admin', 'kepala_igd', 'dokter', 'perawat', 'administrasi'];
        foreach ($reportRoles as $role) {
            $_SESSION['user'] = ['id' => 1, 'role' => $role];
            if (!Auth::canViewReports()) return false;
        }
        $_SESSION['user'] = ['id' => 2, 'role' => 'petugas_ambulans'];
        return !Auth::canViewReports() && !Auth::canViewClinicalReportDetails();
    })(),
    'administration report role hides clinical fields' => (static function (): bool {
        $_SESSION['user'] = ['id' => 3, 'role' => 'administrasi'];
        return Auth::canViewReports() && !Auth::canViewClinicalReportDetails();
    })(),
    'role capabilities match the configured demo access matrix' => (static function (): bool {
        $expected = [
            'admin' => [true, true, true, true, true, true, true],
            'dokter' => [true, true, true, true, false, false, false],
            'perawat' => [true, true, true, true, false, false, false],
            'administrasi' => [true, false, true, false, true, true, false],
            'petugas_ambulans' => [false, false, false, false, true, true, false],
            'kepala_igd' => [true, true, true, false, false, false, false],
        ];
        foreach ($expected as $role => $capabilities) {
            $_SESSION['user'] = ['id' => 1, 'role' => $role];
            $actual = [
                Auth::canViewReports(),
                Auth::canViewClinicalReportDetails(),
                Auth::canViewRooms(),
                Auth::canTriage(),
                Auth::canManageAmbulance(),
                Auth::canOperateQueue(),
                Auth::isAdmin(),
            ];
            if ($actual !== $capabilities) return false;
        }
        return true;
    })(),
    'ambulance staff login lands on an authorized page' => (static function (): bool {
        $_SESSION['user'] = ['id' => 4, 'role' => 'petugas_ambulans'];
        $valid = Auth::homePage() === 'ambulans';
        $_SESSION['user'] = ['id' => 5, 'role' => 'dokter'];
        return $valid && Auth::homePage() === 'ruangan';
    })(),
];

$failed = [];
foreach ($checks as $name => $passed) {
    fwrite(STDOUT, ($passed ? 'PASS' : 'FAIL') . ' ' . $name . PHP_EOL);
    if (!$passed) {
        $failed[] = $name;
    }
}

fwrite(STDOUT, sprintf("%d/%d checks passed.\n", count($checks) - count($failed), count($checks)));
exit($failed === [] ? 0 : 1);
