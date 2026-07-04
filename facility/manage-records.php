<?php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'facility_admin' || !isset($_SESSION['facility_id'])) {
    header('Location: ../login.php');
    exit();
}

$admin_id    = intval($_SESSION['user_id']);
$admin_name  = htmlspecialchars($_SESSION['user_name']);
$facility_id = intval($_SESSION['facility_id']);
$success     = '';
$error       = '';

// Facility info
$facility = [];
$stmt = mysqli_prepare($conn, "SELECT * FROM facilities WHERE facility_id = ?");
mysqli_stmt_bind_param($stmt, "i", $facility_id);
mysqli_stmt_execute($stmt);
$facility = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);
$facility_name_safe = htmlspecialchars($facility['facility_name'] ?? '');

// ─────────────────────────────────────────────
// DELETE LAB
// ─────────────────────────────────────────────
if(isset($_GET['delete_lab']) && is_numeric($_GET['delete_lab'])) {
    $rid = intval($_GET['delete_lab']);

    // verify belongs to this facility
    $stmt = mysqli_prepare($conn, "SELECT mr.record_id, lr.image_path FROM lab_results lr JOIN medical_records mr ON lr.record_id = mr.record_id WHERE lr.result_id = ? AND mr.facility_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $rid, $facility_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if($row) {
        // delete file if exists
        if($row['image_path'] && file_exists('../' . $row['image_path'])) {
            unlink('../' . $row['image_path']);
        }
        $record_id = $row['record_id'];

        $stmt = mysqli_prepare($conn, "DELETE FROM lab_results WHERE result_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $rid);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, "DELETE FROM medical_records WHERE record_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $record_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $success = 'Lab result deleted successfully.';
    } else {
        $error = 'Record not found or access denied.';
    }
}

// ─────────────────────────────────────────────
// DELETE IMAGING
// ─────────────────────────────────────────────
if(isset($_GET['delete_img']) && is_numeric($_GET['delete_img'])) {
    $iid = intval($_GET['delete_img']);

    $stmt = mysqli_prepare($conn, "SELECT mr.record_id, ir.image_path FROM imaging_results ir JOIN medical_records mr ON ir.record_id = mr.record_id WHERE ir.imaging_id = ? AND mr.facility_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $iid, $facility_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if($row) {
        if($row['image_path'] && file_exists('../' . $row['image_path'])) {
            unlink('../' . $row['image_path']);
        }
        $record_id = $row['record_id'];

        $stmt = mysqli_prepare($conn, "DELETE FROM imaging_results WHERE imaging_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $iid);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($conn, "DELETE FROM medical_records WHERE record_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $record_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $success = 'Imaging result deleted successfully.';
    } else {
        $error = 'Record not found or access denied.';
    }
}

// ─────────────────────────────────────────────
// EDIT LAB — POST
// ─────────────────────────────────────────────
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_lab'])) {
    $rid          = intval($_POST['result_id']);
    $test_name    = mysqli_real_escape_string($conn, trim($_POST['test_name']));
    $test_result  = mysqli_real_escape_string($conn, trim($_POST['test_result']));
    $normal_range = mysqli_real_escape_string($conn, trim($_POST['normal_range']));
    $text_date    = mysqli_real_escape_string($conn, $_POST['text_date']);

    // verify ownership
    $stmt = mysqli_prepare($conn, "SELECT lr.result_id, lr.image_path FROM lab_results lr JOIN medical_records mr ON lr.record_id = mr.record_id WHERE lr.result_id = ? AND mr.facility_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $rid, $facility_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if($row) {
        $new_path = $row['image_path'];

        // new file?
        if(isset($_FILES['lab_file']) && $_FILES['lab_file']['size'] > 0) {
            $target_dir = "../uploads/lab_images/";
            if(!is_dir($target_dir)) mkdir($target_dir, 0755, true);
            $ext      = pathinfo($_FILES['lab_file']['name'], PATHINFO_EXTENSION);
            $fname    = "lab_" . $rid . "_" . time() . "." . $ext;
            if(move_uploaded_file($_FILES['lab_file']['tmp_name'], $target_dir . $fname)) {
                // delete old
                if($new_path && file_exists('../' . $new_path)) unlink('../' . $new_path);
                $new_path = "uploads/lab_images/" . $fname;
            }
        }

        $path_sql = $new_path ? "'$new_path'" : "NULL";
        $stmt = mysqli_prepare($conn, "UPDATE lab_results SET test_name=?, test_result=?, normal_range=?, text_date=?, image_path=$path_sql WHERE result_id=?");
        mysqli_stmt_bind_param($stmt, "ssssi", $test_name, $test_result, $normal_range, $text_date, $rid);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $success = 'Lab result updated successfully.';
    } else {
        $error = 'Record not found or access denied.';
    }
}

// ─────────────────────────────────────────────
// EDIT IMAGING — POST
// ─────────────────────────────────────────────
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_img'])) {
    $iid          = intval($_POST['imaging_id']);
    $imaging_type = mysqli_real_escape_string($conn, trim($_POST['imaging_type']));
    $report_text  = mysqli_real_escape_string($conn, trim($_POST['report_text']));
    $imaging_date = mysqli_real_escape_string($conn, $_POST['imaging_date']);

    $stmt = mysqli_prepare($conn, "SELECT ir.imaging_id, ir.image_path FROM imaging_results ir JOIN medical_records mr ON ir.record_id = mr.record_id WHERE ir.imaging_id = ? AND mr.facility_id = ?");
    mysqli_stmt_bind_param($stmt, "ii", $iid, $facility_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if($row) {
        $new_path = $row['image_path'];

        if(isset($_FILES['img_file']) && $_FILES['img_file']['size'] > 0) {
            $target_dir = "../uploads/medical_images/";
            if(!is_dir($target_dir)) mkdir($target_dir, 0755, true);
            $ext   = pathinfo($_FILES['img_file']['name'], PATHINFO_EXTENSION);
            $fname = "img_" . $iid . "_" . time() . "." . $ext;
            if(move_uploaded_file($_FILES['img_file']['tmp_name'], $target_dir . $fname)) {
                if($new_path && file_exists('../' . $new_path)) unlink('../' . $new_path);
                $new_path = "uploads/medical_images/" . $fname;
            }
        }

        $path_sql = $new_path ? "'$new_path'" : "NULL";
        $stmt = mysqli_prepare($conn, "UPDATE imaging_results SET imaging_type=?, report_text=?, imaging_date=?, image_path=$path_sql WHERE imaging_id=?");
        mysqli_stmt_bind_param($stmt, "sssi", $imaging_type, $report_text, $imaging_date, $iid);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $success = 'Imaging result updated successfully.';
    } else {
        $error = 'Record not found or access denied.';
    }
}

// ─────────────────────────────────────────────
// FETCH DATA
// ─────────────────────────────────────────────
$tab    = isset($_GET['tab'])    ? $_GET['tab']    : 'lab';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// LAB RECORDS
$lab_records = [];
$search_sql  = $search ? "AND (u.f_name LIKE '%$search%' OR u.l_name LIKE '%$search%' OR lr.test_name LIKE '%$search%')" : '';
$query = "SELECT lr.*, u.f_name, u.l_name, mr.record_id
          FROM lab_results lr
          JOIN medical_records mr ON lr.record_id = mr.record_id
          JOIN users u ON mr.patient_id = u.user_id
          WHERE mr.facility_id = $facility_id $search_sql
          ORDER BY lr.text_date DESC, lr.result_id DESC";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) { $lab_records[] = $row; }

// IMAGING RECORDS
$img_records = [];
$search_sql2 = $search ? "AND (u.f_name LIKE '%$search%' OR u.l_name LIKE '%$search%' OR ir.imaging_type LIKE '%$search%')" : '';
$query2 = "SELECT ir.*, u.f_name, u.l_name, mr.record_id
           FROM imaging_results ir
           JOIN medical_records mr ON ir.record_id = mr.record_id
           JOIN users u ON mr.patient_id = u.user_id
           WHERE mr.facility_id = $facility_id $search_sql2
           ORDER BY ir.imaging_date DESC, ir.imaging_id DESC";
$result2 = mysqli_query($conn, $query2);
while($row = mysqli_fetch_assoc($result2)) { $img_records[] = $row; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Records – <?php echo $facility_name_safe; ?></title>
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

        /* ALERTS */
        .alert { padding: 14px 20px; border-radius: 10px; margin-bottom: 20px; font-size: 0.92rem; }
        .alert-success { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }
        .alert-error   { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }

        /* SEARCH */
        .search-bar { background: white; padding: 16px 22px; border-radius: 15px; margin-bottom: 18px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; gap: 10px; }
        .search-bar input { flex: 1; padding: 10px 14px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 0.92rem; font-family: inherit; }
        .search-bar input:focus { outline: none; border-color: #FF6B6B; }
        .search-bar button { padding: 10px 22px; background: linear-gradient(135deg,#FF6B6B,#C92A2A); color: white; border: none; border-radius: 10px; cursor: pointer; font-size: 0.9rem; }
        .search-bar a { padding: 10px 16px; background: #f0f0f0; color: #666; border-radius: 10px; text-decoration: none; font-size: 0.88rem; display: flex; align-items: center; }

        /* TABS */
        .tabs { display: flex; gap: 10px; margin-bottom: 18px; }
        .tab-btn { padding: 10px 26px; border-radius: 999px; border: 2px solid #e0e0e0; background: white; color: #666; font-size: 0.9rem; cursor: pointer; text-decoration: none; transition: all 0.2s; font-family: inherit; }
        .tab-btn:hover { border-color: #FF6B6B; color: #C92A2A; }
        .tab-btn.active { background: linear-gradient(135deg,#FF6B6B,#C92A2A); color: white; border-color: transparent; }

        /* CARD */
        .card { background: white; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; }
        .card-header { padding: 16px 24px; border-bottom: 2px solid #f0f0f0; display: flex; justify-content: space-between; align-items: center; }
        .card-header h3 { color: #2C3E50; font-size: 1.05rem; }

        /* TABLE */
        table { width: 100%; border-collapse: collapse; font-size: 0.87rem; }
        thead th { background: #f8f9fa; padding: 12px 16px; text-align: left; color: #555; font-weight: 600; border-bottom: 2px solid #e0e0e0; white-space: nowrap; }
        tbody td { padding: 12px 16px; border-bottom: 1px solid #f0f0f0; color: #333; vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: #fafafa; }

        .patient-name { font-weight: 600; color: #2C3E50; }
        .date-cell    { color: #888; font-size: 0.82rem; white-space: nowrap; }
        .file-link    { color: #C92A2A; text-decoration: none; font-size: 0.82rem; }
        .file-link:hover { text-decoration: underline; }

        /* ACTION BTNS */
        .btn-edit { padding: 6px 14px; background: #fef3c7; color: #92400e; border: none; border-radius: 8px; cursor: pointer; font-size: 0.8rem; font-family: inherit; transition: all 0.2s; }
        .btn-edit:hover { background: #fde68a; }
        .btn-del  { padding: 6px 14px; background: #fee2e2; color: #991b1b; border: none; border-radius: 8px; cursor: pointer; font-size: 0.8rem; font-family: inherit; transition: all 0.2s; text-decoration: none; display: inline-block; }
        .btn-del:hover { background: #fecaca; }

        /* EMPTY */
        .empty { text-align: center; padding: 50px; color: #aaa; }
        .empty .eicon { font-size: 3rem; opacity: 0.2; margin-bottom: 12px; }

        /* MODAL */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 999; align-items: center; justify-content: center; }
        .modal-overlay.open { display: flex; }
        .modal { background: white; border-radius: 18px; padding: 30px; width: 90%; max-width: 540px; max-height: 85vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.2); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; padding-bottom: 14px; border-bottom: 2px solid #f0f0f0; }
        .modal-header h3 { color: #2C3E50; font-size: 1.1rem; }
        .modal-close { background: none; border: none; font-size: 1.4rem; cursor: pointer; color: #999; }
        .modal-close:hover { color: #C92A2A; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.88rem; font-weight: 600; color: #555; margin-bottom: 6px; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 10px 14px; border: 2px solid #e0e0e0; border-radius: 10px;
            font-size: 0.92rem; font-family: inherit; transition: all 0.3s;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #FF6B6B; box-shadow: 0 0 0 3px rgba(255,107,107,0.1); }
        .form-group textarea { resize: vertical; min-height: 100px; }
        .file-upload-area { border: 2px dashed #FF6B6B; border-radius: 12px; padding: 20px; text-align: center; cursor: pointer; background: #fff5f5; transition: all 0.3s; }
        .file-upload-area:hover { background: #ffe3e3; }
        .current-file { font-size: 0.8rem; color: #888; margin-top: 6px; }
        .btn-save { width: 100%; padding: 12px; background: linear-gradient(135deg,#FF6B6B,#C92A2A); color: white; border: none; border-radius: 10px; font-size: 0.95rem; cursor: pointer; font-family: inherit; margin-top: 6px; transition: opacity 0.2s; }
        .btn-save:hover { opacity: 0.88; }

        @media(max-width:768px) {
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
<a href="manage-records.php"     class="menu-item active"><span class="icon">✏️</span><span>Manage Records</span></a>
<a href="reports.php"            class="menu-item"><span class="icon">📊</span><span>Reports</span></a>
<a href="profile.php"            class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="main-content">
        <div class="top-bar">
            <h1>✏️ Manage Records</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <?php if($success): ?><div class="alert alert-success">✅ <?php echo $success; ?></div><?php endif; ?>
        <?php if($error):   ?><div class="alert alert-error">⚠️ <?php echo $error; ?></div><?php endif; ?>

        <!-- SEARCH -->
        <form method="GET" action="">
            <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab); ?>">
            <div class="search-bar">
                <input type="text" name="search" placeholder="Search by patient name or test type..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">🔍 Search</button>
                <?php if($search): ?><a href="?tab=<?php echo $tab; ?>">✕ Clear</a><?php endif; ?>
            </div>
        </form>

        <!-- TABS -->
        <div class="tabs">
            <a href="?tab=lab&search=<?php echo urlencode($search); ?>"
               class="tab-btn <?php echo $tab==='lab'?'active':''; ?>">
               🧪 Lab Results <span style="font-size:0.78rem;opacity:0.8">(<?php echo count($lab_records); ?>)</span>
            </a>
            <a href="?tab=imaging&search=<?php echo urlencode($search); ?>"
               class="tab-btn <?php echo $tab==='imaging'?'active':''; ?>">
               📷 Imaging Results <span style="font-size:0.78rem;opacity:0.8">(<?php echo count($img_records); ?>)</span>
            </a>
        </div>

        <!-- LAB TAB -->
        <?php if($tab === 'lab'): ?>
        <div class="card">
            <div class="card-header">
                <h3>🧪 Lab Results</h3>
                <span style="font-size:0.82rem;color:#aaa"><?php echo count($lab_records); ?> records</span>
            </div>
            <?php if(count($lab_records) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Test Name</th>
                        <th>Result</th>
                        <th>Normal Range</th>
                        <th>Date</th>
                        <th>File</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($lab_records as $r): ?>
                    <tr>
                        <td><span class="patient-name">👤 <?php echo htmlspecialchars($r['f_name'].' '.$r['l_name']); ?></span></td>
                        <td><?php echo htmlspecialchars($r['test_name'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($r['test_result'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($r['normal_range'] ?? '—'); ?></td>
                        <td class="date-cell"><?php echo htmlspecialchars($r['text_date'] ?? '—'); ?></td>
                        <td>
                            <?php if($r['image_path']): ?>
                                <a href="../<?php echo htmlspecialchars($r['image_path']); ?>" target="_blank" class="file-link">📎 View</a>
                            <?php else: ?>
                                <span style="color:#ccc;font-size:0.8rem">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn-edit" onclick="openLabModal(
                                <?php echo $r['result_id']; ?>,
                                '<?php echo addslashes($r['test_name'] ?? ''); ?>',
                                '<?php echo addslashes($r['test_result'] ?? ''); ?>',
                                '<?php echo addslashes($r['normal_range'] ?? ''); ?>',
                                '<?php echo $r['text_date'] ?? ''; ?>',
                                '<?php echo addslashes($r['image_path'] ?? ''); ?>'
                            )">✏️ Edit</button>
                            <a href="?delete_lab=<?php echo $r['result_id']; ?>&tab=lab&search=<?php echo urlencode($search); ?>"
                               class="btn-del"
                               onclick="return confirm('Delete this lab result? This cannot be undone.')">🗑 Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty"><div class="eicon">🧪</div><p>No lab results found.</p></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- IMAGING TAB -->
        <?php if($tab === 'imaging'): ?>
        <div class="card">
            <div class="card-header">
                <h3>📷 Imaging Results</h3>
                <span style="font-size:0.82rem;color:#aaa"><?php echo count($img_records); ?> records</span>
            </div>
            <?php if(count($img_records) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Patient</th>
                        <th>Type</th>
                        <th>Report</th>
                        <th>Date</th>
                        <th>File</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($img_records as $r): ?>
                    <tr>
                        <td><span class="patient-name">👤 <?php echo htmlspecialchars($r['f_name'].' '.$r['l_name']); ?></span></td>
                        <td><?php echo htmlspecialchars($r['imaging_type'] ?? '—'); ?></td>
                        <td style="max-width:220px;white-space:normal;font-size:0.82rem;color:#555">
                            <?php echo htmlspecialchars(substr($r['report_text'] ?? '—', 0, 80)) . (strlen($r['report_text']??'') > 80 ? '…' : ''); ?>
                        </td>
                        <td class="date-cell"><?php echo htmlspecialchars($r['imaging_date'] ?? '—'); ?></td>
                        <td>
                            <?php if($r['image_path']): ?>
                                <a href="../<?php echo htmlspecialchars($r['image_path']); ?>" target="_blank" class="file-link">📎 View</a>
                            <?php else: ?>
                                <span style="color:#ccc;font-size:0.8rem">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn-edit" onclick="openImgModal(
                                <?php echo $r['imaging_id']; ?>,
                                '<?php echo addslashes($r['imaging_type'] ?? ''); ?>',
                                '<?php echo addslashes($r['report_text'] ?? ''); ?>',
                                '<?php echo $r['imaging_date'] ?? ''; ?>',
                                '<?php echo addslashes($r['image_path'] ?? ''); ?>'
                            )">✏️ Edit</button>
                            <a href="?delete_img=<?php echo $r['imaging_id']; ?>&tab=imaging&search=<?php echo urlencode($search); ?>"
                               class="btn-del"
                               onclick="return confirm('Delete this imaging result? This cannot be undone.')">🗑 Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty"><div class="eicon">📷</div><p>No imaging results found.</p></div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </main>
</div>

<!-- EDIT LAB MODAL -->
<div class="modal-overlay" id="labModal">
    <div class="modal">
        <div class="modal-header">
            <h3>✏️ Edit Lab Result</h3>
            <button class="modal-close" onclick="closeModal('labModal')">✕</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="result_id" id="labResultId">
            <div class="form-group">
                <label>🧪 Test Name</label>
                <input type="text" name="test_name" id="labTestName">
            </div>
            <div class="form-group">
                <label>📊 Result</label>
                <input type="text" name="test_result" id="labTestResult">
            </div>
            <div class="form-group">
                <label>📏 Normal Range</label>
                <input type="text" name="normal_range" id="labNormalRange">
            </div>
            <div class="form-group">
                <label>📅 Test Date</label>
                <input type="date" name="text_date" id="labDate" max="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group">
                <label>📎 Replace File (Optional)</label>
                <div class="file-upload-area" onclick="document.getElementById('labFile').click()">
                    <div style="font-size:1.5rem">📄</div>
                    <p style="color:#666;font-size:0.85rem;margin-top:6px">Click to choose new file</p>
                </div>
                <input type="file" id="labFile" name="lab_file" accept=".pdf,.jpg,.jpeg,.png" style="display:none">
                <div class="current-file" id="labCurrentFile"></div>
                <div id="labFileName" style="font-size:0.82rem;color:#28a745;margin-top:4px"></div>
            </div>
            <button type="submit" name="edit_lab" class="btn-save">💾 Save Changes</button>
        </form>
    </div>
</div>

<!-- EDIT IMAGING MODAL -->
<div class="modal-overlay" id="imgModal">
    <div class="modal">
        <div class="modal-header">
            <h3>✏️ Edit Imaging Result</h3>
            <button class="modal-close" onclick="closeModal('imgModal')">✕</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="imaging_id" id="imgId">
            <div class="form-group">
                <label>📷 Imaging Type</label>
                <select name="imaging_type" id="imgType">
                    <option value="X-Ray">X-Ray</option>
                    <option value="CT Scan">CT Scan</option>
                    <option value="MRI">MRI</option>
                    <option value="Ultrasound">Ultrasound</option>
                </select>
            </div>
            <div class="form-group">
                <label>📝 Report</label>
                <textarea name="report_text" id="imgReport"></textarea>
            </div>
            <div class="form-group">
                <label>📅 Imaging Date</label>
                <input type="date" name="imaging_date" id="imgDate" max="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group">
                <label>📎 Replace File (Optional)</label>
                <div class="file-upload-area" onclick="document.getElementById('imgFile').click()">
                    <div style="font-size:1.5rem">📄</div>
                    <p style="color:#666;font-size:0.85rem;margin-top:6px">Click to choose new file</p>
                </div>
                <input type="file" id="imgFile" name="img_file" accept=".pdf,.jpg,.jpeg,.png" style="display:none">
                <div class="current-file" id="imgCurrentFile"></div>
                <div id="imgFileName" style="font-size:0.82rem;color:#28a745;margin-top:4px"></div>
            </div>
            <button type="submit" name="edit_img" class="btn-save">💾 Save Changes</button>
        </form>
    </div>
</div>

<script>
function openLabModal(id, testName, testResult, normalRange, date, filePath) {
    document.getElementById('labResultId').value    = id;
    document.getElementById('labTestName').value    = testName;
    document.getElementById('labTestResult').value  = testResult;
    document.getElementById('labNormalRange').value = normalRange;
    document.getElementById('labDate').value        = date;
    document.getElementById('labCurrentFile').textContent = filePath ? '📎 Current file: ' + filePath.split('/').pop() : 'No file uploaded';
    document.getElementById('labFileName').textContent = '';
    document.getElementById('labModal').classList.add('open');
}

function openImgModal(id, type, report, date, filePath) {
    document.getElementById('imgId').value       = id;
    document.getElementById('imgType').value     = type;
    document.getElementById('imgReport').value   = report;
    document.getElementById('imgDate').value     = date;
    document.getElementById('imgCurrentFile').textContent = filePath ? '📎 Current file: ' + filePath.split('/').pop() : 'No file uploaded';
    document.getElementById('imgFileName').textContent = '';
    document.getElementById('imgModal').classList.add('open');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('open');
}

// close on outside click
document.querySelectorAll('.modal-overlay').forEach(function(el) {
    el.addEventListener('click', function(e) {
        if(e.target === el) el.classList.remove('open');
    });
});

document.addEventListener('keydown', function(e) {
    if(e.key === 'Escape') document.querySelectorAll('.modal-overlay').forEach(el => el.classList.remove('open'));
});

// file name display
document.getElementById('labFile').addEventListener('change', function() {
    document.getElementById('labFileName').textContent = this.files[0] ? '✅ ' + this.files[0].name : '';
});
document.getElementById('imgFile').addEventListener('change', function() {
    document.getElementById('imgFileName').textContent = this.files[0] ? '✅ ' + this.files[0].name : '';
});
</script>
</body>
</html>