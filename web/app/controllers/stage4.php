<?php
declare(strict_types=1);

if (!defined('IGD_BOOTSTRAPPED')) {
    exit;
}

require_once __DIR__ . '/../services/ReportService.php';
require_once __DIR__ . '/../services/XlsxExport.php';

function stage4_dispatch(string $handler, PDO $pdo): void
{
    if (!in_array($handler, [
        'statistics', 'statistics-csv', 'statistics-xlsx',
        'morning-report', 'morning-report-csv', 'morning-report-xlsx',
    ], true)) {
        return;
    }

    Auth::requirePermission(Auth::canViewReports(), $pdo, $handler);
    if (str_starts_with($handler, 'statistics')) {
        stage4_statistics($handler, $pdo);
    }
    stage4_morning_report($handler, $pdo);
}

function stage4_statistics(string $handler, PDO $pdo): never
{
    $period = ReportService::resolvePeriod(
        $_GET['period'] ?? '6',
        $_GET['from'] ?? '',
        $_GET['to'] ?? ''
    );
    if ($period['warning'] !== null) {
        flash('warning', $period['warning']);
    }

    $report = ReportService::statistics($pdo, $period);
    if ($handler === 'statistics-csv' || $handler === 'statistics-xlsx') {
        $rows = stage4_statistics_export_rows($report);
        stage4_send_export($pdo, $rows, 'simrs-statistik-igd', $handler === 'statistics-xlsx', $handler);
    }

    $rooms = $pdo->query('SELECT id, name FROM igd_rooms ORDER BY display_order, id')->fetchAll();
    render('reports/statistics', [
        'report' => $report,
        'period' => $period,
        'rooms' => $rooms,
        'flashes' => take_flashes(),
    ]);
    exit;
}

function stage4_statistics_export_rows(array $report): array
{
    $rows = [['Grafik', 'Periode', 'Kategori', 'Jumlah', 'Persentase (%)']];
    foreach ($report['daily']['labels'] as $index => $date) {
        $rows[] = ['Transaksi Harian', $date, 'Kunjungan', $report['daily']['values'][$index], ''];
    }
    foreach ($report['monthly']['keys'] as $index => $month) {
        $rows[] = ['Transaksi Bulanan', $month, 'Kunjungan', $report['monthly']['values'][$index], ''];
    }
    foreach ($report['rooms']['series'] as $roomName => $values) {
        foreach ($values as $index => $value) {
            $rows[] = [
                'Distribusi Ruangan', $report['monthly']['keys'][$index], $roomName,
                $value['count'], $value['percentage'] ?? '',
            ];
        }
    }
    foreach ($report['new_old']['series'] as $type => $values) {
        foreach ($values as $index => $value) {
            $rows[] = ['Distribusi Lama Baru', $report['monthly']['keys'][$index], $type, $value, ''];
        }
    }
    foreach ($report['disposition']['series'] as $type => $values) {
        foreach ($values as $index => $value) {
            $rows[] = [
                'Distribusi IGD Ranap', $report['monthly']['keys'][$index], $type,
                $value, $report['disposition']['percentages'][$type][$index] ?? '',
            ];
        }
    }
    $rows[] = [
        'Distribusi IGD Ranap', $report['period']['from'] . ' s.d. ' . $report['period']['to'],
        'Dikecualikan', $report['disposition']['excluded'], '',
    ];
    return $rows;
}

function stage4_morning_report(string $handler, PDO $pdo): never
{
    $range = ReportService::morningPeriod($_GET['from'] ?? '', $_GET['to'] ?? '');
    if ($range['warning'] !== null) {
        flash('warning', $range['warning']);
    }
    $keyword = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    if (text_length($keyword) > 100) {
        if (function_exists('mb_substr')) {
            $keyword = mb_substr($keyword, 0, 100, 'UTF-8');
        } else {
            $characters = preg_split('//u', $keyword, -1, PREG_SPLIT_NO_EMPTY);
            $keyword = implode('', array_slice(is_array($characters) ? $characters : [], 0, 100));
        }
    }
    $roomValue = filter_var($_GET['room'] ?? '', FILTER_VALIDATE_INT);
    $roomId = $roomValue !== false && $roomValue !== null && $roomValue > 0 ? $roomValue : null;

    $filters = $range + ['q' => $keyword, 'room' => $roomId];
    $includeClinical = Auth::canViewClinicalReportDetails();
    $rows = ReportService::morningRows($pdo, $filters, $includeClinical);
    if ($handler === 'morning-report-csv' || $handler === 'morning-report-xlsx') {
        stage4_send_export(
            $pdo,
            stage4_morning_export_rows($rows, $includeClinical),
            'simrs-morning-report',
            $handler === 'morning-report-xlsx',
            $handler
        );
    }

    $rooms = $pdo->query('SELECT id, name FROM igd_rooms ORDER BY display_order, id')->fetchAll();
    render('reports/morning-report', [
        'rows' => $rows,
        'filters' => $filters,
        'rooms' => $rooms,
        'includeClinical' => $includeClinical,
        'flashes' => take_flashes(),
    ]);
    exit;
}

function stage4_morning_export_rows(array $rows, bool $includeClinical): array
{
    $result = [[
        'Nomor', 'Nama', 'Nomor RM', 'Usia saat datang', 'Tanggal dan jam masuk IGD',
        'Lokasi awal', 'Lokasi akhir', 'Diagnosis utama', 'Diagnosis tambahan', 'Tindakan',
        'Status', 'Disposisi', 'Waktu keluar', 'Petugas',
    ]];
    foreach ($rows as $index => $row) {
        $result[] = [
            $index + 1,
            (string) $row['full_name'],
            (string) $row['medical_record_number'],
            age_on($row['date_of_birth'], $row['admitted_at']) ?? '',
            (string) $row['admitted_at'] . ' WIB',
            (string) $row['initial_room'],
            (string) $row['current_room'],
            $includeClinical ? (string) ($row['primary_diagnosis'] ?? '') : '',
            $includeClinical ? (string) ($row['additional_diagnosis'] ?? '') : '',
            $includeClinical ? (string) ($row['actions'] ?? '') : '',
            $row['status'] === 'active' ? 'Aktif' : 'Selesai',
            $includeClinical ? (string) ($row['disposition'] ?? '') : '',
            (string) ($row['discharged_at'] ?? ''),
            $includeClinical ? (string) ($row['staff_name'] ?? '') : '',
        ];
    }
    return $result;
}

function stage4_send_export(PDO $pdo, array $rows, string $basename, bool $xlsx, string $handler): never
{
    audit_action($pdo, 'report.export.' . $handler, 'report', 0);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    if ($xlsx) {
        try {
            $content = XlsxExport::bytes($rows);
        } catch (Throwable $exception) {
            error_log('SIMRS XLSX export failed: ' . $exception->getMessage());
            http_response_code(503);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Ekspor Excel belum dapat dibuat pada server ini.';
            exit;
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $basename . '.xlsx"');
        header('Content-Length: ' . strlen($content));
        echo $content;
        exit;
    }

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $basename . '.csv"');
    $output = fopen('php://output', 'wb');
    if ($output === false) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Ekspor CSV belum dapat dibuat pada server ini.';
        exit;
    }
    fwrite($output, "\xEF\xBB\xBF");
    foreach ($rows as $row) {
        $safe = array_map(static function (mixed $value): mixed {
            return is_string($value) ? ReportService::exportText($value) : $value;
        }, $row);
        fputcsv($output, $safe, ',', '"', '');
    }
    fclose($output);
    exit;
}
