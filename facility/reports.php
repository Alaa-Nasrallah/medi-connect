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
    $r = mysqli_stmt_get_result($stmt);
    if($row = mysqli_fetch_assoc($r)) {
        $_SESSION['facility_id'] = $row['facility_id'];
        $facility_id = intval($row['facility_id']);
    } else { die('Error: Not linked to facility.'); }
    mysqli_stmt_close($stmt);
} else {
    $facility_id = intval($_SESSION['facility_id']);
}

$facility = [];
$stmt = mysqli_prepare($conn, "SELECT * FROM facilities WHERE facility_id = ?");
mysqli_stmt_bind_param($stmt, "i", $facility_id);
mysqli_stmt_execute($stmt);
$r = mysqli_stmt_get_result($stmt);
if($row = mysqli_fetch_assoc($r)) { $facility = $row; }
mysqli_stmt_close($stmt);

$facility_name_safe    = htmlspecialchars($facility['facility_name']  ?? '');
$facility_address_safe = htmlspecialchars($facility['address']        ?? '');
$facility_phone_safe   = htmlspecialchars($facility['phone']          ?? '');
$facility_type_safe    = htmlspecialchars($facility['facility_type']  ?? '');

// Report params
$report_type    = isset($_POST['report_type'])    ? $_POST['report_type']           : 'full';
$date_from      = isset($_POST['date_from'])      ? $_POST['date_from']             : date('Y-m-01');
$date_to        = isset($_POST['date_to'])        ? $_POST['date_to']               : date('Y-m-d');
$patient_search = isset($_POST['patient_search']) ? trim($_POST['patient_search'])  : '';
$generate       = isset($_POST['generate']);
$export_pdf     = isset($_POST['export_pdf']);

$report_data  = [];
$report_ready = false;

if($generate || $export_pdf) {
    $report_ready = true;

    // Lab results
    if(in_array($report_type, ['full','lab'])) {
        $sql = "
            SELECT u.f_name, u.l_name, lr.text_date as record_date, lr.test_name,
                   lr.test_result as result_value, lr.normal_range
            FROM lab_results lr
            JOIN medical_records mr ON lr.record_id = mr.record_id
            JOIN users u ON mr.patient_id = u.user_id
            WHERE mr.facility_id = ? AND lr.text_date BETWEEN ? AND ?
        ";
        $params = [$facility_id, $date_from, $date_to];
        $types  = "iss";

        if($patient_search !== '') {
            $sql .= " AND (u.f_name LIKE ? OR u.l_name LIKE ? OR CONCAT(u.f_name,' ',u.l_name) LIKE ?)";
            $like = "%$patient_search%";
            $params[] = $like; $params[] = $like; $params[] = $like;
            $types .= "sss";
        }
        $sql .= " ORDER BY lr.text_date DESC";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $r = mysqli_stmt_get_result($stmt);
        while($row = mysqli_fetch_assoc($r)) { $report_data['lab'][] = $row; }
        mysqli_stmt_close($stmt);
    }

    // Imaging results
    if(in_array($report_type, ['full','imaging'])) {
        $sql = "
            SELECT u.f_name, u.l_name, ir.imaging_date as record_date, ir.imaging_type, ir.report_text
            FROM imaging_results ir
            JOIN medical_records mr ON ir.record_id = mr.record_id
            JOIN users u ON mr.patient_id = u.user_id
            WHERE mr.facility_id = ? AND ir.imaging_date BETWEEN ? AND ?
        ";
        $params = [$facility_id, $date_from, $date_to];
        $types  = "iss";

        if($patient_search !== '') {
            $sql .= " AND (u.f_name LIKE ? OR u.l_name LIKE ? OR CONCAT(u.f_name,' ',u.l_name) LIKE ?)";
            $like = "%$patient_search%";
            $params[] = $like; $params[] = $like; $params[] = $like;
            $types .= "sss";
        }
        $sql .= " ORDER BY ir.imaging_date DESC";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $r = mysqli_stmt_get_result($stmt);
        while($row = mysqli_fetch_assoc($r)) { $report_data['imaging'][] = $row; }
        mysqli_stmt_close($stmt);
    }

    // Patients summary
    if(in_array($report_type, ['full','patients'])) {
        $sql = "
            SELECT DISTINCT u.f_name, u.l_name, u.email,
                (SELECT COUNT(*) FROM medical_records WHERE patient_id = u.user_id AND facility_id = ?) as records_count,
                (SELECT COUNT(*) FROM doctor_visits   WHERE patient_id = u.user_id AND facility_id = ?) as visits_count
            FROM users u
            WHERE u.role = 'patient'
            AND (
                EXISTS (SELECT 1 FROM facility_users      WHERE user_id    = u.user_id AND facility_id        = ?)
                OR EXISTS (SELECT 1 FROM access_permissions WHERE patient_id = u.user_id AND viewer_facility_id = ?)
            )
        ";
        $params = [$facility_id, $facility_id, $facility_id, $facility_id];
        $types  = "iiii";

        if($patient_search !== '') {
            $sql .= " AND (u.f_name LIKE ? OR u.l_name LIKE ? OR CONCAT(u.f_name,' ',u.l_name) LIKE ?)";
            $like = "%$patient_search%";
            $params[] = $like; $params[] = $like; $params[] = $like;
            $types .= "sss";
        }
        $sql .= " ORDER BY u.f_name";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $r = mysqli_stmt_get_result($stmt);
        while($row = mysqli_fetch_assoc($r)) { $report_data['patients'][] = $row; }
        mysqli_stmt_close($stmt);
    }

    // Log the report
    $lab_count   = count($report_data['lab']      ?? []);
    $img_count   = count($report_data['imaging']  ?? []);
    $pat_count   = count($report_data['patients'] ?? []);
    $total_count = $lab_count + $img_count + $pat_count;

    $stmt = mysqli_prepare($conn, "INSERT INTO reports_log (facility_id, generated_by, report_type, date_from, date_to, record_count) VALUES (?,?,?,?,?,?)");
    mysqli_stmt_bind_param($stmt, "iisssi", $facility_id, $admin_id, $report_type, $date_from, $date_to, $total_count);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Recent reports log
$stmt = mysqli_prepare($conn, "SELECT * FROM reports_log WHERE facility_id = ? ORDER BY generated_at DESC LIMIT 10");
mysqli_stmt_bind_param($stmt, "i", $facility_id);
mysqli_stmt_execute($stmt);
$r = mysqli_stmt_get_result($stmt);
$reports_log = [];
while($row = mysqli_fetch_assoc($r)) { $reports_log[] = $row; }
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports – <?php echo $facility_name_safe; ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
        .dashboard-container { display: flex; min-height: 100vh; }

        /* SIDEBAR */
        .sidebar { width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); position: fixed; height: 100vh; overflow-y: auto; z-index: 100; }
        .sidebar-header { padding: 25px 20px; background: linear-gradient(135deg, #FF6B6B 0%, #C92A2A 100%); color: white; }
        .sidebar-header h2 { font-size: 1.3rem; margin-bottom: 5px; }
        .sidebar-header p  { font-size: 0.9rem; opacity: 0.9; }
        .facility-name { font-size: 0.85rem; margin-top: 5px; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.3); }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { padding: 15px 25px; color: #333; text-decoration: none; display: flex; align-items: center; gap: 12px; transition: all 0.3s; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: #ffe3e3; color: #C92A2A; border-left-color: #C92A2A; }
        .menu-item .icon { font-size: 1.3rem; }

        /* MAIN */
        .main-content { margin-left: 280px; flex: 1; padding: 30px; }
        .top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
        .logout-btn { background: #E74C3C; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
        .logout-btn:hover { background: #c0392b; }

        /* CARD */
        .card { background: white; padding: 28px 30px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 22px; }
        .card h3 { color: #2C3E50; font-size: 1.05rem; margin-bottom: 20px; padding-bottom: 14px; border-bottom: 2px solid #f0f0f0; }

        /* FORM */
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 18px; margin-bottom: 20px; }
        .form-group label { display: block; font-size: 0.9rem; font-weight: 600; color: #555; margin-bottom: 7px; }
        .form-group input, .form-group select {
            width: 100%; padding: 11px 14px; border: 2px solid #e0e0e0; border-radius: 10px;
            font-size: 0.92rem; font-family: inherit; transition: all 0.3s; background: white;
        }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #FF6B6B; box-shadow: 0 0 0 3px rgba(255,107,107,0.1); }

        /* Search highlight */
        .search-group input { border-color: #FF6B6B; background: #fff9f9; }
        .search-group input:focus { box-shadow: 0 0 0 3px rgba(255,107,107,0.15); }

        .btn-row { display: flex; gap: 12px; flex-wrap: wrap; }
        .btn-generate {
            padding: 12px 28px;
            background: linear-gradient(135deg, #FF6B6B 0%, #C92A2A 100%);
            color: white; border: none; border-radius: 10px; font-size: 0.95rem;
            cursor: pointer; font-family: inherit; transition: opacity 0.2s;
        }
        .btn-generate:hover { opacity: 0.88; }
        .btn-pdf {
            padding: 12px 28px; background: #1e3a5f; color: white;
            border: none; border-radius: 10px; font-size: 0.95rem;
            cursor: pointer; font-family: inherit; transition: opacity 0.2s;
        }
        .btn-pdf:hover { opacity: 0.85; }

        /* Search badge */
        .search-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: #fff0f0; border: 1px solid #fca5a5;
            color: #991b1b; padding: 4px 12px; border-radius: 999px;
            font-size: 0.8rem; font-weight: 500; margin-bottom: 16px;
        }

        /* REPORT PREVIEW */
        .report-section { margin-bottom: 28px; }
        .section-title {
            font-size: 1rem; font-weight: 700; color: #2C3E50;
            margin-bottom: 14px; display: flex; align-items: center; gap: 8px;
        }
        .section-count {
            background: #fee2e2; color: #991b1b;
            font-size: 0.75rem; padding: 2px 10px; border-radius: 999px;
        }
        table { width: 100%; border-collapse: collapse; font-size: 0.87rem; }
        thead th { background: #f8f9fa; padding: 10px 14px; text-align: left; color: #555; font-weight: 600; border-bottom: 2px solid #e0e0e0; }
        tbody td { padding: 10px 14px; border-bottom: 1px solid #f0f0f0; color: #333; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: #fafafa; }

        /* LOG TABLE */
        .log-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #f5f5f5; font-size: 0.87rem; }
        .log-row:last-child { border-bottom: none; }
        .log-type { padding: 3px 12px; border-radius: 999px; font-size: 0.72rem; font-weight: 500; background: #e0e7ff; color: #3730a3; }
        .log-date { color: #aaa; font-size: 0.78rem; }

        /* EMPTY */
        .empty { text-align: center; padding: 40px; color: #aaa; font-size: 0.9rem; }

        /* PRINT AREA */
        #printArea { display: none; }

        @media print {
            body > * { display: none !important; }
            #printArea { display: block !important; }
            .print-header { margin-bottom: 24px; }
            .print-header h1 { font-size: 1.4rem; color: #C92A2A; }
            .print-header p  { font-size: 0.85rem; color: #666; margin-top: 3px; }
            table { width: 100%; border-collapse: collapse; font-size: 0.82rem; margin-bottom: 20px; }
            thead th { background: #f0f0f0 !important; padding: 8px; border: 1px solid #ccc; }
            tbody td { padding: 7px 8px; border: 1px solid #eee; }
            .print-section-title { font-size: 1rem; font-weight: 700; margin: 18px 0 8px; color: #2C3E50; }
            .print-footer { margin-top: 30px; font-size: 0.75rem; color: #aaa; text-align: center; border-top: 1px solid #eee; padding-top: 10px; }
        }

        @media(max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 16px; }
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
<a href="dashboard.php"          class="menu-item "><span class="icon">📊</span><span>Dashboard</span></a>
<a href="my-patients.php"        class="menu-item"><span class="icon">👥</span><span>Our Patients</span></a>
<a href="upload-lab-results.php" class="menu-item"><span class="icon">🧪</span><span>Upload Lab Results</span></a>
<a href="upload-imaging.php"     class="menu-item"><span class="icon">📷</span><span>Upload Imaging</span></a>
<a href="manage-records.php"     class="menu-item "><span class="icon">✏️</span><span>Manage Records</span></a>
<a href="reports.php"            class="menu-item active"><span class="icon">📊</span><span>Reports</span></a>
<a href="profile.php"            class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="main-content">
        <div class="top-bar">
            <h1>📊 Reports</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <!-- GENERATE FORM -->
        <div class="card">
            <h3>⚙️ Generate Report</h3>
            <form method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label>📋 Report Type</label>
                        <select name="report_type">
                            <option value="full"     <?php if($report_type==='full')     echo 'selected'; ?>>Full Report</option>
                            <option value="lab"      <?php if($report_type==='lab')      echo 'selected'; ?>>Lab Results Only</option>
                            <option value="imaging"  <?php if($report_type==='imaging')  echo 'selected'; ?>>Imaging Only</option>
                            <option value="patients" <?php if($report_type==='patients') echo 'selected'; ?>>Patients Summary</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>📅 From Date</label>
                        <input type="date" name="date_from" value="<?php echo $date_from; ?>" max="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>📅 To Date</label>
                        <input type="date" name="date_to" value="<?php echo $date_to; ?>" max="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group search-group">
                        <label>🔍 Search Patient (optional)</label>
                        <input type="text" name="patient_search"
                               placeholder="First or last name..."
                               value="<?php echo htmlspecialchars($patient_search); ?>">
                    </div>
                </div>
                <div class="btn-row">
                    <button type="submit" name="generate" class="btn-generate">📊 Generate Report</button>
                    <?php if($report_ready): ?>
                        <button type="button" class="btn-pdf" onclick="printReport()">🖨️ Print / Save PDF</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <?php if($report_ready): ?>
        <!-- REPORT PREVIEW -->
        <div class="card">
            <h3>📄 Report Preview — <?php echo $facility_name_safe; ?> &nbsp;|&nbsp; <?php echo $date_from; ?> → <?php echo $date_to; ?></h3>

            <?php if($patient_search !== ''): ?>
                <div class="search-badge">🔍 Filtered by: "<?php echo htmlspecialchars($patient_search); ?>"</div>
            <?php endif; ?>

            <?php if(!empty($report_data['lab'])): ?>
                <div class="report-section">
                    <div class="section-title">🧪 Lab Results <span class="section-count"><?php echo count($report_data['lab']); ?></span></div>
                    <table>
                        <thead>
                            <tr>
                                <th>Patient</th><th>Date</th><th>Test</th>
                                <th>Result</th><th>Normal Range</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($report_data['lab'] as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['f_name'].' '.$row['l_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['record_date']  ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($row['test_name']    ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($row['result_value'] ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($row['normal_range'] ?? '—'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if(!empty($report_data['imaging'])): ?>
                <div class="report-section">
                    <div class="section-title">📷 Imaging Results <span class="section-count"><?php echo count($report_data['imaging']); ?></span></div>
                    <table>
                        <thead>
                            <tr><th>Patient</th><th>Date</th><th>Type</th><th>Report Summary</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($report_data['imaging'] as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['f_name'].' '.$row['l_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['record_date']  ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($row['imaging_type'] ?? '—'); ?></td>
                                <td style="max-width:280px;white-space:normal"><?php echo htmlspecialchars(substr($row['report_text']??'—', 0, 120)) . (strlen($row['report_text']??'')>120?'…':''); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if(!empty($report_data['patients'])): ?>
                <div class="report-section">
                    <div class="section-title">👥 Patients Summary <span class="section-count"><?php echo count($report_data['patients']); ?></span></div>
                    <table>
                        <thead>
                            <tr><th>Name</th><th>Email</th><th>Medical Records</th><th>Visits</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach($report_data['patients'] as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['f_name'].' '.$row['l_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td><?php echo $row['records_count']; ?></td>
                                <td><?php echo $row['visits_count']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <?php if(empty($report_data['lab']) && empty($report_data['imaging']) && empty($report_data['patients'])): ?>
                <div class="empty">
                    <?php if($patient_search !== ''): ?>
                        No data found for patient "<?php echo htmlspecialchars($patient_search); ?>" in the selected period.
                    <?php else: ?>
                        No data found for the selected period and report type.
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- REPORTS LOG -->
        <div class="card">
            <h3>🗂️ Recently Generated Reports</h3>
            <?php if(count($reports_log) > 0): ?>
                <?php foreach($reports_log as $log): ?>
                    <div class="log-row">
                        <div>
                            <span class="log-type"><?php echo ucfirst($log['report_type']); ?></span>
                            &nbsp; <?php echo htmlspecialchars($log['date_from']); ?> → <?php echo htmlspecialchars($log['date_to']); ?>
                            &nbsp; <span style="color:#888;font-size:0.82rem">(<?php echo $log['record_count']; ?> records)</span>
                        </div>
                        <span class="log-date">🕐 <?php echo date('d M Y, H:i', strtotime($log['generated_at'])); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty">No reports generated yet.</div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- PRINT AREA -->
<div id="printArea">
    <div class="print-header">
        <h1>🏥 <?php echo $facility_name_safe; ?> — Medical Report</h1>
        <p>📍 <?php echo $facility_address_safe; ?> &nbsp;|&nbsp; 📞 <?php echo $facility_phone_safe; ?> &nbsp;|&nbsp; 🏷️ <?php echo $facility_type_safe; ?></p>
        <p>Period: <strong><?php echo $date_from; ?></strong> to <strong><?php echo $date_to; ?></strong>
           <?php if($patient_search !== ''): ?> &nbsp;|&nbsp; Patient filter: <strong><?php echo htmlspecialchars($patient_search); ?></strong><?php endif; ?>
           &nbsp;|&nbsp; Generated: <strong><?php echo date('d M Y, H:i'); ?></strong> &nbsp;|&nbsp; By: <?php echo $admin_name; ?></p>
    </div>

    <?php if(!empty($report_data['lab'])): ?>
        <div class="print-section-title">🧪 Lab Results (<?php echo count($report_data['lab']); ?>)</div>
        <table>
            <thead><tr><th>Patient</th><th>Date</th><th>Test</th><th>Result</th><th>Normal Range</th></tr></thead>
            <tbody>
                <?php foreach($report_data['lab'] as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['f_name'].' '.$row['l_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['record_date']  ?? '—'); ?></td>
                    <td><?php echo htmlspecialchars($row['test_name']    ?? '—'); ?></td>
                    <td><?php echo htmlspecialchars($row['result_value'] ?? '—'); ?></td>
                    <td><?php echo htmlspecialchars($row['normal_range'] ?? '—'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if(!empty($report_data['imaging'])): ?>
        <div class="print-section-title">📷 Imaging Results (<?php echo count($report_data['imaging']); ?>)</div>
        <table>
            <thead><tr><th>Patient</th><th>Date</th><th>Type</th><th>Report</th></tr></thead>
            <tbody>
                <?php foreach($report_data['imaging'] as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['f_name'].' '.$row['l_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['record_date']  ?? '—'); ?></td>
                    <td><?php echo htmlspecialchars($row['imaging_type'] ?? '—'); ?></td>
                    <td><?php echo htmlspecialchars($row['report_text']  ?? '—'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if(!empty($report_data['patients'])): ?>
        <div class="print-section-title">👥 Patients Summary (<?php echo count($report_data['patients']); ?>)</div>
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Records</th><th>Visits</th></tr></thead>
            <tbody>
                <?php foreach($report_data['patients'] as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['f_name'].' '.$row['l_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td><?php echo $row['records_count']; ?></td>
                    <td><?php echo $row['visits_count']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="print-footer">Medi-Connect — Confidential Medical Report — <?php echo $facility_name_safe; ?> — <?php echo date('d M Y'); ?></div>
</div>

<script>
function printReport() {
    document.getElementById('printArea').style.display = 'block';
    window.print();
    document.getElementById('printArea').style.display = 'none';
}
</script>
</body>
</html>