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
