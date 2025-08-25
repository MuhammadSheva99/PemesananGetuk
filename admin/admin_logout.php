<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Bersihkan semua session
session_unset();
session_destroy();

// Hapus cookie session jika ada
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Redirect ke login berdasarkan referrer atau default ke sadmin_login
$redirect = 'sadmin_login.php?logout=1';
if (isset($_SERVER['HTTP_REFERER'])) {
    if (strpos($_SERVER['HTTP_REFERER'], 'admin_home.php') !== false) {
        $redirect = 'admin_login.php?logout=1';
    }
}

header("Location: $redirect");
?>