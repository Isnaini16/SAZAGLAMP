<?php $dates = array_filter(['check_in' => $checkIn, 'check_out' => $checkOut]); ?>
<?php
// Angka ringkas untuk banner (hanya tampilan, dari data yang sudah dimuat).
$activeRooms = array_filter($data['room_types'], function ($room) { return $room['is_active']; });
$lowestPrice = $activeRooms ? min(array_column($activeRooms, 'price_per_night')) : 0;
?>
<header class="dx-hero">
    <div class="wrap dx-hero-inner">
        <div class="dx-hero-text">
            <p class="eyebrow"><span></span> Destinasi SAZAGLAMP</p>
            <h1>Temukan tempat <em>beristirahat.</em></h1>
            <p>Satu pilihan penginapan bisa membawa kamu dari lereng gunung ke tepi pantai.</p>
            <ul class="dx-stats">
                <li><b><?= e(count($data['branches'])) ?></b> destinasi</li>
                <li><b><?= e(count($activeRooms)) ?></b> tipe kamar</li>
                <li>mulai <b><?= e(rupiah($lowestPrice)) ?></b>/malam</li>
            </ul>
        </div>
        <div class="dx-hero-photo"><img src="<?= e(photo($branch['id'] ?? 6)) ?>" alt=""></div>
    </div>
</header>
<section class="wrap section section-tight dx-page">
    <nav class="dx-filter" aria-label="Filter destinasi">
        <a class="dx-tile <?= !$branch ? 'active' : '' ?>" href="<?= e(url('destinations', $dates)) ?>" <?= !$branch ? 'aria-current="page"' : '' ?>>Semua lokasi</a>
        <?php foreach ($data['branches'] as $item): $isActive = $branch && $item['id'] === $branch['id']; ?>
            <a class="dx-tile <?= $isActive ? 'active' : '' ?>" href="<?= e(url('destinations', ['branch' => $item['slug']] + $dates)) ?>" <?= $isActive ? 'aria-current="page"' : '' ?>><?= e(explode(',', $item['location'])[0]) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="dx-list-head"><p class="eyebrow"><span></span> <?= $branch ? 'Lokasi terpilih' : 'Semua lokasi' ?></p><h2><?= $branch ? e(brand_name($branch['name'])) : 'Pilih destinasimu' ?></h2></div>
    <?php if ($checkIn && $checkOut): ?><p class="notice">Tanggal pilihan <?= e($checkIn) ?> sampai <?= e($checkOut) ?>. Pilih kamar untuk melihat rincian reservasi.</p><?php endif; ?>
    <div class="cards">
        <?php foreach ($branch ? [$branch] : $data['branches'] as $item): destination_card($item, $data['room_types'], $dates); endforeach; ?>
    </div>
</section>
