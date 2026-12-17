# Audit fungsional tahap 5A

**Tanggal audit:** 17 Desember 2026  
**Ruang lingkup:** source tahap 1–4, routing, izin, skema, migrasi, UI statis, regression tests dan endpoint lokal.

## Ringkasan

- Source mencakup 36 berkas PHP, 3 JavaScript, aset lokal Bootstrap/Icon, skema dan migrasi MySQL/MariaDB.
- PHP 8.5.13; semua 36 berkas PHP lulus `php -l`.
- Semua tiga file JavaScript lulus `node --check`.
- Smoke tests 21/21 dan integration suite yang mencakup tahap 1–2 48/48 lulus.
- Enam route Statistik/Morning Report dan ekspornya mengembalikan 303 tanpa sesi. Halaman report telah diverifikasi 200 dengan admin melalui sesi lokal pada putaran implementasi tahap 4.
- Semua path aset statis yang terdeteksi ada; pencarian placeholder tidak menemukan `href="#"`, `javascript:void` atau “coming soon”.
- Migrasi 004 aditif diterapkan pada database demo lokal yang sudah memakai migrasi 003. Kolom `arrived_at`, enum status dan kedua index terlihat; jumlah visit tidak berubah (40), log ambulans tetap 1.
- Tidak ada reset database, perubahan password akun, commit, push atau deployment.

## Temuan prioritas tinggi

1. **Diperbaiki:** Petugas Ambulans diarahkan ke Ruangan saat login dan terkena penolakan role. Landing page kini sesuai izin ambulans.
2. **Diperbaiki:** Lifecycle ambulans melewatkan Tiba di Lokasi. Ada status/time baru dan transisi urut.
3. **Diperbaiki sebagian:** Pencegahan reservasi unit/pengemudi melalui lock baris dan pemeriksaan transaksi. Source/schema sudah diperbaiki, tetapi konkurensi dua transaksi belum dibuktikan dengan uji paralel.
4. **Terbuka:** Dokter/Perawat belum memiliki akses membuat permintaan ambulans sesuai spesifikasi; Kepala IGD belum memiliki mode monitoring baca-saja.
5. **Terbuka:** Statistik hanya memiliki tiga KPI dan belum memenuhi opsi rentang serta metrik lengkap.
6. **Terbuka:** Morning Report belum memiliki 20 kolom, paginasi/sorting dan halaman detail read-only; tautan nama membuka halaman pemeriksaan.

Rincian, prioritas dan tindakan ada di [BUG_REPORT.md](./BUG_REPORT.md); izin aktual ada di [ROLE_ACCESS_MATRIX.md](./ROLE_ACCESS_MATRIX.md).

## Metode dan bukti

| Pemeriksaan | Hasil |
|---|---|
| `php -l` seluruh PHP | 36/36 lulus, PHP 8.5.13 |
| `tests/smoke.php` | 21/21 lulus |
| `tests/http_integration.php` | 48/48 lulus pada database lokal demo |
| JavaScript syntax | 3/3 file lulus `node --check` |
| Aset statis | Semua referensi hardcoded dari view resolve |
| Placeholder | Tidak ada link kosong/coming-soon yang ditemukan |
| Gate route laporan | 6/6 URL tanpa sesi redirect login |
| Migrasi | 004 diterapkan aditif; data visit/log tetap ada |
| Browser | Halaman login terbuka; percobaan browser login gagal karena kemungkinan autofill, sehingga UI setelah login belum dinilai |
| Konkurensi, cetak dan hosting | Belum diuji |

Pengujian terinci dan rasio ada di [TEST_CASES.md](./TEST_CASES.md). Matriks audit mencatat 70 PASS, 2 FAIL (gap produk yang terverifikasi), 1 BLOCKED, dan 17 NOT TESTED; keberhasilan 97,2% dan cakupan 80,0% dari 90 skenario. Ini bukan klaim kelulusan 100% spesifikasi.

## Pemeriksaan struktur dan kompatibilitas

- Route menggunakan allowlist, metode HTTP diperiksa sebelum handler.
- File konfigurasi privat tidak diakses langsung melalui server lokal; tes integration menguji respons tanpa membocorkan isi.
- Prepared statements dipakai di query data aplikasi; controller laporan melakukan satu query laporan utama, bukan N+1 per baris.
- Nama file yang ditemukan menggunakan huruf kecil konsisten dengan referensi PHP. Pemeriksaan dilakukan pada workspace Windows; uji langsung filesystem Linux/hosting belum dilakukan.
- Aset Bootstrap dan ikon disimpan lokal. Grafik laporan menggunakan canvas JS lokal, bukan Chart.js; ini bekerja offline tetapi merupakan deviasi spesifikasi yang harus disepakati.
- Tidak ada endpoint laporan publik. TV antrean dan polling JSON memang publik dan whitelist field output diuji smoke.
- Database menggunakan InnoDB; perubahan audit menambah kolom/index/status tanpa menghapus tabel/baris.

## Kesiapan 5B

**Belum siap untuk menyatakan finalisasi 5B.** Tidak ada regresi Critical yang terdeteksi pada pengujian yang dijalankan, tetapi temuan HIGH 5A-04, 5A-05, dan 5A-06 masih terbuka. Konkurensi ambulans/antrian, detail laporan read-only, skenario rekonsiliasi empat visit, ekspor desktop, cetak dan hosting belum diuji.
