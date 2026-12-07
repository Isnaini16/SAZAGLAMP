
<?php
require_once __DIR__ . '/../../includes/panel-layout.php';
require_once __DIR__ . '/../../includes/koneksi.php';

// ==========================================
// INTEGRASI BACKEND STATISTIK - ZAHRA
// ==========================================

// Mengambil rentang tanggal yang dipilih dari kalender (?from=&to=).
// Parameter lama ?period=YYYY-MM masih diterima.
$period = stats_range(query('from'), query('to'), query('period'));

// Batas awal dan akhir (akhir eksklusif) untuk query
$periodStart = $period['start']->format('Y-m-d');
$periodEnd = $period['end']->format('Y-m-d');

// Jumlah hari dalam rentang (pengganti jumlah hari dalam sebulan)
$daysInRange = $period['days'];

// Menyiapkan data grafik reservasi
// Kelompok per 7 hari (rentang pendek) atau per bulan (rentang panjang)
$bookingCounts = stats_buckets($period);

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
                DATE(created_at) AS booking_date,
                COUNT(*) AS total
            FROM bookings
            WHERE created_at >= ?
            AND created_at < ?
            GROUP BY DATE(created_at)";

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

        $bookingDate = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $row['booking_date']
        );

        $key = stats_bucket_key($period, $bookingDate);

        if (isset($bookingCounts[$key])) {
            $bookingCounts[$key] += (int) $row['total'];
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

        // Menghitung kapasitas malam-unit dalam rentang tanggal
        $availableNights =
            (int) $row['total_stock'] * $daysInRange;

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
                <p>Periode <?= e($period['label']) ?> · ringkasan pemesanan dan penggunaan kamar</p>
            </div>

            <?php stats_range_form($period, ['page' => 'reports']); ?>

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
