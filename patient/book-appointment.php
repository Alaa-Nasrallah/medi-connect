<?php
session_start();
include '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id   = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];
$success = '';
$error   = '';

// ── Book a new appointment ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    $doctor_id      = intval($_POST['doctor_id']);
    $facility_id    = intval($_POST['facility_id']);
    $requested_date = mysqli_real_escape_string($conn, $_POST['requested_date']);
    $requested_time = mysqli_real_escape_string($conn, $_POST['requested_time']);
    $reason         = mysqli_real_escape_string($conn, trim($_POST['reason']));

    // Patient must have given that doctor access
    $chk = "SELECT permission_id FROM access_permissions
             WHERE patient_id = $patient_id AND viewer_user_id = $doctor_id
             LIMIT 1";
    $res = mysqli_query($conn, $chk);

    if (mysqli_num_rows($res) == 0) {
        $error = '❌ You must share your records with this doctor first (Share Records page).';
    } else {
        // Avoid duplicate pending request for the same doctor+date
        $dup = "SELECT appointment_id FROM appointments
                WHERE patient_id = $patient_id AND doctor_id = $doctor_id
                  AND requested_date = '$requested_date' AND status = 'pending'
                LIMIT 1";
        $res2 = mysqli_query($conn, $dup);
        if (mysqli_num_rows($res2) > 0) {
            $error = '❌ You already have a pending request with this doctor on that date.';
        } else {
            $get_max = "SELECT MAX(appointment_id) as m FROM appointments";
            $row     = mysqli_fetch_assoc(mysqli_query($conn, $get_max));
            $new_id  = ($row['m'] ?? 0) + 1;

            $ins = "INSERT INTO appointments
                      (appointment_id, patient_id, doctor_id, facility_id,
                       requested_date, requested_time, reason)
                    VALUES
                      ($new_id, $patient_id, $doctor_id, $facility_id,
                       '$requested_date', '$requested_time', '$reason')";

            if (mysqli_query($conn, $ins)) {
                $success = '✅ Appointment request sent successfully!';
            } else {
                $error = '❌ Error: ' . mysqli_error($conn);
            }
        }
    }
}

// ── Accept doctor's reschedule proposal ────────────────────
if (isset($_GET['accept_reschedule']) && is_numeric($_GET['accept_reschedule'])) {
    $appt_id = intval($_GET['accept_reschedule']);
    $upd = "UPDATE appointments
            SET status = 'accepted'
            WHERE appointment_id = $appt_id AND patient_id = $patient_id
              AND status = 'rescheduled'";
    if (mysqli_query($conn, $upd)) {
        $success = '✅ Reschedule accepted!';
    }
}

// ── Cancel an appointment ───────────────────────────────────
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $appt_id = intval($_GET['cancel']);
    $del = "DELETE FROM appointments
            WHERE appointment_id = $appt_id AND patient_id = $patient_id
              AND status IN ('pending','rescheduled')";
    if (mysqli_query($conn, $del)) {
        $success = '✅ Appointment cancelled.';
    }
}

// ── Doctors who have access (the patient shared with them) ──
$doctors = [];
$q = "SELECT u.user_id, u.f_name, u.l_name
      FROM users u
      INNER JOIN access_permissions ap ON u.user_id = ap.viewer_user_id
      WHERE ap.patient_id = $patient_id AND u.role = 'doctor'
      ORDER BY u.f_name";
$res = mysqli_query($conn, $q);
while ($row = mysqli_fetch_assoc($res)) $doctors[] = $row;

// ── Facilities ──────────────────────────────────────────────
$facilities = [];
$res = mysqli_query($conn, "SELECT * FROM facilities ORDER BY facility_name");
while ($row = mysqli_fetch_assoc($res)) $facilities[] = $row;

// ── All appointments for this patient ──────────────────────
$appointments = [];
$q = "SELECT a.*,
             u.f_name AS doc_fname, u.l_name AS doc_lname,
             f.facility_name
      FROM appointments a
      JOIN users u ON a.doctor_id = u.user_id
      JOIN facilities f ON a.facility_id = f.facility_id
      WHERE a.patient_id = $patient_id
      ORDER BY a.created_at DESC";
$res = mysqli_query($conn, $q);
while ($row = mysqli_fetch_assoc($res)) $appointments[] = $row;
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book Appointment</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    /* ── layout ── */
    .dashboard-container{display:flex;min-height:100vh;background:#f5f7fa}
    .sidebar{width:280px;background:white;box-shadow:2px 0 10px rgba(0,0,0,.1);position:fixed;height:100vh;overflow-y:auto}
    .sidebar-header{padding:25px 20px;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white}
    .sidebar-header h2{font-size:1.3rem;margin-bottom:5px}
    .sidebar-header p{font-size:.9rem;opacity:.9}
    .sidebar-menu{padding:20px 0}
    .menu-item{padding:15px 25px;color:#333;text-decoration:none;display:flex;align-items:center;gap:12px;transition:all .3s;border-left:3px solid transparent}
    .menu-item:hover,.menu-item.active{background:#f0f4ff;color:#4A90E2;border-left-color:#4A90E2}
    .menu-item .icon{font-size:1.3rem}
    .main-content{margin-left:280px;flex:1;padding:30px}
    .top-bar{background:white;padding:20px 30px;border-radius:15px;margin-bottom:30px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 2px 10px rgba(0,0,0,.05)}
    .top-bar h1{color:#2C3E50;font-size:1.8rem}
    .logout-btn{background:#E74C3C;color:white;padding:10px 20px;border-radius:8px;text-decoration:none}
    .logout-btn:hover{background:#c0392b}

    /* ── cards ── */
    .card{background:white;padding:25px;border-radius:15px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:25px}
    .card h3{color:#2C3E50;margin-bottom:20px;padding-bottom:15px;border-bottom:2px solid #f0f0f0}

    /* ── form ── */
    .form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin-bottom:20px}
    .form-group{margin-bottom:18px}
    .form-group label{display:block;margin-bottom:8px;color:#333;font-weight:600;font-size:.95rem}
    .form-group input,.form-group select,.form-group textarea{width:100%;padding:12px 15px;border:2px solid #e0e0e0;border-radius:10px;font-size:1rem;transition:all .3s;font-family:inherit}
    .form-group input:focus,.form-group select:focus,.form-group textarea:focus{outline:none;border-color:#4A90E2;box-shadow:0 0 0 3px rgba(74,144,226,.1)}
    .form-group textarea{resize:vertical;min-height:80px}

    /* ── alerts ── */
    .alert{padding:15px 20px;border-radius:10px;margin-bottom:20px;text-align:center}
    .alert-success{background:#d4edda;color:#155724;border:2px solid #c3e6cb}
    .alert-error{background:#f8d7da;color:#721c24;border:2px solid #f5c6cb}

    /* ── appointment cards ── */
    .appt-card{padding:20px;border-radius:12px;margin-bottom:15px;border-left:5px solid #4A90E2;background:#f8f9fa;transition:all .3s}
    .appt-card:hover{transform:translateX(4px);box-shadow:0 4px 15px rgba(0,0,0,.1)}
    .appt-card.status-pending   {border-left-color:#f39c12;background:#fffbf0}
    .appt-card.status-accepted  {border-left-color:#27AE60;background:#f0faf4}
    .appt-card.status-rejected  {border-left-color:#e74c3c;background:#fff5f5}
    .appt-card.status-rescheduled{border-left-color:#8e44ad;background:#f9f5ff}

    .appt-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px}
    .appt-doctor{font-size:1.15rem;font-weight:700;color:#2C3E50}
    .status-badge{padding:5px 14px;border-radius:20px;font-size:.82rem;font-weight:700}
    .badge-pending    {background:#fff3cd;color:#856404}
    .badge-accepted   {background:#d4edda;color:#155724}
    .badge-rejected   {background:#f8d7da;color:#721c24}
    .badge-rescheduled{background:#e8daef;color:#6c3483}

    .appt-meta{color:#666;font-size:.9rem;margin-bottom:10px}
    .appt-meta span{margin-right:15px}

    .reschedule-box{margin-top:12px;padding:15px;background:white;border-radius:10px;border:2px dashed #8e44ad}
    .reschedule-box h4{color:#8e44ad;margin-bottom:8px}

    .action-row{display:flex;gap:10px;margin-top:12px;flex-wrap:wrap}
    .btn-sm{padding:7px 16px;border-radius:8px;font-size:.85rem;font-weight:600;cursor:pointer;text-decoration:none;border:none}
    .btn-accept{background:#27AE60;color:white}
    .btn-accept:hover{background:#229954}
    .btn-cancel{background:#e74c3c;color:white}
    .btn-cancel:hover{background:#c0392b}

    .btn-toggle{background:#4A90E2;color:white;padding:12px 25px;border:none;border-radius:10px;cursor:pointer;font-weight:600;margin-bottom:20px;transition:all .3s}
    .btn-toggle:hover{background:#357ABD}
    .btn-primary{padding:13px 35px;font-size:1rem;background:linear-gradient(135deg,#4A90E2 0%,#357ABD 100%);color:white;border:none;border-radius:10px;cursor:pointer;font-weight:600;transition:all .3s}
    .btn-primary:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(74,144,226,.3)}

    .add-form{display:none;background:#f0f4ff;padding:25px;border-radius:15px;margin-bottom:25px;border:2px dashed #4A90E2}
    .add-form.active{display:block;animation:slideDown .3s ease}
    @keyframes slideDown{from{opacity:0;transform:translateY(-15px)}to{opacity:1;transform:translateY(0)}}

    .empty-state{text-align:center;padding:50px 20px;color:#7f8c8d}
    .empty-state .icon{font-size:4rem;opacity:.25;margin-bottom:15px}

    .info-box{background:linear-gradient(135deg,#e8f5e9 0%,#c8e6c9 100%);padding:18px;border-radius:12px;margin-bottom:22px;border-left:4px solid #4caf50}
    .info-box p{color:#2e7d32;margin:4px 0;line-height:1.6}
  </style>
</head>
<body>
<div class="dashboard-container">

  <!-- Sidebar -->
  <?php $patient_active_page = 'book-appointment'; include __DIR__ . '/includes/sidebar.php'; ?>

  <!-- Main -->
  <main class="main-content">
    <div class="top-bar">
      <h1>🗓️ Book Appointment</h1>
      <a href="../logout.php" class="logout-btn">Logout</a>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <!-- Info -->
    <div class="info-box">
      <p>• You can only request appointments with doctors you have already shared your records with.</p>
      <p>• The doctor will accept, reject, or propose a new time.</p>
      <p>• You can cancel a pending or rescheduled request at any time.</p>
    </div>

    <!-- Book button -->
    <button class="btn-toggle" onclick="toggleForm()">➕ New Appointment Request</button>

    <!-- Book form -->
    <div class="add-form" id="bookForm">
      <h3 style="color:#4A90E2;margin-bottom:18px">📋 Appointment Details</h3>

      <?php if (count($doctors) == 0): ?>
        <p style="color:#e74c3c">⚠️ You haven't shared your records with any doctor yet.
        Go to <a href="share-records.php">Share Records</a> first.</p>
      <?php else: ?>
        <form method="POST">
          <div class="form-grid">
            <div class="form-group">
              <label>👨‍⚕️ Doctor</label>
              <select name="doctor_id" required>
                <option value="">Choose Doctor</option>
                <?php foreach ($doctors as $d): ?>
                  <option value="<?php echo $d['user_id']; ?>">
                    Dr. <?php echo htmlspecialchars($d['f_name'] . ' ' . $d['l_name']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>🏥 Facility</label>
              <select name="facility_id" required>
                <option value="">Choose Facility</option>
                <?php foreach ($facilities as $f): ?>
                  <option value="<?php echo $f['facility_id']; ?>">
                    <?php echo htmlspecialchars($f['facility_name']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>📅 Preferred Date</label>
              <input type="date" name="requested_date" required min="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group">
              <label>🕐 Preferred Time</label>
              <input type="time" name="requested_time" required>
            </div>
          </div>
          <div class="form-group">
            <label>💬 Reason for Visit</label>
            <textarea name="reason" required placeholder="Describe your complaint or reason..."></textarea>
          </div>
          <div style="display:flex;gap:12px">
            <button type="submit" name="book_appointment" class="btn-primary">📨 Send Request</button>
            <button type="button" class="btn-toggle" style="background:#95a5a6" onclick="toggleForm()">✕ Cancel</button>
          </div>
        </form>
      <?php endif; ?>
    </div>

    <!-- Appointment list -->
    <div class="card">
      <h3>🗓️ My Appointments (<?php echo count($appointments); ?>)</h3>

      <?php if (count($appointments) > 0): ?>
        <?php foreach ($appointments as $a): ?>
          <div class="appt-card status-<?php echo $a['status']; ?>">

            <div class="appt-header">
              <div class="appt-doctor">
                👨‍⚕️ Dr. <?php echo htmlspecialchars($a['doc_fname'] . ' ' . $a['doc_lname']); ?>
              </div>
              <span class="status-badge badge-<?php echo $a['status']; ?>">
                <?php
                  $labels = [
                    'pending'     => '⏳ Pending',
                    'accepted'    => '✅ Accepted',
                    'rejected'    => '❌ Rejected',
                    'rescheduled' => '🔄 Rescheduled',
                  ];
                  echo $labels[$a['status']];
                ?>
              </span>
            </div>

            <div class="appt-meta">
              <span>🏥 <?php echo htmlspecialchars($a['facility_name']); ?></span>
              <span>📅 <?php echo $a['requested_date']; ?> at <?php echo substr($a['requested_time'], 0, 5); ?></span>
              <span>📝 <?php echo htmlspecialchars($a['reason']); ?></span>
            </div>

            <!-- Doctor's note (rejection / general) -->
            <?php if (!empty($a['doctor_note']) && $a['status'] != 'rescheduled'): ?>
              <div style="padding:10px;background:white;border-radius:8px;color:#555;font-size:.9rem">
                💬 Doctor's note: <?php echo htmlspecialchars($a['doctor_note']); ?>
              </div>
            <?php endif; ?>

            <!-- Reschedule proposal -->
            <?php if ($a['status'] == 'rescheduled'): ?>
              <div class="reschedule-box">
                <h4>🔄 Doctor proposed a new time</h4>
                <p>📅 <?php echo $a['alt_date']; ?> at <?php echo substr($a['alt_time'], 0, 5); ?></p>
                <?php if (!empty($a['doctor_note'])): ?>
                  <p>💬 <?php echo htmlspecialchars($a['doctor_note']); ?></p>
                <?php endif; ?>
                <div class="action-row">
                  <a href="?accept_reschedule=<?php echo $a['appointment_id']; ?>"
                     class="btn-sm btn-accept"
                     onclick="return confirm('Accept this new time?')">✅ Accept</a>
                  <a href="?cancel=<?php echo $a['appointment_id']; ?>"
                     class="btn-sm btn-cancel"
                     onclick="return confirm('Cancel this appointment?')">❌ Decline & Cancel</a>
                </div>
              </div>
            <?php endif; ?>

            <!-- Cancel button for pending -->
            <?php if ($a['status'] == 'pending'): ?>
              <div class="action-row">
                <a href="?cancel=<?php echo $a['appointment_id']; ?>"
                   class="btn-sm btn-cancel"
                   onclick="return confirm('Cancel this appointment request?')">🗑️ Cancel Request</a>
              </div>
            <?php endif; ?>

          </div>
        <?php endforeach; ?>

      <?php else: ?>
        <div class="empty-state">
          <div class="icon">🗓️</div>
          <p>No appointment requests yet. Click <strong>New Appointment Request</strong> to start.</p>
        </div>
      <?php endif; ?>
    </div>

  </main>
</div>

<script>
  function toggleForm() {
    const f = document.getElementById('bookForm');
    f.classList.toggle('active');
    if (f.classList.contains('active')) f.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
</script>
</body>
</html>