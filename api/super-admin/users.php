<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

super_admin_require_context($conn);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $search = trim((string) ($_GET['search'] ?? ''));
    $role = trim((string) ($_GET['role'] ?? ''));

    $sql = "SELECT u.user_id, u.f_name, u.l_name, u.email, u.role,
                   f.facility_id, f.facility_name, f.facility_type
            FROM users u
            LEFT JOIN facility_admins fa ON u.user_id = fa.user_id
            LEFT JOIN facilities f ON fa.facility_id = f.facility_id
            WHERE 1=1";
    $params = [];
    $types = '';

    if ($search !== '') {
        $sql .= " AND (u.f_name LIKE ? OR u.l_name LIKE ? OR u.email LIKE ? OR CONCAT(u.f_name, ' ', u.l_name) LIKE ?)";
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like);
        $types .= 'ssss';
    }
    if ($role !== '') {
        $sql .= ' AND u.role = ?';
        $params[] = $role;
        $types .= 's';
    }

    $sql .= ' ORDER BY u.user_id DESC';

    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $users = [];
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $users[] = [
            'user_id' => (int) $row['user_id'],
            'f_name' => $row['f_name'],
            'l_name' => $row['l_name'],
            'name' => trim($row['f_name'] . ' ' . $row['l_name']),
            'email' => $row['email'],
            'role' => $row['role'],
            'facility_id' => $row['facility_id'] ? (int) $row['facility_id'] : null,
            'facility_name' => $row['facility_name'],
            'facility_type' => $row['facility_type'],
        ];
    }
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'data' => ['users' => $users]]);
}

if ($method === 'POST') {
    $input = api_json_input();
    $f_name = trim((string) ($input['f_name'] ?? ''));
    $l_name = trim((string) ($input['l_name'] ?? ''));
    $email = trim((string) ($input['email'] ?? ''));
    $password = (string) ($input['password'] ?? '');
    $role = trim((string) ($input['role'] ?? ''));

    if ($f_name === '' || $l_name === '' || $email === '' || $password === '') {
        api_error('Please fill in all required fields', 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        api_error('Invalid email format', 422);
    }
    if (strlen($password) < 6) {
        api_error('Password must be at least 6 characters', 422);
    }
    if (!in_array($role, super_admin_allowed_roles(), true)) {
        api_error('Invalid role', 422);
    }

    $stmt = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE email = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($existing) {
        api_error('Email is already registered', 422);
    }

    $user_id = super_admin_next_id($conn, 'users', 'user_id');
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, 'INSERT INTO users (user_id, f_name, l_name, email, user_password, role) VALUES (?, ?, ?, ?, ?, ?)');
    mysqli_stmt_bind_param($stmt, 'isssss', $user_id, $f_name, $l_name, $email, $hash, $role);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response([
        'success' => true,
        'message' => 'User added successfully',
        'data' => ['user_id' => $user_id],
    ]);
}

if ($method === 'DELETE') {
    $user_id = (int) ($_GET['id'] ?? 0);
    if ($user_id <= 0) {
        api_error('Invalid user id', 422);
    }

    $stmt = mysqli_prepare($conn, 'SELECT role FROM users WHERE user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        api_error('User not found', 404);
    }
    if (($row['role'] ?? '') === 'super_admin') {
        api_error('Cannot delete Super Admin', 422);
    }

    mysqli_query($conn, 'DELETE FROM facility_admins WHERE user_id = ' . $user_id);
    $stmt = mysqli_prepare($conn, 'DELETE FROM users WHERE user_id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'User deleted']);
}

api_error('Method not allowed', 405);
