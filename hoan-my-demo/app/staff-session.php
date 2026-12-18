<?php

declare(strict_types=1);

session_start([
    'name' => STAFF_PORTAL ? 'HOANMY_STAFF' : 'PHPSESSID',
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'use_strict_mode' => true,
]);
header('Cache-Control: no-store');
$_SESSION['csrf'] ??= bin2hex(random_bytes(24));

function staffSignedIn(): bool
{
    return STAFF_PORTAL && ($_SESSION['staff'] ?? false) === true;
}

function validCsrf(string $token): bool
{
    return hash_equals($_SESSION['csrf'], $token);
}

function startStaffSession(string $pin): bool
{
    $expectedPin = getenv('HOANMY_DEMO_PIN');
    if (!hash_equals($expectedPin === false || $expectedPin === '' ? '4100' : $expectedPin, $pin)) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['staff'] = true;
    return true;
}

function endStaffSession(): void
{
    unset($_SESSION['staff']);
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}
