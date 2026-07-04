<?php
declare(strict_types=1);

/**
 * Run pending SQL migrations in database/*.sql order.
 * Usage: php database/migrate.php
 */

require_once __DIR__ . '/../includes/config.php';

mysqli_report(MYSQLI_REPORT_OFF);

// Only numbered migrations (001_*.sql, 002_*.sql, …).
// Standalone dumps are never auto-applied:
//   medi_connect_full.sql     → one file: schema + all data (phpMyAdmin)
//   medi_connect.sql          → original live dump
//   medi_connect_correct.sql  → schema only
$files = glob(__DIR__ . '/[0-9][0-9][0-9]_*.sql');
sort($files, SORT_NATURAL);

if (!$files) {
    echo "No migration files found.\n";
    exit(0);
}

if (!mysqli_query(
    $conn,
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        version VARCHAR(64) PRIMARY KEY,
        applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
)) {
    fwrite(STDERR, 'Could not create schema_migrations: ' . mysqli_error($conn) . "\n");
    exit(1);
}

foreach ($files as $file) {
    $version = basename($file);
    $pending = true;

    $check = mysqli_prepare($conn, 'SELECT version FROM schema_migrations WHERE version = ? LIMIT 1');
    if ($check) {
        mysqli_stmt_bind_param($check, 's', $version);
        mysqli_stmt_execute($check);
        $result = mysqli_stmt_get_result($check);
        $pending = !($result && mysqli_fetch_assoc($result));
        mysqli_stmt_close($check);
    }

    if (!$pending) {
        echo "Skip {$version} (already applied)\n";
        continue;
    }

    echo "Applying {$version}...\n";
    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "Could not read {$file}\n");
        exit(1);
    }

    if (!mysqli_multi_query($conn, $sql)) {
        fwrite(STDERR, 'Migration failed: ' . mysqli_error($conn) . "\n");
        exit(1);
    }

    while (mysqli_more_results($conn)) {
        mysqli_next_result($conn);
    }

    $stmt = mysqli_prepare($conn, 'INSERT IGNORE INTO schema_migrations (version) VALUES (?)');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $version);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    echo "Applied {$version}\n";
}

echo "Migrations complete.\n";
