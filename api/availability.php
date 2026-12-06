<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

date_default_timezone_set('Asia/Jakarta');

// Fungsi untuk mengirim respons JSON
function availabilityResponse($status, $data)
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );

    exit;
}

// Memastikan request menggunakan GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {

    header('Allow: GET');

    availabilityResponse(405, [
        'success' => false,
        'message' => 'Method tidak diizinkan.'
    ]);
}

require_once __DIR__ . '/../includes/koneksi.php';

// Mengambil parameter kamar
$room_type_id = filter_var(
    $_GET['room_type_id'] ?? '',
    FILTER_VALIDATE_INT
);

// Mengambil parameter tanggal
$check_in = $_GET['check_in'] ?? '';
$check_out = $_GET['check_out'] ?? '';

// Validasi ID kamar
if ($room_type_id === false || $room_type_id < 1) {

    availabilityResponse(400, [
        'success' => false,
        'message' => 'ID tipe kamar tidak valid.'
    ]);
}

// Validasi tipe input tanggal
if (!is_string($check_in) || !is_string($check_out)) {

    availabilityResponse(400, [
        'success' => false,
        'message' => 'Tanggal reservasi tidak valid.'
    ]);
}

// Validasi format tanggal
$start = DateTimeImmutable::createFromFormat(
    '!Y-m-d',
    $check_in
);

$end = DateTimeImmutable::createFromFormat(
    '!Y-m-d',
    $check_out
);

if (
    !$start ||
    !$end ||
    $start->format('Y-m-d') !== $check_in ||
    $end->format('Y-m-d') !== $check_out
) {

    availabilityResponse(400, [
        'success' => false,
        'message' => 'Format tanggal tidak valid.'
    ]);
}

// Check-in tidak boleh sebelum hari ini
if ($check_in < date('Y-m-d')) {

    availabilityResponse(400, [
        'success' => false,
        'message' => 'Check-in tidak boleh sebelum hari ini.'
    ]);
}

// Check-out harus setelah check-in
if ($check_out <= $check_in) {

    availabilityResponse(400, [
        'success' => false,
        'message' => 'Check-out harus setelah check-in.'
    ]);
}

// Menghitung durasi menginap
$nights = $start->diff($end)->days;

if ($nights > 90) {

    availabilityResponse(400, [
        'success' => false,
        'message' => 'Durasi menginap maksimal 90 malam.'
    ]);
}

try {

    // Mengambil informasi tipe kamar aktif
    $sql = "SELECT
                rt.id,
                rt.name,
                rt.total_stock,
                rt.capacity,
                rt.price_per_night,
                b.name AS branch_name
            FROM room_types rt
            INNER JOIN branches b
                ON rt.branch_id = b.id
            WHERE rt.id = ?
            AND rt.is_active = 1
            AND b.is_active = 1
            LIMIT 1";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $room_type_id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $room = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    // Memastikan tipe kamar ditemukan
    if (!$room) {

        availabilityResponse(404, [
            'success' => false,
            'message' => 'Tipe kamar tidak ditemukan.'
        ]);
    }

    $totalStock = (int) $room['total_stock'];

    // Mengambil reservasi yang bertumpang tindih
    // dengan periode yang dipilih
    $sql = "SELECT
                check_in,
                check_out,
                quantity
            FROM bookings
            WHERE room_type_id = ?
            AND check_in < ?
            AND check_out > ?
            AND (
                status IN (
                    'confirmed',
                    'checked_in'
                )
                OR (
                    status = 'pending_payment'
                    AND expires_at > NOW()
                )
            )";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $room_type_id,
        $check_out,
        $check_in
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $bookings = mysqli_fetch_all(
        $result,
        MYSQLI_ASSOC
    );

    mysqli_stmt_close($stmt);

    // Menentukan ketersediaan minimum
    $availableStock = $totalStock;

    $dailyAvailability = [];

    // Memeriksa stok pada setiap malam menginap
    for (
        $date = $start;
        $date < $end;
        $date = $date->modify('+1 day')
    ) {

        $currentDate = $date->format('Y-m-d');

        $bookedStock = 0;

        foreach ($bookings as $booking) {

            if (
                $booking['check_in'] <= $currentDate &&
                $booking['check_out'] > $currentDate
            ) {

                $bookedStock +=
                    (int) $booking['quantity'];
            }
        }

        // Menghitung sisa kamar pada tanggal tersebut
        $remainingStock = max(
            0,
            $totalStock - $bookedStock
        );

        // Mengambil sisa stok terkecil
        $availableStock = min(
            $availableStock,
            $remainingStock
        );

        $dailyAvailability[] = [
            'date' => $currentDate,
            'booked_units' => $bookedStock,
            'available_units' => $remainingStock
        ];
    }

    mysqli_close($koneksi);

    // Mengirim hasil dalam format JSON
    availabilityResponse(200, [
        'success' => true,

        'message' => $availableStock > 0
            ? 'Kamar tersedia.'
            : 'Kamar tidak tersedia pada tanggal tersebut.',

        'data' => [
            'room_type_id' => (int) $room['id'],
            'room_name' => $room['name'],
            'branch_name' => $room['branch_name'],
            'check_in' => $check_in,
            'check_out' => $check_out,
            'nights' => $nights,
            'capacity_per_unit' => (int) $room['capacity'],
            'price_per_night' => (float) $room['price_per_night'],
            'total_stock' => $totalStock,
            'available_stock' => $availableStock,
            'is_available' => $availableStock > 0,
            'daily_availability' => $dailyAvailability
        ]
    ]);

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    availabilityResponse(500, [
        'success' => false,
        'message' => 'Gagal memeriksa ketersediaan kamar.'
    ]);
}
