<?php
if (!defined('IGD_BOOTSTRAPPED')) { http_response_code(404); exit; }
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#203b37">
    <title><?= $newScreen ? 'Layar Antrian Baru' : 'Layar Antrian' ?> · IGD</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <link rel="stylesheet" href="assets/css/design-system.css">
</head>
<body class="tv-body <?= $newScreen ? 'tv-new-body' : 'tv-compact-body' ?>" data-queue-poll="<?= e(url('antrian-json')) ?>">
<main class="tv-shell">
    <header><strong>SIMRS IGD · INSTALASI GAWAT DARURAT</strong><span id="tv-clock"></span></header>
    <section class="tv-current">
        <p>NOMOR DIPANGGIL</p>
        <div id="tv-number"><?= e($current['ticket'] ?? '—') ?></div>
        <strong id="tv-counter"><?= isset($current['counter']) ? 'LOKET ' . (int)$current['counter'] : 'MENUNGGU PANGGILAN' ?></strong>
    </section>
    <?php if ($newScreen): ?>
        <section class="tv-recent">
            <h2>Tiga panggilan terakhir</h2>
            <ol id="tv-recent-list">
                <?php foreach ($recent as $call): ?>
                    <li data-event-id="<?= (int)$call['event_id'] ?>"><span><?= e($call['ticket']) ?></span><strong><?= $call['counter'] ? 'Loket ' . (int)$call['counter'] : '—' ?></strong></li>
                <?php endforeach; ?>
            </ol>
        </section>
    <?php endif; ?>
    <div class="tv-bottom">
        <span>Antrean administrasi • bukan prioritas medis</span>
        <button type="button" id="tv-refresh">Perbarui</button>
        <?php if ($newScreen): ?><button type="button" id="tv-sound" aria-pressed="false">Aktifkan Suara</button><?php endif; ?>
    </div>
    <p class="tv-sync" id="tv-sync"><?= !empty($queueError) ? 'Data antrean sementara tidak tersedia.' : 'Memuat data antrean…' ?></p>
</main>
<script src="assets/js/queue-tv.js" defer></script>
</body>
</html>
