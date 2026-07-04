<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$user = api_require_user(['patient']);
$patient_id = (int) $user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'list';

function appointment_owned(mysqli $conn, int $appointment_id, int $patient_id): ?array
{
    $stmt = mysqli_prepare($conn, 'SELECT * FROM appointments WHERE appointment_id = ? AND patient_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $appointment_id, $patient_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

if ($method === 'GET' && $action === 'bookable_doctors') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT DISTINCT u.user_id, u.f_name, u.l_name, u.email
         FROM access_permissions ap
         JOIN users u ON ap.viewer_user_id = u.user_id
         WHERE ap.patient_id = ? AND u.role = 'doctor'
         ORDER BY u.f_name, u.l_name"
    );
    mysqli_stmt_bind_param($stmt, 'i', $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $doctors = [];
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $doctors[] = [
            'doctor_id' => (int) $row['user_id'],
            'name' => trim($row['f_name'] . ' ' . $row['l_name']),
            'email' => $row['email'],
        ];
    }
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'data' => ['doctors' => $doctors]]);
}

if ($method === 'GET') {
    $stmt = mysqli_prepare(
        $conn,
        'SELECT a.*, u.f_name, u.l_name, f.facility_name
         FROM appointments a
         JOIN users u ON a.doctor_id = u.user_id
         JOIN facilities f ON a.facility_id = f.facility_id
         WHERE a.patient_id = ?
         ORDER BY a.requested_date DESC, a.requested_time DESC'
    );
    mysqli_stmt_bind_param($stmt, 'i', $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $appointments = [];
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $appointments[] = [
            'appointment_id' => (int) $row['appointment_id'],
            'doctor_id' => (int) $row['doctor_id'],
            'doctor_name' => trim($row['f_name'] . ' ' . $row['l_name']),
            'facility_id' => (int) $row['facility_id'],
            'facility_name' => $row['facility_name'],
            'requested_date' => $row['requested_date'],
            'requested_time' => $row['requested_time'],
            'reason' => $row['reason'],
            'status' => $row['status'],
            'alt_date' => $row['alt_date'] ?? null,
            'alt_time' => $row['alt_time'] ?? null,
            'doctor_note' => $row['doctor_note'] ?? null,
            'created_at' => $row['created_at'] ?? null,
        ];
    }
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'data' => ['appointments' => $appointments]]);
}

if ($method === 'POST' && $action === 'accept_reschedule') {
    $input = api_json_input();
    $appointment_id = (int) ($_GET['id'] ?? $input['appointment_id'] ?? 0);
    $appointment = appointment_owned($conn, $appointment_id, $patient_id);
    if (!$appointment) {
        api_error('Appointment not found', 404);
    }
    if (($appointment['status'] ?? '') !== 'rescheduled') {
        api_error('Only rescheduled appointments can be accepted', 422);
    }

    $stmt = mysqli_prepare($conn, "UPDATE appointments SET status = 'accepted' WHERE appointment_id = ? AND patient_id = ?");
    mysqli_stmt_bind_param($stmt, 'ii', $appointment_id, $patient_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Appointment accepted']);
}

if ($method === 'POST') {
    $input = api_json_input();
    $doctor_id = (int) ($input['doctor_id'] ?? 0);
    $facility_id = (int) ($input['facility_id'] ?? 0);
    $requested_date = trim((string) ($input['requested_date'] ?? ''));
    $requested_time = trim((string) ($input['requested_time'] ?? ''));
    $reason = trim((string) ($input['reason'] ?? ''));

    if ($doctor_id <= 0 || $facility_id <= 0 || $requested_date === '' || $requested_time === '') {
        api_error('Doctor, facility, date, and time are required', 422);
    }

    $stmt = mysqli_prepare($conn, 'SELECT permission_id FROM access_permissions WHERE patient_id = ? AND viewer_user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $patient_id, $doctor_id);
    mysqli_stmt_execute($stmt);
    $has_access = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$has_access) {
        api_error('Share your records with this doctor before booking', 403);
    }

    $stmt = mysqli_prepare($conn, "SELECT appointment_id FROM appointments WHERE patient_id = ? AND doctor_id = ? AND requested_date = ? AND status = 'pending' LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'iis', $patient_id, $doctor_id, $requested_date);
    mysqli_stmt_execute($stmt);
    $duplicate = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($duplicate) {
        api_error('You already have a pending appointment with this doctor on this date', 409);
    }

    $stmt = mysqli_prepare($conn, "INSERT INTO appointments (patient_id, doctor_id, facility_id, requested_date, requested_time, reason, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    mysqli_stmt_bind_param($stmt, 'iiisss', $patient_id, $doctor_id, $facility_id, $requested_date, $requested_time, $reason);
    mysqli_stmt_execute($stmt);
    $appointment_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    api_response([
        'success' => true,
        'message' => 'Appointment requested',
        'data' => ['appointment_id' => $appointment_id],
    ]);
}

if ($method === 'DELETE') {
    $input = api_json_input();
    $appointment_id = (int) ($_GET['id'] ?? $input['appointment_id'] ?? 0);
    $appointment = appointment_owned($conn, $appointment_id, $patient_id);
    if (!$appointment) {
        api_error('Appointment not found', 404);
    }
    if (!in_array($appointment['status'] ?? '', ['pending', 'rescheduled'], true)) {
        api_error('Only pending or rescheduled appointments can be canceled', 422);
    }

    $stmt = mysqli_prepare($conn, 'DELETE FROM appointments WHERE appointment_id = ? AND patient_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $appointment_id, $patient_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Appointment canceled']);
}

api_error('Method not allowed', 405);
?>
