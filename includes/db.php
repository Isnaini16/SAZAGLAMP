<?php
declare(strict_types=1);

// Konfigurasi default XAMPP (user root, password kosong).
const DB_HOST = '127.0.0.1';
const DB_NAME = 'db_sazaglamp';
const DB_USER = 'root';
const DB_PASS = '';

/**
 * Mengembalikan satu koneksi PDO yang dipakai ulang di seluruh request.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // Sesuai catatan di file SQL: sesi aplikasi memakai zona waktu +07:00.
        $pdo->exec("SET time_zone = '+07:00'");
    }

    return $pdo;
}