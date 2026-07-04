<?php
/**
 * LM Studio Debug Tool
 * Shows detailed API responses and model info
 */

require_once 'includes/lmstudio-config.php';
require_once 'includes/lmstudio-functions.php';

?>
<!DOCTYPE html>
<html>
<head>
    <title>LM Studio Debug</title>
    <style>
        body { font-family: monospace; margin: 20px; background: #f5f5f5; }
        .box { background: white; padding: 15px; margin: 15px 0; border-radius: 5px; border-left: 4px solid #667eea; }
        .error { border-left-color: #f44336; }
        .success { border-left-color: #4CAF50; }
        pre { background: #f0f0f0; padding: 10px; overflow-x: auto; }
        h2 { color: #333; }
    </style>
</head>
<body>
    <h1>🔧 LM Studio Debug Tool</h1>
    
    <div class="box success">
        <h2>1. Server Status</h2>
        <p>Host: <strong><?php echo LMSTUDIO_HOST; ?></strong></p>
        <p>Available: <?php echo is_lmstudio_available() ? '<span style="color:green">✓ YES</span>' : '<span style="color:red">✗ NO</span>'; ?></p>
    </div>
    
    <div class="box">
        <h2>2. Available Models</h2>
        <?php
        $models = get_lmstudio_models();
        if (!empty($models)) {
            echo '<pre>';
            foreach ($models as $model) {
                $isActive = ($model['id'] === LMSTUDIO_MODEL) ? ' ← CONFIGURED' : '';
                echo $model['id'] . $isActive . "\n";
            }
            echo '</pre>';
        } else {
            echo '<p style="color: red;">No models found!</p>';
        }
        ?>
    </div>
    
    <div class="box">
        <h2>3. Test Simple Chat (Text Only)</h2>
        <?php
        $testMessages = [
            ['role' => 'user', 'content' => 'Hello, what is 2+2?']
        ];
        $result = lmstudio_chat($testMessages);
        if (isset($result['error'])) {
            echo '<p style="color: red;"><strong>Error:</strong> ' . htmlspecialchars($result['error']) . '</p>';
        } else {
            echo '<p style="color: green;"><strong>Success!</strong></p>';
            echo '<p><strong>Response:</strong></p>';
            echo '<pre>' . htmlspecialchars($result['content']) . '</pre>';
        }
        ?>
    </div>
    
    <div class="box">
        <h2>4. Check Model Configuration</h2>
        <p>Configured Model: <strong><?php echo LMSTUDIO_MODEL; ?></strong></p>
        <p>Model Available: <?php echo is_lmstudio_model_available() ? '<span style="color:green">✓ YES</span>' : '<span style="color:red">✗ NO</span>'; ?></p>
        
        <?php if (!is_lmstudio_model_available()): ?>
        <div style="background: #fffacd; padding: 10px; border-radius: 5px; margin-top: 10px;">
            <strong>⚠️ Model Not Found!</strong>
            <p>The configured model "<?php echo LMSTUDIO_MODEL; ?>" is not loaded in LM Studio.</p>
            <p>Please check:</p>
            <ul>
                <li>Is LM Studio running?</li>
                <li>Is medgemma-1.5-4b downloaded?</li>
                <li>Is the model loaded/selected?</li>
                <li>Check LM Studio server output for errors</li>
            </ul>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="box">
        <h2>5. Configuration File</h2>
        <pre><?php
        echo "Host: " . LMSTUDIO_HOST . "\n";
        echo "Model: " . LMSTUDIO_MODEL . "\n";
        echo "Timeout: " . LMSTUDIO_TIMEOUT . "s\n";
        echo "Max Tokens: " . LMSTUDIO_MAX_TOKENS . "\n";
        ?></pre>
    </div>
    
    <div style="margin-top: 30px; padding: 15px; background: #f0f0f0; border-radius: 5px;">
        <p><strong>Tips:</strong></p>
        <ul>
            <li>Check PHP error logs: Look for "LM Studio" errors</li>
            <li>Ensure LM Studio server is running on port 1234</li>
            <li>Make sure medgemma model is fully loaded</li>
            <li>Try sending a simple text message first (test above)</li>
        </ul>
    </div>
    
    <p style="margin-top: 30px;">
        <a href="lm-studio-setup.php" style="color: #667eea; text-decoration: none;">← Back to Setup</a>
    </p>
</body>
</html>
