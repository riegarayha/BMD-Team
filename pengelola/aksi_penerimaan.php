<?php
session_start();
include "../config/database.php";

if (
    !isset($_SESSION['user']) ||
    $_SESSION['user']['role'] !== 'sekretaris'
) {
    header("Location: verifikasi_penerimaan.php");
    exit;
}

$id   = $_GET['id'] ?? '';
$aksi = $_GET['aksi'] ?? '';

if ($id == '' || $aksi != 'setujui') {
    die("Aksi tidak valid");
}

$id = mysqli_real_escape_string($conn, $id);

/* AMBIL DATA PERMINTAAN */
$qPermintaan = mysqli_query($conn, "
    SELECT *
    FROM penerimaan_barang
    WHERE id='$id'
");

$permintaan = mysqli_fetch_assoc($qPermintaan);

if (!$permintaan) {
    $_SESSION['error'] = "Data permintaan tidak ditemukan.";
    header("Location: verifikasi_penerimaan.php");
    exit;
}

if ($permintaan['status'] == 'Disetujui') {
    $_SESSION['error'] = "Permintaan ini sudah pernah disetujui.";
    header("Location: verifikasi_penerimaan.php");
    exit;
}

if ($permintaan['status'] == 'Ditolak' || $permintaan['status'] == 'Dibatalkan') {
    $_SESSION['error'] = "Permintaan ini tidak dapat disetujui.";
    header("Location: verifikasi_penerimaan.php");
    exit;
}

/* AMBIL DATA BARANG */
$kode_barang = mysqli_real_escape_string($conn, $permintaan['kode_barang']);
$jumlah      = (int)$permintaan['jumlah'];

$qBarang = mysqli_query($conn, "
    SELECT *
    FROM barang
    WHERE kode='$kode_barang'
");

$barang = mysqli_fetch_assoc($qBarang);

if (!$barang) {
    $_SESSION['error'] = "Data barang tidak ditemukan.";
    header("Location: verifikasi_penerimaan.php");
    exit;
}

$id_barang = $barang['id'];
$stok_sekarang = (int)$barang['stok'];

if ($stok_sekarang < $jumlah) {
    $_SESSION['error'] = "Stok barang tidak mencukupi untuk menyetujui permintaan ini.";
    header("Location: verifikasi_penerimaan.php");
    exit;
}

/* KURANGI STOK BARANG */
mysqli_query($conn, "
    UPDATE barang
    SET stok = stok - $jumlah
    WHERE id = '$id_barang'
");

/* UPDATE STATUS PERMINTAAN */
mysqli_query($conn, "
    UPDATE penerimaan_barang
    SET 
        status='Disetujui',
        tanggal_disetujui=CURDATE()
    WHERE id='$id'
");


/* BUAT NOMOR BA PENYERAHAN OTOMATIS */
$kode_ba = "AST";

$qNo = mysqli_query($conn, "
    SELECT no_ba
    FROM berita_acara_penyerahan
    WHERE no_ba LIKE '500.4.1/$kode_ba/%'
    ORDER BY id DESC
    LIMIT 1
");

$last = mysqli_fetch_assoc($qNo);

if ($last && !empty($last['no_ba'])) {
    $pecah = explode('/', $last['no_ba']);
    $nomor_terakhir = (int) end($pecah);
    $nomor_baru = $nomor_terakhir + 1;
} else {
    $nomor_baru = 1;
}

$no_ba = "500.4.1/" . $kode_ba . "/" . str_pad($nomor_baru, 3, "0", STR_PAD_LEFT);

/* BUAT DRAFT BERITA ACARA PENYERAHAN */
$bidang  = mysqli_real_escape_string($conn, $permintaan['bidang']);
$pejabat = "-";

mysqli_query($conn, "
    INSERT INTO berita_acara_penyerahan
    (id_permintaan, no_ba, tanggal, bidang, pejabat, status)
    VALUES
    ('$id', '$no_ba', CURDATE(), '$bidang', '$pejabat', 'Selesai')
");

$id_ba = mysqli_insert_id($conn);

/* MASUKKAN DETAIL BARANG KE BA DETAIL */
$keperluan = mysqli_real_escape_string($conn, $permintaan['keperluan']);

mysqli_query($conn, "
    INSERT INTO berita_acara_penyerahan_detail
    (id_ba, id_barang, jumlah, keterangan)
    VALUES
    ('$id_ba', '$id_barang', '$jumlah', '$keperluan')
");

/* NOTIFIKASI KE PENERIMA SESUAI BIDANG */
$no_permintaan = mysqli_real_escape_string($conn, $permintaan['no_permintaan']);

mysqli_query($conn,"
    INSERT INTO notifikasi
    (role, bidang, judul, pesan)
    VALUES
    (
        'penerima',
        '$bidang',
        'Permintaan Disetujui',
        'Permintaan barang dengan nomor $no_permintaan telah disetujui oleh pengelola.'
    )
");

mysqli_query($conn,"
    INSERT INTO aktivitas_sistem
    (judul, deskripsi)
    VALUES
    (
        'Permintaan Disetujui',
        'Permintaan barang nomor $no_permintaan dari bidang $bidang telah disetujui pengelola'
    )
");


/* HAPUS NOTIFIKASI PENGELOLA */
mysqli_query($conn,"
    UPDATE notifikasi
    SET status='Sudah Dibaca'
    WHERE role='pengelola'
    AND status='Belum Dibaca'
");

$_SESSION['success'] = "Permintaan berhasil disetujui.";
header("Location: verifikasi_penerimaan.php");
exit;
?>