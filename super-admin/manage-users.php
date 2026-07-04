<?php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'super_admin') {
    header('Location: ../login.php');
    exit();
}

$admin_name = $_SESSION['user_name'];
$message = "";

/* =========================
   ADD USER
========================= */
if(isset($_POST['add_user'])) {

    $f_name = mysqli_real_escape_string($conn, $_POST['f_name']);
    $l_name = mysqli_real_escape_string($conn, $_POST['l_name']);
    $email  = mysqli_real_escape_string($conn, $_POST['email']);
    $role   = $_POST['role'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $res = mysqli_query($conn, "SELECT MAX(user_id) AS max_id FROM users");
    $row = mysqli_fetch_assoc($res);
    $new_user_id = ($row['max_id'] ?? 0) + 1;

    $insert = "
        INSERT INTO users (user_id, f_name, l_name, email, user_password, role)
        VALUES ('$new_user_id', '$f_name', '$l_name', '$email', '$password', '$role')
    ";

    if(mysqli_query($conn, $insert)) {
        $message = "✅ User added successfully";
    } else {
        $message = "❌ Error during addition";
    }
}

/* =========================
   DELETE USER
========================= */
if(isset($_GET['delete_id'])) {

    $delete_id = (int) $_GET['delete_id'];

    $check = mysqli_query($conn, "SELECT role FROM users WHERE user_id = $delete_id");
    $row = mysqli_fetch_assoc($check);

    if($row && $row['role'] != 'super_admin') {
        mysqli_query($conn, "DELETE FROM users WHERE user_id = $delete_id");
        $message = "🗑️ User deleted";
    } else {
        $message = "❌ Cannot delete Super Admin";
    }
}

/* =========================
   FETCH USERS WITH FACILITY INFO
========================= */
$users = [];
$query = "
    SELECT 
        u.*,
        f.facility_name,
        f.facility_type
    FROM users u
    LEFT JOIN facility_admins fa ON u.user_id = fa.user_id
    LEFT JOIN facilities f ON fa.facility_id = f.facility_id
    ORDER BY u.user_id DESC
";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $users[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
<meta charset="UTF-8">
<title>Manage Users</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.dashboard-container{display:flex;min-height:100vh;background:#f5f7fa}
.sidebar{width:280px;background:white;position:fixed;height:100vh;box-shadow:2px 0 10px rgba(0,0,0,.1);overflow-y:auto}
.sidebar-header{padding:25px;background:linear-gradient(135deg,#5f27cd,#341f97);color:white}
.sidebar-menu a{display:flex;gap:10px;padding:15px 25px;color:#333;text-decoration:none}
.sidebar-menu a:hover,.sidebar-menu a.active{background:#f3e5ff;color:#5f27cd;border-left:4px solid #5f27cd}
.main-content{margin-left:280px;padding:30px;width:100%}
.top-bar{background:white;padding:20px 30px;border-radius:15px;display:flex;justify-content:space-between;margin-bottom:30px}
.box{background:white;padding:25px;border-radius:15px;margin-bottom:30px;box-shadow:0 2px 10px rgba(0,0,0,.05)}
input,select{width:100%;padding:10px;margin:8px 0;border:2px solid #e0e0e0;border-radius:8px}
button{background:#5f27cd;color:white;padding:10px 20px;border:none;border-radius:8px;cursor:pointer;margin-bottom:20px}
button:hover{background:#341f97}
table{width:100%;border-collapse:collapse}
th{background:#5f27cd;color:white;padding:12px;text-align:left}
td{padding:12px;border-bottom:1px solid #eee;text-align:left}
.msg{margin-bottom:15px;font-weight:bold;padding:15px;border-radius:8px;background:#d4edda;color:#155724}
.facility-badge{
    display:inline-block;
    background:#e3f2fd;
    color:#1976d2;
    padding:4px 12px;
    border-radius:12px;
    font-size:0.85rem;
    margin-left:8px;
    font-weight:600;
}
.role-cell{
    display:flex;
    align-items:center;
    gap:8px;
}
.no-facility{
    color:#999;
    font-style:italic;
    font-size:0.9rem;
}
#google_translate_element {
    position: fixed;
    top: 10px;
    left: 10px;
    z-index: 9999;
    background: #fff;
    padding: 5px 10px;
    border-radius: 5px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}
</style>
</head>

<body>

<div class="dashboard-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>👑 Super Admin</h2>
            <p><?php echo $admin_name; ?></p>
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
            <a href="manage-users.php" class="menu-item active"><span class="icon">👥</span><span>Manage Users</span></a>
            <a href="manage-facilities.php" class="menu-item"><span class="icon">🏥</span><span>Manage Facilities</span></a>
            <a href="all-records.php" class="menu-item"><span class="icon">📋</span><span>All Records</span></a>
            <a href="profile.php" class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
        </nav>
    </aside>

<!-- MAIN -->
<main class="main-content">

<div class="top-bar">
    <h1>👥 Manage Users</h1>
    <a href="../logout.php" style="color:red;text-decoration:none;font-weight:600;">Logout</a>
</div>

<?php if($message): ?>
    <div class="msg"><?php echo $message; ?></div>
<?php endif; ?>

<button onclick="toggleAddUser()">➕ Add New User</button>

<!-- ADD USER FORM -->
<div class="box" id="addUserBox" style="display:none;">
    <h3>➕ Add New User</h3>
    <form method="POST">
        <input type="text" name="f_name" placeholder="First Name" required>
        <input type="text" name="l_name" placeholder="Last Name" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>

        <select name="role" required>
            <option value="">-- Choose Type --</option>
            <option value="patient">Patient</option>
            <option value="doctor">Doctor</option>
            <option value="facility_admin">Facility Admin</option>
            <option value="super_admin">Super Admin</option>
        </select>

        <button type="submit" name="add_user">Add User</button>
    </form>
</div>

<!-- USERS TABLE -->
<div class="box">
<h3>📋 Users List (<?php echo count($users); ?>)</h3>
<table>
<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Role & Facility</th>
<th>Action</th>
</tr>

<?php foreach($users as $user): ?>
<tr>
<td><?php echo $user['user_id']; ?></td>
<td><?php echo $user['f_name'].' '.$user['l_name']; ?></td>
<td><?php echo $user['email']; ?></td>
<td>
    <div class="role-cell">
        <span><?php echo $user['role']; ?></span>
        <?php if($user['role'] == 'facility_admin'): ?>
            <?php if($user['facility_name']): ?>
                <span class="facility-badge">
                    🏥 <?php echo $user['facility_name']; ?>
                </span>
            <?php else: ?>
                <span class="no-facility">(Not linked to facility)</span>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</td>
<td>
<?php if($user['role'] != 'super_admin'): ?>
<a href="?delete_id=<?php echo $user['user_id']; ?>"
   onclick="return confirm('Are you sure you want to delete?');"
   style="color:red;text-decoration:none;font-weight:600;">🗑️ Delete</a>
<?php else: ?> 
<span style="color:#999;">—</span>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</table>
</div>

</main>
</div>

<script>
function toggleAddUser(){
    const box = document.getElementById('addUserBox');
    box.style.display = box.style.display === 'none' ? 'block' : 'none';
}
</script>

</body>
</html>