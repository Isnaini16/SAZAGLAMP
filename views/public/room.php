<?php $dates = array_filter(['check_in' => $checkIn, 'check_out' => $checkOut]); ?>
<?php
$location = find_by($data['branches'], 'id', (string) $room['branch_id']);
$title = $room['name'];
?>
<section class="wrap section detail-section">
    <?php require __DIR__ . '/../shared/destination-header.php'; ?>
    <div class="split content-split">
        <section><h2>Fasilitas kamar</h2><div class="filter-row"><?php foreach (explode(',', (string) $room['facilities']) as $facility): ?><span class="chip"><?= e(trim($facility)) ?></span><?php endforeach; ?></div><p>Kapasitas <?= e($room['capacity']) ?> tamu per unit. Ketersediaan bergantung pada tanggal yang kamu pilih.</p></section>
        <aside class="box"><p class="eyebrow"><span></span> Tarif per unit</p><h2><?= e(rupiah($room['price_per_night'])) ?></h2><p>Per malam. Asuransi tersedia sebagai pilihan saat reservasi.</p><a class="button full" href="<?= e(url('booking', ['room' => $room['id']] + $dates)) ?>">Pesan kamar <span aria-hidden="true">→</span></a></aside>
    </div>
</section>
