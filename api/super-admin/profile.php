<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ctx = super_admin_require_context($conn);
$admin_id = $ctx['admin_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET') {
    $stmt = mysqli_prepare($conn, 'SELECT user_id, f_name, l_name, email, role FROM users WHERE user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $admin_id);
    mysqli_stmt_execute($stmt);
    $admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];
    mysqli_stmt_close($stmt);

    api_response([
        'success' => true,
        'data' => [
            'profile' => [
                'id' => (int) ($admin['user_id'] ?? $admin_id),
                'f_name' => $admin['f_name'] ?? '',
                'l_name' => $admin['l_name'] ?? '',
                'name' => trim(($admin['f_name'] ?? '') . ' ' . ($admin['l_name'] ?? '')),
                'email' => $admin['email'] ?? '',
                'role' => $admin['role'] ?? 'super_admin',
            ],
        ],
    ]);
}

if ($method === 'POST' && $action === 'change_password') {
    $input = api_json_input();
    $current = (string) ($input['current_password'] ?? '');
    $next = (string) ($input['new_password'] ?? '');

    $stmt = mysqli_prepare($conn, 'SELECT user_password FROM users WHERE user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $admin_id);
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
    mysqli_stmt_bind_param($stmt, 'si', $hash, $admin_id);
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

    $stmt = mysqli_prepare($conn, 'UPDATE users SET f_name = ?, l_name = ?, email = ? WHERE user_id = ?');
    mysqli_stmt_bind_param($stmt, 'sssi', $f_name, $l_name, $email, $admin_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Profile updated']);
}

api_error('Method not allowed', 405);
