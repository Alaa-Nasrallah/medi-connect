<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$user = api_require_user(['patient']);
$patient_id = (int) $user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = mysqli_prepare($conn, 'SELECT reading_id, reading_type, value1, value2 FROM health_readings WHERE patient_id = ? ORDER BY reading_id DESC');
    mysqli_stmt_bind_param($stmt, 'i', $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $readings = [];
    $counts = ['blood_pressure' => 0, 'heart_rate' => 0, 'glucose' => 0];
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $type = (string) $row['reading_type'];
        if (isset($counts[$type])) {
            $counts[$type]++;
        }
        $readings[] = [
            'reading_id' => (int) $row['reading_id'],
            'reading_type' => $type,
            'value1' => $row['value1'] !== null ? (float) $row['value1'] : null,
            'value2' => $row['value2'] !== null ? (float) $row['value2'] : null,
        ];
    }
    mysqli_stmt_close($stmt);

    api_response([
        'success' => true,
        'data' => [
            'readings' => $readings,
            'counts' => $counts,
        ],
    ]);
}

if ($method === 'POST') {
    $input = api_json_input();
    $reading_type = (string) ($input['reading_type'] ?? '');
    $value1 = isset($input['value1']) ? (float) $input['value1'] : null;
    $value2 = isset($input['value2']) && $input['value2'] !== '' ? (float) $input['value2'] : null;

    if (!in_array($reading_type, ['blood_pressure', 'heart_rate', 'glucose'], true) || $value1 === null) {
        api_error('Reading type and value are required', 422);
    }

    if ($reading_type === 'blood_pressure' && $value2 === null) {
        api_error('Diastolic value is required for blood pressure', 422);
    }

    if ($reading_type !== 'blood_pressure') {
        $value2 = null;
    }

    if ($value2 === null) {
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO health_readings (patient_id, reading_type, value1, value2) VALUES (?, ?, ?, NULL)'
        );
        if (!$stmt) {
            api_error('Unable to prepare save request', 500);
        }
        mysqli_stmt_bind_param($stmt, 'isd', $patient_id, $reading_type, $value1);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO health_readings (patient_id, reading_type, value1, value2) VALUES (?, ?, ?, ?)'
        );
        if (!$stmt) {
            api_error('Unable to prepare save request', 500);
        }
        mysqli_stmt_bind_param($stmt, 'isdd', $patient_id, $reading_type, $value1, $value2);
    }

    if (!mysqli_stmt_execute($stmt)) {
        $dbError = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        api_error('Failed to save reading' . ($dbError !== '' ? ": $dbError" : ''), 500);
    }

    $reading_id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    if ($reading_id <= 0) {
        api_error('Reading was not saved. Please try again.', 500);
    }

    api_response([
        'success' => true,
        'message' => 'Reading added',
        'data' => ['reading_id' => $reading_id],
    ]);
}

api_error('Method not allowed', 405);
?>
