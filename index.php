<?php
require __DIR__ . '/includes/bootstrap.php';

// Proses login harus sebelum ada output HTML supaya redirect bisa jalan.
$loginError = '';
$loginEmail = '';
if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginEmail = trim((string) ($_POST['email'] ?? ''));
    $user = auth_attempt($loginEmail, (string) ($_POST['password'] ?? ''));
    if ($user !== null) {
        auth_login($user);
        header('Location: ' . ($user['role'] === 'user'
            ? url('account')
            : panel_url('dashboard', $user['role'])));
        exit;
    }
    $loginError = 'Email atau password salah.';
}

// Keluar: hapus session lalu kembali ke halaman login.
if (query('action') === 'logout') {
    auth_logout();
    header('Location: ' . url('login'));
    exit;
}

// Panel hanya untuk admin/staff yang sudah login. Role diambil dari session, bukan URL.
$authUser = null;
if ($page === 'panel') {
    $authUser = require_role(['admin', 'staff']);
}

// Semua aksi POST di panel (tambah, ubah, hapus) diproses sebelum ada output HTML.
if ($page === 'panel' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/includes/panel-actions.php';
    panel_handle_post($authUser);
}

require __DIR__ . '/includes/layout.php';

render_header($page, $pageTitle);
require __DIR__ . '/views/' . $view;
render_footer($page, $today);