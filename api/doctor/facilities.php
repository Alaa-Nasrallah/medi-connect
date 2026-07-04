<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

api_require_user(['doctor']);

$context = $_GET['context'] ?? '';
$sql = 'SELECT facility_id, facility_name, facility_type, address, phone FROM facilities';
if ($context === 'visits') {
    $sql .= " WHERE facility_type IN ('Hospital', 'Clinic')";
}
$sql .= ' ORDER BY facility_name';
$result = mysqli_query($conn, $sql);
$facilities = [];
while ($result && $row = mysqli_fetch_assoc($result)) {
    $facilities[] = [
        'facility_id' => (int) $row['facility_id'],
        'facility_name' => $row['facility_name'],
        'facility_type' => $row['facility_type'],
        'address' => $row['address'],
        'phone' => $row['phone'],
    ];
}

api_response(['success' => true, 'data' => ['facilities' => $facilities]]);
?>
