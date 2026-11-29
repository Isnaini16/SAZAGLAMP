<?php
require_once __DIR__ . '/../../includes/panel-layout.php';
intro('SAZAGLAMP', 'Statistik reservasi.', 'Lihat ringkasan booking, pembatalan, dan pemakaian kamar untuk periode yang ditampilkan.');
?>
<div class="wrap section"><?php statistics_view($data['room_types'], $data['bookings'], $data['cancellation_requests']); ?></div>
