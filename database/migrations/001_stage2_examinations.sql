ALTER TABLE igd_visits
    ADD COLUMN completion_note TEXT NULL AFTER discharged_at;

INSERT IGNORE INTO igd_sequences (sequence_key, next_value) VALUES ('admin_guard', 1);

CREATE TABLE igd_examinations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visit_id BIGINT UNSIGNED NOT NULL,
    chief_complaint TEXT NULL,
    findings TEXT NULL,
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
