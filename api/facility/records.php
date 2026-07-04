<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ctx = facility_require_context($conn);
$facility_id = $ctx['facility_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'list';

if ($method === 'GET') {
    $search = trim((string) ($_GET['search'] ?? ''));
    $type = trim((string) ($_GET['type'] ?? 'all'));

    $lab_records = [];
    if ($type === 'all' || $type === 'lab') {
        $sql = "SELECT lr.result_id, lr.record_id, lr.test_name, lr.test_result, lr.normal_range, lr.text_date, lr.image_path,
                       u.user_id AS patient_id, u.f_name, u.l_name
                FROM lab_results lr
                JOIN medical_records mr ON lr.record_id = mr.record_id
                JOIN users u ON mr.patient_id = u.user_id
                WHERE mr.facility_id = ?";
        $params = [$facility_id];
        $types = 'i';
        if ($search !== '') {
            $sql .= " AND (u.f_name LIKE ? OR u.l_name LIKE ? OR lr.test_name LIKE ? OR CONCAT(u.f_name, ' ', u.l_name) LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
            $types .= 'ssss';
        }
        $sql .= ' ORDER BY lr.text_date DESC, lr.result_id DESC';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($result && $row = mysqli_fetch_assoc($result)) {
            $lab_records[] = [
                'result_id' => (int) $row['result_id'],
                'record_id' => (int) $row['record_id'],
                'patient_id' => (int) $row['patient_id'],
                'patient_name' => trim($row['f_name'] . ' ' . $row['l_name']),
                'test_name' => $row['test_name'],
                'test_result' => $row['test_result'],
                'normal_range' => $row['normal_range'],
                'text_date' => $row['text_date'],
                'file_url' => facility_upload_url($row['image_path']),
            ];
        }
        mysqli_stmt_close($stmt);
    }

    $imaging_records = [];
    if ($type === 'all' || $type === 'imaging') {
        $sql = "SELECT ir.imaging_id, ir.record_id, ir.imaging_type, ir.report_text, ir.imaging_date, ir.image_path,
                       u.user_id AS patient_id, u.f_name, u.l_name
                FROM imaging_results ir
                JOIN medical_records mr ON ir.record_id = mr.record_id
                JOIN users u ON mr.patient_id = u.user_id
                WHERE mr.facility_id = ?";
        $params = [$facility_id];
        $types = 'i';
        if ($search !== '') {
            $sql .= " AND (u.f_name LIKE ? OR u.l_name LIKE ? OR ir.imaging_type LIKE ? OR CONCAT(u.f_name, ' ', u.l_name) LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
            $types .= 'ssss';
        }
        $sql .= ' ORDER BY ir.imaging_date DESC, ir.imaging_id DESC';
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($result && $row = mysqli_fetch_assoc($result)) {
            $imaging_records[] = [
                'imaging_id' => (int) $row['imaging_id'],
                'record_id' => (int) $row['record_id'],
                'patient_id' => (int) $row['patient_id'],
                'patient_name' => trim($row['f_name'] . ' ' . $row['l_name']),
                'imaging_type' => $row['imaging_type'],
                'report_text' => $row['report_text'],
                'imaging_date' => $row['imaging_date'],
                'file_url' => facility_upload_url($row['image_path']),
            ];
        }
        mysqli_stmt_close($stmt);
    }

    api_response([
        'success' => true,
        'data' => [
            'lab_records' => $lab_records,
            'imaging_records' => $imaging_records,
        ],
    ]);
}

if ($method === 'POST' && $action === 'update_lab') {
    $result_id = (int) ($_POST['result_id'] ?? 0);
    $stmt = mysqli_prepare($conn, 'SELECT lr.result_id, lr.image_path, mr.record_id FROM lab_results lr JOIN medical_records mr ON lr.record_id = mr.record_id WHERE lr.result_id = ? AND mr.facility_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $result_id, $facility_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row) {
        api_error('Record not found or access denied', 404);
    }

    $test_name = trim((string) ($_POST['test_name'] ?? ''));
    $test_result = trim((string) ($_POST['test_result'] ?? ''));
    $normal_range = trim((string) ($_POST['normal_range'] ?? ''));
    $text_date = trim((string) ($_POST['text_date'] ?? ''));
    $file_path = $row['image_path'];
    $file = $_FILES['file'] ?? null;
    if (is_array($file) && (int) ($file['size'] ?? 0) > 0) {
        $new_path = facility_store_file($file, 'lab_images', 'lab');
        if ($new_path) {
            facility_delete_file($file_path);
            $file_path = $new_path;
        }
    }

    $stmt = mysqli_prepare($conn, 'UPDATE lab_results SET test_name = ?, test_result = ?, normal_range = ?, text_date = ?, image_path = ? WHERE result_id = ?');
    mysqli_stmt_bind_param($stmt, 'sssssi', $test_name, $test_result, $normal_range, $text_date, $file_path, $result_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    api_response(['success' => true, 'message' => 'Lab result updated']);
}

if ($method === 'POST' && $action === 'update_imaging') {
    $imaging_id = (int) ($_POST['imaging_id'] ?? 0);
    $stmt = mysqli_prepare($conn, 'SELECT ir.imaging_id, ir.image_path FROM imaging_results ir JOIN medical_records mr ON ir.record_id = mr.record_id WHERE ir.imaging_id = ? AND mr.facility_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $imaging_id, $facility_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row) {
        api_error('Record not found or access denied', 404);
    }

    $imaging_type = trim((string) ($_POST['imaging_type'] ?? ''));
    $report_text = trim((string) ($_POST['report_text'] ?? ''));
    $imaging_date = trim((string) ($_POST['imaging_date'] ?? ''));
    $file_path = $row['image_path'];
    $file = $_FILES['file'] ?? null;
    if (is_array($file) && (int) ($file['size'] ?? 0) > 0) {
        $new_path = facility_store_file($file, 'medical_images', 'img');
        if ($new_path) {
            facility_delete_file($file_path);
            $file_path = $new_path;
        }
    }

    $stmt = mysqli_prepare($conn, 'UPDATE imaging_results SET imaging_type = ?, report_text = ?, imaging_date = ?, image_path = ? WHERE imaging_id = ?');
    mysqli_stmt_bind_param($stmt, 'ssssi', $imaging_type, $report_text, $imaging_date, $file_path, $imaging_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    api_response(['success' => true, 'message' => 'Imaging result updated']);
}

if ($method === 'POST' && $action === 'delete_lab') {
    $result_id = (int) ($_GET['id'] ?? $_POST['result_id'] ?? 0);
    $stmt = mysqli_prepare($conn, 'SELECT lr.result_id, lr.image_path, mr.record_id FROM lab_results lr JOIN medical_records mr ON lr.record_id = mr.record_id WHERE lr.result_id = ? AND mr.facility_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $result_id, $facility_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row) {
        api_error('Record not found or access denied', 404);
    }
    facility_delete_file($row['image_path']);
    $record_id = (int) $row['record_id'];
    $stmt = mysqli_prepare($conn, 'DELETE FROM lab_results WHERE result_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $result_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $stmt = mysqli_prepare($conn, 'DELETE FROM medical_records WHERE record_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $record_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    api_response(['success' => true, 'message' => 'Lab result deleted']);
}

if ($method === 'POST' && $action === 'delete_imaging') {
    $imaging_id = (int) ($_GET['id'] ?? $_POST['imaging_id'] ?? 0);
    $stmt = mysqli_prepare($conn, 'SELECT ir.imaging_id, ir.image_path, mr.record_id FROM imaging_results ir JOIN medical_records mr ON ir.record_id = mr.record_id WHERE ir.imaging_id = ? AND mr.facility_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $imaging_id, $facility_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row) {
        api_error('Record not found or access denied', 404);
    }
    facility_delete_file($row['image_path']);
    $record_id = (int) $row['record_id'];
    $stmt = mysqli_prepare($conn, 'DELETE FROM imaging_results WHERE imaging_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $imaging_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    $stmt = mysqli_prepare($conn, 'DELETE FROM medical_records WHERE record_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $record_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    api_response(['success' => true, 'message' => 'Imaging result deleted']);
}

api_error('Method not allowed', 405);
?>
