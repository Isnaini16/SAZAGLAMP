<?php

require_once __DIR__ . '/../includes/auth.php';
auth_start();

// Memastikan pengguna sudah login
if (empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'user') {

    header("Location: ../index.php?page=login");
    exit;
}

// Memastikan request menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php?page=account");
    exit;
}

require_once __DIR__ . '/../includes/koneksi.php';

// Fungsi pesan kesalahan
function profileError($message)
{
    $_SESSION['profile_error'] = $message;

    header("Location: ../index.php?page=account", true, 303);
    exit;
}

// Validasi token CSRF
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['profile_token']) ||
    !hash_equals($_SESSION['profile_token'], $token)
) {
    profileError("Permintaan tidak valid. Silakan coba kembali.");
}

// Mengambil ID pengguna dari session
$user_id = (int) $_SESSION['user_id'];

// Mengambil data dari form
$name = $_POST['name'] ?? '';
$phone = $_POST['phone'] ?? '';
$address = $_POST['address'] ?? '';

if (
    !is_string($name) ||
    !is_string($phone) ||
    !is_string($address)
) {
    profileError("Data profil tidak valid.");
}

$name = trim($name);
$phone = trim($phone);
$address = trim($address);

// Validasi nama lengkap
if ($name === '') {
    profileError("Nama lengkap wajib diisi.");
}

if (mb_strlen($name) > 100) {
    profileError("Nama maksimal 100 karakter.");
}

// Validasi nomor telepon
if (
    $phone !== '' &&
    (
        strlen($phone) > 20 ||
        !preg_match('/^[0-9+(). -]+$/', $phone)
    )
) {
    profileError("Nomor telepon tidak valid.");
}

// Validasi alamat
if (mb_strlen($address) > 1000) {
    profileError("Alamat maksimal 1000 karakter.");
}

// Kolom opsional
$phone = $phone === '' ? null : $phone;
$address = $address === '' ? null : $address;

try {

    // Memastikan akun masih aktif
    $sql = "SELECT id FROM users
            WHERE id = ? AND role = 'user'
            AND is_active = 1";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    $accountExists = mysqli_stmt_num_rows($stmt) > 0;

    mysqli_stmt_close($stmt);

    if (!$accountExists) {
        profileError("Akun tidak ditemukan atau tidak aktif.");
    }

    // Memperbarui data profil pengguna
    $sql = "UPDATE users
            SET name = ?,
                phone = ?,
                address = ?
            WHERE id = ?
            AND role = 'user'
            AND is_active = 1";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "sssi",
        $name,
        $phone,
        $address,
        $user_id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Memperbarui nama pada session
    $_SESSION['user_name'] = $name;

    // Pesan keberhasilan
    $_SESSION['profile_success'] =
        "Data profil berhasil diperbarui.";

    unset($_SESSION['profile_error']);
    unset($_SESSION['profile_token']);

    mysqli_close($koneksi);

    // Kembali ke halaman akun
    header("Location: ../index.php?page=account", true, 303);
    exit;

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    profileError("Profil gagal diperbarui. Silakan coba kembali.");
}
