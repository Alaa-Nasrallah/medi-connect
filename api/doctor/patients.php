<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$user = api_require_user(['doctor']);
$doctor_id = (int) $user['user_id'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT u.user_id, u.f_name, u.l_name, u.email, ap.permission_type,
            (SELECT COUNT(*) FROM medical_records mr WHERE mr.patient_id = u.user_id) AS records_count,
            (SELECT COUNT(*) FROM doctor_visits dv WHERE dv.patient_id = u.user_id AND dv.doctor_id = ?) AS visits_count,
            (SELECT MAX(visit_date) FROM doctor_visits dv2 WHERE dv2.patient_id = u.user_id AND dv2.doctor_id = ?) AS last_visit,
            (SELECT COUNT(*) FROM medications m WHERE m.patient_id = u.user_id AND (m.end_date IS NULL OR m.end_date >= CURDATE())) AS active_meds
     FROM access_permissions ap
     JOIN users u ON ap.patient_id = u.user_id
     WHERE ap.viewer_user_id = ?
     ORDER BY last_visit DESC, u.f_name, u.l_name"
);
mysqli_stmt_bind_param($stmt, 'iii', $doctor_id, $doctor_id, $doctor_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$patients = [];
while ($result && $row = mysqli_fetch_assoc($result)) {
    $patients[] = [
        'patient_id' => (int) $row['user_id'],
        'name' => trim($row['f_name'] . ' ' . $row['l_name']),
        'email' => $row['email'],
        'permission_type' => $row['permission_type'],
        'records_count' => (int) $row['records_count'],
        'visits_count' => (int) $row['visits_count'],
        'active_meds' => (int) $row['active_meds'],
        'last_visit' => $row['last_visit'],
    ];
}
mysqli_stmt_close($stmt);

api_response(['success' => true, 'data' => ['patients' => $patients]]);
?>
