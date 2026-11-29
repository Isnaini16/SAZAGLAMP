<?php intro('Reservasi SAZAGLAMP', 'Rencanakan waktu menginap.', 'Pilih tipe kamar, tentukan jadwal, dan lengkapi data kontak pemesan.'); ?>
<div class="wrap section split">
    <form method="post" class="box stack" id="booking-form">
        <h2>Detail reservasi</h2>
        <label>Tipe kamar<select name="room_type_id" required><option value="">Pilih tipe kamar</option><?php foreach ($data['room_types'] as $unit): $location = find_by($data['branches'], 'id', (string) $unit['branch_id']); ?><option value="<?= e($unit['id']) ?>" <?= $room && $room['id'] === $unit['id'] ? 'selected' : '' ?>><?= e($unit['name'] . ' · ' . $location['location']) ?></option><?php endforeach; ?></select></label>
        <div class="form-grid"><?php dates_fields($checkIn, $checkOut, $today); ?><label>Jumlah unit<input type="number" name="quantity" min="1" value="1" required></label><label>Jumlah tamu<input type="number" name="guest_count" min="1" value="2" required></label></div>
        <h3>Kontak pemesan</h3>
        <label>Nama lengkap<input name="contact_name" maxlength="100" autocomplete="name" required></label>
        <div class="form-grid"><label>Email<input type="email" name="contact_email" maxlength="150" autocomplete="email" required></label><label>Nomor telepon<input type="tel" name="contact_phone" maxlength="20" autocomplete="tel" required></label></div>
        <label class="check-card"><input type="checkbox" name="insurance_plan_id" value="1"><span><b>Tambahkan SAZAGLAMP Stay Protection</b><small>Rp50.000 per reservasi. Refund 100% untuk pembatalan lebih dari 3 hari sebelum check-in dan 50% untuk 3 hari atau kurang.</small></span></label>
        <button class="button full" type="submit" disabled>Lanjut ke pembayaran <span aria-hidden="true">→</span></button>
    </form>
    <aside class="box sticky">
        <p class="eyebrow"><span></span> Ringkasan pesanan</p><h2><?= e($room['name'] ?? 'Pilih kamar') ?></h2>
        <dl class="details"><div><dt>Tarif per malam</dt><dd><?= isset($room) ? e(rupiah($room['price_per_night'])) : '—' ?></dd></div><div><dt>Durasi × unit</dt><dd>—</dd></div><div><dt>Ketersediaan</dt><dd>—</dd></div><div><dt>Asuransi</dt><dd>—</dd></div></dl>
        <div class="total-row"><span>Total perkiraan</span><strong>—</strong></div>
    </aside>
</div>
