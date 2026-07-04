<?php
session_start();
include '../includes/config.php';
require_once '../includes/doctor-helpers.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];
$success = '';
$error = '';

// إضافة صلاحية جديدة
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_permission'])) {
    $viewer_type = mysqli_real_escape_string($conn, $_POST['viewer_type']);
    $permission_type = mysqli_real_escape_string($conn, $_POST['permission_type']);
    
    $viewer_user_id = NULL;
    $viewer_facility_id = NULL;
    
    if($viewer_type == 'doctor') {
        $viewer_user_id = intval($_POST['viewer_user_id']);
    } elseif($viewer_type == 'facility') {
        $viewer_facility_id = intval($_POST['viewer_facility_id']);
    }
    
    // التحقق من عدم وجود صلاحية مسبقة
    $check_query = "SELECT * FROM access_permissions 
                    WHERE patient_id = $patient_id 
                    AND viewer_user_id " . ($viewer_user_id ? "= $viewer_user_id" : "IS NULL") . "
                    AND viewer_facility_id " . ($viewer_facility_id ? "= $viewer_facility_id" : "IS NULL");
    
    $result = mysqli_query($conn, $check_query);
    
    if(mysqli_num_rows($result) > 0) {
        $error = '❌ Permission already exists!';
    } else {
        // الحصول على آخر permission_id
        $get_last = "SELECT MAX(permission_id) as max_id FROM access_permissions";
        $result = mysqli_query($conn, $get_last);
        $row = mysqli_fetch_assoc($result);
        $new_id = ($row['max_id'] ?? 0) + 1;
        
        $query = "INSERT INTO access_permissions (permission_id, patient_id, viewer_user_id, viewer_facility_id, permission_type) 
                  VALUES ($new_id, $patient_id, " . 
                  ($viewer_user_id ? $viewer_user_id : "NULL") . ", " . 
                  ($viewer_facility_id ? $viewer_facility_id : "NULL") . ", '$permission_type')";
        
        if(mysqli_query($conn, $query)) {
            $success = '✅ Permission added successfully!';
        } else {
            $error = '❌ An error occurred: ' . mysqli_error($conn);
        }
    }
}

// حذف صلاحية
if(isset($_GET['revoke']) && is_numeric($_GET['revoke'])) {
    $permission_id = intval($_GET['revoke']);
    $delete_query = "DELETE FROM access_permissions WHERE permission_id = $permission_id AND patient_id = $patient_id";
    if(mysqli_query($conn, $delete_query)) {
        $success = '✅ Permission revoked successfully!';
    }
}

// Doctors with completed professional profiles only
$doctors = [];
$query = "SELECT u.user_id, u.f_name, u.l_name, u.specialization
          FROM users u
          WHERE u.role = 'doctor'
            AND u.specialization IS NOT NULL AND u.specialization != ''
            AND u.description IS NOT NULL AND u.description != ''
            AND EXISTS (SELECT 1 FROM doctor_availability da WHERE da.doctor_id = u.user_id)
          ORDER BY u.f_name";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $doctors[] = $row;
}

// جلب المرافق
$facilities = [];
$query = "SELECT * FROM facilities ORDER BY facility_name";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $facilities[] = $row;
}

// جلب الصلاحيات الحالية
$permissions = [];
$query = "SELECT ap.*, 
                 u.f_name as doctor_fname, u.l_name as doctor_lname,
                 f.facility_name, f.facility_type
          FROM access_permissions ap
          LEFT JOIN users u ON ap.viewer_user_id = u.user_id
          LEFT JOIN facilities f ON ap.viewer_facility_id = f.facility_id
          WHERE ap.patient_id = $patient_id
          ORDER BY ap.permission_id DESC";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $permissions[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Share Records</title>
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
        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h3 { color: #2C3E50; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; font-size: 0.95rem; }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 1rem; transition: all 0.3s ease; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #4A90E2; box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1); }
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; text-align: center; }
        .alert-success { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }
        .permission-card { background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%); padding: 20px; border-radius: 12px; margin-bottom: 15px; border-left: 5px solid #ff9800; transition: all 0.3s ease; }
        .permission-card:hover { transform: translateX(5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .permission-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px; }
        .viewer-name { font-size: 1.2rem; font-weight: 700; color: #e65100; display: flex; align-items: center; gap: 10px; }
        .permission-badge { padding: 6px 15px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .badge-read { background: #bbdefb; color: #0d47a1; }
        .badge-write { background: #c8e6c9; color: #1b5e20; }
        .revoke-btn { background: #E74C3C; color: white; padding: 8px 15px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; transition: all 0.3s ease; }
        .revoke-btn:hover { background: #c0392b; }
        .info-box { background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); padding: 20px; border-radius: 12px; margin-bottom: 25px; border-left: 4px solid #4caf50; }
        .info-box h4 { color: #2e7d32; margin-bottom: 10px; }
        .info-box p { color: #424242; line-height: 1.6; margin: 5px 0; }
        .empty-state { text-align: center; padding: 40px; color: #7f8c8d; }
        .empty-state .icon { font-size: 4rem; opacity: 0.3; margin-bottom: 15px; }
        #viewer-user, #viewer-facility { display: none; }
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
        <?php $patient_active_page = 'share-records'; include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="top-bar">
                <h1>🔗 Share Records</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <?php if($success): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if(isset($_GET['error']) && $_GET['error'] === 'access'): ?>
                <div class="alert alert-error">You can only view a doctor profile after sharing your records with them.</div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="info-box">
                <h4>🔒  Privacy and Security</h4>
                <p>• You can share your medical records with specific doctors or hospitals  </p>
<p>• Reading permission: They can only view your records</p>

<p>• Writing permission: They can view and add new records</p>

<p>• You can revoke permission at any time</p>
            </div>

            <!-- إضافة صلاحية جديدة -->
            <div class="card">
                <h3>Add new Access Permissions  </h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Share with</label>
                        <select name="viewer_type" id="viewer_type" required onchange="toggleViewer()">
                            <option value="">Choose Recipient Type</option>
                            <option value="doctor">👨‍⚕️ Doctor</option>
                            <option value="facility">🏥 Medical Facility</option>
                        </select>
                    </div>

                    <div class="form-group" id="viewer-user">
                        <label>👨‍⚕️ Choose Doctor</label>
                        <select name="viewer_user_id">
                            <option value="">Choose Doctor</option>
                            <?php foreach($doctors as $doctor): ?>
                                <option value="<?php echo $doctor['user_id']; ?>">
                                    Dr. <?php echo htmlspecialchars($doctor['f_name'] . ' ' . $doctor['l_name']); ?>
                                    — <?php echo htmlspecialchars($doctor['specialization']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" id="viewer-facility">
                        <label>🏥 Choose Facility</label>
                        <select name="viewer_facility_id">
                            <option value="">Choose Facility</option>
                            <?php foreach($facilities as $facility): ?>
                                <option value="<?php echo $facility['facility_id']; ?>">
                                    <?php echo $facility['facility_name']; ?> - <?php echo $facility['facility_type']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Permission Type</label>
                        <select name="permission_type" required>
                            <option value="">Choose Permission Type</option>
                            <option value="read">👁️ Read Only (View Records)</option>
                            <option value="write">✏️ Read & Write (View and Add Records)</option>
                        </select>
                    </div>

                    <button type="submit" name="add_permission" class="btn btn-primary" style="padding: 12px 30px;">
                        ➕  Add Permission
                    </button>
                </form>
            </div>

            <!-- الصلاحيات الحالية -->
            <div class="card">
                <h3>🔗  Current Permissions (<?php echo count($permissions); ?>)</h3>
                <?php if(count($permissions) > 0): ?>
                    <?php foreach($permissions as $perm): ?>
                        <div class="permission-card">
                            <div class="permission-header">
                                <div class="viewer-name">
                                    <?php if($perm['viewer_user_id']): ?>
                                        <span>👨‍⚕️</span>
                                        <span>Dr. <?php echo $perm['doctor_fname'] . ' ' . $perm['doctor_lname']; ?></span>
                                    <?php else: ?>
                                        <span>🏥</span>
                                        <span><?php echo $perm['facility_name']; ?> - <?php echo $perm['facility_type']; ?></span>
                                    <?php endif; ?>
                                </div>
                                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                                    <?php if($perm['viewer_user_id']): ?>
                                    <a href="../doctor/view_profile.php?id=<?php echo (int) $perm['viewer_user_id']; ?>"
                                       class="btn btn-sm btn-secondary">
                                        👤 View Profile
                                    </a>
                                    <?php endif; ?>
                                    <span class="permission-badge <?php echo $perm['permission_type'] == 'read' ? 'badge-read' : 'badge-write'; ?>">
                                        <?php echo $perm['permission_type'] == 'read' ? '👁️ Read' : '✏️ Read & Write'; ?>
                                    </span>
                                    <a href="?revoke=<?php echo $perm['permission_id']; ?>" 
                                       class="revoke-btn"
                                       onclick="return confirm('Are you sure you want to revoke this permission?')">
                                        🚫 Cancel
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">🔗</div>
                        <p>You haven't shared your medical records with any doctor or facility yet.</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <script>
        function toggleViewer() {
            const viewerType = document.getElementById('viewer_type').value;
            const viewerUser = document.getElementById('viewer-user');
            const viewerFacility = document.getElementById('viewer-facility');
            
            viewerUser.style.display = 'none';
            viewerFacility.style.display = 'none';
            
            if(viewerType === 'doctor') {
                viewerUser.style.display = 'block';
                viewerUser.querySelector('select').required = true;
                viewerFacility.querySelector('select').required = false;
            } else if(viewerType === 'facility') {
                viewerFacility.style.display = 'block';
                viewerFacility.querySelector('select').required = true;
                viewerUser.querySelector('select').required = false;
            }
        }
    </script>

</body>
</html>