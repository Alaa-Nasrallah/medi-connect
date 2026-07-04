<?php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    header('Location: ../login.php');
    exit();
}

$doctor_id   = $_SESSION['user_id'];
$doctor_name = $_SESSION['user_name'];

// ==================== جلب المرضى الذين أعطوا صلاحية ====================
$patients = [];

$query = "  SELECT 
    u.user_id,
    u.f_name,
    u.l_name,
    u.email,
    MAX(ap.permission_type) AS permission_type,

    (SELECT COUNT(*) 
     FROM doctor_visits 
     WHERE patient_id = u.user_id 
     AND doctor_id = $doctor_id) AS visit_count,

    (SELECT MAX(visit_date) 
     FROM doctor_visits 
     WHERE patient_id = u.user_id 
     AND doctor_id = $doctor_id) AS last_visit,

    (SELECT COUNT(*) 
     FROM medical_records 
     WHERE patient_id = u.user_id) AS records_count,

    (SELECT COUNT(*) 
     FROM medications 
     WHERE patient_id = u.user_id 
     AND (end_date IS NULL OR end_date >= CURDATE())) AS active_meds
             
FROM access_permissions ap
JOIN users u ON ap.patient_id = u.user_id
WHERE ap.viewer_user_id = $doctor_id
GROUP BY u.user_id
ORDER BY last_visit DESC
";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $patients[] = $row;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>مرضاي</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
  .dashboard-container { display: flex; min-height: 100vh; background: #f5f7fa; }
        .sidebar { width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 25px 20px; background: linear-gradient(135deg, #50C878 0%, #27AE60 100%); color: white; }
        .sidebar-header h2 { font-size: 1.3rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.9rem; opacity: 0.9; }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { padding: 15px 25px; color: #333; text-decoration: none; display: flex; align-items: center; gap: 12px; transition: all 0.3s ease; border-right: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: #e8f5e9; color: #27AE60; border-right-color: #27AE60; }
        .menu-item .icon { font-size: 1.3rem; }
        .main-content { margin-right: 280px; flex: 1; padding: 30px; }
        .top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
        .logout-btn { background: #E74C3C; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; transition: all 0.3s ease; }
        .logout-btn:hover { background: #c0392b; }
        .patients-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px; }
        .patient-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: all 0.3s ease; border-right: 5px solid #27AE60; }
        .patient-card:hover { transform: translateY(-5px); box-shadow: 0 5px 20px rgba(0,0,0,0.15); }
        .patient-header { display: flex; align-items: center; gap: 15px; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .patient-avatar { width: 60px; height: 60px; background: linear-gradient(135deg, #50C878 0%, #27AE60 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: white; }
        .patient-info h3 { color: #2C3E50; font-size: 1.2rem; margin-bottom: 5px; }
        .patient-info p { color: #7f8c8d; font-size: 0.9rem; }
        .patient-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 15px; }
        .stat-item { text-align: center; padding: 10px; background: #f8f9fa; border-radius: 8px; }
        .stat-item .number { font-size: 1.5rem; font-weight: 700; color: #27AE60; }
        .stat-item .label { font-size: 0.8rem; color: #7f8c8d; }
        .patient-actions { display: flex; gap: 10px; }
        .btn-view { flex: 1; padding: 10px; background: #27AE60; color: white; text-align: center; border-radius: 8px; text-decoration: none; font-weight: 600; transition: all 0.3s ease; }
        .btn-view:hover { background: #229954; }
        .empty-state { text-align: center; padding: 60px 20px; color: #7f8c8d; background: white; border-radius: 15px; }
        .empty-state .icon { font-size: 5rem; opacity: 0.3; margin-bottom: 20px; }
         #google_translate_element {
            position: fixed;
            top: 10px;
            right: 10px;
            z-index: 9999;
            background: #fff;
            padding: 5px 10px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);}
    </style>
</head>
<body>
    <div id="google_translate_element"></div>

<script type="text/javascript">
function googleTranslateElementInit() {
  new google.translate.TranslateElement(
    {
      pageLanguage: 'ar',
      includedLanguages: 'ar,en',
      layout: google.translate.TranslateElement.InlineLayout.SIMPLE
    },
    'google_translate_element'
  );
}
</script>
<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>


<div class="dashboard-container">
        <?php $doctor_active_page = 'patient-records'; include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">
         <div class="top-bar">
        <h1>👥 مرضاي (<?php echo count($patients); ?>)</h1>
            <a href="../logout.php" class="logout-btn">تسجيل الخروج</a>
             </div>
        <?php if(count($patients) > 0): ?>
            <div class="patients-grid">
                <?php foreach($patients as $p): ?>
                    <div class="patient-card">

                        <div class="patient-header">
                            <div class="patient-avatar">👤</div>
                            <div>
                                <h3><?php echo $p['f_name'].' '.$p['l_name']; ?></h3>
                                <p>📧 <?php echo $p['email']; ?></p>
                                <p>
                                    🔐 الصلاحية:
                                    <strong>
                                        <?php echo $p['permission_type'] == 'write'
                                            ? 'قراءة وكتابة'
                                            : 'قراءة فقط'; ?>
                                    </strong>
                                </p>
                            </div>
                        </div>

                        <div class="patient-stats">
                            <div class="stat-item">
                                <div class="number"><?php echo $p['visit_count']; ?></div>
                                <div class="label">زيارة</div>
                            </div>
                            <div class="stat-item">
                                <div class="number"><?php echo $p['records_count']; ?></div>
                                <div class="label">سجل</div>
                            </div>
                            <div class="stat-item">
                                <div class="number"><?php echo $p['active_meds']; ?></div>
                                <div class="label">دواء</div>
                            </div>
                        </div>

                        <?php if($p['last_visit']): ?>
                            <p style="color:#777;">📅 آخر زيارة: <?php echo $p['last_visit']; ?></p>
                        <?php endif; ?>

                        <a class="patient-actions"
                           href="patient-records.php?patient_id=<?php echo $p['user_id']; ?>">
                            📋 عرض السجلات
                        </a>
                    </div>
               
            </div>
             <?php endforeach; ?>
                        </div>
        <?php else: ?>
            <div class="empty-state">
                  <div class="icon">👥</div>
                <h2>❌ لا يوجد مرضى</h2>
                <p>لم يمنحك أي مريض صلاحية الوصول بعد</p>
            </div>
        <?php endif; ?>

    </main>

</div>

</body>
</html>
