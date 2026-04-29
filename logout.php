<?php
require_once __DIR__ . '/includes/config.php';
$_SESSION = [];
session_destroy();
session_start();
set_flash('info', t('auth.signed_out'));
redirect('index.php');
