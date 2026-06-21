<?php
session_start();
include "../config/database.php";

// Pastikan hanya pengelola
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

// AMBIL DATA HEADER
$no_dok     = $_POST['no_dok'];
$bidang       = $_POST['bidang'];
$pejabat    = $_POST['pejabat'];

// DATA DETAIL
$barang     = $_POST['barang'];
$jumlah     = $_POST['jumlah'];
$keperluan  = $_POST['keperluan'];

$total_item = count($barang);

// =============== VALIDASI STOK SEBELUM SIMPAN ===============
for ($i = 0; $i < $total_item; $i++) {

    $id_barang = $barang[$i];
    $jml_minta = $jumlah[$i];

    // Ambil stok
    $q = mysqli_query($conn, "SELECT stok FROM barang WHERE id = '$id_barang'");
    $d = mysqli_fetch_assoc($q);


    
    if ($jml_minta > $d['stok']) {
        // Jika stok tidak cukup → tolak
        header("Location: barang_keluar.php?error=stok&id=$id_barang");
        exit;
    }
}

// =============== SIMPAN HEADER (barang_keluar) ===============
mysqli_query($conn, "
    INSERT INTO barang_keluar(no_dok, tanggal, bidang, pejabat, total_item, status)
    VALUES('$no_dok', CURDATE(), '$bidang', '$pejabat', '$total_item', 'Menunggu')
");

$id_keluar = mysqli_insert_id($conn);


// =============== SIMPAN DETAIL (barang_keluar_detail) + UPDATE STOK ========
for ($i = 0; $i < $total_item; $i++) {

    $id_barang = $barang[$i];
    $jml       = $jumlah[$i];
    $ket       = $keperluan[$i];

    // Simpan detail pemakaian
    mysqli_query($conn, "
        INSERT INTO barang_keluar_detail(id_keluar, id_barang, jumlah, keperluan)
        VALUES('$id_keluar', '$id_barang', '$jml', '$ket')
    ");


    // Kurangi stok
    mysqli_query($conn, "
        UPDATE barang SET stok = stok - $jml WHERE id = '$id_barang'
    ");
}

//ctat aktivitas//
mysqli_query($conn,"
    INSERT INTO aktivitas_sistem
    (judul, deskripsi)
    VALUES
    (
        'Barang Keluar Dibuat',
        'Pengelola membuat data barang keluar nomor $no_dok untuk Bidang $bidang.'
    )
");



// =============== SELESAI ===============
header("Location: barang_keluar.php?success=1");
exit;

?>