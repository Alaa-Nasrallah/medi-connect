<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_error('Method not allowed', 405);
}

$input = api_json_input();
$f_name = trim((string) ($input['f_name'] ?? ''));
$l_name = trim((string) ($input['l_name'] ?? ''));
$email = trim((string) ($input['email'] ?? ''));
$password = (string) ($input['password'] ?? '');
$confirm_password = (string) ($input['confirm_password'] ?? '');
$role = (string) ($input['role'] ?? 'patient');

$allowed_roles = ['patient', 'doctor', 'facility_admin'];
$allowed_domains = ['gmail.com', 'outlook.com', 'hotmail.com', 'yahoo.com', 'email.com'];

if ($f_name === '' || $l_name === '' || $email === '' || $password === '') {
    api_error('Please fill in all required fields', 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    api_error('Invalid email format', 422);
}

$domain = strtolower(substr(strrchr($email, '@') ?: '', 1));
if (!in_array($domain, $allowed_domains, true)) {
    api_error('Please use an email from: gmail.com, outlook.com, hotmail.com, yahoo.com, email.com', 422);
}

if ($password !== $confirm_password) {
    api_error('Passwords do not match', 422);
}

if (strlen($password) < 6) {
    api_error('Password must be at least 6 characters', 422);
}

if (!in_array($role, $allowed_roles, true)) {
    api_error('Invalid account type', 422);
}

$stmt = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE email = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($existing) {
    api_error('Email is already registered', 409);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$is_verified = MAIL_VERIFICATION_ENABLED ? 0 : 1;
$verify_token = MAIL_VERIFICATION_ENABLED ? bin2hex(random_bytes(32)) : null;

$stmt = mysqli_prepare(
    $conn,
    'INSERT INTO users (f_name, l_name, email, user_password, role, is_verified, verify_token) VALUES (?, ?, ?, ?, ?, ?, ?)'
);
if (!$stmt) {
    api_error('Unable to create account', 500);
}
mysqli_stmt_bind_param($stmt, 'sssssis', $f_name, $l_name, $email, $hash, $role, $is_verified, $verify_token);
$ok = mysqli_stmt_execute($stmt);
$user_id = mysqli_insert_id($conn);
$error = mysqli_error($conn);
mysqli_stmt_close($stmt);

if (!$ok) {
    api_error('An error occurred while creating the account: ' . $error, 500);
}

if (MAIL_VERIFICATION_ENABLED && $verify_token) {
    require_once __DIR__ . '/../../includes/mailer.php';
    $verifyUrl = BASE_URL . 'verify-email.php?token=' . urlencode($verify_token);
    mailer_verification($email, $verifyUrl);
    $message = 'Account created. Please verify your email before signing in.';
} else {
    $message = 'Account created successfully. You can now login.';
}

api_response([
    'success' => true,
    'message' => $message,
    'data' => ['user_id' => $user_id],
]);
?>
