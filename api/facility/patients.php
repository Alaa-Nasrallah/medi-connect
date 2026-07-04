<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ctx = facility_require_context($conn);
$facility_id = $ctx['facility_id'];

$search = trim((string) ($_GET['search'] ?? ''));
$filter_type = trim((string) ($_GET['filter_type'] ?? 'all'));

$sql = "SELECT DISTINCT u.user_id, u.f_name, u.l_name, u.email,
        (SELECT COUNT(*) FROM medical_records WHERE patient_id = u.user_id AND facility_id = ?) AS records_count,
        (SELECT COUNT(*) FROM doctor_visits WHERE patient_id = u.user_id AND facility_id = ?) AS visits_count,
        (SELECT MAX(visit_date) FROM doctor_visits WHERE patient_id = u.user_id AND facility_id = ?) AS last_visit,
        (SELECT COUNT(*) FROM lab_results lr JOIN medical_records mr ON lr.record_id = mr.record_id WHERE mr.patient_id = u.user_id AND mr.facility_id = ?) AS lab_count,
        (SELECT COUNT(*) FROM imaging_results ir JOIN medical_records mr ON ir.record_id = mr.record_id WHERE mr.patient_id = u.user_id AND mr.facility_id = ?) AS img_count
        FROM users u
        WHERE u.role = 'patient'
          AND (
            EXISTS (SELECT 1 FROM facility_users fu WHERE fu.user_id = u.user_id AND fu.facility_id = ?)
            OR EXISTS (SELECT 1 FROM access_permissions ap WHERE ap.patient_id = u.user_id AND ap.viewer_facility_id = ?)
          )";

$params = array_fill(0, 7, $facility_id);
$types = 'iiiiiii';

if ($search !== '') {
    $sql .= " AND (u.f_name LIKE ? OR u.l_name LIKE ? OR u.email LIKE ? OR CONCAT(u.f_name, ' ', u.l_name) LIKE ?)";
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
    $types .= 'ssss';
}

$having = '';
if ($filter_type === 'has_records') {
    $having = ' HAVING records_count > 0';
} elseif ($filter_type === 'has_visits') {
    $having = ' HAVING visits_count > 0';
} elseif ($filter_type === 'no_records') {
    $having = ' HAVING records_count = 0';
}

$sql .= $having . ' ORDER BY u.f_name, u.l_name';

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$patients = [];
while ($result && $row = mysqli_fetch_assoc($result)) {
    $patients[] = [
        'patient_id' => (int) $row['user_id'],
        'name' => trim($row['f_name'] . ' ' . $row['l_name']),
        'email' => $row['email'],
        'records_count' => (int) $row['records_count'],
        'visits_count' => (int) $row['visits_count'],
        'lab_count' => (int) $row['lab_count'],
        'img_count' => (int) $row['img_count'],
        'last_visit' => $row['last_visit'],
    ];
}
mysqli_stmt_close($stmt);

api_response(['success' => true, 'data' => ['patients' => $patients]]);
?>
