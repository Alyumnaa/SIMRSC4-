<?php
if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$currentUser = Auth::user();
$headerNow = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
$roleNames = [
    'admin' => 'Administrator IGD',
    'administrasi' => 'Petugas Administrasi',
    'perawat' => 'Perawat IGD',
    'dokter' => 'Dokter IGD',
    'kepala_igd' => 'Kepala IGD',
    'petugas_ambulans' => 'Petugas Ambulans',
];
$activePage = $activePage ?? '';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#203b37">
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <title><?= e($title ?? 'SIMRS • IGD') ?></title>
    <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/app.css">
    <link rel="stylesheet" href="assets/css/design-system.css">
</head>
<body class="<?= ($activePage ?? '') === 'login' ? 'login-page' : '' ?>">
<header class="topbar">
    <div class="topbar-inner">
        <div class="topbar-context">
            <a class="brand-lockup" href="<?= e(url($currentUser === null ? 'login' : Auth::homePage())) ?>" aria-label="SIMRS Modul IGD">
                <img src="assets/img/simrs-igd-mark.svg" width="40" height="40" alt="">
                <span><strong>SIMRS</strong><small>MODUL IGD</small></span>
            </a>
            <div class="breadcrumb-line" aria-label="Lokasi">
                <span>IGD</span><span class="crumb-divider" aria-hidden="true">/</span>
                <strong><?= e($activeTitle ?? 'Ruangan') ?></strong>
            </div>
        </div>
        <div class="header-meta">
            <time class="header-clock" datetime="<?= e($headerNow->format(DATE_ATOM)) ?>" data-live-clock><?= e(format_datetime($headerNow->format('Y-m-d H:i:s'))) ?></time>
        <?php if ($currentUser !== null): ?>
            <div class="user-actions" aria-label="Akun pengguna">
                <div class="user-identity">
                    <span class="avatar" aria-hidden="true"><?= e(first_character((string) $currentUser['full_name'])) ?></span>
                    <span><strong><?= e($currentUser['full_name']) ?></strong><small class="role-badge"><?= e($roleNames[$currentUser['role']] ?? $currentUser['role']) ?></small></span>
                </div>
                <?php if (Auth::canTriage()): ?>
                    <a class="btn btn-primary" href="<?= e(url('triage')) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> Triage</a>
                <?php endif; ?>
                <form method="post" action="<?= e(url('logout')) ?>" class="inline-form">
                    <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                    <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Keluar</button>
                </form>
            </div>
        <?php endif; ?>
        </div>
    </div>
</header>
<?php if ($currentUser !== null): ?>
    <nav class="section-nav" aria-label="Navigasi IGD">
        <div class="section-nav-inner">
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="section-nav-links">
                <i class="bi bi-list" aria-hidden="true"></i><span>Menu</span>
            </button>
            <div class="nav-links" id="section-nav-links">
            <?php if (Auth::canViewRooms()): ?>
                <a class="nav-item <?= $activePage === 'ruangan' ? 'active' : '' ?>" href="<?= e(url('ruangan')) ?>" <?= $activePage === 'ruangan' ? 'aria-current="page"' : '' ?>><i class="bi bi-hospital" aria-hidden="true"></i> Ruangan IGD</a>
            <?php endif; ?>
            <?php if (Auth::canManageAmbulance()): ?>
                <a class="nav-item <?= $activePage === 'ambulans' ? 'active' : '' ?>" href="<?= e(url('ambulans')) ?>" <?= $activePage === 'ambulans' ? 'aria-current="page"' : '' ?>><i class="bi bi-truck" aria-hidden="true"></i> Ambulans</a>
            <?php endif; ?>
            <?php if (Auth::canViewClinical()): ?>
                <a class="nav-item <?= $activePage === 'histori' ? 'active' : '' ?>" href="<?= e(url('histori')) ?>" <?= $activePage === 'histori' ? 'aria-current="page"' : '' ?>><i class="bi bi-clock-history" aria-hidden="true"></i> Histori Transaksi</a>
            <?php endif; ?>
            <?php if (Auth::canOperateQueue()): ?>
                <details class="nav-dropdown <?= $activePage === 'antrian' ? 'active' : '' ?>">
                    <summary class="nav-item" aria-haspopup="true"><i class="bi bi-ticket-perforated" aria-hidden="true"></i> Antrian <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
                    <div class="nav-dropdown-menu">
                        <a href="<?= e(url('antrian-layar')) ?>" target="_blank" rel="noopener">Layar Antrian</a>
                        <a href="<?= e(url('antrian-mesin')) ?>">Mesin Antrian</a>
                        <a href="<?= e(url('antrian-operator')) ?>">Panggil Pasien Berikutnya</a>
                        <a href="<?= e(url('antrian-list')) ?>">List Semua Antrian</a>
                        <a href="<?= e(url('antrian-layar-baru')) ?>" target="_blank" rel="noopener">Layar Antrian Baru</a>
                    </div>
                </details>
            <?php endif; ?>
            <?php if (Auth::canViewReports()): ?>
                <a class="nav-item <?= $activePage === 'statistik' ? 'active' : '' ?>" href="<?= e(url('statistik')) ?>" <?= $activePage === 'statistik' ? 'aria-current="page"' : '' ?>><i class="bi bi-bar-chart-line" aria-hidden="true"></i> Laporan &amp; Statistik</a>
                <a class="nav-item <?= $activePage === 'morning-report' ? 'active' : '' ?>" href="<?= e(url('morning-report')) ?>" <?= $activePage === 'morning-report' ? 'aria-current="page"' : '' ?>><i class="bi bi-sunrise" aria-hidden="true"></i> Morning Report</a>
            <?php endif; ?>
            <?php if (Auth::isAdmin()): ?>
                <a class="nav-item <?= $activePage === 'pengguna' ? 'active' : '' ?>" href="<?= e(url('pengguna')) ?>" <?= $activePage === 'pengguna' ? 'aria-current="page"' : '' ?>><i class="bi bi-people" aria-hidden="true"></i> Pengguna</a>
                <a class="nav-item <?= $activePage === 'master-ruangan' ? 'active' : '' ?>" href="<?= e(url('master-ruangan')) ?>" <?= $activePage === 'master-ruangan' ? 'aria-current="page"' : '' ?>><i class="bi bi-door-open" aria-hidden="true"></i> Master Ruangan</a>
            <?php endif; ?>
            </div>
        </div>
    </nav>
<?php endif; ?>
<main class="page-shell">
    <?php foreach (($flashes ?? []) as $message): ?>
        <div class="alert alert-<?= e($message['type']) ?>" role="status"><?= e($message['message']) ?></div>
    <?php endforeach; ?>
