<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../rag/engine.php';

$user = api_require_user(['patient']);
$patient_id = (int) $user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'ask';

rag_ensure_schema($conn);

if ($action === 'reindex') {
    $stats = rag_index_patient($conn, $patient_id);
    $count = (int) ($stats['indexed'] ?? 0);
    $imgCount = (int) ($stats['images_extracted'] ?? 0);
    $imgPending = (int) ($stats['images_pending'] ?? 0);

    if ($count > 0 || $imgCount > 0) {
        $message = "Indexed {$count} lab record(s).";
        if ($imgCount > 0) {
            $message .= " Read {$imgCount} lab image(s) via AI vision.";
        }
    } elseif ($imgPending > 0) {
        $message = 'Lab images found but could not be read. Open LM Studio, load MedGemma, then reindex.';
    } else {
        $message = "Indexed {$count} lab record(s).";
    }

    api_response([
        'success' => true,
        'data' => [
            'indexed' => $count,
            'images_extracted' => $imgCount,
            'images_pending' => $imgPending,
        ],
        'message' => $message,
    ]);
}

if ($action === 'list_conversations') {
    api_response([
        'success' => true,
        'data' => ['conversations' => rag_list_conversations($conn, $patient_id)],
    ]);
}

if ($action === 'history') {
    $conversation_id = (int) ($_GET['conversation_id'] ?? 0);
    if ($conversation_id <= 0 || rag_get_conversation($conn, $conversation_id, $patient_id) === null) {
        api_response(['success' => true, 'data' => ['messages' => []]]);
    }

    api_response([
        'success' => true,
        'data' => ['messages' => rag_get_messages($conn, $conversation_id, $patient_id)],
    ]);
}

if ($action === 'delete_conversation') {
    $input = api_json_input();
    $conversation_id = (int) ($input['conversation_id'] ?? 0);
    $ok = rag_delete_conversation($conn, $conversation_id, $patient_id);
    api_response([
        'success' => $ok,
        'message' => $ok ? 'Conversation deleted' : 'Could not delete conversation',
    ], $ok ? 200 : 422);
}

if ($method === 'POST' && $action === 'ask') {
    $input = api_json_input();
    $message = trim((string) ($input['message'] ?? ''));
    $conversation_id = (int) ($input['conversation_id'] ?? 0);
    if ($message === '') {
        api_error('Message is required', 422);
    }

    if ($conversation_id > 0 && rag_get_conversation($conn, $conversation_id, $patient_id) === null) {
        $conversation_id = 0;
    }

    $is_new = false;
    if ($conversation_id <= 0) {
        $conversation_id = rag_create_conversation($conn, $patient_id, rag_conversation_title_from_message($message));
        $is_new = true;
    }

    rag_index_patient($conn, $patient_id, false);
    rag_save_message($conn, $conversation_id, $patient_id, 'user', $message);
    $scopeId = ($result_id = (int) ($input['result_id'] ?? 0)) > 0 ? $result_id : null;
    if ($scopeId !== null && rag_fetch_lab_row_by_result_id($conn, $patient_id, $scopeId) === null) {
        api_error('Invalid lab record selected', 422);
    }
    $result = rag_answer($conn, $patient_id, $message, $scopeId);
    rag_save_message($conn, $conversation_id, $patient_id, 'assistant', $result['answer'], $result['sources']);
    rag_touch_conversation($conn, $conversation_id);

    api_response([
        'success' => true,
        'data' => [
            'answer' => $result['answer'],
            'sources' => $result['sources'],
            'top_score' => $result['top_score'],
            'conversation_id' => $conversation_id,
            'is_new' => $is_new,
        ],
    ]);
}

api_error('Unknown RAG action', 404);
?>
