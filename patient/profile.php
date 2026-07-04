<?php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];
$success = '';
$error = '';

// جلب بيانات المستخدم
$user = [];
$query = "SELECT * FROM users WHERE user_id = $patient_id";
$result = mysqli_query($conn, $query);
if($row = mysqli_fetch_assoc($result)) {
    $user = $row;
}

// تحديث البيانات الشخصية
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $f_name = mysqli_real_escape_string($conn, trim($_POST['f_name']));
    $l_name = mysqli_real_escape_string($conn, trim($_POST['l_name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    
    // التحقق من أن البريد غير مستخدم من قبل مستخدم آخر
    $check_email = "SELECT * FROM users WHERE email = '$email' AND user_id != $patient_id";
    $result = mysqli_query($conn, $check_email);
    
    if(mysqli_num_rows($result) > 0) {
        $error = '❌ The email is already used by another user';
    } else {
        $update_query = "UPDATE users SET f_name = '$f_name', l_name = '$l_name', email = '$email' WHERE user_id = $patient_id";
        
        if(mysqli_query($conn, $update_query)) {
            $_SESSION['user_name'] = $f_name . ' ' . $l_name;
            $_SESSION['user_email'] = $email;
            $success = 'Data updated successfully!';
            $user['f_name'] = $f_name;
            $user['l_name'] = $l_name;
            $user['email'] = $email;
        } else {
            $error = 'An error occurred: ' . mysqli_error($conn);
        }
    }
}

// تغيير كلمة المرور
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    if($current_password !== $user['user_password']) {
        $error = '❌ Current password is incorrect';
    } elseif($new_password !== $confirm_password) {
        $error = '❌ New passwords do not match';
    } elseif(strlen($new_password) < 6) {
        $error = '❌ Password must be at least 6 characters long';
    } else {
        $update_query = "UPDATE users SET user_password = '$new_password' WHERE user_id = $patient_id";
        
        if(mysqli_query($conn, $update_query)) {
            $success = '✅ Password changed successfully!';
            $user['user_password'] = $new_password;
        } else {
            $error = '❌ An error occurred: ' . mysqli_error($conn);
        }
    }
}

// Statistics المستخدم
$stats = [
    'total_records' => 0,
    'total_readings' => 0,
    'total_medications' => 0,
    'total_visits' => 0
];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM medical_records WHERE patient_id = $patient_id");
if($row = mysqli_fetch_assoc($result)) $stats['total_records'] = $row['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM health_readings WHERE patient_id = $patient_id");
if($row = mysqli_fetch_assoc($result)) $stats['total_readings'] = $row['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM medications WHERE patient_id = $patient_id");
if($row = mysqli_fetch_assoc($result)) $stats['total_medications'] = $row['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM doctor_visits WHERE patient_id = $patient_id");
if($row = mysqli_fetch_assoc($result)) $stats['total_visits'] = $row['total'];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dashboard-container { display: flex; min-height: 100vh; background: #f5f7fa; }
        .sidebar { width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 25px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .sidebar-header h2 { font-size: 1.3rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.9rem; opacity: 0.9; }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { padding: 15px 25px; color: #333; text-decoration: none; display: flex; align-items: center; gap: 12px; transition: all 0.3s ease; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: #f0f4ff; color: #4A90E2; border-left-color: #4A90E2; }
        .menu-item .icon { font-size: 1.3rem; }
        .main-content { margin-left: 280px; flex: 1; padding: 30px; }
        .top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
        .logout-btn { background: #E74C3C; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; transition: all 0.3s ease; }
        .logout-btn:hover { background: #c0392b; }
        .profile-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px; border-radius: 15px; margin-bottom: 30px; text-align: center; color: white; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .profile-avatar { width: 120px; height: 120px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 3rem; margin: 0 auto 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .profile-name { font-size: 2rem; font-weight: 700; margin-bottom: 10px; }
        .profile-email { font-size: 1.1rem; opacity: 0.9; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 12px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card .icon { font-size: 2.5rem; margin-bottom: 10px; }
        .stat-card h3 { font-size: 2rem; color: #2C3E50; margin-bottom: 5px; }
        .stat-card p { color: #7f8c8d; font-size: 0.9rem; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h3 { color: #2C3E50; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; font-size: 0.95rem; }
        .form-group input { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 1rem; transition: all 0.3s ease; }
        .form-group input:focus { outline: none; border-color: #4A90E2; box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1); }
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; text-align: center; }
        .alert-success { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }
        .info-item { display: flex; justify-content: space-between; padding: 15px; background: #f8f9fa; border-radius: 8px; margin-bottom: 10px; }
        .info-label { color: #666; font-weight: 600; }
        .info-value { color: #2C3E50; font-weight: 500; }
         #google_translate_element {
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 9999;
            background: #fff;
            padding: 5px 10px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);}
    </style>
</head>
<body>


    <div class="dashboard-container">
        <?php $patient_active_page = 'profile'; include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="top-bar">
                <h1>👤 Profile</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <?php if($success): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-avatar">👤</div>
                <div class="profile-name"><?php echo $user['f_name'] . ' ' . $user['l_name']; ?></div>
                <div class="profile-email">📧 <?php echo $user['email']; ?></div>
            </div>

        

            <!-- Account Info -->
            <div class="card">
                <h3>User Information</h3>
                <div class="info-item">
                    <span class="info-label">🆔 User ID</span>
                    <span class="info-value">#<?php echo $user['user_id']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">👤 Full Name</span>
                    <span class="info-value"><?php echo $user['f_name'] . ' ' . $user['l_name']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">📧 Email Address</span>
                    <span class="info-value"><?php echo $user['email']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">🎭 Account Type</span>
                    <span class="info-value">
                        <?php 
                        if($user['role'] == 'patient') echo 'Patient';
                        elseif($user['role'] == 'doctor') echo 'Doctor';
                        elseif($user['role'] == 'nurse') echo 'Nurse';
                        elseif($user['role'] == 'admin') echo 'Admin';
                        ?>
                    </span>
                </div>
            </div>

            <!-- Update Profile -->
            <div class="card">
                <h3>Update Personal Information</h3>
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>👤 First Name</label>
                            <input type="text" name="f_name" required value="<?php echo htmlspecialchars($user['f_name']); ?>">
                        </div>
                        <div class="form-group">
                            <label>👤 Last Name</label>
                            <input type="text" name="l_name" required value="<?php echo htmlspecialchars($user['l_name']); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>📧 Email Address</label>
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary" style="padding: 12px 30px;">
                        💾 Save Changes
                    </button>
                </form>
            </div>

            <!-- Change Password -->
            <div class="card">
                <h3>Change Password</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>🔒 Current Password</label>
                        <input type="password" name="current_password" required placeholder="••••••••">
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>🔐 New Password</label>
                            <input type="password" name="new_password" required placeholder="At least 6 characters">
                        </div>
                        <div class="form-group">
                            <label>🔐 Confirm Password</label>
                            <input type="password" name="confirm_password" required placeholder="Re-enter password">
                        </div>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-primary" style="padding: 12px 30px; background: linear-gradient(135deg, #E74C3C 0%, #c0392b 100%);">
                        🔑 Change Password
                    </button>
                </form>
            </div>

        </main>
    </div>

</body>
</html>