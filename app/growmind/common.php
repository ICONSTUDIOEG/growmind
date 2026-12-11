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

require_once __DIR__.'/storage.php';

/** Settings saved from the studio page (password overrides, client lock), kept in the private SQLite file. */
function gm_settings(bool $fresh = false): array {
    static $cache = null;
    if ($cache !== null && !$fresh) return $cache;
    try {
        $db = gm_db();
        $db->exec('CREATE TABLE IF NOT EXISTS gm_settings (name TEXT PRIMARY KEY, value TEXT NOT NULL)');
        $cache = [];
        foreach ($db->query('SELECT name, value FROM gm_settings') as $row) $cache[$row['name']] = (string)$row['value'];
    } catch (Throwable $e) {
        $cache = [];
    }
    return $cache;
}

function gm_setting_set(string $name, ?string $value): void {
    $db = gm_db();
    $db->exec('CREATE TABLE IF NOT EXISTS gm_settings (name TEXT PRIMARY KEY, value TEXT NOT NULL)');
    if ($value === null) $db->prepare('DELETE FROM gm_settings WHERE name=?')->execute([$name]);
    else $db->prepare('INSERT INTO gm_settings (name, value) VALUES (?, ?) ON CONFLICT(name) DO UPDATE SET value=excluded.value')->execute([$name, $value]);
    gm_settings(true);
}

/**
 * The live credential per role. A password set from the studio page (stored as a hash) overrides
 * the server password from config.php; removing the override returns to the server password.
 * 'id' fingerprints the credential: sessions carry it, so changing a password signs that role out.
 */
function gm_credentials(): array {
    $keys = gm_keys();
    $settings = gm_settings();
    $out = [];
    foreach (['studio','client'] as $role) {
        $hash = $settings[$role.'_hash'] ?? '';
        if ($hash !== '') $out[$role] = ['hash'=>$hash, 'plain'=>'', 'id'=>hash('sha256', 'override:'.$hash)];
        elseif (strlen($keys[$role]) >= 16) $out[$role] = ['hash'=>'', 'plain'=>$keys[$role], 'id'=>hash('sha256', $keys[$role])];
        else $out[$role] = null;
    }
    return $out;
}

function gm_password_matches(string $role, string $password): bool {
    $cred = gm_credentials()[$role] ?? null;
    if ($cred === null || $password === '') return false;
    return $cred['hash'] !== '' ? password_verify($password, $cred['hash']) : hash_equals($cred['plain'], $password);
}

/** True while the studio has suspended client access. */
function gm_client_locked(): bool {
    return (gm_settings()['client_locked'] ?? '') === '1';
}

/** The signed-in role ('studio' or 'client'), or null. A password change or a client lock signs that role out. */
function gm_role(): ?string {
    $role = $_SESSION['role'] ?? 'studio'; // sessions from before roles existed were studio sessions
    if (!is_string($role)) return null;
    $cred = gm_credentials()[$role] ?? null;
    if ($cred === null) return null;
    if ($role === 'client' && gm_client_locked()) return null;
    return hash_equals($cred['id'], (string)($_SESSION['key'] ?? '')) ? $role : null;
}

/** Studio access (the mission studio, its API and the protected assets). */
function authorized(): bool {
    return gm_role() === 'studio';
}

/** Any signed-in user: studio or client reviewer. */
function signed_in(): bool {
    return gm_role() !== null;
}

/** Brand strip (GrowMind wordmark + ICON Studio mark) and favicon, shared by every page. */
function gm_brand_head(): string {
    return '<link rel="icon" type="image/png" href="brand/favicon.png"><style>.gm-brand{display:flex;align-items:center;justify-content:space-between;gap:14px;background:#fff;padding:8px max(16px,3vw);border-bottom:1px solid #e3e6ea}.gm-brand img{display:block}.gm-brand .gm-wordmark{height:42px;width:auto;max-width:58vw}.gm-brand .gm-icon{display:flex;align-items:center;gap:8px;color:#16232e;font:bold 12px/1.2 Tahoma,Arial,sans-serif;letter-spacing:.12em;direction:ltr}.gm-brand .gm-icon img{height:48px;width:auto;border-radius:4px}@media(max-width:520px){.gm-brand .gm-wordmark{height:32px}.gm-brand .gm-icon img{height:38px}.gm-brand .gm-icon span{display:none}}</style>';
}
function gm_brand_bar(): string {
    return '<div class="gm-brand"><img class="gm-wordmark" src="brand/growmind.png" alt="GrowMind — Learn · Build · Innovate" width="960" height="184"><div class="gm-icon"><img src="brand/icon-studio.png" alt="ICON Studio" width="185" height="240"><span>ICON STUDIO</span></div></div>';
}
