<?php
session_start();
include '../includes/config.php';
require_once '../includes/doctor-helpers.php';

// ✅ SECURITY: Check authentication
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    header('Location: ../login.php');
    exit();
}

if (!doctor_profile_complete($conn, (int) $_SESSION['user_id'])) {
    header('Location: edit_profile.php');
    exit();
}

// ✅ SECURITY: Sanitize all inputs
$doctor_id   = intval($_SESSION['user_id']);
$doctor_name = htmlspecialchars($_SESSION['user_name']);

// Initialize stats array
$stats = [
    'total_patients' => 0,
    'total_visits' => 0,
    'total_appointments' => 0,
    'pending_appointments' => 0,
    'accepted_appointments' => 0,
    'visits_this_month' => 0,
    'visits_last_month' => 0
];

// ✅ SECURE: Total patients
$stmt = mysqli_prepare($conn, "SELECT COUNT(DISTINCT patient_id) as total FROM access_permissions WHERE viewer_user_id = ?");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_patients'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Total visits
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM doctor_visits WHERE doctor_id = ?");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_visits'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Pending appointments
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE doctor_id = ? AND status = 'pending'");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['pending_appointments'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Accepted appointments
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE doctor_id = ? AND status = 'accepted'");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['accepted_appointments'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Visits this month
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM doctor_visits WHERE doctor_id = ? AND MONTH(visit_date) = MONTH(CURDATE()) AND YEAR(visit_date) = YEAR(CURDATE())");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['visits_this_month'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Visits last month
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM doctor_visits WHERE doctor_id = ? AND MONTH(visit_date) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(visit_date) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['visits_last_month'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Total appointments
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE doctor_id = ?");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_appointments'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Read vs Write access
$access_read = 0;
$access_write = 0;
$stmt = mysqli_prepare($conn, "SELECT permission_type, COUNT(*) as cnt FROM access_permissions WHERE viewer_user_id = ? GROUP BY permission_type");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        if($row['permission_type'] == 'read') $access_read = intval($row['cnt']);
        else $access_write = intval($row['cnt']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Visits by month (last 6)
$visits_labels = [];
$visits_data = [];
for($i = 5; $i >= 0; $i--) {
    $ms = date('Y-m-01', strtotime("-$i months"));
    $me = date('Y-m-t',  strtotime("-$i months"));
    $visits_labels[] = date('M Y', strtotime($ms));
    
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as t FROM doctor_visits WHERE doctor_id = ? AND visit_date BETWEEN ? AND ?");
    if($stmt) {
        mysqli_stmt_bind_param($stmt, "iss", $doctor_id, $ms, $me);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        $visits_data[] = intval($row['t'] ?? 0);
        mysqli_stmt_close($stmt);
    }
}

// ✅ SECURE: Appointment status distribution
$apt_status = ['pending' => 0, 'accepted' => 0, 'rejected' => 0, 'rescheduled' => 0];
$stmt = mysqli_prepare($conn, "SELECT status, COUNT(*) as cnt FROM appointments WHERE doctor_id = ? GROUP BY status");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        if(isset($apt_status[$row['status']])) {
            $apt_status[$row['status']] = intval($row['cnt']);
        }
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Recent patients
$recent_patients = [];
$query = "SELECT DISTINCT u.user_id, u.f_name, u.l_name, u.email,
    (SELECT COUNT(*) FROM doctor_visits WHERE patient_id = u.user_id AND doctor_id = ?) as visit_count,
    (SELECT MAX(visit_date) FROM doctor_visits WHERE patient_id = u.user_id AND doctor_id = ?) as last_visit,
    ap.permission_type,
    ap.permission_id as permission_order
    FROM users u
    INNER JOIN access_permissions ap ON u.user_id = ap.patient_id
    WHERE ap.viewer_user_id = ?
    ORDER BY ap.permission_id DESC
    LIMIT 5";

$stmt = mysqli_prepare($conn, $query);
if($stmt) {
    mysqli_stmt_bind_param($stmt, "iii", $doctor_id, $doctor_id, $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $recent_patients[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Patients with most visits
$patient_visits = [];
$stmt = mysqli_prepare($conn, "SELECT u.f_name, u.l_name, COUNT(*) as cnt FROM doctor_visits dv JOIN users u ON dv.patient_id = u.user_id WHERE dv.doctor_id = ? GROUP BY dv.patient_id ORDER BY cnt DESC LIMIT 5");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $patient_visits[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Calculate visit trend
$visit_trend = 0;
if(isset($stats['visits_last_month']) && $stats['visits_last_month'] > 0) {
    $visit_trend = round(($stats['visits_this_month'] - $stats['visits_last_month']) / $stats['visits_last_month'] * 100);
} elseif($stats['visits_this_month'] > 0) {
    $visit_trend = 100;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Doctor</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f5f7fa; }
        .dashboard-container { display: flex; min-height: 100vh; }
        .sidebar { width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 25px 20px; background: linear-gradient(135deg, #50C878 0%, #27AE60 100%); color: white; }
        .sidebar-header h2 { font-size: 1.3rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.9rem; opacity: 0.9; }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { padding: 15px 25px; color: #333; text-decoration: none; display: flex; align-items: center; gap: 12px; transition: all 0.3s ease; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: #e8f5e9; color: #27AE60; border-left-color: #27AE60; }
        .menu-item .icon { font-size: 1.3rem; }
        .main-content { margin-left: 280px; flex: 1; padding: 30px; }
        .top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
        .logout-btn { background: #E74C3C; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; transition: all 0.3s ease; }
        .logout-btn:hover { background: #c0392b; }
        .section-title { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #9CA3AF; margin-bottom: 12px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 20px; margin-bottom: 20px; }
        .stats-grid-2 { display: grid; grid-template-columns: repeat(4,1fr); gap: 20px; margin-bottom: 25px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: all 0.3s ease; border-left: 4px solid transparent; }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 6px 20px rgba(0,0,0,0.1); }
        .stat-card .icon { font-size: 2.5rem; margin-bottom: 10px; }
        .stat-card h3 { font-size: 2rem; color: #2C3E50; margin-bottom: 5px; }
        .stat-card p { color: #7f8c8d; font-size: 0.95rem; }
        .s-trend { font-size: 0.78rem; margin-top: 6px; font-weight: 600; }
        .s-trend.up { color: #10B981; }
        .s-trend.down { color: #EF4444; }
        .s-trend.flat { color: #9CA3AF; }
        .stat-card.c1 { border-left-color: #27AE60; }
        .stat-card.c2 { border-left-color: #3B82F6; }
        .stat-card.c3 { border-left-color: #F59E0B; }
        .stat-card.c4 { border-left-color: #EF4444; }
        .stat-card.c5 { border-left-color: #8B5CF6; }
        .stat-card.c6 { border-left-color: #14B8A6; }
        .stat-card.c7 { border-left-color: #6366F1; }
        .stat-card.c8 { border-left-color: #F97316; }
        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .card-header h3 { color: #2C3E50; font-size: 1.3rem; }
        .view-all { color: #27AE60; text-decoration: none; font-size: 0.9rem; font-weight: 600; }
        .view-all:hover { text-decoration: underline; }
        .charts-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; }
        .charts-row-3 { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 25px; }
        .chart-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .chart-card h3 { color: #2C3E50; font-size: 1.05rem; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 2px solid #f0f0f0; }
        .chart-wrap { position: relative; height: 260px; }
        .chart-wrap-sm { position: relative; height: 200px; }
        .patient-item { padding: 15px; border-radius: 10px; background: #f8f9fa; margin-bottom: 12px; transition: all 0.3s ease; }
        .patient-item:hover { background: #e9ecef; transform: translateX(5px); }
        .patient-item strong { color: #27AE60; }
        .pbar-item { margin-bottom: 14px; }
        .pbar-header { display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 0.85rem; color: #374151; font-weight: 500; }
        .pbar-track { background: #f0f0f0; border-radius: 50px; height: 8px; }
        .pbar-fill { height: 8px; border-radius: 50px; background: linear-gradient(90deg, #50C878, #27AE60); }
        .badge { display: inline-block; font-size: 0.72rem; padding: 3px 10px; border-radius: 20px; font-weight: 600; }
        .badge-write { background: #d1fae5; color: #065f46; }
        .badge-read { background: #e0e7ff; color: #3730a3; }
        .empty-state { text-align: center; padding: 40px 20px; color: #7f8c8d; }
        .empty-state .icon { font-size: 4rem; opacity: 0.3; margin-bottom: 15px; }
        .summary-row { display: grid; grid-template-columns: repeat(3,1fr); gap: 12px; margin-top: 15px; padding-top: 15px; border-top: 1px solid #f0f0f0; }
        .sum-item { text-align: center; }
        .sum-val { font-size: 1.4rem; font-weight: 700; color: #2C3E50; }
        .sum-lbl { font-size: 0.75rem; color: #9CA3AF; }
        @media(max-width: 1200px) {
            .stats-grid, .stats-grid-2 { grid-template-columns: repeat(2,1fr); }
            .charts-row-2, .charts-row-3 { grid-template-columns: 1fr; }
        }
        @media(max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 16px; }
            .stats-grid, .stats-grid-2 { grid-template-columns: repeat(2,1fr); }
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php $doctor_active_page = 'dashboard'; include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="top-bar">
            <h1>📊 Dashboard</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <div class="section-title">Overview</div>
        <div class="stats-grid">
            <div class="stat-card c1">
                <div class="icon">👥</div>
                <h3><?php echo $stats['total_patients']; ?></h3>
                <p>Patients with Access</p>
            </div>
            <div class="stat-card c2">
                <div class="icon">🩺</div>
                <h3><?php echo $stats['total_visits']; ?></h3>
                <p>Total Visits</p>
            </div>
            <div class="stat-card c5">
                <div class="icon">📅</div>
                <h3><?php echo $stats['visits_this_month']; ?></h3>
                <p>Visits This Month</p>
                <?php if($visit_trend > 0): ?>
                    <div class="s-trend up">▲ <?php echo abs($visit_trend); ?>% vs last month</div>
                <?php elseif($visit_trend < 0): ?>
                    <div class="s-trend down">▼ <?php echo abs($visit_trend); ?>% vs last month</div>
                <?php else: ?>
                    <div class="s-trend flat">— Same as last month</div>
                <?php endif; ?>
            </div>
            <div class="stat-card c7">
                <div class="icon">✏️</div>
                <h3><?php echo $access_write; ?></h3>
                <p>Write Access Patients</p>
            </div>
        </div>

        <div class="section-title">Appointments</div>
        <div class="stats-grid">
            <div class="stat-card c4">
                <div class="icon">⏳</div>
                <h3><?php echo $stats['pending_appointments']; ?></h3>
                <p>Pending Requests</p>
            </div>
            <div class="stat-card c6">
                <div class="icon">✅</div>
                <h3><?php echo $stats['accepted_appointments']; ?></h3>
                <p>Accepted Appointments</p>
            </div>
            <div class="stat-card c3">
                <div class="icon">🗓️</div>
                <h3><?php echo $stats['total_appointments']; ?></h3>
                <p>All Appointments</p>
            </div>
            <div class="stat-card c8">
                <div class="icon">👁️</div>
                <h3><?php echo $access_read; ?></h3>
                <p>Read Only Patients</p>
            </div>
        </div>

        <div class="charts-row-3">
            <div class="chart-card">
                <h3>📊 Visits per Month — Last 6 Months</h3>
                <div class="chart-wrap">
                    <canvas id="visitsChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3>🍩 Appointment Status</h3>
                <div class="chart-wrap-sm">
                    <canvas id="aptStatusChart"></canvas>
                </div>
                <div style="margin-top:15px;">
                    <?php
                    $status_colors = ['pending' => '#F59E0B', 'accepted' => '#10B981', 'rejected' => '#EF4444', 'rescheduled' => '#6366F1'];
                    $status_labels = ['pending' => '⏳ Pending', 'accepted' => '✅ Accepted', 'rejected' => '❌ Rejected', 'rescheduled' => '🔄 Rescheduled'];
                    foreach($apt_status as $s => $c):
                        if($c > 0): ?>
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;font-size:0.82rem;">
                            <div style="width:10px;height:10px;border-radius:50%;background:<?php echo $status_colors[$s]; ?>"></div>
                            <span><?php echo $status_labels[$s]; ?></span>
                            <span style="margin-left:auto;font-weight:700;"><?php echo $c; ?></span>
                        </div>
                        <?php endif;
                    endforeach; ?>
                </div>
            </div>
        </div>

        <div class="charts-row-2">
            <div class="chart-card">
                <h3>Patient Access</h3>
                <div class="chart-wrap-sm">
                    <canvas id="accessChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3>Most Visited Patients</h3>
                <?php if(count($patient_visits) > 0):
                    $max_v = $patient_visits[0]['cnt'];
                    foreach($patient_visits as $pv):
                        $pct = $max_v > 0 ? round($pv['cnt'] / $max_v * 100) : 0;
                ?>
                <div class="pbar-item">
                    <div class="pbar-header">
                        <span>👤 <?php echo htmlspecialchars($pv['f_name'] . ' ' . $pv['l_name']); ?></span>
                        <span><?php echo $pv['cnt']; ?> visits</span>
                    </div>
                    <div class="pbar-track"><div class="pbar-fill" style="width:<?php echo $pct; ?>%"></div></div>
                </div>
                <?php endforeach;
                else: ?>
                <div class="empty-state"><div class="icon">🩺</div><p>No visits recorded yet.</p></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>👥 Recent Patients</h3>
                <a href="my-patients.php" class="view-all">View All →</a>
            </div>
            <?php if(count($recent_patients) > 0): ?>
                <?php foreach($recent_patients as $patient): ?>
                    <div class="patient-item">
                        <strong>👤 <?php echo htmlspecialchars($patient['f_name'] . ' ' . $patient['l_name']); ?></strong>
                        <span class="badge <?php echo $patient['permission_type'] == 'write' ? 'badge-write' : 'badge-read'; ?>" style="margin-left:8px;">
                            <?php echo $patient['permission_type'] == 'write' ? 'Read & Write' : 'Read Only'; ?>
                        </span>
                        <br>
                        <span style="color:#666;font-size:0.9rem;">
                            📧 <?php echo htmlspecialchars($patient['email']); ?>
                            <?php if($patient['visit_count'] > 0): ?>
                                • 🩺 <?php echo $patient['visit_count']; ?> visit<?php echo $patient['visit_count'] > 1 ? 's' : ''; ?>
                            <?php endif; ?>
                            <?php if($patient['last_visit']): ?>
                                • Last: <?php echo htmlspecialchars($patient['last_visit']); ?>
                            <?php endif; ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">👥</div>
                    <p>No Patients</p>
                    <p style="font-size:0.9rem;margin-top:10px;">No patient has granted you access yet</p>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<script>
// Visits by Month Chart
new Chart(document.getElementById('visitsChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($visits_labels); ?>,
        datasets: [{
            label: 'Visits',
            data: <?php echo json_encode($visits_data); ?>,
            backgroundColor: 'rgba(39,174,96,0.75)',
            borderRadius: 7
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});

// Appointment Status Chart
new Chart(document.getElementById('aptStatusChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Accepted', 'Rejected', 'Rescheduled'],
        datasets: [{
            data: [<?php echo $apt_status['pending'] . ',' . $apt_status['accepted'] . ',' . $apt_status['rejected'] . ',' . $apt_status['rescheduled']; ?>],
            backgroundColor: ['#F59E0B', '#10B981', '#EF4444', '#6366F1'],
            borderWidth: 0,
            hoverOffset: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '65%',
        plugins: { legend: { display: false } }
    }
});

new Chart(document.getElementById('accessChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Read & Write', 'Read Only'],
        datasets: [{
            data: [<?php echo $access_write . ',' . $access_read; ?>],
            backgroundColor: ['#10B981', '#6366F1'],
            borderWidth: 0,
            hoverOffset: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '65%',
        plugins: { legend: { position: 'bottom' } }
    }
});

</script>
</body>
</html>