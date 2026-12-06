<section class="box stack" aria-labelledby="payment-instructions-title">

    <?php if ($methodKey === 'bank_transfer'): ?>

        <h2 id="payment-instructions-title">
            Transfer Bank (VA) · <?= e($provider) ?>
        </h2>

        <div class="payment-reference">
            <p>Nomor Virtual Account contoh</p>
            <code>VA-CONTOH-001</code>
        </div>

        <ol class="payment-steps">
            <li>Periksa nomor Virtual Account contoh.</li>
            <li>Periksa total tagihan reservasi.</li>
            <li>Simulasikan pembayaran dengan tombol konfirmasi di bawah.</li>
        </ol>

    <?php elseif ($methodKey === 'qris'): ?>

        <div class="qris-checkout stack">

            <header>
                <h2 id="payment-instructions-title">
                    Scan QRIS untuk membayar
                </h2>

                <p>Simulasi pembayaran melalui aplikasi bank atau E-Wallet pilihanmu.</p>
            </header>

            <figure class="qris-figure">

                <img
                    src="assets/img/payment-qr-illustration.png"
                    width="216"
                    height="216"
                    alt="Ilustrasi kode QRIS SAZAGLAMP"
                >

                <figcaption>QR ilustrasi, bukan kode pembayaran asli</figcaption>

            </figure>

            <p class="qris-timer">

                <span aria-hidden="true">◷</span>

                Selesaikan dalam

                <strong id="qris-countdown">
                    <?= e(gmdate('i:s', (int) $booking['seconds_left'])) ?>
                </strong>

            </p>

            <!-- FITUR UNDUH QRIS - ZAHRA -->

            <a
                href="assets/img/payment-qr-illustration.png"
                download="SAZAGLAMP-QRIS-Dummy.png"
                class="button full qris-download"
            >
                <span aria-hidden="true">↓</span> Unduh QRIS
            </a>

            <!-- AKHIR FITUR UNDUH QRIS -->

        </div>

    <?php else: ?>

        <h2 id="payment-instructions-title">
            E-Wallet · <?= e($provider) ?>
        </h2>

        <p>Periksa total tagihan untuk simulasi pembayaran menggunakan <?= e($provider) ?>.</p>

        <button class="button" type="button" disabled>
            Buka aplikasi <?= e($provider) ?>
        </button>

    <?php endif; ?>

    <!-- INTEGRASI KONFIRMASI PEMBAYARAN DUMMY - ZAHRA -->

    <p class="notice">
        Pembayaran ini merupakan simulasi.
        Tidak perlu melakukan transfer, scan QR,
        atau membuka aplikasi pembayaran sungguhan.
    </p>

    <dl class="details">

        <div>
            <dt>Total tagihan</dt>
            <dd><?= e(rupiah($booking['total_amount'])) ?></dd>
        </div>

        <div>
            <dt>Batas pembayaran</dt>
            <dd><?= e($booking['expires_at']) ?> WIB</dd>
        </div>

    </dl>

    <form method="post" action="proses/payment.php" class="stack">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION['payment_token']) ?>"
        >

        <input
            type="hidden"
            name="booking_id"
            value="<?= e($booking['id']) ?>"
        >

        <input
            type="hidden"
            name="payment_method"
            value="<?= e($methodKey) ?>"
        >

        <input
            type="hidden"
            name="provider"
            value="<?= e($providerKey) ?>"
        >

        <button
            type="submit"
            class="button full"
            id="confirm-payment"
        >
            Konfirmasi pembayaran dummy
            <span aria-hidden="true">→</span>
        </button>

    </form>

    <!-- AKHIR INTEGRASI PEMBAYARAN DUMMY -->

    <?php

    $back = [
        'booking' => $booking['id'],
        'payment_method' => $methodKey
    ];

    if ($provider) {
        $back[$method['field']] = $providerKey;
    }

    ?>

    <a class="button outline" href="<?= e(url('payment', $back)) ?>">
        Ubah metode pembayaran
    </a>

</section>

<script>
(function () {

    // Mengambil sisa waktu pembayaran dari database
    const initialSeconds = <?= (int) $booking['seconds_left'] ?>;
    const startedAt = Date.now();

    const countdown = document.getElementById('qris-countdown');
    const confirmButton = document.getElementById('confirm-payment');

    let timer;

    function updateCountdown() {

        const elapsed = Math.floor(
            (Date.now() - startedAt) / 1000
        );

        const remaining = Math.max(
            0,
            initialSeconds - elapsed
        );

        const minutes = Math.floor(remaining / 60);
        const seconds = remaining % 60;

        if (countdown) {

            countdown.textContent =
                String(minutes).padStart(2, '0') +
                ':' +
                String(seconds).padStart(2, '0');

        }

        if (remaining <= 0) {

            confirmButton.disabled = true;
            confirmButton.textContent = 'Waktu pembayaran habis';

            clearInterval(timer);

        }
    }

    timer = setInterval(updateCountdown, 1000);

    updateCountdown();

})();
</script>
