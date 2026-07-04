<?php
session_start();
include '../includes/config.php';
require_once '../includes/doctor-helpers.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header('Location: ../login.php');
    exit;
}

$patient_id = (int) $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'] ?? 'Patient';
$doctor_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (!$doctor_id) {
    header('Location: ../patient/share-records.php');
    exit;
}

if (!patient_has_doctor_access($conn, $patient_id, $doctor_id)) {
    header('Location: ../patient/share-records.php?error=access');
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT user_id, f_name, l_name, specialization, description FROM users WHERE user_id = ? AND role = 'doctor'");
mysqli_stmt_bind_param($stmt, "i", $doctor_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$doctor = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$doctor) {
    die("Doctor not found.");
}

$slots = doctor_availability_rows($conn, $doctor_id);

$slots_by_day = [];
foreach ($slots as $s) {
    $slots_by_day[$s['day_of_week']][] = $s;
}

$initials = strtoupper(substr($doctor['f_name'], 0, 1) . substr($doctor['l_name'], 0, 1));
$doctor_full_name = htmlspecialchars($doctor['f_name'] . ' ' . $doctor['l_name']);
$css_base = rtrim(BASE_URL, '/') . '/assets/css/';
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dr. <?php echo $doctor_full_name; ?> - Medi-Connect</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($css_base); ?>style.css">
    <style>
        .dashboard-container { display: flex; min-height: 100vh; background: #f5f7fa; }
        .sidebar {
            width: 280px; background: #fff; box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed; height: 100vh; overflow-y: auto; z-index: 100;
        }
        .sidebar-header { padding: 25px 20px; color: #fff; }
        .sidebar-header.patient { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .sidebar-header h2 { font-size: 1.2rem; margin-bottom: 5px; font-weight: 700; }
        .sidebar-header p { font-size: 0.85rem; opacity: 0.9; }
        .sidebar-menu { padding: 15px 0; }
        .menu-item {
            padding: 12px 25px; color: #4a5568; text-decoration: none;
            display: flex; align-items: center; gap: 12px;
            border-left: 3px solid transparent; font-size: 0.92rem;
            transition: all 0.2s ease;
        }
        .sidebar-header.patient ~ .sidebar-menu .menu-item:hover,
        .sidebar-header.patient ~ .sidebar-menu .menu-item.active {
            background: #f0f4ff; color: #4A90E2; border-left-color: #4A90E2; font-weight: 500;
        }
        .menu-item .icon { font-size: 1.2rem; min-width: 24px; text-align: center; }
        .main-content { margin-left: 280px; flex: 1; padding: 30px; min-width: 0; }
        .top-bar {
            background: #fff; padding: 20px 30px; border-radius: 15px; margin-bottom: 25px;
            display: flex; justify-content: space-between; align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); gap: 16px; flex-wrap: wrap;
        }
        .top-bar h1 { color: #2C3E50; font-size: 1.6rem; font-weight: 600; }
        .top-bar-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .logout-btn {
            background: #E74C3C; color: #fff; padding: 10px 20px; border-radius: 8px;
            text-decoration: none; font-size: 0.88rem; font-weight: 600;
        }
        .logout-btn:hover { background: #c0392b; }
        .btn-back {
            background: #f1f5f9; color: #475569; padding: 10px 18px; border-radius: 8px;
            text-decoration: none; font-size: 0.88rem; font-weight: 600;
            border: 1.5px solid #e2e8f0;
        }
        .btn-back:hover { background: #e2e8f0; }
        .profile-header.doctor {
            background: linear-gradient(135deg, #50C878 0%, #27AE60 100%);
            padding: 36px 30px; border-radius: 15px; margin-bottom: 25px;
            text-align: center; color: #fff;
            box-shadow: 0 5px 20px rgba(39,174,96,0.25);
        }
        .profile-avatar {
            width: 100px; height: 100px; margin: 0 auto 16px;
            background: rgba(255,255,255,0.25); border: 3px solid rgba(255,255,255,0.5);
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 2.2rem; font-weight: 700;
        }
        .profile-name { font-size: 1.75rem; font-weight: 700; margin-bottom: 8px; }
        .spec-pill {
            display: inline-block; margin-top: 6px; padding: 7px 18px; border-radius: 20px;
            background: rgba(255,255,255,0.2); font-size: 0.9rem; font-weight: 600;
        }
        .card {
            background: #fff; padding: 25px 28px; border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 22px;
            border: 1px solid #f0f0f0;
        }
        .card-header {
            display: flex; align-items: center; margin-bottom: 18px;
            padding-bottom: 14px; border-bottom: 2px solid #f0f0f0;
        }
        .card-header h3 { color: #2C3E50; font-size: 1.1rem; font-weight: 600; }
        .about-text { color: #4a5568; line-height: 1.85; font-size: 0.95rem; }
        .availability-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 14px;
        }
        .day-card {
            background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 12px; padding: 16px;
        }
        .day-name { font-size: 0.88rem; font-weight: 700; color: #2C3E50; margin-bottom: 10px; }
        .time-slot {
            background: #fff; border-radius: 8px; padding: 8px 12px; margin-bottom: 6px;
            font-size: 0.85rem; color: #374151; font-weight: 600; border: 1px solid #e9ecef;
        }
        .time-slot:last-child { margin-bottom: 0; }
        .book-banner {
            background: linear-gradient(135deg, #4A90E2 0%, #50C878 100%);
            border-radius: 15px; padding: 32px 28px; text-align: center; color: #fff;
            box-shadow: 0 4px 18px rgba(74,144,226,0.3);
        }
        .book-banner h3 { font-size: 1.2rem; margin-bottom: 8px; font-weight: 600; }
        .book-banner p { font-size: 0.9rem; opacity: 0.92; margin-bottom: 20px; }
        .btn-book {
            display: inline-flex; align-items: center; gap: 8px;
            background: #fff; color: #2C3E50; padding: 13px 28px; border-radius: 10px;
            text-decoration: none; font-weight: 700; font-size: 0.95rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.12); transition: transform 0.2s;
        }
        .btn-book:hover { transform: translateY(-2px); }
        .empty-state { text-align: center; padding: 40px 20px; color: #9CA3AF; }
        .empty-state .icon { font-size: 3rem; opacity: 0.3; margin-bottom: 12px; }
        @media (max-width: 900px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 16px; }
            .availability-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 640px) {
            .availability-grid { grid-template-columns: 1fr; }
            .top-bar h1 { font-size: 1.25rem; }
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php
    $patient_active_page = 'share-records';
    $patient_base = '../patient/';
    include __DIR__ . '/../patient/includes/sidebar.php';
    ?>

    <main class="main-content">
        <div class="top-bar">
            <h1>👨‍⚕️ Dr. <?php echo $doctor_full_name; ?></h1>
            <div class="top-bar-actions">
                <a href="../patient/share-records.php" class="btn-back">← Back</a>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>

        <div class="profile-header doctor">
            <div class="profile-avatar"><?php echo htmlspecialchars($initials); ?></div>
            <div class="profile-name">Dr. <?php echo $doctor_full_name; ?></div>
            <?php if (!empty($doctor['specialization'])): ?>
                <div class="spec-pill">🩺 <?php echo htmlspecialchars($doctor['specialization']); ?></div>
            <?php else: ?>
                <div class="spec-pill">👨‍⚕️ General Practitioner</div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header"><h3>📖 About</h3></div>
            <?php if (!empty($doctor['description'])): ?>
                <p class="about-text"><?php echo nl2br(htmlspecialchars($doctor['description'])); ?></p>
            <?php else: ?>
                <div class="empty-state"><p>No description available yet.</p></div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header"><h3>🕐 Available Hours</h3></div>
            <?php if (count($slots_by_day) > 0): ?>
                <div class="availability-grid">
                    <?php foreach ($slots_by_day as $day => $day_slots): ?>
                    <div class="day-card">
                        <div class="day-name">📅 <?php echo htmlspecialchars($day); ?></div>
                        <?php foreach ($day_slots as $s): ?>
                        <div class="time-slot">
                            <?php echo date('h:i A', strtotime($s['start_time'])); ?>
                            –
                            <?php echo date('h:i A', strtotime($s['end_time'])); ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">🗓️</div>
                    <p>No availability hours set yet.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="book-banner">
            <h3>📅 Book an Appointment</h3>
            <p>Send a request to Dr. <?php echo htmlspecialchars($doctor['f_name']); ?> and get a confirmation</p>
            <a href="../patient/book-appointment.php?doctor_id=<?php echo (int) $doctor['user_id']; ?>" class="btn-book">
                🗓️ Request Appointment
            </a>
        </div>
    </main>
</div>
</body>
</html>
