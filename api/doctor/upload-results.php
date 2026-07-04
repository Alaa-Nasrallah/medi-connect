<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$user = api_require_user(['doctor']);
$doctor_id = (int) $user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

function doctor_upload_has_write(mysqli $conn, int $doctor_id, int $patient_id): bool
{
    $stmt = mysqli_prepare(
        $conn,
        'SELECT permission_type FROM access_permissions WHERE viewer_user_id = ? AND patient_id = ? LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 'ii', $doctor_id, $patient_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return ($row['permission_type'] ?? '') === 'write';
}

function doctor_upload_store_file(array $file, string $subdir, string $prefix, int $patient_id): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int) ($file['size'] ?? 0) <= 0) {
        return null;
    }

    $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
    if (!in_array($extension, $allowed, true)) {
        api_error('Invalid file type. Allowed: jpg, jpeg, png, gif, pdf', 422);
    }

    $relative_dir = 'uploads/' . trim($subdir, '/') . '/';
    $target_dir = dirname(__DIR__, 2) . '/' . $relative_dir;
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $filename = $prefix . '_' . $patient_id . '_' . time() . '.' . $extension;
    $target = $target_dir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        api_error('Failed to store uploaded file', 500);
    }

    return $relative_dir . $filename;
}

if ($method === 'GET') {
    $patients = [];
    $stmt = mysqli_prepare(
        $conn,
        "SELECT u.user_id, u.f_name, u.l_name
         FROM users u
         INNER JOIN access_permissions ap ON u.user_id = ap.patient_id
         WHERE ap.viewer_user_id = ? AND ap.permission_type = 'write'
         ORDER BY u.f_name, u.l_name"
    );
    mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $patients[] = [
            'patient_id' => (int) $row['user_id'],
            'name' => trim(($row['f_name'] ?? '') . ' ' . ($row['l_name'] ?? '')),
        ];
    }
    mysqli_stmt_close($stmt);

    $facilities = [];
    $facility_result = mysqli_query($conn, 'SELECT facility_id, facility_name FROM facilities ORDER BY facility_name');
    while ($facility_result && $row = mysqli_fetch_assoc($facility_result)) {
        $facilities[] = [
            'facility_id' => (int) $row['facility_id'],
            'facility_name' => $row['facility_name'],
        ];
    }

    api_response([
        'success' => true,
        'data' => [
            'patients' => $patients,
            'facilities' => $facilities,
        ],
    ]);
}

if ($method === 'POST') {
    $patient_id = (int) ($_POST['patient_id'] ?? 0);
    $facility_id = (int) ($_POST['facility_id'] ?? 0);
    $record_type = trim((string) ($_POST['record_type'] ?? ''));

    if ($patient_id <= 0) {
        api_error('Please select a patient', 422);
    }
    if ($facility_id <= 0) {
        api_error('Please select a facility', 422);
    }
    if (!doctor_upload_has_write($conn, $doctor_id, $patient_id)) {
        api_error('You do not have write access to upload results for this patient', 403);
    }
    if (!in_array($record_type, ['LAB', 'Image'], true)) {
        api_error('Please select a valid record type', 422);
    }

    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO medical_records (patient_id, facility_id, record_type) VALUES (?, ?, ?)'
    );
    if (!$stmt) {
        api_error('Unable to create medical record', 500);
    }
    mysqli_stmt_bind_param($stmt, 'iis', $patient_id, $facility_id, $record_type);
    mysqli_stmt_execute($stmt);
    $record_id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    if ($record_type === 'LAB') {
        $test_name = trim((string) ($_POST['test_name'] ?? ''));
        $test_result = trim((string) ($_POST['test_result'] ?? ''));
        $normal_range = trim((string) ($_POST['normal_range'] ?? ''));
        $test_date = trim((string) ($_POST['test_date'] ?? date('Y-m-d')));

        if ($test_name === '') {
            $test_name = 'Laboratory Test';
        }
        if ($test_result === '') {
            $test_result = 'view image for result';
        }

        $lab_image_path = null;
        if (isset($_FILES['lab_image'])) {
            $lab_image_path = doctor_upload_store_file($_FILES['lab_image'], 'lab_results', 'lab', $patient_id);
        }

        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO lab_results (record_id, test_name, test_result, normal_range, text_date, image_path) VALUES (?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param(
            $stmt,
            'isssss',
            $record_id,
            $test_name,
            $test_result,
            $normal_range,
            $test_date,
            $lab_image_path
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        api_response([
            'success' => true,
            'message' => 'Lab result uploaded successfully!',
            'data' => ['record_id' => $record_id],
        ]);
    }

    $imaging_type = trim((string) ($_POST['imaging_type'] ?? ''));
    $report_text = trim((string) ($_POST['report_text'] ?? ''));
    $imaging_date = trim((string) ($_POST['imaging_date'] ?? date('Y-m-d')));

    if ($imaging_type === '') {
        $imaging_type = 'Medical Imaging';
    }
    if ($report_text === '') {
        $report_text = 'Uploaded by doctor';
    }

    $image_path = null;
    if (isset($_FILES['image_file'])) {
        $image_path = doctor_upload_store_file($_FILES['image_file'], 'imaging', 'img', $patient_id);
    }

    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO imaging_results (record_id, imaging_type, report_text, imaging_date, image_path) VALUES (?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmt, 'issss', $record_id, $imaging_type, $report_text, $imaging_date, $image_path);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response([
        'success' => true,
        'message' => 'Imaging result uploaded successfully!',
        'data' => ['record_id' => $record_id],
    ]);
}

api_error('Method not allowed', 405);
