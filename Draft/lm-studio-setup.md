<?php
/**
 * LM Studio Setup & Configuration Guide
 * 
 * This page provides setup instructions and status for LM Studio integration
 * with medgemma model for medical imaging analysis.
 */

require_once 'includes/lmstudio-config.php';
require_once 'includes/lmstudio-functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LM Studio Setup - Medi-Connect</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            max-width: 900px;
            width: 100%;
            padding: 40px;
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 2em;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 1.1em;
        }
        
        .status-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin: 30px 0;
        }
        
        .status-card {
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #ccc;
        }
        
        .status-card.success {
            background: #f0f9ff;
            border-left-color: #4CAF50;
        }
        
        .status-card.warning {
            background: #fff3cd;
            border-left-color: #ffc107;
        }
        
        .status-card.error {
            background: #ffebee;
            border-left-color: #f44336;
        }
        
        .status-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .status-value {
            color: #666;
            font-size: 0.95em;
        }
        
        .section {
            margin: 30px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .section h2 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.3em;
        }
        
        .steps {
            list-style: none;
        }
        
        .steps li {
            padding: 12px 0;
            padding-left: 30px;
            position: relative;
            color: #555;
            line-height: 1.6;
        }
        
        .steps li:before {
            content: '✓';
            position: absolute;
            left: 0;
            color: #4CAF50;
            font-weight: bold;
            font-size: 1.2em;
        }
        
        .code-block {
            background: #f5f5f5;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 15px;
            overflow-x: auto;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
            margin: 15px 0;
        }
        
        .model-list {
            background: white;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 15px;
            margin: 15px 0;
        }
        
        .model-item {
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        
        .model-item:last-child {
            border-bottom: none;
        }
        
        .model-name {
            font-weight: 600;
            color: #333;
        }
        
        .model-status {
            display: inline-block;
            font-size: 0.85em;
            padding: 2px 8px;
            border-radius: 4px;
            margin-left: 10px;
        }
        
        .model-status.active {
            background: #4CAF50;
            color: white;
        }
        
        .test-button {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1em;
            margin-top: 20px;
            text-decoration: none;
            transition: transform 0.2s;
        }
        
        .test-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        .test-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        .highlight {
            background: #fffacd;
            padding: 2px 6px;
            border-radius: 3px;
        }
        
        @media (max-width: 768px) {
            .status-grid {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 25px;
            }
            
            h1 {
                font-size: 1.5em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 LM Studio Integration Setup</h1>
        <p class="subtitle">Medical AI Imaging Analysis with Local Models</p>
        
        <?php
        $lmstudio_available = is_lmstudio_available();
        $models = get_lmstudio_models();
        $medgemma_available = is_lmstudio_model_available('medgemma-1.5-4b');
        ?>
        
        <!-- Status Cards -->
        <div class="status-grid">
            <div class="status-card <?php echo $lmstudio_available ? 'success' : 'error'; ?>">
                <div class="status-label">LM Studio Server</div>
                <div class="status-value">
                    <?php if ($lmstudio_available): ?>
                        ✓ Running at <?php echo LMSTUDIO_HOST; ?>
                    <?php else: ?>
                        ✗ Not accessible at <?php echo LMSTUDIO_HOST; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="status-card <?php echo $medgemma_available ? 'success' : ($lmstudio_available ? 'warning' : 'error'); ?>">
                <div class="status-label">Medgemma Model</div>
                <div class="status-value">
                    <?php if ($medgemma_available): ?>
                        ✓ Available (<?php echo LMSTUDIO_MODEL; ?>)
                    <?php elseif ($lmstudio_available): ?>
                        ⚠️ Not found - download it in LM Studio
                    <?php else: ?>
                        ✗ Cannot check (server not running)
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Current Configuration -->
        <div class="section">
            <h2>📋 Current Configuration</h2>
            <div style="background: white; padding: 15px; border-radius: 6px;">
                <p><strong>Host:</strong> <span class="highlight"><?php echo LMSTUDIO_HOST; ?></span></p>
                <p><strong>Model:</strong> <span class="highlight"><?php echo LMSTUDIO_MODEL; ?></span></p>
                <p><strong>Timeout:</strong> <span class="highlight"><?php echo LMSTUDIO_TIMEOUT; ?>s</span></p>
                <p><strong>Max Tokens:</strong> <span class="highlight"><?php echo LMSTUDIO_MAX_TOKENS; ?></span></p>
            </div>
        </div>
        
        <!-- Available Models -->
        <?php if ($lmstudio_available && !empty($models)): ?>
        <div class="section">
            <h2>🤖 Available Models</h2>
            <div class="model-list">
                <?php foreach ($models as $model): ?>
                <div class="model-item">
                    <span class="model-name"><?php echo htmlspecialchars($model['id']); ?></span>
                    <?php if ($model['id'] === LMSTUDIO_MODEL): ?>
                    <span class="model-status active">✓ ACTIVE</span>
                    <?php elseif (strpos($model['id'], 'medgemma') !== false): ?>
                    <span class="model-status" style="background: #2196F3; color: white;">Alternative available</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Setup Instructions -->
        <div class="section">
            <h2>⚙️ Setup Instructions</h2>
            <ol class="steps">
                <li>
                    <strong>Download LM Studio</strong><br>
                    Visit <a href="https://lmstudio.ai" target="_blank" style="color: #667eea;">lmstudio.ai</a> and download for your OS
                </li>
                <li>
                    <strong>Download Medgemma Model</strong><br>
                    Open LM Studio → Search "medgemma-1.5-4b" → Click Download<br>
                    <small>~2.8GB model, optimized for medical imaging analysis</small>
                </li>
                <li>
                    <strong>Start LM Studio Server</strong><br>
                    In LM Studio: Click "Start Server" or "Load Model" → Select medgemma-1.5-4b
                </li>
                <li>
                    <strong>Verify Configuration</strong><br>
                    Ensure the server runs on port 1234, or update:
                    <div class="code-block">// includes/lmstudio-config.php
define('LMSTUDIO_HOST', 'http://127.0.0.1:1234');</div>
                </li>
                <li>
                    <strong>Test Integration</strong><br>
                    Use the test page to verify everything works
                </li>
            </ol>
        </div>
        
        <!-- Usage -->
        <div class="section">
            <h2>📖 How to Use</h2>
            <p>
                Once LM Studio is running with medgemma loaded, you can:
            </p>
            <ul class="steps">
                <li>Upload medical images (X-rays, MRIs, CT scans) in patient records</li>
                <li>Click "Analyze with LM Studio AI (Local)" to analyze images</li>
                <li>Get detailed radiological insights without sending data to the cloud</li>
                <li>All processing happens locally on your machine</li>
            </ul>
        </div>
        
        <!-- Test & Debug -->
        <div class="section">
            <h2>🧪 Testing</h2>
            <p style="margin-bottom: 15px;">
                Run comprehensive tests to verify LM Studio integration:
            </p>
            <a href="test-lmstudio.php" class="test-button" <?php echo !$lmstudio_available ? 'onclick="return confirm(\'LM Studio is not running. Start it first, then retry.\')"' : ''; ?>>
                Run Test Suite
            </a>
            <p style="color: #666; margin-top: 15px; font-size: 0.9em;">
                The test page checks connectivity, available models, chat functionality, and image analysis.
            </p>
        </div>
        
        <!-- Status Summary -->
        <div style="margin-top: 40px; padding: 20px; background: <?php echo $lmstudio_available && $medgemma_available ? '#e8f5e9' : '#fff3cd'; ?>; border-radius: 8px; border-left: 4px solid <?php echo $lmstudio_available && $medgemma_available ? '#4CAF50' : '#ffc107'; ?>;">
            <?php if ($lmstudio_available && $medgemma_available): ?>
                <strong>✓ System Ready!</strong>
                <p style="margin-top: 10px; color: #333;">LM Studio is running and medgemma is available. You can start using AI imaging analysis right now.</p>
            <?php elseif ($lmstudio_available): ?>
                <strong>⚠️ Almost Ready!</strong>
                <p style="margin-top: 10px; color: #333;">LM Studio is running, but medgemma model needs to be downloaded. Open LM Studio and download "medgemma-1.5-4b".</p>
            <?php else: ?>
                <strong>⚠️ Setup Required</strong>
                <p style="margin-top: 10px; color: #333;">LM Studio is not running. Download it from <a href="https://lmstudio.ai" target="_blank" style="color: #667eea;">lmstudio.ai</a>, download the medgemma model, and start the server.</p>
            <?php endif; ?>
        </div>
        
        <p style="text-align: center; margin-top: 30px; color: #999;">
            <a href="index.php" style="color: #667eea; text-decoration: none;">← Back to Home</a>
        </p>
    </div>
</body>
</html>
