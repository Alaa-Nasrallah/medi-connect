<?php
session_start();
include '../includes/config.php';

// Check login
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];

// Handle delete
if(isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    mysqli_query($conn, "DELETE FROM lab_results WHERE record_id = $delete_id");
    mysqli_query($conn, "DELETE FROM imaging_results WHERE record_id = $delete_id");
    mysqli_query($conn, "DELETE FROM medical_records WHERE record_id = $delete_id AND patient_id = $patient_id");
    header('Location: medical-records.php');
    exit();
}

// Filters
$date_filter = isset($_GET['date']) ? mysqli_real_escape_string($conn, $_GET['date']) : '';
$type_filter = isset($_GET['type']) ? mysqli_real_escape_string($conn, $_GET['type']) : '';

// Fetch Medical Records
$records = [];

// Lab Results
$where_lab = "mr.patient_id = $patient_id AND mr.record_type = 'LAB'";
if($date_filter) {
    $where_lab .= " AND DATE(lr.text_date) = '$date_filter'";
}

if(!$type_filter || $type_filter == 'LAB') {
    $query = "SELECT 
                mr.record_id,
                mr.record_type,
                f.facility_name,
                lr.test_name,
                lr.test_result,
                lr.normal_range,
                lr.text_date as record_date,
                lr.image_path
              FROM medical_records mr
              LEFT JOIN facilities f ON mr.facility_id = f.facility_id
              LEFT JOIN lab_results lr ON mr.record_id = lr.record_id
              WHERE $where_lab
              AND lr.test_name IS NOT NULL
              AND lr.text_date IS NOT NULL
              ORDER BY lr.text_date DESC";

    $result = mysqli_query($conn, $query);
    if($result) {
        while($row = mysqli_fetch_assoc($result)) {
            $records[] = $row;
        }
    }
}

// Imaging Results
$where_image = "mr.patient_id = $patient_id AND mr.record_type = 'Image'";
if($date_filter) {
    $where_image .= " AND DATE(ir.imaging_date) = '$date_filter'";
}

if(!$type_filter || $type_filter == 'Image') {
    $query = "SELECT 
                mr.record_id,
                mr.record_type,
                f.facility_name,
                ir.imaging_type,
                ir.report_text,
                ir.imaging_date as record_date,
                ir.image_path
              FROM medical_records mr
              LEFT JOIN facilities f ON mr.facility_id = f.facility_id
              LEFT JOIN imaging_results ir ON mr.record_id = ir.record_id
              WHERE $where_image
              AND ir.imaging_type IS NOT NULL
              AND ir.imaging_date IS NOT NULL
              ORDER BY ir.imaging_date DESC";

    $result = mysqli_query($conn, $query);
    if($result) {
        while($row = mysqli_fetch_assoc($result)) {
            $records[] = $row;
        }
    }
}

// Sort records by date
if(count($records) > 0) {
    usort($records, function($a, $b) {
        $date_a = strtotime($a['record_date'] ?? '1970-01-01');
        $date_b = strtotime($b['record_date'] ?? '1970-01-01');
        return $date_b - $date_a;
    });
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medical Records</title>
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
        .filters-bar { background: white; padding: 20px; border-radius: 15px; margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .filters-bar form { display: flex; gap: 15px; align-items: end; flex-wrap: wrap; }
        .filter-group { flex: 1; min-width: 200px; }
        .filter-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; font-size: 0.9rem; }
        .filter-group input, .filter-group select { width: 100%; padding: 10px 15px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 0.95rem; }
        .filter-btn { padding: 10px 25px; background: #4A90E2; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .filter-btn:hover { background: #357ABD; }
        .timeline { position: relative; padding-right: 40px; }
        .timeline::before { content: ''; position: absolute; right: 0; top: 0; bottom: 0; width: 3px; background: linear-gradient(180deg, #4A90E2 0%, #50C878 100%); }
        .timeline-item { position: relative; margin-bottom: 30px; background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: all 0.3s ease; }
        .timeline-item:hover { box-shadow: 0 5px 20px rgba(0,0,0,0.1); transform: translateX(5px); }
        .timeline-item::before { content: ''; position: absolute; right: -47px; top: 30px; width: 15px; height: 15px; background: white; border: 3px solid #4A90E2; border-radius: 50%; }
        .record-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .record-header-left { display: flex; align-items: center; gap: 10px; }
        .record-type { display: inline-block; padding: 6px 15px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .record-type.lab { background: #e3f2fd; color: #1976d2; }
        .record-type.image { background: #f3e5f5; color: #7b1fa2; }
        .record-header-right { display: flex; align-items: center; gap: 10px; }
        .record-date { color: #666; font-size: 0.9rem; }
        .delete-btn { background: #E74C3C; color: white; padding: 6px 15px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; font-weight: 600; transition: all 0.3s ease; }
        .delete-btn:hover { background: #c0392b; }
        .record-facility { color: #4A90E2; font-weight: 600; margin-bottom: 15px; display: flex; align-items: center; gap: 8px; }
        .record-content { padding: 15px; background: #f8f9fa; border-radius: 10px; margin-top: 15px; }
        .test-result { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e0e0e0; }
        .test-result:last-child { border-bottom: none; }
        .test-name { font-weight: 600; color: #2C3E50; }
        .test-value { color: #27AE60; font-weight: 600; }
        .test-range { color: #7f8c8d; font-size: 0.85rem; }
        .empty-state { text-align: center; padding: 60px 20px; color: #7f8c8d; background: white; border-radius: 15px; }
        .empty-state .icon { font-size: 5rem; opacity: 0.3; margin-bottom: 20px; }
        .view-image-btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; background: linear-gradient(135deg, #7b1fa2 0%, #9c27b0 100%); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 0.95rem; transition: all 0.3s ease; margin-top: 10px; }
        .view-image-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(123, 31, 162, 0.3); }
        .lightbox { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 9999; align-items: center; justify-content: center; }
        .lightbox.active { display: flex; }
        .lightbox-content { position: relative; max-width: 90%; max-height: 90%; animation: zoomIn 0.3s ease; }
        @keyframes zoomIn { from { transform: scale(0.5); opacity: 0; } to { transform: scale(1); opacity: 1; } }
        .lightbox-content img { max-width: 100%; max-height: 90vh; border-radius: 10px; box-shadow: 0 10px 50px rgba(0,0,0,0.5); }
        .lightbox-close { position: absolute; top: -40px; left: 0; background: #E74C3C; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 1rem; font-weight: 600; }
        .lightbox-close:hover { background: #c0392b; }
        .lightbox-caption { position: absolute; bottom: -40px; left: 0; right: 0; text-align: center; color: white; font-size: 1rem; font-weight: 600; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php $patient_active_page = 'medical-records'; include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="top-bar">
                <h1>📋 Medical Records</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <div class="filters-bar">
                <form method="GET" action="">
                    <div class="filter-group">
                        <label>📅 Date</label>
                        <input type="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
                    </div>
                    <div class="filter-group">
                        <label>📁 Type of records</label>
                        <select name="type">
                            <option value="">All Types</option>
                            <option value="LAB" <?php echo $type_filter == 'LAB' ? 'selected' : ''; ?>>Lab Tests</option>
                            <option value="Image" <?php echo $type_filter == 'Image' ? 'selected' : ''; ?>>Images Tests</option>
                        </select>
                    </div>
                    <button type="submit" class="filter-btn">🔍 Search</button>
                    <?php if($date_filter || $type_filter): ?>
                        <a href="medical-records.php" class="filter-btn" style="background: #95a5a6; text-decoration: none;">Clear Filter</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="timeline">
                <?php if(count($records) > 0): ?>
                    <?php foreach($records as $record): ?>
                        <div class="timeline-item">
                            <div class="record-header">
                                <div class="record-header-left">
                                    <span class="record-type <?php echo $record['record_type'] == 'LAB' ? 'lab' : 'image'; ?>">
                                        <?php 
                                        if($record['record_type'] == 'LAB') echo '🧪 Lab Test';
                                        elseif($record['record_type'] == 'Image') echo '📷 Medical Imaging';
                                        ?>
                                    </span>
                                </div>
                                <div class="record-header-right">
                                    <span class="record-date">📅 <?php echo htmlspecialchars($record['record_date']); ?></span>
                                    <a href="?delete_id=<?php echo $record['record_id']; ?>" 
                                       class="delete-btn"
                                       onclick="return confirm('Are you sure you want to delete this record?')">
                                        🗑️ Delete
                                    </a>
                                </div>
                            </div>

                            <div class="record-facility">
                                <span>🏥</span>
                                <span><?php echo htmlspecialchars($record['facility_name'] ?? ''); ?></span>
                            </div>

                            <?php if($record['record_type'] == 'LAB'): ?>
                                <div class="record-content">
                                    <div class="test-result">
                                        <div>
                                            <div class="test-name"><?php echo htmlspecialchars($record['test_name']); ?></div>
                                            <div class="test-range">Normal Range: <?php echo htmlspecialchars($record['normal_range']); ?></div>
                                        </div>
                                        <div class="test-value"><?php echo htmlspecialchars($record['test_result']); ?></div>
                                    </div>
                                    <?php
                                    if(!empty($record['image_path'])):
                                        $lab_image_path = '../' . $record['image_path'];
                                        if(file_exists($lab_image_path)):
                                            $is_pdf = strtolower(pathinfo($lab_image_path, PATHINFO_EXTENSION)) == 'pdf';
                                    ?>
                                        <button class="view-image-btn" style="background: linear-gradient(135deg, #1976d2 0%, #2196f3 100%);" onclick="<?php echo $is_pdf ? "window.open('" . htmlspecialchars($lab_image_path, ENT_QUOTES) . "', '_blank')" : "openLightbox('" . htmlspecialchars($lab_image_path, ENT_QUOTES) . "', '" . htmlspecialchars($record['test_name'], ENT_QUOTES) . "')"; ?>">
                                            <?php echo $is_pdf ? '📄 View PDF' : '📷 View Image'; ?> Test
                                        </button>
                                    <?php endif; endif; ?>
                                </div>
                            <?php elseif($record['record_type'] == 'Image'): ?>
                                <div class="record-content">
                                    <div class="test-name" style="margin-bottom: 10px;">
                                        📷 <?php echo htmlspecialchars($record['imaging_type']); ?>
                                    </div>
                                    <?php if(!empty($record['report_text'])): ?>
                                        <p style="color: #666; line-height: 1.6;">
                                            <?php echo htmlspecialchars($record['report_text']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php
                                    $image_path = '../assets/images/mri-sample.jpg';
                                    $is_pdf = false;
                                    if(!empty($record['image_path'])) {
                                        $imaging_path = '../' . $record['image_path'];
                                        if(file_exists($imaging_path)) {
                                            $image_path = $imaging_path;
                                            $is_pdf = strtolower(pathinfo($image_path, PATHINFO_EXTENSION)) == 'pdf';
                                        }
                                    }
                                    ?>
                                    <button class="view-image-btn" onclick="<?php echo $is_pdf ? "window.open('" . htmlspecialchars($image_path, ENT_QUOTES) . "', '_blank')" : "openLightbox('" . htmlspecialchars($image_path, ENT_QUOTES) . "', '" . htmlspecialchars($record['imaging_type'], ENT_QUOTES) . "')"; ?>">
                                        <?php echo $is_pdf ? '📄 View PDF' : '📷 View Image'; ?> <?php echo htmlspecialchars($record['imaging_type']); ?>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">📋</div>
                        <h3>No Medical Records</h3>
                        <p>Start uploading your medical records or wait for your doctor to upload them.</p>
                        <a href="upload-document.php" class="btn btn-primary" style="margin-top: 20px; display: inline-block; padding: 12px 30px; text-decoration: none; background: #4A90E2; color: white; border-radius: 8px;">
                            📤 Upload New Document
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <div class="lightbox" id="lightbox" onclick="closeLightbox()">
        <div class="lightbox-content" onclick="event.stopPropagation()">
            <button class="lightbox-close" onclick="closeLightbox()">✕ Close</button>
            <img id="lightbox-image" src="" alt="Medical Image">
            <div class="lightbox-caption" id="lightbox-caption"></div>
        </div>
    </div>

    <script>
        function openLightbox(imagePath, imageType) {
            if(imagePath.toLowerCase().endsWith('.pdf')) {
                window.open(imagePath, '_blank');
                return;
            }
            const lightbox = document.getElementById('lightbox');
            document.getElementById('lightbox-image').src = imagePath;
            document.getElementById('lightbox-caption').textContent = imageType;
            lightbox.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeLightbox() {
            document.getElementById('lightbox').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        document.addEventListener('keydown', function(e) {
            if(e.key === 'Escape') closeLightbox();
        });
    </script>
</body>
</html>