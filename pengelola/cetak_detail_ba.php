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
    die("ID berita acara tidak ditemukan.");
}

$id = mysqli_real_escape_string($conn, $id);

$qBA = mysqli_query($conn, "
    SELECT *
    FROM berita_acara
    WHERE id='$id'
");

$ba = mysqli_fetch_assoc($qBA);

if (!$ba) {
    die("Data berita acara tidak ditemukan.");
}

$qDetail = mysqli_query($conn, "
    SELECT 
        d.*,
        b.kode,
        b.nama,
        b.lokasi,
        b.satuan
    FROM berita_acara_detail d
    LEFT JOIN barang b ON d.id_barang = b.id
    WHERE d.id_ba='$id'
");

$tanggal_cetak = date('d-m-Y');
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak Berita Acara</title>
<link rel="stylesheet" href="../assets/css/print.css">

<style>
body{
    font-family: Arial, sans-serif;
    background:#eef5ef;
    padding:30px;
}

.report-box{
    max-width:1100px;
    margin:auto;
    background:#fff;
    padding:28px;
    border-radius:14px;
    box-shadow:0 3px 12px rgba(0,0,0,.08);
}

.title{
    text-align:center;
    margin:20px 0;
}

.title h2{
    margin:0;
    font-size:18px;
    text-transform:uppercase;
}

.title p{
    margin:6px 0 0;
    font-size:13px;
}

.info{
    margin-top:15px;
    margin-bottom:20px;
    font-size:14px;
}

.info table{
    width:100%;
    border-collapse:collapse;
}

.info td{
    border:none;
    padding:5px 4px;
    font-size:14px;
}

.info td:first-child{
    width:150px;
    font-weight:bold;
}

.info td:nth-child(2){
    width:10px;
}

table{
    width:100%;
    border-collapse:collapse;
    margin-top:18px;
}

table th,
table td{
    border:1px solid #ccc;
    padding:8px;
    font-size:12px;
    text-align:center;
    vertical-align:middle;
}

table th{
    background:#f8fafc;
    font-weight:bold;
}

.foto-ba{
    width:65px;
    height:55px;
    object-fit:cover;
    border:1px solid #ddd;
    border-radius:4px;
}

.ttd{
    margin-top:45px;
    display:flex;
    justify-content:space-between;
    text-align:center;
}

.ttd div{
    width:45%;
}

.nama{
    margin-top:70px;
    font-weight:bold;
    text-decoration:underline;
}

.actions{
    max-width:1100px;
    margin:18px auto 0;
    display:flex;
    justify-content:space-between;
}

.btn-back,
.btn-print{
    padding:12px 20px;
    border:none;
    border-radius:8px;
    color:#fff;
    text-decoration:none;
    font-weight:600;
    cursor:pointer;
}

.btn-back{
    background:#64748b;
}

.btn-print{
    background:#2563eb;
}

@media print{
    body{
        background:#fff;
        padding:0;
    }

    .report-box{
        box-shadow:none;
        border-radius:0;
        padding:0;
        max-width:100%;
    }

    .actions{
        display:none;
    }

    table th{
        background:#fff;
    }
}
</style>
</head>

<body>

<div class="report-box" id="areaLaporan">

    <?php include "kop_surat.php"; ?>

    <div class="title">
        <h2>Berita Acara <?= htmlspecialchars($ba['jenis']) ?></h2>

        <p style="margin-bottom:20px;">
        <p>Nomor: <?= htmlspecialchars($ba['no_ba']) ?></p>
        </p>
    </div>

    <div class="info">
        <table>
            <tr>
                <td>Tanggal BA</td>
                <td>:</td>
                <td><?= date('d-m-Y', strtotime($ba['tanggal'])) ?></td>
            </tr>
            <tr>
                <td>Jenis</td>
                <td>:</td>
                <td><?= htmlspecialchars($ba['jenis']) ?></td>
            </tr>
            <tr>
                <td>Pejabat</td>
                <td>:</td>
                <td><?= htmlspecialchars($ba['pejabat']) ?></td>
            </tr>
            <tr>
                <td>Total Item</td>
                <td>:</td>
                <td><?= htmlspecialchars($ba['total_item']) ?> item</td>
            </tr>
            <tr>
                <td>Status</td>
                <td>:</td>
                <td><?= htmlspecialchars($ba['status']) ?></td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Foto</th>
                <th>Kode Barang</th>
                <th>Nama Barang</th>
                <th>Lokasi</th>
                <th>Jumlah</th>
                <th>Satuan</th>
                <th>Alasan</th>
            </tr>
        </thead>

        <tbody>
            <?php $no=1; while($d=mysqli_fetch_assoc($qDetail)): ?>
            <tr>
                <td><?= $no++ ?></td>

                <td>
                    <?php if(!empty($d['foto']) && file_exists("../assets/img/berita_acara/".$d['foto'])): ?>
                        <img src="../assets/img/berita_acara/<?= htmlspecialchars($d['foto']) ?>" class="foto-ba">
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>

                <td><?= htmlspecialchars($d['kode'] ?? '-') ?></td>
                <td><?= htmlspecialchars($d['nama'] ?? '-') ?></td>
                <td><?= htmlspecialchars($d['lokasi'] ?? '-') ?></td>
                <td><?= htmlspecialchars($d['jumlah']) ?></td>
                <td><?= htmlspecialchars($d['satuan'] ?? '-') ?></td>
                <td><?= htmlspecialchars($d['alasan']) ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div class="ttd">
        <div>
            <p>Mengetahui,</p>
            <p>Sekretaris</p>
            <p class="nama">Sandi Iryawati, SP</p>
            <p>NIP. 19740413 200112 2 002</p>
        </div>

        <div>
            <p>Manokwari, <?= date('d F Y') ?></p>
            <p>Pejabat yang Bertanggung Jawab</p>
            <p class="nama"><?= htmlspecialchars($ba['pejabat']) ?></p>
        </div>
    </div>

</div>
<script>
window.onload = function(){
    window.print();
};
</script>

</body>
</html>