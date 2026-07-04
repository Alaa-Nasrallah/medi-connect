<?php
session_start();
include '../includes/config.php';

// ✅ SECURITY: Check authentication
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'super_admin') {
    header('Location: ../login.php');
    exit();
}

// ✅ SECURITY: Sanitize inputs
$admin_name = htmlspecialchars($_SESSION['user_name']);

// Initialize stats
$stats = [
    'total_patients' => 0,
    'total_doctors' => 0,
    'total_facilities' => 0,
    'total_facility_admins' => 0,
    'total_records' => 0,
    'total_appointments' => 0,
    'pending_appointments' => 0,
    'total_bookings' => 0,
    'total_admins' => 0,
    'total_users' => 0,
    'dr_patient_ratio' => 0
];

// ✅ SECURE: Total patients
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'patient'");
if($stmt) {
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_patients'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Total doctors
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'doctor'");
if($stmt) {
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_doctors'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Total facilities
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM facilities");
if($stmt) {
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_facilities'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Total facility admins
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'facility_admin'");
if($stmt) {
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_facility_admins'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Total records
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM medical_records");
if($stmt) {
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_records'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Total doctor visits
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM doctor_visits");
if($stmt) {
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_appointments'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Pending appointments
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE status = 'pending'");
if($stmt) {
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['pending_appointments'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Total bookings
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments");
if($stmt) {
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_bookings'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Total admins
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'super_admin'");
if($stmt) {
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_admins'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// Calculate total users and ratio
$stats['total_users'] = $stats['total_patients'] + $stats['total_doctors'] + $stats['total_facility_admins'] + $stats['total_admins'];
$stats['dr_patient_ratio'] = $stats['total_doctors'] > 0 ? round($stats['total_patients'] / $stats['total_doctors'], 1) : 0;

// ✅ SECURE: Users by role
$users_by_role = [
    'Patients' => $stats['total_patients'],
    'Doctors' => $stats['total_doctors'],
    'Facility Admins' => $stats['total_facility_admins'],
    'Super Admins' => $stats['total_admins']
];

// ✅ SECURE: Facilities by type
$fac_types = [];
$stmt = mysqli_prepare($conn, "SELECT facility_type, COUNT(*) as cnt FROM facilities GROUP BY facility_type ORDER BY cnt DESC");
if($stmt) {
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $fac_types[$row['facility_type']] = intval($row['cnt']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Top 5 facilities by records
$top_facilities = [];
$stmt = mysqli_prepare($conn, "SELECT f.facility_name, f.facility_type, COUNT(mr.record_id) as cnt FROM facilities f LEFT JOIN medical_records mr ON f.facility_id = mr.facility_id GROUP BY f.facility_id ORDER BY cnt DESC LIMIT 5");
if($stmt) {
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $top_facilities[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Appointment status distribution
$apt_dist = ['pending' => 0, 'accepted' => 0, 'rejected' => 0, 'rescheduled' => 0];
$stmt = mysqli_prepare($conn, "SELECT status, COUNT(*) as cnt FROM appointments GROUP BY status");
if($stmt) {
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        if(isset($apt_dist[$row['status']])) {
            $apt_dist[$row['status']] = intval($row['cnt']);
        }
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Visits by month (last 6)
$visits_labels = [];
$visits_data = [];
for($i = 5; $i >= 0; $i--) {
    $ms = date('Y-m-01', strtotime("-$i months"));
    $me = date('Y-m-t', strtotime("-$i months"));
    $visits_labels[] = date('M Y', strtotime($ms));
    
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as t FROM doctor_visits WHERE visit_date BETWEEN ? AND ?");
    if($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $ms, $me);
        mysqli_stmt_execute($stmt);
        if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $visits_data[] = intval($row['t']);
        }
        mysqli_stmt_close($stmt);
    }
}

// ✅ SECURE: Records growth (last 6 months)
$rec_labels = [];
$rec_lab = [];
$rec_img = [];
for($i = 5; $i >= 0; $i--) {
    $ms = date('Y-m-01', strtotime("-$i months"));
    $me = date('Y-m-t', strtotime("-$i months"));
    $rec_labels[] = date('M Y', strtotime($ms));
    
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as t FROM lab_results WHERE text_date BETWEEN ? AND ?");
    if($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $ms, $me);
        mysqli_stmt_execute($stmt);
        if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $rec_lab[] = intval($row['t']);
        }
        mysqli_stmt_close($stmt);
    }
    
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as t FROM imaging_results WHERE imaging_date BETWEEN ? AND ?");
    if($stmt) {
        mysqli_stmt_bind_param($stmt, "ss", $ms, $me);
        mysqli_stmt_execute($stmt);
        if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $rec_img[] = intval($row['t']);
        }
        mysqli_stmt_close($stmt);
    }
}

// ✅ SECURE: Recent users
$recent_users = [];
$stmt = mysqli_prepare($conn, "SELECT user_id, f_name, l_name, email, role FROM users ORDER BY user_id DESC LIMIT 10");
if($stmt) {
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $recent_users[] = $row;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <title>Super Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
        .dashboard-container { display: flex; min-height: 100vh; }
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
        .section-title { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #9CA3AF; margin-bottom: 12px; }
        .stats-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 16px; margin-bottom: 20px; }
        .stats-grid-2 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 25px; }
        .stat-card { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: all 0.3s ease; border-left: 4px solid transparent; }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 6px 20px rgba(0,0,0,0.1); }
        .stat-card .icon { font-size: 2.2rem; margin-bottom: 8px; }
        .stat-card h3 { font-size: 1.8rem; color: #2C3E50; margin-bottom: 4px; }
        .stat-card p { color: #7f8c8d; font-size: 0.9rem; }
        .stat-card.c1 { border-left-color: #5f27cd; }
        .stat-card.c2 { border-left-color: #27AE60; }
        .stat-card.c3 { border-left-color: #3B82F6; }
        .stat-card.c4 { border-left-color: #F97316; }
        .stat-card.c5 { border-left-color: #8B5CF6; }
        .stat-card.c6 { border-left-color: #EF4444; }
        .stat-card.c7 { border-left-color: #14B8A6; }
        .stat-card.c8 { border-left-color: #F59E0B; }
        .stat-card.c9 { border-left-color: #6366F1; }
        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .card h3 { color: #2C3E50; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .charts-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; }
        .charts-row-3 { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 25px; }
        .charts-row-4 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; margin-bottom: 25px; }
        .chart-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .chart-card h3 { color: #2C3E50; font-size: 1.05rem; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 2px solid #f0f0f0; }
        .chart-wrap { position: relative; height: 260px; }
        .chart-wrap-sm { position: relative; height: 200px; }
        .fbar-item { margin-bottom: 14px; }
        .fbar-header { display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 0.85rem; color: #374151; font-weight: 500; }
        .fbar-track { background: #f0f0f0; border-radius: 50px; height: 8px; }
        .fbar-fill { height: 8px; border-radius: 50px; background: linear-gradient(90deg, #5f27cd, #a855f7); }
        .fbar-badge { font-size: 0.7rem; padding: 2px 8px; border-radius: 10px; background: #f3e5ff; color: #5f27cd; font-weight: 600; }
        .user-item { padding: 15px; background: #f8f9fa; border-radius: 10px; margin-bottom: 12px; }
        .user-item strong { color: #5f27cd; }
        .role-badge { display: inline-block; font-size: 0.72rem; padding: 3px 10px; border-radius: 20px; font-weight: 600; margin-left: 6px; }
        .rb-patient { background: #dbeafe; color: #1d4ed8; }
        .rb-doctor { background: #d1fae5; color: #065f46; }
        .rb-fadmin { background: #fef3c7; color: #92400e; }
        .rb-sadmin { background: #f3e5ff; color: #5f27cd; }
        .summary-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-top: 15px; padding-top: 15px; border-top: 1px solid #f0f0f0; }
        .sum-item { text-align: center; }
        .sum-val { font-size: 1.4rem; font-weight: 700; color: #2C3E50; }
        .sum-lbl { font-size: 0.75rem; color: #9CA3AF; }
        @media(max-width: 1300px) {
            .stats-grid { grid-template-columns: repeat(3, 1fr); }
            .stats-grid-2 { grid-template-columns: repeat(2, 1fr); }
            .charts-row-2, .charts-row-3, .charts-row-4 { grid-template-columns: 1fr; }
        }
        @media(max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 16px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .stats-grid-2 { grid-template-columns: repeat(2, 1fr); }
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
            <a href="dashboard.php" class="menu-item active"><span class="icon">📊</span><span>Dashboard</span></a>
            <a href="manage-users.php" class="menu-item"><span class="icon">👥</span><span>Manage Users</span></a>
            <a href="manage-facilities.php" class="menu-item"><span class="icon">🏥</span><span>Manage Facilities</span></a>
            <a href="all-records.php" class="menu-item"><span class="icon">📋</span><span>All Records</span></a>
            <a href="profile.php" class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="top-bar">
            <h1>📊 Super Admin Dashboard</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <div class="section-title">📌 Platform Overview</div>
        <div class="stats-grid">
            <div class="stat-card c1">
                <div class="icon">👥</div>
                <h3><?php echo $stats['total_patients']; ?></h3>
                <p>Patients</p>
            </div>
            <div class="stat-card c2">
                <div class="icon">👨‍⚕️</div>
                <h3><?php echo $stats['total_doctors']; ?></h3>
                <p>Doctors</p>
            </div>
            <div class="stat-card c3">
                <div class="icon">🏥</div>
                <h3><?php echo $stats['total_facilities']; ?></h3>
                <p>Facilities</p>
            </div>
            <div class="stat-card c4">
                <div class="icon">🔑</div>
                <h3><?php echo $stats['total_facility_admins']; ?></h3>
                <p>Facility Admins</p>
            </div>
            <div class="stat-card c5">
                <div class="icon">📋</div>
                <h3><?php echo $stats['total_records']; ?></h3>
                <p>Medical Records</p>
            </div>
        </div>

        <div class="section-title">📈 Activity & Health</div>
        <div class="stats-grid-2">
            <div class="stat-card c6">
                <div class="icon">🗓️</div>
                <h3><?php echo $stats['total_bookings']; ?></h3>
                <p>Total Appointments</p>
            </div>
            <div class="stat-card c7">
                <div class="icon">⏳</div>
                <h3><?php echo $stats['pending_appointments']; ?></h3>
                <p>Pending Appointments</p>
            </div>
            <div class="stat-card c8">
                <div class="icon">🩺</div>
                <h3><?php echo $stats['total_appointments']; ?></h3>
                <p>Doctor Visits</p>
            </div>
    
        </div>

        <div class="charts-row-3">
            <div class="chart-card">
                <h3>📈 Records Growth — Last 6 Months</h3>
                <div class="chart-wrap">
                    <canvas id="recordsChart"></canvas>
                </div>
                <div class="summary-row">
                    <div class="sum-item">
                        <div class="sum-val"><?php echo array_sum($rec_lab); ?></div>
                        <div class="sum-lbl">🧪 Lab (6mo)</div>
                    </div>
                    <div class="sum-item">
                        <div class="sum-val"><?php echo array_sum($rec_img); ?></div>
                        <div class="sum-lbl">📷 Imaging (6mo)</div>
                    </div>
                    <div class="sum-item">
                        <div class="sum-val"><?php echo array_sum($rec_lab) + array_sum($rec_img); ?></div>
                        <div class="sum-lbl">📋 Total</div>
                    </div>
                </div>
            </div>
            <div class="chart-card">
                <h3>🍩 Users by Role</h3>
                <div class="chart-wrap-sm">
                    <canvas id="usersRoleChart"></canvas>
                </div>
                <div style="margin-top:12px;">
                    <?php
                    $role_colors = ['Patients' => '#3B82F6', 'Doctors' => '#10B981', 'Facility Admins' => '#F59E0B', 'Super Admins' => '#5f27cd'];
                    foreach($users_by_role as $role => $cnt):
                        if($cnt > 0): ?>
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:5px;font-size:0.82rem;">
                            <div style="width:10px;height:10px;border-radius:50%;background:<?php echo $role_colors[$role]; ?>"></div>
                            <span><?php echo $role; ?></span>
                            <span style="margin-left:auto;font-weight:700;"><?php echo $cnt; ?></span>
                        </div>
                        <?php endif;
                    endforeach; ?>
                </div>
            </div>
        </div>

        <div class="charts-row-4">
            <div class="chart-card">
                <h3>🩺 Visits per Month</h3>
                <div class="chart-wrap-sm">
                    <canvas id="visitsChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3>📅 Appointment Status</h3>
                <div class="chart-wrap-sm">
                    <canvas id="aptChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3>🏥 Facilities by Type</h3>
                <div class="chart-wrap-sm">
                    <canvas id="facTypeChart"></canvas>
                </div>
            </div>
        </div>

        <div class="chart-card" style="margin-bottom:25px;">
            <h3>🏆 Top Facilities by Records</h3>
            <?php if(count($top_facilities) > 0):
                $max_f = $top_facilities[0]['cnt'] > 0 ? $top_facilities[0]['cnt'] : 1;
                foreach($top_facilities as $tf):
                    $pct = round($tf['cnt'] / $max_f * 100);
            ?>
            <div class="fbar-item">
                <div class="fbar-header">
                    <span>🏥 <?php echo htmlspecialchars($tf['facility_name']); ?> <span class="fbar-badge"><?php echo htmlspecialchars($tf['facility_type']); ?></span></span>
                    <span><?php echo $tf['cnt']; ?> records</span>
                </div>
                <div class="fbar-track"><div class="fbar-fill" style="width:<?php echo $pct; ?>%"></div></div>
            </div>
            <?php endforeach;
            endif; ?>
        </div>

        <div class="card">
            <h3>👥 Recent Users</h3>
            <?php foreach($recent_users as $user): ?>
                <div class="user-item">
                    <strong>#<?php echo intval($user['user_id']); ?> - <?php echo htmlspecialchars($user['f_name'] . ' ' . $user['l_name']); ?></strong>
                    <?php
                    $rb_class = '';
                    $rb_text = '';
                    if($user['role'] == 'patient') { $rb_class = 'rb-patient'; $rb_text = 'Patient'; }
                    elseif($user['role'] == 'doctor') { $rb_class = 'rb-doctor'; $rb_text = 'Doctor'; }
                    elseif($user['role'] == 'facility_admin') { $rb_class = 'rb-fadmin'; $rb_text = 'Facility Admin'; }
                    elseif($user['role'] == 'super_admin') { $rb_class = 'rb-sadmin'; $rb_text = 'Super Admin'; }
                    ?>
                    <span class="role-badge <?php echo $rb_class; ?>"><?php echo $rb_text; ?></span>
                    <br>
                    <span style="color:#666;font-size:0.9rem;">📧 <?php echo htmlspecialchars($user['email']); ?></span>
                </div>
            <?php endforeach; ?>
        </div>

    </main>
</div>

<script>
// Records Growth Chart
new Chart(document.getElementById('recordsChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($rec_labels); ?>,
        datasets: [
            { label: 'Lab', data: <?php echo json_encode($rec_lab); ?>, backgroundColor: 'rgba(99,102,241,0.75)', borderRadius: 6 },
            { label: 'Imaging', data: <?php echo json_encode($rec_img); ?>, backgroundColor: 'rgba(245,158,11,0.75)', borderRadius: 6 }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'top' } },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});

// Users by Role Chart
new Chart(document.getElementById('usersRoleChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Patients', 'Doctors', 'Facility Admins', 'Super Admins'],
        datasets: [{
            data: [<?php echo $stats['total_patients'] . ',' . $stats['total_doctors'] . ',' . $stats['total_facility_admins'] . ',' . $stats['total_admins']; ?>],
            backgroundColor: ['#3B82F6', '#10B981', '#F59E0B', '#5f27cd'],
            borderWidth: 0, hoverOffset: 6
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        cutout: '65%',
        plugins: { legend: { display: false } }
    }
});

// Visits by Month Chart
new Chart(document.getElementById('visitsChart').getContext('2d'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($visits_labels); ?>,
        datasets: [{
            label: 'Visits',
            data: <?php echo json_encode($visits_data); ?>,
            borderColor: '#5f27cd',
            backgroundColor: 'rgba(95,39,205,0.1)',
            borderWidth: 2.5,
            tension: 0.4,
            fill: true,
            pointRadius: 4,
            pointBackgroundColor: '#5f27cd',
            pointBorderColor: '#fff',
            pointBorderWidth: 2
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});

// Appointment Status Chart
new Chart(document.getElementById('aptChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Accepted', 'Rejected', 'Rescheduled'],
        datasets: [{
            data: [<?php echo $apt_dist['pending'] . ',' . $apt_dist['accepted'] . ',' . $apt_dist['rejected'] . ',' . $apt_dist['rescheduled']; ?>],
            backgroundColor: ['#F59E0B', '#10B981', '#EF4444', '#6366F1'],
            borderWidth: 0, hoverOffset: 5
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        cutout: '60%',
        plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } }
    }
});

// Facilities by Type Chart
new Chart(document.getElementById('facTypeChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_keys($fac_types)); ?>,
        datasets: [{
            data: <?php echo json_encode(array_values($fac_types)); ?>,
            backgroundColor: ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'],
            borderWidth: 0, hoverOffset: 5
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        cutout: '60%',
        plugins: { legend: { position: 'bottom', labels: { font: { size: 11 } } } }
    }
});
</script>
</body>
</html>