<?php
session_start();
include "../config/database.php";

if (
    !isset($_SESSION['user']) ||
    (
        $_SESSION['user']['role'] !== 'sekretaris' &&
        $_SESSION['user']['role'] !== 'bendahara'
    )
) {
    header("Location: ../login.php");
    exit;
}

$id = $_GET['id'] ?? '';
$to = $_GET['to'] ?? 'dashboard.php';

$id = mysqli_real_escape_string($conn, $id);
$to = basename($to);

if ($id != '') {
    mysqli_query($conn, "
        UPDATE notifikasi
        SET status='Sudah Dibaca'
        WHERE id='$id'
        AND role='pengelola'
    ");
}

header("Location: " . $to);
exit;
?>