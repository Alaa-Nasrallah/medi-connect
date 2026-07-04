<?php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];

// Fetch all visits with details
$all_visits = [];
$query = "SELECT dv.*, u.f_name, u.l_name, f.facility_name
          FROM doctor_visits dv
          JOIN users u ON dv.doctor_id = u.user_id
          JOIN facilities f ON dv.facility_id = f.facility_id
          WHERE dv.patient_id = $patient_id
          ORDER BY dv.visit_date DESC";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $all_visits[] = $row;
}

// Statistics
$total_visits = count($all_visits);
$upcoming_visits = 0;
$past_visits = 0;
$today = date('Y-m-d');

foreach($all_visits as $visit) {
    if($visit['visit_date'] >= $today) {
        $upcoming_visits++;
    } else {
        $past_visits++;
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visits</title>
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
        
        .visit-card { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 25px; border-radius: 15px; margin-bottom: 20px; border-left: 6px solid #4A90E2; transition: all 0.3s ease; }
        .visit-card:hover { transform: translateX(5px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .visit-card.upcoming { border-left-color: #27AE60; background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); }
        
        .visit-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 20px; }
        .doctor-info { display: flex; align-items: center; gap: 12px; }
        .doctor-avatar { width: 50px; height: 50px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; font-weight: bold; }
        .doctor-details h4 { color: #2C3E50; font-size: 1.2rem; margin-bottom: 3px; }
        .doctor-details p { color: #666; font-size: 0.85rem; }
        .visit-date { background: white; padding: 10px 15px; border-radius: 10px; text-align: center; min-width: 100px; }
        .visit-date .day { font-size: 1.5rem; font-weight: 700; color: #4A90E2; }
        .visit-date .month { font-size: 0.85rem; color: #666; }
        
        .visit-details { background: white; padding: 20px; border-radius: 12px; margin-bottom: 12px; }
        .detail-row { display: flex; align-items: start; gap: 12px; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #f0f0f0; }
        .detail-row:last-child { margin-bottom: 0; padding-bottom: 0; border-bottom: none; }
        .detail-icon { font-size: 1.3rem; min-width: 30px; }
        .detail-content { flex: 1; }
        .detail-label { font-size: 0.85rem; color: #666; font-weight: 600; margin-bottom: 3px; }
        .detail-text { color: #2C3E50; line-height: 1.6; font-size: 0.95rem; }
        
        .empty-state { text-align: center; padding: 60px 20px; color: #7f8c8d; }
        .empty-state .icon { font-size: 5rem; opacity: 0.2; margin-bottom: 20px; }
        .empty-state p { font-size: 1.1rem; margin-bottom: 20px; }
        
        .filter-tabs { display: flex; gap: 10px; margin-bottom: 25px; }
        .filter-tab { padding: 10px 20px; background: white; border: 2px solid #e0e0e0; border-radius: 10px; cursor: pointer; transition: all 0.3s ease; font-weight: 600; }
        .filter-tab:hover { border-color: #4A90E2; }
        .filter-tab.active { background: #4A90E2; color: white; border-color: #4A90E2; }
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
        <?php $patient_active_page = 'appointments'; include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="top-bar">
                <h1>📅 Medical Visits</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="icon">📊</div>
                    <h3><?php echo $total_visits; ?></h3>
                    <p>total number of visits</p>
                </div>
              
            </div>

            <div class="card">
                <h3>All Medical Visits</h3>
                
                <div class="filter-tabs">
                    <button class="filter-tab active" onclick="filterVisits('all')">all (<?php echo $total_visits; ?>)</button>
                    
                </div>

                <?php if(count($all_visits) > 0): ?>
                    <div id="visits-container">
                        <?php foreach($all_visits as $visit): 
                            $isUpcoming = $visit['visit_date'] >= $today;
                            $visitClass = $isUpcoming ? 'upcoming' : 'past';
                            
                            // Date formatting
                            $date = new DateTime($visit['visit_date']);
                            $day = $date->format('d');
                            $month = $date->format('M Y');
                        ?>
                            <div class="visit-card <?php echo $visitClass; ?>" data-type="<?php echo $visitClass; ?>">
                                <div class="visit-header">
                                    <div class="doctor-info">
                                        <div class="doctor-avatar">
                                            <?php echo substr($visit['f_name'], 0, 1); ?>
                                        </div>
                                        <div class="doctor-details">
                                            <h4>Dr. <?php echo $visit['f_name'] . ' ' . $visit['l_name']; ?></h4>
                                            <p>🏥 <?php echo $visit['facility_name']; ?></p>
                                        </div>
                                    </div>
                                    <div class="visit-date">
                                        <div class="day"><?php echo $day; ?></div>
                                        <div class="month"><?php echo $month; ?></div>
                                    </div>
                                </div>

                                <div class="visit-details">
                                    <div class="detail-row">
                                        <div class="detail-icon">💬</div>
                                        <div class="detail-content">
                                            <div class="detail-label">Visit Reason</div>
                                            <div class="detail-text"><?php echo $visit['reason']; ?></div>
                                        </div>
                                    </div>

                                    <?php if(!empty($visit['diagnosis'])): ?>
                                    <div class="detail-row">
                                        <div class="detail-icon">🩺</div>
                                        <div class="detail-content">
                                            <div class="detail-label">Diagnosis</div>
                                            <div class="detail-text"><?php echo $visit['diagnosis']; ?></div>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <?php if(!empty($visit['notes'])): ?>
                                    <div class="detail-row">
                                        <div class="detail-icon">📝</div>
                                        <div class="detail-content">
                                            <div class="detail-label">Doctor's Notes</div>
                                            <div class="detail-text"><?php echo $visit['notes']; ?></div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">📅</div>
                        <p>No medical visits recorded</p>
                        <p style="font-size: 0.9rem; color: #999;">Your medical visit history and doctor's notes will appear here</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <script>
        function filterVisits(type) {
            const tabs = document.querySelectorAll('.filter-tab');
            const visits = document.querySelectorAll('.visit-card');
            
            // Update active tab
            tabs.forEach(tab => tab.classList.remove('active'));
            event.target.classList.add('active');
            
            // Filter visits
            visits.forEach(visit => {
                if(type === 'all') {
                    visit.style.display = 'block';
                } else {
                    if(visit.dataset.type === type) {
                        visit.style.display = 'block';
                    } else {
                        visit.style.display = 'none';
                    }
                }
            });
        }
    </script>

</body>
</html>