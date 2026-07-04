<?php
session_start();
include '../includes/config.php';
$success = '';
if(isset($_SESSION['success_msg'])) {
    $success = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id   = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];
$success = '';
$error   = '';

// ─── Add new medication ────────────────────────────────────────────────────
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_medication'])) {
    $drug_name   = mysqli_real_escape_string($conn, trim($_POST['drug_name']));
    $dosage      = mysqli_real_escape_string($conn, trim($_POST['dosage']));
    $schedule    = mysqli_real_escape_string($conn, trim($_POST['schedule']));
    $start_date  = mysqli_real_escape_string($conn, $_POST['start_date']);
    $end_date    = !empty($_POST['end_date'])
                    ? "'" . mysqli_real_escape_string($conn, $_POST['end_date']) . "'"
                    : 'NULL';
    $daily_doses = intval($_POST['daily_doses']);

    $raw_times     = $_POST['reminder_time'] ?? [];
    $clean_times   = array_map('trim', $raw_times);
    $reminder_time = mysqli_real_escape_string($conn, implode(',', $clean_times));

    $result = mysqli_query($conn, "SELECT MAX(medication_id) as max_id FROM medications");
    $row    = mysqli_fetch_assoc($result);
    $new_id = ($row['max_id'] ?? 0) + 1;

    $query = "INSERT INTO medications
              (medication_id, patient_id, drug_name, dosage, schedule,
               start_date, end_date, reminder_time, daily_doses, taken_today, last_taken)
              VALUES
              ($new_id, $patient_id, '$drug_name', '$dosage', '$schedule',
               '$start_date', $end_date, '$reminder_time', $daily_doses, 0, NULL)";

    if(mysqli_query($conn, $query)) {
        $_SESSION['success_msg'] = '✅ Medication added successfully!';
        header('Location: medications.php');
        exit();
    } else {
        $error = '⚠️ An error occurred: ' . mysqli_error($conn);
    }
}

// ─── Delete medication ────────────────────────────────────────────────────
if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $med_id = intval($_GET['delete']);
    if(mysqli_query($conn, "DELETE FROM medications WHERE medication_id=$med_id AND patient_id=$patient_id")) {
        $_SESSION['success_msg'] = '✅ Medication deleted successfully!';
        header('Location: medications.php');
        exit();
    }
}

// ─── Mark dose as taken (AJAX) ────────────────────────────────────────────
if(isset($_GET['taken']) && is_numeric($_GET['taken'])) {
    $med_id = intval($_GET['taken']);
    $med_q  = mysqli_query($conn,
        "SELECT taken_today, last_taken, daily_doses
         FROM medications
         WHERE medication_id=$med_id AND patient_id=$patient_id");
    $med_r  = mysqli_fetch_assoc($med_q);
    if($med_r) {
        $today     = date('Y-m-d');
        $last_date = $med_r['last_taken'] ? date('Y-m-d', strtotime($med_r['last_taken'])) : null;
        $taken     = ($last_date === $today) ? intval($med_r['taken_today']) : 0;
        $daily     = intval($med_r['daily_doses']);

        if($taken < $daily) {
            $taken++;
            $now = date('Y-m-d H:i:s');
            mysqli_query($conn,
                "UPDATE medications SET taken_today=$taken, last_taken='$now'
                 WHERE medication_id=$med_id AND patient_id=$patient_id");
            echo json_encode(['status' => 'ok',   'taken' => $taken, 'total' => $daily]);
        } else {
            echo json_encode(['status' => 'done', 'taken' => $taken, 'total' => $daily]);
        }
    }
    exit();
}

// ─── Fetch active medications ─────────────────────────────────────────────
$active_meds = [];
$result = mysqli_query($conn,
    "SELECT m.*, u.f_name, u.l_name, f.facility_name
     FROM medications m
     LEFT JOIN medication_usage mu ON m.medication_id = mu.medication_id
     LEFT JOIN users           u  ON mu.prescribed_by = u.user_id
     LEFT JOIN facilities      f  ON mu.facility_id   = f.facility_id
     WHERE m.patient_id = $patient_id
       AND (m.end_date IS NULL OR m.end_date >= CURDATE())
     ORDER BY m.start_date DESC");
while($row = mysqli_fetch_assoc($result)) {
    $last_date = $row['last_taken'] ? date('Y-m-d', strtotime($row['last_taken'])) : null;
    $row['today_taken'] = ($last_date === date('Y-m-d')) ? intval($row['taken_today']) : 0;
    $active_meds[] = $row;
}

// ─── Fetch expired medications ────────────────────────────────────────────
$expired_meds = [];
$result = mysqli_query($conn,
    "SELECT m.*, u.f_name, u.l_name
     FROM medications m
     LEFT JOIN medication_usage mu ON m.medication_id = mu.medication_id
     LEFT JOIN users           u  ON mu.prescribed_by = u.user_id
     WHERE m.patient_id = $patient_id
       AND m.end_date < CURDATE()
     ORDER BY m.end_date DESC
     LIMIT 5");
while($row = mysqli_fetch_assoc($result)) {
    $expired_meds[] = $row;
}

// ─── Build reminder data for JS ───────────────────────────────────────────
$reminders = [];
foreach($active_meds as $med) {
    if(!empty($med['reminder_time'])) {
        $reminders[] = [
            'id'    => $med['medication_id'],
            'name'  => $med['drug_name'],
            'times' => array_map('trim', explode(',', $med['reminder_time'])),
            'daily' => intval($med['daily_doses']),
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medications — Medi-Connect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* ─── Layout ─── */
        .dashboard-container{display:flex;min-height:100vh;background:#f0f4fb}
        .sidebar{width:280px;background:white;box-shadow:2px 0 10px rgba(0,0,0,.08);position:fixed;height:100vh;overflow-y:auto;z-index:100}
        .sidebar-header{padding:25px 20px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff}
        .sidebar-header h2{font-size:1.3rem;margin-bottom:5px}
        .sidebar-header p{font-size:.9rem;opacity:.9}
        .sidebar-menu{padding:20px 0}
        .menu-item{padding:15px 25px;color:#333;text-decoration:none;display:flex;align-items:center;gap:12px;transition:all .3s ease;border-left:3px solid transparent}
        .menu-item:hover,.menu-item.active{background:#f0f4ff;color:#4A90E2;border-left-color:#4A90E2}
        .menu-item .icon{font-size:1.3rem}
        .main-content{margin-left:280px;flex:1;padding:30px}

        /* ─── Top bar ─── */
        .top-bar{background:white;padding:18px 28px;border-radius:14px;margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 2px 10px rgba(0,0,0,.05)}
        .top-bar h1{color:#2C3E50;font-size:1.7rem}
        .logout-btn{background:#E74C3C;color:white;padding:9px 18px;border-radius:8px;text-decoration:none;font-size:.9rem}
        .logout-btn:hover{background:#c0392b}

        /* ─── Alerts ─── */
        .alert{padding:14px 20px;border-radius:10px;margin-bottom:18px;text-align:center;font-weight:600}
        .alert-success{background:#d4edda;color:#155724;border:2px solid #c3e6cb}
        .alert-error{background:#f8d7da;color:#721c24;border:2px solid #f5c6cb}

        /* ─── Cards ─── */
        .card{background:white;padding:24px;border-radius:14px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:24px}
        .card h3{color:#2C3E50;margin-bottom:18px;padding-bottom:12px;border-bottom:2px solid #f0f0f0}

        /* ─── Add form ─── */
        .btn-toggle{background:#27AE60;color:white;padding:12px 24px;border:none;border-radius:10px;cursor:pointer;font-weight:600;margin-bottom:18px;transition:.25s;font-size:1rem}
        .btn-toggle:hover{background:#229954}
        .add-form{display:none;background:#f8f9fa;padding:24px;border-radius:14px;margin-bottom:22px;border:2px dashed #4A90E2}
        .add-form.active{display:block;animation:slideDown .3s ease}
        @keyframes slideDown{from{opacity:0;transform:translateY(-16px)}to{opacity:1;transform:translateY(0)}}
        .form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;margin-bottom:16px}
        .form-group{margin-bottom:16px}
        .form-group label{display:block;margin-bottom:7px;color:#333;font-weight:600;font-size:.9rem}
        .form-group input,.form-group select{width:100%;padding:11px 14px;border:2px solid #e0e0e0;border-radius:10px;font-size:.95rem;transition:.25s;box-sizing:border-box}
        .form-group input:focus,.form-group select:focus{outline:none;border-color:#4A90E2;box-shadow:0 0 0 3px rgba(74,144,226,.1)}
        .btn-primary{padding:13px 36px;font-size:1rem;background:linear-gradient(135deg,#4A90E2,#357ABD);color:white;border:none;border-radius:10px;cursor:pointer;font-weight:600;transition:.25s}
        .btn-primary:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(74,144,226,.3)}
        .info-box{background:#e3f2fd;border:2px solid #2196f3;padding:14px 18px;border-radius:10px;margin-bottom:18px;color:#1565c0;font-size:.9rem}
        .info-box ul{margin:8px 0 0;padding-left:20px}

        /* ─── Reminder time inputs ─── */
        .reminder-time-row{display:flex;align-items:center;gap:10px;margin-bottom:8px}
        .reminder-time-row label{font-size:.82rem;color:#555;min-width:80px;font-weight:600}
        .reminder-time-row input{flex:1;padding:9px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:.9rem;box-sizing:border-box}
        .reminder-time-row input:focus{outline:none;border-color:#4A90E2}

        /* ─── Medication card ─── */
        .med-card{background:linear-gradient(135deg,#f8f9fa,#e9ecef);padding:20px;border-radius:12px;margin-bottom:14px;border-left:5px solid #4A90E2;transition:.25s}
        .med-card:hover{transform:translateX(4px);box-shadow:0 5px 15px rgba(0,0,0,.09)}
        .med-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;flex-wrap:wrap;gap:8px}
        .med-name{font-size:1.2rem;font-weight:700;color:#2C3E50;display:flex;align-items:center;gap:8px}
        .med-dosage{background:#4A90E2;color:white;padding:5px 14px;border-radius:20px;font-size:.85rem;font-weight:600}
        .med-schedule{background:white;padding:10px 14px;border-radius:8px;margin-top:10px;color:#4A90E2;font-weight:600;font-size:.9rem}
        .med-info{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-top:12px}
        .info-item{display:flex;align-items:center;gap:8px;color:#666;font-size:.9rem}
        .delete-btn{background:#E74C3C;color:white;padding:7px 14px;border-radius:8px;text-decoration:none;font-size:.82rem;border:none;cursor:pointer;transition:.25s}
        .delete-btn:hover{background:#c0392b}

        /* ─── Dose tracker ─── */
        .dose-tracker{margin-top:14px;background:white;border-radius:10px;padding:14px 16px}
        .dose-tracker-label{font-size:.85rem;color:#555;font-weight:600;margin-bottom:10px}
        .dose-pills{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px}
        .dose-pill{width:34px;height:34px;border-radius:50%;border:2.5px solid #4A90E2;display:flex;align-items:center;justify-content:center;font-size:1rem;cursor:default;transition:.2s}
        .dose-pill.taken{background:#27AE60;border-color:#27AE60;color:white}
        .dose-pill.pending{background:white;color:#aaa}
        .take-btn{background:linear-gradient(135deg,#27AE60,#1e8449);color:white;border:none;border-radius:8px;padding:8px 18px;cursor:pointer;font-weight:600;font-size:.88rem;transition:.2s}
        .take-btn:hover:not(:disabled){transform:translateY(-1px);box-shadow:0 4px 12px rgba(39,174,96,.35)}
        .take-btn:disabled{background:#95a5a6;cursor:not-allowed}
        .dose-status{font-size:.82rem;margin-top:6px;font-weight:600}
        .dose-status.complete{color:#27AE60}
        .dose-status.partial{color:#e67e22}

        /* ─── Edit reminder btn ─── */
        .edit-reminder-btn{background:linear-gradient(135deg,#e67e22,#d35400);color:white;border:none;border-radius:8px;padding:8px 18px;cursor:pointer;font-weight:600;font-size:.88rem;transition:.2s;margin-top:8px}
        .edit-reminder-btn:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(230,126,34,.35)}

        /* ─── Reminder times display ─── */
        .reminder-times-list{display:flex;flex-wrap:wrap;gap:6px;margin-top:4px}
        .reminder-badge{background:#e8f4fd;color:#1565c0;padding:3px 10px;border-radius:12px;font-size:.8rem;font-weight:600;border:1px solid #b3d7f5}
        .no-reminder-badge{background:#fff3e0;color:#e65100;padding:3px 10px;border-radius:12px;font-size:.8rem;font-weight:600;border:1px solid #ffcc80}

        /* ─── Modal ─── */
        .modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.55);z-index:9999;align-items:center;justify-content:center}
        .modal-overlay.active{display:flex}
        .modal-box{background:white;padding:30px;border-radius:18px;width:90%;max-width:460px;box-shadow:0 16px 50px rgba(0,0,0,.25);animation:modalPop .3s cubic-bezier(.175,.885,.32,1.275)}
        @keyframes modalPop{from{transform:scale(.85);opacity:0}to{transform:scale(1);opacity:1}}
        .modal-box h3{color:#2C3E50;margin-bottom:20px;font-size:1.15rem}
        .modal-actions{display:flex;gap:10px;margin-top:20px}
        .modal-actions button{flex:1;padding:13px;border-radius:10px;font-weight:600;cursor:pointer;font-size:.95rem;transition:.2s}
        .modal-save{background:linear-gradient(135deg,#4A90E2,#357ABD);color:white;border:none}
        .modal-save:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(74,144,226,.35)}
        .modal-cancel{background:white;color:#555;border:2px solid #ddd}
        .modal-cancel:hover{background:#f5f5f5}

        /* ─── Notification banners ─── */
        #notif-stack{position:fixed;top:16px;right:16px;z-index:9999;display:flex;flex-direction:column;gap:10px;max-width:330px}
        .notif-card{background:#4A90E2;color:white;padding:16px 20px;border-radius:14px;box-shadow:0 8px 30px rgba(74,144,226,.45);animation:popIn .4s cubic-bezier(.175,.885,.32,1.275);position:relative}
        .notif-card.missed{background:#E67E22}
        @keyframes popIn{from{transform:scale(.8) translateY(-10px);opacity:0}to{transform:scale(1) translateY(0);opacity:1}}
        .notif-card h4{margin:0 22px 5px 0;font-size:.95rem}
        .notif-card p{margin:0;font-size:.84rem;opacity:.93}
        .notif-close{position:absolute;top:8px;right:10px;background:none;border:none;color:white;font-size:1rem;cursor:pointer;opacity:.8}
        .notif-close:hover{opacity:1}

        /* ─── Permission prompt ─── */
        .notif-prompt{background:#fff8e1;border:2px solid #f9a825;padding:12px 18px;border-radius:10px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;font-size:.9rem;color:#5d4037}
        .notif-prompt button{background:#f9a825;border:none;padding:8px 18px;border-radius:8px;cursor:pointer;font-weight:600;color:white}

        /* ─── Expired ─── */
        .expired-med{background:linear-gradient(135deg,#fff5f5,#ffe5e5);border-left-color:#95a5a6;opacity:.75}
        .empty-state{text-align:center;padding:36px;color:#7f8c8d}
        .empty-state .icon{font-size:3.5rem;opacity:.3;margin-bottom:12px}
    
          /* ─── Nearby Pharmacies ─── */
        .pharmacy-section{background:white;padding:24px;border-radius:14px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:24px}
        .pharmacy-section h3{color:#2C3E50;margin-bottom:18px;padding-bottom:12px;border-bottom:2px solid #f0f0f0;display:flex;align-items:center;gap:8px}
        .locate-btn{background:linear-gradient(135deg,#27AE60,#1e8449);color:white;padding:12px 24px;border:none;border-radius:10px;cursor:pointer;font-weight:600;font-size:.95rem;display:flex;align-items:center;gap:8px;transition:.25s;margin-bottom:18px}
        .locate-btn:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 5px 15px rgba(39,174,96,.35)}
        .locate-btn:disabled{background:#95a5a6;cursor:not-allowed;transform:none}
        .pharm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px}
        .pharm-card{background:#f8f9fa;border-radius:12px;padding:16px;border-left:4px solid #27AE60;transition:.2s}
        .pharm-card:hover{transform:translateX(3px);box-shadow:0 4px 12px rgba(0,0,0,.08)}
        .pharm-card.closed{border-left-color:#E74C3C;opacity:.85}
        .pharm-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px}
        .pharm-name{font-weight:700;color:#2C3E50;font-size:1rem}
        .pharm-badge{padding:4px 10px;border-radius:20px;font-size:.75rem;font-weight:700}
        .pharm-badge.open{background:#d4edda;color:#155724}
        .pharm-badge.closed{background:#f8d7da;color:#721c24}
        .pharm-detail{display:flex;align-items:center;gap:7px;color:#666;font-size:.85rem;margin-bottom:6px}
        .pharm-actions{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap}
        .pharm-btn{padding:7px 14px;border-radius:8px;font-size:.8rem;font-weight:600;text-decoration:none;border:none;cursor:pointer;transition:.2s;display:inline-flex;align-items:center;gap:5px}
        .pharm-btn-map{background:#4A90E2;color:white}
        .pharm-btn-map:hover{background:#357ABD}
        .pharm-btn-call{background:#27AE60;color:white}
        .pharm-btn-call:hover{background:#1e8449}
        .pharm-empty{text-align:center;padding:32px;color:#7f8c8d}
        .pharm-empty .icon{font-size:3rem;opacity:.3;margin-bottom:10px}
        .pharm-error{background:#fff3cd;border:2px solid #ffc107;padding:14px 18px;border-radius:10px;color:#856404;font-size:.9rem}
        .pharm-loading{text-align:center;padding:28px;color:#7f8c8d;font-size:.9rem}


    
    </style>
</head>
<body>

<!-- Notification stack -->
<div id="notif-stack"></div>

<!-- ─── Edit Reminder Modal ──────────────────────────────────────────────── -->
<div class="modal-overlay" id="editReminderModal">
    <div class="modal-box">
        <h3>🔔 Edit Reminder Times</h3>
        <div id="editReminderInputs"></div>
        <div class="modal-actions">
            <button class="modal-save"   onclick="saveReminder()">💾 Save</button>
            <button class="modal-cancel" onclick="closeEditReminder()">✕ Cancel</button>
        </div>
    </div>
</div>

<div class="dashboard-container">
    <?php $patient_active_page = 'medications'; include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- Main -->
    <main class="main-content">
        <div class="top-bar">
            <h1>💊 Medications</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Notification permission prompt -->
        <div class="notif-prompt" id="notif-prompt" style="display:none;">
            🔔 Enable browser notifications to get medication reminders on time!
            <button onclick="requestNotifPermission()">Enable Notifications</button>
        </div>

        <!-- Add medication button -->
        <button class="btn-toggle" onclick="toggleAddForm()">➕ Add New Medication</button>

        <!-- Add medication form -->
        <div class="add-form" id="addForm">
            <h3 style="color:#4A90E2;margin-bottom:18px;">➕ Add New Medication</h3>

            <div class="info-box">
                <strong>💡 Important:</strong>
                <ul>
                    <li>Add the medications you are currently taking</li>
                    <li>Leave end date empty for ongoing medications</li>
                    <li>Set how many times per day — a reminder time appears for each dose</li>
                    <li>If you miss a dose, you will get a reminder every 10 minutes until you mark it as taken</li>
                </ul>
            </div>

            <form method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label>💊 Medication Name</label>
                        <input type="text" name="drug_name" required placeholder="e.g. Metformin">
                    </div>
                    <div class="form-group">
                        <label>💉 Dosage</label>
                        <input type="text" name="dosage" required placeholder="e.g. 500 mg">
                    </div>
                </div>

                <div class="form-group">
                    <label>⏰ Schedule</label>
                    <input type="text" name="schedule" required placeholder="e.g. After meals, twice daily">
                </div>

                <div class="form-group" style="max-width:280px;">
                    <label>🔢 How many times per day?</label>
                    <select name="daily_doses" id="daily_doses_select" required
                            onchange="updateReminderFields(this.value)">
                        <option value="1">1 time / day</option>
                        <option value="2">2 times / day</option>
                        <option value="3">3 times / day</option>
                        <option value="4">4 times / day</option>
                        <option value="5">5 times / day</option>
                    </select>
                </div>

                <div class="form-group" id="reminder-times-wrapper">
                    <label>🔔 Reminder Times</label>
                    <div id="reminder-inputs"></div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>📅 Start Date</label>
                        <input type="date" name="start_date" required max="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>📅 End Date (Optional)</label>
                        <input type="date" name="end_date" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <div style="display:flex;gap:10px;">
                    <button type="submit" name="add_medication" class="btn-primary">✅ Add Medication</button>
                    <button type="button" class="btn-toggle" style="background:#95a5a6;" onclick="toggleAddForm()">✕ Cancel</button>
                </div>
            </form>
        </div>

        <!-- Active Medications -->
        <div class="card">
            <h3>💊 Active Medications (<?php echo count($active_meds); ?>)</h3>

            <?php if(count($active_meds) > 0): ?>
                <?php foreach($active_meds as $med):
                    $daily     = max(1, intval($med['daily_doses'] ?? 1));
                    $taken_cnt = intval($med['today_taken']);
                    $done      = $taken_cnt >= $daily;

                    $times_raw = array_filter(array_map('trim', explode(',', $med['reminder_time'] ?? '')));
                    $times_fmt = array_map(fn($t) => date('h:i A', strtotime($t)), $times_raw);

                    // escape for JS
                    $reminder_js = addslashes($med['reminder_time'] ?? '');
                ?>
                <div class="med-card" id="med-card-<?php echo $med['medication_id']; ?>">
                    <div class="med-header">
                        <div class="med-name">
                            <span>💊</span>
                            <span><?php echo htmlspecialchars($med['drug_name']); ?></span>
                        </div>
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <span class="med-dosage"><?php echo htmlspecialchars($med['dosage']); ?></span>
                            <a href="?delete=<?php echo $med['medication_id']; ?>"
                               class="delete-btn"
                               onclick="return confirm('Delete this medication?')">🗑️ Delete</a>
                        </div>
                    </div>

                    <?php if($med['schedule']): ?>
                        <div class="med-schedule">⏰ <?php echo htmlspecialchars($med['schedule']); ?></div>
                    <?php endif; ?>

                    <!-- Daily dose tracker -->
                    <div class="dose-tracker">
                        <div class="dose-tracker-label">
                            Today's doses — <?php echo $taken_cnt; ?> of <?php echo $daily; ?> taken
                        </div>
                        <div class="dose-pills" id="pills-<?php echo $med['medication_id']; ?>">
                            <?php for($i = 1; $i <= $daily; $i++): ?>
                                <div class="dose-pill <?php echo $i <= $taken_cnt ? 'taken' : 'pending'; ?>">
                                    <?php echo $i <= $taken_cnt ? '✓' : $i; ?>
                                </div>
                            <?php endfor; ?>
                        </div>

                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                            <button class="take-btn"
                                    id="take-btn-<?php echo $med['medication_id']; ?>"
                                    onclick="markTaken(<?php echo $med['medication_id']; ?>, <?php echo $daily; ?>)"
                                    <?php echo $done ? 'disabled' : ''; ?>>
                                <?php echo $done ? '✅ All doses taken today!' : '✔️ Mark dose as taken'; ?>
                            </button>

                            <!-- ── Edit Reminder Button ── -->
                            <button class="edit-reminder-btn"
                                    onclick="openEditReminder(
                                        <?php echo $med['medication_id']; ?>,
                                        <?php echo $daily; ?>,
                                        '<?php echo $reminder_js; ?>')">
                                🔔 Edit Reminders
                            </button>
                        </div>

                        <div class="dose-status <?php echo $done ? 'complete' : 'partial'; ?>"
                             id="status-<?php echo $med['medication_id']; ?>">
                            <?php echo $done
                                ? '🎉 All doses completed for today!'
                                : ($taken_cnt > 0
                                    ? "⚡ " . ($daily - $taken_cnt) . " dose(s) remaining"
                                    : "⏳ No doses taken yet today"); ?>
                        </div>
                    </div>

                    <div class="med-info">
                        <div class="info-item">📅 Started: <?php echo htmlspecialchars($med['start_date']); ?></div>
                        <?php if($med['end_date']): ?>
                            <div class="info-item">📅 Ends: <?php echo htmlspecialchars($med['end_date']); ?></div>
                        <?php else: ?>
                            <div class="info-item" style="color:#27AE60;font-weight:600;">♾️ Ongoing</div>
                        <?php endif; ?>

                        <!-- Reminder times display -->
                        <div class="info-item" style="flex-direction:column;align-items:flex-start;">
                            <span style="margin-bottom:4px;">🔔 Reminders:</span>
                            <?php if(count($times_fmt) > 0): ?>
                                <div class="reminder-times-list" id="reminder-display-<?php echo $med['medication_id']; ?>">
                                    <?php foreach($times_fmt as $i => $tf): ?>
                                        <span class="reminder-badge">Dose <?php echo $i+1; ?>: <?php echo $tf; ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="reminder-times-list" id="reminder-display-<?php echo $med['medication_id']; ?>">
                                    <span class="no-reminder-badge">⚠️ No reminders set — click Edit to add</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if(!empty($med['f_name'])): ?>
                            <div class="info-item">👨‍⚕️ Dr. <?php echo htmlspecialchars($med['f_name'] . ' ' . $med['l_name']); ?></div>
                        <?php endif; ?>
                        <?php if(!empty($med['facility_name'])): ?>
                            <div class="info-item">🏥 <?php echo htmlspecialchars($med['facility_name']); ?></div>
                        <?php else: ?>
                            <div class="info-item">🏥 Private Clinic</div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">💊</div>
                    <p>No active medications found.</p>
                    <p style="font-size:.88rem;margin-top:8px;">Click "Add New Medication" to get started.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Expired Medications -->
        <?php if(count($expired_meds) > 0): ?>
        <div class="card">
            <h3>🕒 Expired Medications</h3>
            <?php foreach($expired_meds as $med): ?>
            <div class="med-card expired-med">
                <div class="med-header">
                    <div class="med-name"><span>💊</span><span><?php echo htmlspecialchars($med['drug_name']); ?></span></div>
                    <span class="med-dosage" style="background:#95a5a6;"><?php echo htmlspecialchars($med['dosage']); ?></span>
                </div>
                <div class="med-info">
                    <div class="info-item">📅 Ended: <?php echo htmlspecialchars($med['end_date']); ?></div>
                    <?php if(!empty($med['f_name'])): ?>
                        <div class="info-item">👨‍⚕️ Dr. <?php echo htmlspecialchars($med['f_name'] . ' ' . $med['l_name']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <!-- Nearby Pharmacies -->
        <div class="pharmacy-section">
            <h3>🏪 the 5 nearest pharmacies  </h3>

            <button class="locate-btn" id="locateBtn" onclick="findPharmacies()">
                📍 Find Nearby Pharmacies
            </button>

            <div id="pharmacyResults">
                <div class="pharm-empty">
                    <div class="icon">🗺️</div>
                    <p>Click the button above to search for the nearest open pharmacies.</p>
                </div>
            </div>
        </div>


    </main>
</div>

<script>
// ─── Dynamic reminder time fields (add form) ───────────────────────────────
function updateReminderFields(count) {
    const wrapper = document.getElementById('reminder-inputs');
    wrapper.innerHTML = '';
    for(let i = 1; i <= parseInt(count); i++) {
        const row = document.createElement('div');
        row.className = 'reminder-time-row';

        const lbl = document.createElement('label');
        lbl.textContent = 'Dose ' + i;

        const inp = document.createElement('input');
        inp.type     = 'time';
        inp.name     = 'reminder_time[]';
        inp.required = true;

        row.appendChild(lbl);
        row.appendChild(inp);
        wrapper.appendChild(row);
    }
}
updateReminderFields(1);

// ─── Toggle add form ───────────────────────────────────────────────────────
function toggleAddForm() {
    const form = document.getElementById('addForm');
    form.classList.toggle('active');
    if(form.classList.contains('active')) {
        form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

// ─── Mark dose as taken ────────────────────────────────────────────────────
function markTaken(id, total) {
    fetch('medications.php?taken=' + id)
        .then(r => r.json())
        .then(data => {
            const taken = data.taken;
            const done  = taken >= total;

            const pillsContainer = document.getElementById('pills-' + id);
            pillsContainer.querySelectorAll('.dose-pill').forEach((pill, i) => {
                if(i < taken) {
                    pill.classList.add('taken');
                    pill.classList.remove('pending');
                    pill.textContent = '✓';
                }
            });

            pillsContainer.parentElement.querySelector('.dose-tracker-label').textContent =
                "Today's doses — " + taken + " of " + total + " taken";

            const btn = document.getElementById('take-btn-' + id);
            if(done) { btn.disabled = true; btn.textContent = '✅ All doses taken today!'; }

            const statusEl = document.getElementById('status-' + id);
            if(done) {
                statusEl.textContent = '🎉 All doses completed for today!';
                statusEl.className   = 'dose-status complete';
                pushBanner('✅ All doses for this medication are done today!', false);
            } else {
                const rem = total - taken;
                statusEl.textContent = '⚡ ' + rem + ' dose(s) remaining';
                statusEl.className   = 'dose-status partial';
            }

            refreshMissedTimersForMed(id);
        })
        .catch(() => pushBanner('⚠️ Could not update. Please refresh.', false));
}

// ─── Edit Reminder Modal ───────────────────────────────────────────────────
let currentEditId   = null;
let currentEditDaily = 0;

function openEditReminder(medId, daily, currentTimes) {
    currentEditId    = medId;
    currentEditDaily = daily;

    const wrapper = document.getElementById('editReminderInputs');
    wrapper.innerHTML = '';

    const times = currentTimes ? currentTimes.split(',').map(t => t.trim()) : [];

    for(let i = 1; i <= daily; i++) {
        const row = document.createElement('div');
        row.className = 'reminder-time-row';
        row.style.marginBottom = '10px';

        const lbl = document.createElement('label');
        lbl.textContent = 'Dose ' + i;

        const inp = document.createElement('input');
        inp.type     = 'time';
        inp.value    = times[i-1] || '';
        inp.required = true;

        row.appendChild(lbl);
        row.appendChild(inp);
        wrapper.appendChild(row);
    }

    document.getElementById('editReminderModal').classList.add('active');
}

function closeEditReminder() {
    document.getElementById('editReminderModal').classList.remove('active');
    currentEditId = null;
}

// Close modal on overlay click
document.getElementById('editReminderModal').addEventListener('click', function(e) {
    if(e.target === this) closeEditReminder();
});

function saveReminder() {
    const inputs = document.querySelectorAll('#editReminderInputs input[type="time"]');
    const times  = [];
    let valid    = true;

    inputs.forEach(inp => {
        if(!inp.value) {
            valid = false;
            inp.style.borderColor = '#E74C3C';
        } else {
            inp.style.borderColor = '#e0e0e0';
            times.push(inp.value);
        }
    });

    if(!valid) { pushBanner('⚠️ Please fill all reminder times', false); return; }

    fetch('update_reminder.php', {
        method : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body   : JSON.stringify({ med_id: currentEditId, times: times })
    })
    .then(r => r.json())
    .then(data => {
        if(data.status === 'ok') {
            closeEditReminder();
            updateReminderDisplay(currentEditId, times);
            syncReminderEntry(currentEditId, times);
            pushBanner('✅ Reminder times saved successfully!', false);
        } else {
            pushBanner('❌ Error: ' + (data.msg || 'Could not save'), false);
        }
    })
    .catch(() => pushBanner('❌ Network error, please try again', false));
}

// Update reminder badges in the card without full page reload
function updateReminderDisplay(medId, times) {
    const display = document.getElementById('reminder-display-' + medId);
    if(!display) return;
    display.innerHTML = '';
    times.forEach((t, i) => {
        const badge = document.createElement('span');
        badge.className = 'reminder-badge';
        // Format HH:MM to 12h
        const [hh, mm] = t.split(':');
        const h = parseInt(hh);
        const ampm = h >= 12 ? 'PM' : 'AM';
        const h12  = h % 12 || 12;
        badge.textContent = 'Dose ' + (i+1) + ': ' + h12 + ':' + mm + ' ' + ampm;
        display.appendChild(badge);
    });
}

// ─── Notification banner stack ─────────────────────────────────────────────
function pushBanner(msg, isMissed) {
    const stack = document.getElementById('notif-stack');
    const card  = document.createElement('div');
    card.className = 'notif-card' + (isMissed ? ' missed' : '');

    const closeBtn = document.createElement('button');
    closeBtn.className   = 'notif-close';
    closeBtn.textContent = '✕';
    closeBtn.onclick     = () => card.remove();

    const title = document.createElement('h4');
    title.textContent = isMissed ? '⚠️ Missed Dose Reminder' : '💊 Medication Reminder';

    const body = document.createElement('p');
    body.textContent = msg;

    card.appendChild(closeBtn);
    card.appendChild(title);
    card.appendChild(body);
    stack.appendChild(card);

    setTimeout(() => { if(card.parentNode) card.remove(); }, 6000);
}

// ─── Medication reminder engine ────────────────────────────────────────────
const REMINDER_CHECK_MS  = 5000;              // poll every 5 seconds
const REMINDER_REPEAT_MS = 10 * 60 * 1000;    // repeat every 10 minutes if missed

const reminders  = <?php echo json_encode($reminders); ?>;
const firedToday = new Set(JSON.parse(localStorage.getItem('firedToday') || '[]'));
const missedTimers = {};
let reminderLoopStarted = false;

function normalizeTime(raw) {
    const match = String(raw || '').trim().match(/^(\d{1,2}):(\d{2})/);
    if(!match) return '';
    return match[1].padStart(2, '0') + ':' + match[2];
}

function timeToMinutes(hhmm) {
    const [h, m] = hhmm.split(':').map(Number);
    return h * 60 + m;
}

function reminderKey(medId, rTime, today) {
    return medId + '-' + rTime + '-' + today;
}

function missedTimerKey(medId, rTime) {
    return medId + '-' + rTime;
}

function doseTakenForSlot(medId, doseIndex) {
    const pillsContainer = document.getElementById('pills-' + medId);
    if(!pillsContainer) return true;
    const takenPills = pillsContainer.querySelectorAll('.dose-pill.taken').length;
    return takenPills >= doseIndex + 1;
}

function notifyMedication(bannerMsg, notifTitle, notifBody, isMissed) {
    pushBanner(bannerMsg, isMissed);
    if(Notification.permission === 'granted') {
        try {
            new Notification(notifTitle, {
                body : notifBody,
                icon : '../assets/img/pill-icon.png',
                tag  : 'med-reminder-' + Date.now()
            });
        } catch(e) { /* browser blocked */ }
    }
}

function scheduleMissedTimer(medId, medName, rTime, doseIndex, fireNow) {
    const key = missedTimerKey(medId, rTime);
    if(missedTimers[key]) return;

    function tick() {
        if(doseTakenForSlot(medId, doseIndex)) {
            clearTimeout(missedTimers[key]);
            delete missedTimers[key];
            return;
        }

        const doseNum = doseIndex + 1;
        notifyMedication(
            medName + ' — dose ' + doseNum + ' (' + rTime + ') not taken yet. Please take it now!',
            '⚠️ Missed Dose — Medi-Connect',
            medName + ': please take dose ' + doseNum + ' now.',
            true
        );

        missedTimers[key] = setTimeout(tick, REMINDER_REPEAT_MS);
    }

    missedTimers[key] = setTimeout(tick, fireNow ? 0 : REMINDER_REPEAT_MS);
}

function cancelMissedTimer(medId) {
    Object.keys(missedTimers).forEach(key => {
        if(key.startsWith(medId + '-')) {
            clearTimeout(missedTimers[key]);
            delete missedTimers[key];
        }
    });
}

function refreshMissedTimersForMed(medId) {
    Object.keys(missedTimers).forEach(key => {
        if(!key.startsWith(medId + '-')) return;
        const rTime = key.slice(String(medId).length + 1);
        const reminder = reminders.find(r => r.id === medId);
        if(!reminder || !Array.isArray(reminder.times)) {
            clearTimeout(missedTimers[key]);
            delete missedTimers[key];
            return;
        }
        const doseIndex = reminder.times.findIndex(t => normalizeTime(t) === rTime);
        if(doseIndex < 0 || doseTakenForSlot(medId, doseIndex)) {
            clearTimeout(missedTimers[key]);
            delete missedTimers[key];
        }
    });
}

function syncReminderEntry(medId, times) {
    const medNameEl = document.querySelector('#med-card-' + medId + ' .med-name span:last-child');
    const name = medNameEl ? medNameEl.textContent.trim() : 'Medication';
    const entry = { id: medId, name: name, times: times, daily: currentEditDaily };
    const idx = reminders.findIndex(r => r.id === medId);
    if(idx >= 0) reminders[idx] = entry;
    else reminders.push(entry);

    [...firedToday].forEach(key => {
        if(String(key).startsWith(medId + '-')) firedToday.delete(key);
    });
    localStorage.setItem('firedToday', JSON.stringify([...firedToday]));
    cancelMissedTimer(medId);
}

function checkReminders() {
    const now = new Date();
    const nowMinutes = now.getHours() * 60 + now.getMinutes();
    const today = now.toDateString();

    if(localStorage.getItem('firedDay') !== today) {
        localStorage.setItem('firedDay', today);
        localStorage.setItem('firedToday', '[]');
        firedToday.clear();
    }

    reminders.forEach(r => {
        if(!Array.isArray(r.times)) return;

        r.times.forEach((rawTime, doseIndex) => {
            const rTime = normalizeTime(rawTime);
            if(!rTime) return;

            const key = reminderKey(r.id, rTime, today);
            if(nowMinutes < timeToMinutes(rTime) || firedToday.has(key)) return;

            if(doseTakenForSlot(r.id, doseIndex)) {
                firedToday.add(key);
                localStorage.setItem('firedToday', JSON.stringify([...firedToday]));
                return;
            }

            firedToday.add(key);
            localStorage.setItem('firedToday', JSON.stringify([...firedToday]));

            const doseNum = doseIndex + 1;
            notifyMedication(
                '💊 Time to take: ' + r.name + ' (dose ' + doseNum + ' at ' + rTime + ')',
                '💊 Medication Reminder — Medi-Connect',
                'Time to take: ' + r.name + ' (dose ' + doseNum + ')',
                false
            );

            scheduleMissedTimer(r.id, r.name, rTime, doseIndex, false);
        });
    });
}

function resumePendingReminders() {
    const now = new Date();
    const nowMinutes = now.getHours() * 60 + now.getMinutes();
    const today = now.toDateString();

    reminders.forEach(r => {
        if(!Array.isArray(r.times)) return;

        r.times.forEach((rawTime, doseIndex) => {
            const rTime = normalizeTime(rawTime);
            if(!rTime) return;

            const key = reminderKey(r.id, rTime, today);
            if(nowMinutes < timeToMinutes(rTime)) return;
            if(!firedToday.has(key)) return;
            if(doseTakenForSlot(r.id, doseIndex)) return;

            scheduleMissedTimer(r.id, r.name, rTime, doseIndex, true);
        });
    });
}

function requestNotifPermission() {
    Notification.requestPermission().then(p => {
        document.getElementById('notif-prompt').style.display = 'none';
        if(p === 'granted') checkReminders();
    });
}

function startReminderLoop() {
    if(reminderLoopStarted) return;
    reminderLoopStarted = true;
    checkReminders();
    setInterval(checkReminders, REMINDER_CHECK_MS);
}

window.addEventListener('DOMContentLoaded', () => {
    if('Notification' in window && Notification.permission === 'default') {
        document.getElementById('notif-prompt').style.display = 'flex';
    }
    startReminderLoop();
    resumePendingReminders();
});


// ─── Nearby Pharmacies via Overpass API (OpenStreetMap) ─────────────────
function findPharmacies() {
    const btn = document.getElementById('locateBtn');
    btn.disabled  = true;
    btn.innerHTML = '⏳ Searching for pharmacies near you...';

    if(!navigator.geolocation) {
        showPharmError('⚠️ Your browser does not support geolocation .');
        resetLocateBtn();
        return;
    }

    navigator.geolocation.getCurrentPosition(
        pos => {
            const lat = pos.coords.latitude;
            const lon = pos.coords.longitude;
            btn.innerHTML = '🔍 Searching for pharmacies near you...';
            fetchPharmacies(lat, lon);
        },
        err => {
            const msgs = {
                1: '❌ You denied location access. Please allow location access from your browser settings.',
                2: '❌ Failed to determine your location. Please ensure GPS is enabled.',
                3: '❌ Location determination timeout. Please try again.'
            };
            showPharmError(msgs[err.code] || '❌ An error occurred while determining your location.');
            resetLocateBtn();
        },
        { timeout: 10000, maximumAge: 60000 }
    );
}

function fetchPharmacies(lat, lon) {
    document.getElementById('pharmacyResults').innerHTML =
        '<div class="pharm-loading">🔍 Searching for pharmacies near you...</div>';

    // Overpass API — free, no key needed
    const radius = 2000; // 2 km
    const query = `
        [out:json][timeout:15];
        (
          node["amenity"="pharmacy"](around:${radius},${lat},${lon});
          way["amenity"="pharmacy"](around:${radius},${lat},${lon});
        );
        out body center 10;
    `;

    fetch('https://overpass-api.de/api/interpreter', {
        method : 'POST',
        body   : 'data=' + encodeURIComponent(query),
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
    })
    .then(r => r.json())
    .then(data => {
        const elements = data.elements || [];
        if(elements.length === 0) {
            showPharmError('🔍 No pharmacies found within 2 km. Please try again.');
            resetLocateBtn();
            return;
        }

        // حساب المسافة وترتيب النتائج
        const withDist = elements.map(el => {
            const elLat = el.lat || el.center?.lat;
            const elLon = el.lon || el.center?.lon;
            const dist  = calcDistance(lat, lon, elLat, elLon);
            return { ...el, dist };
        });

        withDist.sort((a, b) => a.dist - b.dist);
        const top5 = withDist.slice(0, 5);

        renderPharmacies(top5, lat, lon);
        resetLocateBtn('🔄 update');
    })
    .catch(() => {
        showPharmError('❌ Failed to connect to the server. Please check your internet connection and try again.');
        resetLocateBtn();
    });
}

function renderPharmacies(pharmacies, userLat, userLon) {
    const container = document.getElementById('pharmacyResults');

    const cards = pharmacies.map(p => {
        const tags    = p.tags || {};
        const name    = tags.name || tags['name:ar'] || tags['name:en'] || 'pharmacy';
        const phone   = tags.phone || tags['contact:phone'] || '';
        const openTag = tags.opening_hours || '';
        const isOpen  = checkIfOpen(openTag);
        const dist    = formatDist(p.dist);
        const elLat   = p.lat || p.center?.lat;
        const elLon   = p.lon || p.center?.lon;
        const mapsUrl = `https://www.google.com/maps/dir/?api=1&origin=${userLat},${userLon}&destination=${elLat},${elLon}&travelmode=driving`;
        const osmUrl  = `https://www.openstreetmap.org/?mlat=${elLat}&mlon=${elLon}&zoom=17`;

        const badgeClass = isOpen ? 'open' : 'closed';
        const openLabel = isOpen ? 'open now' : 'closed';
        
        const phoneBtn = phone
            ? `<a href="tel:${phone}" class="pharm-btn pharm-btn-call">📞 ${phone}</a>`
            : '';

        return `
            <div class="pharm-card ${(!openTag || !isOpen) ? 'closed' : ''}">
                <div class="pharm-header">
                    <div class="pharm-name">🏪 ${escHtml(name)}</div>
                    <span class="pharm-badge ${badgeClass}">${openLabel}</span>
                </div>
                <div class="pharm-detail">📍 ${dist} from you</div>
                ${openTag ? `<div class="pharm-detail">🕐 ${escHtml(openTag)}</div>` : ''}
                <div class="pharm-actions">
                    <a href="${mapsUrl}" target="_blank" class="pharm-btn pharm-btn-map">🗺️ directions</a>
                    <a href="${osmUrl}"  target="_blank" class="pharm-btn pharm-btn-map" style="background:#E67E22;">📌 location</a>
                    ${phoneBtn}
                </div>
            </div>`;
    }).join('');

    container.innerHTML = `<div class="pharm-grid">${cards}</div>`;
}

// ─── Helper functions ───────────────────────────────────────────────────────
function calcDistance(lat1, lon1, lat2, lon2) {
    const R   = 6371000; // meters
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a   = Math.sin(dLat/2) * Math.sin(dLat/2)
              + Math.cos(lat1 * Math.PI/180) * Math.cos(lat2 * Math.PI/180)
              * Math.sin(dLon/2) * Math.sin(dLon/2);
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
}

function formatDist(meters) {
    return meters < 1000
        ? Math.round(meters) + ' m'
        : (meters / 1000).toFixed(1) + ' km';
}

function checkIfOpen(openingHours) {
    // تقدير مبسط — لو مكتوب "24/7" أو "24 hours"
    if(!openingHours) return true;
    const oh = openingHours.toLowerCase();
    if(oh.includes('24/7') || oh.includes('24 hours')) return true;
    // غير ذلك نعتبرها فاتحة (لأن الـ API مش دايماً بيعطي تفاصيل)
    return true;
}

function escHtml(str) {
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function showPharmError(msg) {
    document.getElementById('pharmacyResults').innerHTML =
        `<div class="pharm-error">${msg}</div>`;
}

function resetLocateBtn(label) {
    const btn     = document.getElementById('locateBtn');
    btn.disabled  = false;
    btn.innerHTML = label || '📍  search for pharmacies  ';
}
</script>

</body>
</html>