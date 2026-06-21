<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'penerima') {
    header("Location: ../login.php");
    exit;
}

include "../config/database.php";

$id = $_POST['id'] ?? '';

if ($id == '') {
    $_SESSION['error'] = "ID permintaan tidak ditemukan.";
    header("Location: laporan_barang_diterima.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $id);
$bidang_login = mysqli_real_escape_string($conn, $_SESSION['user']['bidang']);

$q = mysqli_query($conn, "
    SELECT *
    FROM penerimaan_barang
    WHERE id='$id'
    AND bidang='$bidang_login'
    AND status='Disetujui'
");

$data = mysqli_fetch_assoc($q);

if (!$data) {
    $_SESSION['error'] = "Data permintaan tidak valid atau sudah dikonfirmasi.";
    header("Location: laporan_barang_diterima.php");
    exit;
}

if (!isset($_FILES['foto_diterima']) || $_FILES['foto_diterima']['error'] != 0) {
    $_SESSION['error'] = "Foto bukti barang diterima wajib diupload.";
    header("Location: laporan_barang_diterima.php");
    exit;
}

$folder = "../assets/img/bukti_diterima/";

if (!is_dir($folder)) {
    mkdir($folder, 0777, true);
}

$nama_file = $_FILES['foto_diterima']['name'];
$tmp_file  = $_FILES['foto_diterima']['tmp_name'];

$ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
$allowed = ['jpg', 'jpeg', 'png', 'webp'];

if (!in_array($ext, $allowed)) {
    $_SESSION['error'] = "Format foto harus JPG, JPEG, PNG, atau WEBP.";
    header("Location: laporan_barang_diterima.php");
    exit;
}

$foto_baru = 'diterima_' . time() . '_' . rand(100,999) . '.' . $ext;

if (!move_uploaded_file($tmp_file, $folder . $foto_baru)) {
    $_SESSION['error'] = "Gagal upload foto bukti.";
    header("Location: laporan_barang_diterima.php");
    exit;
}

mysqli_query($conn, "
    UPDATE penerimaan_barang
    SET 
        status='Diterima',
        foto_diterima='$foto_baru',
        tanggal_diterima=CURDATE()
    WHERE id='$id'
");

$no_permintaan = mysqli_real_escape_string($conn, $data['no_permintaan']);
$bidang = mysqli_real_escape_string($conn, $data['bidang']);

mysqli_query($conn,"
    INSERT INTO aktivitas_sistem
    (judul, deskripsi)
    VALUES
    (
        'Barang Diterima',
        'Barang dari permintaan nomor $no_permintaan telah dikonfirmasi diterima oleh bidang $bidang.'
    )
");

mysqli_query($conn,"
    INSERT INTO notifikasi
    (role, bidang, judul, pesan, status)
    VALUES
    (
        'pengelola',
        '$bidang',
        'Barang Telah Diterima',
        'Permintaan barang dengan nomor $no_permintaan telah dikonfirmasi diterima oleh penerima.',
        'Belum Dibaca'
    )
");

$_SESSION['success'] = "Barang berhasil dikonfirmasi diterima.";
header("Location: laporan_barang_diterima.php");
exit;
?>