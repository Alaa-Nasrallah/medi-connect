<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../includes/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_error('Method not allowed', 405);
}

$input = api_json_input();
$email = trim((string) ($input['email'] ?? ''));

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    api_error('Please enter a valid email address', 422);
}

$stmt = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE email = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// Always return success to avoid email enumeration.
$response = [
    'success' => true,
    'message' => 'If this email is registered, a reset link has been sent.',
    'data' => [],
];

if (!$user) {
    api_response($response);
}

$token = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

$stmt = mysqli_prepare(
    $conn,
    'UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE user_id = ?'
);
$user_id = (int) $user['user_id'];
mysqli_stmt_bind_param($stmt, 'ssi', $token, $expires, $user_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

$base = rtrim((string) env('RESET_PASSWORD_URL', BASE_URL . 'reset-password.php'), '?');
$resetUrl = $base . (str_contains($base, '?') ? '&' : '?') . 'token=' . urlencode($token);

mailer_password_reset($email, $resetUrl);

if (!mailer_is_enabled() && (bool) env('APP_DEBUG', true)) {
    $flutterReset = (string) env('FLUTTER_RESET_URL', 'http://localhost:8080/?reset_token=');
    $response['data']['reset_url'] = $resetUrl;
    $response['data']['flutter_reset_url'] = rtrim($flutterReset, '?=&') . '=' . urlencode($token);
    $response['message'] = 'Reset link generated (dev mode — open flutter_reset_url or reset_url).';
}

api_response($response);
