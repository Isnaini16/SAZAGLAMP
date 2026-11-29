<?php
$booking = find_by($data['bookings'], 'id', '6');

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

$showInstructions = query('step') === 'instructions';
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
    <?php if ($showInstructions && $error === ''): ?>
        <?php require __DIR__ . '/payment-instructions.php'; ?>
    <?php else: ?>
        <section class="box stack">
            <h2>Pilih metode pembayaran</h2>

            <?php if ($error !== ''): ?>
                <p class="notice" role="alert"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="get" action="index.php" class="stack">
                <input type="hidden" name="page" value="payment">
                <input type="hidden" name="step" value="instructions">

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
        <div><?php status_badge($booking['status']); ?></div>
        <?php booking_details($booking, $data['room_types']); ?>
    </aside>
</div>