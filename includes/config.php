<?php
/**
 * Global config + session bootstrap.
 * Every page should require this first.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Build a base URL automatically so the app works regardless of where it's installed.
// e.g. http://localhost/student
if (!defined('BASE_URL')) {
    $scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script   = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    // If we are inside /pages, /admin or /api, the base should be one level up.
    foreach (['/pages', '/admin', '/api'] as $sub) {
        if (str_ends_with($script, $sub)) {
            $script = substr($script, 0, -strlen($sub));
            break;
        }
    }
    $script = rtrim($script, '/');
    define('BASE_URL', $scheme . '://' . $host . $script);
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/i18n.php';
