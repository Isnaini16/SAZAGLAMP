<?php
declare(strict_types=1);

// Skrip ini hanya boleh dijalankan lewat terminal, bukan browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Hanya bisa dijalankan lewat terminal.');
}

require __DIR__ . '/../includes/db.php';

// Password demo untuk pengembangan lokal saja.
const DEMO_PASSWORD = 'Sazaglamp123';

$emails = ['admin@demo.test', 'staff@demo.test', 'user@demo.test'];
$hash = password_hash(DEMO_PASSWORD, PASSWORD_BCRYPT, ['cost' => 12]);

$stmt = db()->prepare('UPDATE users SET password = :hash WHERE email = :email');
foreach ($emails as $email) {
    $stmt->execute(['hash' => $hash, 'email' => $email]);
    echo $email . ' -> ' . $stmt->rowCount() . " baris diperbarui\n";
}

echo "Selesai. Password demo: " . DEMO_PASSWORD . "\n";