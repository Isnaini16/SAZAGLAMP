<?php
// Membuat token keamanan form
if (empty($_SESSION['register_token'])) {
    $_SESSION['register_token'] = bin2hex(random_bytes(32));
}

// Mengambil pesan kesalahan dan input sebelumnya
$registerError = $_SESSION['register_error'] ?? '';
$old = $_SESSION['register_old'] ?? [];

unset($_SESSION['register_error']);
unset($_SESSION['register_old']);
?>

<div class="wrap section">
    <div class="auth-shell">
        <div class="auth-image"><div><p class="eyebrow on-dark"><span></span> Akun SAZAGLAMP</p><h2>Sampai jumpa<br>di alam terbuka.</h2></div></div>
        <div class="box auth-box">
            <h1>Daftar.</h1><p>Buat akun untuk menyimpan dan melihat riwayat menginapmu.</p>

            <?php if ($registerError !== ''): ?>
                <div role="alert" style="background: #F3E2DF; color: #A34545; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px;">
                    <?= e($registerError) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="proses/register.php" id="register-form" class="stack">

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['register_token']) ?>">

                <label>Nama lengkap<input name="name" autocomplete="name" maxlength="100" value="<?= e($old['name'] ?? '') ?>" required></label>

                <label>Email<input type="email" name="email" autocomplete="email" maxlength="150" value="<?= e($old['email'] ?? '') ?>" required></label>

                <label>Nomor telepon<input type="tel" name="phone" autocomplete="tel" maxlength="20" value="<?= e($old['phone'] ?? '') ?>"></label>

                <label>Password<input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required></label>

                <label>Ulangi password<input type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required></label>

                <button type="submit" class="button full">Daftar <span aria-hidden="true">→</span></button>

            </form>
            <p>Sudah punya akun? <a class="text-arrow" href="<?= e(url('login')) ?>">Masuk</a></p>
        </div>
    </div>
</div>