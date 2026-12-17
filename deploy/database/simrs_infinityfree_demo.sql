-- SIMRS IGD installation SQL. Fictional data only; import into a new empty database.
-- Existing databases should use migrations/005_presentation_data.sql after a backup.

-- ===== BEGIN schema.sql =====

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+07:00';

CREATE TABLE igd_users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(80) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    role ENUM('admin', 'administrasi', 'perawat', 'dokter', 'kepala_igd', 'petugas_ambulans') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_igd_users_username (username),
    KEY idx_igd_users_active_role (is_active, role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_login_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username_key CHAR(64) NOT NULL,
    ip_hash CHAR(64) NOT NULL,
    attempted_at DATETIME NOT NULL,
    succeeded TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_igd_login_attempts_lookup (username_key, ip_hash, attempted_at, succeeded)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_sequences (
    sequence_key VARCHAR(40) NOT NULL,
    next_value BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (sequence_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO igd_sequences (sequence_key, next_value) VALUES
    ('medical_record', 1),
    ('visit', 1),
    ('admin_guard', 1);

CREATE TABLE igd_patients (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    medical_record_number VARCHAR(32) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    date_of_birth DATE NULL,
    sex ENUM('L', 'P') NOT NULL,
    address VARCHAR(500) NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_igd_patients_mrn (medical_record_number),
    KEY idx_igd_patients_name (full_name),
    KEY idx_igd_patients_dob (date_of_birth)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_rooms (
    id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(32) NOT NULL,
    name VARCHAR(100) NOT NULL,
    capacity SMALLINT UNSIGNED NULL,
    display_order SMALLINT UNSIGNED NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_igd_rooms_code (code),
    KEY idx_igd_rooms_active_order (is_active, display_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO igd_rooms (id, code, name, display_order, is_active, created_at, updated_at) VALUES
    (1, 'P1', 'P1', 1, 1, NOW(), NOW()),
    (2, 'P2', 'P2', 2, 1, NOW(), NOW()),
    (3, 'P3', 'P3', 3, 1, NOW(), NOW()),
    (4, 'PONEK', 'PONEK', 4, 1, NOW(), NOW()),
    (5, 'POSKO-COVID19', 'Posko COVID19', 5, 1, NOW(), NOW()),
    (6, 'P1-INFEKSI', 'P1 INFEKSI', 6, 1, NOW(), NOW()),
    (7, 'P2-INFEKSI', 'P2 INFEKSI', 7, 1, NOW(), NOW()),
    (8, 'P3-INFEKSI', 'P3 INFEKSI', 8, 1, NOW(), NOW()),
    (9, 'PONEK-INFEKSI', 'PONEK INFEKSI', 9, 1, NOW(), NOW()),
    (10, 'UGD-KARANGPUCUNG', 'UGD KARANGPUCUNG', 10, 1, NOW(), NOW()),
    (11, 'RAWAT-INAP-SEMENTARA', 'RAWAT INAP SEMENTARA', 11, 1, NOW(), NOW()),
    (12, 'OBSERVASI', 'OBSERVASI', 12, 1, NOW(), NOW()),
    (13, 'TRANSIT', 'TRANSIT', 13, 1, NOW(), NOW());

CREATE TABLE igd_visits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visit_number VARCHAR(40) NOT NULL,
    patient_id BIGINT UNSIGNED NOT NULL,
    admitted_at DATETIME NOT NULL,
    arrival_method ENUM('Jalan sendiri', 'Ambulans', 'Rujukan', 'Lainnya') NOT NULL,
    chief_complaint VARCHAR(2000) NOT NULL,
    triage_category ENUM('P1', 'P2', 'P3') NOT NULL,
    initial_room_id SMALLINT UNSIGNED NOT NULL,
    current_room_id SMALLINT UNSIGNED NOT NULL,
    status ENUM('active', 'completed') NOT NULL DEFAULT 'active',
    disposition ENUM('Pulang', 'Rawat Inap', 'Rujuk', 'Lainnya') NULL,
    discharged_at DATETIME NULL,
    completion_note TEXT NULL,
    final_diagnosis VARCHAR(500) NULL,
    last_condition VARCHAR(1000) NULL,
    destination_room_id SMALLINT UNSIGNED NULL,
    referral_hospital VARCHAR(200) NULL,
    follow_up_note TEXT NULL,
    responsible_doctor_id BIGINT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_igd_visits_number (visit_number),
    KEY idx_igd_visits_patient_status (patient_id, status),
    KEY idx_igd_visits_admitted (admitted_at, id),
    KEY idx_igd_visits_status_room (status, current_room_id, admitted_at),
    KEY idx_igd_visits_initial_room (initial_room_id, admitted_at),
    CONSTRAINT fk_igd_visits_patient FOREIGN KEY (patient_id) REFERENCES igd_patients (id),
    CONSTRAINT fk_igd_visits_initial_room FOREIGN KEY (initial_room_id) REFERENCES igd_rooms (id),
    CONSTRAINT fk_igd_visits_current_room FOREIGN KEY (current_room_id) REFERENCES igd_rooms (id),
    CONSTRAINT fk_igd_visits_destination_room FOREIGN KEY (destination_room_id) REFERENCES igd_rooms (id),
    CONSTRAINT fk_igd_visits_created_by FOREIGN KEY (created_by) REFERENCES igd_users (id) ON DELETE SET NULL,
    CONSTRAINT fk_igd_visits_updated_by FOREIGN KEY (updated_by) REFERENCES igd_users (id) ON DELETE SET NULL,
    CONSTRAINT fk_igd_visits_responsible_doctor FOREIGN KEY (responsible_doctor_id) REFERENCES igd_users (id) ON DELETE SET NULL,
    CONSTRAINT chk_igd_visits_disposition CHECK (
        (status = 'active' AND disposition IS NULL AND discharged_at IS NULL)
        OR (status = 'completed' AND disposition IS NOT NULL AND discharged_at IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_triage (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visit_id BIGINT UNSIGNED NOT NULL,
    blood_pressure VARCHAR(7) NULL,
    pulse SMALLINT UNSIGNED NULL,
    respiratory_rate SMALLINT UNSIGNED NULL,
    temperature DECIMAL(4,1) NULL,
    spo2 TINYINT UNSIGNED NULL,
    recorded_by BIGINT UNSIGNED NULL,
    recorded_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_igd_triage_visit (visit_id),
    CONSTRAINT fk_igd_triage_visit FOREIGN KEY (visit_id) REFERENCES igd_visits (id),
    CONSTRAINT fk_igd_triage_user FOREIGN KEY (recorded_by) REFERENCES igd_users (id) ON DELETE SET NULL,
    CONSTRAINT chk_igd_triage_spo2 CHECK (spo2 IS NULL OR spo2 <= 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_examinations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visit_id BIGINT UNSIGNED NOT NULL,
    chief_complaint TEXT NULL,
    present_illness_history TEXT NULL,
    past_medical_history TEXT NULL,
    allergies TEXT NULL,
    findings TEXT NULL,
    supporting_examinations TEXT NULL,
    primary_diagnosis VARCHAR(500) NULL,
    additional_diagnosis TEXT NULL,
    actions TEXT NULL,
    follow_up TEXT NULL,
    recorded_by BIGINT UNSIGNED NULL,
    recorded_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_igd_examinations_visit_time (visit_id, recorded_at, id),
    KEY idx_igd_examinations_user_time (recorded_by, recorded_at),
    CONSTRAINT fk_igd_examinations_visit FOREIGN KEY (visit_id) REFERENCES igd_visits (id),
    CONSTRAINT fk_igd_examinations_user FOREIGN KEY (recorded_by) REFERENCES igd_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_room_transfers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visit_id BIGINT UNSIGNED NOT NULL,
    from_room_id SMALLINT UNSIGNED NULL,
    to_room_id SMALLINT UNSIGNED NOT NULL,
    reason VARCHAR(255) NULL,
    moved_by BIGINT UNSIGNED NULL,
    moved_at DATETIME NOT NULL,
    note VARCHAR(255) NULL,
    PRIMARY KEY (id),
    KEY idx_igd_transfers_visit_time (visit_id, moved_at, id),
    CONSTRAINT fk_igd_transfers_visit FOREIGN KEY (visit_id) REFERENCES igd_visits (id),
    CONSTRAINT fk_igd_transfers_from_room FOREIGN KEY (from_room_id) REFERENCES igd_rooms (id),
    CONSTRAINT fk_igd_transfers_to_room FOREIGN KEY (to_room_id) REFERENCES igd_rooms (id),
    CONSTRAINT fk_igd_transfers_user FOREIGN KEY (moved_by) REFERENCES igd_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_file_confirmations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visit_id BIGINT UNSIGNED NOT NULL,
    confirmed_by BIGINT UNSIGNED NULL,
    confirmed_at DATETIME NOT NULL,
    note VARCHAR(1000) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_igd_file_confirmations_visit (visit_id),
    CONSTRAINT fk_igd_file_confirmations_visit FOREIGN KEY (visit_id) REFERENCES igd_visits (id),
    CONSTRAINT fk_igd_file_confirmations_user FOREIGN KEY (confirmed_by) REFERENCES igd_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_medical_actions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visit_id BIGINT UNSIGNED NOT NULL,
    action_name VARCHAR(200) NOT NULL,
    description TEXT NULL,
    performed_at DATETIME NOT NULL,
    performed_by BIGINT UNSIGNED NULL,
    note TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_igd_actions_visit_time (visit_id, performed_at, id),
    CONSTRAINT fk_igd_actions_visit FOREIGN KEY (visit_id) REFERENCES igd_visits (id),
    CONSTRAINT fk_igd_actions_performer FOREIGN KEY (performed_by) REFERENCES igd_users (id) ON DELETE SET NULL,
    CONSTRAINT fk_igd_actions_creator FOREIGN KEY (created_by) REFERENCES igd_users (id) ON DELETE SET NULL,
    CONSTRAINT fk_igd_actions_updater FOREIGN KEY (updated_by) REFERENCES igd_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_medical_action_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    action_id BIGINT UNSIGNED NOT NULL,
    change_type ENUM('created', 'corrected') NOT NULL,
    action_name VARCHAR(200) NOT NULL,
    description TEXT NULL,
    performed_at DATETIME NOT NULL,
    performed_by BIGINT UNSIGNED NULL,
    note TEXT NULL,
    changed_by BIGINT UNSIGNED NULL,
    changed_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_igd_action_history_action_time (action_id, changed_at, id),
    CONSTRAINT fk_igd_action_history_action FOREIGN KEY (action_id) REFERENCES igd_medical_actions (id),
    CONSTRAINT fk_igd_action_history_performer FOREIGN KEY (performed_by) REFERENCES igd_users (id) ON DELETE SET NULL,
    CONSTRAINT fk_igd_action_history_user FOREIGN KEY (changed_by) REFERENCES igd_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(80) NOT NULL,
    object_type VARCHAR(40) NOT NULL,
    object_id BIGINT UNSIGNED NOT NULL,
    occurred_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_igd_audit_object (object_type, object_id, occurred_at),
    KEY idx_igd_audit_user_time (user_id, occurred_at),
    CONSTRAINT fk_igd_audit_user FOREIGN KEY (user_id) REFERENCES igd_users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_ambulance_units (
    id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(32) NOT NULL,
    name VARCHAR(100) NOT NULL,
    plate_number VARCHAR(20) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_igd_ambulance_units_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_ambulance_drivers (
    id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(32) NULL,
    license_number VARCHAR(40) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_igd_ambulance_drivers_license (license_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_ambulance_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    phone_at DATETIME NOT NULL,
    requester_name VARCHAR(150) NOT NULL,
    pickup_location VARCHAR(255) NOT NULL,
    destination VARCHAR(255) NOT NULL,
    purpose VARCHAR(1000) NOT NULL,
    unit_id SMALLINT UNSIGNED NULL,
    driver_id SMALLINT UNSIGNED NULL,
    staff_user_id BIGINT UNSIGNED NULL,
    status ENUM('permintaan', 'dikonfirmasi', 'berangkat', 'tiba_di_lokasi', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'permintaan',
    confirmed_at DATETIME NULL,
    departed_at DATETIME NULL,
    arrived_at DATETIME NULL,
    completed_at DATETIME NULL,
    cancellation_reason VARCHAR(500) NULL,
    visit_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_igd_ambulance_logs_phone (phone_at, id),
    KEY idx_igd_ambulance_logs_status (status, phone_at),
    KEY idx_igd_ambulance_unit_status (unit_id, status),
    KEY idx_igd_ambulance_driver_status (driver_id, status),
    CONSTRAINT fk_igd_ambulance_logs_unit FOREIGN KEY (unit_id) REFERENCES igd_ambulance_units (id) ON DELETE SET NULL,
    CONSTRAINT fk_igd_ambulance_logs_driver FOREIGN KEY (driver_id) REFERENCES igd_ambulance_drivers (id) ON DELETE SET NULL,
    CONSTRAINT fk_igd_ambulance_logs_staff FOREIGN KEY (staff_user_id) REFERENCES igd_users (id) ON DELETE SET NULL,
    CONSTRAINT fk_igd_ambulance_logs_visit FOREIGN KEY (visit_id) REFERENCES igd_visits (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_ambulance_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_number VARCHAR(40) NOT NULL,
    log_id BIGINT UNSIGNED NULL,
    visit_id BIGINT UNSIGNED NULL,
    requester_name VARCHAR(150) NOT NULL,
    phone_at DATETIME NOT NULL,
    pickup_location VARCHAR(255) NOT NULL,
    destination VARCHAR(255) NOT NULL,
    purpose VARCHAR(1000) NOT NULL,
    notes TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_igd_ambulance_requests_number (request_number),
    KEY idx_igd_ambulance_requests_time (phone_at, id),
    CONSTRAINT fk_igd_ambulance_requests_log FOREIGN KEY (log_id) REFERENCES igd_ambulance_logs (id) ON DELETE SET NULL,
    CONSTRAINT fk_igd_ambulance_requests_visit FOREIGN KEY (visit_id) REFERENCES igd_visits (id) ON DELETE SET NULL,
    CONSTRAINT fk_igd_ambulance_requests_user FOREIGN KEY (created_by) REFERENCES igd_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_ambulance_status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    log_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(20) NOT NULL,
    note VARCHAR(500) NULL,
    changed_by BIGINT UNSIGNED NULL,
    changed_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_igd_ambulance_history_log_time (log_id, changed_at, id),
    CONSTRAINT fk_igd_ambulance_history_log FOREIGN KEY (log_id) REFERENCES igd_ambulance_logs (id),
    CONSTRAINT fk_igd_ambulance_history_user FOREIGN KEY (changed_by) REFERENCES igd_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_queue_counters (
    queue_date DATE NOT NULL,
    next_number SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (queue_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_queue_tickets (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    queue_date DATE NOT NULL,
    ticket_number SMALLINT UNSIGNED NOT NULL,
    status ENUM('menunggu', 'dipanggil', 'dilayani', 'dilewati', 'selesai') NOT NULL DEFAULT 'menunggu',
    visit_id BIGINT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_igd_queue_ticket_date_number (queue_date, ticket_number),
    KEY idx_igd_queue_ticket_work (queue_date, status, ticket_number),
    KEY idx_igd_queue_ticket_user_time (created_by, queue_date, created_at),
    CONSTRAINT fk_igd_queue_ticket_visit FOREIGN KEY (visit_id) REFERENCES igd_visits (id) ON DELETE SET NULL,
    CONSTRAINT fk_igd_queue_ticket_user FOREIGN KEY (created_by) REFERENCES igd_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE igd_queue_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket_id BIGINT UNSIGNED NOT NULL,
    event_type ENUM('diambil', 'dipanggil', 'panggil_ulang', 'dilewati', 'dikembalikan', 'mulai', 'selesai', 'tautkan_kunjungan') NOT NULL,
    counter_number TINYINT UNSIGNED NULL,
    actor_id BIGINT UNSIGNED NULL,
    occurred_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_igd_queue_event_time (occurred_at, id),
    KEY idx_igd_queue_event_ticket (ticket_id, occurred_at, id),
    CONSTRAINT fk_igd_queue_event_ticket FOREIGN KEY (ticket_id) REFERENCES igd_queue_tickets (id),
    CONSTRAINT fk_igd_queue_event_user FOREIGN KEY (actor_id) REFERENCES igd_users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ===== END schema.sql =====


-- ===== BEGIN seed_demo.sql =====

-- Data fiktif untuk demonstrasi. Jalankan hanya pada database kosong setelah schema.sql.
-- Tidak membuat akun, kata sandi, atau data pasien nyata.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+07:00';
SET @seed_window_start = DATE_SUB(CAST(DATE_FORMAT(CURDATE(), '%Y-%m-01') AS DATE), INTERVAL 5 MONTH);
SET @seed_window_days = DATEDIFF(CURDATE(), @seed_window_start) + 1;

INSERT IGNORE INTO igd_rooms (id, code, name, display_order, is_active, created_at, updated_at) VALUES
    (1, 'P1', 'P1', 1, 1, NOW(), NOW()),
    (2, 'P2', 'P2', 2, 1, NOW(), NOW()),
    (3, 'P3', 'P3', 3, 1, NOW(), NOW()),
    (4, 'PONEK', 'PONEK', 4, 1, NOW(), NOW()),
    (5, 'POSKO-COVID19', 'Posko COVID19', 5, 1, NOW(), NOW()),
    (6, 'P1-INFEKSI', 'P1 INFEKSI', 6, 1, NOW(), NOW()),
    (7, 'P2-INFEKSI', 'P2 INFEKSI', 7, 1, NOW(), NOW()),
    (8, 'P3-INFEKSI', 'P3 INFEKSI', 8, 1, NOW(), NOW()),
    (9, 'PONEK-INFEKSI', 'PONEK INFEKSI', 9, 1, NOW(), NOW()),
    (10, 'UGD-KARANGPUCUNG', 'UGD KARANGPUCUNG', 10, 1, NOW(), NOW()),
    (11, 'RAWAT-INAP-SEMENTARA', 'RAWAT INAP SEMENTARA', 11, 1, NOW(), NOW()),
    (12, 'OBSERVASI', 'OBSERVASI', 12, 1, NOW(), NOW()),
    (13, 'TRANSIT', 'TRANSIT', 13, 1, NOW(), NOW());

CREATE TEMPORARY TABLE _igd_seed_numbers (
    n SMALLINT UNSIGNED NOT NULL PRIMARY KEY
) ENGINE=Memory;

INSERT INTO _igd_seed_numbers (n) VALUES
    (1),(2),(3),(4),(5),(6),(7),(8),(9),(10),
    (11),(12),(13),(14),(15),(16),(17),(18),(19),(20),
    (21),(22),(23),(24),(25),(26),(27),(28),(29),(30),
    (31),(32),(33),(34),(35),(36),(37),(38),(39),(40);

INSERT INTO igd_patients (id, medical_record_number, full_name, date_of_birth, sex, created_at, updated_at)
SELECT n,
       CONCAT('RM-', LPAD(n, 4, '0')),
       CASE
           WHEN MOD(n, 2) = 1 THEN CONCAT(
               ELT(MOD(FLOOR((n - 1) / 2), 24) + 1,
                   'Ahmad','Budi','Dimas','Eko','Fajar','Hendra','Iqbal','Joko','Rudi','Teguh','Yoga','Arif',
                   'Bayu','Dedi','Galih','Ilham','Kurniawan','Mahendra','Rizky','Setiawan','Wahyu','Yanto','Zulfikar','Ramadhan'),
               ' ',
               ELT(FLOOR((n - 1) / 48) + 1,
                   'Pratama','Nugroho','Saputra','Wijaya','Firmansyah','Kurniawan','Setiawan')
           )
           ELSE CONCAT(
               ELT(MOD(FLOOR((n - 2) / 2), 24) + 1,
                   'Adelia','Anisa','Ayu','Citra','Dewi','Fitri','Intan','Kartika','Lestari','Melati','Nadia','Nurul',
                   'Putri','Rani','Sari','Siti','Tia','Wulan','Yuni','Zahra','Laras','Nabila','Safira','Vina'),
               ' ',
               ELT(FLOOR((n - 1) / 48) + 1,
                   'Puspitasari','Rahmawati','Safitri','Handayani','Wulandari','Lestari','Permatasari')
           )
       END,
       DATE_SUB(CURDATE(), INTERVAL (18 + MOD(n, 55)) YEAR),
       IF(MOD(n, 2) = 1, 'L', 'P'),
       NOW(), NOW()
FROM _igd_seed_numbers
WHERE n <= 39;

INSERT INTO igd_visits
    (id, visit_number, patient_id, admitted_at, arrival_method, chief_complaint, triage_category,
     initial_room_id, current_room_id, status, disposition, discharged_at,
     created_by, updated_by, created_at, updated_at, version)
SELECT n,
       CONCAT('IGD-', LPAD(n, 4, '0')),
       IF(n = 40, 1, n),
       CASE
           WHEN n = 39 THEN DATE_SUB(NOW(), INTERVAL 30 MINUTE)
           ELSE CONCAT(DATE_SUB(CURDATE(), INTERVAL MOD(n * 4, @seed_window_days) DAY), ' ', LPAD(8 + MOD(n, 9), 2, '0'), ':00:00')
       END,
       CASE MOD(n, 4) WHEN 0 THEN 'Ambulans' WHEN 1 THEN 'Jalan sendiri' WHEN 2 THEN 'Rujukan' ELSE 'Lainnya' END,
       ELT(1 + MOD(n, 5), 'Nyeri perut', 'Demam', 'Mual dan muntah', 'Sesak napas', 'Pusing'),
       CASE MOD(n, 3) WHEN 0 THEN 'P1' WHEN 1 THEN 'P2' ELSE 'P3' END,
       1 + MOD(n - 1, 13),
       CASE WHEN n = 39 THEN 12
            WHEN MOD(n, 4) = 0 THEN 1 + MOD(n + 1, 12)
            ELSE 1 + MOD(n - 1, 12) END,
       IF(n = 39, 'active', 'completed'),
       CASE WHEN n = 39 THEN NULL
            WHEN MOD(n, 4) = 0 THEN 'Rawat Inap'
            WHEN MOD(n, 4) = 1 THEN 'Pulang'
            WHEN MOD(n, 4) = 2 THEN 'Rujuk'
            ELSE 'Lainnya' END,
       CASE WHEN n = 39 THEN NULL
            ELSE DATE_ADD(
                CASE WHEN n = 39 THEN DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                     ELSE CONCAT(DATE_SUB(CURDATE(), INTERVAL MOD(n * 4, @seed_window_days) DAY), ' ', LPAD(8 + MOD(n, 9), 2, '0'), ':00:00') END,
                INTERVAL 3 HOUR
            ) END,
       NULL, NULL, NOW(), NOW(), 1
FROM _igd_seed_numbers;

INSERT INTO igd_triage
    (visit_id, blood_pressure, pulse, respiratory_rate, temperature, spo2, recorded_by, recorded_at)
SELECT id,
       IF(MOD(id, 3) = 0, NULL, '120/80'),
       IF(MOD(id, 5) = 0, NULL, 72 + MOD(id, 20)),
       IF(MOD(id, 4) = 0, NULL, 16 + MOD(id, 5)),
       IF(MOD(id, 6) = 0, NULL, 36.5),
       IF(MOD(id, 7) = 0, NULL, 97),
       NULL, NOW()
FROM igd_visits
WHERE id BETWEEN 1 AND 40;

INSERT INTO igd_room_transfers (visit_id, from_room_id, to_room_id, moved_by, moved_at, note)
SELECT id, NULL, initial_room_id, NULL, admitted_at, 'Penempatan awal'
FROM igd_visits
WHERE id BETWEEN 1 AND 40;

INSERT INTO igd_room_transfers (visit_id, from_room_id, to_room_id, moved_by, moved_at, note)
SELECT id, initial_room_id, current_room_id, NULL, DATE_ADD(admitted_at, INTERVAL 1 HOUR), 'Perpindahan ruangan'
FROM igd_visits
WHERE id BETWEEN 1 AND 40 AND initial_room_id <> current_room_id;

INSERT INTO igd_file_confirmations (visit_id, confirmed_by, confirmed_at)
SELECT id, NULL, DATE_ADD(admitted_at, INTERVAL 15 MINUTE)
FROM igd_visits
WHERE id BETWEEN 1 AND 40 AND MOD(id, 2) = 0;

UPDATE igd_sequences SET next_value = 40 WHERE sequence_key = 'medical_record';
UPDATE igd_sequences SET next_value = 41 WHERE sequence_key = 'visit';

DROP TEMPORARY TABLE _igd_seed_numbers;


-- ===== END seed_demo.sql =====


-- ===== BEGIN seed_stage3_demo.sql =====

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+07:00';

INSERT INTO igd_ambulance_units (code, name, plate_number, is_active, created_at, updated_at) VALUES
('AMB-01', 'Ambulans IGD 01', 'D 1201 AB', 1, NOW(), NOW()),
('AMB-02', 'Ambulans IGD 02', 'D 1202 AB', 1, NOW(), NOW()),
('AMB-03', 'Ambulans IGD 03', 'D 1203 AB', 1, NOW(), NOW()),
('AMB-04', 'Ambulans IGD 04', 'D 1204 AB', 1, NOW(), NOW()),
('AMB-05', 'Ambulans IGD 05', 'D 1205 AB', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE name = VALUES(name), plate_number = VALUES(plate_number);

INSERT INTO igd_ambulance_drivers (full_name, phone, license_number, is_active, created_at, updated_at) VALUES
('Joko Santoso', '0812-0000-0101', 'SIM-A-0101', 1, NOW(), NOW()),
('Dedi Pratama', '0812-0000-0102', 'SIM-A-0102', 1, NOW(), NOW()),
('Agung Setiawan', '0812-0000-0103', 'SIM-A-0103', 1, NOW(), NOW()),
('Rudi Hidayat', '0812-0000-0104', 'SIM-A-0104', 1, NOW(), NOW()),
('Fajar Nugroho', '0812-0000-0105', 'SIM-A-0105', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), phone = VALUES(phone), license_number = VALUES(license_number);

INSERT INTO igd_ambulance_logs
(phone_at, requester_name, pickup_location, destination, purpose, unit_id, driver_id, status, created_at, updated_at)
SELECT '2026-01-15 09:00:00', 'Maya Puspitasari', 'Jl. Merdeka No. 10', 'Instalasi Gawat Darurat',
       'Pengantaran pasien untuk pemeriksaan lanjutan', u.id, d.id,
       'permintaan', NOW(), NOW()
FROM igd_ambulance_units u
JOIN igd_ambulance_drivers d ON d.license_number = 'SIM-A-0101'
WHERE u.code = 'AMB-01'
AND NOT EXISTS (SELECT 1 FROM igd_ambulance_logs WHERE requester_name = 'Maya Puspitasari' AND pickup_location = 'Jl. Merdeka No. 10');

INSERT INTO igd_ambulance_status_history (log_id, status, note, changed_at)
SELECT id, 'permintaan', 'Permintaan dicatat', '2026-01-15 09:00:00'
FROM igd_ambulance_logs
WHERE requester_name = 'Maya Puspitasari' AND pickup_location = 'Jl. Merdeka No. 10'
AND NOT EXISTS (
    SELECT 1 FROM igd_ambulance_status_history h WHERE h.log_id = igd_ambulance_logs.id AND h.note = 'Permintaan dicatat'
);

INSERT INTO igd_ambulance_requests
(request_number, log_id, requester_name, phone_at, pickup_location, destination, purpose, notes, created_at, updated_at)
SELECT 'DRM80-0001', l.id, 'Maya Puspitasari', '2026-01-15 09:00:00', 'Jl. Merdeka No. 10', 'Instalasi Gawat Darurat',
       'Pengantaran pasien untuk pemeriksaan lanjutan.', 'Permintaan ambulans untuk pasien rujukan.', NOW(), NOW()
FROM igd_ambulance_logs l
WHERE l.requester_name = 'Maya Puspitasari' AND l.pickup_location = 'Jl. Merdeka No. 10'
AND NOT EXISTS (SELECT 1 FROM igd_ambulance_requests WHERE request_number = 'DRM80-0001');

INSERT INTO igd_queue_tickets (queue_date, ticket_number, status, created_at, updated_at)
SELECT '2020-01-01', 1, 'dipanggil', '2020-01-01 09:00:00', '2020-01-01 09:00:00'
WHERE NOT EXISTS (SELECT 1 FROM igd_queue_tickets WHERE queue_date = '2020-01-01' AND ticket_number = 1);

INSERT INTO igd_queue_events (ticket_id, event_type, occurred_at)
SELECT id, 'diambil', '2020-01-01 09:00:00'
FROM igd_queue_tickets
WHERE queue_date = '2020-01-01' AND ticket_number = 1
AND NOT EXISTS (SELECT 1 FROM igd_queue_events e WHERE e.ticket_id = igd_queue_tickets.id AND e.event_type = 'diambil');

INSERT INTO igd_queue_events (ticket_id, event_type, counter_number, occurred_at)
SELECT id, 'dipanggil', 1, '2020-01-01 09:05:00'
FROM igd_queue_tickets
WHERE queue_date = '2020-01-01' AND ticket_number = 1
AND NOT EXISTS (SELECT 1 FROM igd_queue_events e WHERE e.ticket_id = igd_queue_tickets.id AND e.event_type = 'dipanggil');


-- ===== END seed_stage3_demo.sql =====


-- ===== BEGIN seed_stage4_demo.sql =====

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET time_zone = '+07:00';

INSERT INTO igd_patients
(medical_record_number, full_name, date_of_birth, sex, address, created_at, updated_at)
SELECT CONCAT('RM-', LPAD(numbers.seq + 39, 4, '0')),
       CASE
           WHEN MOD(numbers.seq + 39, 2) = 1 THEN CONCAT(
               ELT(MOD(FLOOR((numbers.seq + 38) / 2), 24) + 1,
                   'Ahmad','Budi','Dimas','Eko','Fajar','Hendra','Iqbal','Joko','Rudi','Teguh','Yoga','Arif',
                   'Bayu','Dedi','Galih','Ilham','Kurniawan','Mahendra','Rizky','Setiawan','Wahyu','Yanto','Zulfikar','Ramadhan'),
               ' ',
               ELT(FLOOR((numbers.seq + 38) / 48) + 1,
                   'Pratama','Nugroho','Saputra','Wijaya','Firmansyah','Kurniawan','Setiawan')
           )
           ELSE CONCAT(
               ELT(MOD(FLOOR((numbers.seq + 37) / 2), 24) + 1,
                   'Adelia','Anisa','Ayu','Citra','Dewi','Fitri','Intan','Kartika','Lestari','Melati','Nadia','Nurul',
                   'Putri','Rani','Sari','Siti','Tia','Wulan','Yuni','Zahra','Laras','Nabila','Safira','Vina'),
               ' ',
               ELT(FLOOR((numbers.seq + 38) / 48) + 1,
                   'Puspitasari','Rahmawati','Safitri','Handayani','Wulandari','Lestari','Permatasari')
           )
       END,
       DATE_SUB(CURDATE(), INTERVAL (18 + MOD(numbers.seq, 65)) YEAR),
       IF(MOD(numbers.seq + 39, 2) = 1, 'L', 'P'),
       'Jl. Merdeka No. 10',
       NOW(), NOW()
FROM (
    SELECT values_ones.d + values_tens.d * 10 + values_hundreds.d * 100 + 1 AS seq
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
          UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) values_ones
    CROSS JOIN (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
                UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) values_tens
    CROSS JOIN (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3) values_hundreds
) numbers
WHERE numbers.seq <= 250
  AND NOT EXISTS (
      SELECT 1 FROM igd_patients existing
      WHERE existing.medical_record_number = CONCAT('RM-', LPAD(numbers.seq + 39, 4, '0'))
  );

INSERT INTO igd_visits
(visit_number, patient_id, admitted_at, arrival_method, chief_complaint, triage_category,
 initial_room_id, current_room_id, status, disposition, discharged_at, final_diagnosis,
 last_condition, created_at, updated_at)
SELECT CONCAT('IGD-', LPAD(numbers.seq + 40, 4, '0')),
       patient.id,
       numbers.admitted_at,
       ELT(1 + MOD(numbers.seq, 4), 'Jalan sendiri', 'Ambulans', 'Rujukan', 'Lainnya'),
       ELT(1 + MOD(numbers.seq, 5), 'Nyeri perut', 'Demam', 'Mual dan muntah', 'Sesak napas', 'Pusing'),
       ELT(1 + MOD(numbers.seq, 3), 'P1', 'P2', 'P3'),
       1 + MOD(numbers.seq - 1, 13),
       IF(MOD(numbers.seq, 4) = 0, 12, 1 + MOD(numbers.seq - 1, 13)),
       IF(numbers.seq <= 250 AND MOD(numbers.seq, 6) = 0, 'active', 'completed'),
       CASE
           WHEN numbers.seq <= 250 AND MOD(numbers.seq, 6) = 0 THEN NULL
           WHEN MOD(numbers.seq, 4) = 0 THEN 'Rawat Inap'
           WHEN MOD(numbers.seq, 4) = 1 THEN 'Pulang'
           ELSE 'Rujuk'
       END,
       CASE
           WHEN numbers.seq <= 250 AND MOD(numbers.seq, 6) = 0 THEN NULL
           ELSE DATE_ADD(numbers.admitted_at, INTERVAL 90 + MOD(numbers.seq, 180) MINUTE)
       END,
       NULL, NULL, NOW(), NOW()
FROM (
    SELECT generated.seq,
           TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL generated.days_back DAY), TIME(NOW())) AS admitted_at
    FROM (
        SELECT raw_numbers.seq,
               CASE
                   WHEN raw_numbers.seq <= 250 THEN 60 + MOD(raw_numbers.seq - 1, 120)
                   ELSE MOD(raw_numbers.seq - 251, 60)
               END AS days_back
        FROM (
            SELECT values_ones.d + values_tens.d * 10 + values_hundreds.d * 100 + 1 AS seq
            FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
                  UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) values_ones
            CROSS JOIN (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
                        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9) values_tens
            CROSS JOIN (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) values_hundreds
        ) raw_numbers
        WHERE raw_numbers.seq <= 300
    ) generated
) numbers
JOIN igd_patients patient
  ON patient.medical_record_number = CONCAT('RM-', LPAD(40 + MOD(numbers.seq - 1, 250), 4, '0'))
WHERE NOT EXISTS (
    SELECT 1 FROM igd_visits existing
    WHERE existing.visit_number = CONCAT('IGD-', LPAD(numbers.seq + 40, 4, '0'))
);

INSERT INTO igd_room_transfers
(visit_id, from_room_id, to_room_id, reason, moved_at, note)
SELECT visit.id,
       visit.initial_room_id,
       visit.current_room_id,
       'Perpindahan ruang',
       DATE_ADD(visit.admitted_at, INTERVAL 30 MINUTE),
       'Penyesuaian lokasi perawatan'
FROM igd_visits visit
WHERE CAST(SUBSTRING_INDEX(visit.visit_number, '-', -1) AS UNSIGNED) BETWEEN 41 AND 340
  AND MOD(CAST(SUBSTRING_INDEX(visit.visit_number, '-', -1) AS UNSIGNED) - 40, 4) = 0
  AND visit.initial_room_id <> visit.current_room_id
  AND NOT EXISTS (
      SELECT 1 FROM igd_room_transfers existing
      WHERE existing.visit_id = visit.id
        AND existing.note = 'Penyesuaian lokasi perawatan'
  );

INSERT INTO igd_examinations
(visit_id, chief_complaint, findings, primary_diagnosis, additional_diagnosis, actions, follow_up, recorded_at)
SELECT visit.id,
       visit.chief_complaint,
       'Catatan pemeriksaan tercatat.',
       ELT(1 + MOD(CAST(SUBSTRING_INDEX(visit.visit_number, '-', -1) AS UNSIGNED), 5),
           'Gastritis akut', 'Febris', 'Dispepsia', 'ISPA', 'Vertigo'),
       'Tidak ada',
       'Observasi dan pemeriksaan penunjang sesuai indikasi.',
       'Evaluasi lanjutan sesuai rencana pelayanan.',
       visit.admitted_at
FROM igd_visits visit
WHERE CAST(SUBSTRING_INDEX(visit.visit_number, '-', -1) AS UNSIGNED) BETWEEN 41 AND 340
  AND NOT EXISTS (
      SELECT 1 FROM igd_examinations existing
      WHERE existing.visit_id = visit.id
  );

UPDATE igd_sequences SET next_value = GREATEST(next_value, 290) WHERE sequence_key = 'medical_record';
UPDATE igd_sequences SET next_value = GREATEST(next_value, 341) WHERE sequence_key = 'visit';


-- ===== END seed_stage4_demo.sql =====
