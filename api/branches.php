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

try {

    // Mengambil destinasi aktif
    $sql = "SELECT
                id,
                branch_code,
                name,
                slug,
                location,
                description,
                cover_image
            FROM branches
            WHERE is_active = 1
            ORDER BY id ASC";

    $result = mysqli_query($koneksi, $sql);

    $branches = [];

    while ($row = mysqli_fetch_assoc($result)) {

        $row['id'] = (int) $row['id'];

        $branches[] = $row;
    }

    http_response_code(200);

    echo json_encode([
        'success' => true,
        'message' => 'Data destinasi berhasil diambil.',
        'total' => count($branches),
        'data' => $branches
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

    mysqli_free_result($result);
    mysqli_close($koneksi);

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Gagal mengambil data destinasi.'
    ]);
}
