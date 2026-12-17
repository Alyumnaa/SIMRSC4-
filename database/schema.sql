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
