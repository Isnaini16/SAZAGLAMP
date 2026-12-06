<?php

function panel_table(string $tab, array $headers, array $rows, array $data, string $role): void
{
    ?>
    <div class="table-wrap"><table>
        <thead><tr><?php foreach ($headers as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="<?= count($headers) ?>">Belum ada data untuk ditampilkan.</td></tr><?php endif; ?>
        <?php foreach ($rows as $row): ?>
            <tr><?php render_panel_cells($tab, $row, $data, $role); ?></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php
}

function panel_link(string $label, string $tab, string $role, string $form, int $id): void
{
    ?><a class="text-arrow" href="<?= e(panel_url($tab, $role, ['form' => $form, 'id' => $id])) ?>#form-panel"><?= e($label) ?></a><?php
}

function render_panel_cells(string $tab, array $row, array $data, string $role): void
{
    $id = $tab === 'activity' ? null : $row['id'];
    if (in_array($tab, ['bookings', 'stays', 'cancellations'], true)) {
        $booking = $tab === 'cancellations' ? find_by($data['bookings'], 'id', (string) $row['booking_id']) : $row;
        $room = find_by($data['room_types'], 'id', (string) $booking['room_type_id']);
    }
    ?>
    <?php if ($tab === 'bookings'): ?>
        <td><span class="booking-code"><?= e($booking['booking_code']) ?></span></td>
        <td><b><?= e($booking['contact_name']) ?></b><small><?= e($room['name']) ?></small></td>
        <td><?= e(booking_dates($booking)) ?></td>
        <td><?= e(rupiah($booking['total_amount'])) ?></td>
        <td><?php status_badge($booking['status']); ?></td>
        <td><?php panel_link('Detail', 'bookings', $role, 'detail', $id); ?></td>
    <?php elseif ($tab === 'stays'): ?>
        <td><b><?= e($room['name']) ?></b><small class="booking-code"><?= e($booking['booking_code']) ?></small></td>
        <td><?= e(booking_dates($booking)) ?></td>
        <td><?php status_badge($booking['status']); ?></td>
        <td><?php panel_link('Buka checklist', $tab, $role, 'stay', $id); ?></td>
    <?php elseif ($tab === 'cancellations'): ?>
        <td><b><?= e($room['name']) ?></b><small class="booking-code"><?= e($booking['booking_code']) ?></small><small><?= e($row['reason']) ?></small></td>
        <td><?php status_badge($row['status']); ?><?php if ($row['staff_notes']): ?><small><?= e($row['staff_notes']) ?></small><?php endif; ?></td>
        <td>
            <?php if ($row['refund_amount']): ?>
                <?= e($row['refund_percentage']) ?>% · <?= e(rupiah($row['refund_amount'])) ?>
                <small><?php status_badge($row['refund_status']); ?></small>
                <?php if ($row['refund_notes']): ?><small><?= e($row['refund_notes']) ?></small><?php endif; ?>
            <?php else: ?>—<?php endif; ?>
        </td>
        <td><?php
            if ($row['status'] === 'pending') {
                panel_link('Tinjau pengajuan', $tab, $role, 'review', $id);
            } elseif ($row['refund_status'] === 'pending') {
                panel_link('Catat refund', $tab, $role, 'refund', $id);
            } else {
                echo '—';
            }
        ?></td>
    <?php elseif ($tab === 'activity'):
        $actor = find_by($data['users'], 'id', (string) $row['user_id']);
        $labels = [
            'approve' => 'Setujui pembatalan', 'reject' => 'Tolak pembatalan',
            'complete_dummy_refund' => 'Catat refund', 'check_in' => 'Check-in', 'check_out' => 'Check-out',
                        'create' => 'Tambah data', 'update' => 'Ubah data', 'delete' => 'Hapus data',
        ];
        ?>
        <td><?= e($actor['name'] ?? 'Pengelola') ?></td>
        <td><?= e($labels[$row['action']] ?? $row['action']) ?></td>
        <td><?= e($row['entity']) ?> #<?= e($row['entity_id']) ?></td>
        <td><?= e($row['description'] ?? '—') ?></td>
        <td><?= e(display_date($row['created_at'])) ?> · <?= e(substr($row['created_at'], 11, 5)) ?></td>
    <?php else: ?>
        <?php if ($tab === 'rooms'):
            $branch = find_by($data['branches'], 'id', (string) $row['branch_id']);
            $category = find_by($data['room_categories'], 'id', (string) $row['category_id']);
        ?>
            <td><b><?= e($row['name']) ?></b><small><?= e(brand_name($branch['name'])) ?></small></td>
            <td><?= e($category['name']) ?></td><td><?= e($row['capacity']) ?> tamu</td><td><?= e($row['total_stock']) ?> unit</td>
            <td><?= e(rupiah($row['price_per_night'])) ?></td><td><?php status_badge($row['is_active'] ? 'active' : 'inactive'); ?></td>
        <?php elseif ($tab === 'categories'): ?>
            <td><b><?= e($row['name']) ?></b></td><td><?= e($row['description'] ?? '—') ?></td>
        <?php elseif ($tab === 'articles'): ?>
            <td><b><?= e($row['title']) ?></b></td><td><?= e($row['slug']) ?></td><td><?php status_badge($row['status']); ?></td>
        <?php else:
            $branch = find_by($data['branches'], 'id', (string) $row['branch_id']);
        ?>
            <td><b><?= e($row['name']) ?></b><small><?= e($row['email']) ?></small></td>
            <td><?php status_badge($row['role']); ?></td>
            <td><?= $branch ? e(brand_name($branch['name'])) : '—' ?></td>
            <td><?php status_badge($row['is_active'] ? 'active' : 'inactive'); ?></td>
        <?php endif; ?>
        <td><?php panel_link('Edit', $tab, $role, 'edit', $id); panel_link('Hapus', $tab, $role, 'delete', $id); ?></td>
    <?php endif;
}

function chart(array $values, string $label, string $suffix = ''): void
{
    $max = $suffix === '%' ? 100 : max(1, ...array_values($values));
    ?>
    <div class="chart" role="group" aria-label="<?= e($label) ?>">
        <?php foreach ($values as $name => $value): ?>
            <div class="chart-row"><span><?= e($name) ?></span><span class="chart-track" aria-hidden="true"><i style="--bar:<?= e(100 * $value / $max) ?>%"></i></span><b><?= e($value . $suffix) ?></b></div>
        <?php endforeach; ?>
    </div>
    <?php
}

function statistics_view(array $rooms, array $bookings, array $requests): void
{
    $monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $monthStart = new DateTimeImmutable('first day of this month 00:00:00');
    $monthEnd = $monthStart->modify('first day of next month');
    $periodLabel = $monthNames[(int) $monthStart->format('n') - 1] . ' ' . $monthStart->format('Y');
    $daysInMonth = (int) $monthStart->format('t');

    // Jumlah booking bulan ini, dikelompokkan per minggu menurut tanggal pembuatan.
    $bookingCounts = ['1–7' => 0, '8–14' => 0, '15–21' => 0, '22–akhir' => 0];
    foreach ($bookings as $booking) {
        if (substr($booking['created_at'], 0, 7) !== $monthStart->format('Y-m')) {
            continue;
        }
        $day = (int) substr($booking['created_at'], 8, 2);
        $key = $day <= 7 ? '1–7' : ($day <= 14 ? '8–14' : ($day <= 21 ? '15–21' : '22–akhir'));
        $bookingCounts[$key]++;
    }

    $statuses = array_count_values(array_column($requests, 'status'));
    $cancelCounts = [
        'Menunggu' => $statuses['pending'] ?? 0,
        'Disetujui' => $statuses['approved'] ?? 0,
        'Ditolak' => $statuses['rejected'] ?? 0,
    ];

    // Pemakaian stok bulan ini: malam-unit terpakai dibanding (stok x jumlah hari).
    $usedStatuses = ['confirmed', 'checked_in', 'completed'];
    $stockUsage = [];
    foreach ($rooms as $room) {
        $used = 0;
        foreach ($bookings as $booking) {
            if ($booking['room_type_id'] !== $room['id'] || !in_array($booking['status'], $usedStatuses, true)) {
                continue;
            }
            $start = new DateTimeImmutable($booking['check_in']);
            $end = new DateTimeImmutable($booking['check_out']);
            if ($start < $monthStart) {
                $start = $monthStart;
            }
            if ($end > $monthEnd) {
                $end = $monthEnd;
            }
            if ($end > $start) {
                $used += $booking['quantity'] * $start->diff($end)->days;
            }
        }
        $capacity = $room['total_stock'] * $daysInMonth;
        $label = isset($stockUsage[$room['name']]) ? $room['name'] . ' #' . $room['id'] : $room['name'];
        $stockUsage[$label] = $capacity > 0 ? min(100, round($used * 100 / $capacity, 1)) : 0;
    }
    ?>
    <div class="box stack">
        <div class="section-heading compact"><div><h2>Statistik reservasi</h2><p>Ringkasan pemesanan dan penggunaan kamar</p></div><label class="search-label">Periode<select disabled><option><?= e($periodLabel) ?></option></select></label></div>
        <div class="report-grid">
            <section><h3>Booking per tanggal pembuatan</h3><?php chart($bookingCounts, 'Jumlah booking per minggu'); ?></section>
            <section><h3>Pengajuan pembatalan</h3><?php chart($cancelCounts, 'Jumlah pembatalan per status'); ?></section>
            <section><h3>Pemakaian stok kamar</h3><p class="muted">Persentase malam-unit terpakai</p><?php chart($stockUsage, 'Persentase pemakaian stok per kamar', '%'); ?></section>
        </div>
    </div>
    <?php
}
