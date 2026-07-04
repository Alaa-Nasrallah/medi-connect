<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

function super_admin_require_context(): array
{
    $user = api_require_user(['super_admin']);
    return [
        'user' => $user,
        'admin_id' => (int) $user['user_id'],
    ];
}

function super_admin_next_id(mysqli $conn, string $table, string $column): int
{
    $result = mysqli_query($conn, "SELECT MAX({$column}) AS max_id FROM {$table}");
    $row = $result ? mysqli_fetch_assoc($result) : null;
    return (int) (($row['max_id'] ?? 0) + 1);
}

function super_admin_count(mysqli $conn, string $sql): int
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return 0;
    }
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return (int) ($row['total'] ?? 0);
}

function super_admin_allowed_roles(): array
{
    return ['patient', 'doctor', 'facility_admin', 'super_admin'];
}

function super_admin_facility_types(): array
{
    return ['Hospital', 'Clinic', 'Lab', 'Pharmacy'];
}
