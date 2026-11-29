<div class="wrap section">
    <div class="auth-shell">
        <div class="auth-image"><div><p class="eyebrow on-dark"><span></span> Akun SAZAGLAMP</p><h2>Sampai jumpa<br>di alam terbuka.</h2></div></div>
        <div class="box auth-box">
            <h1>Masuk.</h1><p>Buka riwayat reservasi atau masuk ke panel pengelola.</p>
            <form method="post" id="login-form" class="stack">
                <label>Email<input type="email" name="email" autocomplete="username" maxlength="150" required></label>
                <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
                <button type="submit" class="button full" disabled>Masuk <span aria-hidden="true">→</span></button>
            </form>
            <p>Belum punya akun? <a class="text-arrow" href="<?= e(url('register')) ?>">Daftar</a></p>
        </div>
    </div>
</div>
