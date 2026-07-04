<?php
session_start();
include 'includes/config.php';
require_once 'includes/specialties.php';

$error = '';
$success = '';
$selected_role = $_POST['role'] ?? '';

// Handle registration
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $f_name = mysqli_real_escape_string($conn, trim($_POST['f_name']));
    $l_name = mysqli_real_escape_string($conn, trim($_POST['l_name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    
    // Validate data
    if(empty($f_name) || empty($l_name) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields';
    } 
    // Validate email format
    elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    }
    // Check allowed domain
    elseif(!empty($email)) {
        $allowed_domains = ['gmail.com', 'outlook.com', 'hotmail.com', 'yahoo.com', 'email.com'];
        $email_parts = explode('@', $email);
        $domain = strtolower(end($email_parts));
        
        if(!in_array($domain, $allowed_domains)) {
            $error = 'Please use an email from: gmail.com, outlook.com, hotmail.com';
        }
    }
    
    // Other validations
    if(empty($error) && $password !== $confirm_password) {
        $error = 'Passwords do not match';
    } 
    if(empty($error) && strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    }

    $specialization = '';
    $description = '';
    $availability_slots = [];

    if (empty($error) && $role === 'doctor') {
        $specialization = trim($_POST['specialization'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $days = $_POST['day'] ?? [];
        $starts = $_POST['start_time'] ?? [];
        $ends = $_POST['end_time'] ?? [];
        $slot_count = min(count($days), count($starts), count($ends));

        for ($i = 0; $i < $slot_count; $i++) {
            $day = trim((string) ($days[$i] ?? ''));
            $start = trim((string) ($starts[$i] ?? ''));
            $end = trim((string) ($ends[$i] ?? ''));
            if ($day !== '' && $start !== '' && $end !== '' && $start < $end) {
                $availability_slots[] = ['day' => $day, 'start' => $start, 'end' => $end];
            }
        }

        if ($specialization === '' || !in_array($specialization, get_medical_specialties(), true)) {
            $error = 'Please select a medical specialty';
        } elseif (strlen($description) < 20) {
            $error = 'Please write a short professional description (at least 20 characters)';
        } elseif (count($availability_slots) < 1) {
            $error = 'Please add at least one valid availability time slot';
        }
    }
    
    // If no errors
    if(empty($error)) {
        // Check if email is already registered
        $check_email = "SELECT * FROM users WHERE email = '$email'";
        $result = mysqli_query($conn, $check_email);
        
        if(mysqli_num_rows($result) > 0) {
            $error = 'Email is already registered';
        } else {
            // Get last user_id
          $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            if ($role === 'doctor') {
                $spec_esc = mysqli_real_escape_string($conn, $specialization);
                $desc_esc = mysqli_real_escape_string($conn, $description);
                $insert_query = "INSERT INTO users (f_name, l_name, email, user_password, role, specialization, description)
                    VALUES ('$f_name', '$l_name', '$email', '$hashed_password', 'doctor', '$spec_esc', '$desc_esc')";
            } else {
                $insert_query = "INSERT INTO users (f_name, l_name, email, user_password, role)
                    VALUES ('$f_name', '$l_name', '$email', '$hashed_password', '$role')";
            }

            if(mysqli_query($conn, $insert_query)) {
                if ($role === 'doctor') {
                    $new_user_id = (int) mysqli_insert_id($conn);
                    foreach ($availability_slots as $slot) {
                        $day_esc = mysqli_real_escape_string($conn, $slot['day']);
                        $start_esc = mysqli_real_escape_string($conn, $slot['start']);
                        $end_esc = mysqli_real_escape_string($conn, $slot['end']);
                        mysqli_query(
                            $conn,
                            "INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time)
                             VALUES ($new_user_id, '$day_esc', '$start_esc', '$end_esc')"
                        );
                    }
                }
                $success = 'Account created successfully! You can now login';
                $_POST = array();
                $selected_role = '';
            } else {
                $error = 'An error occurred while creating the account: ' . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - Medi-Connect</title>
    <link rel="stylesheet" href="assets/css/public.css">
    <style>
        #google_translate_element {
            position: fixed;
            top: 10px;
            right: 10px;
            z-index: 9999;
            background: #fff;
            padding: 5px 10px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        .register-box {
            background: #fff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 500px;
        }
        .register-box h2 {
            margin-bottom: 20px;
            text-align: center;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }
        .form-group textarea { min-height: 90px; resize: vertical; }
        #doctor-fields { display: none; margin-top: 10px; padding-top: 15px; border-top: 1px dashed #ddd; }
        .slot-row { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 10px; }
        .btn-add-slot {
            background: #eef2ff; color: #3730a3; border: none; padding: 8px 14px;
            border-radius: 5px; cursor: pointer; font-weight: 600; margin-bottom: 10px;
        }
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #5f27cd;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
        }
        .btn-submit:hover {
            background: #341f97;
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
            animation: slideDown 0.5s ease-out;
        }
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .login-footer {
            text-align: center;
            margin-top: 15px;
        }
        .login-footer a {
            color: #5f27cd;
            text-decoration: none;
            font-weight: bold;
        }
        .login-footer a:hover {
            text-decoration: underline;
        }
        .info-box {
            background: #e7f3fe;
            color: #31708f;
            padding: 10px;
            border-radius: 5px;
            font-size: 0.9rem;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <!-- <div id="google_translate_element"></div>

    <script type="text/javascript">
    function googleTranslateElementInit() {
        new google.translate.TranslateElement(
            {
                pageLanguage: 'en',
                includedLanguages: 'ar,en',
                layout: google.translate.TranslateElement.InlineLayout.SIMPLE
            },
            'google_translate_element'
        );
    }
    </script>
    <script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script> -->

    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="logo">
               <span> 🏥 Medi-Connect</span>
            </a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About Us</a></li>
                <li><a href="index.php#features">Features</a></li>
                <li><a href="login.php" class="btn-login">Login</a></li>
            </ul>
        </div>
    </nav>

    <!-- Register Section -->
    <section class="features" style="padding-top: 60px; padding-bottom: 80px;">
        <div class="container">
            <div class="section-title">
                <h2>Create New Account</h2>
                <p>Join Medi-Connect and start managing your medical records</p>
            </div>

            <div class="register-box" style="margin: 0 auto;">
                
                <?php if($error): ?>
                    <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
                <?php endif; ?>

                <?php if($success): ?>
                    <div class="alert alert-success">
                        ✅ <?php echo $success; ?>
                        <br><br>
                        <a href="login.php" style="color: #155724; text-decoration: underline;">
                            Go to Login Page →
                        </a>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label>👤 First Name</label>
                            <input type="text" name="f_name" required 
                                   placeholder="John"
                                   value="<?php echo isset($_POST['f_name']) ? htmlspecialchars($_POST['f_name']) : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label>👤 Last Name</label>
                            <input type="text" name="l_name" required 
                                   placeholder="Doe"
                                   value="<?php echo isset($_POST['l_name']) ? htmlspecialchars($_POST['l_name']) : ''; ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>📧 Email Address</label>
                        <input type="email" name="email" required 
                               placeholder="example@email.com"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label>🔒 Password</label>
                        <input type="password" name="password" required 
                               placeholder="At least 6 characters">
                    </div>

                    <div class="form-group">
                        <label>🔒 Confirm Password</label>
                        <input type="password" name="confirm_password" required 
                               placeholder="Re-enter password">
                    </div>

                    <div class="form-group">
                        <label>👥 Account Type</label>
                        <select name="role" id="role" required onchange="toggleDoctorFields()">
                            <option value="">Choose account type</option>
                            <option value="patient" <?php echo ($selected_role === 'patient') ? 'selected' : ''; ?>>Patient</option>
                            <option value="doctor" <?php echo ($selected_role === 'doctor') ? 'selected' : ''; ?>>Doctor</option>
                        </select>
                    </div>

                    <div id="doctor-fields">
                        <div class="form-group">
                            <label>🩺 Medical Specialty</label>
                            <select name="specialization">
                                <?php echo render_specialty_options($_POST['specialization'] ?? ''); ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>📖 Short Description</label>
                            <textarea name="description" maxlength="500" placeholder="Briefly describe your experience and expertise..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            <div class="info-box">Visible to patients only after they share records with you.</div>
                        </div>
                        <div class="form-group">
                            <label>🕐 Availability</label>
                            <div id="slots-container">
                                <div class="slot-row">
                                    <select name="day[]">
                                        <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?>
                                            <option value="<?php echo $d; ?>"><?php echo $d; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="time" name="start_time[]">
                                    <input type="time" name="end_time[]">
                                </div>
                            </div>
                            <button type="button" class="btn-add-slot" onclick="addSlot()">+ Add another slot</button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">
                        Create Account
                    </button>
                </form>

                <div class="login-footer">
                    <p>Already have an account? <a href="login.php">Login</a></p>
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
    <script>
        function toggleDoctorFields() {
            const isDoctor = document.getElementById('role').value === 'doctor';
            const block = document.getElementById('doctor-fields');
            block.style.display = isDoctor ? 'block' : 'none';
            block.querySelectorAll('select, textarea, input').forEach(function(el) {
                if (el.name === 'specialization' || el.name === 'description') {
                    el.required = isDoctor;
                }
            });
            block.querySelectorAll('input[type="time"], select[name="day[]"]').forEach(function(el) {
                el.required = isDoctor;
            });
        }
        function addSlot() {
            const container = document.getElementById('slots-container');
            const row = container.firstElementChild.cloneNode(true);
            row.querySelectorAll('input').forEach(function(i) { i.value = ''; });
            container.appendChild(row);
        }
        toggleDoctorFields();
    </script>
</body>
</html>