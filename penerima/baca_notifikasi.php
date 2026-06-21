<?php
session_start();
include "../config/database.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'penerima') {
    header("Location: ../login.php");
    exit;
}

$id = $_GET['id'] ?? '';
$to = $_GET['to'] ?? 'dashboard_penerima.php';

$id = mysqli_real_escape_string($conn, $id);
$to = basename($to);

$bidang = mysqli_real_escape_string($conn, $_SESSION['user']['bidang']);

if ($id != '') {
    mysqli_query($conn, "
        UPDATE notifikasi
        SET status='Sudah Dibaca'
        WHERE id='$id'
        AND role='penerima'
        AND bidang='$bidang'
    ");
}

header("Location: " . $to);
exit;
?>