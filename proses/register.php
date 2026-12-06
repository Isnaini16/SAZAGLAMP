<?php

require_once __DIR__ . '/../includes/auth.php';
auth_start();

require_once __DIR__ . '/../includes/koneksi.php';

// Memastikan request menggunakan method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php?page=register");
    exit;
}

// Fungsi untuk menampilkan pesan kesalahan
function registerError($message)
{
    $_SESSION['register_error'] = $message;

    header("Location: ../index.php?page=register", true, 303);
    exit;
}

// Validasi token CSRF
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['register_token']) ||
    !hash_equals($_SESSION['register_token'], $token)
) {
    registerError("Permintaan tidak valid. Silakan coba kembali.");
}

// Mengambil data dari form
$name = trim((string) ($_POST['name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$phone = trim((string) ($_POST['phone'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$confirm_password = (string) ($_POST['confirm_password'] ?? '');

// Menyimpan sementara input pengguna
// Password tidak disimpan ke session
$_SESSION['register_old'] = [
    'name' => $name,
    'email' => $email,
    'phone' => $phone
];

// Validasi input wajib
if (
    $name === '' ||
    $email === '' ||
    $password === '' ||
    $confirm_password === ''
) {
    registerError("Silakan lengkapi seluruh data yang wajib diisi.");
}

// Validasi panjang nama
if (mb_strlen($name) > 100) {
    registerError("Nama maksimal 100 karakter.");
}

// Validasi email
if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 150
) {
    registerError("Alamat email tidak valid.");
}

// Validasi nomor telepon
if (
    $phone !== '' &&
    (
        strlen($phone) > 20 ||
        !preg_match('/^[0-9+(). -]+$/', $phone)
    )
) {
    registerError("Nomor telepon tidak valid.");
}

// Validasi panjang password
if (
    strlen($password) < 8 ||
    strlen($password) > 72 ||
    strpos($password, "\0") !== false
) {
    registerError("Password harus terdiri dari 8–72 byte.");
}

// Validasi konfirmasi password
if ($password !== $confirm_password) {
    registerError("Password dan konfirmasi password tidak sama.");
}

try {

    // Memeriksa apakah email sudah terdaftar
    $sql = "SELECT id FROM users WHERE email = ?";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    $emailExists = mysqli_stmt_num_rows($stmt) > 0;

    mysqli_stmt_close($stmt);

    if ($emailExists) {
        registerError("Email sudah terdaftar. Silakan gunakan email lain.");
    }

    // Hashing password
    $hashed_password = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Nomor telepon bersifat opsional
    if ($phone === '') {
        $phone = null;
    }

    // Menyimpan akun baru ke database
    $sql = "INSERT INTO users
            (name, email, password, phone, role, is_active)
            VALUES (?, ?, ?, ?, 'user', 1)";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $name,
        $email,
        $hashed_password,
        $phone
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    // Menghapus data sementara
    unset($_SESSION['register_old']);
    unset($_SESSION['register_error']);
    unset($_SESSION['register_token']);

    // Pesan keberhasilan registrasi
    $_SESSION['register_success'] =
        "Registrasi berhasil! Silakan masuk menggunakan akunmu.";

    // Menutup koneksi database
    mysqli_close($koneksi);

    // Mengarahkan pengguna ke halaman login
    header("Location: ../index.php?page=login", true, 303);
    exit;

} catch (mysqli_sql_exception $e) {

    // Menangani email duplikat pada database
    if ($e->getCode() === 1062) {
        registerError("Email sudah terdaftar.");
    }

    // Mencatat error pada log server
    error_log($e->getMessage());

    registerError("Registrasi gagal. Silakan coba kembali.");
}
