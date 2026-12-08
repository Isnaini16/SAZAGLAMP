<?php
function brand(): void
{
    ?>
    <a class="brand" href="<?= e(url()) ?>" aria-label="SAZAGLAMP, beranda"><span class="brand-emblem" aria-hidden="true"></span><span>SAZAGLAMP<span class="brand-dot">.</span></span></a>
    <?php
}

function render_header(string $page, string $title): void
{
    ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Jelajahi enam destinasi glamping di Jawa Tengah bersama SAZAGLAMP.">
    <meta name="theme-color" content="#f7f5ed">
    <title><?= e($title) ?> | SAZAGLAMP</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
</head>
<body>
<a class="skip" href="#konten">Lewati ke konten</a>
<?php if ($page !== 'panel'): ?>
<header class="masthead<?= $page === 'home' ? ' on-photo' : '' ?>">
    <div class="wrap topbar">
        <?php brand(); ?>
        <nav class="topnav" aria-label="Navigasi utama">
            <?php foreach (['home' => 'Beranda', 'destinations' => 'Destinasi', 'articles' => 'Jurnal', 'guide' => 'Cara Reservasi'] as $item => $label): ?>
                <?php $active = $page === $item || ($item === 'destinations' && in_array($page, ['branch', 'room'], true)) || ($item === 'articles' && $page === 'article'); ?>
                <a href="<?= e(url($item)) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="top-actions">
            <a class="link-dark" href="<?= e(url('track')) ?>">Cek Booking</a>

            <?php if (!empty($_SESSION['user_id'])): ?>

                <?php if ($_SESSION['role'] === 'user'): ?>

                    <a class="button small" href="<?= e(url('account')) ?>">
                        Akun Saya
                    </a>

                <?php else: ?>

                    <a class="button small" href="<?= e(url('panel', ['role' => $_SESSION['role'], 'tab' => 'dashboard'])) ?>">
                        Panel Pengelola
                    </a>

                <?php endif; ?>

                <form method="post" action="proses/logout.php" style="margin: 0;">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['logout_token']) ?>">
                    <button type="submit" class="button small outline">Keluar</button>
                </form>

            <?php else: ?>

                <a class="button small" href="<?= e(url('login')) ?>">Masuk <span aria-hidden="true">→</span></a>

            <?php endif; ?>
        </div>

    </div>
</header>
<?php endif; ?>
<main id="konten">
    <?php
}

function render_footer(string $page, string $today): void
{
    ?>
</main>
<?php if ($page !== 'panel'): ?>
<footer class="footer">
    <div class="wrap footer-grid">
        <div><?php brand(); ?><p>Enam destinasi glamping di Jawa Tengah, dari dataran tinggi sampai pesisir.</p></div>
        <div><strong>Jelajahi</strong><a href="<?= e(url('destinations')) ?>">Destinasi</a><a href="<?= e(url('articles')) ?>">Jurnal perjalanan</a><a href="<?= e(url('reports')) ?>">Statistik reservasi</a></div>
        <div><strong>Reservasi</strong><a href="<?= e(url('guide')) ?>">Cara reservasi</a><a href="<?= e(url('track')) ?>">Cek booking</a><a href="<?= e(url('guide')) ?>#kontak">Kontak</a></div>
        <div><strong>Akun</strong><a href="<?= e(url('login')) ?>">Masuk</a><a href="<?= e(url('register')) ?>">Daftar</a></div>
    </div>
    <div class="wrap footer-bottom"><span>© <?= e(substr($today, 0, 4)) ?> SAZAGLAMP</span><span>Prototipe tugas Pemrograman Web · PTIK</span></div>
</footer>
<?php endif; ?>
</body>
</html>
    <?php
}

function intro(string $eyebrow, string $title, string $description): void
{
    ?>
    <header class="intro">
        <div class="wrap"><p class="eyebrow"><span></span><?= e($eyebrow) ?></p><h1><?= e($title) ?></h1><p><?= e($description) ?></p></div>
    </header>
    <?php
}

function dates_fields(string $checkIn, string $checkOut, string $today): void
{
    ?>
    <label>Check-in<input name="check_in" type="date" min="<?= e($today) ?>" value="<?= e($checkIn) ?>" required></label>
    <label>Check-out<input name="check_out" type="date" min="<?= e($today) ?>" value="<?= e($checkOut) ?>" required></label>
    <?php
}

function destination_card(array $branch, array $rooms, array $dates = []): void
{
    $link = url('branch', ['branch' => $branch['slug']] + $dates);
    ?>
    <article class="destination-card">
        <a class="card-image" href="<?= e($link) ?>" aria-label="Lihat <?= e(brand_name($branch['name'])) ?>">
            <img src="<?= e(photo($branch['id'])) ?>" alt="" loading="lazy"><span class="photo-label"><?= e(explode(',', $branch['location'])[0]) ?></span>
        </a>
        <div class="card-body">
            <h3><a href="<?= e($link) ?>"><?= e(brand_name($branch['name'])) ?></a></h3>
            <p><?= e($branch['description']) ?></p>
            <div class="card-end"><span><small>Mulai dari</small><b><?= e(rupiah(starting_price($rooms, $branch['id']))) ?></b> / malam</span><a class="round-link" href="<?= e($link) ?>" aria-label="Lihat <?= e(brand_name($branch['name'])) ?>">→</a></div>
        </div>
    </article>
    <?php
}

/**
 * Kartu destinasi untuk carousel beranda (gaya coverflow, foto penuh).
 */
function destination_slide(array $branch, array $rooms, int $index): void
{
    $link = url('branch', ['branch' => $branch['slug']]);
    $name = brand_name($branch['name']);
    $roomCount = count(array_filter($rooms, function ($room) use ($branch) {
        return $room['branch_id'] === $branch['id'] && $room['is_active'];
    }));
    ?>
    <article class="df-card" data-index="<?= e($index) ?>" aria-roledescription="slide" aria-label="<?= e($name) ?>">
        <img src="<?= e(photo($branch['id'])) ?>" alt="" loading="lazy">
        <div class="df-top">
            <h3><?= e(str_replace('SAZAGLAMP ', '', $name)) ?></h3>
            <span class="df-price"><?= e(rupiah(starting_price($rooms, $branch['id']))) ?></span>
        </div>
        <div class="df-bottom">
            <p><?= e($branch['description']) ?></p>
            <div class="df-chips">
                <span><?= e(trim(explode(',', $branch['location'])[0])) ?></span>
                <span><?= e($roomCount) ?> tipe kamar</span>
            </div>
            <a class="df-button" href="<?= e($link) ?>" tabindex="-1">Lihat destinasi</a>
        </div>
    </article>
    <?php
}

function journal_card(array $article): void
{
    $link = url('article', ['article' => $article['slug']]);
    ?>
    <article class="destination-card journal-card">
        <a class="card-image" href="<?= e($link) ?>" aria-label="Baca <?= e($article['title']) ?>"><img src="<?= e(journal_photo($article['id'])) ?>" alt="" loading="lazy"></a>
        <div class="card-body"><h3><a href="<?= e($link) ?>"><?= e($article['title']) ?></a></h3><p><?= e($article['excerpt']) ?></p><a class="text-arrow" href="<?= e($link) ?>">Baca artikel <span aria-hidden="true">→</span></a></div>
    </article>
    <?php
}

/**
 * Kartu jurnal untuk beranda: kartu pertama disorot, sisanya kalem.
 */
function journal_spot(array $article, bool $featured): void
{
    $link = url('article', ['article' => $article['slug']]);
    $date = !empty($article['published_at']) ? display_date(substr((string) $article['published_at'], 0, 10)) : '';
    ?>
    <article class="js-card<?= $featured ? ' is-featured' : '' ?>">
        <a class="js-image" href="<?= e($link) ?>" aria-label="Baca <?= e($article['title']) ?>"><img src="<?= e(journal_photo($article['id'])) ?>" alt="" loading="lazy"></a>
        <div class="js-body">
            <p class="js-meta"><?= $featured ? 'Artikel pilihan' : 'Jurnal' ?><?= $date !== '' ? ' · ' . e($date) : '' ?></p>
            <h3><a href="<?= e($link) ?>"><?= e($article['title']) ?></a></h3>
            <p class="js-excerpt"><?= e($article['excerpt']) ?></p>
            <a class="js-link" href="<?= e($link) ?>">Baca artikel <span aria-hidden="true">→</span></a>
        </div>
    </article>
    <?php
}

function status_badge(string $status): void
{
    $labels = [
        'confirmed' => 'Terkonfirmasi', 'pending_payment' => 'Menunggu pembayaran',
        'checked_in' => 'Check-in', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan',
        'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak',
        'not_applicable' => 'Tanpa refund', 'paid' => 'Lunas',
        'draft' => 'Draf', 'published' => 'Terbit', 'active' => 'Aktif', 'inactive' => 'Nonaktif',
    ];
    ?><span class="badge <?= e($status) ?>"><?= e($labels[$status] ?? ucfirst($status)) ?></span><?php
}

function booking_details(array $booking, array $rooms): void
{
    $room = find_by($rooms, 'id', (string) $booking['room_type_id']);
    $details = [
        'Kamar' => $room['name'],
        'Jadwal' => booking_dates($booking),
        'Unit dan tamu' => $booking['quantity'] . ' unit · ' . $booking['guest_count'] . ' tamu',
        'Asuransi' => rupiah($booking['insurance_fee']),
        'Total' => rupiah($booking['total_amount']),
    ];
    ?>
    <dl class="details">
        <div><dt>Kode booking</dt><dd class="booking-code"><?= e($booking['booking_code']) ?></dd></div>
        <?php foreach ($details as $label => $value): ?><div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?>
    </dl>
    <?php
}

function checklist_items(): array
{
    return [
        'check_in' => ['Kebersihan kamar', 'Kondisi fasilitas', 'Penyerahan kunci'],
        'check_out' => ['Pengembalian kunci', 'Pemeriksaan kamar'],
    ];
}
