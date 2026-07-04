<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$user = api_require_user(['doctor']);
$doctor_id = (int) $user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

function doctor_availability_id_column(mysqli $conn): string
{
    $result = mysqli_query($conn, "SHOW COLUMNS FROM doctor_availability LIKE 'availability_id'");
    if ($result && mysqli_num_rows($result) > 0) {
        return 'availability_id';
    }
    return 'id';
}

$availability_id_column = doctor_availability_id_column($conn);

if ($method === 'POST') {
    $input = api_json_input();
    $day = trim((string) ($input['day_of_week'] ?? ''));
    $start = trim((string) ($input['start_time'] ?? ''));
    $end = trim((string) ($input['end_time'] ?? ''));
    if ($day === '' || $start === '' || $end === '') {
        api_error('Day, start time, and end time are required', 422);
    }

    $stmt = mysqli_prepare($conn, 'INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time) VALUES (?, ?, ?, ?)');
    mysqli_stmt_bind_param($stmt, 'isss', $doctor_id, $day, $start, $end);
    mysqli_stmt_execute($stmt);
    $availability_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Availability added', 'data' => ['availability_id' => $availability_id]]);
}

if ($method === 'DELETE') {
    $id = (int) ($_GET['id'] ?? 0);
    $delete_sql = "DELETE FROM doctor_availability WHERE {$availability_id_column} = ? AND doctor_id = ?";
    $stmt = mysqli_prepare($conn, $delete_sql);
    mysqli_stmt_bind_param($stmt, 'ii', $id, $doctor_id);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    if ($affected <= 0) {
        api_error('Availability slot not found', 404);
    }
    api_response(['success' => true, 'message' => 'Availability deleted']);
}

api_error('Method not allowed', 405);
?>
