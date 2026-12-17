ALTER TABLE igd_patients
    ADD COLUMN address VARCHAR(500) NULL AFTER sex;

ALTER TABLE igd_rooms
    ADD COLUMN capacity SMALLINT UNSIGNED NULL AFTER name;

ALTER TABLE igd_examinations
    ADD COLUMN present_illness_history TEXT NULL AFTER chief_complaint,
    ADD COLUMN past_medical_history TEXT NULL AFTER present_illness_history,
    ADD COLUMN allergies TEXT NULL AFTER past_medical_history,
    ADD COLUMN supporting_examinations TEXT NULL AFTER findings;

ALTER TABLE igd_file_confirmations
    ADD COLUMN note VARCHAR(1000) NULL AFTER confirmed_at;

ALTER TABLE igd_room_transfers
    ADD COLUMN reason VARCHAR(255) NULL AFTER to_room_id;

ALTER TABLE igd_visits
    ADD COLUMN final_diagnosis VARCHAR(500) NULL AFTER completion_note,
    ADD COLUMN last_condition VARCHAR(1000) NULL AFTER final_diagnosis,
    ADD COLUMN destination_room_id SMALLINT UNSIGNED NULL AFTER last_condition,
    ADD COLUMN referral_hospital VARCHAR(200) NULL AFTER destination_room_id,
    ADD COLUMN follow_up_note TEXT NULL AFTER referral_hospital,
    ADD COLUMN responsible_doctor_id BIGINT UNSIGNED NULL AFTER follow_up_note,
    ADD CONSTRAINT fk_igd_visits_destination_room
        FOREIGN KEY (destination_room_id) REFERENCES igd_rooms (id),
    ADD CONSTRAINT fk_igd_visits_responsible_doctor
        FOREIGN KEY (responsible_doctor_id) REFERENCES igd_users (id) ON DELETE SET NULL;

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
