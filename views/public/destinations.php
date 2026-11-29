<?php $dates = array_filter(['check_in' => $checkIn, 'check_out' => $checkOut]); ?>
<?php intro('Destinasi SAZAGLAMP', 'Temukan tempat beristirahat.', 'Satu pilihan penginapan bisa membawa kamu dari lereng gunung ke tepi pantai.'); ?>
<section class="wrap section section-tight">
    <nav class="filter-row" aria-label="Filter destinasi"><a class="chip <?= !$branch ? 'active' : '' ?>" href="<?= e(url('destinations', $dates)) ?>">Semua lokasi</a><?php foreach ($data['branches'] as $item): ?><a class="chip <?= $branch && $item['id'] === $branch['id'] ? 'active' : '' ?>" href="<?= e(url('destinations', ['branch' => $item['slug']] + $dates)) ?>"><?= e(explode(',', $item['location'])[0]) ?></a><?php endforeach; ?></nav>
    <?php if ($checkIn && $checkOut): ?><p class="notice">Tanggal pilihan <?= e($checkIn) ?> sampai <?= e($checkOut) ?>. Pilih kamar untuk melihat rincian reservasi.</p><?php endif; ?>
    <div class="cards">
        <?php foreach ($branch ? [$branch] : $data['branches'] as $item): destination_card($item, $data['room_types'], $dates); endforeach; ?>
    </div>
</section>
