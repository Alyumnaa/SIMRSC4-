# Kasus pengujian dan hasil audit 5A

## Ringkasan kuantitatif

Perhitungan hanya memakai assertion fungsional yang benar-benar dijalankan:

- Smoke tests: 21 PASS.
- HTTP integration tahap 1–2: 48 PASS.
- Verifikasi migration 004 aditif pada database demo: 1 PASS.
- Total skenario dalam matriks: 90; PASS/FIXED: 70; FAIL: 2; BLOCKED: 1; NOT TESTED: 17.
- Keberhasilan: `(70 + 0) / (70 + 0 + 2) = 97,2%`.
- Cakupan: `(70 + 0 + 2) / 90 = 80,0%`.

Lint PHP, pemeriksaan JavaScript, pemeriksaan referensi aset, pemeriksaan placeholder, route guard HTTP, dan pemeriksaan browser/login dicatat terpisah sebagai pemeriksaan statis/sistem, tidak dihitung sebagai assertion fungsional di rumus.

## Hasil pengujian

| ID Pengujian | Nama Modul | Fitur | Skenario Pengujian | Hasil yang Diharapkan | Hasil Aktual | Status | Prioritas | Tindakan Perbaikan |
|---|---|---|---|---|---|---|---|---|
| SMK-01–21 | Core, izin, tanggal, laporan, antrean, ambulans | Helper, matriks role, validasi WIB, persentase, formula CSV, tanda tangan XLSX dan transisi | `php tests/smoke.php` | Semua assertion pass | 21/21 pass | PASS | HIGH | Tambah test pembatasan reservasi paralel |
| INT-01–48 | Login, triase, pemeriksaan, histori, admin | Login, CSRF, izin, penyimpanan, konflik versi, disposisi, CSV, logout | `php tests/http_integration.php` pada database demo lokal | Tidak ada regression tahap 1–2 | 48 pass, 0 fail | PASS | HIGH | Lanjutkan tes HTTP khusus tahap 3–4 |
| DB-01 | Migrasi | Migrasi 004 | Terapkan 004 dan query information_schema/row counts | Kolom arrival, enum status, dua index tersedia; data lama tetap | `arrived_at`, enum, dua index ada; 1 log ambulans dan 40 kunjungan tetap | PASS | HIGH | Jalankan skenario lifecycle pada salinan database |
| SYS-01 | PHP | Syntax | `php -l` semua 36 file PHP | Tidak ada syntax error | Semua lulus PHP 8.5.13 | PASS | HIGH | Ulangi untuk runtime hosting target |
| SYS-02 | JavaScript | Syntax | `node --check` pada tiga file JS | Tidak ada syntax error | Semua lulus | PASS | MEDIUM | Tes console/browser interaktif |
| SYS-03 | Frontend | Asset lokal | Periksa semua hardcoded `assets/` dari view | Semua file ada | Semua referensi resolve | PASS | MEDIUM | Uji tampilan responsive |
| SYS-04 | Frontend | Placeholder | Cari `href="#"`, `javascript:void`, “coming soon” | Tidak ada placeholder aktif | Tidak ditemukan | PASS | MEDIUM | Review manual tombol dinamis |
| AUTH-01 | Laporan | Backend gate | Akses enam route laporan/ekspor tanpa sesi | Semua ditolak/redirect login | Keenam route HTTP 303 ke login | PASS | HIGH | Tes seluruh role terautentikasi |
| AUTH-02 | Browser | Login UI | Buka halaman login, submit akun lokal | Login menerima akun valid dan tampil halaman berizin | Form tampil; percobaan browser gagal dan menampilkan pesan kredensial salah. Diduga autofill tertempel, penyebab belum dipastikan. Login terautentikasi terpisah melalui HTTP sebelumnya memberi 200. | BLOCKED | HIGH | Ulangi dengan akun uji terisolasi tanpa autofill |
| AMB-01 | Ambulans | Reservasi | Dua operator mengonfirmasi resource yang sama bersamaan | Hanya satu transaksi berhasil | Belum menjalankan dua transaksi paralel | NOT TESTED | HIGH | Uji dua koneksi/worker pada database demo |
| AMB-02 | Ambulans | Lifecycle | Konfirmasi → berangkat → tiba → selesai; waktu tersimpan | Transisi urut dan timeline konsisten | Fungsi urutan dan skema diuji; alur HTTP belum diuji | NOT TESTED | HIGH | Uji end-to-end dengan data sintetis |
| QUE-01 | Antrean | Concurrency | Dua petugas ambil nomor bersamaan | Nomor unik berurutan | Tidak dijalankan pada audit ini | NOT TESTED | HIGH | Uji beberapa worker, bukan built-in server tunggal |
| QUE-02 | Antrean | Suara/TV | Polling, event baru, suara, volume, fullscreen, dua layar | Panggilan tunggal dan data publik aman | Payload whitelist di smoke pass; browser audio tidak diuji | NOT TESTED | MEDIUM | Uji browser dan beberapa tab |
| RPT-01 | Statistik | Rekonsiliasi empat kunjungan | Data sintetis A/A2/B/C dan SQL independen | Angka hasil sesuai seluruh contoh | Belum dijalankan pada database terisolasi | NOT TESTED | HIGH | Buat fixture test terisolasi dan bandingkan SQL |
| RPT-02 | Statistik | Kelengkapan KPI/periode | Delapan KPI dan opsi hari/7/30/tahun | Semua indikator sesuai spesifikasi | Saat ini hanya tiga KPI dan opsi bulan | FAIL | HIGH | BUG-5A-05/07 terbuka |
| MOR-01 | Morning Report | Schema, pagination, detail | Semua 20 kolom, pagination/sort/detail baca-saja | Satu row per visit dan detail read-only | Saat ini 14 kolom, tanpa pagination/detail read-only | FAIL | HIGH | BUG-5A-06 terbuka |
| XLS-01 | Ekspor | Buka file | Buka XLSX dan CSV di Excel/LibreOffice, cek RM leading zero | File valid dan semua halaman/filter ikut | Struktur ZIP/XLSX dan formula CSV diuji; Excel/LibreOffice belum | NOT TESTED | MEDIUM | Uji aplikasi spreadsheet desktop |
| PRINT-01 | Cetak | Layout | Cetak A4/thermal landscape | Header dan tabel tidak terpotong | Tidak diuji | NOT TESTED | MEDIUM | Uji print preview/perangkat |
| WEB-01 | Hosting | InfinityFree/Apache | Deploy lokal tidak dilakukan; validasi paket/kapabilitas | Kompatibel tanpa layanan eksternal | Hosting tidak diuji | NOT TESTED | HIGH | Uji database staging hosting |
| E2E-01–07 | Integrasi | Role, triase, report, queue, browser | Skenario manual yang tersisa pada daftar berikut | Hasil mengikuti spec dan data persisten | Belum dijalankan | NOT TESTED | HIGH | Jalankan sesuai checklist `docs/UJI.md` |

Catatan perhitungan: dua baris `FAIL` menandai gap fitur yang diverifikasi lewat inspeksi source, bukan kegagalan runtime test. Keduanya tetap dimasukkan sebagai FAIL pada rumus yang diminta. Angka cakupan bukan persentase kelulusan seluruh spesifikasi.

## Tahap 5C — keamanan dan integritas database

| ID | Skenario | Hasil aktual | Status |
|---|---|---|---|
| SEC-5C-01 | HTTPS helper: server TLS/port 443 mengaktifkan deteksi HTTPS; `X-Forwarded-Proto` saja tidak dipercaya | Assertion ditambahkan di smoke suite | PASS |
| SEC-5C-02 | `tests/smoke.php` setelah hardening | 22/22 assertion lulus | PASS |
| SEC-5C-03 | Pemulihan backup ke database terisolasi dan bandingkan skema serta row count | 21 tabel; 257 baris; metadata/row count per tabel identik | PASS |
| DB-5C-01 | Orphan foreign key pada database hasil restore | 0 orphan | PASS |
| DB-5C-02 | Duplikasi RM, nomor kunjungan, kunjungan aktif per pasien, tiket tanggal/nomor | Semua 0 | PASS |
| DB-5C-03 | Kunjungan tanpa triase dan reservasi aktif ambulans unit/pengemudi tumpang-tindih | Semua 0 | PASS |
| AUTH-5C-01 | HTTPS helper, cookie localhost, HTTPS wajib, rotasi sesi/token saat perubahan role | Helper smoke PASS; localhost cookie dan role rotation diverifikasi melalui HTTP; `require_https=true` menolak HTTP dengan 400 | PASS |
| AUD-5C-01 | Audit login/logout, penolakan akses terautentikasi, dan ekspor laporan | Seluruhnya diverifikasi lewat HTTP integration terisolasi | PASS |
| INT-5C-01 | Regression HTTP tahap 1–2 setelah hardening 5C | `tests/http_integration.php`: 52/52 PASS pada clone terisolasi; row count setelah cleanup kembali 21 tabel/257 baris | PASS |
| HOST-5C-01 | Hosting HTTPS, reverse proxy, dan aturan header TLS aktual | Belum diuji | NOT TESTED |

Detail metode dan batasan ada di [AUDIT_DATABASE_SECURITY.md](AUDIT_DATABASE_SECURITY.md). Tes integrasi yang menulis data harus menggunakan salinan database terisolasi, bukan database utama.

## Delapan belas skenario belum lulus/verifikasi

1. Login valid, salah password, username tak ada, field kosong, akun nonaktif untuk keenam role satu per satu (termasuk mengulang AUTH-02 tanpa autofill).
2. Timeout sesi dan akses setelah logout untuk setiap role.
3. Hak akses seluruh route dan download untuk enam role, termasuk manipulasi URL/AJAX.
4. Pasien baru triase, RM/kunjungan, input salah, simpan ganda dan pasien lama.
5. Perpindahan P1 → P2 → OBSERVASI dan konfirmasi RM.
6. Kunjungan kedua, perubahan SOAP, diagnosis dan versi usang untuk beberapa pasien.
7. Semua disposisi dan timestamp/validasi keluar.
8. Histori filter, paginasi, cetak dan export multi-halaman.
9. Siklus ambulans melalui HTTP termasuk tiba di lokasi.
10. Dua transaksi resource ambulans yang bertabrakan.
11. Reservasi dilepas setelah pembatalan/selesai serta master unavailable.
12. Seed ambulans dengan target 15 log permintaan dan idempotensi.
13. Antrean tiga tiket, reset tanggal WIB, panggil/ulang/skip/return/start/finish.
14. Dua worker pengambilan tiket dan dua operator memanggil next bersamaan.
15. Sinkronisasi TV/audio/volume/fullscreen dan polling saat tab tersembunyi.
16. Fixture empat kunjungan dan SQL independen untuk kelima grafik.
17. XLSX/CSV dibuka dengan aplikasi spreadsheet dan validasi leading zero.
18. Tampilan responsive/cetak/browser console dan hosting InfinityFree.
