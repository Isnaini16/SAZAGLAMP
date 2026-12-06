<?php
declare(strict_types=1);

/**
 * Memulai session dengan cookie yang lebih aman.
 */
function auth_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('SAZAGLAMPSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Data user yang sedang login, atau null jika belum login.
 */
function auth_user(): ?array
{
    auth_start();
    return $_SESSION['auth_user'] ?? null;
}

/**
 * Simpan user ke session setelah password terverifikasi.
 */
function auth_login(array $user): void
{
    auth_start();
    session_regenerate_id(true); // cegah session fixation
    $_SESSION = [];
    auth_sync_identity($user);
    $_SESSION['logout_token'] = bin2hex(random_bytes(32));
}


/**
 * Satu identitas login untuk panel Salsa dan backend user Zahra.
 * Dipanggil hanya dengan data akun yang telah diverifikasi dari database.
 */
function auth_sync_identity(array $user): void
{
    $_SESSION['auth_user'] = [
        'id'        => (int) $user['id'],
        'name'      => $user['name'],
        'email'     => $user['email'],
        'role'      => $user['role'],
        'branch_id' => $user['branch_id'] !== null ? (int) $user['branch_id'] : null,
    ];
    $_SESSION['user_id'] = $_SESSION['auth_user']['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['branch_id'] = $_SESSION['auth_user']['branch_id'];
}

/**
 * Hapus session sepenuhnya.
 */
function auth_logout(): void
{
    auth_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Wajib login dengan salah satu role yang diizinkan.
 * Belum login -> ke halaman login. Role salah -> 403.
 */
function require_role(array $roles): array
{
    $user = auth_user();
    if ($user === null) {
        header('Location: ' . url('login'));
        exit;
    }
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('Anda tidak memiliki akses ke halaman ini.');
    }
    return $user;
}


/**
 * Cek email + password. Mengembalikan data user jika cocok dan akun aktif,
 * atau null jika salah. Pesan galat sengaja tidak membedakan email/password.
 */
function auth_attempt(string $email, string $password): ?array
{
    $stmt = db()->prepare(
        'SELECT id, branch_id, name, email, password, role
         FROM users
         WHERE email = :email AND is_active = 1
         LIMIT 1'
    );
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return null;
    }
    return $user;
}