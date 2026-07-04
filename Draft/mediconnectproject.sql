ALTER TABLE medi_connect.users MODIFY user_password VARCHAR(255);
ALTER TABLE users MODIFY user_id INT AUTO_INCREMENT PRIMARY KEY;
ALTER TABLE users MODIFY user_id INT AUTO_INCREMENT;
ALTER TABLE health_readings MODIFY reading_id INT AUTO_INCREMENT PRIMARY KEY;
ALTER TABLE health_readings MODIFY reading_id INT AUTO_INCREMENT;
INSERT INTO health_readings (patient_id, reading_type, value1, value2) VALUES
(4, 'blood_pressure', 120, 80),
(4, 'blood_pressure', 118, 78),
(4, 'blood_pressure', 125, 82),
(4, 'blood_pressure', 122, 79),
(4, 'blood_pressure', 130, 85),
(4, 'blood_pressure', 117, 76),
(4, 'blood_pressure', 128, 84),
(4, 'blood_pressure', 119, 77),
(4, 'blood_pressure', 124, 81),
(4, 'blood_pressure', 121, 80),
(4, 'blood_pressure', 126, 83),
(4, 'blood_pressure', 116, 75),
(4, 'blood_pressure', 129, 86),
(4, 'blood_pressure', 123, 81),
(4, 'blood_pressure', 127, 84),
(4, 'blood_pressure', 120, 79),
(4, 'blood_pressure', 118, 77),
(4, 'blood_pressure', 122, 80),
(4, 'blood_pressure', 125, 83),
(4, 'blood_pressure', 119, 78),
(4, 'blood_pressure', 128, 85),
(4, 'blood_pressure', 121, 79),
(4, 'blood_pressure', 124, 82),
(4, 'blood_pressure', 117, 76),
(4, 'blood_pressure', 126, 84),
(4, 'blood_pressure', 120, 80),
(4, 'blood_pressure', 123, 81),
(4, 'blood_pressure', 118, 77),
(4, 'blood_pressure', 127, 85),
(4, 'blood_pressure', 122, 80),
(4, 'blood_pressure', 119, 78),
(4, 'blood_pressure', 125, 83),
(4, 'blood_pressure', 121, 79),
(4, 'blood_pressure', 124, 82),
(4, 'blood_pressure', 116, 75),
(4, 'heart_rate', 75, NULL),
(4, 'heart_rate', 68, NULL),
(4, 'heart_rate', 80, NULL),
(4, 'heart_rate', 71, NULL),
(4, 'heart_rate', 77, NULL),
(4, 'heart_rate', 65, NULL),
(4, 'heart_rate', 82, NULL),
(4, 'heart_rate', 70, NULL),
(4, 'heart_rate', 74, NULL),
(4, 'heart_rate', 69, NULL),
(4, 'heart_rate', 78, NULL),
(4, 'heart_rate', 72, NULL),
(4, 'heart_rate', 66, NULL),
(4, 'heart_rate', 83, NULL),
(4, 'heart_rate', 76, NULL),
(4, 'heart_rate', 71, NULL),
(4, 'heart_rate', 79, NULL),
(4, 'heart_rate', 68, NULL),
(4, 'heart_rate', 73, NULL),
(4, 'heart_rate', 77, NULL),
(4, 'heart_rate', 70, NULL),
(4, 'heart_rate', 81, NULL),
(4, 'heart_rate', 74, NULL),
(4, 'heart_rate', 67, NULL),
(4, 'heart_rate', 75, NULL),
(4, 'heart_rate', 72, NULL),
(4, 'heart_rate', 78, NULL),
(4, 'heart_rate', 69, NULL),
(4, 'heart_rate', 76, NULL),
(4, 'heart_rate', 80, NULL),
(4, 'heart_rate', 73, NULL),
(4, 'heart_rate', 71, NULL),
(4, 'heart_rate', 77, NULL),
(4, 'heart_rate', 68, NULL),
(4, 'heart_rate', 74, NULL),
(4, 'glucose', 110, NULL),
(4, 'glucose', 95, NULL),
(4, 'glucose', 102, NULL),
(4, 'glucose', 98, NULL),
(4, 'glucose', 115, NULL),
(4, 'glucose', 88, NULL),
(4, 'glucose', 105, NULL),
(4, 'glucose', 92, NULL),
(4, 'glucose', 100, NULL),
(4, 'glucose', 97, NULL),
(4, 'glucose', 108, NULL),
(4, 'glucose', 93, NULL),
(4, 'glucose', 112, NULL),
(4, 'glucose', 99, NULL),
(4, 'glucose', 106, NULL),
(4, 'glucose', 91, NULL),
(4, 'glucose', 103, NULL),
(4, 'glucose', 96, NULL),
(4, 'glucose', 109, NULL),
(4, 'glucose', 94, NULL),
(4, 'glucose', 107, NULL),
(4, 'glucose', 101, NULL),
(4, 'glucose', 113, NULL),
(4, 'glucose', 89, NULL),
(4, 'glucose', 104, NULL),
(4, 'glucose', 97, NULL),
(4, 'glucose', 111, NULL),
(4, 'glucose', 95, NULL),
(4, 'glucose', 108, NULL),
(4, 'glucose', 100, NULL),
(4, 'glucose', 96, NULL),
(4, 'glucose', 103, NULL),
(4, 'glucose', 98, NULL),
(4, 'glucose', 106, NULL),
(4, 'glucose', 92, NULL);

INSERT INTO health_readings (patient_id, reading_type, value1, value2) VALUES
(4, 'blood_pressure', 132, 87),
(4, 'blood_pressure', 115, 74),
(4, 'blood_pressure', 127, 83),
(4, 'blood_pressure', 120, 78),
(4, 'blood_pressure', 123, 80);

ALTER TABLE lab_results ADD COLUMN image_path VARCHAR(255) NULL;
ALTER TABLE imaging_results ADD COLUMN image_path VARCHAR(255) NULL;
INSERT INTO medications (patient_id, drug_name, dosage, schedule, start_date, end_date) 
VALUES (4, 'Omega 3', '1000mg', 'Once daily after meal', '2025-01-01', NULL);

INSERT INTO medications (patient_id, drug_name, dosage, schedule, start_date, end_date) 
VALUES (4, 'Omega 3', '1000mg', 'Once daily after meal', '2025-01-01', NULL);
ALTER TABLE medications MODIFY medication_id INT AUTO_INCREMENT;

SELECT * FROM users WHERE role = 'super_admin';
SELECT email, role, user_password FROM users WHERE email = 'fatima.moussawe@gmail.com';

SELECT email, role FROM users WHERE email = 'fatima.moussawe@gmail.com';
ALTER TABLE users MODIFY role ENUM('patient', 'doctor', 'super_admin', 'facility_admin') NOT NULL;
UPDATE users SET role = 'super_admin' WHERE email = 'fatima.moussawe@gmail.com';


-- ============================================================
-- Appointments System - Add to medi_connect database
-- ============================================================

CREATE TABLE IF NOT EXISTS `appointments` (
  `appointment_id` INT NOT NULL AUTO_INCREMENT,
  `patient_id`     INT NOT NULL,
  `doctor_id`      INT NOT NULL,
  `facility_id`    INT NOT NULL,
  `requested_date` DATE NOT NULL,
  `requested_time` TIME NOT NULL,
  `reason`         TEXT COLLATE utf8mb4_unicode_ci,
  `status`         ENUM('pending','accepted','rejected','rescheduled') 
                   COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  -- Doctor fills these when rescheduling
  `alt_date`       DATE DEFAULT NULL,
  `alt_time`       TIME DEFAULT NULL,
  `doctor_note`    TEXT COLLATE utf8mb4_unicode_ci,
  `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`appointment_id`),
  KEY `patient_id` (`patient_id`),
  KEY `doctor_id`  (`doctor_id`),
  KEY `facility_id`(`facility_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE medications 
ADD COLUMN start_time TIME,
ADD COLUMN end_time TIME,
ADD COLUMN taken_today TINYINT DEFAULT 0;


ALTER TABLE medications 
ADD reminder_time TIME,
ADD last_taken DATETIME;

ALTER TABLE medications 
ADD COLUMN daily_doses INT DEFAULT 1,
ADD COLUMN taken_today TINYINT DEFAULT 0,
ADD COLUMN reminder_time TIME,
ADD COLUMN last_taken DATETIME;

ALTER TABLE medications 
ADD COLUMN daily_doses INT DEFAULT 1,
ADD COLUMN taken_today TINYINT DEFAULT 0,
ADD COLUMN last_taken DATETIME DEFAULT NULL;

ALTER TABLE medications ADD COLUMN daily_doses INT DEFAULT 1;
ALTER TABLE medications ADD COLUMN last_taken DATETIME DEFAULT NULL;
ALTER TABLE medications ADD COLUMN daily_doses INT DEFAULT 1;


DESCRIBE medications;

CREATE TABLE medication_reminders (
    reminder_id INT AUTO_INCREMENT PRIMARY KEY,
    medication_id INT NOT NULL,
    reminder_time TIME NOT NULL,
    FOREIGN KEY (medication_id) REFERENCES medications(medication_id) ON DELETE CASCADE
);

ALTER TABLE medication_reminders 
ADD COLUMN taken_at DATETIME DEFAULT NULL,
ADD COLUMN reminder_date DATE NOT NULL DEFAULT (CURDATE());

ALTER TABLE medications 
MODIFY COLUMN reminder_time VARCHAR(100);