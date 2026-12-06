<?php
$checkinsToday = count(array_filter($bookings, function ($booking) use ($today) {
    return $booking['check_in'] === $today
        && in_array($booking['status'], ['confirmed', 'checked_in', 'completed'], true);
}));
$paid = array_filter($data['payments'], function ($payment) use ($bookingIds) {
    return $payment['status'] === 'paid' && in_array($payment['booking_id'], $bookingIds, true);
});
$metrics = [
    ['Check-in hari ini', $checkinsToday, 'Reservasi terjadwal hari ini'],
    ['Pembatalan menunggu', count(array_filter($requests, function ($item) { return $item['status'] === 'pending'; })), 'Pengajuan belum ditinjau'],
    ['Pendapatan', rupiah(array_sum(array_column($paid, 'amount'))), 'Total pembayaran tercatat'],
];
?>
<div class="metrics-grid"><?php foreach ($metrics as [$label, $value, $description]): ?><article class="metric"><p><?= e($label) ?></p><strong><?= e($value) ?></strong><small><?= e($description) ?></small></article><?php endforeach; ?></div>
<?php statistics_view($rooms, $bookings, $requests); ?>
<section class="box stack">
    <div class="section-heading compact"><h2>Transaksi terbaru</h2><a class="text-arrow" href="<?= e(panel_url('bookings', $role)) ?>">Semua transaksi →</a></div>
    <?php panel_table('bookings', $headers['bookings'], array_slice($rows['bookings'], 0, 5), $data, $role); ?>
</section>
