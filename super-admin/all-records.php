<?php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'super_admin') {
    header('Location: ../login.php');
    exit();
}

$admin_name = $_SESSION['user_name'];

// Fetch all medical records with details
$records = [];
$query = "SELECT 
            mr.record_id,
            mr.record_type,
            CONCAT(p.f_name, ' ', p.l_name) as patient_name,
            p.email as patient_email,
            f.facility_name,
            f.facility_type,
            CASE 
                WHEN mr.record_type = 'LAB' THEN (SELECT COUNT(*) FROM lab_results WHERE record_id = mr.record_id)
                WHEN mr.record_type = 'Image' THEN (SELECT COUNT(*) FROM imaging_results WHERE record_id = mr.record_id)
                ELSE 0
            END as details_count
          FROM medical_records mr
          INNER JOIN users p ON mr.patient_id = p.user_id
          LEFT JOIN facilities f ON mr.facility_id = f.facility_id
          ORDER BY mr.record_id DESC";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $records[] = $row;
}

// Records statistics
$lab_count = 0;
$imaging_count = 0;
$text_count = 0;

foreach($records as $record) {
    if($record['record_type'] == 'LAB') $lab_count++;
    elseif($record['record_type'] == 'Image') $imaging_count++;
    elseif($record['record_type'] == 'Text') $text_count++;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <title>All Medical Records</title>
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
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center; }
        .stat-card .icon { font-size: 3rem; margin-bottom: 10px; }
        .stat-card h3 { color: #666; font-size: 0.9rem; margin-bottom: 5px; }
        .stat-card .value { font-size: 2rem; font-weight: bold; color: #2C3E50; }
        .records-table { background: white; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; }
        .records-table table { width: 100%; border-collapse: collapse; }
        .records-table th { background: linear-gradient(135deg, #5f27cd 0%, #341f97 100%); color: white; padding: 15px; text-align: left; font-weight: 600; }
        .records-table td { padding: 15px; border-bottom: 1px solid #f0f0f0; }
        .records-table tr:hover { background: #f8f9fa; }
        .record-type-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .badge-lab { background: #d1f2eb; color: #0e6655; }
        .badge-image { background: #d6eaf8; color: #1b4f72; }
        .badge-text { background: #fdebd0; color: #935116; }
        .facility-badge { padding: 4px 10px; border-radius: 15px; font-size: 0.8rem; background: #f0f0f0; color: #666; }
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
                <a href="manage-facilities.php" class="menu-item "><span class="icon">🏥</span><span>Manage Facilities</span></a>
                <a href="all-records.php" class="menu-item active"><span class="icon">📋</span><span>All Records</span></a>
                <a href="profile.php" class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1>📋 All Medical Records (<?php echo count($records); ?>)</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="icon">🧪</div>
                    <h3>Lab Tests</h3>
                    <div class="value"><?php echo $lab_count; ?></div>
                </div>
                <div class="stat-card">
                    <div class="icon">📷</div>
                    <h3>X-Rays & Images</h3>
                    <div class="value"><?php echo $imaging_count; ?></div>
                </div>
                <div class="stat-card">
                    <div class="icon">📝</div>
                    <h3>Text Records</h3>
                    <div class="value"><?php echo $text_count; ?></div>
                </div>
            </div>

            <?php if(count($records) > 0): ?>
                <div class="records-table">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Record Type</th>
                                <th>Patient Name</th>
                                <th>Email</th>
                                <th>Facility</th>
                                <th>Facility Type</th>
                               
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($records as $record): ?>
                                <tr>
                                    <td><strong><?php echo $record['record_id']; ?></strong></td>
                                    <td>
                                        <?php if($record['record_type'] == 'LAB'): ?>
                                            <span class="record-type-badge badge-lab">🧪 Lab Test</span>
                                        <?php elseif($record['record_type'] == 'Image'): ?>
                                            <span class="record-type-badge badge-image">📷 X-Ray</span>
                                        <?php else: ?>
                                            <span class="record-type-badge badge-text">📝 Text</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>👤 <?php echo $record['patient_name']; ?></td>
                                    <td>📧 <?php echo $record['patient_email']; ?></td>
                                    <td>🏥 <?php echo $record['facility_name'] ?: 'Not specified'; ?></td>
                                    <td>
                                        <?php if($record['facility_type']): ?>
                                            <span class="facility-badge">
                                                <?php echo $record['facility_type']; ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color: #999;">-</span>
                                        <?php endif; ?>
                                    </td>
                                  
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 60px; background: white; border-radius: 15px;">
                    <div style="font-size: 5rem; opacity: 0.3;">📋</div>
                    <h3>No Medical Records</h3>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>