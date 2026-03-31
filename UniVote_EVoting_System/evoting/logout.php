<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
startSecureSession();

if (isLoggedIn()) {
    logAudit((int)$_SESSION['user_id'], 'LOGOUT', 'User signed out');
}
session_unset();
session_destroy();
redirect(APP_URL . '/index.php');
