# Migrasi database

Database kosong dipasang menggunakan `../schema.sql` terkini. Perubahan skema setelah itu harus dibuat sebagai berkas SQL bernomor berurutan di folder ini, diuji pada salinan database lokal, lalu dijalankan satu kali oleh pengelola database. Tidak ada migrasi yang dijalankan otomatis dari aplikasi.

Database yang sudah memakai skema tahap 1 menerapkan `001_stage2_examinations.sql` satu kali melalui phpMyAdmin setelah backup privat. Migrasi menambah `igd_visits.completion_note`, `igd_sequences.admin_guard`, dan tabel `igd_examinations`; migrasi tidak menghapus data kunjungan.

Database yang sudah menerapkan migrasi `001` menerapkan `002_stage2_detail_fields.sql` satu kali setelah backup privat. Migrasi menambah detail identitas, SOAP, konfirmasi berkas, perpindahan, penyelesaian, kapasitas ruangan, serta tabel tindakan dan riwayat koreksinya. Migrasi hanya menambah kolom, kunci asing, dan tabel; tidak menghapus atau mengosongkan data.

Database yang sudah menerapkan `002` menerapkan `003_stage3_ambulance_queue.sql` satu kali setelah backup privat. Migrasi memperluas enum role dengan `petugas_ambulans` dan menambahkan tabel unit/pengemudi, log dan permintaan ambulans, timeline status, penghitung, tiket antrean, serta peristiwa loket. Setelah migrasi, `database/seed_stage3_demo.sql` dapat dijalankan berulang untuk membuat/memperbarui lima unit dan lima pengemudi dengan data rekaan serta contoh permintaan, log, loket, dan tiket; seed tidak membuat pengguna atau menghapus data.

Jika database sudah menerapkan `003`, jalankan satu kali `004_stage5a_ambulance_reservations.sql` setelah backup. Migrasi aditif ini menambahkan status `tiba_di_lokasi`, waktu kedatangan, dan indeks lookup reservasi unit/pengemudi. Konfirmasi mengunci baris master sumber daya dan menolak tugas yang tumpang tindih; status aktif yang memegang reservasi adalah Dikonfirmasi, Dalam Perjalanan, dan Tiba di Lokasi. Jangan jalankan migrasi yang sama lebih dari sekali.

Tahap 5C hanya mengubah konfigurasi dan perilaku sesi/audit aplikasi. Tidak ada migrasi database baru. Skema saat ini tidak mempunyai ledger versi migrasi; cocokkan struktur `schema.sql` dan riwayat operasional sebelum menjalankan migrasi manual.

Database yang sudah memakai seed lama dapat menjalankan `005_presentation_data.sql` satu kali setelah backup untuk memperbarui nama pasien, nomor RM/kunjungan, akun contoh, serta data ambulans. Migrasi mempertahankan primary key, seluruh relasi, username, dan hash password. Jalankan pada database aplikasi yang sama; jangan impor ulang file SQL instalasi baru ke database berisi data.
