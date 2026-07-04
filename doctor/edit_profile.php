<?php
session_start();
include '../includes/config.php';
require_once '../includes/specialties.php';
require_once '../includes/doctor-helpers.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("Location: ../login.php");
    exit;
}

$doctor_id = $_SESSION['user_id'];
$doctor_name = $_SESSION['user_name'];
$success = '';
$error = '';

// جلب البيانات الحالية
$stmt = mysqli_prepare($conn, "SELECT f_name, l_name, specialization, description FROM users WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $doctor_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$doctor = mysqli_fetch_assoc($result);

// حفظ المعلومات
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    $spec = mysqli_real_escape_string($conn, $_POST['specialization']);
    $desc = mysqli_real_escape_string($conn, $_POST['description']);
    mysqli_query($conn, "UPDATE users SET specialization='$spec', description='$desc' WHERE user_id=$doctor_id");
    $success = "Profile updated successfully!";
    $doctor['specialization'] = $spec;
    $doctor['description'] = $desc;
}

// إضافة وقت متاح
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_slot'])) {
    $day   = mysqli_real_escape_string($conn, $_POST['day']);
    $start = mysqli_real_escape_string($conn, $_POST['start_time']);
    $end   = mysqli_real_escape_string($conn, $_POST['end_time']);
    mysqli_query($conn, "INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time) VALUES ($doctor_id, '$day', '$start', '$end')");
    header("Location: edit_profile.php?saved=1");
    exit;
}

// حذف وقت
if (isset($_GET['delete_slot'])) {
    $slot_id = (int) $_GET['delete_slot'];
    $id_column = doctor_availability_id_column($conn);
    mysqli_query($conn, "DELETE FROM doctor_availability WHERE {$id_column} = $slot_id AND doctor_id = $doctor_id");
    header("Location: edit_profile.php");
    exit;
}

if (isset($_GET['saved'])) {
    $success = "Time slot added successfully!";
}

$slots = doctor_availability_rows($conn, (int) $doctor_id);
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Medi-Connect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: #f5f7fa;
            color: #2C3E50;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* ── Sidebar ── */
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
            background: linear-gradient(135deg, #50C878 0%, #27AE60 100%);
            color: white;
        }

        .sidebar-header h2 { font-size: 1.3rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.9rem; opacity: 0.9; }

        .sidebar-menu { padding: 20px 0; }

        .menu-item {
            padding: 15px 25px;
            color: #333;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            font-size: 0.95rem;
        }

        .menu-item:hover,
        .menu-item.active {
            background: #e8f5e9;
            color: #27AE60;
            border-left-color: #27AE60;
        }

        .menu-item .icon { font-size: 1.3rem; }

        /* ── Main ── */
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 30px;
        }

        .top-bar {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .top-bar h1 {
            color: #2C3E50;
            font-size: 1.8rem;
        }

        .logout-btn {
            background: #E74C3C;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: #c0392b;
        }

        /* Alert */
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 24px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success { background: #d4f4e2; color: #1a6b3a; border-left: 4px solid #27ae60; }
        .alert-error   { background: #fde8e8; color: #7b1c1c; border-left: 4px solid #e74c3c; }

        /* Cards */
        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.06);
            padding: 30px;
            margin-bottom: 28px;
        }

        .card-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #1a2a4a;
            margin-bottom: 22px;
            padding-bottom: 14px;
            border-bottom: 2px solid #f0f4f8;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Form */
        .form-group { margin-bottom: 20px; }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 7px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 11px 14px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.93rem;
            color: #2C3E50;
            transition: border-color 0.2s, box-shadow 0.2s;
            background: #fafbfc;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #4A90E2;
            box-shadow: 0 0 0 3px rgba(74,144,226,0.12);
            background: #fff;
        }

        .form-group textarea { min-height: 110px; resize: vertical; }

        /* Grid 3 cols */
        .form-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 16px;
            align-items: end;
        }

        /* Buttons */
        .btn-primary {
            background: linear-gradient(135deg, #4A90E2, #2171c7);
            color: #fff;
            border: none;
            padding: 11px 28px;
            border-radius: 10px;
            font-size: 0.93rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(74,144,226,0.38);
        }

        .btn-success {
            background: linear-gradient(135deg, #27ae60, #1e8449);
            color: #fff;
            border: none;
            padding: 11px 24px;
            border-radius: 10px;
            font-size: 0.93rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(39,174,96,0.35);
        }

        .btn-danger {
            background: #fee2e2;
            color: #dc2626;
            border: none;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-danger:hover { background: #fca5a5; }

        /* Slots table */
        .slots-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .slots-table th {
            background: #f0f4f8;
            padding: 11px 16px;
            text-align: left;
            font-size: 0.82rem;
            font-weight: 700;
            color: #4a5568;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .slots-table th:first-child { border-radius: 8px 0 0 8px; }
        .slots-table th:last-child  { border-radius: 0 8px 8px 0; }

        .slots-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #f0f4f8;
            font-size: 0.9rem;
            color: #2C3E50;
        }

        .slots-table tr:last-child td { border-bottom: none; }
        .slots-table tr:hover td { background: #fafbff; }

        .day-badge {
            background: #e8f0fe;
            color: #3b5bdb;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.82rem;
            font-weight: 600;
        }

        .time-val {
            font-weight: 600;
            color: #1a2a4a;
        }

        .empty-slots {
            text-align: center;
            padding: 40px 20px;
            color: #9ca3af;
        }

        .empty-slots .icon { font-size: 3rem; margin-bottom: 10px; opacity: 0.4; }
        .empty-slots p { font-size: 0.9rem; }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 20px 0;
            color: #9ca3af;
            font-size: 0.82rem;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }

        @media (max-width: 900px) {
            .sidebar { width: 0; display: none; }
            .main-content { margin-left: 0; padding: 20px; }
            .form-row-3 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="dashboard-container">

    <?php $doctor_active_page = 'edit_profile'; include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">

        <div class="top-bar">
            <h1>✏️ Edit Profile</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Professional Information -->
        <div class="card">
            <div class="card-title">📋 Professional Information</div>
            <form method="POST">
                <div class="form-group">
                    <label>Medical Specialty</label>
                    <select name="specialization" required>
                        <?php echo render_specialty_options($doctor['specialization'] ?? ''); ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>📖 About Me (Description)</label>
                    <textarea name="description"
                        placeholder="Write a brief description about yourself, your experience, education, and areas of expertise..."><?php echo htmlspecialchars($doctor['description'] ?? ''); ?></textarea>
                </div>
                <button type="submit" name="save_profile" class="btn-primary">
                    💾 Save Profile
                </button>
            </form>
        </div>

        <!-- Available Hours -->
        <div class="card">
            <div class="card-title">🕐 My Available Hours</div>

            <!-- Add slot form -->
            <form method="POST">
                <div class="form-row-3">
                    <div class="form-group">
                        <label>📅 Day</label>
                        <select name="day">
                            <?php foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d): ?>
                                <option value="<?php echo $d; ?>"><?php echo $d; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>⏰ From</label>
                        <input type="time" name="start_time" required>
                    </div>
                    <div class="form-group">
                        <label>⏰ To</label>
                        <input type="time" name="end_time" required>
                    </div>
                </div>
                <button type="submit" name="add_slot" class="btn-success">
                    ➕ Add Time Slot
                </button>
            </form>

            <div class="divider">Current Schedule</div>

            <!-- Slots table -->
            <?php if (count($slots) > 0): ?>
            <table class="slots-table">
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($slots as $slot): ?>
                    <tr>
                        <td><span class="day-badge"><?php echo $slot['day_of_week']; ?></span></td>
                        <td><span class="time-val"><?php echo date('h:i A', strtotime($slot['start_time'])); ?></span></td>
                        <td><span class="time-val"><?php echo date('h:i A', strtotime($slot['end_time'])); ?></span></td>
                        <td>
                            <a href="?delete_slot=<?php echo (int) ($slot['availability_id'] ?? 0); ?>"
                               onclick="return confirm('Delete this time slot?')">
                                <button class="btn-danger">🗑️ Delete</button>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-slots">
                <div class="icon">🗓️</div>
                <p>No availability slots added yet.<br>Add your first time slot above.</p>
            </div>
            <?php endif; ?>
        </div>

    </main>
</div>
</body>
</html>