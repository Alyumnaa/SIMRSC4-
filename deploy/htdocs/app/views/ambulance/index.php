<?php
if (!defined('IGD_BOOTSTRAPPED')) { http_response_code(404); exit; }
$title = 'Log Book Ambulans • SIMRS';
$activeTitle = 'Ambulans';
$activePage = 'ambulans';
require __DIR__ . '/../layout/header.php';
$labels = ['permintaan' => 'Menunggu Konfirmasi', 'dikonfirmasi' => 'Dikonfirmasi', 'berangkat' => 'Dalam Perjalanan', 'tiba_di_lokasi' => 'Tiba di Lokasi', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
?>
<section class="page-heading">
    <div><p class="eyebrow">TRANSPORTASI IGD</p><h1>Log Book Ambulans</h1><p class="muted">Catat waktu permintaan, konfirmasi, dan keberangkatan secara terpisah.</p></div>
    <div class="heading-actions">
        <a class="btn btn-primary" href="<?= e(url('ambulans-tambah')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Data</a>
        <a class="btn btn-outline-primary" href="<?= e(url('drm80')) ?>"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Form Permintaan Ambulans (DRM 80)</a>
        <?php if (Auth::isAdmin()): ?><a class="btn btn-outline-secondary" href="<?= e(url('ambulans-master')) ?>"><i class="bi bi-gear"></i> Unit &amp; Pengemudi</a><?php endif; ?>
    </div>
</section>
<section class="panel search-panel">
    <form method="get" class="search-form">
        <input type="hidden" name="page" value="ambulans">
        <div class="field"><label for="ambulance-from">Mulai</label><input id="ambulance-from" class="form-control" type="date" name="from" value="<?= e($from) ?>" required></div>
        <div class="field"><label for="ambulance-to">Akhir</label><input id="ambulance-to" class="form-control" type="date" name="to" value="<?= e($to) ?>" required></div>
        <button class="btn btn-primary" type="submit"><i class="bi bi-funnel"></i> Filter</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('ambulans')) ?>">Reset</a>
    </form>
</section>
<section class="panel table-panel">
    <div class="table-heading"><strong><?= count($logs) ?> log</strong><span>Rentang <?= e($from) ?>—<?= e($to) ?></span></div>
    <div class="table-scroll"><table class="data-table">
        <thead><tr><th>No.</th><th>Tanggal/jam telepon</th><th>Kepastian berangkat</th><th>Aktual berangkat</th><th>Pemohon &amp; tujuan</th><th>Unit / pengemudi</th><th>Petugas</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $index => $log): ?>
            <tr>
                <td><?= count($logs) - $index ?></td><td><?= e(format_datetime($log['phone_at'])) ?></td>
                <td><?= e(format_datetime($log['confirmed_at'])) ?></td><td><?= e(format_datetime($log['departed_at'])) ?></td>
                <td><?= e($log['requester_name']) ?><br><span class="muted"><?= e($log['pickup_location']) ?> → <?= e($log['destination']) ?></span></td>
                <td><?= e($log['unit_name'] ?? '—') ?><br><span class="muted"><?= e($log['driver_name'] ?? '—') ?></span></td><td><?= e($log['staff_name'] ?? '—') ?></td>
                <td><span class="status-pill status-<?= e($log['status']) ?>"><?= e($labels[$log['status']] ?? $log['status']) ?></span></td>
                <td><div class="table-actions"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('ambulans-detail', ['id' => $log['id']])) ?>">Detail</a><?php if ($log['status'] === 'permintaan'): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('ambulans-edit', ['id' => $log['id']])) ?>">Edit</a><?php endif; ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('ambulans-detail', ['id' => $log['id'], 'print' => 1])) ?>" onclick="window.open(this.href,'_blank');return false;">Cetak</a></div></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($logs === []): ?><tr><td colspan="9" class="empty-state">Tidak ada log untuk rentang ini.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
