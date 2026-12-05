<?php
declare(strict_types=1);

/**
 * Token CSRF per sesi. Wajib ada di setiap form POST.
 */
function csrf_token(): string
{
    auth_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify($token): bool
{
    auth_start();
    $saved = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && $saved !== '' && hash_equals($saved, $token);
}