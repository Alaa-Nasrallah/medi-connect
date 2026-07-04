<?php
// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '1234789a');
define('DB_NAME', 'medi_connect');

// إنشاء الاتصال
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// التحقق من الاتصال
if (!$conn) {
    die("❌ Connection failed: " . mysqli_connect_error());
}

// ضبط الترميز
mysqli_set_charset($conn, "utf8mb4");

// إعدادات عامة
date_default_timezone_set('Asia/Beirut');

// مسارات المشروع
define('BASE_URL', 'http://localhost/medi-connect/');
define('UPLOADS_DIR', __DIR__ . '/../uploads/');
?>