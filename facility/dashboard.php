<?php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'facility_admin') {
    header('Location: ../login.php');
    exit();
}

$admin_id   = intval($_SESSION['user_id']);
$admin_name = htmlspecialchars($_SESSION['user_name']);

if(!isset($_SESSION['facility_id'])) {
    $stmt = mysqli_prepare($conn, "SELECT facility_id FROM facility_admins WHERE user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $admin_id);
    mysqli_stmt_execute($stmt);
    $facility_result = mysqli_stmt_get_result($stmt);
    if($facility_row = mysqli_fetch_assoc($facility_result)) {
        $_SESSION['facility_id'] = $facility_row['facility_id'];
        $facility_id = intval($facility_row['facility_id']);
    } else {
        die('Error: This user is not linked to any facility. Please contact the administrator.');
    }
    mysqli_stmt_close($stmt);
} else {
    $facility_id = intval($_SESSION['facility_id']);
}

$facility = [];
$stmt = mysqli_prepare($conn, "SELECT * FROM facilities WHERE facility_id = ?");
mysqli_stmt_bind_param($stmt, "i", $facility_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if($row = mysqli_fetch_assoc($result)) { $facility = $row; }
mysqli_stmt_close($stmt);

$stats = ['total_records' => 0, 'lab_results' => 0, 'imaging_results' => 0, 'my_patients' => 0];

$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM medical_records WHERE facility_id = ?");
mysqli_stmt_bind_param($stmt, "i", $facility_id);
mysqli_stmt_execute($stmt);
$stats['total_records'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM lab_results lr JOIN medical_records mr ON lr.record_id = mr.record_id WHERE mr.facility_id = ?");
mysqli_stmt_bind_param($stmt, "i", $facility_id);
mysqli_stmt_execute($stmt);
$stats['lab_results'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM imaging_results ir JOIN medical_records mr ON ir.record_id = mr.record_id WHERE mr.facility_id = ?");
mysqli_stmt_bind_param($stmt, "i", $facility_id);
mysqli_stmt_execute($stmt);
$stats['imaging_results'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare($conn, "SELECT COUNT(DISTINCT patient_id) as total FROM medical_records WHERE facility_id = ?");
mysqli_stmt_bind_param($stmt, "i", $facility_id);
mysqli_stmt_execute($stmt);
$stats['my_patients'] = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

$recent_records = [];
$stmt = mysqli_prepare($conn, "SELECT mr.*, u.f_name, u.l_name,
    CASE
        WHEN mr.record_type = 'LAB'   THEN (SELECT text_date    FROM lab_results     WHERE record_id = mr.record_id LIMIT 1)
        WHEN mr.record_type = 'Image' THEN (SELECT imaging_date FROM imaging_results WHERE record_id = mr.record_id LIMIT 1)
    END as record_date
    FROM medical_records mr
    JOIN users u ON mr.patient_id = u.user_id
    WHERE mr.facility_id = ?
    ORDER BY mr.record_id DESC
    LIMIT 8");
mysqli_stmt_bind_param($stmt, "i", $facility_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while($row = mysqli_fetch_assoc($result)) { $recent_records[] = $row; }
mysqli_stmt_close($stmt);

$chart_labels = []; $chart_lab = []; $chart_img = [];
for($i = 5; $i >= 0; $i--) {
    $month_start    = date('Y-m-01', strtotime("-$i months"));
    $month_end      = date('Y-m-t',  strtotime("-$i months"));
    $chart_labels[] = date('M Y',    strtotime($month_start));

    $stmt2 = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM lab_results lr JOIN medical_records mr ON lr.record_id = mr.record_id WHERE mr.facility_id = ? AND lr.text_date BETWEEN ? AND ?");
    mysqli_stmt_bind_param($stmt2, "iss", $facility_id, $month_start, $month_end);
    mysqli_stmt_execute($stmt2);
    $chart_lab[] = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2))['total'];
    mysqli_stmt_close($stmt2);

    $stmt3 = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM imaging_results ir JOIN medical_records mr ON ir.record_id = mr.record_id WHERE mr.facility_id = ? AND ir.imaging_date BETWEEN ? AND ?");
    mysqli_stmt_bind_param($stmt3, "iss", $facility_id, $month_start, $month_end);
    mysqli_stmt_execute($stmt3);
    $chart_img[] = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt3))['total'];
    mysqli_stmt_close($stmt3);
}

$facility_name_safe    = htmlspecialchars($facility['facility_name']  ?? '');
$facility_address_safe = htmlspecialchars($facility['address']        ?? '');
$facility_phone_safe   = htmlspecialchars($facility['phone']          ?? '');
$facility_type_safe    = htmlspecialchars($facility['facility_type']  ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – <?php echo $facility_name_safe; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }

        .dashboard-container { display: flex; min-height: 100vh; }

        /* ── SIDEBAR (matches upload-imaging style) ── */
        .sidebar {
            width: 280px;
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 100;
        }
        .sidebar-header {
            padding: 25px 20px;
            background: linear-gradient(135deg, #FF6B6B 0%, #C92A2A 100%);
            color: white;
        }
        .sidebar-header h2  { font-size: 1.3rem; margin-bottom: 5px; }
        .sidebar-header p   { font-size: 0.9rem; opacity: 0.9; }
        .facility-name {
            font-size: 0.85rem; margin-top: 5px;
            padding-top: 8px;
            border-top: 1px solid rgba(255,255,255,0.3);
        }
        .sidebar-menu { padding: 20px 0; }
        .menu-item {
            padding: 15px 25px; color: #333;
            text-decoration: none; display: flex;
            align-items: center; gap: 12px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        .menu-item:hover, .menu-item.active {
            background: #ffe3e3; color: #C92A2A;
            border-left-color: #C92A2A;
        }
        .menu-item .icon { font-size: 1.3rem; }

        /* ── MAIN ── */
        .main-content { margin-left: 280px; flex: 1; padding: 30px; }

        /* ── TOP BAR ── */
        .top-bar {
            background: white; padding: 20px 30px;
            border-radius: 15px; margin-bottom: 30px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
        .logout-btn {
            background: #E74C3C; color: white;
            padding: 10px 20px; border-radius: 8px;
            text-decoration: none; transition: all 0.3s ease;
        }
        .logout-btn:hover { background: #c0392b; }

        /* ── FACILITY BANNER ── */
        .facility-banner {
            background: linear-gradient(135deg, #FF6B6B 0%, #C92A2A 100%);
            color: white; padding: 22px 28px; border-radius: 15px;
            margin-bottom: 25px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 4px 15px rgba(201,42,42,0.3);
        }
        .facility-banner h2 { font-size: 1.5rem; margin-bottom: 5px; }
        .facility-banner p  { opacity: 0.88; font-size: 0.92rem; margin-top: 3px; }
        .type-badge {
            background: rgba(255,255,255,0.2);
            padding: 8px 18px; border-radius: 20px;
            font-size: 0.88rem; white-space: nowrap;
        }

        /* ── STATS ── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px; margin-bottom: 25px;
        }
        .stat-card {
            background: white; padding: 22px; border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
            border-left: 4px solid transparent;
        }
       
        .stat-card.patients { border-left-color: #3B82F6; }
        .stat-card.records  { border-left-color: #8B5CF6; }
        .stat-card.labs     { border-left-color: #10B981; }
        .stat-card.imaging  { border-left-color: #F59E0B; }
        .s-icon  { font-size: 2rem; margin-bottom: 10px; }
        .s-num   { font-size: 2.2rem; font-weight: 700; color: #2C3E50; }
        .s-label { font-size: 0.82rem; color: #6b7280; margin-top: 2px; }

        /* ── CARD (matches upload style) ── */
        .card {
            background: white; padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        .card h3 {
            color: #2C3E50; margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            font-size: 1.1rem;
        }

        /* ── CHARTS ── */
        .charts-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px; margin-bottom: 25px;
        }
        .chart-card {
            background: white; padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .chart-card h3 {
            color: #2C3E50; margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            font-size: 1.05rem;
        }
        .chart-wrap { position: relative; height: 240px; }

        /* ── RECENT RECORDS ── */
        .record-item {
            display: flex; align-items: center; gap: 14px;
            padding: 14px 0; border-bottom: 1px solid #f5f5f5;
            transition: background 0.2s;
        }
        .record-item:last-child { border-bottom: none; }
        .record-item:hover { background: #fff5f5; border-radius: 10px; padding-left: 8px; }
        .record-badge {
            width: 44px; height: 44px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; flex-shrink: 0;
        }
        .badge-lab   { background: #d1fae5; }
        .badge-img   { background: #fef3c7; }
        .badge-other { background: #e0e7ff; }
        .r-name { font-size: 0.93rem; font-weight: 600; color: #2C3E50; }
        .r-date { font-size: 0.78rem; color: #9ca3af; margin-top: 2px; }
        .type-label {
            margin-left: auto; font-size: 0.73rem;
            padding: 4px 12px; border-radius: 20px; font-weight: 500;
        }
        .label-lab   { background: #d1fae5; color: #065f46; }
        .label-img   { background: #fef3c7; color: #92400e; }
        .label-other { background: #e0e7ff; color: #3730a3; }

        .empty-state { text-align: center; padding: 40px; color: #9ca3af; }
        .e-icon { font-size: 3rem; opacity: 0.3; margin-bottom: 10px; }


        @media(max-width: 1100px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .charts-row { grid-template-columns: 1fr; }
        }
        @media(max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 16px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .facility-banner { flex-direction: column; gap: 12px; }
        }
    </style>
</head>
<body>


<div class="dashboard-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>🏥 Medi-Connect</h2>
            <p><?php echo $admin_name; ?></p>
            <div class="facility-name">🏥 <?php echo $facility_name_safe; ?></div>
        </div>
        <nav class="sidebar-menu">
<a href="dashboard.php"          class="menu-item active"><span class="icon">📊</span><span>Dashboard</span></a>
<a href="my-patients.php"        class="menu-item"><span class="icon">👥</span><span>Our Patients</span></a>
<a href="upload-lab-results.php" class="menu-item"><span class="icon">🧪</span><span>Upload Lab Results</span></a>
<a href="upload-imaging.php"     class="menu-item"><span class="icon">📷</span><span>Upload Imaging</span></a>
<a href="manage-records.php"     class="menu-item"><span class="icon">✏️</span><span>Manage Records</span></a>
<a href="reports.php"            class="menu-item"><span class="icon">📊</span><span>Reports</span></a>
<a href="profile.php"            class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="main-content">

        <!-- Top Bar -->
        <div class="top-bar">
            <h1>📊 Dashboard</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <!-- Facility Banner -->
        <div class="facility-banner">
            <div>
                <h2>🏥 <?php echo $facility_name_safe; ?></h2>
                <p>📍 <?php echo $facility_address_safe; ?> &nbsp;•&nbsp; 📞 <?php echo $facility_phone_safe; ?></p>
            </div>
            <div class="type-badge">🏷️ <?php echo $facility_type_safe; ?></div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card patients">
                <div class="s-icon">👥</div>
                <div class="s-num"><?php echo $stats['my_patients']; ?></div>
                <div class="s-label">Patients</div>
            </div>
            <div class="stat-card records">
                <div class="s-icon">📋</div>
                <div class="s-num"><?php echo $stats['total_records']; ?></div>
                <div class="s-label">Medical Records</div>
            </div>
            <div class="stat-card labs">
                <div class="s-icon">🧪</div>
                <div class="s-num"><?php echo $stats['lab_results']; ?></div>
                <div class="s-label">Lab Tests</div>
            </div>
            <div class="stat-card imaging">
                <div class="s-icon">📷</div>
                <div class="s-num"><?php echo $stats['imaging_results']; ?></div>
                <div class="s-label">Imaging Studies</div>
            </div>
        </div>

        <!-- Charts -->
        <div class="charts-row">
            <div class="chart-card">
                <h3>📈 Lab Tests & Imaging — Last 6 Months</h3>
                <div class="chart-wrap">
                    <canvas id="barChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3>🍩 Records Distribution</h3>
                <div class="chart-wrap">
                    <canvas id="doughnutChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Recent Records -->
        <div class="card">
            <h3>📋 Recently Uploaded Records</h3>
            <?php if(count($recent_records) > 0): ?>
                <?php foreach($recent_records as $record): ?>
                    <div class="record-item">
                        <?php if($record['record_type'] == 'LAB'): ?>
                            <div class="record-badge badge-lab">🧪</div>
                            <div>
                                <div class="r-name"><?php echo htmlspecialchars($record['f_name'] . ' ' . $record['l_name']); ?></div>
                                <div class="r-date"><?php echo $record['record_date'] ? '📅 ' . htmlspecialchars($record['record_date']) : 'No date'; ?></div>
                            </div>
                            <span class="type-label label-lab">Lab Test</span>
                        <?php elseif($record['record_type'] == 'Image'): ?>
                            <div class="record-badge badge-img">📷</div>
                            <div>
                                <div class="r-name"><?php echo htmlspecialchars($record['f_name'] . ' ' . $record['l_name']); ?></div>
                                <div class="r-date"><?php echo $record['record_date'] ? '📅 ' . htmlspecialchars($record['record_date']) : 'No date'; ?></div>
                            </div>
                            <span class="type-label label-img">Imaging</span>
                        <?php else: ?>
                            <div class="record-badge badge-other">📄</div>
                            <div>
                                <div class="r-name"><?php echo htmlspecialchars($record['f_name'] . ' ' . $record['l_name']); ?></div>
                                <div class="r-date">No date</div>
                            </div>
                            <span class="type-label label-other">Record</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="e-icon">📋</div>
                    <p>No records uploaded yet.</p>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<script>
const labels  = <?php echo json_encode($chart_labels); ?>;
const labData = <?php echo json_encode($chart_lab); ?>;
const imgData = <?php echo json_encode($chart_img); ?>;

new Chart(document.getElementById('barChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [
            { label: 'Lab Tests', data: labData, backgroundColor: 'rgba(16,185,129,0.75)', borderRadius: 6 },
            { label: 'Imaging',   data: imgData, backgroundColor: 'rgba(245,158,11,0.75)',  borderRadius: 6 }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'top' } },
        scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});

new Chart(document.getElementById('doughnutChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Lab Tests', 'Imaging'],
        datasets: [{
            data: [<?php echo $stats['lab_results']; ?>, <?php echo $stats['imaging_results']; ?>],
            backgroundColor: ['rgba(16,185,129,0.8)', 'rgba(245,158,11,0.8)'],
            borderWidth: 0, hoverOffset: 6
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        cutout: '68%',
        plugins: { legend: { position: 'bottom' } }
    }
});
</script>

</body>
</html>