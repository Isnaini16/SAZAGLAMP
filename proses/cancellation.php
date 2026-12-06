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

// Fungsi pesan kesalahan
function cancellationError($message, $booking_id)
{
    $_SESSION['cancellation_error'] = $message;

    header(
        "Location: ../index.php?page=account&section=cancel&booking=" .
        $booking_id . "#pembatalan",
        true,
        303
    );

    exit;
}

// Validasi token CSRF
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['cancellation_token']) ||
    !hash_equals($_SESSION['cancellation_token'], $token)
) {
    cancellationError(
        "Permintaan tidak valid. Silakan coba kembali.",
        $booking_id
    );
}

// Mengambil alasan pembatalan
$reason = $_POST['reason'] ?? '';

if (!is_string($reason)) {
    cancellationError("Alasan pembatalan tidak valid.", $booking_id);
}

$reason = trim($reason);

// Validasi alasan pembatalan
if ($reason === '') {
    cancellationError(
        "Alasan pembatalan wajib diisi.",
        $booking_id
    );
}

if (mb_strlen($reason, 'UTF-8') > 1000) {
    cancellationError(
        "Alasan pembatalan maksimal 1000 karakter.",
        $booking_id
    );
}

try {

    // Memastikan akun masih aktif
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
        cancellationError(
            "Akun tidak aktif atau tidak valid.",
            $booking_id
        );
    }

    // Memanggil stored procedure pembatalan Dinda
    $sql = "CALL sp_request_cancellation(?, ?, ?)";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "iis",
        $booking_id,
        $user_id,
        $reason
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    // Menghapus token dan pesan sebelumnya
    unset($_SESSION['cancellation_token']);
    unset($_SESSION['cancellation_error']);

    // Menampilkan pesan keberhasilan
    $_SESSION['cancellation_success'] =
        "Pengajuan pembatalan berhasil dikirim. Silakan tunggu persetujuan pengelola.";

    mysqli_close($koneksi);

    // Kembali ke halaman akun
    header(
        "Location: ../index.php?page=account#pembatalan",
        true,
        303
    );

    exit;

} catch (mysqli_sql_exception $e) {

    // Mencegah pengajuan pembatalan ganda
    if ($e->getCode() === 1062) {
        cancellationError(
            "Reservasi ini sudah memiliki pengajuan pembatalan.",
            $booking_id
        );
    }

    // Menampilkan pesan validasi stored procedure
    if ($e->getCode() === 1644) {
        cancellationError(
            $e->getMessage(),
            $booking_id
        );
    }

    error_log($e->getMessage());

    cancellationError(
        "Pengajuan pembatalan gagal. Silakan coba kembali.",
        $booking_id
    );
}
