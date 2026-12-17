# SIMRS IGD — modul demo akademik

Aplikasi mandiri untuk simulasi alur Instalasi Gawat Darurat. Seluruh identitas dan catatan yang ditampilkan harus fiktif. Aplikasi bukan alat pelayanan klinis dan tidak boleh dipakai untuk pasien nyata.

## Status dan fitur

Tahap 1–4 menyediakan login berbasis sesi/peran, alur ruangan dan pemeriksaan, histori transaksi, ambulans dan antrean administrasi, Statistik IGD, serta Morning Report dari database. Laporan memiliki lima grafik, filter periode WIB, pembanding periode sebelumnya dan unduhan CSV/XLSX. Chart.js tidak tersedia sebagai aset lokal; grafik memakai canvas lokal dengan tabel rincian tetap tersedia. File XLSX Open XML dibuat tanpa Composer atau layanan eksternal. Akun tidak ditanam dalam kode atau seed.

| Peran demo | Akses aplikasi |
|---|---|
| `admin` | Fitur tahap 1–4 dan pengelolaan akun, ruangan, unit/pengemudi |
| `administrasi` | Daftar ruangan, konfirmasi status berkas RM, ambulans dan antrean |
| `perawat` | Ruangan, triase, catatan perawat, perpindahan, histori; tanpa hak diagnosis/disposisi |
| `dokter` | Ruangan, triase, pemeriksaan/diagnosis, perpindahan, penyelesaian, histori dan laporan |
| `kepala_igd` | Ruangan, histori, Statistik IGD, Morning Report dan unduhan baca-saja |
| `petugas_ambulans` | Log/permintaan ambulans dan alur antrean; tanpa akses ke diagnosis klinis |

`admin`, `kepala_igd`, `dokter`, `perawat`, dan `administrasi` dapat membuka agregat Statistik IGD dan Morning Report. Pada Morning Report untuk `administrasi`, diagnosis, tindakan, disposisi dan nama petugas klinis disembunyikan baik di halaman maupun ekspor; `petugas_ambulans` tidak mendapat akses. Statistik memakai satu kunjungan sebagai satu transaksi, waktu masuk WIB, ruang awal untuk distribusi ruang, dan seluruh riwayat pasien untuk membedakan Baru/Lama. Distribusi Ranap hanya membandingkan kunjungan selesai berdisposisi Pulang atau Rawat Inap; kunjungan lain dicatat sebagai dikecualikan.

## Kebutuhan

- PHP 8.2 atau lebih baru (diperiksa pada PHP 8.5), ekstensi `PDO` dan `pdo_mysql`
- MySQL/MariaDB dengan InnoDB; diuji pada MariaDB XAMPP 10.11
- Apache XAMPP untuk aturan `.htaccess`; server PHP lokal juga didukung, tetapi mengabaikan `.htaccess`
- Browser modern. Bootstrap 5 dan Bootstrap Icons disimpan di `web/assets/vendor/`.

## Menjalankan pada Windows dengan XAMPP

### 1. Nyalakan MySQL dan buat database demo

1. Buka XAMPP Control Panel dan tekan **Start** pada MySQL. Apache dibutuhkan untuk phpMyAdmin, bukan untuk server PHP bawaan.
2. Buka `http://localhost/phpmyadmin`.
3. Buat database baru bernama `simrs_igd_demo` dengan collation `utf8mb4_unicode_ci`.
4. Pilih database tersebut, impor `database/schema.sql`. Skema memuat 13 master ruangan agar aplikasi dapat dipakai tanpa sampel pasien. Untuk data contoh, impor berurutan `database/seed_demo.sql`, `database/seed_stage3_demo.sql`, lalu `database/seed_stage4_demo.sql`; seed Tahap 4 menambahkan 300 kunjungan sintetis lintas enam bulan pada 250 pasien, beberapa kunjungan ulang, perpindahan dan pemeriksaan demo. Seed ini idempoten dan **tidak** menambahkan akun atau sandi. Gunakan hanya database demo kosong/terpisah.

Jika Anda sudah memasang versi tahap 1 pada database yang berisi data, **jangan impor `schema.sql` ulang**. Backup database privat, lalu impor satu kali `database/migrations/001_stage2_examinations.sql` ke database itu untuk menambah catatan pemeriksaan, catatan penyelesaian dan pengunci pengelolaan admin. Migrasi ini tidak menghapus data kunjungan.

Jika database sudah menerapkan migrasi `001`, jalankan satu kali `database/migrations/002_stage2_detail_fields.sql` setelah backup. Migrasi ini hanya menambah kolom dan tabel untuk SOAP, alamat, kapasitas, konfirmasi berkas, perpindahan, penyelesaian, tindakan medis dan riwayat koreksinya. Database baru yang memakai `schema.sql` terbaru tidak perlu menjalankan migrasi `002`.

Jika database sudah menerapkan migrasi `002`, backup dahulu lalu jalankan satu kali `database/migrations/003_stage3_ambulance_queue.sql`. Migrasi menambah role `petugas_ambulans` serta tabel ambulans dan antrean secara aditif. Database yang telah memakai `003` perlu menjalankan satu kali `database/migrations/004_stage5a_ambulance_reservations.sql` setelah backup; migrasi ini menambah status tiba, waktu tiba dan indeks reservasi tanpa menghapus data. Untuk master dan sampel demo, jalankan `database/seed_stage3_demo.sql`; seed ini dapat dijalankan ulang dan tidak membuat akun atau sandi. Instalasi baru cukup memakai `schema.sql` terbaru, lalu seed demo secara opsional dalam urutan di atas. Tahap 4 tidak menambah atau mengubah tabel sehingga tidak memerlukan migrasi. Gunakan database lokal terpisah per anggota kelompok. Jangan mengimpor schema atau seed contoh ke database yang berisi data operasional.

### 2. Isi konfigurasi lokal

Dari PowerShell pada root proyek:

```powershell
if (-not (Test-Path .\web\app\config\local.php)) { Copy-Item .\web\app\config\example.php .\web\app\config\local.php }
notepad .\web\app\config\local.php
```

Isi `db.name`, `db.username`, dan `db.password` berdasarkan database lokal XAMPP. Host default adalah `127.0.0.1`; konfigurasi contoh memakai `root` tanpa sandi yang umum pada XAMPP baru, tetapi gunakan nilai yang benar pada komputer Anda. `local.php` diabaikan Git dan tidak boleh dibagikan. Pada localhost HTTP, biarkan `secure_cookies` dan `require_https` bernilai `false`. HTTPS yang terdeteksi otomatis memakai cookie `Secure`; untuk hosting aktifkan keduanya. Jika TLS berakhir di reverse proxy, konfigurasi web server harus menandai koneksi backend sebagai HTTPS. Aplikasi sengaja tidak mempercayai `X-Forwarded-Proto` dari request.

### 3. Buat akun demo

Jalankan dari root proyek:

```powershell
& "C:\xampp\php\php.exe" .\tools\create_user.php
```

Masukkan nama pengguna, nama tampilan fiktif, peran, lalu sandi minimal 12 karakter dua kali pada prompt tersembunyi. Skrip membuat file `tools/private/create-user-*.sql` berisi hash password, bukan kata sandinya. Impor file itu ke database demo yang sesuai melalui phpMyAdmin; setelah akun berhasil dibuat, hapus file privat tersebut. Folder/file tersebut diabaikan Git. Jangan menaruh password pada argumen perintah atau source code.

### 4. Jalankan aplikasi

Simpan proyek di luar `htdocs`, misalnya `C:\Proyek\simrs-igd`, lalu dari root proyek:

```powershell
& "C:\xampp\php\php.exe" -S 127.0.0.1:8080 -t web
```

Buka [http://127.0.0.1:8080/](http://127.0.0.1:8080/), lalu masuk dengan akun yang tadi diimpor. Jika port 8080 dipakai, pilih port lain seperti 8081 dan sesuaikan URL. PHP development server mengabaikan `.htaccess`; seluruh route tetap melalui `web/index.php`, konfigurasi tidak pernah ditampilkan langsung oleh PHP, dan file internal memeriksa bootstrap. Untuk uji Apache, atur DocumentRoot virtual host ke folder `web/` (bukan root repo) dan aktifkan `mod_rewrite`/`AllowOverride`.

### 5. Cek otomatis

```powershell
& "C:\xampp\php\php.exe" .\tests\smoke.php
Get-ChildItem .\web, .\tools, .\tests -Filter *.php -Recurse | ForEach-Object { & "C:\xampp\php\php.exe" -l $_.FullName }
```

Untuk tes integrasi tahap 1–2, pastikan database lama sudah menerapkan migrasi terbaru, lalu jalankan server lokal pada port 8080:

```powershell
& "C:\xampp\php\php.exe" .\tests\http_integration.php
```

Tes membuat dan membersihkan akun/pasien/ruang sintetis sementara pada database yang dikonfigurasi. Jangan arahkan tes ini ke database produksi atau hosting. Skenario manual ada di [docs/UJI.md](docs/UJI.md); status tes aktual tercatat di [docs/PROGRESS.md](docs/PROGRESS.md).

Operasi tahap 3 dan laporan tahap 4 belum memiliki tes HTTP/database otomatis yang aman dijalankan pada database terpakai. Uji formulir dan laporan pada database demo terpisah; skenario ada di `docs/UJI.md`. URL TV `index.php?page=antrian-layar` dan `index.php?page=antrian-layar-baru` sengaja dapat dibuka tanpa login, sedangkan laporan memerlukan sesi berizin.

### Tahap 4 — Statistik IGD dan Morning Report

- **Statistik IGD**: pilih 1/3/6/12 bulan kalender (default 6 bulan sampai hari ini) atau rentang khusus. Semua rentang memakai awal inklusif dan akhir eksklusif hari berikutnya WIB. KPI membandingkan total kunjungan dengan rentang sebelumnya sepanjang jumlah hari yang sama. Lima panel menampilkan transaksi harian/bulanan, persentase berdasarkan ruangan awal, Baru/Lama dari urutan kunjungan sepanjang seluruh riwayat, dan Pulang/Rawat Inap dengan jumlah yang dikecualikan. Hari/bulan tanpa kunjungan tetap ditampilkan nol; denominator nol tidak menghasilkan NaN.
- **Morning Report**: default tanggal masuk kemarin sampai hari ini, pencarian nama/RM, dan filter lokasi terakhir. Ekspor mengambil seluruh hasil sesuai filter (bukan hanya halaman yang terlihat). CSV ber-BOM melindungi teks dari formula spreadsheet; XLSX adalah workbook Open XML yang dibuat lokal tanpa paket tambahan. Cetak menggunakan layout A4 lanskap.
- Grafik canvas tidak memerlukan Chart.js, internet, atau data hardcode. Tabel rincian yang bisa dibuka tetap menyediakan angka sumber jika JavaScript/canvas tidak tersedia. Tidak ada endpoint laporan publik. Untuk `administrasi`, kolom klinis dan disposisi diredaksi pada query, halaman, CSV dan XLSX.
- Tidak ada migrasi Tahap 4; seed opsional `database/seed_stage4_demo.sql` menambah 300 kunjungan/250 pasien sintetis dan tidak membuat akun. Jangan jalankan seed di database berisi data nyata.

## GitHub tim

- Clone repo tim ke komputer anggota atau buat repo baru; jangan mencampur riwayat/berkas pribadi.
- Sebelum menambah konfigurasi, dump, data hasil ekspor, akun, atau gambar referensi, periksa `.gitignore`. Berkas `schema.sql`, seed fiktif dan migrasi aman tetap dilacak.
- Contoh alur PowerShell dari root:

```powershell
git switch -c fitur/igd-ruangan
git status
git check-ignore -v .\web\app\config\local.php
git add README.md .gitignore database docs tests tools web
git diff --cached
git commit -m "Bangun fondasi modul IGD"
git push -u origin fitur/igd-ruangan
```

Ajukan pull request ke `main` setelah ditinjau. Jangan force push. Git menyimpan kode dan perubahan skema, bukan isi database yang sedang dipakai. Pilih berkas staging dengan teliti dan jangan pernah commit konfigurasi privat, data pasien, kata sandi, token FTP, dump lokal, atau hasil ekspor.

## InfinityFree — paket presentasi manual

Paket website siap diunggah ada di `deploy/htdocs/`; untuk database baru impor `deploy/database/simrs_infinityfree_demo.sql`. Database instalasi lama cukup memakai migrasi `deploy/database/migrations/005_presentation_data.sql` setelah backup. Panduan upload, konfigurasi privat, pembuatan akun, dan pemeriksaan awal: [deploy/README.md](deploy/README.md). Tidak ada kredensial atau akun bawaan. Hosting aktual belum diuji; cek versi PHP/MySQL dan HTTPS pada akun sebelum dipakai.

## Pembaruan aman

Satu anggota menjadi penanggung jawab rilis. Buat backup database secara privat, uji migrasi di database lokal, jalankan hanya migrasi baru berurutan lewat phpMyAdmin, upload berkas yang berubah tanpa menimpa konfigurasi hosting, lalu uji login dan alur terkait. Jika gagal, pulihkan file rilis sebelumnya dan backup database yang sudah diverifikasi. Push GitHub tidak memperbarui hosting otomatis.

Panduan backup/restore, migrasi, integritas data, dan audit lokal ada di [database/README.md](database/README.md) dan [docs/AUDIT_DATABASE_SECURITY.md](docs/AUDIT_DATABASE_SECURITY.md). Tidak ada perubahan struktur database pada Tahap 5C.

## Status tahap 5A dan 5B

Audit fungsional Tahap 5A dan daftar skenario aktual/tertunda ada di `docs/AUDIT_TAHAP_5A.md`, `docs/BUG_REPORT.md`, `docs/TEST_CASES.md`, dan `docs/ROLE_ACCESS_MATRIX.md`. Perbaikan 5A mencakup landing page Petugas Ambulans serta alur reservasi/status kedatangan ambulans melalui migration `004`. Redesign visual responsif Tahap 5B didokumentasikan di `docs/UI_DESIGN_SYSTEM.md`, `docs/AUDIT_UI_UX.md`, dan `docs/RESPONSIVE_TEST.md`. Gap HIGH dari audit 5A pada cakupan role ambulans, KPI Statistik, dan kelengkapan/pagination/detail Morning Report tetap terbuka; penyelesaian visual 5B bukan bukti bahwa aplikasi siap masuk finalisasi 5C.

## Tahap 5C — keamanan dan integritas database

Session cookie otomatis memakai `Secure` ketika HTTPS terdeteksi; hosting dapat mewajibkan HTTPS, sementara localhost HTTP tetap didukung. Strict session mode, audit akses/ekspor, dan rotasi sesi saat perubahan role diterapkan. Backup lokal berhasil dipulihkan dan diverifikasi pada database uji terisolasi; database sumber tidak diubah. Tidak ada perubahan skema, commit, push, deployment, atau pekerjaan Tahap 5D. Hasil lengkap, batas pengujian dan petunjuk operasional ada di [SECURITY.md](SECURITY.md), [docs/AUDIT_DATABASE_SECURITY.md](docs/AUDIT_DATABASE_SECURITY.md), dan [database/README.md](database/README.md). Hosting publik dan TLS aktual belum diuji; gap fungsional HIGH Tahap 5A tetap terbuka.

## Keputusan demo yang perlu dikonfirmasi

- **Transaksi** berarti satu kunjungan IGD, termasuk kunjungan aktif.
- Kategori triase manual demo: P1, P2, P3; aplikasi tidak memberi rekomendasi klinis.
- Seed menggunakan nama pasien rekaan, nomor RM berurutan, serta distribusi tanggal relatif pada tanggal impor.
- DRM 80 hanya formulir simulasi, bukan format resmi; status perjalanan dan definisi izin harus dicocokkan dengan dosen/tim. Antrean adalah administrasi dan tidak menentukan prioritas medis.

## Struktur

```text
database/         schema, seed fiktif dan migrasi
docs/             ERD, uji manual, progres
tests/            smoke test PHP
tools/            skrip CLI lokal
web/              document root untuk Apache/hosting
  app/            konfigurasi, core, dan view PHP
  assets/         CSS, JavaScript, vendor
```
