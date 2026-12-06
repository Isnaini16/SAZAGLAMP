<?php

require_once __DIR__ . '/../includes/auth.php';
auth_start();

date_default_timezone_set('Asia/Jakarta');

// Memastikan pengguna sudah login
if (
    empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'user'
) {
    header("Location: ../index.php?page=login");
    exit;
}

// Memastikan request menggunakan GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit('Method tidak diizinkan.');
}

require_once __DIR__ . '/../includes/koneksi.php';

// Mengambil ID pengguna dan booking
$user_id = (int) $_SESSION['user_id'];

$booking_id = filter_var(
    $_GET['booking'] ?? '',
    FILTER_VALIDATE_INT
);

if ($booking_id === false || $booking_id < 1) {
    http_response_code(400);
    exit('ID reservasi tidak valid.');
}

// Fungsi keamanan output HTML
function ticketEscape($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Fungsi format rupiah
function ticketRupiah($value)
{
    return 'Rp' . number_format(
        (float) $value,
        0,
        ',',
        '.'
    );
}

// Fungsi format tanggal
function ticketDate($date)
{
    $months = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
    ];

    $dateObject = new DateTimeImmutable($date);

    return $dateObject->format('j') . ' ' .
        $months[(int) $dateObject->format('n')] . ' ' .
        $dateObject->format('Y');
}

try {

    // Mengambil reservasi yang sudah dibayar
    // dan dimiliki oleh pengguna yang sedang login

    $sql = "SELECT
                b.*,
                rt.name AS room_name,
                br.name AS branch_name,
                br.location,
                p.payment_method,
                p.paid_at,
                cr.status AS cancellation_status
            FROM bookings b

            INNER JOIN room_types rt
                ON b.room_type_id = rt.id

            INNER JOIN branches br
                ON rt.branch_id = br.id

            INNER JOIN payments p
                ON b.id = p.booking_id

            INNER JOIN users u
                ON b.user_id = u.id

            LEFT JOIN cancellation_requests cr
                ON b.id = cr.booking_id

            WHERE b.id = ?
            AND b.user_id = ?
            AND u.role = 'user'
            AND u.is_active = 1
            AND p.status = 'paid'
            AND b.status IN (
                'confirmed',
                'checked_in',
                'completed'
            )
            LIMIT 1";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $booking_id,
        $user_id
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $booking = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    mysqli_close($koneksi);

    // Mencegah akses booking milik pengguna lain
    if (!$booking) {

        http_response_code(404);

        exit(
            'Bukti reservasi tidak ditemukan atau tidak tersedia.'
        );
    }

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    http_response_code(500);

    exit('Gagal mengambil bukti reservasi.');
}

// Menghitung jumlah malam
$start = new DateTimeImmutable($booking['check_in']);
$end = new DateTimeImmutable($booking['check_out']);

$nights = $start->diff($end)->days;

// Menentukan label status
$statusLabels = [
    'confirmed' => 'Terkonfirmasi',
    'checked_in' => 'Check-in',
    'completed' => 'Selesai'
];

$status = $statusLabels[$booking['status']];

// Menentukan label metode pembayaran
$paymentLabels = [
    'bank_transfer' => 'Transfer Bank',
    'qris' => 'QRIS',
    'e_wallet' => 'E-Wallet',
    'dummy' => 'Pembayaran Dummy'
];

$paymentMethod =
    $paymentLabels[$booking['payment_method']]
    ?? $booking['payment_method'];

// Menyiapkan isi dokumen HTML
ob_start();

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Bukti Reservasi SAZAGLAMP</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 16px;
            background: #F2F3EA;
            color: #233D30;
            font-family: Arial, sans-serif;
            line-height: 1.6;
        }

        .ticket {
            max-width: 760px;
            margin: 0 auto;
            background: #FFFEFA;
            border: 1px solid #D9DED1;
            border-radius: 16px;
            overflow: hidden;
        }

        .header {
            background: #233D30;
            color: white;
            padding: 30px;
        }

        .brand {
            margin: 0;
            font-family: Georgia, serif;
            font-size: 34px;
        }

        .header p {
            margin: 5px 0 0;
            font-size: 12px;
            letter-spacing: 2px;
        }

        .content {
            padding: 30px;
        }

        h1 {
            font-family: Georgia, serif;
            font-size: 32px;
            font-weight: normal;
            margin: 0 0 16px;
        }

        .badge {
            display: inline-block;
            background: #E2EDDF;
            color: #346448;
            border-radius: 20px;
            padding: 5px 14px;
            font-size: 13px;
            font-weight: bold;
        }

        .booking-code {
            overflow-wrap: anywhere;
            font-family: monospace;
            font-size: 14px;
            color: #233D30;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        td {
            padding: 12px 0;
            border-bottom: 1px solid #E3E5DA;
            vertical-align: top;
        }

        td:first-child {
            color: #687166;
            width: 42%;
            padding-right: 12px;
        }

        td:last-child {
            font-weight: bold;
            text-align: right;
        }

        .total {
            padding: 20px;
            background: #EDF1E7;
            margin-top: 24px;
            border-radius: 10px;
        }

        .total strong {
            display: block;
            font-size: 28px;
        }

        .notice {
            background: #EDF1E7;
            border-left: 3px solid #78906C;
            padding: 15px;
            margin-top: 20px;
            font-size: 13px;
        }

        .footer {
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #687166;
            border-top: 1px solid #E3E5DA;
        }

        .print-button {
            display: block;
            margin: 25px auto;
            padding: 13px 24px;
            border: 0;
            border-radius: 8px;
            background: #233D30;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        @media print {

            body {
                background: white;
                padding: 0;
            }

            .ticket {
                border: 0;
                border-radius: 0;
            }

            .print-button {
                display: none;
            }

            tr {
                break-inside: avoid;
            }

            * {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }

    </style>

</head>

<body>

    <article class="ticket">

        <header class="header">

            <h2 class="brand">SAZAGLAMP.</h2>

            <p>GLAMPING DI JAWA TENGAH</p>

        </header>

        <div class="content">

            <h1>Bukti reservasi.</h1>

            <span class="badge">
                <?= ticketEscape($status) ?>
            </span>

            <p>Kode booking</p>

            <b class="booking-code">
                <?= ticketEscape($booking['booking_code']) ?>
            </b>

            <table>

                <tr>
                    <td>Nama pemesan</td>
                    <td><?= ticketEscape($booking['contact_name']) ?></td>
                </tr>

                <tr>
                    <td>Destinasi</td>
                    <td><?= ticketEscape($booking['branch_name']) ?></td>
                </tr>

                <tr>
                    <td>Lokasi</td>
                    <td><?= ticketEscape($booking['location']) ?></td>
                </tr>

                <tr>
                    <td>Tipe kamar</td>
                    <td><?= ticketEscape($booking['room_name']) ?></td>
                </tr>

                <tr>
                    <td>Check-in</td>
                    <td><?= ticketEscape(ticketDate($booking['check_in'])) ?></td>
                </tr>

                <tr>
                    <td>Check-out</td>
                    <td><?= ticketEscape(ticketDate($booking['check_out'])) ?></td>
                </tr>

                <tr>
                    <td>Durasi menginap</td>
                    <td><?= ticketEscape($nights) ?> malam</td>
                </tr>

                <tr>
                    <td>Jumlah unit</td>
                    <td><?= ticketEscape($booking['quantity']) ?> unit</td>
                </tr>

                <tr>
                    <td>Jumlah tamu</td>
                    <td><?= ticketEscape($booking['guest_count']) ?> orang</td>
                </tr>

                <tr>
                    <td>Tarif per malam</td>
                    <td><?= ticketRupiah($booking['price_per_night']) ?></td>
                </tr>

                <tr>
                    <td>Subtotal kamar</td>
                    <td><?= ticketRupiah($booking['subtotal']) ?></td>
                </tr>

                <tr>
                    <td>Asuransi</td>
                    <td><?= ticketRupiah($booking['insurance_fee']) ?></td>
                </tr>

                <tr>
                    <td>Metode pembayaran</td>
                    <td><?= ticketEscape($paymentMethod) ?></td>
                </tr>

                <tr>
                    <td>Waktu pembayaran</td>
                    <td><?= ticketEscape($booking['paid_at']) ?> WIB</td>
                </tr>

            </table>

            <div class="total">

                Total pembayaran

                <strong>
                    <?= ticketRupiah($booking['total_amount']) ?>
                </strong>

            </div>

            <?php if ($booking['cancellation_status'] === 'pending'): ?>

                <div class="notice">

                    Reservasi ini memiliki pengajuan pembatalan
                    yang masih menunggu persetujuan pengelola.

                </div>

            <?php endif; ?>

            <div class="notice">

                Simpan bukti reservasi ini dan tunjukkan kode
                booking kepada staff saat check-in.

                <br><br>

                Dokumen ini merupakan bukti reservasi simulasi.
                Tidak ada transaksi uang sungguhan.

                <br><br>

                Status reservasi terbaru harus diperiksa kembali
                melalui website SAZAGLAMP.

            </div>

        </div>

        <footer class="footer">

            SAZAGLAMP &middot; Prototipe tugas Pemrograman Web

        </footer>

    </article>

    <button
        class="print-button"
        type="button"
        onclick="window.print()"
    >
        Cetak / Simpan sebagai PDF
    </button>

</body>

</html>

<?php

// Mengambil isi dokumen dari output buffer
$document = ob_get_clean();

// Menentukan nama file
$filename = 'SAZAGLAMP-Booking-' . $booking_id . '.html';

// Mengirim header download
header('Content-Type: text/html; charset=UTF-8');

header(
    'Content-Disposition: attachment; filename="' .
    $filename . '"'
);

header('Cache-Control: no-store');

header('X-Content-Type-Options: nosniff');

// File handling menggunakan PHP output stream
$file = fopen('php://output', 'wb');

fwrite($file, $document);

fclose($file);

exit;
