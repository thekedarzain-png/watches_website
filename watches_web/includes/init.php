<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

function startSecureSession()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.cookie_secure', $secure ? '1' : '0');

        session_start();
    }
}

function generateCsrfToken()
{
    startSecureSession();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . escape(generateCsrfToken()) . '">';
}

function verifyCsrfToken($token)
{
    startSecureSession();

    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function escape($value)
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect($location)
{
    header('Location: ' . $location);
    exit;
}

function isAdminAuthenticated()
{
    startSecureSession();

    return !empty($_SESSION['admin_logged_in'])
        && $_SESSION['admin_logged_in'] === true
        && isset($_SESSION['admin_user_agent'])
        && ($_SERVER['HTTP_USER_AGENT'] ?? '') === $_SESSION['admin_user_agent'];
}

function requireAdminLogin()
{
    if (!isAdminAuthenticated()) {
        redirect('login.php');
    }
}

startSecureSession();
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
?>