<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$ctx = super_admin_require_context($conn);

$stats = [
    'total_patients' => super_admin_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'patient'"),
    'total_doctors' => super_admin_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'doctor'"),
    'total_facilities' => super_admin_count($conn, 'SELECT COUNT(*) AS total FROM facilities'),
    'total_facility_admins' => super_admin_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'facility_admin'"),
    'total_records' => super_admin_count($conn, 'SELECT COUNT(*) AS total FROM medical_records'),
    'total_appointments' => super_admin_count($conn, 'SELECT COUNT(*) AS total FROM doctor_visits'),
    'pending_appointments' => super_admin_count($conn, "SELECT COUNT(*) AS total FROM appointments WHERE status = 'pending'"),
    'total_bookings' => super_admin_count($conn, 'SELECT COUNT(*) AS total FROM appointments'),
    'total_admins' => super_admin_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'super_admin'"),
];

$stats['total_users'] = $stats['total_patients'] + $stats['total_doctors']
    + $stats['total_facility_admins'] + $stats['total_admins'];
$stats['dr_patient_ratio'] = $stats['total_doctors'] > 0
    ? round($stats['total_patients'] / $stats['total_doctors'], 1)
    : 0;

$users_by_role = [
    'Patients' => $stats['total_patients'],
    'Doctors' => $stats['total_doctors'],
    'Facility Admins' => $stats['total_facility_admins'],
    'Super Admins' => $stats['total_admins'],
];

$facilities_by_type = [];
$stmt = mysqli_prepare($conn, 'SELECT facility_type, COUNT(*) AS cnt FROM facilities GROUP BY facility_type ORDER BY cnt DESC');
if ($stmt) {
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $facilities_by_type[$row['facility_type']] = (int) $row['cnt'];
    }
    mysqli_stmt_close($stmt);
}

$top_facilities = [];
$stmt = mysqli_prepare(
    $conn,
    'SELECT f.facility_id, f.facility_name, f.facility_type, COUNT(mr.record_id) AS records_count
     FROM facilities f
     LEFT JOIN medical_records mr ON f.facility_id = mr.facility_id
     GROUP BY f.facility_id
     ORDER BY records_count DESC
     LIMIT 5'
);
if ($stmt) {
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $top_facilities[] = [
            'facility_id' => (int) $row['facility_id'],
            'facility_name' => $row['facility_name'],
            'facility_type' => $row['facility_type'],
            'records_count' => (int) $row['records_count'],
        ];
    }
    mysqli_stmt_close($stmt);
}

$appointment_status = ['pending' => 0, 'accepted' => 0, 'rejected' => 0, 'rescheduled' => 0];
$stmt = mysqli_prepare($conn, 'SELECT status, COUNT(*) AS cnt FROM appointments GROUP BY status');
if ($stmt) {
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $status = $row['status'] ?? '';
        if (isset($appointment_status[$status])) {
            $appointment_status[$status] = (int) $row['cnt'];
        }
    }
    mysqli_stmt_close($stmt);
}

$visits_by_month = ['labels' => [], 'data' => []];
$records_by_month = ['labels' => [], 'lab' => [], 'imaging' => []];
for ($i = 5; $i >= 0; $i--) {
    $ms = date('Y-m-01', strtotime("-$i months"));
    $me = date('Y-m-t', strtotime("-$i months"));
    $label = date('M Y', strtotime($ms));
    $visits_by_month['labels'][] = $label;
    $records_by_month['labels'][] = $label;

    $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS t FROM doctor_visits WHERE visit_date BETWEEN ? AND ?');
    mysqli_stmt_bind_param($stmt, 'ss', $ms, $me);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $visits_by_month['data'][] = (int) ($row['t'] ?? 0);

    $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS t FROM lab_results WHERE text_date BETWEEN ? AND ?');
    mysqli_stmt_bind_param($stmt, 'ss', $ms, $me);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $records_by_month['lab'][] = (int) ($row['t'] ?? 0);

    $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS t FROM imaging_results WHERE imaging_date BETWEEN ? AND ?');
    mysqli_stmt_bind_param($stmt, 'ss', $ms, $me);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    $records_by_month['imaging'][] = (int) ($row['t'] ?? 0);
}

$recent_users = [];
$stmt = mysqli_prepare($conn, 'SELECT user_id, f_name, l_name, email, role FROM users ORDER BY user_id DESC LIMIT 10');
if ($stmt) {
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $recent_users[] = [
            'user_id' => (int) $row['user_id'],
            'name' => trim($row['f_name'] . ' ' . $row['l_name']),
            'email' => $row['email'],
            'role' => $row['role'],
        ];
    }
    mysqli_stmt_close($stmt);
}

api_response([
    'success' => true,
    'data' => [
        'admin' => [
            'id' => $ctx['admin_id'],
            'name' => $ctx['user']['name'] ?? '',
            'email' => $ctx['user']['email'] ?? '',
        ],
        'stats' => $stats,
        'users_by_role' => $users_by_role,
        'facilities_by_type' => $facilities_by_type,
        'top_facilities' => $top_facilities,
        'appointment_status' => $appointment_status,
        'visits_by_month' => $visits_by_month,
        'records_by_month' => $records_by_month,
        'recent_users' => $recent_users,
    ],
]);
