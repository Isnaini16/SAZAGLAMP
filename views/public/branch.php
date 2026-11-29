<?php $dates = array_filter(['check_in' => $checkIn, 'check_out' => $checkOut]); ?>
<?php $location = $branch; $title = brand_name($location['name']); ?>
<section class="wrap section detail-section">
    <?php require __DIR__ . '/../shared/destination-header.php'; ?>
    <div class="section-heading section-inset"><div><h2>Pilihan menginap</h2><p>Pilih kapasitas, fasilitas, dan tarif yang sesuai kebutuhanmu.</p></div></div>
    <div class="cards">
        <?php foreach ($data['room_types'] as $unit): ?>
        <?php if ($unit['branch_id'] !== $location['id'] || !$unit['is_active']) continue; ?>
        <article class="destination-card">
            <div class="card-body room-card">
                <p class="eyebrow"><span></span><?= e(find_by($data['room_categories'], 'id', (string) $unit['category_id'])['name']) ?></p>
                <h3><?= e($unit['name']) ?></h3><p><?= e($unit['facilities']) ?></p><p>Kapasitas <?= e($unit['capacity']) ?> tamu per unit</p>
                <div class="card-end"><span><b><?= e(rupiah($unit['price_per_night'])) ?></b> / malam</span><a class="button outline small" href="<?= e(url('room', ['room' => $unit['id']] + $dates)) ?>">Detail kamar <span aria-hidden="true">→</span></a></div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</section>
