<?php
if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$title = 'Masuk • SIMRS IGD';
$activeTitle = 'Masuk';
$activePage = 'login';
require __DIR__ . '/../layout/header.php';
?>
<section class="login-layout" aria-label="Masuk ke Sistem Informasi Manajemen Rumah Sakit">
    <div class="login-story">
        <a class="login-brand" href="<?= e(url('login')) ?>" aria-label="SIMRS Modul IGD">
            <img src="assets/img/simrs-igd-mark.svg" width="48" height="48" alt="">
            <span><strong>SIMRS</strong><small>INSTALASI GAWAT DARURAT</small></span>
        </a>
        <div class="login-story-copy">
            <p class="login-kicker">MODUL INSTALASI GAWAT DARURAT</p>
            <h1>Sistem Informasi Manajemen Rumah Sakit</h1>
            <h2>Instalasi Gawat Darurat</h2>
            <p>Pemantauan alur pelayanan IGD dalam satu sistem informasi terintegrasi.</p>
        </div>
        <img class="login-illustration" src="assets/img/igd-care-illustration.svg" width="620" height="360" alt="">
    </div>
    <div class="login-form-pane">
        <div class="login-card">
            <div class="brand-mark"><i class="bi bi-heart-pulse" aria-hidden="true"></i></div>
            <p class="eyebrow">AKSES PETUGAS</p>
            <h2>Selamat Datang</h2>
            <p class="muted">Silakan masuk untuk melanjutkan.</p>
            <form method="post" action="<?= e(url('login-submit')) ?>" class="form-stack login-form" data-login-form>
            <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                <div class="login-field">
                    <label for="username">Nama pengguna</label>
                    <div class="login-input-wrap"><i class="bi bi-person" aria-hidden="true"></i><input class="form-control" id="username" name="username" type="text" autocomplete="username" maxlength="80" required autofocus></div>
                </div>
                <div class="login-field">
                    <label for="password">Kata sandi</label>
                    <div class="login-input-wrap login-password-wrap">
                        <i class="bi bi-lock" aria-hidden="true"></i>
                        <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" maxlength="4096" required>
                        <button class="password-toggle" type="button" data-password-toggle="password" aria-label="Tampilkan kata sandi" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                </div>
                <button class="btn btn-primary btn-block login-submit" type="submit">
                    <span data-login-submit-label><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Masuk</span>
                    <span data-login-loading hidden><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Memproses…</span>
                </button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
