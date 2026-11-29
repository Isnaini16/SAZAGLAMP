<?php intro('Panduan menginap', 'Cara reservasi.', 'Mulai dari memilih kamar sampai menunjukkan kartu menginap saat tiba.'); ?>
<div class="wrap section split guide-layout">
    <section class="box">
        <h2>Langkah pemesanan</h2>
        <ol class="steps"><li><b>Pilih tujuan dan tipe kamar</b><p>Lihat fasilitas, kapasitas, dan tarif per malam.</p></li><li><b>Isi tanggal dan data tamu</b><p>Tentukan check-in, check-out, jumlah unit, dan kontak. Tambahkan asuransi bila diperlukan.</p></li><li><b>Selesaikan pembayaran</b><p>Simpan kode booking yang muncul setelah pembayaran dikonfirmasi.</p></li><li><b>Tunjukkan kartu menginap</b><p>Masukkan kode serta email atau telepon pemesan pada halaman Cek Booking.</p></li></ol>
        <a class="button" href="<?= e(url('destinations')) ?>">Pilih destinasi <span aria-hidden="true">→</span></a>
    </section>
    <div class="stack">
        <section class="box" id="asuransi"><p class="eyebrow"><span></span> Stay Protection</p><h2>Asuransi tambahan</h2><p>Biaya Rp50.000 per reservasi. Pengajuan lebih dari 3 hari sebelum check-in mendapat refund 100%. Pada 3 hari atau kurang, refund 50%.</p><p>Ajukan pembatalan melalui riwayat pesanan. Status persetujuan serta catatan refund ditampilkan di akun.</p></section>
        <section class="box" id="kontak"><h2>Kontak</h2><p>Layanan reservasi SAZAGLAMP</p><a class="text-arrow" href="mailto:reservasi@sazaglamp.test">reservasi@sazaglamp.test</a><p class="muted">Alamat email contoh untuk prototipe.</p></section>
    </div>
</div>
