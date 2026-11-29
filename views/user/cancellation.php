<?php if (query('section') === 'cancel'): ?>
    <form method="post" class="box stack" id="pembatalan">
        <h2>Ajukan pembatalan</h2>
        <p>Kode booking <b class="booking-code"><?= e($target['booking_code']) ?></b></p>
        <input type="hidden" name="booking_id" value="<?= e($target['id']) ?>">
        <label>Alasan pembatalan<textarea name="reason" rows="4" maxlength="1000" required></textarea></label>
        <div class="actions"><button class="button" type="submit" disabled>Kirim pengajuan</button><a class="button outline" href="<?= e(url('account')) ?>">Kembali</a></div>
    </form>
<?php else: ?>
    <section class="box stack"><h2>Pembatalan</h2><p>Periksa hasil pengajuan, catatan pengelola, dan refund pada kolom Pembatalan di riwayat reservasi.</p></section>
<?php endif; ?>
