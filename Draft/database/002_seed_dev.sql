-- Medi-Connect development seed data (migration 002)
-- Password for all accounts: 123456 (bcrypt)

INSERT INTO users (f_name, l_name, email, user_password, role, is_verified, specialization, description) VALUES
('Hassan', 'Barakat', 'hassan.barakat@gmail.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'patient', 1, NULL, NULL),
('Ali', 'Mortada', 'ali.mortada@gmail.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'doctor', 1,
 'General Medicine', 'Experienced general practitioner focused on preventive care.'),
('Bahman', 'Admin', 'Bahman@gmail.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'facility_admin', 1, NULL, NULL),
('Medi', 'Connect', 'mediconnect2026@gmail.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin', 1, NULL, NULL)
ON DUPLICATE KEY UPDATE f_name = VALUES(f_name);

INSERT INTO facilities (facility_name, facility_type, address, phone) VALUES
('Bahman Hospital', 'Hospital', 'Haret Hreik', '01-544000')
ON DUPLICATE KEY UPDATE facility_name = VALUES(facility_name);

INSERT INTO facility_admins (user_id, facility_id)
SELECT u.user_id, f.facility_id
FROM users u
JOIN facilities f ON f.facility_name = 'Bahman Hospital'
WHERE u.email = 'Bahman@gmail.com'
  AND NOT EXISTS (
    SELECT 1 FROM facility_admins fa
    WHERE fa.user_id = u.user_id AND fa.facility_id = f.facility_id
  );

INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time)
SELECT u.user_id, 'Monday', '09:00:00', '12:00:00'
FROM users u
WHERE u.email = 'ali.mortada@gmail.com'
  AND NOT EXISTS (
    SELECT 1 FROM doctor_availability da
    WHERE da.doctor_id = u.user_id AND da.day_of_week = 'Monday'
  );

INSERT INTO access_permissions (patient_id, viewer_user_id, permission_type)
SELECT p.user_id, d.user_id, 'write'
FROM users p
JOIN users d ON d.email = 'ali.mortada@gmail.com'
WHERE p.email = 'hassan.barakat@gmail.com'
  AND NOT EXISTS (
    SELECT 1 FROM access_permissions ap
    WHERE ap.patient_id = p.user_id AND ap.viewer_user_id = d.user_id
  );
