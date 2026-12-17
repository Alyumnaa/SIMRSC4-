<?php
if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$title = 'Morning Report • SIMRS';
$activeTitle = 'Morning Report';
$activePage = 'morning-report';
require __DIR__ . '/../layout/header.php';
$queryFilters = ['from' => $filters['from'], 'to' => $filters['to']];
if ($filters['q'] !== '') {
    $queryFilters['q'] = $filters['q'];
}
if ($filters['room'] !== null) {
    $queryFilters['room'] = $filters['room'];
}
?>
<section class="page-heading">
    <div><p class="eyebrow">RINGKASAN KUNJUNGAN IGD</p><h1>Morning Report</h1><p class="muted">Satu baris per kunjungan, berdasarkan waktu masuk WIB. Lokasi akhir mengikuti ruangan terkini.</p></div>
    <div class="detail-heading-actions no-print">
        <a class="btn btn-primary" href="<?= e(url('morning-report-csv', $queryFilters)) ?>"><i class="bi bi-download" aria-hidden="true"></i> Download Data · CSV</a>
        <a class="btn btn-outline-primary" href="<?= e(url('morning-report-xlsx', $queryFilters)) ?>"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.xlsx)</a>
        <button class="btn btn-outline-secondary" type="button" onclick="window.print()"><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
    </div>
</section>
<section class="panel search-panel no-print">
    <form method="get" action="index.php" class="morning-filter-form">
        <input type="hidden" name="page" value="morning-report">
        <div class="field morning-search"><label for="morning-q">Nama atau nomor RM</label><input class="form-control" id="morning-q" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari nama atau nomor RM"></div>
        <div class="field"><label for="morning-room">Lokasi terakhir</label><select class="form-select" id="morning-room" name="room"><option value="">Semua Ruangan IGD</option><?php foreach ($rooms as $room): ?><option value="<?= (int) $room['id'] ?>" <?= (string) $filters['room'] === (string) $room['id'] ? 'selected' : '' ?>><?= e($room['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="morning-from">Tanggal masuk dari</label><input class="form-control" id="morning-from" name="from" type="date" value="<?= e($filters['from']) ?>"></div>
        <div class="field"><label for="morning-to">sampai</label><input class="form-control" id="morning-to" name="to" type="date" value="<?= e($filters['to']) ?>"></div>
        <button class="btn btn-primary" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Filter</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('morning-report')) ?>">Reset</a>
    </form>
</section>
<?php if (!$includeClinical): ?><div class="alert alert-info" role="note">Diagnosis, tindakan, dan nama petugas klinis disembunyikan untuk menjaga kerahasiaan klinis pada akses administrasi.</div><?php endif; ?>
<section class="panel table-panel">
    <div class="table-heading"><strong><?= number_format(count($rows), 0, ',', '.') ?> kunjungan</strong><span>Urut terbaru · <?= e($filters['from']) ?> s.d. <?= e($filters['to']) ?> WIB</span></div>
    <?php if ($rows === []): ?>
        <div class="empty-state compact-empty"><i class="bi bi-search" aria-hidden="true"></i><h2>Tidak ada kunjungan yang cocok</h2><p>Ubah filter dan coba lagi.</p></div>
    <?php else: ?>
        <div class="table-scroll morning-table-scroll">
            <table class="data-table morning-report-table">
                <thead><tr><th>Nomor</th><th>Nama</th><th>Nomor RM</th><th>Usia saat datang</th><th>Tanggal dan jam masuk IGD</th><th>Lokasi awal</th><th>Lokasi akhir</th><th>Diagnosis utama</th><th>Diagnosis tambahan</th><th>Tindakan</th><th>Status</th><th>Disposisi</th><th>Waktu keluar</th><th>Petugas</th></tr></thead>
                <tbody>
                    <?php foreach ($rows as $index => $row): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?php if (Auth::canViewClinical()): ?><a href="<?= e(url('pemeriksaan', ['id' => (int) $row['id']])) ?>"><?= e($row['full_name']) ?></a><?php else: ?><?= e($row['full_name']) ?><?php endif; ?></td>
                            <td><?= e($row['medical_record_number']) ?></td>
                            <td><?= e(age_on($row['date_of_birth'], $row['admitted_at']) ?? '—') ?></td>
                            <td><?= e(format_datetime($row['admitted_at'])) ?></td>
                            <td><?= e($row['initial_room']) ?></td>
                            <td><?= e($row['current_room']) ?></td>
                            <td><?= $includeClinical ? nl2br(e($row['primary_diagnosis'] ?? '—')) : '—' ?></td>
                            <td><?= $includeClinical ? nl2br(e($row['additional_diagnosis'] ?? '—')) : '—' ?></td>
                            <td><?= $includeClinical ? nl2br(e($row['actions'] ?? '—')) : '—' ?></td>
                            <td><span class="status-pill <?= $row['status'] === 'completed' ? 'status-completed' : '' ?>"><?= $row['status'] === 'active' ? 'Aktif' : 'Selesai' ?></span></td>
                            <td><?= e($row['disposition'] ?? '—') ?></td>
                            <td><?= e(format_datetime($row['discharged_at'])) ?></td>
                            <td><?= $includeClinical ? e($row['staff_name'] ?? '—') : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
