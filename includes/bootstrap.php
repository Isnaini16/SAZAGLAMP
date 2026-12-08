<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/flash.php';

$data = require __DIR__ . '/content.php';
$today = date('Y-m-d');

$pages = [
    'home' => ['Beranda', 'public/home.php'],
    'destinations' => ['Destinasi', 'public/destinations.php'],
    'branch' => ['Detail destinasi', 'public/branch.php'],
    'room' => ['Detail penginapan', 'public/room.php'],
    'articles' => ['Artikel', 'public/journal.php'],
    'article' => ['Baca artikel', 'public/article.php'],
    'guide' => ['Cara reservasi', 'public/guide.php'],
    'booking' => ['Reservasi', 'user/reservation.php'],
    'payment' => ['Pembayaran', 'user/payment.php'],
    'track' => ['Cek booking', 'public/check-booking.php'],
    'login' => ['Masuk', 'public/login.php'],
    'register' => ['Daftar', 'public/register.php'],
    'account' => ['Akun saya', 'user/dashboard.php'],
    'reports' => ['Statistik', 'public/statistics.php'],
    'panel' => ['Panel operasional', 'shared/panel/shell.php'],
];

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function query(string $name, string $default = ''): string
{
    $value = $_GET[$name] ?? $default;
    return is_string($value) ? $value : $default;
}

function url(string $page = 'home', array $params = []): string
{
    return 'index.php' . ($page === 'home' && !$params ? '' : '?' . http_build_query(['page' => $page] + $params));
}

function panel_url(string $tab, string $role, array $params = []): string
{
    return url('panel', ['role' => $role, 'tab' => $tab] + $params);
}

function find_by(array $rows, string $key, string $value): ?array
{
    foreach ($rows as $row) {
        if ((string) $row[$key] === $value) {
            return $row;
        }
    }
    return null;
}

function starting_price(array $rooms, int $branchId): int
{
    $prices = array_column(array_filter($rooms, function ($room) use ($branchId) {
        return $room['branch_id'] === $branchId && $room['is_active'];
    }), 'price_per_night');
    return $prices ? (int) min($prices) : 0;
}

function rupiah($value): string
{
    return 'Rp' . number_format((float) $value, 0, ',', '.');
}

function photo(int $branchId): string
{
    $photos = [1 => 'highland', 2 => 'forest', 3 => 'valley', 4 => 'mountain', 5 => 'nature', 6 => 'coastal'];
    return 'assets/img/' . ($photos[$branchId] ?? 'hero') . '.webp';
}

function journal_photo(int $articleId): string
{
    return photo([1 => 2, 2 => 5, 3 => 6][$articleId] ?? 1);
}

function brand_name(string $name): string
{
    return str_replace('Sazaglamp', 'SAZAGLAMP', ucwords(strtolower($name)));
}

function display_date(string $date): string
{
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    [$year, $month, $day] = explode('-', substr($date, 0, 10));
    return (int) $day . ' ' . $months[(int) $month - 1] . ' ' . $year;
}

function booking_dates(array $booking): string
{
    return display_date($booking['check_in']) . ' – ' . display_date($booking['check_out']);
}

function available_date(string $value, string $fallback): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : $fallback;
}

$page = query('page', 'home');

// ==========================================
// INTEGRASI BACKEND KATALOG - ZAHRA
// ==========================================

// Halaman publik yang menggunakan katalog database
$catalogPages = [
    'home',
    'destinations',
    'branch',
    'room',
    'articles',
    'article',
    'guide',
    'booking'
];

if (in_array($page, $catalogPages, true)) {

    require_once __DIR__ . '/koneksi.php';
    require_once __DIR__ . '/catalog.php';

    try {

        // Mengambil data katalog dari MySQL
        $catalog = load_catalog($koneksi);

        // Mengganti data dummy katalog dengan data database
        $data = array_replace($data, $catalog);

    } catch (mysqli_sql_exception $e) {

        error_log($e->getMessage());

        http_response_code(503);
        exit("Data katalog gagal dimuat. Silakan coba kembali.");
    }
}

// ==========================================
// AKHIR INTEGRASI BACKEND KATALOG
// ==========================================

$branch = find_by($data['branches'], 'slug', query('branch'));
$room = find_by($data['room_types'], 'id', query('room'));
$article = find_by($data['articles'], 'slug', query('article'));

if (!isset($pages[$page]) ||
    ($page === 'branch' && !$branch) ||
    ($page === 'room' && !$room) ||
    ($page === 'article' && (!$article || $article['status'] !== 'published'))) {
    http_response_code(404);
    $page = 'missing';
    $pages[$page] = ['Halaman tidak ditemukan', 'public/not-found.php'];
}

[$pageTitle, $view] = $pages[$page];
$checkIn = available_date(query('check_in'), '');
$checkOut = available_date(query('check_out'), '');
