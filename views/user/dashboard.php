<?php
$profile = find_by($data['users'], 'id', '3');
$target = find_by($data['bookings'], 'id', query('booking', '7')) ?? find_by($data['bookings'], 'id', '7');
intro('Akun SAZAGLAMP', 'Akun saya.', 'Lihat riwayat menginap, pengajuan pembatalan, dan data kontakmu.');
?>
<div class="wrap section stack">
    <?php require __DIR__ . '/reservation-history.php'; ?>
    <div class="split">
        <?php require __DIR__ . '/profile.php'; ?>
        <?php require __DIR__ . '/cancellation.php'; ?>
    </div>
</div>
