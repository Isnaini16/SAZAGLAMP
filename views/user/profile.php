<?php
// Membuat token keamanan form profil
if (empty($_SESSION['profile_token'])) {
    $_SESSION['profile_token'] = bin2hex(random_bytes(32));
}

// Mengambil pesan keberhasilan dan kesalahan
$profileSuccess = $_SESSION['profile_success'] ?? '';
$profileError = $_SESSION['profile_error'] ?? '';

unset($_SESSION['profile_success']);
unset($_SESSION['profile_error']);
?>

<form method="post" action="proses/profile.php" class="box stack" id="profile-form">
    <h2>Data pribadi</h2>

    <?php if ($profileSuccess !== ''): ?>
        <div role="status" style="background: #E2EDDF; color: #346448; padding: 12px 16px; border-radius: 8px; font-size: 14px;">
            <?= e($profileSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if ($profileError !== ''): ?>
        <div role="alert" style="background: #F3E2DF; color: #A34545; padding: 12px 16px; border-radius: 8px; font-size: 14px;">
            <?= e($profileError) ?>
        </div>
    <?php endif; ?>

    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['profile_token']) ?>">

    <label>Nama lengkap<input name="name" maxlength="100" value="<?= e($profile['name']) ?>" required></label>
    <label>Email<input type="email" name="email" maxlength="150" value="<?= e($profile['email']) ?>" required readonly></label>
    <label>Telepon<input type="tel" name="phone" maxlength="20" value="<?= e($profile['phone'] ?? '') ?>"></label>
    <label>Alamat<textarea name="address" rows="3" maxlength="1000"><?= e($profile['address'] ?? '') ?></textarea></label>
    <button type="submit" class="button">Simpan profil</button>
</form>