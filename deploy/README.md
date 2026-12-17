# Deployment InfinityFree

Paket ditujukan untuk presentasi akademik dengan data sintetis. Jangan gunakan data pasien atau kredensial nyata. Hosting aktual belum diuji.

## Upload website

1. Pastikan PHP pada akun hosting memenuhi kebutuhan aplikasi (PHP 8.2+), serta `PDO`, `pdo_mysql`, dan `zlib` aktif. Periksa versi PHP dan MySQL/MariaDB di panel/phpMyAdmin; versi pada akun dapat berubah.
2. Aktifkan HTTPS. Upload **isi** folder `deploy/htdocs/` ke folder `htdocs` domain, sehingga `index.php` berada langsung di `htdocs`. Sertakan `.htaccess`; jangan upload folder `deploy` itu sendiri, file SQL, `.git`, tests, tools, log, atau backup.
3. Di server, salin `app/config/example.php` menjadi `app/config/local.php`. Isi host MySQL, nama database lengkap, username, dan password dari panel InfinityFree—host database bukan `localhost`. Jangan masukkan kredensial nyata ke template atau Git.
4. Template paket menonaktifkan debug dan mewajibkan HTTPS (`debug=false`, `secure_cookies=true`, `require_https=true`). Pastikan TLS aktif sebelum membuka aplikasi. `.htaccess` membatasi akses file konfigurasi; jangan pernah mengunggah `local.php` ke repository.

## Database

1. Untuk database baru, buat database dari panel InfinityFree, lalu impor `database/simrs_infinityfree_demo.sql` sekali. File gabungan berisi schema dan tiga seed berurutan. Jangan impor ke database berisi data.
2. Untuk database instalasi lama, buat backup lalu impor `database/migrations/005_presentation_data.sql` satu kali. Migrasi mengubah label nama/nomor contoh, tetapi mempertahankan primary key, relasi, username, dan hash password. Jangan impor SQL instalasi baru ke database yang sudah berisi data.
3. SQL instalasi baru tidak membuat akun/password. Setelah impor, jalankan `SELECT VERSION();` untuk mencatat versi MySQL/MariaDB. Jika impor gagal, simpan pesan error dan periksa dukungan fitur SQL akun hosting sebelum mencoba lagi.

## Enam akun demo

Di komputer lokal, jalankan `php tools/create_user.php` enam kali—satu kali untuk tiap role: `admin`, `administrasi`, `perawat`, `dokter`, `kepala_igd`, dan `petugas_ambulans`. Gunakan username berbeda dan nama tampilan profesional. Buat passphrase unik yang mudah diingat tetapi minimal 12 karakter, simpan di password manager, lalu masukkan dua kali pada prompt tersembunyi. Skrip membuat SQL berisi hash di `tools/private/`; pilih file itu langsung dari komputer saat mengimpor melalui phpMyAdmin, lalu hapus file setelah berhasil. Jangan menaruh password pada command line, seed, paket upload, atau Git.

## Pemeriksaan awal

Lewat HTTPS, uji login keenam role, antrean/layar TV, polling AJAX, grafik, dan unduhan CSV/XLSX. Periksa juga bahwa URL `app/config/local.php` tidak menampilkan isinya. Aplikasi mensyaratkan `PDO`/`pdo_mysql`; ekspor XLSX memakai `zlib`. Versi PHP/MySQL, aturan `.htaccess`, sesi, dan batasan impor harus dikonfirmasi pada akun aktual; paket ini bukan bukti kompatibilitas hosting yang sudah teruji.
