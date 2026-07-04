<?php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'facility_admin' || !isset($_SESSION['facility_id'])) {
    header('Location: ../login.php');
    exit();
}

$admin_id = $_SESSION['user_id'];
$admin_name = $_SESSION['user_name'];
$facility_id = $_SESSION['facility_id'];
$success = '';
$error = '';

$facility = [];
$query = "SELECT * FROM facilities WHERE facility_id = $facility_id";
$result = mysqli_query($conn, $query);
$facility = mysqli_fetch_assoc($result);

// Fetch patients who have records or visits at this facility
$patients = [];
$query = "SELECT DISTINCT u.user_id, u.f_name, u.l_name, u.email
          FROM users u
          WHERE u.role = 'patient'
          AND (
              EXISTS (SELECT 1 FROM facility_users WHERE user_id = u.user_id AND facility_id = $facility_id)
              OR EXISTS (SELECT 1 FROM access_permissions WHERE patient_id = u.user_id AND viewer_facility_id = $facility_id)
          )
          ORDER BY u.f_name, u.l_name";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $patients[] = $row;
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_imaging'])) {
    $patient_id = intval($_POST['patient_id']);
    $imaging_type = mysqli_real_escape_string($conn, $_POST['imaging_type']);
    $report_text = mysqli_real_escape_string($conn, $_POST['report_text']);
    $imaging_date = mysqli_real_escape_string($conn, $_POST['imaging_date']);
    
    // Generate new record_id
    $get_last = "SELECT MAX(record_id) as max_id FROM medical_records";
    $result = mysqli_query($conn, $get_last);
    $row = mysqli_fetch_assoc($result);
    $new_record_id = ($row['max_id'] ?? 0) + 1;
    
    $insert_record = "INSERT INTO medical_records (record_id, patient_id, facility_id, record_type) 
                      VALUES ($new_record_id, $patient_id, $facility_id, 'Image')";
    
    if(mysqli_query($conn, $insert_record)) {

        // Handle file upload - path correction
        $file_path = NULL;
        if(isset($_FILES['document_file']) && $_FILES['document_file']['size'] > 0){
            // Correct folder outside facility/
            $target_dir = "../uploads/medical_images/";
            if(!is_dir($target_dir)) mkdir($target_dir, 0755, true);

            $file_name = time() . '_' . basename($_FILES['document_file']['name']);
            $target_file = $target_dir . $file_name;
            
            if(move_uploaded_file($_FILES['document_file']['tmp_name'], $target_file)){
                // Path to save in database (without ../)
                $file_path = "uploads/medical_images/" . $file_name;
            } else {
                $error = "File upload failed.";
            }
        }

        // Insert into imaging_results
        $get_last_imaging = "SELECT MAX(imaging_id) as max_id FROM imaging_results";
        $result = mysqli_query($conn, $get_last_imaging);
        $row = mysqli_fetch_assoc($result);
        $new_imaging_id = ($row['max_id'] ?? 0) + 1;

        $insert_imaging = "INSERT INTO imaging_results (imaging_id, record_id, imaging_type, report_text, image_path, imaging_date) 
                          VALUES ($new_imaging_id, $new_record_id, '$imaging_type', '$report_text', " . ($file_path ? "'$file_path'" : "NULL") . ", '$imaging_date')";

        if(mysqli_query($conn, $insert_imaging)){
            if(!$error) $success = 'Imaging result uploaded successfully!';
        } else {
            $error = 'An error occurred: ' . mysqli_error($conn);
        }

    } else {
        $error = 'An error occurred: ' . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upload Imaging</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.dashboard-container { display: flex; min-height: 100vh; background: #f5f7fa; }
.sidebar { width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); position: fixed; height: 100vh; overflow-y: auto; }
.sidebar-header { padding: 25px 20px; background: linear-gradient(135deg, #FF6B6B 0%, #C92A2A 100%); color: white; }
.sidebar-header h2 { font-size: 1.3rem; margin-bottom: 5px; }
.sidebar-header p { font-size: 0.9rem; opacity: 0.9; }
.sidebar-header .facility-name { font-size: 0.85rem; margin-top: 5px; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.3); }
.sidebar-menu { padding: 20px 0; }
.menu-item { padding: 15px 25px; color: #333; text-decoration: none; display: flex; align-items: center; gap: 12px; transition: all 0.3s ease; border-left: 3px solid transparent; }
.menu-item:hover, .menu-item.active { background: #ffe3e3; color: #C92A2A; border-left-color: #C92A2A; }
.menu-item .icon { font-size: 1.3rem; }
.main-content { margin-left: 280px; flex: 1; padding: 30px; }
.top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
.top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
.logout-btn { background: #E74C3C; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; transition: all 0.3s ease; }
.logout-btn:hover { background: #c0392b; }
   .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }
        .card h3 {
            color: #2C3E50;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
.form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 20px; }
.form-group { margin-bottom: 20px; }
.form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; font-size: 0.95rem; }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 1rem; transition: all 0.3s ease; font-family: inherit; }
.form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #FF6B6B; box-shadow: 0 0 0 3px rgba(255, 107, 107, 0.1); }
.form-group textarea { resize: vertical; min-height: 120px; }
.alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; text-align: center; }
.alert-success { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }
.alert-error { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }
.file-upload-area {
    border: 2px dashed #FF6B6B;
    border-radius: 15px;
    padding: 30px 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
    background: #fff5f5;
}
.file-upload-area:hover { background: #ffe3e3; border-color: #C92A2A; transform: translateY(-2px); }
.file-upload-area .icon { font-size: 2.5rem; margin-bottom: 10px; }
.file-name { margin-top: 10px; font-size: 0.9rem; color: #2C3E50; font-weight: 600; }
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
<aside class="sidebar">
    <div class="sidebar-header">
        <h2>🏥 Medi-Connect</h2>
        <p><?php echo $admin_name; ?></p>
        <div class="facility-name">🏥 <?php echo $facility['facility_name']; ?></div>
    </div>
    <nav class="sidebar-menu">
<a href="dashboard.php"          class="menu-item "><span class="icon">📊</span><span>Dashboard</span></a>
<a href="my-patients.php"        class="menu-item"><span class="icon">👥</span><span>Our Patients</span></a>
<a href="upload-lab-results.php" class="menu-item"><span class="icon">🧪</span><span>Upload Lab Results</span></a>
<a href="upload-imaging.php"     class="menu-item active"><span class="icon">📷</span><span>Upload Imaging</span></a>
<a href="manage-records.php"     class="menu-item "><span class="icon">✏️</span><span>Manage Records</span></a>
<a href="reports.php"            class="menu-item"><span class="icon">📊</span><span>Reports</span></a>
<a href="profile.php"            class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
        </nav>
</aside>

<main class="main-content">
<div class="top-bar">
<h1>📷 Upload Imaging Results</h1>
<a href="../logout.php" class="logout-btn">Logout</a>
</div>

<?php if($success): ?>
    <div class="alert alert-success">✅ <?php echo $success; ?></div>
<?php endif; ?>
<?php if($error): ?>
    <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
<?php endif; ?>

<div class="card">
<h3>Upload Medical Imaging Result</h3>
<form method="POST" action="" enctype="multipart/form-data">
    <div class="form-group">
        <label>👤 Patient</label>
        <select name="patient_id" required>
            <option value="">Choose Patient</option>
            <?php foreach($patients as $patient): ?>
                <option value="<?php echo $patient['user_id']; ?>">
                    <?php echo $patient['f_name'] . ' ' . $patient['l_name']; ?> - <?php echo $patient['email']; ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-grid">
        <div class="form-group">
            <label>📷 Imaging Type</label>
            <select name="imaging_type" required>
                <option value="">Choose Imaging Type</option>
                <option value="X-Ray">X-Ray</option>
                <option value="CT Scan">CT Scan</option>
                <option value="MRI">MRI</option>
                <option value="Ultrasound">Ultrasound</option>
            </select>
        </div>
        <div class="form-group">
            <label>📅 Imaging Date</label>
            <input type="date" name="imaging_date" required max="<?php echo date('Y-m-d'); ?>">
        </div>
    </div>

    <div class="form-group">
        <label>📝 Imaging Report</label>
        <textarea name="report_text" required placeholder="Write detailed imaging report here..."></textarea>
    </div>

    <div class="form-group">
        <label>📎 Upload File (Optional)</label>
        <div class="file-upload-area" onclick="document.getElementById('file-input').click()">
            <div class="icon">📄</div>
            <p style="color:#666; margin-bottom:10px;">Click to upload file</p>
            <p style="color:#999; font-size:0.85rem;">PDF, JPG, PNG (Max 5MB)</p>
        </div>
        <input type="file" id="file-input" name="document_file" accept=".pdf,.jpg,.jpeg,.png" style="display:none;">
       
    </div>

    <button type="submit" name="upload_imaging" class="btn btn-primary" style="padding:15px 40px; font-size:1.1rem; background:linear-gradient(135deg, #FF6B6B 0%, #C92A2A 100%);">
        📤 Upload Result
    </button>
</form>
</div>

</main>
</div>


    <script>
        // Display file name when selected
        document.getElementById('file-input').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name;
            if(fileName) {
                document.querySelector('.file-upload-area p').textContent = '✅ Selected: ' + fileName;
            }
        });
    </script>
</body>
</html>