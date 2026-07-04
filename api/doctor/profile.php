<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$token_user = api_require_user(['doctor']);
$doctor_id = (int) $token_user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function doctor_availability_id_column(mysqli $conn): string
{
    $result = mysqli_query($conn, "SHOW COLUMNS FROM doctor_availability LIKE 'availability_id'");
    if ($result && mysqli_num_rows($result) > 0) {
        return 'availability_id';
    }
    return 'id';
}

$availability_id_column = doctor_availability_id_column($conn);

if ($method === 'GET') {
    $stmt = mysqli_prepare($conn, 'SELECT user_id, f_name, l_name, email, role, specialization, description FROM users WHERE user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
    mysqli_stmt_execute($stmt);
    $doctor = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $availability = [];
    $availability_sql = "SELECT {$availability_id_column} AS availability_id, day_of_week, start_time, end_time FROM doctor_availability WHERE doctor_id = ? ORDER BY day_of_week, start_time";
    $stmt = mysqli_prepare($conn, $availability_sql);
    if ($stmt) {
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
    }

    $stats = [
        'patients' => 0,
        'visits' => 0,
        'appointments' => 0,
    ];
    $stmt = mysqli_prepare($conn, 'SELECT COUNT(DISTINCT patient_id) AS total FROM access_permissions WHERE viewer_user_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $stats['patients'] = (int) ($row['total'] ?? 0);

    $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM doctor_visits WHERE doctor_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $stats['visits'] = (int) ($row['total'] ?? 0);

    $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM appointments WHERE doctor_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $stats['appointments'] = (int) ($row['total'] ?? 0);

    api_response([
        'success' => true,
        'data' => [
            'profile' => [
                'id' => (int) ($doctor['user_id'] ?? $doctor_id),
                'f_name' => $doctor['f_name'] ?? '',
                'l_name' => $doctor['l_name'] ?? '',
                'name' => trim(($doctor['f_name'] ?? '') . ' ' . ($doctor['l_name'] ?? '')),
                'email' => $doctor['email'] ?? '',
                'role' => $doctor['role'] ?? 'doctor',
                'specialization' => $doctor['specialization'] ?? '',
                'description' => $doctor['description'] ?? '',
            ],
            'availability' => $availability,
            'stats' => $stats,
        ],
    ]);
}

if ($method === 'POST' && $action === 'change_password') {
    $input = api_json_input();
    $current = (string) ($input['current_password'] ?? '');
    $next = (string) ($input['new_password'] ?? '');
    $stmt = mysqli_prepare($conn, 'SELECT user_password FROM users WHERE user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row || !password_verify($current, $row['user_password'])) {
        api_error('Current password is incorrect', 422);
    }
    if (strlen($next) < 6) {
        api_error('New password must be at least 6 characters', 422);
    }
    $hash = password_hash($next, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, 'UPDATE users SET user_password = ? WHERE user_id = ?');
    mysqli_stmt_bind_param($stmt, 'si', $hash, $doctor_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    api_response(['success' => true, 'message' => 'Password updated']);
}

if ($method === 'POST') {
    $input = api_json_input();
    $f_name = trim((string) ($input['f_name'] ?? ''));
    $l_name = trim((string) ($input['l_name'] ?? ''));
    $email = trim((string) ($input['email'] ?? ''));
    $specialization = trim((string) ($input['specialization'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));

    if ($f_name === '' || $l_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        api_error('Valid first name, last name, and email are required', 422);
    }

    $stmt = mysqli_prepare($conn, 'UPDATE users SET f_name = ?, l_name = ?, email = ?, specialization = ?, description = ? WHERE user_id = ?');
    mysqli_stmt_bind_param($stmt, 'sssssi', $f_name, $l_name, $email, $specialization, $description, $doctor_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Profile updated']);
}

api_error('Method not allowed', 405);
?>
