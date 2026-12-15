<?php
/**
 * Koneksi database (MySQLi) + pengaturan dasar aplikasi.
 * Default mengikuti XAMPP: host localhost, user root, tanpa password.
 * Nilai bisa ditimpa lewat environment variable DB_HOST, DB_USER, DB_PASS, DB_NAME.
 */

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$db_name = getenv('DB_NAME') ?: 'db_stayease';

// Lempar exception untuk setiap error MySQL agar mudah ditangani dengan try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL berjalan dan database db_stayease sudah diimpor.');
}

require_once __DIR__ . '/../includes/fungsi.php';
