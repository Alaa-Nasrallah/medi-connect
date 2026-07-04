<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

super_admin_require_context($conn);
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? 'list';

if ($method === 'GET') {
    $facilities = [];
    $stmt = mysqli_prepare(
        $conn,
        'SELECT f.*,
                (SELECT COUNT(*) FROM medical_records WHERE facility_id = f.facility_id) AS records_count,
                (SELECT COUNT(*) FROM facility_admins WHERE facility_id = f.facility_id) AS admins_count
         FROM facilities f
         ORDER BY f.facility_id DESC'
    );
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $facility_id = (int) $row['facility_id'];
        $admins = [];
        $admin_stmt = mysqli_prepare(
            $conn,
            'SELECT u.user_id, u.f_name, u.l_name, u.email
             FROM facility_admins fa
             JOIN users u ON fa.user_id = u.user_id
             WHERE fa.facility_id = ?'
        );
        mysqli_stmt_bind_param($admin_stmt, 'i', $facility_id);
        mysqli_stmt_execute($admin_stmt);
        $admin_result = mysqli_stmt_get_result($admin_stmt);
        while ($admin_result && $admin = mysqli_fetch_assoc($admin_result)) {
            $admins[] = [
                'user_id' => (int) $admin['user_id'],
                'name' => trim($admin['f_name'] . ' ' . $admin['l_name']),
                'email' => $admin['email'],
            ];
        }
        mysqli_stmt_close($admin_stmt);

        $facilities[] = [
            'facility_id' => $facility_id,
            'facility_name' => $row['facility_name'],
            'facility_type' => $row['facility_type'],
            'address' => $row['address'],
            'phone' => $row['phone'],
            'records_count' => (int) $row['records_count'],
            'admins_count' => (int) $row['admins_count'],
            'admins' => $admins,
        ];
    }
    mysqli_stmt_close($stmt);

    $available_admins = [];
    $admin_list = mysqli_query($conn, "SELECT user_id, f_name, l_name, email FROM users WHERE role = 'facility_admin' ORDER BY f_name");
    while ($admin_list && $admin = mysqli_fetch_assoc($admin_list)) {
        $available_admins[] = [
            'user_id' => (int) $admin['user_id'],
            'name' => trim($admin['f_name'] . ' ' . $admin['l_name']),
            'email' => $admin['email'],
        ];
    }

    api_response([
        'success' => true,
        'data' => [
            'facilities' => $facilities,
            'available_admins' => $available_admins,
            'facility_types' => super_admin_facility_types(),
        ],
    ]);
}

if ($method === 'POST' && $action === 'add') {
    $input = api_json_input();
    $facility_name = trim((string) ($input['facility_name'] ?? ''));
    $facility_type = trim((string) ($input['facility_type'] ?? ''));
    $address = trim((string) ($input['address'] ?? ''));
    $phone = trim((string) ($input['phone'] ?? ''));

    if ($facility_name === '' || $facility_type === '') {
        api_error('Facility name and type are required', 422);
    }
    if (!in_array($facility_type, super_admin_facility_types(), true)) {
        api_error('Invalid facility type', 422);
    }

    $stmt = mysqli_prepare($conn, 'INSERT INTO facilities (facility_name, facility_type, address, phone) VALUES (?, ?, ?, ?)');
    mysqli_stmt_bind_param($stmt, 'ssss', $facility_name, $facility_type, $address, $phone);
    mysqli_stmt_execute($stmt);
    $facility_id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    api_response([
        'success' => true,
        'message' => 'Facility added successfully',
        'data' => ['facility_id' => $facility_id],
    ]);
}

if ($method === 'POST' && $action === 'delete') {
    $input = api_json_input();
    $facility_id = (int) ($input['facility_id'] ?? 0);
    if ($facility_id <= 0) {
        api_error('Invalid facility id', 422);
    }

    $stmt = mysqli_prepare($conn, 'DELETE FROM facility_admins WHERE facility_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $facility_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, 'DELETE FROM facilities WHERE facility_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $facility_id);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($affected <= 0) {
        api_error('Facility not found', 404);
    }

    api_response(['success' => true, 'message' => 'Facility deleted successfully']);
}

if ($method === 'POST' && $action === 'add_admin') {
    $input = api_json_input();
    $facility_id = (int) ($input['facility_id'] ?? 0);
    $user_id = (int) ($input['user_id'] ?? 0);
    if ($facility_id <= 0 || $user_id <= 0) {
        api_error('Facility and user are required', 422);
    }

    $stmt = mysqli_prepare($conn, 'SELECT role FROM users WHERE user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$user || ($user['role'] ?? '') !== 'facility_admin') {
        api_error('Selected user is not a facility_admin', 422);
    }

    $stmt = mysqli_prepare($conn, 'SELECT 1 FROM facility_admins WHERE user_id = ? AND facility_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $user_id, $facility_id);
    mysqli_stmt_execute($stmt);
    $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($exists) {
        api_error('This admin is already added to this facility', 422);
    }

    $stmt = mysqli_prepare($conn, 'INSERT INTO facility_admins (user_id, facility_id) VALUES (?, ?)');
    mysqli_stmt_bind_param($stmt, 'ii', $user_id, $facility_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Admin added successfully']);
}

if ($method === 'POST' && $action === 'remove_admin') {
    $input = api_json_input();
    $facility_id = (int) ($input['facility_id'] ?? 0);
    $user_id = (int) ($input['user_id'] ?? 0);
    if ($facility_id <= 0 || $user_id <= 0) {
        api_error('Facility and user are required', 422);
    }

    $stmt = mysqli_prepare($conn, 'DELETE FROM facility_admins WHERE user_id = ? AND facility_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $user_id, $facility_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Admin removed successfully']);
}

api_error('Method not allowed', 405);
