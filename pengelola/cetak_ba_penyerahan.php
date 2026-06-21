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

$id_permintaan = $_GET['id_permintaan'] ?? '';

if ($id_permintaan == '') {
    die("ID permintaan tidak ditemukan.");
}

$id_permintaan = mysqli_real_escape_string($conn, $id_permintaan);

/* AMBIL DATA BA */
$qBA = mysqli_query($conn, "
    SELECT *
    FROM berita_acara_penyerahan
    WHERE id_permintaan='$id_permintaan'
");

$ba = mysqli_fetch_assoc($qBA);

if (!$ba) {
    die("Berita acara belum dibuat.");
}

/* AMBIL DETAIL BARANG */
$qDetail = mysqli_query($conn, "
    SELECT 
        d.*,
        b.kode,
        b.nama,
        b.lokasi,
        b.satuan
    FROM berita_acara_penyerahan_detail d
    LEFT JOIN barang b ON d.id_barang = b.id
    WHERE d.id_ba='{$ba['id']}'
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<link rel="stylesheet" href="../assets/css/print.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">


<title>Cetak Berita Acara Penyerahan Barang</title>

<style>
body{
    font-family: Arial, sans-serif;
    background:#eef5ef;
    padding:30px;
}

.wrapper{
    max-width:900px;
    margin:auto;
    background:#fff;
    padding:25px;
    border-radius:14px;
    box-shadow:0 3px 10px rgba(0,0,0,.08);
}

.header{
    text-align:center;
    margin-bottom:25px;
}

.header h2{
    margin:0;
    text-decoration:underline;
}

.info{
    margin-bottom:20px;
    line-height:1.7;
}

table{
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}

table th,
table td{
    border:1px solid #333;
    padding:8px;
    font-size:13px;
}

table th{
    background:#f1f5f9;
}


.ttd{
    display:flex;
    justify-content:space-between;
    margin-top:60px;
    text-align:center;
}

.ttd-kiri,
.ttd-kanan{
    width:45%;
}

.ttd p{
    margin:0 0 12px 0;
}

.spasi-mengetahui{
    visibility:hidden;
}

.ruang-ttd{
    height:80px;
}

.nama-penerima,
.nama-pejabat{
    font-weight:bold;
    text-decoration:underline;
    margin:0 0 8px 0 !important;
}

.actions{
    margin-top:35px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.btn-back,
.btn-print{
    padding:12px 22px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    text-decoration:none;
    color:white;
    font-weight:600;
}

.btn-back{
    background:#64748b;
}

.btn-print{
    background:#4f83cc;
    color:#fff;
    border:none;
    padding:11px 20px;
    border-radius:8px;
    cursor:pointer;
    font-weight:600;
}

.btn-print:hover{
    background:#3483ce;
}

@media print{
    body{
        background:white;
        padding:0;
    }

    .wrapper{
        box-shadow:none;
        border-radius:0;
        padding:0;
        width:100%;
        max-width:100%;
    }

    .actions{
        display:none !important;
    }

    table th,
    table td{
        border:1px solid #333;
    }
}

.ttd{
    display:flex;
    justify-content:space-between;
    margin-top:60px;
    text-align:center;
}

.ttd-kiri,
.ttd-kanan{
    width:45%;
}

.ruang-ttd{
    height:90px;
}

.nama-penerima,
.nama-pejabat{
    font-weight:bold;
    text-decoration:underline;
    margin:0;
}

.kop-wrapper{
    display:block !important;
    width:100%;
    margin-bottom:10px;
}


</style>
</head>

<body>

<div class="wrapper" id="areaLaporan">

    <?php include "kop_surat.php"; ?>

    <div class="header">
        <h2>BERITA ACARA PENYERAHAN BARANG</h2>
        <p>Nomor: <?= !empty($ba['no_ba']) ? htmlspecialchars($ba['no_ba']) : '................................' ?></p>
    </div>

    <div class="info">
        Pada hari ini, tanggal <b><?= date('d-m-Y', strtotime($ba['tanggal'])) ?></b>,
        telah dilakukan penyerahan barang inventaris kepada:
        <br><br>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Barang</th>
                <th>Nama Barang</th>
                <th>Lokasi</th>
                <th>Jumlah</th>
                <th>Satuan</th>
                <th>Keterangan</th>
            </tr>
        </thead>

        <tbody>
            <?php $no=1; while($d=mysqli_fetch_assoc($qDetail)): ?>
            <tr>
                <td style="text-align:center;"><?= $no++ ?></td>
                <td><?= htmlspecialchars($d['kode'] ?? '-') ?></td>
                <td><?= htmlspecialchars($d['nama'] ?? '-') ?></td>
                <td><?= htmlspecialchars($d['lokasi'] ?? '-') ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($d['jumlah']) ?></td>
                <td style="text-align:center;"><?= htmlspecialchars($d['satuan'] ?? '-') ?></td>
                <td><?= !empty($d['keterangan']) ? htmlspecialchars($d['keterangan']) : '-' ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <p style="margin-top:25px; line-height:1.7;">
        Demikian Berita Acara Penyerahan Barang ini dibuat dengan sebenarnya
        untuk dipergunakan sebagaimana mestinya.
    </p>

<div class="ttd">

    <div class="ttd-kiri">
        <p class="spasi-mengetahui">&nbsp;</p>
        <p>Penerima Barang</p>

        <div class="ruang-ttd"></div>

        <p class="nama-penerima">
            <?= htmlspecialchars($ba['bidang']) ?>
        </p>
    </div>

    <div class="ttd-kanan">
        <p>Mengetahui,</p>
        <p>Sekretaris</p>

        <div class="ruang-ttd"></div>

        <p class="nama-pejabat">Sandi Iryawati, SP</p>
        <p>NIP. 19740413 200112 2 002</p>
    </div>

</div>
    <div class="actions">
        <a href="verifikasi_penerimaan.php" class="btn-back">Kembali</a>

        <?php if(!empty($ba['no_ba'])): ?>
            <button onclick="window.print()" class="btn-print">
            <i class="fa-solid fa-file-pdf"></i>    
                Cetak PDF
            </button>
        <?php endif; ?>
    </div>

</div>

</body>
</html>