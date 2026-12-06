<?php
declare(strict_types=1);

// Skrip ini hanya boleh dijalankan lewat terminal, bukan browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Hanya bisa dijalankan lewat terminal.');
}

require __DIR__ . '/../includes/db.php';

// Akun demo sesuai ketentuan tugas (khusus pengembangan dan penilaian).
$accounts = [
    'admin@demo.test' => 'Admin#2026',
    'staff@demo.test' => 'Staff#2026',
    'user@demo.test'  => 'User#2026',
];

$stmt = db()->prepare('UPDATE users SET password = :hash WHERE email = :email');
foreach ($accounts as $email => $password) {
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt->execute(['hash' => $hash, 'email' => $email]);
    echo $email . ' -> ' . $stmt->rowCount() . " baris diperbarui\n";
}

echo "Selesai.\n";