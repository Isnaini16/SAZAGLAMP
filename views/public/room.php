<?php $dates = array_filter(['check_in' => $checkIn, 'check_out' => $checkOut]); ?>
<?php
$location = find_by($data['branches'], 'id', (string) $room['branch_id']);
$title = $room['name'];
?>
<?php require __DIR__ . '/../shared/destination-header.php'; ?>
<section class="wrap section detail-section">
    <div class="rm-heading rm-heading-small">
        <p class="rm-kicker">Detail kamar</p>
        <h2>Pilih masa menginapmu</h2>
    </div>
    <?php $category = find_by($data['room_categories'], 'id', (string) $room['category_id']); ?>
    <article class="rd-card">
        <div class="rd-photo">
            <img src="<?= e(photo($location['id'])) ?>" alt="">
            <span class="rd-pill"><?= e(explode(',', $location['location'])[0]) ?></span>
        </div>
        <div class="rd-main">
            <h3><?= e($room['name']) ?></h3>
            <div class="rd-tags">
                <?php if ($category): ?><span class="rd-chip"><?= e($category['name']) ?></span><?php endif; ?>
                <span class="rd-meta"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.8 3.6-6 7-6s6.2 2.2 7 6"/></svg><?= e($room['capacity']) ?> tamu per unit</span>
            </div>
            <ul class="rd-facilities">
                <?php foreach (explode(',', (string) $room['facilities']) as $facility): ?><li><?= e(trim($facility)) ?></li><?php endforeach; ?>
            </ul>
            <p class="rd-note">Ketersediaan bergantung pada tanggal yang kamu pilih.</p>
        </div>
        <aside class="rd-side">
            <p class="rd-label">Tarif per unit</p>
            <p class="rd-price"><b><?= e(rupiah($room['price_per_night'])) ?></b> per malam</p>
            <a class="rd-button" href="<?= e(url('booking', ['room' => $room['id']] + $dates)) ?>">Pesan kamar <span aria-hidden="true">→</span></a>
            <p class="rd-tip">Asuransi tersedia sebagai pilihan saat reservasi.</p>
        </aside>
    </article>
</section>
