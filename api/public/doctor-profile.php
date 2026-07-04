<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../includes/doctor-helpers.php';

$user = api_require_user(['patient']);
$patient_id = (int) $user['user_id'];

$doctor_id = (int) ($_GET['id'] ?? 0);
if ($doctor_id <= 0) {
    api_error('Doctor id is required', 422);
}

if (!patient_has_doctor_access($conn, $patient_id, $doctor_id)) {
    api_error('You can only view this doctor after sharing your records with them', 403);
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT user_id, f_name, l_name, specialization, description
     FROM users WHERE user_id = ? AND role = 'doctor' LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
mysqli_stmt_execute($stmt);
$doctor = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$doctor) {
    api_error('Doctor not found', 404);
}

$availability = [];
$stmt = mysqli_prepare(
    $conn,
    'SELECT availability_id, day_of_week, start_time, end_time
     FROM doctor_availability WHERE doctor_id = ?
     ORDER BY FIELD(day_of_week, "Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"), start_time'
);
mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($result && $row = mysqli_fetch_assoc($result)) {
    $availability[] = [
        'availability_id' => (int) $row['availability_id'],
        'day_of_week' => $row['day_of_week'],
        'start_time' => $row['start_time'],
        'end_time' => $row['end_time'],
    ];
}
mysqli_stmt_close($stmt);

api_response([
    'success' => true,
    'data' => [
        'doctor' => [
            'id' => (int) $doctor['user_id'],
            'name' => trim($doctor['f_name'] . ' ' . $doctor['l_name']),
            'specialization' => $doctor['specialization'] ?? '',
            'description' => $doctor['description'] ?? '',
            'initials' => strtoupper(substr($doctor['f_name'], 0, 1) . substr($doctor['l_name'], 0, 1)),
        ],
        'availability' => $availability,
    ],
]);
