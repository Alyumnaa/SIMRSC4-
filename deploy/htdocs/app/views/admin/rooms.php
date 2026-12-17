<?php
if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$title = 'Master Ruangan • SIMRS';
$activeTitle = 'Master Ruangan';
$activePage = 'master-ruangan';
require __DIR__ . '/../layout/header.php';
?>
<section class="page-heading">
    <div><p class="eyebrow">ADMINISTRASI SISTEM</p><h1>Master Ruangan IGD</h1><p class="muted">Menonaktifkan ruangan menyembunyikannya dari penempatan baru tanpa menghapus histori.</p></div>
</section>
<section class="panel detail-section">
    <div class="section-title"><div><span class="section-index">01</span><h2>Tambah ruangan</h2></div></div>
    <form method="post" action="<?= e(url('master-ruangan-simpan')) ?>" class="form-grid admin-create-form">
        <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="room_id" value="0">
        <div class="field"><label for="new-room-code">Kode <span class="required">*</span></label><input class="form-control" id="new-room-code" name="code" maxlength="32" pattern="[A-Za-z0-9\-]{1,32}" required></div>
        <div class="field"><label for="new-room-name">Nama ruangan <span class="required">*</span></label><input class="form-control" id="new-room-name" name="name" maxlength="100" required></div>
        <div class="field"><label for="new-room-order">Urutan <span class="required">*</span></label><input class="form-control" id="new-room-order" name="display_order" type="number" min="1" max="999" required></div>
        <div class="field"><label for="new-room-capacity">Kapasitas <span class="muted">(opsional)</span></label><input class="form-control" id="new-room-capacity" name="capacity" type="number" min="1" max="65535"></div>
        <div class="field-span-2 form-submit-row"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Ruangan</button></div>
    </form>
</section>
<section class="panel table-panel">
    <div class="table-heading"><strong><?= count($rooms) ?> ruangan</strong><span>Ruangan berpenghuni tidak dapat dinonaktifkan.</span></div>
    <div class="table-scroll">
        <table class="data-table room-admin-table">
            <thead><tr><th>Kode</th><th>Nama</th><th>Urutan</th><th>Kapasitas</th><th>Pasien aktif</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($rooms as $room): ?>
                    <tr>
                        <td colspan="6">
                            <form method="post" action="<?= e(url('master-ruangan-simpan')) ?>" class="room-edit-row">
                                <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                                <input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
                                <div><label class="visually-hidden" for="room-code-<?= (int) $room['id'] ?>">Kode</label><input class="form-control form-control-sm" id="room-code-<?= (int) $room['id'] ?>" name="code" maxlength="32" value="<?= e($room['code']) ?>" required></div>
                                <div><label class="visually-hidden" for="room-name-<?= (int) $room['id'] ?>">Nama ruangan</label><input class="form-control form-control-sm" id="room-name-<?= (int) $room['id'] ?>" name="name" maxlength="100" value="<?= e($room['name']) ?>" required></div>
                                <div><label class="visually-hidden" for="room-order-<?= (int) $room['id'] ?>">Urutan</label><input class="form-control form-control-sm" id="room-order-<?= (int) $room['id'] ?>" name="display_order" type="number" min="1" max="999" value="<?= (int) $room['display_order'] ?>" required></div>
                                <div><label class="visually-hidden" for="room-capacity-<?= (int) $room['id'] ?>">Kapasitas</label><input class="form-control form-control-sm" id="room-capacity-<?= (int) $room['id'] ?>" name="capacity" type="number" min="1" max="65535" value="<?= e($room['capacity'] ?? '') ?>" placeholder="—"></div>
                                <div class="room-admin-count"><?= (int) $room['active_count'] ?> pasien</div>
                                <div><span class="status-pill <?= (int) $room['is_active'] === 1 ? '' : 'status-inactive' ?>"><?= (int) $room['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></div>
                                <div><button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-save" aria-hidden="true"></i> Simpan</button></div>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="<?= e(url('master-ruangan-status')) ?>" class="inline-form">
                                <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                                <input type="hidden" name="room_id" value="<?= (int) $room['id'] ?>">
                                <input type="hidden" name="is_active" value="<?= (int) $room['is_active'] === 1 ? '0' : '1' ?>">
                                <button class="btn btn-sm <?= (int) $room['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-primary' ?>" type="submit" <?= (int) $room['active_count'] > 0 && (int) $room['is_active'] === 1 ? 'disabled title="Masih ada pasien aktif di ruangan"' : '' ?>>
                                    <?= (int) $room['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
