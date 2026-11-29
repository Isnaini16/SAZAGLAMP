<form method="post" class="box stack" id="profile-form">
    <h2>Data pribadi</h2>
    <label>Nama lengkap<input name="name" maxlength="100" value="<?= e($profile['name']) ?>" required></label>
    <label>Email<input type="email" name="email" maxlength="150" value="<?= e($profile['email']) ?>" required></label>
    <label>Telepon<input type="tel" name="phone" maxlength="20" value="<?= e($profile['phone']) ?>"></label>
    <label>Alamat<textarea name="address" rows="3"><?= e($profile['address']) ?></textarea></label>
    <button type="submit" class="button" disabled>Simpan profil</button>
</form>
