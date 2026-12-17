<?php if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') { http_response_code(404); exit; } $title = 'Halaman tidak ditemukan • SIMRS'; require __DIR__ . '/../layout/header.php'; ?>
<section class="empty-state panel"><i class="bi bi-search" aria-hidden="true"></i><h1>Halaman tidak ditemukan</h1><p>Alamat yang diminta tidak tersedia.</p><a class="btn btn-primary" href="<?= e(url('ruangan')) ?>">Ke ruangan IGD</a></section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
