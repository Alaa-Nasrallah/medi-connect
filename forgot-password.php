<?php
session_start();
include 'includes/config.php';

$error = '';
$success = '';
$reset_link_display = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));

    if (empty($email)) {
        $error = 'Please enter your email address';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } else {
        $result = mysqli_query($conn, "SELECT user_id FROM users WHERE email = '$email'");

        if (mysqli_num_rows($result) > 0) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

            mysqli_query($conn, "UPDATE users SET reset_token = '$token', reset_token_expires = '$expires' WHERE email = '$email'");

            $reset_link_display = "http://localhost/medi-connect/reset-password.php?token=$token";
            $success = 'Reset link generated successfully! (Test mode — link shown below)';
        } else {
            // لا نفصح إذا الإيميل موجود أو لا (أمان)
            $success = 'If this email is registered, a reset link has been generated.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Medi-Connect</title>
    <link rel="stylesheet" href="assets/css/public.css">
    <style>
        .login-box {
            background: #fff;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            max-width: 450px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #333;
        }
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        .form-group input:focus {
            outline: none;
            border-color: #5f27cd;
            box-shadow: 0 0 0 3px rgba(95,39,205,0.1);
        }
        .btn-submit {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #5f27cd 0%, #341f97 100%);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(95,39,205,0.3);
        }
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: bold;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .reset-link-box {
            background: #f0e7ff;
            border: 2px dashed #5f27cd;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
            word-break: break-all;
        }
        .reset-link-box p {
            color: #341f97;
            font-size: 0.85rem;
            margin-bottom: 8px;
            font-weight: 600;
        }
        .reset-link-box a {
            color: #5f27cd;
            font-size: 0.85rem;
            text-decoration: none;
        }
        .reset-link-box a:hover {
            text-decoration: underline;
        }
        .back-link {
            text-align: center;
            margin-top: 18px;
        }
        .back-link a {
            color: #5f27cd;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
        .icon-box {
            text-align: center;
            margin-bottom: 20px;
        }
        .icon-box .icon {
            font-size: 3.5rem;
        }
        .icon-box h3 {
            color: #2C3E50;
            margin-top: 10px;
            font-size: 1.3rem;
        }
        .icon-box p {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-top: 5px;
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">
                <span>🏥 Medi-Connect</span>
            </a>
            <ul class="nav-links">
                <li><a href="login.php" class="btn-login">Login</a></li>
                <li><a href="register.php">Register</a></li>
            </ul>
        </div>
    </nav>

    <section class="features" style="padding-top: 60px; padding-bottom: 80px;">
        <div class="container">
            <div class="login-box" style="margin: 0 auto;">

                <div class="icon-box">
                    <div class="icon">🔐</div>
                    <h3>Forgot Password?</h3>
                    <p>Enter your email and we'll generate a reset link for you</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">✅ <?php echo $success; ?></div>
                    <?php if ($reset_link_display): ?>
                        <div class="reset-link-box">
                            <p>🔗 Your reset link (click to open):</p>
                            <a href="<?php echo $reset_link_display; ?>"><?php echo $reset_link_display; ?></a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (!$success): ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>📧 Email Address</label>
                        <input type="email" name="email" required
                               placeholder="example@gmail.com"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    <button type="submit" class="btn-submit">
                        🔗 Generate Reset Link
                    </button>
                </form>
                <?php endif; ?>

                <div class="back-link">
                    <a href="login.php">← Back to Login</a>
                </div>

            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 Medi-Connect. All Rights Reserved.</p>
        </div>
    </footer>

</body>
</html>