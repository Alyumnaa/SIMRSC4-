<?php if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') { http_response_code(404); exit; } $title = 'Metode tidak diizinkan • SIMRS'; require __DIR__ . '/../layout/header.php'; ?>
<section class="empty-state panel"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><h1>Metode tidak diizinkan</h1><p>Gunakan formulir yang tersedia untuk membuka halaman ini.</p><a class="btn btn-primary" href="<?= e(url('ruangan')) ?>">Ke ruangan IGD</a></section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
