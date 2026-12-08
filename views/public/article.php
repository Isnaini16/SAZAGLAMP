<article class="wrap section article-view">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= e(url('articles')) ?>">Artikel</a><span>/</span><span><?= e($article['title']) ?></span></nav>
    <h1><?= e($article['title']) ?></h1>
    <p class="lead"><?= e($article['excerpt']) ?></p>
    <img src="<?= e(journal_photo($article['id'])) ?>" alt="Ilustrasi suasana glamping">
    <div class="article-copy"><p><?= e($article['content']) ?></p>
    <?php
    $reading = [
        1 => ['Sesuaikan kamar dengan jumlah tamu. Perhatikan apakah kapasitas yang ditampilkan berlaku untuk satu unit atau seluruh pesanan.', 'Baca fasilitas yang tercantum di halaman kamar. Kalau kamu bepergian bersama keluarga, kamar mandi pribadi dan ruang berkumpul bisa jadi pertimbangan.', 'Cek waktu perjalanan, prakiraan cuaca, dan kebijakan pembatalan sebelum memilih tanggal.'],
        2 => ['Bawa jaket atau pakaian berlapis untuk malam yang dingin, alas kaki dengan grip yang baik, dan pakaian ganti.', 'Siapkan perlengkapan mandi, pengisi daya, botol minum, serta obat pribadi yang memang kamu gunakan.', 'Simpan kode booking dan kontak yang dipakai saat memesan. Tunjukkan kartu menginap saat tiba.'],
        3 => ['Pilih fasilitas sesuai kebiasaanmu. Teras bisa jadi prioritas jika kamu ingin menghabiskan waktu di luar kamar.', 'Bawa tas kecil berisi kebutuhan harian. Pisahkan pakaian basah dari barang elektronik dan bawa kembali sampahmu jika tempat sampah sulit ditemukan.', 'Beri waktu luang di jadwal untuk menyusuri area penginapan, menikmati udara pagi, atau membaca di teras.'],
    ];
    foreach ($reading[$article['id']] ?? [] as $paragraph): ?><p><?= e($paragraph) ?></p><?php endforeach; ?>
    <a class="text-arrow" href="<?= e(url('articles')) ?>">← Kembali ke artikel</a></div>
</article>
