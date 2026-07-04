<?php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];
$success = '';
$error = '';

// Add new reading
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_reading'])) {
    $reading_type = mysqli_real_escape_string($conn, $_POST['reading_type']);
    $value1 = floatval($_POST['value1']);
    $value2 = isset($_POST['value2']) && $_POST['value2'] ? floatval($_POST['value2']) : NULL;
    
    // Get last reading_id
    $get_last = "SELECT MAX(reading_id) as max_id FROM health_readings";
    $result = mysqli_query($conn, $get_last);
    $row = mysqli_fetch_assoc($result);
    $new_id = ($row['max_id'] ?? 0) + 1;
    
    if($value2 !== NULL) {
        $query = "INSERT INTO health_readings (reading_id, patient_id, reading_type, value1, value2) 
                  VALUES ($new_id, $patient_id, '$reading_type', $value1, $value2)";
    } else {
        $query = "INSERT INTO health_readings (reading_id, patient_id, reading_type, value1, value2) 
                  VALUES ($new_id, $patient_id, '$reading_type', $value1, NULL)";
    }
    
    if(mysqli_query($conn, $query)) {
        $success = 'Reading added successfully!';
    } else {
        $error = 'An error occurred: ' . mysqli_error($conn);
    }
}

// Fetch readings
$readings = [];
$query = "SELECT * FROM health_readings WHERE patient_id = $patient_id ORDER BY reading_id DESC";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $readings[] = $row;
}

// Statistics
$stats = [
    'blood_pressure' => 0,
    'heart_rate' => 0,
    'glucose' => 0
];
foreach($stats as $type => $val) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM health_readings WHERE patient_id = $patient_id AND reading_type = '$type'");
    $row = mysqli_fetch_assoc($result);
    $stats[$type] = $row['total'];
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Readings</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dashboard-container { display: flex; min-height: 100vh; background: #f5f7fa; }
        .sidebar { width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); position: fixed; height: 100vh; overflow-y: auto; }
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
        .logout-btn:hover { background: #c0392b; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center; }
        .stat-card .icon { font-size: 2.5rem; margin-bottom: 10px; }
        .stat-card h3 { font-size: 2rem; color: #2C3E50; margin-bottom: 5px; }
        .stat-card p { color: #7f8c8d; font-size: 0.9rem; }
        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .card h3 { color: #2C3E50; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; font-size: 0.9rem; }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 1rem; transition: all 0.3s ease; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #4A90E2; box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1); }
        .reading-item { padding: 15px 20px; background: #f8f9fa; border-radius: 10px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; transition: all 0.3s ease; }
        .reading-item:hover { background: #e9ecef; transform: translateX(5px); }
        .reading-type { font-weight: 600; color: #2C3E50; display: flex; align-items: center; gap: 10px; }
        .reading-value { font-size: 1.2rem; font-weight: 600; color: #4A90E2; }
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; text-align: center; }
        .alert-success { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }
        .empty-state { text-align: center; padding: 40px; color: #7f8c8d; }
        .empty-state .icon { font-size: 4rem; opacity: 0.3; margin-bottom: 15px; }
        #value2-group { display: none; }
         #google_translate_element {
            position: fixed;
            top: 10px;
            left: 10px;
            z-index: 9999;
            background: #fff;
            padding: 5px 10px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);}
    </style>
</head>
<body>
 

    <div class="dashboard-container">
        <?php $patient_active_page = 'health-readings'; include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="top-bar">
                <h1>❤️ Health Readings</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="icon">🩺</div>
                    <h3><?php echo $stats['blood_pressure']; ?></h3>
                    <p>Blood Pressure Readings</p>
                </div>
                <div class="stat-card">
                    <div class="icon">❤️</div>
                    <h3><?php echo $stats['heart_rate']; ?></h3>
                    <p> Heart Rate Readings</p>
                </div>
                <div class="stat-card">
                    <div class="icon">🩸</div>
                    <h3><?php echo $stats['glucose']; ?></h3>
                    <p>Glucose Readings</p>
                </div>
            </div>

            <?php if($success): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <h3> Add new medical record </h3>
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Type of  Reading</label>
                            <select name="reading_type" id="reading_type" required onchange="toggleValue2()">
                                <option value="">Choose Reading Type</option>
                                <option value="blood_pressure">🩺 Blood Pressure</option>
                                <option value="heart_rate">❤️ Heart Rate</option>
                                <option value="glucose">🩸 Blood Sugar</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label id="value1-label">Value</label>
                            <input type="number" step="0.1" name="value1" id="value1" required placeholder="First Value">
                        </div>
                        <div class="form-group" id="value2-group">
                            <label>Second Value (Diastolic)</label>
                            <input type="number" step="0.1" name="value2" id="value2" placeholder="Diastolic">
                        </div>
                    </div>
                    <button type="submit" name="add_reading" class="btn btn-primary" style="padding: 12px 30px;">
                        ➕ Add Reading
                    </button>
                </form>
            </div>

            <div class="card">
                <h3>Last Readings</h3>
                <?php if(count($readings) > 0): ?>
                    <?php foreach($readings as $reading): ?>
                        <div class="reading-item">
                            <div class="reading-type">
                                <span>
                                    <?php 
                                    if($reading['reading_type'] == 'blood_pressure') echo '🩺';
                                    elseif($reading['reading_type'] == 'heart_rate') echo '❤️';
                                    elseif($reading['reading_type'] == 'glucose') echo '🩸';
                                    ?>
                                </span>
                                <span>
                                    <?php 
                                    if($reading['reading_type'] == 'blood_pressure') echo 'Blood Pressure';
                                    elseif($reading['reading_type'] == 'heart_rate') echo 'Heart Rate';
                                    elseif($reading['reading_type'] == 'glucose') echo 'Blood Sugar';
                                    ?>
                                </span>
                            </div>
                            <div class="reading-value">
                                <?php 
                                if($reading['reading_type'] == 'blood_pressure') {
                                    echo $reading['value1'] . '/' . $reading['value2'];
                                } else {
                                    echo $reading['value1'];
                                }
                                ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">❤️</div>
                        <p>No health readings recorded yet.</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <script>
        function toggleValue2() {
            const type = document.getElementById('reading_type').value;
            const value2Group = document.getElementById('value2-group');
            const value2Input = document.getElementById('value2');
            const value1Label = document.getElementById('value1-label');
            
            if(type === 'blood_pressure') {
                value2Group.style.display = 'block';
                value2Input.required = true;
                value1Label.textContent = ' First Value (Systolic Pressure)';
            } else {
                value2Group.style.display = 'none';
                value2Input.required = false;
                value2Input.value = '';
                if(type === 'heart_rate') {
                    value1Label.textContent = 'Heart Rate (Beats/Minute)';
                } else if(type === 'glucose') {
                    value1Label.textContent = 'Blood Sugar Level (mg/dL)';
                } else {
                    value1Label.textContent = 'Value';
                }
            }
        }
    </script>

</body>
</html>