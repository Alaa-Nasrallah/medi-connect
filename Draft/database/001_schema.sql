-- Medi-Connect consolidated schema (migration 001)
-- Run via: php database/migrate.php
--
-- Complete schema matching the live website (23 tables).
-- Schema only — no seed data, no image paths.
-- Live data + image paths stay in: database/medi_connect.sql
-- Physical images stay in: uploads/lab_results/ and uploads/imaging/
-- schema_migrations is created by migrate.php when needed (not used by the website).

CREATE TABLE IF NOT EXISTS users (
    user_id              INT AUTO_INCREMENT PRIMARY KEY,
    f_name               VARCHAR(150) NOT NULL,
    l_name               VARCHAR(150) NOT NULL,
    email                VARCHAR(150) NOT NULL UNIQUE,
    user_password        VARCHAR(255) NOT NULL,
    role                 ENUM('patient','doctor','facility_admin','super_admin') NOT NULL,
    specialization       VARCHAR(200) NULL,
    description          TEXT NULL,
    is_verified          TINYINT(1) NOT NULL DEFAULT 1,
    verify_token         VARCHAR(64) NULL,
    reset_token          VARCHAR(64) NULL,
    reset_token_expires  DATETIME NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    gender               TINYINT UNSIGNED NULL COMMENT '1=male 2=female',
    age_years            SMALLINT UNSIGNED NULL,
    height_cm            SMALLINT UNSIGNED NULL,
    weight_kg            SMALLINT UNSIGNED NULL,
    cholesterol_level    TINYINT UNSIGNED NULL DEFAULT 1 COMMENT '1=normal 2=above 3=well above',
    smoke                TINYINT UNSIGNED NOT NULL DEFAULT 0,
    alco                 TINYINT UNSIGNED NOT NULL DEFAULT 0,
    active               TINYINT UNSIGNED NOT NULL DEFAULT 1,
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS facilities (
    facility_id    INT AUTO_INCREMENT PRIMARY KEY,
    facility_name  VARCHAR(200) NOT NULL,
    facility_type  ENUM('Hospital','Clinic','Lab','Pharmacy') NOT NULL,
    address        VARCHAR(255) NULL,
    phone          VARCHAR(50) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS health_readings (
    reading_id    INT AUTO_INCREMENT PRIMARY KEY,
    patient_id    INT NOT NULL,
    reading_type  ENUM('blood_pressure','heart_rate','glucose') NOT NULL,
    value1        FLOAT NULL,
    value2        FLOAT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_readings_patient (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS medical_records (
    record_id    INT AUTO_INCREMENT PRIMARY KEY,
    patient_id   INT NOT NULL,
    facility_id  INT NULL,
    record_type  ENUM('LAB','Image','Text') NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (facility_id) REFERENCES facilities(facility_id) ON DELETE SET NULL,
    INDEX idx_records_patient (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lab_results (
    result_id     INT AUTO_INCREMENT PRIMARY KEY,
    record_id     INT NULL,
    test_name     VARCHAR(150) NOT NULL,
    test_result   VARCHAR(150) NOT NULL,
    normal_range  VARCHAR(200) NULL,
    text_date     DATE NULL,
    image_path    VARCHAR(255) NULL,
    FOREIGN KEY (record_id) REFERENCES medical_records(record_id) ON DELETE CASCADE,
    INDEX idx_lab_record (record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS imaging_results (
    imaging_id     INT AUTO_INCREMENT PRIMARY KEY,
    record_id      INT NULL,
    imaging_type   VARCHAR(100) NULL,
    report_text    TEXT NULL,
    imaging_date   DATE NULL,
    image_path     VARCHAR(255) NULL,
    FOREIGN KEY (record_id) REFERENCES medical_records(record_id) ON DELETE CASCADE,
    INDEX idx_imaging_record (record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS medications (
    medication_id  INT AUTO_INCREMENT PRIMARY KEY,
    patient_id     INT NOT NULL,
    drug_name      VARCHAR(150) NOT NULL,
    dosage         VARCHAR(100) NULL,
    schedule       VARCHAR(100) NULL,
    start_date     DATE NULL,
    end_date       DATE NULL,
    start_time     TIME NULL,
    end_time       TIME NULL,
    daily_doses    INT NOT NULL DEFAULT 1,
    taken_today    TINYINT NOT NULL DEFAULT 0,
    reminder_time  VARCHAR(100) NULL,
    last_taken     DATETIME NULL,
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_meds_patient (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS medication_usage (
    usage_id       INT AUTO_INCREMENT PRIMARY KEY,
    patient_id     INT NOT NULL,
    medication_id  INT NOT NULL,
    prescribed_by  INT NULL,
    facility_id    INT NULL,
    dosage         VARCHAR(100) NULL,
    start_date     DATE NULL,
    end_date       DATE NULL,
    instructions   TEXT NULL,
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (medication_id) REFERENCES medications(medication_id) ON DELETE CASCADE,
    FOREIGN KEY (prescribed_by) REFERENCES users(user_id) ON DELETE SET NULL,
    FOREIGN KEY (facility_id) REFERENCES facilities(facility_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS facility_users (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    facility_id  INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (facility_id) REFERENCES facilities(facility_id) ON DELETE CASCADE,
    UNIQUE KEY uniq_facility_user (user_id, facility_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS facility_admins (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    facility_id  INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (facility_id) REFERENCES facilities(facility_id) ON DELETE CASCADE,
    UNIQUE KEY uniq_admin_facility (user_id, facility_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS access_permissions (
    permission_id       INT AUTO_INCREMENT PRIMARY KEY,
    patient_id          INT NOT NULL,
    viewer_user_id      INT NULL,
    viewer_facility_id  INT NULL,
    permission_type     ENUM('read','write') NOT NULL DEFAULT 'read',
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (viewer_user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (viewer_facility_id) REFERENCES facilities(facility_id) ON DELETE CASCADE,
    INDEX idx_access_patient (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctor_visits (
    visit_id     INT AUTO_INCREMENT PRIMARY KEY,
    patient_id   INT NOT NULL,
    doctor_id    INT NOT NULL,
    facility_id  INT NOT NULL,
    visit_date   DATE NOT NULL,
    reason       TEXT NULL,
    diagnosis    TEXT NULL,
    notes        TEXT NULL,
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (facility_id) REFERENCES facilities(facility_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctor_patients (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id   INT NOT NULL,
    patient_id  INT NOT NULL,
    FOREIGN KEY (doctor_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY uniq_doctor_patient (doctor_id, patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
    FOREIGN KEY (facility_id) REFERENCES facilities(facility_id) ON DELETE CASCADE,
    INDEX idx_appt_patient (patient_id),
    INDEX idx_appt_doctor (doctor_id),
    INDEX idx_appt_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_conversations (
    conversation_id  INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    chat_type        ENUM('patient','doctor') NOT NULL DEFAULT 'patient',
    title            VARCHAR(255) NOT NULL DEFAULT 'New chat',
    patient_id       INT NULL,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_conv_user (user_id, chat_type),
    INDEX idx_conv_updated (updated_at),
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_chat_history (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    role             ENUM('user','assistant') NOT NULL,
    message          TEXT NOT NULL,
    chat_type        ENUM('patient','doctor') DEFAULT 'patient',
    result_id        INT NULL,
    record_context   VARCHAR(20) NULL,
    conversation_id  INT NULL,
    created_at       DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    INDEX idx_chat_user (user_id),
    INDEX idx_chat_conversation (conversation_id),
    INDEX idx_chat_type (chat_type),
    INDEX idx_chat_result (result_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    notification_id    INT AUTO_INCREMENT PRIMARY KEY,
    facility_id        INT NOT NULL,
    user_id            INT NOT NULL,
    title              VARCHAR(255) NOT NULL,
    message            TEXT NOT NULL,
    type               ENUM('lab','imaging','system','alert') DEFAULT 'system',
    is_read            TINYINT(1) DEFAULT 0,
    related_record_id  INT NULL,
    created_at         DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_facility (facility_id),
    INDEX idx_user (user_id),
    INDEX idx_read (is_read),
    FOREIGN KEY (facility_id) REFERENCES facilities(facility_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reports_log (
    report_id     INT AUTO_INCREMENT PRIMARY KEY,
    facility_id   INT NOT NULL,
    generated_by  INT NOT NULL,
    report_type   ENUM('lab','imaging','patients','full') DEFAULT 'full',
    date_from     DATE NULL,
    date_to       DATE NULL,
    record_count  INT DEFAULT 0,
    generated_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_facility (facility_id),
    FOREIGN KEY (facility_id) REFERENCES facilities(facility_id) ON DELETE CASCADE,
    FOREIGN KEY (generated_by) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rag_lab_chunks (
    chunk_id         BIGINT AUTO_INCREMENT PRIMARY KEY,
    patient_id       INT NOT NULL,
    result_id        INT NOT NULL,
    content          TEXT NOT NULL,
    embedding        LONGTEXT NOT NULL,
    content_hash     CHAR(40) NOT NULL,
    image_file_hash  CHAR(40) NULL,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_result (result_id),
    INDEX idx_patient (patient_id),
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rag_lab_queries (
    id           BIGINT AUTO_INCREMENT PRIMARY KEY,
    patient_id   INT NOT NULL,
    question     TEXT NOT NULL,
    used_chunks  VARCHAR(255) NULL,
    top_score    FLOAT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_patient (patient_id),
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rag_lab_conversations (
    conversation_id  BIGINT AUTO_INCREMENT PRIMARY KEY,
    patient_id       INT NOT NULL,
    title            VARCHAR(255) NOT NULL DEFAULT 'New chat',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_patient (patient_id),
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rag_lab_messages (
    id               BIGINT AUTO_INCREMENT PRIMARY KEY,
    conversation_id  BIGINT NOT NULL DEFAULT 0,
    patient_id       INT NOT NULL,
    role             ENUM('user','assistant') NOT NULL,
    message          MEDIUMTEXT NOT NULL,
    sources          MEDIUMTEXT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_conversation (conversation_id),
    INDEX idx_patient (patient_id),
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
