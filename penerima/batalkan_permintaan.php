<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'penerima') {
    header("Location: ../login.php");
    exit;
}

include "../config/database.php";

$id = $_GET['id'] ?? '';

if ($id == '') {
    die("ID permintaan tidak ditemukan");
}

$id = mysqli_real_escape_string($conn, $id);

/* CEK DATA */
$q = mysqli_query($conn, "
    SELECT *
    FROM penerimaan_barang
    WHERE id='$id'
");

$data = mysqli_fetch_assoc($q);

if (!$data) {
    die("Data tidak ditemukan");
}

/* HANYA BOLEH STATUS MENUNGGU */
if ($data['status'] != 'Menunggu') {
    die("Permintaan tidak dapat dibatalkan");
}

/* UPDATE STATUS */
mysqli_query($conn, "
    UPDATE penerimaan_barang
    SET status='Dibatalkan'
    WHERE id='$id'
");

$_SESSION['success'] = "Permintaan berhasil dibatalkan.";

header("Location: permintaan_barang.php");
exit;