<?php
session_start();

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
include "../config/database.php";

$id = $_GET['id'] ?? '';

if ($id == '') {
    $_SESSION['error'] = "ID permintaan tidak ditemukan.";
    header("Location: verifikasi_penerimaan.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $id);

$q = mysqli_query($conn, "
    SELECT *
    FROM penerimaan_barang
    WHERE id='$id'
");

$data = mysqli_fetch_assoc($q);

if (!$data) {
    $_SESSION['error'] = "Data permintaan tidak ditemukan.";
    header("Location: verifikasi_penerimaan.php");
    exit;
}

if ($data['status'] != 'Menunggu') {
    $_SESSION['error'] = "Permintaan ini tidak dapat ditolak.";
    header("Location: verifikasi_penerimaan.php");
    exit;
}

mysqli_query($conn, "
    UPDATE penerimaan_barang
    SET status='Ditolak'
    WHERE id='$id'
");

/* NOTIFIKASI KE PENERIMA */
$no_permintaan = $data['no_permintaan'];
$bidang        = mysqli_real_escape_string($conn, $data['bidang']);

mysqli_query($conn,"
    INSERT INTO notifikasi
    (role, bidang, judul, pesan, status)
    VALUES
    (
        'penerima',
        '$bidang',
        'Permintaan Ditolak',
        'Permintaan barang dengan nomor $no_permintaan telah ditolak oleh pengelola.',
        'Belum Dibaca'
    )
");


/* CATAT AKTIVITAS */
mysqli_query($conn,"
    INSERT INTO aktivitas_sistem
    (judul, deskripsi)
    VALUES
    (
        'Permintaan Ditolak',
        'Permintaan barang nomor $no_permintaan dari Bidang $bidang telah ditolak oleh pengelola.'
    )
");



$_SESSION['success'] = "Permintaan berhasil ditolak.";
header("Location: verifikasi_penerimaan.php");
exit;