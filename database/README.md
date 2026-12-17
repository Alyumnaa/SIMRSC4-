# Operasi database

## Prasyarat dan migrasi

- Database berjalan pada MariaDB/MySQL dengan InnoDB dan `utf8mb4_unicode_ci`.
- Untuk instalasi baru, impor `schema.sql`; seed fiktif bersifat opsional dan harus dijalankan hanya pada database demo terpisah.
- Untuk database lama, ikuti urutan dan prasyarat di [migrations/README.md](migrations/README.md). Aplikasi tidak menjalankan migrasi otomatis.
- Belum ada ledger migrasi. Sebelum migrasi, bandingkan skema aktual dengan migrasi yang diperkirakan sudah diterapkan; jangan menjalankan SQL berulang hanya karena tidak menemukan catatan.
- Tahap 5C tidak menambah atau mengubah tabel.

## Backup privat

Sebelum migrasi atau perubahan struktur:

1. Hentikan penulisan aplikasi atau pastikan snapshot transaksi InnoDB konsisten.
2. Buat dump dengan versi `mysqldump` yang kompatibel. Simpan file di folder privat di luar repository, document root, folder sinkronisasi publik, dan folder ekspor.
3. Berikan kredensial melalui client option file dengan ACL privat; jangan letakkan password pada command line, shell history, source, atau laporan.
4. Pastikan ukuran dan exit code dump berhasil. Jangan hapus backup sebelumnya sampai pemulihan terisolasi berhasil.

Contoh pola di Windows XAMPP (ganti database dan lokasi dengan nilai lokal, jangan isi kredensial di baris perintah):

```powershell
& "C:\xampp\mysql\bin\mysqldump.exe" --defaults-extra-file="C:\lokasi-pribadi\client.cnf" --single-transaction nama_database > "C:\lokasi-pribadi\database-backup.sql"
```

`--defaults-extra-file` harus menjadi opsi pertama setelah nama program. File opsi memuat kredensial lokal dan harus mempunyai izin akses yang ketat.

## Restore dan pemeriksaan

Jangan menguji restore dengan menimpa database sumber. Buat database baru khusus, lalu restore dump ke target itu:

```powershell
& "C:\xampp\mysql\bin\mysql.exe" --defaults-extra-file="C:\lokasi-pribadi\client.cnf" nama_database_uji < "C:\lokasi-pribadi\database-backup.sql"
```

Bandingkan jumlah tabel dan baris per tabel; metadata kolom, index, engine, collation dan FK; lalu periksa orphan FK serta aturan domain penting. Kegagalan restore atau perbedaan harus ditangani sebelum perubahan diterapkan. Hapus hanya database uji yang dibuat untuk pekerjaan tersebut setelah semua validasi selesai. Pertahankan backup privat sesuai kebijakan retensi.

## Hasil verifikasi Tahap 5C

Pada MariaDB lokal 10.11.19, backup privat berhasil dipulihkan ke database uji terisolasi. Hasilnya cocok: **21 tabel, 257 baris total**, metadata skema/indeks/FK dan hitungan setiap tabel sama. Pemeriksaan FK orphan, MRN/nomor kunjungan ganda, kunjungan aktif ganda per pasien, triase hilang, nomor antrean ganda, serta reservasi unit/pengemudi aktif yang tumpang tindih semuanya menghasilkan nol. Database sumber tidak diubah; rincian hasil tercatat di [audit database dan keamanan](../docs/AUDIT_DATABASE_SECURITY.md).
