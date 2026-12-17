# Matriks akses aktual

Matriks ini merekam izin yang dipasang di `Auth.php` dan pemeriksaan route/controller saat audit 5A. Menu tersembunyi bukan pengganti pemeriksaan backend. Layar TV serta endpoint JSON antrean merupakan pengecualian publik yang hanya menyajikan nomor, loket, waktu, dan ID event.

| Fitur | Admin | Dokter | Perawat | Administrasi | Petugas Ambulans | Kepala IGD |
|---|---:|---:|---:|---:|---:|---:|
| Ruangan IGD | Ya | Ya | Ya | Ya | Tidak | Ya |
| Membuat triase | Ya | Ya | Ya | Tidak | Tidak | Tidak |
| Membaca pemeriksaan/kronologi klinis | Ya | Ya | Ya | Tidak | Tidak | Ya |
| Menulis pemeriksaan klinis | Ya | Ya | Ya* | Tidak | Tidak | Tidak |
| Menulis diagnosis/disposisi | Ya | Ya | Tidak | Tidak | Tidak | Tidak |
| Konfirmasi File RM | Ya | Tidak | Tidak | Ya | Tidak | Tidak |
| Histori transaksi | Ya | Ya | Ya | Tidak | Tidak | Ya |
| Log/permintaan ambulans | Ya | Tidak** | Tidak** | Ya | Ya | Tidak** |
| Konfirmasi/status perjalanan ambulans | Ya | Tidak** | Tidak** | Ya | Ya | Tidak** |
| Master unit/pengemudi | Ya | Tidak | Tidak | Tidak | Tidak | Tidak |
| Operasi antrean | Ya | Tidak | Tidak | Ya | Ya | Tidak |
| Statistik dan Morning Report | Ya | Ya | Ya | Ya*** | Tidak | Ya |
| Detail klinis Morning Report | Ya | Ya | Ya | Tidak | Tidak | Ya |
| Manajemen akun/master ruangan | Ya | Tidak | Tidak | Tidak | Tidak | Tidak |

`Ya*`: tindakan klinis diizinkan, diagnosis utama/sekunder server-side ditolak untuk perawat.

`Tidak**`: sesuai spesifikasi tahap 3, dokter/perawat seharusnya dapat membuat permintaan ambulans untuk pasien terkait dan Kepala IGD dapat memonitor. Saat ini `canManageAmbulance()` hanya mengizinkan admin, administrasi dan petugas ambulans; route tidak menerapkan cakupan per-kunjungan. Ini adalah ketidaksesuaian **HIGH** yang belum diperbaiki.

`Ya***`: administrasi hanya melihat data administratif. Query, halaman dan ekspor laporan mengosongkan diagnosis, diagnosis tambahan, tindakan, disposisi dan petugas klinis.

## Dasar pengujian

- Matriks capability enam role diverifikasi pada smoke test (21/21 total).
- HTTP integration menguji role perawat, administrasi, dokter, admin dan penolakan non-admin untuk manajemen akun.
- Uji login HTTP langsung untuk keenam akun role secara terpisah belum dilakukan. Jangan gunakan akun produksi; uji manual dengan akun demo dan database terisolasi.
- Penolakan izin backend oleh pengguna yang sudah login dicatat sebagai event `authorization.denied`; penolakan anonim tidak memiliki `user_id` untuk dikaitkan dan tidak ditulis ke tabel audit.
