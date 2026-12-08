<?php
require_once __DIR__ . '/../../includes/koneksi.php';

// Membuat token keamanan form
if (empty($_SESSION['track_token'])) {
    $_SESSION['track_token'] = bin2hex(random_bytes(32));
}

$booking = null;
$error = '';
$bookingCode = '';
$confirmed = false;
$isExpired = false;
$checklists = [];
$checklistError = false;

// Pencarian melalui form cek booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['track_token'], $token)
    ) {

        $error = 'Permintaan tidak valid. Silakan coba kembali.';

    } else {

        $code = $_POST['booking_code'] ?? '';
        $contact = $_POST['contact'] ?? '';

        $bookingCode = is_string($code) ? trim($code) : '';
        $contact = is_string($contact) ? trim($contact) : '';

        if (
            $bookingCode === '' ||
            $contact === '' ||
            strlen($bookingCode) > 40 ||
            strlen($contact) > 150
        ) {

            $error = 'Masukkan kode booking dan kontak yang valid.';

        } else {

            // Mencocokkan kode booking dan kontak pemesan
            $sql = "SELECT b.*, rt.name AS room_name,
                    CASE
                        WHEN b.status = 'pending_payment'
                        AND (b.expires_at IS NULL OR b.expires_at <= NOW())
                        THEN 1
                        ELSE 0
                    END AS is_expired
                    FROM bookings b
                    INNER JOIN room_types rt
                        ON b.room_type_id = rt.id
                    WHERE b.booking_code = ?
                    AND (
                        b.contact_email = ?
                        OR b.contact_phone = ?
                    )
                    LIMIT 1";

            $stmt = mysqli_prepare($koneksi, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "sss",
                $bookingCode,
                $contact,
                $contact
            );

            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $booking = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (!$booking) {
                $error = 'Reservasi tidak ditemukan. Periksa kembali kode booking dan kontak pemesan.';
            }
        }
    }

// Membuka kartu menginap dari riwayat akun
} elseif (query('booking') !== '') {

    $booking_id = filter_var(
        query('booking'),
        FILTER_VALIDATE_INT
    );

    if (
        empty($currentUser) ||
        $currentUser['role'] !== 'user' ||
        $booking_id === false ||
        $booking_id < 1
    ) {

        $error = 'Silakan cari reservasi menggunakan kode booking dan kontak pemesan.';

    } else {

        $user_id = (int) $currentUser['id'];

        // Membatasi akses berdasarkan pemilik reservasi
        $sql = "SELECT b.*, rt.name AS room_name,
                CASE
                    WHEN b.status = 'pending_payment'
                    AND (b.expires_at IS NULL OR b.expires_at <= NOW())
                    THEN 1
                    ELSE 0
                END AS is_expired
                FROM bookings b
                INNER JOIN room_types rt
                    ON b.room_type_id = rt.id
                WHERE b.id = ?
                AND b.user_id = ?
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

        if (!$booking) {
            $error = 'Reservasi tidak ditemukan.';
        }
    }
}

// Mengatur status berdasarkan data booking asli
if ($booking) {

    $bookingCode = $booking['booking_code'];

    $confirmed = in_array(
        $booking['status'],
        ['confirmed', 'checked_in', 'completed'],
        true
    );

    $isExpired = (int) $booking['is_expired'] === 1;

    $bookingRooms = [
        [
            'id' => (int) $booking['room_type_id'],
            'name' => $booking['room_name']
        ]
    ];

    // Mengambil checklist serah terima
    if ($confirmed) {

        try {

            $sql = "SELECT sc.*
                    FROM stay_checklists sc
                    INNER JOIN stays s
                        ON sc.stay_id = s.id
                    WHERE s.booking_id = ?";

            $stmt = mysqli_prepare($koneksi, $sql);

            $booking_id = (int) $booking['id'];

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $booking_id
            );

            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            $checklists = mysqli_fetch_all(
                $result,
                MYSQLI_ASSOC
            );

            mysqli_stmt_close($stmt);

        } catch (mysqli_sql_exception $e) {

            error_log($e->getMessage());
            $checklistError = true;
        }
    }
}

?>

<div class="cb-page">
<div class="cb-inner">

    <form method="post" action="<?= e(url('track')) ?>" class="cb-card stack" id="track-form">

        <div class="cb-title">
            <h1>Cek booking</h1>
            <p>Masukkan kode booking serta email atau nomor telepon yang kamu gunakan saat memesan.</p>
        </div>

        <?php if ($error !== ''): ?>

            <div role="alert" style="background: #F3E2DF; color: #A34545; padding: 12px 16px; border-radius: 8px;">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['track_token']) ?>">

        <label class="cb-field cb-code">Kode booking<input name="booking_code" maxlength="40" autocomplete="off" required placeholder="GLP-…" value="<?= e($bookingCode) ?>"></label>

        <label class="cb-field cb-contact">Email atau nomor telepon<input name="contact" maxlength="150" required></label>

        <button class="cb-submit" type="submit">
            Cek status booking <span aria-hidden="true">→</span>
        </button>

        <?php if (!$booking): ?>
            <p class="cb-note">Kartu menginap dan checklist serah terima tersedia ketika reservasi sudah terkonfirmasi.</p>
        <?php endif; ?>

    </form>

    <?php if ($booking): ?>
    <section class="cb-result stack">

        <p class="eyebrow"><span></span> Status booking</p>

        <?php if ($booking): ?>

            <div>

                <?php if ($isExpired): ?>

                    <span class="badge cancelled">Kedaluwarsa</span>

                <?php else: ?>

                    <?php status_badge($booking['status']); ?>

                <?php endif; ?>

            </div>

            <?php if ($confirmed): ?>

                <h2>Kartu menginap</h2>

                <div class="stay-card">

                    <?php booking_details($booking, $bookingRooms); ?>

                    <img src="assets/img/qr-card.png" width="98" height="98" alt="Ilustrasi QR kartu menginap">

                </div>

                <small>QR kartu menginap merupakan ilustrasi untuk simulasi.</small>

                <h3>Checklist serah terima</h3>

                <?php if ($checklistError): ?>

                    <p class="notice">
                        Data checklist belum dapat dimuat.
                    </p>

                <?php elseif (!empty($checklists)): ?>

                    <?php foreach (['check_in' => 'Check-in', 'check_out' => 'Check-out'] as $stage => $stageLabel): ?>

                        <h4><?= e($stageLabel) ?></h4>

                        <ul>

                            <?php
                            $stageItems = array_filter(
                                $checklists,
                                function ($item) use ($stage) {
                                    return $item['stage'] === $stage;
                                }
                            );
                            ?>

                            <?php if (empty($stageItems)): ?>

                                <li>Belum ada hasil pemeriksaan.</li>

                            <?php endif; ?>

                            <?php foreach ($stageItems as $item): ?>

                                <li>
                                    <?= e($item['item_name']) ?>
                                    —
                                    <?= (int) $item['is_checked'] === 1
                                        ? 'Sudah diperiksa'
                                        : 'Belum diperiksa' ?>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p>Daftar pemeriksaan yang akan dilakukan oleh staff saat check-in dan check-out.</p>

                    <ul>

                        <?php foreach (array_merge(...array_values(checklist_items())) as $item): ?>

                            <li><?= e($item) ?></li>

                        <?php endforeach; ?>

                    </ul>

                    <small>Belum ada hasil pemeriksaan dari staff.</small>

                <?php endif; ?>

            <?php elseif ($isExpired): ?>

                <h2>Waktu pembayaran habis.</h2>

                <p>Batas pembayaran reservasi ini telah berakhir. Silakan buat reservasi baru.</p>

                <a class="button outline" href="<?= e(url('booking', ['room' => $booking['room_type_id']])) ?>">
                    Pesan kembali
                </a>

            <?php elseif ($booking['status'] === 'pending_payment'): ?>

                <h2>Menunggu pembayaran.</h2>

                <?php booking_details($booking, $bookingRooms); ?>

                <p>Kartu menginap tersedia setelah pembayaran berhasil.</p>

                <?php if (
                    !empty($currentUser) &&
                    $currentUser['role'] === 'user' &&
                    (int) $currentUser['id'] === (int) $booking['user_id']
                ): ?>

                    <a class="button full" href="<?= e(url('payment', ['booking' => $booking['id']])) ?>">
                        Lanjutkan pembayaran
                    </a>

                <?php endif; ?>

            <?php elseif ($booking['status'] === 'cancelled'): ?>

                <h2>Reservasi dibatalkan.</h2>

                <?php booking_details($booking, $bookingRooms); ?>

                <p>Kartu menginap tidak berlaku untuk reservasi yang dibatalkan.</p>

            <?php else: ?>

                <h2>Status reservasi</h2>

                <?php booking_details($booking, $bookingRooms); ?>

            <?php endif; ?>

        <?php else: ?>

            <h2>Kartu menginap</h2>

            <p>Kartu dan checklist serah terima tersedia ketika reservasi sudah terkonfirmasi.</p>

        <?php endif; ?>

    </section>
    <?php endif; ?>
</div>
</div>
