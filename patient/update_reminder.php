<?php
// patient/update_reminder.php
session_start();
include '../includes/config.php';

header('Content-Type: application/json');

// Security: patient only
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    echo json_encode(['status' => 'error', 'msg' => 'Unauthorized']);
    exit();
}

$patient_id = $_SESSION['user_id'];
$data       = json_decode(file_get_contents('php://input'), true);
$med_id     = intval($data['med_id'] ?? 0);
$times      = $data['times'] ?? [];

// Basic validation
if(!$med_id || empty($times) || !is_array($times)) {
    echo json_encode(['status' => 'error', 'msg' => 'Invalid data']);
    exit();
}

// Validate each time is HH:MM format
foreach($times as $t) {
    if(!preg_match('/^\d{2}:\d{2}$/', trim($t))) {
        echo json_encode(['status' => 'error', 'msg' => 'Invalid time format: ' . $t]);
        exit();
    }
}

$reminder_str = mysqli_real_escape_string($conn, implode(',', array_map('trim', $times)));

// Security: only update if this medication belongs to this patient
$q = "UPDATE medications
      SET reminder_time = '$reminder_str'
      WHERE medication_id = $med_id AND patient_id = $patient_id";

if(mysqli_query($conn, $q)) {
    if(mysqli_affected_rows($conn) > 0) {
        echo json_encode(['status' => 'ok']);
    } else {
        echo json_encode(['status' => 'error', 'msg' => 'Medication not found or not yours']);
    }
} else {
    echo json_encode(['status' => 'error', 'msg' => mysqli_error($conn)]);
}
?>