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

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 32px 16px 40px;
            min-height: 100vh;
            background: linear-gradient(160deg, #eef2ec, #dfe7d5);
            color: #23352b;
            font-family: 'Trebuchet MS', Arial, sans-serif;
            line-height: 1.5;
        }

        .page-title {
            margin: 0 0 18px;
            text-align: center;
            font: 700 30px/1.1 Georgia, serif;
            color: #203b30;
        }

        /* Bingkai gelap seperti layar aplikasi */
        .frame {
            max-width: 430px;
            margin: 0 auto;
            padding: 22px 20px 20px;
            border-radius: 30px;
            background: #142d25;
            color: #fff;
            box-shadow: 0 24px 50px rgba(20, 45, 37, .28);
        }

        .frame-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .brand { margin: 0; font: 700 20px/1 Georgia, serif; letter-spacing: -.04em; }
        .brand span { color: #d9e6a6; }

        .status {
            padding: 4px 12px;
            border-radius: 999px;
            background: #e4edbc;
            color: #203b30;
            font-size: 12px;
            font-weight: 700;
        }

        .frame h2 { margin: 0 0 14px; font-size: 17px; }

        /* Tiket putih */
        .pass {
            position: relative;
            border-radius: 18px;
            background: #fffefa;
            color: #23352b;
        }

        .pass-top { padding: 18px 20px 16px; }

        small, .label {
            display: block;
            color: #6a7b6c;
            font-size: 11px;
        }

        .code {
            display: block;
            margin-top: 2px;
            font: 700 16px/1.3 ui-monospace, Consolas, monospace;
            overflow-wrap: anywhere;
        }

        .route {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            gap: 8px;
            margin: 16px 0 6px;
        }

        .route strong { display: block; font-size: 24px; line-height: 1.1; }
        .route .year { font-size: 12px; color: #6a7b6c; }
        .route .right { text-align: right; }

        .route-icon {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: #e9eddf;
        }

        .route-icon svg { width: 18px; height: 18px; fill: none; stroke: #203b30; stroke-width: 1.8; stroke-linejoin: round; }

        .place { margin: 0 0 14px; font-size: 12px; color: #6a7b6c; }

        .grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px 10px;
            padding-top: 14px;
            border-top: 1px solid #e3e5da;
        }

        .grid b { display: block; font-size: 14px; }
        .wide { grid-column: 1 / -1; }

        /* Garis sobek dengan lekukan di kiri-kanan */
        .cut {
            position: relative;
            height: 0;
            margin: 0 18px;
            border-top: 2px dashed #d9ded1;
        }

        .cut::before,
        .cut::after {
            content: "";
            position: absolute;
            top: -12px;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #142d25;
        }

        .cut::before { left: -30px; }
        .cut::after { right: -30px; }

        .pass-bottom {
            display: grid;
            justify-items: center;
            gap: 8px;
            padding: 18px 20px 20px;
            text-align: center;
        }

        .pass-bottom img { width: 110px; height: 110px; }

        /* Rincian pembayaran */
        .details {
            margin-top: 16px;
            padding: 16px 18px;
            border-radius: 18px;
            background: rgba(255, 255, 255, .07);
            border: 1px solid rgba(255, 255, 255, .12);
        }

        .details h3 { margin: 0 0 8px; font-size: 14px; }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 6px 0;
            border-bottom: 1px solid rgba(255, 255, 255, .1);
            font-size: 13px;
        }

        .row span:first-child { color: rgba(255, 255, 255, .7); }
        .row span:last-child { font-weight: 700; text-align: right; }

        .total {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-top: 10px;
            font-size: 13px;
        }

        .total strong { font-size: 22px; color: #e4edbc; }

        .notice {
            margin-top: 12px;
            padding: 12px 14px;
            border-radius: 14px;
            background: rgba(228, 237, 188, .12);
            color: rgba(255, 255, 255, .85);
            font-size: 12px;
        }

        .notice.warn { background: rgba(245, 233, 205, .18); }

        .actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 18px;
        }

        .print-button,
        .back-link {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            padding: 12px 14px;
            border-radius: 12px;
            font: 700 14px 'Trebuchet MS', Arial, sans-serif;
            text-decoration: none;
            cursor: pointer;
        }

        .print-button { border: 0; background: #e4edbc; color: #203b30; }
        .back-link { border: 1px solid rgba(255, 255, 255, .45); color: #fff; }

        .footer {
            margin-top: 16px;
            text-align: center;
            font-size: 11px;
            color: rgba(255, 255, 255, .55);
        }

        @media print {
            body { background: white; padding: 0; }
            .page-title, .actions { display: none; }
            .frame { box-shadow: none; }
            * { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }

    </style>

</head>

<body>

    <h1 class="page-title">Kartu menginap</h1>

    <?php
    // Tanggal besar untuk tampilan tiket (hanya format teks).
    $inParts = explode(' ', ticketDate($booking['check_in']));
    $outParts = explode(' ', ticketDate($booking['check_out']));
    ?>

    <article class="frame">

        <div class="frame-top">
            <h2 class="brand">SAZAGLAMP<span>.</span></h2>
            <span class="status"><?= ticketEscape($status) ?></span>
        </div>

        <h2>Bukti reservasi</h2>

        <div class="pass">

            <div class="pass-top">
                <small>Kode booking</small>
                <b class="code"><?= ticketEscape($booking['booking_code']) ?></b>

                <div class="route">
                    <div>
                        <small>Check-in</small>
                        <strong><?= ticketEscape(($inParts[0] ?? '') . ' ' . ($inParts[1] ?? '')) ?></strong>
                        <span class="year"><?= ticketEscape($inParts[2] ?? '') ?></span>
                    </div>
                    <span class="route-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 4 3 20h18L12 4z"/><path d="M12 4v16M9.5 20l2.5-5 2.5 5"/></svg></span>
                    <div class="right">
                        <small>Check-out</small>
                        <strong><?= ticketEscape(($outParts[0] ?? '') . ' ' . ($outParts[1] ?? '')) ?></strong>
                        <span class="year"><?= ticketEscape($outParts[2] ?? '') ?></span>
                    </div>
                </div>

                <p class="place"><?= ticketEscape($booking['branch_name']) ?> · <?= ticketEscape($booking['location']) ?></p>

                <div class="grid">
                    <div class="wide"><small>Tipe kamar</small><b><?= ticketEscape($booking['room_name']) ?></b></div>
                    <div><small>Durasi</small><b><?= ticketEscape($nights) ?> malam</b></div>
                    <div><small>Unit</small><b><?= ticketEscape($booking['quantity']) ?></b></div>
                    <div><small>Tamu</small><b><?= ticketEscape($booking['guest_count']) ?> orang</b></div>
                    <div class="wide"><small>Nama pemesan</small><b><?= ticketEscape($booking['contact_name']) ?></b></div>
                </div>
            </div>

            <div class="cut" aria-hidden="true"></div>

            <div class="pass-bottom">
                <img src="../assets/img/qr-card.png" alt="Ilustrasi QR kartu menginap">
                <small>Tunjukkan kode booking kepada staff saat check-in</small>
            </div>

        </div>

        <section class="details">
            <h3>Rincian pembayaran</h3>
            <div class="row"><span>Tarif per malam</span><span><?= ticketRupiah($booking['price_per_night']) ?></span></div>
            <div class="row"><span>Subtotal kamar</span><span><?= ticketRupiah($booking['subtotal']) ?></span></div>
            <div class="row"><span>Asuransi</span><span><?= ticketRupiah($booking['insurance_fee']) ?></span></div>
            <div class="row"><span>Metode pembayaran</span><span><?= ticketEscape($paymentMethod) ?></span></div>
            <div class="row"><span>Waktu pembayaran</span><span><?= ticketEscape($booking['paid_at']) ?> WIB</span></div>
            <div class="total"><span>Total pembayaran</span><strong><?= ticketRupiah($booking['total_amount']) ?></strong></div>
        </section>

        <?php if ($booking['cancellation_status'] === 'pending'): ?>
            <div class="notice warn">
                Reservasi ini memiliki pengajuan pembatalan yang masih menunggu persetujuan pengelola.
            </div>
        <?php endif; ?>

        <div class="notice">
            Simpan bukti reservasi ini dan tunjukkan kode booking kepada staff saat check-in.
            Dokumen ini merupakan bukti reservasi simulasi. Tidak ada transaksi uang sungguhan.
            Status reservasi terbaru harus diperiksa kembali melalui website SAZAGLAMP.
        </div>

        <div class="actions">
            <button class="print-button" type="button" onclick="window.print()">↓ Cetak / Simpan PDF</button>
            <a class="back-link" href="../index.php?page=account">Kembali ke akun</a>
        </div>

        <p class="footer">SAZAGLAMP · Prototipe tugas Pemrograman Web</p>

    </article>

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
