<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../includes/doctor-helpers.php';

$user = api_require_user(['patient']);
$patient_id = (int) $user['user_id'];

function patient_count(mysqli $conn, string $sql, int $patient_id): int
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return 0;
    }

    mysqli_stmt_bind_param($stmt, 'i', $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    return (int) ($row['total'] ?? 0);
}

function patient_rows(mysqli $conn, string $sql, int $patient_id): array
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, 'i', $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);

    return $rows;
}

$record_counts = count_complete_medical_records($conn, $patient_id);

$stats = [
    'total_records' => $record_counts['total'],
    'active_medications' => patient_count($conn, 'SELECT COUNT(*) AS total FROM medications WHERE patient_id = ? AND (end_date IS NULL OR end_date >= CURDATE())', $patient_id),
    'total_readings' => patient_count($conn, 'SELECT COUNT(*) AS total FROM health_readings WHERE patient_id = ?', $patient_id),
    'total_visits' => count_patient_medical_visits($conn, $patient_id),
    'upcoming_appointments' => patient_count($conn, "SELECT COUNT(*) AS total FROM appointments WHERE patient_id = ? AND requested_date >= CURDATE() AND status IN ('pending', 'accepted')", $patient_id),
    'pending_appointments' => patient_count($conn, "SELECT COUNT(*) AS total FROM appointments WHERE patient_id = ? AND status = 'pending'", $patient_id),
    'shared_with' => patient_count($conn, 'SELECT COUNT(*) AS total FROM access_permissions WHERE patient_id = ?', $patient_id),
];

$records_by_type = [
    'LAB' => $record_counts['LAB'],
    'Image' => $record_counts['Image'],
];

$appointment_distribution = ['pending' => 0, 'accepted' => 0, 'rejected' => 0, 'rescheduled' => 0];
$appointment_rows = patient_rows($conn, 'SELECT status, COUNT(*) AS total FROM appointments WHERE patient_id = ? GROUP BY status', $patient_id);
foreach ($appointment_rows as $row) {
    $status = (string) ($row['status'] ?? '');
    if (array_key_exists($status, $appointment_distribution)) {
        $appointment_distribution[$status] = (int) $row['total'];
    }
}

$readings_by_type = ['blood_pressure' => 0, 'heart_rate' => 0, 'glucose' => 0];
$reading_rows = patient_rows($conn, 'SELECT reading_type, COUNT(*) AS total FROM health_readings WHERE patient_id = ? GROUP BY reading_type', $patient_id);
foreach ($reading_rows as $row) {
    $type = (string) ($row['reading_type'] ?? '');
    if (array_key_exists($type, $readings_by_type)) {
        $readings_by_type[$type] = (int) $row['total'];
    }
}

$health_readings = [
    'blood_pressure' => array_reverse(patient_rows($conn, "SELECT value1, value2, reading_id FROM health_readings WHERE patient_id = ? AND reading_type = 'blood_pressure' ORDER BY reading_id DESC LIMIT 30", $patient_id)),
    'heart_rate' => array_reverse(patient_rows($conn, "SELECT value1, reading_id FROM health_readings WHERE patient_id = ? AND reading_type = 'heart_rate' ORDER BY reading_id DESC LIMIT 30", $patient_id)),
    'glucose' => array_reverse(patient_rows($conn, "SELECT value1, reading_id FROM health_readings WHERE patient_id = ? AND reading_type = 'glucose' ORDER BY reading_id DESC LIMIT 30", $patient_id)),
];

$recent_visits = patient_rows(
    $conn,
    'SELECT dv.visit_date, dv.reason, dv.diagnosis, dv.notes, u.f_name, u.l_name, f.facility_name
     FROM doctor_visits dv
     JOIN users u ON dv.doctor_id = u.user_id
     JOIN facilities f ON dv.facility_id = f.facility_id
     WHERE dv.patient_id = ?
     ORDER BY dv.visit_date DESC
     LIMIT 3',
    $patient_id
);

$active_medications = patient_rows(
    $conn,
    'SELECT medication_id, drug_name, dosage, schedule, start_date, end_date
     FROM medications
     WHERE patient_id = ? AND (end_date IS NULL OR end_date >= CURDATE())
     ORDER BY start_date DESC
     LIMIT 5',
    $patient_id
);

$access_list = patient_rows(
    $conn,
    "SELECT ap.permission_type, COALESCE(CONCAT(u.f_name, ' ', u.l_name), f.facility_name) AS name, COALESCE(u.role, 'facility') AS type
     FROM access_permissions ap
     LEFT JOIN users u ON ap.viewer_user_id = u.user_id
     LEFT JOIN facilities f ON ap.viewer_facility_id = f.facility_id
     WHERE ap.patient_id = ?
     LIMIT 6",
    $patient_id
);

api_response([
    'success' => true,
    'data' => [
        'patient' => [
            'id' => $patient_id,
            'name' => $user['name'] ?? '',
            'email' => $user['email'] ?? '',
        ],
        'stats' => $stats,
        'records_by_type' => $records_by_type,
        'appointment_distribution' => $appointment_distribution,
        'readings_by_type' => $readings_by_type,
        'health_readings' => $health_readings,
        'recent_visits' => $recent_visits,
        'active_medications' => $active_medications,
        'access_list' => $access_list,
    ],
]);
?>
