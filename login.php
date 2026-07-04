<?php
session_start();
include 'includes/config.php';

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = trim($_POST['password']);

    if(empty($email) || empty($password)) {
        $error = 'Please enter email and password';
    } else {
        $query = "SELECT * FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $query);

        if(mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);

            if(isset($user['is_verified']) && $user['is_verified'] == 0) {
                $error = 'Please verify your account through the link sent to your email';
            } else {
                if(password_verify($password, $user['user_password'])) {
                    $_SESSION['user_id']    = $user['user_id'];
                    $_SESSION['user_name']  = $user['f_name'] . ' ' . $user['l_name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['role']       = $user['role'];

                    if($user['role'] == 'facility_admin') {
                        $facility_query  = "SELECT facility_id FROM facility_admins WHERE user_id = " . $user['user_id'] . " LIMIT 1";
                        $facility_result = mysqli_query($conn, $facility_query);
                        if($facility_row = mysqli_fetch_assoc($facility_result)) {
                            $_SESSION['facility_id'] = $facility_row['facility_id'];
                        } else {
                            $error = 'Error: This user is not associated with any healthcare facility';
                            session_destroy();
                        }
                    }

                    if(empty($error)) {
                        switch($user['role']) {
                            case 'patient':
                                header('Location: patient/dashboard.php');
                                break;
                            case 'doctor':
                                header('Location: doctor/dashboard.php');
                                break;
                            case 'admin':
                                header('Location: super-admin/dashboard.php');
                                break;
                            case 'facility_admin':
                                header('Location: facility/dashboard.php');
                                break;
                            case 'super_admin':
                                header('Location: super-admin/dashboard.php');
                                break;
                            default:
                                header('Location: patient/dashboard.php');
                        }
                        exit();
                    }
                } else {
                    $error = 'Incorrect password';
                }
            }
        } else {
            $error = 'Email not registered';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Medi-Connect</title>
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
        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 14px;
        }
        .form-footer a {
            color: #5f27cd;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
        }
        .form-footer a:hover {
            text-decoration: underline;
        }
        .forgot-link {
            text-align: right;
            margin-top: -10px;
            margin-bottom: 15px;
        }
        .forgot-link a {
            color: #5f27cd;
            text-decoration: none;
            font-size: 0.88rem;
        }
        .forgot-link a:hover {
            text-decoration: underline;
        }
        .register-footer {
            text-align: center;
            margin-top: 18px;
            padding-top: 18px;
            border-top: 1px solid #f0f0f0;
        }
        .register-footer a {
            color: #5f27cd;
            text-decoration: none;
            font-weight: bold;
        }
        .register-footer a:hover {
            text-decoration: underline;
        }
        .back-link {
            text-align: center;
            margin-top: 12px;
        }
        .back-link a {
            color: #666;
            text-decoration: none;
            font-size: 0.9rem;
        }
        .back-link a:hover {
            color: #5f27cd;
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
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About Us</a></li>
                <li><a href="index.php#features">Features</a></li>
                <li><a href="register.php" class="btn-login">Create Account</a></li>
            </ul>
        </div>
    </nav>

    <!-- Login Section -->
    <section class="features" style="padding-top: 60px; padding-bottom: 80px;">
        <div class="container">
            <div class="section-title">
                <h2>Login</h2>
                <p>Sign in to your account</p>
            </div>

            <div class="login-box" style="margin: 0 auto;">

                <?php if($error): ?>
                    <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
                <?php endif; ?>

                <?php if($success): ?>
                    <div class="alert alert-success">✅ <?php echo $success; ?></div>
                <?php endif; ?>

                <form method="POST" action="" style="margin-top: 20px;">
                    <div class="form-group">
                        <label>📧 Email Address</label>
                        <input type="email" name="email" required
                               placeholder="example@email.com"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>🔒 Password</label>
                        <input type="password" name="password" required
                               placeholder="Enter your password">
                    </div>

                    <!-- Forgot password link -->
                    <div class="forgot-link">
                        <a href="forgot-password.php">Forgot your password?</a>
                    </div>

                    <button type="submit" class="btn-submit">
                        Login
                    </button>
                </form>

                <div class="register-footer">
                    <p>Don't have an account? <a href="register.php">Register Now</a></p>
                </div>

                <div class="back-link">
                    <a href="index.php">← Back to Home</a>
                </div>

            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-links">
                <a href="index.php">Home</a>
                <a href="about.php">About Us</a>
                <a href="index.php#features">Features</a>
                <a href="login.php">Login</a>
                <a href="register.php">Create Account</a>
            </div>
            <p>&copy; 2025 Medi-Connect. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>