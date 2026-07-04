<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_error('Method not allowed', 405);
}

$input = api_json_input();
$email = trim((string) ($input['email'] ?? ''));
$password = (string) ($input['password'] ?? '');

if ($email === '' || $password === '') {
    api_error('Please enter email and password', 422);
}

$stmt = mysqli_prepare($conn, 'SELECT * FROM users WHERE email = ? LIMIT 1');
if (!$stmt) {
    api_error('Unable to prepare login request', 500);
}

mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);

if (!$user) {
    api_error('Email not registered', 401);
}

if (isset($user['is_verified']) && (int) $user['is_verified'] === 0) {
    api_error('Please verify your account through the link sent to your email', 403);
}

if (!password_verify($password, $user['user_password'])) {
    api_error('Incorrect password', 401);
}

if (($user['role'] ?? '') === 'facility_admin') {
    $facility_stmt = mysqli_prepare($conn, 'SELECT facility_id FROM facility_admins WHERE user_id = ? LIMIT 1');
    if ($facility_stmt) {
        $user_id = (int) $user['user_id'];
        mysqli_stmt_bind_param($facility_stmt, 'i', $user_id);
        mysqli_stmt_execute($facility_stmt);
        $facility_result = mysqli_stmt_get_result($facility_stmt);
        if ($facility_row = mysqli_fetch_assoc($facility_result)) {
            $user['facility_id'] = (int) $facility_row['facility_id'];
        }
        mysqli_stmt_close($facility_stmt);
    }

    if (!isset($user['facility_id'])) {
        api_error('This user is not associated with any healthcare facility', 403);
    }
}

$token = api_create_token($user);
$name = trim(($user['f_name'] ?? '') . ' ' . ($user['l_name'] ?? ''));

api_response([
    'success' => true,
    'message' => 'Login successful',
    'data' => [
        'token' => $token,
        'user' => [
            'id' => (int) $user['user_id'],
            'name' => $name,
            'email' => $user['email'],
            'role' => $user['role'],
            'facility_id' => isset($user['facility_id']) ? (int) $user['facility_id'] : null,
        ],
    ],
]);
?>
