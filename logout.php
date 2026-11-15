<?php
require_once __DIR__ . '/config/security.php';

// Hapus semua data sesi
$_SESSION = [];

// Hapus cookie sesi dari browser klien
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan sesi
session_destroy();

// Redirect ke halaman login dengan pesan
session_name('SECURE_ECOMM_SESS');
session_start();
set_flash('info', 'Anda telah berhasil logout secara aman.');
header("Location: login.php");
exit;
