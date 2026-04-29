<?php
/**
 * Language switcher endpoint.
 * Usage: /lang.php?set=ar&back=/student/index.php
 */
require_once __DIR__ . '/includes/config.php';

$code = $_GET['set'] ?? '';
if (isset(SUPPORTED_LANGS[$code])) {
    set_lang($code);
}

$back = $_GET['back'] ?? '';
// Only allow same-host redirects to prevent open-redirect.
if ($back && parse_url($back, PHP_URL_HOST) === null) {
    header('Location: ' . $back);
    exit;
}
redirect('index.php');
