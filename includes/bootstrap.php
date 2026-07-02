<?php
define('ROOT_DIR', dirname(__DIR__));

define('BASE_URL', (function () {
    $root    = str_replace('\\', '/', realpath(ROOT_DIR));
    $docroot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if (!$docroot || !str_starts_with($root, $docroot)) return '';
    return rtrim(substr($root, strlen($docroot)), '/');
})());

/* Load .env */
$_env_file = ROOT_DIR . '/.env';
if (file_exists($_env_file)) {
    foreach (file($_env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $_line) {
        if (str_starts_with(trim($_line), '#') || !str_contains($_line, '=')) continue;
        [$_k, $_v] = explode('=', $_line, 2);
        $_ENV[trim($_k)] = trim($_v);
    }
}
unset($_env_file, $_line, $_k, $_v);

require_once ROOT_DIR . '/includes/config.php';
require_once ROOT_DIR . '/includes/db.php';
require_once ROOT_DIR . '/includes/functions.php';
require_once ROOT_DIR . '/includes/auth.php';

/* Load site settings from DB into global lookup */
try {
    $GLOBALS['_SITE_SETTINGS'] = get_db()->query("SELECT `key`,`value` FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (Throwable) {
    $GLOBALS['_SITE_SETTINGS'] = [];
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* Security headers */
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'");
