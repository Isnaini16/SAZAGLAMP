<?php
$action = query('form');
$item = find_by($rows[$tab], 'id', query('id'));
$isRecord = isset($recordNames[$tab]);
$isEditor = $isRecord && ($action === 'add' || ($action === 'edit' && $item));
$isDelete = $isRecord && $action === 'delete' && $item;
$isDetail = $tab === 'bookings' && $action === 'detail' && $item;
$isStay = $tab === 'stays' && $action === 'stay' && $item;
$isReview = $tab === 'cancellations' && $action === 'review' && ($item['status'] ?? '') === 'pending';
$isRefund = $tab === 'cancellations' && $action === 'refund' && ($item['refund_status'] ?? '') === 'pending';
if (!$isEditor && !$isDelete && !$isDetail && !$isStay && !$isReview && !$isRefund) {
    return;
}

$back = e(panel_url($tab, $role));
?>
<section class="box stack panel-form" id="form-panel" aria-labelledby="form-title">
    <?php if ($isEditor):
        $activeOptions = [1 => 'Aktif', 0 => 'Nonaktif'];
        $fields = [
            'rooms' => [
                'name' => ['Nama kamar', 'text', true], 'branch_id' => ['Cabang', 'select', true, $branchOptions],
                'category_id' => ['Kategori', 'select', true, array_column($data['room_categories'], 'name', 'id')],
                'capacity' => ['Kapasitas per unit', 'positive', true], 'total_stock' => ['Stok total', 'number', true],
                'price_per_night' => ['Tarif per malam (Rp)', 'number', true], 'facilities' => ['Fasilitas', 'textarea', false],
                'description' => ['Deskripsi', 'textarea', false], 'cover_image' => ['Path gambar', 'text', false],
                'is_active' => ['Status', 'select', true, $activeOptions],
            ],
            'categories' => ['name' => ['Nama kategori', 'text', true], 'description' => ['Deskripsi', 'textarea', false]],
            'articles' => [
                'title' => ['Judul', 'text', true], 'slug' => ['Slug', 'text', true], 'excerpt' => ['Ringkasan', 'textarea', false],
                'content' => ['Isi artikel', 'textarea', true], 'cover_image' => ['Path gambar', 'text', false],
                'status' => ['Status', 'select', true, ['draft' => 'Draf', 'published' => 'Terbit']],
            ],
            'users' => [
                'name' => ['Nama', 'text', true], 'email' => ['Email', 'email', true], 'phone' => ['Telepon', 'tel', false],
                'address' => ['Alamat', 'textarea', false], 'role' => ['Peran', 'select', true, ['user' => 'User', 'staff' => 'Staff', 'admin' => 'Admin']],
                'branch_id' => ['Cabang utama staff (bawaan saat login)', 'select', false, $branchOptions],
                'password' => ['Password', 'password', $action === 'add'], 'is_active' => ['Status', 'select', true, $activeOptions],
            ],
        ];
        ?>
        <h2 id="form-title"><?= $action === 'add' ? 'Tambah' : 'Edit' ?> <?= e($recordNames[$tab]) ?></h2>
        <form method="post" class="stack">
            <?= csrf_field() ?>
            <?php if ($item): ?><input type="hidden" name="id" value="<?= e($item['id']) ?>"><?php endif; ?>
            <div class="form-grid">
                <?php foreach ($fields[$tab] as $name => $field):
                    [$label, $type, $required] = $field;
                    $value = $item[$name] ?? '';
                    // Untuk kamar baru, gunakan cabang yang sedang dipilih sebagai default.
                    if ($tab === 'rooms' && $action === 'add' && $name === 'branch_id' && $activeBranch !== 0) {
                        $value = $activeBranch;
                    }
                    ?>
                    <label><?= e($label) ?>
                        <?php if ($type === 'textarea'): ?><textarea name="<?= e($name) ?>" rows="3" <?= $required ? 'required' : '' ?>><?= e($value) ?></textarea>
                        <?php elseif ($type === 'select'): ?>
                            <select name="<?= e($name) ?>" <?= $required ? 'required' : '' ?>>
                                <?php if (!$required): ?><option value="">Pilih cabang</option><?php endif; ?>
                                <?php foreach ($field[3] as $option => $caption): ?><option value="<?= e($option) ?>" <?= (string) $option === (string) $value ? 'selected' : '' ?>><?= e($caption) ?></option><?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input name="<?= e($name) ?>" type="<?= e($type === 'positive' ? 'number' : $type) ?>" value="<?= $type === 'password' ? '' : e($value) ?>" <?= in_array($type, ['number', 'positive'], true) ? 'min="' . ($type === 'positive' ? '1' : '0') . '"' : '' ?> <?= $type === 'password' ? 'minlength="8" autocomplete="new-password"' : '' ?> <?= $required ? 'required' : '' ?>>
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="actions"><button class="button" type="submit">Simpan perubahan</button><a class="button outline" href="<?= $back ?>">Kembali</a></div>
        </form>
    <?php elseif ($isDelete): ?>
        <h2 id="form-title">Konfirmasi hapus</h2>
        <p><?= e($item['name'] ?? $item['title']) ?></p>
        <form method="post" class="actions">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($item['id']) ?>">
            <button class="button" type="submit">Hapus</button><a class="button outline" href="<?= $back ?>">Batal</a>
        </form>
    <?php elseif ($isDetail):
        $payment = find_by($data['payments'], 'booking_id', (string) $item['id']);
        ?>
        <h2 id="form-title">Detail transaksi</h2>
        <div><?php status_badge($item['status']); ?></div>
        <?php booking_details($item, $data['room_types']); ?>
        <?php if ($payment): ?><p>Pembayaran <?php status_badge($payment['status']); ?></p><?php endif; ?>
        <?php
        $cancel = null;
        foreach (array_reverse($requests) as $candidate) {
            if ($candidate['booking_id'] === $item['id']) {
                $cancel = $candidate;
                break;
            }
        }
        ?>
        <?php if ($cancel): ?>
            <h3>Pengajuan pembatalan</h3>
            <p>Status pengajuan <?php status_badge($cancel['status']); ?></p>
            <?php if ($cancel['status'] === 'pending'): ?>
                <?php panel_review_form($cancel, $item, $data, $role, panel_url($tab, $role)); ?>
            <?php else: ?>
                <p><b>Alasan tamu:</b> <?= e($cancel['reason']) ?></p>
                <?php if ($cancel['staff_notes']): ?><p><b>Catatan staff:</b> <?= e($cancel['staff_notes']) ?></p><?php endif; ?>
                <?php if ($cancel['status'] === 'approved'): ?>
                    <p><b>Refund:</b> <?= e($cancel['refund_percentage']) ?>% · <?= e(rupiah($cancel['refund_amount'])) ?> <?php status_badge($cancel['refund_status']); ?></p>
                    <?php if ($cancel['refund_notes']): ?><p><b>Catatan refund:</b> <?= e($cancel['refund_notes']) ?></p><?php endif; ?>
                    <?php if ($cancel['refund_status'] === 'pending'): ?><p><?php panel_link('Catat refund', 'cancellations', $role, 'refund', (int) $cancel['id']); ?></p><?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
        <a class="button outline" href="<?= $back ?>">Kembali</a>
    <?php elseif ($isStay):
        $stay = find_by($data['stays'], 'booking_id', (string) $item['id']);
        ?>
        <h2 id="form-title">Serah terima kamar</h2>
        <?php booking_details($item, $data['room_types']); ?>
        <form method="post" class="stack">
                        <?= csrf_field() ?>
            <input type="hidden" name="booking_id" value="<?= e($item['id']) ?>">
            <?php foreach (checklist_items() as $stage => $items): ?>
                <h3><?= $stage === 'check_in' ? 'Check-in' : 'Check-out' ?></h3>
                <?php foreach ($items as $index => $label):
                    $checked = false;
                    foreach ($data['stay_checklists'] as $entry) {
                        if ($entry['stay_id'] === ($stay['id'] ?? null) && $entry['stage'] === $stage && $entry['item_name'] === $label) {
                            $checked = (bool) $entry['is_checked'];
                        }
                    }
                    ?>
                    <label class="check-item"><input type="checkbox" name="<?= e($stage . '_' . $index) ?>" <?= $checked ? 'checked' : '' ?>><?= e($label) ?></label>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <label>Catatan menginap<textarea name="notes" rows="3"><?= e($stay['notes'] ?? '') ?></textarea></label>
            <div class="actions">
                <?php if ($item['status'] === 'confirmed'): ?>
                    <button class="button" type="submit" name="stage" value="check_in">Proses check-in</button>
                <?php elseif ($item['status'] === 'checked_in'): ?>
                    <button class="button" type="submit" name="stage" value="check_out">Proses check-out</button>
                <?php endif; ?>
                <button class="button outline" type="submit">Simpan checklist</button><a class="button outline" href="<?= $back ?>">Kembali</a>
            </div>
        </form>
    <?php elseif ($isReview):
        $booking = find_by($bookings, 'id', (string) $item['booking_id']);
        ?>
        <h2 id="form-title">Terima / tolak pembatalan</h2>
        <?php booking_details($booking, $data['room_types']); ?>
        <?php panel_review_form($item, $booking, $data, $role, panel_url($tab, $role)); ?>
    <?php else: ?>
        <h2 id="form-title">Catat refund</h2>
        <p>Nominal <?= e(rupiah($item['refund_amount'])) ?></p>
        <form method="post" class="stack">
        <?= csrf_field() ?>
            <input type="hidden" name="request_id" value="<?= e($item['id']) ?>">
            <label>Catatan refund<textarea name="refund_notes" maxlength="1000" rows="3" required></textarea></label>
            <div class="actions"><button class="button" type="submit">Tandai refund selesai</button><a class="button outline" href="<?= $back ?>">Kembali</a></div>
        </form>
    <?php endif; ?>
</section>
