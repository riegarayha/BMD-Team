<?php
session_start();

/* Hapus semua data session */
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

session_unset();
session_destroy();

/* Redirect ke halaman login */
if (file_exists(__DIR__ . "/../login.php")) {
    header("Location: ../login.php");
    exit;
}

if (file_exists(__DIR__ . "/login.php")) {
    header("Location: login.php");
    exit;
}

if (file_exists(__DIR__ . "/../auth/login.php")) {
    header("Location: ../auth/login.php");
    exit;
}

/* fallback */
header("Location: /bmd_system/login.php");
exit;
?>