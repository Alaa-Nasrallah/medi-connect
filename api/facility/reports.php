<?php

declare(strict_types=1);



require_once __DIR__ . '/_helpers.php';



$ctx = facility_require_context($conn);

$facility_id = $ctx['facility_id'];

$admin_id = $ctx['admin_id'];



function facility_reports_ensure_table(mysqli $conn): void

{

    mysqli_query(

        $conn,

        'CREATE TABLE IF NOT EXISTS reports_log (

            log_id INT AUTO_INCREMENT PRIMARY KEY,

            facility_id INT NOT NULL,

            generated_by INT NOT NULL,

            report_type VARCHAR(20) NOT NULL,

            date_from DATE NOT NULL,

            date_to DATE NOT NULL,

            record_count INT NOT NULL DEFAULT 0,

            generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_reports_facility (facility_id)

        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'

    );

}



function facility_reports_fetch_log(mysqli $conn, int $facility_id): array

{

    $stmt = mysqli_prepare(

        $conn,

        'SELECT log_id, report_type, date_from, date_to, record_count, generated_at

         FROM reports_log

         WHERE facility_id = ?

         ORDER BY generated_at DESC

         LIMIT 10'

    );

    mysqli_stmt_bind_param($stmt, 'i', $facility_id);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $logs = [];

    while ($result && $row = mysqli_fetch_assoc($result)) {

        $logs[] = [

            'log_id' => (int) $row['log_id'],

            'report_type' => $row['report_type'],

            'date_from' => $row['date_from'],

            'date_to' => $row['date_to'],

            'record_count' => (int) $row['record_count'],

            'generated_at' => $row['generated_at'],

        ];

    }

    mysqli_stmt_close($stmt);



    return $logs;

}



function facility_reports_insert_log(

    mysqli $conn,

    int $facility_id,

    int $admin_id,

    string $report_type,

    string $date_from,

    string $date_to,

    int $record_count

): void {

    $stmt = mysqli_prepare(

        $conn,

        'INSERT INTO reports_log (facility_id, generated_by, report_type, date_from, date_to, record_count)

         VALUES (?, ?, ?, ?, ?, ?)'

    );

    mysqli_stmt_bind_param($stmt, 'iisssi', $facility_id, $admin_id, $report_type, $date_from, $date_to, $record_count);

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

}



facility_reports_ensure_table($conn);



if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    api_response([

        'success' => true,

        'data' => [

            'recent_reports' => facility_reports_fetch_log($conn, $facility_id),

        ],

    ]);

}



if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    api_error('Method not allowed', 405);

}



$input = api_json_input();

$report_type = trim((string) ($input['report_type'] ?? 'full'));

$date_from = trim((string) ($input['date_from'] ?? date('Y-m-01')));

$date_to = trim((string) ($input['date_to'] ?? date('Y-m-d')));

$patient_search = trim((string) ($input['patient_search'] ?? ''));



$data = ['lab' => [], 'imaging' => [], 'patients' => []];



if (in_array($report_type, ['full', 'lab'], true)) {

    $sql = "SELECT u.f_name, u.l_name, lr.text_date AS record_date, lr.test_name, lr.test_result AS result_value, lr.normal_range

            FROM lab_results lr

            JOIN medical_records mr ON lr.record_id = mr.record_id

            JOIN users u ON mr.patient_id = u.user_id

            WHERE mr.facility_id = ? AND lr.text_date BETWEEN ? AND ?";

    $params = [$facility_id, $date_from, $date_to];

    $types = 'iss';

    if ($patient_search !== '') {

        $sql .= " AND (u.f_name LIKE ? OR u.l_name LIKE ? OR CONCAT(u.f_name, ' ', u.l_name) LIKE ?)";

        $like = '%' . $patient_search . '%';

        array_push($params, $like, $like, $like);

        $types .= 'sss';

    }

    $sql .= ' ORDER BY lr.text_date DESC';

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, $types, ...$params);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($result && $row = mysqli_fetch_assoc($result)) {

        $data['lab'][] = [

            'patient_name' => trim($row['f_name'] . ' ' . $row['l_name']),

            'record_date' => $row['record_date'],

            'test_name' => $row['test_name'],

            'result_value' => $row['result_value'],

            'normal_range' => $row['normal_range'],

        ];

    }

    mysqli_stmt_close($stmt);

}



if (in_array($report_type, ['full', 'imaging'], true)) {

    $sql = "SELECT u.f_name, u.l_name, ir.imaging_date AS record_date, ir.imaging_type AS test_name, ir.report_text AS result_value

            FROM imaging_results ir

            JOIN medical_records mr ON ir.record_id = mr.record_id

            JOIN users u ON mr.patient_id = u.user_id

            WHERE mr.facility_id = ? AND ir.imaging_date BETWEEN ? AND ?";

    $params = [$facility_id, $date_from, $date_to];

    $types = 'iss';

    if ($patient_search !== '') {

        $sql .= " AND (u.f_name LIKE ? OR u.l_name LIKE ? OR CONCAT(u.f_name, ' ', u.l_name) LIKE ?)";

        $like = '%' . $patient_search . '%';

        array_push($params, $like, $like, $like);

        $types .= 'sss';

    }

    $sql .= ' ORDER BY ir.imaging_date DESC';

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, $types, ...$params);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($result && $row = mysqli_fetch_assoc($result)) {

        $data['imaging'][] = [

            'patient_name' => trim($row['f_name'] . ' ' . $row['l_name']),

            'record_date' => $row['record_date'],

            'test_name' => $row['test_name'],

            'result_value' => $row['result_value'],

        ];

    }

    mysqli_stmt_close($stmt);

}



if (in_array($report_type, ['full', 'patients'], true)) {
    $sql = "SELECT DISTINCT u.f_name, u.l_name, u.email,
            (SELECT COUNT(*) FROM medical_records WHERE patient_id = u.user_id AND facility_id = ?) AS records_count,
            (SELECT COUNT(*) FROM doctor_visits WHERE patient_id = u.user_id AND facility_id = ?) AS visits_count
            FROM users u
            WHERE u.role = 'patient'
            AND (
                EXISTS (SELECT 1 FROM facility_users WHERE user_id = u.user_id AND facility_id = ?)
                OR EXISTS (SELECT 1 FROM access_permissions WHERE patient_id = u.user_id AND viewer_facility_id = ?)
            )";
    $params = [$facility_id, $facility_id, $facility_id, $facility_id];
    $types = 'iiii';
    if ($patient_search !== '') {
        $sql .= " AND (u.f_name LIKE ? OR u.l_name LIKE ? OR CONCAT(u.f_name, ' ', u.l_name) LIKE ?)";
        $like = '%' . $patient_search . '%';
        array_push($params, $like, $like, $like);
        $types .= 'sss';
    }
    $sql .= ' ORDER BY u.f_name, u.l_name';
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $data['patients'][] = [
            'patient_name' => trim($row['f_name'] . ' ' . $row['l_name']),
            'email' => $row['email'],
            'records_count' => (int) $row['records_count'],
            'visits_count' => (int) $row['visits_count'],
        ];
    }
    mysqli_stmt_close($stmt);
}

$record_count = count($data['lab']) + count($data['imaging']) + count($data['patients']);

facility_reports_insert_log($conn, $facility_id, $admin_id, $report_type, $date_from, $date_to, $record_count);



api_response([

    'success' => true,

    'data' => [

        'report_type' => $report_type,

        'date_from' => $date_from,

        'date_to' => $date_to,

        'rows' => $data,

        'recent_reports' => facility_reports_fetch_log($conn, $facility_id),

    ],

]);

?>


