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
    header("Location: ../index.php?page=booking");
    exit;
}

require_once __DIR__ . '/../includes/koneksi.php';

// Fungsi untuk menangani kesalahan reservasi
function bookingError($message)
{
    $_SESSION['booking_error'] = $message;

    header("Location: ../index.php?page=booking", true, 303);
    exit;
}

// Validasi token CSRF
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['booking_token']) ||
    !hash_equals($_SESSION['booking_token'], $token)
) {
    bookingError("Permintaan tidak valid. Silakan coba kembali.");
}

// Fungsi mengambil input form
function bookingInput($name)
{
    $value = $_POST[$name] ?? '';

    return is_string($value) ? trim($value) : '';
}

// Mengambil data pengguna dari session
$user_id = (int) $_SESSION['user_id'];

// Mengambil data reservasi
$room_type_id = filter_var(
    bookingInput('room_type_id'),
    FILTER_VALIDATE_INT
);

$check_in = bookingInput('check_in');
$check_out = bookingInput('check_out');

$quantity = filter_var(
    bookingInput('quantity'),
    FILTER_VALIDATE_INT
);

$guest_count = filter_var(
    bookingInput('guest_count'),
    FILTER_VALIDATE_INT
);

$contact_name = bookingInput('contact_name');
$contact_email = bookingInput('contact_email');
$contact_phone = bookingInput('contact_phone');

$plan = bookingInput('insurance_plan_id');

// Menyimpan input jika reservasi gagal
$_SESSION['booking_old'] = [
    'room_type_id' => bookingInput('room_type_id'),
    'check_in' => $check_in,
    'check_out' => $check_out,
    'quantity' => bookingInput('quantity'),
    'guest_count' => bookingInput('guest_count'),
    'contact_name' => $contact_name,
    'contact_email' => $contact_email,
    'contact_phone' => $contact_phone,
    'insurance_plan_id' => $plan
];

// Validasi pilihan asuransi
if ($plan !== '' && $plan !== '1') {
    bookingError("Pilihan asuransi tidak valid.");
}

$insurance_plan_id = $plan === '1' ? 1 : null;

// Validasi kamar
if ($room_type_id === false || $room_type_id < 1) {
    bookingError("Silakan pilih tipe kamar.");
}

// Validasi tanggal
$start = DateTimeImmutable::createFromFormat('!Y-m-d', $check_in);
$end = DateTimeImmutable::createFromFormat('!Y-m-d', $check_out);

if (
    !$start ||
    !$end ||
    $start->format('Y-m-d') !== $check_in ||
    $end->format('Y-m-d') !== $check_out
) {
    bookingError("Tanggal reservasi tidak valid.");
}

if ($check_in < date('Y-m-d')) {
    bookingError("Tanggal check-in tidak boleh sebelum hari ini.");
}

if ($check_out <= $check_in) {
    bookingError("Check-out harus setelah tanggal check-in.");
}

$duration = $start->diff($end)->days;

if ($duration > 90) {
    bookingError("Durasi menginap maksimal 90 malam.");
}

// Validasi jumlah unit
if (
    $quantity === false ||
    $quantity < 1 ||
    $quantity > 2147483647
) {
    bookingError("Jumlah unit tidak valid.");
}

// Validasi jumlah tamu
if (
    $guest_count === false ||
    $guest_count < 1 ||
    $guest_count > 2147483647
) {
    bookingError("Jumlah tamu tidak valid.");
}

// Validasi nama pemesan
if (
    $contact_name === '' ||
    mb_strlen($contact_name) > 100
) {
    bookingError("Nama pemesan tidak valid.");
}

// Validasi email
if (
    !filter_var($contact_email, FILTER_VALIDATE_EMAIL) ||
    strlen($contact_email) > 150
) {
    bookingError("Email pemesan tidak valid.");
}

// Validasi nomor telepon
if (
    $contact_phone === '' ||
    strlen($contact_phone) > 20 ||
    !preg_match('/^[0-9+(). -]+$/', $contact_phone) ||
    !preg_match('/[0-9]/', $contact_phone)
) {
    bookingError("Nomor telepon pemesan tidak valid.");
}

try {

    // Memanggil stored procedure buatan Dinda
    $sql = "CALL sp_create_booking(
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
    )";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "iiissiisss",
        $user_id,
        $room_type_id,
        $insurance_plan_id,
        $check_in,
        $check_out,
        $quantity,
        $guest_count,
        $contact_name,
        $contact_email,
        $contact_phone
    );

    mysqli_stmt_execute($stmt);

    // Mengambil hasil stored procedure
    $result = mysqli_stmt_get_result($stmt);
    $booking = $result ? mysqli_fetch_assoc($result) : null;

    if ($result) {
        mysqli_free_result($result);
    }

    // Membersihkan result set tambahan
    while (mysqli_stmt_more_results($stmt)) {
        if (!mysqli_stmt_next_result($stmt)) {
            break;
        }

        $extra = mysqli_stmt_get_result($stmt);

        if ($extra) {
            mysqli_free_result($extra);
        }
    }

    mysqli_stmt_close($stmt);

    if (!$booking || empty($booking['booking_id'])) {
        bookingError("Hasil reservasi tidak dapat dibaca. Periksa data booking sebelum mencoba kembali.");
    }

    // Mengambil ID booking yang baru dibuat
    $booking_id = (int) $booking['booking_id'];

    // Menghapus data sementara
    unset($_SESSION['booking_old']);
    unset($_SESSION['booking_error']);
    unset($_SESSION['booking_token']);

    // Pesan berhasil
    $_SESSION['booking_success'] =
        "Reservasi berhasil dibuat. Silakan lanjutkan pembayaran.";

    mysqli_close($koneksi);

    // Mengarahkan ke pembayaran milik user
    header(
        "Location: ../index.php?page=payment&booking=" . $booking_id,
        true,
        303
    );

    exit;

} catch (mysqli_sql_exception $e) {

    // Menampilkan pesan validasi dari stored procedure
    if ($e->getCode() === 1644) {
        bookingError($e->getMessage());
    }

    error_log($e->getMessage());

    bookingError("Reservasi gagal diproses. Silakan coba kembali.");
}
