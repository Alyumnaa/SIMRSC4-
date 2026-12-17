<?php
if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$title = 'Histori Transaksi • SIMRS';
$activeTitle = 'Histori Transaksi';
$activePage = 'histori';
require __DIR__ . '/../layout/header.php';
$queryFilters = array_filter([
    'q' => $filters['q'],
    'from' => $filters['from'],
    'to' => $filters['to'],
    'room' => $filters['room'],
    'status' => $filters['status'],
], static fn($value): bool => $value !== null && $value !== '');
?>
<section class="page-heading">
    <div><p class="eyebrow">RIWAYAT KUNJUNGAN</p><h1>Histori Transaksi</h1><p class="muted">Satu transaksi adalah satu kunjungan IGD, termasuk kunjungan aktif.</p></div>
    <div class="detail-heading-actions">
        <button class="btn btn-outline-secondary" type="button" onclick="window.print()"><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
        <a class="btn btn-primary" href="<?= e(url('histori-export', $queryFilters)) ?>"><i class="bi bi-download" aria-hidden="true"></i> Export CSV</a>
    </div>
</section>
<section class="panel search-panel history-filter-panel">
    <form method="get" action="index.php" class="history-filters">
        <input type="hidden" name="page" value="histori">
        <div class="field history-keyword"><label for="history-q">Kata kunci</label><input class="form-control" id="history-q" name="q" value="<?= e($filters['q']) ?>" placeholder="Nama, nomor RM, atau nomor kunjungan"></div>
        <div class="field"><label for="history-from">Tanggal masuk dari</label><input class="form-control" id="history-from" name="from" type="date" value="<?= e($filters['from']) ?>"></div>
        <div class="field"><label for="history-to">sampai</label><input class="form-control" id="history-to" name="to" type="date" value="<?= e($filters['to']) ?>"></div>
        <div class="field"><label for="history-room">Ruangan terakhir</label><select class="form-select" id="history-room" name="room"><option value="">Semua ruangan</option><?php foreach ($rooms as $room): ?><option value="<?= (int) $room['id'] ?>" <?= (string) $filters['room'] === (string) $room['id'] ? 'selected' : '' ?>><?= e($room['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="history-status">Status</label><select class="form-select" id="history-status" name="status"><option value="">Semua status</option><option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Aktif</option><option value="completed" <?= $filters['status'] === 'completed' ? 'selected' : '' ?>>Selesai</option></select></div>
        <div class="history-filter-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Filter</button><a class="btn btn-outline-secondary" href="<?= e(url('histori')) ?>">Reset</a></div>
    </form>
</section>
<section class="panel table-panel">
    <div class="table-heading"><strong><?= number_format($total, 0, ',', '.') ?> kunjungan</strong><span>Satu kunjungan IGD dihitung sebagai satu transaksi.</span></div>
    <?php if ($rows === []): ?>
        <div class="empty-state compact-empty"><i class="bi bi-search" aria-hidden="true"></i><h2>Tidak ada transaksi yang cocok</h2><p>Ubah filter atau kata kunci, lalu coba lagi.</p></div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>Nomor</th><th>Nomor kunjungan</th><th>Nomor RM</th><th>Nama pasien</th><th>Jenis kelamin</th><th>Usia</th><th>Masuk</th><th>Keluar</th><th>Ruangan awal</th><th>Ruangan terakhir</th><th>Diagnosis utama</th><th>Dokter pemeriksa</th><th>Durasi pelayanan</th><th>Status kunjungan</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($rows as $rowIndex => $row): ?>
                        <?php $durationMinutes = max(0, (int) $row['duration_minutes']); ?>
                        <tr>
                            <td><?= (int) (($pageNumber - 1) * 25 + $rowIndex + 1) ?></td>
                            <td><strong><?= e($row['visit_number']) ?></strong></td>
                            <td><?= e($row['medical_record_number']) ?></td>
                            <td><?= e($row['full_name']) ?></td>
                            <td><?= $row['sex'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                            <td><?= e(age_on($row['date_of_birth'], $row['admitted_at']) ?? '—') ?></td>
                            <td><?= e(format_datetime($row['admitted_at'])) ?></td>
                            <td><?= e(format_datetime($row['discharged_at'])) ?></td>
                            <td><?= e($row['initial_room']) ?></td>
                            <td><?= e($row['current_room']) ?></td>
                            <td><?= e($row['primary_diagnosis'] ?? '—') ?></td>
                            <td><?= e($row['examiner_name'] ?? '—') ?></td>
                            <td><?= intdiv($durationMinutes, 60) ?> jam <?= $durationMinutes % 60 ?> menit</td>
                            <td><span class="status-pill <?= $row['status'] === 'completed' ? 'status-completed' : '' ?>"><?= $row['status'] === 'active' ? 'Aktif' : 'Selesai' ?></span></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="<?= e(url('pemeriksaan', ['id' => (int) $row['id']])) ?>"><i class="bi bi-eye" aria-hidden="true"></i> Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <nav class="pagination-bar" aria-label="Paginasi histori">
            <span>Halaman <?= (int) $pageNumber ?> dari <?= (int) $pageCount ?></span>
            <div>
                <?php if ($pageNumber > 1): ?><a class="btn btn-outline-secondary btn-sm" href="<?= e(url('histori', $queryFilters + ['p' => $pageNumber - 1])) ?>"><i class="bi bi-chevron-left" aria-hidden="true"></i> Sebelumnya</a><?php endif; ?>
                <?php if ($pageNumber < $pageCount): ?><a class="btn btn-outline-secondary btn-sm" href="<?= e(url('histori', $queryFilters + ['p' => $pageNumber + 1])) ?>">Berikutnya <i class="bi bi-chevron-right" aria-hidden="true"></i></a><?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
