<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'penerima') {
    header("Location: ../login.php");
    exit;
}

include "../config/database.php";

$id = $_GET['id'] ?? '';

if ($id == '') {
    die("ID laporan tidak ditemukan.");
}

$id = mysqli_real_escape_string($conn, $id);
$bidang_login = mysqli_real_escape_string($conn, $_SESSION['user']['bidang']);

$qData = mysqli_query($conn, "
    SELECT *
    FROM penerimaan_barang
    WHERE id='$id'
    AND bidang='$bidang_login'
    AND status='Diterima'
    LIMIT 1
");

$r = mysqli_fetch_assoc($qData);

if (!$r) {
    die("Data laporan tidak ditemukan atau belum diterima.");
}

$tanggal_cetak = date('d-m-Y');
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak Laporan Barang Diterima</title>
<link rel="stylesheet" href="../assets/css/print.css">

<style>
body{
    font-family: Arial, sans-serif;
    background:#eef5ef;
    padding:30px;
}

.report-box{
    max-width:1000px;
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
}

.title p{
    margin:6px 0 0;
    font-size:13px;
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

.foto-bukti{
    width:65px;
    height:55px;
    object-fit:cover;
    border:1px solid #ddd;
    border-radius:4px;
}

.ttd{
    margin-top:70px;
    display:flex;
    justify-content:space-between;
    text-align:center;
}

.ttd-col{
    width:42%;
}

.ttd-col p{
    margin:6px 0;
}

.spacer-penerima{
    height:100px;
}

.spacer-sekretaris{
    height:55px;
}

.nama{
    margin:0;
    font-weight:bold;
    text-decoration:underline;
}

.actions{
    max-width:1000px;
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

.btn-print:hover{
    background:#1d4ed8;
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

    <?php include "../pengelola/kop_surat.php"; ?>

    <div class="title">
        <h2>LAPORAN BARANG DITERIMA</h2>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Foto Bukti</th>
                <th>No Permintaan</th>
                <th>Tanggal Permintaan</th>
                <th>Bidang</th>
                <th>Nama Barang</th>
                <th>Jumlah</th>
                <th>Tanggal Diterima</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>
            <tr>
                <td>1</td>

                <td>
                    <?php if(!empty($r['foto_diterima']) && file_exists("../assets/img/bukti_diterima/".$r['foto_diterima'])): ?>
                        <img src="../assets/img/bukti_diterima/<?= htmlspecialchars($r['foto_diterima']) ?>" class="foto-bukti">
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>

                <td><?= htmlspecialchars($r['no_permintaan']) ?></td>
                <td><?= date('d-m-Y', strtotime($r['tanggal'])) ?></td>
                <td><?= htmlspecialchars($r['bidang']) ?></td>
                <td><?= htmlspecialchars($r['nama_barang']) ?></td>
                <td><?= htmlspecialchars($r['jumlah']) ?></td>

                <td>
                    <?= !empty($r['tanggal_diterima'])
                        ? date('d-m-Y', strtotime($r['tanggal_diterima']))
                        : '-' ?>
                </td>

                <td><?= htmlspecialchars($r['status']) ?></td>
            </tr>
        </tbody>
    </table>

<div class="ttd">

    <div class="ttd-col">
        <p>Penerima Barang</p>

        <div class="spacer-penerima"></div>

        <p class="nama">
            <?= htmlspecialchars($r['bidang']) ?>
        </p>
    </div>

    <div class="ttd-col">
        <p>
            Manokwari,
            <?= date('d F Y', strtotime($r['tanggal_diterima'])) ?>
        </p>
        <p>Mengetahui,</p>
        <p>Sekretaris</p>

        <div class="spacer-sekretaris"></div>

        <p class="nama">Sandi Iryawati, SP</p>
        <p>NIP. 19740413 200112 2 002</p>
    </div>

</div>
</div>

<div class="actions">
    <a href="laporan_barang_diterima.php" class="btn-back">Kembali</a>
    <button onclick="window.print()" class="btn-print">Cetak PDF</button>
</div>

<script>
window.onload = function(){
    window.print();
};
</script>

</body>
</html>