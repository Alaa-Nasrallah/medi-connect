<?php

require_once __DIR__ . '/specialties.php';

function doctor_availability_id_column(mysqli $conn): string
{
    static $column = null;
    if ($column !== null) {
        return $column;
    }

    $result = mysqli_query($conn, "SHOW COLUMNS FROM doctor_availability LIKE 'availability_id'");
    $column = ($result && mysqli_num_rows($result) > 0) ? 'availability_id' : 'id';

    return $column;
}

function doctor_availability_rows(mysqli $conn, int $doctor_id): array
{
    $id_column = doctor_availability_id_column($conn);
    $stmt = mysqli_prepare(
        $conn,
        "SELECT {$id_column} AS availability_id, day_of_week, start_time, end_time
         FROM doctor_availability
         WHERE doctor_id = ?
         ORDER BY FIELD(day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'), start_time"
    );
    if (!$stmt) {
        return [];
    }

    mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rows = [];
    while ($result && $row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);

    return $rows;
}

function doctor_profile_complete(mysqli $conn, int $doctor_id): bool
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT specialization, description FROM users WHERE user_id = ? AND role = 'doctor' LIMIT 1"
    );
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'i', $doctor_id);
    mysqli_stmt_execute($stmt);
    $doctor = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$doctor || trim((string) $doctor['specialization']) === '' || trim((string) $doctor['description']) === '') {
        return false;
    }

    $slot_stmt = mysqli_prepare(
        $conn,
        'SELECT COUNT(*) AS total FROM doctor_availability WHERE doctor_id = ?'
    );
    if (!$slot_stmt) {
        return false;
    }

    mysqli_stmt_bind_param($slot_stmt, 'i', $doctor_id);
    mysqli_stmt_execute($slot_stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($slot_stmt));
    mysqli_stmt_close($slot_stmt);

    return (int) ($row['total'] ?? 0) > 0;
}

function patient_has_doctor_access(mysqli $conn, int $patient_id, int $doctor_id): bool
{
    $stmt = mysqli_prepare(
        $conn,
        'SELECT permission_id FROM access_permissions
         WHERE patient_id = ? AND viewer_user_id = ? LIMIT 1'
    );
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 'ii', $patient_id, $doctor_id);
    mysqli_stmt_execute($stmt);
    $has_access = (bool) mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $has_access;
}

function count_complete_medical_records(mysqli $conn, int $patient_id): array
{
    $counts = ['LAB' => 0, 'Image' => 0, 'total' => 0];

    $lab_stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS cnt
         FROM medical_records mr
         INNER JOIN lab_results lr ON mr.record_id = lr.record_id
         WHERE mr.patient_id = ? AND mr.record_type = 'LAB'
           AND lr.test_name IS NOT NULL AND lr.text_date IS NOT NULL"
    );
    if ($lab_stmt) {
        mysqli_stmt_bind_param($lab_stmt, 'i', $patient_id);
        mysqli_stmt_execute($lab_stmt);
        $counts['LAB'] = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($lab_stmt))['cnt'] ?? 0);
        mysqli_stmt_close($lab_stmt);
    }

    $image_stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS cnt
         FROM medical_records mr
         INNER JOIN imaging_results ir ON mr.record_id = ir.record_id
         WHERE mr.patient_id = ? AND mr.record_type = 'Image'
           AND ir.imaging_type IS NOT NULL AND ir.imaging_date IS NOT NULL"
    );
    if ($image_stmt) {
        mysqli_stmt_bind_param($image_stmt, 'i', $patient_id);
        mysqli_stmt_execute($image_stmt);
        $counts['Image'] = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($image_stmt))['cnt'] ?? 0);
        mysqli_stmt_close($image_stmt);
    }

    $counts['total'] = $counts['LAB'] + $counts['Image'];
    return $counts;
}

function count_patient_medical_visits(mysqli $conn, int $patient_id): int
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM doctor_visits dv
         INNER JOIN users u ON dv.doctor_id = u.user_id
         INNER JOIN facilities f ON dv.facility_id = f.facility_id
         WHERE dv.patient_id = ?"
    );
    if (!$stmt) {
        return 0;
    }

    mysqli_stmt_bind_param($stmt, 'i', $patient_id);
    mysqli_stmt_execute($stmt);
    $total = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'] ?? 0);
    mysqli_stmt_close($stmt);

    return $total;
}
