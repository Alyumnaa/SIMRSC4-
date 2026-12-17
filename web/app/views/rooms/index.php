<?php
if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$title = 'Ruangan IGD • SIMRS';
$activeTitle = 'Ruangan';
$activePage = 'ruangan';
require __DIR__ . '/../layout/header.php';
$highlight = filter_var($_GET['highlight'] ?? null, FILTER_VALIDATE_INT);
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">PEMANTAUAN PASIEN</p>
        <h1>Ruangan IGD</h1>
        <p class="muted">Daftar kunjungan aktif dikelompokkan berdasarkan lokasi pasien saat ini.</p>
    </div>
</section>
<section class="panel search-panel" aria-label="Cari pasien">
    <form method="get" action="index.php" class="search-form">
        <input type="hidden" name="page" value="ruangan">
        <label class="visually-hidden" for="room-search">Cari pasien atau nomor RM</label>
        <i class="bi bi-search search-icon" aria-hidden="true"></i>
        <input class="form-control search-input" id="room-search" name="q" value="<?= e($search) ?>" placeholder="Cari pasien atau nomor RM" autocomplete="off">
        <?php if ($search !== ''): ?><a class="btn btn-outline-secondary" href="<?= e(url('ruangan', ['empty' => $includeEmpty ? '1' : '0'])) ?>">Hapus</a><?php endif; ?>
        <button class="btn btn-primary" type="submit">Cari</button>
    </form>
    <form method="get" action="index.php" class="empty-toggle">
        <input type="hidden" name="page" value="ruangan">
        <label><input type="checkbox" name="empty" value="1" <?= $includeEmpty ? 'checked' : '' ?>> Tampilkan ruangan kosong</label>
        <?php if ($search !== ''): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>
        <button class="btn btn-link btn-small" type="submit">Terapkan</button>
    </form>
</section>

<?php if ($rooms === []): ?>
    <section class="empty-state panel">
        <i class="bi bi-person-search" aria-hidden="true"></i>
        <h2><?= $search !== '' ? 'Tidak ada pasien yang cocok' : 'Belum ada kunjungan aktif' ?></h2>
        <p><?= $search !== '' ? 'Periksa ejaan nama atau nomor rekam medis.' : 'Kunjungan baru yang disimpan melalui triase akan muncul di sini.' ?></p>
        <?php if ($search !== ''): ?><a class="btn btn-outline-secondary" href="<?= e(url('ruangan')) ?>">Tampilkan semua ruangan</a><?php endif; ?>
    </section>
<?php else: ?>
    <div class="room-list">
        <?php foreach ($rooms as $room): ?>
            <?php $roomVisits = $visitsByRoom[(int) $room['id']] ?? []; ?>
            <?php $isOpen = $search !== '' || (isset($_GET['room']) && (int) $_GET['room'] === (int) $room['id']); ?>
            <details class="room-group panel" <?= $isOpen ? 'open' : '' ?>>
                <summary>
                    <span class="room-summary-main"><i class="bi bi-chevron-right room-chevron" aria-hidden="true"></i><strong><?= e($room['name']) ?></strong></span>
                    <span class="room-count"><?= count($roomVisits) ?> pasien aktif</span>
                </summary>
                <?php if ($roomVisits === []): ?>
                    <p class="room-empty">Belum ada pasien di ruangan ini.</p>
                <?php else: ?>
                    <div class="patient-grid">
                        <?php foreach ($roomVisits as $index => $visit): ?>
                            <?php $isHighlighted = $highlight !== false && (int) $visit['id'] === $highlight; ?>
                            <article class="patient-card patient-card-priority-<?= e(strtolower((string) $visit['triage_category'])) ?> <?= $isHighlighted ? 'patient-card-highlight' : '' ?>">
                                <div class="patient-card-top">
                                    <span class="patient-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                    <span class="priority priority-<?= e(strtolower((string) $visit['triage_category'])) ?>"><?= e($visit['triage_category']) ?></span>
                                    <span class="status-pill">Aktif</span>
                                </div>
                                <h2><?= e($visit['full_name']) ?></h2>
                                <p class="patient-mrn"><?= e($visit['medical_record_number']) ?> <span>·</span> <?= $visit['sex'] === 'L' ? 'Laki-laki' : 'Perempuan' ?> <span>·</span> <?= age_on($visit['date_of_birth'], $visit['admitted_at']) ?? '—' ?> th</p>
                                <dl class="patient-meta">
                                    <div><dt>Masuk</dt><dd><?= e(format_datetime($visit['admitted_at'])) ?></dd></div>
                                    <div><dt>Update terakhir</dt><dd><?= e(format_datetime($visit['updated_at'])) ?></dd></div>
                                    <div><dt>Nomor kunjungan</dt><dd><?= e($visit['visit_number']) ?></dd></div>
                                </dl>
                                <div class="patient-actions">
                                    <?php if (Auth::canViewClinical()): ?>
                                        <a class="btn btn-primary" href="<?= e(url('pemeriksaan', ['id' => (int) $visit['id']])) ?>"><i class="bi bi-clipboard2-pulse" aria-hidden="true"></i> Pemeriksaan</a>
                                    <?php endif; ?>
                                    <button class="btn btn-sm <?= $visit['confirmed_at'] !== null ? 'btn-outline-secondary' : 'btn-outline-primary' ?>"
                                            type="button" data-open-dialog="file-confirm-<?= (int) $visit['id'] ?>">
                                        <i class="bi <?= $visit['confirmed_at'] !== null ? 'bi-check-circle-fill' : 'bi-file-earmark-check' ?>" aria-hidden="true"></i>
                                        File RM: <?= $visit['confirmed_at'] !== null ? 'Sudah dikonfirmasi' : 'Konfirmasi File' ?>
                                    </button>
                                </div>
                                <dialog id="file-confirm-<?= (int) $visit['id'] ?>" class="simrs-dialog">
                                    <div class="dialog-heading"><h2>Konfirmasi File Rekam Medis</h2><button class="btn btn-sm btn-outline-secondary" type="button" data-close-dialog aria-label="Tutup">Tutup</button></div>
                                    <dl class="dialog-summary">
                                        <div><dt>Nama pasien</dt><dd><?= e($visit['full_name']) ?></dd></div>
                                        <div><dt>Nomor RM</dt><dd><?= e($visit['medical_record_number']) ?></dd></div>
                                        <div><dt>Nomor kunjungan</dt><dd><?= e($visit['visit_number']) ?></dd></div>
                                        <div><dt>Status berkas</dt><dd><?= $visit['confirmed_at'] === null ? 'Belum dikonfirmasi' : 'Sudah dikonfirmasi' ?></dd></div>
                                        <div><dt>Nama petugas</dt><dd><?= e($visit['confirmer_name'] ?? (Auth::canConfirmFile() ? Auth::user()['full_name'] : '—')) ?></dd></div>
                                        <div><dt>Tanggal dan jam</dt><dd><?= e(format_datetime($visit['confirmed_at'])) ?></dd></div>
                                        <div><dt>Catatan</dt><dd><?= e($visit['confirmation_note'] ?? '—') ?></dd></div>
                                    </dl>
                                    <?php if ($visit['confirmed_at'] === null && Auth::canConfirmFile()): ?>
                                        <form method="post" action="<?= e(url('konfirmasi-rm')) ?>" class="form-stack">
                                            <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                                            <input type="hidden" name="visit_id" value="<?= (int) $visit['id'] ?>">
                                            <input type="hidden" name="return_to" value="ruangan">
                                            <div class="field"><label for="file-note-<?= (int) $visit['id'] ?>">Catatan <span class="muted">(opsional)</span></label><textarea class="form-control" id="file-note-<?= (int) $visit['id'] ?>" name="note" rows="2" maxlength="1000"></textarea></div>
                                            <div class="form-submit-row"><button class="btn btn-outline-secondary" type="button" data-close-dialog>Batal</button><button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Simpan konfirmasi</button></div>
                                        </form>
                                    <?php else: ?>
                                        <p class="muted"><?= $visit['confirmed_at'] !== null ? e($visit['confirmation_note'] ?: 'Tidak ada catatan. Tidak ada dokumen medis yang diunggah.') : 'Konfirmasi hanya dapat dilakukan petugas administrasi atau admin.' ?></p>
                                    <?php endif; ?>
                                </dialog>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </details>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
