<?php
// doctor/patient-records.php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    header('Location: ../login.php');
    exit();
}

$doctor_id   = $_SESSION['user_id'];
$doctor_name = $_SESSION['user_name'];
$success = '';
$error = '';

// ─── Fetch patients who granted access ────────────────────────────────────
$my_patients = [];
$query = "SELECT DISTINCT u.user_id, u.f_name, u.l_name, ap.permission_type
          FROM users u
          INNER JOIN access_permissions ap ON u.user_id = ap.patient_id
          WHERE ap.viewer_user_id = ?
          ORDER BY u.f_name";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()) {
    $my_patients[] = $row;
}

// ─── Fetch facilities ─────────────────────────────────────────────────────
$facilities = [];
$query = "SELECT * FROM facilities ORDER BY facility_name";
$result = $conn->query($query);
while($row = $result->fetch_assoc()) {
    $facilities[] = $row;
}

// ─── Prescribe medication ─────────────────────────────────────────────────
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['prescribe'])) {
    $patient_id  = intval($_POST['patient_id']);
    $drug_name   = $_POST['drug_name'];
    $dosage      = $_POST['dosage'];
    $schedule    = $_POST['schedule'];
    // facility_id is optional — NULL = Private Clinic
    $facility_id  = !empty($_POST['facility_id']) ? intval($_POST['facility_id']) : NULL;
    $start_date   = $_POST['start_date'];
    $end_date     = !empty($_POST['end_date']) ? $_POST['end_date'] : NULL;
    $instructions = $_POST['instructions'];
    $daily_doses  = intval($_POST['daily_doses']);

    // Check permission
    $check_perm = "SELECT permission_type FROM access_permissions
                   WHERE patient_id = ? AND viewer_user_id = ?";
    $stmt = $conn->prepare($check_perm);
    $stmt->bind_param("ii", $patient_id, $doctor_id);
    $stmt->execute();
    $perm = $stmt->get_result()->fetch_assoc();

    if($perm && $perm['permission_type'] == 'write') {
        // Next medication_id
        $result     = $conn->query("SELECT MAX(medication_id) as max_id FROM medications");
        $row        = $result->fetch_assoc();
        $new_med_id = ($row['max_id'] ?? 0) + 1;

        // Insert into medications — daily_doses set by doctor, reminder_time left for patient
        $insert_med = "INSERT INTO medications
                       (medication_id, patient_id, drug_name, dosage, schedule,
                        start_date, end_date, daily_doses, reminder_time, taken_today, last_taken)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, '', 0, NULL)";
        $stmt = $conn->prepare($insert_med);
        $stmt->bind_param("iisssssi",
            $new_med_id, $patient_id, $drug_name, $dosage,
            $schedule, $start_date, $end_date, $daily_doses);

        if($stmt->execute()) {
            // Next usage_id
            $result       = $conn->query("SELECT MAX(usage_id) as max_id FROM medication_usage");
            $row          = $result->fetch_assoc();
            $new_usage_id = ($row['max_id'] ?? 0) + 1;

            // Two queries: one with facility, one without (NULL)
            if($facility_id === NULL) {
                $insert_usage = "INSERT INTO medication_usage
                                 (usage_id, patient_id, medication_id, prescribed_by,
                                  facility_id, dosage, start_date, end_date, instructions)
                                 VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?)";
                $stmt = $conn->prepare($insert_usage);
                $stmt->bind_param("iiisssss",
                    $new_usage_id, $patient_id, $new_med_id, $doctor_id,
                    $dosage, $start_date, $end_date, $instructions);
            } else {
                $insert_usage = "INSERT INTO medication_usage
                                 (usage_id, patient_id, medication_id, prescribed_by,
                                  facility_id, dosage, start_date, end_date, instructions)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($insert_usage);
                $stmt->bind_param("iiiiissss",
                    $new_usage_id, $patient_id, $new_med_id, $doctor_id,
                    $facility_id, $dosage, $start_date, $end_date, $instructions);
            }

            if($stmt->execute()) {
                $success = '✅ The medication has been prescribed successfully!';
            }
        } else {
            $error = '❌ An error occurred while prescribing the medication: ' . $conn->error;
        }
    } else {
        $error = '❌ You do not have permission to prescribe medication for this patient.';
    }
}

// ─── Selected patient ─────────────────────────────────────────────────────
$patient_id_get      = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : 0;
$selected_patient    = null;
$patient_records     = [];
$patient_permission  = null;
$active_meds         = [];
$past_meds           = [];

if($patient_id_get) {
    // Verify access
    $check_access = "SELECT permission_type FROM access_permissions
                     WHERE patient_id = ? AND viewer_user_id = ?";
    $stmt = $conn->prepare($check_access);
    $stmt->bind_param("ii", $patient_id_get, $doctor_id);
    $stmt->execute();
    $access = $stmt->get_result()->fetch_assoc();

    if($access) {
        $patient_permission = $access['permission_type'];

        // Patient info
        $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $patient_id_get);
        $stmt->execute();
        $selected_patient = $stmt->get_result()->fetch_assoc();

        // ── Lab Results ──
        $query = "SELECT
                    mr.record_id,
                    mr.record_type,
                    f.facility_name,
                    lr.test_name,
                    lr.test_result,
                    lr.normal_range,
                    lr.text_date as record_date,
                    lr.image_path
                  FROM medical_records mr
                  LEFT JOIN facilities f   ON mr.facility_id = f.facility_id
                  LEFT JOIN lab_results lr ON mr.record_id   = lr.record_id
                  WHERE mr.patient_id = ? AND mr.record_type = 'LAB'
                    AND lr.test_name IS NOT NULL
                    AND lr.text_date IS NOT NULL
                  ORDER BY lr.text_date DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $patient_id_get);
        $stmt->execute();
        $result = $stmt->get_result();
        while($row = $result->fetch_assoc()) { $patient_records[] = $row; }

        // ── Imaging Results ──
        $query = "SELECT
                    mr.record_id,
                    mr.record_type,
                    f.facility_name,
                    ir.imaging_type as test_name,
                    ir.report_text,
                    ir.imaging_date as record_date,
                    ir.image_path
                  FROM medical_records mr
                  LEFT JOIN facilities f      ON mr.facility_id = f.facility_id
                  LEFT JOIN imaging_results ir ON mr.record_id  = ir.record_id
                  WHERE mr.patient_id = ? AND mr.record_type = 'Image'
                    AND ir.imaging_type IS NOT NULL
                    AND ir.imaging_date IS NOT NULL
                  ORDER BY ir.imaging_date DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $patient_id_get);
        $stmt->execute();
        $result = $stmt->get_result();
        while($row = $result->fetch_assoc()) { $patient_records[] = $row; }

        // Sort by date
        if(count($patient_records) > 0) {
            usort($patient_records, function($a, $b) {
                return strtotime($b['record_date'] ?? '1970-01-01')
                     - strtotime($a['record_date'] ?? '1970-01-01');
            });
        }

        // ── Active Medications ──
        $result = mysqli_query($conn,
            "SELECT * FROM medications
             WHERE patient_id = $patient_id_get
               AND (end_date IS NULL OR end_date >= CURDATE())
             ORDER BY start_date DESC");
        while($row = mysqli_fetch_assoc($result)) { $active_meds[] = $row; }

        // ── Past / completed medications ──
        $result = mysqli_query($conn,
            "SELECT * FROM medications
             WHERE patient_id = $patient_id_get
               AND end_date IS NOT NULL
               AND end_date < CURDATE()
             ORDER BY end_date DESC");
        while($row = mysqli_fetch_assoc($result)) { $past_meds[] = $row; }

    } else {
        $error = '❌ You do not have permission to view records for this patient.';
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <title>Patient Records — Medi-Connect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f5f7fa; }
        .dashboard-container { display: flex; min-height: 100vh; }
        .sidebar { width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 25px 20px; background: linear-gradient(135deg, #50C878 0%, #27AE60 100%); color: white; }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { padding: 15px 25px; color: #333; text-decoration: none; display: flex; gap: 12px; transition: all 0.3s; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: #e8f5e9; color: #27AE60; border-left-color: #27AE60; }
        .main-content { margin-left: 280px; flex: 1; padding: 30px; }
        .top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; display: flex; justify-content: space-between; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
        .logout-btn { background: #E74C3C; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h3 { color: #2C3E50; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .patients-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px; }
        .patient-card { background: #f8f9fa; padding: 20px; border-radius: 10px; text-decoration: none; color: #333; transition: all 0.3s; border-left: 4px solid #50C878; }
        .patient-card:hover { transform: translateX(5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .patient-name { font-size: 1.2rem; font-weight: 700; margin-bottom: 10px; }
        .permission-badge { display: inline-block; padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; margin-top: 5px; }
        .badge-write { background: #d4edda; color: #155724; }
        .badge-read  { background: #fff3cd; color: #856404; }
        .record-item { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 15px; }
        .type-badge  { padding: 5px 12px; border-radius: 15px; font-size: 0.85rem; font-weight: 600; display: inline-block; }
        .badge-lab   { background: #e3f2fd; color: #1976d2; }
        .badge-image { background: #f3e5f5; color: #7b1fa2; }
        .form-group  { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 12px; border: 2px solid #e0e0e0;
            border-radius: 10px; font-size: 1rem; font-family: inherit; }
        .form-group textarea { min-height: 80px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .btn-primary { padding: 15px 40px; font-size: 1.1rem;
            background: linear-gradient(135deg, #50C878 0%, #27AE60 100%);
            color: white; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; transition: .25s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(39,174,96,.3); }
        .alert-success { background: #d4edda; color: #155724; padding: 15px; border-radius: 10px; margin-bottom: 20px; text-align: center; font-weight: 600; }
        .alert-error   { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 10px; margin-bottom: 20px; text-align: center; font-weight: 600; }
        .back-link  { color: #50C878; text-decoration: none; margin-bottom: 20px; display: inline-block; font-weight: 600; }
        .back-link:hover { text-decoration: underline; }
        .tabs       { display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #f0f0f0; flex-wrap: wrap; }
        .tab        { padding: 12px 25px; cursor: pointer; border-bottom: 3px solid transparent; transition: all 0.3s; font-weight: 500; }
        .tab.active { border-bottom-color: #50C878; color: #27AE60; font-weight: 600; }
        .tab-content        { display: none; }
        .tab-content.active { display: block; }
        .empty-state { text-align: center; padding: 40px; color: #999; }
        .empty-state .icon { font-size: 3.5rem; opacity: .3; display: block; margin-bottom: 10px; }

        /* ─── Med cards (doctor view) ─── */
        .med-card { background: linear-gradient(135deg,#e8f5e9,#c8e6c9); padding: 20px; border-radius: 12px; margin-bottom: 15px; border-left: 5px solid #4caf50; }
        .med-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 8px; }
        .med-name { font-size: 1.2rem; font-weight: 700; color: #1b5e20; display: flex; align-items: center; gap: 8px; }
        .med-dosage { background: white; padding: 8px 15px; border-radius: 20px; color: #4caf50; font-weight: 600; }
        .med-info { display: grid; grid-template-columns: repeat(auto-fit,minmax(200px,1fr)); gap: 10px; margin-top: 10px; }
        .info-item { background: rgba(255,255,255,0.5); padding: 10px; border-radius: 8px; display: flex; align-items: center; gap: 8px; font-size: .9rem; color: #2e7d32; }
        .dose-badge { background: white; border: 2px solid #4caf50; color: #2e7d32; padding: 4px 12px; border-radius: 14px; font-size: .82rem; font-weight: 700; }
        .no-reminder-note { background: #fff8e1; border: 1.5px solid #f9a825; color: #795548; padding: 6px 12px; border-radius: 10px; font-size: .82rem; margin-top: 8px; display: inline-block; }
        .med-card.past-med { background: linear-gradient(135deg,#f5f5f5,#eceff1); border-left-color: #90a4ae; opacity: .95; }
        .med-card.past-med .med-name { color: #546e7a; }
        .med-card.past-med .med-dosage { color: #78909c; }
        .med-card.past-med .info-item { color: #607d8b; }
        .med-section-title { font-size: 1rem; font-weight: 700; color: #455a64; margin: 20px 0 12px; }

        /* ─── Lightbox ─── */
        .view-image-btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px;
            background: linear-gradient(135deg,#7b1fa2,#9c27b0); color: white; border: none;
            border-radius: 8px; cursor: pointer; font-weight: 600; font-size: .95rem; transition: all .3s; margin-top: 10px; }
        .view-image-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(123,31,162,.3); }
        .lightbox { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,.9); z-index: 9999; align-items: center; justify-content: center; }
        .lightbox.active { display: flex; }
        .lightbox-content { position: relative; max-width: 90%; max-height: 90%; animation: zoomIn .3s ease; }
        @keyframes zoomIn { from{transform:scale(.5);opacity:0} to{transform:scale(1);opacity:1} }
        .lightbox-content img { max-width: 100%; max-height: 90vh; border-radius: 10px; box-shadow: 0 10px 50px rgba(0,0,0,.5); }
        .lightbox-close { position: absolute; top: -40px; left: 0; background: #E74C3C; color: white;
            border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 1rem; font-weight: 600; }
        .lightbox-caption { position: absolute; bottom: -40px; left: 0; right: 0;
            text-align: center; color: white; font-size: 1rem; font-weight: 600; }

        /* ─── Test result ─── */
        .test-value { color: #27AE60; font-weight: 600; }
        .test-range { color: #7f8c8d; font-size: .85rem; }
    </style>
</head>
<body>

<div class="dashboard-container">
    <?php $doctor_active_page = 'patient-records'; include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- Main -->
    <main class="main-content">
        <div class="top-bar">
            <h1>📋 Patient Records</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <?php if($success): ?>
            <div class="alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- ── Patient list ── -->
        <?php if(!$selected_patient): ?>
        <div class="card">
            <h3>👥 Select a patient (<?php echo count($my_patients); ?> patients)</h3>
            <?php if(count($my_patients) > 0): ?>
                <div class="patients-grid">
                    <?php foreach($my_patients as $patient): ?>
                        <a href="?patient_id=<?php echo $patient['user_id']; ?>" class="patient-card">
                            <div class="patient-name">
                                👤 <?php echo htmlspecialchars($patient['f_name'] . ' ' . $patient['l_name']); ?>
                            </div>
                            <span class="permission-badge <?php echo $patient['permission_type'] == 'write' ? 'badge-write' : 'badge-read'; ?>">
                                <?php echo $patient['permission_type'] == 'write' ? '✏️ Read & Write' : '👁️ Read Only'; ?>
                            </span>
                            <p style="color:#666;font-size:.9rem;margin-top:10px;">View records →</p>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <span class="icon">👥</span>
                    <p>No patients have granted access yet.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- ── Selected patient ── -->
        <?php else: ?>

        <a href="patient-records.php" class="back-link">← Back to Patient List</a>

        <div class="card">
            <h3>
                👤 <?php echo htmlspecialchars($selected_patient['f_name'] . ' ' . $selected_patient['l_name']); ?>
                <span class="permission-badge <?php echo $patient_permission == 'write' ? 'badge-write' : 'badge-read'; ?>" style="margin-right:15px;">
                    <?php echo $patient_permission == 'write' ? '✏️ Read & Write' : '👁️ Read Only'; ?>
                </span>
            </h3>

            <!-- Tabs -->
            <div class="tabs">
                <div class="tab active"  onclick="switchTab('records')">📋 Medical Records</div>
                <div class="tab"         onclick="switchTab('meds')">💊 Medications</div>
                <div class="tab"         onclick="switchTab('prescribe')">✍️ Prescribe Medication</div>
            </div>

            <!-- ── Tab: Medical Records ── -->
            <div id="records-tab" class="tab-content active">
                <?php if(count($patient_records) > 0): ?>
                    <?php foreach($patient_records as $record): ?>
                    <div class="record-item">
                        <span class="type-badge <?php echo $record['record_type'] == 'LAB' ? 'badge-lab' : 'badge-image'; ?>">
                            <?php echo $record['record_type'] == 'LAB' ? '🧪 Lab Test' : '📷 Medical Imaging'; ?>
                        </span>
                        <div style="margin-top:10px;">
                            <div style="font-weight:700;color:#2C3E50;margin-bottom:5px;">
                                📝 <?php echo htmlspecialchars($record['test_name'] ?? 'Not Specified'); ?>
                            </div>
                            <div style="color:#666;font-size:.9rem;">
                                🏥 <?php echo htmlspecialchars($record['facility_name'] ?? 'Not Specified'); ?> &bull;
                                📅 <?php echo htmlspecialchars($record['record_date'] ?? 'Not Specified'); ?>
                            </div>
                        </div>

                        <?php if($record['record_type'] == 'LAB'): ?>
                            <?php if(!empty($record['test_result']) || !empty($record['normal_range'])): ?>
                                <div style="margin-top:15px;padding:15px;background:#f0f8ff;border-radius:8px;">
                                    <?php if(!empty($record['test_result'])): ?>
                                        <div class="test-value"><?php echo htmlspecialchars($record['test_result']); ?></div>
                                    <?php endif; ?>
                                    <?php if(!empty($record['normal_range'])): ?>
                                        <div class="test-range">Normal Range: <?php echo htmlspecialchars($record['normal_range']); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php
                            if(!empty($record['image_path'])):
                                $lab_image_path = '../' . $record['image_path'];
                                if(file_exists($lab_image_path)):
                                    $is_pdf = strtolower(pathinfo($lab_image_path, PATHINFO_EXTENSION)) == 'pdf';
                            ?>
                                <button class="view-image-btn"
                                    style="background:linear-gradient(135deg,#1976d2,#2196f3);"
                                    onclick="<?php echo $is_pdf
                                        ? "window.open('" . htmlspecialchars($lab_image_path, ENT_QUOTES) . "', '_blank')"
                                        : "openLightbox('" . htmlspecialchars($lab_image_path, ENT_QUOTES) . "', '" . htmlspecialchars($record['test_name'], ENT_QUOTES) . "')"; ?>">
                                    <?php echo $is_pdf ? '📄 View PDF' : '📷 View Image'; ?>
                                    <?php echo htmlspecialchars($record['test_name']); ?>
                                </button>
                            <?php endif; endif; ?>
                        <?php endif; ?>

                        <?php if($record['record_type'] == 'Image'): ?>
                            <?php if(!empty($record['report_text'])): ?>
                                <div style="margin-top:10px;padding:10px;background:#f3e5f5;border-radius:5px;">
                                    <strong>📋 Report:</strong><br>
                                    <?php echo nl2br(htmlspecialchars($record['report_text'])); ?>
                                </div>
                            <?php endif; ?>

                            <?php
                            $image_path = '../assets/images/mri-sample.jpg';
                            $is_pdf = false;
                            if(!empty($record['image_path'])) {
                                $imaging_path = '../' . $record['image_path'];
                                if(file_exists($imaging_path)) {
                                    $image_path = $imaging_path;
                                    $is_pdf = strtolower(pathinfo($image_path, PATHINFO_EXTENSION)) == 'pdf';
                                }
                            }
                            ?>
                            <button class="view-image-btn"
                                onclick="<?php echo $is_pdf
                                    ? "window.open('" . htmlspecialchars($image_path, ENT_QUOTES) . "', '_blank')"
                                    : "openLightbox('" . htmlspecialchars($image_path, ENT_QUOTES) . "', '" . htmlspecialchars($record['test_name'], ENT_QUOTES) . "')"; ?>">
                                <?php echo $is_pdf ? '📄 View PDF' : '📷 View Image'; ?>
                                <?php echo htmlspecialchars($record['test_name']); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <span class="icon">📋</span>
                        <p>No medical records available.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ── Tab: Medications ── -->
            <div id="meds-tab" class="tab-content">
                <?php if(count($active_meds) > 0 || count($past_meds) > 0): ?>

                <?php if(count($active_meds) > 0): ?>
                    <div class="med-section-title">✅ Active Medications</div>
                    <?php foreach($active_meds as $med):
                        $daily     = max(1, intval($med['daily_doses'] ?? 1));
                        $has_rem   = !empty(trim($med['reminder_time'] ?? ''));
                        $times_raw = $has_rem ? array_filter(array_map('trim', explode(',', $med['reminder_time']))) : [];
                        $times_fmt = array_map(fn($t) => date('h:i A', strtotime($t)), $times_raw);
                    ?>
                    <div class="med-card">
                        <div class="med-header">
                            <div class="med-name">
                                💊 <?php echo htmlspecialchars($med['drug_name']); ?>
                            </div>
                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                <span class="med-dosage"><?php echo htmlspecialchars($med['dosage']); ?></span>
                                <span class="dose-badge">🔢 <?php echo $daily; ?>x / day</span>
                            </div>
                        </div>

                        <?php if($med['schedule']): ?>
                            <div style="background:white;padding:10px;border-radius:8px;margin-bottom:10px;color:#27AE60;font-weight:600;">
                                ⏰ <?php echo htmlspecialchars($med['schedule']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="med-info">
                            <div class="info-item">📅 Started: <?php echo htmlspecialchars($med['start_date']); ?></div>
                            <?php if($med['end_date']): ?>
                                <div class="info-item">📅 Ends: <?php echo htmlspecialchars($med['end_date']); ?></div>
                            <?php else: ?>
                                <div class="info-item" style="background:#d4edda;color:#27AE60;">♾️ Ongoing</div>
                            <?php endif; ?>

                            <!-- Reminder times -->
                            <div class="info-item" style="flex-direction:column;align-items:flex-start;gap:6px;">
                                <span>🔔 Patient Reminders:</span>
                                <?php if($has_rem): ?>
                                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                        <?php foreach($times_fmt as $i => $tf): ?>
                                            <span style="background:#e8f4fd;color:#1565c0;padding:3px 10px;border-radius:12px;font-size:.8rem;font-weight:600;border:1px solid #b3d7f5;">
                                                Dose <?php echo $i+1; ?>: <?php echo $tf; ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="no-reminder-note">⏰ Patient hasn't set reminders yet</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state" style="padding:25px;">
                        <span class="icon">💊</span>
                        <p>No active medications.</p>
                    </div>
                <?php endif; ?>

                <?php if(count($past_meds) > 0): ?>
                    <div class="med-section-title">🕒 Past Medications</div>
                    <?php foreach($past_meds as $med): ?>
                    <div class="med-card past-med">
                        <div class="med-header">
                            <div class="med-name">💊 <?php echo htmlspecialchars($med['drug_name']); ?></div>
                            <span class="med-dosage"><?php echo htmlspecialchars($med['dosage']); ?></span>
                        </div>
                        <?php if($med['schedule']): ?>
                            <div style="background:white;padding:10px;border-radius:8px;margin-bottom:10px;color:#78909c;font-weight:600;">
                                ⏰ <?php echo htmlspecialchars($med['schedule']); ?>
                            </div>
                        <?php endif; ?>
                        <div class="med-info">
                            <div class="info-item">📅 Started: <?php echo htmlspecialchars($med['start_date']); ?></div>
                            <div class="info-item">📅 Ended: <?php echo htmlspecialchars($med['end_date']); ?></div>
                            <div class="info-item" style="background:#eceff1;color:#546e7a;">✔️ Completed</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php else: ?>
                    <div class="empty-state">
                        <span class="icon">💊</span>
                        <p>No medications found for this patient.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ── Tab: Prescribe ── -->
            <div id="prescribe-tab" class="tab-content">
                <?php if($patient_permission == 'write'): ?>
                <form method="POST">
                    <input type="hidden" name="patient_id" value="<?php echo $selected_patient['user_id']; ?>">

                    <div class="form-grid">
                        <div class="form-group">
                            <label>💊 Drug Name *</label>
                            <input type="text" name="drug_name" required placeholder="e.g. Metformin">
                        </div>
                        <div class="form-group">
                            <label>📏 Dosage *</label>
                            <input type="text" name="dosage" required placeholder="e.g. 500 mg">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>⏰ Daily Schedule *</label>
                        <input type="text" name="schedule" required placeholder="e.g. Twice daily after meals">
                    </div>

                    <!-- ── Daily Doses (NEW) ── -->
                    <div class="form-group" style="max-width:300px;">
                        <label>🔢 How many times per day? *</label>
                        <select name="daily_doses" required>
                            <option value="1">1 time / day</option>
                            <option value="2">2 times / day</option>
                            <option value="3">3 times / day</option>
                            <option value="4">4 times / day</option>
                            <option value="5">5 times / day</option>
                        </select>
                        <small style="color:#888;margin-top:6px;display:block;">
                            💡 The patient will set their own reminder times from their medications page.
                        </small>
                    </div>

                    <div class="form-group">
                        <label>🏥 Health Facility <span style="color:#888;font-weight:400;">(Optional)</span></label>
                        <select name="facility_id">
                            <option value="">— Private Clinic / Not Specified —</option>
                            <?php foreach($facilities as $facility): ?>
                                <option value="<?php echo $facility['facility_id']; ?>">
                                    <?php echo htmlspecialchars($facility['facility_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small style="color:#888;margin-top:5px;display:block;">
                            💡 Leave empty if prescribing from your private clinic
                        </small>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>📅 Start Date *</label>
                            <input type="date" name="start_date" required>
                        </div>
                        <div class="form-group">
                            <label>📅 End Date (optional)</label>
                            <input type="date" name="end_date">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>📝 Additional Instructions</label>
                        <textarea name="instructions" placeholder="e.g. Take with food, avoid dairy"></textarea>
                    </div>

                    <button type="submit" name="prescribe" class="btn-primary">
                        💊 Prescribe Medication
                    </button>
                </form>
                <?php else: ?>
                    <div class="empty-state">
                        <span class="icon">🔒</span>
                        <p style="color:#e74c3c;font-weight:600;">⚠️ You have read-only access for this patient.</p>
                        <p style="font-size:.9rem;color:#666;margin-top:8px;">You cannot prescribe medications.</p>
                    </div>
                <?php endif; ?>
            </div>

        </div><!-- /.card -->
        <?php endif; ?>

    </main>
</div>

<!-- Lightbox -->
<div class="lightbox" id="lightbox" onclick="closeLightbox()">
    <div class="lightbox-content" onclick="event.stopPropagation()">
        <button class="lightbox-close" onclick="closeLightbox()">✕ Close</button>
        <img id="lightbox-image" src="" alt="Medical Image">
        <div class="lightbox-caption" id="lightbox-caption"></div>
    </div>
</div>

<script>
function switchTab(tab) {
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.querySelector(`.tab[onclick="switchTab('${tab}')"]`).classList.add('active');
    document.getElementById(`${tab}-tab`).classList.add('active');
}

function openLightbox(imagePath, imageType) {
    if(imagePath.toLowerCase().endsWith('.pdf')) {
        window.open(imagePath, '_blank');
        return;
    }
    document.getElementById('lightbox-image').src   = imagePath;
    document.getElementById('lightbox-caption').textContent = imageType;
    document.getElementById('lightbox').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeLightbox() {
    document.getElementById('lightbox').classList.remove('active');
    document.body.style.overflow = 'auto';
}

document.addEventListener('keydown', e => { if(e.key === 'Escape') closeLightbox(); });
</script>
</body>
</html>