<?php
session_start();
include '../includes/config.php';
include '../includes/ai-functions.php';

// Check login and patient permissions
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];

// Check if AI is available
$ai_status = ollama_get_status();
$ai_available = $ai_status['available'];
$fallback_active = defined('AI_FALLBACK_MODE') && AI_FALLBACK_MODE && !$ai_available;
$models = $ai_available ? ollama_get_models() : [];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Health Assistant - Medi-Connect</title>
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
        .page-description .warning {
            color: #e67e22;
            font-size: 0.9rem;
            margin-top: 10px;
            padding: 10px;
            background: #fff3cd;
            border-radius: 8px;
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
                <p>Welcome, <?php echo $patient_name; ?></p>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item">
                    <span class="icon">📊</span><span>Dashboard</span>
                </a>
                <a href="medical-records.php" class="menu-item">
                    <span class="icon">📋</span><span>Medical Records</span>
                </a>
                <a href="upload-document.php" class="menu-item">
                    <span class="icon">📤</span><span>Upload Document</span>
                </a>
                <a href="health-readings.php" class="menu-item">
                    <span class="icon">❤️</span><span>Health Readings</span>
                </a>
                <a href="medications.php" class="menu-item">
                    <span class="icon">💊</span><span>Medications</span>
                </a>
                <a href="appointments.php" class="menu-item">
                    <span class="icon">📅</span><span>Medical Visits</span>
                </a>
                <a href="share-records.php" class="menu-item">
                    <span class="icon">🔗</span><span>Share Records</span>
                </a>
                <a href="book-appointment.php" class="menu-item"><span class="icon">🗓️</span><span>Book Appointment</span></a>
                <a href="ai-assistant.php" class="menu-item active">
                    <span class="icon">🤖</span><span>AI Assistant</span>
                </a>
                <a href="ai-imaging-analysis.php" class="menu-item">
                    <span class="icon">📷</span><span>AI Imaging Analysis</span>
                </a>
                <a href="lab-analysis.php" class="menu-item">
                    <span class="icon">🧪</span><span>AI Lab Analysis</span>
                </a>
                <a href="lab-rag.php" class="menu-item"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
                <a href="profile.php" class="menu-item">
                    <span class="icon">👤</span><span>Profile</span>
                </a>
    </nav>
            
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="top-bar">
                <h1>🤖 AI Health Assistant</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <div class="page-description">
                <p>Ask any general question (health, sleep, nutrition, exercise, science, daily life, etc.).</p>
                <div class="warning">
                    ⚠️ <strong>Important:</strong> This AI assistant provides general health information only. It is not a substitute for professional medical advice, diagnosis, or treatment. Always consult your doctor for personalized medical guidance.
                </div>
            </div>

            <?php if (!$ai_available && !$fallback_active): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 20px; border-radius: 12px; margin-bottom: 20px; text-align: center;">
                <h3>⚠️ AI Service Unavailable</h3>
                <p><?php echo htmlspecialchars($ai_status['message']); ?></p>
                <ol style="text-align: left; max-width: 560px; margin: 15px auto;">
                    <li>Right-click the <strong>Ollama</strong> icon in the system tray → <strong>Quit</strong>.</li>
                    <li>Double-click <code>scripts/start-ollama.bat</code> in your Medi-Connect folder (or run <code>ollama serve</code> in PowerShell).</li>
                    <li>Wait until <code>http://127.0.0.1:11434</code> responds, then refresh this page.</li>
                    <li>Your configured model: <code><?php echo htmlspecialchars($ai_status['configured_model']); ?></code> (already installed if you pulled Qwen before).</li>
                </ol>
                <?php if (!empty($ai_status['models'])): ?>
                    <p style="margin-top: 10px;">Installed models: <?php echo htmlspecialchars(implode(', ', $ai_status['models'])); ?></p>
                <?php endif; ?>
            </div>
            <?php elseif ($ai_available && $ai_status['message'] !== ''): ?>
            <div style="background: #fff3cd; color: #856404; padding: 15px 20px; border-radius: 12px; margin-bottom: 20px; text-align: center;">
                ℹ️ <?php echo htmlspecialchars($ai_status['message']); ?>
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
                        <p>Your personal health assistant</p>
                    </div>
                    <div class="ai-status">
                        <span class="status-dot <?php echo $ai_available ? '' : ($fallback_active ? 'fallback' : 'offline'); ?>"></span>
                        <span><?php echo $ai_available ? 'Online' : ($fallback_active ? 'Fallback Mode' : 'Offline'); ?></span>
                    </div>
                </div>

                <div class="ai-offline-banner <?php echo $ai_available ? '' : 'active'; ?>">
                    <?php if ($fallback_active): ?>
                    ⚠️ Running in fallback mode. Start Ollama for full AI capabilities.
                    <?php else: ?>
                    Please make sure Ollama is running.
                    <?php endif; ?>
                </div>

                <div class="ai-chat-messages" id="chat-messages">
                    <div class="welcome-message">
                        <div class="icon">👋</div>
                        <h3>Hello, <?php echo explode(' ', $patient_name)[0]; ?>!</h3>
                        <p>I'm your AI health assistant. Ask me anything about your health.</p>
                    </div>
                </div>



                <div class="typing-indicator" id="typing-indicator">
                    <span></span><span></span><span></span>
                </div>

                <div class="ai-chat-input-area">
                    <textarea placeholder="Type your health question here..." rows="1" <?php echo ($ai_available || $fallback_active) ? '' : 'disabled'; ?>></textarea>
                    <button <?php echo ($ai_available || $fallback_active) ? '' : 'disabled'; ?>>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </button>
                </div>

                <div class="ai-disclaimer">
                    Medi-Connect AI provides general information only. Always consult your doctor for medical advice.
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
                userId: <?php echo (int)$patient_id; ?>,
                chatType: 'patient',
                welcomeHtml: welcomeHtml
            });
        });
    </script>
</body>
</html>

<?php
session_start();
include '../includes/config.php';
include '../includes/ai-functions.php';

// Check login and patient permissions
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];

// Fetch patient's imaging results with image status check
$imaging_results = [];
$query = "SELECT ir.imaging_id, ir.imaging_type, ir.report_text, ir.imaging_date, ir.image_path,
          mr.record_id, f.facility_name
          FROM imaging_results ir
          JOIN medical_records mr ON ir.record_id = mr.record_id
          JOIN facilities f ON mr.facility_id = f.facility_id
          WHERE mr.patient_id = $patient_id
          ORDER BY ir.imaging_date DESC";
$result = mysqli_query($conn, $query);
while ($row = mysqli_fetch_assoc($result)) {
    // Check if image file exists on disk
    $hasImage = false;
    if (!empty($row['image_path'])) {
        $fullPath = __DIR__ . '/../' . $row['image_path'];
        if (file_exists($fullPath)) {
            $hasImage = true;
        }
    }
    $row['has_image'] = $hasImage;
    $imaging_results[] = $row;
}

// Check if any records have images
$anyWithImage = count(array_filter($imaging_results, function($r) { return $r['has_image']; })) > 0;

$ai_available = ollama_is_available();
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Imaging Analysis - Medi-Connect</title>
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
        }
        .menu-item:hover, .menu-item.active {
            background: #f0f4ff;
            color: #4A90E2;
            border-left-color: #4A90E2;
        }
        .menu-item .icon { font-size: 1.3rem; }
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
        .top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
        .logout-btn {
            background: #E74C3C;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .logout-btn:hover { background: #c0392b; transform: translateY(-2px); }

        .imaging-results-grid {
            display: grid;
            gap: 12px;
            margin-bottom: 25px;
        }
        .imaging-result-card {
            background: white;
            padding: 18px 22px;
            border-radius: 12px;
            border: 2px solid #e0e0e0;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .imaging-result-card:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        .imaging-result-card.selected {
            border-color: #667eea;
            background: #f0f4ff;
        }
        .imaging-result-card .test-info h4 {
            color: #2c3e50;
            margin-bottom: 5px;
            font-size: 1rem;
        }
        .imaging-result-card .test-info p {
            color: #7f8c8d;
            font-size: 0.85rem;
        }
        .imaging-result-card .test-value {
            text-align: right;
        }
        .imaging-result-card .test-value .result {
            font-size: 1.2rem;
            font-weight: 700;
            color: #2c3e50;
        }
        .analyze-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 10px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            margin-bottom: 20px;
        }
        .analyze-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        .analyze-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        .ai-explanation-box {
            display: none;
            background: white;
            padding: 25px;
            border-radius: 12px;
            border-left: 4px solid #667eea;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .ai-explanation-box h4 {
            color: #667eea;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .ai-explanation-box .explanation-content {
            line-height: 1.8;
            color: #2c3e50;
        }
        .ai-explanation-box .explanation-content .error {
            color: #e74c3c;
        }
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #7f8c8d;
        }
        .empty-state .icon { font-size: 4rem; margin-bottom: 15px; }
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
                <p>Welcome, <?php echo $patient_name; ?></p>
            </div>
              <nav class="sidebar-menu">
      <a href="dashboard.php"       class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
      <a href="medical-records.php" class="menu-item"><span class="icon">📋</span><span>Medical Records</span></a>
      <a href="upload-document.php" class="menu-item"><span class="icon">📤</span><span>Upload Document</span></a>
      <a href="health-readings.php" class="menu-item"><span class="icon">❤️</span><span>Health Readings</span></a>
      <a href="medications.php"     class="menu-item"><span class="icon">💊</span><span>Medications</span></a>
      <a href="appointments.php"    class="menu-item"><span class="icon">📅</span><span>Medical Visits</span></a>
      <a href="share-records.php"   class="menu-item"><span class="icon">🔗</span><span>Share Records</span></a>
      <a href="book-appointment.php" class="menu-item"><span class="icon">🗓️</span><span>Book Appointment</span></a>
      <a href="ai-assistant.php"    class="menu-item"><span class="icon">🤖</span><span>AI Assistant</span></a>
      <a href="ai-imaging-analysis.php" class="menu-item active"><span class="icon">📷</span><span>AI Imaging Analysis</span></a>
      <a href="lab-analysis.php"    class="menu-item"><span class="icon">🧪</span><span>AI Lab Analysis</span></a>
      <a href="lab-rag.php"         class="menu-item"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
      <a href="profile.php"         class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
    </nav>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1>📷 AI Imaging Analysis</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <?php if (count($imaging_results) > 0): ?>
            <p style="color: #555; margin-bottom: 20px;">Select an imaging study below and click "Analyze with AI" to get a patient-friendly explanation of your X-ray/MRI/CT scan.</p>

<div class="imaging-results-grid" id="imaging-results-list">
                <?php foreach ($imaging_results as $ir): ?>
                <div class="imaging-result-card" data-imaging-id="<?php echo $ir['imaging_id']; ?>" data-has-image="<?php echo $ir['has_image'] ? 'true' : 'false'; ?>" data-image-path="<?php echo htmlspecialchars($ir['image_path']); ?>">
                    <div class="test-info">
                        <h4><?php echo htmlspecialchars($ir['imaging_type']); ?></h4>
                        <p>📍 <?php echo htmlspecialchars($ir['facility_name']); ?> &nbsp;|&nbsp; 📅 <?php echo $ir['imaging_date']; ?></p>
                        <?php if($ir['has_image']): ?>
                        <p style="font-size: 0.8rem; color: #27ae60;">📷 Image available (AI will analyze actual image)</p>
                        <?php else: ?>
                        <p style="font-size: 0.8rem; color: #e74c3c;">⚠️ No image (text-only analysis)</p>
                        <?php endif; ?>
                    </div>
                    <?php
                    $report_display = trim((string)($ir['report_text'] ?? ''));
                    $show_report = $report_display !== ''
                        && strcasecmp($report_display, 'view report') !== 0;
                    ?>
                    <?php if ($show_report): ?>
                    <div class="test-value">
                        <div class="result"><?php echo htmlspecialchars($report_display); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (!$anyWithImage): ?>
            <div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #ffc107;">
                <strong>⚠️ No Images Available for Analysis</strong>
                <p style="margin: 10px 0 0 0; font-size: 0.9rem;">None of your imaging records have actual images uploaded. The AI will only explain the text report, not analyze any medical images.</p>
                <p style="margin: 10px 0 0 0; font-size: 0.9rem;">To enable AI image analysis, ask your healthcare facility to upload the actual X-ray/MRI/CT scan images.</p>
            </div>
            <?php endif; ?>



            <!-- Always-open imaging chat -->
            <div class="ai-chat-container" id="imaging-chat-container" data-patient-id="<?php echo (int)$patient_id; ?>" style="margin-top:20px; background:#fff; border-radius:12px; padding:18px; border:1px solid #e9edf3;">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:10px;">
                    <h4 id="imaging-chat-header" style="margin:0; color:#667eea; font-size:1rem;">Select an imaging study to chat</h4>
                </div>
                <div id="imaging-chat-messages" style="max-height:260px; overflow:auto; padding:10px; background:#f8f9fa; border-radius:10px;">
                    <div class="welcome" style="color:#7f8c8d; font-size:0.9rem;">
                        Pick an imaging study above, then ask unlimited questions.
                    </div>
                </div>
                <div style="display:flex; gap:10px; margin-top:12px;">
                    <textarea id="imaging-chat-input" placeholder="Type your question about the selected imaging..." rows="1" style="flex:1; padding:12px; border:1px solid #e0e0e0; border-radius:10px; resize:none; font-size:0.95rem;" disabled></textarea>
                    <button id="imaging-chat-send" disabled style="background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); color:#fff; border:none; padding:12px 16px; border-radius:10px; cursor:not-allowed; min-width:48px;">
                        ➤
                    </button>
                </div>
                <div style="margin-top:10px; font-size:0.85rem; color:#e67e22;">
                    ⚠️ Medical info only—always discuss findings with your clinician.
                </div>
            </div>


            <?php else: ?>
            <div class="empty-state">
                <div class="icon">📷</div>
                <h3>No Imaging Studies Found</h3>
                <p>You don't have any X-rays, MRIs, or CT scans in your records yet.</p>
                <a href="upload-document.php" style="color: #667eea; text-decoration: none;">Upload Imaging →</a>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
(function(){
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.imaging-result-card');
        const imagingChatInput = document.getElementById('imaging-chat-input');
        const imagingChatSendBtn = document.getElementById('imaging-chat-send');
        const imagingChatMessages = document.getElementById('imaging-chat-messages');
        const imagingChatHeader = document.getElementById('imaging-chat-header');

        let selectedId = null;
        let selectedImagePath = null;
        const patientId = <?php echo (int)$patient_id; ?>;

        function escapeHtml(str) {
            return (str ?? '').toString()
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        function formatText(text) {
            return escapeHtml(text)
                .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                .replace(/`([^`]+)`/g, '<code>$1</code>')
                .replace(/\n/g, '<br>');
        }

        function appendMessage(role, content) {
            const div = document.createElement('div');
            div.className = role === 'user' ? 'imaging-chat-msg user' : 'imaging-chat-msg assistant';
            div.innerHTML = '<div class="bubble">' + formatText(content) + '</div>';
            imagingChatMessages.appendChild(div);
            imagingChatMessages.scrollTop = imagingChatMessages.scrollHeight;
        }

        function appendTyping() {
            const div = document.createElement('div');
            div.className = 'imaging-chat-msg assistant typing';
            div.innerHTML = '<div class="bubble"><div class="typing-indicator active" style="display:flex;"><span></span><span></span><span></span></div></div>';
            imagingChatMessages.appendChild(div);
            imagingChatMessages.scrollTop = imagingChatMessages.scrollHeight;
            return div;
        }

        function setChatEnabled(enabled, reason) {
            if (imagingChatInput) imagingChatInput.disabled = !enabled;
            if (imagingChatSendBtn) imagingChatSendBtn.disabled = !enabled;
            if (imagingChatHeader) {
                imagingChatHeader.textContent = enabled
                    ? 'Ask questions about the selected imaging study'
                    : (reason || 'Select an imaging study to chat');
            }
        }

        cards.forEach(card => {
            card.addEventListener('click', function() {
                cards.forEach(c => c.classList.remove('selected'));
                this.classList.add('selected');

                selectedId = this.dataset.imagingId ? String(this.dataset.imagingId) : null;
                selectedImagePath = this.dataset.imagePath ? String(this.dataset.imagePath) : null;

                if (selectedId) {
                    setChatEnabled(true);
                    if (imagingChatInput) imagingChatInput.value = '';
                    loadChatHistory(selectedId);
                } else {
                    setChatEnabled(false, 'Select an imaging study to chat');
                    if (imagingChatMessages) {
                        imagingChatMessages.innerHTML = '<div class="welcome" style="color:#7f8c8d; font-size:0.9rem;">Pick an imaging study above to open its own chat.</div>';
                    }
                }
            });
        });

        setChatEnabled(false, 'Select an imaging study to chat');

        async function loadChatHistory(imagingId) {
            if (!imagingId) {
                imagingChatMessages.innerHTML = '<div class="welcome" style="color:#7f8c8d; font-size:0.9rem;">Pick an imaging study above to open its own chat.</div>';
                return;
            }

            imagingChatMessages.innerHTML = '<div class="welcome" style="color:#7f8c8d; font-size:0.9rem;">Loading saved chat history...</div>';

            try {
                const response = await fetch(`../includes/ai-api.php?action=history&user_id=${patientId}&chat_type=patient&result_id=${imagingId}&record_context=imaging`);
                const data = await response.json();

                if (data.success && Array.isArray(data.history) && data.history.length > 0) {
                    imagingChatMessages.innerHTML = '';
                    data.history.forEach(msg => {
                        appendMessage(msg.role === 'assistant' ? 'assistant' : 'user', msg.message);
                    });
                } else {
                    imagingChatMessages.innerHTML = '<div class="welcome" style="color:#7f8c8d; font-size:0.9rem;">No saved chat history yet. Ask a question to start the conversation.</div>';
                }
            } catch (error) {
                imagingChatMessages.innerHTML = '<div class="welcome" style="color:#7f8c8d; font-size:0.9rem;">Unable to load saved chat history.</div>';
                console.error('Failed to load imaging chat history:', error);
            }
        }

        async function sendImagingChat() {
            if (!selectedId) {
                alert('Please select an imaging study first.');
                return;
            }
            const message = (imagingChatInput.value || '').trim();
            if (!message) return;

            imagingChatInput.disabled = true;
            if (imagingChatSendBtn) imagingChatSendBtn.disabled = true;

            appendMessage('user', message);
            imagingChatInput.value = '';

            const typingNode = appendTyping();

            try {
                const formData = new FormData();
                formData.append('action', 'imaging_chat');
                formData.append('imaging_id', selectedId);
                formData.append('result_id', selectedId);
                formData.append('user_id', patientId);
                formData.append('message', message);
                formData.append('record_context', 'imaging');

                const response = await fetch('../includes/ai-api.php', {
                    method: 'POST',
                    body: formData
                });

                let data;
                try {
                    data = await response.json();
                } catch (e) {
                    const raw = await response.text();
                    if (typingNode) typingNode.remove();
                    appendMessage('assistant', 'AI request failed (invalid JSON). HTTP: ' + response.status + '\n' + raw);
                    return;
                }

                if (typingNode) typingNode.remove();

                if (data && data.success) {
                    await loadChatHistory(selectedId);
                } else {
                    const err = (data && data.error) ? data.error : 'Failed to analyze';
                    appendMessage('assistant', 'Error: ' + err);
                }
            } catch (err) {
                if (typingNode) typingNode.remove();
                appendMessage('assistant', 'Unable to connect to AI service. Please ensure your AI server is running.');
            } finally {
                imagingChatInput.disabled = false;
                if (imagingChatSendBtn) imagingChatSendBtn.disabled = false;
                imagingChatInput.focus();
            }
        }

        if (imagingChatSendBtn) {
            imagingChatSendBtn.addEventListener('click', (e) => {
                e.preventDefault();
                sendImagingChat();
            });
        }

        if (imagingChatInput) {
            imagingChatInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendImagingChat();
                }
            });
        }
    });
})();
    </script>
</body>
</html>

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
    <link rel="stylesheet" href="../assests/css/style.css">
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
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>🏥 Medi-Connect</h2>
                <p>Welcome, <?php echo $patient_name; ?></p>
            </div>
           <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
                <a href="medical-records.php" class="menu-item"><span class="icon">📋</span><span>Medical Records</span></a>
                <a href="upload-document.php" class="menu-item"><span class="icon">📤</span><span>Upload Document</span></a>
                <a href="health-readings.php" class="menu-item "><span class="icon">❤️</span><span>Health Readings</span></a>
                <a href="medications.php" class="menu-item"><span class="icon">💊</span><span>Medications</span></a>
                <a href="appointments.php" class="menu-item active"><span class="icon">📅</span><span>Medical Visits</span></a>
                <a href="share-records.php" class="menu-item"><span class="icon">🔗</span><span>Share Records</span></a>
                <a href="book-appointment.php" class="menu-item"><span class="icon">🗓️</span><span>Book Appointment</span></a>
                <a href="ai-assistant.php" class="menu-item"><span class="icon">🤖</span><span>AI Assistant</span></a>
                <a href="ai-imaging-analysis.php" class="menu-item"><span class="icon">📷</span><span>AI Imaging Analysis</span></a>
                <a href="lab-analysis.php" class="menu-item"><span class="icon">🧪</span><span>AI Lab Analysis</span></a>
                <a href="lab-rag.php" class="menu-item"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
                <a href="profile.php" class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
            </nav>
        </aside>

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

<?php
session_start();
include '../includes/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id   = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];
$success = '';
$error   = '';

// ── Book a new appointment ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    $doctor_id      = intval($_POST['doctor_id']);
    $facility_id    = intval($_POST['facility_id']);
    $requested_date = mysqli_real_escape_string($conn, $_POST['requested_date']);
    $requested_time = mysqli_real_escape_string($conn, $_POST['requested_time']);
    $reason         = mysqli_real_escape_string($conn, trim($_POST['reason']));

    // Patient must have given that doctor access
    $chk = "SELECT permission_id FROM access_permissions
             WHERE patient_id = $patient_id AND viewer_user_id = $doctor_id
             LIMIT 1";
    $res = mysqli_query($conn, $chk);

    if (mysqli_num_rows($res) == 0) {
        $error = '❌ You must share your records with this doctor first (Share Records page).';
    } else {
        // Avoid duplicate pending request for the same doctor+date
        $dup = "SELECT appointment_id FROM appointments
                WHERE patient_id = $patient_id AND doctor_id = $doctor_id
                  AND requested_date = '$requested_date' AND status = 'pending'
                LIMIT 1";
        $res2 = mysqli_query($conn, $dup);
        if (mysqli_num_rows($res2) > 0) {
            $error = '❌ You already have a pending request with this doctor on that date.';
        } else {
            $get_max = "SELECT MAX(appointment_id) as m FROM appointments";
            $row     = mysqli_fetch_assoc(mysqli_query($conn, $get_max));
            $new_id  = ($row['m'] ?? 0) + 1;

            $ins = "INSERT INTO appointments
                      (appointment_id, patient_id, doctor_id, facility_id,
                       requested_date, requested_time, reason)
                    VALUES
                      ($new_id, $patient_id, $doctor_id, $facility_id,
                       '$requested_date', '$requested_time', '$reason')";

            if (mysqli_query($conn, $ins)) {
                $success = '✅ Appointment request sent successfully!';
            } else {
                $error = '❌ Error: ' . mysqli_error($conn);
            }
        }
    }
}

// ── Accept doctor's reschedule proposal ────────────────────
if (isset($_GET['accept_reschedule']) && is_numeric($_GET['accept_reschedule'])) {
    $appt_id = intval($_GET['accept_reschedule']);
    $upd = "UPDATE appointments
            SET status = 'accepted'
            WHERE appointment_id = $appt_id AND patient_id = $patient_id
              AND status = 'rescheduled'";
    if (mysqli_query($conn, $upd)) {
        $success = '✅ Reschedule accepted!';
    }
}

// ── Cancel an appointment ───────────────────────────────────
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $appt_id = intval($_GET['cancel']);
    $del = "DELETE FROM appointments
            WHERE appointment_id = $appt_id AND patient_id = $patient_id
              AND status IN ('pending','rescheduled')";
    if (mysqli_query($conn, $del)) {
        $success = '✅ Appointment cancelled.';
    }
}

// ── Doctors who have access (the patient shared with them) ──
$doctors = [];
$q = "SELECT u.user_id, u.f_name, u.l_name
      FROM users u
      INNER JOIN access_permissions ap ON u.user_id = ap.viewer_user_id
      WHERE ap.patient_id = $patient_id AND u.role = 'doctor'
      ORDER BY u.f_name";
$res = mysqli_query($conn, $q);
while ($row = mysqli_fetch_assoc($res)) $doctors[] = $row;

// ── Facilities ──────────────────────────────────────────────
$facilities = [];
$res = mysqli_query($conn, "SELECT * FROM facilities ORDER BY facility_name");
while ($row = mysqli_fetch_assoc($res)) $facilities[] = $row;

// ── All appointments for this patient ──────────────────────
$appointments = [];
$q = "SELECT a.*,
             u.f_name AS doc_fname, u.l_name AS doc_lname,
             f.facility_name
      FROM appointments a
      JOIN users u ON a.doctor_id = u.user_id
      JOIN facilities f ON a.facility_id = f.facility_id
      WHERE a.patient_id = $patient_id
      ORDER BY a.created_at DESC";
$res = mysqli_query($conn, $q);
while ($row = mysqli_fetch_assoc($res)) $appointments[] = $row;
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book Appointment</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    /* ── layout ── */
    .dashboard-container{display:flex;min-height:100vh;background:#f5f7fa}
    .sidebar{width:280px;background:white;box-shadow:2px 0 10px rgba(0,0,0,.1);position:fixed;height:100vh;overflow-y:auto}
    .sidebar-header{padding:25px 20px;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white}
    .sidebar-header h2{font-size:1.3rem;margin-bottom:5px}
    .sidebar-header p{font-size:.9rem;opacity:.9}
    .sidebar-menu{padding:20px 0}
    .menu-item{padding:15px 25px;color:#333;text-decoration:none;display:flex;align-items:center;gap:12px;transition:all .3s;border-left:3px solid transparent}
    .menu-item:hover,.menu-item.active{background:#f0f4ff;color:#4A90E2;border-left-color:#4A90E2}
    .menu-item .icon{font-size:1.3rem}
    .main-content{margin-left:280px;flex:1;padding:30px}
    .top-bar{background:white;padding:20px 30px;border-radius:15px;margin-bottom:30px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 2px 10px rgba(0,0,0,.05)}
    .top-bar h1{color:#2C3E50;font-size:1.8rem}
    .logout-btn{background:#E74C3C;color:white;padding:10px 20px;border-radius:8px;text-decoration:none}
    .logout-btn:hover{background:#c0392b}

    /* ── cards ── */
    .card{background:white;padding:25px;border-radius:15px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:25px}
    .card h3{color:#2C3E50;margin-bottom:20px;padding-bottom:15px;border-bottom:2px solid #f0f0f0}

    /* ── form ── */
    .form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin-bottom:20px}
    .form-group{margin-bottom:18px}
    .form-group label{display:block;margin-bottom:8px;color:#333;font-weight:600;font-size:.95rem}
    .form-group input,.form-group select,.form-group textarea{width:100%;padding:12px 15px;border:2px solid #e0e0e0;border-radius:10px;font-size:1rem;transition:all .3s;font-family:inherit}
    .form-group input:focus,.form-group select:focus,.form-group textarea:focus{outline:none;border-color:#4A90E2;box-shadow:0 0 0 3px rgba(74,144,226,.1)}
    .form-group textarea{resize:vertical;min-height:80px}

    /* ── alerts ── */
    .alert{padding:15px 20px;border-radius:10px;margin-bottom:20px;text-align:center}
    .alert-success{background:#d4edda;color:#155724;border:2px solid #c3e6cb}
    .alert-error{background:#f8d7da;color:#721c24;border:2px solid #f5c6cb}

    /* ── appointment cards ── */
    .appt-card{padding:20px;border-radius:12px;margin-bottom:15px;border-left:5px solid #4A90E2;background:#f8f9fa;transition:all .3s}
    .appt-card:hover{transform:translateX(4px);box-shadow:0 4px 15px rgba(0,0,0,.1)}
    .appt-card.status-pending   {border-left-color:#f39c12;background:#fffbf0}
    .appt-card.status-accepted  {border-left-color:#27AE60;background:#f0faf4}
    .appt-card.status-rejected  {border-left-color:#e74c3c;background:#fff5f5}
    .appt-card.status-rescheduled{border-left-color:#8e44ad;background:#f9f5ff}

    .appt-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px}
    .appt-doctor{font-size:1.15rem;font-weight:700;color:#2C3E50}
    .status-badge{padding:5px 14px;border-radius:20px;font-size:.82rem;font-weight:700}
    .badge-pending    {background:#fff3cd;color:#856404}
    .badge-accepted   {background:#d4edda;color:#155724}
    .badge-rejected   {background:#f8d7da;color:#721c24}
    .badge-rescheduled{background:#e8daef;color:#6c3483}

    .appt-meta{color:#666;font-size:.9rem;margin-bottom:10px}
    .appt-meta span{margin-right:15px}

    .reschedule-box{margin-top:12px;padding:15px;background:white;border-radius:10px;border:2px dashed #8e44ad}
    .reschedule-box h4{color:#8e44ad;margin-bottom:8px}

    .action-row{display:flex;gap:10px;margin-top:12px;flex-wrap:wrap}
    .btn-sm{padding:7px 16px;border-radius:8px;font-size:.85rem;font-weight:600;cursor:pointer;text-decoration:none;border:none}
    .btn-accept{background:#27AE60;color:white}
    .btn-accept:hover{background:#229954}
    .btn-cancel{background:#e74c3c;color:white}
    .btn-cancel:hover{background:#c0392b}

    .btn-toggle{background:#4A90E2;color:white;padding:12px 25px;border:none;border-radius:10px;cursor:pointer;font-weight:600;margin-bottom:20px;transition:all .3s}
    .btn-toggle:hover{background:#357ABD}
    .btn-primary{padding:13px 35px;font-size:1rem;background:linear-gradient(135deg,#4A90E2 0%,#357ABD 100%);color:white;border:none;border-radius:10px;cursor:pointer;font-weight:600;transition:all .3s}
    .btn-primary:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(74,144,226,.3)}

    .add-form{display:none;background:#f0f4ff;padding:25px;border-radius:15px;margin-bottom:25px;border:2px dashed #4A90E2}
    .add-form.active{display:block;animation:slideDown .3s ease}
    @keyframes slideDown{from{opacity:0;transform:translateY(-15px)}to{opacity:1;transform:translateY(0)}}

    .empty-state{text-align:center;padding:50px 20px;color:#7f8c8d}
    .empty-state .icon{font-size:4rem;opacity:.25;margin-bottom:15px}

    .info-box{background:linear-gradient(135deg,#e8f5e9 0%,#c8e6c9 100%);padding:18px;border-radius:12px;margin-bottom:22px;border-left:4px solid #4caf50}
    .info-box p{color:#2e7d32;margin:4px 0;line-height:1.6}
  </style>
</head>
<body>
<div class="dashboard-container">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-header">
      <h2>🏥 Medi-Connect</h2>
      <p>Welcome, <?php echo htmlspecialchars($patient_name); ?></p>
    </div>
    <nav class="sidebar-menu">
      <a href="dashboard.php"       class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
      <a href="medical-records.php" class="menu-item"><span class="icon">📋</span><span>Medical Records</span></a>
      <a href="upload-document.php" class="menu-item"><span class="icon">📤</span><span>Upload Document</span></a>
      <a href="health-readings.php" class="menu-item"><span class="icon">❤️</span><span>Health Readings</span></a>
      <a href="medications.php"     class="menu-item"><span class="icon">💊</span><span>Medications</span></a>
      <a href="appointments.php"    class="menu-item"><span class="icon">📅</span><span>Medical Visits</span></a>
      <a href="share-records.php"   class="menu-item"><span class="icon">🔗</span><span>Share Records</span></a>
      <a href="book-appointment.php" class="menu-item active"><span class="icon">🗓️</span><span>Book Appointment</span></a>
      <a href="ai-assistant.php"    class="menu-item"><span class="icon">🤖</span><span>AI Assistant</span></a>
      <a href="ai-imaging-analysis.php" class="menu-item"><span class="icon">📷</span><span>AI Imaging Analysis</span></a>
      <a href="lab-analysis.php"    class="menu-item"><span class="icon">🧪</span><span>AI Lab Analysis</span></a>
      <a href="lab-rag.php"         class="menu-item"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
      <a href="profile.php"         class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
    </nav>
  </aside>

  <!-- Main -->
  <main class="main-content">
    <div class="top-bar">
      <h1>🗓️ Book Appointment</h1>
      <a href="../logout.php" class="logout-btn">Logout</a>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <!-- Info -->
    <div class="info-box">
      <p>• You can only request appointments with doctors you have already shared your records with.</p>
      <p>• The doctor will accept, reject, or propose a new time.</p>
      <p>• You can cancel a pending or rescheduled request at any time.</p>
    </div>

    <!-- Book button -->
    <button class="btn-toggle" onclick="toggleForm()">➕ New Appointment Request</button>

    <!-- Book form -->
    <div class="add-form" id="bookForm">
      <h3 style="color:#4A90E2;margin-bottom:18px">📋 Appointment Details</h3>

      <?php if (count($doctors) == 0): ?>
        <p style="color:#e74c3c">⚠️ You haven't shared your records with any doctor yet.
        Go to <a href="share-records.php">Share Records</a> first.</p>
      <?php else: ?>
        <form method="POST">
          <div class="form-grid">
            <div class="form-group">
              <label>👨‍⚕️ Doctor</label>
              <select name="doctor_id" required>
                <option value="">Choose Doctor</option>
                <?php foreach ($doctors as $d): ?>
                  <option value="<?php echo $d['user_id']; ?>">
                    Dr. <?php echo htmlspecialchars($d['f_name'] . ' ' . $d['l_name']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>🏥 Facility</label>
              <select name="facility_id" required>
                <option value="">Choose Facility</option>
                <?php foreach ($facilities as $f): ?>
                  <option value="<?php echo $f['facility_id']; ?>">
                    <?php echo htmlspecialchars($f['facility_name']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label>📅 Preferred Date</label>
              <input type="date" name="requested_date" required min="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="form-group">
              <label>🕐 Preferred Time</label>
              <input type="time" name="requested_time" required>
            </div>
          </div>
          <div class="form-group">
            <label>💬 Reason for Visit</label>
            <textarea name="reason" required placeholder="Describe your complaint or reason..."></textarea>
          </div>
          <div style="display:flex;gap:12px">
            <button type="submit" name="book_appointment" class="btn-primary">📨 Send Request</button>
            <button type="button" class="btn-toggle" style="background:#95a5a6" onclick="toggleForm()">✕ Cancel</button>
          </div>
        </form>
      <?php endif; ?>
    </div>

    <!-- Appointment list -->
    <div class="card">
      <h3>🗓️ My Appointments (<?php echo count($appointments); ?>)</h3>

      <?php if (count($appointments) > 0): ?>
        <?php foreach ($appointments as $a): ?>
          <div class="appt-card status-<?php echo $a['status']; ?>">

            <div class="appt-header">
              <div class="appt-doctor">
                👨‍⚕️ Dr. <?php echo htmlspecialchars($a['doc_fname'] . ' ' . $a['doc_lname']); ?>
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

            <div class="appt-meta">
              <span>🏥 <?php echo htmlspecialchars($a['facility_name']); ?></span>
              <span>📅 <?php echo $a['requested_date']; ?> at <?php echo substr($a['requested_time'], 0, 5); ?></span>
              <span>📝 <?php echo htmlspecialchars($a['reason']); ?></span>
            </div>

            <!-- Doctor's note (rejection / general) -->
            <?php if (!empty($a['doctor_note']) && $a['status'] != 'rescheduled'): ?>
              <div style="padding:10px;background:white;border-radius:8px;color:#555;font-size:.9rem">
                💬 Doctor's note: <?php echo htmlspecialchars($a['doctor_note']); ?>
              </div>
            <?php endif; ?>

            <!-- Reschedule proposal -->
            <?php if ($a['status'] == 'rescheduled'): ?>
              <div class="reschedule-box">
                <h4>🔄 Doctor proposed a new time</h4>
                <p>📅 <?php echo $a['alt_date']; ?> at <?php echo substr($a['alt_time'], 0, 5); ?></p>
                <?php if (!empty($a['doctor_note'])): ?>
                  <p>💬 <?php echo htmlspecialchars($a['doctor_note']); ?></p>
                <?php endif; ?>
                <div class="action-row">
                  <a href="?accept_reschedule=<?php echo $a['appointment_id']; ?>"
                     class="btn-sm btn-accept"
                     onclick="return confirm('Accept this new time?')">✅ Accept</a>
                  <a href="?cancel=<?php echo $a['appointment_id']; ?>"
                     class="btn-sm btn-cancel"
                     onclick="return confirm('Cancel this appointment?')">❌ Decline & Cancel</a>
                </div>
              </div>
            <?php endif; ?>

            <!-- Cancel button for pending -->
            <?php if ($a['status'] == 'pending'): ?>
              <div class="action-row">
                <a href="?cancel=<?php echo $a['appointment_id']; ?>"
                   class="btn-sm btn-cancel"
                   onclick="return confirm('Cancel this appointment request?')">🗑️ Cancel Request</a>
              </div>
            <?php endif; ?>

          </div>
        <?php endforeach; ?>

      <?php else: ?>
        <div class="empty-state">
          <div class="icon">🗓️</div>
          <p>No appointment requests yet. Click <strong>New Appointment Request</strong> to start.</p>
        </div>
      <?php endif; ?>
    </div>

  </main>
</div>

<script>
  function toggleForm() {
    const f = document.getElementById('bookForm');
    f.classList.toggle('active');
    if (f.classList.contains('active')) f.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }
</script>
</body>
</html>

<?php
session_start();
include '../includes/config.php';

// ✅ SECURITY: Check authentication
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

// ✅ SECURITY: Sanitize inputs
$patient_id   = intval($_SESSION['user_id']);
$patient_name = htmlspecialchars($_SESSION['user_name']);

// Initialize stats
$stats = [
    'total_records' => 0,
    'total_readings' => 0,
    'active_medications' => 0,
    'total_visits' => 0,
    'upcoming_appointments' => 0,
    'pending_appointments' => 0,
    'shared_with' => 0,
    'total_appointments' => 0
];

// ✅ SECURE: Total records
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM medical_records WHERE patient_id = ?");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_records'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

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

// ✅ SECURE: Total visits
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM doctor_visits WHERE patient_id = ?");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_visits'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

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

// ✅ SECURE: Records by type
$records_by_type = ['LAB' => 0, 'Image' => 0, 'Text' => 0];
$stmt = mysqli_prepare($conn, "SELECT record_type, COUNT(*) as cnt FROM medical_records WHERE patient_id = ? GROUP BY record_type");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        if(isset($records_by_type[$row['record_type']])) {
            $records_by_type[$row['record_type']] = intval($row['cnt']);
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
$stats['total_appointments'] = array_sum($apt_dist);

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

<?php
session_start();
include '../includes/config.php';

// ✅ SECURITY: Check authentication
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

// ✅ SECURITY: Sanitize inputs
$patient_id   = intval($_SESSION['user_id']);
$patient_name = htmlspecialchars($_SESSION['user_name']);

// Initialize stats
$stats = [
    'total_records' => 0,
    'total_readings' => 0,
    'active_medications' => 0,
    'total_visits' => 0,
    'upcoming_appointments' => 0,
    'pending_appointments' => 0,
    'shared_with' => 0,
    'total_appointments' => 0
];

// ✅ SECURE: Total records
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM medical_records WHERE patient_id = ?");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_records'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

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

// ✅ SECURE: Total visits
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM doctor_visits WHERE patient_id = ?");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    if($row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
        $stats['total_visits'] = intval($row['total']);
    }
    mysqli_stmt_close($stmt);
}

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

// ✅ SECURE: Records by type
$records_by_type = ['LAB' => 0, 'Image' => 0, 'Text' => 0];
$stmt = mysqli_prepare($conn, "SELECT record_type, COUNT(*) as cnt FROM medical_records WHERE patient_id = ? GROUP BY record_type");
if($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        if(isset($records_by_type[$row['record_type']])) {
            $records_by_type[$row['record_type']] = intval($row['cnt']);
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
$stats['total_appointments'] = array_sum($apt_dist);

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
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; }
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
        .charts-row-3 { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 25px; }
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
    </style>
</head>
<body>
<div class="dashboard-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>🏥 Medi-Connect</h2>
            <p>Welcome, <?php echo $patient_name; ?></p>
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item active"><span class="icon">📊</span><span>Dashboard</span></a>
            <a href="medical-records.php" class="menu-item"><span class="icon">📋</span><span>Medical Records</span></a>
            <a href="upload-document.php" class="menu-item"><span class="icon">📤</span><span>Upload Document</span></a>
            <a href="health-readings.php" class="menu-item"><span class="icon">❤️</span><span>Health Readings</span></a>
            <a href="medications.php" class="menu-item"><span class="icon">💊</span><span>Medications</span></a>
            <a href="appointments.php" class="menu-item"><span class="icon">📅</span><span>Medical Visits</span></a>
            <a href="share-records.php" class="menu-item"><span class="icon">🔗</span><span>Share Records</span></a>
            <a href="book-appointment.php" class="menu-item"><span class="icon">🗓️</span><span>Book Appointment</span></a>
            <a href="ai-assistant.php" class="menu-item"><span class="icon">🤖</span><span>AI Assistant</span></a>
            <a href="ai-imaging-analysis.php" class="menu-item"><span class="icon">📷</span><span>AI Imaging Analysis</span></a>
            <a href="lab-analysis.php" class="menu-item"><span class="icon">🧪</span><span>AI Lab Analysis</span></a>
            <a href="lab-rag.php" class="menu-item"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
            <a href="profile.php" class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
        </nav>
    </aside>

    <main class="main-content">
        <div class="top-bar">
            <h1>Dashboard</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <div class="section-title">📌 My Health Summary</div>
        <div class="stats-grid">
            <div class="stat-card c1">
                <div class="icon">📋</div>
                <h3><?php echo $stats['total_records']; ?></h3>
                <p>Medical Records</p>
            </div>
            <div class="stat-card c2">
                <div class="icon">❤️</div>
                <h3><?php echo $stats['total_readings']; ?></h3>
                <p>Health Readings</p>
            </div>
            <div class="stat-card c3">
                <div class="icon">💊</div>
                <h3><?php echo $stats['active_medications']; ?></h3>
                <p>Active Medications</p>
            </div>
        </div>

        <div class="section-title">📈 Activity</div>
        <div class="stats-grid-2">
            <div class="stat-card c4">
                <div class="icon">🩺</div>
                <h3><?php echo $stats['total_visits']; ?></h3>
                <p>Completed Visits</p>
            </div>
            <div class="stat-card c5">
                <div class="icon">🗓️</div>
                <h3><?php echo $stats['upcoming_appointments']; ?></h3>
                <p>Upcoming Appointments</p>
            </div>
            <div class="stat-card c6">
                <div class="icon">🔗</div>
                <h3><?php echo $stats['shared_with']; ?></h3>
                <p>Shared With</p>
            </div>
            <div class="stat-card c7">
                <div class="icon">📅</div>
                <h3><?php echo $stats['total_appointments']; ?></h3>
                <p>All Appointments</p>
            </div>
        </div>

        <div class="charts-row-3">
            <div class="chart-card">
                <h3>📊 Doctor Visits — Last 6 Months</h3>
                <div class="chart-wrap">
                    <canvas id="visitsChart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <h3>🍩 Records by Type</h3>
                <div class="chart-wrap-sm">
                    <canvas id="recordsTypeChart"></canvas>
                </div>
                <div style="margin-top:12px;">
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:5px;font-size:0.82rem;">
                        <div style="width:10px;height:10px;border-radius:50%;background:#10B981"></div>
                        <span>🧪 Lab Tests</span>
                        <span style="margin-left:auto;font-weight:700;"><?php echo $records_by_type['LAB']; ?></span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;margin-bottom:5px;font-size:0.82rem;">
                        <div style="width:10px;height:10px;border-radius:50%;background:#F59E0B"></div>
                        <span>📷 Imaging</span>
                        <span style="margin-left:auto;font-weight:700;"><?php echo $records_by_type['Image']; ?></span>
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;font-size:0.82rem;">
                        <div style="width:10px;height:10px;border-radius:50%;background:#6366F1"></div>
                        <span>📄 Other</span>
                        <span style="margin-left:auto;font-weight:700;"><?php echo $records_by_type['Text']; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <?php if($stats['total_appointments'] > 0): ?>
        <div class="chart-card" style="margin-bottom:25px;">
            <h3>📅 Appointment Status Overview</h3>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:15px;">
                <div style="text-align:center;padding:20px;background:#fef3c7;border-radius:12px;">
                    <div style="font-size:2rem;font-weight:800;color:#92400e;"><?php echo $apt_dist['pending']; ?></div>
                    <div style="font-size:0.85rem;color:#92400e;margin-top:4px;">⏳ Pending</div>
                </div>
                <div style="text-align:center;padding:20px;background:#d1fae5;border-radius:12px;">
                    <div style="font-size:2rem;font-weight:800;color:#065f46;"><?php echo $apt_dist['accepted']; ?></div>
                    <div style="font-size:0.85rem;color:#065f46;margin-top:4px;">✅ Accepted</div>
                </div>
                <div style="text-align:center;padding:20px;background:#fee2e2;border-radius:12px;">
                    <div style="font-size:2rem;font-weight:800;color:#991b1b;"><?php echo $apt_dist['rejected']; ?></div>
                    <div style="font-size:0.85rem;color:#991b1b;margin-top:4px;">❌ Rejected</div>
                </div>
                <div style="text-align:center;padding:20px;background:#e0e7ff;border-radius:12px;">
                    <div style="font-size:2rem;font-weight:800;color:#3730a3;"><?php echo $apt_dist['rescheduled']; ?></div>
                    <div style="font-size:0.85rem;color:#3730a3;margin-top:4px;">🔄 Rescheduled</div>
                </div>
            </div>
        </div>
        <?php endif; ?>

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
           
        
        <!-- ══════════════════════════════════════
             BMI CALCULATOR + SPECIALIST CARD
        ══════════════════════════════════════ -->
        <div class="bmi-card">
            <div class="card-header">
                <h3>⚖️ BMI Calculator</h3>
            </div>

            <!-- Unit toggle -->
            
       <div class="bmi-unit-toggle">
         <button id="btn-metric"  class="active" onclick="setUnit('metric')">Metric (kg / cm)</button>
    
        </div>

            <!-- Inputs -->
            <div class="bmi-inputs">
                <div class="bmi-input-group">
                    <label>👤 Gender</label>
                    <select id="bmi-gender">
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                    </select>
                </div>
                <div class="bmi-input-group">
                    <label>🎂 Age</label>
                    <input type="number" id="bmi-age" placeholder="e.g. 30" min="2" max="120">
                </div>
                <!-- Metric -->
                <div class="bmi-input-group" id="f-cm">
                    <label>📏 Height (cm)</label>
                    <input type="number" id="bmi-cm" placeholder="e.g. 170" min="50" max="250">
                </div>
                <div class="bmi-input-group" id="f-kg">
                    <label>⚖️ Weight (kg)</label>
                    <input type="number" id="bmi-kg" placeholder="e.g. 70" min="1" max="300">
                </div>
                <!-- Imperial (hidden by default) -->
                <div class="bmi-input-group" id="f-ft" style="display:none">
                    <label>📏 Height (ft)</label>
                    <input type="number" id="bmi-ft" placeholder="5" min="1" max="8">
                </div>
                <div class="bmi-input-group" id="f-in" style="display:none">
                    <label>📏 Inches</label>
                    <input type="number" id="bmi-in" placeholder="7" min="0" max="11">
                </div>
                <div class="bmi-input-group" id="f-lbs" style="display:none">
                    <label>⚖️ Weight (lbs)</label>
                    <input type="number" id="bmi-lbs" placeholder="e.g. 154" min="1" max="660">
                </div>
            </div>

            <button class="bmi-calculate-btn" onclick="calculateBMI()">⚖️ Calculate BMI</button>

            <!-- Result -->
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

            <!-- Specialist Card — shown only when BMI is NOT normal -->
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
                    <a id="wa-link" class="wa-btn" href="#" target="_blank">
                        <svg class="wa-icon" viewBox="0 0 24 24" fill="white">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                        </svg>
                        Book a consultation with Marwa Safa
                    </a>
                </div>
            </div>

        </div><!-- end bmi-card -->
    </main>
</div>

<script>
const bpData = <?php echo json_encode($bp_readings); ?>;
const hrData = <?php echo json_encode($hr_readings); ?>;
const glucoseData = <?php echo json_encode($glucose_readings); ?>;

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
            { label: 'Diastolic', data: bpDiaValues, borderColor: '#3498DB', backgroundColor: 'rgba(52,152,219,0.1)', borderWidth: 2, tension: 0.4, fill: true }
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
    data: { labels: hrLabels, datasets: [{ label: 'Heart Rate', data: hrValues, borderColor: '#E74C3C', backgroundColor: 'rgba(231,76,60,0.1)', borderWidth: 2, tension: 0.4, fill: true, pointRadius: 4 }]},
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: false, min: 60, max: 90 } } }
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
    data: { labels: glucoseLabels, datasets: [{ label: 'Blood Sugar', data: glucoseValues, borderColor: '#9B59B6', backgroundColor: 'rgba(155,89,182,0.1)', borderWidth: 2, tension: 0.4, fill: true, pointRadius: 4 }]},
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
        labels: ['Lab Tests', 'Imaging', 'Other'],
        datasets: [{
            data: [<?php echo $records_by_type['LAB'] . ',' . $records_by_type['Image'] . ',' . $records_by_type['Text']; ?>],
            backgroundColor: ['#10B981', '#F59E0B', '#6366F1'],
            borderWidth: 0, hoverOffset: 6
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        cutout: '65%',
        plugins: { legend: { display: false } }
    }
});

let bmiUnit = 'metric';

function setUnit(u) {
    bmiUnit = u;
    document.getElementById('btn-metric').classList.toggle('active',   u === 'metric');
    document.getElementById('btn-imperial').classList.toggle('active', u === 'imperial');
    document.getElementById('f-cm').style.display  = u === 'metric'   ? '' : 'none';
    document.getElementById('f-kg').style.display  = u === 'metric'   ? '' : 'none';
    document.getElementById('f-ft').style.display  = u === 'imperial' ? '' : 'none';
    document.getElementById('f-in').style.display  = u === 'imperial' ? '' : 'none';
    document.getElementById('f-lbs').style.display = u === 'imperial' ? '' : 'none';
    document.getElementById('bmi-result').classList.remove('show');
    document.getElementById('spec-card').classList.remove('show');
}

function calculateBMI() {
    const age    = parseFloat(document.getElementById('bmi-age').value);
    const gender = document.getElementById('bmi-gender').value;

    let heightM, weightKg;

    if (bmiUnit === 'metric') {
        const cm = parseFloat(document.getElementById('bmi-cm').value);
        const kg = parseFloat(document.getElementById('bmi-kg').value);
        if (!cm || !kg || !age) { alert('Please fill all fields.'); return; }
        heightM  = cm / 100;
        weightKg = kg;
    } else {
        const ft  = parseFloat(document.getElementById('bmi-ft').value) || 0;
        const inp = parseFloat(document.getElementById('bmi-in').value)  || 0;
        const lbs = parseFloat(document.getElementById('bmi-lbs').value);
        if (!ft || !lbs || !age) { alert('Please fill all fields.'); return; }
        heightM  = (ft * 12 + inp) * 0.0254;
        weightKg = lbs * 0.453592;
    }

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

    const resultDiv = document.getElementById('bmi-result');
    resultDiv.classList.add('show');

    // Show specialist card only if NOT normal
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
        // Build WhatsApp link
        const msg = encodeURIComponent(`Hello Marwa, my BMI is ${bmiRounded} (${cat}). I would like a consultation.`);
        document.getElementById('wa-link').href = `https://wa.me/96170XXXXXX?text=${msg}`;
        specCard.classList.add('show');
    } else {
        specCard.classList.remove('show');
    }
}
</script>
</body>
</html>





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
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>🏥 Medi-Connect</h2>
                <p>Welcome, <?php echo $patient_name; ?></p>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
                <a href="medical-records.php" class="menu-item"><span class="icon">📋</span><span>Medical Records</span></a>
                <a href="upload-document.php" class="menu-item"><span class="icon">📤</span><span>Upload Document</span></a>
                <a href="health-readings.php" class="menu-item active"><span class="icon">❤️</span><span>Health Readings</span></a>
                <a href="medications.php" class="menu-item"><span class="icon">💊</span><span>Medications</span></a>
                <a href="appointments.php" class="menu-item"><span class="icon">📅</span><span>Medical Visits</span></a>
                <a href="share-records.php" class="menu-item"><span class="icon">🔗</span><span>Share Records</span></a>
                <a href="book-appointment.php" class="menu-item"><span class="icon">🗓️</span><span>Book Appointment</span></a>
                <a href="ai-assistant.php" class="menu-item"><span class="icon">🤖</span><span>AI Assistant</span></a>
                <a href="ai-imaging-analysis.php" class="menu-item"><span class="icon">📷</span><span>AI Imaging Analysis</span></a>
                <a href="lab-analysis.php" class="menu-item"><span class="icon">🧪</span><span>AI Lab Analysis</span></a>
                <a href="lab-rag.php" class="menu-item"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
                <a href="profile.php" class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
            </nav>
        </aside>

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

<?php
session_start();
include '../includes/config.php';
include '../includes/ai-functions.php';

// Check login and patient permissions
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id = (int)$_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];

// Fetch patient's lab results INCLUDING image_path for AI Vision analysis
$lab_results = [];
$query = "SELECT lr.result_id, lr.test_name, lr.test_result, lr.normal_range, lr.text_date, lr.image_path,
          mr.record_id, f.facility_name
          FROM lab_results lr
          JOIN medical_records mr ON lr.record_id = mr.record_id
          JOIN facilities f ON mr.facility_id = f.facility_id
          WHERE mr.patient_id = $patient_id
          ORDER BY lr.text_date DESC";
$result = mysqli_query($conn, $query);
while ($row = mysqli_fetch_assoc($result)) {
    $lab_results[] = $row;
}

?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Lab Analysis - Medi-Connect</title>
    <link rel="stylesheet" href="../assests/css/style.css">
    <link rel="stylesheet" href="../assests/css/ai-chat.css">

    <style>
        .dashboard-container { display: flex; min-height: 100vh; background: #f5f7fa; }
        .sidebar {
            width: 280px; background: white; box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed; height: 100vh; overflow-y: auto; z-index: 10;
        }
        .sidebar-header {
            padding: 25px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .sidebar-header h2 { font-size: 1.3rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.9rem; opacity: 0.9; }
        .sidebar-menu { padding: 20px 0; }
        .menu-item {
            padding: 15px 25px; color: #333; text-decoration: none;
            display: flex; align-items: center; gap: 12px;
            transition: all 0.3s ease; border-left: 3px solid transparent;
        }
        .menu-item:hover, .menu-item.active {
            background: #f0f4ff; color: #4A90E2; border-left-color: #4A90E2;
        }
        .menu-item .icon { font-size: 1.3rem; }

        .main-content { margin-left: 280px; flex: 1; padding: 30px; }
        .top-bar {
            background: white; padding: 20px 30px; border-radius: 15px;
            margin-bottom: 30px; display: flex; justify-content: space-between;
            align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .top-bar h1 { color: #2C3E50; font-size: 1.8rem; }
        .logout-btn {
            background: #E74C3C; color: white; padding: 10px 20px;
            border-radius: 8px; text-decoration: none; transition: all 0.3s ease;
        }
        .logout-btn:hover { background: #c0392b; transform: translateY(-2px); }

        .lab-results-grid { display: grid; gap: 12px; margin-bottom: 25px; }
        .lab-result-card {
            background: white; padding: 18px 22px; border-radius: 12px;
            border: 2px solid #e0e0e0; cursor: pointer;
            transition: all 0.2s ease; display: flex; justify-content: space-between;
            align-items: center;
        }
        .lab-result-card:hover { border-color: #667eea; background: #f8f9ff; }
        .lab-result-card.selected { border-color: #667eea; background: #f0f4ff; }

        .lab-result-card .test-info h4 { color: #2c3e50; margin-bottom: 5px; font-size: 1rem; }
        .lab-result-card .test-info p { color: #7f8c8d; font-size: 0.85rem; }
        .lab-result-card .test-value { text-align: right; }
        .lab-result-card .test-value .result {
            font-size: 1.2rem; font-weight: 700; color: #2c3e50;
        }
        .lab-result-card .test-value .range { font-size: 0.8rem; color: #95a5a6; }

        .ai-chat-container {
            margin-top: 20px; background: #fff; border-radius: 12px; padding: 18px;
            border: 1px solid #e9edf3;
        }
        #lab-chat-messages {
            max-height: 260px; overflow: auto; padding: 10px; background: #f8f9fa;
            border-radius: 10px;
        }
        #lab-chat-input {
            flex: 1; padding: 12px; border: 1px solid #e0e0e0; border-radius: 10px;
            resize: none; font-size: 0.95rem;
        }
        #lab-chat-send {
            background: linear-gradient(135deg,#667eea 0%,#764ba2 100%);
            color: #fff; border: none; padding: 12px 16px;
            border-radius: 10px; cursor: not-allowed; min-width: 48px;
        }
        .chat-disclaimer { margin-top: 10px; font-size: 0.85rem; color: #e67e22; }

        @media (max-width: 768px) {
            .sidebar { width: 0; display: none; }
            .main-content { margin-left: 0; padding: 15px; }
        }

    </style>
</head>
<body>
<div class="dashboard-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>🏥 Medi-Connect</h2>
            <p>Welcome, <?php echo htmlspecialchars($patient_name); ?></p>
        </div>
           <nav class="sidebar-menu">
      <a href="dashboard.php"       class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
      <a href="medical-records.php" class="menu-item"><span class="icon">📋</span><span>Medical Records</span></a>
      <a href="upload-document.php" class="menu-item"><span class="icon">📤</span><span>Upload Document</span></a>
      <a href="health-readings.php" class="menu-item"><span class="icon">❤️</span><span>Health Readings</span></a>
      <a href="medications.php"     class="menu-item"><span class="icon">💊</span><span>Medications</span></a>
      <a href="appointments.php"    class="menu-item"><span class="icon">📅</span><span>Medical Visits</span></a>
      <a href="share-records.php"   class="menu-item"><span class="icon">🔗</span><span>Share Records</span></a>
      <a href="book-appointment.php" class="menu-item"><span class="icon">🗓️</span><span>Book Appointment</span></a>
      <a href="ai-assistant.php"    class="menu-item"><span class="icon">🤖</span><span>AI Assistant</span></a>
      <a href="ai-imaging-analysis.php" class="menu-item"><span class="icon">📷</span><span>AI Imaging Analysis</span></a>
      <a href="lab-analysis.php"    class="menu-item active"><span class="icon">🧪</span><span>AI Lab Analysis</span></a>
      <a href="lab-rag.php"         class="menu-item"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
      <a href="profile.php"         class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
    </nav>
    </aside>

    <main class="main-content">
        <div class="top-bar">
            <h1>🔬 AI Lab Analysis</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <?php if (count($lab_results) > 0): ?>
            <div class="lab-results-grid" id="lab-results-list">
                <?php foreach ($lab_results as $lr): ?>
                    <div class="lab-result-card" data-result-id="<?php echo (int)$lr['result_id']; ?>" data-image-path="<?php echo htmlspecialchars($lr['image_path'] ?? ''); ?>">
                        <div class="test-info">
                            <h4><?php echo htmlspecialchars($lr['test_name']); ?></h4>
                            <p>📍 <?php echo htmlspecialchars($lr['facility_name']); ?> &nbsp;|&nbsp; 📅 <?php echo htmlspecialchars($lr['text_date']); ?>
                                <?php if (!empty($lr['image_path'])): ?> &nbsp;|nbsp; 📷 <span style="color:#27ae60;">Image uploaded</span><?php endif; ?>
                            </p>
                        </div>
                        <div class="test-value">
                            <?php
                            $result_display = trim((string)($lr['test_result'] ?? ''));
                            $show_result = $result_display !== ''
                                && strcasecmp($result_display, 'view image for result') !== 0
                                && $result_display !== '-';
                            $range_display = trim((string)($lr['normal_range'] ?? ''));
                            $show_range = $range_display !== '' && $range_display !== '-';
                            ?>
                            <?php if ($show_result): ?>
                            <div class="result"><?php echo htmlspecialchars($result_display); ?></div>
                            <?php endif; ?>
                            <?php if ($show_range): ?>
                            <div class="range">Normal: <?php echo htmlspecialchars($range_display); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="ai-chat-container" id="lab-chat-container">
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:10px;">
                    <h4 id="lab-chat-header" style="margin:0; color:#667eea; font-size:1rem;">Select a lab result to chat</h4>
                </div>

                <div id="lab-chat-messages" style="max-height:260px; overflow:auto; padding:10px; background:#f8f9fa; border-radius:10px;">
                    <div class="welcome" style="color:#7f8c8d; font-size:0.9rem;">
                        Pick a lab result above, then ask unlimited follow-up questions about findings and what to discuss with your clinician.
                    </div>
                </div>

                <div style="display:flex; gap:10px; margin-top:12px;">
                    <textarea id="lab-chat-input" placeholder="Type your question about the selected lab..." rows="1" disabled></textarea>
                    <button id="lab-chat-send" disabled>➤</button>
                </div>

                <div class="chat-disclaimer">⚠️ Medical info only—always discuss findings with your clinician.</div>
            </div>

        <?php else: ?>
            <div class="empty-state">
                <div class="icon">🧪</div>
                <h3>No Lab Results Found</h3>
                <p>You don't have any lab results in your records yet.</p>
                <a href="medical-records.php" style="color:#667eea; text-decoration:none;">View Medical Records →</a>
            </div>
        <?php endif; ?>
    </main>
</div>

<script>
(function(){
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.lab-result-card');
        const labChatInput = document.getElementById('lab-chat-input');
        const labChatSendBtn = document.getElementById('lab-chat-send');
        const labChatMessages = document.getElementById('lab-chat-messages');
        const labChatHeader = document.getElementById('lab-chat-header');

        let selectedId = null;
        let selectedImagePath = null;
        const patientId = <?php echo $patient_id; ?>;

        function escapeHtml(str) {
            return (str ?? '').toString()
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        }

        function formatText(text) {
            return escapeHtml(text)
                .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                .replace(/`([^`]+)`/g, '<code>$1</code>')
                .replace(/\n/g, '<br>');
        }

        function appendMessage(role, content) {
            const div = document.createElement('div');
            div.className = role === 'user' ? 'imaging-chat-msg user' : 'imaging-chat-msg assistant';
            div.innerHTML = '<div class="bubble">' + formatText(content) + '</div>';
            labChatMessages.appendChild(div);
            labChatMessages.scrollTop = labChatMessages.scrollHeight;
        }

        function appendTyping() {
            const div = document.createElement('div');
            div.className = 'imaging-chat-msg assistant typing';
            div.innerHTML = '<div class="bubble"><div class="typing-indicator active" style="display:flex;"><span></span><span></span><span></span></div></div>';
            labChatMessages.appendChild(div);
            labChatMessages.scrollTop = labChatMessages.scrollHeight;
            return div;
        }

        function setChatEnabled(enabled, reason) {
            if (labChatInput) labChatInput.disabled = !enabled;
            if (labChatSendBtn) labChatSendBtn.disabled = !enabled;
            if (labChatHeader) {
                labChatHeader.textContent = enabled
                    ? 'Ask questions about the selected lab result'
                    : (reason || 'Select a lab result to chat');
            }
        }

        cards.forEach(card => {
            card.addEventListener('click', function() {
                cards.forEach(c => c.classList.remove('selected'));
                this.classList.add('selected');

                selectedId = this.dataset.resultId ? String(this.dataset.resultId) : null;
                selectedImagePath = this.dataset.imagePath ? String(this.dataset.imagePath) : null;

                if (selectedId) {
                    setChatEnabled(true);
                    if (labChatInput) labChatInput.value = '';
                    loadChatHistory(selectedId);
                } else {
                    setChatEnabled(false, 'Select a lab result to chat');
                    if (labChatMessages) {
                        labChatMessages.innerHTML = '<div class="welcome" style="color:#7f8c8d; font-size:0.9rem;">Pick a lab result above to open its own chat.</div>';
                    }
                }
            });
        });

        setChatEnabled(false, 'Select a lab result to chat');

        async function loadChatHistory(resultId) {
            if (!resultId) {
                labChatMessages.innerHTML = '<div class="welcome" style="color:#7f8c8d; font-size:0.9rem;">Pick a lab result above, then ask unlimited follow-up questions about findings and what to discuss with your clinician.</div>';
                return;
            }

            labChatMessages.innerHTML = '<div class="welcome" style="color:#7f8c8d; font-size:0.9rem;">Loading saved chat history...</div>';

            try {
                const response = await fetch(`../includes/ai-api.php?action=history&user_id=${patientId}&chat_type=patient&result_id=${resultId}&record_context=lab`);
                const data = await response.json();

                if (data.success && Array.isArray(data.history) && data.history.length > 0) {
                    labChatMessages.innerHTML = '';
                    data.history.forEach(msg => {
                        appendMessage(msg.role === 'assistant' ? 'assistant' : 'user', msg.message);
                    });
                } else {
                    labChatMessages.innerHTML = '<div class="welcome" style="color:#7f8c8d; font-size:0.9rem;">No saved chat history yet. Ask a question to start the conversation.</div>';
                }
            } catch (error) {
                labChatMessages.innerHTML = '<div class="welcome" style="color:#7f8c8d; font-size:0.9rem;">Unable to load saved chat history.</div>';
                console.error('Failed to load chat history:', error);
            }
        }

        async function sendLabChat() {
            if (!selectedId) {
                alert('Please select a lab result first.');
                return;
            }
            const message = (labChatInput.value || '').trim();
            if (!message) return;

            labChatInput.disabled = true;
            if (labChatSendBtn) labChatSendBtn.disabled = true;

            appendMessage('user', message);
            labChatInput.value = '';

            const typingNode = appendTyping();

            try {
                const formData = new FormData();
                formData.append('action', 'lab_chat');
                formData.append('result_id', selectedId);
                formData.append('user_id', patientId);
                formData.append('message', message);

                const response = await fetch('../includes/ai-api.php', {
                    method: 'POST',
                    body: formData
                });

                let data;
                try {
                    data = await response.json();
                } catch (e) {
                    const raw = await response.text();
                    if (typingNode) typingNode.remove();
                    appendMessage('assistant', 'AI request failed (invalid JSON). HTTP: ' + response.status + '\n' + raw);
                    return;
                }

                if (typingNode) typingNode.remove();

                if (data && data.success) {
                    const assistantText = data.response || data.explanation || data.result || 'No response.';
                    appendMessage('assistant', assistantText);
                } else {
                    const err = (data && data.error) ? data.error : 'Failed to analyze';
                    appendMessage('assistant', 'Error: ' + err);
                }
            } catch (err) {
                if (typingNode) typingNode.remove();
                appendMessage('assistant', 'Unable to connect to AI service. Please ensure your AI server is running.');
            } finally {
                labChatInput.disabled = false;
                if (labChatSendBtn) labChatSendBtn.disabled = false;
                labChatInput.focus();
            }
        }

        if (labChatSendBtn) {
            labChatSendBtn.addEventListener('click', (e) => {
                e.preventDefault();
                sendLabChat();
            });
        }

        if (labChatInput) {
            labChatInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    sendLabChat();
                }
            });
        }
    });
})();
</script>
</body>
</html>

<?php
session_start();
require_once '../includes/config.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_name = $_SESSION['user_name'] ?? 'Patient';
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab RAG Assistant - Medi-Connect</title>
    <link rel="stylesheet" href="../assests/css/style.css">
    <style>
        :root {
            --rag-primary: #4A90E2;
            --rag-primary-dark: #357ABD;
            --rag-secondary: #50C878;
            --rag-ink: #243447;
            --rag-muted: #687586;
            --rag-line: #e4eaf2;
            --rag-soft: #f5f8fc;
            --rag-card: #ffffff;
            --rag-shadow: 0 18px 45px rgba(36, 52, 71, 0.10);
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
            background:
                radial-gradient(circle at top right, rgba(80, 200, 120, 0.12), transparent 32rem),
                linear-gradient(135deg, #f4f8fc 0%, #eef4fb 100%);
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

        .sidebar-header { padding: 25px 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .sidebar-header h2 { font-size: 1.3rem; margin-bottom: 5px; }
        .sidebar-header p { font-size: 0.9rem; opacity: 0.9; }
        .sidebar-menu { padding: 20px 0; }
        .menu-item { padding: 15px 25px; color: #333; text-decoration: none; display: flex; align-items: center; gap: 12px; transition: all 0.3s ease; border-left: 3px solid transparent; }
        .menu-item:hover, .menu-item.active { background: #f0f4ff; color: #4A90E2; border-left-color: #4A90E2; }
        .menu-item .icon { font-size: 1.3rem; }

        .main-content { margin-left: 280px; flex: 1; padding: 30px; min-width: 0; }
        .top-bar {
            background: #fff;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border: 1px solid rgba(228, 234, 242, 0.95);
        }
        .top-bar h1 { margin: 0; color: var(--rag-ink); font-size: clamp(1.6rem, 2vw, 1.9rem); letter-spacing: -0.02em; }
        .logout-btn { background: #E74C3C; color: #fff; padding: 10px 18px; border-radius: 999px; text-decoration: none; box-shadow: 0 10px 20px rgba(231, 76, 60, 0.18); transition: all 0.2s ease; }
        .logout-btn:hover { background: #d64031; transform: translateY(-1px); }

        .page-description {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #ffffff 0%, #f7fbff 100%);
            padding: 22px 26px;
            border-radius: 20px;
            border: 1px solid rgba(228, 234, 242, 0.95);
            box-shadow: var(--rag-shadow);
            margin-bottom: 22px;
        }

        .page-description::after {
            content: "";
            position: absolute;
            right: -50px;
            top: -70px;
            width: 190px;
            height: 190px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(74,144,226,0.18), rgba(80,200,120,0.18));
        }

        .page-description p {
            position: relative;
            z-index: 1;
            margin: 0;
            color: #4b5f75;
            max-width: 950px;
        }

        .rag-layout {
            display: grid;
            grid-template-columns: minmax(220px, 280px) minmax(0, 1fr);
            gap: 20px;
            height: min(70vh, 760px);
            min-height: 560px;
        }

        .rag-convos,
        .chat-card {
            background: rgba(255,255,255,0.96);
            border: 1px solid rgba(228, 234, 242, 0.95);
            border-radius: 22px;
            box-shadow: var(--rag-shadow);
            overflow: hidden;
        }

        .rag-convos { display: flex; flex-direction: column; }
        .rag-convos .top { padding: 16px; border-bottom: 1px solid var(--rag-line); background: #fbfdff; }

        .new-chat-btn,
        .chat-input-row button {
            background: linear-gradient(135deg, var(--rag-primary), #667eea);
            color: #fff;
            border: none;
            cursor: pointer;
            font-weight: 700;
            box-shadow: 0 12px 24px rgba(74, 144, 226, 0.22);
            transition: all 0.2s ease;
        }

        .new-chat-btn { width: 100%; padding: 12px; border-radius: 14px; }
        .new-chat-btn:hover,
        .chat-input-row button:hover { transform: translateY(-1px); box-shadow: 0 16px 28px rgba(74, 144, 226, 0.28); }

        .convo-list { flex: 1; overflow-y: auto; padding: 10px; }
        .convo-item { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 11px 12px; border-radius: 14px; cursor: pointer; color: #334155; transition: all 0.2s ease; }
        .convo-item:hover { background: #f0f6ff; }
        .convo-item.active { background: linear-gradient(135deg, #e8f2ff, #f0fff6); color: #2368bd; }
        .convo-item .title { font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; flex: 1; }
        .convo-item .del { background: transparent; border: none; color: #a6b1bf; cursor: pointer; font-size: 1rem; padding: 3px 7px; border-radius: 8px; }
        .convo-item .del:hover { background: #ffe8e8; color: #E74C3C; }
        .convo-empty { color: #8a97a7; font-size: 0.9rem; text-align: center; padding: 22px 12px; }

        .chat-card { display: flex; flex-direction: column; min-width: 0; }
        .chat-toolbar { padding: 15px 20px; border-bottom: 1px solid var(--rag-line); display: flex; justify-content: space-between; align-items: center; gap: 12px; background: linear-gradient(135deg, #fbfdff, #f6faff); }
        .chat-toolbar .status { font-size: 0.85rem; color: var(--rag-muted); display: inline-flex; align-items: center; gap: 8px; }
        .chat-toolbar .status::before { content: ""; width: 9px; height: 9px; border-radius: 50%; background: var(--rag-secondary); box-shadow: 0 0 0 5px rgba(80, 200, 120, 0.14); }
        .reindex-btn { background: #eef7ff; color: var(--rag-primary-dark); border: 1px solid #cfe4ff; padding: 8px 15px; border-radius: 999px; cursor: pointer; font-size: 0.86rem; font-weight: 700; transition: all 0.2s ease; }
        .reindex-btn:hover { background: #dff0ff; transform: translateY(-1px); }

        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 14px;
            background:
                linear-gradient(rgba(255,255,255,0.82), rgba(255,255,255,0.82)),
                radial-gradient(circle at 18px 18px, rgba(74, 144, 226, 0.10) 2px, transparent 3px);
            background-size: auto, 32px 32px;
        }

        .chat-messages::-webkit-scrollbar,
        .convo-list::-webkit-scrollbar,
        .sidebar::-webkit-scrollbar { width: 7px; }
        .chat-messages::-webkit-scrollbar-thumb,
        .convo-list::-webkit-scrollbar-thumb,
        .sidebar::-webkit-scrollbar-thumb { background: #c8d4e3; border-radius: 999px; }

        .msg {
            max-width: min(78%, 760px);
            padding: 13px 16px;
            border-radius: 18px;
            line-height: 1.55;
            white-space: pre-wrap;
            animation: ragFadeIn 0.22s ease;
        }

        .msg.user {
            align-self: flex-end;
            background: linear-gradient(135deg, var(--rag-primary), #667eea);
            color: #fff;
            border-bottom-right-radius: 6px;
            box-shadow: 0 12px 26px rgba(74, 144, 226, 0.22);
        }

        .msg.assistant {
            align-self: flex-start;
            background: #fff;
            color: var(--rag-ink);
            border: 1px solid var(--rag-line);
            border-bottom-left-radius: 6px;
            box-shadow: 0 10px 24px rgba(36, 52, 71, 0.08);
        }

        .msg .sources {
            margin-top: 12px;
            font-size: 0.8rem;
            color: #5f6f82;
            border-top: 1px dashed #cbd8e8;
            padding-top: 10px;
            line-height: 1.45;
        }

        .welcome {
            color: var(--rag-muted);
            font-size: 0.96rem;
            text-align: center;
            margin: auto;
            max-width: 520px;
            background: rgba(255,255,255,0.86);
            border: 1px solid var(--rag-line);
            border-radius: 18px;
            padding: 24px;
            box-shadow: 0 12px 30px rgba(36, 52, 71, 0.08);
        }

        .chat-input-row { display: flex; gap: 12px; padding: 16px 18px; border-top: 1px solid var(--rag-line); background: #fff; }
        .chat-input-row textarea { flex: 1; resize: none; border: 1px solid #d8e2ee; border-radius: 16px; padding: 13px 14px; font-family: inherit; font-size: 0.95rem; outline: none; transition: all 0.2s ease; background: #fbfdff; }
        .chat-input-row textarea:focus { border-color: var(--rag-primary); box-shadow: 0 0 0 4px rgba(74, 144, 226, 0.13); background: #fff; }
        .chat-input-row button { padding: 0 24px; border-radius: 16px; }
        .chat-input-row button:disabled { opacity: 0.6; cursor: not-allowed; transform: none; box-shadow: none; }

        @keyframes ragFadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 1100px) {
            .rag-layout { grid-template-columns: 1fr; height: auto; min-height: 0; }
            .rag-convos { min-height: 160px; max-height: 240px; }
            .chat-card { min-height: 560px; }
        }

        @media (max-width: 760px) {
            .dashboard-container { display: block; }
            .sidebar { position: static; width: 100%; height: auto; max-height: 360px; }
            .main-content { margin-left: 0; padding: 18px; }
            .top-bar { align-items: flex-start; flex-direction: column; }
            .page-description { padding: 18px; }
            .chat-toolbar,
            .chat-input-row { flex-direction: column; align-items: stretch; }
            .chat-input-row button { min-height: 46px; }
            .msg { max-width: 92%; }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>🏥 Medi-Connect</h2>
                <p>Welcome, <?php echo htmlspecialchars($patient_name); ?></p>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
                <a href="medical-records.php" class="menu-item"><span class="icon">📋</span><span>Medical Records</span></a>
                <a href="upload-document.php" class="menu-item"><span class="icon">📤</span><span>Upload Document</span></a>
                <a href="health-readings.php" class="menu-item"><span class="icon">❤️</span><span>Health Readings</span></a>
                <a href="medications.php" class="menu-item"><span class="icon">💊</span><span>Medications</span></a>
                <a href="appointments.php" class="menu-item"><span class="icon">📅</span><span>Medical Visits</span></a>
                <a href="share-records.php" class="menu-item"><span class="icon">🔗</span><span>Share Records</span></a>
                <a href="book-appointment.php" class="menu-item"><span class="icon">🗓️</span><span>Book Appointment</span></a>
                <a href="ai-assistant.php" class="menu-item"><span class="icon">🤖</span><span>AI Assistant</span></a>
                <a href="ai-imaging-analysis.php" class="menu-item"><span class="icon">📷</span><span>AI Imaging Analysis</span></a>
                <a href="lab-analysis.php" class="menu-item"><span class="icon">🧪</span><span>AI Lab Analysis</span></a>
                <a href="lab-rag.php" class="menu-item active"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
                <a href="profile.php" class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1>🔎 Lab RAG Assistant</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <div class="page-description">
                <p>Ask questions about <strong>your own lab results</strong>.</p>
            </div>

            <div class="rag-layout">
                <aside class="rag-convos">
                    <div class="top">
                        <button class="new-chat-btn" id="rag-new-chat">+ New chat</button>
                    </div>
                    <div class="convo-list" id="rag-convo-list"></div>
                </aside>

                <div class="chat-card">
                    <div class="chat-toolbar">
                        <span class="status" id="rag-status">Ready.</span>
                        <button class="reindex-btn" id="rag-reindex">Reindex my labs</button>
                    </div>
                    <div class="chat-messages" id="rag-messages">
                        <div class="welcome">Ask me about your lab results, test history, facilities, dates, or out-of-range values.</div>
                    </div>
                    <div class="chat-input-row">
                        <textarea id="rag-input" rows="1" placeholder="Ask about your lab results..."></textarea>
                        <button id="rag-send">Send</button>
                    </div>
                </div>
            </div>
        </main>
    </div>

<script>
(function () {
    const API        = '../rag/ask.php';
    const messagesEl = document.getElementById('rag-messages');
    const inputEl     = document.getElementById('rag-input');
    const sendBtn     = document.getElementById('rag-send');
    const reindexBtn  = document.getElementById('rag-reindex');
    const statusEl    = document.getElementById('rag-status');
    const newChatBtn  = document.getElementById('rag-new-chat');
    const convoListEl = document.getElementById('rag-convo-list');

    let conversationId = 0; // 0 = unsaved new chat

    function escapeHtml(s) {
        return (s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function showWelcome() {
        messagesEl.innerHTML = '<div class="welcome">Ask me about your lab results, test history, facilities, dates, or out-of-range values.</div>';
    }

    function addMessage(role, text, sources) {
        const w = messagesEl.querySelector('.welcome');
        if (w) w.remove();
        const div = document.createElement('div');
        div.className = 'msg ' + role;
        div.textContent = text;
        if (sources && sources.length) {
            const s = document.createElement('div');
            s.className = 'sources';
            s.textContent = 'Sources: ' + sources.map(x => '[' + x.ref + '] ' + x.text).join('   ');
            div.appendChild(s);
        }
        messagesEl.appendChild(div);
        messagesEl.scrollTop = messagesEl.scrollHeight;
        return div;
    }

    async function api(params) {
        const fd = new FormData();
        Object.keys(params).forEach(k => fd.append(k, params[k]));
        const res = await fetch(API, { method: 'POST', body: fd });
        return res.json();
    }

    async function loadConversations() {
        try {
            const data = await api({ action: 'list_conversations' });
            const list = (data && data.conversations) || [];
            convoListEl.innerHTML = '';
            if (!list.length) {
                convoListEl.innerHTML = '<div class="convo-empty">No saved chats yet.</div>';
                return;
            }
            list.forEach(c => {
                const item = document.createElement('div');
                item.className = 'convo-item' + (c.conversation_id === conversationId ? ' active' : '');
                item.dataset.id = c.conversation_id;

                const title = document.createElement('span');
                title.className = 'title';
                title.textContent = c.title;
                title.addEventListener('click', () => openConversation(c.conversation_id));

                const del = document.createElement('button');
                del.className = 'del';
                del.textContent = '🗑';
                del.title = 'Delete chat';
                del.addEventListener('click', (e) => { e.stopPropagation(); deleteConversation(c.conversation_id); });

                item.appendChild(title);
                item.appendChild(del);
                convoListEl.appendChild(item);
            });
        } catch (e) {
            convoListEl.innerHTML = '<div class="convo-empty">Unable to load chats.</div>';
        }
    }

    async function openConversation(id) {
        conversationId = id;
        statusEl.textContent = 'Loading chat...';
        try {
            const data = await api({ action: 'history', conversation_id: id });
            messagesEl.innerHTML = '';
            const msgs = (data && data.messages) || [];
            if (!msgs.length) { showWelcome(); }
            msgs.forEach(m => addMessage(m.role === 'assistant' ? 'assistant' : 'user', m.message, m.sources));
        } catch (e) {
            showWelcome();
        } finally {
            statusEl.textContent = 'Ready.';
            loadConversations();
        }
    }

    function newChat() {
        conversationId = 0;
        showWelcome();
        loadConversations();
        inputEl.focus();
    }

    async function deleteConversation(id) {
        if (!confirm('Delete this chat?')) return;
        await api({ action: 'delete_conversation', conversation_id: id });
        if (id === conversationId) { newChat(); } else { loadConversations(); }
    }

    async function send() {
        const message = (inputEl.value || '').trim();
        if (!message) return;
        addMessage('user', message);
        inputEl.value = '';
        sendBtn.disabled = true;
        statusEl.textContent = 'Thinking...';
        const typing = addMessage('assistant', '...');

        try {
            const data = await api({ action: 'ask', message: message, conversation_id: conversationId });
            typing.remove();
            if (data && data.success) {
                if (data.conversation_id) conversationId = data.conversation_id;
                addMessage('assistant', data.answer, data.sources);
                loadConversations();
            } else {
                addMessage('assistant', 'Error: ' + (data && data.error ? data.error : 'Request failed.'));
            }
        } catch (e) {
            typing.remove();
            addMessage('assistant', 'Unable to reach the RAG service. Make sure the AI server is running.');
        } finally {
            sendBtn.disabled = false;
            statusEl.textContent = 'Ready.';
            inputEl.focus();
        }
    }

    async function reindex() {
        reindexBtn.disabled = true;
        statusEl.textContent = 'Indexing your labs...';
        try {
            const data = await api({ action: 'reindex' });
            statusEl.textContent = data && data.success ? data.message : 'Reindex failed.';
        } catch (e) {
            statusEl.textContent = 'Reindex failed (server unreachable).';
        } finally {
            reindexBtn.disabled = false;
        }
    }

    sendBtn.addEventListener('click', send);
    reindexBtn.addEventListener('click', reindex);
    newChatBtn.addEventListener('click', newChat);
    inputEl.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); }
    });

    loadConversations();
})();
</script>
</body>
</html>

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
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>🏥 Medi-Connect</h2>
                <p>Welcome, <?php echo htmlspecialchars($patient_name); ?></p>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
                <a href="medical-records.php" class="menu-item active"><span class="icon">📋</span><span>Medical Records</span></a>
                <a href="upload-document.php" class="menu-item"><span class="icon">📤</span><span>Upload Document</span></a>
                <a href="health-readings.php" class="menu-item"><span class="icon">❤️</span><span>Health Readings</span></a>
                <a href="medications.php" class="menu-item"><span class="icon">💊</span><span>Medications</span></a>
                <a href="appointments.php" class="menu-item"><span class="icon">📅</span><span>Medical Visits</span></a>
                <a href="share-records.php" class="menu-item"><span class="icon">🔗</span><span>Share Records</span></a>
                <a href="book-appointment.php" class="menu-item"><span class="icon">🗓️</span><span>Book Appointment</span></a>
                <a href="ai-assistant.php" class="menu-item"><span class="icon">🤖</span><span>AI Assistant</span></a>
                <a href="ai-imaging-analysis.php" class="menu-item"><span class="icon">📷</span><span>AI Imaging Analysis</span></a>
                <a href="lab-analysis.php" class="menu-item"><span class="icon">🧪</span><span>AI Lab Analysis</span></a>
                <a href="lab-rag.php" class="menu-item"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
                <a href="profile.php" class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
            </nav>
        </aside>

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
                                <span><?php echo htmlspecialchars($record['facility_name']); ?></span>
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

<?php
session_start();
include '../includes/config.php';
$success = '';
if(isset($_SESSION['success_msg'])) {
    $success = $_SESSION['success_msg'];
    unset($_SESSION['success_msg']);
}
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id   = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];
$success = '';
$error   = '';

// ─── Add new medication ────────────────────────────────────────────────────
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_medication'])) {
    $drug_name   = mysqli_real_escape_string($conn, trim($_POST['drug_name']));
    $dosage      = mysqli_real_escape_string($conn, trim($_POST['dosage']));
    $schedule    = mysqli_real_escape_string($conn, trim($_POST['schedule']));
    $start_date  = mysqli_real_escape_string($conn, $_POST['start_date']);
    $end_date    = !empty($_POST['end_date'])
                    ? "'" . mysqli_real_escape_string($conn, $_POST['end_date']) . "'"
                    : 'NULL';
    $daily_doses = intval($_POST['daily_doses']);

    $raw_times     = $_POST['reminder_time'] ?? [];
    $clean_times   = array_map('trim', $raw_times);
    $reminder_time = mysqli_real_escape_string($conn, implode(',', $clean_times));

    $result = mysqli_query($conn, "SELECT MAX(medication_id) as max_id FROM medications");
    $row    = mysqli_fetch_assoc($result);
    $new_id = ($row['max_id'] ?? 0) + 1;

    $query = "INSERT INTO medications
              (medication_id, patient_id, drug_name, dosage, schedule,
               start_date, end_date, reminder_time, daily_doses, taken_today, last_taken)
              VALUES
              ($new_id, $patient_id, '$drug_name', '$dosage', '$schedule',
               '$start_date', $end_date, '$reminder_time', $daily_doses, 0, NULL)";

    if(mysqli_query($conn, $query)) {
        $_SESSION['success_msg'] = '✅ Medication added successfully!';
        header('Location: medications.php');
        exit();
    } else {
        $error = '⚠️ An error occurred: ' . mysqli_error($conn);
    }
}

// ─── Delete medication ────────────────────────────────────────────────────
if(isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $med_id = intval($_GET['delete']);
    if(mysqli_query($conn, "DELETE FROM medications WHERE medication_id=$med_id AND patient_id=$patient_id")) {
        $_SESSION['success_msg'] = '✅ Medication deleted successfully!';
        header('Location: medications.php');
        exit();
    }
}

// ─── Mark dose as taken (AJAX) ────────────────────────────────────────────
if(isset($_GET['taken']) && is_numeric($_GET['taken'])) {
    $med_id = intval($_GET['taken']);
    $med_q  = mysqli_query($conn,
        "SELECT taken_today, last_taken, daily_doses
         FROM medications
         WHERE medication_id=$med_id AND patient_id=$patient_id");
    $med_r  = mysqli_fetch_assoc($med_q);
    if($med_r) {
        $today     = date('Y-m-d');
        $last_date = $med_r['last_taken'] ? date('Y-m-d', strtotime($med_r['last_taken'])) : null;
        $taken     = ($last_date === $today) ? intval($med_r['taken_today']) : 0;
        $daily     = intval($med_r['daily_doses']);

        if($taken < $daily) {
            $taken++;
            $now = date('Y-m-d H:i:s');
            mysqli_query($conn,
                "UPDATE medications SET taken_today=$taken, last_taken='$now'
                 WHERE medication_id=$med_id AND patient_id=$patient_id");
            echo json_encode(['status' => 'ok',   'taken' => $taken, 'total' => $daily]);
        } else {
            echo json_encode(['status' => 'done', 'taken' => $taken, 'total' => $daily]);
        }
    }
    exit();
}

// ─── Fetch active medications ─────────────────────────────────────────────
$active_meds = [];
$result = mysqli_query($conn,
    "SELECT m.*, u.f_name, u.l_name, f.facility_name
     FROM medications m
     LEFT JOIN medication_usage mu ON m.medication_id = mu.medication_id
     LEFT JOIN users           u  ON mu.prescribed_by = u.user_id
     LEFT JOIN facilities      f  ON mu.facility_id   = f.facility_id
     WHERE m.patient_id = $patient_id
       AND (m.end_date IS NULL OR m.end_date >= CURDATE())
     ORDER BY m.start_date DESC");
while($row = mysqli_fetch_assoc($result)) {
    $last_date = $row['last_taken'] ? date('Y-m-d', strtotime($row['last_taken'])) : null;
    $row['today_taken'] = ($last_date === date('Y-m-d')) ? intval($row['taken_today']) : 0;
    $active_meds[] = $row;
}

// ─── Fetch expired medications ────────────────────────────────────────────
$expired_meds = [];
$result = mysqli_query($conn,
    "SELECT m.*, u.f_name, u.l_name
     FROM medications m
     LEFT JOIN medication_usage mu ON m.medication_id = mu.medication_id
     LEFT JOIN users           u  ON mu.prescribed_by = u.user_id
     WHERE m.patient_id = $patient_id
       AND m.end_date < CURDATE()
     ORDER BY m.end_date DESC
     LIMIT 5");
while($row = mysqli_fetch_assoc($result)) {
    $expired_meds[] = $row;
}

// ─── Build reminder data for JS ───────────────────────────────────────────
$reminders = [];
foreach($active_meds as $med) {
    if(!empty($med['reminder_time'])) {
        $reminders[] = [
            'id'    => $med['medication_id'],
            'name'  => $med['drug_name'],
            'times' => array_map('trim', explode(',', $med['reminder_time'])),
            'daily' => intval($med['daily_doses']),
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medications — Medi-Connect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        /* ─── Layout ─── */
        .dashboard-container{display:flex;min-height:100vh;background:#f0f4fb}
        .sidebar{width:280px;background:white;box-shadow:2px 0 10px rgba(0,0,0,.08);position:fixed;height:100vh;overflow-y:auto;z-index:100}
        .sidebar-header{padding:25px 20px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff}
        .sidebar-header h2{font-size:1.3rem;margin-bottom:5px}
        .sidebar-header p{font-size:.9rem;opacity:.9}
        .sidebar-menu{padding:20px 0}
        .menu-item{padding:15px 25px;color:#333;text-decoration:none;display:flex;align-items:center;gap:12px;transition:all .3s ease;border-left:3px solid transparent}
        .menu-item:hover,.menu-item.active{background:#f0f4ff;color:#4A90E2;border-left-color:#4A90E2}
        .menu-item .icon{font-size:1.3rem}
        .main-content{margin-left:280px;flex:1;padding:30px}

        /* ─── Top bar ─── */
        .top-bar{background:white;padding:18px 28px;border-radius:14px;margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 2px 10px rgba(0,0,0,.05)}
        .top-bar h1{color:#2C3E50;font-size:1.7rem}
        .logout-btn{background:#E74C3C;color:white;padding:9px 18px;border-radius:8px;text-decoration:none;font-size:.9rem}
        .logout-btn:hover{background:#c0392b}

        /* ─── Alerts ─── */
        .alert{padding:14px 20px;border-radius:10px;margin-bottom:18px;text-align:center;font-weight:600}
        .alert-success{background:#d4edda;color:#155724;border:2px solid #c3e6cb}
        .alert-error{background:#f8d7da;color:#721c24;border:2px solid #f5c6cb}

        /* ─── Cards ─── */
        .card{background:white;padding:24px;border-radius:14px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:24px}
        .card h3{color:#2C3E50;margin-bottom:18px;padding-bottom:12px;border-bottom:2px solid #f0f0f0}

        /* ─── Add form ─── */
        .btn-toggle{background:#27AE60;color:white;padding:12px 24px;border:none;border-radius:10px;cursor:pointer;font-weight:600;margin-bottom:18px;transition:.25s;font-size:1rem}
        .btn-toggle:hover{background:#229954}
        .add-form{display:none;background:#f8f9fa;padding:24px;border-radius:14px;margin-bottom:22px;border:2px dashed #4A90E2}
        .add-form.active{display:block;animation:slideDown .3s ease}
        @keyframes slideDown{from{opacity:0;transform:translateY(-16px)}to{opacity:1;transform:translateY(0)}}
        .form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;margin-bottom:16px}
        .form-group{margin-bottom:16px}
        .form-group label{display:block;margin-bottom:7px;color:#333;font-weight:600;font-size:.9rem}
        .form-group input,.form-group select{width:100%;padding:11px 14px;border:2px solid #e0e0e0;border-radius:10px;font-size:.95rem;transition:.25s;box-sizing:border-box}
        .form-group input:focus,.form-group select:focus{outline:none;border-color:#4A90E2;box-shadow:0 0 0 3px rgba(74,144,226,.1)}
        .btn-primary{padding:13px 36px;font-size:1rem;background:linear-gradient(135deg,#4A90E2,#357ABD);color:white;border:none;border-radius:10px;cursor:pointer;font-weight:600;transition:.25s}
        .btn-primary:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(74,144,226,.3)}
        .info-box{background:#e3f2fd;border:2px solid #2196f3;padding:14px 18px;border-radius:10px;margin-bottom:18px;color:#1565c0;font-size:.9rem}
        .info-box ul{margin:8px 0 0;padding-left:20px}

        /* ─── Reminder time inputs ─── */
        .reminder-time-row{display:flex;align-items:center;gap:10px;margin-bottom:8px}
        .reminder-time-row label{font-size:.82rem;color:#555;min-width:80px;font-weight:600}
        .reminder-time-row input{flex:1;padding:9px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:.9rem;box-sizing:border-box}
        .reminder-time-row input:focus{outline:none;border-color:#4A90E2}

        /* ─── Medication card ─── */
        .med-card{background:linear-gradient(135deg,#f8f9fa,#e9ecef);padding:20px;border-radius:12px;margin-bottom:14px;border-left:5px solid #4A90E2;transition:.25s}
        .med-card:hover{transform:translateX(4px);box-shadow:0 5px 15px rgba(0,0,0,.09)}
        .med-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;flex-wrap:wrap;gap:8px}
        .med-name{font-size:1.2rem;font-weight:700;color:#2C3E50;display:flex;align-items:center;gap:8px}
        .med-dosage{background:#4A90E2;color:white;padding:5px 14px;border-radius:20px;font-size:.85rem;font-weight:600}
        .med-schedule{background:white;padding:10px 14px;border-radius:8px;margin-top:10px;color:#4A90E2;font-weight:600;font-size:.9rem}
        .med-info{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-top:12px}
        .info-item{display:flex;align-items:center;gap:8px;color:#666;font-size:.9rem}
        .delete-btn{background:#E74C3C;color:white;padding:7px 14px;border-radius:8px;text-decoration:none;font-size:.82rem;border:none;cursor:pointer;transition:.25s}
        .delete-btn:hover{background:#c0392b}

        /* ─── Dose tracker ─── */
        .dose-tracker{margin-top:14px;background:white;border-radius:10px;padding:14px 16px}
        .dose-tracker-label{font-size:.85rem;color:#555;font-weight:600;margin-bottom:10px}
        .dose-pills{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px}
        .dose-pill{width:34px;height:34px;border-radius:50%;border:2.5px solid #4A90E2;display:flex;align-items:center;justify-content:center;font-size:1rem;cursor:default;transition:.2s}
        .dose-pill.taken{background:#27AE60;border-color:#27AE60;color:white}
        .dose-pill.pending{background:white;color:#aaa}
        .take-btn{background:linear-gradient(135deg,#27AE60,#1e8449);color:white;border:none;border-radius:8px;padding:8px 18px;cursor:pointer;font-weight:600;font-size:.88rem;transition:.2s}
        .take-btn:hover:not(:disabled){transform:translateY(-1px);box-shadow:0 4px 12px rgba(39,174,96,.35)}
        .take-btn:disabled{background:#95a5a6;cursor:not-allowed}
        .dose-status{font-size:.82rem;margin-top:6px;font-weight:600}
        .dose-status.complete{color:#27AE60}
        .dose-status.partial{color:#e67e22}

        /* ─── Edit reminder btn ─── */
        .edit-reminder-btn{background:linear-gradient(135deg,#e67e22,#d35400);color:white;border:none;border-radius:8px;padding:8px 18px;cursor:pointer;font-weight:600;font-size:.88rem;transition:.2s;margin-top:8px}
        .edit-reminder-btn:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(230,126,34,.35)}

        /* ─── Reminder times display ─── */
        .reminder-times-list{display:flex;flex-wrap:wrap;gap:6px;margin-top:4px}
        .reminder-badge{background:#e8f4fd;color:#1565c0;padding:3px 10px;border-radius:12px;font-size:.8rem;font-weight:600;border:1px solid #b3d7f5}
        .no-reminder-badge{background:#fff3e0;color:#e65100;padding:3px 10px;border-radius:12px;font-size:.8rem;font-weight:600;border:1px solid #ffcc80}

        /* ─── Modal ─── */
        .modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.55);z-index:9999;align-items:center;justify-content:center}
        .modal-overlay.active{display:flex}
        .modal-box{background:white;padding:30px;border-radius:18px;width:90%;max-width:460px;box-shadow:0 16px 50px rgba(0,0,0,.25);animation:modalPop .3s cubic-bezier(.175,.885,.32,1.275)}
        @keyframes modalPop{from{transform:scale(.85);opacity:0}to{transform:scale(1);opacity:1}}
        .modal-box h3{color:#2C3E50;margin-bottom:20px;font-size:1.15rem}
        .modal-actions{display:flex;gap:10px;margin-top:20px}
        .modal-actions button{flex:1;padding:13px;border-radius:10px;font-weight:600;cursor:pointer;font-size:.95rem;transition:.2s}
        .modal-save{background:linear-gradient(135deg,#4A90E2,#357ABD);color:white;border:none}
        .modal-save:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(74,144,226,.35)}
        .modal-cancel{background:white;color:#555;border:2px solid #ddd}
        .modal-cancel:hover{background:#f5f5f5}

        /* ─── Notification banners ─── */
        #notif-stack{position:fixed;top:16px;right:16px;z-index:9999;display:flex;flex-direction:column;gap:10px;max-width:330px}
        .notif-card{background:#4A90E2;color:white;padding:16px 20px;border-radius:14px;box-shadow:0 8px 30px rgba(74,144,226,.45);animation:popIn .4s cubic-bezier(.175,.885,.32,1.275);position:relative}
        .notif-card.missed{background:#E67E22}
        @keyframes popIn{from{transform:scale(.8) translateY(-10px);opacity:0}to{transform:scale(1) translateY(0);opacity:1}}
        .notif-card h4{margin:0 22px 5px 0;font-size:.95rem}
        .notif-card p{margin:0;font-size:.84rem;opacity:.93}
        .notif-close{position:absolute;top:8px;right:10px;background:none;border:none;color:white;font-size:1rem;cursor:pointer;opacity:.8}
        .notif-close:hover{opacity:1}

        /* ─── Permission prompt ─── */
        .notif-prompt{background:#fff8e1;border:2px solid #f9a825;padding:12px 18px;border-radius:10px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;font-size:.9rem;color:#5d4037}
        .notif-prompt button{background:#f9a825;border:none;padding:8px 18px;border-radius:8px;cursor:pointer;font-weight:600;color:white}

        /* ─── Expired ─── */
        .expired-med{background:linear-gradient(135deg,#fff5f5,#ffe5e5);border-left-color:#95a5a6;opacity:.75}
        .empty-state{text-align:center;padding:36px;color:#7f8c8d}
        .empty-state .icon{font-size:3.5rem;opacity:.3;margin-bottom:12px}
    
          /* ─── Nearby Pharmacies ─── */
        .pharmacy-section{background:white;padding:24px;border-radius:14px;box-shadow:0 2px 10px rgba(0,0,0,.05);margin-bottom:24px}
        .pharmacy-section h3{color:#2C3E50;margin-bottom:18px;padding-bottom:12px;border-bottom:2px solid #f0f0f0;display:flex;align-items:center;gap:8px}
        .locate-btn{background:linear-gradient(135deg,#27AE60,#1e8449);color:white;padding:12px 24px;border:none;border-radius:10px;cursor:pointer;font-weight:600;font-size:.95rem;display:flex;align-items:center;gap:8px;transition:.25s;margin-bottom:18px}
        .locate-btn:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 5px 15px rgba(39,174,96,.35)}
        .locate-btn:disabled{background:#95a5a6;cursor:not-allowed;transform:none}
        .pharm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px}
        .pharm-card{background:#f8f9fa;border-radius:12px;padding:16px;border-left:4px solid #27AE60;transition:.2s}
        .pharm-card:hover{transform:translateX(3px);box-shadow:0 4px 12px rgba(0,0,0,.08)}
        .pharm-card.closed{border-left-color:#E74C3C;opacity:.85}
        .pharm-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:10px}
        .pharm-name{font-weight:700;color:#2C3E50;font-size:1rem}
        .pharm-badge{padding:4px 10px;border-radius:20px;font-size:.75rem;font-weight:700}
        .pharm-badge.open{background:#d4edda;color:#155724}
        .pharm-badge.closed{background:#f8d7da;color:#721c24}
        .pharm-detail{display:flex;align-items:center;gap:7px;color:#666;font-size:.85rem;margin-bottom:6px}
        .pharm-actions{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap}
        .pharm-btn{padding:7px 14px;border-radius:8px;font-size:.8rem;font-weight:600;text-decoration:none;border:none;cursor:pointer;transition:.2s;display:inline-flex;align-items:center;gap:5px}
        .pharm-btn-map{background:#4A90E2;color:white}
        .pharm-btn-map:hover{background:#357ABD}
        .pharm-btn-call{background:#27AE60;color:white}
        .pharm-btn-call:hover{background:#1e8449}
        .pharm-empty{text-align:center;padding:32px;color:#7f8c8d}
        .pharm-empty .icon{font-size:3rem;opacity:.3;margin-bottom:10px}
        .pharm-error{background:#fff3cd;border:2px solid #ffc107;padding:14px 18px;border-radius:10px;color:#856404;font-size:.9rem}
        .pharm-loading{text-align:center;padding:28px;color:#7f8c8d;font-size:.9rem}


    
    </style>
</head>
<body>

<!-- Notification stack -->
<div id="notif-stack"></div>

<!-- ─── Edit Reminder Modal ──────────────────────────────────────────────── -->
<div class="modal-overlay" id="editReminderModal">
    <div class="modal-box">
        <h3>🔔 Edit Reminder Times</h3>
        <div id="editReminderInputs"></div>
        <div class="modal-actions">
            <button class="modal-save"   onclick="saveReminder()">💾 Save</button>
            <button class="modal-cancel" onclick="closeEditReminder()">✕ Cancel</button>
        </div>
    </div>
</div>

<div class="dashboard-container">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h2>🏥 Medi-Connect</h2>
            <p>Welcome, <?php echo htmlspecialchars($patient_name); ?></p>
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
            <a href="medical-records.php" class="menu-item"><span class="icon">📋</span><span>Medical Records</span></a>
            <a href="upload-document.php" class="menu-item"><span class="icon">📤</span><span>Upload Document</span></a>
            <a href="health-readings.php" class="menu-item"><span class="icon">❤️</span><span>Health Readings</span></a>
            <a href="medications.php" class="menu-item active"><span class="icon">💊</span><span>Medications</span></a>
            <a href="appointments.php" class="menu-item"><span class="icon">📅</span><span>Medical Visits</span></a>
            <a href="share-records.php" class="menu-item"><span class="icon">🔗</span><span>Share Records</span></a>
            <a href="book-appointment.php" class="menu-item"><span class="icon">🗓️</span><span>Book Appointment</span></a>
            <a href="ai-assistant.php" class="menu-item"><span class="icon">🤖</span><span>AI Assistant</span></a>
            <a href="ai-imaging-analysis.php" class="menu-item"><span class="icon">📷</span><span>AI Imaging Analysis</span></a>
            <a href="lab-analysis.php" class="menu-item"><span class="icon">🧪</span><span>AI Lab Analysis</span></a>
            <a href="lab-rag.php" class="menu-item"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
            <a href="profile.php" class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
        </nav>
    </aside>

    <!-- Main -->
    <main class="main-content">
        <div class="top-bar">
            <h1>💊 Medications</h1>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>

        <?php if($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Notification permission prompt -->
        <div class="notif-prompt" id="notif-prompt" style="display:none;">
            🔔 Enable browser notifications to get medication reminders on time!
            <button onclick="requestNotifPermission()">Enable Notifications</button>
        </div>

        <!-- Add medication button -->
        <button class="btn-toggle" onclick="toggleAddForm()">➕ Add New Medication</button>

        <!-- Add medication form -->
        <div class="add-form" id="addForm">
            <h3 style="color:#4A90E2;margin-bottom:18px;">➕ Add New Medication</h3>

            <div class="info-box">
                <strong>💡 Important:</strong>
                <ul>
                    <li>Add the medications you are currently taking</li>
                    <li>Leave end date empty for ongoing medications</li>
                    <li>Set how many times per day — a reminder time appears for each dose</li>
                    <li>If you miss a dose, you will get a follow-up reminder after 15 minutes</li>
                </ul>
            </div>

            <form method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label>💊 Medication Name</label>
                        <input type="text" name="drug_name" required placeholder="e.g. Metformin">
                    </div>
                    <div class="form-group">
                        <label>💉 Dosage</label>
                        <input type="text" name="dosage" required placeholder="e.g. 500 mg">
                    </div>
                </div>

                <div class="form-group">
                    <label>⏰ Schedule</label>
                    <input type="text" name="schedule" required placeholder="e.g. After meals, twice daily">
                </div>

                <div class="form-group" style="max-width:280px;">
                    <label>🔢 How many times per day?</label>
                    <select name="daily_doses" id="daily_doses_select" required
                            onchange="updateReminderFields(this.value)">
                        <option value="1">1 time / day</option>
                        <option value="2">2 times / day</option>
                        <option value="3">3 times / day</option>
                        <option value="4">4 times / day</option>
                        <option value="5">5 times / day</option>
                    </select>
                </div>

                <div class="form-group" id="reminder-times-wrapper">
                    <label>🔔 Reminder Times</label>
                    <div id="reminder-inputs"></div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label>📅 Start Date</label>
                        <input type="date" name="start_date" required max="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>📅 End Date (Optional)</label>
                        <input type="date" name="end_date" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <div style="display:flex;gap:10px;">
                    <button type="submit" name="add_medication" class="btn-primary">✅ Add Medication</button>
                    <button type="button" class="btn-toggle" style="background:#95a5a6;" onclick="toggleAddForm()">✕ Cancel</button>
                </div>
            </form>
        </div>

        <!-- Active Medications -->
        <div class="card">
            <h3>💊 Active Medications (<?php echo count($active_meds); ?>)</h3>

            <?php if(count($active_meds) > 0): ?>
                <?php foreach($active_meds as $med):
                    $daily     = max(1, intval($med['daily_doses'] ?? 1));
                    $taken_cnt = intval($med['today_taken']);
                    $done      = $taken_cnt >= $daily;

                    $times_raw = array_filter(array_map('trim', explode(',', $med['reminder_time'] ?? '')));
                    $times_fmt = array_map(fn($t) => date('h:i A', strtotime($t)), $times_raw);

                    // escape for JS
                    $reminder_js = addslashes($med['reminder_time'] ?? '');
                ?>
                <div class="med-card" id="med-card-<?php echo $med['medication_id']; ?>">
                    <div class="med-header">
                        <div class="med-name">
                            <span>💊</span>
                            <span><?php echo htmlspecialchars($med['drug_name']); ?></span>
                        </div>
                        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                            <span class="med-dosage"><?php echo htmlspecialchars($med['dosage']); ?></span>
                            <a href="?delete=<?php echo $med['medication_id']; ?>"
                               class="delete-btn"
                               onclick="return confirm('Delete this medication?')">🗑️ Delete</a>
                        </div>
                    </div>

                    <?php if($med['schedule']): ?>
                        <div class="med-schedule">⏰ <?php echo htmlspecialchars($med['schedule']); ?></div>
                    <?php endif; ?>

                    <!-- Daily dose tracker -->
                    <div class="dose-tracker">
                        <div class="dose-tracker-label">
                            Today's doses — <?php echo $taken_cnt; ?> of <?php echo $daily; ?> taken
                        </div>
                        <div class="dose-pills" id="pills-<?php echo $med['medication_id']; ?>">
                            <?php for($i = 1; $i <= $daily; $i++): ?>
                                <div class="dose-pill <?php echo $i <= $taken_cnt ? 'taken' : 'pending'; ?>">
                                    <?php echo $i <= $taken_cnt ? '✓' : $i; ?>
                                </div>
                            <?php endfor; ?>
                        </div>

                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                            <button class="take-btn"
                                    id="take-btn-<?php echo $med['medication_id']; ?>"
                                    onclick="markTaken(<?php echo $med['medication_id']; ?>, <?php echo $daily; ?>)"
                                    <?php echo $done ? 'disabled' : ''; ?>>
                                <?php echo $done ? '✅ All doses taken today!' : '✔️ Mark dose as taken'; ?>
                            </button>

                            <!-- ── Edit Reminder Button ── -->
                            <button class="edit-reminder-btn"
                                    onclick="openEditReminder(
                                        <?php echo $med['medication_id']; ?>,
                                        <?php echo $daily; ?>,
                                        '<?php echo $reminder_js; ?>')">
                                🔔 Edit Reminders
                            </button>
                        </div>

                        <div class="dose-status <?php echo $done ? 'complete' : 'partial'; ?>"
                             id="status-<?php echo $med['medication_id']; ?>">
                            <?php echo $done
                                ? '🎉 All doses completed for today!'
                                : ($taken_cnt > 0
                                    ? "⚡ " . ($daily - $taken_cnt) . " dose(s) remaining"
                                    : "⏳ No doses taken yet today"); ?>
                        </div>
                    </div>

                    <div class="med-info">
                        <div class="info-item">📅 Started: <?php echo htmlspecialchars($med['start_date']); ?></div>
                        <?php if($med['end_date']): ?>
                            <div class="info-item">📅 Ends: <?php echo htmlspecialchars($med['end_date']); ?></div>
                        <?php else: ?>
                            <div class="info-item" style="color:#27AE60;font-weight:600;">♾️ Ongoing</div>
                        <?php endif; ?>

                        <!-- Reminder times display -->
                        <div class="info-item" style="flex-direction:column;align-items:flex-start;">
                            <span style="margin-bottom:4px;">🔔 Reminders:</span>
                            <?php if(count($times_fmt) > 0): ?>
                                <div class="reminder-times-list" id="reminder-display-<?php echo $med['medication_id']; ?>">
                                    <?php foreach($times_fmt as $i => $tf): ?>
                                        <span class="reminder-badge">Dose <?php echo $i+1; ?>: <?php echo $tf; ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="reminder-times-list" id="reminder-display-<?php echo $med['medication_id']; ?>">
                                    <span class="no-reminder-badge">⚠️ No reminders set — click Edit to add</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if(!empty($med['f_name'])): ?>
                            <div class="info-item">👨‍⚕️ Dr. <?php echo htmlspecialchars($med['f_name'] . ' ' . $med['l_name']); ?></div>
                        <?php endif; ?>
                        <?php if(!empty($med['facility_name'])): ?>
                            <div class="info-item">🏥 <?php echo htmlspecialchars($med['facility_name']); ?></div>
                        <?php else: ?>
                            <div class="info-item">🏥 Private Clinic</div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">💊</div>
                    <p>No active medications found.</p>
                    <p style="font-size:.88rem;margin-top:8px;">Click "Add New Medication" to get started.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Expired Medications -->
        <?php if(count($expired_meds) > 0): ?>
        <div class="card">
            <h3>🕒 Expired Medications</h3>
            <?php foreach($expired_meds as $med): ?>
            <div class="med-card expired-med">
                <div class="med-header">
                    <div class="med-name"><span>💊</span><span><?php echo htmlspecialchars($med['drug_name']); ?></span></div>
                    <span class="med-dosage" style="background:#95a5a6;"><?php echo htmlspecialchars($med['dosage']); ?></span>
                </div>
                <div class="med-info">
                    <div class="info-item">📅 Ended: <?php echo htmlspecialchars($med['end_date']); ?></div>
                    <?php if(!empty($med['f_name'])): ?>
                        <div class="info-item">👨‍⚕️ Dr. <?php echo htmlspecialchars($med['f_name'] . ' ' . $med['l_name']); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <!-- Nearby Pharmacies -->
        <div class="pharmacy-section">
            <h3>🏪 the 5 nearest pharmacies  </h3>

            <button class="locate-btn" id="locateBtn" onclick="findPharmacies()">
                📍 Find Nearby Pharmacies
            </button>

            <div id="pharmacyResults">
                <div class="pharm-empty">
                    <div class="icon">🗺️</div>
                    <p>Click the button above to search for the nearest open pharmacies.</p>
                </div>
            </div>
        </div>


    </main>
</div>

<script>
// ─── Dynamic reminder time fields (add form) ───────────────────────────────
function updateReminderFields(count) {
    const wrapper = document.getElementById('reminder-inputs');
    wrapper.innerHTML = '';
    for(let i = 1; i <= parseInt(count); i++) {
        const row = document.createElement('div');
        row.className = 'reminder-time-row';

        const lbl = document.createElement('label');
        lbl.textContent = 'Dose ' + i;

        const inp = document.createElement('input');
        inp.type     = 'time';
        inp.name     = 'reminder_time[]';
        inp.required = true;

        row.appendChild(lbl);
        row.appendChild(inp);
        wrapper.appendChild(row);
    }
}
updateReminderFields(1);

// ─── Toggle add form ───────────────────────────────────────────────────────
function toggleAddForm() {
    const form = document.getElementById('addForm');
    form.classList.toggle('active');
    if(form.classList.contains('active')) {
        form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

// ─── Mark dose as taken ────────────────────────────────────────────────────
function markTaken(id, total) {
    fetch('medications.php?taken=' + id)
        .then(r => r.json())
        .then(data => {
            const taken = data.taken;
            const done  = taken >= total;

            const pillsContainer = document.getElementById('pills-' + id);
            pillsContainer.querySelectorAll('.dose-pill').forEach((pill, i) => {
                if(i < taken) {
                    pill.classList.add('taken');
                    pill.classList.remove('pending');
                    pill.textContent = '✓';
                }
            });

            pillsContainer.parentElement.querySelector('.dose-tracker-label').textContent =
                "Today's doses — " + taken + " of " + total + " taken";

            const btn = document.getElementById('take-btn-' + id);
            if(done) { btn.disabled = true; btn.textContent = '✅ All doses taken today!'; }

            const statusEl = document.getElementById('status-' + id);
            if(done) {
                statusEl.textContent = '🎉 All doses completed for today!';
                statusEl.className   = 'dose-status complete';
                pushBanner('✅ All doses for this medication are done today!', false);
            } else {
                const rem = total - taken;
                statusEl.textContent = '⚡ ' + rem + ' dose(s) remaining';
                statusEl.className   = 'dose-status partial';
            }

            cancelMissedTimer(id);
        })
        .catch(() => pushBanner('⚠️ Could not update. Please refresh.', false));
}

// ─── Edit Reminder Modal ───────────────────────────────────────────────────
let currentEditId   = null;
let currentEditDaily = 0;

function openEditReminder(medId, daily, currentTimes) {
    currentEditId    = medId;
    currentEditDaily = daily;

    const wrapper = document.getElementById('editReminderInputs');
    wrapper.innerHTML = '';

    const times = currentTimes ? currentTimes.split(',').map(t => t.trim()) : [];

    for(let i = 1; i <= daily; i++) {
        const row = document.createElement('div');
        row.className = 'reminder-time-row';
        row.style.marginBottom = '10px';

        const lbl = document.createElement('label');
        lbl.textContent = 'Dose ' + i;

        const inp = document.createElement('input');
        inp.type     = 'time';
        inp.value    = times[i-1] || '';
        inp.required = true;

        row.appendChild(lbl);
        row.appendChild(inp);
        wrapper.appendChild(row);
    }

    document.getElementById('editReminderModal').classList.add('active');
}

function closeEditReminder() {
    document.getElementById('editReminderModal').classList.remove('active');
    currentEditId = null;
}

// Close modal on overlay click
document.getElementById('editReminderModal').addEventListener('click', function(e) {
    if(e.target === this) closeEditReminder();
});

function saveReminder() {
    const inputs = document.querySelectorAll('#editReminderInputs input[type="time"]');
    const times  = [];
    let valid    = true;

    inputs.forEach(inp => {
        if(!inp.value) {
            valid = false;
            inp.style.borderColor = '#E74C3C';
        } else {
            inp.style.borderColor = '#e0e0e0';
            times.push(inp.value);
        }
    });

    if(!valid) { pushBanner('⚠️ Please fill all reminder times', false); return; }

    fetch('update_reminder.php', {
        method : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body   : JSON.stringify({ med_id: currentEditId, times: times })
    })
    .then(r => r.json())
    .then(data => {
        if(data.status === 'ok') {
            closeEditReminder();
            // Update display without reload
            updateReminderDisplay(currentEditId, times);
            pushBanner('✅ Reminder times saved successfully!', false);
        } else {
            pushBanner('❌ Error: ' + (data.msg || 'Could not save'), false);
        }
    })
    .catch(() => pushBanner('❌ Network error, please try again', false));
}

// Update reminder badges in the card without full page reload
function updateReminderDisplay(medId, times) {
    const display = document.getElementById('reminder-display-' + medId);
    if(!display) return;
    display.innerHTML = '';
    times.forEach((t, i) => {
        const badge = document.createElement('span');
        badge.className = 'reminder-badge';
        // Format HH:MM to 12h
        const [hh, mm] = t.split(':');
        const h = parseInt(hh);
        const ampm = h >= 12 ? 'PM' : 'AM';
        const h12  = h % 12 || 12;
        badge.textContent = 'Dose ' + (i+1) + ': ' + h12 + ':' + mm + ' ' + ampm;
        display.appendChild(badge);
    });
}

// ─── Notification banner stack ─────────────────────────────────────────────
function pushBanner(msg, isMissed) {
    const stack = document.getElementById('notif-stack');
    const card  = document.createElement('div');
    card.className = 'notif-card' + (isMissed ? ' missed' : '');

    const closeBtn = document.createElement('button');
    closeBtn.className   = 'notif-close';
    closeBtn.textContent = '✕';
    closeBtn.onclick     = () => card.remove();

    const title = document.createElement('h4');
    title.textContent = isMissed ? '⚠️ Missed Dose Reminder' : '💊 Medication Reminder';

    const body = document.createElement('p');
    body.textContent = msg;

    card.appendChild(closeBtn);
    card.appendChild(title);
    card.appendChild(body);
    stack.appendChild(card);

    setTimeout(() => { if(card.parentNode) card.remove(); }, 6000);
}

// ─── Missed-dose timer tracking ────────────────────────────────────────────
const missedTimers = {};

function scheduleMissedTimer(medId, medName, timeHHMM) {
    const key = medId + '-' + timeHHMM;
    if(missedTimers[key]) return;

    missedTimers[key] = setTimeout(() => {
        delete missedTimers[key];

        const pillsContainer = document.getElementById('pills-' + medId);
        if(!pillsContainer) return;

        const takenPills = pillsContainer.querySelectorAll('.dose-pill.taken').length;
        const totalPills = pillsContainer.querySelectorAll('.dose-pill').length;

        if(takenPills < totalPills) {
            const msg = medName + ' — you missed your ' + timeHHMM + ' dose. Please take it now!';
            pushBanner(msg, true);

            if(Notification.permission === 'granted') {
                new Notification('⚠️ Missed Dose — Medi-Connect', {
                    body: medName + ': you missed your ' + timeHHMM + ' dose.',
                    icon: '../assets/img/pill-icon.png'
                });
            }
        }
    }, 15 * 60 * 1000);
}

function cancelMissedTimer(medId) {
    Object.keys(missedTimers).forEach(key => {
        if(key.startsWith(medId + '-')) {
            clearTimeout(missedTimers[key]);
            delete missedTimers[key];
        }
    });
}

// ─── Reminder data from PHP ────────────────────────────────────────────────
const reminders  = <?php echo json_encode($reminders); ?>;
const firedToday = new Set(JSON.parse(localStorage.getItem('firedToday') || '[]'));

// ─── Permission handling ───────────────────────────────────────────────────
function requestNotifPermission() {
    Notification.requestPermission().then(p => {
        document.getElementById('notif-prompt').style.display = 'none';
        if(p === 'granted') startReminderLoop();
    });
}

// ─── Main reminder loop ────────────────────────────────────────────────────
function startReminderLoop() {
    setInterval(() => {
        const now   = new Date();
        const hhmm  = now.getHours().toString().padStart(2,'0') + ':' + now.getMinutes().toString().padStart(2,'0');
        const today = now.toDateString();

        if(localStorage.getItem('firedDay') !== today) {
            localStorage.setItem('firedDay', today);
            localStorage.setItem('firedToday', '[]');
            firedToday.clear();
        }

        reminders.forEach(r => {
            if(!Array.isArray(r.times)) return;

            r.times.forEach(rawTime => {
                const rTime = rawTime.substring(0, 5);
                const key   = r.id + '-' + rTime + '-' + today;

                if(rTime === hhmm && !firedToday.has(key)) {
                    firedToday.add(key);
                    localStorage.setItem('firedToday', JSON.stringify([...firedToday]));

                    const msg = '💊 Time to take: ' + r.name + ' (dose at ' + rTime + ')';
                    pushBanner(msg, false);

                    if(Notification.permission === 'granted') {
                        new Notification('💊 Medication Reminder — Medi-Connect', {
                            body : 'Time to take: ' + r.name,
                            icon : '../assets/img/pill-icon.png'
                        });
                    }

                    scheduleMissedTimer(r.id, r.name, rTime);
                }
            });
        });
    }, 30000);
}

// ─── On page load ──────────────────────────────────────────────────────────
window.addEventListener('DOMContentLoaded', () => {
    if(!('Notification' in window)) return;

    if(Notification.permission === 'default') {
        document.getElementById('notif-prompt').style.display = 'flex';
    } else if(Notification.permission === 'granted') {
        startReminderLoop();
    }
});


// ─── Nearby Pharmacies via Overpass API (OpenStreetMap) ─────────────────
function findPharmacies() {
    const btn = document.getElementById('locateBtn');
    btn.disabled  = true;
    btn.innerHTML = '⏳ Searching for pharmacies near you...';

    if(!navigator.geolocation) {
        showPharmError('⚠️ Your browser does not support geolocation .');
        resetLocateBtn();
        return;
    }

    navigator.geolocation.getCurrentPosition(
        pos => {
            const lat = pos.coords.latitude;
            const lon = pos.coords.longitude;
            btn.innerHTML = '🔍 Searching for pharmacies near you...';
            fetchPharmacies(lat, lon);
        },
        err => {
            const msgs = {
                1: '❌ You denied location access. Please allow location access from your browser settings.',
                2: '❌ Failed to determine your location. Please ensure GPS is enabled.',
                3: '❌ Location determination timeout. Please try again.'
            };
            showPharmError(msgs[err.code] || '❌ An error occurred while determining your location.');
            resetLocateBtn();
        },
        { timeout: 10000, maximumAge: 60000 }
    );
}

function fetchPharmacies(lat, lon) {
    document.getElementById('pharmacyResults').innerHTML =
        '<div class="pharm-loading">🔍 Searching for pharmacies near you...</div>';

    // Overpass API — free, no key needed
    const radius = 2000; // 2 km
    const query = `
        [out:json][timeout:15];
        (
          node["amenity"="pharmacy"](around:${radius},${lat},${lon});
          way["amenity"="pharmacy"](around:${radius},${lat},${lon});
        );
        out body center 10;
    `;

    fetch('https://overpass-api.de/api/interpreter', {
        method : 'POST',
        body   : 'data=' + encodeURIComponent(query),
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
    })
    .then(r => r.json())
    .then(data => {
        const elements = data.elements || [];
        if(elements.length === 0) {
            showPharmError('🔍 No pharmacies found within 2 km. Please try again.');
            resetLocateBtn();
            return;
        }

        // حساب المسافة وترتيب النتائج
        const withDist = elements.map(el => {
            const elLat = el.lat || el.center?.lat;
            const elLon = el.lon || el.center?.lon;
            const dist  = calcDistance(lat, lon, elLat, elLon);
            return { ...el, dist };
        });

        withDist.sort((a, b) => a.dist - b.dist);
        const top5 = withDist.slice(0, 5);

        renderPharmacies(top5, lat, lon);
        resetLocateBtn('🔄 update');
    })
    .catch(() => {
        showPharmError('❌ Failed to connect to the server. Please check your internet connection and try again.');
        resetLocateBtn();
    });
}

function renderPharmacies(pharmacies, userLat, userLon) {
    const container = document.getElementById('pharmacyResults');

    const cards = pharmacies.map(p => {
        const tags    = p.tags || {};
        const name    = tags.name || tags['name:ar'] || tags['name:en'] || 'pharmacy';
        const phone   = tags.phone || tags['contact:phone'] || '';
        const openTag = tags.opening_hours || '';
        const isOpen  = checkIfOpen(openTag);
        const dist    = formatDist(p.dist);
        const elLat   = p.lat || p.center?.lat;
        const elLon   = p.lon || p.center?.lon;
        const mapsUrl = `https://www.google.com/maps/dir/?api=1&origin=${userLat},${userLon}&destination=${elLat},${elLon}&travelmode=driving`;
        const osmUrl  = `https://www.openstreetmap.org/?mlat=${elLat}&mlon=${elLon}&zoom=17`;

        const badgeClass = isOpen ? 'open' : 'closed';
        const openLabel = isOpen ? 'open now' : 'closed';
        
        const phoneBtn = phone
            ? `<a href="tel:${phone}" class="pharm-btn pharm-btn-call">📞 ${phone}</a>`
            : '';

        return `
            <div class="pharm-card ${(!openTag || !isOpen) ? 'closed' : ''}">
                <div class="pharm-header">
                    <div class="pharm-name">🏪 ${escHtml(name)}</div>
                    <span class="pharm-badge ${badgeClass}">${openLabel}</span>
                </div>
                <div class="pharm-detail">📍 ${dist} from you</div>
                ${openTag ? `<div class="pharm-detail">🕐 ${escHtml(openTag)}</div>` : ''}
                <div class="pharm-actions">
                    <a href="${mapsUrl}" target="_blank" class="pharm-btn pharm-btn-map">🗺️ directions</a>
                    <a href="${osmUrl}"  target="_blank" class="pharm-btn pharm-btn-map" style="background:#E67E22;">📌 location</a>
                    ${phoneBtn}
                </div>
            </div>`;
    }).join('');

    container.innerHTML = `<div class="pharm-grid">${cards}</div>`;
}

// ─── Helper functions ───────────────────────────────────────────────────────
function calcDistance(lat1, lon1, lat2, lon2) {
    const R   = 6371000; // meters
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLon = (lon2 - lon1) * Math.PI / 180;
    const a   = Math.sin(dLat/2) * Math.sin(dLat/2)
              + Math.cos(lat1 * Math.PI/180) * Math.cos(lat2 * Math.PI/180)
              * Math.sin(dLon/2) * Math.sin(dLon/2);
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
}

function formatDist(meters) {
    return meters < 1000
        ? Math.round(meters) + ' m'
        : (meters / 1000).toFixed(1) + ' km';
}

function checkIfOpen(openingHours) {
    // تقدير مبسط — لو مكتوب "24/7" أو "24 hours"
    if(!openingHours) return true;
    const oh = openingHours.toLowerCase();
    if(oh.includes('24/7') || oh.includes('24 hours')) return true;
    // غير ذلك نعتبرها فاتحة (لأن الـ API مش دايماً بيعطي تفاصيل)
    return true;
}

function escHtml(str) {
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function showPharmError(msg) {
    document.getElementById('pharmacyResults').innerHTML =
        `<div class="pharm-error">${msg}</div>`;
}

function resetLocateBtn(label) {
    const btn     = document.getElementById('locateBtn');
    btn.disabled  = false;
    btn.innerHTML = label || '📍  search for pharmacies  ';
}
</script>

</body>
</html>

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

// جلب بيانات المستخدم
$user = [];
$query = "SELECT * FROM users WHERE user_id = $patient_id";
$result = mysqli_query($conn, $query);
if($row = mysqli_fetch_assoc($result)) {
    $user = $row;
}

// تحديث البيانات الشخصية
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $f_name = mysqli_real_escape_string($conn, trim($_POST['f_name']));
    $l_name = mysqli_real_escape_string($conn, trim($_POST['l_name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    
    // التحقق من أن البريد غير مستخدم من قبل مستخدم آخر
    $check_email = "SELECT * FROM users WHERE email = '$email' AND user_id != $patient_id";
    $result = mysqli_query($conn, $check_email);
    
    if(mysqli_num_rows($result) > 0) {
        $error = '❌ The email is already used by another user';
    } else {
        $update_query = "UPDATE users SET f_name = '$f_name', l_name = '$l_name', email = '$email' WHERE user_id = $patient_id";
        
        if(mysqli_query($conn, $update_query)) {
            $_SESSION['user_name'] = $f_name . ' ' . $l_name;
            $_SESSION['user_email'] = $email;
            $success = 'Data updated successfully!';
            $user['f_name'] = $f_name;
            $user['l_name'] = $l_name;
            $user['email'] = $email;
        } else {
            $error = 'An error occurred: ' . mysqli_error($conn);
        }
    }
}

// تغيير كلمة المرور
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    if($current_password !== $user['user_password']) {
        $error = '❌ Current password is incorrect';
    } elseif($new_password !== $confirm_password) {
        $error = '❌ New passwords do not match';
    } elseif(strlen($new_password) < 6) {
        $error = '❌ Password must be at least 6 characters long';
    } else {
        $update_query = "UPDATE users SET user_password = '$new_password' WHERE user_id = $patient_id";
        
        if(mysqli_query($conn, $update_query)) {
            $success = '✅ Password changed successfully!';
            $user['user_password'] = $new_password;
        } else {
            $error = '❌ An error occurred: ' . mysqli_error($conn);
        }
    }
}

// Statistics المستخدم
$stats = [
    'total_records' => 0,
    'total_readings' => 0,
    'total_medications' => 0,
    'total_visits' => 0
];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM medical_records WHERE patient_id = $patient_id");
if($row = mysqli_fetch_assoc($result)) $stats['total_records'] = $row['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM health_readings WHERE patient_id = $patient_id");
if($row = mysqli_fetch_assoc($result)) $stats['total_readings'] = $row['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM medications WHERE patient_id = $patient_id");
if($row = mysqli_fetch_assoc($result)) $stats['total_medications'] = $row['total'];

$result = mysqli_query($conn, "SELECT COUNT(*) as total FROM doctor_visits WHERE patient_id = $patient_id");
if($row = mysqli_fetch_assoc($result)) $stats['total_visits'] = $row['total'];
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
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
        .profile-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px; border-radius: 15px; margin-bottom: 30px; text-align: center; color: white; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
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
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; font-size: 0.95rem; }
        .form-group input { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 1rem; transition: all 0.3s ease; }
        .form-group input:focus { outline: none; border-color: #4A90E2; box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1); }
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; text-align: center; }
        .alert-success { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }
        .info-item { display: flex; justify-content: space-between; padding: 15px; background: #f8f9fa; border-radius: 8px; margin-bottom: 10px; }
        .info-label { color: #666; font-weight: 600; }
        .info-value { color: #2C3E50; font-weight: 500; }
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
                <p>Welcome, <?php echo $patient_name; ?></p>
            </div>
           <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
                <a href="medical-records.php" class="menu-item"><span class="icon">📋</span><span>Medical Records</span></a>
                <a href="upload-document.php" class="menu-item"><span class="icon">📤</span><span>Upload Document</span></a>
                <a href="health-readings.php" class="menu-item "><span class="icon">❤️</span><span>Health Readings</span></a>
                <a href="medications.php" class="menu-item"><span class="icon">💊</span><span>Medications</span></a>
                <a href="appointments.php" class="menu-item "><span class="icon">📅</span><span>Medical Visits</span></a>
                <a href="share-records.php" class="menu-item "><span class="icon">🔗</span><span>Share Records</span></a>
                <a href="book-appointment.php" class="menu-item"><span class="icon">🗓️</span><span>Book Appointment</span></a>
                <a href="ai-assistant.php" class="menu-item"><span class="icon">🤖</span><span>AI Assistant</span></a>
                <a href="ai-imaging-analysis.php" class="menu-item"><span class="icon">📷</span><span>AI Imaging Analysis</span></a>
                <a href="lab-analysis.php" class="menu-item"><span class="icon">🧪</span><span>AI Lab Analysis</span></a>
                <a href="lab-rag.php" class="menu-item"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
                <a href="profile.php" class="menu-item active"><span class="icon">👤</span><span>Profile</span></a>
            </nav>
        </aside>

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

            <!-- Profile Header -->
            <div class="profile-header">
                <div class="profile-avatar">👤</div>
                <div class="profile-name"><?php echo $user['f_name'] . ' ' . $user['l_name']; ?></div>
                <div class="profile-email">📧 <?php echo $user['email']; ?></div>
            </div>

        

            <!-- Account Info -->
            <div class="card">
                <h3>User Information</h3>
                <div class="info-item">
                    <span class="info-label">🆔 User ID</span>
                    <span class="info-value">#<?php echo $user['user_id']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">👤 Full Name</span>
                    <span class="info-value"><?php echo $user['f_name'] . ' ' . $user['l_name']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">📧 Email Address</span>
                    <span class="info-value"><?php echo $user['email']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">🎭 Account Type</span>
                    <span class="info-value">
                        <?php 
                        if($user['role'] == 'patient') echo 'Patient';
                        elseif($user['role'] == 'doctor') echo 'Doctor';
                        elseif($user['role'] == 'nurse') echo 'Nurse';
                        elseif($user['role'] == 'admin') echo 'Admin';
                        ?>
                    </span>
                </div>
            </div>

            <!-- Update Profile -->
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
                        <label>📧 Email Address</label>
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($user['email']); ?>">
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary" style="padding: 12px 30px;">
                        💾 Save Changes
                    </button>
                </form>
            </div>

            <!-- Change Password -->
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
                    <button type="submit" name="change_password" class="btn btn-primary" style="padding: 12px 30px; background: linear-gradient(135deg, #E74C3C 0%, #c0392b 100%);">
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

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    header('Location: ../login.php');
    exit();
}

$patient_id = $_SESSION['user_id'];
$patient_name = $_SESSION['user_name'];
$success = '';
$error = '';

// إضافة صلاحية جديدة
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_permission'])) {
    $viewer_type = mysqli_real_escape_string($conn, $_POST['viewer_type']);
    $permission_type = mysqli_real_escape_string($conn, $_POST['permission_type']);
    
    $viewer_user_id = NULL;
    $viewer_facility_id = NULL;
    
    if($viewer_type == 'doctor') {
        $viewer_user_id = intval($_POST['viewer_user_id']);
    } elseif($viewer_type == 'facility') {
        $viewer_facility_id = intval($_POST['viewer_facility_id']);
    }
    
    // التحقق من عدم وجود صلاحية مسبقة
    $check_query = "SELECT * FROM access_permissions 
                    WHERE patient_id = $patient_id 
                    AND viewer_user_id " . ($viewer_user_id ? "= $viewer_user_id" : "IS NULL") . "
                    AND viewer_facility_id " . ($viewer_facility_id ? "= $viewer_facility_id" : "IS NULL");
    
    $result = mysqli_query($conn, $check_query);
    
    if(mysqli_num_rows($result) > 0) {
        $error = '❌ Permission already exists!';
    } else {
        // الحصول على آخر permission_id
        $get_last = "SELECT MAX(permission_id) as max_id FROM access_permissions";
        $result = mysqli_query($conn, $get_last);
        $row = mysqli_fetch_assoc($result);
        $new_id = ($row['max_id'] ?? 0) + 1;
        
        $query = "INSERT INTO access_permissions (permission_id, patient_id, viewer_user_id, viewer_facility_id, permission_type) 
                  VALUES ($new_id, $patient_id, " . 
                  ($viewer_user_id ? $viewer_user_id : "NULL") . ", " . 
                  ($viewer_facility_id ? $viewer_facility_id : "NULL") . ", '$permission_type')";
        
        if(mysqli_query($conn, $query)) {
            $success = '✅ Permission added successfully!';
        } else {
            $error = '❌ An error occurred: ' . mysqli_error($conn);
        }
    }
}

// حذف صلاحية
if(isset($_GET['revoke']) && is_numeric($_GET['revoke'])) {
    $permission_id = intval($_GET['revoke']);
    $delete_query = "DELETE FROM access_permissions WHERE permission_id = $permission_id AND patient_id = $patient_id";
    if(mysqli_query($conn, $delete_query)) {
        $success = '✅ Permission revoked successfully!';
    }
}

// جلب الأطباء
$doctors = [];
$query = "SELECT user_id, f_name, l_name FROM users WHERE role = 'doctor' ORDER BY f_name";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $doctors[] = $row;
}

// جلب المرافق
$facilities = [];
$query = "SELECT * FROM facilities ORDER BY facility_name";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $facilities[] = $row;
}

// جلب الصلاحيات الحالية
$permissions = [];
$query = "SELECT ap.*, 
                 u.f_name as doctor_fname, u.l_name as doctor_lname,
                 f.facility_name, f.facility_type
          FROM access_permissions ap
          LEFT JOIN users u ON ap.viewer_user_id = u.user_id
          LEFT JOIN facilities f ON ap.viewer_facility_id = f.facility_id
          WHERE ap.patient_id = $patient_id
          ORDER BY ap.permission_id DESC";
$result = mysqli_query($conn, $query);
while($row = mysqli_fetch_assoc($result)) {
    $permissions[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Share Records</title>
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
        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h3 { color: #2C3E50; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 600; font-size: 0.95rem; }
        .form-group input, .form-group select { width: 100%; padding: 12px 15px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 1rem; transition: all 0.3s ease; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #4A90E2; box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.1); }
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; text-align: center; }
        .alert-success { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }
        .permission-card { background: linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%); padding: 20px; border-radius: 12px; margin-bottom: 15px; border-left: 5px solid #ff9800; transition: all 0.3s ease; }
        .permission-card:hover { transform: translateX(5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .permission-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px; }
        .viewer-name { font-size: 1.2rem; font-weight: 700; color: #e65100; display: flex; align-items: center; gap: 10px; }
        .permission-badge { padding: 6px 15px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .badge-read { background: #bbdefb; color: #0d47a1; }
        .badge-write { background: #c8e6c9; color: #1b5e20; }
        .revoke-btn { background: #E74C3C; color: white; padding: 8px 15px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; transition: all 0.3s ease; }
        .revoke-btn:hover { background: #c0392b; }
        .info-box { background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%); padding: 20px; border-radius: 12px; margin-bottom: 25px; border-left: 4px solid #4caf50; }
        .info-box h4 { color: #2e7d32; margin-bottom: 10px; }
        .info-box p { color: #424242; line-height: 1.6; margin: 5px 0; }
        .empty-state { text-align: center; padding: 40px; color: #7f8c8d; }
        .empty-state .icon { font-size: 4rem; opacity: 0.3; margin-bottom: 15px; }
        #viewer-user, #viewer-facility { display: none; }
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
                <p>Welcome, <?php echo $patient_name; ?></p>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
                <a href="medical-records.php" class="menu-item"><span class="icon">📋</span><span>Medical Records</span></a>
                <a href="upload-document.php" class="menu-item"><span class="icon">📤</span><span>Upload Document</span></a>
                <a href="health-readings.php" class="menu-item "><span class="icon">❤️</span><span>Health Readings</span></a>
                <a href="medications.php" class="menu-item"><span class="icon">💊</span><span>Medications</span></a>
                <a href="appointments.php" class="menu-item "><span class="icon">📅</span><span>Medical Visits</span></a>
                <a href="share-records.php" class="menu-item active"><span class="icon">🔗</span><span>Share Records</span></a>
                <a href="book-appointment.php" class="menu-item"><span class="icon">🗓️</span><span>Book Appointment</span></a>
                <a href="ai-assistant.php" class="menu-item"><span class="icon">🤖</span><span>AI Assistant</span></a>
                <a href="ai-imaging-analysis.php" class="menu-item"><span class="icon">📷</span><span>AI Imaging Analysis</span></a>
                <a href="lab-analysis.php" class="menu-item"><span class="icon">🧪</span><span>AI Lab Analysis</span></a>
                <a href="lab-rag.php" class="menu-item"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
                <a href="profile.php" class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
            </nav>
        </aside>

        <main class="main-content">
            <div class="top-bar">
                <h1>🔗 Share Records</h1>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>

            <?php if($success): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="alert alert-error">⚠️ <?php echo $error; ?></div>
            <?php endif; ?>

            <div class="info-box">
                <h4>🔒  Privacy and Security</h4>
                <p>• You can share your medical records with specific doctors or hospitals  </p>
<p>• Reading permission: They can only view your records</p>

<p>• Writing permission: They can view and add new records</p>

<p>• You can revoke permission at any time</p>
            </div>

            <!-- إضافة صلاحية جديدة -->
            <div class="card">
                <h3>Add new Access Permissions  </h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Share with</label>
                        <select name="viewer_type" id="viewer_type" required onchange="toggleViewer()">
                            <option value="">Choose Recipient Type</option>
                            <option value="doctor">👨‍⚕️ Doctor</option>
                            <option value="facility">🏥 Medical Facility</option>
                        </select>
                    </div>

                    <div class="form-group" id="viewer-user">
                        <label>👨‍⚕️ Choose Doctor</label>
                        <select name="viewer_user_id">
                            <option value="">Choose Doctor</option>
                            <?php foreach($doctors as $doctor): ?>
                                <option value="<?php echo $doctor['user_id']; ?>">
                                    Dr. <?php echo $doctor['f_name'] . ' ' . $doctor['l_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" id="viewer-facility">
                        <label>🏥 Choose Facility</label>
                        <select name="viewer_facility_id">
                            <option value="">Choose Facility</option>
                            <?php foreach($facilities as $facility): ?>
                                <option value="<?php echo $facility['facility_id']; ?>">
                                    <?php echo $facility['facility_name']; ?> - <?php echo $facility['facility_type']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Permission Type</label>
                        <select name="permission_type" required>
                            <option value="">Choose Permission Type</option>
                            <option value="read">👁️ Read Only (View Records)</option>
                            <option value="write">✏️ Read & Write (View and Add Records)</option>
                        </select>
                    </div>

                    <button type="submit" name="add_permission" class="btn btn-primary" style="padding: 12px 30px;">
                        ➕  Add Permission
                    </button>
                </form>
            </div>

            <!-- الصلاحيات الحالية -->
            <div class="card">
                <h3>🔗  Current Permissions (<?php echo count($permissions); ?>)</h3>
                <?php if(count($permissions) > 0): ?>
                    <?php foreach($permissions as $perm): ?>
                        <div class="permission-card">
                            <div class="permission-header">
                                <div class="viewer-name">
                                    <?php if($perm['viewer_user_id']): ?>
                                        <span>👨‍⚕️</span>
                                        <span>Dr. <?php echo $perm['doctor_fname'] . ' ' . $perm['doctor_lname']; ?></span>
                                    <?php else: ?>
                                        <span>🏥</span>
                                        <span><?php echo $perm['facility_name']; ?> - <?php echo $perm['facility_type']; ?></span>
                                    <?php endif; ?>
                                </div>
                                <div style="display: flex; gap: 10px; align-items: center;">
                                    <span class="permission-badge <?php echo $perm['permission_type'] == 'read' ? 'badge-read' : 'badge-write'; ?>">
                                        <?php echo $perm['permission_type'] == 'read' ? '👁️ Read' : '✏️ Read & Write'; ?>
                                    </span>
                                    <a href="?revoke=<?php echo $perm['permission_id']; ?>" 
                                       class="revoke-btn"
                                       onclick="return confirm('Are you sure you want to revoke this permission?')">
                                        🚫 Cancel
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="icon">🔗</div>
                        <p>You haven't shared your medical records with any doctor or facility yet.</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <script>
        function toggleViewer() {
            const viewerType = document.getElementById('viewer_type').value;
            const viewerUser = document.getElementById('viewer-user');
            const viewerFacility = document.getElementById('viewer-facility');
            
            viewerUser.style.display = 'none';
            viewerFacility.style.display = 'none';
            
            if(viewerType === 'doctor') {
                viewerUser.style.display = 'block';
                viewerUser.querySelector('select').required = true;
                viewerFacility.querySelector('select').required = false;
            } else if(viewerType === 'facility') {
                viewerFacility.style.display = 'block';
                viewerFacility.querySelector('select').required = true;
                viewerUser.querySelector('select').required = false;
            }
        }
    </script>

</body>
</html>

<?php
// patient/update_reminder.php
session_start();
include '../includes/config.php';

header('Content-Type: application/json');

// Security: patient only
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    echo json_encode(['status' => 'error', 'msg' => 'Unauthorized']);
    exit();
}

$patient_id = $_SESSION['user_id'];
$data       = json_decode(file_get_contents('php://input'), true);
$med_id     = intval($data['med_id'] ?? 0);
$times      = $data['times'] ?? [];

// Basic validation
if(!$med_id || empty($times) || !is_array($times)) {
    echo json_encode(['status' => 'error', 'msg' => 'Invalid data']);
    exit();
}

// Validate each time is HH:MM format
foreach($times as $t) {
    if(!preg_match('/^\d{2}:\d{2}$/', trim($t))) {
        echo json_encode(['status' => 'error', 'msg' => 'Invalid time format: ' . $t]);
        exit();
    }
}

$reminder_str = mysqli_real_escape_string($conn, implode(',', array_map('trim', $times)));

// Security: only update if this medication belongs to this patient
$q = "UPDATE medications
      SET reminder_time = '$reminder_str'
      WHERE medication_id = $med_id AND patient_id = $patient_id";

if(mysqli_query($conn, $q)) {
    if(mysqli_affected_rows($conn) > 0) {
        echo json_encode(['status' => 'ok']);
    } else {
        echo json_encode(['status' => 'error', 'msg' => 'Medication not found or not yours']);
    }
} else {
    echo json_encode(['status' => 'error', 'msg' => mysqli_error($conn)]);
}
?>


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
    $facility_id = intval($_POST['facility_id']);
    
    // الحصول على آخر record_id
    $get_last = "SELECT MAX(record_id) as max_id FROM medical_records";
    $result = mysqli_query($conn, $get_last);
    $row = mysqli_fetch_assoc($result);
    $new_record_id = ($row['max_id'] ?? 0) + 1;
    
    // إنشاء السجل الطبي الرئيسي
    $query = "INSERT INTO medical_records (record_id, patient_id, facility_id, record_type) 
              VALUES ($new_record_id, $patient_id, $facility_id, '$record_type')";
    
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
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>🏥 Medi-Connect</h2>
                <p>Welcome, <?php echo htmlspecialchars($patient_name); ?></p>
            </div>
            
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><span class="icon">📊</span><span>Dashboard</span></a>
                <a href="medical-records.php" class="menu-item"><span class="icon">📋</span><span>Medical Records</span></a>
                <a href="upload-document.php" class="menu-item active"><span class="icon">📤</span><span>Upload Document</span></a>
                <a href="health-readings.php" class="menu-item"><span class="icon">❤️</span><span>Health Readings</span></a>
                <a href="medications.php" class="menu-item"><span class="icon">💊</span><span>Medications</span></a>
                <a href="appointments.php" class="menu-item"><span class="icon">📅</span><span>Medical Visits</span></a>
                <a href="share-records.php" class="menu-item"><span class="icon">🔗</span><span>Share Records</span></a>
                <a href="book-appointment.php" class="menu-item"><span class="icon">🗓️</span><span>Book Appointment</span></a>
                <a href="ai-assistant.php" class="menu-item"><span class="icon">🤖</span><span>AI Assistant</span></a>
                <a href="ai-imaging-analysis.php" class="menu-item"><span class="icon">📷</span><span>AI Imaging Analysis</span></a>
                <a href="lab-analysis.php" class="menu-item"><span class="icon">🧪</span><span>AI Lab Analysis</span></a>
                <a href="lab-rag.php" class="menu-item"><span class="icon">🔎</span><span>Lab RAG Assistant</span></a>
                <a href="profile.php" class="menu-item"><span class="icon">👤</span><span>Profile</span></a>
            </nav>
        </aside>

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
                        <label>🏥 Medical Facility</label>
                        <select name="facility_id" required>
                            <option value="">Choose Facility</option>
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

