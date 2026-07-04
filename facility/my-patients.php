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
    } else {
        die('Error: User not linked to a facility.');
    }
    mysqli_stmt_close($stmt);
} else {
    $facility_id = intval($_SESSION['facility_id']);
}

// Facility info
$facility = [];
$stmt = mysqli_prepare($conn, "SELECT * FROM facilities WHERE facility_id = ?");
mysqli_stmt_bind_param($stmt, "i", $facility_id);
mysqli_stmt_execute($stmt);
$r = mysqli_stmt_get_result($stmt);
if($row = mysqli_fetch_assoc($r)) { $facility = $row; }
mysqli_stmt_close($stmt);

// Search & filter params
$search      = isset($_GET['search'])      ? trim($_GET['search'])         : '';
$filter_type = isset($_GET['filter_type']) ? trim($_GET['filter_type'])    : 'all';

// Build query with search support
$search_condition = '';
$params           = [$facility_id, $facility_id];
$types            = 'ii';

if($search !== '') {
    $search_condition = "AND (u.f_name LIKE ? OR u.l_name LIKE ? OR u.email LIKE ? OR CONCAT(u.f_name,' ',u.l_name) LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
    $types   .= 'ssss';
}

$having = '';
if($filter_type === 'has_records')  { $having = 'HAVING records_count > 0'; }
if($filter_type === 'has_visits')   { $having = 'HAVING visits_count > 0'; }
if($filter_type === 'no_records')   { $having = 'HAVING records_count = 0'; }

$sql = "SELECT DISTINCT u.user_id, u.f_name, u.l_name, u.email,
        (SELECT COUNT(*) FROM medical_records WHERE patient_id = u.user_id AND facility_id = ?) as records_count,
        (SELECT COUNT(*) FROM doctor_visits   WHERE patient_id = u.user_id AND facility_id = ?) as visits_count,
        (SELECT MAX(visit_date) FROM doctor_visits WHERE patient_id = u.user_id AND facility_id = $facility_id) as last_visit,
        (SELECT COUNT(*) FROM lab_results lr JOIN medical_records mr ON lr.record_id = mr.record_id WHERE mr.patient_id = u.user_id AND mr.facility_id = $facility_id) as lab_count,
        (SELECT COUNT(*) FROM imaging_results ir JOIN medical_records mr ON ir.record_id = mr.record_id WHERE mr.patient_id = u.user_id AND mr.facility_id = $facility_id) as img_count
        FROM users u
        WHERE u.role = 'patient'
        AND (
            EXISTS (SELECT 1 FROM facility_users      WHERE user_id    = u.user_id AND facility_id        = $facility_id)
            OR EXISTS (SELECT 1 FROM access_permissions WHERE patient_id = u.user_id AND viewer_facility_id = $facility_id)
        )
        $search_condition
        $having
        ORDER BY u.f_name, u.l_name";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result   = mysqli_stmt_get_result($stmt);
$patients = [];
while($row = mysqli_fetch_assoc($result)) { $patients[] = $row; }
mysqli_stmt_close($stmt);

$facility_name_safe = htmlspecialchars($facility['facility_name'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Patients – <?php echo $facility_name_safe; ?></title>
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
        .logout-btn { background: #E74C3C; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; transition: all 0.3s; }
        .logout-btn:hover { background: #c0392b; }

        /* SEARCH & FILTER BAR */
        .search-bar {
            background: white; padding: 20px 25px; border-radius: 15px;
            margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex; gap: 12px; align-items: center; flex-wrap: wrap;
        }
        .search-input-wrap { flex: 1; min-width: 220px; position: relative; }
        .search-input-wrap .search-icon { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); font-size: 1rem; color: #aaa; }
        .search-input-wrap input {
            width: 100%; padding: 11px 14px 11px 40px;
            border: 2px solid #e0e0e0; border-radius: 10px;
            font-size: 0.95rem; font-family: inherit;
            transition: all 0.3s;
        }
        .search-input-wrap input:focus { outline: none; border-color: #FF6B6B; box-shadow: 0 0 0 3px rgba(255,107,107,0.1); }
        .filter-select {
            padding: 11px 16px; border: 2px solid #e0e0e0; border-radius: 10px;
            font-size: 0.9rem; font-family: inherit; background: white; cursor: pointer;
            transition: all 0.3s;
        }
        .filter-select:focus { outline: none; border-color: #FF6B6B; }
        .search-btn {
            padding: 11px 24px;
            background: linear-gradient(135deg, #FF6B6B 0%, #C92A2A 100%);
            color: white; border: none; border-radius: 10px;
            font-size: 0.95rem; cursor: pointer; font-family: inherit;
            transition: opacity 0.2s;
        }
        .search-btn:hover { opacity: 0.88; }
        .clear-btn {
            padding: 11px 18px; background: #f0f0f0; color: #666;
            border: none; border-radius: 10px; font-size: 0.9rem;
            cursor: pointer; font-family: inherit; text-decoration: none;
            display: inline-flex; align-items: center;
        }
        .clear-btn:hover { background: #e0e0e0; }

        /* STATS ROW */
        .stats-mini { display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; }
        .stat-mini-card {
            background: white; padding: 14px 20px; border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05); flex: 1; min-width: 120px;
            border-left: 4px solid #FF6B6B; text-align: center;
        }
        .stat-mini-card .n { font-size: 1.6rem; font-weight: 700; color: #C92A2A; }
        .stat-mini-card .l { font-size: 0.78rem; color: #888; margin-top: 2px; }

        /* CARD */
        .card { background: white; padding: 25px 30px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .card-header h3 { color: #2C3E50; font-size: 1.1rem; }
        .results-count { font-size: 0.82rem; color: #888; }

        /* PATIENT CARDS */
        .patients-grid { display: grid; gap: 14px; }
        .patient-card {
            padding: 18px 20px; background: #f8f9fa; border-radius: 12px;
            border-left: 4px solid #FF6B6B; transition: all 0.3s;
            display: flex; align-items: center; gap: 16px;
        }
        .patient-card:hover { background: #fff0f0; transform: translateX(4px); box-shadow: 0 3px 12px rgba(201,42,42,0.12); }

        .patient-avatar {
            width: 50px; height: 50px; border-radius: 50%;
            background: linear-gradient(135deg, #FF6B6B, #C92A2A);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; font-weight: 700; color: white; flex-shrink: 0;
        }
        .patient-info { flex: 1; }
        .patient-name  { font-size: 1.05rem; font-weight: 600; color: #2C3E50; }
        .patient-email { color: #7f8c8d; font-size: 0.85rem; margin-top: 2px; }

        .patient-stats { display: flex; gap: 16px; margin-top: 8px; flex-wrap: wrap; }
        .pstat { font-size: 0.82rem; color: #666; display: flex; align-items: center; gap: 4px; }
        .pstat strong { color: #C92A2A; }

        .patient-actions { display: flex; gap: 8px; flex-shrink: 0; }
        .btn-view {
            padding: 7px 16px; background: linear-gradient(135deg, #FF6B6B, #C92A2A);
            color: white; border: none; border-radius: 8px; font-size: 0.82rem;
            cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;
            transition: opacity 0.2s;
        }
        .btn-view:hover { opacity: 0.85; }

        /* BADGES */
        .badge {
            display: inline-block; padding: 3px 10px; border-radius: 999px;
            font-size: 0.72rem; font-weight: 500;
        }
        .badge-lab   { background: #d1fae5; color: #065f46; }
        .badge-img   { background: #fef3c7; color: #92400e; }

        /* EMPTY STATE */
        .empty-state { text-align: center; padding: 50px 20px; color: #9ca3af; }
        .empty-state .icon { font-size: 3.5rem; opacity: 0.25; margin-bottom: 12px; }
        .empty-state p { font-size: 0.95rem; }

        /* MODAL OVERLAY */
        .modal-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.45); z-index: 999;
            align-items: center; justify-content: center;
        }
        .modal-overlay.open { display: flex; }
        .modal {
            background: white; border-radius: 18px; padding: 30px;
            width: 90%; max-width: 520px; max-height: 80vh; overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2); position: relative;
        }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 14px; border-bottom: 2px solid #f0f0f0; }
        .modal-header h3 { color: #2C3E50; font-size: 1.15rem; }
        .modal-close { background: none; border: none; font-size: 1.4rem; cursor: pointer; color: #999; line-height: 1; }
        .modal-close:hover { color: #C92A2A; }
        .modal-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f5f5f5; font-size: 0.9rem; }
        .modal-row:last-child { border-bottom: none; }
        .modal-label { color: #888; }
        .modal-value { font-weight: 600; color: #2C3E50; }

        @media(max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 16px; }
            .patient-card { flex-direction: column; align-items: flex-start; }
            .patient-actions { width: 100%; }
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
<a href="my-patients.php"        class="menu-item active"><span class="icon">👥</span><span>Our Patients</span></a>
<a href="upload-lab-results.php" class="menu-item"><span class="icon">🧪</span><span>Upload Lab Results</span></a>
<a href="upload-imaging.php"     class="menu-item"><span class="icon">📷</span><span>Upload Imaging</span></a>
<a href="manage-records.php"     class="menu-item "><span class="icon">✏️</span><span>Manage Records</span></a>
<a href="reports.php"            class="menu-item"><span class="icon">📊</span><span>Reports</span></a>
<a href="profile.php"            class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
        </nav>
    </aside>

    <!-- MAIN -->
    <main class="main-content">
        <div class="top-bar">
            <h1>👥 Our Patients</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <!-- SEARCH BAR -->
        <form method="GET" action="">
            <div class="search-bar">
                <div class="search-input-wrap">
                    <span class="search-icon">🔍</span>
                    <input
                        type="text"
                        name="search"
                        placeholder="Search by name or email..."
                        value="<?php echo htmlspecialchars($search); ?>"
                    >
                </div>
                <select name="filter_type" class="filter-select">
                    <option value="all"         <?php if($filter_type==='all')         echo 'selected'; ?>>All Patients</option>
                    <option value="has_records" <?php if($filter_type==='has_records') echo 'selected'; ?>>Has Records</option>
                    <option value="has_visits"  <?php if($filter_type==='has_visits')  echo 'selected'; ?>>Has Visits</option>
                    <option value="no_records"  <?php if($filter_type==='no_records')  echo 'selected'; ?>>No Records Yet</option>
                </select>
                <button type="submit" class="search-btn">Search</button>
                <?php if($search !== '' || $filter_type !== 'all'): ?>
                    <a href="my-patients.php" class="clear-btn">✕ Clear</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- MINI STATS -->
        <?php
        $total_patients = count($patients);
        $total_records  = array_sum(array_column($patients, 'records_count'));
        $total_labs     = array_sum(array_column($patients, 'lab_count'));
        $total_imgs     = array_sum(array_column($patients, 'img_count'));
        ?>
        <div class="stats-mini">
            <div class="stat-mini-card">
                <div class="n"><?php echo $total_patients; ?></div>
                <div class="l">Patients<?php echo ($search||$filter_type!=='all')?' (filtered)':''; ?></div>
            </div>
            <div class="stat-mini-card">
                <div class="n"><?php echo $total_records; ?></div>
                <div class="l">Total Records</div>
            </div>
            <div class="stat-mini-card">
                <div class="n"><?php echo $total_labs; ?></div>
                <div class="l">Lab Results</div>
            </div>
            <div class="stat-mini-card">
                <div class="n"><?php echo $total_imgs; ?></div>
                <div class="l">Imaging</div>
            </div>
        </div>

        <!-- PATIENTS LIST -->
        <div class="card">
            <div class="card-header">
                <h3>Patients at <?php echo $facility_name_safe; ?></h3>
                <span class="results-count">
                    <?php if($search||$filter_type!=='all'): ?>
                        <?php echo $total_patients; ?> result<?php echo $total_patients!=1?'s':''; ?> found
                    <?php endif; ?>
                </span>
            </div>

            <?php if(count($patients) > 0): ?>
                <div class="patients-grid">
                    <?php foreach($patients as $p): ?>
                        <?php
                        $initials = strtoupper(substr($p['f_name'],0,1) . substr($p['l_name'],0,1));
                        $name     = htmlspecialchars($p['f_name'] . ' ' . $p['l_name']);
                        $email    = htmlspecialchars($p['email']);
                        ?>
                        <div class="patient-card">
                            <div class="patient-avatar"><?php echo $initials; ?></div>
                            <div class="patient-info">
                                <div class="patient-name"><?php echo $name; ?></div>
                                <div class="patient-email">📧 <?php echo $email; ?></div>
                                <div class="patient-stats">
                                    <div class="pstat">📋 Records: <strong><?php echo $p['records_count']; ?></strong></div>
                                    <div class="pstat">🩺 Visits: <strong><?php echo $p['visits_count']; ?></strong></div>
                                    <div class="pstat"><span class="badge badge-lab">🧪 <?php echo $p['lab_count']; ?> Labs</span></div>
                                    <div class="pstat"><span class="badge badge-img">📷 <?php echo $p['img_count']; ?> Imaging</span></div>
                                    <?php if($p['last_visit']): ?>
                                        <div class="pstat">📅 Last visit: <strong><?php echo htmlspecialchars($p['last_visit']); ?></strong></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="patient-actions">
                                <button class="btn-view" onclick="openModal(
                                    '<?php echo $name; ?>',
                                    '<?php echo $email; ?>',
                                    '<?php echo $p['records_count']; ?>',
                                    '<?php echo $p['visits_count']; ?>',
                                    '<?php echo $p['lab_count']; ?>',
                                    '<?php echo $p['img_count']; ?>',
                                    '<?php echo $p['last_visit'] ? htmlspecialchars($p['last_visit']) : 'N/A'; ?>'
                                )">👁️ View</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">👥</div>
                    <?php if($search || $filter_type !== 'all'): ?>
                        <p>No patients found matching your search.</p>
                        <a href="my-patients.php" style="color:#C92A2A;margin-top:10px;display:inline-block;">Clear filters</a>
                    <?php else: ?>
                        <p>No patients registered at this facility yet.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- PATIENT DETAIL MODAL -->
<div class="modal-overlay" id="patientModal">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalName">Patient Details</h3>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div class="modal-row"><span class="modal-label">📧 Email</span>        <span class="modal-value" id="mEmail">—</span></div>
        <div class="modal-row"><span class="modal-label">📋 Medical Records</span><span class="modal-value" id="mRecords">—</span></div>
        <div class="modal-row"><span class="modal-label">🩺 Doctor Visits</span> <span class="modal-value" id="mVisits">—</span></div>
        <div class="modal-row"><span class="modal-label">🧪 Lab Results</span>   <span class="modal-value" id="mLabs">—</span></div>
        <div class="modal-row"><span class="modal-label">📷 Imaging Studies</span><span class="modal-value" id="mImgs">—</span></div>
        <div class="modal-row"><span class="modal-label">📅 Last Visit</span>    <span class="modal-value" id="mLastVisit">—</span></div>
    </div>
</div>

<script>
function openModal(name, email, records, visits, labs, imgs, lastVisit) {
    document.getElementById('modalName').textContent   = '👤 ' + name;
    document.getElementById('mEmail').textContent      = email;
    document.getElementById('mRecords').textContent    = records;
    document.getElementById('mVisits').textContent     = visits;
    document.getElementById('mLabs').textContent       = labs;
    document.getElementById('mImgs').textContent       = imgs;
    document.getElementById('mLastVisit').textContent  = lastVisit;
    document.getElementById('patientModal').classList.add('open');
}
function closeModal() {
    document.getElementById('patientModal').classList.remove('open');
}
document.getElementById('patientModal').addEventListener('click', function(e) {
    if(e.target === this) closeModal();
});
document.addEventListener('keydown', function(e) {
    if(e.key === 'Escape') closeModal();
});
</script>
</body>
</html>