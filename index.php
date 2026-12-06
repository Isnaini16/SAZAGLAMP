<?php

// Mulai session bersama sebelum output.
require_once __DIR__ . '/includes/auth.php';
auth_start();

require __DIR__ . '/includes/bootstrap.php';

// Memeriksa pengguna yang sedang login
$currentUser = null;

$sessionUser = auth_user();
if ($sessionUser !== null) {
    $sessionId = (int) $sessionUser['id'];

    require_once __DIR__ . '/includes/koneksi.php';

    $sql = "SELECT id, branch_id, name, email, phone,
                   address, role, is_active
            FROM users
            WHERE id = ?
            LIMIT 1";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $sessionId
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $currentUser = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    // Memeriksa apakah akun masih valid
    if (
        !$currentUser ||
        (int) $currentUser['is_active'] !== 1 ||
        $currentUser['role'] !== $sessionUser['role']
    ) {
        auth_logout();

        header("Location: " . url('login'));
        exit;
    }

    // Identitas panel dan pelanggan selalu diselaraskan dari database.
    auth_sync_identity($currentUser);
}

// Daftar halaman yang membutuhkan login
$protectedPages = [
    'account',
    'booking',
    'payment',
    'panel'
];

// Mencegah akses tanpa login
if (in_array($page, $protectedPages, true) && !$currentUser) {

    $_SESSION['login_error'] =
        "Silakan masuk terlebih dahulu.";

    header("Location: " . url('login'));
    exit;
}

// Hak akses khusus user
if (
    in_array($page, ['account', 'booking', 'payment'], true) &&
    $currentUser['role'] !== 'user'
) {
    http_response_code(403);
    exit("Halaman ini hanya dapat diakses oleh pelanggan.");
}

// Hak akses panel admin dan staff
if ($page === 'panel') {

    if (!in_array($currentUser['role'], ['admin', 'staff'], true)) {
        http_response_code(403);
        exit("Kamu tidak memiliki hak akses ke panel pengelola.");
    }

    $requestedRole = query('role');

    if ($requestedRole === '') {

        header("Location: " . url('panel', [
            'role' => $currentUser['role'],
            'tab' => 'dashboard'
        ]));

        exit;
    }

    if ($requestedRole !== $currentUser['role']) {
        http_response_code(403);
        exit("Hak akses tidak sesuai.");
    }
}

// Jika sudah login, arahkan ke halaman akun
if (
    $currentUser &&
    in_array($page, ['login', 'register'], true)
) {

    if ($currentUser['role'] === 'user') {

        header("Location: " . url('account'));

    } else {

        header("Location: " . url('panel', [
            'role' => $currentUser['role'],
            'tab' => 'dashboard'
        ]));

    }

    exit;
}

// Pertahankan dispatcher panel Salsa sebelum output HTML.
$authUser = null;
if ($page === 'panel') {
    $authUser = require_role(['admin', 'staff']);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require __DIR__ . '/includes/panel-actions.php';
        panel_handle_post($authUser);
    }
}

// Memanggil layout
require __DIR__ . '/includes/layout.php';

// Menampilkan halaman website
render_header($page, $pageTitle);
require __DIR__ . '/views/' . $view;
render_footer($page, $today);
