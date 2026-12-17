# Design system UI SIMRS IGD

Dokumen ini mencatat lapisan visual Tahap 5B yang diterapkan pada antarmuka SIMRS IGD. CSS desain melengkapi Bootstrap dan `app.css`; struktur form, kontrak endpoint, izin, dan alur bisnis tetap menggunakan implementasi yang sudah ada.

## Prinsip

- Utamakan keterbacaan dan pemindaian cepat untuk penggunaan operasional IGD.
- Gunakan warna status secara konsisten, tanpa menjadikan warna satu-satunya pembeda.
- Pertahankan kontrol, label, dan alur keyboard yang tersedia; interaksi baru hanya untuk navigasi mobile, visibilitas sandi, dan status tunggu login.
- Tabel lebar tetap dapat digulir secara horizontal di dalam wadahnya, bukan memperlebar halaman.
- Hormati preferensi `prefers-reduced-motion`.

## Warna dan token

Token didefinisikan di `web/assets/css/design-system.css`. Warna utama dan alias `--igd-*` dipertahankan agar dapat dipakai bersama style lama.

| Peran | Nilai |
| --- | --- |
| Primary / teks utama | `#203B37` |
| Secondary | `#5A8F76` |
| Accent | `#287D63` |
| Latar halaman | `#F3F7F5` |
| Surface | `#FFFFFF` |
| Border | `#DDE7E2` |

Warna kategori triase/status melengkapi label teks yang sudah ada. Kelas visual kartu ruangan memakai kategori yang telah disediakan oleh data; tidak mengubah klasifikasi atau nilai status.

## Tipografi

- Heading dan teks antarmuka memprioritaskan Plus Jakarta Sans dan Inter.
- Font tidak diunduh atau ditambahkan sebagai aset. Bila font tersebut tidak terpasang, browser memakai fallback system UI/sans-serif.
- Gunakan hierarki judul yang sudah tersedia di markup dan pertahankan ukuran teks yang dapat dibaca pada layar kecil.

## Komponen dan perilaku visual

- **Navigasi:** branding, breadcrumb, identitas role dan jam WIB; menu mobile dapat dibuka/ditutup dengan tombol, Escape, dan pemulihan fokus.
- **Form:** label, input, tombol dan validasi native mengikuti pola aplikasi. Toggle sandi hanya mengubah visibilitas field yang sama.
- **Pencarian ruangan:** ikon diposisikan di dalam input dan padding teks memberi jarak yang cukup pada desktop maupun ponsel.
- **Status dan badge:** menggunakan label dan warna yang konsisten; sumber status tetap backend yang ada.
- **Kartu ruangan:** aksen kategori triase menggunakan kelas presentasi yang dipetakan dari kategori yang sudah tersedia.
- **Tabel:** `table-scroll` membatasi layout tabel lebar dan mempertahankan scroll internal.
- **Login:** tata letak split-screen responsif, aset ilustrasi SVG lokal, tombol tampilkan sandi, serta indikator submit.
- **Layar antrean baru:** menggunakan stylesheet bersama tanpa mengganti polling, pemanggilan suara, endpoint JSON, atau field antrean.

## Responsif dan aksesibilitas

- Layout menyesuaikan desktop, tablet, dan ponsel melalui breakpoint CSS; navigasi desktop diganti menu mobile pada lebar kecil.
- Hindari overflow halaman; wadah tabel dapat digulir sendiri bila kontennya lebih lebar daripada viewport.
- Kontrol interaktif tetap berupa elemen semantik dengan label/atribut accessible yang sesuai.
- Animasi non-esensial dinonaktifkan saat `prefers-reduced-motion: reduce`.
- Font dan gambar memakai aset lokal atau fallback; tidak ada font eksternal yang perlu diunduh.

## Batas cakupan

Design system adalah lapisan presentasi. Ini tidak menambah atau mengubah skema database, data, autentikasi/izin, routing, nama field, selector perilaku yang sudah digunakan, perhitungan laporan, ekspor, suara, atau pencetakan.
