<?php
session_start();
header('Content-Type: application/json');

include '../includes/config.php';
include '../includes/ai-functions.php';
include '../includes/enhanced-prompts.php';

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'error' => 'Not authenticated']));
}

$action = $_POST['action'] ?? '';
$conversation_id = intval($_POST['conversation_id'] ?? 0);
$user_id = (int) $_SESSION['user_id'];

if ($action !== 'analyze') {
    die(json_encode(['success' => false, 'error' => 'Unknown action']));
}

$message = trim($_POST['message'] ?? '');
$focus = trim($_POST['focus'] ?? '');
$question = trim($_POST['question'] ?? '');
$include_history = isset($_POST['include_history']) && $_POST['include_history'] === 'true';

if ($message === '') {
    die(json_encode(['success' => false, 'error' => 'No lab data provided']));
}

$lab_data = $message;
$history = '';

if ($include_history) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT test_name, test_result, normal_range, test_date
         FROM lab_results
         WHERE patient_id = ?
         ORDER BY test_date DESC, result_id DESC
         LIMIT 10"
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $parts = ["Historical Lab Results:\n"];
        while ($row = mysqli_fetch_assoc($res)) {
            $parts[] = sprintf(
                "Date: %s | %s: %s (ref: %s)",
                $row['test_date'] ?? 'n/a',
                $row['test_name'],
                $row['test_result'],
                $row['normal_range']
            );
        }
        mysqli_stmt_close($stmt);
        if (count($parts) > 1) {
            $history = implode("\n", $parts);
        }
    }
}

$result = generate_professional_lab_analysis($lab_data, $focus, $question, $history);

if (!$result['success']) {
    echo json_encode([
        'success' => false,
        'error' => $result['error'] ?? 'Analysis failed',
    ]);
    exit;
}

if ($conversation_id <= 0) {
    $conversation_id = create_ai_conversation($conn, $user_id, 'patient', 'Lab analysis');
}

$summary = "Analysis Request: Focus={$focus}, Question={$question}";
save_chat_message($conn, $user_id, 'user', $summary, 'patient', null, null, $conversation_id);
save_chat_message($conn, $user_id, 'assistant', $result['response'], 'patient', null, null, $conversation_id);
touch_ai_conversation($conn, $conversation_id);

echo json_encode([
    'success' => true,
    'answer' => $result['response'],
    'conversation_id' => $conversation_id,
    'type' => 'analysis',
]);
