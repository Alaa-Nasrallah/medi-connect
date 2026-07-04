<?php
session_start();
include '../includes/config.php';
require_once '../includes/doctor-helpers.php';
require_once '../includes/ml-cardio-service.php';

// ✅ SECURITY: Check authentication
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

// ✅ SECURITY: Sanitize inputs
$patient_id   = intval($_SESSION['user_id']);
$patient_name = htmlspecialchars($_SESSION['user_name']);

$cardio_ready = MLCardioService::isReady();
$cardio_ctx = MLCardioService::gatherPatientContext($conn, $patient_id);
$gluc_mg = $cardio_ctx['readings']['glucose_mg'];
$gluc_auto_label = $gluc_mg !== null
    ? ((int) $gluc_mg . ' mg/dL — ' . ['', 'Normal', 'Above Normal', 'Well Above Normal'][MLCardioService::mapGlucLevel((float) $gluc_mg)])
    : null;

// Initialize stats
$stats = [
    'total_records' => 0,
    'active_medications' => 0,
    'total_readings' => 0,
    'total_visits' => 0,
    'upcoming_appointments' => 0,
    'pending_appointments' => 0,
    'shared_with' => 0,
];

$record_counts = count_complete_medical_records($conn, $patient_id);
$stats['total_records'] = $record_counts['total'];
$records_by_type = ['LAB' => $record_counts['LAB'], 'Image' => $record_counts['Image']];

// ✅ SECURE: Total readings
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM health_readings WHERE patient_id = ?");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_readings'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Active medications
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM medications WHERE patient_id = ? AND (end_date IS NULL OR end_date >= CURDATE())");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['active_medications'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Total visits (same criteria as Medical Visits page)
$stats['total_visits'] = count_patient_medical_visits($conn, $patient_id);

// ✅ SECURE: Upcoming appointments
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE patient_id = ? AND requested_date >= CURDATE() AND status IN ('pending', 'accepted')");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['upcoming_appointments'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Pending appointments
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE patient_id = ? AND status = 'pending'");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['pending_appointments'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Shared with (facilities/doctors with access)
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM access_permissions WHERE patient_id = ?");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['shared_with'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Appointment status distribution
$apt_dist = ['pending' => 0, 'accepted' => 0, 'rejected' => 0, 'rescheduled' => 0];
$stmt = mysqli_prepare($conn, "SELECT status, COUNT(*) as cnt FROM appointments WHERE patient_id = ? GROUP BY status");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        if(isset($apt_dist[$row['status']])) {
            $apt_dist[$row['status']] = intval($row['cnt']);
        }
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Visits by month (last 6)
$visits_labels = [];
$visits_data = [];
for($i = 5; $i >= 0; $i--) {
    $ms = date('Y-m-01', strtotime("-$i months"));
    $me = date('Y-m-t', strtotime("-$i months"));
    $visits_labels[] = date('M Y', strtotime($ms));
    
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as t FROM doctor_visits WHERE patient_id = ? AND visit_date BETWEEN ? AND ?");
    if($stmt) {
        mysqli_stmt_bind_param($stmt, "iss", $patient_id, $ms, $me);
        mysqli_stmt_execute($stmt);
        if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
            $visits_data[] = intval($row['t']);
        }
        mysqli_stmt_close($stmt);
    }
}

// ✅ SECURE: Blood pressure readings
$bp_readings = [];
$stmt = mysqli_prepare($conn, "SELECT value1, value2, reading_id FROM health_readings WHERE patient_id = ? AND reading_type = 'blood_pressure' ORDER BY reading_id ASC LIMIT 30");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $bp_readings[] = $row;
    }
    mysqli_stmt_close($stmt);
    $bp_readings = array_reverse($bp_readings);
}

// ✅ SECURE: Heart rate readings
$hr_readings = [];
$stmt = mysqli_prepare($conn, "SELECT value1, reading_id FROM health_readings WHERE patient_id = ? AND reading_type = 'heart_rate' ORDER BY reading_id ASC LIMIT 30");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $hr_readings[] = $row;
    }
    mysqli_stmt_close($stmt);
    $hr_readings = array_reverse($hr_readings);
}

// ✅ SECURE: Glucose readings
$glucose_readings = [];
$stmt = mysqli_prepare($conn, "SELECT value1, reading_id FROM health_readings WHERE patient_id = ? AND reading_type = 'glucose' ORDER BY reading_id ASC LIMIT 30");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $glucose_readings[] = $row;
    }
    mysqli_stmt_close($stmt);
    $glucose_readings = array_reverse($glucose_readings);
}

// ✅ SECURE: Recent visits
$recent_visits = [];
$stmt = mysqli_prepare($conn, "SELECT dv.*, u.f_name, u.l_name, f.facility_name FROM doctor_visits dv JOIN users u ON dv.doctor_id = u.user_id JOIN facilities f ON dv.facility_id = f.facility_id WHERE dv.patient_id = ? ORDER BY dv.visit_date DESC LIMIT 3");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $recent_visits[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Active medications
$active_meds = [];
$stmt = mysqli_prepare($conn, "SELECT * FROM medications WHERE patient_id = ? AND (end_date IS NULL OR end_date >= CURDATE()) ORDER BY start_date DESC LIMIT 5");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $active_meds[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Access list (who has access to records)
$access_list = [];
$stmt = mysqli_prepare($conn, "SELECT ap.permission_type, COALESCE(u.f_name, f.facility_name) as name, COALESCE(u.role, 'facility') as type FROM access_permissions ap LEFT JOIN users u ON ap.viewer_user_id = u.user_id LEFT JOIN facilities f ON ap.viewer_facility_id = f.facility_id WHERE ap.patient_id = ? LIMIT 6");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $access_list[] = $row;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Patient</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f5f7fa; }
        .dashboard-container { display: flex; min-height: 100vh; background: #f5f7fa; }
        .sidebar { width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); position: fixed; height: 100vh; overflow-y: auto; z-index: 100; }
        .sidebar-header { padding: 25px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .sidebar-header h2 { font-size: 1.3rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.9rem; opacity: 0.9; }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { padding: 15px 25px; color: #333; text-decoration: none; display: flex; align-items: center; gap: 12px; transition: all 0.3s ease; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: #f0f4ff; color: #4A90E2; border-left-color: #4A90E2; }
        .menu-item .icon { font-size: 1.3rem; }
        .main-content { margin-left: 280px; flex: 1; padding: 30px; }
        .top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
        .logout-btn { background: #E74C3C; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; transition: all 0.3s ease; }
        .logout-btn:hover { background: #c0392b; transform: translateY(-2px); }
        .section-title { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #9CA3AF; margin-bottom: 12px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .stats-grid-2 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 25px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: all 0.3s ease; border-left: 4px solid transparent; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .stat-card .icon { font-size: 2.5rem; margin-bottom: 10px; }
        .stat-card h3 { font-size: 2rem; color: #2C3E50; margin-bottom: 5px; }
        .stat-card p { color: #7f8c8d; font-size: 0.95rem; }
        .stat-card.c1 { border-left-color: #4A90E2; }
        .stat-card.c2 { border-left-color: #E74C3C; }
        .stat-card.c3 { border-left-color: #9B59B6; }
        .stat-card.c4 { border-left-color: #27AE60; }
        .stat-card.c5 { border-left-color: #F39C12; }
        .stat-card.c6 { border-left-color: #16A085; }
        .stat-card.c7 { border-left-color: #E74C3C; }
        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .card-header h3 { color: #2C3E50; font-size: 1.3rem; }
        .view-all { color: #4A90E2; text-decoration: none; font-size: 0.9rem; font-weight: 600; }
        .view-all:hover { text-decoration: underline; }
        .charts-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; }
        .charts-row-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 25px; }
        .chart-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .chart-card h3 { color: #2C3E50; font-size: 1.05rem; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 2px solid #f0f0f0; }
        .chart-wrap { position: relative; height: 240px; }
        .chart-wrap-sm { position: relative; height: 190px; }
        .visit-item, .med-item { padding: 15px; border-radius: 10px; background: #f8f9fa; margin-bottom: 12px; transition: all 0.3s ease; }
        .visit-item:hover, .med-item:hover { background: #e9ecef; }
        .visit-item strong, .med-item strong { color: #4A90E2; }
        .chart-tabs { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .chart-tab { padding: 12px 25px; background: white; border: 2px solid #e0e0e0; border-radius: 10px; cursor: pointer; transition: all 0.3s ease; font-weight: 600; display: flex; align-items: center; gap: 8px; font-size: 0.95rem; }
        .chart-tab:hover { border-color: #4A90E2; transform: translateY(-2px); }
        .chart-tab.active { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-color: #667eea; }
        .chart-container { display: none; }
        .chart-container.active { display: block; }
        .chart-wrapper { position: relative; height: 300px; margin-bottom: 15px; }
        .chart-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px; margin-top: 15px; padding-top: 15px; border-top: 2px solid #f0f0f0; }
        .chart-stat { text-align: center; padding: 10px; background: #f8f9fa; border-radius: 8px; }
        .chart-stat .label { font-size: 0.8rem; color: #7f8c8d; margin-bottom: 3px; }
        .chart-stat .value { font-size: 1.3rem; font-weight: 700; color: #2C3E50; }
        .empty-state { text-align: center; padding: 40px 20px; color: #7f8c8d; }
        .empty-state .icon { font-size: 4rem; opacity: 0.3; margin-bottom: 15px; }
        @media(max-width: 1100px) {
            .stats-grid-2 { grid-template-columns: repeat(2, 1fr); }
            .charts-row-2, .charts-row-3 { grid-template-columns: 1fr; }
        }
        @media(max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 16px; }
            .stats-grid-2 { grid-template-columns: repeat(2, 1fr); }
        }

        /* ── BMI Calculator ── */
        .bmi-card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .bmi-card .card-header { border-bottom: 2px solid #f0f0f0; margin-bottom: 20px; padding-bottom: 15px; }
        .bmi-unit-toggle { display: flex; background: #f5f7fa; border: 1px solid #e0e0e0; border-radius: 10px; padding: 4px; gap: 4px; margin-bottom: 20px; }
        .bmi-unit-toggle button { flex: 1; padding: 10px 12px; border: none; border-radius: 8px; cursor: pointer; font-size: 0.9rem; font-weight: 500; background: transparent; color: #666; transition: all 0.2s; }
        .bmi-unit-toggle button.active { background: white; color: #2C3E50; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .bmi-inputs { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .bmi-input-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; font-size: 0.88rem; }
        .bmi-input-group input, .bmi-input-group select { width: 100%; padding: 11px 13px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 0.95rem; transition: all 0.3s ease; box-sizing: border-box; background: white; }
        .bmi-input-group input:focus, .bmi-input-group select:focus { outline: none; border-color: #4A90E2; }
        .bmi-calculate-btn { width: 100%; padding: 14px; background: linear-gradient(135deg, #4A90E2 0%, #50C878 100%); color: white; border: none; border-radius: 12px; font-size: 1.05rem; font-weight: 700; cursor: pointer; transition: all 0.3s ease; margin-bottom: 20px; }
        .bmi-calculate-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(74,144,226,0.4); }
        .bmi-result { display: none; padding: 20px; border-radius: 15px; animation: fadeIn 0.5s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .bmi-result.show { display: block; }
        .bmi-number { font-size: 3.5rem; font-weight: 800; margin-bottom: 5px; }
        .bmi-category { font-size: 1.3rem; font-weight: 700; margin-bottom: 15px; }
        .bmi-bar-container { background: #e0e0e0; border-radius: 50px; height: 12px; margin: 15px 0; position: relative; overflow: hidden; }
        .bmi-bar-fill { height: 100%; border-radius: 50px; background: linear-gradient(90deg, #2196F3, #4CAF50, #FF9800, #F44336); }
        .bmi-indicator { position: absolute; top: -4px; width: 20px; height: 20px; background: #2C3E50; border-radius: 50%; transform: translateX(-50%); transition: left 1s ease; border: 3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3); }
        .bmi-scale-labels { display: flex; justify-content: space-between; font-size: 0.72rem; color: #666; margin-top: 5px; }
        .bmi-details { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 15px; }
        .bmi-detail-item { background: white; padding: 12px; border-radius: 10px; text-align: center; }
        .bmi-detail-item .label { font-size: 0.78rem; color: #7f8c8d; margin-bottom: 4px; }
        .bmi-detail-item .value { font-size: 1.05rem; font-weight: 700; color: #2C3E50; }

        /* ── Specialist Card ── */
        .specialist-card { display: none; border-radius: 15px; overflow: hidden; border: 1px solid #e0e0e0; margin-top: 20px; }
        .specialist-card.show { display: block; animation: fadeIn 0.5s ease; }
        .spec-header { background: linear-gradient(135deg, #f97316 0%, #ef4444 100%); padding: 20px; display: flex; align-items: center; gap: 15px; }
        .spec-avatar { width: 56px; height: 56px; border-radius: 50%; background: rgba(255,255,255,0.25); border: 2px solid rgba(255,255,255,0.6); display: flex; align-items: center; justify-content: center; font-size: 1.2rem; font-weight: 700; color: white; flex-shrink: 0; }
        .spec-name { color: white; font-size: 1.1rem; font-weight: 700; margin-bottom: 3px; }
        .spec-credentials { color: rgba(255,255,255,0.85); font-size: 0.82rem; }
        .spec-body { padding: 20px; background: #fff8f5; }
        .spec-tags { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 15px; }
        .spec-tag { font-size: 0.78rem; padding: 5px 12px; border-radius: 50px; background: white; color: #c2410c; border: 1px solid #fed7aa; font-weight: 600; }
        .spec-note { font-size: 0.9rem; color: #555; line-height: 1.6; margin-bottom: 15px; padding: 12px 15px; background: white; border-radius: 10px; border-left: 4px solid #f97316; }
        .wa-btn { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 14px; background: #25D366; border: none; border-radius: 12px; color: white; font-size: 0.95rem; font-weight: 700; cursor: pointer; text-decoration: none; box-sizing: border-box; transition: all 0.3s ease; }
        .wa-btn:hover { background: #1da851; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(37,211,102,0.4); }
        .wa-icon { width: 20px; height: 20px; flex-shrink: 0; }

        /* ── Access List Grid ── */
        .access-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 12px;
        }
        .access-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            background: #f8f9fa;
            border-radius: 12px;
            transition: all 0.3s ease;
            border: 1px solid #e9ecef;
        }
        .access-item:hover {
            background: #e9ecef;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .access-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }
        .access-icon.ai-doctor {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .access-icon.ai-facility {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        .access-name {
            font-weight: 600;
            color: #2C3E50;
            font-size: 0.92rem;
            margin-bottom: 3px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 150px;
        }
        .access-perm {
            font-size: 0.78rem;
            color: #7f8c8d;
            font-weight: 500;
        }

        /* ── Cardio Risk ── */
        .cardio-card { margin-bottom: 20px; border-left: 4px solid #E74C3C; }
        .cardio-card .cardio-row {
            display: flex; align-items: center; gap: 20px; flex-wrap: wrap;
        }
        .cardio-card .cardio-icon-wrap {
            width: 64px; height: 64px; border-radius: 16px; flex-shrink: 0;
            background: linear-gradient(135deg, #fce4ec 0%, #f8bbd0 100%);
            display: flex; align-items: center; justify-content: center; font-size: 2rem;
        }
        .cardio-card .cardio-text { flex: 1; min-width: 200px; }
        .cardio-card .cardio-text p {
            color: #7f8c8d; font-size: 0.9rem; line-height: 1.55; margin: 6px 0 0;
        }
        .cardio-check-btn {
            padding: 12px 26px; border: none; border-radius: 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; font-size: 0.95rem; font-weight: 700; cursor: pointer;
            transition: all 0.3s ease; white-space: nowrap;
        }
        .cardio-check-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 18px rgba(102,126,234,0.35); }
        .cardio-check-btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
        .cardio-auto-note {
            display: flex; align-items: center; gap: 10px; padding: 12px 14px;
            background: #f0f4ff; border-radius: 10px; font-size: 0.88rem; color: #4A90E2;
            margin-top: 4px;
        }
        .cardio-auto-note.muted { background: #f8f9fa; color: #7f8c8d; }

        .cardio-modal-overlay {
            display: none; position: fixed; inset: 0; background: rgba(44,62,80,0.45);
            z-index: 1000; align-items: center; justify-content: center; padding: 20px;
        }
        .cardio-modal-overlay.open { display: flex; }
        .cardio-modal {
            background: white; border-radius: 15px; max-width: 620px; width: 100%;
            max-height: 90vh; overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15); animation: fadeIn 0.35s ease;
        }
        .cardio-modal-header {
            padding: 22px 25px; border-bottom: 2px solid #f0f0f0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; border-radius: 15px 15px 0 0;
            display: flex; justify-content: space-between; align-items: flex-start;
        }
        .cardio-modal-header h3 { font-size: 1.25rem; margin: 0 0 4px; }
        .cardio-modal-header p { margin: 0; font-size: 0.85rem; opacity: 0.9; }
        .cardio-close {
            background: rgba(255,255,255,0.2); border: none; color: white;
            width: 32px; height: 32px; border-radius: 8px; font-size: 1.2rem;
            cursor: pointer; line-height: 1;
        }
        .cardio-modal-body { padding: 25px; }
        .cardio-section-label {
            font-size: 0.75rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.8px; color: #9CA3AF; margin: 18px 0 10px;
        }
        .cardio-section-label:first-child { margin-top: 0; }
        .cardio-form-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px;
        }
        .cardio-field label {
            display: block; margin-bottom: 8px; color: #333; font-weight: 600; font-size: 0.88rem;
        }
        .cardio-field input, .cardio-field select {
            width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0;
            border-radius: 10px; font-size: 0.95rem; transition: all 0.3s ease;
            box-sizing: border-box; background: white;
        }
        .cardio-field input:focus, .cardio-field select:focus {
            outline: none; border-color: #4A90E2; box-shadow: 0 0 0 3px rgba(74,144,226,0.1);
        }
        .cardio-field .from-db { font-size: 0.75rem; color: #27AE60; margin-top: 4px; }
        .cardio-yesno { display: flex; gap: 8px; }
        .cardio-yesno button {
            flex: 1; padding: 10px; border: 2px solid #e0e0e0; border-radius: 10px;
            background: white; cursor: pointer; font-weight: 600; font-size: 0.88rem;
            color: #666; transition: all 0.2s;
        }
        .cardio-yesno button.active-yes {
            border-color: #27AE60; background: #d4edda; color: #155724;
        }
        .cardio-yesno button.active-no {
            border-color: #E74C3C; background: #f8d7da; color: #721c24;
        }
        .cardio-run-btn {
            width: 100%; margin-top: 22px; padding: 14px;
            background: linear-gradient(135deg, #4A90E2 0%, #50C878 100%);
            color: white; border: none; border-radius: 12px;
            font-size: 1.05rem; font-weight: 700; cursor: pointer; transition: all 0.3s ease;
        }
        .cardio-run-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(74,144,226,0.4); }
        .cardio-run-btn:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
        .cardio-result {
            display: none; margin-top: 20px; padding: 22px; border-radius: 12px; text-align: center;
        }
        .cardio-result.show { display: block; animation: fadeIn 0.4s ease; }
        .cardio-result.safe { background: #d4edda; border: 2px solid #c3e6cb; }
        .cardio-result.risk { background: #fff3cd; border: 2px solid #ffc107; }
        .cardio-result .big-icon { font-size: 2.8rem; margin-bottom: 8px; }
        .cardio-result h4 { font-size: 1.15rem; color: #2C3E50; margin-bottom: 6px; }
        .cardio-disclaimer {
            margin-top: 16px; padding: 12px 15px; background: #fffbeb;
            border-radius: 10px; border-left: 4px solid #F39C12;
            font-size: 0.82rem; color: #78350f; line-height: 1.5;
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php $patient_active_page = 'dashboard'; include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="top-bar">
            <h1>Dashboard</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <div class="section-title">Health Summary</div>
        <div class="stats-grid">
            <div class="stat-card c1">
                <div class="icon">📋</div>
                <h3><?php echo $stats['total_records']; ?></h3>
                <p>Medical Records</p>
            </div>
            <div class="stat-card c3">
                <div class="icon">💊</div>
                <h3><?php echo $stats['active_medications']; ?></h3>
                <p>Active Medications</p>
            </div>
            <div class="stat-card c2">
                <div class="icon">❤️</div>
                <h3><?php echo $stats['total_readings']; ?></h3>
                <p>Health Readings</p>
            </div>
            <div class="stat-card c4">
                <div class="icon">🩺</div>
                <h3><?php echo $stats['total_visits']; ?></h3>
                <p>Medical Visits</p>
            </div>
        </div>

        <div class="section-title">Appointments &amp; Sharing</div>
        <div class="stats-grid">
            <div class="stat-card c5">
                <div class="icon">🗓️</div>
                <h3><?php echo $stats['upcoming_appointments']; ?></h3>
                <p>Upcoming Appointments</p>
            </div>
            <div class="stat-card c7">
                <div class="icon">⏳</div>
                <h3><?php echo $stats['pending_appointments']; ?></h3>
                <p>Pending Approval</p>
            </div>
            <div class="stat-card c6">
                <div class="icon">🔗</div>
                <h3><?php echo $stats['shared_with']; ?></h3>
                <p>Shared With</p>
            </div>
        </div>

        <div class="section-title">Analytics</div>
        <div class="charts-row-3">
            <div class="chart-card">
                <h3>Doctor Visits — Last 6 Months</h3>
                <div class="chart-wrap">
                    <canvas id="visitsChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3>Records by Type</h3>
                <div class="chart-wrap-sm">
                    <canvas id="recordsTypeChart"></canvas>
                </div>
                <div style="margin-top:12px;">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:5px;font-size:0.82rem;">
                        <div style="width:10px;height:10px;border-radius:50%;background:#10B981"></div>
                        <span>Lab Tests</span>
                        <span style="margin-left:auto;font-weight:700;"><?php echo $records_by_type['LAB']; ?></span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:5px;font-size:0.82rem;">
                        <div style="width:10px;height:10px;border-radius:50%;background:#F59E0B"></div>
                        <span>Imaging</span>
                        <span style="margin-left:auto;font-weight:700;"><?php echo $records_by_type['Image']; ?></span>
                    </div>
                </div>
            </div>
            <div class="chart-card">
                <h3>Appointment Status</h3>
                <div class="chart-wrap-sm">
                    <canvas id="aptStatusChart"></canvas>
                </div>
                <div style="margin-top:12px;">
                    <?php
                    $apt_colors = ['pending' => '#F59E0B', 'accepted' => '#10B981', 'rejected' => '#EF4444', 'rescheduled' => '#6366F1'];
                    $apt_labels = ['pending' => 'Pending', 'accepted' => 'Accepted', 'rejected' => 'Rejected', 'rescheduled' => 'Rescheduled'];
                    foreach($apt_dist as $s => $c):
                        if($c > 0): ?>
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:5px;font-size:0.82rem;">
                        <div style="width:10px;height:10px;border-radius:50%;background:<?php echo $apt_colors[$s]; ?>"></div>
                        <span><?php echo $apt_labels[$s]; ?></span>
                        <span style="margin-left:auto;font-weight:700;"><?php echo $c; ?></span>
                    </div>
                    <?php endif; endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>📈 Health Readings Charts</h3>
                <a href="health-readings.php" class="view-all">Manage Readings ←</a>
            </div>
            <div class="chart-tabs">
                <button class="chart-tab active" onclick="showChart('bp')"><span>🩺</span><span>Blood Pressure</span></button>
                <button class="chart-tab" onclick="showChart('hr')"><span>❤️</span><span>Heart Rate</span></button>
                <button class="chart-tab" onclick="showChart('glucose')"><span>🩸</span><span>Blood Sugar</span></button>
            </div>
            <div class="chart-container active" id="bp-container">
                <?php if(count($bp_readings) > 0): ?>
                    <div class="chart-wrapper"><canvas id="bpCanvas"></canvas></div>
                    <div class="chart-stats">
                        <div class="chart-stat"><div class="label">Average Systolic</div><div class="value" id="bp-sys-avg">-</div></div>
                        <div class="chart-stat"><div class="label">Average Diastolic</div><div class="value" id="bp-dia-avg">-</div></div>
                        <div class="chart-stat"><div class="label">Number of Readings</div><div class="value"><?php echo count($bp_readings); ?></div></div>
                    </div>
                <?php else: ?>
                    <div class="empty-state"><div class="icon">🩺</div><p>No blood pressure readings</p></div>
                <?php endif; ?>
            </div>
            <div class="chart-container" id="hr-container">
                <?php if(count($hr_readings) > 0): ?>
                    <div class="chart-wrapper"><canvas id="hrCanvas"></canvas></div>
                    <div class="chart-stats">
                        <div class="chart-stat"><div class="label">Average Heart Rate</div><div class="value" id="hr-avg">-</div></div>
                        <div class="chart-stat"><div class="label">Highest</div><div class="value" id="hr-max">-</div></div>
                        <div class="chart-stat"><div class="label">Lowest</div><div class="value" id="hr-min">-</div></div>
                    </div>
                <?php else: ?>
                    <div class="empty-state"><div class="icon">❤️</div><p>No heart rate readings</p></div>
                <?php endif; ?>
            </div>
            <div class="chart-container" id="glucose-container">
                <?php if(count($glucose_readings) > 0): ?>
                    <div class="chart-wrapper"><canvas id="glucoseCanvas"></canvas></div>
                    <div class="chart-stats">
                        <div class="chart-stat"><div class="label">Average Glucose</div><div class="value" id="glucose-avg">-</div></div>
                        <div class="chart-stat"><div class="label">Highest</div><div class="value" id="glucose-max">-</div></div>
                        <div class="chart-stat"><div class="label">Lowest</div><div class="value" id="glucose-min">-</div></div>
                    </div>
                <?php else: ?>
                    <div class="empty-state"><div class="icon">🩸</div><p>No glucose readings</p></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="section-title">Wellness</div>

        <div class="card cardio-card">
            <div class="card-header">
                <h3>❤️ Heart Health Check</h3>
            </div>
            <div class="cardio-row">
                <div class="cardio-icon-wrap">❤️</div>
                <div class="cardio-text">
                    <p>Based on your profile and latest health readings, see if you may be at cardiovascular risk.</p>
                </div>
                <button type="button" class="cardio-check-btn" id="open-cardio-check" <?php echo $cardio_ready ? '' : 'disabled title="Service unavailable"'; ?>>Check My Risk</button>
            </div>
        </div>

        <div class="bmi-card">
            <div class="card-header">
                <h3>BMI Calculator</h3>
            </div>
            <p style="color:#6b7280;font-size:0.9rem;margin-bottom:16px;">Body Mass Index = weight (kg) ÷ height² (m). For general wellness reference only.</p>
            <div class="bmi-inputs">
                <div class="bmi-input-group">
                    <label>Gender (for ideal weight estimate)</label>
                    <select id="bmi-gender">
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>
                <div class="bmi-input-group">
                    <label>Height (cm)</label>
                    <input type="number" id="bmi-cm" placeholder="e.g. 170" min="50" max="250" step="0.1">
                </div>
                <div class="bmi-input-group">
                    <label>Weight (kg)</label>
                    <input type="number" id="bmi-kg" placeholder="e.g. 70" min="1" max="300" step="0.1">
                </div>
            </div>
            <button class="bmi-calculate-btn" onclick="calculateBMI()">Calculate BMI</button>
            <div class="bmi-result" id="bmi-result">
                <div class="bmi-number" id="bmi-value"></div>
                <div class="bmi-category" id="bmi-category"></div>
                <div class="bmi-bar-container">
                    <div class="bmi-bar-fill" style="width:100%"></div>
                    <div class="bmi-indicator" id="bmi-indicator"></div>
                </div>
                <div class="bmi-scale-labels">
                    <span>Underweight<br>&lt;18.5</span>
                    <span>Normal<br>18.5–24.9</span>
                    <span>Overweight<br>25–29.9</span>
                    <span>Obese<br>&gt;30</span>
                </div>
                <div class="bmi-details">
                    <div class="bmi-detail-item"><div class="label">Ideal Weight Range</div><div class="value" id="bmi-ideal"></div></div>
                    <div class="bmi-detail-item"><div class="label">Weight Status</div><div class="value" id="bmi-status"></div></div>
                </div>
            </div>

            <div class="specialist-card" id="spec-card">
                <div class="spec-header">
                    <div class="spec-avatar">MS</div>
                    <div>
                        <div class="spec-name">Marwa Safa</div>
                        <div class="spec-credentials">MBA · LD · CBS · CIT</div>
                    </div>
                </div>
                <div class="spec-body">
                    <div class="spec-tags">
                        <span class="spec-tag">✅ Registered Dietitian</span>
                        <span class="spec-tag">⏱ 15+ Years Experience</span>
                        <span class="spec-tag">💼 Business Consultant</span>
                        <span class="spec-tag">🎓 Certified Int'l Trainer</span>
                    </div>
                    <div class="spec-note" id="spec-note">
                        Your BMI is outside the healthy range. A personalized nutrition plan from a registered dietitian can help you reach your ideal weight safely and effectively.
                    </div>
                    <a id="wa-link" class="wa-btn" href="#" target="_blank" rel="noopener noreferrer">
                        <svg class="wa-icon" viewBox="0 0 24 24" fill="white" aria-hidden="true">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                        </svg>
                        Book a consultation with Marwa Safa
                    </a>
                </div>
            </div>
        </div>

                  <!-- ── NEW: Who Has Access ── -->
        <?php if(count($access_list) > 0): ?>
        <div class="card" style="margin-bottom:20px;">
            <div class="card-header">
                <h3>🔗 My Records Shared With</h3>
                <a href="share-records.php" class="view-all">Manage →</a>
            </div>
            <div class="access-grid">
                <?php foreach($access_list as $ac): ?>
                <div class="access-item">
                    <div class="access-icon <?php echo ($ac['type']=='facility')?'ai-facility':'ai-doctor'; ?>">
                        <?php echo ($ac['type']=='facility')?'🏥':'👨‍⚕️'; ?>
                    </div>
                    <div>
                        <div class="access-name"><?php echo htmlspecialchars($ac['name'] ?? 'Unknown'); ?></div>
                        <div class="access-perm"><?php echo $ac['permission_type']=='write'?'Read & Write':'Read Only'; ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        <div class="card">
            <div class="card-header">
                <h3>Recent Medical Visits</h3>
                <a href="appointments.php" class="view-all">← View All</a>
            </div>
            <?php if(count($recent_visits) > 0): ?>
                <?php foreach($recent_visits as $visit): ?>
                    <div class="visit-item">
                        <strong>Dr. <?php echo htmlspecialchars($visit['f_name'] . ' ' . $visit['l_name']); ?></strong><br>
                        <span style="color:#666;font-size:0.9rem;">📍 <?php echo htmlspecialchars($visit['facility_name']); ?> • 📅 <?php echo htmlspecialchars($visit['visit_date']); ?></span><br>
                        <span style="color:#666;font-size:0.9rem;">Reason: <?php echo htmlspecialchars($visit['reason']); ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state"><div class="icon">👨‍⚕️</div><p>No recent medical visits recorded</p></div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Active Medications</h3>
                <a href="medications.php" class="view-all">← View All</a>
            </div>
            <?php if(count($active_meds) > 0): ?>
                <?php foreach($active_meds as $med): ?>
                    <div class="med-item">
                        <strong>💊 <?php echo htmlspecialchars($med['drug_name']); ?></strong>
                        <span style="float:left;color:#666;"><?php echo htmlspecialchars($med['dosage']); ?></span><br>
                        <span style="color:#666;font-size:0.9rem;">📅 from <?php echo htmlspecialchars($med['start_date']); ?><?php if($med['end_date']): ?> to <?php echo htmlspecialchars($med['end_date']); ?><?php endif; ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state"><div class="icon">💊</div><p>No active medications</p></div>
            <?php endif; ?>
        </div>
    </main>
</div>

<div class="cardio-modal-overlay" id="cardio-modal">
    <div class="cardio-modal">
        <div class="cardio-modal-header">
            <div>
                <h3>❤️ Heart Health Check</h3>
                <p>Review your info below</p>
            </div>
            <button type="button" class="cardio-close" id="close-cardio-modal">&times;</button>
        </div>
        <div class="cardio-modal-body">
            <div class="cardio-section-label">Personal Info</div>
            <div class="cardio-form-grid">
                <div class="cardio-field">
                    <label>Gender</label>
                    <select id="c-gender">
                        <option value="1">Male</option>
                        <option value="2">Female</option>
                    </select>
                </div>
                <div class="cardio-field">
                    <label>Age (years)</label>
                    <input type="number" id="c-age" min="18" max="100" placeholder="e.g. 45">
                </div>
                <div class="cardio-field">
                    <label>Height (cm)</label>
                    <input type="number" id="c-height" min="100" max="220" placeholder="e.g. 170">
                </div>
                <div class="cardio-field">
                    <label>Weight (kg)</label>
                    <input type="number" id="c-weight" min="30" max="200" placeholder="e.g. 70">
                </div>
            </div>

            <div class="cardio-section-label">Health Readings</div>
            <div class="cardio-form-grid">
                <div class="cardio-field">
                    <label>Systolic BP (mmHg)</label>
                    <input type="number" id="c-ap-hi" min="80" max="250" placeholder="e.g. 120">
                    <?php if ($cardio_ctx['readings']['ap_hi']): ?><div class="from-db">✓ From your readings: <?php echo (int)$cardio_ctx['readings']['ap_hi']; ?></div><?php endif; ?>
                </div>
                <div class="cardio-field">
                    <label>Diastolic BP (mmHg)</label>
                    <input type="number" id="c-ap-lo" min="40" max="150" placeholder="e.g. 80">
                    <?php if ($cardio_ctx['readings']['ap_lo']): ?><div class="from-db">✓ From your readings: <?php echo (int)$cardio_ctx['readings']['ap_lo']; ?></div><?php endif; ?>
                </div>
            </div>
            <?php if ($gluc_auto_label): ?>
            <div class="cardio-auto-note">🩸 Blood sugar (latest): <strong><?php echo htmlspecialchars($gluc_auto_label); ?></strong></div>
            <?php else: ?>
            <div class="cardio-auto-note muted">🩸 No blood sugar reading yet — <a href="health-readings.php" style="color:#4A90E2;">add one</a></div>
            <?php endif; ?>

            <div class="cardio-section-label">Lifestyle</div>
            <div class="cardio-form-grid">
                <div class="cardio-field">
                    <label>🚬 Smoker?</label>
                    <div class="cardio-yesno" data-field="smoke">
                        <button type="button" data-val="0" class="active-no">No</button>
                        <button type="button" data-val="1">Yes</button>
                    </div>
                </div>
                <div class="cardio-field">
                    <label>🍷 Alcohol?</label>
                    <div class="cardio-yesno" data-field="alco">
                        <button type="button" data-val="0" class="active-no">No</button>
                        <button type="button" data-val="1">Yes</button>
                    </div>
                </div>
                <div class="cardio-field">
                    <label>🏃 Physically Active?</label>
                    <div class="cardio-yesno" data-field="active">
                        <button type="button" data-val="0">No</button>
                        <button type="button" data-val="1" class="active-yes">Yes</button>
                    </div>
                </div>
            </div>

            <button type="button" class="cardio-run-btn" id="run-cardio-check">Check My Risk</button>

            <div class="cardio-result" id="cardio-result">
                <div class="big-icon" id="cr-icon"></div>
                <h4 id="cr-title"></h4>
                <p id="cr-detail" style="color:#7f8c8d;font-size:0.9rem;margin:0 0 10px"></p>
                <p id="cr-factors" style="color:#95a5a6;font-size:0.78rem;margin:0;line-height:1.5;text-align:left"></p>
            </div>

            <div class="cardio-disclaimer">
                For educational purposes only. Please consult your doctor for medical advice.
            </div>
        </div>
    </div>
</div>

<script>
const bpData = <?php echo json_encode($bp_readings); ?>;
const hrData = <?php echo json_encode($hr_readings); ?>;
const glucoseData = <?php echo json_encode($glucose_readings); ?>;

function refLine(label, value, count) {
    return {
        label, data: Array(count).fill(value),
        borderColor: '#27AE60', borderDash: [5, 5], borderWidth: 1.5,
        pointRadius: 0, fill: false, tension: 0
    };
}

<?php if(count($bp_readings) > 0): ?>
const bpLabels = bpData.map((r, i) => `${i + 1}`);
const bpSysValues = bpData.map(r => Number(r.value1));
const bpDiaValues = bpData.map(r => Number(r.value2));
new Chart(document.getElementById('bpCanvas'), {
    type: 'line',
    data: {
        labels: bpLabels,
        datasets: [
            { label: 'Systolic', data: bpSysValues, borderColor: '#E74C3C', backgroundColor: 'rgba(231,76,60,0.1)', borderWidth: 2, tension: 0.4, fill: true },
            { label: 'Diastolic', data: bpDiaValues, borderColor: '#3498DB', backgroundColor: 'rgba(52,152,219,0.1)', borderWidth: 2, tension: 0.4, fill: true },
            refLine('Normal (120)', 120, bpLabels.length),
            refLine('Normal (80)', 80, bpLabels.length)
        ]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: false, min: 60, max: 150 } } }
});
document.getElementById('bp-sys-avg').textContent = Math.round(bpSysValues.reduce((a,b)=>a+b)/bpSysValues.length);
document.getElementById('bp-dia-avg').textContent = Math.round(bpDiaValues.reduce((a,b)=>a+b)/bpDiaValues.length);
<?php endif; ?>

<?php if(count($hr_readings) > 0): ?>
const hrLabels = hrData.map((r, i) => `${i + 1}`);
const hrValues = hrData.map(r => Number(r.value1));
new Chart(document.getElementById('hrCanvas'), {
    type: 'line',
    data: {
        labels: hrLabels,
        datasets: [
            { label: 'Heart Rate', data: hrValues, borderColor: '#E74C3C', backgroundColor: 'rgba(231,76,60,0.1)', borderWidth: 2, tension: 0.4, fill: true, pointRadius: 4 },
            refLine('Normal max (100)', 100, hrLabels.length)
        ]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: false, min: 60, max: 110 } } }
});
document.getElementById('hr-avg').textContent = Math.round(hrValues.reduce((a,b)=>a+b)/hrValues.length);
document.getElementById('hr-max').textContent = Math.max(...hrValues);
document.getElementById('hr-min').textContent = Math.min(...hrValues);
<?php endif; ?>

<?php if(count($glucose_readings) > 0): ?>
const glucoseLabels = glucoseData.map((r, i) => `${i + 1}`);
const glucoseValues = glucoseData.map(r => Number(r.value1));
new Chart(document.getElementById('glucoseCanvas'), {
    type: 'line',
    data: {
        labels: glucoseLabels,
        datasets: [
            { label: 'Blood Sugar', data: glucoseValues, borderColor: '#9B59B6', backgroundColor: 'rgba(155,89,182,0.1)', borderWidth: 2, tension: 0.4, fill: true, pointRadius: 4 },
            refLine('Normal max (100)', 100, glucoseLabels.length)
        ]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: false, min: 70, max: 120 } } }
});
document.getElementById('glucose-avg').textContent = Math.round(glucoseValues.reduce((a,b)=>a+b)/glucoseValues.length);
document.getElementById('glucose-max').textContent = Math.max(...glucoseValues);
document.getElementById('glucose-min').textContent = Math.min(...glucoseValues);
<?php endif; ?>

function showChart(type) {
    document.querySelectorAll('.chart-container').forEach(c => c.classList.remove('active'));
    document.querySelectorAll('.chart-tab').forEach(b => b.classList.remove('active'));
    const map = { bp: 0, hr: 1, glucose: 2 };
    document.getElementById(type + '-container').classList.add('active');
    document.querySelectorAll('.chart-tab')[map[type]].classList.add('active');
}

new Chart(document.getElementById('visitsChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($visits_labels); ?>,
        datasets: [{
            label: 'Visits',
            data: <?php echo json_encode($visits_data); ?>,
            backgroundColor: 'rgba(102,126,234,0.8)',
            borderRadius: 7
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
});

new Chart(document.getElementById('recordsTypeChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Lab Tests', 'Imaging'],
        datasets: [{
            data: [<?php echo $records_by_type['LAB'] . ',' . $records_by_type['Image']; ?>],
            backgroundColor: ['#10B981', '#F59E0B'],
            borderWidth: 0, hoverOffset: 6
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        cutout: '65%',
        plugins: { legend: { display: false } }
    }
});

new Chart(document.getElementById('aptStatusChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Accepted', 'Rejected', 'Rescheduled'],
        datasets: [{
            data: [<?php echo $apt_dist['pending'] . ',' . $apt_dist['accepted'] . ',' . $apt_dist['rejected'] . ',' . $apt_dist['rescheduled']; ?>],
            backgroundColor: ['#F59E0B', '#10B981', '#EF4444', '#6366F1'],
            borderWidth: 0, hoverOffset: 6
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        cutout: '65%',
        plugins: { legend: { display: false } }
    }
});

function calculateBMI() {
    const gender = document.getElementById('bmi-gender').value;
    const cm = parseFloat(document.getElementById('bmi-cm').value);
    const kg = parseFloat(document.getElementById('bmi-kg').value);

    if (!cm || !kg || cm <= 0 || kg <= 0) {
        alert('Please enter a valid height (cm) and weight (kg).');
        return;
    }

    const heightM = cm / 100;
    const weightKg = kg;

    if (heightM <= 0 || weightKg <= 0) { alert('Invalid values.'); return; }

    const bmi = weightKg / (heightM * heightM);
    const bmiRounded = Math.round(bmi * 10) / 10;

    // Category
    let cat, color, emoji;
    if (bmi < 18.5)      { cat = 'Underweight'; color = '#2196F3'; emoji = '⬇️'; }
    else if (bmi < 25)   { cat = 'Normal Weight'; color = '#4CAF50'; emoji = '✅'; }
    else if (bmi < 30)   { cat = 'Overweight'; color = '#FF9800'; emoji = '⚠️'; }
    else                 { cat = 'Obese'; color = '#F44336'; emoji = '🚨'; }

    // Ideal weight range (Hamwi method)
    const heightCm = heightM * 100;
    let idealMin, idealMax;
    if (gender === 'male') {
        const base = 48 + 2.7 * ((heightCm / 2.54) - 60);
        idealMin = Math.round(base * 0.9);
        idealMax = Math.round(base * 1.1);
    } else {
        const base = 45.5 + 2.2 * ((heightCm / 2.54) - 60);
        idealMin = Math.round(base * 0.9);
        idealMax = Math.round(base * 1.1);
    }

    // Indicator position (BMI 15–40 range mapped to 0–100%)
    const pct = Math.min(Math.max((bmi - 15) / 25 * 100, 0), 100);

    document.getElementById('bmi-value').textContent    = bmiRounded;
    document.getElementById('bmi-value').style.color    = color;
    document.getElementById('bmi-category').textContent = emoji + ' ' + cat;
    document.getElementById('bmi-category').style.color = color;
    document.getElementById('bmi-indicator').style.left = pct + '%';
    document.getElementById('bmi-ideal').textContent    = idealMin + ' – ' + idealMax + ' kg';
    document.getElementById('bmi-status').textContent   = cat;
    document.getElementById('bmi-result').style.background = color + '15';
    document.getElementById('bmi-result').classList.add('show');

    const specCard = document.getElementById('spec-card');
    if (cat !== 'Normal Weight') {
        const note = document.getElementById('spec-note');
        if (cat === 'Underweight') {
            note.textContent = 'Your BMI suggests you may be underweight. A registered dietitian can help you build a healthy, sustainable nutrition plan.';
        } else if (cat === 'Overweight') {
            note.textContent = 'Your BMI is in the overweight range. Small dietary changes guided by a professional can make a big difference.';
        } else {
            note.textContent = 'Your BMI indicates obesity. A personalized plan from a registered dietitian is highly recommended for your long-term health.';
        }
        const msg = encodeURIComponent(`Hello Dr. Marwa, I calculated my BMI and got ${bmiRounded} (${cat}). I would like to book a nutrition consultation.`);
        document.getElementById('wa-link').href = `https://wa.me/96178955863?text=${msg}`;
        specCard.classList.add('show');
        specCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } else {
        specCard.classList.remove('show');
    }
}

// ── Cardio ML Risk Check ──
(function() {
    const openBtn = document.getElementById('open-cardio-check');
    const modal = document.getElementById('cardio-modal');
    if (!openBtn || !modal) return;

    const ctx = <?php echo json_encode([
        'user' => $cardio_ctx['user'],
        'readings' => $cardio_ctx['readings'],
    ], JSON_UNESCAPED_UNICODE); ?>;

    const yesNoState = { smoke: 0, alco: 0, active: 1 };

    function setYesNo(field, val) {
        yesNoState[field] = parseInt(val, 10);
        document.querySelectorAll('.cardio-yesno[data-field="' + field + '"] button').forEach(btn => {
            const v = parseInt(btn.dataset.val, 10);
            btn.classList.remove('active-yes', 'active-no');
            if (v === yesNoState[field]) {
                btn.classList.add(v === 1 ? 'active-yes' : 'active-no');
            }
        });
    }

    document.querySelectorAll('.cardio-yesno').forEach(group => {
        const field = group.dataset.field;
        group.querySelectorAll('button').forEach(btn => {
            btn.addEventListener('click', () => setYesNo(field, btn.dataset.val));
        });
    });

    function fillForm() {
        const u = ctx.user || {};
        const r = ctx.readings || {};
        if (u.gender) document.getElementById('c-gender').value = u.gender;
        if (u.age_years) document.getElementById('c-age').value = u.age_years;
        if (u.height_cm) document.getElementById('c-height').value = u.height_cm;
        if (u.weight_kg) document.getElementById('c-weight').value = u.weight_kg;
        if (r.ap_hi) document.getElementById('c-ap-hi').value = r.ap_hi;
        if (r.ap_lo) document.getElementById('c-ap-lo').value = r.ap_lo;
        setYesNo('smoke', u.smoke !== undefined && u.smoke !== null ? u.smoke : 0);
        setYesNo('alco', u.alco !== undefined && u.alco !== null ? u.alco : 0);
        setYesNo('active', u.active !== undefined && u.active !== null ? u.active : 1);
        document.getElementById('cardio-result').classList.remove('show', 'safe', 'risk');
    }

    openBtn.addEventListener('click', () => { fillForm(); modal.classList.add('open'); });
    document.getElementById('close-cardio-modal').addEventListener('click', () => modal.classList.remove('open'));
    modal.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('open'); });

    document.getElementById('run-cardio-check').addEventListener('click', async () => {
        const payload = {
            save_profile: true,
            gender: parseInt(document.getElementById('c-gender').value, 10),
            age_years: parseInt(document.getElementById('c-age').value, 10),
            height_cm: parseInt(document.getElementById('c-height').value, 10),
            weight_kg: parseInt(document.getElementById('c-weight').value, 10),
            ap_hi: parseInt(document.getElementById('c-ap-hi').value, 10),
            ap_lo: parseInt(document.getElementById('c-ap-lo').value, 10),
            smoke: yesNoState.smoke,
            alco: yesNoState.alco,
            active: yesNoState.active,
        };

        if (!payload.age_years || !payload.height_cm || !payload.weight_kg || !payload.ap_hi || !payload.ap_lo) {
            alert('Please fill age, height, weight, and blood pressure.');
            return;
        }

        const btn = document.getElementById('run-cardio-check');
        btn.disabled = true;
        btn.textContent = 'Analyzing…';

        try {
            const res = await fetch('cardio-check.php?action=check', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (!json.success) throw new Error(json.message || 'Check failed');

            const r = json.data.result;
            const f = json.data.features_used || {};
            const el = document.getElementById('cardio-result');
            el.classList.add('show');
            el.classList.toggle('risk', !!r.is_risk);
            el.classList.toggle('safe', !r.is_risk);
            document.getElementById('cr-icon').textContent = r.is_risk ? '⚠️' : '✅';
            document.getElementById('cr-title').textContent = r.prediction_label;
            document.getElementById('cr-detail').textContent =
                'Match confidence: ' + r.confidence + '%';
            const glucLabels = {1: 'Normal', 2: 'Above Normal', 3: 'Well Above Normal'};
            document.getElementById('cr-factors').innerHTML =
                '<strong>Based on:</strong> Age ' + (f.age_years || '—') +
                ' · BP ' + (f.ap_hi || '—') + '/' + (f.ap_lo || '—') +
                ' · BMI ' + (f.bmi || '—') +
                ' · Glucose: ' + (glucLabels[f.gluc] || '—') +
                (f.smoke ? ' · Smoker' : '') +
                (f.alco ? ' · Alcohol' : '') +
                (f.active ? '' : ' · Inactive');
        } catch (err) {
            alert(err.message);
        } finally {
            btn.disabled = false;
            btn.textContent = 'Check My Risk';
        }
    });
})();
</script>
</body>
</html>



