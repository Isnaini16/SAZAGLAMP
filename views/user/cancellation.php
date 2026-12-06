
<?php

// Membuat token keamanan pembatalan
if (empty($_SESSION['cancellation_token'])) {
    $_SESSION['cancellation_token'] = bin2hex(random_bytes(32));
}

// Mengambil pesan dari session
$cancellationSuccess = $_SESSION['cancellation_success'] ?? '';
$cancellationError = $_SESSION['cancellation_error'] ?? '';

unset($_SESSION['cancellation_success']);
unset($_SESSION['cancellation_error']);

$target = null;

// Memeriksa reservasi yang akan dibatalkan
if (query('section') === 'cancel') {

    $booking_id = filter_var(
        query('booking'),
        FILTER_VALIDATE_INT
    );

    $user_id = (int) $_SESSION['user_id'];

    if ($booking_id !== false && $booking_id > 0) {

        // Mengambil reservasi milik pengguna
        $sql = "SELECT b.*
                FROM bookings b
                WHERE b.id = ?
                AND b.user_id = ?
                AND b.status = 'confirmed'
                AND NOW() < TIMESTAMP(b.check_in, '14:00:00')
                AND NOT EXISTS (
                    SELECT 1
                    FROM cancellation_requests cr
                    WHERE cr.booking_id = b.id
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
        $target = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);
    }

    if (!$target && $cancellationError === '') {
        $cancellationError =
            "Reservasi tidak ditemukan atau tidak dapat diajukan pembatalan.";
    }
}

?>

<?php if (query('section') === 'cancel' && $target): ?>

    <form method="post" action="proses/cancellation.php" class="box stack" id="pembatalan">

        <h2>Ajukan pembatalan</h2>

        <?php if ($cancellationError !== ''): ?>
            <p class="notice" role="alert">
                <?= e($cancellationError) ?>
            </p>
        <?php endif; ?>

        <p>Kode booking <b class="booking-code"><?= e($target['booking_code']) ?></b></p>

        <input type="hidden" name="booking_id" value="<?= e($target['id']) ?>">

        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['cancellation_token']) ?>">

        <dl class="details">

            <div>
                <dt>Jadwal menginap</dt>
                <dd><?= e(booking_dates($target)) ?></dd>
            </div>

            <div>
                <dt>Total pembayaran</dt>
                <dd><?= e(rupiah($target['total_amount'])) ?></dd>
            </div>

            <div>
                <dt>Asuransi</dt>
                <dd>
                    <?= $target['insurance_plan_id'] !== null
                        ? 'Menggunakan asuransi'
                        : 'Tanpa asuransi' ?>
                </dd>
            </div>

        </dl>

        <?php if ($target['insurance_plan_id'] !== null): ?>

            <p class="notice">
                Refund <?= e((float) $target['early_refund_percent']) ?>%
                untuk pembatalan lebih dari
                <?= e($target['refund_threshold_days']) ?> hari
                sebelum check-in dan
                <?= e((float) $target['late_refund_percent']) ?>%
                untuk pembatalan dalam
                <?= e($target['refund_threshold_days']) ?> hari
                atau kurang.
            </p>

        <?php else: ?>

            <p class="notice">
                Reservasi tanpa asuransi tidak mendapatkan refund.
            </p>

        <?php endif; ?>

        <label>Alasan pembatalan<textarea name="reason" rows="4" maxlength="1000" required></textarea></label>

        <p>
            Pengajuan pembatalan akan diperiksa oleh pengelola.
            Reservasi belum dibatalkan sebelum pengajuan disetujui.
        </p>

        <div class="actions">
            <button class="button" type="submit">Kirim pengajuan</button>
            <a class="button outline" href="<?= e(url('account')) ?>">Kembali</a>
        </div>

    </form>

<?php else: ?>

    <section class="box stack" id="pembatalan">

        <h2>Pembatalan</h2>

        <?php if ($cancellationSuccess !== ''): ?>

            <div role="status" style="background: #E2EDDF; color: #346448; padding: 12px 16px; border-radius: 8px;">
                <?= e($cancellationSuccess) ?>
            </div>

        <?php endif; ?>

        <?php if ($cancellationError !== ''): ?>

            <div role="alert" style="background: #F3E2DF; color: #A34545; padding: 12px 16px; border-radius: 8px;">
                <?= e($cancellationError) ?>
            </div>

        <?php endif; ?>

        <p>Periksa hasil pengajuan, catatan pengelola, dan refund pada kolom Pembatalan di riwayat reservasi.</p>

    </section>

<?php endif; ?>
