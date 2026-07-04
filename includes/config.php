<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

env_load(dirname(__DIR__) . '/.env');

define('DB_HOST', (string) env('DB_HOST', 'localhost'));
define('DB_USER', (string) env('DB_USER', 'root'));
define('DB_PASS', (string) env('DB_PASS', ''));
define('DB_NAME', (string) env('DB_NAME', 'medi_connect'));

$DB_PORT = (int) env('DB_PORT', 3306);

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, $DB_PORT);

if (!$conn) {
    die('Failed to connect to the database: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');
date_default_timezone_set('Asia/Beirut');

require_once __DIR__ . '/db-schema.php';
db_ensure_schema($conn);

define('BASE_URL', rtrim((string) env('APP_BASE_URL', 'http://localhost/medi-connect/'), '/') . '/');
define('UPLOADS_DIR', __DIR__ . '/../uploads/');

if (!defined('API_TOKEN_SECRET')) {
    define('API_TOKEN_SECRET', (string) env('API_TOKEN_SECRET', 'medi-connect-local-dev-secret-change-me'));
}

if (!defined('MAIL_VERIFICATION_ENABLED')) {
    define('MAIL_VERIFICATION_ENABLED', (bool) env('MAIL_VERIFICATION_ENABLED', false));
}

if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', (bool) env('APP_DEBUG', true));
}
