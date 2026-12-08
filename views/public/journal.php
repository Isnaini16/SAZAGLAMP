<div class="ar-page">
<header class="wrap ar-head">
    <p class="eyebrow"><span></span> Bacaan SAZAGLAMP</p>
    <h1>Artikel</h1>
</header>
<section class="wrap ar-wrap">
    <div class="ar-grid">
        <?php foreach ($data['articles'] as $entry): if ($entry['status'] === 'published'):
            $link = url('article', ['article' => $entry['slug']]);
            $date = !empty($entry['published_at']) ? display_date(substr((string) $entry['published_at'], 0, 10)) : '';
        ?>
            <article class="ar-card">
                <a class="ar-image" href="<?= e($link) ?>" aria-label="Baca <?= e($entry['title']) ?>">
                    <img src="<?= e(journal_photo($entry['id'])) ?>" alt="" loading="lazy">
                    <span class="ar-tag"><?= $date !== '' ? e($date) : 'Artikel' ?></span>
                </a>
                <h2><a href="<?= e($link) ?>"><?= e($entry['title']) ?></a></h2>
                <p><?= e($entry['excerpt']) ?></p>
            </article>
        <?php endif; endforeach; ?>
    </div>
</section>
</div>
