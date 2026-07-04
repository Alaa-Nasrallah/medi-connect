<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

function facility_require_context(mysqli $conn): array
{
    $user = api_require_user(['facility_admin']);
    $admin_id = (int) $user['user_id'];
    $facility_id = (int) ($user['facility_id'] ?? 0);

    if ($facility_id <= 0) {
        $stmt = mysqli_prepare($conn, 'SELECT facility_id FROM facility_admins WHERE user_id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 'i', $admin_id);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        $facility_id = (int) ($row['facility_id'] ?? 0);
    }

    if ($facility_id <= 0) {
        api_error('This user is not associated with any healthcare facility', 403);
    }

    return [
        'user' => $user,
        'admin_id' => $admin_id,
        'facility_id' => $facility_id,
    ];
}

function facility_can_access_patient(mysqli $conn, int $facility_id, int $patient_id): bool
{
    if ($patient_id <= 0) {
        return false;
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT u.user_id
         FROM users u
         WHERE u.user_id = ? AND u.role = 'patient'
           AND (
             EXISTS (SELECT 1 FROM facility_users fu WHERE fu.user_id = u.user_id AND fu.facility_id = ?)
             OR EXISTS (SELECT 1 FROM access_permissions ap WHERE ap.patient_id = u.user_id AND ap.viewer_facility_id = ?)
           )
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'iii', $patient_id, $facility_id, $facility_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return (bool) $row;
}

function facility_next_id(mysqli $conn, string $table, string $column): int
{
    $result = mysqli_query($conn, "SELECT MAX({$column}) AS max_id FROM {$table}");
    $row = $result ? mysqli_fetch_assoc($result) : null;
    return (int) (($row['max_id'] ?? 0) + 1);
}

function facility_upload_url(?string $path): ?string
{
    if (!$path) {
        return null;
    }
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function facility_allowed_file(array $file): bool
{
    $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'pdf'], true)
        && isset($file['error'])
        && (int) $file['error'] === UPLOAD_ERR_OK;
}

function facility_store_file(array $file, string $folder, string $prefix): ?string
{
    if (!facility_allowed_file($file)) {
        return null;
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $relative_dir = 'uploads/' . trim($folder, '/') . '/';
    $target_dir = dirname(__DIR__, 2) . '/' . $relative_dir;
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $filename = $prefix . '_' . time() . '_' . random_int(1000, 9999) . '.' . $extension;
    $target = $target_dir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return null;
    }

    return $relative_dir . $filename;
}

function facility_delete_file(?string $path): void
{
    if (!$path) {
        return;
    }
    $full = dirname(__DIR__, 2) . '/' . ltrim($path, '/');
    if (is_file($full)) {
        unlink($full);
    }
}

function facility_load(mysqli $conn, int $facility_id): array
{
    $stmt = mysqli_prepare($conn, 'SELECT facility_id, facility_name, facility_type, address, phone FROM facilities WHERE facility_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $facility_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];
    mysqli_stmt_close($stmt);
    return $row;
}
