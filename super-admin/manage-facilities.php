<?php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'super_admin') {
    header('Location: ../login.php');
    exit();
}

$admin_name = $_SESSION['user_name'];
$success = '';
$error = '';

// Handle adding new facility
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_facility'])) {
    $facility_name = mysqli_real_escape_string($conn, trim($_POST['facility_name']));
    $facility_type = mysqli_real_escape_string($conn, $_POST['facility_type']);
    $address = mysqli_real_escape_string($conn, trim($_POST['address']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    
    if(empty($facility_name) || empty($facility_type)) {
        $error = 'Please enter facility name and type';
    } else {
        $insert_query = "INSERT INTO facilities (facility_name, facility_type, address, phone) 
                        VALUES ('$facility_name', '$facility_type', '$address', '$phone')";
        if(mysqli_query($conn, $insert_query)) {
            $success = 'Facility added successfully!';
        } else {
            $error = 'An error occurred while adding facility';
        }
    }
}

// Handle deleting facility
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_facility'])) {
    $facility_id = intval($_POST['facility_id']);
    
    // Delete all linked admins first
    mysqli_query($conn, "DELETE FROM facility_admins WHERE facility_id = $facility_id");
    
    // Delete facility
    $delete_query = "DELETE FROM facilities WHERE facility_id = $facility_id";
    if(mysqli_query($conn, $delete_query)) {
        $success = 'Facility deleted successfully!';
    } else {
        $error = 'An error occurred while deleting facility';
    }
}

// Handle adding new admin
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_admin'])) {
    $facility_id = intval($_POST['facility_id']);
    $user_id = intval($_POST['user_id']);
    
    // Verify user is facility_admin
    $check_query = "SELECT role FROM users WHERE user_id = $user_id";
    $check_result = mysqli_query($conn, $check_query);
    $user_data = mysqli_fetch_assoc($check_result);
    
    if($user_data && $user_data['role'] == 'facility_admin') {
        // Check admin doesn't already exist
        $check_existing = "SELECT * FROM facility_admins WHERE user_id = $user_id AND facility_id = $facility_id";
        $existing_result = mysqli_query($conn, $check_existing);
        
        if(mysqli_num_rows($existing_result) > 0) {
            $error = 'This admin is already added to this facility!';
        } else {
            // Add new admin
            $insert_query = "INSERT INTO facility_admins (user_id, facility_id) VALUES ($user_id, $facility_id)";
            if(mysqli_query($conn, $insert_query)) {
                $success = 'Admin added successfully!';
            } else {
                $error = 'An error occurred while adding admin';
            }
        }
    } else {
        $error = 'Selected user is not a facility_admin';
    }
}

// Handle removing admin from facility
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['remove_admin'])) {
    $facility_id = intval($_POST['facility_id']);
    $user_id = intval($_POST['user_id']);
    
    $delete_query = "DELETE FROM facility_admins WHERE user_id = $user_id AND facility_id = $facility_id";
    if(mysqli_query($conn, $delete_query)) {
        $success = 'Admin removed successfully!';
    } else {
        $error = 'An error occurred while removing admin';
    }
}

// Fetch all facilities with their admins
$facilities = [];
$query = "SELECT f.*, 
          (SELECT COUNT(*) FROM medical_records WHERE facility_id = f.facility_id) as records_count,
          (SELECT COUNT(*) FROM facility_admins WHERE facility_id = f.facility_id) as admins_count
          FROM facilities f
          ORDER BY f.facility_id DESC";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    // جلب قائمة المدراء لهذه المنشأة
    $facility_id = $row['facility_id'];
    $admins_query = "SELECT u.user_id, u.f_name, u.l_name, u.email 
                     FROM facility_admins fa 
                     JOIN users u ON fa.user_id = u.user_id 
                     WHERE fa.facility_id = $facility_id";
    $admins_result = mysqli_query($conn, $admins_query);
    $admins = [];
    while($admin = mysqli_fetch_assoc($admins_result)) {
        $admins[] = $admin;
    }
    $row['admins'] = $admins;
    $facilities[] = $row;
}

// جلب كل مديري المنشآت المتاحين
$available_admins = [];
$query = "SELECT user_id, f_name, l_name, email FROM users WHERE role = 'facility_admin' ORDER BY f_name";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $available_admins[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <title>Manage Facilities</title>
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
        .add-btn { background: linear-gradient(135deg, #5f27cd 0%, #341f97 100%); color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block; margin-bottom: 20px; }
        .facilities-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); gap: 20px; }
        .facility-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 5px solid #5f27cd; position: relative; }
        .facility-card h3 { color: #2C3E50; margin-bottom: 15px; }
        .facility-card p { color: #666; margin: 8px 0; font-size: 0.95rem; }
        .admins-section { margin: 15px 0; padding: 15px; background: #f8f9fa; border-radius: 10px; }
        .admins-section h4 { color: #2C3E50; font-size: 1rem; margin-bottom: 10px; }
        .admin-item { display: flex; justify-content: space-between; align-items: center; padding: 8px 12px; background: white; border-radius: 8px; margin-bottom: 8px; }
        .admin-item-info { flex: 1; }
        .admin-item-info strong { color: #5f27cd; }
        .admin-item-info small { display: block; color: #999; font-size: 0.85rem; }
        .btn-remove-admin { background: #e74c3c; color: white; padding: 5px 10px; border: none; border-radius: 5px; cursor: pointer; font-size: 0.85rem; }
        .no-admins { color: #e74c3c; font-style: italic; font-size: 0.9rem; }
        .card-actions { display: flex; gap: 10px; margin-top: 15px; padding-top: 15px; border-top: 2px solid #f0f0f0; }
        .btn-add-admin { background: #27ae60; color: white; padding: 8px 15px; border: none; border-radius: 8px; cursor: pointer; font-size: 0.9rem; flex: 1; }
        .btn-delete { background: #e74c3c; color: white; padding: 8px 15px; border: none; border-radius: 8px; cursor: pointer; font-size: 0.9rem; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal.show { display: flex; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 30px; border-radius: 15px; width: 90%; max-width: 500px; max-height: 80vh; overflow-y: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-header h3 { color: #2C3E50; }
        .close-btn { background: #e74c3c; color: white; border: none; padding: 5px 15px; border-radius: 5px; cursor: pointer; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 1rem; }
        .btn-submit { background: linear-gradient(135deg, #5f27cd 0%, #341f97 100%); color: white; padding: 12px 30px; border: none; border-radius: 10px; cursor: pointer; font-size: 1rem; font-weight: 600; width: 100%; }
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; text-align: center; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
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
                <p><?php echo $admin_name; ?></p>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
                <a href="manage-users.php" class="menu-item"><span class="icon">👥</span><span>Manage Users</span></a>
                <a href="manage-facilities.php" class="menu-item active"><span class="icon">🏥</span><span>Manage Facilities</span></a>
                <a href="all-records.php" class="menu-item"><span class="icon">📋</span><span>All Records</span></a>
                <a href="profile.php" class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
            </nav>
        </aside>
        <main class="main-content">
            <div class="top-bar">
                <h1>🏥 Manage Medical Facilities (<?php echo count($facilities); ?>)</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <?php if($success): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <button onclick="openAddModal()" class="add-btn">➕ Add New Facility</button>

            <div class="facilities-grid">
                <?php foreach($facilities as $facility): ?>
                    <div class="facility-card">
                        <h3>🏥 <?php echo $facility['facility_name']; ?></h3>
                        <p>🏷️ Type: <?php echo $facility['facility_type']; ?></p>
                        <p>📍 Address: <?php echo $facility['address'] ?: 'Not specified'; ?></p>
                        <p>📞 Phone: <?php echo $facility['phone'] ?: 'Not specified'; ?></p>
                        <p>📋 Records: <?php echo $facility['records_count']; ?></p>
                        
                        <div class="admins-section">
                            <h4>👥 Admins (<?php echo count($facility['admins']); ?>):</h4>
                            <?php if(count($facility['admins']) > 0): ?>
                                <?php foreach($facility['admins'] as $admin): ?>
                                    <div class="admin-item">
                                        <div class="admin-item-info">
                                            <strong><?php echo $admin['f_name'] . ' ' . $admin['l_name']; ?></strong>
                                            <small><?php echo $admin['email']; ?></small>
                                        </div>
                                        <button class="btn-remove-admin" 
                                                onclick="removeAdmin(<?php echo $facility['facility_id']; ?>, <?php echo $admin['user_id']; ?>, '<?php echo $admin['f_name'] . ' ' . $admin['l_name']; ?>')">
                                            ✖
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="no-admins">⚠️ No admins</p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-actions">
                            <button class="btn-add-admin" onclick="openAddAdminModal(<?php echo $facility['facility_id']; ?>, '<?php echo $facility['facility_name']; ?>')">
                                ➕ Add Admin
                            </button>
                            <button class="btn-delete" onclick="deleteFacility(<?php echo $facility['facility_id']; ?>, '<?php echo $facility['facility_name']; ?>')">
                                🗑️ Delete
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>

    <!-- Modal إضافة منشأة -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>➕ Add New Facility</h3>
                <button class="close-btn" onclick="closeAddModal()">✖</button>
            </div>
            <form method="POST">
                <div class="form-group">
                    <label>Name of facility  *</label>
                    <input type="text" name="facility_name" required placeholder="Example: Al-Rahma Hospital">
                </div>
                <div class="form-group">
                    <label> Facility Type  *</label>
                    <select name="facility_type" required>
                        <option value="">-- Choose Type --</option>
                        <option value="Hospital">🏥 Hospital</option>
                        <option value="Clinic">🏥 Clinic</option>
                        <option value="Lab">🧪 Laboratory</option>
                        <option value="Pharmacy">💊 Pharmacy</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <input type="text" name="address" placeholder="Example: Beirut, Hamra">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" placeholder="Example: 01-123456">
                </div>
                <button type="submit" name="add_facility" class="btn-submit">
                    ✅ Add Facility
                </button>
            </form>
        </div>
    </div>

    <!-- Modal إضافة مدير -->
    <div id="addAdminModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>➕ Add New Admin </h3>
                <button class="close-btn" onclick="closeAddAdminModal()">✖</button>
            </div>
            <form method="POST">
                <input type="hidden" name="facility_id" id="add_admin_facility_id">
                <div style="background: #f3e5ff; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                    <p style="color: #5f27cd; font-weight: 600;">Facility: <span id="facility_name_display"></span></p>
                </div>
                <div class="form-group">
                    <label> Select Facility Admin *</label>
                    <select name="user_id" required>
                        <option value="">-- Choose Facility Admin --</option>
                        <?php foreach($available_admins as $admin): ?>
                            <option value="<?php echo $admin['user_id']; ?>">
                                <?php echo $admin['f_name'] . ' ' . $admin['l_name'] . ' (' . $admin['email'] . ')'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="add_admin" class="btn-submit">
                    ✅ Add Admin
                </button>
            </form>
        </div>
    </div>

    <!-- Forms مخفية -->
    <form id="deleteForm" method="POST" style="display: none;">
        <input type="hidden" name="facility_id" id="delete_facility_id">
        <input type="hidden" name="delete_facility" value="1">
    </form>

    <form id="removeAdminForm" method="POST" style="display: none;">
        <input type="hidden" name="facility_id" id="remove_admin_facility_id">
        <input type="hidden" name="user_id" id="remove_admin_user_id">
        <input type="hidden" name="remove_admin" value="1">
    </form>

    <script>
        function openAddModal() {
            document.getElementById('addModal').classList.add('show');
        }
        
        function closeAddModal() {
            document.getElementById('addModal').classList.remove('show');
        }
        
        function openAddAdminModal(facilityId, facilityName) {
            document.getElementById('add_admin_facility_id').value = facilityId;
            document.getElementById('facility_name_display').textContent = facilityName;
            document.getElementById('addAdminModal').classList.add('show');
        }
        
        function closeAddAdminModal() {
            document.getElementById('addAdminModal').classList.remove('show');
        }
        
        function deleteFacility(facilityId, facilityName) {
            if(confirm('Are you sure you want to delete facility: ' + facilityName + '?\nAll related data will be permanently deleted!')) {
                document.getElementById('delete_facility_id').value = facilityId;
                document.getElementById('deleteForm').submit();
            }
        }
        
        function removeAdmin(facilityId, userId, adminName) {
            if(confirm('Are you sure you want to remove admin: ' + adminName + '?')) {
                document.getElementById('remove_admin_facility_id').value = facilityId;
                document.getElementById('remove_admin_user_id').value = userId;
                document.getElementById('removeAdminForm').submit();
            }
        }
        
        // إغلاق عند الضغط خارج الـ modal
        window.onclick = function(event) {
            const addModal = document.getElementById('addModal');
            const addAdminModal = document.getElementById('addAdminModal');
            if (event.target == addModal) {
                closeAddModal();
            }
            if (event.target == addAdminModal) {
                closeAddAdminModal();
            }
        }
    </script>
</body>
</html>