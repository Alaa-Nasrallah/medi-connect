<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_error('Method not allowed', 405);
}

$input = api_json_input();
$token = trim((string) ($input['token'] ?? ''));
$password = (string) ($input['password'] ?? '');
$confirm = (string) ($input['confirm_password'] ?? '');

if ($token === '' || $password === '') {
    api_error('Token and new password are required', 422);
}

if ($password !== $confirm) {
    api_error('Passwords do not match', 422);
}

if (strlen($password) < 6) {
    api_error('Password must be at least 6 characters', 422);
}

$stmt = mysqli_prepare(
    $conn,
    'SELECT user_id FROM users WHERE reset_token = ? AND reset_token_expires > NOW() LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 's', $token);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
    api_error('Invalid or expired reset token', 400);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$user_id = (int) $user['user_id'];

$stmt = mysqli_prepare(
    $conn,
    'UPDATE users SET user_password = ?, reset_token = NULL, reset_token_expires = NULL WHERE user_id = ?'
);
mysqli_stmt_bind_param($stmt, 'si', $hash, $user_id);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if (!$ok) {
    api_error('Could not update password', 500);
}

api_response([
    'success' => true,
    'message' => 'Password updated successfully. You can now sign in.',
]);
