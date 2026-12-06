<?php

require_once __DIR__ . '/../includes/auth.php';
auth_start();

// Memastikan pengguna sudah login
if (
    empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'user'
) {
    header("Location: ../index.php?page=login");
    exit;
}

// Memastikan request menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php?page=account");
    exit;
}

require_once __DIR__ . '/../includes/koneksi.php';

// Mengambil ID pengguna dan reservasi
$user_id = (int) $_SESSION['user_id'];

$booking_id = filter_var(
    $_POST['booking_id'] ?? '',
    FILTER_VALIDATE_INT
);

if ($booking_id === false || $booking_id < 1) {
    header("Location: ../index.php?page=account");
    exit;
}

// Fungsi untuk menampilkan pesan kesalahan
function paymentError($message, $booking_id)
{
    $_SESSION['payment_error'] = $message;

    header(
        "Location: ../index.php?page=payment&booking=" . $booking_id,
        true,
        303
    );

    exit;
}

// Validasi token CSRF
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['payment_token']) ||
    !hash_equals($_SESSION['payment_token'], $token)
) {
    paymentError(
        "Permintaan tidak valid. Silakan coba kembali.",
        $booking_id
    );
}

// Mengambil metode pembayaran
$method = $_POST['payment_method'] ?? '';
$provider = $_POST['provider'] ?? '';

if (!is_string($method) || !is_string($provider)) {
    paymentError("Metode pembayaran tidak valid.", $booking_id);
}

// Daftar metode pembayaran yang diperbolehkan
$allowedMethods = [
    'bank_transfer' => ['bca', 'mandiri', 'bri'],
    'qris' => [''],
    'e_wallet' => ['gopay', 'dana', 'ovo']
];

// Validasi metode dan provider
if (!isset($allowedMethods[$method])) {
    paymentError("Pilih metode pembayaran yang valid.", $booking_id);
}

if (!in_array($provider, $allowedMethods[$method], true)) {
    paymentError("Pilihan pembayaran tidak valid.", $booking_id);
}

try {

    // Memastikan akun masih aktif dan berstatus user
    $sql = "SELECT id FROM users
            WHERE id = ?
            AND role = 'user'
            AND is_active = 1";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    $accountExists = mysqli_stmt_num_rows($stmt) > 0;

    mysqli_stmt_close($stmt);

    if (!$accountExists) {
        paymentError("Akun tidak aktif atau tidak valid.", $booking_id);
    }

    // Memanggil stored procedure pembayaran Dinda
    $sql = "CALL sp_confirm_dummy_payment(?, ?, ?)";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "iis",
        $booking_id,
        $user_id,
        $method
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    // Menghapus token dan pesan kesalahan
    unset($_SESSION['payment_token']);
    unset($_SESSION['payment_error']);

    // Menyimpan pesan keberhasilan
    $_SESSION['payment_success'] =
        "Pembayaran dummy berhasil! Reservasi kamu telah terkonfirmasi.";

    mysqli_close($koneksi);

    // Kembali ke halaman pembayaran
    header(
        "Location: ../index.php?page=payment&booking=" . $booking_id,
        true,
        303
    );

    exit;

} catch (mysqli_sql_exception $e) {

    // Menangani pesan validasi stored procedure
    if ($e->getCode() === 1644) {
        paymentError($e->getMessage(), $booking_id);
    }

    error_log($e->getMessage());

    paymentError(
        "Pembayaran gagal diproses. Silakan coba kembali.",
        $booking_id
    );
}
