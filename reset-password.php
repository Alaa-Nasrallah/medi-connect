<?php
session_start();
include 'includes/config.php';

$error = '';
$success = '';
$token = isset($_GET['token']) ? mysqli_real_escape_string($conn, trim($_GET['token'])) : '';
$valid_token = false;
$user_id = null;

// تحقق من الـ token
if (!empty($token)) {
    $result = mysqli_query($conn, "SELECT user_id FROM users WHERE reset_token = '$token' AND reset_token_expires > NOW()");
    if (mysqli_num_rows($result) > 0) {
        $valid_token = true;
        $row = mysqli_fetch_assoc($result);
        $user_id = $row['user_id'];
    }
}

// معالجة الفورم
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['token'])) {
    $post_token = mysqli_real_escape_string($conn, trim($_POST['token']));
    $new_password = trim($_POST['new_password']);
    $confirm = trim($_POST['confirm_password']);

    // تحقق مرة ثانية من الـ token
    $check = mysqli_query($conn, "SELECT user_id FROM users WHERE reset_token = '$post_token' AND reset_token_expires > NOW()");
    if (mysqli_num_rows($check) == 0) {
        $error = 'Invalid or expired reset link. Please request a new one.';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($new_password !== $confirm) {
        $error = 'Passwords do not match';
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE users SET user_password = '$hashed', reset_token = NULL, reset_token_expires = NULL WHERE reset_token = '$post_token'");
        $success = 'Password changed successfully! You can now login.';
        $valid_token = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Medi-Connect</title>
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
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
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
        .password-strength {
            margin-top: 6px;
            height: 4px;
            border-radius: 2px;
            background: #e0e0e0;
            overflow: hidden;
        }
        .password-strength-bar {
            height: 100%;
            border-radius: 2px;
            transition: width 0.3s, background 0.3s;
            width: 0%;
        }
        .strength-text {
            font-size: 0.8rem;
            margin-top: 4px;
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
            </ul>
        </div>
    </nav>

    <section class="features" style="padding-top: 60px; padding-bottom: 80px;">
        <div class="container">
            <div class="login-box" style="margin: 0 auto;">

                <div class="icon-box">
                    <div class="icon">🔑</div>
                    <h3>Reset Password</h3>
                    <p>Enter your new password below</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        ✅ <?php echo $success; ?>
                        <br><br>
                        <a href="login.php" style="color: #155724; font-weight: bold; text-decoration: underline;">
                            Go to Login →
                        </a>
                    </div>

                <?php elseif (!$valid_token && !$success): ?>
                    <div class="alert alert-warning">
                        ⚠️ This reset link is <strong>invalid or expired</strong>.
                        <br><br>
                        <a href="forgot-password.php" style="color: #856404; font-weight: bold;">
                            Request a new reset link →
                        </a>
                    </div>

                <?php elseif ($valid_token): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                        <div class="form-group">
                            <label>🔒 New Password</label>
                            <input type="password" name="new_password" id="new_password" required
                                   placeholder="At least 6 characters"
                                   oninput="checkStrength(this.value)">
                            <div class="password-strength">
                                <div class="password-strength-bar" id="strength-bar"></div>
                            </div>
                            <div class="strength-text" id="strength-text" style="color: #999;"></div>
                        </div>

                        <div class="form-group">
                            <label>🔒 Confirm New Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" required
                                   placeholder="Re-enter new password"
                                   oninput="checkMatch()">
                            <div class="strength-text" id="match-text" style="color: #999;"></div>
                        </div>

                        <button type="submit" class="btn-submit">
                            ✅ Save New Password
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

    <script>
        function checkStrength(val) {
            const bar = document.getElementById('strength-bar');
            const txt = document.getElementById('strength-text');
            if (val.length === 0) { bar.style.width = '0%'; txt.textContent = ''; return; }
            let score = 0;
            if (val.length >= 6) score++;
            if (val.length >= 10) score++;
            if (/[A-Z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;
            const levels = [
                { w: '20%', c: '#e74c3c', t: 'Very weak' },
                { w: '40%', c: '#e67e22', t: 'Weak' },
                { w: '60%', c: '#f1c40f', t: 'Fair' },
                { w: '80%', c: '#2ecc71', t: 'Strong' },
                { w: '100%', c: '#27ae60', t: 'Very strong' }
            ];
            const lvl = levels[Math.min(score - 1, 4)] || levels[0];
            bar.style.width = lvl.w;
            bar.style.background = lvl.c;
            txt.textContent = lvl.t;
            txt.style.color = lvl.c;
        }

        function checkMatch() {
            const p1 = document.getElementById('new_password').value;
            const p2 = document.getElementById('confirm_password').value;
            const txt = document.getElementById('match-text');
            if (p2.length === 0) { txt.textContent = ''; return; }
            if (p1 === p2) {
                txt.textContent = '✓ Passwords match';
                txt.style.color = '#27ae60';
            } else {
                txt.textContent = '✗ Passwords do not match';
                txt.style.color = '#e74c3c';
            }
        }
    </script>

</body>
</html>