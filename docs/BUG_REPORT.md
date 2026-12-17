# Bug report audit tahap 5A

## Ditemukan dan diperbaiki

| ID | Prioritas | Gejala dan penyebab | Perbaikan | Verifikasi |
|---|---|---|---|---|
| BUG-5A-01 | HIGH | Petugas Ambulans sesudah login diarahkan ke Ruangan IGD, yang ditolak oleh izin role. | `Auth::homePage()` memilih halaman Ambulans untuk role tersebut; role lain tetap ke Ruangan. | Smoke role landing pass; HTTP integration tetap 48/48. |
| BUG-5A-02 | HIGH | Status perjalanan langsung dari Berangkat ke Selesai; tidak ada transisi atau waktu “Tiba di Lokasi”. | Menambahkan `tiba_di_lokasi`, `arrived_at`, aturan transisi urut, tampilan timeline, dan migration aditif `004`. | Fungsi transisi pass; kolom/enum/index migration diverifikasi; perjalanan melalui browser belum diuji. |
| BUG-5A-03 | HIGH | Konfirmasi tidak memeriksa pemakaian bersamaan sehingga unit/pengemudi dapat ditugaskan ke dua perjalanan aktif. | Konfirmasi mengunci baris unit dan pengemudi, memastikan keduanya aktif, lalu menolak konflik terhadap perjalanan Dikonfirmasi/Berangkat/Tiba. Formulir menyembunyikan resource yang sedang dipakai; backend tetap menjadi pengaman utama. | Source dan query diperiksa; pengujian dua transaksi paralel belum dilakukan. |

## Masih terbuka

| ID | Prioritas | Temuan | Dampak / pekerjaan yang diperlukan |
|---|---|---|---|
| BUG-5A-04 | HIGH | Izin ambulans hanya memberi akses admin/administrasi/petugas ambulans. Dokter/perawat belum bisa membuat permintaan terkait kunjungan, dan Kepala IGD belum dapat monitoring baca-saja. | Menyelesaikan matriks akses tahap 3 dengan scope per kunjungan dan handler hanya-baca. |
| BUG-5A-05 | HIGH | Statistik saat ini hanya menampilkan 3 KPI (total, aktif, selesai), bukan delapan yang diminta; KPI baru/lama, disposisi, durasi, serta rincian puncak/rata-rata belum lengkap. | Lengkapi service agregasi dan rekonsiliasi SQL pada database uji. |
| BUG-5A-06 | HIGH | Morning Report hanya menampilkan 14 kolom, tanpa pagination/sort/detail laporan read-only. Link nama pasien membuka pemeriksaan klinis yang dapat diedit oleh role klinis, bukan detail laporan read-only. | Tambah seluruh field spesifikasi, pagination, sorting dan detail laporan baca-saja. |
| BUG-5A-07 | MEDIUM | Pilihan periode Statistik hanya 1/3/6/12 bulan dan khusus; Hari Ini, 7/30 hari, dan Tahun Ini belum ada. Tidak ada tombol unduh grafik PNG. | Lengkapi pilihan periode dan ekspor PNG untuk tiap canvas. |
| BUG-5A-08 | MEDIUM | Distribusi Baru/Lama dirender sebagai jumlah, bukan persentase 0–100% yang disyaratkan Tahap 4. | Ubah seri chart/tabel serta tambahkan validasi persentase. |
| BUG-5A-09 | MEDIUM | Layar antrean belum menyediakan bunyi penanda, kontrol volume/nonaktifkan suara, fullscreen, ataupun panggilan bahasa Indonesia yang dieja “I G D”; mesin tidak kembali otomatis setelah beberapa detik. | Lengkapi alur audio/UI dan uji lintas tab/browser. |
| BUG-5A-10 | MEDIUM | Seed Tahap 3 menyediakan satu log dan satu tiket, bukan target 15 permintaan dan 20 tiket; unit/pengemudi sudah lima masing-masing. | Tambahkan seed repeatable dan verifikasi kuantitas pada database terisolasi. |
| BUG-5A-11 | MEDIUM | Operasi log ambulans belum menyediakan seluruh field identitas/pasien/perjalanan/telepon yang tercantum spesifikasi Tahap 3; sebagian waktu dan identitas pasien tidak tersimpan. | Lengkapi model/form secara aditif setelah disepakati; jangan membuat kunjungan otomatis. |
| BUG-5A-12 | LOW | Canvas grafik lokal adalah fallback yang berjalan tanpa internet, tetapi bukan Chart.js seperti spesifikasi. Tooltip memakai atribut title sederhana. | Pasang Chart.js lokal atau terima deviasi terdokumentasi setelah persetujuan tim. |

## Kesimpulan

Tidak ditemukan kegagalan sintaks, kegagalan regression suite yang dijalankan, tautan aset lokal yang putus, atau tautan placeholder. Temuan HIGH terbuka BUG-5A-04, 05, dan 06 menghalangi klaim bahwa sistem siap tahap finalisasi 5B.
