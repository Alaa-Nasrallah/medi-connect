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
    <link rel="stylesheet" href="../assests/css/style.css">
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

<?php
session_start();
include '../includes/config.php';
include '../includes/ai-functions.php';

// Check login and doctor permissions
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    header('Location: ../login.php');
    exit();
}

$doctor_id = $_SESSION['user_id'];
$doctor_name = $_SESSION['user_name'];

// Get list of doctor's patients for context
$patients = [];
$query = "SELECT u.user_id, u.f_name, u.l_name, u.email 
          FROM users u 
          JOIN doctor_patients dp ON u.user_id = dp.patient_id 
          WHERE dp.doctor_id = $doctor_id
          ORDER BY u.f_name";
$result = mysqli_query($conn, $query);
while ($row = mysqli_fetch_assoc($result)) {
    $patients[] = $row;
}

$selected_patient = intval($_GET['patient_id'] ?? 0);
$patient_context = '';
if ($selected_patient > 0) {
    $patient_context = build_patient_context($conn, $selected_patient);
}

// Check if AI is available
$ai_available = ollama_is_available();
$fallback_active = defined('AI_FALLBACK_MODE') && AI_FALLBACK_MODE && !$ai_available;
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Medical Assistant - Medi-Connect</title>
    <link rel="stylesheet" href="../assests/css/style.css">
    <link rel="stylesheet" href="../assests/css/ai-chat.css">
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
            z-index: 10;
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
            transform: translateY(-2px);
        }
        .patient-selector {
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .patient-selector label {
            font-weight: 600;
            color: #2c3e50;
            display: block;
            margin-bottom: 10px;
        }
        .patient-selector select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            background: white;
        }
        .patient-context-preview {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 0.85rem;
            color: #555;
            max-height: 150px;
            overflow-y: auto;
            white-space: pre-wrap;
        }
        .page-description {
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .page-description p {
            color: #555;
            line-height: 1.6;
        }
        @media (max-width: 768px) {
            .sidebar { width: 0; display: none; }
            .main-content { margin-left: 0; padding: 15px; }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>🏥 Medi-Connect</h2>
                <p>Dr. <?php echo $doctor_name; ?></p>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item">
                    <span class="icon">📊</span><span>Dashboard</span>
                </a>
                <a href="patient-records.php" class="menu-item">
                    <span class="icon">📋</span><span>Patient Records</span>
                </a>
                <a href="add-notes.php" class="menu-item">
                    <span class="icon">📝</span><span>Add Notes</span>
                </a>
                <a href="ai-assistant.php" class="menu-item active">
                    <span class="icon">🤖</span><span>AI Assistant</span>
                </a>

                <a href="profile.php" class="menu-item">
                    <span class="icon">👤</span><span>Profile</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="top-bar">
                <h1>🤖 AI Medical Assistant</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <div class="page-description">
                <p>Use AI to assist with differential diagnoses, analyze patient cases, check drug interactions, and get evidence-based medical insights. Select a patient below to include their medical records in the context.</p>
            </div>

            <!-- Patient Selector -->
            <div class="patient-selector">
                <label for="patient-select">👥 Select Patient (Optional - for patient-specific analysis)</label>
                <select id="patient-select" onchange="window.location.href='?patient_id='+this.value">
                    <option value="0">-- General Medical Query (No Patient Context) --</option>
                    <?php foreach ($patients as $p): ?>
                    <option value="<?php echo $p['user_id']; ?>" <?php echo ($selected_patient == $p['user_id']) ? 'selected' : ''; ?>>
                        <?php echo $p['f_name'] . ' ' . $p['l_name'] . ' (' . $p['email'] . ')'; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($patient_context): ?>
                <div class="patient-context-preview">
                    <strong>Patient Context Loaded:</strong><br>
                    <?php echo nl2br(htmlspecialchars(substr($patient_context, 0, 500))) . (strlen($patient_context) > 500 ? '...' : ''); ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if (!$ai_available && !$fallback_active): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 20px; border-radius: 12px; margin-bottom: 20px; text-align: center;">
                <h3>⚠️ AI Service Unavailable</h3>
                <p>Ollama is not running on your machine. To use the AI assistant:</p>
                <ol style="text-align: left; max-width: 500px; margin: 15px auto;">
                    <li>Install Ollama from <a href="https://ollama.com" target="_blank">ollama.com</a></li>
                    <li>Open a terminal and run: <code>ollama pull llama3.2</code></li>
                    <li>Start Ollama: <code>ollama serve</code></li>
                    <li>Refresh this page</li>
                </ol>
            </div>
            <?php endif; ?>

            <!-- AI Chat Interface -->
            <div class="ai-chat-layout" id="ai-chat-layout">
            <aside class="ai-conversations-sidebar">
                <div class="sidebar-top">
                    <button type="button" class="ai-new-chat-btn" id="ai-new-chat-btn">+ New chat</button>
                </div>
                <div class="ai-conversations-list" id="ai-conversations-list"></div>
            </aside>
            <div class="ai-chat-container" id="ai-chat-container">
                <div class="ai-chat-header">
                    <div class="ai-avatar">🤖</div>
                    <div class="ai-info">
                        <h3>Medi-Connect AI</h3>
                        <p>Medical decision support assistant</p>
                    </div>
                    <div class="ai-status">
                        <span class="status-dot <?php echo $ai_available ? '' : ($fallback_active ? 'fallback' : 'offline'); ?>"></span>
                        <span><?php echo $ai_available ? 'Online' : ($fallback_active ? 'Fallback Mode' : 'Offline'); ?></span>
                    </div>
                </div>

                <div class="ai-offline-banner <?php echo $ai_available ? '' : 'active'; ?>">
                    <?php if ($fallback_active): ?>

                    ⚠️ Running in fallback mode. Install Ollama for full AI capabilities.

                    <?php else: ?>
                    ⚠️ AI service is currently offline. Please make sure Ollama is running.
                    <?php endif; ?>
                </div>

                <div class="ai-chat-messages" id="chat-messages">
                    <div class="welcome-message">
                        <div class="icon">👋</div>
                        <h3>Welcome, Dr. <?php echo explode(' ', $doctor_name)[0]; ?>!</h3>
                        <p>I can assist you with:</p>
                        <ul style="text-align: left; display: inline-block; margin-top: 10px;">
                            <li>Differential diagnosis suggestions</li>
                            <li>Drug interaction analysis</li>
                            <li>Patient case review and insights</li>
                            <li>Evidence-based treatment guidelines</li>
                            <li>Lab result interpretation</li>
                        </ul>
                        <?php if ($selected_patient > 0): ?>
                        <p style="margin-top: 15px; color: #667eea;">
                            📋 Patient context is active. I can see this patient's medical records.
                        </p>
                        <?php endif; ?>
                    </div>
                </div>



                <div class="typing-indicator" id="typing-indicator">
                    <span></span><span></span><span></span>
                </div>

                <div class="ai-chat-input-area">
                    <textarea placeholder="Ask a medical question..." rows="1" <?php echo ($ai_available || $fallback_active) ? '' : 'disabled'; ?>></textarea>
                    <button <?php echo ($ai_available || $fallback_active) ? '' : 'disabled'; ?>>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </div>

                <div class="ai-disclaimer">
                    Medi-Connect AI provides decision support only. Final clinical decisions are the responsibility of the physician.
                </div>
            </div>
            </div>
        </main>
    </div>

<script src="../assests/js/ai-chat.js?v=3"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const welcomeHtml = document.querySelector('#ai-chat-container .welcome-message')?.outerHTML || '';
            const chat = new AIChat('ai-chat-container', {
                apiUrl: '../includes/ai-api.php',
                userId: <?php echo (int)$doctor_id; ?>,
                chatType: 'doctor',
                patientId: <?php echo (int)$selected_patient; ?>,
                welcomeHtml: welcomeHtml
            });
        });
    </script>
</body>
</html>


<?php
session_start();
include '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    header('Location: ../login.php');
    exit();
}

$doctor_id   = $_SESSION['user_id'];
$doctor_name = $_SESSION['user_name'];
$success = '';
$error   = '';

// ── Accept ──────────────────────────────────────────────────
if (isset($_GET['accept']) && is_numeric($_GET['accept'])) {
    $id = intval($_GET['accept']);
    $q  = "UPDATE appointments SET status='accepted', doctor_note=NULL
           WHERE appointment_id=$id AND doctor_id=$doctor_id AND status='pending'";
    if (mysqli_query($conn, $q)) $success = '✅ Appointment accepted!';
}

// ── Reject ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reject'])) {
    $id   = intval($_POST['appointment_id']);
    $note = mysqli_real_escape_string($conn, trim($_POST['doctor_note']));
    $q    = "UPDATE appointments SET status='rejected', doctor_note='$note'
             WHERE appointment_id=$id AND doctor_id=$doctor_id";
    if (mysqli_query($conn, $q)) $success = '✅ Appointment rejected with note.';
}

// ── Reschedule ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reschedule'])) {
    $id       = intval($_POST['appointment_id']);
    $alt_date = mysqli_real_escape_string($conn, $_POST['alt_date']);
    $alt_time = mysqli_real_escape_string($conn, $_POST['alt_time']);
    $note     = mysqli_real_escape_string($conn, trim($_POST['doctor_note']));

    if (empty($alt_date) || empty($alt_time)) {
        $error = '❌ Please provide both date and time for the alternative slot.';
    } else {
        $q = "UPDATE appointments
              SET status='rescheduled', alt_date='$alt_date', alt_time='$alt_time',
                  doctor_note='$note'
              WHERE appointment_id=$id AND doctor_id=$doctor_id";
        if (mysqli_query($conn, $q)) $success = '✅ Reschedule proposal sent to patient!';
    }
}

// ── Fetch all appointments for this doctor ──────────────────
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'pending';
$allowed_filters = ['pending','accepted','rejected','rescheduled','all'];
if (!in_array($filter, $allowed_filters)) $filter = 'pending';

$where_status = ($filter == 'all') ? '' : "AND a.status = '$filter'";

$appointments = [];
$q = "SELECT a.*,
             u.f_name AS pat_fname, u.l_name AS pat_lname, u.email AS pat_email,
             f.facility_name
      FROM appointments a
      JOIN users u ON a.patient_id = u.user_id
      JOIN facilities f ON a.facility_id = f.facility_id
      WHERE a.doctor_id = $doctor_id $where_status
      ORDER BY FIELD(a.status,'pending','rescheduled','accepted','rejected'),
               a.requested_date ASC";
$res = mysqli_query($conn, $q);
while ($row = mysqli_fetch_assoc($res)) $appointments[] = $row;

// Counts per status for badge display
$counts = [];
foreach (['pending','accepted','rejected','rescheduled'] as $s) {
    $r = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) as c FROM appointments WHERE doctor_id=$doctor_id AND status='$s'"));
    $counts[$s] = $r['c'];
}
$counts['all'] = array_sum($counts);
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Appointments – Doctor</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    .dashboard-container{display:flex;min-height:100vh;background:#f5f7fa}
    .sidebar{width:280px;background:white;box-shadow:2px 0 10px rgba(0,0,0,.1);position:fixed;height:100vh;overflow-y:auto}
    .sidebar-header{padding:25px 20px;background:linear-gradient(135deg,#50C878 0%,#27AE60 100%);color:white}
    .sidebar-header h2{font-size:1.3rem;margin-bottom:5px}
    .sidebar-header p{font-size:.9rem;opacity:.9}
    .sidebar-menu{padding:20px 0}
    .menu-item{padding:15px 25px;color:#333;text-decoration:none;display:flex;align-items:center;gap:12px;transition:all .3s;border-left:3px solid transparent}
    .menu-item:hover,.menu-item.active{background:#e8f5e9;color:#27AE60;border-left-color:#27AE60}
    .menu-item .icon{font-size:1.3rem}
    .main-content{margin-left:280px;flex:1;padding:30px}
    .top-bar{background:white;padding:20px 30px;border-radius:15px;margin-bottom:30px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 2px 10px rgba(0,0,0,.05)}
    .top-bar h1{color:#2C3E50;font-size:1.8rem}
    .logout-btn{background:#E74C3C;color:white;padding:10px 20px;border-radius:8px;text-decoration:none}
    .logout-btn:hover{background:#c0392b}

    /* filter tabs */
    .filter-tabs{display:flex;gap:10px;margin-bottom:25px;flex-wrap:wrap}
    .filter-tab{padding:10px 20px;background:white;border:2px solid #e0e0e0;border-radius:10px;cursor:pointer;font-weight:600;text-decoration:none;color:#333;transition:all .3s;display:flex;align-items:center;gap:6px}
    .filter-tab:hover{border-color:#27AE60}
    .filter-tab.active{background:#27AE60;color:white;border-color:#27AE60}
    .count-badge{background:rgba(255,255,255,.3);padding:2px 8px;border-radius:12px;font-size:.78rem}
    .filter-tab:not(.active) .count-badge{background:#f0f0f0;color:#555}

    /* appointment cards */
    .appt-card{background:white;padding:22px;border-radius:14px;margin-bottom:18px;border-left:5px solid #4A90E2;box-shadow:0 2px 8px rgba(0,0,0,.06);transition:all .3s}
    .appt-card:hover{transform:translateX(4px);box-shadow:0 5px 18px rgba(0,0,0,.1)}
    .appt-card.status-pending    {border-left-color:#f39c12}
    .appt-card.status-accepted   {border-left-color:#27AE60}
    .appt-card.status-rejected   {border-left-color:#e74c3c}
    .appt-card.status-rescheduled{border-left-color:#8e44ad}

    .appt-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px}
    .appt-patient{font-size:1.15rem;font-weight:700;color:#2C3E50}
    .status-badge{padding:5px 14px;border-radius:20px;font-size:.82rem;font-weight:700}
    .badge-pending    {background:#fff3cd;color:#856404}
    .badge-accepted   {background:#d4edda;color:#155724}
    .badge-rejected   {background:#f8d7da;color:#721c24}
    .badge-rescheduled{background:#e8daef;color:#6c3483}

    .appt-meta{color:#666;font-size:.9rem;margin-bottom:14px;display:flex;flex-wrap:wrap;gap:12px}

    /* action forms */
    .action-row{display:flex;gap:10px;margin-top:10px;flex-wrap:wrap;align-items:center}
    .btn-sm{padding:8px 18px;border-radius:8px;font-size:.85rem;font-weight:600;cursor:pointer;text-decoration:none;border:none;transition:all .3s}
    .btn-accept  {background:#27AE60;color:white}
    .btn-accept:hover{background:#229954}
    .btn-reject  {background:#e74c3c;color:white}
    .btn-reject:hover{background:#c0392b}
    .btn-reschedule{background:#8e44ad;color:white}
    .btn-reschedule:hover{background:#7d3c98}

    /* inline forms */
    .inline-form{display:none;margin-top:14px;padding:18px;background:#f8f9fa;border-radius:10px;border:2px dashed #ccc}
    .inline-form.active{display:block;animation:fadeIn .25s ease}
    @keyframes fadeIn{from{opacity:0}to{opacity:1}}
    .inline-form h4{margin-bottom:12px;color:#2C3E50}
    .form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;margin-bottom:12px}
    .form-group label{display:block;margin-bottom:6px;color:#333;font-weight:600;font-size:.9rem}
    .form-group input,.form-group textarea{width:100%;padding:10px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:.95rem;font-family:inherit}
    .form-group input:focus,.form-group textarea:focus{outline:none;border-color:#27AE60}
    .form-group textarea{min-height:70px;resize:vertical}

    .alert{padding:15px 20px;border-radius:10px;margin-bottom:22px;text-align:center}
    .alert-success{background:#d4edda;color:#155724;border:2px solid #c3e6cb}
    .alert-error  {background:#f8d7da;color:#721c24;border:2px solid #f5c6cb}

    .empty-state{text-align:center;padding:60px 20px;color:#7f8c8d;background:white;border-radius:15px;box-shadow:0 2px 10px rgba(0,0,0,.05)}
    .empty-state .icon{font-size:4.5rem;opacity:.2;margin-bottom:18px}

    .stat-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:18px;margin-bottom:28px}
    .stat-card{background:white;padding:20px;border-radius:12px;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,.05)}
    .stat-card .num{font-size:2rem;font-weight:700;color:#2C3E50}
    .stat-card .lbl{color:#7f8c8d;font-size:.88rem;margin-top:4px}

    .patient-info-box{background:#e8f5e9;border-radius:8px;padding:10px 14px;font-size:.88rem;color:#2e7d32;margin-bottom:10px}
  </style>
</head>
<body>
<div class="dashboard-container">

  <?php $doctor_active_page = 'appointments'; include __DIR__ . '/includes/sidebar.php'; ?>

  <!-- Main -->
  <main class="main-content">
    <div class="top-bar">
      <h1>🗓️ Appointment Requests</h1>
      <a href="../logout.php" class="logout-btn">Logout</a>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <!-- Stats -->
    <div class="stat-row">
      <div class="stat-card">
        <div class="num" style="color:#f39c12"><?php echo $counts['pending']; ?></div>
        <div class="lbl">⏳ Pending</div>
      </div>
      <div class="stat-card">
        <div class="num" style="color:#27AE60"><?php echo $counts['accepted']; ?></div>
        <div class="lbl">✅ Accepted</div>
      </div>
      <div class="stat-card">
        <div class="num" style="color:#8e44ad"><?php echo $counts['rescheduled']; ?></div>
        <div class="lbl">🔄 Rescheduled</div>
      </div>
      <div class="stat-card">
        <div class="num" style="color:#e74c3c"><?php echo $counts['rejected']; ?></div>
        <div class="lbl">❌ Rejected</div>
      </div>
    </div>

    <!-- Filter tabs -->
    <div class="filter-tabs">
      <?php
        $tab_labels = [
          'pending'     => '⏳ Pending',
          'accepted'    => '✅ Accepted',
          'rescheduled' => '🔄 Rescheduled',
          'rejected'    => '❌ Rejected',
          'all'         => '📋 All',
        ];
        foreach ($tab_labels as $key => $label):
      ?>
        <a href="?filter=<?php echo $key; ?>"
           class="filter-tab <?php echo $filter == $key ? 'active' : ''; ?>">
          <?php echo $label; ?>
          <span class="count-badge"><?php echo $counts[$key]; ?></span>
        </a>
      <?php endforeach; ?>
    </div>

    <!-- Appointment list -->
    <?php if (count($appointments) > 0): ?>
      <?php foreach ($appointments as $idx => $a): ?>
        <div class="appt-card status-<?php echo $a['status']; ?>">

          <div class="appt-header">
            <div class="appt-patient">
              👤 <?php echo htmlspecialchars($a['pat_fname'] . ' ' . $a['pat_lname']); ?>
            </div>
            <span class="status-badge badge-<?php echo $a['status']; ?>">
              <?php
                $labels = [
                  'pending'     => '⏳ Pending',
                  'accepted'    => '✅ Accepted',
                  'rejected'    => '❌ Rejected',
                  'rescheduled' => '🔄 Rescheduled',
                ];
                echo $labels[$a['status']];
              ?>
            </span>
          </div>

          <div class="patient-info-box">
            📧 <?php echo htmlspecialchars($a['pat_email']); ?>
          </div>

          <div class="appt-meta">
            <span>🏥 <?php echo htmlspecialchars($a['facility_name']); ?></span>
            <span>📅 <?php echo $a['requested_date']; ?> at <?php echo substr($a['requested_time'],0,5); ?></span>
            <span>💬 <?php echo htmlspecialchars($a['reason']); ?></span>
            <span style="color:#aaa;font-size:.82rem">Requested: <?php echo date('d M Y', strtotime($a['created_at'])); ?></span>
          </div>

          <!-- Doctor's previous note -->
          <?php if (!empty($a['doctor_note'])): ?>
            <div style="padding:10px;background:#f0f0f0;border-radius:8px;font-size:.9rem;color:#555;margin-bottom:10px">
              💬 Your note: <?php echo htmlspecialchars($a['doctor_note']); ?>
            </div>
          <?php endif; ?>

          <!-- Rescheduled info -->
          <?php if ($a['status'] == 'rescheduled'): ?>
            <div style="padding:12px;background:#f9f5ff;border-radius:8px;border:2px dashed #8e44ad;margin-bottom:10px;color:#6c3483">
              🔄 Proposed new time: <strong><?php echo $a['alt_date']; ?> at <?php echo substr($a['alt_time'],0,5); ?></strong>
              <br><small>Waiting for patient to accept.</small>
            </div>
          <?php endif; ?>

          <!-- Actions for pending only -->
          <?php if ($a['status'] == 'pending'): ?>
            <div class="action-row">
              <!-- Quick Accept -->
              <a href="?accept=<?php echo $a['appointment_id']; ?>&filter=<?php echo $filter; ?>"
                 class="btn-sm btn-accept"
                 onclick="return confirm('Accept this appointment?')">✅ Accept</a>

              <!-- Reject toggle -->
              <button class="btn-sm btn-reject"
                      onclick="toggleForm('reject-<?php echo $idx; ?>')">❌ Reject</button>

              <!-- Reschedule toggle -->
              <button class="btn-sm btn-reschedule"
                      onclick="toggleForm('reschedule-<?php echo $idx; ?>')">🔄 Propose New Time</button>
            </div>

            <!-- Reject form -->
            <div class="inline-form" id="reject-<?php echo $idx; ?>">
              <h4>❌ Reject Appointment</h4>
              <form method="POST">
                <input type="hidden" name="appointment_id" value="<?php echo $a['appointment_id']; ?>">
                <div class="form-group">
                  <label>Reason / Note for Patient</label>
                  <textarea name="doctor_note" placeholder="Explain why you cannot make this time..."></textarea>
                </div>
                <button type="submit" name="reject" class="btn-sm btn-reject">Confirm Rejection</button>
                <button type="button" class="btn-sm" style="background:#95a5a6;color:white"
                        onclick="toggleForm('reject-<?php echo $idx; ?>')">Cancel</button>
              </form>
            </div>

            <!-- Reschedule form -->
            <div class="inline-form" id="reschedule-<?php echo $idx; ?>">
              <h4>🔄 Propose Alternative Time</h4>
              <form method="POST">
                <input type="hidden" name="appointment_id" value="<?php echo $a['appointment_id']; ?>">
                <div class="form-grid">
                  <div class="form-group">
                    <label>📅 New Date</label>
                    <input type="date" name="alt_date" required min="<?php echo date('Y-m-d'); ?>">
                  </div>
                  <div class="form-group">
                    <label>🕐 New Time</label>
                    <input type="time" name="alt_time" required>
                  </div>
                </div>
                <div class="form-group">
                  <label>💬 Note for Patient (optional)</label>
                  <textarea name="doctor_note" placeholder="Add any explanation..."></textarea>
                </div>
                <button type="submit" name="reschedule" class="btn-sm btn-reschedule">Send Proposal</button>
                <button type="button" class="btn-sm" style="background:#95a5a6;color:white"
                        onclick="toggleForm('reschedule-<?php echo $idx; ?>')">Cancel</button>
              </form>
            </div>
          <?php endif; ?>

        </div>
      <?php endforeach; ?>

    <?php else: ?>
      <div class="empty-state">
        <div class="icon">🗓️</div>
        <p>No <?php echo $filter == 'all' ? '' : $filter; ?> appointment requests.</p>
      </div>
    <?php endif; ?>

  </main>
</div>

<script>
  function toggleForm(id) {
    const el = document.getElementById(id);
    el.classList.toggle('active');
  }
</script>
</body>
</html>

<?php
session_start();
include '../includes/config.php';

// ✅ SECURITY: Check authentication
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    header('Location: ../login.php');
    exit();
}

// ✅ SECURITY: Sanitize all inputs
$doctor_id   = intval($_SESSION['user_id']);
$doctor_name = htmlspecialchars($_SESSION['user_name']);

// Initialize stats array
$stats = [
    'total_patients' => 0,
    'total_visits' => 0,
    'total_appointments' => 0,
    'pending_appointments' => 0,
    'accepted_appointments' => 0,
    'visits_this_month' => 0,
    'visits_last_month' => 0
];

// ✅ SECURE: Total patients
$stmt = mysqli_prepare($conn, "SELECT COUNT(DISTINCT patient_id) as total FROM access_permissions WHERE viewer_user_id = ?");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_patients'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Total visits
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM doctor_visits WHERE doctor_id = ?");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_visits'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Pending appointments
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE doctor_id = ? AND status = 'pending'");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['pending_appointments'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Accepted appointments
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE doctor_id = ? AND status = 'accepted'");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['accepted_appointments'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Visits this month
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM doctor_visits WHERE doctor_id = ? AND MONTH(visit_date) = MONTH(CURDATE()) AND YEAR(visit_date) = YEAR(CURDATE())");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['visits_this_month'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Visits last month
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM doctor_visits WHERE doctor_id = ? AND MONTH(visit_date) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(visit_date) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['visits_last_month'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Total appointments
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM appointments WHERE doctor_id = ?");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_appointments'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Read vs Write access
$access_read = 0;
$access_write = 0;
$stmt = mysqli_prepare($conn, "SELECT permission_type, COUNT(*) as cnt FROM access_permissions WHERE viewer_user_id = ? GROUP BY permission_type");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        if($row['permission_type'] == 'read') $access_read = intval($row['cnt']);
        else $access_write = intval($row['cnt']);
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Visits by month (last 6)
$visits_labels = [];
$visits_data = [];
for($i = 5; $i >= 0; $i--) {
    $ms = date('Y-m-01', strtotime("-$i months"));
    $me = date('Y-m-t',  strtotime("-$i months"));
    $visits_labels[] = date('M Y', strtotime($ms));
    
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as t FROM doctor_visits WHERE doctor_id = ? AND visit_date BETWEEN ? AND ?");
    if($stmt) {
        mysqli_stmt_bind_param($stmt, "iss", $doctor_id, $ms, $me);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        $visits_data[] = intval($row['t'] ?? 0);
        mysqli_stmt_close($stmt);
    }
}

// ✅ SECURE: Appointment status distribution
$apt_status = ['pending' => 0, 'accepted' => 0, 'rejected' => 0, 'rescheduled' => 0];
$stmt = mysqli_prepare($conn, "SELECT status, COUNT(*) as cnt FROM appointments WHERE doctor_id = ? GROUP BY status");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        if(isset($apt_status[$row['status']])) {
            $apt_status[$row['status']] = intval($row['cnt']);
        }
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Recent patients
$recent_patients = [];
$query = "SELECT DISTINCT u.user_id, u.f_name, u.l_name, u.email,
    (SELECT COUNT(*) FROM doctor_visits WHERE patient_id = u.user_id AND doctor_id = ?) as visit_count,
    (SELECT MAX(visit_date) FROM doctor_visits WHERE patient_id = u.user_id AND doctor_id = ?) as last_visit,
    ap.permission_type,
    ap.permission_id as permission_order
    FROM users u
    INNER JOIN access_permissions ap ON u.user_id = ap.patient_id
    WHERE ap.viewer_user_id = ?
    ORDER BY ap.permission_id DESC
    LIMIT 5";

$stmt = mysqli_prepare($conn, $query);
if($stmt) {
    mysqli_stmt_bind_param($stmt, "iii", $doctor_id, $doctor_id, $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $recent_patients[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// ✅ SECURE: Patients with most visits
$patient_visits = [];
$stmt = mysqli_prepare($conn, "SELECT u.f_name, u.l_name, COUNT(*) as cnt FROM doctor_visits dv JOIN users u ON dv.patient_id = u.user_id WHERE dv.doctor_id = ? GROUP BY dv.patient_id ORDER BY cnt DESC LIMIT 5");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $patient_visits[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Calculate visit trend
$visit_trend = 0;
if(isset($stats['visits_last_month']) && $stats['visits_last_month'] > 0) {
    $visit_trend = round(($stats['visits_this_month'] - $stats['visits_last_month']) / $stats['visits_last_month'] * 100);
} elseif($stats['visits_this_month'] > 0) {
    $visit_trend = 100;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Doctor</title>
    <link rel="stylesheet" href="../assests/css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
        .dashboard-container { display: flex; min-height: 100vh; }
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
        .section-title { font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #9CA3AF; margin-bottom: 12px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 20px; margin-bottom: 20px; }
        .stats-grid-2 { display: grid; grid-template-columns: repeat(4,1fr); gap: 20px; margin-bottom: 25px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: all 0.3s ease; border-left: 4px solid transparent; }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 6px 20px rgba(0,0,0,0.1); }
        .stat-card .icon { font-size: 2.5rem; margin-bottom: 10px; }
        .stat-card h3 { font-size: 2rem; color: #2C3E50; margin-bottom: 5px; }
        .stat-card p { color: #7f8c8d; font-size: 0.95rem; }
        .s-trend { font-size: 0.78rem; margin-top: 6px; font-weight: 600; }
        .s-trend.up { color: #10B981; }
        .s-trend.down { color: #EF4444; }
        .s-trend.flat { color: #9CA3AF; }
        .stat-card.c1 { border-left-color: #27AE60; }
        .stat-card.c2 { border-left-color: #3B82F6; }
        .stat-card.c3 { border-left-color: #F59E0B; }
        .stat-card.c4 { border-left-color: #EF4444; }
        .stat-card.c5 { border-left-color: #8B5CF6; }
        .stat-card.c6 { border-left-color: #14B8A6; }
        .stat-card.c7 { border-left-color: #6366F1; }
        .stat-card.c8 { border-left-color: #F97316; }
        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .card-header h3 { color: #2C3E50; font-size: 1.3rem; }
        .view-all { color: #27AE60; text-decoration: none; font-size: 0.9rem; font-weight: 600; }
        .view-all:hover { text-decoration: underline; }
        .charts-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 25px; }
        .charts-row-3 { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 25px; }
        .chart-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .chart-card h3 { color: #2C3E50; font-size: 1.05rem; margin-bottom: 18px; padding-bottom: 12px; border-bottom: 2px solid #f0f0f0; }
        .chart-wrap { position: relative; height: 260px; }
        .chart-wrap-sm { position: relative; height: 200px; }
        .patient-item { padding: 15px; border-radius: 10px; background: #f8f9fa; margin-bottom: 12px; transition: all 0.3s ease; }
        .patient-item:hover { background: #e9ecef; transform: translateX(5px); }
        .patient-item strong { color: #27AE60; }
        .pbar-item { margin-bottom: 14px; }
        .pbar-header { display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 0.85rem; color: #374151; font-weight: 500; }
        .pbar-track { background: #f0f0f0; border-radius: 50px; height: 8px; }
        .pbar-fill { height: 8px; border-radius: 50px; background: linear-gradient(90deg, #50C878, #27AE60); }
        .badge { display: inline-block; font-size: 0.72rem; padding: 3px 10px; border-radius: 20px; font-weight: 600; }
        .badge-write { background: #d1fae5; color: #065f46; }
        .badge-read { background: #e0e7ff; color: #3730a3; }
        .empty-state { text-align: center; padding: 40px 20px; color: #7f8c8d; }
        .empty-state .icon { font-size: 4rem; opacity: 0.3; margin-bottom: 15px; }
        .summary-row { display: grid; grid-template-columns: repeat(3,1fr); gap: 12px; margin-top: 15px; padding-top: 15px; border-top: 1px solid #f0f0f0; }
        .sum-item { text-align: center; }
        .sum-val { font-size: 1.4rem; font-weight: 700; color: #2C3E50; }
        .sum-lbl { font-size: 0.75rem; color: #9CA3AF; }
        @media(max-width: 1200px) {
            .stats-grid, .stats-grid-2 { grid-template-columns: repeat(2,1fr); }
            .charts-row-2, .charts-row-3 { grid-template-columns: 1fr; }
        }
        @media(max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; padding: 16px; }
            .stats-grid, .stats-grid-2 { grid-template-columns: repeat(2,1fr); }
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <?php $doctor_active_page = 'dashboard'; include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="main-content">
        <div class="top-bar">
            <h1>📊 Dashboard</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <div class="section-title">📌 Overview</div>
        <div class="stats-grid">
            <div class="stat-card c1">
                <div class="icon">👥</div>
                <h3><?php echo $stats['total_patients']; ?></h3>
                <p>Total Patients</p>
            </div>
            <div class="stat-card c2">
                <div class="icon">🩺</div>
                <h3><?php echo $stats['total_visits']; ?></h3>
                <p>Total Visits</p>
            </div>
            <div class="stat-card c3">
                <div class="icon">🗓️</div>
                <h3><?php echo $stats['total_appointments']; ?></h3>
                <p>Total Appointments</p>
            </div>
            <div class="stat-card c4">
                <div class="icon">⏳</div>
                <h3><?php echo $stats['pending_appointments']; ?></h3>
                <p>Pending Requests</p>
            </div>
        </div>

        <div class="section-title">📈 This Month</div>
        <div class="stats-grid-2">
            <div class="stat-card c5">
                <div class="icon">📅</div>
                <h3><?php echo $stats['visits_this_month']; ?></h3>
                <p>Visits This Month</p>
                <?php if($visit_trend > 0): ?>
                    <div class="s-trend up">▲ <?php echo abs($visit_trend); ?>% vs last month</div>
                <?php elseif($visit_trend < 0): ?>
                    <div class="s-trend down">▼ <?php echo abs($visit_trend); ?>% vs last month</div>
                <?php else: ?>
                    <div class="s-trend flat">— Same as last month</div>
                <?php endif; ?>
            </div>
            <div class="stat-card c6">
                <div class="icon">✅</div>
                <h3><?php echo $stats['accepted_appointments']; ?></h3>
                <p>Accepted Appointments</p>
            </div>
            <div class="stat-card c7">
                <div class="icon">🔐</div>
                <h3><?php echo $access_write; ?></h3>
                <p>Read & Write Access</p>
            </div>
            <div class="stat-card c8">
                <div class="icon">👁️</div>
                <h3><?php echo $access_read; ?></h3>
                <p>Read Only Access</p>
            </div>
        </div>

        <div class="charts-row-3">
            <div class="chart-card">
                <h3>📊 Visits per Month — Last 6 Months</h3>
                <div class="chart-wrap">
                    <canvas id="visitsChart"></canvas>
                </div>
                <div class="summary-row">
                    <div class="sum-item">
                        <div class="sum-val"><?php echo array_sum($visits_data); ?></div>
                        <div class="sum-lbl">Total (6mo)</div>
                    </div>
                    <div class="sum-item">
                        <div class="sum-val"><?php echo count(array_filter($visits_data)) > 0 ? round(array_sum($visits_data) / count(array_filter($visits_data)), 1) : 0; ?></div>
                        <div class="sum-lbl">Avg / Month</div>
                    </div>
                    <div class="sum-item">
                        <div class="sum-val"><?php echo max($visits_data); ?></div>
                        <div class="sum-lbl">Best Month</div>
                    </div>
                </div>
            </div>
            <div class="chart-card">
                <h3>🍩 Appointment Status</h3>
                <div class="chart-wrap-sm">
                    <canvas id="aptStatusChart"></canvas>
                </div>
                <div style="margin-top:15px;">
                    <?php
                    $status_colors = ['pending' => '#F59E0B', 'accepted' => '#10B981', 'rejected' => '#EF4444', 'rescheduled' => '#6366F1'];
                    $status_labels = ['pending' => '⏳ Pending', 'accepted' => '✅ Accepted', 'rejected' => '❌ Rejected', 'rescheduled' => '🔄 Rescheduled'];
                    foreach($apt_status as $s => $c):
                        if($c > 0): ?>
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;font-size:0.82rem;">
                            <div style="width:10px;height:10px;border-radius:50%;background:<?php echo $status_colors[$s]; ?>"></div>
                            <span><?php echo $status_labels[$s]; ?></span>
                            <span style="margin-left:auto;font-weight:700;"><?php echo $c; ?></span>
                        </div>
                        <?php endif;
                    endforeach; ?>
                </div>
            </div>
        </div>

        <div class="charts-row-2">
            <div class="chart-card">
                <h3>🔐 Patient Access Distribution</h3>
                <div class="chart-wrap-sm">
                    <canvas id="accessChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3>🏆 Most Visited Patients</h3>
                <?php if(count($patient_visits) > 0):
                    $max_v = $patient_visits[0]['cnt'];
                    foreach($patient_visits as $pv):
                        $pct = $max_v > 0 ? round($pv['cnt'] / $max_v * 100) : 0;
                ?>
                <div class="pbar-item">
                    <div class="pbar-header">
                        <span>👤 <?php echo htmlspecialchars($pv['f_name'] . ' ' . $pv['l_name']); ?></span>
                        <span><?php echo $pv['cnt']; ?> visits</span>
                    </div>
                    <div class="pbar-track"><div class="pbar-fill" style="width:<?php echo $pct; ?>%"></div></div>
                </div>
                <?php endforeach;
                else: ?>
                <div class="empty-state"><div class="icon">🩺</div><p>No visits recorded yet.</p></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>👥 Recent Patients</h3>
                <a href="my-patients.php" class="view-all">View All →</a>
            </div>
            <?php if(count($recent_patients) > 0): ?>
                <?php foreach($recent_patients as $patient): ?>
                    <div class="patient-item">
                        <strong>👤 <?php echo htmlspecialchars($patient['f_name'] . ' ' . $patient['l_name']); ?></strong>
                        <span class="badge <?php echo $patient['permission_type'] == 'write' ? 'badge-write' : 'badge-read'; ?>" style="margin-left:8px;">
                            <?php echo $patient['permission_type'] == 'write' ? 'Read & Write' : 'Read Only'; ?>
                        </span>
                        <br>
                        <span style="color:#666;font-size:0.9rem;">
                            📧 <?php echo htmlspecialchars($patient['email']); ?>
                            <?php if($patient['visit_count'] > 0): ?>
                                • 🩺 <?php echo $patient['visit_count']; ?> visit<?php echo $patient['visit_count'] > 1 ? 's' : ''; ?>
                            <?php endif; ?>
                            <?php if($patient['last_visit']): ?>
                                • Last: <?php echo htmlspecialchars($patient['last_visit']); ?>
                            <?php endif; ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">👥</div>
                    <p>No Patients</p>
                    <p style="font-size:0.9rem;margin-top:10px;">No patient has granted you access yet</p>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<script>
// Visits by Month Chart
new Chart(document.getElementById('visitsChart').getContext('2d'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($visits_labels); ?>,
        datasets: [{
            label: 'Visits',
            data: <?php echo json_encode($visits_data); ?>,
            backgroundColor: 'rgba(39,174,96,0.75)',
            borderRadius: 7
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
    }
});

// Appointment Status Chart
new Chart(document.getElementById('aptStatusChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Pending', 'Accepted', 'Rejected', 'Rescheduled'],
        datasets: [{
            data: [<?php echo $apt_status['pending'] . ',' . $apt_status['accepted'] . ',' . $apt_status['rejected'] . ',' . $apt_status['rescheduled']; ?>],
            backgroundColor: ['#F59E0B', '#10B981', '#EF4444', '#6366F1'],
            borderWidth: 0,
            hoverOffset: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '65%',
        plugins: { legend: { display: false } }
    }
});

// Access Distribution Chart
new Chart(document.getElementById('accessChart').getContext('2d'), {
    type: 'doughnut',
    data: {
        labels: ['Read & Write', 'Read Only'],
        datasets: [{
            data: [<?php echo $access_write . ',' . $access_read; ?>],
            backgroundColor: ['#10B981', '#6366F1'],
            borderWidth: 0,
            hoverOffset: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '65%',
        plugins: { legend: { position: 'bottom' } }
    }
});
</script>
</body>
</html>

<?php
session_start();
include '../includes/config.php';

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
    $slot_id = (int)$_GET['delete_slot'];
    mysqli_query($conn, "DELETE FROM doctor_availability WHERE id=$slot_id AND doctor_id=$doctor_id");
    header("Location: edit_profile.php");
    exit;
}

if (isset($_GET['saved'])) $success = "Time slot added successfully!";

// جلب الأوقات
$avail_result = mysqli_query($conn, "SELECT * FROM doctor_availability WHERE doctor_id = $doctor_id ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')");
$slots = [];
while ($row = mysqli_fetch_assoc($avail_result)) $slots[] = $row;
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - Medi-Connect</title>
    <link rel="stylesheet" href="../assests/css/style.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
                    <label>🩺 Specialization</label>
                    <input type="text" name="specialization"
                        placeholder="e.g. Cardiologist, General Practitioner, Neurologist..."
                        value="<?php echo htmlspecialchars($doctor['specialization'] ?? ''); ?>">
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
                            <a href="?delete_slot=<?php echo $slot['id']; ?>"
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

<?php
// doctor/patient-records.php
session_start();
include '../includes/config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'doctor') {
    header('Location: ../login.php');
    exit();
}

$doctor_id   = $_SESSION['user_id'];
$doctor_name = $_SESSION['user_name'];
$success = '';
$error = '';

// ─── Fetch patients who granted access ────────────────────────────────────
$my_patients = [];
$query = "SELECT DISTINCT u.user_id, u.f_name, u.l_name, ap.permission_type
          FROM users u
          INNER JOIN access_permissions ap ON u.user_id = ap.patient_id
          WHERE ap.viewer_user_id = ?
          ORDER BY u.f_name";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
while($row = $result->fetch_assoc()) {
    $my_patients[] = $row;
}

// ─── Fetch facilities ─────────────────────────────────────────────────────
$facilities = [];
$query = "SELECT * FROM facilities ORDER BY facility_name";
$result = $conn->query($query);
while($row = $result->fetch_assoc()) {
    $facilities[] = $row;
}

// ─── Prescribe medication ─────────────────────────────────────────────────
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['prescribe'])) {
    $patient_id  = intval($_POST['patient_id']);
    $drug_name   = $_POST['drug_name'];
    $dosage      = $_POST['dosage'];
    $schedule    = $_POST['schedule'];
    // facility_id is optional — NULL = Private Clinic
    $facility_id  = !empty($_POST['facility_id']) ? intval($_POST['facility_id']) : NULL;
    $start_date   = $_POST['start_date'];
    $end_date     = !empty($_POST['end_date']) ? $_POST['end_date'] : NULL;
    $instructions = $_POST['instructions'];
    $daily_doses  = intval($_POST['daily_doses']);

    // Check permission
    $check_perm = "SELECT permission_type FROM access_permissions
                   WHERE patient_id = ? AND viewer_user_id = ?";
    $stmt = $conn->prepare($check_perm);
    $stmt->bind_param("ii", $patient_id, $doctor_id);
    $stmt->execute();
    $perm = $stmt->get_result()->fetch_assoc();

    if($perm && $perm['permission_type'] == 'write') {
        // Next medication_id
        $result     = $conn->query("SELECT MAX(medication_id) as max_id FROM medications");
        $row        = $result->fetch_assoc();
        $new_med_id = ($row['max_id'] ?? 0) + 1;

        // Insert into medications — daily_doses set by doctor, reminder_time left for patient
        $insert_med = "INSERT INTO medications
                       (medication_id, patient_id, drug_name, dosage, schedule,
                        start_date, end_date, daily_doses, reminder_time, taken_today, last_taken)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, '', 0, NULL)";
        $stmt = $conn->prepare($insert_med);
        $stmt->bind_param("iisssssi",
            $new_med_id, $patient_id, $drug_name, $dosage,
            $schedule, $start_date, $end_date, $daily_doses);

        if($stmt->execute()) {
            // Next usage_id
            $result       = $conn->query("SELECT MAX(usage_id) as max_id FROM medication_usage");
            $row          = $result->fetch_assoc();
            $new_usage_id = ($row['max_id'] ?? 0) + 1;

            // Two queries: one with facility, one without (NULL)
            if($facility_id === NULL) {
                $insert_usage = "INSERT INTO medication_usage
                                 (usage_id, patient_id, medication_id, prescribed_by,
                                  facility_id, dosage, start_date, end_date, instructions)
                                 VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?)";
                $stmt = $conn->prepare($insert_usage);
                $stmt->bind_param("iiisssss",
                    $new_usage_id, $patient_id, $new_med_id, $doctor_id,
                    $dosage, $start_date, $end_date, $instructions);
            } else {
                $insert_usage = "INSERT INTO medication_usage
                                 (usage_id, patient_id, medication_id, prescribed_by,
                                  facility_id, dosage, start_date, end_date, instructions)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($insert_usage);
                $stmt->bind_param("iiiiissss",
                    $new_usage_id, $patient_id, $new_med_id, $doctor_id,
                    $facility_id, $dosage, $start_date, $end_date, $instructions);
            }

            if($stmt->execute()) {
                $success = '✅ The medication has been prescribed successfully!';
            }
        } else {
            $error = '❌ An error occurred while prescribing the medication: ' . $conn->error;
        }
    } else {
        $error = '❌ You do not have permission to prescribe medication for this patient.';
    }
}

// ─── Selected patient ─────────────────────────────────────────────────────
$patient_id_get      = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : 0;
$selected_patient    = null;
$patient_records     = [];
$patient_permission  = null;
$active_meds         = [];

if($patient_id_get) {
    // Verify access
    $check_access = "SELECT permission_type FROM access_permissions
                     WHERE patient_id = ? AND viewer_user_id = ?";
    $stmt = $conn->prepare($check_access);
    $stmt->bind_param("ii", $patient_id_get, $doctor_id);
    $stmt->execute();
    $access = $stmt->get_result()->fetch_assoc();

    if($access) {
        $patient_permission = $access['permission_type'];

        // Patient info
        $stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $patient_id_get);
        $stmt->execute();
        $selected_patient = $stmt->get_result()->fetch_assoc();

        // ── Lab Results ──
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
                  LEFT JOIN facilities f   ON mr.facility_id = f.facility_id
                  LEFT JOIN lab_results lr ON mr.record_id   = lr.record_id
                  WHERE mr.patient_id = ? AND mr.record_type = 'LAB'
                    AND lr.test_name IS NOT NULL
                    AND lr.text_date IS NOT NULL
                  ORDER BY lr.text_date DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $patient_id_get);
        $stmt->execute();
        $result = $stmt->get_result();
        while($row = $result->fetch_assoc()) { $patient_records[] = $row; }

        // ── Imaging Results ──
        $query = "SELECT
                    mr.record_id,
                    mr.record_type,
                    f.facility_name,
                    ir.imaging_type as test_name,
                    ir.report_text,
                    ir.imaging_date as record_date,
                    ir.image_path
                  FROM medical_records mr
                  LEFT JOIN facilities f      ON mr.facility_id = f.facility_id
                  LEFT JOIN imaging_results ir ON mr.record_id  = ir.record_id
                  WHERE mr.patient_id = ? AND mr.record_type = 'Image'
                    AND ir.imaging_type IS NOT NULL
                    AND ir.imaging_date IS NOT NULL
                  ORDER BY ir.imaging_date DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $patient_id_get);
        $stmt->execute();
        $result = $stmt->get_result();
        while($row = $result->fetch_assoc()) { $patient_records[] = $row; }

        // Sort by date
        if(count($patient_records) > 0) {
            usort($patient_records, function($a, $b) {
                return strtotime($b['record_date'] ?? '1970-01-01')
                     - strtotime($a['record_date'] ?? '1970-01-01');
            });
        }

        // ── Active Medications ──
        $result = mysqli_query($conn,
            "SELECT * FROM medications
             WHERE patient_id = $patient_id_get
               AND (end_date IS NULL OR end_date >= CURDATE())
             ORDER BY start_date DESC");
        while($row = mysqli_fetch_assoc($result)) { $active_meds[] = $row; }

    } else {
        $error = '❌ You do not have permission to view records for this patient.';
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <title>Patient Records — Medi-Connect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial; background: #f5f7fa; }
        .dashboard-container { display: flex; min-height: 100vh; }
        .sidebar { width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1); position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-header { padding: 25px 20px; background: linear-gradient(135deg, #50C878 0%, #27AE60 100%); color: white; }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { padding: 15px 25px; color: #333; text-decoration: none; display: flex; gap: 12px; transition: all 0.3s; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: #e8f5e9; color: #27AE60; border-left-color: #27AE60; }
        .main-content { margin-left: 280px; flex: 1; padding: 30px; }
        .top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; display: flex; justify-content: space-between; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
        .logout-btn { background: #E74C3C; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h3 { color: #2C3E50; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .patients-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px; }
        .patient-card { background: #f8f9fa; padding: 20px; border-radius: 10px; text-decoration: none; color: #333; transition: all 0.3s; border-left: 4px solid #50C878; }
        .patient-card:hover { transform: translateX(5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .patient-name { font-size: 1.2rem; font-weight: 700; margin-bottom: 10px; }
        .permission-badge { display: inline-block; padding: 4px 10px; border-radius: 12px; font-size: 0.75rem; font-weight: 600; margin-top: 5px; }
        .badge-write { background: #d4edda; color: #155724; }
        .badge-read  { background: #fff3cd; color: #856404; }
        .record-item { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 15px; }
        .type-badge  { padding: 5px 12px; border-radius: 15px; font-size: 0.85rem; font-weight: 600; display: inline-block; }
        .badge-lab   { background: #e3f2fd; color: #1976d2; }
        .badge-image { background: #f3e5f5; color: #7b1fa2; }
        .form-group  { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 12px; border: 2px solid #e0e0e0;
            border-radius: 10px; font-size: 1rem; font-family: inherit; }
        .form-group textarea { min-height: 80px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .btn-primary { padding: 15px 40px; font-size: 1.1rem;
            background: linear-gradient(135deg, #50C878 0%, #27AE60 100%);
            color: white; border: none; border-radius: 10px; cursor: pointer; font-weight: 600; transition: .25s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(39,174,96,.3); }
        .alert-success { background: #d4edda; color: #155724; padding: 15px; border-radius: 10px; margin-bottom: 20px; text-align: center; font-weight: 600; }
        .alert-error   { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 10px; margin-bottom: 20px; text-align: center; font-weight: 600; }
        .back-link  { color: #50C878; text-decoration: none; margin-bottom: 20px; display: inline-block; font-weight: 600; }
        .back-link:hover { text-decoration: underline; }
        .tabs       { display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #f0f0f0; flex-wrap: wrap; }
        .tab        { padding: 12px 25px; cursor: pointer; border-bottom: 3px solid transparent; transition: all 0.3s; font-weight: 500; }
        .tab.active { border-bottom-color: #50C878; color: #27AE60; font-weight: 600; }
        .tab-content        { display: none; }
        .tab-content.active { display: block; }
        .empty-state { text-align: center; padding: 40px; color: #999; }
        .empty-state .icon { font-size: 3.5rem; opacity: .3; display: block; margin-bottom: 10px; }

        /* ─── Med cards (doctor view) ─── */
        .med-card { background: linear-gradient(135deg,#e8f5e9,#c8e6c9); padding: 20px; border-radius: 12px; margin-bottom: 15px; border-left: 5px solid #4caf50; }
        .med-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: wrap; gap: 8px; }
        .med-name { font-size: 1.2rem; font-weight: 700; color: #1b5e20; display: flex; align-items: center; gap: 8px; }
        .med-dosage { background: white; padding: 8px 15px; border-radius: 20px; color: #4caf50; font-weight: 600; }
        .med-info { display: grid; grid-template-columns: repeat(auto-fit,minmax(200px,1fr)); gap: 10px; margin-top: 10px; }
        .info-item { background: rgba(255,255,255,0.5); padding: 10px; border-radius: 8px; display: flex; align-items: center; gap: 8px; font-size: .9rem; color: #2e7d32; }
        .dose-badge { background: white; border: 2px solid #4caf50; color: #2e7d32; padding: 4px 12px; border-radius: 14px; font-size: .82rem; font-weight: 700; }
        .no-reminder-note { background: #fff8e1; border: 1.5px solid #f9a825; color: #795548; padding: 6px 12px; border-radius: 10px; font-size: .82rem; margin-top: 8px; display: inline-block; }

        /* ─── Lightbox ─── */
        .view-image-btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px;
            background: linear-gradient(135deg,#7b1fa2,#9c27b0); color: white; border: none;
            border-radius: 8px; cursor: pointer; font-weight: 600; font-size: .95rem; transition: all .3s; margin-top: 10px; }
        .view-image-btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(123,31,162,.3); }
        .lightbox { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,.9); z-index: 9999; align-items: center; justify-content: center; }
        .lightbox.active { display: flex; }
        .lightbox-content { position: relative; max-width: 90%; max-height: 90%; animation: zoomIn .3s ease; }
        @keyframes zoomIn { from{transform:scale(.5);opacity:0} to{transform:scale(1);opacity:1} }
        .lightbox-content img { max-width: 100%; max-height: 90vh; border-radius: 10px; box-shadow: 0 10px 50px rgba(0,0,0,.5); }
        .lightbox-close { position: absolute; top: -40px; left: 0; background: #E74C3C; color: white;
            border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 1rem; font-weight: 600; }
        .lightbox-caption { position: absolute; bottom: -40px; left: 0; right: 0;
            text-align: center; color: white; font-size: 1rem; font-weight: 600; }

        /* ─── Test result ─── */
        .test-value { color: #27AE60; font-weight: 600; }
        .test-range { color: #7f8c8d; font-size: .85rem; }
    </style>
</head>
<body>

<div class="dashboard-container">
    <?php $doctor_active_page = 'patient-records'; include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- Main -->
    <main class="main-content">
        <div class="top-bar">
            <h1>📋 Patient Records</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <?php if($success): ?>
            <div class="alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- ── Patient list ── -->
        <?php if(!$selected_patient): ?>
        <div class="card">
            <h3>👥 Select a patient (<?php echo count($my_patients); ?> patients)</h3>
            <?php if(count($my_patients) > 0): ?>
                <div class="patients-grid">
                    <?php foreach($my_patients as $patient): ?>
                        <a href="?patient_id=<?php echo $patient['user_id']; ?>" class="patient-card">
                            <div class="patient-name">
                                👤 <?php echo htmlspecialchars($patient['f_name'] . ' ' . $patient['l_name']); ?>
                            </div>
                            <span class="permission-badge <?php echo $patient['permission_type'] == 'write' ? 'badge-write' : 'badge-read'; ?>">
                                <?php echo $patient['permission_type'] == 'write' ? '✏️ Read & Write' : '👁️ Read Only'; ?>
                            </span>
                            <p style="color:#666;font-size:.9rem;margin-top:10px;">View records →</p>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <span class="icon">👥</span>
                    <p>No patients have granted access yet.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- ── Selected patient ── -->
        <?php else: ?>

        <a href="patient-records.php" class="back-link">← Back to Patient List</a>

        <div class="card">
            <h3>
                👤 <?php echo htmlspecialchars($selected_patient['f_name'] . ' ' . $selected_patient['l_name']); ?>
                <span class="permission-badge <?php echo $patient_permission == 'write' ? 'badge-write' : 'badge-read'; ?>" style="margin-right:15px;">
                    <?php echo $patient_permission == 'write' ? '✏️ Read & Write' : '👁️ Read Only'; ?>
                </span>
            </h3>

            <!-- Tabs -->
            <div class="tabs">
                <div class="tab active"  onclick="switchTab('records')">📋 Medical Records</div>
                <div class="tab"         onclick="switchTab('meds')">💊 Medications</div>
                <div class="tab"         onclick="switchTab('prescribe')">✍️ Prescribe Medication</div>
            </div>

            <!-- ── Tab: Medical Records ── -->
            <div id="records-tab" class="tab-content active">
                <?php if(count($patient_records) > 0): ?>
                    <?php foreach($patient_records as $record): ?>
                    <div class="record-item">
                        <span class="type-badge <?php echo $record['record_type'] == 'LAB' ? 'badge-lab' : 'badge-image'; ?>">
                            <?php echo $record['record_type'] == 'LAB' ? '🧪 Lab Test' : '📷 Medical Imaging'; ?>
                        </span>
                        <div style="margin-top:10px;">
                            <div style="font-weight:700;color:#2C3E50;margin-bottom:5px;">
                                📝 <?php echo htmlspecialchars($record['test_name'] ?? 'Not Specified'); ?>
                            </div>
                            <div style="color:#666;font-size:.9rem;">
                                🏥 <?php echo htmlspecialchars($record['facility_name'] ?? 'Not Specified'); ?> &bull;
                                📅 <?php echo htmlspecialchars($record['record_date'] ?? 'Not Specified'); ?>
                            </div>
                        </div>

                        <?php if($record['record_type'] == 'LAB'): ?>
                            <?php if(!empty($record['test_result']) || !empty($record['normal_range'])): ?>
                                <div style="margin-top:15px;padding:15px;background:#f0f8ff;border-radius:8px;">
                                    <?php if(!empty($record['test_result'])): ?>
                                        <div class="test-value"><?php echo htmlspecialchars($record['test_result']); ?></div>
                                    <?php endif; ?>
                                    <?php if(!empty($record['normal_range'])): ?>
                                        <div class="test-range">Normal Range: <?php echo htmlspecialchars($record['normal_range']); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php
                            if(!empty($record['image_path'])):
                                $lab_image_path = '../' . $record['image_path'];
                                if(file_exists($lab_image_path)):
                                    $is_pdf = strtolower(pathinfo($lab_image_path, PATHINFO_EXTENSION)) == 'pdf';
                            ?>
                                <button class="view-image-btn"
                                    style="background:linear-gradient(135deg,#1976d2,#2196f3);"
                                    onclick="<?php echo $is_pdf
                                        ? "window.open('" . htmlspecialchars($lab_image_path, ENT_QUOTES) . "', '_blank')"
                                        : "openLightbox('" . htmlspecialchars($lab_image_path, ENT_QUOTES) . "', '" . htmlspecialchars($record['test_name'], ENT_QUOTES) . "')"; ?>">
                                    <?php echo $is_pdf ? '📄 View PDF' : '📷 View Image'; ?>
                                    <?php echo htmlspecialchars($record['test_name']); ?>
                                </button>
                            <?php endif; endif; ?>
                        <?php endif; ?>

                        <?php if($record['record_type'] == 'Image'): ?>
                            <?php if(!empty($record['report_text'])): ?>
                                <div style="margin-top:10px;padding:10px;background:#f3e5f5;border-radius:5px;">
                                    <strong>📋 Report:</strong><br>
                                    <?php echo nl2br(htmlspecialchars($record['report_text'])); ?>
                                </div>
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
                            <button class="view-image-btn"
                                onclick="<?php echo $is_pdf
                                    ? "window.open('" . htmlspecialchars($image_path, ENT_QUOTES) . "', '_blank')"
                                    : "openLightbox('" . htmlspecialchars($image_path, ENT_QUOTES) . "', '" . htmlspecialchars($record['test_name'], ENT_QUOTES) . "')"; ?>">
                                <?php echo $is_pdf ? '📄 View PDF' : '📷 View Image'; ?>
                                <?php echo htmlspecialchars($record['test_name']); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <span class="icon">📋</span>
                        <p>No medical records available.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ── Tab: Medications ── -->
            <div id="meds-tab" class="tab-content">
                <?php if(count($active_meds) > 0): ?>
                    <?php foreach($active_meds as $med):
                        $daily     = max(1, intval($med['daily_doses'] ?? 1));
                        $has_rem   = !empty(trim($med['reminder_time'] ?? ''));
                        $times_raw = $has_rem ? array_filter(array_map('trim', explode(',', $med['reminder_time']))) : [];
                        $times_fmt = array_map(fn($t) => date('h:i A', strtotime($t)), $times_raw);
                    ?>
                    <div class="med-card">
                        <div class="med-header">
                            <div class="med-name">
                                💊 <?php echo htmlspecialchars($med['drug_name']); ?>
                            </div>
                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                                <span class="med-dosage"><?php echo htmlspecialchars($med['dosage']); ?></span>
                                <span class="dose-badge">🔢 <?php echo $daily; ?>x / day</span>
                            </div>
                        </div>

                        <?php if($med['schedule']): ?>
                            <div style="background:white;padding:10px;border-radius:8px;margin-bottom:10px;color:#27AE60;font-weight:600;">
                                ⏰ <?php echo htmlspecialchars($med['schedule']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="med-info">
                            <div class="info-item">📅 Started: <?php echo htmlspecialchars($med['start_date']); ?></div>
                            <?php if($med['end_date']): ?>
                                <div class="info-item">📅 Ends: <?php echo htmlspecialchars($med['end_date']); ?></div>
                            <?php else: ?>
                                <div class="info-item" style="background:#d4edda;color:#27AE60;">♾️ Ongoing</div>
                            <?php endif; ?>

                            <!-- Reminder times -->
                            <div class="info-item" style="flex-direction:column;align-items:flex-start;gap:6px;">
                                <span>🔔 Patient Reminders:</span>
                                <?php if($has_rem): ?>
                                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                        <?php foreach($times_fmt as $i => $tf): ?>
                                            <span style="background:#e8f4fd;color:#1565c0;padding:3px 10px;border-radius:12px;font-size:.8rem;font-weight:600;border:1px solid #b3d7f5;">
                                                Dose <?php echo $i+1; ?>: <?php echo $tf; ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="no-reminder-note">⏰ Patient hasn't set reminders yet</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <span class="icon">💊</span>
                        <p>No active medications.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ── Tab: Prescribe ── -->
            <div id="prescribe-tab" class="tab-content">
                <?php if($patient_permission == 'write'): ?>
                <form method="POST">
                    <input type="hidden" name="patient_id" value="<?php echo $selected_patient['user_id']; ?>">

                    <div class="form-grid">
                        <div class="form-group">
                            <label>💊 Drug Name *</label>
                            <input type="text" name="drug_name" required placeholder="e.g. Metformin">
                        </div>
                        <div class="form-group">
                            <label>📏 Dosage *</label>
                            <input type="text" name="dosage" required placeholder="e.g. 500 mg">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>⏰ Daily Schedule *</label>
                        <input type="text" name="schedule" required placeholder="e.g. Twice daily after meals">
                    </div>

                    <!-- ── Daily Doses (NEW) ── -->
                    <div class="form-group" style="max-width:300px;">
                        <label>🔢 How many times per day? *</label>
                        <select name="daily_doses" required>
                            <option value="1">1 time / day</option>
                            <option value="2">2 times / day</option>
                            <option value="3">3 times / day</option>
                            <option value="4">4 times / day</option>
                            <option value="5">5 times / day</option>
                        </select>
                        <small style="color:#888;margin-top:6px;display:block;">
                            💡 The patient will set their own reminder times from their medications page.
                        </small>
                    </div>

                    <div class="form-group">
                        <label>🏥 Health Facility <span style="color:#888;font-weight:400;">(Optional)</span></label>
                        <select name="facility_id">
                            <option value="">— Private Clinic / Not Specified —</option>
                            <?php foreach($facilities as $facility): ?>
                                <option value="<?php echo $facility['facility_id']; ?>">
                                    <?php echo htmlspecialchars($facility['facility_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small style="color:#888;margin-top:5px;display:block;">
                            💡 Leave empty if prescribing from your private clinic
                        </small>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label>📅 Start Date *</label>
                            <input type="date" name="start_date" required>
                        </div>
                        <div class="form-group">
                            <label>📅 End Date (optional)</label>
                            <input type="date" name="end_date">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>📝 Additional Instructions</label>
                        <textarea name="instructions" placeholder="e.g. Take with food, avoid dairy"></textarea>
                    </div>

                    <button type="submit" name="prescribe" class="btn-primary">
                        💊 Prescribe Medication
                    </button>
                </form>
                <?php else: ?>
                    <div class="empty-state">
                        <span class="icon">🔒</span>
                        <p style="color:#e74c3c;font-weight:600;">⚠️ You have read-only access for this patient.</p>
                        <p style="font-size:.9rem;color:#666;margin-top:8px;">You cannot prescribe medications.</p>
                    </div>
                <?php endif; ?>
            </div>

        </div><!-- /.card -->
        <?php endif; ?>

    </main>
</div>

<!-- Lightbox -->
<div class="lightbox" id="lightbox" onclick="closeLightbox()">
    <div class="lightbox-content" onclick="event.stopPropagation()">
        <button class="lightbox-close" onclick="closeLightbox()">✕ Close</button>
        <img id="lightbox-image" src="" alt="Medical Image">
        <div class="lightbox-caption" id="lightbox-caption"></div>
    </div>
</div>

<script>
function switchTab(tab) {
    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.querySelector(`.tab[onclick="switchTab('${tab}')"]`).classList.add('active');
    document.getElementById(`${tab}-tab`).classList.add('active');
}

function openLightbox(imagePath, imageType) {
    if(imagePath.toLowerCase().endsWith('.pdf')) {
        window.open(imagePath, '_blank');
        return;
    }
    document.getElementById('lightbox-image').src   = imagePath;
    document.getElementById('lightbox-caption').textContent = imageType;
    document.getElementById('lightbox').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeLightbox() {
    document.getElementById('lightbox').classList.remove('active');
    document.body.style.overflow = 'auto';
}

document.addEventListener('keydown', e => { if(e.key === 'Escape') closeLightbox(); });
</script>
</body>
</html>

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

// Fetch doctor data
$user = [];
$query = "SELECT * FROM users WHERE user_id = $doctor_id";
$result = mysqli_query($conn, $query);
if($row = mysqli_fetch_assoc($result)) {
    $user = $row;
}

// Update profile
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $f_name = mysqli_real_escape_string($conn, trim($_POST['f_name']));
    $l_name = mysqli_real_escape_string($conn, trim($_POST['l_name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    
    $check_email = "SELECT * FROM users WHERE email = '$email' AND user_id != $doctor_id";
    $result = mysqli_query($conn, $check_email);
    
    if(mysqli_num_rows($result) > 0) {
        $error = 'Email is already used by another user';
    } else {
        $update_query = "UPDATE users SET f_name = '$f_name', l_name = '$l_name', email = '$email' WHERE user_id = $doctor_id";
        
        if(mysqli_query($conn, $update_query)) {
            $_SESSION['user_name'] = $f_name . ' ' . $l_name;
            $_SESSION['user_email'] = $email;
            $success = 'Profile updated successfully!';
            $user['f_name'] = $f_name;
            $user['l_name'] = $l_name;
            $user['email'] = $email;
        } else {
            $error = 'Error occurred: ' . mysqli_error($conn);
        }
    }
}

// Change password
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    if($current_password !== $user['user_password']) {
        $error = 'Current password is incorrect';
    } elseif($new_password !== $confirm_password) {
        $error = 'New passwords do not match';
    } elseif(strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        $update_query = "UPDATE users SET user_password = '$new_password' WHERE user_id = $doctor_id";
        
        if(mysqli_query($conn, $update_query)) {
            $success = 'Password changed successfully!';
            $user['user_password'] = $new_password;
        } else {
            $error = 'Error occurred: ' . mysqli_error($conn);
        }
    }
}

// Doctor statistics
$stats = [
    'total_patients' => 0,
    'total_visits' => 0,
    'total_appointments' => 0
];

$result = mysqli_query($conn, "SELECT COUNT(DISTINCT patient_id) as total FROM doctor_patients WHERE doctor_id = $doctor_id");
if($row = mysqli_fetch_assoc($result)) $stats['total_patients'] = $row['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM doctor_visits WHERE doctor_id = $doctor_id");
if($row = mysqli_fetch_assoc($result)) $stats['total_visits'] = $row['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM doctor_visits WHERE doctor_id = $doctor_id AND visit_date >= CURDATE()");
if($row = mysqli_fetch_assoc($result)) $stats['total_appointments'] = $row['total'];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link rel="stylesheet" href="../assests/css/style.css">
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
        .profile-header { background: linear-gradient(135deg, #50C878 0%, #27AE60 100%); padding: 40px; border-radius: 15px; margin-bottom: 30px; text-align: center; color: white; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .profile-avatar { width: 120px; height: 120px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 3rem; margin: 0 auto 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .profile-name { font-size: 2rem; font-weight: 700; margin-bottom: 10px; }
        .profile-email { font-size: 1.1rem; opacity: 0.9; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 12px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card .icon { font-size: 2.5rem; margin-bottom: 10px; }
        .stat-card h3 { font-size: 2rem; color: #2C3E50; margin-bottom: 5px; }
        .stat-card p { color: #7f8c8d; font-size: 0.9rem; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h3 { color: #2C3E50; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; font-size: 0.95rem; }
        .form-group input { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 1rem; transition: all 0.3s ease; }
        .form-group input:focus { outline: none; border-color: #27AE60; box-shadow: 0 0 0 3px rgba(39, 174, 96, 0.1); }
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; text-align: center; }
        .alert-success { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }
        .info-item { display: flex; justify-content: space-between; padding: 15px; background: #f8f9fa; border-radius: 8px; margin-bottom: 10px; }
        .info-label { color: #666; font-weight: 600; }
        .info-value { color: #2C3E50; font-weight: 500; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php $doctor_active_page = 'profile'; include __DIR__ . '/includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="top-bar">
                <h1>👤 Profile</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <?php if($success): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="profile-header">
                <div class="profile-avatar">👨‍⚕️</div>
                <div class="profile-name">Dr. <?php echo $user['f_name'] . ' ' . $user['l_name']; ?></div>
                <div class="profile-email">📧 <?php echo $user['email']; ?></div>
            </div>

            <div class="card">
                <h3>Account Information</h3>
                <div class="info-item">
                    <span class="info-label">🆔 User ID</span>
                    <span class="info-value">#<?php echo $user['user_id']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">👨‍⚕️ Full Name</span>
                    <span class="info-value">Dr. <?php echo $user['f_name'] . ' ' . $user['l_name']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">📧 Email</span>
                    <span class="info-value"><?php echo $user['email']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">🎭 Account Type</span>
                    <span class="info-value">Doctor</span>
                </div>
            </div>

            <div class="card">
                <h3>Update Personal Information</h3>
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>👤 First Name</label>
                            <input type="text" name="f_name" required value="<?php echo htmlspecialchars($user['f_name']); ?>">
                        </div>
                        <div class="form-group">
                            <label>👤 Last Name</label>
                            <input type="text" name="l_name" required value="<?php echo htmlspecialchars($user['l_name']); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>📧 Email</label>
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary" style="padding: 12px 30px; background: linear-gradient(135deg, #50C878 0%, #eaedeb 100%);">
                        💾 Save Changes
                    </button>
                </form>
            </div>

            <div class="card">
                <h3>Change Password</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>🔒 Current Password</label>
                        <input type="password" name="current_password" required placeholder="••••••••">
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>🔐 New Password</label>
                            <input type="password" name="new_password" required placeholder="At least 6 characters">
                        </div>
                        <div class="form-group">
                            <label>🔐 Confirm Password</label>
                            <input type="password" name="confirm_password" required placeholder="Re-enter password">
                        </div>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-primary" style="padding: 12px 30px; background: linear-gradient(135deg, #E74C3C 0%, #f7f8f9 100%);">
                        🔑 Change Password
                    </button>
                </form>
            </div>

        </main>
    </div>

</body>
</html>

<?php
session_start();
include '../includes/config.php';

$doctor_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$doctor_id) {
    header("Location: ../index.php");
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT user_id, f_name, l_name, specialization, description FROM users WHERE user_id = ? AND role = 'doctor'");
mysqli_stmt_bind_param($stmt, "i", $doctor_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$doctor = mysqli_fetch_assoc($result);

if (!$doctor) {
    die("Doctor not found.");
}

$avail_result = mysqli_query($conn, "SELECT * FROM doctor_availability WHERE doctor_id = $doctor_id ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday')");
$slots = [];
while ($row = mysqli_fetch_assoc($avail_result)) $slots[] = $row;

// Group by day
$slots_by_day = [];
foreach ($slots as $s) {
    $slots_by_day[$s['day_of_week']][] = $s;
}

$initials = strtoupper(substr($doctor['f_name'], 0, 1) . substr($doctor['l_name'], 0, 1));

// Day icons
$day_icons = [
    'Monday'    => '🌙',
    'Tuesday'   => '🔥',
    'Wednesday' => '⚡',
    'Thursday'  => '🌿',
    'Friday'    => '✨',
    'Saturday'  => '☀️',
    'Sunday'    => '🌸',
];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dr. <?php echo htmlspecialchars($doctor['f_name'] . ' ' . $doctor['l_name']); ?> - Medi-Connect</title>
    <link rel="stylesheet" href="../assests/css/style.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f4f8;
            color: #2C3E50;
            min-height: 100vh;
        }

        /* ── Navbar ── */
        .top-nav {
            background: linear-gradient(135deg, #1a2a4a, #2d4a7a);
            padding: 0 40px;
            height: 62px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 99;
            box-shadow: 0 2px 12px rgba(0,0,0,0.2);
        }

        .nav-logo {
            font-size: 1.15rem;
            font-weight: 700;
            color: #fff;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-btn {
            padding: 8px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 600;
            transition: all 0.2s;
        }

        .nav-btn-ghost {
            color: rgba(255,255,255,0.8);
            border: 1px solid rgba(255,255,255,0.2);
        }

        .nav-btn-ghost:hover { background: rgba(255,255,255,0.1); color: #fff; }

        .nav-btn-primary {
            background: #4A90E2;
            color: #fff;
        }

        .nav-btn-primary:hover {
            background: #2171c7;
            transform: translateY(-1px);
        }

        /* ── Hero Banner ── */
        .hero-banner {
            background: linear-gradient(135deg, #1a2a4a 0%, #2d4a7a 60%, #1a5fa8 100%);
            padding: 50px 40px;
            position: relative;
            overflow: hidden;
        }

        .hero-banner::before {
            content: '';
            position: absolute;
            top: -60px;
            right: -60px;
            width: 280px;
            height: 280px;
            background: rgba(74,144,226,0.15);
            border-radius: 50%;
        }

        .hero-banner::after {
            content: '';
            position: absolute;
            bottom: -80px;
            left: 30%;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.04);
            border-radius: 50%;
        }

        .hero-inner {
            max-width: 900px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            gap: 32px;
            position: relative;
            z-index: 1;
        }

        .doctor-avatar {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4A90E2, #50C878);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.4rem;
            font-weight: 800;
            color: #fff;
            flex-shrink: 0;
            border: 4px solid rgba(255,255,255,0.3);
            box-shadow: 0 8px 24px rgba(0,0,0,0.3);
            letter-spacing: -1px;
        }

        .hero-info { flex: 1; }

        .hero-name {
            font-size: 2rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 10px;
            line-height: 1.2;
        }

        .spec-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: rgba(255,255,255,0.15);
            border: 1px solid rgba(255,255,255,0.25);
            color: #fff;
            padding: 7px 18px;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: 600;
            backdrop-filter: blur(4px);
        }

        .no-spec-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: rgba(255,255,255,0.08);
            border: 1px dashed rgba(255,255,255,0.2);
            color: rgba(255,255,255,0.5);
            padding: 7px 18px;
            border-radius: 30px;
            font-size: 0.88rem;
        }

        /* ── Page Body ── */
        .page-body {
            max-width: 900px;
            margin: 32px auto;
            padding: 0 24px 60px;
        }

        /* ── Cards ── */
        .card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.06);
            padding: 30px;
            margin-bottom: 24px;
        }

        .card-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #1a2a4a;
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 2px solid #f0f4f8;
            display: flex;
            align-items: center;
            gap: 9px;
        }

        /* ── Description ── */
        .description-text {
            color: #4a5568;
            line-height: 1.85;
            font-size: 0.97rem;
        }

        .no-info {
            color: #9ca3af;
            font-size: 0.9rem;
            font-style: italic;
            text-align: center;
            padding: 20px;
        }

        /* ── Availability Grid ── */
        .availability-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 14px;
        }

        .day-card {
            background: linear-gradient(135deg, #f0f6ff, #e8f4fd);
            border: 1px solid #cce0ff;
            border-radius: 13px;
            padding: 16px;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .day-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 18px rgba(74,144,226,0.15);
        }

        .day-name {
            font-size: 0.88rem;
            font-weight: 700;
            color: #2d4a7a;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .time-slot {
            background: #fff;
            border-radius: 8px;
            padding: 7px 10px;
            margin-bottom: 6px;
            font-size: 0.85rem;
            color: #2C3E50;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
            border: 1px solid #dbeafe;
        }

        .time-slot:last-child { margin-bottom: 0; }

        .time-dot {
            width: 7px;
            height: 7px;
            background: #4A90E2;
            border-radius: 50%;
            flex-shrink: 0;
        }

        .no-slots {
            text-align: center;
            padding: 40px 20px;
            color: #9ca3af;
        }

        .no-slots .icon { font-size: 3rem; opacity: 0.3; margin-bottom: 10px; }
        .no-slots p { font-size: 0.9rem; }

        /* ── Book CTA ── */
        .book-cta {
            background: linear-gradient(135deg, #1a2a4a, #2d4a7a);
            border-radius: 18px;
            padding: 36px;
            text-align: center;
            margin-bottom: 24px;
            position: relative;
            overflow: hidden;
        }

        .book-cta::before {
            content: '';
            position: absolute;
            top: -40px; right: -40px;
            width: 160px; height: 160px;
            background: rgba(74,144,226,0.15);
            border-radius: 50%;
        }

        .book-cta h3 {
            color: #fff;
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
        }

        .book-cta p {
            color: rgba(255,255,255,0.65);
            font-size: 0.88rem;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .btn-book {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: linear-gradient(135deg, #4A90E2, #50C878);
            color: #fff;
            padding: 14px 36px;
            border-radius: 12px;
            text-decoration: none;
            font-size: 1rem;
            font-weight: 700;
            transition: all 0.25s;
            position: relative;
            z-index: 1;
            box-shadow: 0 4px 16px rgba(74,144,226,0.4);
        }

        .btn-book:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(74,144,226,0.5);
        }

        /* Back link */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #4A90E2;
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 600;
            margin-bottom: 24px;
            transition: gap 0.2s;
        }

        .back-link:hover { gap: 10px; }

        @media (max-width: 640px) {
            .hero-inner { flex-direction: column; text-align: center; }
            .hero-banner { padding: 36px 20px; }
            .hero-name { font-size: 1.5rem; }
            .doctor-avatar { width: 90px; height: 90px; font-size: 1.8rem; }
            .top-nav { padding: 0 20px; }
            .availability-grid { grid-template-columns: 1fr 1fr; }
        }
    </style>
</head>
<body>

<!-- Top Nav -->
<nav class="top-nav">
    <a href="../index.php" class="nav-logo">🏥 Medi-Connect</a>
    <div class="nav-links">
        <a href="../index.php" class="nav-btn nav-btn-ghost">Home</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="../<?php echo $_SESSION['role']; ?>/dashboard.php" class="nav-btn nav-btn-primary">Dashboard</a>
        <?php else: ?>
            <a href="../login.php" class="nav-btn nav-btn-primary">Login</a>
        <?php endif; ?>
    </div>
</nav>

<!-- Hero Banner -->
<div class="hero-banner">
    <div class="hero-inner">
        <div class="doctor-avatar"><?php echo $initials; ?></div>
        <div class="hero-info">
            <div class="hero-name">Dr. <?php echo htmlspecialchars($doctor['f_name'] . ' ' . $doctor['l_name']); ?></div>
            <?php if (!empty($doctor['specialization'])): ?>
                <div class="spec-badge">🩺 <?php echo htmlspecialchars($doctor['specialization']); ?></div>
            <?php else: ?>
                <div class="no-spec-badge">👨‍⚕️ General Practitioner</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Page Body -->
<div class="page-body">

    <a href="../index.php" class="back-link">← Back to Home</a>

    <!-- About -->
    <div class="card">
        <div class="card-title">📖 About Dr. <?php echo htmlspecialchars($doctor['f_name']); ?></div>
        <?php if (!empty($doctor['description'])): ?>
            <p class="description-text"><?php echo nl2br(htmlspecialchars($doctor['description'])); ?></p>
        <?php else: ?>
            <p class="no-info">No description available yet.</p>
        <?php endif; ?>
    </div>

    <!-- Available Hours -->
    <div class="card">
        <div class="card-title">🕐 Available Hours</div>
        <?php if (count($slots_by_day) > 0): ?>
        <div class="availability-grid">
            <?php foreach ($slots_by_day as $day => $day_slots): ?>
            <div class="day-card">
                <div class="day-name">
                    <?php echo $day_icons[$day] ?? '📅'; ?>
                    <?php echo $day; ?>
                </div>
                <?php foreach ($day_slots as $s): ?>
                <div class="time-slot">
                    <div class="time-dot"></div>
                    <?php echo date('h:i A', strtotime($s['start_time'])); ?> –
                    <?php echo date('h:i A', strtotime($s['end_time'])); ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="no-slots">
            <div class="icon">🗓️</div>
            <p>No availability hours set yet.<br>Please contact the clinic directly.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Book CTA -->
    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'patient'): ?>
    <div class="book-cta">
        <h3>📅 Ready to Book an Appointment?</h3>
        <p>Send a request to Dr. <?php echo htmlspecialchars($doctor['f_name']); ?> and get a confirmation</p>
        <a href="book-appointment.php?doctor_id=<?php echo $doctor['user_id']; ?>" class="btn-book">
            🗓️ Request Appointment
        </a>
    </div>
    <?php elseif (!isset($_SESSION['user_id'])): ?>
    <div class="book-cta">
        <h3>📅 Want to Book an Appointment?</h3>
        <p>Login to your account to request an appointment</p>
        <a href="../login.php" class="btn-book">🔐 Login to Book</a>
    </div>
    <?php endif; ?>

</div>

</body>
</html>

