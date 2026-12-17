<?php
if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$title = 'Statistik IGD • SIMRS';
$activeTitle = 'Laporan & Statistik';
$activePage = 'statistik';
require __DIR__ . '/../layout/header.php';
$queryFilters = ['period' => $period['period']];
if ($period['period'] === 'custom') {
    $queryFilters['from'] = $period['from'];
    $queryFilters['to'] = $period['to'];
}
$changeText = $report['totals']['change'] === null
    ? 'Tidak ada transaksi pada periode pembanding'
    : (($report['totals']['change'] > 0 ? '+' : '') . number_format($report['totals']['change'], 1, ',', '.') . '% dari periode sebelumnya');
$chartData = [
    'daily' => $report['daily'],
    'monthly' => $report['monthly'],
    'rooms' => [
        'labels' => $report['rooms']['labels'],
        'counts' => array_map(
            static fn(array $counts): array => array_map(
                static fn(string $month): int => $counts[$month] ?? 0,
                $report['monthly']['keys']
            ),
            $report['rooms']['counts']
        ),
        'series' => array_map(
            static fn(array $values): array => array_map(static fn(array $item): ?float => $item['percentage'], $values),
            $report['rooms']['series']
        ),
    ],
    'newOld' => ['labels' => $report['new_old']['labels'], 'series' => $report['new_old']['series']],
    'disposition' => [
        'labels' => $report['disposition']['labels'],
        'series' => $report['disposition']['percentages'],
        'counts' => $report['disposition']['series'],
    ],
];
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">RINGKASAN KUNJUNGAN</p>
        <h1>Statistik IGD</h1>
        <p class="muted">Berdasarkan waktu masuk WIB: <?= e(format_datetime($period['start'])) ?> sampai <?= e(format_datetime($period['end_exclusive'])) ?> (batas akhir tidak termasuk).</p>
    </div>
    <div class="detail-heading-actions no-print">
        <button class="btn btn-outline-secondary" type="button" onclick="window.print()"><i class="bi bi-printer" aria-hidden="true"></i> Cetak</button>
        <a class="btn btn-outline-primary" href="<?= e(url('statistik-csv', $queryFilters)) ?>"><i class="bi bi-filetype-csv" aria-hidden="true"></i> CSV</a>
        <a class="btn btn-primary" href="<?= e(url('statistik-xlsx', $queryFilters)) ?>"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Excel (.xlsx)</a>
    </div>
</section>
<section class="panel search-panel no-print">
    <form method="get" action="index.php" class="report-filter-form">
        <input type="hidden" name="page" value="statistik">
        <div class="field">
            <label for="report-period">Periode</label>
            <select class="form-select" id="report-period" name="period">
                <?php foreach (['1' => '1 bulan', '3' => '3 bulan', '6' => '6 bulan', '12' => '12 bulan', 'custom' => 'Rentang khusus'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $period['period'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="report-from">Dari</label>
            <input class="form-control" id="report-from" name="from" type="date" value="<?= e($period['from']) ?>">
        </div>
        <div class="field">
            <label for="report-to">Sampai</label>
            <input class="form-control" id="report-to" name="to" type="date" value="<?= e($period['to']) ?>">
        </div>
        <button class="btn btn-primary" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Terapkan</button>
    </form>
</section>
<section class="report-kpis" aria-label="KPI periode">
    <article class="panel report-kpi"><span>Total kunjungan</span><strong><?= number_format($report['totals']['total'], 0, ',', '.') ?></strong><small><?= e($changeText) ?></small></article>
    <article class="panel report-kpi"><span>Kunjungan aktif</span><strong><?= number_format($report['totals']['active'], 0, ',', '.') ?></strong><small>Masuk pada periode terpilih</small></article>
    <article class="panel report-kpi"><span>Kunjungan selesai</span><strong><?= number_format($report['totals']['completed'], 0, ',', '.') ?></strong><small>Masuk pada periode terpilih</small></article>
</section>

<section class="report-chart-list">
    <article class="panel report-chart-card">
        <div class="report-chart-heading"><div><p class="eyebrow">HARIAN</p><h2>Transaksi Harian</h2><p class="muted">Jumlah kunjungan menurut tanggal masuk.</p></div><span class="chart-legend"><i class="legend-swatch legend-blue"></i> Kunjungan</span></div>
        <div class="chart-canvas-wrap"><canvas data-chart="daily" role="img" aria-label="Grafik transaksi harian"></canvas></div>
        <details class="report-details"><summary>Lihat tabel rincian</summary><div class="table-scroll"><table class="data-table"><thead><tr><th>Tanggal masuk</th><th>Jumlah kunjungan</th></tr></thead><tbody><?php foreach ($report['daily']['labels'] as $index => $date): ?><tr><td><?= e($date) ?></td><td><?= number_format($report['daily']['values'][$index], 0, ',', '.') ?></td></tr><?php endforeach; ?></tbody></table></div></details>
    </article>
    <article class="panel report-chart-card">
        <div class="report-chart-heading"><div><p class="eyebrow">BULANAN</p><h2>Transaksi Bulanan</h2><p class="muted">Agregasi kunjungan dari tanggal masuk yang sama.</p></div><span class="chart-legend"><i class="legend-swatch legend-blue"></i> Kunjungan</span></div>
        <div class="chart-canvas-wrap"><canvas data-chart="monthly" role="img" aria-label="Grafik transaksi bulanan"></canvas></div>
        <details class="report-details"><summary>Lihat tabel rincian</summary><div class="table-scroll"><table class="data-table"><thead><tr><th>Bulan</th><th>Jumlah kunjungan</th></tr></thead><tbody><?php foreach ($report['monthly']['labels'] as $index => $label): ?><tr><td><?= e($label) ?></td><td><?= number_format($report['monthly']['values'][$index], 0, ',', '.') ?></td></tr><?php endforeach; ?></tbody></table></div></details>
    </article>
    <article class="panel report-chart-card">
        <div class="report-chart-heading"><div><p class="eyebrow">PERSENTASE PER BULAN</p><h2>Distribusi Ruangan</h2><p class="muted">Ruang awal sebagai bagian dari seluruh kunjungan bulanan.</p></div><span class="chart-legend"><i class="legend-swatch legend-blue"></i> Persentase</span></div>
        <fieldset class="chart-series-controls no-print"><legend>Pilih seri ruangan</legend><?php foreach (array_keys($report['rooms']['series']) as $roomName): ?><label><input type="checkbox" data-room-series value="<?= e($roomName) ?>" checked> <?= e($roomName) ?></label><?php endforeach; ?></fieldset>
        <div class="chart-canvas-wrap"><canvas data-chart="rooms" role="img" aria-label="Grafik persentase distribusi ruangan per bulan"></canvas></div>
        <details class="report-details"><summary>Lihat tabel rincian jumlah dan persentase</summary><div class="table-scroll"><table class="data-table"><thead><tr><th>Ruangan awal</th><?php foreach ($report['monthly']['labels'] as $label): ?><th><?= e($label) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($report['rooms']['series'] as $roomName => $values): ?><tr><th><?= e($roomName) ?></th><?php foreach ($values as $value): ?><td><?php if ($value['percentage'] === null): ?>Tidak ada data<?php else: ?><?= number_format($value['count'], 0, ',', '.') ?> (<?= number_format($value['percentage'], 1, ',', '.') ?>%)<?php endif; ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div></details>
    </article>
    <article class="panel report-chart-card">
        <div class="report-chart-heading"><div><p class="eyebrow">RIWAYAT PASIEN</p><h2>Distribusi Lama Baru</h2><p class="muted">Kunjungan pertama pasien dalam seluruh riwayat dan kunjungan berikutnya.</p></div><span class="chart-legend"><i class="legend-swatch legend-blue"></i> Baru <i class="legend-swatch legend-yellow"></i> Lama</span></div>
        <div class="chart-canvas-wrap"><canvas data-chart="newOld" role="img" aria-label="Grafik kunjungan pasien baru dan lama"></canvas></div>
        <details class="report-details"><summary>Lihat tabel rincian</summary><div class="table-scroll"><table class="data-table"><thead><tr><th>Bulan</th><th>Baru</th><th>Lama</th></tr></thead><tbody><?php foreach ($report['new_old']['labels'] as $index => $label): ?><tr><td><?= e($label) ?></td><td><?= number_format($report['new_old']['series']['Baru'][$index], 0, ',', '.') ?></td><td><?= number_format($report['new_old']['series']['Lama'][$index], 0, ',', '.') ?></td></tr><?php endforeach; ?></tbody></table></div></details>
    </article>
    <article class="panel report-chart-card">
        <div class="report-chart-heading"><div><p class="eyebrow">DISPOSISI SELESAI</p><h2>Distribusi IGD Ranap</h2><p class="muted">Persentase per bulan; penyebut hanya Pulang + Rawat Inap yang sudah selesai.</p></div><span class="chart-legend"><i class="legend-swatch legend-blue"></i> Pulang <i class="legend-swatch legend-yellow"></i> Rawat Inap</span></div>
        <div class="chart-canvas-wrap"><canvas data-chart="disposition" role="img" aria-label="Grafik disposisi Pulang dan Rawat Inap"></canvas></div>
        <p class="report-note">Kunjungan yang dikecualikan dari penyebut pada periode ini: <strong><?= number_format($report['disposition']['excluded'], 0, ',', '.') ?></strong>. Tidak ada data ditampilkan sebagai nilai nol pada grafik.</p>
        <details class="report-details"><summary>Lihat tabel rincian jumlah dan persentase</summary><div class="table-scroll"><table class="data-table"><thead><tr><th>Bulan</th><th>Pulang</th><th>Rawat Inap</th></tr></thead><tbody><?php foreach ($report['disposition']['labels'] as $index => $label): ?><tr><td><?= e($label) ?></td><?php foreach (['Pulang', 'Rawat Inap'] as $type): ?><td><?php $count = $report['disposition']['series'][$type][$index]; $percentage = $report['disposition']['percentages'][$type][$index]; ?><?php if ($percentage === null): ?>Tidak ada data<?php else: ?><?= number_format($count, 0, ',', '.') ?> (<?= number_format($percentage, 1, ',', '.') ?>%)<?php endif; ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div></details>
    </article>
</section>
<script id="statistics-chart-data" type="application/json"><?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
<script src="assets/js/report-charts.js" defer></script>
<?php require __DIR__ . '/../layout/footer.php'; ?>
