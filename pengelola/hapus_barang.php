<?php
include "../config/database.php";

$id = $_GET['id'];

/* AMBIL DATA BARANG DULU */
$data = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT kode,nama
    FROM barang
    WHERE id='$id'
"));

$kode = $data['kode'];
$nama = $data['nama'];

/* HAPUS BARANG */
mysqli_query($conn, "
    DELETE FROM barang
    WHERE id='$id'
");

/* CATAT AKTIVITAS */
mysqli_query($conn,"
    INSERT INTO aktivitas_sistem
    (judul, deskripsi)
    VALUES
    (
        'Data Barang Dihapus',
        'Pengelola menghapus data barang dengan kode $kode dan nama barang $nama.'
    )
");

header("Location: input_data_barang.php");
exit;
?>