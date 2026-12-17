<?php if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') { http_response_code(404); exit; } $title = 'Akses ditolak • SIMRS'; require __DIR__ . '/../layout/header.php'; ?>
<section class="empty-state panel"><i class="bi bi-shield-lock" aria-hidden="true"></i><h1>Akses ditolak</h1><p>Akun Anda tidak memiliki izin untuk tindakan ini.</p><a class="btn btn-primary" href="<?= e(url('ruangan')) ?>">Kembali ke ruangan</a></section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
