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
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/ai-chat.css">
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
        <?php $patient_active_page = 'ai-assistant'; include __DIR__ . '/includes/sidebar.php'; ?>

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

<script src="../assets/js/ai-chat.js?v=3"></script>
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
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/ai-chat.css">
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
        <?php $patient_active_page = 'ai-imaging-analysis'; include __DIR__ . '/includes/sidebar.php'; ?>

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
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/ai-chat.css">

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
    <?php $patient_active_page = 'lab-analysis'; include __DIR__ . '/includes/sidebar.php'; ?>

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
    <link rel="stylesheet" href="../assets/css/style.css">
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
        <?php $patient_active_page = 'lab-rag'; include __DIR__ . '/includes/sidebar.php'; ?>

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
