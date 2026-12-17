<?php
if (!defined('IGD_BOOTSTRAPPED') && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$title = 'Pemeriksaan • SIMRS';
$activeTitle = 'Pemeriksaan';
$activePage = '';
require __DIR__ . '/../layout/header.php';
$latest = $examinations[0] ?? null;
$role = Auth::user()['role'] ?? '';
$nowLocal = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
?>
<section class="page-heading">
    <div>
        <p class="eyebrow"><?= $visit['status'] === 'active' ? 'KUNJUNGAN AKTIF' : 'KUNJUNGAN SELESAI' ?></p>
        <h1>Pemeriksaan</h1>
        <p class="muted"><?= e($visit['visit_number']) ?> · Masuk <?= e(format_datetime($visit['admitted_at'])) ?></p>
    </div>
    <div class="detail-heading-actions">
        <button class="btn btn-outline-secondary" type="button" onclick="window.print()"><i class="bi bi-printer" aria-hidden="true"></i> Cetak ringkasan</button>
        <a class="btn btn-outline-secondary" href="<?= e(url('histori', ['q' => $visit['visit_number']])) ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Histori transaksi</a>
    </div>
</section>

<div class="detail-tabs" role="tablist" aria-label="Bagian detail kunjungan">
    <button id="tab-identity" type="button" role="tab" aria-controls="identity-section" aria-selected="true" tabindex="0" data-detail-tab="identity-section">Identitas Pasien</button>
    <button id="tab-triage" type="button" role="tab" aria-controls="triage-section" aria-selected="false" tabindex="-1" data-detail-tab="triage-section">Hasil Triase</button>
    <button id="tab-examination" type="button" role="tab" aria-controls="examination-section" aria-selected="false" tabindex="-1" data-detail-tab="examination-section">Pemeriksaan Medis</button>
    <button id="tab-actions" type="button" role="tab" aria-controls="actions-section" aria-selected="false" tabindex="-1" data-detail-tab="actions-section">Tindakan Medis</button>
    <button id="tab-timeline" type="button" role="tab" aria-controls="timeline-section" aria-selected="false" tabindex="-1" data-detail-tab="timeline-section">Kronologi</button>
</div>

<section id="identity-section" class="panel visit-summary" role="tabpanel" aria-labelledby="tab-identity" tabindex="0" data-detail-panel>
    <div class="section-title"><div><span class="section-index">ID</span><h2>Identitas Pasien</h2></div></div>
    <div class="summary-patient">
        <span class="avatar" aria-hidden="true"><i class="bi bi-person" aria-hidden="true"></i></span>
        <div><h2><?= e($visit['full_name']) ?></h2><p><?= e($visit['medical_record_number']) ?> · <?= $visit['sex'] === 'L' ? 'Laki-laki' : 'Perempuan' ?> · <?= age_on($visit['date_of_birth'], $visit['admitted_at']) ?? '—' ?> th</p></div>
        <span class="priority priority-<?= e(strtolower((string) $visit['triage_category'])) ?>"><?= e($visit['triage_category']) ?></span>
        <span class="status-pill <?= $visit['status'] === 'completed' ? 'status-completed' : '' ?>"><?= $visit['status'] === 'active' ? 'Aktif' : 'Selesai' ?></span>
    </div>
    <div class="summary-grid">
        <div><span>Nomor kunjungan</span><strong><?= e($visit['visit_number']) ?></strong></div>
        <div><span>Tanggal lahir</span><strong><?= e($visit['date_of_birth'] ?? '—') ?></strong></div>
        <div><span>Tanggal dan jam masuk</span><strong><?= e(format_datetime($visit['admitted_at'])) ?></strong></div>
        <div><span>Alamat</span><strong><?= e($visit['address'] ?: '—') ?></strong></div>
        <div><span>Ruangan saat ini/terakhir</span><strong><?= e($visit['current_room_name']) ?></strong></div>
        <div><span>Dokter pemeriksa</span><strong><?= e($doctorExaminerName ?? 'Belum ada pemeriksaan dokter') ?></strong></div>
        <div><span>Keluhan utama</span><strong><?= e($visit['chief_complaint']) ?></strong></div>
        <div><span>Cara kedatangan</span><strong><?= e($visit['arrival_method']) ?></strong></div>
        <div><span>Petugas triase</span><strong><?= e($visit['creator_name'] ?? '—') ?></strong></div>
        <?php if ($visit['status'] === 'completed'): ?>
            <div><span>Disposisi</span><strong><?= e($visit['disposition']) ?></strong></div>
            <div><span>Waktu keluar</span><strong><?= e(format_datetime($visit['discharged_at'])) ?></strong></div>
            <div><span>Diagnosis akhir</span><strong><?= e($visit['final_diagnosis'] ?? '—') ?></strong></div>
            <div><span>Kondisi terakhir</span><strong><?= e($visit['last_condition'] ?? '—') ?></strong></div>
            <div><span>Dokter penanggung jawab</span><strong><?= e($visit['responsible_doctor_name'] ?? '—') ?></strong></div>
            <?php if ($visit['disposition'] === 'Rawat Inap'): ?>
                <div><span>Ruangan tujuan</span><strong><?= e($visit['destination_room_name'] ?? $visit['current_room_name']) ?></strong></div>
            <?php elseif ($visit['disposition'] === 'Rujuk'): ?>
                <div><span>Rumah sakit tujuan</span><strong><?= e($visit['referral_hospital'] ?? '—') ?></strong></div>
            <?php endif; ?>
            <?php if ($visit['completion_note'] !== null && $visit['completion_note'] !== ''): ?>
                <div class="summary-span"><span>Catatan penyelesaian</span><strong><?= nl2br(e($visit['completion_note'])) ?></strong></div>
            <?php endif; ?>
            <?php if ($visit['follow_up_note'] !== null && $visit['follow_up_note'] !== ''): ?>
                <div class="summary-span"><span>Tindak lanjut</span><strong><?= nl2br(e($visit['follow_up_note'])) ?></strong></div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<section id="triage-section" class="panel detail-section" role="tabpanel" aria-labelledby="tab-triage" tabindex="0" data-detail-panel>
    <div class="section-title"><div><span class="section-index">01</span><h2>Triase dan berkas RM</h2></div></div>
    <?php if ($triage === null): ?>
        <p class="muted">Data triase belum tersedia.</p>
    <?php else: ?>
        <div class="summary-grid triage-meta">
            <div><span>Keluhan utama</span><strong><?= e($visit['chief_complaint']) ?></strong></div>
            <div><span>Kategori triase</span><strong><?= e($visit['triage_category']) ?></strong></div>
            <div><span>Waktu triase</span><strong><?= e(format_datetime($triage['recorded_at'])) ?></strong></div>
            <div><span>Petugas triase</span><strong><?= e($triage['recorder_name'] ?? '—') ?></strong></div>
        </div>
        <div class="vital-summary">
            <?php foreach ([
                'Tekanan darah' => $triage['blood_pressure'] === null ? null : $triage['blood_pressure'] . ' mmHg',
                'Nadi' => $triage['pulse'] === null ? null : $triage['pulse'] . ' x/menit',
                'Frekuensi napas' => $triage['respiratory_rate'] === null ? null : $triage['respiratory_rate'] . ' x/menit',
                'Suhu' => $triage['temperature'] === null ? null : $triage['temperature'] . ' °C',
                'SpO₂' => $triage['spo2'] === null ? null : $triage['spo2'] . '%',
            ] as $label => $value): ?>
                <div><span><?= e($label) ?></span><strong><?= e($value ?? '—') ?></strong></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="confirmation-row">
        <?php if ($confirmation !== null): ?>
            <span class="confirmed-text"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Status: Sudah dikonfirmasi oleh <strong><?= e($confirmation['confirmer_name'] ?? 'Petugas IGD') ?></strong> pada <?= e(format_datetime($confirmation['confirmed_at'])) ?>. <?= e($confirmation['note'] ?? '') ?></span>
            <?php if (Auth::canConfirmFile()): ?><button class="btn btn-outline-secondary btn-sm" type="button" data-open-dialog="file-confirm-dialog"><i class="bi bi-eye" aria-hidden="true"></i> Lihat status file</button><?php endif; ?>
        <?php else: ?>
            <span class="muted">Status berkas RM: Belum dikonfirmasi. Tidak ada dokumen asli yang disimpan.</span>
            <?php if (Auth::canConfirmFile() && $visit['status'] === 'active'): ?>
                <button class="btn btn-outline-primary btn-sm" type="button" data-open-dialog="file-confirm-dialog"><i class="bi bi-file-earmark-check" aria-hidden="true"></i> Konfirmasi File</button>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php if ($canConfirmFile): ?>
        <dialog id="file-confirm-dialog" class="simrs-dialog">
            <div class="dialog-heading"><h2>Konfirmasi File Rekam Medis</h2><button class="btn btn-sm btn-outline-secondary" type="button" data-close-dialog aria-label="Tutup">Tutup</button></div>
            <dl class="dialog-summary">
                <div><dt>Nama pasien</dt><dd><?= e($visit['full_name']) ?></dd></div>
                <div><dt>Nomor RM</dt><dd><?= e($visit['medical_record_number']) ?></dd></div>
                <div><dt>Nomor kunjungan</dt><dd><?= e($visit['visit_number']) ?></dd></div>
                <div><dt>Status berkas</dt><dd><?= $confirmation === null ? 'Belum dikonfirmasi' : 'Sudah dikonfirmasi' ?></dd></div>
                <div><dt>Nama petugas</dt><dd><?= e($confirmation['confirmer_name'] ?? Auth::user()['full_name']) ?></dd></div>
                <div><dt>Tanggal dan jam</dt><dd><?= e(format_datetime($confirmation['confirmed_at'] ?? null)) ?></dd></div>
            </dl>
            <?php if ($confirmation === null): ?>
                <form method="post" action="<?= e(url('konfirmasi-rm')) ?>" class="form-stack">
                    <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                    <input type="hidden" name="visit_id" value="<?= (int) $visit['id'] ?>">
                    <div class="field"><label for="confirmation-note">Catatan <span class="muted">(opsional)</span></label><textarea class="form-control" id="confirmation-note" name="note" rows="3" maxlength="1000"></textarea></div>
                    <div class="form-submit-row"><button class="btn btn-outline-secondary" type="button" data-close-dialog>Batal</button><button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Simpan konfirmasi</button></div>
                </form>
            <?php else: ?>
                <p class="muted"><?= e($confirmation['note'] ?: 'Tidak ada catatan.') ?></p>
            <?php endif; ?>
        </dialog>
    <?php endif; ?>
</section>

<section id="timeline-section" class="panel detail-section" role="tabpanel" aria-labelledby="tab-timeline" tabindex="0" data-detail-panel>
    <div class="section-title"><div><span class="section-index">02</span><h2>Kronologi pelayanan</h2></div><span class="field-hint">Semua peristiwa diurutkan menurut waktu</span></div>
    <?php if ($timelineEvents === []): ?>
        <p class="muted">Belum ada riwayat pelayanan.</p>
    <?php else: ?>
        <ol class="timeline">
            <?php foreach ($timelineEvents as $event): ?>
                <li><span class="timeline-dot" aria-hidden="true"></span><div class="timeline-content">
                    <strong><?= e($event['title']) ?></strong>
                    <span><?= e(format_datetime($event['at'])) ?> · <?= e($event['user']) ?></span>
                    <?php if ($event['detail'] !== ''): ?><span><?= e($event['detail']) ?></span><?php endif; ?>
                </div></li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
    <div class="section-title movement-heading"><div><span class="section-index">03</span><h2>Riwayat ruangan</h2></div><span class="field-hint">Lokasi awal dan semua perpindahan</span></div>
    <?php if ($transfers === []): ?>
        <p class="muted">Belum ada riwayat penempatan.</p>
    <?php else: ?>
        <ol class="timeline">
            <?php foreach ($transfers as $transfer): ?>
                <li>
                    <span class="timeline-dot" aria-hidden="true"></span>
                    <div class="timeline-content">
                        <strong><?= $transfer['from_room'] === null ? 'Penempatan awal' : e($transfer['from_room']) . ' → ' . e($transfer['to_room']) ?></strong>
                        <?php if ($transfer['from_room'] === null): ?><span class="timeline-destination"><?= e($transfer['to_room']) ?></span><?php endif; ?>
                        <span><?= e(format_datetime($transfer['moved_at'])) ?> · <?= e($transfer['moved_by_name'] ?? 'Petugas IGD') ?></span>
                        <?php if ($transfer['reason'] !== null && $transfer['reason'] !== ''): ?><span>Alasan: <?= e($transfer['reason']) ?></span><?php endif; ?>
                        <?php if ($transfer['note'] !== null && $transfer['note'] !== ''): ?><span>Catatan: <?= e($transfer['note']) ?></span><?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
    <?php if ($canMove): ?>
        <form method="post" action="<?= e(url('pindah-ruangan')) ?>" class="form-grid inline-action-form" data-confirm-submit="Catat perpindahan pasien ke ruangan baru?">
            <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
            <input type="hidden" name="visit_id" value="<?= (int) $visit['id'] ?>">
            <input type="hidden" name="version" value="<?= (int) $visit['version'] ?>">
            <div class="field"><label>Ruangan asal</label><input class="form-control" value="<?= e($visit['current_room_name']) ?>" readonly></div>
            <div class="field"><label for="transfer-room">Ruangan tujuan <span class="required">*</span></label><select class="form-select" id="transfer-room" name="room_id" required><option value="">Pilih ruangan</option><?php foreach ($rooms as $room): if ((int) $room['id'] !== (int) $visit['current_room_id']): ?><option value="<?= (int) $room['id'] ?>"><?= e($room['name']) ?></option><?php endif; endforeach; ?></select></div>
            <div class="field"><label for="transfer-reason">Alasan perpindahan <span class="required">*</span></label><input class="form-control" id="transfer-reason" name="reason" maxlength="255" required></div>
            <div class="field"><label for="moved-date">Tanggal perpindahan <span class="required">*</span></label><input class="form-control" id="moved-date" name="moved_date" type="date" value="<?= e($nowLocal->format('Y-m-d')) ?>" required></div>
            <div class="field"><label for="moved-time">Jam perpindahan <span class="required">*</span></label><input class="form-control" id="moved-time" name="moved_time" type="time" value="<?= e($nowLocal->format('H:i')) ?>" required></div>
            <div class="field"><label>Petugas</label><input class="form-control" value="<?= e(Auth::user()['full_name']) ?>" readonly></div>
            <div class="field field-span-2"><label for="transfer-note">Catatan tambahan <span class="muted">(opsional)</span></label><input class="form-control" id="transfer-note" name="note" maxlength="255"></div>
            <div class="field-span-2 form-submit-row"><button class="btn btn-outline-primary" type="submit"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Pindah Ruangan</button></div>
        </form>
    <?php endif; ?>
</section>

<section id="examination-section" class="panel detail-section" role="tabpanel" aria-labelledby="tab-examination" tabindex="0" data-detail-panel>
    <div class="section-title"><div><span class="section-index">03</span><h2>Pemeriksaan Medis · SOAP</h2></div><span class="field-hint"><?= count($examinations) ?> catatan pemeriksaan kronologis</span></div>
    <?php if ($canEdit): ?>
        <form method="post" action="<?= e(url('pemeriksaan-simpan')) ?>" class="form-stack examination-form" data-confirm-submit="Simpan catatan pemeriksaan?">
            <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
            <input type="hidden" name="visit_id" value="<?= (int) $visit['id'] ?>">
            <input type="hidden" name="version" value="<?= (int) $visit['version'] ?>">
            <div class="soap-block">
                <h3>Subjective</h3>
                <div class="field"><label for="chief_complaint">Keluhan utama</label><textarea class="form-control" id="chief_complaint" name="chief_complaint" rows="2" maxlength="4000"><?= e($latest['chief_complaint'] ?? $visit['chief_complaint']) ?></textarea></div>
                <div class="form-grid">
                    <div class="field"><label for="present_illness_history">Riwayat penyakit sekarang</label><textarea class="form-control" id="present_illness_history" name="present_illness_history" rows="3" maxlength="6000"><?= e($latest['present_illness_history'] ?? '') ?></textarea></div>
                    <div class="field"><label for="past_medical_history">Riwayat penyakit dahulu</label><textarea class="form-control" id="past_medical_history" name="past_medical_history" rows="3" maxlength="6000"><?= e($latest['past_medical_history'] ?? '') ?></textarea></div>
                </div>
                <div class="field"><label for="allergies">Riwayat alergi</label><textarea class="form-control" id="allergies" name="allergies" rows="2" maxlength="3000"><?= e($latest['allergies'] ?? '') ?></textarea></div>
            </div>
            <div class="soap-block">
                <h3>Objective</h3>
                <div class="field"><label for="findings">Pemeriksaan fisik</label><textarea class="form-control" id="findings" name="findings" rows="4" maxlength="10000"><?= e($latest['findings'] ?? '') ?></textarea></div>
                <div class="field"><label for="supporting_examinations">Hasil pemeriksaan penunjang <span class="muted">(jika tersedia)</span></label><textarea class="form-control" id="supporting_examinations" name="supporting_examinations" rows="3" maxlength="6000"><?= e($latest['supporting_examinations'] ?? '') ?></textarea></div>
                <p class="help-text">Tanda vital triase: TD <?= e($triage['blood_pressure'] ?? '—') ?> mmHg · Nadi <?= e($triage['pulse'] ?? '—') ?> x/menit · Napas <?= e($triage['respiratory_rate'] ?? '—') ?> x/menit · Suhu <?= e($triage['temperature'] ?? '—') ?> °C · SpO₂ <?= e($triage['spo2'] ?? '—') ?>%</p>
            </div>
            <div class="soap-block">
                <h3>Assessment</h3>
                <?php if ($canEditDiagnosis): ?>
                    <div class="form-grid">
                        <div class="field"><label for="primary_diagnosis">Diagnosis utama</label><input class="form-control" id="primary_diagnosis" name="primary_diagnosis" maxlength="500" value="<?= e($latest['primary_diagnosis'] ?? '') ?>"></div>
                        <div class="field"><label for="additional_diagnosis">Diagnosis tambahan</label><textarea class="form-control" id="additional_diagnosis" name="additional_diagnosis" rows="2" maxlength="6000"><?= e($latest['additional_diagnosis'] ?? '') ?></textarea></div>
                    </div>
                <?php else: ?>
                    <p class="help-text">Diagnosis utama dan tambahan hanya dapat dicatat oleh dokter atau admin.</p>
                <?php endif; ?>
            </div>
            <div class="soap-block">
                <h3>Plan</h3>
                <div class="form-grid">
                    <div class="field"><label for="actions">Rencana tindakan</label><textarea class="form-control" id="actions" name="actions" rows="3" maxlength="6000"><?= e($latest['actions'] ?? '') ?></textarea></div>
                    <div class="field"><label for="follow_up">Rencana tindak lanjut</label><textarea class="form-control" id="follow_up" name="follow_up" rows="3" maxlength="6000"><?= e($latest['follow_up'] ?? '') ?></textarea></div>
                </div>
            </div>
            <?php if (!$canEditDiagnosis): ?><p class="help-text">Peran perawat dapat mencatat keluhan, temuan, tindakan, dan tindak lanjut. Diagnosis hanya dapat dicatat dokter/admin.</p><?php endif; ?>
            <div class="form-submit-row"><button class="btn btn-primary" type="submit"><i class="bi bi-save" aria-hidden="true"></i> Simpan Pemeriksaan</button></div>
        </form>
    <?php elseif ($visit['status'] === 'active'): ?>
        <p class="muted">Akun Anda hanya dapat melihat catatan kunjungan.</p>
    <?php endif; ?>

    <?php if ($examinations === []): ?>
        <div class="empty-note"><i class="bi bi-journal-text" aria-hidden="true"></i><span>Belum ada catatan pemeriksaan.</span></div>
    <?php else: ?>
        <div class="note-list">
            <?php foreach ($examinations as $exam): ?>
                <article class="exam-note">
                    <header><strong><?= e($exam['recorder_name'] ?? 'Petugas IGD') ?></strong><time><?= e(format_datetime($exam['recorded_at'])) ?></time></header>
                    <?php foreach ([
                        'Subjective' => ['chief_complaint' => 'Keluhan utama', 'present_illness_history' => 'Riwayat penyakit sekarang', 'past_medical_history' => 'Riwayat penyakit dahulu', 'allergies' => 'Riwayat alergi'],
                        'Objective' => ['findings' => 'Pemeriksaan fisik', 'supporting_examinations' => 'Pemeriksaan penunjang'],
                        'Assessment' => ['primary_diagnosis' => 'Diagnosis utama', 'additional_diagnosis' => 'Diagnosis tambahan'],
                        'Plan' => ['actions' => 'Rencana tindakan', 'follow_up' => 'Rencana tindak lanjut'],
                    ] as $soapTitle => $soapFields): ?>
                        <div class="soap-history"><h3><?= e($soapTitle) ?></h3><div class="note-fields">
                            <?php foreach ($soapFields as $key => $label): if (($exam[$key] ?? null) !== null && $exam[$key] !== ''): ?>
                                <div><span><?= e($label) ?></span><p><?= nl2br(e($exam[$key])) ?></p></div>
                            <?php endif; endforeach; ?>
                        </div></div>
                    <?php endforeach; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section id="actions-section" class="panel detail-section" role="tabpanel" aria-labelledby="tab-actions" tabindex="0" data-detail-panel>
    <div class="section-title"><div><span class="section-index">04</span><h2>Tindakan Medis</h2></div><span class="field-hint"><?= count($medicalActions) ?> tindakan · koreksi menyimpan snapshot riwayat</span></div>
    <?php if ($canEdit): ?>
        <form method="post" action="<?= e(url('tindakan-simpan')) ?>" class="form-grid action-form" data-confirm-submit="Simpan tindakan medis?">
            <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
            <input type="hidden" name="visit_id" value="<?= (int) $visit['id'] ?>">
            <input type="hidden" name="version" value="<?= (int) $visit['version'] ?>">
            <div class="field"><label for="new-action-name">Nama tindakan <span class="required">*</span></label><input class="form-control" id="new-action-name" name="action_name" maxlength="200" required></div>
            <div class="field"><label for="new-action-performer">Petugas pelaksana <span class="required">*</span></label><select class="form-select" id="new-action-performer" name="performed_by" required><?php foreach ($staff as $member): ?><option value="<?= (int) $member['id'] ?>" <?= (int) $member['id'] === (int) Auth::user()['id'] ? 'selected' : '' ?>><?= e($member['full_name']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="new-action-date">Tanggal tindakan <span class="required">*</span></label><input class="form-control" id="new-action-date" name="performed_date" type="date" value="<?= e($nowLocal->format('Y-m-d')) ?>" required></div>
            <div class="field"><label for="new-action-time">Jam tindakan <span class="required">*</span></label><input class="form-control" id="new-action-time" name="performed_time" type="time" value="<?= e($nowLocal->format('H:i')) ?>" required></div>
            <div class="field field-span-2"><label for="new-action-description">Keterangan tindakan</label><textarea class="form-control" id="new-action-description" name="description" rows="2" maxlength="6000"></textarea></div>
            <div class="field field-span-2"><label for="new-action-note">Catatan tambahan</label><textarea class="form-control" id="new-action-note" name="note" rows="2" maxlength="6000"></textarea></div>
            <div class="field-span-2 form-submit-row"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-circle" aria-hidden="true"></i> Tambah Tindakan</button></div>
        </form>
    <?php endif; ?>
    <?php if ($medicalActions === []): ?>
        <div class="empty-note"><i class="bi bi-clipboard2-pulse" aria-hidden="true"></i><span>Belum ada tindakan medis yang dicatat.</span></div>
    <?php else: ?>
        <div class="action-list">
            <?php foreach ($medicalActions as $action): ?>
                <article class="exam-note">
                    <header><strong><?= e($action['action_name']) ?></strong><time><?= e(format_datetime($action['performed_at'])) ?></time></header>
                    <p class="muted action-byline">Pelaksana: <?= e($action['performer_name'] ?? 'Petugas IGD') ?> · Dicatat oleh <?= e($action['creator_name'] ?? 'Petugas IGD') ?></p>
                    <?php if ($action['description'] !== null && $action['description'] !== ''): ?><p><?= nl2br(e($action['description'])) ?></p><?php endif; ?>
                    <?php if ($action['note'] !== null && $action['note'] !== ''): ?><p class="muted">Catatan: <?= nl2br(e($action['note'])) ?></p><?php endif; ?>
                    <?php if ($canEdit): ?>
                        <details class="action-correction">
                            <summary class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil-square" aria-hidden="true"></i> Koreksi tindakan</summary>
                            <form method="post" action="<?= e(url('tindakan-perbarui')) ?>" class="form-grid action-form" data-confirm-submit="Simpan koreksi tindakan? Riwayat perubahan akan tetap disimpan.">
                                <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
                                <input type="hidden" name="visit_id" value="<?= (int) $visit['id'] ?>">
                                <input type="hidden" name="action_id" value="<?= (int) $action['id'] ?>">
                                <input type="hidden" name="version" value="<?= (int) $visit['version'] ?>">
                                <div class="field"><label for="action-name-<?= (int) $action['id'] ?>">Nama tindakan</label><input class="form-control" id="action-name-<?= (int) $action['id'] ?>" name="action_name" maxlength="200" value="<?= e($action['action_name']) ?>" required></div>
                                <div class="field"><label for="action-performer-<?= (int) $action['id'] ?>">Petugas pelaksana</label><select class="form-select" id="action-performer-<?= (int) $action['id'] ?>" name="performed_by" required><?php foreach ($staff as $member): ?><option value="<?= (int) $member['id'] ?>" <?= (int) $member['id'] === (int) $action['performed_by'] ? 'selected' : '' ?>><?= e($member['full_name']) ?></option><?php endforeach; ?></select></div>
                                <div class="field"><label for="action-date-<?= (int) $action['id'] ?>">Tanggal tindakan</label><input class="form-control" id="action-date-<?= (int) $action['id'] ?>" name="performed_date" type="date" value="<?= e(substr($action['performed_at'], 0, 10)) ?>" required></div>
                                <div class="field"><label for="action-time-<?= (int) $action['id'] ?>">Jam tindakan</label><input class="form-control" id="action-time-<?= (int) $action['id'] ?>" name="performed_time" type="time" value="<?= e(substr($action['performed_at'], 11, 5)) ?>" required></div>
                                <div class="field field-span-2"><label for="action-description-<?= (int) $action['id'] ?>">Keterangan tindakan</label><textarea class="form-control" id="action-description-<?= (int) $action['id'] ?>" name="description" rows="2" maxlength="6000"><?= e($action['description'] ?? '') ?></textarea></div>
                                <div class="field field-span-2"><label for="action-note-<?= (int) $action['id'] ?>">Catatan tambahan</label><textarea class="form-control" id="action-note-<?= (int) $action['id'] ?>" name="note" rows="2" maxlength="6000"><?= e($action['note'] ?? '') ?></textarea></div>
                                <div class="field-span-2 form-submit-row"><button class="btn btn-outline-primary" type="submit"><i class="bi bi-save" aria-hidden="true"></i> Simpan Koreksi</button></div>
                            </form>
                        </details>
                    <?php endif; ?>
                    <?php $actionHistory = array_values(array_filter($medicalActionHistory, static fn(array $entry): bool => (int) $entry['action_id'] === (int) $action['id'])); ?>
                    <?php if ($actionHistory !== []): ?>
                        <details class="action-history">
                            <summary>Riwayat perubahan (<?= count($actionHistory) ?>)</summary>
                            <ol class="timeline">
                                <?php foreach ($actionHistory as $entry): ?>
                                    <li><span class="timeline-dot" aria-hidden="true"></span><div class="timeline-content">
                                        <strong><?= $entry['change_type'] === 'created' ? 'Tindakan dibuat' : 'Tindakan dikoreksi' ?> · <?= e($entry['action_name']) ?></strong>
                                        <span><?= e(format_datetime($entry['changed_at'])) ?> · <?= e($entry['changed_by_name'] ?? 'Petugas IGD') ?> · Pelaksana: <?= e($entry['performer_name'] ?? '—') ?></span>
                                        <?php if ($entry['description'] !== null && $entry['description'] !== ''): ?><span><?= e($entry['description']) ?></span><?php endif; ?>
                                    </div></li>
                                <?php endforeach; ?>
                            </ol>
                        </details>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php if ($canComplete): ?>
    <section class="panel detail-section completion-panel">
        <div class="section-title"><div><span class="section-index">04</span><h2>Selesaikan kunjungan</h2></div><span class="field-hint">Setelah selesai, catatan tidak dapat diubah.</span></div>
        <form method="post" action="<?= e(url('selesaikan-kunjungan')) ?>" class="form-grid" data-confirm-submit="Selesaikan kunjungan ini? Perubahan biasa setelahnya tidak diizinkan.">
            <input type="hidden" name="_csrf" value="<?= e(Security::csrfToken()) ?>">
            <input type="hidden" name="visit_id" value="<?= (int) $visit['id'] ?>">
            <input type="hidden" name="version" value="<?= (int) $visit['version'] ?>">
            <div class="field"><label for="disposition">Status akhir <span class="required">*</span></label><select class="form-select" id="disposition" name="disposition" required><option value="">Pilih status</option><?php foreach (['Pulang', 'Rawat Inap', 'Rujuk', 'Lainnya'] as $disposition): ?><option value="<?= e($disposition) ?>"><?= e($disposition) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="final-diagnosis">Diagnosis akhir</label><input class="form-control" id="final-diagnosis" name="final_diagnosis" maxlength="500"></div>
            <div class="field"><label for="last-condition">Kondisi terakhir</label><input class="form-control" id="last-condition" name="last_condition" maxlength="1000"></div>
            <div class="field" data-disposition-field="Rawat Inap"><label for="destination-room">Ruangan tujuan rawat inap <span class="required">*</span></label><select class="form-select" id="destination-room" name="destination_room_id"><option value="">Pilih ruangan</option><?php foreach ($rooms as $room): ?><option value="<?= (int) $room['id'] ?>"><?= e($room['name']) ?></option><?php endforeach; ?></select></div>
            <div class="field" data-disposition-field="Rujuk"><label for="referral-hospital">Rumah sakit tujuan rujukan <span class="required">*</span></label><input class="form-control" id="referral-hospital" name="referral_hospital" maxlength="200"></div>
            <div class="field"><label for="exit_date">Tanggal dan jam keluar <span class="required">*</span></label><input class="form-control" id="exit_date" name="exit_date" type="date" value="<?= e($nowLocal->format('Y-m-d')) ?>" required></div>
            <div class="field"><label for="exit_time">Jam keluar <span class="required">*</span></label><input class="form-control" id="exit_time" name="exit_time" type="time" value="<?= e($nowLocal->format('H:i')) ?>" required></div>
            <div class="field"><label for="responsible-doctor">Dokter penanggung jawab <span class="required">*</span></label><select class="form-select" id="responsible-doctor" name="responsible_doctor_id" required><option value="">Pilih dokter</option><?php foreach ($doctors as $doctor): ?><option value="<?= (int) $doctor['id'] ?>" <?= (int) $doctor['id'] === (int) Auth::user()['id'] ? 'selected' : '' ?>><?= e($doctor['full_name']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="completion_note">Catatan penyelesaian</label><textarea class="form-control" id="completion_note" name="completion_note" rows="2" maxlength="6000"></textarea></div>
            <div class="field field-span-2"><label for="follow-up-note">Catatan tindak lanjut</label><textarea class="form-control" id="follow-up-note" name="follow_up_note" rows="2" maxlength="6000"></textarea></div>
            <div class="field-span-2 form-submit-row"><button class="btn btn-danger" type="submit"><i class="bi bi-check-circle" aria-hidden="true"></i> Selesaikan Kunjungan</button></div>
        </form>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../layout/footer.php'; ?>
