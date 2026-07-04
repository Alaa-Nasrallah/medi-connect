<?php
declare(strict_types=1);

/**
 * Add missing columns on legacy databases without failing on duplicates.
 * Usage: php database/upgrade_legacy.php
 */

require_once __DIR__ . '/../includes/config.php';

mysqli_report(MYSQLI_REPORT_OFF);

$alterStatements = [
    "ALTER TABLE users MODIFY role ENUM('patient','doctor','facility_admin','super_admin') NOT NULL",
    "ALTER TABLE users ADD COLUMN specialization VARCHAR(200) NULL",
    "ALTER TABLE users ADD COLUMN description TEXT NULL",
    "ALTER TABLE users ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 1",
    "ALTER TABLE users ADD COLUMN verify_token VARCHAR(64) NULL",
    "ALTER TABLE users ADD COLUMN reset_token VARCHAR(64) NULL",
    "ALTER TABLE users ADD COLUMN reset_token_expires DATETIME NULL",
    "ALTER TABLE users ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP",
    "ALTER TABLE lab_results ADD COLUMN image_path VARCHAR(255) NULL",
    "ALTER TABLE imaging_results ADD COLUMN image_path VARCHAR(255) NULL",
    "ALTER TABLE medications ADD COLUMN daily_doses INT NOT NULL DEFAULT 1",
    "ALTER TABLE medications ADD COLUMN taken_today TINYINT NOT NULL DEFAULT 0",
    "ALTER TABLE medications ADD COLUMN reminder_time VARCHAR(100) NULL",
    "ALTER TABLE medications ADD COLUMN last_taken DATETIME NULL",
];

foreach ($alterStatements as $sql) {
    if (mysqli_query($conn, $sql)) {
        echo "OK: {$sql}\n";
        continue;
    }

    $errno = mysqli_errno($conn);
    if (in_array($errno, [1060, 1061, 1062], true)) {
        echo "Skip (already exists): {$sql}\n";
        continue;
    }

    echo "Note: {$sql}\n";
    echo '  -> ' . mysqli_error($conn) . "\n";
}

echo "Legacy upgrade complete.\n";
