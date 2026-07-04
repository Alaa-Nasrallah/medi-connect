<?php
session_start();
include '../includes/config.php';

// التحقق من تسجيل الدخول
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];
$success = '';
$error = '';

// جلب المنشآت الطبية
$facilities = [];
$query = "SELECT * FROM facilities ORDER BY facility_name";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $facilities[] = $row;
}

        // رفع مستند
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_document'])) {
    $record_type = mysqli_real_escape_string($conn, $_POST['record_type']);
    $facility_id = intval($_POST['facility_id'] ?? 0);
    // Facility is optional — personal uploads use NULL so they still appear in AI analysis.
    $facility_sql = $facility_id > 0 ? (string) $facility_id : 'NULL';
    
    // الحصول على آخر record_id
    $get_last = "SELECT MAX(record_id) as max_id FROM medical_records";
    $result = mysqli_query($conn, $get_last);
    $row = mysqli_fetch_assoc($result);
    $new_record_id = ($row['max_id'] ?? 0) + 1;
    
    // إنشاء السجل الطبي الرئيسي
    $query = "INSERT INTO medical_records (record_id, patient_id, facility_id, record_type) 
              VALUES ($new_record_id, $patient_id, $facility_sql, '$record_type')";
    
    if(mysqli_query($conn, $query)) {
        $inserted = true;
        
        // حسب نوع السجل
        if($record_type == 'LAB') {
            // تحليل مخبري
            
            // معالجة رفع صورة التحليل
            $lab_image_path = NULL;
            if(isset($_FILES['lab_image']) && $_FILES['lab_image']['error'] == 0) {
                $upload_dir = '../uploads/lab_results/';
                
                // إنشاء المجلد إذا لم يكن موجود
                if(!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['lab_image']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
                
                if(in_array($file_extension, $allowed_extensions)) {
                    $new_filename = 'lab_' . $patient_id . '_' . time() . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    if(move_uploaded_file($_FILES['lab_image']['tmp_name'], $upload_path)) {
    $lab_image_path = 'uploads/lab_results/' . $new_filename;
}
                }
            }
            
            // إذا رفع صورة، خلّي البيانات اختيارية
            $test_name = !empty($_POST['test_name']) ? mysqli_real_escape_string($conn, $_POST['test_name']) : 'Laboratory Test';
            $test_result = !empty($_POST['test_result']) ? mysqli_real_escape_string($conn, $_POST['test_result']) : 'view image for result';
            $normal_range = !empty($_POST['normal_range']) ? mysqli_real_escape_string($conn, $_POST['normal_range']) : '-';
            $test_date = !empty($_POST['test_date']) ? mysqli_real_escape_string($conn, $_POST['test_date']) : date('Y-m-d');
            
            // الحصول على آخر result_id
            $get_last = "SELECT MAX(result_id) as max_id FROM lab_results";
            $result = mysqli_query($conn, $get_last);
            $row = mysqli_fetch_assoc($result);
            $new_result_id = ($row['max_id'] ?? 0) + 1;
            
            $lab_image_sql = $lab_image_path ? "'$lab_image_path'" : 'NULL';
            
            $query = "INSERT INTO lab_results (result_id, record_id, test_name, test_result, normal_range, text_date, image_path) 
                      VALUES ($new_result_id, $new_record_id, '$test_name', '$test_result', '$normal_range', '$test_date', $lab_image_sql)";
            
            if(mysqli_query($conn, $query)) {
                if($lab_image_path) {
                    $success = '✅The result has been uploaded successfully! ';
                } else {
                    $success = '✅The result has been uploaded successfully!  ';
                }
            } else {
                $error = '❌ An error occurred while saving the lab result: ' . mysqli_error($conn);
            }
            
            
        } elseif($record_type == 'Image') {
            // أشعة / صورة طبية
            $imaging_type = mysqli_real_escape_string($conn, $_POST['imaging_type']);
            $report_text = mysqli_real_escape_string($conn, $_POST['report_text']);
            $imaging_date = mysqli_real_escape_string($conn, $_POST['imaging_date']);
            
            // معالجة رفع الصورة
            $image_path = NULL;
            if(isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
                $upload_dir = '../uploads/imaging/';
                
                // إنشاء المجلد إذا لم يكن موجود
                if(!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
                
                if(in_array($file_extension, $allowed_extensions)) {
                    $new_filename = 'img_' . $patient_id . '_' . time() . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                  if(move_uploaded_file($_FILES['image_file']['tmp_name'], $upload_path)) {
    $image_path = 'uploads/imaging/' . $new_filename;
}
                }
            }
            
            // الحصول على آخر imaging_id
            $get_last = "SELECT MAX(imaging_id) as max_id FROM imaging_results";
            $result = mysqli_query($conn, $get_last);
            $row = mysqli_fetch_assoc($result);
            $new_imaging_id = ($row['max_id'] ?? 0) + 1;
            
            $image_path_sql = $image_path ? "'$image_path'" : 'NULL';
            
            $query = "INSERT INTO imaging_results (imaging_id, record_id, imaging_type, report_text, imaging_date, image_path) 
                      VALUES ($new_imaging_id, $new_record_id, '$imaging_type', '$report_text', '$imaging_date', $image_path_sql)";
            
            if(mysqli_query($conn, $query)) {
                $success = '✅The imaging result has been uploaded successfully!';
            } else {
                $error = '❌ An error occurred while saving the imaging result: ' . mysqli_error($conn);
            }
        }
    } else {
        $error = '❌ An error occurred: ' . mysqli_error($conn);
    }
}

// جلب آخر المستندات المرفوعة
$recent_uploads = [];
$query = "SELECT mr.record_id, mr.record_type, f.facility_name,
          CASE 
            WHEN mr.record_type = 'LAB' THEN lr.test_name
            WHEN mr.record_type = 'Image' THEN ir.imaging_type
          END as title,
          CASE 
            WHEN mr.record_type = 'LAB' THEN lr.text_date
            WHEN mr.record_type = 'Image' THEN ir.imaging_date
          END as upload_date
          FROM medical_records mr
          LEFT JOIN facilities f ON mr.facility_id = f.facility_id
          LEFT JOIN lab_results lr ON mr.record_id = lr.record_id AND mr.record_type = 'LAB'
          LEFT JOIN imaging_results ir ON mr.record_id = ir.record_id AND mr.record_type = 'Image'
          WHERE mr.patient_id = $patient_id
          ORDER BY mr.record_id DESC
          LIMIT 10";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    if(!empty($row['title']) && !empty($row['upload_date'])) {
        $recent_uploads[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Medical Document</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .dashboard-container {
            display: flex;
            min-height: 100vh;
            background: #f5f7fa;
        }
        .sidebar {
            width: 280px;
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        .sidebar-header {
            padding: 25px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .sidebar-header h2 {
            font-size: 1.3rem;
            margin-bottom: 5px;
        }
        .sidebar-header p {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .sidebar-menu {
            padding: 20px 0;
        }
        .menu-item {
            padding: 15px 25px;
            color: #333;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        .menu-item:hover,
        .menu-item.active {
            background: #f0f4ff;
            color: #4A90E2;
            border-left-color: #4A90E2;
        }
        .menu-item .icon {
            font-size: 1.3rem;
        }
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
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 2px solid #c3e6cb;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 2px solid #f5c6cb;
        }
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
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 0.95rem;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: inherit;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #4A90E2;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1);
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        .btn-primary {
            padding: 15px 40px;
            font-size: 1.1rem;
            background: linear-gradient(135deg, #4A90E2 0%, #357ABD 100%);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(74, 144, 226, 0.3);
        }
        .record-type-selector {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        .type-option {
            padding: 20px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }
        .type-option:hover {
            border-color: #4A90E2;
            background: #f0f8ff;
        }
        .type-option.active {
            border-color: #4A90E2;
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
        }
        .type-option input[type="radio"] {
            display: none;
        }
        .type-option .icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .type-option .label {
            font-weight: 600;
            color: #2C3E50;
        }
        .upload-section {
            display: none;
        }
        .upload-section.active {
            display: block;
        }
        .file-upload-area {
            border: 2px dashed #4A90E2;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            background: #f8f9fa;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .file-upload-area:hover {
            background: #e9ecef;
            border-color: #357ABD;
        }
        .file-upload-area .icon {
            font-size: 3rem;
            color: #4A90E2;
            margin-bottom: 10px;
        }
        .recent-uploads {
            margin-top: 20px;
        }
        .upload-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .upload-item .type-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .upload-item .type-badge.lab {
            background: #e3f2fd;
            color: #1976d2;
        }
        .upload-item .type-badge.image {
            background: #f3e5f5;
            color: #7b1fa2;
        }
        .info-box {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .info-box h4 {
            color: #856404;
            margin-bottom: 10px;
        }
        .info-box ul {
            margin: 0;
            padding-left: 20px;
            color: #856404;
        }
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
        <!-- Sidebar -->
        <?php $patient_active_page = 'upload-document'; include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <h1>📤 Upload Medical Document</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="card">
                <h3>Add New Medical Record</h3>
                <form method="POST" action="" enctype="multipart/form-data">
                    <!-- اختيار نوع السجل -->
                    <div class="record-type-selector">
                        <label class="type-option" onclick="selectType('LAB')">
                            <input type="radio" name="record_type" value="LAB" required>
                            <div class="icon">🧪</div>
                            <div class="label">Lab Test</div>
                        </label>
                        <label class="type-option" onclick="selectType('Image')">
                            <input type="radio" name="record_type" value="Image" required>
                            <div class="icon">📷</div>
                            <div class="label">  Medical Imaging</div>
                        </label>
                    </div>

                    <!-- General information -->
                    <div class="form-group">
                        <label>🏥 Medical Facility <span style="font-weight:normal;color:#888;">(optional)</span></label>
                        <select name="facility_id">
                            <option value="">Personal upload (no facility)</option>
                            <?php foreach($facilities as $facility): ?>
                                <option value="<?php echo $facility['facility_id']; ?>">
                                    <?php echo htmlspecialchars($facility['facility_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Lab test section -->
                    <div id="lab-section" class="upload-section">
                        <h4 style="color: #1976d2; margin-bottom: 15px;">🧪 Lab Test Data</h4>
                        
                     
                        <div class="form-group">
                            <label>📷 Upload Test Image (Optional - replaces manual data entry)</label>
                            <div class="file-upload-area" onclick="document.getElementById('lab_image').click()">
                                <div class="icon">📁</div>
                                <p>Click to upload test image</p>
                                <p style="font-size: 0.85rem; color: #666;">JPG, PNG, PDF - up to 5 MB</p>
                                <p style="font-size: 0.8rem; color: #1976d2; margin-top: 5px;">💡 If you upload an image, you can leave the other fields empty</p>
                            </div>
                            <input type="file" id="lab_image" name="lab_image" accept="image/*,.pdf" style="display: none;" onchange="updateLabFileName(this)">
                            <p id="lab-file-name" style="margin-top: 10px; color: #4A90E2; font-weight: 600;"></p>
                        </div>

                        <div style="text-align: center; margin: 20px 0; color: #999;">
                            <span style="background: #f8f9fa; padding: 5px 15px; border-radius: 20px;">Or enter data manually ⬇️</span>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Test Name</label>
                                <input type="text" name="test_name" placeholder="Example: Blood Sugar Test">
                            </div>
                            <div class="form-group">
                                <label>📅 Test Date</label>
                                <input type="date" name="test_date" max="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Result</label>
                                <input type="text" name="test_result" placeholder="Example: 110 mg/dL">
                            </div>
                            <div class="form-group">
                                <label>Normal Range</label>
                                <input type="text" name="normal_range" placeholder="Example: 70-120 mg/dL">
                            </div>
                        </div>
                    </div>

                    <!-- قسم الأشعة -->
                    <div id="image-section" class="upload-section">
                        <h4 style="color: #7b1fa2; margin-bottom: 15px;">📷 Medical Imaging Data</h4>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Imaging Type</label>
                                <input type="text" name="imaging_type" placeholder="Example: MRI Brain, X-Ray Chest">
                            </div>
                            <div class="form-group">
                                <label>📅 Imaging Date</label>
                                <input type="date" name="imaging_date" max="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Imaging Report</label>
                            <textarea name="report_text" placeholder="Write imaging report or notes..."></textarea>
                        </div>

                        <div class="form-group">
                            <label>📷 Upload Imaging (Optional)</label>
                            <div class="file-upload-area" onclick="document.getElementById('image_file').click()">
                                <div class="icon">📁</div>
                                <p>Click to choose file</p>
                                <p style="font-size: 0.85rem; color: #666;">JPG, PNG, PDF - up to 5 MB</p>
                            </div>
                            <input type="file" id="image_file" name="image_file" accept="image/*,.pdf" style="display: none;" onchange="updateFileName(this)">
                            <p id="file-name" style="margin-top: 10px; color: #4A90E2; font-weight: 600;"></p>
                        </div>
                    </div>

                    <button type="submit" name="upload_document" class="btn-primary">
                     upload document ✅
                    </button>
                </form>
            </div>

       

        </main>
    </div>

    <script>
        function selectType(type) {
            // إزالة active من جميع الخيارات
            document.querySelectorAll('.type-option').forEach(opt => {
                opt.classList.remove('active');
            });
            
            // إضافة active للخيار المحدد
            event.currentTarget.classList.add('active');
            
            // إخفاء جميع الأقسام
            document.querySelectorAll('.upload-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // إظهار القسم المناسب
            if(type === 'LAB') {
                document.getElementById('lab-section').classList.add('active');
                // جعل حقول التحليل مطلوبة
                
                // إلغاء طلب حقول الأشعة
                document.querySelector('input[name="imaging_type"]').required = false;
                document.querySelector('input[name="imaging_date"]').required = false;
            } else if(type === 'Image') {
                document.getElementById('image-section').classList.add('active');
                // جعل حقول الأشعة مطلوبة
                document.querySelector('input[name="imaging_type"]').required = true;
                document.querySelector('input[name="imaging_date"]').required = true;
                // إلغاء طلب حقول التحليل
                document.querySelector('input[name="test_name"]').required = false;
                document.querySelector('input[name="test_date"]').required = false;
                document.querySelector('input[name="test_result"]').required = false;
                document.querySelector('input[name="normal_range"]').required = false;
            }
        }

        function updateFileName(input) {
            const fileName = input.files[0] ? input.files[0].name : '';
            document.getElementById('file-name').textContent = fileName ? '✅ Selected : ' + fileName : '';
        }

        function updateLabFileName(input) {
            const fileName = input.files[0] ? input.files[0].name : '';
            document.getElementById('lab-file-name').textContent = fileName ? '✅ Selected: ' + fileName : '';
        }
    </script>

</body>
</html>