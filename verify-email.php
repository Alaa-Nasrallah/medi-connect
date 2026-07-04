<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';

$token = trim((string) ($_GET['token'] ?? ''));
$message = 'Invalid verification link.';
$success = false;

if ($token !== '') {
    $stmt = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE verify_token = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $token);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($user) {
        $user_id = (int) $user['user_id'];
        $stmt = mysqli_prepare(
            $conn,
            'UPDATE users SET is_verified = 1, verify_token = NULL WHERE user_id = ?'
        );
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $success = true;
        $message = 'Your email has been verified. You can now sign in.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email - Medi-Connect</title>
    <style>
        body { font-family: Segoe UI, Arial, sans-serif; background: #f1f5f9; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .card { background: #fff; padding: 32px; border-radius: 16px; max-width: 420px; text-align: center; box-shadow: 0 8px 24px rgba(15,23,42,.08); }
        a { color: #2563eb; font-weight: 600; }
    </style>
</head>
<body>
    <div class="card">
        <h1><?= $success ? 'Verified' : 'Verification failed' ?></h1>
        <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <p><a href="login.php">Go to sign in</a></p>
    </div>
</body>
</html>
