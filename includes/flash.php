<?php
declare(strict_types=1);

/**
 * Pesan sekali tampil (berhasil/gagal) yang bertahan setelah redirect.
 */
function flash_set(string $type, string $message): void
{
    auth_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_pull(): ?array
{
    auth_start();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}