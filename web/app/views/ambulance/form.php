<?php
if (!defined('IGD_BOOTSTRAPPED')) { http_response_code(404); exit; }
$editing = is_array($log);
$title = ($editing ? 'Edit' : 'Tambah') . ' Log Ambulans • SIMRS';
$activeTitle = 'Ambulans';
$activePage = 'ambulans';
$localTime = $editing ? (new DateTimeImmutable($log['phone_at'], new DateTimeZone('Asia/Jakarta')))->format('Y-m-d\TH:i') : (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d\TH:i');
require __DIR__ . '/../layout/header.php';
?>
<section class="page-heading"><div><p class="eyebrow">LOG BOOK</p><h1><?= $editing ? 'Edit Permintaan Ambulans' : 'Tambah Data Ambulans' ?></h1><p class="muted">Waktu telepon dan keberangkatan dicatat secara terpisah.</p></div></section>
<section class="panel detail-section">
    <form method="post" action="<?= e(url($editing ? 'ambulans-perbarui' : 'ambulans-simpan')) ?>" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)($log['id'] ?? 0) ?>">
        <div class="field"><label for="ambulance-phone">Tanggal dan jam telepon</label><input class="form-control" id="ambulance-phone" type="datetime-local" name="phone_at" value="<?= e($localTime) ?>" required></div>
        <div class="field"><label for="ambulance-requester">Nama pemohon</label><input class="form-control" id="ambulance-requester" name="requester_name" maxlength="150" value="<?= e($log['requester_name'] ?? '') ?>" required></div>
        <div class="field"><label for="ambulance-pickup">Lokasi jemput</label><input class="form-control" id="ambulance-pickup" name="pickup_location" maxlength="255" value="<?= e($log['pickup_location'] ?? '') ?>" required></div>
        <div class="field"><label for="ambulance-destination">Tujuan</label><input class="form-control" id="ambulance-destination" name="destination" maxlength="255" value="<?= e($log['destination'] ?? '') ?>" required></div>
        <div class="field field-span-2"><label for="ambulance-purpose">Keperluan</label><textarea class="form-control" id="ambulance-purpose" name="purpose" maxlength="1000" required><?= e($log['purpose'] ?? '') ?></textarea></div>
        <div class="field"><label for="ambulance-unit">Unit</label><select class="form-select" id="ambulance-unit" name="unit_id"><option value="">Belum ditentukan</option><?php foreach ($units as $unit): ?><option value="<?= (int)$unit['id'] ?>" <?= (int)($log['unit_id'] ?? 0) === (int)$unit['id'] ? 'selected' : '' ?>><?= e($unit['code'] . ' · ' . $unit['name'] . ((int)$unit['is_active'] === 1 ? '' : ' (nonaktif)')) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="ambulance-driver">Pengemudi</label><select class="form-select" id="ambulance-driver" name="driver_id"><option value="">Belum ditentukan</option><?php foreach ($drivers as $driver): ?><option value="<?= (int)$driver['id'] ?>" <?= (int)($log['driver_id'] ?? 0) === (int)$driver['id'] ? 'selected' : '' ?>><?= e($driver['full_name'] . ((int)$driver['is_active'] === 1 ? '' : ' (nonaktif)')) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="ambulance-visit">Tautkan kunjungan aktif (opsional)</label><select class="form-select" id="ambulance-visit" name="visit_id"><option value="">Tanpa tautan</option><?php foreach ($visits as $visit): ?><option value="<?= (int)$visit['id'] ?>" <?= (int)($log['visit_id'] ?? 0) === (int)$visit['id'] ? 'selected' : '' ?>><?= e($visit['visit_number']) ?></option><?php endforeach; ?></select></div>
        <div class="field-span-2 form-submit-row"><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Simpan</button><a class="btn btn-outline-secondary" href="<?= e(url('ambulans')) ?>">Batal</a></div>
    </form>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
