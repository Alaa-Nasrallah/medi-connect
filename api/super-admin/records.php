<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

super_admin_require_context($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_error('Method not allowed', 405);
}

$search = trim((string) ($_GET['search'] ?? ''));
$type = trim((string) ($_GET['type'] ?? ''));

$sql = "SELECT mr.record_id, mr.record_type, mr.patient_id, mr.facility_id,
               CONCAT(p.f_name, ' ', p.l_name) AS patient_name,
               p.email AS patient_email,
               f.facility_name, f.facility_type,
               CASE
                 WHEN mr.record_type = 'LAB' THEN (SELECT COUNT(*) FROM lab_results WHERE record_id = mr.record_id)
                 WHEN mr.record_type = 'Image' THEN (SELECT COUNT(*) FROM imaging_results WHERE record_id = mr.record_id)
                 ELSE 0
               END AS details_count
        FROM medical_records mr
        INNER JOIN users p ON mr.patient_id = p.user_id
        LEFT JOIN facilities f ON mr.facility_id = f.facility_id
        WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $sql .= " AND (p.f_name LIKE ? OR p.l_name LIKE ? OR p.email LIKE ? OR f.facility_name LIKE ? OR CONCAT(p.f_name, ' ', p.l_name) LIKE ?)";
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like, $like);
    $types .= 'sssss';
}
if ($type !== '' && $type !== 'all') {
    $sql .= ' AND mr.record_type = ?';
    $params[] = $type;
    $types .= 's';
}

$sql .= ' ORDER BY mr.record_id DESC';

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$records = [];
$lab_count = 0;
$imaging_count = 0;
$text_count = 0;

while ($result && $row = mysqli_fetch_assoc($result)) {
    $record_type = $row['record_type'] ?? '';
    if ($record_type === 'LAB') {
        $lab_count++;
    } elseif ($record_type === 'Image') {
        $imaging_count++;
    } elseif ($record_type === 'Text') {
        $text_count++;
    }

    $records[] = [
        'record_id' => (int) $row['record_id'],
        'record_type' => $record_type,
        'patient_id' => (int) $row['patient_id'],
        'patient_name' => $row['patient_name'],
        'patient_email' => $row['patient_email'],
        'facility_id' => $row['facility_id'] ? (int) $row['facility_id'] : null,
        'facility_name' => $row['facility_name'],
        'facility_type' => $row['facility_type'],
        'details_count' => (int) $row['details_count'],
    ];
}
mysqli_stmt_close($stmt);

api_response([
    'success' => true,
    'data' => [
        'records' => $records,
        'stats' => [
            'total' => count($records),
            'lab' => $lab_count,
            'imaging' => $imaging_count,
            'text' => $text_count,
        ],
    ],
]);
