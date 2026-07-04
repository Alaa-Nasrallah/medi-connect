-- Upgrade existing Medi-Connect databases to the consolidated schema.
-- Safe to run on fresh installs (no-op when columns/tables already exist).

CREATE TABLE IF NOT EXISTS doctor_availability (
    availability_id  INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id        INT NOT NULL,
    day_of_week      ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
    start_time       TIME NOT NULL,
    end_time         TIME NOT NULL,
    FOREIGN KEY (doctor_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_availability_doctor (doctor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointments (
    appointment_id   INT AUTO_INCREMENT PRIMARY KEY,
    patient_id       INT NOT NULL,
    doctor_id        INT NOT NULL,
    facility_id      INT NOT NULL,
    requested_date   DATE NOT NULL,
    requested_time   TIME NOT NULL,
    reason           TEXT NULL,
    status           ENUM('pending','accepted','rejected','rescheduled') NOT NULL DEFAULT 'pending',
    alt_date         DATE NULL,
    alt_time         TIME NULL,
    doctor_note      TEXT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (facility_id) REFERENCES facilities(facility_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
