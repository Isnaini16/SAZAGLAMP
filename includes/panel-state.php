<?php
require_once __DIR__ . '/panel-layout.php';
require_once __DIR__ . '/panel-data.php';

$role = $authUser['role'];
$data = panel_data(); // data asli dari database, menggantikan content.php
$tabs = [
    'dashboard' => ['Ringkasan', '⌂'],
    'bookings' => ['Transaksi', '▤'],
    'cancellations' => ['Pembatalan & refund', '↶'],
    'stays' => ['Check-in & check-out', '↔'],
    'rooms' => ['Tipe kamar', '◇'],
    'categories' => ['Kategori kamar', '≡'],
    'articles' => ['Artikel', '▧'],
    'reports' => ['Statistik', '▥'],
];
if ($role === 'admin') {
    $tabs += ['users' => ['Manajemen akun', '♙'], 'activity' => ['Log aktivitas', '◷']];
}
$tab = query('tab', 'dashboard');
if (!isset($tabs[$tab])) {
    $tab = 'dashboard';
}

$branchOptions = array_map('brand_name', array_column($data['branches'], 'name', 'id'));
$rooms = $data['room_types'];

// Cabang aktif: 0 = semua cabang. Admin dan staff boleh mengakses SEMUA cabang
// dan memilihnya lewat dropdown "Cabang aktif" (?cabang=ID). Pilihan disimpan di
// session per akun. Bawaan: staff -> cabang akunnya, admin -> semua cabang.
$homeBranch = ($role === 'staff' && isset($branchOptions[(int) $authUser['branch_id']]))
    ? (int) $authUser['branch_id']
    : 0;
$picked = query('cabang');
if ($picked !== '' && preg_match('/^\d+$/', $picked) && ((int) $picked === 0 || isset($branchOptions[(int) $picked]))) {
    $_SESSION['panel_branch'][(int) $authUser['id']] = (int) $picked;
}
$activeBranch = (int) ($_SESSION['panel_branch'][(int) $authUser['id']] ?? $homeBranch);
if ($activeBranch !== 0 && !isset($branchOptions[$activeBranch])) {
    $activeBranch = $homeBranch;
}
$activeBranchLabel = $activeBranch !== 0 ? $branchOptions[$activeBranch] : 'Semua cabang';
if ($activeBranch !== 0) {
    $rooms = array_filter($rooms, function ($room) use ($activeBranch) {
        return (int) $room['branch_id'] === $activeBranch;
    });
}
$roomIds = array_column($rooms, 'id');
$bookings = array_values(array_filter($data['bookings'], function ($booking) use ($roomIds) {
    return in_array($booking['room_type_id'], $roomIds, true);
}));
$bookingIds = array_column($bookings, 'id');
$requests = array_values(array_filter($data['cancellation_requests'], function ($request) use ($bookingIds) {
    return in_array($request['booking_id'], $bookingIds, true);
}));
$headers = [
    'bookings' => ['Kode booking', 'Tamu & kamar', 'Tanggal', 'Total', 'Status', 'Aksi'],
    'cancellations' => ['Booking & alasan', 'Status pengajuan', 'Refund', 'Tindakan'],
    'stays' => ['Booking & kamar', 'Tanggal', 'Status', 'Checklist serah terima'],
    'rooms' => ['Nama & cabang', 'Kategori', 'Kapasitas', 'Stok', 'Tarif', 'Status', 'Aksi'],
    'categories' => ['Nama', 'Deskripsi', 'Aksi'],
    'articles' => ['Judul', 'Slug', 'Status', 'Aksi'],
    'users' => ['Nama & email', 'Role', 'Cabang', 'Status', 'Aksi'],
    'activity' => ['Staff / pengelola', 'Tindakan', 'Entitas', 'Catatan', 'Waktu'],
];
$rows = [
    'bookings' => array_reverse($bookings),
    'cancellations' => array_reverse($requests),
    'stays' => array_filter($bookings, function ($booking) {
        return in_array($booking['status'], ['confirmed', 'checked_in', 'completed'], true);
    }),
    'rooms' => $rooms,
    'categories' => $data['room_categories'],
    'articles' => $data['articles'],
    'users' => $data['users'],
    'activity' => array_reverse($data['activity_logs']),
];
$recordNames = ['rooms' => 'tipe kamar', 'categories' => 'kategori', 'articles' => 'artikel', 'users' => 'akun'];

// Periode ringkasan & statistik: rentang tanggal dari kalender (?from=&to=)
$period = stats_range(query('from'), query('to'), query('period'));
