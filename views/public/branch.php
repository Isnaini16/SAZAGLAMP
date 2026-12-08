<?php $dates = array_filter(['check_in' => $checkIn, 'check_out' => $checkOut]); ?>
<?php $location = $branch; $title = brand_name($location['name']); ?>
<?php require __DIR__ . '/../shared/destination-header.php'; ?>
<section class="wrap section detail-section">
    <div class="rm-heading">
        <span class="rm-watermark" aria-hidden="true">KAMAR</span>
        <p class="rm-kicker">Pilihan menginap</p>
        <h2>Kamar &amp; tenda di <?= e(str_replace('SAZAGLAMP ', '', $title)) ?></h2>
        <p>Pilih kapasitas, fasilitas, dan tarif yang sesuai kebutuhanmu.</p>
    </div>
    <div class="rm-grid">
        <?php $rmIndex = 0; foreach ($data['room_types'] as $unit): ?>
        <?php if ($unit['branch_id'] !== $location['id'] || !$unit['is_active']) continue; ?>
        <?php $roomLink = url('room', ['room' => $unit['id']] + $dates); ?>
        <article class="rm-card">
            <a class="rm-photo" href="<?= e($roomLink) ?>" aria-label="Detail <?= e($unit['name']) ?>">
                <img src="<?= e(photo($location['id'])) ?>" alt="" loading="lazy" style="object-position: <?= ['50% 50%', '15% 60%', '85% 40%', '35% 30%'][$rmIndex % 4] ?>;">
            </a>
            <span class="rm-ribbon"><?= e(find_by($data['room_categories'], 'id', (string) $unit['category_id'])['name']) ?></span>
            <div class="rm-body">
                <p class="rm-price"><b><?= e(rupiah($unit['price_per_night'])) ?></b> / malam</p>
                <h3><a href="<?= e($roomLink) ?>"><?= e($unit['name']) ?></a></h3>
                <ul class="rm-icons">
                    <li><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.8-3.8 3.6-6 7-6s6.2 2.2 7 6"/></svg><?= e($unit['capacity']) ?> tamu</li>
                    <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v10h13V10"/></svg><?= e($unit['total_stock']) ?> unit</li>
                </ul>
                <a class="rm-button" href="<?= e($roomLink) ?>">Detail kamar <span aria-hidden="true">→</span></a>
            </div>
        </article>
        <?php $rmIndex++; endforeach; ?>
    </div>
</section>
