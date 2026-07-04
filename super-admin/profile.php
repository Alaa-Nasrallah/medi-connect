<?php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'super_admin') {
    header('Location: ../login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Fetch user data
$user = [];
$query = "SELECT * FROM users WHERE user_id = $admin_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

// Handle data update
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $f_name = mysqli_real_escape_string($conn, trim($_POST['f_name']));
    $l_name = mysqli_real_escape_string($conn, trim($_POST['l_name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    
    $update_query = "UPDATE users SET f_name = '$f_name', l_name = '$l_name', email = '$email' WHERE user_id = $admin_id";
    if(mysqli_query($conn, $update_query)) {
        $_SESSION['user_name'] = $f_name . ' ' . $l_name;
        $_SESSION['user_email'] = $email;
        $success = 'Data updated successfully!';
        $user['f_name'] = $f_name;
        $user['l_name'] = $l_name;
        $user['email'] = $email;
    } else {
        $error = 'An error occurred during update';
    }
}

// Handle password change
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    if($current_password !== $user['user_password']) {
        $error = 'Current password is incorrect';
    } elseif($new_password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif(strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $update_query = "UPDATE users SET user_password = '$new_password' WHERE user_id = $admin_id";
        if(mysqli_query($conn, $update_query)) {
            $success = 'Password changed successfully!';
            $user['user_password'] = $new_password;
        } else {
            $error = 'An error occurred while changing password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <title>Profile</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dashboard-container { display: flex; min-height: 100vh; background: #f5f7fa; }
        .sidebar { width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 25px 20px; background: linear-gradient(135deg, #5f27cd 0%, #341f97 100%); color: white; }
        .sidebar-header h2 { font-size: 1.3rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.9rem; opacity: 0.9; }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { padding: 15px 25px; color: #333; text-decoration: none; display: flex; align-items: center; gap: 12px; transition: all 0.3s ease; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: #f3e5ff; color: #5f27cd; border-left-color: #5f27cd; }
        .menu-item .icon { font-size: 1.3rem; }
        .main-content { margin-left: 280px; flex: 1; padding: 30px; }
        .top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
        .logout-btn { background: #E74C3C; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
        .profile-header { background: linear-gradient(135deg, #5f27cd 0%, #341f97 100%); padding: 40px; border-radius: 15px; margin-bottom: 30px; text-align: center; color: white; box-shadow: 0 5px 20px rgba(95, 39, 205, 0.3); }
        .profile-avatar { width: 120px; height: 120px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 3rem; margin: 0 auto 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .profile-header h2 { font-size: 1.8rem; margin-bottom: 5px; }
        .profile-header .role-badge { background: rgba(255,255,255,0.2); padding: 5px 15px; border-radius: 20px; display: inline-block; margin-top: 10px; font-size: 0.9rem; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h3 { color: #2C3E50; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; display: flex; align-items: center; gap: 10px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; }
        .form-group input { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 1rem; transition: all 0.3s ease; }
        .form-group input:focus { border-color: #ea66e8; outline: none; box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1); }
        .btn-submit { background: linear-gradient(135deg, #5f27cd 0%, #341f97 100%); color: white; padding: 12px 30px; border: none; border-radius: 10px; cursor: pointer; font-size: 1rem; font-weight: 600; transition: all 0.3s ease; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(95, 39, 205, 0.3); }
        .btn-password { background: linear-gradient(135deg, #E74C3C 0%, #C0392B 100%); }
        .btn-password:hover { box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3); }
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; text-align: center; font-weight: 600; }
        .alert-success { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }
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
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>👑 Super Admin</h2>
                <p><?php echo $user['f_name'] . ' ' . $user['l_name']; ?></p>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item">
                    <span class="icon">📊</span><span>Dashboard</span>
                </a>
                <a href="manage-users.php" class="menu-item">
                    <span class="icon">👥</span><span>Manage Users</span>
                </a>
                <a href="manage-facilities.php" class="menu-item">
                    <span class="icon">🏥</span><span>Manage Facilities</span>
                </a>
                <a href="all-records.php" class="menu-item">
                    <span class="icon">📋</span><span>All Records</span>
                </a>
                <a href="profile.php" class="menu-item active">
                    <span class="icon">👤</span><span>Profile</span>
                </a>
            </nav>
        </aside>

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

            <div class="profile-header">
                <div class="profile-avatar">👑</div>
                <h2><?php echo $user['f_name'] . ' ' . $user['l_name']; ?></h2>
                <p style="opacity: 0.9; margin-top: 5px;"><?php echo $user['email']; ?></p>
                <div class="role-badge">Super Administrator</div>
            </div>

            <div class="card">
                <h3>
                    <span>📝</span>
                    <span>Update Personal Information</span>
                </h3>
                <form method="POST">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="f_name" required value="<?php echo htmlspecialchars($user['f_name']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="l_name" required value="<?php echo htmlspecialchars($user['l_name']); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                    <button type="submit" name="update_profile" class="btn-submit">
                        💾 Save Changes
                    </button>
                </form>
            </div>

            <div class="card">
                <h3>
                    <span>🔐</span>
                    <span>Change Password</span>
                </h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" required placeholder="Enter current password">
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" required placeholder="Enter new password (at least 6 characters)">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" required placeholder="Re-enter new password">
                    </div>
                    <button type="submit" name="change_password" class="btn-submit btn-password">
                        🔑  Change Password
                    </button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>