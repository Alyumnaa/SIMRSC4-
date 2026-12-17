# Audit UI/UX SIMRS IGD — Tahap 5B

## Ringkasan

Lapisan desain responsif diterapkan di atas halaman yang sudah ada. Tujuannya adalah konsistensi visual dan keterbacaan, bukan perubahan alur bisnis atau klaim bahwa gap fungsional pada audit Tahap 5A telah selesai.

## Area yang ditinjau

Halaman yang dicakup oleh pemeriksaan route dan responsif:

1. Login
2. Ruangan IGD
3. Triase
4. Pemeriksaan
5. Ambulans
6. Master ambulans
7. Form DRM 80
8. Mesin antrean
9. Operator antrean
10. Daftar antrean
11. Layar antrean lama
12. Layar antrean baru
13. Histori
14. Statistik IGD
15. Morning Report
16. Pengguna
17. Master ruangan

## Perubahan UI

- Menambahkan token dan komponen bersama melalui `web/assets/css/design-system.css`.
- Menata ulang header, branding, breadcrumb, identitas role, jam WIB, dan navigasi mobile.
- Menata halaman login menjadi split-screen responsif dengan ilustrasi SVG lokal serta kontrol visibilitas sandi dan status tunggu.
- Memperjelas aksen kategori pada kartu ruangan dan kelas status pada badge ambulans.
- Menyelaraskan ikon pencarian ruangan agar tetap berada di dalam field dan tidak menimpa teks pada ponsel.
- Menerapkan style bersama pada layar antrean TV tanpa mengubah mekanisme polling maupun audio.
- Mengisolasi tabel lebar ke dalam wadah scroll agar tidak memperlebar halaman pada ponsel.
- Meng-escape hyphen pada dua atribut validasi `pattern` yang tidak valid di browser modern.

## Kontrak yang dipertahankan

Tidak ada perubahan database, seed, data, izin/autentikasi, route, nama field form, endpoint, pemilih JavaScript perilaku lama, atau logika bisnis. Perubahan JavaScript terbatas pada menu mobile, toggle sandi, status submit login, dan pembaruan jam tampilan. CSV/XLSX dan halaman cetak tidak diubah.

## Temuan dan pekerjaan terbuka

- Gap HIGH dari audit fungsional Tahap 5A tetap terbuka: cakupan role/monitoring ambulans, jumlah KPI Statistik, dan kelengkapan/pagination/detail Morning Report. Redesign visual ini tidak memperbaiki gap tersebut.
- Gap MEDIUM Tahap 5A terkait kontrol antrean/audio/fullscreen, jumlah seed ambulans, dan kelengkapan form perjalanan juga tidak menjadi sasaran perubahan.
- Tidak dilakukan submit perubahan klinis/administratif, pemanggilan antrean, cetak fisik, atau aktivasi suara dalam pemeriksaan UI ini.
- Layar antrean baru pada tab visible memperbarui waktu sinkronisasi; kontrol audio tidak diaktifkan atau diuji.
- Polling pada tab hidden tidak diuji; script yang sudah ada memang menundanya saat `document.hidden`.
- Belum dilakukan pengujian lintas browser, perangkat fisik, hosting, push, atau deployment.

Rincian viewport dan batas pengujian ada di [`RESPONSIVE_TEST.md`](./RESPONSIVE_TEST.md); gap fungsional sebelumnya tetap dirujuk pada [`AUDIT_TAHAP_5A.md`](./AUDIT_TAHAP_5A.md).
