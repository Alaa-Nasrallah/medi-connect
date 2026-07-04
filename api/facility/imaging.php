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

$imaging_type = trim((string) ($_POST['imaging_type'] ?? ''));
$report_text = trim((string) ($_POST['report_text'] ?? ''));
$imaging_date = trim((string) ($_POST['imaging_date'] ?? date('Y-m-d')));

if ($imaging_type === '') {
    api_error('Imaging type is required', 422);
}

$record_id = facility_next_id($conn, 'medical_records', 'record_id');
$stmt = mysqli_prepare($conn, "INSERT INTO medical_records (record_id, patient_id, facility_id, record_type) VALUES (?, ?, ?, 'Image')");
mysqli_stmt_bind_param($stmt, 'iii', $record_id, $patient_id, $facility_id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

$file_path = null;
$file = $_FILES['file'] ?? $_FILES['document_file'] ?? null;
if (is_array($file) && (int) ($file['size'] ?? 0) > 0) {
    $file_path = facility_store_file($file, 'medical_images', 'img');
    if (!$file_path) {
        api_error('Failed to upload imaging file', 422);
    }
}

$imaging_id = facility_next_id($conn, 'imaging_results', 'imaging_id');
$stored_path = $file_path ?? '';
$stmt = mysqli_prepare($conn, 'INSERT INTO imaging_results (imaging_id, record_id, imaging_type, report_text, image_path, imaging_date) VALUES (?, ?, ?, ?, ?, ?)');
mysqli_stmt_bind_param($stmt, 'iissss', $imaging_id, $record_id, $imaging_type, $report_text, $stored_path, $imaging_date);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

api_response([
    'success' => true,
    'message' => 'Imaging result uploaded',
    'data' => ['record_id' => $record_id, 'imaging_id' => $imaging_id],
]);
?>
