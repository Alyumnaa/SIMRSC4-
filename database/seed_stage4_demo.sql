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
