<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
require_once __DIR__ . '/../../includes/ml-cardio-service.php';

$user = api_require_user(['patient']);
$patient_id = (int) $user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'context') {
    $ctx = MLCardioService::gatherPatientContext($conn, $patient_id);
    $gluc_mg = $ctx['readings']['glucose_mg'];
    $gluc_labels = ['', 'Normal', 'Above Normal', 'Well Above Normal'];
    $gluc_level = MLCardioService::mapGlucLevel($gluc_mg !== null ? (float) $gluc_mg : null);
    $gluc_auto_label = $gluc_mg !== null
        ? ((int) $gluc_mg . ' mg/dL — ' . ($gluc_labels[$gluc_level] ?? 'Normal'))
        : null;

    api_response([
        'success' => true,
        'data' => [
            'ready' => MLCardioService::isReady(),
            'meta' => MLCardioService::meta(),
            'user' => $ctx['user'],
            'readings' => $ctx['readings'],
            'missing' => $ctx['missing'],
            'glucose_label' => $gluc_auto_label,
        ],
    ]);
}

if ($method === 'POST' && $action === 'check') {
    $input = api_json_input();

    if (!empty($input['save_profile'])) {
        MLCardioService::savePatientVitals($conn, $patient_id, $input);
    }

    $out = MLCardioService::checkRisk($conn, $patient_id, $input);
    if (!$out['success']) {
        api_response($out, 422);
    }
    api_response($out);
}

if ($method === 'POST' && $action === 'save_vitals') {
    $input = api_json_input();
    MLCardioService::savePatientVitals($conn, $patient_id, $input);
    api_response(['success' => true, 'message' => 'Profile updated']);
}

api_error('Unknown cardio action', 404);
