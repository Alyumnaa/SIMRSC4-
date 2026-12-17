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

SET @run_demo = (SELECT COUNT(*) = 13 FROM igd_rooms WHERE id BETWEEN 1 AND 13)
 AND NOT EXISTS (SELECT 1 FROM igd_patients)
 AND NOT EXISTS (SELECT 1 FROM igd_visits);

INSERT INTO igd_patients (id, medical_record_number, full_name, date_of_birth, sex, created_at, updated_at)
SELECT n,
       CONCAT('DEMO-RM-', LPAD(n, 4, '0')),
       CONCAT('Pasien Demo ', LPAD(n, 3, '0')),
       DATE_SUB(CURDATE(), INTERVAL (18 + MOD(n, 55)) YEAR),
       IF(MOD(n, 2) = 0, 'P', 'L'),
       NOW(), NOW()
FROM (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20 UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30 UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34 UNION ALL SELECT 35 UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40) AS demo_numbers WHERE @run_demo = 1 AND n <= 39;

INSERT INTO igd_visits
    (id, visit_number, patient_id, admitted_at, arrival_method, chief_complaint, triage_category,
     initial_room_id, current_room_id, status, disposition, discharged_at,
     created_by, updated_by, created_at, updated_at, version)
SELECT n,
       CONCAT('IGD-DEMO-', LPAD(n, 4, '0')),
       IF(n = 40, 1, n),
       CASE
           WHEN n = 39 THEN DATE_SUB(NOW(), INTERVAL 90 MINUTE)
           ELSE CONCAT(DATE_SUB(CURDATE(), INTERVAL MOD(n * 4, @seed_window_days) DAY), ' ', LPAD(8 + MOD(n, 9), 2, '0'), ':00:00')
       END,
       CASE MOD(n, 4) WHEN 0 THEN 'Ambulans' WHEN 1 THEN 'Jalan sendiri' WHEN 2 THEN 'Rujukan' ELSE 'Lainnya' END,
       CONCAT('Keluhan simulasi ', LPAD(n, 2, '0')),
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
                CASE WHEN n = 39 THEN DATE_SUB(NOW(), INTERVAL 90 MINUTE)
                     ELSE CONCAT(DATE_SUB(CURDATE(), INTERVAL MOD(n * 4, @seed_window_days) DAY), ' ', LPAD(8 + MOD(n, 9), 2, '0'), ':00:00') END,
                INTERVAL 3 HOUR
            ) END,
       NULL, NULL, NOW(), NOW(), 1
FROM (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20 UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30 UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34 UNION ALL SELECT 35 UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40) AS demo_numbers WHERE @run_demo = 1;

INSERT INTO igd_triage
    (visit_id, blood_pressure, pulse, respiratory_rate, temperature, spo2, recorded_by, recorded_at)
SELECT id,
       IF(MOD(id, 3) = 0, NULL, '120/80'),
       IF(MOD(id, 5) = 0, NULL, 72 + MOD(id, 20)),
       IF(MOD(id, 4) = 0, NULL, 16 + MOD(id, 5)),
       IF(MOD(id, 6) = 0, NULL, 36.5),
       IF(MOD(id, 7) = 0, NULL, 97),
       NULL, admitted_at
FROM igd_visits
WHERE @run_demo = 1 AND id BETWEEN 1 AND 40;

INSERT INTO igd_room_transfers (visit_id, from_room_id, to_room_id, moved_by, moved_at, note)
SELECT id, NULL, initial_room_id, NULL, admitted_at, 'Penempatan awal data demo'
FROM igd_visits
WHERE @run_demo = 1 AND id BETWEEN 1 AND 40;

INSERT INTO igd_room_transfers (visit_id, from_room_id, to_room_id, moved_by, moved_at, note)
SELECT id, initial_room_id, current_room_id, NULL, DATE_ADD(admitted_at, INTERVAL 1 HOUR), 'Perpindahan simulasi'
FROM igd_visits
WHERE @run_demo = 1 AND id BETWEEN 1 AND 40 AND initial_room_id <> current_room_id;

INSERT INTO igd_file_confirmations (visit_id, confirmed_by, confirmed_at)
SELECT id, NULL, DATE_ADD(admitted_at, INTERVAL 15 MINUTE)
FROM igd_visits
WHERE @run_demo = 1 AND id BETWEEN 1 AND 40 AND MOD(id, 2) = 0;

UPDATE igd_sequences SET next_value = GREATEST(next_value, 40) WHERE @run_demo = 1 AND sequence_key = 'medical_record';
UPDATE igd_sequences SET next_value = GREATEST(next_value, 41) WHERE @run_demo = 1 AND sequence_key = 'visit';

