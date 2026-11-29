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
            <li>Buka menu Virtual Account di aplikasi bank pilihanmu.</li>
            <li>Masukkan nomor VA dan periksa total tagihan.</li>
            <li>Konfirmasi pembayaran di aplikasi bank.</li>
        </ol>

    <?php elseif ($methodKey === 'qris'): ?>
        <div class="qris-checkout stack">
            <header>
                <h2 id="payment-instructions-title">Scan QRIS untuk membayar</h2>
                <p>Gunakan aplikasi bank atau E-Wallet pilihanmu.</p>
            </header>

            <figure class="qris-figure">
                <img
                    src="assets/img/payment-qr-illustration.png"
                    width="216"
                    height="216"
                    alt="Ilustrasi kode QRIS SAZAGLAMP"
                >
                <figcaption>QR ilustrasi</figcaption>
            </figure>

            <p class="qris-timer">
                <span aria-hidden="true">◷</span>
                Selesaikan dalam <strong id="qris-countdown">09:52</strong>
            </p>

            <button type="button" class="button full qris-download" disabled>
                <span aria-hidden="true">↓</span> Unduh QRIS
            </button>
        </div>

    <?php else: ?>
        <h2 id="payment-instructions-title">E-Wallet · <?= e($provider) ?></h2>

        <p>Periksa total tagihan, lalu buka aplikasi <?= e($provider) ?>.</p>

        <button class="button" type="button" disabled>
            Buka aplikasi <?= e($provider) ?>
        </button>
    <?php endif; ?>

    <?php
    $back = ['payment_method' => $methodKey];

    if ($provider) {
        $back[$method['field']] = $providerKey;
    }
    ?>

    <a class="button outline" href="<?= e(url('payment', $back)) ?>">
        Ubah metode pembayaran
    </a>
</section>