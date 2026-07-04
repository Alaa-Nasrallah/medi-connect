<?php
declare(strict_types=1);

/**
 * Ensure legacy databases have columns/tables required by the current app.
 * Safe to call on every request; skips existing objects.
 */
function db_ensure_schema(mysqli $conn): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    mysqli_report(MYSQLI_REPORT_OFF);

    $user_columns = [
        'specialization' => 'ALTER TABLE users ADD COLUMN specialization VARCHAR(200) NULL',
        'description' => 'ALTER TABLE users ADD COLUMN description TEXT NULL',
        'is_verified' => 'ALTER TABLE users ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 1',
        'verify_token' => 'ALTER TABLE users ADD COLUMN verify_token VARCHAR(64) NULL',
        'reset_token' => 'ALTER TABLE users ADD COLUMN reset_token VARCHAR(64) NULL',
        'reset_token_expires' => 'ALTER TABLE users ADD COLUMN reset_token_expires DATETIME NULL',
        'created_at' => 'ALTER TABLE users ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
        'gender' => 'ALTER TABLE users ADD COLUMN gender TINYINT UNSIGNED NULL',
        'age_years' => 'ALTER TABLE users ADD COLUMN age_years SMALLINT UNSIGNED NULL',
        'height_cm' => 'ALTER TABLE users ADD COLUMN height_cm SMALLINT UNSIGNED NULL',
        'weight_kg' => 'ALTER TABLE users ADD COLUMN weight_kg SMALLINT UNSIGNED NULL',
        'cholesterol_level' => 'ALTER TABLE users ADD COLUMN cholesterol_level TINYINT UNSIGNED NULL COMMENT \'1=normal 2=above 3=well above — patients only\'',
        'smoke' => 'ALTER TABLE users ADD COLUMN smoke TINYINT UNSIGNED NULL COMMENT \'patients only (cardio check)\'',
        'alco' => 'ALTER TABLE users ADD COLUMN alco TINYINT UNSIGNED NULL COMMENT \'patients only (cardio check)\'',
        'active' => 'ALTER TABLE users ADD COLUMN active TINYINT UNSIGNED NULL COMMENT \'patients only (cardio check)\'',
    ];

    foreach ($user_columns as $column => $sql) {
        $result = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '{$column}'");
        if ($result && mysqli_num_rows($result) === 0) {
            mysqli_query($conn, $sql);
        }
    }

    // ML profile fields are patient-only (cardio check). Allow NULL on doctors/admins.
    $smokeCol = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'smoke'");
    $smokeInfo = $smokeCol ? mysqli_fetch_assoc($smokeCol) : null;
    if ($smokeInfo && strtoupper((string) ($smokeInfo['Null'] ?? '')) === 'NO') {
        mysqli_query($conn, 'ALTER TABLE users
            MODIFY cholesterol_level TINYINT UNSIGNED NULL,
            MODIFY smoke TINYINT UNSIGNED NULL,
            MODIFY alco TINYINT UNSIGNED NULL,
            MODIFY active TINYINT UNSIGNED NULL');
    }

    mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS doctor_availability (
            availability_id  INT AUTO_INCREMENT PRIMARY KEY,
            doctor_id        INT NOT NULL,
            day_of_week      ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
            start_time       TIME NOT NULL,
            end_time         TIME NOT NULL,
            FOREIGN KEY (doctor_id) REFERENCES users(user_id) ON DELETE CASCADE,
            INDEX idx_availability_doctor (doctor_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
}
