<?php
/**
 * Add missing image_path columns to lab_results and imaging_results
 * Visit this file in your browser to run the SQL automatically.
 * URL: http://localhost/medi-connect/add-image-path-columns.php
 */

require_once 'includes/config.php';

header('Content-Type: text/html; charset=utf-8');

echo '<h1>Database Update</h1>';

$queries = [
    "ALTER TABLE lab_results ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) NULL AFTER text_date;",
    "ALTER TABLE imaging_results ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) NULL AFTER imaging_date;"
];

// MySQL doesn't support IF NOT EXISTS in ALTER TABLE ADD COLUMN in all versions,
// so we'll check if the column exists first.
$tables = [
    'lab_results' => 'text_date',
    'imaging_results' => 'imaging_date'
];

foreach ($tables as $table => $afterColumn) {
    $check = mysqli_query($conn, "SHOW COLUMNS FROM `$table` LIKE 'image_path'");
    if ($check && mysqli_num_rows($check) > 0) {
        echo "<p>✅ Column <code>image_path</code> already exists in <code>$table</code>.</p>";
    } else {
        $sql = "ALTER TABLE `$table` ADD COLUMN `image_path` VARCHAR(255) NULL AFTER `$afterColumn`";
        if (mysqli_query($conn, $sql)) {
            echo "<p>✅ Column <code>image_path</code> added to <code>$table</code> successfully.</p>";
        } else {
            echo "<p>❌ Error adding column to <code>$table</code>: " . mysqli_error($conn) . "</p>";
        }
    }
}

echo '<p><a href="patient/medical-records.php">Go to Medical Records (Patient)</a></p>';
echo '<p><a href="doctor/patient-records.php">Go to Patient Records (Doctor)</a></p>';

