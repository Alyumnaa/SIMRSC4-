<?php
if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$title = 'Pengguna • SIMRS';
$activeTitle = 'Pengguna';
$activePage = 'pengguna';
require __DIR__ . '/../layout/header.php';
$roleNames = [
    'admin' => 'Administrator IGD',
    'administrasi' => 'Petugas Administrasi',
    'perawat' => 'Perawat IGD',
    'dokter' => 'Dokter IGD',
    'kepala_igd' => 'Kepala IGD',
    'petugas_ambulans' => 'Petugas Ambulans',
];
?>
<section class="page-heading">
    <div><p class="eyebrow">ADMINISTRASI SISTEM</p><h1>Pengelolaan Pengguna</h1><p class="muted">Akun yang dinonaktifkan kehilangan akses pada permintaan berikutnya.</p></div>
</section>
<section class="panel detail-section">
    <div class="section-title"><div><span class="section-index">01</span><h2>Tambah akun</h2></div><span class="field-hint">Sandi di-hash, tidak ditampilkan kembali atau ditulis ke audit.</span></div>
    <form method="post" action="<?= e(url('pengguna-simpan')) ?>" class="form-grid admin-create-form">
        <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
        <div class="field"><label for="new-username">Nama pengguna <span class="required">*</span></label><input class="form-control" id="new-username" name="username" minlength="3" maxlength="80" pattern="[A-Za-z0-9._\-]{3,80}" autocomplete="off" required></div>
        <div class="field"><label for="new-full-name">Nama tampilan <span class="required">*</span></label><input class="form-control" id="new-full-name" name="full_name" maxlength="150" required></div>
        <div class="field"><label for="new-role">Peran <span class="required">*</span></label><select class="form-select" id="new-role" name="role" required><?php foreach ($roleNames as $role => $label): ?><option value="<?= e($role) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="new-password">Kata sandi awal <span class="required">*</span></label><input class="form-control" id="new-password" name="password" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required><small class="form-text">Minimal 12 karakter. Berikan secara privat kepada pemilik akun.</small></div>
        <div class="field-span-2 form-submit-row"><button class="btn btn-primary" type="submit"><i class="bi bi-person-plus" aria-hidden="true"></i> Buat akun</button></div>
    </form>
</section>

<section class="panel table-panel">
    <div class="table-heading"><strong>Akun yang terdaftar</strong><span>Gunakan nonaktifkan, jangan hapus akun yang mempunyai jejak audit.</span></div>
    <div class="table-scroll">
        <table class="data-table">
            <thead><tr><th>Nama</th><th>Nama pengguna</th><th>Peran</th><th>Status</th><th>Login terakhir</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= e($user['full_name']) ?></td>
                        <td><?= e($user['username']) ?></td>
                        <td><?= e($roleNames[$user['role']] ?? $user['role']) ?></td>
                        <td><span class="status-pill <?= (int) $user['is_active'] === 1 ? '' : 'status-inactive' ?>"><?= (int) $user['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td><?= e(format_datetime($user['last_login_at'])) ?></td>
                        <td>
                            <div class="admin-actions">
                                <form method="post" action="<?= e(url('pengguna-status')) ?>" class="inline-form">
                                    <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                    <input type="hidden" name="is_active" value="<?= (int) $user['is_active'] === 1 ? '0' : '1' ?>">
                                    <button class="btn btn-sm <?= (int) $user['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-primary' ?>" type="submit" <?= (int) $user['id'] === (int) Auth::user()['id'] ? 'disabled title="Akun yang sedang digunakan tidak dapat dinonaktifkan"' : '' ?>>
                                        <i class="bi <?= (int) $user['is_active'] === 1 ? 'bi-person-slash' : 'bi-person-check' ?>" aria-hidden="true"></i>
                                        <?= (int) $user['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                    </button>
                                </form>
                                <details class="inline-details">
                                    <summary class="btn btn-sm btn-outline-secondary"><i class="bi bi-key" aria-hidden="true"></i> Atur sandi</summary>
                                    <form method="post" action="<?= e(url('pengguna-sandi')) ?>" class="password-reset-form">
                                        <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                                        <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                        <label class="visually-hidden" for="reset-password-<?= (int) $user['id'] ?>">Kata sandi baru untuk <?= e($user['username']) ?></label>
                                        <input class="form-control form-control-sm" id="reset-password-<?= (int) $user['id'] ?>" type="password" name="password" minlength="12" maxlength="4096" autocomplete="new-password" placeholder="Minimal 12 karakter" required>
                                        <button class="btn btn-sm btn-primary" type="submit">Simpan sandi</button>
                                    </form>
                                </details>
                                <details class="inline-details">
                                    <summary class="btn btn-sm btn-outline-secondary"><i class="bi bi-person-gear" aria-hidden="true"></i> Profil/peran</summary>
                                    <form method="post" action="<?= e(url('pengguna-perbarui')) ?>" class="password-reset-form user-profile-form">
                                        <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                                        <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                        <label class="visually-hidden" for="user-name-<?= (int) $user['id'] ?>">Nama tampilan</label>
                                        <input class="form-control form-control-sm" id="user-name-<?= (int) $user['id'] ?>" type="text" name="full_name" maxlength="150" value="<?= e($user['full_name']) ?>" required>
                                        <label class="visually-hidden" for="user-role-<?= (int) $user['id'] ?>">Peran</label>
                                        <select class="form-select form-select-sm" id="user-role-<?= (int) $user['id'] ?>" name="role" required><?php foreach ($roleNames as $role => $label): ?><option value="<?= e($role) ?>" <?= $user['role'] === $role ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
                                        <button class="btn btn-sm btn-primary" type="submit">Simpan profil</button>
                                    </form>
                                </details>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
