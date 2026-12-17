ALTER TABLE igd_users
    MODIFY role ENUM(
        'admin', 'administrasi', 'perawat', 'dokter', 'kepala_igd', 'petugas_ambulans'
    ) NOT NULL;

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
    status ENUM('permintaan', 'dikonfirmasi', 'berangkat', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'permintaan',
    confirmed_at DATETIME NULL,
    departed_at DATETIME NULL,
    completed_at DATETIME NULL,
    cancellation_reason VARCHAR(500) NULL,
    visit_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_igd_ambulance_logs_phone (phone_at, id),
    KEY idx_igd_ambulance_logs_status (status, phone_at),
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

