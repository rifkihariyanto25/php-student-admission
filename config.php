<?php
// Nilai bawaan sesuai XAMPP. Di server lain, atur lewat environment variable.
$server        = getenv('DB_HOST') ?: 'localhost';
$user          = getenv('DB_USER') ?: 'root';
$password      = getenv('DB_PASS') ?: '';
$nama_database = getenv('DB_NAME') ?: 'psb';

// PHP dan database memakai jam yang sama (WIB).
date_default_timezone_set('Asia/Jakarta');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = mysqli_connect($server, $user, $password, $nama_database);
    mysqli_set_charset($db, 'utf8mb4');
    mysqli_query($db, "SET time_zone = '+07:00'");
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    die('Gagal terhubung dengan database.');
}
