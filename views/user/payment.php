
<?php

// ==========================================
// INTEGRASI BACKEND PEMBAYARAN - ZAHRA
// ==========================================

// Mengambil ID reservasi
$booking_id = filter_var(query('booking'), FILTER_VALIDATE_INT);
$user_id = (int) $_SESSION['user_id'];

if ($booking_id === false || $booking_id < 1) {
    intro(
        'Reservasi SAZAGLAMP',
        'Reservasi tidak ditemukan.',
        'Silakan buat reservasi terlebih dahulu.'
    );
    return;
}

// Mengambil reservasi milik pengguna
$sql = "SELECT b.*, rt.name AS room_name,
        GREATEST(
            0,
            COALESCE(
                TIMESTAMPDIFF(SECOND, NOW(), b.expires_at),
                0
            )
        ) AS seconds_left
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

// Mencegah akses booking pengguna lain
if (!$booking) {
    intro(
        'Reservasi SAZAGLAMP',
        'Reservasi tidak ditemukan.',
        'Silakan buat reservasi terlebih dahulu.'
    );
    return;
}

// Data kamar sesuai reservasi
$paymentRooms = [
    [
        'id' => (int) $booking['room_type_id'],
        'name' => $booking['room_name']
    ]
];

// Membuat token keamanan pembayaran
if (empty($_SESSION['payment_token'])) {
    $_SESSION['payment_token'] = bin2hex(random_bytes(32));
}

// Mengambil pesan dari session
$bookingSuccess = $_SESSION['booking_success'] ?? '';
$paymentSuccess = $_SESSION['payment_success'] ?? '';
$paymentError = $_SESSION['payment_error'] ?? '';

unset($_SESSION['booking_success']);
unset($_SESSION['payment_success']);
unset($_SESSION['payment_error']);

// Memeriksa status dan batas pembayaran
$isConfirmed = $booking['status'] === 'confirmed';

$isExpired =
    $booking['status'] === 'pending_payment' &&
    (int) $booking['seconds_left'] <= 0;

$canPay =
    $booking['status'] === 'pending_payment' &&
    !$isExpired;

// ==========================================
// AKHIR INTEGRASI BACKEND - ZAHRA
// ==========================================

$methods = [
    'bank_transfer' => [
        'label' => 'Transfer Bank (VA)',
        'field' => 'bank',
        'prompt' => 'Pilih bank',
        'providers' => [
            'bca' => 'BCA',
            'mandiri' => 'Mandiri',
            'bri' => 'BRI',
        ],
    ],
    'qris' => [
        'label' => 'QRIS',
    ],
    'e_wallet' => [
        'label' => 'E-Wallet',
        'field' => 'wallet',
        'prompt' => 'Pilih dompet digital',
        'providers' => [
            'gopay' => 'GoPay',
            'dana' => 'DANA',
            'ovo' => 'OVO',
        ],
    ],
];

$methodKey = query('payment_method');
$method = $methods[$methodKey] ?? null;
$providerKey = isset($method['field']) ? query($method['field']) : '';
$provider = $method['providers'][$providerKey] ?? null;

$showInstructions =
    query('step') === 'instructions' && $canPay;

$error = '';

if ($showInstructions) {
    if (!$method) {
        $error = 'Pilih metode pembayaran.';
    } elseif (isset($method['providers']) && !$provider) {
        $error = $method['prompt'] . ' untuk melanjutkan.';
    }
}

intro(
    'Reservasi SAZAGLAMP',
    'Pembayaran.',
    'Periksa total tagihan dan pilih cara bayar yang kamu inginkan.'
);
?>

<div class="wrap section split">

    <?php if ($isConfirmed): ?>

        <section class="box stack">

            <h2>Pembayaran berhasil.</h2>

            <div role="status" style="background: #E2EDDF; color: #346448; padding: 12px 16px; border-radius: 8px;">
                <?= e($paymentSuccess ?: 'Reservasi kamu telah terkonfirmasi.') ?>
            </div>

            <p>Terima kasih telah memilih SAZAGLAMP. Simpan kode booking untuk keperluan check-in.</p>

            <p>Ini merupakan pembayaran simulasi. Tidak ada uang yang ditransfer.</p>

            <dl class="details">
                <div>
                    <dt>Kode booking</dt>
                    <dd class="booking-code">
                        <?= e($booking['booking_code']) ?>
                    </dd>
                </div>

                <div>
                    <dt>Total pembayaran</dt>
                    <dd><?= e(rupiah($booking['total_amount'])) ?></dd>
                </div>

                <div>
                    <dt>Status reservasi</dt>
                    <dd><?php status_badge($booking['status']); ?></dd>
                </div>
            </dl>

            <a class="button full" href="<?= e(url('account')) ?>">
                Lihat akun saya <span aria-hidden="true">→</span>
            </a>

            <a class="button outline" href="<?= e(url('destinations')) ?>">
                Jelajahi destinasi
            </a>

        </section>

    <?php elseif ($isExpired): ?>

        <section class="box stack">

            <h2>Waktu pembayaran habis.</h2>

            <p class="notice" role="alert">
                Batas waktu pembayaran reservasi ini telah berakhir.
                Silakan buat reservasi baru.
            </p>

            <a class="button full" href="<?= e(url('booking', ['room' => $booking['room_type_id']])) ?>">
                Buat reservasi baru <span aria-hidden="true">→</span>
            </a>

        </section>

    <?php elseif (!$canPay): ?>

        <section class="box stack">

            <h2>Pembayaran tidak tersedia.</h2>

            <p>Reservasi ini tidak dapat diproses untuk pembayaran.</p>

            <a class="button outline" href="<?= e(url('account')) ?>">
                Kembali ke akun saya
            </a>

        </section>

    <?php elseif ($showInstructions && $error === ''): ?>

        <?php require __DIR__ . '/payment-instructions.php'; ?>

    <?php else: ?>

        <section class="box stack">

            <h2>Pilih metode pembayaran</h2>

            <?php if ($bookingSuccess !== ''): ?>
                <div role="status" style="background: #E2EDDF; color: #346448; padding: 12px 16px; border-radius: 8px;">
                    <?= e($bookingSuccess) ?>
                </div>
            <?php endif; ?>

            <?php if ($paymentError !== ''): ?>
                <div role="alert" style="background: #F3E2DF; color: #A34545; padding: 12px 16px; border-radius: 8px;">
                    <?= e($paymentError) ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <p class="notice" role="alert"><?= e($error) ?></p>
            <?php endif; ?>

            <p class="notice">
                Pembayaran ini hanya simulasi untuk tugas Pemrograman Web.
                Tidak ada transaksi uang sungguhan.
            </p>

            <p>
                Batas pembayaran:
                <strong><?= e($booking['expires_at']) ?> WIB</strong>
            </p>

            <form method="get" action="index.php" class="stack">

                <input type="hidden" name="page" value="payment">
                <input type="hidden" name="step" value="instructions">
                <input type="hidden" name="booking" value="<?= e($booking['id']) ?>">

                <fieldset class="payment-methods" aria-label="Metode pembayaran">

                    <?php foreach ($methods as $value => $option): ?>

                        <div class="payment-choice">

                            <label class="payment-choice-label">

                                <input
                                    type="radio"
                                    name="payment_method"
                                    value="<?= e($value) ?>"
                                    <?= $value === $methodKey ? 'checked' : '' ?>
                                    required
                                >

                                <span><?= e($option['label']) ?></span>

                            </label>

                            <?php if (isset($option['providers'])): ?>

                                <label class="payment-provider">

                                    <?= e($option['prompt']) ?>

                                    <select name="<?= e($option['field']) ?>">

                                        <option value="">Pilih salah satu</option>

                                        <?php foreach ($option['providers'] as $key => $name): ?>

                                            <option
                                                value="<?= e($key) ?>"
                                                <?= query($option['field']) === $key ? 'selected' : '' ?>
                                            >
                                                <?= e($name) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </label>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </fieldset>

                <button class="button full" type="submit">
                    Lanjutkan pembayaran <span aria-hidden="true">→</span>
                </button>

            </form>

        </section>

    <?php endif; ?>

    <aside class="box stack">

        <h2>Ringkasan pesanan</h2>

        <div>
            <?php if ($isExpired): ?>
                <span class="badge cancelled">Kedaluwarsa</span>
            <?php else: ?>
                <?php status_badge($booking['status']); ?>
            <?php endif; ?>
        </div>

        <?php booking_details($booking, $paymentRooms); ?>

    </aside>

</div>
