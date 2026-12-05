<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/app/config/constants.php';

/** Escape dynamic values before including them in HTML output. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Start a cookie-hardened session and initialize its CSRF token once. */
function startAppSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        // Bind the session cookie to this application path and deny JavaScript access.
        ini_set('session.use_strict_mode', '1');
        $cookiePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => $cookiePath === '' ? '/' : $cookiePath . '/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        $_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
    }
}

/** Load application configuration after the bootstrap has defined APP_ROOT. */
function loadAppConfig(): array
{
    return require APP_ROOT . '/app/config/config.php';
}
