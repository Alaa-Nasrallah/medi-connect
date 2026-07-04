<?php
/**
 * TEST FILE - تجربة الـ ai-functions.php
 * اشغل هذا الملف في الـ browser أو terminal
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "================================================\n";
echo "  🧪 TESTING AI FUNCTIONS\n";
echo "================================================\n\n";

// ===== TEST 1: Check if ai-functions.php exists =====
echo "TEST 1: Checking if ai-functions.php exists...\n";
if (file_exists('includes/ai-functions.php')) {
    echo "✅ File found: includes/ai-functions.php\n\n";
} else {
    echo "❌ ERROR: File not found at includes/ai-functions.php\n";
    echo "   Make sure you placed ai-functions.php in the includes folder.\n\n";
    exit(1);
}

// ===== TEST 2: Try to include the file =====
echo "TEST 2: Including ai-functions.php...\n";
try {
    include 'includes/ai-functions.php';
    echo "✅ File included successfully\n\n";
} catch (Exception $e) {
    echo "❌ ERROR including file: " . $e->getMessage() . "\n\n";
    exit(1);
}

// ===== TEST 3: Check for critical functions =====
echo "TEST 3: Checking critical functions...\n";

$critical_functions = [
    'ollama_is_available',
    'ollama_http_request',
    'ollama_chat',
    'ollama_call_with_system',
    'generate_professional_lab_analysis',
    'explain_lab_result',
    'save_chat_message',
    'get_chat_history',
    'table_exists',
    'db_column_exists'
];

$missing = [];
foreach ($critical_functions as $func) {
    if (function_exists($func)) {
        echo "  ✅ $func\n";
    } else {
        echo "  ❌ $func - MISSING!\n";
        $missing[] = $func;
    }
}

if (!empty($missing)) {
    echo "\n❌ ERROR: Missing functions: " . implode(', ', $missing) . "\n";
    exit(1);
}

echo "\n✅ All critical functions found!\n\n";

// ===== TEST 4: Check for enhanced-prompts.php =====
echo "TEST 4: Checking enhanced-prompts.php...\n";
if (file_exists('includes/enhanced-prompts.php')) {
    echo "✅ File found: includes/enhanced-prompts.php\n";
    
    if (defined('HEALTH_ASSISTANT_SYSTEM_PROMPT')) {
        echo "✅ HEALTH_ASSISTANT_SYSTEM_PROMPT defined\n";
    } else {
        echo "⚠️  HEALTH_ASSISTANT_SYSTEM_PROMPT not defined\n";
    }
    
    if (defined('LAB_ANALYSIS_SYSTEM_PROMPT')) {
        echo "✅ LAB_ANALYSIS_SYSTEM_PROMPT defined\n";
    } else {
        echo "⚠️  LAB_ANALYSIS_SYSTEM_PROMPT not defined\n";
    }
} else {
    echo "⚠️  WARNING: enhanced-prompts.php not found\n";
    echo "   This is optional but recommended.\n";
}

echo "\n";

// ===== TEST 5: Test ollama_is_available =====
echo "TEST 5: Testing ollama_is_available()...\n";
$available = ollama_is_available();
if ($available) {
    echo "✅ Ollama is AVAILABLE!\n";
} else {
    echo "⚠️  Ollama is NOT available (this is OK for testing)\n";
    echo "   Make sure Ollama is running: ollama serve\n";
}

echo "\n";

// ===== TEST 6: Summary =====
echo "================================================\n";
echo "  ✅ ALL TESTS PASSED!\n";
echo "================================================\n\n";

echo "Summary:\n";
echo "- ai-functions.php: ✅ Loaded\n";
echo "- All critical functions: ✅ Present\n";
echo "- Ollama status: " . ($available ? "✅ Available" : "⚠️  Not available") . "\n";
echo "\nYou can now use the AI functions in your project!\n\n";

// ===== TEST 7: Show what's available =====
echo "Available Functions:\n";
echo "- ollama_chat() - Send message to Ollama\n";
echo "- ollama_call_with_system() - Send with system prompt\n";
echo "- generate_professional_lab_analysis() - Generate lab analysis\n";
echo "- explain_lab_result() - Explain a lab result\n";
echo "- explain_imaging_result() - Explain imaging\n";
echo "- save_chat_message() - Save chat to database\n";
echo "- get_chat_history() - Get chat history\n";
echo "- ollama_get_status() - Check Ollama status\n\n";

echo "Next Steps:\n";
echo "1. Make sure Ollama is running: ollama serve\n";
echo "2. Place enhanced-prompts.php in includes/\n";
echo "3. Update your RAG page with enhanced version\n";
echo "4. Test the Analyze button\n\n";

echo "✅ You're all set!\n";
?>