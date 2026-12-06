<?php

require_once __DIR__ . '/../includes/auth.php';
auth_start();

require_once __DIR__ . '/../includes/koneksi.php';

// Memastikan request menggunakan method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php?page=login");
    exit;
}

// Fungsi pesan kesalahan login
function loginError($message)
{
    $_SESSION['login_error'] = $message;

    header("Location: ../index.php?page=login", true, 303);
    exit;
}

// Validasi token CSRF
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['login_token']) ||
    !hash_equals($_SESSION['login_token'], $token)
) {
    loginError("Permintaan tidak valid. Silakan coba kembali.");
}

// Mengambil data dari form login
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (!is_string($email) || !is_string($password)) {
    loginError("Input login tidak valid.");
}

$email = strtolower(trim($email));

// Menyimpan email jika login gagal
$_SESSION['login_old_email'] = $email;

// Validasi input
if ($email === '' || $password === '') {
    loginError("Email dan password wajib diisi.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 150) {
    loginError("Alamat email tidak valid.");
}

try {

    // Mencari akun berdasarkan email
    $sql = "SELECT id, branch_id, name, email, password,
                   role, is_active
            FROM users
            WHERE email = ?
            LIMIT 1";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    // Memeriksa email dan password
    if (!$user || !password_verify($password, $user['password'])) {
        loginError("Email atau password salah.");
    }

    // Memeriksa status akun
    if ((int) $user['is_active'] !== 1) {
        loginError("Akun tidak aktif. Silakan hubungi pengelola.");
    }

    // Memeriksa role pengguna
    if (!in_array($user['role'], ['user', 'admin', 'staff'], true)) {
        loginError("Hak akses akun tidak valid.");
    }

    // Login bersama untuk pelanggan, admin, dan staff.
    auth_login($user);

    mysqli_close($koneksi);

    // Mengarahkan pengguna berdasarkan role
    if ($user['role'] === 'admin') {

        header("Location: ../index.php?page=panel&role=admin&tab=dashboard", true, 303);

    } elseif ($user['role'] === 'staff') {

        header("Location: ../index.php?page=panel&role=staff&tab=dashboard", true, 303);

    } else {

        header("Location: ../index.php?page=account", true, 303);

    }

    exit;

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    loginError("Login gagal. Silakan coba kembali.");
}
