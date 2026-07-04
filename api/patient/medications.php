<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

$user = api_require_user(['patient']);
$patient_id = (int) $user['user_id'];
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

function med_owned(mysqli $conn, int $medication_id, int $patient_id): ?array
{
    $stmt = mysqli_prepare($conn, 'SELECT * FROM medications WHERE medication_id = ? AND patient_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $medication_id, $patient_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

/** Same logic as patient/medications.php: doses count only for calendar today. */
function med_taken_today_for_display(array $row): int
{
    $last_taken = $row['last_taken'] ?? null;
    $last_date = $last_taken ? date('Y-m-d', strtotime((string) $last_taken)) : null;
    if ($last_date !== date('Y-m-d')) {
        return 0;
    }
    return (int) ($row['taken_today'] ?? 0);
}

if ($method === 'GET') {
    $status = $_GET['status'] ?? 'all';
    $where = 'm.patient_id = ?';
    if ($status === 'active') {
        $where .= ' AND (m.end_date IS NULL OR m.end_date >= CURDATE())';
    } elseif ($status === 'expired') {
        $where .= ' AND m.end_date IS NOT NULL AND m.end_date < CURDATE()';
    }

    $limit = $status === 'expired' ? ' LIMIT 5' : '';
    $sql = "SELECT m.medication_id, m.drug_name, m.dosage, m.schedule, m.start_date, m.end_date,
                   m.daily_doses, m.reminder_time, m.taken_today, m.last_taken,
                   u.f_name AS prescriber_first_name, u.l_name AS prescriber_last_name,
                   f.facility_name
            FROM medications m
            LEFT JOIN medication_usage mu ON m.medication_id = mu.medication_id
            LEFT JOIN users u ON mu.prescribed_by = u.user_id
            LEFT JOIN facilities f ON mu.facility_id = f.facility_id
            WHERE {$where}
            ORDER BY m.start_date DESC, m.medication_id DESC{$limit}";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $patient_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $medications = [];
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $medications[] = [
            'medication_id' => (int) $row['medication_id'],
            'drug_name' => $row['drug_name'],
            'dosage' => $row['dosage'],
            'schedule' => $row['schedule'],
            'start_date' => $row['start_date'],
            'end_date' => $row['end_date'],
            'daily_doses' => isset($row['daily_doses']) ? (int) $row['daily_doses'] : 1,
            'reminder_time' => $row['reminder_time'] ?? '',
            'taken_today' => med_taken_today_for_display($row),
            'last_taken' => $row['last_taken'] ?? null,
            'prescriber_first_name' => $row['prescriber_first_name'] ?? null,
            'prescriber_last_name' => $row['prescriber_last_name'] ?? null,
            'facility_name' => $row['facility_name'] ?? null,
        ];
    }
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'data' => ['medications' => $medications]]);
}

if ($method === 'POST' && $action === 'take') {
    $input = api_json_input();
    $medication_id = (int) ($_GET['id'] ?? $input['medication_id'] ?? 0);
    $medication = med_owned($conn, $medication_id, $patient_id);
    if (!$medication) {
        api_error('Medication not found', 404);
    }

    $daily_doses = max(1, (int) ($medication['daily_doses'] ?? 1));
    $taken_today = (int) ($medication['taken_today'] ?? 0);
    $last_taken = $medication['last_taken'] ?? null;
    if ($last_taken && date('Y-m-d', strtotime($last_taken)) !== date('Y-m-d')) {
        $taken_today = 0;
    }
    $taken_today = min($daily_doses, $taken_today + 1);

    $stmt = mysqli_prepare($conn, 'UPDATE medications SET taken_today = ?, last_taken = NOW() WHERE medication_id = ? AND patient_id = ?');
    mysqli_stmt_bind_param($stmt, 'iii', $taken_today, $medication_id, $patient_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response([
        'success' => true,
        'message' => 'Dose marked as taken',
        'data' => [
            'taken_today' => $taken_today,
            'daily_doses' => $daily_doses,
            'completed' => $taken_today >= $daily_doses,
        ],
    ]);
}

if ($method === 'POST' && $action === 'reminders') {
    $input = api_json_input();
    $medication_id = (int) ($_GET['id'] ?? $input['medication_id'] ?? 0);
    if (!med_owned($conn, $medication_id, $patient_id)) {
        api_error('Medication not found', 404);
    }

    $times = $input['times'] ?? [];
    if (!is_array($times)) {
        api_error('Reminder times are invalid', 422);
    }
    $clean = [];
    foreach ($times as $time) {
        $time = trim((string) $time);
        if (preg_match('/^\d{2}:\d{2}$/', $time)) {
            $clean[] = $time;
        }
    }
    $reminder_time = implode(',', $clean);

    $stmt = mysqli_prepare($conn, 'UPDATE medications SET reminder_time = ? WHERE medication_id = ? AND patient_id = ?');
    mysqli_stmt_bind_param($stmt, 'sii', $reminder_time, $medication_id, $patient_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Reminders updated']);
}

if ($method === 'POST') {
    $input = api_json_input();
    $drug_name = trim((string) ($input['drug_name'] ?? ''));
    $dosage = trim((string) ($input['dosage'] ?? ''));
    $schedule = trim((string) ($input['schedule'] ?? ''));
    $start_date = trim((string) ($input['start_date'] ?? date('Y-m-d')));
    $end_date = trim((string) ($input['end_date'] ?? ''));
    $daily_doses = max(1, (int) ($input['daily_doses'] ?? 1));
    $reminder_time = is_array($input['reminder_times'] ?? null) ? implode(',', $input['reminder_times']) : trim((string) ($input['reminder_time'] ?? ''));

    if ($drug_name === '' || $dosage === '' || $schedule === '') {
        api_error('Medication name, dosage, and schedule are required', 422);
    }

    $end_date_value = $end_date !== '' ? $end_date : null;
    $stmt = mysqli_prepare($conn, 'INSERT INTO medications (patient_id, drug_name, dosage, schedule, start_date, end_date, daily_doses, reminder_time, taken_today) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)');
    mysqli_stmt_bind_param($stmt, 'isssssis', $patient_id, $drug_name, $dosage, $schedule, $start_date, $end_date_value, $daily_doses, $reminder_time);
    mysqli_stmt_execute($stmt);
    $medication_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    api_response([
        'success' => true,
        'message' => 'Medication added',
        'data' => ['medication_id' => $medication_id],
    ]);
}

if ($method === 'DELETE') {
    $input = api_json_input();
    $medication_id = (int) ($_GET['id'] ?? $input['medication_id'] ?? 0);
    if (!med_owned($conn, $medication_id, $patient_id)) {
        api_error('Medication not found', 404);
    }

    $stmt = mysqli_prepare($conn, 'DELETE FROM medications WHERE medication_id = ? AND patient_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $medication_id, $patient_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    api_response(['success' => true, 'message' => 'Medication deleted']);
}

api_error('Method not allowed', 405);
?>
