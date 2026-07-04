<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$user = api_require_user(['patient']);
$patient_id = (int) $user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'list';

function permissions_next_id(mysqli $conn): int
{
    $result = mysqli_query($conn, 'SELECT COALESCE(MAX(permission_id), 0) + 1 AS next_id FROM access_permissions');
    $row = $result ? mysqli_fetch_assoc($result) : null;

    return max(1, (int) ($row['next_id'] ?? 1));
}

function permissions_repair_zero_ids(mysqli $conn, int $patient_id): void
{
    $stmt = mysqli_prepare(
        $conn,
        'SELECT permission_id, viewer_user_id, viewer_facility_id
         FROM access_permissions
         WHERE patient_id = ? AND permission_id = 0'
    );
    mysqli_stmt_bind_param($stmt, 'i', $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($result && $row = mysqli_fetch_assoc($result)) {
        $next_id = permissions_next_id($conn);
        $update = mysqli_prepare(
            $conn,
            'UPDATE access_permissions
             SET permission_id = ?
             WHERE patient_id = ? AND permission_id = 0
               AND viewer_user_id <=> ? AND viewer_facility_id <=> ?
             LIMIT 1'
        );
        $viewer_user_id = $row['viewer_user_id'] !== null ? (int) $row['viewer_user_id'] : null;
        $viewer_facility_id = $row['viewer_facility_id'] !== null ? (int) $row['viewer_facility_id'] : null;
        mysqli_stmt_bind_param($update, 'iiii', $next_id, $patient_id, $viewer_user_id, $viewer_facility_id);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
    }

    mysqli_stmt_close($stmt);
}

if ($method === 'GET' && $action === 'recipients') {
    $doctors_result = mysqli_query($conn, "SELECT user_id, f_name, l_name, email FROM users WHERE role = 'doctor' ORDER BY f_name, l_name");
    $doctors = [];
    while ($doctors_result && $row = mysqli_fetch_assoc($doctors_result)) {
        $doctors[] = [
            'id' => (int) $row['user_id'],
            'name' => trim($row['f_name'] . ' ' . $row['l_name']),
            'email' => $row['email'],
        ];
    }

    $facilities_result = mysqli_query($conn, 'SELECT facility_id, facility_name, facility_type FROM facilities ORDER BY facility_name');
    $facilities = [];
    while ($facilities_result && $row = mysqli_fetch_assoc($facilities_result)) {
        $facilities[] = [
            'id' => (int) $row['facility_id'],
            'name' => $row['facility_name'],
            'type' => $row['facility_type'],
        ];
    }

    api_response([
        'success' => true,
        'data' => [
            'doctors' => $doctors,
            'facilities' => $facilities,
        ],
    ]);
}

if ($method === 'GET') {
    permissions_repair_zero_ids($conn, $patient_id);

    $stmt = mysqli_prepare(
        $conn,
        "SELECT ap.permission_id, ap.viewer_user_id, ap.viewer_facility_id, ap.permission_type,
                COALESCE(CONCAT(u.f_name, ' ', u.l_name), f.facility_name) AS viewer_name,
                COALESCE(u.role, f.facility_type, 'facility') AS viewer_type
         FROM access_permissions ap
         LEFT JOIN users u ON ap.viewer_user_id = u.user_id
         LEFT JOIN facilities f ON ap.viewer_facility_id = f.facility_id
         WHERE ap.patient_id = ?
         ORDER BY ap.permission_id DESC"
    );
    mysqli_stmt_bind_param($stmt, 'i', $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $permissions = [];
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $permissions[] = [
            'permission_id' => (int) $row['permission_id'],
            'viewer_user_id' => $row['viewer_user_id'] ? (int) $row['viewer_user_id'] : null,
            'viewer_facility_id' => $row['viewer_facility_id'] ? (int) $row['viewer_facility_id'] : null,
            'viewer_name' => $row['viewer_name'],
            'viewer_type' => $row['viewer_type'],
            'permission_type' => $row['permission_type'],
        ];
    }
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'data' => ['permissions' => $permissions]]);
}

if ($method === 'POST') {
    $input = api_json_input();
    $viewer_type = (string) ($input['viewer_type'] ?? '');
    $viewer_id = (int) ($input['viewer_id'] ?? 0);
    $permission_type = (string) ($input['permission_type'] ?? 'read');

    if (!in_array($viewer_type, ['doctor', 'facility'], true) || $viewer_id <= 0 || !in_array($permission_type, ['read', 'write'], true)) {
        api_error('Viewer and permission type are required', 422);
    }

    $viewer_user_id = $viewer_type === 'doctor' ? $viewer_id : null;
    $viewer_facility_id = $viewer_type === 'facility' ? $viewer_id : null;

    $stmt = mysqli_prepare(
        $conn,
        'SELECT permission_id FROM access_permissions
         WHERE patient_id = ? AND ((viewer_user_id <=> ?) AND (viewer_facility_id <=> ?)) LIMIT 1'
    );
    mysqli_stmt_bind_param($stmt, 'iii', $patient_id, $viewer_user_id, $viewer_facility_id);
    mysqli_stmt_execute($stmt);
    $duplicate = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($duplicate) {
        api_error('This permission already exists', 409);
    }

    $permission_id = permissions_next_id($conn);
    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO access_permissions (permission_id, patient_id, viewer_user_id, viewer_facility_id, permission_type)
         VALUES (?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmt, 'iiiis', $permission_id, $patient_id, $viewer_user_id, $viewer_facility_id, $permission_type);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response([
        'success' => true,
        'message' => 'Permission added',
        'data' => ['permission_id' => $permission_id],
    ]);
}

if ($method === 'DELETE') {
    $input = api_json_input();
    $permission_id = (int) ($_GET['id'] ?? $input['permission_id'] ?? 0);
    $viewer_user_id = isset($input['viewer_user_id']) ? (int) $input['viewer_user_id'] : null;
    $viewer_facility_id = isset($input['viewer_facility_id']) ? (int) $input['viewer_facility_id'] : null;

    if ($permission_id > 0) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM access_permissions WHERE permission_id = ? AND patient_id = ?');
        mysqli_stmt_bind_param($stmt, 'ii', $permission_id, $patient_id);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'DELETE FROM access_permissions
             WHERE patient_id = ? AND viewer_user_id <=> ? AND viewer_facility_id <=> ?'
        );
        mysqli_stmt_bind_param($stmt, 'iii', $patient_id, $viewer_user_id, $viewer_facility_id);
    }

    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($affected <= 0) {
        api_error('Permission not found', 404);
    }

    api_response(['success' => true, 'message' => 'Permission revoked']);
}

api_error('Method not allowed', 405);
?>
