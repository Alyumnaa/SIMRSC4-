<?php
declare(strict_types=1);

if (!defined('IGD_BOOTSTRAPPED')) {
    exit;
}

function stage3_public_dispatch(string $handler, PDO $pdo): void
{
    if ($handler === 'queue-json') {
        stage3_queue_json($pdo);
    }
    if ($handler === 'queue-tv' || $handler === 'queue-tv-new') {
        $queueError = false;
        try {
            $data = stage3_public_queue_data($pdo);
        } catch (Throwable $exception) {
            error_log('SIMRS public queue screen failed: ' . $exception->getMessage());
            $data = ['current' => null, 'recent' => []];
            $queueError = true;
        }
        render('queue/tv', [
            'newScreen' => $handler === 'queue-tv-new',
            'current' => $data['current'],
            'recent' => $data['recent'],
            'queueError' => $queueError,
        ]);
        exit;
    }
}

function stage3_dispatch(string $handler, PDO $pdo): void
{
    if (str_starts_with($handler, 'ambulance-') || $handler === 'drm-form' || $handler === 'drm-save' || $handler === 'drm-link') {
        Auth::requirePermission(Auth::canManageAmbulance(), $pdo, $handler);
        stage3_ambulance($handler, $pdo);
        exit;
    }
    if (str_starts_with($handler, 'queue-')) {
        Auth::requirePermission(Auth::canOperateQueue(), $pdo, $handler);
        stage3_queue($handler, $pdo);
        exit;
    }
}

function stage3_now(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
}

function stage3_csrf_post(): void
{
    Security::requirePost();
    Security::requireCsrf();
}

function stage3_user_id(): int
{
    return (int) (Auth::user()['id'] ?? 0);
}

function stage3_datetime_input(string $value): ?string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new DateTimeZone('Asia/Jakarta'));
    return $date !== false && $date->format('Y-m-d\TH:i') === $value ? $date->format('Y-m-d H:i:s') : null;
}

function stage3_visit_is_active(PDO $pdo, ?int $visitId): bool
{
    if ($visitId === null) return true;
    $query = $pdo->prepare('SELECT id FROM igd_visits WHERE id = :id AND status = "active" LIMIT 1');
    $query->execute(['id' => $visitId]);
    return $query->fetchColumn() !== false;
}

function stage3_master_allowed(PDO $pdo, string $table, ?int $id, ?int $currentId): bool
{
    if ($id === null) return true;
    if (!in_array($table, ['igd_ambulance_units', 'igd_ambulance_drivers'], true)) return false;
    $query = $pdo->prepare('SELECT is_active FROM ' . $table . ' WHERE id = :id FOR UPDATE');
    $query->execute(['id' => $id]);
    $active = $query->fetchColumn();
    return $active !== false && ((int)$active === 1 || $id === $currentId);
}

function stage3_lock_active_visit(PDO $pdo, ?int $visitId): void
{
    if ($visitId === null) return;
    $query = $pdo->prepare('SELECT id FROM igd_visits WHERE id = :id AND status = "active" FOR UPDATE');
    $query->execute(['id' => $visitId]);
    if ($query->fetchColumn() === false) throw new DomainException('Kunjungan aktif yang dipilih tidak ditemukan.');
}

function stage3_ambulance_transition_allowed(string $current, string $next): bool
{
    $transitions = [
        'permintaan' => ['dikonfirmasi', 'dibatalkan'],
        'dikonfirmasi' => ['berangkat', 'dibatalkan'],
        'berangkat' => ['tiba_di_lokasi'],
        'tiba_di_lokasi' => ['selesai'],
    ];
    return in_array($next, $transitions[$current] ?? [], true);
}

function stage3_ambulance(string $handler, PDO $pdo): void
{
    if ($handler === 'ambulance-list') {
        $today = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $from = is_string($_GET['from'] ?? null) ? trim($_GET['from']) : $today->modify('first day of this month')->format('Y-m-d');
        $to = is_string($_GET['to'] ?? null) ? trim($_GET['to']) : $today->format('Y-m-d');
        if (!valid_date($from) || !valid_date($to) || $from > $to) {
            $from = $today->modify('first day of this month')->format('Y-m-d');
            $to = $today->format('Y-m-d');
            flash('warning', 'Rentang tanggal tidak valid; filter bulan berjalan digunakan.');
        }
        $query = $pdo->prepare(
            'SELECT l.*, u.name AS unit_name, d.full_name AS driver_name, staff.full_name AS staff_name
             FROM igd_ambulance_logs l
             LEFT JOIN igd_ambulance_units u ON u.id = l.unit_id
             LEFT JOIN igd_ambulance_drivers d ON d.id = l.driver_id
             LEFT JOIN igd_users staff ON staff.id = l.staff_user_id
             WHERE l.phone_at >= :from_date AND l.phone_at < :to_date
             ORDER BY l.phone_at DESC, l.id DESC'
        );
        $end = (new DateTimeImmutable($to, new DateTimeZone('Asia/Jakarta')))->modify('+1 day')->format('Y-m-d 00:00:00');
        $query->execute(['from_date' => $from . ' 00:00:00', 'to_date' => $end]);
        render('ambulance/index', ['logs' => $query->fetchAll(), 'from' => $from, 'to' => $to, 'flashes' => take_flashes()]);
        return;
    }

    if ($handler === 'ambulance-form') {
        $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
        $log = null;
        if ($id !== false && $id > 0) {
            $statement = $pdo->prepare('SELECT * FROM igd_ambulance_logs WHERE id = :id');
            $statement->execute(['id' => $id]);
            $log = $statement->fetch();
            if (!is_array($log) || $log['status'] !== 'permintaan') {
                http_response_code(404);
                render('errors/404');
                return;
            }
        }
        stage3_render_ambulance_form($pdo, $log);
        return;
    }

    if ($handler === 'ambulance-save' || $handler === 'ambulance-update') {
        stage3_csrf_post();
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        $phoneAt = stage3_datetime_input((string) ($_POST['phone_at'] ?? ''));
        $requester = trim((string) ($_POST['requester_name'] ?? ''));
        $pickup = trim((string) ($_POST['pickup_location'] ?? ''));
        $destination = trim((string) ($_POST['destination'] ?? ''));
        $purpose = trim((string) ($_POST['purpose'] ?? ''));
        $unitInput = trim((string) ($_POST['unit_id'] ?? ''));
        $driverInput = trim((string) ($_POST['driver_id'] ?? ''));
        $unitId = $unitInput === '' ? null : filter_var($unitInput, FILTER_VALIDATE_INT);
        $driverId = $driverInput === '' ? null : filter_var($driverInput, FILTER_VALIDATE_INT);
        $visitInput = trim((string) ($_POST['visit_id'] ?? ''));
        $visitId = $visitInput === '' ? null : filter_var($visitInput, FILTER_VALIDATE_INT);
        $invalid = $phoneAt === null || $phoneAt > stage3_now()
            || $requester === '' || text_length($requester) > 150
            || $pickup === '' || text_length($pickup) > 255
            || $destination === '' || text_length($destination) > 255
            || $purpose === '' || text_length($purpose) > 1000
            || ($unitInput !== '' && ($unitId === false || $unitId < 1))
            || ($driverInput !== '' && ($driverId === false || $driverId < 1))
            || ($visitId !== null && ($visitId === false || $visitId < 1));
        if ($invalid || $id === false || $id === null || $id < 0
            || ($handler === 'ambulance-save' && $id !== 0)
            || ($handler === 'ambulance-update' && $id < 1)) {
            flash('danger', 'Isian ambulans tidak valid. Pastikan waktu telepon tidak di masa depan.');
            redirect(url($id > 0 ? 'ambulans-edit' : 'ambulans-tambah', $id > 0 ? ['id' => $id] : []));
        }
        if (!stage3_visit_is_active($pdo, $visitId === null ? null : (int)$visitId)) {
            flash('danger', 'Kunjungan aktif yang dipilih tidak ditemukan.');
            redirect(url($id > 0 ? 'ambulans-edit' : 'ambulans-tambah', $id > 0 ? ['id' => $id] : []));
        }
        try {
            if ($id === 0) {
                $pdo->beginTransaction();
                stage3_lock_active_visit($pdo, $visitId === null ? null : (int)$visitId);
                if (!stage3_master_allowed($pdo, 'igd_ambulance_units', $unitId === null ? null : (int)$unitId, null)
                    || !stage3_master_allowed($pdo, 'igd_ambulance_drivers', $driverId === null ? null : (int)$driverId, null)) {
                    throw new DomainException('Pilih unit dan pengemudi yang masih aktif.');
                }
                $insert = $pdo->prepare(
                    'INSERT INTO igd_ambulance_logs
                     (phone_at, requester_name, pickup_location, destination, purpose, unit_id, driver_id, staff_user_id, visit_id, created_at, updated_at)
                     VALUES (:phone, :requester, :pickup, :destination, :purpose, :unit, :driver, :staff, :visit, :created, :updated)'
                );
                $insert->execute([
                    'phone' => $phoneAt, 'requester' => $requester, 'pickup' => $pickup, 'destination' => $destination,
                    'purpose' => $purpose, 'unit' => $unitId ?: null, 'driver' => $driverId ?: null,
                    'staff' => stage3_user_id(), 'visit' => $visitId, 'created' => stage3_now(), 'updated' => stage3_now(),
                ]);
                $id = (int) $pdo->lastInsertId();
                $history = $pdo->prepare('INSERT INTO igd_ambulance_status_history (log_id, status, changed_by, changed_at) VALUES (:id, "permintaan", :user, :at)');
                $history->execute(['id' => $id, 'user' => stage3_user_id(), 'at' => stage3_now()]);
                audit_action($pdo, 'ambulance.created', 'ambulance_log', $id);
                $pdo->commit();
                flash('success', 'Permintaan ambulans tersimpan.');
            } else {
                $pdo->beginTransaction();
                $lock = $pdo->prepare('SELECT status, unit_id, driver_id FROM igd_ambulance_logs WHERE id = :id FOR UPDATE');
                $lock->execute(['id' => $id]);
                $current = $lock->fetch();
                if (!is_array($current) || $current['status'] !== 'permintaan') {
                    throw new DomainException('Data hanya dapat diedit sebelum dikonfirmasi.');
                }
                stage3_lock_active_visit($pdo, $visitId === null ? null : (int)$visitId);
                if (!stage3_master_allowed($pdo, 'igd_ambulance_units', $unitId === null ? null : (int)$unitId, $current['unit_id'] === null ? null : (int)$current['unit_id'])
                    || !stage3_master_allowed($pdo, 'igd_ambulance_drivers', $driverId === null ? null : (int)$driverId, $current['driver_id'] === null ? null : (int)$current['driver_id'])) {
                    throw new DomainException('Pilih unit dan pengemudi yang masih aktif.');
                }
                $update = $pdo->prepare(
                    'UPDATE igd_ambulance_logs SET phone_at = :phone, requester_name = :requester, pickup_location = :pickup,
                     destination = :destination, purpose = :purpose, unit_id = :unit, driver_id = :driver, visit_id = :visit, updated_at = :at
                     WHERE id = :id'
                );
                $update->execute([
                    'phone' => $phoneAt, 'requester' => $requester, 'pickup' => $pickup, 'destination' => $destination,
                    'purpose' => $purpose, 'unit' => $unitId ?: null, 'driver' => $driverId ?: null, 'visit' => $visitId,
                    'at' => stage3_now(), 'id' => $id,
                ]);
                audit_action($pdo, 'ambulance.updated', 'ambulance_log', $id);
                $pdo->commit();
                flash('success', 'Log ambulans diperbarui.');
            }
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('warning', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('SIMRS ambulance save failed: ' . $exception->getMessage());
            flash('danger', 'Data ambulans belum tersimpan.');
        }
        redirect(url('ambulans-detail', ['id' => $id ?: 0]));
    }

    if ($handler === 'ambulance-detail') {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 1) {
            http_response_code(404); render('errors/404'); return;
        }
        $query = $pdo->prepare(
            'SELECT l.*, u.name AS unit_name, d.full_name AS driver_name, v.visit_number, staff.full_name AS staff_name
             FROM igd_ambulance_logs l LEFT JOIN igd_ambulance_units u ON u.id = l.unit_id
             LEFT JOIN igd_ambulance_drivers d ON d.id = l.driver_id
             LEFT JOIN igd_users staff ON staff.id = l.staff_user_id
             LEFT JOIN igd_visits v ON v.id = l.visit_id WHERE l.id = :id'
        );
        $query->execute(['id' => $id]);
        $log = $query->fetch();
        if (!is_array($log)) { http_response_code(404); render('errors/404'); return; }
        $events = $pdo->prepare('SELECT h.*, u.full_name FROM igd_ambulance_status_history h LEFT JOIN igd_users u ON u.id = h.changed_by WHERE h.log_id = :id ORDER BY h.changed_at, h.id');
        $events->execute(['id' => $id]);
        render('ambulance/detail', ['log' => $log, 'events' => $events->fetchAll(), 'flashes' => take_flashes()]);
        return;
    }

    if ($handler === 'ambulance-status') {
        stage3_csrf_post();
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $next = (string) ($_POST['status'] ?? '');
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($id === false || $id === null || $id < 1 || !in_array($next, ['dikonfirmasi', 'berangkat', 'tiba_di_lokasi', 'selesai', 'dibatalkan'], true)
            || text_length($reason) > 500 || ($next === 'dibatalkan' && $reason === '')) {
            flash('danger', 'Perubahan status tidak valid.');
            redirect(url('ambulans'));
        }
        try {
            $pdo->beginTransaction();
            $query = $pdo->prepare('SELECT status, phone_at, unit_id, driver_id FROM igd_ambulance_logs WHERE id = :id FOR UPDATE');
            $query->execute(['id' => $id]);
            $current = $query->fetch();
            $allowed = is_array($current) && stage3_ambulance_transition_allowed((string) $current['status'], $next);
            if (!$allowed) throw new DomainException('Urutan status tidak sesuai atau data sudah berubah.');
            $now = stage3_now();
            if ($current['phone_at'] > $now) throw new DomainException('Waktu konfirmasi tidak boleh sebelum waktu telepon.');
            if ($next === 'dikonfirmasi') {
                if ($current['unit_id'] === null || $current['driver_id'] === null) {
                    throw new DomainException('Pilih unit ambulans dan pengemudi sebelum konfirmasi.');
                }
                if (!stage3_master_allowed($pdo, 'igd_ambulance_units', (int) $current['unit_id'], null)
                    || !stage3_master_allowed($pdo, 'igd_ambulance_drivers', (int) $current['driver_id'], null)) {
                    throw new DomainException('Unit atau pengemudi sudah tidak aktif.');
                }
                $busy = $pdo->prepare(
                    'SELECT id FROM igd_ambulance_logs
                     WHERE id <> :current_id
                       AND status IN ("dikonfirmasi", "berangkat", "tiba_di_lokasi")
                       AND (unit_id = :unit_id OR driver_id = :driver_id)
                     LIMIT 1 FOR UPDATE'
                );
                $busy->execute([
                    'current_id' => $id,
                    'unit_id' => (int) $current['unit_id'],
                    'driver_id' => (int) $current['driver_id'],
                ]);
                if ($busy->fetchColumn() !== false) {
                    throw new DomainException('Unit atau pengemudi sedang ditugaskan pada perjalanan lain.');
                }
            }
            $column = [
                'dikonfirmasi' => 'confirmed_at',
                'berangkat' => 'departed_at',
                'tiba_di_lokasi' => 'arrived_at',
                'selesai' => 'completed_at',
                'dibatalkan' => null,
            ][$next];
            $sets = ['status = :status', 'updated_at = :at'];
            $params = ['status' => $next, 'at' => $now, 'id' => $id, 'reason' => $next === 'dibatalkan' ? $reason : null];
            if ($column !== null) $sets[] = $column . ' = :event_time';
            $sql = 'UPDATE igd_ambulance_logs SET ' . implode(', ', $sets) . ', cancellation_reason = :reason WHERE id = :id';
            if ($column !== null) $params['event_time'] = $now;
            $update = $pdo->prepare($sql);
            $update->execute($params);
            $history = $pdo->prepare('INSERT INTO igd_ambulance_status_history (log_id, status, note, changed_by, changed_at) VALUES (:id, :status, :note, :user, :at)');
            $history->execute(['id' => $id, 'status' => $next, 'note' => $next === 'dibatalkan' ? $reason : null, 'user' => stage3_user_id(), 'at' => $now]);
            audit_action($pdo, 'ambulance.' . $next, 'ambulance_log', $id);
            $pdo->commit();
            flash('success', 'Status perjalanan diperbarui.');
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('warning', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('SIMRS ambulance status failed: ' . $exception->getMessage());
            flash('danger', 'Status ambulans belum berubah.');
        }
        redirect(url('ambulans-detail', ['id' => $id]));
    }

    if ($handler === 'drm-form') {
        $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
        $request = null;
        if ($id !== false && $id > 0) {
            $find = $pdo->prepare('SELECT * FROM igd_ambulance_requests WHERE id = :id');
            $find->execute(['id' => $id]);
            $request = $find->fetch();
            if (!is_array($request)) { http_response_code(404); render('errors/404'); return; }
        }
        $requests = $pdo->query('SELECT r.*, l.id AS linked_log FROM igd_ambulance_requests r LEFT JOIN igd_ambulance_logs l ON l.id = r.log_id ORDER BY r.created_at DESC, r.id DESC LIMIT 100')->fetchAll();
        $logs = $pdo->query('SELECT id, requester_name, phone_at FROM igd_ambulance_logs ORDER BY phone_at DESC, id DESC LIMIT 100')->fetchAll();
        $visits = $pdo->query('SELECT id, visit_number FROM igd_visits WHERE status = "active" ORDER BY admitted_at DESC LIMIT 200')->fetchAll();
        render('ambulance/drm', ['request' => $request, 'requests' => $requests, 'logs' => $logs, 'visits' => $visits, 'flashes' => take_flashes()]);
        return;
    }

    if ($handler === 'drm-save') {
        stage3_csrf_post();
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        $requester = trim((string) ($_POST['requester_name'] ?? ''));
        $phoneAt = stage3_datetime_input((string) ($_POST['phone_at'] ?? ''));
        $pickup = trim((string) ($_POST['pickup_location'] ?? ''));
        $destination = trim((string) ($_POST['destination'] ?? ''));
        $purpose = trim((string) ($_POST['purpose'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $visit = trim((string) ($_POST['visit_id'] ?? ''));
        $visitId = $visit === '' ? null : filter_var($visit, FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id < 0 || $phoneAt === null || $phoneAt > stage3_now()
            || $requester === '' || text_length($requester) > 150 || $pickup === '' || text_length($pickup) > 255
            || $destination === '' || text_length($destination) > 255 || $purpose === '' || text_length($purpose) > 1000
            || text_length($notes) > 5000 || ($visitId !== null && ($visitId === false || $visitId < 1))) {
            flash('danger', 'Data formulir DRM 80 tidak valid.');
            redirect(url('drm80', $id > 0 ? ['id' => $id] : []));
        }
        if (!stage3_visit_is_active($pdo, $visitId === null ? null : (int)$visitId)) {
            flash('danger', 'Kunjungan aktif yang dipilih tidak ditemukan.');
            redirect(url('drm80', $id > 0 ? ['id' => $id] : []));
        }
        try {
            $pdo->beginTransaction();
            stage3_lock_active_visit($pdo, $visitId === null ? null : (int)$visitId);
            if ($id > 0) {
                $requestLock = $pdo->prepare('SELECT id FROM igd_ambulance_requests WHERE id = :id FOR UPDATE');
                $requestLock->execute(['id' => $id]);
                if ($requestLock->fetchColumn() === false) throw new DomainException('Permintaan tidak ditemukan.');
                $update = $pdo->prepare('UPDATE igd_ambulance_requests SET requester_name = :name, phone_at = :phone, pickup_location = :pickup, destination = :destination, purpose = :purpose, notes = :notes, visit_id = :visit, updated_at = :at WHERE id = :id');
                $update->execute(['name' => $requester, 'phone' => $phoneAt, 'pickup' => $pickup, 'destination' => $destination, 'purpose' => $purpose, 'notes' => $notes, 'visit' => $visitId, 'at' => stage3_now(), 'id' => $id]);
                audit_action($pdo, 'ambulance.drm80.updated', 'ambulance_request', $id);
                flash('success', 'Form DRM 80 berhasil diperbarui.');
            } else {
                $number = 'DRM80-' . (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
                $insert = $pdo->prepare('INSERT INTO igd_ambulance_requests (request_number, requester_name, phone_at, pickup_location, destination, purpose, notes, visit_id, created_by, created_at, updated_at) VALUES (:number, :name, :phone, :pickup, :destination, :purpose, :notes, :visit, :user, :created, :updated)');
                $insert->execute(['number' => $number, 'name' => $requester, 'phone' => $phoneAt, 'pickup' => $pickup, 'destination' => $destination, 'purpose' => $purpose, 'notes' => $notes, 'visit' => $visitId, 'user' => stage3_user_id(), 'created' => stage3_now(), 'updated' => stage3_now()]);
                $id = (int) $pdo->lastInsertId();
                audit_action($pdo, 'ambulance.drm80.created', 'ambulance_request', $id);
                flash('success', 'Permintaan tersimpan dengan nomor ' . $number . '.');
            }
            $pdo->commit();
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('warning', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('SIMRS DRM80 save failed: ' . $exception->getMessage());
            flash('danger', 'Form permintaan belum tersimpan.');
        }
        redirect(url('drm80', ['id' => $id]));
    }

    if ($handler === 'drm-link') {
        stage3_csrf_post();
        $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
        $logId = filter_var($_POST['log_id'] ?? null, FILTER_VALIDATE_INT);
        if ($requestId === false || $requestId === null || $requestId < 1 || $logId === false || $logId === null || $logId < 1) {
            flash('danger', 'Tautan permintaan/log tidak valid.');
            redirect(url('drm80'));
        }
        $pdo->beginTransaction();
        try {
            $check = $pdo->prepare('SELECT id, visit_id, requester_name, phone_at, pickup_location, destination, purpose FROM igd_ambulance_logs WHERE id = :id FOR UPDATE');
            $check->execute(['id' => $logId]);
            $log = $check->fetch();
            $requestCheck = $pdo->prepare('SELECT id FROM igd_ambulance_requests WHERE id = :id FOR UPDATE');
            $requestCheck->execute(['id' => $requestId]);
            if (!is_array($log) || $requestCheck->fetchColumn() === false) throw new DomainException('Log atau permintaan tidak ditemukan.');
            $update = $pdo->prepare('UPDATE igd_ambulance_requests SET log_id = :log, visit_id = :visit, requester_name = :name, phone_at = :phone, pickup_location = :pickup, destination = :destination, purpose = :purpose, updated_at = :at WHERE id = :id');
            $update->execute([
                'log' => $logId, 'visit' => $log['visit_id'], 'name' => $log['requester_name'], 'phone' => $log['phone_at'],
                'pickup' => $log['pickup_location'], 'destination' => $log['destination'], 'purpose' => $log['purpose'],
                'at' => stage3_now(), 'id' => $requestId,
            ]);
            audit_action($pdo, 'ambulance.drm80.linked', 'ambulance_request', $requestId);
            $pdo->commit();
            flash('success', 'Form permintaan tertaut; isian terkait disalin dari log ambulans.');
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('warning', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('SIMRS DRM80 link failed: ' . $exception->getMessage());
            flash('danger', 'Tautan permintaan belum disimpan.');
        }
        redirect(url('drm80'));
    }

    if ($handler === 'ambulance-master') {
        Auth::requirePermission(Auth::isAdmin(), $pdo, $handler);
        $units = $pdo->query('SELECT * FROM igd_ambulance_units ORDER BY code')->fetchAll();
        $drivers = $pdo->query('SELECT * FROM igd_ambulance_drivers ORDER BY full_name')->fetchAll();
        $editUnit = null;
        $editDriver = null;
        $id = filter_var($_GET['edit_unit'] ?? 0, FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0) { $s = $pdo->prepare('SELECT * FROM igd_ambulance_units WHERE id = :id'); $s->execute(['id' => $id]); $editUnit = $s->fetch() ?: null; }
        $id = filter_var($_GET['edit_driver'] ?? 0, FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0) { $s = $pdo->prepare('SELECT * FROM igd_ambulance_drivers WHERE id = :id'); $s->execute(['id' => $id]); $editDriver = $s->fetch() ?: null; }
        render('ambulance/master', ['units' => $units, 'drivers' => $drivers, 'editUnit' => $editUnit, 'editDriver' => $editDriver, 'flashes' => take_flashes()]);
        return;
    }

    if ($handler === 'ambulance-master-save') {
        Auth::requirePermission(Auth::isAdmin(), $pdo, $handler);
        stage3_csrf_post();
        $kind = (string) ($_POST['kind'] ?? '');
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        try {
            $pdo->beginTransaction();
            if ($kind === 'unit') {
                $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
                $name = trim((string) ($_POST['name'] ?? ''));
                $plate = trim((string) ($_POST['plate_number'] ?? ''));
                if ($id === false || $id === null || $id < 0 || !preg_match('/^[A-Z0-9-]{1,32}$/', $code) || $name === '' || text_length($name) > 100 || text_length($plate) > 20) throw new DomainException('Data unit tidak valid.');
                if ($id === 0) { $s = $pdo->prepare('INSERT INTO igd_ambulance_units (code,name,plate_number,created_at,updated_at) VALUES (:code,:name,:plate,:created,:updated)'); $s->execute(['code'=>$code,'name'=>$name,'plate'=>$plate ?: null,'created'=>stage3_now(),'updated'=>stage3_now()]); $id=(int)$pdo->lastInsertId(); }
                else { $lock = $pdo->prepare('SELECT id FROM igd_ambulance_units WHERE id=:id FOR UPDATE'); $lock->execute(['id'=>$id]); if($lock->fetchColumn()===false) throw new DomainException('Unit tidak ditemukan.'); $s = $pdo->prepare('UPDATE igd_ambulance_units SET code=:code,name=:name,plate_number=:plate,updated_at=:at WHERE id=:id'); $s->execute(['code'=>$code,'name'=>$name,'plate'=>$plate ?: null,'at'=>stage3_now(),'id'=>$id]); }
                audit_action($pdo, 'ambulance.unit.saved', 'ambulance_unit', (int)$id);
            } elseif ($kind === 'driver') {
                $name = trim((string) ($_POST['full_name'] ?? ''));
                $phone = trim((string) ($_POST['phone'] ?? ''));
                $license = strtoupper(trim((string) ($_POST['license_number'] ?? '')));
                if ($id === false || $id === null || $id < 0 || $name === '' || text_length($name) > 150 || text_length($phone) > 32 || text_length($license) > 40) throw new DomainException('Data pengemudi tidak valid.');
                if ($id === 0) { $s = $pdo->prepare('INSERT INTO igd_ambulance_drivers (full_name,phone,license_number,created_at,updated_at) VALUES (:name,:phone,:license,:created,:updated)'); $s->execute(['name'=>$name,'phone'=>$phone ?: null,'license'=>$license ?: null,'created'=>stage3_now(),'updated'=>stage3_now()]); $id=(int)$pdo->lastInsertId(); }
                else { $lock = $pdo->prepare('SELECT id FROM igd_ambulance_drivers WHERE id=:id FOR UPDATE'); $lock->execute(['id'=>$id]); if($lock->fetchColumn()===false) throw new DomainException('Pengemudi tidak ditemukan.'); $s = $pdo->prepare('UPDATE igd_ambulance_drivers SET full_name=:name,phone=:phone,license_number=:license,updated_at=:at WHERE id=:id'); $s->execute(['name'=>$name,'phone'=>$phone ?: null,'license'=>$license ?: null,'at'=>stage3_now(),'id'=>$id]); }
                audit_action($pdo, 'ambulance.driver.saved', 'ambulance_driver', (int)$id);
            } else throw new DomainException('Jenis master tidak valid.');
            $pdo->commit();
            flash('success', 'Master ambulans disimpan.');
        } catch (DomainException $exception) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('warning', $exception->getMessage()); }
        catch (Throwable $exception) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('SIMRS ambulance master failed: '.$exception->getMessage()); flash('danger', 'Master belum tersimpan; periksa kode/nomor lisensi unik.'); }
        redirect(url('ambulans-master'));
    }

    if ($handler === 'ambulance-master-status') {
        Auth::requirePermission(Auth::isAdmin(), $pdo, $handler);
        stage3_csrf_post();
        $kind = (string) ($_POST['kind'] ?? '');
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $active = filter_var($_POST['active'] ?? null, FILTER_VALIDATE_INT);
        if (!in_array($kind, ['unit', 'driver'], true) || $id === false || $id === null || $id < 1 || !in_array($active, [0,1], true)) {
            flash('danger', 'Perubahan master tidak valid.');
            redirect(url('ambulans-master'));
        }
        $table = $kind === 'unit' ? 'igd_ambulance_units' : 'igd_ambulance_drivers';
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT id FROM ' . $table . ' WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $id]);
            if ($lock->fetchColumn() === false) throw new DomainException('Master tidak ditemukan.');
            $s = $pdo->prepare('UPDATE ' . $table . ' SET is_active = :active, updated_at = :at WHERE id = :id');
            $s->execute(['active' => $active, 'at' => stage3_now(), 'id' => $id]);
            audit_action($pdo, 'ambulance.' . $kind . ($active ? '.activated' : '.deactivated'), 'ambulance_' . $kind, $id);
            $pdo->commit();
            flash('success', 'Status master diperbarui; riwayat yang ada tetap tersimpan.');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('SIMRS ambulance master status failed: ' . $exception->getMessage());
            flash('danger', 'Status master belum berubah.');
        }
        redirect(url('ambulans-master'));
    }
}

function stage3_render_ambulance_form(PDO $pdo, ?array $log): void
{
    $unitQuery = $pdo->prepare(
        'SELECT u.id, u.code, u.name, u.is_active
         FROM igd_ambulance_units u
         WHERE (u.is_active = 1 AND NOT EXISTS (
             SELECT 1 FROM igd_ambulance_logs l
             WHERE l.unit_id = u.id AND l.status IN ("dikonfirmasi", "berangkat", "tiba_di_lokasi")
         )) OR u.id = :selected_id
         ORDER BY u.code'
    );
    $unitQuery->execute(['selected_id' => (int)($log['unit_id'] ?? 0)]);
    $units = $unitQuery->fetchAll();
    $driverQuery = $pdo->prepare(
        'SELECT d.id, d.full_name, d.is_active
         FROM igd_ambulance_drivers d
         WHERE (d.is_active = 1 AND NOT EXISTS (
             SELECT 1 FROM igd_ambulance_logs l
             WHERE l.driver_id = d.id AND l.status IN ("dikonfirmasi", "berangkat", "tiba_di_lokasi")
         )) OR d.id = :selected_id
         ORDER BY d.full_name'
    );
    $driverQuery->execute(['selected_id' => (int)($log['driver_id'] ?? 0)]);
    $drivers = $driverQuery->fetchAll();
    $visits = $pdo->query('SELECT id, visit_number FROM igd_visits WHERE status = "active" ORDER BY admitted_at DESC LIMIT 200')->fetchAll();
    render('ambulance/form', ['log' => $log, 'units' => $units, 'drivers' => $drivers, 'visits' => $visits, 'flashes' => take_flashes()]);
}

function stage3_queue(string $handler, PDO $pdo): void
{
    $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
    if ($handler === 'queue-machine') {
        $ticket = null;
        $id = filter_var($_GET['ticket'] ?? null, FILTER_VALIDATE_INT);
        if ($id !== false && $id !== null && $id > 0) {
            $s = $pdo->prepare('SELECT * FROM igd_queue_tickets WHERE id = :id AND created_by = :user');
            $s->execute(['id' => $id, 'user' => stage3_user_id()]);
            $ticket = $s->fetch() ?: null;
        }
        render('queue/staff', ['mode' => 'machine', 'ticket' => $ticket, 'tickets' => [], 'visits' => [], 'flashes' => take_flashes()]);
        return;
    }
    if ($handler === 'queue-operator' || $handler === 'queue-list') {
        $date = is_string($_GET['date'] ?? null) ? trim($_GET['date']) : $today;
        if (!valid_date($date)) $date = $today;
        $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
        $number = trim((string) ($_GET['q'] ?? ''));
        $sql = 'SELECT t.*, e.counter_number AS last_counter, e.occurred_at AS last_event_at, v.visit_number,
                (SELECT GROUP_CONCAT(CONCAT(x.event_type, IF(x.counter_number IS NULL, "", CONCAT(" · loket ", x.counter_number)), " · ", DATE_FORMAT(x.occurred_at, "%H:%i")) ORDER BY x.id SEPARATOR " | ")
                 FROM igd_queue_events x WHERE x.ticket_id = t.id) AS event_history
                FROM igd_queue_tickets t
                LEFT JOIN igd_queue_events e ON e.id = (SELECT x.id FROM igd_queue_events x WHERE x.ticket_id = t.id ORDER BY x.occurred_at DESC, x.id DESC LIMIT 1)
                LEFT JOIN igd_visits v ON v.id = t.visit_id WHERE t.queue_date = :date';
        $args = ['date' => $date];
        if ($handler === 'queue-operator') $sql .= ' AND t.status IN ("menunggu","dipanggil","dilayani","dilewati")';
        if ($status !== '' && in_array($status, ['menunggu','dipanggil','dilayani','dilewati','selesai'], true)) { $sql .= ' AND t.status = :status'; $args['status'] = $status; }
        if ($number !== '' && ctype_digit($number)) { $sql .= ' AND t.ticket_number = :number'; $args['number'] = (int)$number; }
        $sql .= ' ORDER BY t.ticket_number DESC LIMIT 200';
        $query = $pdo->prepare($sql);
        $query->execute($args);
        $visits = $pdo->query('SELECT id, visit_number FROM igd_visits WHERE status = "active" ORDER BY admitted_at DESC LIMIT 200')->fetchAll();
        render('queue/staff', ['mode' => $handler === 'queue-operator' ? 'operator' : 'list', 'ticket' => null, 'tickets' => $query->fetchAll(), 'visits' => $visits, 'date' => $date, 'status' => $status, 'search' => $number, 'flashes' => take_flashes()]);
        return;
    }
    if ($handler === 'queue-take') {
        stage3_csrf_post();
        try {
            $pdo->beginTransaction();
            $userLock = $pdo->prepare('SELECT id FROM igd_users WHERE id = :id AND is_active = 1 FOR UPDATE');
            $userLock->execute(['id' => stage3_user_id()]);
            if ($userLock->fetchColumn() === false) throw new DomainException('Akun tidak aktif atau sesi berakhir.');
            $cutoff = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->modify('-5 seconds')->format('Y-m-d H:i:s');
            $recent = $pdo->prepare('SELECT COUNT(*) FROM igd_queue_tickets WHERE queue_date = :date AND created_by = :user AND created_at >= :cutoff');
            $recent->execute(['date' => $today, 'user' => stage3_user_id(), 'cutoff' => $cutoff]);
            if ((int)$recent->fetchColumn() > 0) throw new DomainException('Tunggu beberapa detik sebelum mengambil tiket berikutnya.');
            $insertCounter = $pdo->prepare('INSERT IGNORE INTO igd_queue_counters (queue_date, next_number) VALUES (:date, 1)');
            $insertCounter->execute(['date' => $today]);
            $lock = $pdo->prepare('SELECT next_number FROM igd_queue_counters WHERE queue_date = :date FOR UPDATE');
            $lock->execute(['date' => $today]);
            $number = (int)$lock->fetchColumn();
            if ($number < 1 || $number > 999) throw new DomainException('Nomor antrean hari ini sudah mencapai batas 999.');
            $update = $pdo->prepare('UPDATE igd_queue_counters SET next_number = :next WHERE queue_date = :date');
            $update->execute(['next' => $number + 1, 'date' => $today]);
            $ticketInsert = $pdo->prepare('INSERT INTO igd_queue_tickets (queue_date,ticket_number,status,created_by,created_at,updated_at) VALUES (:date,:number,"menunggu",:user,:created,:updated)');
            $ticketInsert->execute(['date' => $today, 'number' => $number, 'user' => stage3_user_id(), 'created' => stage3_now(), 'updated' => stage3_now()]);
            $ticketId = (int)$pdo->lastInsertId();
            $event = $pdo->prepare('INSERT INTO igd_queue_events (ticket_id,event_type,actor_id,occurred_at) VALUES (:ticket,"diambil",:user,:at)');
            $event->execute(['ticket' => $ticketId, 'user' => stage3_user_id(), 'at' => stage3_now()]);
            audit_action($pdo, 'queue.ticket.taken', 'queue_ticket', $ticketId);
            $pdo->commit();
            redirect(url('antrian-mesin', ['ticket' => $ticketId]));
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('warning', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('SIMRS queue ticket creation failed: ' . $exception->getMessage());
            flash('danger', 'Nomor belum dapat diambil. Coba lagi.');
        }
        redirect(url('antrian-mesin'));
    }
    if ($handler === 'queue-action') {
        stage3_csrf_post();
        $action = (string) ($_POST['action'] ?? '');
        $ticketId = filter_var($_POST['ticket_id'] ?? 0, FILTER_VALIDATE_INT);
        $counter = filter_var($_POST['counter'] ?? 1, FILTER_VALIDATE_INT);
        if (($action !== 'call_next' && ($ticketId === false || $ticketId === null || $ticketId < 1))
            || $counter === false || $counter < 1 || $counter > 5
            || !in_array($action, ['call_next','recall','skip','start','finish','return'], true)) {
            flash('danger', 'Aksi antrean tidak valid.');
            redirect(url('antrian-operator'));
        }
        try {
            $pdo->beginTransaction();
            if ($action === 'call_next') {
                $query = $pdo->prepare('SELECT id, ticket_number, status FROM igd_queue_tickets WHERE queue_date = :date AND status = "menunggu" ORDER BY ticket_number LIMIT 1 FOR UPDATE');
                $query->execute(['date' => $today]);
                $ticket = $query->fetch();
                if (!is_array($ticket)) throw new DomainException('Tidak ada nomor menunggu.');
                $ticketId = (int)$ticket['id'];
                $eventType = 'dipanggil';
                $status = 'dipanggil';
            } else {
                $query = $pdo->prepare('SELECT id, queue_date, ticket_number, status FROM igd_queue_tickets WHERE id = :id FOR UPDATE');
                $query->execute(['id' => $ticketId]);
                $ticket = $query->fetch();
                if (!is_array($ticket) || $ticket['queue_date'] !== $today) throw new DomainException('Tiket tidak ditemukan untuk hari ini.');
                $transitions = [
                    'recall' => [['dipanggil'], 'dipanggil', 'panggil_ulang'],
                    'skip' => [['menunggu','dipanggil'], 'dilewati', 'dilewati'],
                    'start' => [['dipanggil'], 'dilayani', 'mulai'],
                    'finish' => [['dilayani'], 'selesai', 'selesai'],
                    'return' => [['dipanggil','dilewati'], 'menunggu', 'dikembalikan'],
                ];
                [$allowed, $status, $eventType] = $transitions[$action];
                if (!in_array($ticket['status'], $allowed, true)) throw new DomainException('Status tiket sudah berubah; muat ulang halaman.');
            }
            $eventCounter = in_array($action, ['call_next','recall'], true) ? $counter : null;
            $update = $pdo->prepare('UPDATE igd_queue_tickets SET status = :status, updated_at = :at WHERE id = :id');
            $update->execute(['status' => $status, 'at' => stage3_now(), 'id' => $ticketId]);
            $event = $pdo->prepare('INSERT INTO igd_queue_events (ticket_id,event_type,counter_number,actor_id,occurred_at) VALUES (:ticket,:type,:counter,:user,:at)');
            $event->execute(['ticket' => $ticketId, 'type' => $eventType, 'counter' => $eventCounter, 'user' => stage3_user_id(), 'at' => stage3_now()]);
            audit_action($pdo, 'queue.' . $action, 'queue_ticket', $ticketId);
            $pdo->commit();
            flash('success', 'Perubahan antrean tersimpan.');
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('warning', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('SIMRS queue action failed: ' . $exception->getMessage());
            flash('danger', 'Aksi antrean belum tersimpan.');
        }
        redirect(url('antrian-operator'));
    }
    if ($handler === 'queue-link') {
        stage3_csrf_post();
        $ticketId = filter_var($_POST['ticket_id'] ?? null, FILTER_VALIDATE_INT);
        $visitId = filter_var($_POST['visit_id'] ?? null, FILTER_VALIDATE_INT);
        if ($ticketId === false || $ticketId === null || $ticketId < 1 || $visitId === false || $visitId === null || $visitId < 1) {
            flash('danger', 'Tautan kunjungan tidak valid.');
            redirect(url('antrian-list'));
        }
        $pdo->beginTransaction();
        try {
            $visit = $pdo->prepare('SELECT id FROM igd_visits WHERE id = :id AND status = "active" FOR UPDATE');
            $visit->execute(['id' => $visitId]);
            if ($visit->fetchColumn() === false) throw new DomainException('Kunjungan aktif tidak ditemukan.');
            $ticket = $pdo->prepare('SELECT id FROM igd_queue_tickets WHERE id = :id FOR UPDATE');
            $ticket->execute(['id' => $ticketId]);
            if ($ticket->fetchColumn() === false) throw new DomainException('Tiket tidak ditemukan.');
            $update = $pdo->prepare('UPDATE igd_queue_tickets SET visit_id = :visit, updated_at = :at WHERE id = :id');
            $update->execute(['visit' => $visitId, 'at' => stage3_now(), 'id' => $ticketId]);
            $event = $pdo->prepare('INSERT INTO igd_queue_events (ticket_id,event_type,actor_id,occurred_at) VALUES (:ticket,"tautkan_kunjungan",:user,:at)');
            $event->execute(['ticket' => $ticketId, 'user' => stage3_user_id(), 'at' => stage3_now()]);
            audit_action($pdo, 'queue.visit.linked', 'queue_ticket', $ticketId);
            $pdo->commit();
            flash('success', 'Tiket tertaut ke kunjungan.');
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('warning', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('SIMRS queue link failed: ' . $exception->getMessage());
            flash('danger', 'Tautan kunjungan belum disimpan.');
        }
        redirect(url('antrian-list'));
    }
}

function stage3_public_queue_data(PDO $pdo): array
{
    $date = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
    $query = $pdo->prepare(
        'SELECT e.id AS event_id, t.ticket_number, e.counter_number, e.occurred_at
         FROM igd_queue_events e JOIN igd_queue_tickets t ON t.id = e.ticket_id
         WHERE t.queue_date = :date AND e.event_type IN ("dipanggil","panggil_ulang")
         ORDER BY e.occurred_at DESC, e.id DESC LIMIT 3'
    );
    $query->execute(['date' => $date]);
    $recent = [];
    foreach ($query->fetchAll() as $row) {
        $recent[] = stage3_public_call($row);
    }
    return ['current' => $recent[0] ?? null, 'recent' => $recent];
}

function stage3_public_call(array $row): array
{
    return [
        'event_id' => (int)($row['event_id'] ?? 0),
        'ticket' => 'IGD-' . str_pad((string)($row['ticket_number'] ?? 0), 3, '0', STR_PAD_LEFT),
        'counter' => ($row['counter_number'] ?? null) === null ? null : (int)$row['counter_number'],
        'occurred_at' => (string)($row['occurred_at'] ?? ''),
    ];
}

function stage3_queue_json(PDO $pdo): never
{
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, private');
    try {
        echo json_encode(stage3_public_queue_data($pdo), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    } catch (Throwable $exception) {
        error_log('SIMRS public queue poll failed: ' . $exception->getMessage());
        http_response_code(503);
        echo '{"current":null,"recent":[],"error":"Data antrean sementara tidak tersedia."}';
    }
    exit;
}
