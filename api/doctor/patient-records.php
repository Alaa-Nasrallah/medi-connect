<?php

declare(strict_types=1);



require_once __DIR__ . '/../_bootstrap.php';



$user = api_require_user(['doctor']);

$doctor_id = (int) $user['user_id'];

$method = $_SERVER['REQUEST_METHOD'];

$action = $_GET['action'] ?? 'list';

$patient_id = (int) ($_GET['patient_id'] ?? 0);



function doctor_patient_permission(mysqli $conn, int $doctor_id, int $patient_id): ?string

{

    $stmt = mysqli_prepare($conn, 'SELECT permission_type FROM access_permissions WHERE viewer_user_id = ? AND patient_id = ? LIMIT 1');

    mysqli_stmt_bind_param($stmt, 'ii', $doctor_id, $patient_id);

    mysqli_stmt_execute($stmt);

    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    return $row['permission_type'] ?? null;

}



function doctor_table_exists(mysqli $conn, string $table): bool

{

    $safe = mysqli_real_escape_string($conn, $table);

    $result = mysqli_query($conn, "SHOW TABLES LIKE '{$safe}'");

    return (bool) ($result && mysqli_num_rows($result) > 0);

}



function doctor_next_id(mysqli $conn, string $table, string $column): int

{

    $result = mysqli_query($conn, "SELECT MAX({$column}) AS max_id FROM {$table}");

    $row = $result ? mysqli_fetch_assoc($result) : null;

    return (int) (($row['max_id'] ?? 0) + 1);

}



if ($patient_id <= 0) {

    api_error('Patient id is required', 422);

}



$permission = doctor_patient_permission($conn, $doctor_id, $patient_id);

if (!$permission) {

    api_error('You do not have access to this patient', 403);

}



if ($method === 'POST' && $action === 'prescribe') {

    if ($permission !== 'write') {

        api_error('Write permission is required to prescribe medication', 403);

    }



    $input = api_json_input();

    $drug_name = trim((string) ($input['drug_name'] ?? ''));

    $dosage = trim((string) ($input['dosage'] ?? ''));

    $schedule = trim((string) ($input['schedule'] ?? ''));

    $start_date = trim((string) ($input['start_date'] ?? date('Y-m-d')));

    $end_date = trim((string) ($input['end_date'] ?? ''));

    $daily_doses = max(1, min(5, (int) ($input['daily_doses'] ?? 1)));

    $instructions = trim((string) ($input['instructions'] ?? ''));

    $facility_id = isset($input['facility_id']) && $input['facility_id'] !== ''

        ? (int) $input['facility_id']

        : 0;



    if ($drug_name === '' || $dosage === '' || $schedule === '') {

        api_error('Medication name, dosage, and schedule are required', 422);

    }



    $end_value = $end_date !== '' ? $end_date : null;

    $medication_id = 0;



    $stmt = mysqli_prepare(

        $conn,

        'INSERT INTO medications (patient_id, drug_name, dosage, schedule, start_date, end_date, daily_doses, reminder_time, taken_today) VALUES (?, ?, ?, ?, ?, ?, ?, \'\', 0)'

    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, 'isssssi', $patient_id, $drug_name, $dosage, $schedule, $start_date, $end_value, $daily_doses);

        mysqli_stmt_execute($stmt);

        $medication_id = (int) mysqli_insert_id($conn);

        mysqli_stmt_close($stmt);

    }



    if ($medication_id <= 0) {

        $medication_id = doctor_next_id($conn, 'medications', 'medication_id');

        $stmt = mysqli_prepare(

            $conn,

            'INSERT INTO medications (medication_id, patient_id, drug_name, dosage, schedule, start_date, end_date, daily_doses, taken_today) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)'

        );

        mysqli_stmt_bind_param($stmt, 'iisssssi', $medication_id, $patient_id, $drug_name, $dosage, $schedule, $start_date, $end_value, $daily_doses);

        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

    }



    if (doctor_table_exists($conn, 'medication_usage')) {

        $usage_id = doctor_next_id($conn, 'medication_usage', 'usage_id');

        if ($facility_id > 0) {

            $stmt = mysqli_prepare(

                $conn,

                'INSERT INTO medication_usage (usage_id, patient_id, medication_id, prescribed_by, facility_id, dosage, start_date, end_date, instructions) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'

            );

            mysqli_stmt_bind_param(

                $stmt,

                'iiiiissss',

                $usage_id,

                $patient_id,

                $medication_id,

                $doctor_id,

                $facility_id,

                $dosage,

                $start_date,

                $end_value,

                $instructions

            );

        } else {

            $stmt = mysqli_prepare(

                $conn,

                'INSERT INTO medication_usage (usage_id, patient_id, medication_id, prescribed_by, facility_id, dosage, start_date, end_date, instructions) VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?)'

            );

            mysqli_stmt_bind_param(

                $stmt,

                'iiiissss',

                $usage_id,

                $patient_id,

                $medication_id,

                $doctor_id,

                $dosage,

                $start_date,

                $end_value,

                $instructions

            );

        }

        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);

    }



    api_response([

        'success' => true,

        'message' => 'Medication prescribed',

        'data' => ['medication_id' => $medication_id],

    ]);

}



$stmt = mysqli_prepare($conn, 'SELECT user_id, f_name, l_name, email FROM users WHERE user_id = ? LIMIT 1');

mysqli_stmt_bind_param($stmt, 'i', $patient_id);

mysqli_stmt_execute($stmt);

$patient = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

mysqli_stmt_close($stmt);



$records = [];



$stmt = mysqli_prepare(

    $conn,

    "SELECT mr.record_id, mr.record_type, f.facility_name,

            lr.test_name, lr.test_result, lr.normal_range, lr.text_date AS record_date, lr.image_path

     FROM medical_records mr

     LEFT JOIN facilities f ON mr.facility_id = f.facility_id

     LEFT JOIN lab_results lr ON mr.record_id = lr.record_id

     WHERE mr.patient_id = ? AND mr.record_type = 'LAB'

       AND lr.test_name IS NOT NULL AND lr.text_date IS NOT NULL

     ORDER BY lr.text_date DESC"

);

mysqli_stmt_bind_param($stmt, 'i', $patient_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

while ($result && $row = mysqli_fetch_assoc($result)) {

    $path = $row['image_path'] ?? null;

    $records[] = [

        'record_id' => (int) $row['record_id'],

        'record_type' => 'LAB',

        'facility_name' => $row['facility_name'],

        'title' => $row['test_name'],

        'result' => $row['test_result'],

        'normal_range' => $row['normal_range'],

        'date' => $row['record_date'],

        'file_url' => $path ? rtrim(BASE_URL, '/') . '/' . ltrim($path, '/') : null,

    ];

}

mysqli_stmt_close($stmt);



$stmt = mysqli_prepare(

    $conn,

    "SELECT mr.record_id, mr.record_type, f.facility_name,

            ir.imaging_type, ir.report_text, ir.imaging_date AS record_date, ir.image_path

     FROM medical_records mr

     LEFT JOIN facilities f ON mr.facility_id = f.facility_id

     LEFT JOIN imaging_results ir ON mr.record_id = ir.record_id

     WHERE mr.patient_id = ? AND mr.record_type = 'Image'

       AND ir.imaging_type IS NOT NULL AND ir.imaging_date IS NOT NULL

     ORDER BY ir.imaging_date DESC"

);

mysqli_stmt_bind_param($stmt, 'i', $patient_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

while ($result && $row = mysqli_fetch_assoc($result)) {

    $path = $row['image_path'] ?? null;

    $records[] = [

        'record_id' => (int) $row['record_id'],

        'record_type' => 'Image',

        'facility_name' => $row['facility_name'],

        'title' => $row['imaging_type'],

        'result' => $row['report_text'],

        'normal_range' => null,

        'date' => $row['record_date'],

        'file_url' => $path ? rtrim(BASE_URL, '/') . '/' . ltrim($path, '/') : null,

    ];

}

mysqli_stmt_close($stmt);



usort($records, static function (array $a, array $b): int {

    return strtotime((string) ($b['date'] ?? '1970-01-01')) <=> strtotime((string) ($a['date'] ?? '1970-01-01'));

});



function doctor_map_medication_row(array $row, string $status): array
{
    return [
        'medication_id' => (int) $row['medication_id'],
        'drug_name' => $row['drug_name'],
        'dosage' => $row['dosage'],
        'schedule' => $row['schedule'],
        'start_date' => $row['start_date'],
        'end_date' => $row['end_date'],
        'daily_doses' => (int) ($row['daily_doses'] ?? 1),
        'reminder_time' => $row['reminder_time'] ?? '',
        'has_reminder' => trim((string) ($row['reminder_time'] ?? '')) !== '',
        'status' => $status,
    ];
}

$medications = [];
$past_medications = [];

$stmt = mysqli_prepare(
    $conn,
    "SELECT medication_id, drug_name, dosage, schedule, start_date, end_date, daily_doses, reminder_time
     FROM medications
     WHERE patient_id = ? AND (end_date IS NULL OR end_date >= CURDATE())
     ORDER BY start_date DESC"
);
mysqli_stmt_bind_param($stmt, 'i', $patient_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($result && $row = mysqli_fetch_assoc($result)) {
    $medications[] = doctor_map_medication_row($row, 'active');
}
mysqli_stmt_close($stmt);

$stmt = mysqli_prepare(
    $conn,
    "SELECT medication_id, drug_name, dosage, schedule, start_date, end_date, daily_doses, reminder_time
     FROM medications
     WHERE patient_id = ? AND end_date IS NOT NULL AND end_date < CURDATE()
     ORDER BY end_date DESC"
);
mysqli_stmt_bind_param($stmt, 'i', $patient_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($result && $row = mysqli_fetch_assoc($result)) {
    $past_medications[] = doctor_map_medication_row($row, 'completed');
}
mysqli_stmt_close($stmt);



api_response([

    'success' => true,

    'data' => [

        'patient' => [

            'id' => (int) ($patient['user_id'] ?? $patient_id),

            'name' => trim(($patient['f_name'] ?? '') . ' ' . ($patient['l_name'] ?? '')),

            'email' => $patient['email'] ?? '',

            'permission_type' => $permission,

        ],

        'records' => $records,

        'medications' => $medications,
        'past_medications' => $past_medications,

    ],

]);

?>

