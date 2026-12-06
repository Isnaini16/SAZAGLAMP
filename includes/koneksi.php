<?php

// Gunakan konfigurasi database bersama dengan panel pengelola.
require_once __DIR__ . '/db.php';
$host = DB_HOST;
$username = DB_USER;
$password = DB_PASS;
$db = DB_NAME;
$port = 3306;

// Mengatur zona waktu PHP
date_default_timezone_set("Asia/Jakarta");

// Koneksi PHP dengan MySQL
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = mysqli_connect(
        $host,
        $username,
        $password,
        $db,
        $port
    );

    // Mengatur karakter database
    mysqli_set_charset($koneksi, "utf8mb4");

    // Mengatur zona waktu database
    mysqli_query($koneksi, "SET time_zone = '+07:00'");

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    die("Koneksi database gagal.");
}