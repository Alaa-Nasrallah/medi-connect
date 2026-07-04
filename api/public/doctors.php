<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

api_require_user(['patient']);

$doctors = [];
$stmt = mysqli_prepare(
    $conn,
    "SELECT u.user_id, u.f_name, u.l_name, u.specialization
     FROM users u
     WHERE u.role = 'doctor'
       AND u.specialization IS NOT NULL AND u.specialization != ''
       AND u.description IS NOT NULL AND u.description != ''
       AND EXISTS (SELECT 1 FROM doctor_availability da WHERE da.doctor_id = u.user_id)
     ORDER BY u.f_name, u.l_name"
);
if ($stmt) {
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $doctors[] = [
            'id' => (int) $row['user_id'],
            'name' => trim($row['f_name'] . ' ' . $row['l_name']),
            'specialization' => $row['specialization'] ?? '',
        ];
    }
    mysqli_stmt_close($stmt);
}

api_response(['success' => true, 'data' => ['doctors' => $doctors]]);
