# Audit database dan keamanan — Tahap 5C

**Ruang lingkup:** source, konfigurasi contoh, sesi/auth, kontrol akses, CSRF/XSS/SQL, skema/database lokal, backup/restore dan dokumentasi. Pemeriksaan database sumber bersifat read-only; seluruh pengujian restore/integritas dilakukan pada database uji terpisah. Tidak ada deployment, push, commit, perubahan akun/password atau perubahan struktur database.

## Ringkasan inventaris

| Pemeriksaan | Hasil |
|---|---|
| Runtime lokal | PHP 8.5.13; MariaDB 10.11.19 |
| Database | 21 tabel, 38 FK, 80 indeks termasuk primary key, 257 baris |
| Engine/collation | Seluruh tabel InnoDB, `utf8mb4_unicode_ci` |
| Restore | PASS; database uji memiliki metadata kolom/index/FK dan row count per tabel yang identik |
| Integritas | PASS; tidak ada orphan FK, MRN/nomor kunjungan duplikat, kunjungan aktif ganda, kunjungan tanpa triase, tiket ganda, atau reservasi aktif unit/pengemudi yang bertumpang-tindih |
| Migrasi | Migrasi manual `001`–`004`; tidak ada ledger eksekusi. Struktur terbaru cocok dengan `schema.sql`, tetapi riwayat migrasi tidak bisa dibuktikan dari tabel pencatatan |
| Perubahan skema 5C | Tidak ada |
| Database sumber | Tidak berubah; backup dipulihkan hanya ke database uji terisolasi |

## Temuan keamanan dan perbaikan

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| 1 | 🟡 MEDIUM | web/app/bootstrap.php | 32-57 | Cookie sesi tidak `Secure` jika konfigurasi tidak mengaktifkannya, sehingga deployment HTTPS yang salah konfigurasi berisiko mengirim cookie tanpa atribut `Secure`. **Diperbaiki:** HTTPS server-detected mengaktifkan `Secure`; konfigurasi hosting dapat mewajibkan HTTPS. | 9/10 |

Perbaikan terkait: strict session mode, cookie-only dan penonaktifan session ID URL; rotasi sesi dan token CSRF saat peran berubah; atribut penghapusan cookie logout disamakan; logout, penolakan izin pengguna berautentikasi, dan ekspor laporan sekarang dicatat pada `igd_audit_logs`. Percobaan login berhasil/gagal tetap dicatat pada `igd_login_attempts` dengan username dan alamat sumber ter-hash.

## Kontrol yang diperiksa

- Login memakai `password_verify`, batas ukuran input dan rate limiting; session ID dirotasi saat login.
- CSRF menggunakan token acak per sesi, `hash_equals`, dan request POST untuk perubahan.
- RBAC diterapkan server-side; tidak mengandalkan menu tersembunyi.
- Prepared statements dan `PDO::ATTR_EMULATE_PREPARES=false` digunakan untuk query data; escaping HTML memakai helper output.
- Ekspor laporan dikunci oleh izin, diberi `Cache-Control: private, no-store`, CSV melindungi formula spreadsheet dan payload layar antrean memakai whitelist field.
- Audit log tidak merekam password, token, body permintaan, atau catatan klinis. Penolakan anonim tidak ditulis ke `igd_audit_logs` karena tidak mempunyai aktor valid.
- Tidak ada kredensial konfigurasi atau isi `local.php` yang dimasukkan ke laporan.

## Backup dan pemulihan

Backup sebelum perubahan dibuat di luar repository pada `%LOCALAPPDATA%\SIMRS-PrivateBackups\simrs_igd_backup_20261217_201525.sql`. File berisi dump database saja, tidak memasukkan konfigurasi aplikasi, dan tidak mengandung statement `DROP`. Backup dipertahankan secara privat. Restore ke database uji telah berhasil dan cocok pada jumlah tabel/baris serta metadata struktur. Panduan langkah operasional ada di [database/README.md](../database/README.md).

Database uji sementara telah dihapus setelah validasi; backup privat tetap dipertahankan. Salinan proyek sementara untuk HTTP integration juga telah dibersihkan.

## Batasan dan hasil tes

- `tests/smoke.php`: **22/22 PASS**.
- `tests/http_integration.php`: **52/52 PASS** pada salinan proyek dengan konfigurasi dan database uji terisolasi; memverifikasi cookie localhost, rotasi sesi/token saat role berubah, audit login/logout/penolakan/ekspor, serta regresi alur sebelumnya.
- `require_https=true` pada salinan konfigurasi menolak request HTTP dengan status **400**. Deteksi TLS dari server dan penolakan mempercayai forwarded header diuji pada smoke test.
- PHP syntax untuk seluruh file PHP yang disentuh: PASS.
- Integritas SQL dijalankan read-only pada clone. Tidak menjalankan integration suite yang menulis data ke database sumber.
- HTTPS hosting/Apache/reverse-proxy aktual, uji browser di hosting, uji penetrasi eksternal, serta restore disaster-recovery periodik: **NOT TESTED**.
- Gap fitur HIGH dari audit 5A (role fitur ambulans, KPI statistik, kelengkapan/paginasi Morning Report) tetap terbuka dan berada di luar perubahan 5C.

**Kesimpulan:** hardening dan verifikasi lokal berhasil untuk ruang lingkup yang diuji; ini bukan sertifikasi keamanan, kesiapan klinis, atau bukti kompatibilitas hosting.
