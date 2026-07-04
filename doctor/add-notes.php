<?php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    header('Location: ../login.php');
    exit();
}

$doctor_id = $_SESSION['user_id'];
$doctor_name = $_SESSION['user_name'];
$success = '';
$error = '';

// Fetch patients from access_permissions
$my_patients = [];
$query = "SELECT DISTINCT u.user_id, u.f_name, u.l_name
          FROM users u
          INNER JOIN access_permissions ap ON u.user_id = ap.patient_id
          WHERE ap.viewer_user_id = $doctor_id
          ORDER BY u.f_name";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $my_patients[] = $row;
}

// Fetch facilities
$facilities = [];
$query = "SELECT * FROM facilities WHERE facility_type IN ('Hospital', 'Clinic') ORDER BY facility_name";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $facilities[] = $row;
}

// Add medical note (as visit)
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_note'])) {
    $patient_id = intval($_POST['patient_id']);
    $facility_id = intval($_POST['facility_id']);
    $visit_date = mysqli_real_escape_string($conn, $_POST['visit_date']);
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    $diagnosis = mysqli_real_escape_string($conn, $_POST['diagnosis']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);
    
    // Get last visit_id
    $get_last = "SELECT MAX(visit_id) as max_id FROM doctor_visits";
    $result = mysqli_query($conn, $get_last);
    $row = mysqli_fetch_assoc($result);
    $new_id = ($row['max_id'] ?? 0) + 1;
    
    $query = "INSERT INTO doctor_visits (visit_id, patient_id, doctor_id, facility_id, visit_date, reason, diagnosis, notes) 
              VALUES ($new_id, $patient_id, $doctor_id, $facility_id, '$visit_date', '$reason', '$diagnosis', '$notes')";
    
    if(mysqli_query($conn, $query)) {
        $success = 'Medical note added successfully!';
    } else {
        $error = 'An error occurred: ' . mysqli_error($conn);
    }
}

// Fetch recent notes
$recent_notes = [];
$query = "SELECT dv.*, u.f_name, u.l_name, f.facility_name
          FROM doctor_visits dv
          JOIN users u ON dv.patient_id = u.user_id
          JOIN facilities f ON dv.facility_id = f.facility_id
          WHERE dv.doctor_id = $doctor_id
          ORDER BY dv.visit_date DESC
          LIMIT 10";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $recent_notes[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Medical Notes</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dashboard-container { display: flex; min-height: 100vh; background: #f5f7fa; }
        .sidebar { width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 25px 20px; background: linear-gradient(135deg, #50C878 0%, #27AE60 100%); color: white; }
        .sidebar-header h2 { font-size: 1.3rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.9rem; opacity: 0.9; }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { padding: 15px 25px; color: #333; text-decoration: none; display: flex; align-items: center; gap: 12px; transition: all 0.3s ease; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: #e8f5e9; color: #27AE60; border-left-color: #27AE60; }
        .menu-item .icon { font-size: 1.3rem; }
        .main-content { margin-left: 280px; flex: 1; padding: 30px; }
        .top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
        .logout-btn { background: #E74C3C; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; transition: all 0.3s ease; }
        .logout-btn:hover { background: #c0392b; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h3 { color: #2C3E50; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; font-size: 0.95rem; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 1rem; transition: all 0.3s ease; font-family: inherit; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #27AE60; box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.1); }
        .form-group textarea { resize: vertical; min-height: 100px; }
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; text-align: center; }
        .alert-success { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }
        .note-card { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 20px; border-radius: 12px; margin-bottom: 15px; border-left: 5px solid #27AE60; }
        .note-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px; }
        .patient-name { font-size: 1.2rem; font-weight: 700; color: #2C3E50; }
        .note-date { color: #27AE60; font-weight: 600; }
        .note-content { background: white; padding: 15px; border-radius: 8px; margin-top: 10px; }
        .note-label { font-weight: 600; color: #666; font-size: 0.9rem; margin-bottom: 5px; }
        .note-text { color: #2C3E50; line-height: 1.6; }
        .empty-state { text-align: center; padding: 40px; color: #7f8c8d; }
        .empty-state .icon { font-size: 4rem; opacity: 0.3; margin-bottom: 15px; }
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
        <?php $doctor_active_page = 'add-notes'; include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="top-bar">
                <h1>📝 Add Medical Notes</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <?php if($success): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <h3>Add New Medical Note</h3>
                
                <?php if(count($my_patients) > 0): ?>
                    <form method="POST" action="">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>👤 Patient</label>
                                <select name="patient_id" required>
                                    <option value="">Choose Patient</option>
                                    <?php foreach($my_patients as $patient): ?>
                                        <option value="<?php echo $patient['user_id']; ?>">
                                            <?php echo $patient['f_name'] . ' ' . $patient['l_name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>🏥 Health Facility</label>
                                <select name="facility_id" required>
                                    <option value="">Choose Facility</option>
                                    <?php foreach($facilities as $facility): ?>
                                        <option value="<?php echo $facility['facility_id']; ?>">
                                            <?php echo $facility['facility_name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>📅 Visit Date</label>
                                <input type="date" name="visit_date" required max="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>💬 Reason for Visit</label>
                            <input type="text" name="reason" required placeholder="Example: Routine checkup, complaint of pain...">
                        </div>

                        <div class="form-group">
                            <label>🩺 Diagnosis</label>
                            <textarea name="diagnosis" required placeholder="Enter diagnosis here..."></textarea>
                        </div>

                        <div class="form-group">
                            <label>📝 Additional Notes</label>
                            <textarea name="notes" placeholder="Additional notes or instructions for the patient..."></textarea>
                        </div>

                        <button type="submit" name="add_note" class="btn btn-primary" style="padding: 15px 40px; font-size: 1.1rem; background: linear-gradient(135deg, #50C878 0%, #27AE60 100%); border: none; color: white; border-radius: 10px; cursor: pointer;">
                            ✅ Add Note
                        </button>
                    </form>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">👥</div>
                        <h3>No Patients Available</h3>
                        <p>No patient has granted you access yet</p>
                        <p style="margin-top: 15px; color: #27AE60;">
                            💡 Patients must grant you access first from their profile page
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3>Recent Medical Notes</h3>
                <?php if(count($recent_notes) > 0): ?>
                    <?php foreach($recent_notes as $note): ?>
                        <div class="note-card">
                            <div class="note-header">
                                <div class="patient-name">
                                    👤 <?php echo $note['f_name'] . ' ' . $note['l_name']; ?>
                                </div>
                                <div class="note-date">
                                    📅 <?php echo $note['visit_date']; ?>
                                </div>
                            </div>
                            
                            <p style="color: #666; font-size: 0.9rem; margin-bottom: 10px;">
                                🏥 <?php echo $note['facility_name']; ?>
                            </p>

                            <div class="note-content">
                                <div class="note-label">💬 Reason:</div>
                                <div class="note-text"><?php echo $note['reason']; ?></div>
                            </div>

                            <div class="note-content">
                                <div class="note-label">🩺 Diagnosis:</div>
                                <div class="note-text"><?php echo $note['diagnosis']; ?></div>
                            </div>

                            <?php if($note['notes']): ?>
                                <div class="note-content">
                                    <div class="note-label">📝 Additional Notes:</div>
                                    <div class="note-text"><?php echo $note['notes']; ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">📝</div>
                        <p>No medical notes</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>

</body>
</html>