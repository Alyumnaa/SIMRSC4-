# Keamanan SIMRS IGD demo

Aplikasi ini adalah simulasi akademik dengan identitas dan catatan fiktif, bukan sistem pelayanan klinis. Jangan memasukkan data pasien nyata atau menggunakan database produksi.

## Konfigurasi sesi dan HTTPS

- Gunakan `web/app/config/example.php` sebagai template dan simpan `local.php` hanya secara privat. Jangan kirim konfigurasi, password, dump atau file ekspor ke Git.
- Pada HTTP localhost, `secure_cookies=false` dan `require_https=false` mempertahankan pengembangan lokal. HTTPS yang dikenali dari server mengaktifkan cookie `Secure` otomatis.
- Pada hosting, aktifkan `secure_cookies=true` dan `require_https=true`. Jika TLS berakhir di reverse proxy, atur web server tepercaya agar PHP menerima status HTTPS yang benar; aplikasi tidak mempercayai `X-Forwarded-Proto` dari request.
- Sesi menggunakan strict mode, cookie-only, tidak memakai session ID pada URL, `HttpOnly`, `SameSite=Lax`, dan regenerasi ID saat login serta perubahan peran. Timeout idle diterapkan saat sesi terautentikasi diperiksa.
- Cookie logout dihapus menggunakan atribut path/domain/secure/HttpOnly/SameSite sesi yang sama.

## Kontrol aplikasi

- Semua perubahan formulir menggunakan POST dan token CSRF; route dibatasi allowlist dan kemampuan diperiksa di server.
- Query memakai PDO prepared statements dan emulasi prepare nonaktif. Output HTML di-escape dengan `htmlspecialchars`; ekspor CSV/XLSX melakukan perlindungan formula dan respons privat/no-store.
- Password disimpan dengan `password_hash`/`password_verify`, bukan plaintext. Login diberi pembatasan percobaan; tabel login hanya menyimpan hash username dan alamat sumber.
- Audit operasional merekam aktor, aksi, tipe objek dan waktu. Login/logout, ekspor report, dan penolakan izin pengguna terautentikasi tercatat tanpa menyimpan kredensial atau isi klinis. Percobaan login anonim dicatat terpisah dengan identifier ter-hash. Log aplikasi bukan pengganti log akses web server atau kebijakan retensi.
- Database dan backup harus dibatasi untuk akun database yang diperlukan dan disimpan di luar document root/repository. Untuk restore, selalu gunakan database uji terisolasi.

## Batas validasi

Status hardening dan pengujian terbaru ada di [docs/AUDIT_DATABASE_SECURITY.md](docs/AUDIT_DATABASE_SECURITY.md), dengan inventaris tabel di [docs/ERD.md](docs/ERD.md). Hosting publik, reverse proxy, TLS aktual, pengujian penetrasi eksternal, dan pemulihan pascabencana belum disertifikasi. Periksa konfigurasi dan paket host aktual sebelum penggunaan demo publik. Temuan fungsional HIGH Tahap 5A tetap tercatat terpisah dan tidak dianggap selesai oleh perubahan 5C.
