<?php
if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$title = 'Triase IGD • SIMRS';
$activeTitle = 'Triase IGD';
$old = is_array($old) ? $old : [];
$errors = is_array($errors) ? $errors : [];
require __DIR__ . '/../layout/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">KUNJUNGAN BARU</p>
        <h1>Triase IGD</h1>
        <p class="muted">Catat identitas, kedatangan, kategori triase manual, dan penempatan awal.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= e(url('ruangan')) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke ruangan</a>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <strong>Periksa kembali isian berikut:</strong>
        <ul class="mb-0 mt-2"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<section class="panel patient-lookup">
    <div class="section-title">
        <div><span class="section-index">01</span><h2>Cari pasien lama</h2></div>
        <span class="muted">Gunakan nomor RM atau nama sebelum membuat data baru.</span>
    </div>
    <form method="get" action="index.php" class="search-form compact-search">
        <input type="hidden" name="page" value="triage">
        <label class="visually-hidden" for="patient-search">Cari pasien menurut nama atau nomor RM</label>
        <i class="bi bi-search search-icon" aria-hidden="true"></i>
        <input class="form-control search-input" id="patient-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Nama pasien atau nomor RM">
        <button class="btn btn-outline-primary" type="submit">Cari pasien</button>
    </form>
    <?php if ($search !== ''): ?>
        <?php if ($patients === []): ?>
            <p class="lookup-result-note">Tidak ditemukan. Anda dapat melanjutkan dengan pasien baru di bawah.</p>
        <?php else: ?>
            <div class="lookup-results" aria-label="Hasil pencarian pasien">
                <?php foreach ($patients as $patient): ?>
                    <div class="lookup-result">
                        <div><strong><?= e($patient['full_name']) ?></strong><span><?= e($patient['medical_record_number']) ?> · <?= $patient['sex'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></span></div>
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('triage', ['patient_id' => (int) $patient['id']])) ?>">Pilih pasien</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($selectedPatient !== null): ?>
        <div class="selected-patient">
            <i class="bi bi-person-check-fill" aria-hidden="true"></i>
            <span>Pasien dipilih: <strong><?= e($selectedPatient['full_name']) ?></strong> · <?= e($selectedPatient['medical_record_number']) ?></span>
            <a href="<?= e(url('triage')) ?>">Ganti pilihan</a>
        </div>
    <?php endif; ?>
</section>

<form method="post" action="<?= e(url('triage-save')) ?>" class="form-stack triage-form" data-confirm-submit="Simpan triase dan buat kunjungan ini?">
    <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
    <?php if ($selectedPatient !== null): ?>
        <input type="hidden" name="patient_id" value="<?= (int) $selectedPatient['id'] ?>">
        <div class="form-section panel">
            <div class="section-title"><div><span class="section-index">02</span><h2>Identitas pasien</h2></div></div>
            <p class="selected-summary"><strong><?= e($selectedPatient['full_name']) ?></strong><br><span class="muted"><?= e($selectedPatient['medical_record_number']) ?> · <?= e($selectedPatient['date_of_birth'] ?: 'Tanggal lahir belum dicatat') ?> · <?= e($selectedPatient['address'] ?: 'Alamat belum dicatat') ?></span></p>
            <p class="help-text">Satu pasien dapat memiliki beberapa kunjungan. Jika kunjungan masih aktif, sistem akan mengarahkan ke daftar ruangan untuk mencegah duplikasi.</p>
        </div>
    <?php else: ?>
        <div class="form-section panel">
            <div class="section-title"><div><span class="section-index">02</span><h2>Identitas pasien baru</h2></div><span class="field-hint">Nomor RM dibuat otomatis setelah disimpan</span></div>
            <div class="form-grid">
                <div class="field field-span-2"><label for="full_name">Nama pasien <span class="required">*</span></label><input class="form-control" id="full_name" name="full_name" maxlength="150" value="<?= e($old['full_name'] ?? '') ?>" required></div>
                <div class="field"><label for="date_of_birth">Tanggal lahir</label><input class="form-control" id="date_of_birth" name="date_of_birth" type="date" value="<?= e($old['date_of_birth'] ?? '') ?>"><small class="form-text">Opsional, isi bila tersedia.</small></div>
                <div class="field"><label for="sex">Jenis kelamin <span class="required">*</span></label><select class="form-select" id="sex" name="sex" required><option value="">Pilih</option><option value="L" <?= ($old['sex'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option><option value="P" <?= ($old['sex'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option></select></div>
                <div class="field field-span-2"><label for="address">Alamat <span class="muted">(opsional)</span></label><textarea class="form-control" id="address" name="address" rows="2" maxlength="500"><?= e($old['address'] ?? '') ?></textarea></div>
            </div>
        </div>
    <?php endif; ?>

    <div class="form-section panel">
        <div class="section-title"><div><span class="section-index">03</span><h2>Kedatangan dan triase</h2></div><span class="field-hint">Waktu disimpan dalam WIB</span></div>
        <div class="form-grid">
            <div class="field"><label for="admitted_date">Tanggal masuk <span class="required">*</span></label><input class="form-control" id="admitted_date" name="admitted_date" type="date" value="<?= e($old['admitted_date'] ?? date('Y-m-d')) ?>" required></div>
            <div class="field"><label for="admitted_time">Jam masuk <span class="required">*</span></label><input class="form-control" id="admitted_time" name="admitted_time" type="time" value="<?= e($old['admitted_time'] ?? date('H:i')) ?>" required></div>
            <div class="field"><label for="arrival_method">Cara datang <span class="required">*</span></label><select class="form-select" id="arrival_method" name="arrival_method" required><option value="">Pilih</option><?php foreach (['Jalan sendiri', 'Ambulans', 'Rujukan', 'Lainnya'] as $method): ?><option value="<?= e($method) ?>" <?= ($old['arrival_method'] ?? '') === $method ? 'selected' : '' ?>><?= e($method) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="triage_category">Kategori triase <span class="required">*</span></label><select class="form-select" id="triage_category" name="triage_category" required><option value="">Pilih manual</option><?php foreach (['P1', 'P2', 'P3'] as $category): ?><option value="<?= e($category) ?>" <?= ($old['triage_category'] ?? '') === $category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach; ?></select><small class="form-text">Dipilih petugas; sistem tidak memberi rekomendasi klinis.</small></div>
            <div class="field field-span-2"><label for="chief_complaint">Keluhan utama <span class="required">*</span></label><textarea class="form-control" id="chief_complaint" name="chief_complaint" rows="3" maxlength="2000" required><?= e($old['chief_complaint'] ?? '') ?></textarea></div>
        </div>
        <div class="subsection-title">Tanda vital <span class="muted">opsional</span></div>
        <div class="form-grid vital-grid">
            <div class="field"><label for="blood_pressure">Tekanan darah</label><div class="input-with-unit"><input class="form-control" id="blood_pressure" name="blood_pressure" placeholder="120/80" value="<?= e($old['blood_pressure'] ?? '') ?>"><span>mmHg</span></div></div>
            <div class="field"><label for="pulse">Nadi</label><div class="input-with-unit"><input class="form-control" id="pulse" name="pulse" inputmode="numeric" value="<?= e($old['pulse'] ?? '') ?>"><span>x/menit</span></div></div>
            <div class="field"><label for="respiratory_rate">Frekuensi napas</label><div class="input-with-unit"><input class="form-control" id="respiratory_rate" name="respiratory_rate" inputmode="numeric" value="<?= e($old['respiratory_rate'] ?? '') ?>"><span>x/menit</span></div></div>
            <div class="field"><label for="temperature">Suhu</label><div class="input-with-unit"><input class="form-control" id="temperature" name="temperature" inputmode="decimal" value="<?= e($old['temperature'] ?? '') ?>"><span>°C</span></div></div>
            <div class="field"><label for="spo2">SpO₂</label><div class="input-with-unit"><input class="form-control" id="spo2" name="spo2" inputmode="numeric" value="<?= e($old['spo2'] ?? '') ?>"><span>%</span></div></div>
        </div>
    </div>

    <div class="form-section panel">
        <div class="section-title"><div><span class="section-index">04</span><h2>Penempatan awal</h2></div></div>
        <div class="form-grid">
            <div class="field"><label for="room_id">Ruang tujuan <span class="required">*</span></label><select class="form-select" id="room_id" name="room_id" required><option value="">Pilih ruang</option><?php foreach ($rooms as $room): ?><option value="<?= (int) $room['id'] ?>" <?= (string) ($old['room_id'] ?? '') === (string) $room['id'] ? 'selected' : '' ?>><?= e($room['name']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label>Petugas pencatat</label><input class="form-control" value="<?= e(Auth::user()['full_name']) ?>" readonly><small class="form-text">Diambil dari akun yang sedang masuk.</small></div>
        </div>
    </div>
    <div class="form-submit-row">
        <a class="btn btn-outline-secondary" href="<?= e(url('ruangan')) ?>">Batal</a>
        <button class="btn btn-primary btn-large" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Simpan triase</button>
    </div>
</form>
<?php require __DIR__ . '/../layout/footer.php'; ?>
