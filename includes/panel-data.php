<?php
declare(strict_types=1);

/**
 * Mengubah tipe kolom hasil query: angka bulat jadi int, uang jadi float.
 * Perlu karena tampilan panel memakai pembanding ketat (===).
 */
function panel_normalize(array $rows, array $floats = []): array
{
    $ints = ['capacity', 'total_stock', 'quantity', 'guest_count', 'is_active', 'is_checked', 'refund_threshold_days'];
    foreach ($rows as &$row) {
        foreach ($row as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (in_array($key, $floats, true)) {
                $row[$key] = (float) $value;
            } elseif ($key === 'id' || substr($key, -3) === '_id' || in_array($key, $ints, true)) {
                $row[$key] = (int) $value;
            }
        }
    }
    unset($row);
    return $rows;
}

/**
 * Mengambil seluruh data panel dari database dengan bentuk array
 * yang sama seperti content.php, sehingga tampilan lama tetap dipakai.
 */
function panel_data(): array
{
    $pdo = db();
    $get = function (string $sql, array $floats = []) use ($pdo): array {
        return panel_normalize($pdo->query($sql)->fetchAll(), $floats);
    };

    return [
        'branches'              => $get('SELECT * FROM branches ORDER BY id'),
        'room_categories'       => $get('SELECT * FROM room_categories ORDER BY id'),
        'room_types'            => $get('SELECT * FROM room_types ORDER BY id', ['price_per_night']),
        'articles'              => $get('SELECT * FROM articles ORDER BY id'),
        // Kolom password sengaja tidak diambil.
        'users'                 => $get('SELECT id, branch_id, name, email, phone, address, role, is_active, created_at FROM users ORDER BY id'),
        'bookings'              => $get('SELECT * FROM bookings ORDER BY id', ['price_per_night', 'subtotal', 'insurance_fee', 'total_amount']),
        'payments'              => $get('SELECT * FROM payments ORDER BY id', ['amount']),
        'cancellation_requests' => $get('SELECT * FROM cancellation_requests ORDER BY id', ['refund_percentage', 'refund_amount']),
        'stays'                 => $get('SELECT * FROM stays ORDER BY id'),
        'stay_checklists'       => $get('SELECT * FROM stay_checklists ORDER BY id'),
        'activity_logs'         => $get('SELECT * FROM activity_logs ORDER BY id'),
    ];
}