<?php
declare(strict_types=1);
session_name('GrowMindStudio');
// Behind the VPS's Traefik proxy, HTTPS ends at the proxy and arrives as X-Forwarded-Proto.
$gm_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_set_cookie_params(['httponly'=>true,'secure'=>$gm_https,'samesite'=>'Strict','path'=>rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/']);
session_start();
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

/**
 * Passwords from config.php.
 * Legacy form: config.php returns one string, the studio password (the client review page then uses the same password).
 * Role form:   config.php returns ['studio' => '…', 'client' => '…'].
 * A password shorter than 16 characters is treated as unset.
 */
function gm_keys(): array {
    $config = require __DIR__.'/config.php';
    if (is_string($config)) return ['studio'=>$config, 'client'=>''];
    if (!is_array($config)) return ['studio'=>'', 'client'=>''];
    return ['studio'=>is_string($config['studio'] ?? null) ? $config['studio'] : '',
            'client'=>is_string($config['client'] ?? null) ? $config['client'] : ''];
}

/** The signed-in role ('studio' or 'client'), or null. A password change signs everyone out. */
function gm_role(): ?string {
    $keys = gm_keys();
    $role = $_SESSION['role'] ?? 'studio'; // sessions from before roles existed were studio sessions
    if (!is_string($role) || !isset($keys[$role])) return null;
    $key = $keys[$role];
    if (strlen($key) < 16) return null;
    return hash_equals(hash('sha256', $key), (string)($_SESSION['key'] ?? '')) ? $role : null;
}

/** Studio access (the mission studio, its API and the protected assets). */
function authorized(): bool {
    return gm_role() === 'studio';
}

/** Any signed-in user: studio or client reviewer. */
function signed_in(): bool {
    return gm_role() !== null;
}
