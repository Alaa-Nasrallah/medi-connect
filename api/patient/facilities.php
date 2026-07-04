<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

api_require_user(['patient']);

$result = mysqli_query($conn, 'SELECT facility_id, facility_name, facility_type, address, phone FROM facilities ORDER BY facility_name');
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

api_response([
    'success' => true,
    'data' => ['facilities' => $facilities],
]);
?>
