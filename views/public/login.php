<?php
// Membuat token keamanan login
if (empty($_SESSION['login_token'])) {
    $_SESSION['login_token'] = bin2hex(random_bytes(32));
}

// Mengambil pesan kesalahan dan email sebelumnya
$loginError = $_SESSION['login_error'] ?? '';
$oldEmail = $_SESSION['login_old_email'] ?? '';

unset($_SESSION['login_error']);
unset($_SESSION['login_old_email']);
?>

<div class="wrap section">
    <div class="auth-shell">
        <div class="auth-image"><div><p class="eyebrow on-dark"><span></span> Akun SAZAGLAMP</p><h2>Sampai jumpa<br>di alam terbuka.</h2></div></div>
        <div class="box auth-box">
            <h1>Masuk.</h1><p>Buka riwayat reservasi atau masuk ke panel pengelola.</p>

            <?php if (!empty($_SESSION['register_success'])): ?>

                <div role="status" style="
                    background: #E2EDDF;
                    color: #346448;
                    padding: 12px 16px;
                    border-radius: 8px;
                    margin-bottom: 16px;
                    font-size: 14px;
                ">
                    <?= e($_SESSION['register_success']) ?>
                </div>

                <?php unset($_SESSION['register_success']); ?>

            <?php endif; ?>

            <?php if ($loginError !== ''): ?>

                <div role="alert" style="
                    background: #F3E2DF;
                    color: #A34545;
                    padding: 12px 16px;
                    border-radius: 8px;
                    margin-bottom: 16px;
                    font-size: 14px;
                ">
                    <?= e($loginError) ?>
                </div>

            <?php endif; ?>

            <form method="post" action="proses/login.php" id="login-form" class="stack">

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['login_token']) ?>">

                <label>Email<input type="email" name="email" autocomplete="username" maxlength="150" value="<?= e($oldEmail) ?>" required></label>

                <label>Password<input type="password" name="password" autocomplete="current-password" required></label>

                <button type="submit" class="button full">Masuk <span aria-hidden="true">→</span></button>

            </form>
            <p>Belum punya akun? <a class="text-arrow" href="<?= e(url('register')) ?>">Daftar</a></p>
        </div>
    </div>
</div>
