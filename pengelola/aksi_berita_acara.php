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

/* ===============================
    AMBIL DATA FORM
================================ */
$jenis   = $_POST['jenis'] ?? '';
$pejabat = $_POST['pejabat'] ?? '';

if ($jenis == 'Penghapusan') {
    $kode_ba = 'BHPS';
} elseif ($jenis == 'Pelelangan') {
    $kode_ba = 'BLNG';
} else {
    die("Jenis berita acara tidak valid");
}

/* ambil nomor terakhir berdasarkan jenis */
$qNo = mysqli_query($conn, "
    SELECT no_ba 
    FROM berita_acara
    WHERE jenis = '$jenis'
    AND no_ba LIKE '500.4.1/$kode_ba/%'
    ORDER BY id DESC
    LIMIT 1
");

$last = mysqli_fetch_assoc($qNo);

if ($last) {
    $pecah = explode('/', $last['no_ba']);
    $nomor_terakhir = (int) end($pecah);
    $nomor_baru = $nomor_terakhir + 1;
} else {
    $nomor_baru = 1;
}

$no_ba = "500.4.1/" . $kode_ba . "/" . str_pad($nomor_baru, 3, "0", STR_PAD_LEFT);

$id_barang = $_POST['id_barang'] ?? [];
$jumlah    = $_POST['jumlah'] ?? [];
$alasan    = $_POST['alasan'] ?? [];

/* ===============================
    VALIDASI WAJIB
================================ */
if ($jenis == '' || $pejabat == '') {
    die("Data berita acara belum lengkap");
}

$total_item = count($id_barang);
if ($total_item == 0) {
    die("Tidak ada barang yang diproses");
}

/* ===============================
    SIMPAN HEADER BERITA ACARA
================================ */
mysqli_query($conn, "
    INSERT INTO berita_acara 
    (no_ba, tanggal, jenis, pejabat, total_item, status)
    VALUES
    ('$no_ba', CURDATE(), '$jenis', '$pejabat', '$total_item', 'Selesai')
");

$id_ba = mysqli_insert_id($conn);

mysqli_query($conn,"
    INSERT INTO aktivitas_sistem
    (judul, deskripsi)
    VALUES
    (
        'Berita Acara Dibuat',
        'Pengelola membuat berita acara nomor $no_ba dengan jenis $jenis.'
    )
");

/* ===============================
    PROSES DETAIL + UPDATE STOK
================================ */
for ($i = 0; $i < $total_item; $i++) {

    $barang_id = $id_barang[$i];
    $qty       = (int)$jumlah[$i];
    $ket       = $alasan[$i] ?? '';

    if ($qty <= 0) continue;

    /* ambil stok saat ini */
    $q = mysqli_query($conn, "SELECT stok FROM barang WHERE id='$barang_id'");
    $b = mysqli_fetch_assoc($q);

    if (!$b) {
        die("Barang tidak ditemukan");
    }

    $stok_awal = $b['stok'];

    /* VALIDASI STOK */
    if ($stok_awal < $qty) {
        die("Stok barang tidak mencukupi untuk penghapusan / pelelangan");
    }

    $stok_akhir = $stok_awal - $qty;

    /* update stok barang */
    mysqli_query($conn, "
        UPDATE barang 
        SET stok = '$stok_akhir' 
        WHERE id = '$barang_id'
    ");



    
    /* simpan detail berita acara */
    $ket = mysqli_real_escape_string($conn, $alasan[$i] ?? '');
$foto = '';

if (isset($_FILES['foto']['name'][$i]) && $_FILES['foto']['error'][$i] == 0) {

    $folder = "../assets/img/berita_acara/";

    if (!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }

    $nama_file = $_FILES['foto']['name'][$i];
    $tmp_file  = $_FILES['foto']['tmp_name'][$i];

    $ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];

    if (in_array($ext, $allowed)) {
        $foto = 'ba_' . time() . '_' . rand(100,999) . '.' . $ext;
        move_uploaded_file($tmp_file, $folder . $foto);
    }
}

mysqli_query($conn, "
    INSERT INTO berita_acara_detail
    (id_ba, id_barang, jumlah, alasan, foto)
    VALUES
    ('$id_ba', '$barang_id', '$qty', '$ket', '$foto')
");


    
    
}

/* ===============================
    REDIRECT
================================ */
header("Location: berita_acara.php?success=1");
exit;
