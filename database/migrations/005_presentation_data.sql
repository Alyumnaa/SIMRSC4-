-- Data contoh lama menjadi lebih profesional. Jalankan pada database aplikasi setelah backup.
-- Nilai primary key dan seluruh foreign key tidak diubah; akun, username, dan hash password tetap.
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
START TRANSACTION;

DROP TEMPORARY TABLE IF EXISTS _igd_presentation_patients;
CREATE TEMPORARY TABLE _igd_presentation_patients (
    patient_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    medical_record_number VARCHAR(32) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    sex ENUM('L', 'P') NOT NULL
) ENGINE=Memory;

INSERT INTO _igd_presentation_patients (patient_id, medical_record_number, full_name, sex)
SELECT patients.id,
       CONCAT('RM-', LPAD(patients.sequence_number, 4, '0')),
       CASE
           WHEN MOD(patients.sequence_number, 2) = 1 THEN CONCAT(
               ELT(MOD(FLOOR((patients.sequence_number - 1) / 2), 24) + 1,
                   'Ahmad','Budi','Dimas','Eko','Fajar','Hendra','Iqbal','Joko','Rudi','Teguh','Yoga','Arif',
                   'Bayu','Dedi','Galih','Ilham','Kurniawan','Mahendra','Rizky','Setiawan','Wahyu','Yanto','Zulfikar','Ramadhan'),
               ' ',
               ELT(FLOOR((patients.sequence_number - 1) / 48) + 1,
                   'Pratama','Nugroho','Saputra','Wijaya','Firmansyah','Kurniawan','Setiawan')
           )
           ELSE CONCAT(
               ELT(MOD(FLOOR((patients.sequence_number - 2) / 2), 24) + 1,
                   'Adelia','Anisa','Ayu','Citra','Dewi','Fitri','Intan','Kartika','Lestari','Melati','Nadia','Nurul',
                   'Putri','Rani','Sari','Siti','Tia','Wulan','Yuni','Zahra','Laras','Nabila','Safira','Vina'),
               ' ',
               ELT(FLOOR((patients.sequence_number - 1) / 48) + 1,
                   'Puspitasari','Rahmawati','Safitri','Handayani','Wulandari','Lestari','Permatasari')
           )
       END,
       IF(MOD(patients.sequence_number, 2) = 1, 'L', 'P')
FROM (
    SELECT id,
           CASE
               WHEN medical_record_number LIKE 'DEMO4-RM-%'
                   THEN CAST(SUBSTRING_INDEX(medical_record_number, '-', -1) AS UNSIGNED) + 39
               ELSE CAST(SUBSTRING_INDEX(medical_record_number, '-', -1) AS UNSIGNED)
           END AS sequence_number
    FROM igd_patients
    WHERE medical_record_number LIKE 'DEMO-RM-%'
       OR medical_record_number LIKE 'DEMO4-RM-%'
) patients;

UPDATE igd_patients patient
JOIN _igd_presentation_patients replacement ON replacement.patient_id = patient.id
SET patient.medical_record_number = replacement.medical_record_number,
    patient.full_name = replacement.full_name,
    patient.sex = replacement.sex,
    patient.updated_at = NOW();

DROP TEMPORARY TABLE _igd_presentation_patients;

UPDATE igd_visits
SET visit_number = CASE
        WHEN visit_number LIKE 'IGD-DEMO-%'
            THEN CONCAT('IGD-', LPAD(CAST(SUBSTRING_INDEX(visit_number, '-', -1) AS UNSIGNED), 4, '0'))
        ELSE CONCAT('IGD-', LPAD(CAST(SUBSTRING_INDEX(visit_number, '-', -1) AS UNSIGNED) + 40, 4, '0'))
    END,
    chief_complaint = ELT(1 + MOD(id, 5), 'Nyeri perut', 'Demam', 'Mual dan muntah', 'Sesak napas', 'Pusing'),
    updated_at = NOW()
WHERE visit_number LIKE 'IGD-DEMO-%'
   OR visit_number LIKE 'DEMO4-VIS-%';

UPDATE igd_sequences
SET next_value = GREATEST(next_value, (
    SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(medical_record_number, '-', -1) AS UNSIGNED)) + 1, 1)
    FROM igd_patients
    WHERE medical_record_number LIKE 'RM-%'
))
WHERE sequence_key = 'medical_record';

UPDATE igd_sequences
SET next_value = GREATEST(next_value, (
    SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(visit_number, '-', -1) AS UNSIGNED)) + 1, 1)
    FROM igd_visits
    WHERE visit_number LIKE 'IGD-%'
))
WHERE sequence_key = 'visit';

UPDATE igd_patients
SET address = 'Jl. Merdeka No. 10',
    updated_at = NOW()
WHERE address LIKE 'Alamat sintetis untuk demonstrasi%';

UPDATE igd_users
SET full_name = CASE role
        WHEN 'admin' THEN 'Administrator IGD'
        WHEN 'administrasi' THEN 'Petugas Administrasi'
        WHEN 'perawat' THEN 'Perawat IGD'
        WHEN 'dokter' THEN 'Dokter IGD'
        WHEN 'kepala_igd' THEN 'Kepala IGD'
        WHEN 'petugas_ambulans' THEN 'Petugas Ambulans'
    END,
    updated_at = NOW()
WHERE full_name REGEXP '(Demo|Dummy|Fiktif|Sintetis|Testing|Tahap [1-5])';

UPDATE igd_ambulance_units
SET name = CASE code
        WHEN 'AMB-01' THEN 'Ambulans IGD 01'
        WHEN 'AMB-02' THEN 'Ambulans IGD 02'
        WHEN 'AMB-03' THEN 'Ambulans IGD 03'
        WHEN 'AMB-04' THEN 'Ambulans IGD 04'
        WHEN 'AMB-05' THEN 'Ambulans IGD 05'
    END,
    plate_number = CASE code
        WHEN 'AMB-01' THEN 'D 1201 AB'
        WHEN 'AMB-02' THEN 'D 1202 AB'
        WHEN 'AMB-03' THEN 'D 1203 AB'
        WHEN 'AMB-04' THEN 'D 1204 AB'
        WHEN 'AMB-05' THEN 'D 1205 AB'
    END,
    updated_at = NOW()
WHERE code IN ('AMB-01', 'AMB-02', 'AMB-03', 'AMB-04', 'AMB-05')
  AND (name LIKE '%Demo%' OR plate_number LIKE '%SIM');

UPDATE igd_ambulance_drivers
SET full_name = CASE license_number
        WHEN 'SIM-DEMO-01' THEN 'Joko Santoso'
        WHEN 'SIM-DEMO-02' THEN 'Dedi Pratama'
        WHEN 'SIM-DEMO-03' THEN 'Agung Setiawan'
        WHEN 'SIM-DEMO-04' THEN 'Rudi Hidayat'
        WHEN 'SIM-DEMO-05' THEN 'Fajar Nugroho'
    END,
    phone = CASE license_number
        WHEN 'SIM-DEMO-01' THEN '0812-0000-0101'
        WHEN 'SIM-DEMO-02' THEN '0812-0000-0102'
        WHEN 'SIM-DEMO-03' THEN '0812-0000-0103'
        WHEN 'SIM-DEMO-04' THEN '0812-0000-0104'
        WHEN 'SIM-DEMO-05' THEN '0812-0000-0105'
    END,
    license_number = CASE license_number
        WHEN 'SIM-DEMO-01' THEN 'SIM-A-0101'
        WHEN 'SIM-DEMO-02' THEN 'SIM-A-0102'
        WHEN 'SIM-DEMO-03' THEN 'SIM-A-0103'
        WHEN 'SIM-DEMO-04' THEN 'SIM-A-0104'
        WHEN 'SIM-DEMO-05' THEN 'SIM-A-0105'
    END,
    updated_at = NOW()
WHERE license_number IN ('SIM-DEMO-01', 'SIM-DEMO-02', 'SIM-DEMO-03', 'SIM-DEMO-04', 'SIM-DEMO-05');

UPDATE igd_ambulance_logs
SET requester_name = 'Maya Puspitasari',
    pickup_location = 'Jl. Merdeka No. 10',
    destination = 'Instalasi Gawat Darurat',
    purpose = 'Pengantaran pasien untuk pemeriksaan lanjutan',
    updated_at = NOW()
WHERE requester_name = 'Petugas Demo'
   OR pickup_location = 'Lokasi Jemput Demo'
   OR destination = 'IGD Demo'
   OR purpose LIKE '%sintetis%';

UPDATE igd_ambulance_status_history
SET note = 'Permintaan dicatat'
WHERE note = 'Seed demonstrasi';

UPDATE igd_ambulance_requests
SET request_number = 'DRM80-0001',
    requester_name = 'Maya Puspitasari',
    pickup_location = 'Jl. Merdeka No. 10',
    destination = 'Instalasi Gawat Darurat',
    purpose = 'Pengantaran pasien untuk pemeriksaan lanjutan.',
    notes = 'Permintaan ambulans untuk pasien rujukan.',
    updated_at = NOW()
WHERE request_number = 'DRM80-DEMO-0001';

UPDATE igd_room_transfers
SET reason = 'Perpindahan ruang',
    note = 'Penyesuaian lokasi perawatan'
WHERE reason LIKE '%sintetis%'
   OR note LIKE '%simulasi%'
   OR note LIKE '%data demo%'
   OR note LIKE '%Tahap [1-5]%';

UPDATE igd_examinations examination
JOIN igd_visits visit ON visit.id = examination.visit_id
SET examination.chief_complaint = visit.chief_complaint,
    examination.findings = 'Catatan pemeriksaan tercatat.',
    examination.primary_diagnosis = ELT(1 + MOD(visit.id, 5),
        'Gastritis akut', 'Febris', 'Dispepsia', 'ISPA', 'Vertigo'),
    examination.additional_diagnosis = NULL,
    examination.actions = 'Observasi dan pemeriksaan penunjang sesuai indikasi.',
    examination.follow_up = 'Evaluasi lanjutan sesuai rencana pelayanan.'
WHERE examination.chief_complaint LIKE '%sintetis%'
   OR examination.primary_diagnosis LIKE 'Diagnosis simulasi DEMO4-%'
   OR examination.additional_diagnosis LIKE '%sintetis%'
   OR examination.actions LIKE '%simulasi%'
   OR examination.follow_up LIKE '%demo%';

COMMIT;
