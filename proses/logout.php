<?php

require_once __DIR__ . '/../includes/auth.php';
auth_start();

// Memastikan logout menggunakan method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

// Validasi token logout
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['logout_token']) ||
    !hash_equals($_SESSION['logout_token'], $token)
) {
    http_response_code(403);
    exit("Permintaan logout tidak valid.");
}

// Hapus session kedua bagian menggunakan helper bersama.
auth_logout();

// Kembali ke halaman utama
header("Location: ../index.php", true, 303);
exit;
