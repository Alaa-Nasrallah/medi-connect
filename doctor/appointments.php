<?php
session_start();
include '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    header('Location: ../login.php');
    exit();
}

$doctor_id   = $_SESSION['user_id'];
$doctor_name = $_SESSION['user_name'];
$success = '';
$error   = '';

// ── Accept ──────────────────────────────────────────────────
if (isset($_GET['accept']) && is_numeric($_GET['accept'])) {
    $id = intval($_GET['accept']);
    $q  = "UPDATE appointments SET status='accepted', doctor_note=NULL
           WHERE appointment_id=$id AND doctor_id=$doctor_id AND status='pending'";
    if (mysqli_query($conn, $q)) $success = '✅ Appointment accepted!';
}

// ── Reject ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reject'])) {
    $id   = intval($_POST['appointment_id']);
    $note = mysqli_real_escape_string($conn, trim($_POST['doctor_note']));
    $q    = "UPDATE appointments SET status='rejected', doctor_note='$note'
             WHERE appointment_id=$id AND doctor_id=$doctor_id";
    if (mysqli_query($conn, $q)) $success = '✅ Appointment rejected with note.';
}

// ── Reschedule ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reschedule'])) {
    $id       = intval($_POST['appointment_id']);
    $alt_date = mysqli_real_escape_string($conn, $_POST['alt_date']);
    $alt_time = mysqli_real_escape_string($conn, $_POST['alt_time']);
    $note     = mysqli_real_escape_string($conn, trim($_POST['doctor_note']));

    if (empty($alt_date) || empty($alt_time)) {
        $error = '❌ Please provide both date and time for the alternative slot.';
    } else {
        $q = "UPDATE appointments
              SET status='rescheduled', alt_date='$alt_date', alt_time='$alt_time',
                  doctor_note='$note'
              WHERE appointment_id=$id AND doctor_id=$doctor_id";
        if (mysqli_query($conn, $q)) $success = '✅ Reschedule proposal sent to patient!';
    }
}

// ── Fetch all appointments for this doctor ──────────────────
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'pending';
$allowed_filters = ['pending','accepted','rejected','rescheduled','all'];
if (!in_array($filter, $allowed_filters)) $filter = 'pending';

$where_status = ($filter == 'all') ? '' : "AND a.status = '$filter'";

$appointments = [];
$q = "SELECT a.*,
             u.f_name AS pat_fname, u.l_name AS pat_lname, u.email AS pat_email,
             f.facility_name
      FROM appointments a
      JOIN users u ON a.patient_id = u.user_id
      JOIN facilities f ON a.facility_id = f.facility_id
      WHERE a.doctor_id = $doctor_id $where_status
      ORDER BY FIELD(a.status,'pending','rescheduled','accepted','rejected'),
               a.requested_date ASC";
$res = mysqli_query($conn, $q);
while ($row = mysqli_fetch_assoc($res)) $appointments[] = $row;

// Counts per status for badge display
$counts = [];
foreach (['pending','accepted','rejected','rescheduled'] as $s) {
    $r = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) as c FROM appointments WHERE doctor_id=$doctor_id AND status='$s'"));
    $counts[$s] = $r['c'];
}
$counts['all'] = array_sum($counts);
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Appointments – Doctor</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    .dashboard-container{display:flex;min-height:100vh;background:#f5f7fa}
    .sidebar{width:280px;background:white;box-shadow:2px 0 10px rgba(0,0,0,.1);position:fixed;height:100vh;overflow-y:auto}
    .sidebar-header{padding:25px 20px;background:linear-gradient(135deg,#50C878 0%,#27AE60 100%);color:white}
    .sidebar-header h2{font-size:1.3rem;margin-bottom:5px}
    .sidebar-header p{font-size:.9rem;opacity:.9}
    .sidebar-menu{padding:20px 0}
    .menu-item{padding:15px 25px;color:#333;text-decoration:none;display:flex;align-items:center;gap:12px;transition:all .3s;border-left:3px solid transparent}
    .menu-item:hover,.menu-item.active{background:#e8f5e9;color:#27AE60;border-left-color:#27AE60}
    .menu-item .icon{font-size:1.3rem}
    .main-content{margin-left:280px;flex:1;padding:30px}
    .top-bar{background:white;padding:20px 30px;border-radius:15px;margin-bottom:30px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 2px 10px rgba(0,0,0,.05)}
    .top-bar h1{color:#2C3E50;font-size:1.8rem}
    .logout-btn{background:#E74C3C;color:white;padding:10px 20px;border-radius:8px;text-decoration:none}
    .logout-btn:hover{background:#c0392b}

    /* filter tabs */
    .filter-tabs{display:flex;gap:10px;margin-bottom:25px;flex-wrap:wrap}
    .filter-tab{padding:10px 20px;background:white;border:2px solid #e0e0e0;border-radius:10px;cursor:pointer;font-weight:600;text-decoration:none;color:#333;transition:all .3s;display:flex;align-items:center;gap:6px}
    .filter-tab:hover{border-color:#27AE60}
    .filter-tab.active{background:#27AE60;color:white;border-color:#27AE60}
    .count-badge{background:rgba(255,255,255,.3);padding:2px 8px;border-radius:12px;font-size:.78rem}
    .filter-tab:not(.active) .count-badge{background:#f0f0f0;color:#555}

    /* appointment cards */
    .appt-card{background:white;padding:22px;border-radius:14px;margin-bottom:18px;border-left:5px solid #4A90E2;box-shadow:0 2px 8px rgba(0,0,0,.06);transition:all .3s}
    .appt-card:hover{transform:translateX(4px);box-shadow:0 5px 18px rgba(0,0,0,.1)}
    .appt-card.status-pending    {border-left-color:#f39c12}
    .appt-card.status-accepted   {border-left-color:#27AE60}
    .appt-card.status-rejected   {border-left-color:#e74c3c}
    .appt-card.status-rescheduled{border-left-color:#8e44ad}

    .appt-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px}
    .appt-patient{font-size:1.15rem;font-weight:700;color:#2C3E50}
    .status-badge{padding:5px 14px;border-radius:20px;font-size:.82rem;font-weight:700}
    .badge-pending    {background:#fff3cd;color:#856404}
    .badge-accepted   {background:#d4edda;color:#155724}
    .badge-rejected   {background:#f8d7da;color:#721c24}
    .badge-rescheduled{background:#e8daef;color:#6c3483}

    .appt-meta{color:#666;font-size:.9rem;margin-bottom:14px;display:flex;flex-wrap:wrap;gap:12px}

    /* action forms */
    .action-row{display:flex;gap:10px;margin-top:10px;flex-wrap:wrap;align-items:center}
    .btn-sm{padding:8px 18px;border-radius:8px;font-size:.85rem;font-weight:600;cursor:pointer;text-decoration:none;border:none;transition:all .3s}
    .btn-accept  {background:#27AE60;color:white}
    .btn-accept:hover{background:#229954}
    .btn-reject  {background:#e74c3c;color:white}
    .btn-reject:hover{background:#c0392b}
    .btn-reschedule{background:#8e44ad;color:white}
    .btn-reschedule:hover{background:#7d3c98}

    /* inline forms */
    .inline-form{display:none;margin-top:14px;padding:18px;background:#f8f9fa;border-radius:10px;border:2px dashed #ccc}
    .inline-form.active{display:block;animation:fadeIn .25s ease}
    @keyframes fadeIn{from{opacity:0}to{opacity:1}}
    .inline-form h4{margin-bottom:12px;color:#2C3E50}
    .form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;margin-bottom:12px}
    .form-group label{display:block;margin-bottom:6px;color:#333;font-weight:600;font-size:.9rem}
    .form-group input,.form-group textarea{width:100%;padding:10px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:.95rem;font-family:inherit}
    .form-group input:focus,.form-group textarea:focus{outline:none;border-color:#27AE60}
    .form-group textarea{min-height:70px;resize:vertical}

    .alert{padding:15px 20px;border-radius:10px;margin-bottom:22px;text-align:center}
    .alert-success{background:#d4edda;color:#155724;border:2px solid #c3e6cb}
    .alert-error  {background:#f8d7da;color:#721c24;border:2px solid #f5c6cb}

    .empty-state{text-align:center;padding:60px 20px;color:#7f8c8d;background:white;border-radius:15px;box-shadow:0 2px 10px rgba(0,0,0,.05)}
    .empty-state .icon{font-size:4.5rem;opacity:.2;margin-bottom:18px}

    .stat-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:18px;margin-bottom:28px}
    .stat-card{background:white;padding:20px;border-radius:12px;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,.05)}
    .stat-card .num{font-size:2rem;font-weight:700;color:#2C3E50}
    .stat-card .lbl{color:#7f8c8d;font-size:.88rem;margin-top:4px}

    .patient-info-box{background:#e8f5e9;border-radius:8px;padding:10px 14px;font-size:.88rem;color:#2e7d32;margin-bottom:10px}
  </style>
</head>
<body>
<div class="dashboard-container">

  <?php $doctor_active_page = 'appointments'; include __DIR__ . '/includes/sidebar.php'; ?>

  <!-- Main -->
  <main class="main-content">
    <div class="top-bar">
      <h1>🗓️ Appointment Requests</h1>
      <a href="../logout.php" class="logout-btn">Logout</a>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <!-- Stats -->
    <div class="stat-row">
      <div class="stat-card">
        <div class="num" style="color:#f39c12"><?php echo $counts['pending']; ?></div>
        <div class="lbl">⏳ Pending</div>
      </div>
      <div class="stat-card">
        <div class="num" style="color:#27AE60"><?php echo $counts['accepted']; ?></div>
        <div class="lbl">✅ Accepted</div>
      </div>
      <div class="stat-card">
        <div class="num" style="color:#8e44ad"><?php echo $counts['rescheduled']; ?></div>
        <div class="lbl">🔄 Rescheduled</div>
      </div>
      <div class="stat-card">
        <div class="num" style="color:#e74c3c"><?php echo $counts['rejected']; ?></div>
        <div class="lbl">❌ Rejected</div>
      </div>
    </div>

    <!-- Filter tabs -->
    <div class="filter-tabs">
      <?php
        $tab_labels = [
          'pending'     => '⏳ Pending',
          'accepted'    => '✅ Accepted',
          'rescheduled' => '🔄 Rescheduled',
          'rejected'    => '❌ Rejected',
          'all'         => '📋 All',
        ];
        foreach ($tab_labels as $key => $label):
      ?>
        <a href="?filter=<?php echo $key; ?>"
           class="filter-tab <?php echo $filter == $key ? 'active' : ''; ?>">
          <?php echo $label; ?>
          <span class="count-badge"><?php echo $counts[$key]; ?></span>
        </a>
      <?php endforeach; ?>
    </div>

    <!-- Appointment list -->
    <?php if (count($appointments) > 0): ?>
      <?php foreach ($appointments as $idx => $a): ?>
        <div class="appt-card status-<?php echo $a['status']; ?>">

          <div class="appt-header">
            <div class="appt-patient">
              👤 <?php echo htmlspecialchars($a['pat_fname'] . ' ' . $a['pat_lname']); ?>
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

          <div class="patient-info-box">
            📧 <?php echo htmlspecialchars($a['pat_email']); ?>
          </div>

          <div class="appt-meta">
            <span>🏥 <?php echo htmlspecialchars($a['facility_name']); ?></span>
            <span>📅 <?php echo $a['requested_date']; ?> at <?php echo substr($a['requested_time'],0,5); ?></span>
            <span>💬 <?php echo htmlspecialchars($a['reason']); ?></span>
            <span style="color:#aaa;font-size:.82rem">Requested: <?php echo date('d M Y', strtotime($a['created_at'])); ?></span>
          </div>

          <!-- Doctor's previous note -->
          <?php if (!empty($a['doctor_note'])): ?>
            <div style="padding:10px;background:#f0f0f0;border-radius:8px;font-size:.9rem;color:#555;margin-bottom:10px">
              💬 Your note: <?php echo htmlspecialchars($a['doctor_note']); ?>
            </div>
          <?php endif; ?>

          <!-- Rescheduled info -->
          <?php if ($a['status'] == 'rescheduled'): ?>
            <div style="padding:12px;background:#f9f5ff;border-radius:8px;border:2px dashed #8e44ad;margin-bottom:10px;color:#6c3483">
              🔄 Proposed new time: <strong><?php echo $a['alt_date']; ?> at <?php echo substr($a['alt_time'],0,5); ?></strong>
              <br><small>Waiting for patient to accept.</small>
            </div>
          <?php endif; ?>

          <!-- Actions for pending only -->
          <?php if ($a['status'] == 'pending'): ?>
            <div class="action-row">
              <!-- Quick Accept -->
              <a href="?accept=<?php echo $a['appointment_id']; ?>&filter=<?php echo $filter; ?>"
                 class="btn-sm btn-accept"
                 onclick="return confirm('Accept this appointment?')">✅ Accept</a>

              <!-- Reject toggle -->
              <button class="btn-sm btn-reject"
                      onclick="toggleForm('reject-<?php echo $idx; ?>')">❌ Reject</button>

              <!-- Reschedule toggle -->
              <button class="btn-sm btn-reschedule"
                      onclick="toggleForm('reschedule-<?php echo $idx; ?>')">🔄 Propose New Time</button>
            </div>

            <!-- Reject form -->
            <div class="inline-form" id="reject-<?php echo $idx; ?>">
              <h4>❌ Reject Appointment</h4>
              <form method="POST">
                <input type="hidden" name="appointment_id" value="<?php echo $a['appointment_id']; ?>">
                <div class="form-group">
                  <label>Reason / Note for Patient</label>
                  <textarea name="doctor_note" placeholder="Explain why you cannot make this time..."></textarea>
                </div>
                <button type="submit" name="reject" class="btn-sm btn-reject">Confirm Rejection</button>
                <button type="button" class="btn-sm" style="background:#95a5a6;color:white"
                        onclick="toggleForm('reject-<?php echo $idx; ?>')">Cancel</button>
              </form>
            </div>

            <!-- Reschedule form -->
            <div class="inline-form" id="reschedule-<?php echo $idx; ?>">
              <h4>🔄 Propose Alternative Time</h4>
              <form method="POST">
                <input type="hidden" name="appointment_id" value="<?php echo $a['appointment_id']; ?>">
                <div class="form-grid">
                  <div class="form-group">
                    <label>📅 New Date</label>
                    <input type="date" name="alt_date" required min="<?php echo date('Y-m-d'); ?>">
                  </div>
                  <div class="form-group">
                    <label>🕐 New Time</label>
                    <input type="time" name="alt_time" required>
                  </div>
                </div>
                <div class="form-group">
                  <label>💬 Note for Patient (optional)</label>
                  <textarea name="doctor_note" placeholder="Add any explanation..."></textarea>
                </div>
                <button type="submit" name="reschedule" class="btn-sm btn-reschedule">Send Proposal</button>
                <button type="button" class="btn-sm" style="background:#95a5a6;color:white"
                        onclick="toggleForm('reschedule-<?php echo $idx; ?>')">Cancel</button>
              </form>
            </div>
          <?php endif; ?>

        </div>
      <?php endforeach; ?>

    <?php else: ?>
      <div class="empty-state">
        <div class="icon">🗓️</div>
        <p>No <?php echo $filter == 'all' ? '' : $filter; ?> appointment requests.</p>
      </div>
    <?php endif; ?>

  </main>
</div>

<script>
  function toggleForm(id) {
    const el = document.getElementById(id);
    el.classList.toggle('active');
  }
</script>
</body>
</html>