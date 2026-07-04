<?php
session_start();
header('Content-Type: application/json');

include '../includes/config.php';
include '../includes/ai-functions.php';
include '../includes/enhanced-prompts.php';

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'error' => 'Not authenticated']));
}

$message = trim($_POST['message'] ?? '');
$conversation_id = intval($_POST['conversation_id'] ?? 0);

if ($message === '') {
    die(json_encode(['success' => false, 'error' => 'No message provided']));
}

$user_id = (int) $_SESSION['user_id'];
$history = [];

if ($conversation_id > 0) {
    $history = get_chat_history($conn, $user_id, 'patient', null, null, $conversation_id);
    $history = array_map(static function ($row) {
        return [
            'role' => $row['role'],
            'content' => $row['message'],
        ];
    }, $history);
}

$result = ollama_call_with_system($message, $history, 'health');

if (!$result['success']) {
    echo json_encode([
        'success' => false,
        'error' => $result['error'] ?? 'Unknown error',
    ]);
    exit;
}

if ($conversation_id <= 0) {
    $title = ai_conversation_title_from_message($message);
    $conversation_id = create_ai_conversation($conn, $user_id, 'patient', $title);
    if ($conversation_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Could not create conversation']);
        exit;
    }
}

save_chat_message($conn, $user_id, 'user', $message, 'patient', null, null, $conversation_id);
save_chat_message($conn, $user_id, 'assistant', $result['response'], 'patient', null, null, $conversation_id);
touch_ai_conversation($conn, $conversation_id);

echo json_encode([
    'success' => true,
    'answer' => $result['response'],
    'conversation_id' => $conversation_id,
    'model' => $result['model'] ?? OLLAMA_MODEL,
]);
