
<?php
require_once __DIR__ . '/../../includes/panel-layout.php';
require_once __DIR__ . '/../../includes/koneksi.php';

// ==========================================
// INTEGRASI BACKEND STATISTIK - ZAHRA
// ==========================================

// Mengambil periode yang dipilih
$period = query('period', date('Y-m'));

$month = DateTimeImmutable::createFromFormat('!Y-m', $period);

// Validasi periode
if (
    !$month ||
    $month->format('Y-m') !== $period ||
    !preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/', $period)
) {
    $period = date('Y-m');
    $month = new DateTimeImmutable($period . '-01');
}

// Menentukan awal dan akhir periode
$periodStart = $month->format('Y-m-d');

$periodEnd = $month
    ->modify('first day of next month')
    ->format('Y-m-d');

$daysInMonth = (int) $month->format('t');

// Menyiapkan data grafik reservasi
$bookingCounts = [
    '1–7' => 0,
    '8–14' => 0,
    '15–21' => 0,
    '22–akhir' => 0
];

// Menyiapkan data grafik pembatalan
$cancelCounts = [
    'Menunggu' => 0,
    'Disetujui' => 0,
    'Ditolak' => 0
];

// Menyiapkan data utilisasi kamar
$stockUsage = [];

try {

    // ==========================================
    // 1. STATISTIK JUMLAH RESERVASI
    // ==========================================

    $sql = "SELECT
                DAY(created_at) AS booking_day,
                COUNT(*) AS total
            FROM bookings
            WHERE created_at >= ?
            AND created_at < ?
            GROUP BY DAY(created_at)";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $periodStart,
        $periodEnd
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {

        $day = (int) $row['booking_day'];
        $total = (int) $row['total'];

        if ($day <= 7) {

            $bookingCounts['1–7'] += $total;

        } elseif ($day <= 14) {

            $bookingCounts['8–14'] += $total;

        } elseif ($day <= 21) {

            $bookingCounts['15–21'] += $total;

        } else {

            $bookingCounts['22–akhir'] += $total;

        }
    }

    mysqli_stmt_close($stmt);

    // ==========================================
    // 2. STATISTIK PENGAJUAN PEMBATALAN
    // ==========================================

    $sql = "SELECT
                status,
                COUNT(*) AS total
            FROM cancellation_requests
            WHERE requested_at >= ?
            AND requested_at < ?
            GROUP BY status";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $periodStart,
        $periodEnd
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $labels = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak'
    ];

    while ($row = mysqli_fetch_assoc($result)) {

        if (isset($labels[$row['status']])) {

            $cancelCounts[$labels[$row['status']]] =
                (int) $row['total'];

        }
    }

    mysqli_stmt_close($stmt);

    // ==========================================
    // 3. STATISTIK PEMAKAIAN STOK KAMAR
    // ==========================================

    $sql = "SELECT
                rt.id,
                rt.name,
                rt.total_stock,

                COALESCE(
                    SUM(
                        DATEDIFF(
                            LEAST(b.check_out, ?),
                            GREATEST(b.check_in, ?)
                        ) * b.quantity
                    ),
                    0
                ) AS used_nights

            FROM room_types rt

            INNER JOIN branches br
                ON br.id = rt.branch_id

            LEFT JOIN bookings b
                ON b.room_type_id = rt.id

                AND b.status IN (
                    'confirmed',
                    'checked_in',
                    'completed'
                )

                AND b.check_in < ?
                AND b.check_out > ?

            WHERE rt.is_active = 1
            AND br.is_active = 1

            GROUP BY
                rt.id,
                rt.name,
                rt.total_stock

            ORDER BY rt.id";

    $stmt = mysqli_prepare($koneksi, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $periodEnd,
        $periodStart,
        $periodEnd,
        $periodStart
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {

        // Menghitung kapasitas malam-unit dalam sebulan
        $availableNights =
            (int) $row['total_stock'] * $daysInMonth;

        // Mengambil jumlah malam-unit yang dipesan
        $usedNights = (float) $row['used_nights'];

        // Menghitung persentase pemakaian
        $percentage = $availableNights > 0
            ? ($usedNights / $availableNights) * 100
            : 0;

        // Menentukan label tipe kamar
        $label = $row['name'];

        if (isset($stockUsage[$label])) {
            $label .= ' #' . $row['id'];
        }

        $stockUsage[$label] = round($percentage, 1);
    }

    mysqli_stmt_close($stmt);

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    intro(
        'SAZAGLAMP',
        'Statistik reservasi.',
        'Data statistik belum dapat dimuat.'
    );

    echo '<div class="wrap section">
            <p class="notice">Silakan coba kembali.</p>
          </div>';

    return;
}

// ==========================================
// AKHIR INTEGRASI BACKEND STATISTIK
// ==========================================

intro(
    'SAZAGLAMP',
    'Statistik reservasi.',
    'Lihat ringkasan booking, pembatalan, dan pemakaian kamar untuk periode yang ditampilkan.'
);
?>

<div class="wrap section">

    <div class="box stack">

        <div class="section-heading compact">

            <div>
                <h2>Statistik reservasi</h2>
                <p>Ringkasan pemesanan dan penggunaan kamar</p>
            </div>

            <form
                method="get"
                action="index.php"
                class="actions"
                style="display: flex; align-items: flex-end; gap: 10px; flex-wrap: wrap;"
            >

                <input type="hidden" name="page" value="reports">

                <label class="search-label" style="margin: 0;">
                    Periode

                    <input
                        type="month"
                        name="period"
                        value="<?= e($period) ?>"
                        min="2000-01"
                        max="2099-12"
                        style="height: 44px; box-sizing: border-box;"
                        required
                    >

                </label>

                <button
                    class="button small outline"
                    type="submit"
                    style="height: 44px; margin: 0; box-sizing: border-box;"
                >
                    Tampilkan
                </button>

            </form>

        </div>

        <div class="report-grid">

            <section>

                <h3>Booking per tanggal pembuatan</h3>

                <?php chart(
                    $bookingCounts,
                    'Jumlah booking per kelompok tanggal'
                ); ?>

            </section>

            <section>

                <h3>Pengajuan pembatalan</h3>

                <?php chart(
                    $cancelCounts,
                    'Jumlah pembatalan per status'
                ); ?>

            </section>

            <section>

                <h3>Pemakaian stok kamar</h3>

                <p class="muted">
                    Persentase malam-unit terpakai
                    (berdasarkan booking terkonfirmasi,
                    check-in, dan selesai).
                </p>

                <?php if ($stockUsage): ?>

                    <?php chart(
                        $stockUsage,
                        'Persentase pemakaian stok per kamar',
                        '%'
                    ); ?>

                <?php else: ?>

                    <p>Belum ada tipe kamar aktif.</p>

                <?php endif; ?>

            </section>

        </div>

    </div>

</div>
