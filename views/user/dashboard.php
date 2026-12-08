<?php
// Mengambil profil pengguna yang sedang login
$profile = $currentUser;

// Menangani kolom profil yang masih kosong
$profile['phone'] = $profile['phone'] ?? '';
$profile['address'] = $profile['address'] ?? '';

intro('Akun SAZAGLAMP', 'Akun saya.', 'Lihat riwayat menginap, pengajuan pembatalan, dan data kontakmu.');
?>

<div class="wrap section stack">

    <section class="box stack">
        <h2>Selamat datang, <?= e($profile['name']) ?>!</h2>
        <p>Kamu berhasil masuk ke akun SAZAGLAMP.</p>
    </section>

    <?php require __DIR__ . '/reservation-history.php'; ?>

    <div class="split">

        <?php require __DIR__ . '/profile.php'; ?>

        <?php require __DIR__ . '/cancellation.php'; ?>

    </div>
</div>