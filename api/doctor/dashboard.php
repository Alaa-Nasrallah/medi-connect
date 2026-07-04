<?php

declare(strict_types=1);



require_once __DIR__ . '/../_bootstrap.php';



$user = api_require_user(['doctor']);

$doctor_id = (int) $user['user_id'];



function doctor_count(mysqli $conn, string $sql, int $doctor_id): int

{

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, 'i', $doctor_id);

    mysqli_stmt_execute($stmt);

    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    return (int) ($row['total'] ?? 0);

}



$stats = [

    'patients' => doctor_count($conn, 'SELECT COUNT(DISTINCT patient_id) AS total FROM access_permissions WHERE viewer_user_id = ?', $doctor_id),

    'visits' => doctor_count($conn, 'SELECT COUNT(*) AS total FROM doctor_visits WHERE doctor_id = ?', $doctor_id),

    'appointments' => doctor_count($conn, 'SELECT COUNT(*) AS total FROM appointments WHERE doctor_id = ?', $doctor_id),

    'pending_appointments' => doctor_count($conn, "SELECT COUNT(*) AS total FROM appointments WHERE doctor_id = ? AND status = 'pending'", $doctor_id),

    'accepted_appointments' => doctor_count($conn, "SELECT COUNT(*) AS total FROM appointments WHERE doctor_id = ? AND status = 'accepted'", $doctor_id),

    'visits_this_month' => doctor_count($conn, 'SELECT COUNT(*) AS total FROM doctor_visits WHERE doctor_id = ? AND MONTH(visit_date) = MONTH(CURDATE()) AND YEAR(visit_date) = YEAR(CURDATE())', $doctor_id),

    'visits_last_month' => doctor_count($conn, 'SELECT COUNT(*) AS total FROM doctor_visits WHERE doctor_id = ? AND MONTH(visit_date) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(visit_date) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))', $doctor_id),

];



$access = ['read' => 0, 'write' => 0];

$stmt = mysqli_prepare($conn, 'SELECT permission_type, COUNT(*) AS total FROM access_permissions WHERE viewer_user_id = ? GROUP BY permission_type');

mysqli_stmt_bind_param($stmt, 'i', $doctor_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

while ($result && $row = mysqli_fetch_assoc($result)) {

    if (isset($access[$row['permission_type']])) {

        $access[$row['permission_type']] = (int) $row['total'];

    }

}

mysqli_stmt_close($stmt);



$appointment_status = ['pending' => 0, 'accepted' => 0, 'rejected' => 0, 'rescheduled' => 0];

$stmt = mysqli_prepare($conn, 'SELECT status, COUNT(*) AS total FROM appointments WHERE doctor_id = ? GROUP BY status');

mysqli_stmt_bind_param($stmt, 'i', $doctor_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

while ($result && $row = mysqli_fetch_assoc($result)) {

    if (isset($appointment_status[$row['status']])) {

        $appointment_status[$row['status']] = (int) $row['total'];

    }

}

mysqli_stmt_close($stmt);



$visit_trend = 0;

if ($stats['visits_last_month'] > 0) {

    $visit_trend = (int) round(($stats['visits_this_month'] - $stats['visits_last_month']) / $stats['visits_last_month'] * 100);

} elseif ($stats['visits_this_month'] > 0) {

    $visit_trend = 100;

}



$visits_by_month = ['labels' => [], 'values' => []];

for ($i = 5; $i >= 0; $i--) {

    $month_start = date('Y-m-01', strtotime("-$i months"));

    $month_end = date('Y-m-t', strtotime("-$i months"));

    $visits_by_month['labels'][] = date('M Y', strtotime($month_start));

    $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM doctor_visits WHERE doctor_id = ? AND visit_date BETWEEN ? AND ?');

    mysqli_stmt_bind_param($stmt, 'iss', $doctor_id, $month_start, $month_end);

    mysqli_stmt_execute($stmt);

    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    $visits_by_month['values'][] = (int) ($row['total'] ?? 0);

}



$stmt = mysqli_prepare(

    $conn,

    "SELECT u.user_id, u.f_name, u.l_name, u.email, ap.permission_type,

            (SELECT COUNT(*) FROM doctor_visits WHERE patient_id = u.user_id AND doctor_id = ?) AS visit_count,

            (SELECT MAX(visit_date) FROM doctor_visits WHERE patient_id = u.user_id AND doctor_id = ?) AS last_visit

     FROM access_permissions ap

     JOIN users u ON ap.patient_id = u.user_id

     WHERE ap.viewer_user_id = ?

     ORDER BY ap.permission_id DESC

     LIMIT 5"

);

mysqli_stmt_bind_param($stmt, 'iii', $doctor_id, $doctor_id, $doctor_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$recent_patients = [];

while ($result && $row = mysqli_fetch_assoc($result)) {

    $recent_patients[] = [

        'patient_id' => (int) $row['user_id'],

        'name' => trim($row['f_name'] . ' ' . $row['l_name']),

        'email' => $row['email'],

        'permission_type' => $row['permission_type'],

        'visit_count' => (int) $row['visit_count'],

        'last_visit' => $row['last_visit'],

    ];

}

mysqli_stmt_close($stmt);



$top_patients = [];

$stmt = mysqli_prepare(

    $conn,

    'SELECT u.user_id, u.f_name, u.l_name, COUNT(*) AS visit_count

     FROM doctor_visits dv

     JOIN users u ON dv.patient_id = u.user_id

     WHERE dv.doctor_id = ?

     GROUP BY dv.patient_id

     ORDER BY visit_count DESC

     LIMIT 5'

);

mysqli_stmt_bind_param($stmt, 'i', $doctor_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

while ($result && $row = mysqli_fetch_assoc($result)) {

    $top_patients[] = [

        'patient_id' => (int) $row['user_id'],

        'name' => trim($row['f_name'] . ' ' . $row['l_name']),

        'visit_count' => (int) $row['visit_count'],

    ];

}

mysqli_stmt_close($stmt);



api_response([

    'success' => true,

    'data' => [

        'doctor' => [

            'id' => $doctor_id,

            'name' => $user['name'] ?? '',

            'email' => $user['email'] ?? '',

        ],

        'stats' => $stats,

        'visit_trend' => $visit_trend,

        'access_permissions' => $access,

        'appointment_status' => $appointment_status,

        'visits_by_month' => $visits_by_month,

        'recent_patients' => $recent_patients,

        'top_patients' => $top_patients,

    ],

]);

?>

