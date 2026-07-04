CREATE TABLE users (
    user_id INT PRIMARY KEY ,
    f_name VARCHAR(150) NOT NULL,
	l_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    user_password VARCHAR(255) NOT NULL,
    role ENUM('patient', 'doctor', 'nurse', 'admin', 'viewer') NOT NULL
);

CREATE TABLE facilities (
    facility_id INT PRIMARY KEY AUTO_INCREMENT,
    facility_name VARCHAR(200) NOT NULL,
    facility_type ENUM('Hospital', 'Clinic', 'Lab', 'Pharmacy') NOT NULL, 
    address VARCHAR(255),
    phone VARCHAR(50)
);
CREATE TABLE health_readings (
    reading_id INT PRIMARY KEY ,
    patient_id INT NOT NULL,
    reading_type ENUM('blood_pressure', 'heart_rate', 'glucose'), 
    value1 FLOAT,
    value2 FLOAT,
     foreign key(patient_id) references users(user_id)
);
CREATE TABLE medical_records (
    record_id INT PRIMARY KEY ,
    patient_id INT NOT NULL,
    facility_id INT, 
    record_type ENUM('LAB', 'Image', 'Text') NOT NULL,
     foreign key(patient_id) references users(user_id),
     foreign key(facility_id) references facilities(facility_id)
);
CREATE TABLE lab_results (
	result_id INT PRIMARY KEY ,
    record_id  int  ,
    test_name VARCHAR(150) NOT NULL, 
    test_result VARCHAR(150) NOT NULL, 
    normal_range VARCHAR(200),
    text_date DATE,
   foreign key(record_id) references medical_records(record_id)
);
CREATE TABLE imaging_results (
  imaging_id INT  PRIMARY KEY,
  record_id INT,
  imaging_type VARCHAR(100),
  report_text TEXT,
  imaging_date DATE,
  foreign key(record_id) references medical_records(record_id)
);
CREATE TABLE medications (
  medication_id INT PRIMARY KEY,
 patient_id INT,
  drug_name VARCHAR(150),
  dosage VARCHAR(100),
  schedule VARCHAR(100),
  start_date DATE,
  end_date DATE,
  foreign key(patient_id) references users(user_id)
);
CREATE TABLE facility_users (
  id INT  PRIMARY KEY,
  user_id INT,
    foreign key(user_id) references users(user_id),
  facility_id INT,
  foreign key(facility_id) references facilities(facility_id)
);
CREATE TABLE access_permissions (
  permission_id INT  PRIMARY KEY,
  patient_id INT,
  viewer_user_id INT,
  viewer_facility_id INT,
  permission_type ENUM('read','write') DEFAULT 'read',
  foreign key(patient_id) references users(user_id),
  foreign key(viewer_user_id) references users(user_id),
  foreign key(viewer_facility_id) references facilities(facility_id)
);

CREATE TABLE doctor_visits (
    visit_id INT PRIMARY KEY ,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    facility_id INT NOT NULL,
    visit_date DATE NOT NULL,
    reason TEXT,
    diagnosis TEXT,
    notes TEXT,
    FOREIGN KEY (patient_id) REFERENCES users(user_id),
    FOREIGN KEY (doctor_id) REFERENCES users(user_id),
    FOREIGN KEY (facility_id) REFERENCES facilities(facility_id)
);

CREATE TABLE medication_usage (
    usage_id INT PRIMARY KEY ,
    patient_id INT NOT NULL,
    medication_id INT NOT NULL,
    prescribed_by INT,  
    facility_id INT,    
    dosage VARCHAR(100),  
    start_date DATE,      
    end_date DATE,         
    instructions TEXT,    
    FOREIGN KEY (patient_id) REFERENCES users(user_id),
    FOREIGN KEY (medication_id) REFERENCES medications(medication_id),
    FOREIGN KEY (prescribed_by) REFERENCES users(user_id),
    FOREIGN KEY (facility_id) REFERENCES facilities(facility_id)
);

INSERT INTO users (user_id, f_name, l_name, email, user_password, role) VALUES
(1, 'Fatima', 'Assaf', 'fatima.moussawe@example.com', '123456', 'admin'),
(2, 'Zahraa', 'Nasrallah', 'zahraa.nasrallah@example.com', '123456', 'doctor'),
(3, 'Abbas', 'Ahmad', 'abbas.ahmad@example.com', '123456', 'nurse'),
(4, 'Hassan', 'Barakat', 'hassan.barakat@example.com', '123456', 'patient'),
(5, 'Ali', 'Abou Taam', 'ali.aboutaam@example.com', '123456', 'viewer'),
(6, 'Hussein', 'Amhaz', 'hussein.amhaz@example.com', '123456', 'patient'),
(7, 'Zeinab', 'Saleme', 'zeinab.saleme@example.com', '123456', 'doctor');
INSERT INTO users (user_id, f_name, l_name, email, user_password, role)
VALUES
(8, 'Ali', 'Mortada', 'ali.mortada@example.com', '123456', 'doctor');

INSERT INTO facilities (facility_name, facility_type, address, phone) VALUES
('Ragheb Hareb Hospital', 'Hospital', 'Nabatieh', '07-766799'),
('Bahman Hospital', 'Hospital', 'Haret Hreik', '01-544000'),
('Al Hekmah Hospital', 'Hospital', 'Baalbeck', '08-379137'),
('Taakhi Clinic', 'Clinic', 'Bir Abed', '01-550122'),
('Dar Al-Hawraa Clinic', 'Clinic', 'Bir Abed', '01-544889'),
('Khalifeh Lab', 'Lab', 'Ouzai', '81-811618'),
('Bonne Sante Pharmacy', 'Pharmacy', 'Ouzai', '76-913271');

INSERT INTO health_readings (reading_id, patient_id, reading_type, value1, value2) VALUES
(1, 4, 'blood_pressure', 130, 85),
(2, 4, 'heart_rate', 72, NULL),
(3, 4, 'glucose', 108, NULL),
(4, 6, 'blood_pressure', 140, 90),
(5, 6, 'heart_rate', 68, NULL),
(6, 6, 'glucose', 102, NULL),
(7, 4, 'blood_pressure', 125, 83);


INSERT INTO medical_records (record_id, patient_id, facility_id, record_type) VALUES
(1, 4, 1, 'LAB'),      
(2, 4, 1, 'Image'),    
(3, 4, 4, 'Text'),     
(4, 4, 6, 'LAB'),      
(5, 6, 2, 'LAB'),     
(6, 6, 5, 'Text'),     
(7, 6, 7, 'Text');     

INSERT INTO lab_results (result_id, record_id, test_name, test_result, normal_range, text_date) VALUES
-- Hassan @ Ragheb Hareb Hospital (Nabatieh)
(1, 1, 'Complete Blood Count', 'Normal', '4.5-11 x10^3/uL', '2025-01-15'),
(2, 1, 'Complete Blood Count', 'Slightly Low', '4.5-11 x10^3/uL', '2025-04-15'), -- 3 months later
(3, 1, 'Blood Sugar', '110 mg/dL', '70-120 mg/dL', '2025-01-15'),
(4, 1, 'Blood Sugar', '115 mg/dL', '70-120 mg/dL', '2025-04-15'),
(5, 1, 'Cholesterol', '190 mg/dL', '<200 mg/dL', '2025-01-20'),
(6, 1, 'Cholesterol', '195 mg/dL', '<200 mg/dL', '2025-07-20'), -- 6 months later
-- Hassan @ Khalifeh Lab (Ouzai, Beirut)
(7, 4, 'Liver Function Test', 'Slightly High', 'AST: 10-40 U/L; ALT: 7-56 U/L', '2025-07-10'),
(8, 4, 'Liver Function Test', 'Normal', 'AST: 10-40 U/L; ALT: 7-56 U/L', '2025-11-10'), -- 4 months later
(9, 4, 'Blood Sugar', '118 mg/dL', '70-120 mg/dL', '2025-07-10'),
(10, 4, 'Blood Sugar', '112 mg/dL', '70-120 mg/dL', '2025-11-10'),
-- Hussein @ Bahman Hospital (Haret Hreik, Beirut)
(11, 5, 'Blood Sugar', '130 mg/dL', '70-120 mg/dL', '2025-02-18'),
(12, 5, 'Blood Sugar', '125 mg/dL', '70-120 mg/dL', '2025-08-18'), -- 6 months later
(13, 5, 'Complete Blood Count', 'Normal', '4.5-11 x10^3/uL', '2025-02-18'),
(14, 5, 'Complete Blood Count', 'Slightly High', '4.5-11 x10^3/uL', '2025-08-18'),
(15, 5, 'Cholesterol', '210 mg/dL', '<200 mg/dL', '2025-05-20'),
(16, 5, 'Cholesterol', '205 mg/dL', '<200 mg/dL', '2025-11-20'), -- 6 months later
(17, 5, 'Kidney Function', 'Normal', 'Creatinine: 0.6-1.3 mg/dL', '2025-05-20'),
(18, 5, 'Kidney Function', 'Slightly High', 'Creatinine: 0.6-1.3 mg/dL', '2025-11-20');



INSERT INTO medications (medication_id, patient_id, drug_name, dosage, schedule, start_date, end_date) VALUES
-- Hassan (Blood Sugar elevated & Cholesterol elevated)
(1, 4, 'Metformin', '500 mg', 'Twice daily', '2025-01-16', '2025-06-30'),   -- بعد أول فحص Blood Sugar
(2, 4, 'Atorvastatin', '20 mg', 'Once daily', '2025-04-21', '2025-10-21'),   -- بعد أول فحص Cholesterol
(3, 4, 'Vitamin D Supplement', '1000 IU', 'Once daily', '2025-07-16', '2025-10-16'), -- بعد فحص Vitamin D Low
-- Hussein (Blood Sugar & Cholesterol elevated)
(4, 6, 'Metformin', '850 mg', 'Twice daily', '2025-02-19', '2025-08-19'),   -- بعد فحص Blood Sugar
(5, 6, 'Atorvastatin', '20 mg', 'Once daily', '2025-05-21', '2025-11-21');   -- بعد فحص Cholesterol

INSERT INTO facility_users (id, user_id, facility_id) VALUES
-- Doctors & Nurses
(1, 2, 1),   -- Zahraa @ Ragheb Hareb Hospital
(2, 2, 2),   -- Zahraa @ Bahman Hospital
(3, 3, 1),   -- Abbas @ Ragheb Hareb Hospital
(4, 3, 4),   -- Abbas @ Taakhi Clinic
-- Patients
(5, 4, 1),   -- Hassan @ Ragheb Hareb Hospital
(6, 4, 4),   -- Hassan @ Taakhi Clinic
(7, 4, 6),   -- Hassan @ Khalifeh Lab
(8, 6, 2),   -- Hussein @ Bahman Hospital
(9, 6, 5),   -- Hussein @ Dar Al-Hawraa Clinic
(10, 6, 7);  -- Hussein @ Bonne Sante Pharmacy

INSERT INTO access_permissions (permission_id, patient_id, viewer_user_id, viewer_facility_id, permission_type) VALUES
-- Hassan
(1, 4, 2, 1, 'write'),   -- Zahraa @ Ragheb Hareb Hospital يمكنه تعديل بيانات Hassan
(2, 4, 2, 2, 'write'),   -- Zahraa @ Bahman Hospital يمكنه تعديل بيانات Hassan
(3, 4, 3, 1, 'read'),    -- Abbas @ Ragheb Hareb Hospital يمكنه قراءة بيانات Hassan
(4, 4, 3, 4, 'read'),    -- Abbas @ Taakhi Clinic يمكنه قراءة بيانات Hassan
-- Hussein
(5, 6, 2, 1, 'write'),   -- Zahraa @ Ragheb Hareb Hospital يمكنه تعديل بيانات Hussein
(6, 6, 2, 2, 'write'),   -- Zahraa @ Bahman Hospital يمكنه تعديل بيانات Hussein
(7, 6, 3, 1, 'read'),    -- Abbas @ Ragheb Hareb Hospital يمكنه قراءة بيانات Hussein
(8, 6, 3, 4, 'read');    -- Abbas @ Taakhi Clinic يمكنه قراءة بيانات Hussein

INSERT INTO facility_users (id, user_id, facility_id)
VALUES
(11, 8, 2);
INSERT INTO doctor_visits
(visit_id, patient_id, doctor_id, facility_id, visit_date, reason, diagnosis, notes)
VALUES
-- Hassan @ Ragheb Hareb Hospital with Dr. Zahraa
(1, 4, 2, 1, '2025-01-15', 'High blood sugar check', 'Prediabetes', 'Advised to reduce sweets and start Metformin'),
-- Hassan @ Taakhi Clinic with Dr. Ali Mortada
(2, 4, 8, 4, '2025-04-15', 'Fatigue & high cholesterol', 'Borderline cholesterol', 'Lifestyle changes recommended'),
-- Hassan @ Khalifeh Lab (Follow-up)
(3, 4, 8, 6, '2025-07-10', 'Liver enzymes follow-up', 'Mild elevation', 'Repeat test in 3 months'),
-- Hussein @ Bahman Hospital with Dr. Zahraa
(4, 6, 2, 2, '2025-02-18', 'High blood sugar', 'Prediabetes', 'Start Metformin and monitor'),
-- Hussein @ Dar Al-Hawraa Clinic with Dr. Ali Mortada
(5, 6, 8, 5, '2025-05-20', 'Cholesterol elevation', 'High LDL cholesterol', 'Prescribed Atorvastatin'),
-- Hussein @ Bahman Hospital follow-up
(6, 6, 2, 2, '2025-08-18', 'Follow-up', 'Improved readings', 'Continue medication');


INSERT INTO medication_usage
(usage_id, patient_id, medication_id, prescribed_by, facility_id, start_date, end_date, instructions)
VALUES
(1, 4, 1, 2, 1, '2025-01-16', '2025-06-30', 'Take after meals'),
(2, 4, 2, 8, 4, '2025-04-21', '2025-10-21', 'Once daily at night'),
(3, 4, 3, 2, 6, '2025-07-16', '2025-10-16', 'Take with food');




CREATE TABLE doctor_patients (
    id INT PRIMARY KEY AUTO_INCREMENT,
    doctor_id INT NOT NULL,
    patient_id INT NOT NULL,
    FOREIGN KEY (doctor_id) REFERENCES users(user_id),
    FOREIGN KEY (patient_id) REFERENCES users(user_id)
);


INSERT INTO doctor_patients (doctor_id, patient_id) VALUES
(2, 4),  -- Zahraa - Hassan
(2, 6);  -- Zahraa- Hussein

INSERT INTO doctor_patients (doctor_id, patient_id) VALUES
(8, 4),  -- Ali Mortada -- Hassan
(8, 6);  -- Ali Mortada -- Hussein

-- Add this BEFORE the imaging_results INSERT
INSERT INTO medical_records (record_id, patient_id, facility_id, record_type) VALUES
(10, 6, 2, 'Image');  -- Hussein @ Bahman Hospital for imaging

-- Then uncomment and use:
INSERT INTO imaging_results (imaging_id, record_id, imaging_type, report_text, imaging_date) VALUES
(1, 2, 'X-Ray Chest', 'No abnormal findings', '2025-01-20'),
(2, 2, 'MRI Brain', 'Normal brain structure', '2025-04-20'),
(3, 10, 'Ultrasound Abdomen', 'Liver and kidneys normal', '2025-05-25');


CREATE TABLE facility_admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    facility_id INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    FOREIGN KEY (facility_id) REFERENCES facilities(facility_id)
);