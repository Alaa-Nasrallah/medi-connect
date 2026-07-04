<?php
declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

function api_count_table(mysqli $conn, string $table): int
{
    $allowed_tables = ['users', 'facilities', 'medical_records'];
    if (!in_array($table, $allowed_tables, true)) {
        return 0;
    }

    $result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM {$table}");
    if (!$result) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);
    return (int) ($row['total'] ?? 0);
}

api_response([
    'success' => true,
    'data' => [
        'stats' => [
            'users' => api_count_table($conn, 'users'),
            'facilities' => api_count_table($conn, 'facilities'),
            'records' => api_count_table($conn, 'medical_records'),
        ],
        'features' => [
            [
                'title' => 'For Patients',
                'description' => 'Keep records, track readings, manage medications, and share records securely.',
            ],
            [
                'title' => 'For Doctors',
                'description' => 'Access shared patient records, add notes, and manage medical appointments.',
            ],
            [
                'title' => 'For Hospitals & Labs',
                'description' => 'Upload lab and imaging results and connect them to patient accounts.',
            ],
        ],
    ],
]);
?>
