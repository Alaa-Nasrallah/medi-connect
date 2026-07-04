-- =============================================================================
-- Medi-Connect — ALL demo data for phpMyAdmin (ONE file)
-- Database: medi_connect
--
-- HOW TO RUN:
--   1. http://localhost/phpmyadmin
--   2. Click database: medi_connect
--   3. Tab: SQL
--   4. Paste this whole file → Go
--
-- Safe to run more than once.
--
-- What this adds:
--   • 14 new doctors (IDs 15–28) + fixes Zeinab, Ali, Zahraa profiles
--   • 2 demo patients (Lina, Youssef) — NO ML fields pre-filled
--   • Availability for all bookable doctors
--   • Permissions, appointments, visits (Hassan + Zahraa fully linked)
--   • Extra readings / meds / records for demo patients
--
-- ML fields (gender, age, height, weight, cholesterol_level, smoke, alco, active)
-- are ONLY for patients when they do cardio check — cleared for doctors/admins.
-- Password for NEW accounts: 123456
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------------
-- ML columns: allow NULL (patients fill only when they run cardio check)
-- ---------------------------------------------------------------------------
ALTER TABLE `users`
  MODIFY `gender` TINYINT UNSIGNED NULL COMMENT '1=male 2=female',
  MODIFY `age_years` SMALLINT UNSIGNED NULL,
  MODIFY `height_cm` SMALLINT UNSIGNED NULL,
  MODIFY `weight_kg` SMALLINT UNSIGNED NULL,
  MODIFY `cholesterol_level` TINYINT UNSIGNED NULL COMMENT '1=normal 2=above 3=well above',
  MODIFY `smoke` TINYINT UNSIGNED NULL,
  MODIFY `alco` TINYINT UNSIGNED NULL,
  MODIFY `active` TINYINT UNSIGNED NULL;

-- Clear ML fields for everyone who is NOT a patient
UPDATE `users` SET
  `gender` = NULL,
  `age_years` = NULL,
  `height_cm` = NULL,
  `weight_kg` = NULL,
  `cholesterol_level` = NULL,
  `smoke` = NULL,
  `alco` = NULL,
  `active` = NULL
WHERE `role` != 'patient';

-- Demo patients Lina/Youssef: empty ML fields (they fill when they check)
UPDATE `users` SET
  `gender` = NULL,
  `age_years` = NULL,
  `height_cm` = NULL,
  `weight_kg` = NULL,
  `cholesterol_level` = NULL,
  `smoke` = NULL,
  `alco` = NULL,
  `active` = NULL
WHERE `user_id` IN (29, 30);

-- ---------------------------------------------------------------------------
-- Existing doctors: specialty + description (NO ML fields)
-- ---------------------------------------------------------------------------
UPDATE `users` SET
  `specialization` = 'Pediatrics',
  `description` = 'Pediatrician with 8 years of experience in child health and preventive care.',
  `gender` = NULL, `age_years` = NULL, `height_cm` = NULL, `weight_kg` = NULL,
  `cholesterol_level` = NULL, `smoke` = NULL, `alco` = NULL, `active` = NULL
WHERE `user_id` = 7 AND `role` = 'doctor';

UPDATE `users` SET
  `specialization` = 'Cardiology',
  `description` = 'Cardiologist focused on hypertension and preventive heart care.',
  `gender` = NULL, `age_years` = NULL, `height_cm` = NULL, `weight_kg` = NULL,
  `cholesterol_level` = NULL, `smoke` = NULL, `alco` = NULL, `active` = NULL
WHERE `user_id` = 8 AND `role` = 'doctor';

UPDATE `users` SET
  `specialization` = 'General Practice',
  `description` = 'Family physician with 10 years of experience in primary care and chronic disease follow-up.',
  `gender` = NULL, `age_years` = NULL, `height_cm` = NULL, `weight_kg` = NULL,
  `cholesterol_level` = NULL, `smoke` = NULL, `alco` = NULL, `active` = NULL
WHERE `user_id` = 12 AND `role` = 'doctor';

-- Fix old broken doctor_id = 2 references
UPDATE `doctor_patients` SET `doctor_id` = 8 WHERE `doctor_id` = 2;
UPDATE `doctor_visits` SET `doctor_id` = 8 WHERE `doctor_id` = 2;
UPDATE `medication_usage` SET `prescribed_by` = 8 WHERE `prescribed_by` = 2;

-- ---------------------------------------------------------------------------
-- New doctors (15–28) + patients (29–30) — doctors have NO ML values
-- Password hash = 123456
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO `users`
(`user_id`, `f_name`, `l_name`, `email`, `user_password`, `role`, `specialization`, `description`, `is_verified`, `created_at`,
 `gender`, `age_years`, `height_cm`, `weight_kg`, `cholesterol_level`, `smoke`, `alco`, `active`)
VALUES
(15, 'Karim', 'Haddad', 'karim.haddad@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Cardiology', 'Interventional cardiologist specializing in chest pain and heart rhythm disorders.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(16, 'Maya', 'Khoury', 'maya.khoury@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Dermatology', 'Dermatologist treating acne, eczema, and skin allergies for adults and teens.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(17, 'Rami', 'Fares', 'rami.fares@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Endocrinology', 'Endocrinologist specializing in diabetes, thyroid disorders, and metabolic health.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(18, 'Nadine', 'Abou', 'nadine.abou@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Gastroenterology', 'Gastroenterologist focused on digestive disorders, reflux, and liver follow-up.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(19, 'Samir', 'Youssef', 'samir.youssef@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Neurology', 'Neurologist managing headaches, migraines, and nerve-related conditions.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(20, 'Layla', 'Mansour', 'layla.mansour@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Obstetrics & Gynecology', 'OB/GYN providing prenatal care, women''s health, and routine gynecology.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(21, 'Omar', 'Sleiman', 'omar.sleiman@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Oncology', 'Medical oncologist supporting cancer screening, treatment plans, and follow-up.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(22, 'Hiba', 'Rahal', 'hiba.rahal@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Ophthalmology', 'Eye specialist for vision checks, dry eye, and common ocular conditions.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(23, 'Fadi', 'Nassar', 'fadi.nassar@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Orthopedics', 'Orthopedic surgeon for joint pain, sports injuries, and back problems.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(24, 'Sara', 'Diab', 'sara.diab@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Pediatrics', 'Child health specialist for growth monitoring, vaccines, and common infections.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(25, 'Tarek', 'Jaber', 'tarek.jaber@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Psychiatry', 'Psychiatrist supporting anxiety, depression, and sleep-related concerns.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(26, 'Nour', 'Ayoub', 'nour.ayoub@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Pulmonology', 'Pulmonologist treating asthma, chronic cough, and respiratory infections.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(27, 'Walid', 'Hamdan', 'walid.hamdan@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Radiology', 'Radiologist interpreting X-ray, CT, and MRI imaging reports.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(28, 'Rania', 'Kassem', 'rania.kassem@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'doctor', 'Urology', 'Urologist managing kidney stones, urinary infections, and prostate care.', 1, '2026-06-15 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(29, 'Lina', 'Farhat', 'lina.farhat@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'patient', NULL, NULL, 1, '2026-06-16 09:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(30, 'Youssef', 'Hamieh', 'youssef.hamieh@gmail.com', '$2y$12$XM24mladXwCuARXL3IbSxeunTt4xYKBY500WYcTpiZrpXSsI0id0O', 'patient', NULL, NULL, 1, '2026-06-16 09:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- Force-clear ML on all doctors (in case INSERT IGNORE skipped update)
UPDATE `users` SET
  `gender` = NULL, `age_years` = NULL, `height_cm` = NULL, `weight_kg` = NULL,
  `cholesterol_level` = NULL, `smoke` = NULL, `alco` = NULL, `active` = NULL
WHERE `role` = 'doctor';

-- ---------------------------------------------------------------------------
-- Availability (all bookable doctors)
-- ---------------------------------------------------------------------------
DELETE FROM `doctor_availability` WHERE `doctor_id` IN (7, 8, 12, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25, 26, 27, 28);

INSERT INTO `doctor_availability` (`doctor_id`, `day_of_week`, `start_time`, `end_time`) VALUES
(7, 'Monday', '09:00:00', '13:00:00'),
(7, 'Wednesday', '14:00:00', '18:00:00'),
(8, 'Monday', '09:00:00', '12:00:00'),
(8, 'Thursday', '10:00:00', '16:00:00'),
(12, 'Monday', '12:00:00', '16:00:00'),
(12, 'Tuesday', '09:00:00', '13:00:00'),
(12, 'Friday', '10:00:00', '14:00:00'),
(15, 'Tuesday', '09:00:00', '13:00:00'),
(15, 'Friday', '14:00:00', '18:00:00'),
(16, 'Monday', '10:00:00', '14:00:00'),
(16, 'Thursday', '10:00:00', '14:00:00'),
(17, 'Wednesday', '09:00:00', '15:00:00'),
(17, 'Saturday', '09:00:00', '12:00:00'),
(18, 'Tuesday', '11:00:00', '17:00:00'),
(18, 'Friday', '09:00:00', '13:00:00'),
(19, 'Monday', '14:00:00', '18:00:00'),
(19, 'Wednesday', '09:00:00', '12:00:00'),
(20, 'Tuesday', '09:00:00', '14:00:00'),
(20, 'Thursday', '14:00:00', '18:00:00'),
(21, 'Wednesday', '10:00:00', '16:00:00'),
(22, 'Monday', '09:00:00', '13:00:00'),
(22, 'Friday', '09:00:00', '12:00:00'),
(23, 'Tuesday', '08:00:00', '14:00:00'),
(23, 'Thursday', '08:00:00', '12:00:00'),
(24, 'Monday', '09:00:00', '15:00:00'),
(24, 'Wednesday', '09:00:00', '15:00:00'),
(25, 'Thursday', '13:00:00', '18:00:00'),
(25, 'Saturday', '10:00:00', '13:00:00'),
(26, 'Tuesday', '10:00:00', '16:00:00'),
(26, 'Friday', '10:00:00', '14:00:00'),
(27, 'Monday', '08:00:00', '12:00:00'),
(27, 'Wednesday', '08:00:00', '12:00:00'),
(28, 'Thursday', '09:00:00', '15:00:00'),
(28, 'Saturday', '09:00:00', '12:00:00');

-- ---------------------------------------------------------------------------
-- Permissions (Hassan can book many doctors including Zahraa)
-- ---------------------------------------------------------------------------
UPDATE `access_permissions` SET `permission_type` = 'write' WHERE `patient_id` = 4 AND `viewer_user_id` IN (8, 12);

INSERT IGNORE INTO `access_permissions`
(`permission_id`, `patient_id`, `viewer_user_id`, `viewer_facility_id`, `permission_type`) VALUES
(11, 4, 12, NULL, 'write'),
(12, 4, 7, NULL, 'write'),
(13, 4, 15, NULL, 'write'),
(14, 4, 16, NULL, 'read'),
(15, 4, 17, NULL, 'write'),
(16, 4, 18, NULL, 'read'),
(17, 4, 19, NULL, 'read'),
(18, 4, 23, NULL, 'write'),
(19, 4, 25, NULL, 'read'),
(20, 4, 26, NULL, 'read'),
(21, 6, 7, NULL, 'write'),
(22, 6, 12, NULL, 'write'),
(23, 6, 15, NULL, 'write'),
(24, 6, 17, NULL, 'write'),
(25, 6, 24, NULL, 'read'),
(26, 29, 8, NULL, 'write'),
(27, 29, 12, NULL, 'write'),
(28, 29, 16, NULL, 'read'),
(29, 30, 8, NULL, 'write'),
(30, 30, 15, NULL, 'write'),
(31, 30, 23, NULL, 'read');

INSERT IGNORE INTO `doctor_patients` (`id`, `doctor_id`, `patient_id`) VALUES
(1, 8, 4),
(2, 8, 6),
(5, 7, 4),
(6, 7, 6),
(7, 12, 4),
(8, 12, 6),
(9, 15, 4),
(10, 15, 6),
(11, 15, 30),
(12, 17, 4),
(13, 17, 6),
(14, 8, 29),
(15, 8, 30),
(16, 23, 4),
(17, 23, 30),
(18, 16, 29),
(19, 24, 6);

-- ---------------------------------------------------------------------------
-- Appointments
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO `appointments`
(`appointment_id`, `patient_id`, `doctor_id`, `facility_id`, `requested_date`, `requested_time`, `reason`, `status`, `alt_date`, `alt_time`, `doctor_note`, `created_at`) VALUES
(3, 4, 12, 5, '2026-06-14', '18:00:00', 'chek up', 'pending', NULL, NULL, NULL, '2026-06-14 00:49:59'),
(4, 4, 15, 2, '2026-07-08', '10:00:00', 'Chest pain follow-up', 'accepted', NULL, NULL, 'Please arrive 10 minutes early', '2026-07-01 09:00:00'),
(5, 4, 17, 1, '2026-07-10', '11:30:00', 'Diabetes review', 'pending', NULL, NULL, NULL, '2026-07-02 10:15:00'),
(6, 4, 23, 4, '2026-07-12', '09:00:00', 'Knee pain', 'rescheduled', '2026-07-14', '10:00:00', 'Clinic full on Tuesday', '2026-07-02 11:00:00'),
(7, 6, 8, 2, '2026-07-09', '11:00:00', 'Blood pressure check', 'accepted', NULL, NULL, NULL, '2026-07-01 14:00:00'),
(8, 6, 17, 5, '2026-07-15', '15:00:00', 'Thyroid follow-up', 'pending', NULL, NULL, NULL, '2026-07-03 08:30:00'),
(9, 29, 12, 5, '2026-07-11', '13:00:00', 'General checkup', 'accepted', NULL, NULL, NULL, '2026-07-02 16:00:00'),
(10, 30, 15, 1, '2026-07-16', '09:30:00', 'Heart screening', 'pending', NULL, NULL, NULL, '2026-07-03 12:00:00'),
(11, 4, 7, 4, '2026-06-20', '10:00:00', 'Child vaccination advice', 'rejected', NULL, NULL, 'Please book with pediatrics clinic', '2026-06-18 09:00:00'),
(12, 4, 25, 4, '2026-07-18', '16:00:00', 'Sleep and stress', 'pending', NULL, NULL, NULL, '2026-07-03 18:00:00'),
(13, 4, 12, 5, '2026-07-05', '12:30:00', 'Follow-up after labs', 'accepted', NULL, NULL, 'See you at Dar Al-Hawraa Clinic', '2026-07-01 10:00:00'),
(14, 4, 12, 2, '2026-07-20', '11:00:00', 'Blood pressure review', 'rescheduled', '2026-07-22', '11:30:00', 'Clinic busy Monday — propose Wednesday', '2026-07-03 09:00:00');

-- ---------------------------------------------------------------------------
-- Visits
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO `doctor_visits`
(`visit_id`, `patient_id`, `doctor_id`, `facility_id`, `visit_date`, `reason`, `diagnosis`, `notes`) VALUES
(7, 4, 15, 2, '2026-06-20', 'Chest discomfort', 'Stable angina risk factors', 'ECG normal; lifestyle advice given'),
(8, 4, 17, 1, '2026-06-22', 'High blood sugar review', 'Prediabetes', 'Continue Metformin; diet plan reviewed'),
(9, 4, 12, 5, '2026-06-25', 'Routine checkup', 'Generally well', 'Repeat labs in 3 months'),
(10, 6, 15, 2, '2026-06-18', 'Palpitations', 'Anxiety-related tachycardia', 'Reassurance; reduce caffeine'),
(11, 6, 17, 6, '2026-06-28', 'Diabetes follow-up', 'Improved control', 'Continue current regimen'),
(12, 29, 8, 2, '2026-06-30', 'First cardiology visit', 'Normal exam', 'Baseline ECG and lipid panel'),
(13, 30, 8, 1, '2026-07-01', 'Sports clearance', 'Fit for activity', 'No cardiac contraindications'),
(14, 30, 23, 4, '2026-07-02', 'Shoulder pain', 'Mild rotator cuff strain', 'Physio and rest for 2 weeks'),
(15, 4, 23, 4, '2026-06-15', 'Knee pain after exercise', 'Patellofemoral syndrome', 'Strengthening exercises prescribed'),
(16, 4, 12, 2, '2026-05-10', 'Fatigue and headache', 'Lifestyle-related fatigue', 'Sleep hygiene advice; check BP at home'),
(17, 4, 12, 5, '2026-07-05', 'Follow-up after labs', 'Prediabetes — stable', 'Continue Metformin; reduce sweets; walk 30 min daily');

UPDATE `doctor_visits` SET `visit_id` = 17
WHERE `visit_id` = 0 AND `patient_id` = 4 AND `doctor_id` = 12 AND `visit_date` = '2026-07-05';

-- ---------------------------------------------------------------------------
-- Extra patient data (readings / meds / records) — not ML profile fields
-- ---------------------------------------------------------------------------
INSERT IGNORE INTO `health_readings` (`reading_id`, `patient_id`, `reading_type`, `value1`, `value2`) VALUES
(200, 29, 'blood_pressure', 118, 76),
(201, 29, 'glucose', 98, NULL),
(202, 29, 'heart_rate', 70, NULL),
(203, 30, 'blood_pressure', 128, 82),
(204, 30, 'glucose', 105, NULL),
(205, 30, 'heart_rate', 72, NULL),
(206, 4, 'blood_pressure', 132, 84),
(207, 4, 'glucose', 112, NULL),
(208, 6, 'blood_pressure', 125, 80),
(209, 6, 'heart_rate', 74, NULL);

INSERT IGNORE INTO `medications`
(`medication_id`, `patient_id`, `drug_name`, `dosage`, `schedule`, `start_date`, `end_date`, `taken_today`, `daily_doses`) VALUES
(50, 29, 'Vitamin D', '1000 IU', 'Once daily', '2026-06-01', '2026-12-01', 0, 1),
(51, 30, 'Ibuprofen', '400 mg', 'As needed', '2026-07-02', '2026-07-16', 0, 1),
(52, 30, 'Omega-3', '1000 mg', 'Once daily', '2026-06-15', '2026-12-15', 0, 1);

INSERT IGNORE INTO `medical_records` (`record_id`, `patient_id`, `facility_id`, `record_type`) VALUES
(30, 29, 2, 'LAB'),
(31, 30, 1, 'LAB'),
(32, 30, 4, 'Text');

INSERT IGNORE INTO `lab_results` (`result_id`, `record_id`, `test_name`, `test_result`, `normal_range`, `text_date`, `image_path`) VALUES
(30, 30, 'Complete Blood Count', 'Normal', '4.5-11 x10^3/uL', '2026-06-20', NULL),
(32, 31, 'Blood Sugar', '105 mg/dL', '70-120 mg/dL', '2026-06-28', NULL),
(33, 31, 'Lipid Panel', 'Normal', 'LDL <100 mg/dL', '2026-06-28', NULL);

SET FOREIGN_KEY_CHECKS = 1;
