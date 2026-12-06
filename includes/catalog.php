<?php

// Fungsi untuk mengambil data katalog dari database
function catalog_rows(
    mysqli $koneksi,
    string $sql,
    array $integerFields = []
): array
{
    $result = mysqli_query($koneksi, $sql);
    $rows = [];

    while ($row = mysqli_fetch_assoc($result)) {

        // Menyesuaikan tipe data dengan frontend Adea
        foreach ($integerFields as $field) {
            if (isset($row[$field])) {
                $row[$field] = (int) $row[$field];
            }
        }

        if (isset($row['price_per_night'])) {
            $row['price_per_night'] =
                (float) $row['price_per_night'];
        }

        $rows[] = $row;
    }

    mysqli_free_result($result);

    return $rows;
}

// Fungsi untuk mengambil seluruh katalog publik
function load_catalog(mysqli $koneksi): array
{
    // Mengambil destinasi yang aktif
    $branches = catalog_rows(
        $koneksi,
        "SELECT * FROM branches
         WHERE is_active = 1
         ORDER BY id ASC",
        ['id', 'is_active']
    );

    // Mengambil kategori penginapan
    $roomCategories = catalog_rows(
        $koneksi,
        "SELECT * FROM room_categories
         ORDER BY id ASC",
        ['id']
    );

    // Mengambil tipe kamar dari cabang aktif
    $roomTypes = catalog_rows(
        $koneksi,
        "SELECT rt.*
         FROM room_types rt
         INNER JOIN branches b
             ON rt.branch_id = b.id
         WHERE rt.is_active = 1
         AND b.is_active = 1
         ORDER BY rt.id ASC",
        [
            'id',
            'branch_id',
            'category_id',
            'capacity',
            'total_stock',
            'is_active'
        ]
    );

    // Mengambil artikel yang sudah diterbitkan
    $articles = catalog_rows(
        $koneksi,
        "SELECT * FROM articles
         WHERE status = 'published'
         ORDER BY id ASC",
        ['id', 'author_id']
    );

    // Mengembalikan data sesuai struktur frontend Adea
    return [
        'branches' => $branches,
        'room_categories' => $roomCategories,
        'room_types' => $roomTypes,
        'articles' => $articles,
    ];
}
