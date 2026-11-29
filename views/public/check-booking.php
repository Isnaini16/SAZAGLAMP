<?php
$confirmed = query('status') === 'confirmed';
$confirmedBookings = array_filter($data['bookings'], function ($item) { return $item['status'] === 'confirmed'; });
$booking = find_by($confirmedBookings, 'id', query('booking', '7')) ?? find_by($confirmedBookings, 'id', '7');
intro('Reservasi SAZAGLAMP', 'Cek booking.', 'Masukkan kode booking serta email atau nomor telepon yang kamu gunakan saat memesan.');
?>
<div class="wrap section split">
    <form method="post" class="box stack" id="track-form">
        <h2>Cari reservasi</h2>
        <label>Kode booking<input name="booking_code" maxlength="40" autocomplete="off" required placeholder="SZG-…" value="<?= $confirmed ? e($booking['booking_code']) : '' ?>"></label>
        <label>Email atau nomor telepon<input name="contact" maxlength="150" required></label>
        <button class="button full" type="submit" disabled>Cek status booking <span aria-hidden="true">→</span></button>
    </form>
    <section class="box stack">
        <p class="eyebrow"><span></span> Status booking</p>
        <?php if ($confirmed): ?>
            <div><?php status_badge('confirmed'); ?></div>
            <h2>Kartu menginap</h2>
            <div class="stay-card"><?php booking_details($booking, $data['room_types']); ?><img src="assets/img/qr-card.png" width="98" height="98" alt="Ilustrasi QR kartu menginap"></div>
            <h3>Checklist serah terima</h3>
            <ul><?php foreach (array_merge(...array_values(checklist_items())) as $item): ?><li><?= e($item) ?></li><?php endforeach; ?></ul>
        <?php else: ?>
            <h2>Kartu menginap</h2>
            <p>Kartu dan checklist serah terima tersedia ketika reservasi sudah terkonfirmasi.</p>
        <?php endif; ?>
    </section>
</div>
