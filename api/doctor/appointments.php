<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$user = api_require_user(['doctor']);
$doctor_id = (int) $user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$filter = $_GET['filter'] ?? 'pending';
$action = $_GET['action'] ?? 'list';

function doctor_appointment(mysqli $conn, int $doctor_id, int $appointment_id): ?array
{
    $stmt = mysqli_prepare($conn, 'SELECT * FROM appointments WHERE appointment_id = ? AND doctor_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $appointment_id, $doctor_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

if ($method === 'POST') {
    $appointment_id = (int) ($_GET['id'] ?? 0);
    $appointment = doctor_appointment($conn, $doctor_id, $appointment_id);
    if (!$appointment) {
        api_error('Appointment not found', 404);
    }
    if (($appointment['status'] ?? '') !== 'pending') {
        api_error('Only pending appointments can be updated by the doctor', 422);
    }

    $input = api_json_input();
    if ($action === 'accept') {
        $stmt = mysqli_prepare($conn, "UPDATE appointments SET status = 'accepted', doctor_note = NULL WHERE appointment_id = ? AND doctor_id = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $appointment_id, $doctor_id);
    } elseif ($action === 'reject') {
        $note = trim((string) ($input['doctor_note'] ?? ''));
        $stmt = mysqli_prepare($conn, "UPDATE appointments SET status = 'rejected', doctor_note = ? WHERE appointment_id = ? AND doctor_id = ?");
        mysqli_stmt_bind_param($stmt, 'sii', $note, $appointment_id, $doctor_id);
    } elseif ($action === 'reschedule') {
        $alt_date = trim((string) ($input['alt_date'] ?? ''));
        $alt_time = trim((string) ($input['alt_time'] ?? ''));
        $note = trim((string) ($input['doctor_note'] ?? ''));
        if ($alt_date === '' || $alt_time === '') {
            api_error('Alternative date and time are required', 422);
        }
        $stmt = mysqli_prepare($conn, "UPDATE appointments SET status = 'rescheduled', alt_date = ?, alt_time = ?, doctor_note = ? WHERE appointment_id = ? AND doctor_id = ?");
        mysqli_stmt_bind_param($stmt, 'sssii', $alt_date, $alt_time, $note, $appointment_id, $doctor_id);
    } else {
        api_error('Unknown appointment action', 404);
    }

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    api_response(['success' => true, 'message' => 'Appointment updated']);
}

$where = 'a.doctor_id = ?';
$types = 'i';
$params = [$doctor_id];
if (in_array($filter, ['pending', 'accepted', 'rejected', 'rescheduled'], true)) {
    $where .= ' AND a.status = ?';
    $types .= 's';
    $params[] = $filter;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT a.*, u.f_name, u.l_name, u.email, f.facility_name
     FROM appointments a
     JOIN users u ON a.patient_id = u.user_id
     JOIN facilities f ON a.facility_id = f.facility_id
     WHERE {$where}
     ORDER BY FIELD(a.status, 'pending', 'rescheduled', 'accepted', 'rejected'), a.requested_date ASC, a.requested_time ASC"
);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$appointments = [];
while ($result && $row = mysqli_fetch_assoc($result)) {
    $appointments[] = [
        'appointment_id' => (int) $row['appointment_id'],
        'patient_id' => (int) $row['patient_id'],
        'patient_name' => trim($row['f_name'] . ' ' . $row['l_name']),
        'patient_email' => $row['email'],
        'facility_name' => $row['facility_name'],
        'requested_date' => $row['requested_date'],
        'requested_time' => $row['requested_time'],
        'reason' => $row['reason'],
        'status' => $row['status'],
        'alt_date' => $row['alt_date'] ?? null,
        'alt_time' => $row['alt_time'] ?? null,
        'doctor_note' => $row['doctor_note'] ?? null,
    ];
}
mysqli_stmt_close($stmt);

$counts = ['pending' => 0, 'accepted' => 0, 'rejected' => 0, 'rescheduled' => 0];
$stmt = mysqli_prepare($conn, 'SELECT status, COUNT(*) AS total FROM appointments WHERE doctor_id = ? GROUP BY status');
mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($result && $row = mysqli_fetch_assoc($result)) {
    if (isset($counts[$row['status']])) {
        $counts[$row['status']] = (int) $row['total'];
    }
}
mysqli_stmt_close($stmt);
$counts['all'] = array_sum($counts);

api_response([
    'success' => true,
    'data' => [
        'appointments' => $appointments,
        'counts' => $counts,
    ],
]);
?>
