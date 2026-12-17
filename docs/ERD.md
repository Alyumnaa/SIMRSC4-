# ERD dan kamus data — tahap 5C

Semua tabel menggunakan InnoDB, `utf8mb4_unicode_ci`, primary key numerik dan waktu `DATETIME` dalam WIB. Akun dan data uji dibuat terpisah dari seed.

Inventaris database lokal pada 17 Desember 2026: **21 tabel**, **38 foreign key**, **80 indeks** (termasuk primary key), dan **257 baris**. Semua tabel memakai InnoDB dan `utf8mb4_unicode_ci`. Backup dipulihkan ke database uji terisolasi; jumlah baris per tabel, metadata kolom, indeks dan FK sama dengan sumber. Skema versi terbaru cocok dengan database yang diperiksa. Tidak ada tabel/ledger migrasi, sehingga versi migrasi sebelumnya hanya dapat disimpulkan dari keberadaan struktur `004`, bukan dari catatan eksekusi formal.

```mermaid
erDiagram
    igd_users ||--o{ igd_visits : "membuat / memperbarui / dokter penanggung jawab"
    igd_users ||--o{ igd_triage : "mencatat"
    igd_users ||--o{ igd_examinations : "menulis catatan"
    igd_users ||--o{ igd_room_transfers : "memindahkan"
    igd_users ||--o{ igd_file_confirmations : "mengonfirmasi"
    igd_users ||--o{ igd_medical_actions : "melaksanakan / mencatat"
    igd_users ||--o{ igd_medical_action_history : "mengubah"
    igd_users ||--o{ igd_audit_logs : "melakukan"
    igd_patients ||--o{ igd_visits : "memiliki"
    igd_visits ||--|| igd_triage : "mempunyai"
    igd_visits ||--o{ igd_examinations : "catatan bertanggal"
    igd_visits ||--o{ igd_room_transfers : "riwayat lokasi"
    igd_visits ||--o| igd_file_confirmations : "konfirmasi berkas"
    igd_visits ||--o{ igd_medical_actions : "tindakan"
    igd_medical_actions ||--o{ igd_medical_action_history : "snapshot koreksi"
    igd_rooms ||--o{ igd_visits : "ruang awal / terkini"
    igd_rooms ||--o{ igd_room_transfers : "asal / tujuan"
    igd_ambulance_units ||--o{ igd_ambulance_logs : "unit"
    igd_ambulance_drivers ||--o{ igd_ambulance_logs : "pengemudi"
    igd_ambulance_logs ||--o{ igd_ambulance_status_history : "timeline"
    igd_ambulance_logs ||--o{ igd_ambulance_requests : "tautan DRM 80"
    igd_visits ||--o{ igd_ambulance_logs : "kunjungan opsional"
    igd_visits ||--o{ igd_ambulance_requests : "kunjungan opsional"
    igd_queue_tickets ||--o{ igd_queue_events : "panggilan"
    igd_visits ||--o{ igd_queue_tickets : "kunjungan opsional"
    igd_users ||--o{ igd_queue_events : "operator"
```

| Tabel | Tujuan dan relasi utama |
|---|---|
| `igd_users` | Akun demo, hash kata sandi, peran, status aktif dan login terakhir. Akun dibuat terpisah menggunakan CLI lokal. |
| `igd_login_attempts` | Pembatasan percobaan masuk; hanya hash nama pengguna dan alamat sumber yang dicatat. |
| `igd_sequences` | Penghitung nomor RM/kunjungan serta baris `admin_guard` untuk mengunci perubahan administrator aktif dalam transaksi InnoDB. |
| `igd_patients` | Satu identitas pasien fiktif per nomor RM, tanggal lahir, jenis kelamin dan alamat opsional; kunjungan tidak disimpan di tabel ini. |
| `igd_rooms` | Master 13 lokasi IGD, kapasitas opsional dan status aktif; dapat dinonaktifkan tanpa menghapus kunjungan. |
| `igd_visits` | Kunjungan IGD: pasien, waktu masuk, keluhan, triase, ruangan awal/terkini, status dan detail penyelesaian/disposisi. Baris aktif memakai `status='active'`; penguncian baris pasien mencegah kunjungan aktif ganda melalui aplikasi. |
| `igd_triage` | Satu catatan triase per kunjungan, termasuk tanda vital opsional yang kosong sebagai `NULL`. |
| `igd_examinations` | Catatan SOAP append-only: keluhan/riwayat/alergi, temuan/pemeriksaan penunjang, diagnosis, rencana tindakan/tindak lanjut, pembuat dan waktu. Catatan lama tidak ditimpa. |
| `igd_medical_actions` | Tindakan terstruktur per kunjungan: nama, keterangan, waktu, pelaksana dan catatan; hanya dapat diubah saat kunjungan aktif oleh peran klinis. |
| `igd_medical_action_history` | Snapshot pembuatan/koreksi tindakan, aktor dan waktu; mencatat data perubahan tanpa menghapus histori. |
| `igd_room_transfers` | Penempatan awal dan seluruh perpindahan, alasan, waktu, petugas serta catatan tambahan. |
| `igd_file_confirmations` | Konfirmasi status berkas RM, petugas, waktu dan catatan tanpa unggahan dokumen. |
| `igd_audit_logs` | Aksi, pengguna, tipe/ID objek dan waktu; mencatat aksi operasional, logout, ekspor laporan, serta penolakan izin untuk pengguna terautentikasi. Penolakan route memakai `object_id=0`; tidak mencatat isi catatan, kredensial atau payload klinis. |
| `igd_login_attempts` | Percobaan login berhasil/gagal dengan hash username dan alamat sumber; identitas dan alamat tidak disimpan dalam bentuk asli. |
| `igd_ambulance_units`, `igd_ambulance_drivers` | Master unit dan pengemudi; dinonaktifkan, bukan dihapus. |
| `igd_ambulance_logs` | Log telepon, pemohon, lokasi, keperluan, unit/pengemudi, kunjungan, status, waktu konfirmasi, berangkat, tiba di lokasi (`arrived_at`) dan selesai. Status Dikonfirmasi/Berangkat/Tiba memegang reservasi operasional unit serta pengemudi; transaksi mengunci baris master sebelum konfirmasi. |
| `igd_ambulance_requests` | Nomor permintaan unik, isian DRM 80 simulasi, serta tautan opsional ke log dan kunjungan. Bukan formulir resmi. |
| `igd_ambulance_status_history` | Jejak status, catatan pembatalan, petugas dan waktu untuk tiap perjalanan. |
| `igd_queue_counters` | Satu baris per tanggal WIB yang dikunci dalam transaksi untuk penerbitan nomor. |
| `igd_queue_tickets` | Nomor dan status antrean administratif; unique per tanggal dan nomor, terpisah dari status kunjungan. |
| `igd_queue_events` | Pengambilan tiket dan event panggilan, loket, operator serta waktu; payload layar publik tidak menyertakan pasien. |

`igd_visits.version` dinaikkan saat catatan pemeriksaan, tindakan, perpindahan, dan penyelesaian disimpan. Formulir membawa versi yang dibaca; transaksi mengunci kunjungan dan menolak perubahan bila versinya sudah berbeda. `igd_visits.completion_note`, diagnosis/kondisi akhir, tujuan dan dokter penanggung jawab menyimpan ringkasan penutupan. `igd_sequences.admin_guard` adalah baris pengunci InnoDB untuk serialisasi penonaktifan akun admin; akun dinonaktifkan, bukan dihapus.

Database yang sudah menerapkan migrasi tahap 2 awal menambahkan detail tahap 2 lanjutan melalui `database/migrations/002_stage2_detail_fields.sql`. `database/schema.sql` memuat struktur terbaru untuk pemasangan baru.

Tahap 5C tidak mengubah struktur tabel. Log login tetap dicatat di `igd_login_attempts`; catatan aktivitas yang lain memakai tabel `igd_audit_logs` yang sudah tersedia.

Seed sintetis meninggalkan aktor `NULL` karena akun dipasang terpisah; transaksi operasional selalu menautkan akun yang sedang login. Saat integrasi ke SIMRS induk, petakan `igd_patients.id`/`igd_users.id` ke kunci pasien/pengguna induk dan tetapkan kebijakan kepemilikan tabel sebelum migrasi.
