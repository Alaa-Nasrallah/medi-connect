<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$user = api_require_user(['patient']);
$patient_id = (int) $user['user_id'];
$filter = $_GET['filter'] ?? 'all';

$where = 'dv.patient_id = ?';
if ($filter === 'upcoming') {
    $where .= ' AND dv.visit_date >= CURDATE()';
} elseif ($filter === 'past') {
    $where .= ' AND dv.visit_date < CURDATE()';
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT dv.visit_id, dv.visit_date, dv.reason, dv.diagnosis, dv.notes,
            u.user_id AS doctor_id, u.f_name, u.l_name, f.facility_id, f.facility_name
     FROM doctor_visits dv
     JOIN users u ON dv.doctor_id = u.user_id
     JOIN facilities f ON dv.facility_id = f.facility_id
     WHERE {$where}
     ORDER BY dv.visit_date DESC, dv.visit_id DESC"
);
mysqli_stmt_bind_param($stmt, 'i', $patient_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$visits = [];
while ($result && $row = mysqli_fetch_assoc($result)) {
    $visits[] = [
        'visit_id' => (int) $row['visit_id'],
        'visit_date' => $row['visit_date'],
        'reason' => $row['reason'],
        'diagnosis' => $row['diagnosis'],
        'notes' => $row['notes'],
        'doctor_id' => (int) $row['doctor_id'],
        'doctor_name' => trim($row['f_name'] . ' ' . $row['l_name']),
        'facility_id' => (int) $row['facility_id'],
        'facility_name' => $row['facility_name'],
    ];
}
mysqli_stmt_close($stmt);

api_response([
    'success' => true,
    'data' => [
        'visits' => $visits,
        'stats' => [
            'total' => count($visits),
            'upcoming' => count(array_filter($visits, fn ($visit) => ($visit['visit_date'] ?? '') >= date('Y-m-d'))),
            'past' => count(array_filter($visits, fn ($visit) => ($visit['visit_date'] ?? '') < date('Y-m-d'))),
        ],
    ],
]);
?>
