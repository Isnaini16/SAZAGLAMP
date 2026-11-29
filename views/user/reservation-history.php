<section class="box stack">
    <div class="section-heading compact"><div><h2>Riwayat reservasi</h2><p>Riwayat <?= e($profile['name']) ?></p></div><a class="button outline" href="<?= e(url('destinations')) ?>">Pesan kamar</a></div>
    <div class="table-wrap"><table><thead><tr><th scope="col">Booking</th><th scope="col">Tanggal menginap</th><th scope="col">Total</th><th scope="col">Status booking</th><th scope="col">Pembatalan</th><th scope="col">Aksi</th></tr></thead><tbody>
    <?php foreach (array_reverse($data['bookings']) as $booking):
        $unit = find_by($data['room_types'], 'id', (string) $booking['room_type_id']);
        $request = find_by($data['cancellation_requests'], 'booking_id', (string) $booking['id']);
    ?>
        <tr>
            <td><b><?= e($unit['name']) ?></b><small class="booking-code"><?= e($booking['booking_code']) ?></small></td>
            <td><?= e(booking_dates($booking)) ?></td>
            <td><?= e(rupiah($booking['total_amount'])) ?></td>
            <td><?php status_badge($booking['status']); ?></td>
            <td><?php if ($request): status_badge($request['status']); ?>
                <small><?= e($request['reason']) ?></small>
                <?php if ($request['staff_notes']): ?><small><?= e($request['staff_notes']) ?></small><?php endif; ?>
                <?php if ($request['refund_amount']): ?><small>Refund <?= e($request['refund_percentage']) ?>% · <?= e(rupiah($request['refund_amount'])) ?> · <?php status_badge($request['refund_status']); ?></small><?php endif; ?>
            <?php else: ?>—<?php endif; ?></td>
            <td>
                <?php if ($booking['status'] === 'confirmed'): ?>
                    <a class="text-arrow" href="<?= e(url('track', ['status' => 'confirmed', 'booking' => $booking['id']])) ?>">Kartu menginap</a>
                    <?php if (!$request): ?><a class="text-arrow" href="<?= e(url('account', ['section' => 'cancel', 'booking' => $booking['id']])) ?>#pembatalan">Ajukan pembatalan</a><?php endif; ?>
                <?php elseif ($booking['status'] === 'pending_payment'): ?>
                    <a class="text-arrow" href="<?= e(url('payment')) ?>">Pembayaran</a>
                <?php else: ?>—<?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>
