# Hasil uji responsif UI — Tahap 5B

## Lingkungan

- Browser automation pada aplikasi lokal `http://127.0.0.1:8080/` (Chromium terintegrasi).
- Beberapa pemeriksaan halaman login memakai `http://localhost:8080/` sebagai origin berbeda agar sesi admin lokal yang sudah aktif tidak terganggu.
- Resolusi viewport yang diuji: 1920×1080, 1366×768, 1280×720, 1024×768, 768×1024, 390×844, dan 360×800.

## Hasil aktual

| Pemeriksaan | Hasil |
| --- | --- |
| 17 route GET yang mencakup halaman di [`AUDIT_UI_UX.md`](./AUDIT_UI_UX.md) pada desktop | 17/17 HTTP 200 |
| Semua 17 halaman pada lebar 1024 px | Tidak ditemukan overflow horizontal halaman |
| Semua 17 halaman pada lebar 390 px | Tidak ditemukan overflow horizontal halaman |
| Ruangan IGD pada tujuh viewport di atas | Tidak ditemukan overflow horizontal |
| Login pada lebar 390 px dan 360 px | Tidak ditemukan overflow horizontal |
| Ikon pencarian ruangan di lebar 390 px dan 1366 px | Berada di dalam area padding input, tidak menimpa teks |
| Scroll tabel lebar dalam wadahnya | Wadah tabel mempertahankan scroll horizontal internal |
| Grafik Statistik | Lima canvas ditemukan dan memiliki ukuran render non-zero |
| Ekspor Histori CSV, Statistik CSV/XLSX, Morning Report CSV/XLSX | Lima endpoint GET menghasilkan HTTP 200 dan respons attachment |
| Layar antrean baru saat tab visible | Waktu sinkronisasi diperbarui; tidak ada aksi audio |
| Menu mobile | Berhasil dibuka, ditutup dengan Escape, dan fokus kembali ke tombol menu |
| Toggle sandi login | Visibilitas berubah; accessible label mengikuti status |
| Status loading login | Handler submit diuji dengan event sintetis dan nilai dummy; tombol/nonaktif/loading tampil tanpa mengirim request |
| Validasi pola form admin ruangan/pengguna | Kedua pola lolos `checkValidity()` pada browser yang diuji |

Endpoint ekspor hanya diminta melalui GET untuk memeriksa status dan header respons; berkas tidak diunduh untuk inspeksi isi dan tidak ada aksi tulis yang dijalankan.

## Screenshot

Screenshot browser di sesi pemeriksaan mencakup login, Ruangan IGD desktop/ponsel, triase, pemeriksaan, histori, ambulans/master/DRM 80, Statistik, Morning Report desktop/ponsel, antrean operator/TV, dan halaman admin. Screenshot tidak disimpan sebagai file repository.

## Batas pengujian

- Matriks tujuh resolusi penuh diterapkan pada halaman Ruangan IGD; halaman lain diperiksa pada desktop dan lebar 1024/390 px.
- Pengujian menggunakan satu browser Chromium, bukan uji lintas browser atau perangkat fisik.
- Tidak dilakukan request login, perubahan data, alur triase/pemeriksaan, pencetakan fisik, pengunduhan/inspeksi isi ekspor, atau aktivasi suara. State loading login hanya diuji lewat event sintetis tanpa request.
- Polling layar antrean terlihat berhasil saat tab visible. Perilaku saat tab hidden tidak diuji; aplikasi memang menunda polling pada keadaan tersebut.
- `tests/http_integration.php` tidak dijalankan pada putaran UI ini untuk menghindari perubahan sementara pada database demo yang sedang dikonfigurasi.
- Tidak ada pengujian hosting, push, atau deployment.
