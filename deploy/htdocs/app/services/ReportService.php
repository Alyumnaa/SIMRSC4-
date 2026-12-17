<?php
declare(strict_types=1);

if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

final class ReportService
{
    private const TZ = 'Asia/Jakarta';
    private const MONTH_NAMES = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public static function resolvePeriod(
        mixed $period,
        mixed $from,
        mixed $to,
        ?DateTimeImmutable $today = null
    ): array {
        $zone = new DateTimeZone(self::TZ);
        $today = ($today ?? new DateTimeImmutable('today', $zone))->setTimezone($zone)->setTime(0, 0);
        $period = is_string($period) ? $period : '6';
        $from = is_string($from) ? trim($from) : '';
        $to = is_string($to) ? trim($to) : '';
        $warning = null;

        if ($period === 'custom') {
            $fromDate = self::parseDate($from);
            $toDate = self::parseDate($to);
            if ($fromDate === null || $toDate === null || $fromDate > $toDate) {
                $warning = 'Rentang khusus tidak valid; periode enam bulan digunakan.';
                $period = '6';
            } else {
                return self::makePeriod('custom', $fromDate, $toDate, $warning);
            }
        }

        if (!in_array($period, ['1', '3', '6', '12'], true)) {
            $period = '6';
        }
        $months = (int) $period;
        $start = $today->modify('first day of this month')->modify('-' . ($months - 1) . ' months');
        return self::makePeriod($period, $start, $today, $warning);
    }

    private static function makePeriod(
        string $period,
        DateTimeImmutable $from,
        DateTimeImmutable $to,
        ?string $warning
    ): array {
        $exclusive = $to->modify('+1 day');
        $days = (int) $from->diff($exclusive)->format('%a');
        $previousFrom = $from->modify('-' . $days . ' days');
        return [
            'period' => $period,
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'start' => $from->format('Y-m-d 00:00:00'),
            'end_exclusive' => $exclusive->format('Y-m-d 00:00:00'),
            'previous_start' => $previousFrom->format('Y-m-d 00:00:00'),
            'previous_end' => $from->format('Y-m-d 00:00:00'),
            'days' => $days,
            'warning' => $warning,
        ];
    }

    private static function parseDate(string $value): ?DateTimeImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone(self::TZ));
        $errors = DateTimeImmutable::getLastErrors();
        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value ? $date : null;
    }

    public static function statistics(PDO $pdo, array $period): array
    {
        $totalsQuery = $pdo->prepare(
            'SELECT COUNT(*) AS total,
                    COALESCE(SUM(v.status = "active"), 0) AS active_count,
                    COALESCE(SUM(v.status = "completed"), 0) AS completed_count
             FROM igd_visits v
             WHERE v.admitted_at >= :start_at AND v.admitted_at < :end_at'
        );
        $totalsQuery->execute(['start_at' => $period['start'], 'end_at' => $period['end_exclusive']]);
        $totals = $totalsQuery->fetch() ?: ['total' => 0, 'active_count' => 0, 'completed_count' => 0];

        $previousQuery = $pdo->prepare(
            'SELECT COUNT(*) FROM igd_visits
             WHERE admitted_at >= :previous_start AND admitted_at < :previous_end'
        );
        $previousQuery->execute([
            'previous_start' => $period['previous_start'],
            'previous_end' => $period['previous_end'],
        ]);
        $previousTotal = (int) $previousQuery->fetchColumn();

        $dailyQuery = $pdo->prepare(
            'SELECT DATE(v.admitted_at) AS bucket_date, COUNT(*) AS visit_count
             FROM igd_visits v
             WHERE v.admitted_at >= :start_at AND v.admitted_at < :end_at
             GROUP BY DATE(v.admitted_at) ORDER BY bucket_date'
        );
        $dailyQuery->execute(['start_at' => $period['start'], 'end_at' => $period['end_exclusive']]);
        $dailyMap = [];
        foreach ($dailyQuery->fetchAll() as $row) {
            $dailyMap[$row['bucket_date']] = (int) $row['visit_count'];
        }
        $dailyLabels = [];
        $dailyValues = [];
        $day = new DateTimeImmutable($period['from'], new DateTimeZone(self::TZ));
        $lastDay = new DateTimeImmutable($period['to'], new DateTimeZone(self::TZ));
        while ($day <= $lastDay) {
            $key = $day->format('Y-m-d');
            $dailyLabels[] = $key;
            $dailyValues[] = $dailyMap[$key] ?? 0;
            $day = $day->modify('+1 day');
        }

        $months = self::monthBuckets($period['from'], $period['to']);
        $monthLabels = array_map(static fn(string $month): string => self::monthLabel($month), $months);
        $monthQuery = $pdo->prepare(
            'SELECT DATE_FORMAT(v.admitted_at, "%Y-%m") AS bucket_month, COUNT(*) AS visit_count
             FROM igd_visits v
             WHERE v.admitted_at >= :start_at AND v.admitted_at < :end_at
             GROUP BY DATE_FORMAT(v.admitted_at, "%Y-%m") ORDER BY bucket_month'
        );
        $monthQuery->execute(['start_at' => $period['start'], 'end_at' => $period['end_exclusive']]);
        $monthMap = [];
        foreach ($monthQuery->fetchAll() as $row) {
            $monthMap[$row['bucket_month']] = (int) $row['visit_count'];
        }
        $monthValues = array_map(static fn(string $month): int => $monthMap[$month] ?? 0, $months);

        $roomQuery = $pdo->prepare(
            'SELECT DATE_FORMAT(v.admitted_at, "%Y-%m") AS bucket_month,
                    v.initial_room_id, r.name AS room_name, COUNT(*) AS visit_count
             FROM igd_visits v
             JOIN igd_rooms r ON r.id = v.initial_room_id
             WHERE v.admitted_at >= :start_at AND v.admitted_at < :end_at
             GROUP BY DATE_FORMAT(v.admitted_at, "%Y-%m"), v.initial_room_id, r.name
             ORDER BY r.display_order, r.id, bucket_month'
        );
        $roomQuery->execute(['start_at' => $period['start'], 'end_at' => $period['end_exclusive']]);
        $roomCounts = [];
        $roomNames = [];
        foreach ($pdo->query('SELECT name FROM igd_rooms ORDER BY display_order, id')->fetchAll() as $room) {
            $roomNames[(string) $room['name']] = true;
        }
        foreach ($roomQuery->fetchAll() as $row) {
            $roomName = (string) $row['room_name'];
            $roomCounts[$roomName][$row['bucket_month']] = (int) $row['visit_count'];
        }
        $roomSeries = [];
        foreach (array_keys($roomNames) as $roomName) {
            $values = [];
            foreach ($months as $index => $month) {
                $count = $roomCounts[$roomName][$month] ?? 0;
                $denominator = $monthValues[$index];
                $values[] = [
                    'count' => $count,
                    'percentage' => self::percentage($count, $denominator),
                ];
            }
            $roomSeries[$roomName] = $values;
        }

        $newOldQuery = $pdo->prepare(
            'SELECT DATE_FORMAT(v.admitted_at, "%Y-%m") AS bucket_month,
                    CASE WHEN EXISTS (
                        SELECT 1 FROM igd_visits older
                        WHERE older.patient_id = v.patient_id
                          AND (older.admitted_at < v.admitted_at
                               OR (older.admitted_at = v.admitted_at AND older.id < v.id))
                    ) THEN "Lama" ELSE "Baru" END AS visit_type,
                    COUNT(*) AS visit_count
             FROM igd_visits v
             WHERE v.admitted_at >= :start_at AND v.admitted_at < :end_at
             GROUP BY bucket_month, visit_type ORDER BY bucket_month, visit_type'
        );
        $newOldQuery->execute(['start_at' => $period['start'], 'end_at' => $period['end_exclusive']]);
        $newOldMap = [];
        foreach ($newOldQuery->fetchAll() as $row) {
            $newOldMap[$row['visit_type']][$row['bucket_month']] = (int) $row['visit_count'];
        }
        $newOldSeries = [];
        foreach (['Baru', 'Lama'] as $type) {
            $newOldSeries[$type] = array_map(
                static fn(string $month): int => $newOldMap[$type][$month] ?? 0,
                $months
            );
        }

        $dispositionQuery = $pdo->prepare(
            'SELECT DATE_FORMAT(v.admitted_at, "%Y-%m") AS bucket_month,
                    COALESCE(SUM(v.status = "completed" AND v.disposition = "Pulang"), 0) AS discharged,
                    COALESCE(SUM(v.status = "completed" AND v.disposition = "Rawat Inap"), 0) AS admitted
             FROM igd_visits v
             WHERE v.admitted_at >= :start_at AND v.admitted_at < :end_at'
             . ' GROUP BY DATE_FORMAT(v.admitted_at, "%Y-%m") ORDER BY bucket_month'
        );
        $dispositionQuery->execute(['start_at' => $period['start'], 'end_at' => $period['end_exclusive']]);
        $dispositionMap = [];
        $dischargedTotal = 0;
        $admittedTotal = 0;
        foreach ($dispositionQuery->fetchAll() as $row) {
            $dispositionMap[$row['bucket_month']] = [
                'Pulang' => (int) $row['discharged'],
                'Rawat Inap' => (int) $row['admitted'],
            ];
            $dischargedTotal += (int) $row['discharged'];
            $admittedTotal += (int) $row['admitted'];
        }
        $dispositionSummary = self::dispositionSummary((int) $totals['total'], $dischargedTotal, $admittedTotal);
        $dispositionPercentages = ['Pulang' => [], 'Rawat Inap' => []];
        foreach ($months as $month) {
            $monthDischarged = $dispositionMap[$month]['Pulang'] ?? 0;
            $monthAdmitted = $dispositionMap[$month]['Rawat Inap'] ?? 0;
            $monthEligible = $monthDischarged + $monthAdmitted;
            $dispositionPercentages['Pulang'][] = self::percentage($monthDischarged, $monthEligible);
            $dispositionPercentages['Rawat Inap'][] = self::percentage($monthAdmitted, $monthEligible);
        }
        return [
            'period' => $period,
            'totals' => [
                'total' => (int) $totals['total'],
                'active' => (int) $totals['active_count'],
                'completed' => (int) $totals['completed_count'],
                'previous_total' => $previousTotal,
                'change' => self::comparison((int) $totals['total'], $previousTotal),
            ],
            'daily' => ['labels' => $dailyLabels, 'values' => $dailyValues],
            'monthly' => ['labels' => $monthLabels, 'values' => $monthValues, 'keys' => $months],
            'rooms' => ['labels' => $monthLabels, 'series' => $roomSeries, 'counts' => $roomCounts],
            'new_old' => ['labels' => $monthLabels, 'series' => $newOldSeries],
            'disposition' => [
                'labels' => $monthLabels,
                'series' => [
                    'Pulang' => array_map(static fn(string $month): int => $dispositionMap[$month]['Pulang'] ?? 0, $months),
                    'Rawat Inap' => array_map(static fn(string $month): int => $dispositionMap[$month]['Rawat Inap'] ?? 0, $months),
                ],
                'percentages' => $dispositionPercentages,
                'excluded' => $dispositionSummary['excluded'],
                'eligible' => $dispositionSummary['eligible'],
            ],
        ];
    }

    public static function comparison(int $current, int $previous): ?float
    {
        return $previous === 0 ? null : round(($current - $previous) * 100 / $previous, 1);
    }

    public static function percentage(int $count, int $denominator): ?float
    {
        return $denominator > 0 ? $count * 100 / $denominator : null;
    }

    /** @return array{eligible:int,excluded:int} */
    public static function dispositionSummary(int $total, int $discharged, int $admitted): array
    {
        $eligible = max(0, $discharged) + max(0, $admitted);
        return ['eligible' => min(max(0, $total), $eligible), 'excluded' => max(0, $total - $eligible)];
    }

    /** @return list<string> */
    private static function monthBuckets(string $from, string $to): array
    {
        $cursor = (new DateTimeImmutable($from, new DateTimeZone(self::TZ)))->modify('first day of this month');
        $last = new DateTimeImmutable($to, new DateTimeZone(self::TZ));
        $months = [];
        while ($cursor <= $last) {
            $months[] = $cursor->format('Y-m');
            $cursor = $cursor->modify('+1 month');
        }
        return $months;
    }

    private static function monthLabel(string $month): string
    {
        [$year, $monthNumber] = array_map('intval', explode('-', $month));
        return (self::MONTH_NAMES[$monthNumber] ?? $month) . ' ' . $year;
    }

    public static function morningRows(PDO $pdo, array $filters, bool $includeClinical): array
    {
        $where = ['v.admitted_at >= :start_at', 'v.admitted_at < :end_at'];
        $parameters = ['start_at' => $filters['start'], 'end_at' => $filters['end_exclusive']];
        if ($filters['q'] !== '') {
            $where[] = '(p.full_name LIKE :name OR p.medical_record_number LIKE :mrn)';
            $parameters['name'] = '%' . $filters['q'] . '%';
            $parameters['mrn'] = '%' . $filters['q'] . '%';
        }
        if ($filters['room'] !== null) {
            $where[] = 'v.current_room_id = :room_id';
            $parameters['room_id'] = $filters['room'];
        }

        $clinicalFields = $includeClinical
            ? 'latest.primary_diagnosis AS primary_diagnosis,
               latest.additional_diagnosis, latest.actions'
            : 'NULL AS primary_diagnosis, NULL AS additional_diagnosis, NULL AS actions';
        $dispositionField = $includeClinical ? 'v.disposition' : 'NULL AS disposition';
        $clinicalJoin = $includeClinical
            ? 'LEFT JOIN igd_examinations latest ON latest.id = (
                   SELECT x.id FROM igd_examinations x
                   WHERE x.visit_id = v.id ORDER BY x.recorded_at DESC, x.id DESC LIMIT 1
               )'
            : '';
        $petugasField = $includeClinical ? 'staff.full_name AS staff_name' : 'NULL AS staff_name';
        $staffJoin = $includeClinical
            ? 'LEFT JOIN igd_users staff ON staff.id = v.responsible_doctor_id'
            : '';

        $sql = 'SELECT v.id, v.visit_number, p.full_name, p.medical_record_number,
                       p.date_of_birth, v.admitted_at, v.discharged_at, v.status, ' . $dispositionField . ',
                       initial_room.name AS initial_room, current_room.name AS current_room,
                       ' . $clinicalFields . ', ' . $petugasField . '
                FROM igd_visits v
                JOIN igd_patients p ON p.id = v.patient_id
                JOIN igd_rooms initial_room ON initial_room.id = v.initial_room_id
                JOIN igd_rooms current_room ON current_room.id = v.current_room_id
                ' . $clinicalJoin . ' ' . $staffJoin . '
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY v.admitted_at DESC, v.id DESC';
        $query = $pdo->prepare($sql);
        $query->execute($parameters);
        return $query->fetchAll();
    }

    public static function morningPeriod(mixed $from, mixed $to, ?DateTimeImmutable $today = null): array
    {
        $zone = new DateTimeZone(self::TZ);
        $today = ($today ?? new DateTimeImmutable('today', $zone))->setTimezone($zone)->setTime(0, 0);
        $fromDate = is_string($from) ? self::parseDate(trim($from)) : null;
        $toDate = is_string($to) ? self::parseDate(trim($to)) : null;
        $warning = null;
        if ((!is_string($from) || trim($from) === '') && (!is_string($to) || trim($to) === '')) {
            $fromDate = $today->modify('-1 day');
            $toDate = $today;
        } elseif ($fromDate === null || $toDate === null || $fromDate > $toDate) {
            $fromDate = $today->modify('-1 day');
            $toDate = $today;
            $warning = 'Rentang tanggal tidak valid; kemarin hingga hari ini digunakan.';
        }
        return [
            'from' => $fromDate->format('Y-m-d'),
            'to' => $toDate->format('Y-m-d'),
            'start' => $fromDate->format('Y-m-d 00:00:00'),
            'end_exclusive' => $toDate->modify('+1 day')->format('Y-m-d 00:00:00'),
            'warning' => $warning,
        ];
    }

    public static function exportText(string $value): string
    {
        return preg_match('/^[\s]*[=+\-@]/u', $value) === 1 ? "'" . $value : $value;
    }
}
