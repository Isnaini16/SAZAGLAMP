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
if ($role === 'staff') {
    // Cabang diambil dari akun yang login, bukan angka tetap.
    $staffBranch = (int) $authUser['branch_id'];
    $rooms = array_filter($rooms, function ($room) use ($staffBranch) {
        return $room['branch_id'] === $staffBranch;
    });
    $branchOptions = [$staffBranch => $branchOptions[$staffBranch]];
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
