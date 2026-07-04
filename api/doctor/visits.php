<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$user = api_require_user(['doctor']);
$doctor_id = (int) $user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

function doctor_can_access_patient(mysqli $conn, int $doctor_id, int $patient_id): bool
{
    $stmt = mysqli_prepare($conn, 'SELECT permission_id FROM access_permissions WHERE viewer_user_id = ? AND patient_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $doctor_id, $patient_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return (bool) $row;
}

if ($method === 'POST') {
    $input = api_json_input();
    $patient_id = (int) ($input['patient_id'] ?? 0);
    $facility_id = (int) ($input['facility_id'] ?? 0);
    $visit_date = trim((string) ($input['visit_date'] ?? date('Y-m-d')));
    $reason = trim((string) ($input['reason'] ?? ''));
    $diagnosis = trim((string) ($input['diagnosis'] ?? ''));
    $notes = trim((string) ($input['notes'] ?? ''));

    if ($patient_id <= 0 || $facility_id <= 0 || !doctor_can_access_patient($conn, $doctor_id, $patient_id)) {
        api_error('Valid patient and facility are required', 422);
    }

    $stmt = mysqli_prepare($conn, 'INSERT INTO doctor_visits (patient_id, doctor_id, facility_id, visit_date, reason, diagnosis, notes) VALUES (?, ?, ?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($stmt, 'iiissss', $patient_id, $doctor_id, $facility_id, $visit_date, $reason, $diagnosis, $notes);
    mysqli_stmt_execute($stmt);
    $visit_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Visit note added', 'data' => ['visit_id' => $visit_id]]);
}

$stmt = mysqli_prepare(
    $conn,
    'SELECT dv.visit_id, dv.patient_id, dv.visit_date, dv.reason, dv.diagnosis, dv.notes,
            u.f_name, u.l_name, f.facility_name
     FROM doctor_visits dv
     JOIN users u ON dv.patient_id = u.user_id
     JOIN facilities f ON dv.facility_id = f.facility_id
     WHERE dv.doctor_id = ?
     ORDER BY dv.visit_date DESC, dv.visit_id DESC'
);
mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$visits = [];
while ($result && $row = mysqli_fetch_assoc($result)) {
    $visits[] = [
        'visit_id' => (int) $row['visit_id'],
        'patient_id' => (int) $row['patient_id'],
        'patient_name' => trim($row['f_name'] . ' ' . $row['l_name']),
        'facility_name' => $row['facility_name'],
        'visit_date' => $row['visit_date'],
        'reason' => $row['reason'],
        'diagnosis' => $row['diagnosis'],
        'notes' => $row['notes'],
    ];
}
mysqli_stmt_close($stmt);

api_response(['success' => true, 'data' => ['visits' => $visits]]);
?>
