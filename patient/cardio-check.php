<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'patient') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ml-cardio-service.php';

$patient_id = (int) $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? 'check';

try {
    if ($action === 'context') {
        $ctx = MLCardioService::gatherPatientContext($conn, $patient_id);
        echo json_encode([
            'success' => true,
            'data' => [
                'ready' => MLCardioService::isReady(),
                'meta' => MLCardioService::meta(),
                'user' => $ctx['user'],
                'readings' => $ctx['readings'],
                'missing' => $ctx['missing'],
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_vitals') {
        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }
        MLCardioService::savePatientVitals($conn, $patient_id, $input);
        echo json_encode(['success' => true, 'message' => 'Profile updated']);
        exit;
    }

    if ($action === 'check') {
        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        if (!empty($input['save_profile'])) {
            MLCardioService::savePatientVitals($conn, $patient_id, $input);
        }

        $out = MLCardioService::checkRisk($conn, $patient_id, $input);
        if (!$out['success']) {
            http_response_code(422);
        }
        echo json_encode($out, JSON_UNESCAPED_UNICODE);
        exit;
    }

    throw new InvalidArgumentException('Unknown action');
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
