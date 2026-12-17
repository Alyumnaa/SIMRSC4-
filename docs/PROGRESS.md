# Kemajuan pengembangan SIMRS IGD

## Tahap 1 — Fondasi dan alur pasien

### Implementasi

- [x] Struktur PHP mandiri, konfigurasi contoh privat, routing allowlist, helper escaping/URL, sesi, CSRF, izin peran, login, logout, dan pembatasan percobaan login.
- [x] Skema MySQL InnoDB dengan FK/indeks, 13 master ruangan, akun CLI, dan 40 kunjungan sintetis lintas enam bulan.
- [x] + Triage dengan pencarian RM/nama, pembuatan pasien, transaksi atomik, nomor RM/kunjungan, triase, penempatan dan audit.
- [x] Daftar ruangan dengan pencarian, kelompok, kartu aktif, status simulasi dan waktu WIB.

### Berkas penting

`web/index.php`, `web/app/`, `web/assets/`, `database/schema.sql`, `database/seed_demo.sql`, `tools/create_user.php`, `tests/`, `docs/`.

### Cara menjalankan Windows

Langkah penuh, impor database, konfigurasi lokal, XAMPP, GitHub dan InfinityFree ada di `README.md`. Singkatnya: buat database, impor skema dan seed, salin `web/app/config/example.php` menjadi `web/app/config/local.php`, buat akun privat, lalu jalankan server PHP pada port 8080.

### Tes dan kendala

- `php -l` seluruh 19 berkas PHP: **lulus** pada PHP 8.5.13.
- `tests/smoke.php`: **5/5 lulus**.
- `tests/http_integration.php`: **13/13 lulus** melalui PHP development server dan PDO MySQL/MariaDB 10.11.19; menguji konfigurasi langsung, login benar/salah, CSRF, izin peran, penyimpanan atomik, nomor RM, tanda vital NULL, penempatan, pencarian setelah reload, duplikasi kunjungan aktif, dan logout.
- Instalasi bersih pada database MySQL demo terpisah: skema saja memuat **13 ruang**; skema+seed menghasilkan **39 pasien, 40 kunjungan**, aktif hari ini, rentang tepat **6 bulan**, serta ruang Transit tanpa pasien aktif.
- Browser lokal membuka halaman login dan aset Bootstrap/Icons lokal; halaman diuji di lebar 390, 1024, dan 1366 px tanpa overflow horizontal.
- Database verifikasi terpisah tersimpan lokal di MySQL XAMPP, tidak di repository. `web/app/config/local.php` menunjuk database demo lokal dan diabaikan Git; sesuaikan dengan database anggota sebelum dipakai. Hapus database verifikasi secara manual hanya jika sudah tidak diperlukan.
- Pengujian hosting InfinityFree belum dilakukan dan bukan bukti selesai hosting.

## Tahap 2 — Pemeriksaan dan histori

### Implementasi

- [x] Konfirmasi berkas RM melalui aksi POST ber-CSRF; menyimpan pengguna dan waktu, tanpa unggahan dokumen.
- [x] Detail kunjungan bertab: identitas, triase, SOAP, tindakan dan kronologi layanan; alamat bersifat opsional.
- [x] Catatan SOAP append-only dengan pemisahan hak diagnosis perawat vs dokter/admin, waktu dan pemeriksa.
- [x] Tindakan medis terstruktur: tambah, lihat, koreksi dan snapshot riwayat; perubahan memakai transaksi dan versi kunjungan.
- [x] Konfirmasi RM melalui modal ber-CSRF; menyimpan status, petugas, waktu dan catatan tanpa unggahan dokumen.
- [x] Perpindahan ruang atomik dengan alasan, waktu, petugas, catatan; lokasi awal/akhir serta identitas kunjungan tetap.
- [x] Penyelesaian oleh dokter/admin dengan diagnosis/kondisi akhir, disposisi, tujuan, waktu keluar, tindak lanjut dan dokter penanggung jawab.
- [x] Histori transaksi dengan filter, paginasi server, durasi, diagnosis/pemeriksa, kronologi detail, cetak dan export CSV penuh ber-BOM dengan mitigasi formula spreadsheet.
- [x] Pengelolaan pengguna/ruangan oleh admin: akun ber-hash, reset sandi, aktif/nonaktif, kapasitas ruang, jumlah pasien dan larangan menonaktifkan ruang berpenghuni.
- [x] Migrasi aditif `database/migrations/002_stage2_detail_fields.sql`; skema baru diperbarui tanpa mengubah atau menghapus data lama.

### Pengujian aktual

- `php -l` seluruh PHP di `web/`, `tools/`, dan `tests/`: **lulus** pada PHP 8.5.13.
- `tests/smoke.php`: **5/5 lulus**.
- `tests/http_integration.php`: **48/48 lulus** pada PHP development server + MariaDB lokal; mencakup login/role/CSRF, triase/alamat, data setelah reload, konfirmasi dan pembaruan status kartu, SOAP, hak diagnosis, versi usang, tambah/koreksi tindakan dan snapshot, pindah ruang, seluruh disposisi termasuk validasi tujuan Rawat Inap/Rujuk, histori/CSV UTF-8 BOM/quoting/mitigasi formula, kapasitas ruang, dan logout.
- Migrasi `002` berhasil diterapkan pada database lokal. Verifikasi setelah migrasi menunjukkan **39 pasien dan 40 kunjungan tetap ada**, serta dua tabel tindakan tersedia.
- `node --check web/assets/js/app.js`: **lulus**.
- Server lokal tetap merespons HTTP 200 di `http://127.0.0.1:8080/`.
- Belum diuji pada putaran ini: alur visual di browser terautentikasi, konkurensi dua operator melalui dua tab, cetak fisik, Apache/.htaccess produksi, dan hosting InfinityFree.

## Tahap 3 — Ambulans dan Antrian

### Implementasi

- [x] Migrasi aditif `003_stage3_ambulance_queue.sql`, tabel operasi ambulans/timeline dan antrean/penghitung terkunci; `schema.sql` instalasi baru juga memuat tabel dan role `petugas_ambulans`.
- [x] Seed tahap 3 repeatable: lima unit, lima pengemudi, satu log dan formulir permintaan simulasi tertaut, tiket demo dan event Loket 1; tidak membuat akun.
- [x] Hak role, akun CLI, dan CRUD admin untuk unit/pengemudi; log ambulans tambah/edit/detail, filter waktu, DRM 80 simulasi simpan/buka/taut/cetak, status Permintaan → Dikonfirmasi → Berangkat → Selesai, pembatalan beralasan dan timeline.
- [x] Mesin antrean mengunci counter tanggal WIB dalam transaksi dan punya unique `(queue_date,ticket_number)`; operator melayani, memanggil ulang, skip, mulai, selesai, mengembalikan, menautkan kunjungan; list menampilkan histori event.
- [x] TV publik serta JSON polling berisi nomor, loket, waktu dan ID event saja; layar baru menampilkan tiga panggilan, jam WIB, refresh, polling adaptif ketika terlihat, dan suara setelah interaksi pengguna.
- [x] Navigasi dropdown dan role checks di server; formulir perubahan memakai POST+CSRF+redirect, query menggunakan prepared statements.

### Pengujian aktual dan batasan

- `php -l` seluruh 31 berkas PHP di `web/`, `tools/`, dan `tests/`: **lulus** pada PHP 8.5.13.
- `tests/smoke.php`: **8/8 lulus**, termasuk parsing datetime WIB dan pemeriksaan whitelist field publik antrean.
- `node --check` untuk `web/assets/js/app.js` dan `web/assets/js/queue-tv.js`: **lulus**.
- Migrasi `003_stage3_ambulance_queue.sql` berhasil diterapkan pada database demo lokal `simrs_igd_stage1_check_20261217` dengan **8 tabel Tahap 3 tersedia** dan enum role pengguna memuat `petugas_ambulans`.
- Seed Tahap 3 berhasil dijalankan ulang pada database demo; verifikasi awal menunjukkan **5 unit, 5 pengemudi, 1 log permintaan, 1 tiket**. Seed saat ini belum memenuhi target total 15 permintaan dan 20 tiket demo.
- Akun demo `petugas_ambulans` berhasil dibuat pada database demo dengan password_hash; password demo disimpan di luar source code.
- `tests/http_integration.php`: **48/48 lulus** setelah migrasi dan seed, sehingga login Tahap 1–2, triase, pemeriksaan, histori, peran, dan manajemen ruang tetap berjalan.
- Layar publik antrean baru berhasil dibuka melalui HTTP 200 pada `index.php?page=antrian-layar-baru`.
- Skenario uji browser autentikasi, dua operator paralel, cetak fisik, suara SpeechSynthesis, thermal print, dan HTTP integration khusus operasi Tahap 3 **belum dijalankan**.
- Skenario uji manual Tahap 3 ada di `docs/UJI.md`. Konkurensi, pembatasan kendaraan/pengemudi, cetak fisik, dan pemanggilan suara memerlukan pengujian browser/manual.
- Deployment/hosting juga belum diuji.

## Tahap 4 — Statistik IGD dan Morning Report

### Implementasi

- [x] Route GET allowlist untuk Statistik IGD, Morning Report, CSV dan XLSX; ekspor tetap di balik login/role check dan respons privat/no-store. Tidak ada endpoint laporan publik.
- [x] `ReportService` membaca agregat langsung dari database: filter WIB dengan batas akhir eksklusif, periode 1/3/6/12 bulan dan khusus, nol untuk hari/bulan kosong, KPI dengan pembanding periode sebelumnya sepanjang jumlah hari yang sama, distribusi ruangan awal, klasifikasi Baru/Lama dari seluruh riwayat pasien, dan distribusi Pulang/Rawat Inap dengan pengecualian.
- [x] Morning Report memakai satu query per permintaan, filter lokasi terakhir dan diagnosis dari pemeriksaan terbaru. Hasil lengkap tetap diekspor tanpa paginasi; ekspor mengikuti filter yang sama. Tidak ada query N+1 per baris.
- [x] Lima panel grafik canvas lokal (tanpa Chart.js/internet), pemilih seri ruangan, tooltip, tabel rincian, KPI dan cetak. Tabel sumber tetap tersedia bila canvas/JavaScript tidak tersedia.
- [x] CSV ber-BOM dengan mitigasi formula spreadsheet dan generator XLSX Open XML tanpa paket eksternal. XLSX dibuat dengan ZIP/zlib bawaan PHP.
- [x] Izin laporan meliputi admin, kepala_igd, dokter, perawat, administrasi; petugas_ambulans dikecualikan. Untuk administrasi, query, halaman, CSV dan XLSX meredaksi diagnosis, diagnosis tambahan, tindakan, disposisi dan petugas klinis.
- [x] Seed opsional repeatable `database/seed_stage4_demo.sql`: 300 kunjungan sintetis pada 250 pasien, kunjungan ulang, perpindahan dan pemeriksaan demo; tidak membuat akun/sandi. Tidak ada perubahan skema, sehingga migrasi tidak diperlukan.

### Pengujian aktual dan batasan

- `php -l` seluruh 36 file PHP di `web/`, `tools/`, dan `tests/`: **lulus** pada PHP 8.5.13.
- `tests/smoke.php`: **18/18 lulus**, mencakup tanggal WIB, validasi rentang khusus, perhitungan persentase/perbandingan/denominator, mitigasi formula CSV, tanda tangan XLSX dan matriks izin/redaksi.
- `node --check web/assets/js/report-charts.js`: **lulus**.
- Generator XLSX diuji tanpa menulis file sementara; struktur ZIP dan XML workbook berhasil dibaca `zipfile` Python.
- Query laporan dijalankan hanya-baca pada database yang telah dikonfigurasi: agregasi enam bulan menghasilkan 40 kunjungan, 170 titik harian dan 6 titik bulanan; total harian = bulanan dan klasifikasi Baru/Lama merekonsiliasi 40 kunjungan. Query Morning Report berizin dan versi redaksi masing-masing membaca 1 baris. Tidak ada seed, insert, update atau delete yang dijalankan.
- Server lokal yang sudah tersedia memberi HTTP 200 untuk halaman login. Keenam URL halaman/ekspor tahap 4 tanpa sesi semuanya mengembalikan 303 ke login.
- Login admin melalui sesi HTTP diverifikasi berhasil, dan halaman Statistik IGD serta Morning Report masing-masing mengembalikan HTTP 200 setelah autentikasi.
- Tes HTTP terpadu yang membuat lalu menghapus data, tes empat kunjungan rekonsiliasi di database, seed Tahap 4, uji browser visual, validasi buka/cetak XLSX/CSV di Excel dan hosting **tidak dijalankan** agar database yang ada tidak berubah. Seed harus dicoba hanya pada database demo terpisah.

## Tahap 5A — Audit fungsional dan integrasi

### Perbaikan

- [x] Petugas Ambulans yang berhasil login sekarang diarahkan ke halaman Ambulans, bukan ke halaman Ruangan yang akan ditolak oleh izin role.
- [x] Lifecycle ambulans mengharuskan transisi Dikonfirmasi → Berangkat → Tiba di Lokasi → Selesai, mencatat `arrived_at`, dan menampilkan status/timestamp baru pada detail/timeline.
- [x] Konfirmasi perjalanan sekarang mengunci baris unit serta pengemudi, memeriksa keduanya aktif dan mencegah pemakaian bersamaan pada perjalanan yang masih memegang reservasi. Form membuat/mengedit hanya menawarkan resource tersedia atau resource terpilih saat ini.
- [x] Menambahkan migration aditif `database/migrations/004_stage5a_ambulance_reservations.sql` dan menyelaraskan schema untuk instalasi baru.
- [x] Menambahkan tes transisi ambulans dan matriks capability enam role di smoke suite.

### Pengujian aktual

- `php -l` seluruh **36** file PHP: lulus (PHP 8.5.13).
- `tests/smoke.php`: **21/21** lulus.
- `tests/http_integration.php`: **48/48** lulus pada database lokal demo setelah perubahan kode.
- `node --check` pada `app.js`, `queue-tv.js`, dan `report-charts.js`: semua lulus.
- Pencarian referensi aset lokal: semua path resolve; pencarian placeholder `href="#"`, `javascript:void`, “coming soon”: tidak ada temuan.
- Enam route Statistik/Morning Report dan ekspor tanpa sesi: seluruhnya HTTP 303 ke login.
- Migration `004` diterapkan secara aditif ke database demo yang sudah menerapkan `003`. Verifikasi mendapati kolom `arrived_at`, nilai enum `tiba_di_lokasi`, dua index reservasi; 40 kunjungan dan satu log ambulans yang ada tetap tersimpan.
- Browser membuka halaman login; upaya login via browser tidak berhasil karena kemungkinan isi autofill tertempel. Login admin terautentikasi dan render report HTTP 200 sudah tercatat di uji tahap 4, tetapi uji role/browser tahap 5A tidak diklaim lulus.
- Konkurensi dua operator/resource, antrean/voice, cetak fisik, Excel desktop, fixture SQL rekonsiliasi dan hosting belum diuji.

### Hasil audit / pekerjaan terbuka

- Dua gap spesifikasi diverifikasi: Statistik hanya memiliki tiga KPI dan Morning Report masih 14 kolom tanpa pagination/sort/detail baca-saja. Keduanya dinilai FAIL pada audit cakupan.
- Ketidaksesuaian akses ambulans untuk Dokter/Perawat dan monitoring Kepala IGD masih HIGH.
- Kontrol antrean audio/fullscreen, jumlah seed ambulans, dan kelengkapan form perjalanan memiliki gap MEDIUM.
- Matriks audit mencatat 70 PASS, 2 FAIL, 1 BLOCKED, 17 NOT TESTED dari 90 skenario representatif: keberhasilan **97,2%**, cakupan **80,0%**. Ini bukan klaim seluruh spesifikasi lulus.
- File audit: `docs/AUDIT_TAHAP_5A.md`, `docs/BUG_REPORT.md`, `docs/TEST_CASES.md`, `docs/ROLE_ACCESS_MATRIX.md`; checklist manual ditambahkan ke `docs/UJI.md`.
- Gap HIGH pada role ambulans, statistik, dan Morning Report tetap terbuka dan tidak ditangani sebagai perubahan fungsional pada 5B.

## Tahap 5B — Redesign UI/UX responsif

### Implementasi

- [x] Menambahkan design system sebagai lapisan CSS yang kompatibel dengan tampilan lama: token warna, tipografi dengan fallback sistem, komponen, status, reduced motion, dan aturan responsif.
- [x] Memperbarui branding/header, breadcrumb, jam WIB, role badge, menu navigasi mobile, halaman login, dan layar antrean TV.
- [x] Menambahkan aset SVG lokal untuk tanda SIMRS IGD dan ilustrasi login; tidak menambah font atau dependensi eksternal.
- [x] Memperjelas presentasi kategori triase dan status ambulans serta mengisolasi scroll tabel lebar di dalam container.
- [x] Menyelaraskan posisi ikon dan padding input pencarian ruangan pada desktop maupun ponsel.
- [x] Memperbaiki hyphen pada pola validasi HTML di form admin yang sebelumnya tidak valid di browser modern.
- [x] Mempertahankan route, autentikasi/izin, database, data, field form, API, logika bisnis, ekspor, audio antrean, dan perilaku cetak yang sudah ada.

### Pengujian aktual dan batasan

- Browser Chromium lokal: 17 route GET menghasilkan HTTP 200; tidak ditemukan overflow halaman pada seluruh 17 halaman di 1024 px maupun 390 px.
- Ruangan IGD diuji pada tujuh viewport: 1920×1080, 1366×768, 1280×720, 1024×768, 768×1024, 390×844, dan 360×800; tidak ditemukan overflow. Login juga tidak overflow pada 390×844 dan 360×800.
- Menu mobile/Escape/fokus, toggle password/label accessible, dua pola validasi form admin, lima canvas Statistik, dan respons attachment HTTP 200 untuk lima endpoint ekspor diperiksa di browser.
- State loading login diperiksa dengan event submit sintetis dan nilai dummy tanpa mengirim request autentikasi.
- `php -l` seluruh 36 file PHP di `web/`, `tools/`, dan `tests/`: lulus.
- `tests/smoke.php`: **21/21 lulus**.
- `node --check web/assets/js/app.js`: lulus.
- Screenshot browser login, Ruangan IGD desktop/mobile, triase, pemeriksaan, histori, ambulans/master/DRM 80, Statistik, Morning Report desktop/mobile, operator/TV, dan halaman admin tersedia dalam sesi; tidak disimpan ke repository.
- Layar antrean baru memperbarui waktu sinkronisasi saat tab visible. Tidak dilakukan request login/perubahan data, uji klinis/admin melalui POST, cetak fisik, unduh dan inspeksi isi ekspor, atau aktivasi suara. Polling saat tab hidden tidak diuji.
- `tests/http_integration.php`, pengujian lintas browser/perangkat, hosting, push, dan deployment tidak dilakukan pada putaran UI ini. Database dan data tidak diubah.
- Detail design system, audit UI, dan matriks responsif tersedia di `docs/UI_DESIGN_SYSTEM.md`, `docs/AUDIT_UI_UX.md`, dan `docs/RESPONSIVE_TEST.md`.
- Gap HIGH Tahap 5A masih terbuka; proyek belum dinyatakan siap masuk finalisasi Tahap 5C.

## Tahap 5C — keamanan dan integritas database

### Implementasi

- [x] Cookie `Secure` otomatis saat HTTPS terdeteksi; mode hosting dapat mewajibkan HTTPS. Mode localhost HTTP tetap tersedia dan `X-Forwarded-Proto` tidak dipercaya dari request.
- [x] Mengaktifkan strict session mode, cookie-only, menonaktifkan session ID URL, menyamakan atribut cookie logout, serta merotasi sesi dan token CSRF jika role berubah.
- [x] Mencatat logout, penolakan izin pengguna terautentikasi, dan ekspor laporan pada audit log yang sudah ada; percobaan login tetap memakai hash username/IP.
- [x] Membuat panduan `SECURITY.md`, operasi database/backup/restore, audit keamanan/integritas, dan memperbarui ERD, README, test cases, matriks role serta migrasi.
- [x] Backup privat sebelum perubahan; restore ke database uji terisolasi. Tidak ada migrasi atau perubahan tabel di Tahap 5C.

### Pengujian aktual dan batasan

- Restore PASS: 21 tabel dan 257 baris; metadata struktur dan jumlah per tabel sama dengan sumber.
- Integritas clone: 0 orphan FK, MRN/nomor kunjungan ganda, kunjungan aktif ganda per pasien, triase hilang, tiket ganda, atau reservasi aktif unit/pengemudi tumpang tindih.
- `tests/smoke.php`: 22/22 PASS; seluruh file PHP yang disentuh lulus `php -l`.
- `tests/http_integration.php`: 52/52 PASS pada salinan proyek dan database uji; menguji cookie localhost, rotasi sesi/token saat perubahan role, audit login/logout/denial/ekspor, serta regresi core. Setelah cleanup clone kembali ke 21 tabel/257 baris.
- `require_https=true` menolak request HTTP dengan status 400; deteksi HTTPS dan forwarded header diverifikasi melalui smoke test. Hosting, reverse proxy/TLS aktual, dan pemulihan disaster-recovery belum diuji.
- Database sumber tidak diubah. Backup privat dipertahankan; database uji sementara dihapus setelah seluruh validasi. Tidak ada commit/push/deployment dan tidak memulai Tahap 5D.
- Gap HIGH audit 5A tetap terbuka; detail status ada di `docs/AUDIT_DATABASE_SECURITY.md`.
