<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$user = api_require_user(['patient']);
$patient_id = (int) $user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'list';

function records_upload_url(?string $path): ?string
{
    if (!$path) {
        return null;
    }

    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function records_allowed_file(array $file): bool
{
    $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'pdf'], true)
        && isset($file['error'])
        && (int) $file['error'] === UPLOAD_ERR_OK;
}

function records_store_file(array $file, string $folder, string $prefix, int $patient_id): ?string
{
    if (!records_allowed_file($file)) {
        return null;
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $relative_dir = 'uploads/' . trim($folder, '/') . '/';
    $target_dir = dirname(__DIR__, 2) . '/' . $relative_dir;
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $filename = $prefix . '_' . $patient_id . '_' . time() . '_' . random_int(1000, 9999) . '.' . $extension;
    $target = $target_dir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return null;
    }

    return $relative_dir . $filename;
}

if ($method === 'GET') {
    $type = $_GET['type'] ?? '';
    $date = $_GET['date'] ?? '';

    $sql = "SELECT mr.record_id, mr.record_type, mr.facility_id, f.facility_name,
                   lr.result_id, lr.test_name, lr.test_result, lr.normal_range, lr.text_date, lr.image_path AS lab_image_path,
                   ir.imaging_id, ir.imaging_type, ir.report_text, ir.imaging_date, ir.image_path AS imaging_image_path
            FROM medical_records mr
            LEFT JOIN facilities f ON mr.facility_id = f.facility_id
            LEFT JOIN lab_results lr ON mr.record_id = lr.record_id
            LEFT JOIN imaging_results ir ON mr.record_id = ir.record_id
            WHERE mr.patient_id = ?";
    $params = [$patient_id];
    $types = 'i';

    if ($type !== '' && in_array($type, ['LAB', 'Image', 'Text'], true)) {
        $sql .= ' AND mr.record_type = ?';
        $params[] = $type;
        $types .= 's';
    } else {
        $sql .= " AND mr.record_type IN ('LAB', 'Image')";
    }

    if ($date !== '') {
        $sql .= " AND (lr.text_date = ? OR ir.imaging_date = ?)";
        $params[] = $date;
        $params[] = $date;
        $types .= 'ss';
    }

    $sql .= ' ORDER BY COALESCE(lr.text_date, ir.imaging_date) DESC, mr.record_id DESC';

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        api_error('Unable to load medical records', 500);
    }

    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $records = [];
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $file_path = $row['lab_image_path'] ?: $row['imaging_image_path'];
        $records[] = [
            'record_id' => (int) $row['record_id'],
            'record_type' => $row['record_type'],
            'facility_id' => $row['facility_id'] ? (int) $row['facility_id'] : null,
            'facility_name' => $row['facility_name'],
            'title' => $row['record_type'] === 'LAB' ? $row['test_name'] : ($row['imaging_type'] ?: 'Medical Record'),
            'result' => $row['record_type'] === 'LAB' ? $row['test_result'] : $row['report_text'],
            'normal_range' => $row['normal_range'],
            'date' => $row['text_date'] ?: $row['imaging_date'],
            'file_path' => $file_path,
            'file_url' => records_upload_url($file_path),
        ];
    }
    mysqli_stmt_close($stmt);

    api_response([
        'success' => true,
        'data' => ['records' => $records],
    ]);
}

if ($method === 'DELETE') {
    $input = api_json_input();
    $record_id = (int) ($_GET['id'] ?? $input['record_id'] ?? 0);
    if ($record_id <= 0) {
        api_error('Record id is required', 422);
    }

    $stmt = mysqli_prepare($conn, 'SELECT record_id FROM medical_records WHERE record_id = ? AND patient_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $record_id, $patient_id);
    mysqli_stmt_execute($stmt);
    $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$exists) {
        api_error('Record not found', 404);
    }

    $stmt = mysqli_prepare($conn, 'DELETE FROM lab_results WHERE record_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $record_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, 'DELETE FROM imaging_results WHERE record_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $record_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, 'DELETE FROM medical_records WHERE record_id = ? AND patient_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $record_id, $patient_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Record deleted']);
}

if ($method === 'POST' && in_array($action, ['upload_lab', 'upload_imaging'], true)) {
    $facility_id = (int) ($_POST['facility_id'] ?? 0);
    if ($facility_id <= 0) {
        api_error('Facility is required', 422);
    }

    $record_type = $action === 'upload_lab' ? 'LAB' : 'Image';
    $stmt = mysqli_prepare($conn, 'INSERT INTO medical_records (patient_id, facility_id, record_type) VALUES (?, ?, ?)');
    if (!$stmt) {
        api_error('Unable to create record', 500);
    }
    mysqli_stmt_bind_param($stmt, 'iis', $patient_id, $facility_id, $record_type);
    mysqli_stmt_execute($stmt);
    $record_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    if ($action === 'upload_lab') {
        $file_path = isset($_FILES['file']) ? records_store_file($_FILES['file'], 'lab_results', 'lab', $patient_id) : null;
        $test_name = trim((string) ($_POST['test_name'] ?? 'Lab Result'));
        $test_result = trim((string) ($_POST['test_result'] ?? 'Uploaded'));
        $normal_range = trim((string) ($_POST['normal_range'] ?? ''));
        $test_date = trim((string) ($_POST['test_date'] ?? date('Y-m-d')));

        $stmt = mysqli_prepare($conn, 'INSERT INTO lab_results (record_id, test_name, test_result, normal_range, text_date, image_path) VALUES (?, ?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'isssss', $record_id, $test_name, $test_result, $normal_range, $test_date, $file_path);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    } else {
        $file_path = isset($_FILES['file']) ? records_store_file($_FILES['file'], 'imaging', 'img', $patient_id) : null;
        $imaging_type = trim((string) ($_POST['imaging_type'] ?? 'Imaging Result'));
        $report_text = trim((string) ($_POST['report_text'] ?? 'Uploaded'));
        $imaging_date = trim((string) ($_POST['imaging_date'] ?? date('Y-m-d')));

        $stmt = mysqli_prepare($conn, 'INSERT INTO imaging_results (record_id, imaging_type, report_text, imaging_date, image_path) VALUES (?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($stmt, 'issss', $record_id, $imaging_type, $report_text, $imaging_date, $file_path);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    api_response([
        'success' => true,
        'message' => 'Record uploaded',
        'data' => [
            'record_id' => $record_id,
            'file_url' => records_upload_url($file_path ?? null),
        ],
    ]);
}

api_error('Method not allowed', 405);
?>
