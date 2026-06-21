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

$q = $_GET['q'] ?? '';
$q = mysqli_real_escape_string($conn, $q);

$whereSearch = "";

if ($q != '') {

    $whereSearch = "
        AND (
            no_permintaan LIKE '%$q%' OR
            bidang LIKE '%$q%' OR
            nama_barang LIKE '%$q%'
        )
    ";

}

$data = mysqli_query($conn, "
    SELECT *
    FROM penerimaan_barang
    WHERE status='Diterima'
    $whereSearch
    ORDER BY tanggal_diterima DESC, id DESC
");

$tanggal_cetak = date('d-m-Y');
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak Riwayat Penerimaan Barang</title>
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
        <h2>LAPORAN RIWAYAT PENERIMAAN BARANG</h2>
        <p>Tanggal Cetak: <?= $tanggal_cetak ?></p>
        <?php if($q != ''): ?>
        <?php endif; ?>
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
            <?php $no=1; while($r=mysqli_fetch_assoc($data)): ?>
            <tr>
                <td><?= $no++ ?></td>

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
            <p>Bendahara Barang</p>
            <p class="nama">DESY FEBIOLA WOISIRI, S.Hut</p>
            <p>NIP. 198712162014122001</p>
        </div>
    </div>

</div>

<div class="actions">
    <a href="riwayat_penerimaan.php" class="btn-back">Kembali</a>
    <button onclick="window.print()" class="btn-print">Cetak PDF</button>
</div>

</body>
</html>