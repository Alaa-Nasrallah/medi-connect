<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ctx = facility_require_context($conn);
$facility_id = $ctx['facility_id'];
$user = $ctx['user'];

function facility_count(mysqli $conn, string $sql, int $facility_id): int
{
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $facility_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return (int) ($row['total'] ?? 0);
}

$stats = [
    'total_records' => facility_count($conn, 'SELECT COUNT(*) AS total FROM medical_records WHERE facility_id = ?', $facility_id),
    'lab_results' => facility_count($conn, 'SELECT COUNT(*) AS total FROM lab_results lr JOIN medical_records mr ON lr.record_id = mr.record_id WHERE mr.facility_id = ?', $facility_id),
    'imaging_results' => facility_count($conn, 'SELECT COUNT(*) AS total FROM imaging_results ir JOIN medical_records mr ON ir.record_id = mr.record_id WHERE mr.facility_id = ?', $facility_id),
    'my_patients' => facility_count($conn, 'SELECT COUNT(DISTINCT patient_id) AS total FROM medical_records WHERE facility_id = ?', $facility_id),
];

$stmt = mysqli_prepare(
    $conn,
    "SELECT mr.record_id, mr.record_type, mr.patient_id, u.f_name, u.l_name,
            CASE
                WHEN mr.record_type = 'LAB' THEN (SELECT text_date FROM lab_results WHERE record_id = mr.record_id LIMIT 1)
                WHEN mr.record_type = 'Image' THEN (SELECT imaging_date FROM imaging_results WHERE record_id = mr.record_id LIMIT 1)
            END AS record_date
     FROM medical_records mr
     JOIN users u ON mr.patient_id = u.user_id
     WHERE mr.facility_id = ?
     ORDER BY mr.record_id DESC
     LIMIT 8"
);
mysqli_stmt_bind_param($stmt, 'i', $facility_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$recent_records = [];
while ($result && $row = mysqli_fetch_assoc($result)) {
    $recent_records[] = [
        'record_id' => (int) $row['record_id'],
        'record_type' => $row['record_type'],
        'patient_id' => (int) $row['patient_id'],
        'patient_name' => trim($row['f_name'] . ' ' . $row['l_name']),
        'record_date' => $row['record_date'],
    ];
}
mysqli_stmt_close($stmt);

$uploads_by_month = ['labels' => [], 'lab' => [], 'imaging' => []];
for ($i = 5; $i >= 0; $i--) {
    $month_start = date('Y-m-01', strtotime("-$i months"));
    $month_end = date('Y-m-t', strtotime("-$i months"));
    $uploads_by_month['labels'][] = date('M Y', strtotime($month_start));

    $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM lab_results lr JOIN medical_records mr ON lr.record_id = mr.record_id WHERE mr.facility_id = ? AND lr.text_date BETWEEN ? AND ?');
    mysqli_stmt_bind_param($stmt, 'iss', $facility_id, $month_start, $month_end);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $uploads_by_month['lab'][] = (int) ($row['total'] ?? 0);

    $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM imaging_results ir JOIN medical_records mr ON ir.record_id = mr.record_id WHERE mr.facility_id = ? AND ir.imaging_date BETWEEN ? AND ?');
    mysqli_stmt_bind_param($stmt, 'iss', $facility_id, $month_start, $month_end);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $uploads_by_month['imaging'][] = (int) ($row['total'] ?? 0);
}

$facility = facility_load($conn, $facility_id);

api_response([
    'success' => true,
    'data' => [
        'admin' => [
            'id' => $ctx['admin_id'],
            'name' => $user['name'] ?? '',
            'email' => $user['email'] ?? '',
        ],
        'facility' => [
            'id' => (int) ($facility['facility_id'] ?? $facility_id),
            'name' => $facility['facility_name'] ?? '',
            'type' => $facility['facility_type'] ?? '',
            'address' => $facility['address'] ?? '',
            'phone' => $facility['phone'] ?? '',
        ],
        'stats' => $stats,
        'recent_records' => $recent_records,
        'uploads_by_month' => $uploads_by_month,
    ],
]);
?>
