# Uji lokal

## Otomatis

Jalankan dari root proyek:

```powershell
& "C:\xampp\php\php.exe" .\tests\smoke.php
Get-ChildItem .\web, .\tools, .\tests -Filter *.php -Recurse | ForEach-Object { & "C:\xampp\php\php.exe" -l $_.FullName }
```

`tests/smoke.php` memeriksa helper HTML/URL/WIB, parser tanggal Tahap 3, periode laporan WIB, persentase dan denominator disposisi, mitigasi formula CSV, tanda tangan XLSX, serta izin/redaksi peran. Status aktual dicatat di `docs/PROGRESS.md`.

Untuk tes HTTP terpadu, siapkan database demo yang sudah dimuat schema dan seed, lalu jalankan server pada `127.0.0.1:8080` di terminal pertama. Di terminal kedua:

```powershell
& "C:\xampp\php\php.exe" .\tests\http_integration.php
```

Tes membuat akun, pasien dan ruangan fiktif sementara dengan nama acak, memeriksa login, CSRF, izin peran, penyimpanan triase, pencarian setelah reload, pencegahan duplikasi aktif, konfirmasi RM, pemeriksaan, pemisahan hak diagnosis, versi perubahan usang, perpindahan, penyelesaian, kunjungan kedua dengan RM sama, histori, kelola/reset/nonaktifkan akun, master ruangan, konfigurasi langsung dan logout; data tes tersebut dibersihkan sesudahnya. Arah tujuannya dibatasi ke `localhost`/`127.0.0.1`.

Jalankan `tests/http_integration.php` hanya pada database demo terpisah: tes ini membuat dan menghapus data uji. Jangan jalankan pada database bersama atau produksi.

## Uji manual tahap 1–2

1. Impor `database/schema.sql`, lalu `database/seed_demo.sql` pada database demo kosong.
2. Buat akun `admin` atau `perawat` melalui `tools/create_user.php`, impor SQL privat yang dihasilkan, dan hapus file tersebut.
3. Login: kredensial salah harus ditolak; gunakan sesi akun aktif untuk masuk.
4. Buka `+ Triage`, cari `DEMO-RM-0001`, pilih pasien; periksa ringkasan pasien dan kunjungan aktif.
5. Tambahkan pasien fiktif baru dengan kategori P1, ruang P1, dan tanpa tanda vital; simpan. Catat nomor RM/kunjungan yang muncul.
6. Muat ulang `Ruangan IGD`; kunjungan harus tetap terlihat di ruang tujuan, triase dan waktu WIB tetap ada, dan tanda vital kosong tidak terisi angka buatan.
7. Cari nomor RM tersebut; kartu yang sama harus muncul. Ulangi simpan untuk pasien yang sudah aktif; sistem harus mengarahkan kembali ke daftar dan tidak membuat kunjungan aktif kedua.
8. Uji akun `administrasi` membuka `+ Triage`: server harus menolak akses. Ubah token CSRF pada form triase sebelum kirim; server harus menolak permintaan.
9. Buka langsung `/app/config/local.php`, `/app/config/example.php`, `/app/bootstrap.php`, dan view PHP; semua harus ditolak tanpa isi konfigurasi. Aturan Apache melindungi seluruh `app/`, pemeriksaan bootstrap juga menolak akses langsung pada server PHP bawaan.
10. Buka kartu pasien di ruangan dan klik **Pemeriksaan**; pastikan ringkasan identitas, triase, konfirmasi berkas dan kronologi ruangan tampil dari database.
11. Login sebagai `administrasi`, konfirmasi berkas RM melalui POST, lalu verifikasi nama petugas dan waktu. Role ini harus ditolak bila mencoba membuka triase/pemeriksaan diagnosis.
12. Login sebagai `perawat`, simpan catatan keluhan/temuan/tindakan/tindak lanjut, lalu coba kirim diagnosis lewat permintaan langsung; server tidak boleh menyimpan diagnosis dari perawat.
13. Login sebagai `dokter`, simpan diagnosis, pindahkan pasien ke OBSERVASI dan pastikan lokasi saat ini berubah serta jejak ruang asal/tujuan/petugas/waktu tetap terlihat.
14. Buka Pemeriksaan di dua tab. Simpan perubahan dari tab pertama, lalu kirim versi formulir lama dari tab kedua; perubahan kedua harus ditolak dengan pesan muat ulang, bukan menimpa data baru.
15. Selesaikan kunjungan dengan disposisi, waktu keluar, dan catatan. Kartu aktif harus hilang, histori menampilkan transaksi yang sama, dan detailnya hanya-baca. Coba buat kunjungan kedua dengan pasien/RM sama; harus diizinkan setelah kunjungan pertama selesai.
16. Login sebagai `admin`; buat akun fiktif, reset sandi, nonaktifkan akun uji dan pastikan sesi yang terbuka tidak lagi dapat mengakses halaman. Akun admin terakhir tidak boleh dinonaktifkan.
17. Buat ruangan uji, edit nama/urutan, nonaktifkan setelah kosong. Ruang yang masih ditempati kunjungan aktif tidak boleh dinonaktifkan; histori ruang kunjungan lama tetap tersedia.
18. Pada Histori Transaksi uji pencarian, rentang masuk, ruang terakhir, status, reset, paginasi, rentang terbalik dan tanggal tidak valid.
19. Periksa tampilan pada lebar 1366, 1024, dan 390 px, urutan ruangan, tabel scroll, kontras dan fokus keyboard. Tidak ada tombol palsu untuk tahap selanjutnya.
20. Pada detail kunjungan periksa identitas (termasuk alamat bila tersedia), waktu/petugas triase, tanda vital dan tab/tautan bagian.
21. Login sebagai administrasi, buka modal File RM pada kartu, isi catatan fiktif, konfirmasi, lalu pastikan status, nama petugas, waktu dan catatan tetap ada setelah reload.
22. Login sebagai dokter/perawat, simpan bagian Subjective, Objective dan Plan SOAP; pastikan catatan tampil bertanggal di kronologi dan riwayat.
23. Tambah tindakan medis dengan nama, keterangan, waktu, pelaksana dan catatan; koreksi tindakan lalu buka riwayat untuk memeriksa snapshot pembuatan dan koreksi.
24. Pindahkan pasien dengan alasan, waktu, petugas otomatis dan catatan tambahan. Pastikan kartu hanya berada di ruang tujuan serta lokasi awal, nomor RM, nomor kunjungan dan kategori triase tetap.
25. Selesaikan sebagai dokter dengan status Pulang, Rawat Inap, Rujuk, dan Lainnya pada kunjungan uji terpisah. Isi ruangan tujuan atau rumah sakit tujuan bila sesuai; konfirmasi modal, lalu periksa diagnosis/kondisi/dokter/waktu/tindak lanjut tersimpan.
26. Pada Histori pastikan seluruh kolom dan durasi tampil, Detail membuka kronologi lengkap, cetak menampilkan ringkasan, dan Export CSV mengikuti filter tanpa berhenti pada batas halaman.
27. Pada Master Ruangan isi kapasitas lalu ubah; pastikan status aktif, jumlah pasien, dan larangan menonaktifkan ruang berpenghuni masih berlaku.

Pengujian database dua tab, transaksi bersamaan dan deployment InfinityFree belum termasuk uji smoke tahap ini; lakukan sebelum tahap rilis.

## Uji manual tahap 3 — database demo terpisah

1. Pada database demo setelah tahap 2, jalankan `database/migrations/003_stage3_ambulance_queue.sql`, lalu migration audit `004_stage5a_ambulance_reservations.sql` satu kali; setelahnya jalankan `database/seed_stage3_demo.sql`. Jalankan seed sekali lagi: jumlah unit/pengemudi dan data seed tidak boleh berlipat. Jangan menjalankan migration ulang.
2. Buat akun `petugas_ambulans` melalui `tools/create_user.php`. Login lalu pastikan menu Ambulans dan Antrian terlihat, tetapi menu triase/pemeriksaan diagnosis tidak diberi izin. Pastikan akses URL master ambulans admin ditolak; login `admin` untuk CRUD unit/pengemudi, lalu nonaktifkan master tanpa menghilangkan log lama.
3. Tambah log ambulans dengan waktu telepon saat ini, pemohon/lokasi/tujuan fiktif, unit dan pengemudi demo. Coba waktu telepon masa depan serta waktu format salah; server harus menolak tanpa membuat log.
4. Buka detail, konfirmasi permintaan, lalu tandai berangkat dan selesai. Pastikan `confirmed_at` dan `departed_at` berbeda dan timeline mencatat masing-masing. Kirim status melompati urutan; server harus menolak. Buat satu permintaan lain, batalkan sebelum berangkat dengan alasan wajib.
5. Isi DRM 80 simulasi, simpan, buka kembali, cetak A4, tautkan ke log melalui daftar. Pastikan nomor permintaan unik, data bertahan setelah reload, dan label simulasi/non-resmi tampak. Hubungkan ke kunjungan bila tersedia.
6. Di dua akun operator/mesin yang berbeda, ambil nomor berurutan pada tanggal sama; keduanya harus berbeda. Periksa baris counter terkunci dan unique tanggal+nomor. Kirim ulang tiket dari akun yang sama dalam lima detik; server harus membatasi pengambilan berulang. Mesin hanya menyediakan ambil/cetak. Pengujian tanggal berikutnya memakai tanggal WIB hari berikutnya pada database demo terpisah.
7. Operator panggil tiket berikutnya melalui Loket 1, panggil ulang, skip, kembalikan, mulai dan selesai; tiap aksi harus menambah event, sementara panggilan ulang tidak menambah tiket. Tautkan tiket ke kunjungan aktif, lalu periksa list dan histori event.
8. Buka kedua layar TV tanpa sesi operasional. Periksa nomor besar, loket, tiga panggilan terakhir, sinkronisasi, tombol refresh dan suara. Tab tersembunyi tidak boleh polling. Dari endpoint `index.php?page=antrian-json`, pastikan hanya `current`/`recent` berisi nomor, loket, waktu, ID event; tidak boleh ada nama, RM, ID pasien, ID kunjungan, maupun data klinis.
9. Kirim form perubahan dengan token CSRF salah dan akses operator tanpa role yang cocok; server harus menolak. Periksa keyboard (Enter/Space/Escape) pada dropdown navigasi serta tampilan 1366, 1024, dan 390 px.

Tes manual ini **belum dijalankan** pada database selama implementasi. Jangan gunakan database produksi/bersama yang berisi data nyata.

## Uji tahap 4 — database demo terpisah

1. Pada database demo kosong, impor schema, lalu `seed_demo.sql`, `seed_stage3_demo.sql`, dan `seed_stage4_demo.sql`. Seed Tahap 4 idempoten; pastikan 300 `DEMO4-VIS-*` dan 250 `DEMO4-RM-*` terbentuk. Jangan jalankan seed di database yang dipakai untuk layanan.
2. Login sebagai `admin`, `kepala_igd`, `dokter`, atau `perawat`; menu **Laporan & Statistik** dan **Morning Report** harus tersedia. Akses langsung URL `statistik`, `morning-report`, `statistik-csv`, `statistik-xlsx`, `morning-report-csv`, dan `morning-report-xlsx` harus mengikuti izin sesi, bukan hanya menyembunyikan menu. `administrasi` boleh membuka report operasional namun tidak boleh melihat diagnosis, diagnosis tambahan, tindakan, disposisi atau nama petugas klinis di halaman maupun ekspor. `petugas_ambulans` harus menerima 403 untuk seluruh rute laporan dan ekspor.
3. Statistik default harus memilih enam bulan kalender berjalan hingga hari ini (zona Asia/Jakarta). Uji pilihan 1/3/6/12 bulan, tanggal khusus, akhir bulan/tahun, tanggal tidak valid dan rentang terbalik. Rentang khusus salah harus kembali ke enam bulan dengan pesan; batas akhir SQL adalah pukul 00:00 WIB hari sesudah tanggal akhir.
4. Rekonsiliasi angka dengan data terisolasi empat kunjungan dalam bulan yang sama: pasien A pertama Pulang, A kedua Rawat Inap, pasien B Rujuk, dan pasien C Aktif; ruang awal berurutan P1, P2, P1, P3. Hasil yang diharapkan: total 4, Baru 75%, Lama 25%, P1 50%, P2 25%, P3 25%, Pulang dan Rawat Inap masing-masing 50%, serta 2 kunjungan dikecualikan. Filter tanggal yang hanya menyisakan kunjungan kedua A harus tetap menghitung Lama karena seri Baru/Lama memakai seluruh histori pasien, bukan hasil filter.
5. Jumlah harian harus berjumlah sama dengan bulanan untuk periode yang sama. Pastikan tanggal tanpa kunjungan tampil nol. Periksa ruang dengan denominator nol, pasien dengan waktu masuk sama (ID lebih kecil menjadi kunjungan pertama), disposisi lain, pasien aktif, dan perubahan lokasi: statistik ruang harus memakai ruang awal dan satu kunjungan hanya dihitung sekali.
6. Pada Morning Report, tanpa filter pencarian gunakan tanggal kemarin sampai hari ini; filter ruang menggunakan lokasi terkini, satu baris mewakili satu kunjungan, dan kunjungan aktif menunjukkan ruang terakhir saat ini. Pastikan usia dihitung pada tanggal masuk dan diagnosis/tindakan berasal dari pemeriksaan terakhir. Tes nama/RM yang memuat koma, tanda kutip dan teks formula seperti `=1+1`.
7. Unduh CSV dan XLSX dari kedua halaman. Pastikan BOM CSV, seluruh hasil filter (bukan hanya baris tampilan pertama), kolom berurutan sesuai tabel, tidak ada formula yang bisa dieksekusi, dan XLSX dapat dibuka sebagai workbook. Cetak Morning Report sebagai lanskap; uji juga tabel bergulir pada lebar ponsel dan checkbox seri Distribusi Ruangan.
8. Refresh/login ulang setelah penyimpanan pada halaman pemeriksaan, lalu pastikan angka laporan mengikuti database dan bukan nilai hardcode. Jalankan `tests/smoke.php`, `php -l` dan `node --check web/assets/js/report-charts.js`.

Status aktual Tahap 4: smoke dan lint tercatat di `docs/PROGRESS.md`. Tes database, HTTP terautentikasi, validasi file di Excel/browser, cetak fisik, tampilan responsif dan hosting **belum dijalankan** pada putaran implementasi ini; lakukan hanya pada database dan lingkungan demo privat.

## Audit tahap 5A — regression dan uji yang tertunda

### Otomatis yang sudah dijalankan

```powershell
& "C:\xampp\php\php.exe" .\tests\smoke.php
Get-ChildItem .\web, .\tools, .\tests -Filter *.php -Recurse | ForEach-Object { & "C:\xampp\php\php.exe" -l $_.FullName }
node --check .\web\assets\js\app.js
node --check .\web\assets\js\queue-tv.js
node --check .\web\assets\js\report-charts.js
```

Hasil aktual: smoke **21/21**, lint seluruh **36 PHP**, dan syntax **3 JavaScript** lulus. Integration tahap 1–2 **48/48** lulus pada database lokal demo. Enam route laporan tanpa sesi redirect login. Migrasi 004 diterapkan secara aditif pada database demo yang sudah menerapkan 003; verifikasi menunjukkan kolom `arrived_at`, status `tiba_di_lokasi`, dua index reservasi, 40 visit dan satu log yang sebelumnya ada tetap tersimpan.

### Migrasi audit

Database yang sudah menerapkan migration 003 harus dibackup, lalu migration `database/migrations/004_stage5a_ambulance_reservations.sql` dijalankan satu kali. Jangan ulangi migration ini pada database yang sudah memiliki `arrived_at`/index baru. Database baru memakai `schema.sql` terkini dan tidak menjalankan migration 004.

### Uji manual wajib sebelum tahap 5B

1. Gunakan hanya database demo terpisah. Login sebagai keenam role dan uji username/password benar/salah/tidak ada/kosong/nonaktif; pastikan redirect, menu, timeout, logout, dan URL langsung sesuai matriks.
2. Buat perjalanan ambulans dengan unit/pengemudi yang tersedia. Konfirmasi, berangkat, tiba di lokasi, selesai; verifikasi empat timestamp dan timeline. Coba transisi tidak urut dan resource nonaktif.
3. Dengan dua sesi/operator dan dua koneksi request bersamaan, konfirmasi dua perjalanan memakai unit sama dan uji kasus driver sama/unit berbeda. Tepat satu reservasi harus berhasil; setelah pembatalan/selesai, resource boleh digunakan kembali.
4. Uji lima status perjalanan, daftar unit yang tersedia, validasi waktu, DRM 80, relasi log/visit dan pembatalan.
5. Jalankan antrean dari dua worker server yang berbeda, ambil nomor bersamaan, panggil, ulang, skip, kembalikan, mulai dan selesai. Pastikan TV/JSON tetap bebas PII; uji pengumuman suara, tombol volume, fullscreen, refresh, tab tersembunyi, dan reset tanggal WIB.
6. Statistik: buat fixture empat kunjungan pada schema terpisah (dua visit pasien A, B, C; P1/P2/P1/P3; Pulang/Rawat Inap/Rujuk/Aktif). Jalankan SQL independen dan cocokkan semua jumlah/persentase. Uji data kosong, boundary WIB, tahun baru, multiple exam/action/transfer, pasien lama dari histori sebelum filter dan pembagian nol.
7. Morning Report: verifikasi seluruh kolom yang diminta, pagination/sorting, detail read-only, lokasi akhir, diagnosis terbaru, tindakan, usia, durasi, filter dan ekspor semua halaman. Pastikan administrasi tidak menerima field klinis melalui HTML, CSV ataupun XLSX.
8. Uji XLSX dengan Excel/LibreOffice, BOM/mitigasi formula CSV, nomor RM sebagai teks, dan output print preview A4 landscape. Uji tiket thermal terpisah.
9. Browser: uji 1366×768, 1024×768 dan 390 px, fokus keyboard, console/network, tombol/download, menu, dan semua status error/empty state.
10. Uji paket pada PHP/MariaDB versi InfinityFree aktual dengan konfigurasi terpisah; jangan gunakan database operasional atau kredensial lokal.

Daftar bug dan status prioritas ada pada `docs/BUG_REPORT.md`; matriks role dan rincian rasio cakupan ada pada `docs/ROLE_ACCESS_MATRIX.md` dan `docs/TEST_CASES.md`.
