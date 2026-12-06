<?php

header('Content-Type: application/json; charset=utf-8');

// Memastikan request menggunakan GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {

    header('Allow: GET');
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Method tidak diizinkan.'
    ]);

    exit;
}

require_once __DIR__ . '/../includes/koneksi.php';

// Mengambil parameter cabang
$branch_id = null;

if (isset($_GET['branch_id'])) {

    $branch_id = filter_var(
        $_GET['branch_id'],
        FILTER_VALIDATE_INT
    );

    if ($branch_id === false || $branch_id < 1) {

        http_response_code(400);

        echo json_encode([
            'success' => false,
            'message' => 'ID cabang tidak valid.'
        ]);

        exit;
    }
}

try {

    // Mengambil kamar dan informasi cabang
    $sql = "SELECT
                rt.id,
                rt.branch_id,
                rt.category_id,
                rt.name,
                rt.description,
                rt.capacity,
                rt.total_stock,
                rt.price_per_night,
                rt.facilities,
                rt.cover_image,
                b.name AS branch_name,
                b.location
            FROM room_types rt
            INNER JOIN branches b
                ON rt.branch_id = b.id
            WHERE rt.is_active = 1
            AND b.is_active = 1";

    // Filter berdasarkan cabang jika tersedia
    if ($branch_id !== null) {
        $sql .= " AND rt.branch_id = ?";
    }

    $sql .= " ORDER BY rt.id ASC";

    $stmt = mysqli_prepare($koneksi, $sql);

    if ($branch_id !== null) {

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $branch_id
        );
    }

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $rooms = [];

    while ($row = mysqli_fetch_assoc($result)) {

        $row['id'] = (int) $row['id'];
        $row['branch_id'] = (int) $row['branch_id'];
        $row['category_id'] = (int) $row['category_id'];
        $row['capacity'] = (int) $row['capacity'];
        $row['total_stock'] = (int) $row['total_stock'];

        $row['price_per_night'] =
            (float) $row['price_per_night'];

        $rooms[] = $row;
    }

    mysqli_stmt_close($stmt);

    http_response_code(200);

    echo json_encode([
        'success' => true,
        'message' => 'Data kamar berhasil diambil.',
        'total' => count($rooms),
        'data' => $rooms
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

    mysqli_close($koneksi);

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengambil data kamar.'
    ]);
}
