<header class="dh-hero">
    <img src="<?= e(photo($location['id'])) ?>" alt="Ilustrasi penginapan">
    <div class="wrap dh-inner">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="<?= e(url('destinations', $dates)) ?>">Destinasi</a><span>/</span><?php if ($page === 'room'): ?><a href="<?= e(url('branch', ['branch' => $location['slug']] + $dates)) ?>"><?= e(brand_name($location['name'])) ?></a><span>/</span><?php endif; ?><span><?= e($title) ?></span></nav>
        <p class="eyebrow on-dark"><span></span><?= e($location['location']) ?></p>
        <h1><?= e($title) ?></h1>
        <p><?= e($room['description'] ?? $location['description']) ?></p>
    </div>
</header>
