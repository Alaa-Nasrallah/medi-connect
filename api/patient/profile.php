<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$token_user = api_require_user(['patient']);
$patient_id = (int) $token_user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function profile_load_user(mysqli $conn, int $patient_id): ?array
{
    $stmt = mysqli_prepare($conn, 'SELECT user_id, f_name, l_name, email, role, user_password FROM users WHERE user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $patient_id);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $user ?: null;
}

function profile_stats(mysqli $conn, int $patient_id): array
{
    $queries = [
        'records' => 'SELECT COUNT(*) AS total FROM medical_records WHERE patient_id = ?',
        'readings' => 'SELECT COUNT(*) AS total FROM health_readings WHERE patient_id = ?',
        'medications' => 'SELECT COUNT(*) AS total FROM medications WHERE patient_id = ?',
        'visits' => 'SELECT COUNT(*) AS total FROM doctor_visits WHERE patient_id = ?',
    ];

    $stats = [];
    foreach ($queries as $key => $sql) {
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $patient_id);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        $stats[$key] = (int) ($row['total'] ?? 0);
    }
    return $stats;
}

if ($method === 'GET') {
    $user = profile_load_user($conn, $patient_id);
    if (!$user) {
        api_error('Profile not found', 404);
    }

    api_response([
        'success' => true,
        'data' => [
            'profile' => [
                'id' => (int) $user['user_id'],
                'f_name' => $user['f_name'],
                'l_name' => $user['l_name'],
                'name' => trim($user['f_name'] . ' ' . $user['l_name']),
                'email' => $user['email'],
                'role' => $user['role'],
            ],
            'stats' => profile_stats($conn, $patient_id),
        ],
    ]);
}

if ($method === 'POST' && $action === 'change_password') {
    $input = api_json_input();
    $current_password = (string) ($input['current_password'] ?? '');
    $new_password = (string) ($input['new_password'] ?? '');
    $user = profile_load_user($conn, $patient_id);

    if (!$user || !password_verify($current_password, $user['user_password'])) {
        api_error('Current password is incorrect', 422);
    }
    if (strlen($new_password) < 6) {
        api_error('New password must be at least 6 characters', 422);
    }

    $hash = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, 'UPDATE users SET user_password = ? WHERE user_id = ?');
    mysqli_stmt_bind_param($stmt, 'si', $hash, $patient_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Password updated']);
}

if ($method === 'POST') {
    $input = api_json_input();
    $f_name = trim((string) ($input['f_name'] ?? ''));
    $l_name = trim((string) ($input['l_name'] ?? ''));
    $email = trim((string) ($input['email'] ?? ''));

    if ($f_name === '' || $l_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        api_error('Valid first name, last name, and email are required', 422);
    }

    $stmt = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE email = ? AND user_id != ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'si', $email, $patient_id);
    mysqli_stmt_execute($stmt);
    $duplicate = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($duplicate) {
        api_error('Email is already used by another account', 409);
    }

    $stmt = mysqli_prepare($conn, 'UPDATE users SET f_name = ?, l_name = ?, email = ? WHERE user_id = ?');
    mysqli_stmt_bind_param($stmt, 'sssi', $f_name, $l_name, $email, $patient_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Profile updated']);
}

api_error('Method not allowed', 405);
?>
