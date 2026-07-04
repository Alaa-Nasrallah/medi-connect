<?php
/**
 * AI System Diagnostic Tool
 * ==========================
 * Run this in your browser to verify all AI components are working.
 * URL: http://localhost/medi-connect/verify-ai.php
 */

require_once 'includes/config.php';
require_once 'includes/ai-functions.php';

header('Content-Type: text/html; charset=utf-8');

$tests = [];
$allPassed = true;

function test($name, $passed, $details = '') {
    global $tests, $allPassed;
    $tests[] = ['name' => $name, 'passed' => $passed, 'details' => $details];
    if (!$passed) $allPassed = false;
}

// Test 1: Database Connection
test(
    'Database Connection',
    $conn && mysqli_ping($conn),
    $conn ? 'Connected to ' . DB_NAME . ' on ' . DB_HOST : 'Failed: ' . mysqli_connect_error()
);

// Test 2: Config Loaded
test(
    'AI Configuration Loaded',
    defined('AI_ENABLED') && defined('OLLAMA_HOST') && defined('OLLAMA_MODEL'),
    'AI_ENABLED=' . (AI_ENABLED ? 'true' : 'false') . ', OLLAMA_MODEL=' . OLLAMA_MODEL . ', OLLAMA_HOST=' . OLLAMA_HOST
);

// Test 3: AI Chat History Table Exists
$chatTableExists = table_exists($conn, 'ai_chat_history');
test(
    'AI Chat History Table',
    $chatTableExists,
    $chatTableExists ? 'Table "ai_chat_history" exists' : 'Table "ai_chat_history" is MISSING! Run database.sql to create it.'
);

// Test 4: Ollama Reachable
$ollamaUp = ollama_is_available();
test(
    'Ollama Server Reachable',
    $ollamaUp,
    $ollamaUp ? 'Ollama is running at ' . OLLAMA_HOST : 'Ollama is NOT reachable at ' . OLLAMA_HOST . '. Make sure Ollama is installed and running.'
);

// Test 5: Ollama Model Available
$modelAvailable = false;
$modelDetails = '';
if ($ollamaUp) {
    $models = ollama_get_models();
    $modelNames = array_column($models, 'name');
    $modelAvailable = in_array(OLLAMA_MODEL, $modelNames);
    $modelDetails = 'Looking for model: ' . OLLAMA_MODEL . '. Available models: ' . implode(', ', $modelNames);
    if (empty($modelNames)) {
        $modelDetails = 'No models found. Run: ollama pull ' . OLLAMA_MODEL;
    }
}
test(
    'Ollama Model Available',
    $modelAvailable,
    $modelDetails
);

// Test 6: API Returns Valid JSON
$apiValidJson = false;
$apiDetails = '';
if ($ollamaUp) {
    $payload = [
        'model' => OLLAMA_MODEL,
        'messages' => [['role' => 'user', 'content' => 'Say "OK"']],
        'stream' => false
    ];
    $ch = curl_init(OLLAMA_HOST . '/api/chat');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    
    if ($err) {
        $apiDetails = 'cURL error: ' . $err;
    } else {
        $data = json_decode($resp, true);
        $apiValidJson = (json_last_error() === JSON_ERROR_NONE);
        $apiDetails = $apiValidJson ? 'Valid JSON received' : 'Invalid JSON: ' . json_last_error_msg();
        if ($apiValidJson && isset($data['message']['content'])) {
            $apiDetails .= ' | Response preview: ' . substr($data['message']['content'], 0, 50);
        } elseif ($apiValidJson && isset($data['error'])) {
            $apiDetails .= ' | Ollama error: ' . $data['error'];
            $apiValidJson = false;
        }
    }
} else {
    $apiDetails = 'Skipped (Ollama not reachable)';
}
test(
    'Ollama API Returns Valid JSON',
    $apiValidJson,
    $apiDetails
);

// Test 7: Fallback Mode Status
test(
    'Fallback Mode',
    defined('AI_FALLBACK_MODE') && AI_FALLBACK_MODE,
    (AI_FALLBACK_MODE ? 'Enabled' : 'Disabled') . ' - If Ollama is offline, built-in responses will be used.'
);

// Test 8: LM Studio Reachable
require_once 'includes/lmstudio-functions.php';

$lmstudioUp = false;
$lmstudioDetails = '';
try {
    $lmstudioUp = is_lmstudio_available();
    $lmstudioDetails = $lmstudioUp ? ('LM Studio reachable at ' . LMSTUDIO_HOST) : ('LM Studio NOT reachable at ' . LMSTUDIO_HOST . ' (check host/port, firewall, and that the server is running)');
} catch (Throwable $e) {
    $lmstudioUp = false;
    $lmstudioDetails = 'Exception while checking LM Studio: ' . $e->getMessage();
}

test(
    'LM Studio Server Reachable',
    $lmstudioUp,
    $lmstudioDetails
);

// Test 9: LM Studio Model Available
$lmModelAvailable = false;
$lmModelDetails = '';
if ($lmstudioUp) {
    try {
        $lmModelAvailable = is_lmstudio_model_available();
        $lmModelDetails = $lmModelAvailable
            ? ('Model loaded: ' . LMSTUDIO_MODEL)
            : ('Configured model not found/loaded: ' . LMSTUDIO_MODEL);

        // Add available models preview (non-fatal)
        $models = get_lmstudio_models();
        if (is_array($models) && count($models) > 0) {
            $names = array_map(function($m){ return $m['id'] ?? ($m['name'] ?? ''); }, $models);
            $names = array_values(array_filter($names));
            if (!empty($names)) {
                $lmModelDetails .= ' | Available models: ' . implode(', ', array_slice($names, 0, 6));
                if (count($names) > 6) $lmModelDetails .= '...';
            }
        }
    } catch (Throwable $e) {
        $lmModelAvailable = false;
        $lmModelDetails = 'Exception while checking LM Studio model: ' . $e->getMessage();
    }
}

test(
    'LM Studio Model Loaded',
    $lmModelAvailable,
    $lmModelDetails
);

// Test 10: LM Studio Simple Text Chat
$lmTextOk = false;
$lmTextDetails = 'Skipped';
if ($lmstudioUp) {
    try {
        $messages = [
            ['role' => 'system', 'content' => 'Reply with exactly: OK'],
            ['role' => 'user', 'content' => 'ping']
        ];
        $r = lmstudio_chat($messages);
        if (isset($r['error'])) {
            $lmTextOk = false;
            $lmTextDetails = 'LM Studio chat error: ' . $r['error'];
        } else {
            $lmTextOk = true;
            $lmTextDetails = 'LM Studio chat OK. Response preview: ' . substr((string)$r['content'], 0, 50);
        }
    } catch (Throwable $e) {
        $lmTextOk = false;
        $lmTextDetails = 'Exception during LM Studio chat test: ' . $e->getMessage();
    }
}

test(
    'LM Studio Text Chat',
    $lmTextOk,
    $lmTextDetails
);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI System Diagnostics - Medi-Connect</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f7fa;
            padding: 40px 20px;
            max-width: 800px;
            margin: 0 auto;
        }
        h1 {
            color: #2C3E50;
            text-align: center;
            margin-bottom: 10px;
        }
        .subtitle {
            text-align: center;
            color: #7f8c8d;
            margin-bottom: 30px;
        }
        .status-banner {
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 30px;
        }
        .status-banner.pass {
            background: #d4edda;
            color: #155724;
        }
        .status-banner.fail {
            background: #f8d7da;
            color: #721c24;
        }
        .test-list {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .test-item {
            padding: 20px 25px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: flex-start;
            gap: 15px;
        }
        .test-item:last-child {
            border-bottom: none;
        }
        .test-icon {
            font-size: 1.5rem;
            flex-shrink: 0;
        }
        .test-content {
            flex: 1;
        }
        .test-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        .test-details {
            color: #7f8c8d;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        .fix-section {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            padding: 25px;
            margin-top: 20px;
        }
        .fix-section h2 {
            color: #2c3e50;
            margin-bottom: 15px;
        }
        .fix-section ol {
            line-height: 1.8;
            color: #555;
        }
        .fix-section code {
            background: #f0f0f0;
            padding: 2px 8px;
            border-radius: 4px;
            font-family: monospace;
        }
        .actions {
            margin-top: 30px;
            text-align: center;
        }
        .actions a {
            display: inline-block;
            padding: 12px 24px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin: 5px;
            transition: background 0.2s;
        }
        .actions a:hover {
            background: #5a67d8;
        }
    </style>
</head>
<body>
    <h1>🤖 AI System Diagnostics</h1>
    <p class="subtitle">Medi-Connect AI Assistant Health Check</p>
    
    <div class="status-banner <?php echo $allPassed ? 'pass' : 'fail'; ?>">
        <?php echo $allPassed ? '✅ All Systems Operational' : '❌ Some Issues Detected'; ?>
    </div>
    
    <div class="test-list">
        <?php foreach ($tests as $test): ?>
        <div class="test-item">
            <div class="test-icon"><?php echo $test['passed'] ? '✅' : '❌'; ?></div>
            <div class="test-content">
                <div class="test-name"><?php echo htmlspecialchars($test['name']); ?></div>
                <div class="test-details"><?php echo htmlspecialchars($test['details']); ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <?php if (!$chatTableExists): ?>
    <div class="fix-section">
        <h2>🔧 Fix: Create Chat History Table</h2>
        <p>The <code>ai_chat_history</code> table is missing. Run this SQL in phpMyAdmin or MySQL:</p>
        <pre style="background:#f8f9fa;padding:15px;border-radius:8px;overflow-x:auto;">
CREATE TABLE IF NOT EXISTS ai_chat_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    role ENUM('user', 'assistant') NOT NULL,
    message TEXT NOT NULL,
    chat_type ENUM('patient', 'doctor') DEFAULT 'patient',
    result_id INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);
CREATE INDEX idx_chat_user ON ai_chat_history(user_id);
CREATE INDEX idx_chat_type ON ai_chat_history(chat_type);
CREATE INDEX idx_chat_result ON ai_chat_history(result_id);
CREATE INDEX idx_chat_created ON ai_chat_history(created_at);
        </pre>
    </div>
    <?php endif; ?>
    
    <?php if (!$ollamaUp): ?>
    <div class="fix-section">
        <h2>🔧 Fix: Start Ollama</h2>
        <ol>
            <li>Download and install Ollama from <a href="https://ollama.com" target="_blank">ollama.com</a></li>
            <li>Open a terminal/command prompt</li>
            <li>Pull a model: <code>ollama pull <?php echo OLLAMA_MODEL; ?></code></li>
            <li>Start the server: <code>ollama serve</code></li>
            <li>Keep the terminal open and <a href="verify-ai.php">refresh this page</a></li>
        </ol>
    </div>
    <?php endif; ?>
    
    <?php if ($ollamaUp && !$modelAvailable): ?>
    <div class="fix-section">
        <h2>🔧 Fix: Pull Required Model</h2>
        <p>The configured model <code><?php echo OLLAMA_MODEL; ?></code> is not available. Run:</p>
        <pre style="background:#f8f9fa;padding:15px;border-radius:8px;">
ollama pull <?php echo OLLAMA_MODEL; ?>
        </pre>
        <p>Or edit <code>includes/ollama-config.php</code> to use an available model.</p>
    </div>
    <?php endif; ?>
    
    <div class="actions">
        <a href="verify-ai.php">🔄 Re-run Diagnostics</a>
        <a href="patient/ai-assistant.php">🚀 Open AI Assistant (Patient)</a>
        <a href="doctor/ai-assistant.php">🚀 Open AI Assistant (Doctor)</a>
    </div>
</body>
</html>

