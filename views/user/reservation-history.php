<?php
// Mengambil ID pengguna yang sedang login
$user_id = (int) $_SESSION['user_id'];

// Mengambil riwayat reservasi milik pengguna
$sql = "SELECT b.*, rt.name AS room_name,
        CASE
            WHEN b.status = 'pending_payment'
            AND (b.expires_at IS NULL OR b.expires_at <= NOW())
            THEN 1
            ELSE 0
        END AS is_expired,
        CASE
            WHEN b.status = 'confirmed'
            AND NOW() < TIMESTAMP(b.check_in, '14:00:00')
            THEN 1
            ELSE 0
        END AS can_cancel,
        EXISTS (
            SELECT 1 FROM payments p
            WHERE p.booking_id = b.id
            AND p.status = 'paid'
        ) AS has_paid
        FROM bookings b
        INNER JOIN room_types rt
            ON b.room_type_id = rt.id
        WHERE b.user_id = ?
        ORDER BY b.id DESC";

$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$bookings = mysqli_fetch_all($result, MYSQLI_ASSOC);

mysqli_stmt_close($stmt);

// Mengambil riwayat pengajuan pembatalan
$sql = "SELECT cr.*
        FROM cancellation_requests cr
        INNER JOIN bookings b
            ON cr.booking_id = b.id
        WHERE b.user_id = ?
        ORDER BY cr.id DESC";

$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$cancellations = [];

while ($row = mysqli_fetch_assoc($result)) {

    if (!isset($cancellations[$row['booking_id']])) {

        $cancellations[$row['booking_id']] = $row;

    }
}

mysqli_stmt_close($stmt);
?>

<section class="box stack">

    <div class="section-heading compact">

        <div>
            <h2>Riwayat reservasi</h2>
            <p>Riwayat <?= e($profile['name']) ?></p>
        </div>

        <a class="button outline" href="<?= e(url('destinations')) ?>">
            Pesan kamar
        </a>

    </div>

    <div class="table-wrap">

        <table>

            <thead>

                <tr>
                    <th scope="col">Booking</th>
                    <th scope="col">Tanggal menginap</th>
                    <th scope="col">Total</th>
                    <th scope="col">Status booking</th>
                    <th scope="col">Pembatalan</th>
                    <th scope="col">Aksi</th>
                </tr>

            </thead>

            <tbody>

            <?php if (empty($bookings)): ?>

                <tr>
                    <td colspan="6">
                        Kamu belum memiliki riwayat reservasi.
                    </td>
                </tr>

            <?php endif; ?>

            <?php foreach ($bookings as $booking):

                $request = $cancellations[$booking['id']] ?? null;

                $isExpired = (int) $booking['is_expired'] === 1;

                $canCancel =
                    (int) $booking['can_cancel'] === 1 &&
                    !$request;

            ?>

                <tr>

                    <!-- PERAPIAN TAMPILAN BOOKING - ZAHRA -->

                    <td style="vertical-align: top;">

                        <div style="
                            display: flex;
                            flex-direction: column;
                            align-items: stretch;
                            gap: 5px;
                            min-width: 0;
                        ">

                            <b style="
                                display: block;
                                margin: 0;
                                line-height: 1.4;
                            ">
                                <?= e($booking['room_name']) ?>
                            </b>

                            <small
                                class="booking-code"
                                style="
                                    display: block;
                                    float: none;
                                    width: auto;
                                    max-width: 100%;
                                    min-width: 0;
                                    margin: 0;
                                    font-size: 12px;
                                    line-height: 1.5;
                                    white-space: normal;
                                    overflow-wrap: anywhere;
                                    word-break: normal;
                                    text-align: left;
                                "
                            >
                                <?= e($booking['booking_code']) ?>
                            </small>

                        </div>

                    </td>

                    <!-- AKHIR PERAPIAN TAMPILAN BOOKING -->

                    <td style="vertical-align: top;">

                        <?= e(booking_dates($booking)) ?>

                    </td>

                    <td style="vertical-align: top;">

                        <?= e(rupiah($booking['total_amount'])) ?>

                    </td>

                    <td style="vertical-align: top;">

                        <?php if ($isExpired): ?>

                            <span class="badge cancelled">
                                Kedaluwarsa
                            </span>

                        <?php else: ?>

                            <?php status_badge($booking['status']); ?>

                        <?php endif; ?>

                    </td>

                    <td style="vertical-align: top;">

                        <?php if ($request): ?>

                            <?php status_badge($request['status']); ?>

                            <small><?= e($request['reason']) ?></small>

                            <?php if (!empty($request['staff_notes'])): ?>

                                <small><?= e($request['staff_notes']) ?></small>

                            <?php endif; ?>

                            <?php if ($request['status'] === 'pending'): ?>

                                <small>
                                    Menunggu persetujuan pengelola.
                                </small>

                            <?php elseif ($request['status'] === 'approved'): ?>

                                <?php if ((float) $request['refund_amount'] > 0): ?>

                                    <small>

                                        Refund <?= e((float) $request['refund_percentage']) ?>%

                                        · <?= e(rupiah($request['refund_amount'])) ?>

                                        · <?php status_badge($request['refund_status']); ?>

                                    </small>

                                    <?php if (!empty($request['refund_notes'])): ?>

                                        <small><?= e($request['refund_notes']) ?></small>

                                    <?php endif; ?>

                                    <?php if (!empty($request['refunded_at'])): ?>

                                        <small>

                                            Refund selesai:

                                            <?= e($request['refunded_at']) ?>

                                        </small>

                                    <?php endif; ?>

                                <?php else: ?>

                                    <small>Tidak mendapatkan refund.</small>

                                <?php endif; ?>

                            <?php elseif ($request['status'] === 'rejected'): ?>

                                <small>Pengajuan pembatalan ditolak.</small>

                            <?php endif; ?>

                        <?php else: ?>

                            —

                        <?php endif; ?>

                    </td>

                    <td style="vertical-align: top;">

                        <?php if (in_array($booking['status'], ['confirmed', 'checked_in', 'completed'], true)): ?>

                            <div style="
                                display: flex;
                                flex-direction: column;
                                align-items: flex-start;
                                gap: 6px;
                            ">

                                <a
                                    class="text-arrow"
                                    style="margin: 0;"
                                    href="<?= e(url('track', ['booking' => $booking['id']])) ?>"
                                >
                                    Kartu menginap
                                </a>

                                <?php if ((int) $booking['has_paid'] === 1): ?>

                                    <!-- FILE HANDLING - ZAHRA -->

                                    <a
                                        class="text-arrow"
                                        style="margin: 0;"
                                        href="proses/download-ticket.php?booking=<?= e($booking['id']) ?>"
                                    >
                                        Unduh bukti reservasi
                                    </a>

                                <?php endif; ?>

                                <?php if ($canCancel): ?>

                                    <a
                                        class="text-arrow"
                                        style="margin: 0;"
                                        href="<?= e(url('account', [
                                            'section' => 'cancel',
                                            'booking' => $booking['id']
                                        ])) ?>#pembatalan"
                                    >
                                        Ajukan pembatalan
                                    </a>

                                <?php endif; ?>

                            </div>

                        <?php elseif ($booking['status'] === 'pending_payment' && !$isExpired): ?>

                            <a
                                class="text-arrow"
                                href="<?= e(url('payment', ['booking' => $booking['id']])) ?>"
                            >
                                Pembayaran
                            </a>

                        <?php elseif ($isExpired): ?>

                            <small>Waktu pembayaran habis.</small>

                            <a
                                class="text-arrow"
                                href="<?= e(url('booking', ['room' => $booking['room_type_id']])) ?>"
                            >
                                Pesan kembali
                            </a>

                        <?php elseif ($booking['status'] === 'cancelled'): ?>

                            <a
                                class="text-arrow"
                                href="<?= e(url('track', ['booking' => $booking['id']])) ?>"
                            >
                                Lihat status
                            </a>

                        <?php else: ?>

                            —

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</section>
