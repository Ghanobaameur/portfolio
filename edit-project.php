<?php
/**
 * auth_guard.php — Admin session guard
 * MUST be the first require in every admin page.
 * session_start() lives here — NOT in config.php.
 */

declare(strict_types=1);

// Block PATH_INFO attacks (e.g. login.php/dashboard.php)
if (!empty($_SERVER['PATH_INFO']) || strpos($_SERVER['REQUEST_URI'] ?? '', '.php/') !== false) {
    http_response_code(404);
    include __DIR__ . '/../404.php';
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Refresh session activity timestamp
$_SESSION['last_activity'] = time();

// Auto-logout after 2 hours of inactivity
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 7200)) {
    session_unset();
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}
