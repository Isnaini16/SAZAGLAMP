<div class="wrap section">
    <div class="auth-shell">
        <div class="auth-image"><div><p class="eyebrow on-dark"><span></span> Akun SAZAGLAMP</p><h2>Sampai jumpa<br>di alam terbuka.</h2></div></div>
        <div class="box auth-box">
            <h1>Daftar.</h1><p>Buat akun untuk menyimpan dan melihat riwayat menginapmu.</p>
            <form method="post" id="register-form" class="stack">
                <label>Nama lengkap<input name="name" autocomplete="name" maxlength="100" required></label>
                <label>Email<input type="email" name="email" autocomplete="email" maxlength="150" required></label>
                <label>Nomor telepon<input type="tel" name="phone" autocomplete="tel" maxlength="20"></label>
                <label>Password<input type="password" name="password" autocomplete="new-password" minlength="8" required></label>
                <label>Ulangi password<input type="password" name="confirm_password" autocomplete="new-password" minlength="8" required></label>
                <button type="submit" class="button full" disabled>Daftar <span aria-hidden="true">→</span></button>
            </form>
            <p>Sudah punya akun? <a class="text-arrow" href="<?= e(url('login')) ?>">Masuk</a></p>
        </div>
    </div>
</div>
