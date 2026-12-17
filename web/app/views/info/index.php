<?php
if (!defined('IGD_BOOTSTRAPPED')) { http_response_code(404); exit; }

$title = 'Informasi Aplikasi • SIMRS IGD';
$activeTitle = 'Informasi Aplikasi';
$activePage = 'informasi';
require __DIR__ . '/../layout/header.php';
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">INFORMASI</p>
        <h1>Sistem Informasi Manajemen Rumah Sakit</h1>
        <p class="muted">Modul Instalasi Gawat Darurat</p>
    </div>
</section>
<section class="panel app-information">
    <h2>Modul IGD</h2>
    <p>Aplikasi menyatukan pemantauan ruangan, triase, pencatatan pemeriksaan, layanan ambulans, antrean, histori kunjungan, dan laporan.</p>
    <p>Hak akses menyesuaikan peran petugas. Aktivitas pelayanan dan perubahan data tercatat pada aplikasi.</p>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
