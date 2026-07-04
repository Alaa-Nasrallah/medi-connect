<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ctx = facility_require_context($conn);
$facility_id = $ctx['facility_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_error('Method not allowed', 405);
}

$patient_id = (int) ($_POST['patient_id'] ?? 0);
if (!facility_can_access_patient($conn, $facility_id, $patient_id)) {
    api_error('Please select a valid patient', 422);
}

$file = $_FILES['file'] ?? $_FILES['document_file'] ?? null;
if (!is_array($file) || (int) ($file['size'] ?? 0) <= 0) {
    api_error('Please upload a lab result file', 422);
}

$test_name = trim((string) ($_POST['test_name'] ?? ''));
$test_result = trim((string) ($_POST['test_result'] ?? ''));
$normal_range = trim((string) ($_POST['normal_range'] ?? ''));
$test_date = trim((string) ($_POST['test_date'] ?? date('Y-m-d')));

if ($test_name === '') {
    $test_name = 'Laboratory Test';
}
if ($test_result === '') {
    $test_result = 'View image for result';
}

$record_id = facility_next_id($conn, 'medical_records', 'record_id');
$stmt = mysqli_prepare($conn, "INSERT INTO medical_records (record_id, patient_id, facility_id, record_type) VALUES (?, ?, ?, 'LAB')");
mysqli_stmt_bind_param($stmt, 'iii', $record_id, $patient_id, $facility_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

$file_path = facility_store_file($file, 'lab_images', 'lab');
if (!$file_path) {
    api_error('Failed to upload lab file', 422);
}

$result_id = facility_next_id($conn, 'lab_results', 'result_id');
$stmt = mysqli_prepare($conn, 'INSERT INTO lab_results (result_id, record_id, test_name, test_result, normal_range, text_date, image_path) VALUES (?, ?, ?, ?, ?, ?, ?)');
mysqli_stmt_bind_param($stmt, 'iisssss', $result_id, $record_id, $test_name, $test_result, $normal_range, $test_date, $file_path);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

api_response([
    'success' => true,
    'message' => 'Lab result uploaded',
    'data' => ['record_id' => $record_id, 'result_id' => $result_id],
]);
?>
