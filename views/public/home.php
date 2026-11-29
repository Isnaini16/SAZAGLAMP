<section class="hero">
    <div class="wrap hero-inner">
        <p class="eyebrow on-dark"><span></span> Glamping di Jawa Tengah</p>
        <h1>Jeda sejenak,<br><em>lebih dekat ke alam.</em></h1>
        <p class="hero-copy">Bangun dengan udara sejuk, habiskan sore di teras, dan temukan penginapan yang pas untuk liburanmu.</p>
        <a class="button lime" href="<?= e(url('destinations')) ?>">Jelajahi Destinasi <span aria-hidden="true">→</span></a>
        <span class="hero-caption"><span aria-hidden="true">◇</span> Ilustrasi suasana SAZAGLAMP</span>
    </div>
</section>
<div class="wrap booking-bar-wrap">
    <form class="booking-bar" action="index.php" method="get">
        <input type="hidden" name="page" value="destinations">
        <label>Destinasi<select name="branch"><option value="">Semua destinasi</option><?php foreach ($data['branches'] as $item): ?><option value="<?= e($item['slug']) ?>"><?= e(brand_name($item['name'])) ?></option><?php endforeach; ?></select></label>
        <?php dates_fields('', '', $today); ?>
        <button class="button" type="submit">Cari penginapan <span aria-hidden="true">→</span></button>
    </form>
</div>
<section class="wrap section destination-section">
    <div class="section-heading"><div><p class="eyebrow"><span></span> Destinasi pilihan</p><h2>Mau bangun di mana?</h2><p>Dari kabut Dieng hingga hutan pinus Tawangmangu.</p></div><a class="button outline" href="<?= e(url('destinations')) ?>">Lihat semua lokasi <span aria-hidden="true">→</span></a></div>
    <div class="cards">
        <?php foreach (array_slice($data['branches'], 0, 3) as $item): destination_card($item, $data['room_types']); endforeach; ?>
    </div>
</section>
<section class="feature-strip">
    <div class="wrap feature-inner"><div><p class="eyebrow on-dark"><span></span> SAZAGLAMP Stay Protection</p><h2>Rencana bisa berubah.</h2><p>Tambahkan asuransi Rp50.000 per reservasi untuk opsi refund saat mengajukan pembatalan.</p></div><a class="button lime" href="<?= e(url('guide')) ?>#asuransi">Lihat aturan asuransi <span aria-hidden="true">→</span></a></div>
</section>
<section class="wrap section">
    <div class="section-heading"><div><p class="eyebrow"><span></span> Jurnal SAZAGLAMP</p><h2>Sebelum berangkat.</h2></div><a class="button outline" href="<?= e(url('articles')) ?>">Buka jurnal <span aria-hidden="true">→</span></a></div>
    <div class="cards"><?php foreach ($data['articles'] as $entry): journal_card($entry); endforeach; ?></div>
</section>
