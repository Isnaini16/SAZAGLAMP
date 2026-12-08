<?php

function panel_table(string $tab, array $headers, array $rows, array $data, string $role): void
{
    ?>
    <div class="table-wrap"><table id="tbl-<?= e($tab) ?>">
        <thead><tr><?php foreach ($headers as $label): ?><th scope="col"><?= e($label) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="<?= count($headers) ?>">Belum ada data untuk ditampilkan.</td></tr><?php endif; ?>
        <?php foreach ($rows as $row): ?>
            <tr data-row><?php render_panel_cells($tab, $row, $data, $role); ?></tr>
        <?php endforeach; ?>
        <tr data-no-result style="display:none"><td colspan="<?= count($headers) ?>">Tidak ada data yang cocok dengan pencarian.</td></tr>
        </tbody>
    </table></div>
    <script>
    // Label kolom untuk tampilan kartu di HP (dibaca CSS lewat data-label).
    (function (table) {
        var labels = Array.prototype.map.call(table.tHead.rows[0].cells, function (th) { return th.textContent.trim(); });
        table.querySelectorAll('tbody tr[data-row]').forEach(function (row) {
            Array.prototype.forEach.call(row.cells, function (cell, index) {
                if (!labels[index]) { return; }
                cell.setAttribute('data-label', labels[index]);
                if (index === labels.length - 1 && cell.querySelector('.text-arrow')) {
                    cell.classList.add('cell-actions');
                }
                var box = document.createElement('div');
                while (cell.firstChild) { box.appendChild(cell.firstChild); }
                cell.appendChild(box);
            });
        });
    })(document.getElementById('tbl-<?= e($tab) ?>'));
    </script>
    <?php
}

/**
 * Kolom pencarian untuk satu tabel panel. Menyaring baris di browser
 * (semua kata harus cocok, huruf besar/kecil tidak dibedakan).
 */
function panel_search_box(string $tab): void
{
    static $scriptPrinted = false;
    ?>
    <label class="search-label">Cari<input type="search" placeholder="Cari dalam tabel" data-table-search="tbl-<?= e($tab) ?>" autocomplete="off"></label>
    <?php if (!$scriptPrinted): $scriptPrinted = true; ?>
    <script>
    document.addEventListener('input', function (event) {
        var box = event.target;
        if (!box.matches || !box.matches('input[data-table-search]')) { return; }
        var table = document.getElementById(box.getAttribute('data-table-search'));
        if (!table) { return; }
        var terms = box.value.toLowerCase().split(/\s+/).filter(Boolean);
        var shown = 0;
        table.querySelectorAll('tbody tr[data-row]').forEach(function (row) {
            var text = row.textContent.toLowerCase().replace(/\s+/g, ' ');
            var match = terms.every(function (term) { return text.indexOf(term) !== -1; });
            row.style.display = match ? '' : 'none';
            if (match) { shown++; }
        });
        var empty = table.querySelector('tr[data-no-result]');
        if (empty) { empty.style.display = (shown === 0 && table.querySelector('tr[data-row]')) ? '' : 'none'; }
    });
    </script>
    <?php endif;
}

function panel_month_label(DateTimeImmutable $month): string
{
    $names = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $names[(int) $month->format('n') - 1] . ' ' . $month->format('Y');
}

/**
 * Form terima / tolak pengajuan pembatalan. Dipakai di tab Transaksi (detail)
 * dan di tab Pembatalan & refund. Selalu dikirim ke tab=cancellations.
 */
function panel_review_form(array $request, array $booking, array $data, string $role, string $backUrl): void
{
    // Perkiraan refund memakai aturan yang sama dengan sp_review_cancellation.
    $paid = 0.0;
    foreach ($data['payments'] as $payment) {
        if ($payment['booking_id'] === $booking['id'] && $payment['status'] === 'paid') {
            $paid = max($paid, (float) $payment['amount']);
        }
    }
    $percent = 0.0;
    if (!empty($booking['insurance_plan_id'])) {
        $deadline = (new DateTimeImmutable($booking['check_in'] . ' 14:00:00'))
            ->modify('-' . (int) $booking['refund_threshold_days'] . ' days');
        $percent = new DateTimeImmutable($request['requested_at']) < $deadline
            ? (float) $booking['early_refund_percent']
            : (float) $booking['late_refund_percent'];
    }
    $estimate = round($paid * $percent / 100);
    $action = panel_url('cancellations', $role, ['form' => 'review', 'id' => (int) $request['id']]);
    ?>
    <div class="stack">
        <p><b>Alasan tamu:</b> <?= e($request['reason']) ?></p>
        <p class="muted">Jika <b>diterima</b>: status booking menjadi Dibatalkan, stok kamar otomatis kembali tersedia, dan refund dicatat
            (perkiraan <?= e($percent) ?>% = <?= e(rupiah($estimate)) ?>). Jika <b>ditolak</b>: booking tetap terkonfirmasi dan catatan wajib diisi.</p>
        <form method="post" action="<?= e($action) ?>" class="stack">
            <?= csrf_field() ?>
            <input type="hidden" name="request_id" value="<?= e($request['id']) ?>">
            <label>Catatan staff<textarea name="staff_notes" rows="3" maxlength="1000" placeholder="Wajib diisi jika menolak"></textarea></label>
            <div class="actions">
                <button class="button" type="submit" name="decision" value="approved">Terima pembatalan</button>
                <button class="button outline" type="submit" name="decision" value="rejected">Tolak pembatalan</button>
                <a class="button outline" href="<?= e($backUrl) ?>">Kembali</a>
            </div>
        </form>
    </div>
    <?php
}

function panel_link(string $label, string $tab, string $role, string $form, int $id): void
{
    ?><a class="text-arrow" href="<?= e(panel_url($tab, $role, ['form' => $form, 'id' => $id])) ?>#form-panel"><?= e($label) ?></a><?php
}

function render_panel_cells(string $tab, array $row, array $data, string $role): void
{
    $id = $tab === 'activity' ? null : $row['id'];
    $cancel = null; // pengajuan pembatalan terakhir untuk booking ini (tab Transaksi)
    if (in_array($tab, ['bookings', 'stays', 'cancellations'], true)) {
        $booking = $tab === 'cancellations' ? find_by($data['bookings'], 'id', (string) $row['booking_id']) : $row;
        $room = find_by($data['room_types'], 'id', (string) $booking['room_type_id']);
    }
    if ($tab === 'bookings') {
        foreach (array_reverse($data['cancellation_requests']) as $candidate) {
            if ($candidate['booking_id'] === $booking['id']) {
                $cancel = $candidate;
                break;
            }
        }
    }
    ?>
    <?php if ($tab === 'bookings'): ?>
        <td><span class="booking-code"><?= e($booking['booking_code']) ?></span></td>
        <td><b><?= e($booking['contact_name']) ?></b><small><?= e($room['name']) ?></small></td>
        <td><?= e(booking_dates($booking)) ?></td>
        <td><?= e(rupiah($booking['total_amount'])) ?></td>
        <td><?php status_badge($booking['status']); ?><?php if ($cancel): ?><small>Pengajuan batal: <?php status_badge($cancel['status']); ?></small><?php endif; ?></td>
        <td><?php
            panel_link('Detail', 'bookings', $role, 'detail', $id);
            if ($cancel && $cancel['status'] === 'pending') {
                panel_link('Terima / Tolak', 'bookings', $role, 'detail', $id);
            }
        ?></td>
    <?php elseif ($tab === 'stays'): ?>
        <td><span class="booking-code"><?= e($booking['booking_code']) ?></span><b><?= e($room['name']) ?></b></td>
        <td><?= e(booking_dates($booking)) ?></td>
        <td><?php status_badge($booking['status']); ?></td>
        <td><?php panel_link('Buka checklist', $tab, $role, 'stay', $id); ?></td>
    <?php elseif ($tab === 'cancellations'): ?>
        <td><span class="booking-code"><?= e($booking['booking_code']) ?></span><b><?= e($room['name']) ?></b><small>Alasan: <?= e($row['reason']) ?></small></td>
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
                panel_link('Terima / Tolak', $tab, $role, 'review', $id);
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
    $max = $suffix === '%' ? 100 : ($values ? max(1, ...array_values($values)) : 1);
    ?>
    <div class="chart" role="group" aria-label="<?= e($label) ?>">
        <?php foreach ($values as $name => $value): ?>
            <div class="chart-row"><span><?= e($name) ?></span><span class="chart-track" aria-hidden="true"><i style="--bar:<?= e(100 * $value / $max) ?>%"></i></span><b><?= e($value . $suffix) ?></b></div>
        <?php endforeach; ?>
    </div>
    <?php
}

/**
 * Rentang tanggal statistik dari kalender (?from=YYYY-MM-DD&to=YYYY-MM-DD).
 * Parameter lama ?period=YYYY-MM masih diterima. Tanpa parameter = bulan ini.
 * Rentang dibatasi maksimal 366 hari.
 */
function stats_range(string $from, string $to, string $legacyMonth = ''): array
{
    $parse = function (string $value): ?DateTimeImmutable {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return ($date && $date->format('Y-m-d') === $value && $date->format('Y') >= '2000' && $date->format('Y') <= '2099') ? $date : null;
    };
    $start = $parse($from);
    $finish = $parse($to);
    if (!$start && !$finish && preg_match('/^\d{4}-\d{2}$/', $legacyMonth)) {
        $month = DateTimeImmutable::createFromFormat('!Y-m', $legacyMonth);
        if ($month && $month->format('Y-m') === $legacyMonth) {
            $start = $month;
            $finish = $month->modify('last day of this month');
        }
    }
    if (!$start && !$finish) {
        $start = new DateTimeImmutable('first day of this month 00:00:00');
        $finish = $start->modify('last day of this month');
    } elseif (!$start) {
        $start = $finish->modify('first day of this month');
    } elseif (!$finish) {
        $finish = $start->modify('last day of this month');
    }
    if ($finish < $start) {
        [$start, $finish] = [$finish, $start];
    }
    $clamped = false;
    if ($start->diff($finish)->days > 365) {
        $finish = $start->modify('+365 days');
        $clamped = true;
    }
    $startKey = $start->format('Y-m-d');
    $finishKey = $finish->format('Y-m-d');

    return [
        'start'    => $start,
        'finish'   => $finish,
        'end'      => $finish->modify('+1 day'), // batas akhir eksklusif untuk query
        'days'     => $start->diff($finish)->days + 1,
        'from_key' => $startKey,
        'to_key'   => $finishKey,
        'label'    => $startKey === $finishKey
            ? display_date($startKey)
            : display_date($startKey) . ' – ' . display_date($finishKey),
        'clamped'  => $clamped,
    ];
}

function stats_short_date(DateTimeImmutable $date): string
{
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return (int) $date->format('j') . ' ' . $months[(int) $date->format('n') - 1];
}

function stats_week_label(array $range, int $index): string
{
    $first = $range['start']->modify('+' . ($index * 7) . ' days');
    $last = $first->modify('+6 days');
    if ($last > $range['finish']) {
        $last = $range['finish'];
    }
    return stats_short_date($first) . ($last > $first ? '–' . stats_short_date($last) : '');
}

/**
 * Kelompok batang grafik booking: per 7 hari untuk rentang sampai 62 hari,
 * per bulan untuk rentang yang lebih panjang.
 */
function stats_buckets(array $range): array
{
    $buckets = [];
    if ($range['days'] > 62) {
        $cursor = $range['start']->modify('first day of this month');
        while ($cursor <= $range['finish']) {
            $buckets[panel_month_label($cursor)] = 0;
            $cursor = $cursor->modify('first day of next month');
        }
        return $buckets;
    }
    $weeks = (int) ceil($range['days'] / 7);
    for ($index = 0; $index < $weeks; $index++) {
        $buckets[stats_week_label($range, $index)] = 0;
    }
    return $buckets;
}

function stats_bucket_key(array $range, DateTimeImmutable $date): string
{
    if ($range['days'] > 62) {
        return panel_month_label($date);
    }
    return stats_week_label($range, intdiv($range['start']->diff($date)->days, 7));
}

/**
 * Pemilih rentang tanggal berbentuk kalender (input type="date").
 * $hidden berisi parameter tetap halaman, mis. ['page' => 'reports'].
 */
function stats_range_form(array $range, array $hidden): void
{
    $today = new DateTimeImmutable('today');
    $presets = [
        'Bulan ini'        => [$today->modify('first day of this month'), $today->modify('last day of this month')],
        'Bulan lalu'       => [$today->modify('first day of last month'), $today->modify('last day of last month')],
        '30 hari terakhir' => [$today->modify('-29 days'), $today],
        'Tahun ini'        => [new DateTimeImmutable($today->format('Y') . '-01-01'), new DateTimeImmutable($today->format('Y') . '-12-31')],
    ];
    ?>
    <div class="stack" style="gap: 8px;">
        <form method="get" action="index.php" style="display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap;">
            <?php foreach ($hidden as $name => $value): ?><input type="hidden" name="<?= e($name) ?>" value="<?= e($value) ?>"><?php endforeach; ?>
            <label class="search-label" style="margin: 0;">Dari tanggal
                <input type="date" name="from" value="<?= e($range['from_key']) ?>" min="2000-01-01" max="2099-12-31" style="height: 44px; box-sizing: border-box;" onchange="this.form.to.min = this.value" required>
            </label>
            <label class="search-label" style="margin: 0;">Sampai tanggal
                <input type="date" name="to" value="<?= e($range['to_key']) ?>" min="<?= e($range['from_key']) ?>" max="2099-12-31" style="height: 44px; box-sizing: border-box;" required>
            </label>
            <button class="button small outline" type="submit" style="height: 44px; margin: 0; box-sizing: border-box;">Tampilkan</button>
        </form>
        <small class="muted">
            Pilihan cepat:
            <?php foreach ($presets as $caption => [$presetFrom, $presetTo]): ?>
                <a class="text-arrow" href="<?= e('index.php?' . http_build_query($hidden + ['from' => $presetFrom->format('Y-m-d'), 'to' => $presetTo->format('Y-m-d')])) ?>"><?= e($caption) ?></a>
            <?php endforeach; ?>
            <?php if ($range['clamped']): ?><br>Rentang dibatasi maksimal 1 tahun.<?php endif; ?>
        </small>
    </div>
    <?php
}

function statistics_view(array $rooms, array $bookings, array $requests, array $period, string $tab = 'dashboard', string $role = ''): void
{
    $from = $period['from_key'];
    $to = $period['to_key'];

    // Jumlah booking pada rentang, dikelompokkan menurut tanggal pembuatan.
    $bookingCounts = stats_buckets($period);
    foreach ($bookings as $booking) {
        $created = substr($booking['created_at'], 0, 10);
        if ($created < $from || $created > $to) {
            continue;
        }
        $key = stats_bucket_key($period, DateTimeImmutable::createFromFormat('!Y-m-d', $created));
        if (isset($bookingCounts[$key])) {
            $bookingCounts[$key]++;
        }
    }

    // Pengajuan pembatalan yang diajukan pada rentang.
    $statuses = [];
    foreach ($requests as $request) {
        $requested = substr($request['requested_at'], 0, 10);
        if ($requested >= $from && $requested <= $to) {
            $statuses[$request['status']] = ($statuses[$request['status']] ?? 0) + 1;
        }
    }
    $cancelCounts = [
        'Menunggu' => $statuses['pending'] ?? 0,
        'Disetujui' => $statuses['approved'] ?? 0,
        'Ditolak' => $statuses['rejected'] ?? 0,
    ];

    // Pemakaian stok: malam-unit terpakai dibanding (stok x jumlah hari rentang).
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
            if ($start < $period['start']) {
                $start = $period['start'];
            }
            if ($end > $period['end']) {
                $end = $period['end'];
            }
            if ($end > $start) {
                $used += $booking['quantity'] * $start->diff($end)->days;
            }
        }
        $capacity = $room['total_stock'] * $period['days'];
        $label = isset($stockUsage[$room['name']]) ? $room['name'] . ' #' . $room['id'] : $room['name'];
        $stockUsage[$label] = $capacity > 0 ? min(100, round($used * 100 / $capacity, 1)) : 0;
    }
    ?>
    <div class="box stack">
        <div class="section-heading compact">
            <div><h2>Statistik reservasi</h2><p>Periode <?= e($period['label']) ?> · ringkasan pemesanan dan penggunaan kamar</p></div>
            <?php stats_range_form($period, ['page' => 'panel', 'role' => $role, 'tab' => $tab]); ?>
        </div>
        <div class="report-grid">
            <section><h3>Booking per tanggal pembuatan</h3><?php chart($bookingCounts, 'Jumlah booking per kelompok tanggal'); ?></section>
            <section><h3>Pengajuan pembatalan</h3><?php chart($cancelCounts, 'Jumlah pembatalan per status'); ?></section>
            <section><h3>Pemakaian stok kamar</h3><p class="muted">Persentase malam-unit terpakai</p><?php chart($stockUsage, 'Persentase pemakaian stok per kamar', '%'); ?></section>
        </div>
    </div>
    <?php
}
