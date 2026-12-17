ALTER TABLE igd_ambulance_logs
    MODIFY status ENUM(
        'permintaan', 'dikonfirmasi', 'berangkat', 'tiba_di_lokasi', 'selesai', 'dibatalkan'
    ) NOT NULL DEFAULT 'permintaan',
    ADD COLUMN arrived_at DATETIME NULL AFTER departed_at,
    ADD KEY idx_igd_ambulance_unit_status (unit_id, status),
    ADD KEY idx_igd_ambulance_driver_status (driver_id, status);
