<?php
// Mengambil profil pengguna yang sedang login
$profile = $currentUser;

// Menangani kolom profil yang masih kosong
$profile['phone'] = $profile['phone'] ?? '';
$profile['address'] = $profile['address'] ?? '';

?>

<header class="ac-hero">
    <div class="wrap ac-hero-inner">
        <p class="eyebrow on-dark"><span></span> Akun SAZAGLAMP</p>
        <h1>Selamat datang, <em><?= e($profile['name']) ?>!</em></h1>
        <p>Kamu berhasil masuk ke akun SAZAGLAMP.</p>
    </div>
</header>

<div class="wrap section stack">

    <?php require __DIR__ . '/reservation-history.php'; ?>

    <div class="split">

        <?php require __DIR__ . '/profile.php'; ?>

        <?php require __DIR__ . '/cancellation.php'; ?>

    </div>
</div>