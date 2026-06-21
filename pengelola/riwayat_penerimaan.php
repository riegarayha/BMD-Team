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

$data = mysqli_query($conn, "
    SELECT *
    FROM penerimaan_barang
    WHERE status='Diterima'
    ORDER BY tanggal_diterima DESC, id DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Penerimaan Barang</title>


<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>

.content{
    padding:25px;
}

.card{
    background:#fff;
    padding:20px;
    border-radius:14px;
    box-shadow:0 3px 10px rgba(0,0,0,.08);
}

.table-list{
    width:100%;
    border-collapse:collapse;
}

.table-list th,
.table-list td{
    border-bottom:1px solid #eee;
    padding:12px;
    text-align:center;
}

.table-list th{
    background:#f8fafc;
}

.badge-diterima{
    background:#dcfce7;
    color:#166534;
    padding:6px 12px;
    border-radius:20px;
    font-size:12px;
    font-weight:600;
}

.btn-foto{
    background:#2563eb;
    color:#fff;
    border:none;
    padding:10px 14px;
    border-radius:8px;
    font-size:13px;
    font-weight:600;
    cursor:pointer;
    transition:.2s;
}

.btn-foto:hover{
    background:#1d4ed8;
}


.modal-foto{
    display:none;
    position:fixed;
    left:0;
    top:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,.8);
    z-index:9999;
    align-items:center;
    justify-content:center;
}

.modal-foto img{
    max-width:85%;
    max-height:85%;
    border-radius:12px;
    background:#fff;
}

.close-foto{
    position:absolute;
    top:25px;
    right:35px;
    color:white;
    font-size:40px;
    cursor:pointer;
}

.search-box{
    position:relative;
}

.search-box i{
    position:absolute;
    left:14px;
    top:14px;
    color:#9ca3af;
}

.search-box input{
    width:100%;
    height:46px;
    padding-left:40px;
    border:1px solid #ddd;
    border-radius:10px;
    font-size:14px;
}

.btn-cetak{
    background:#3f985c;
    color:#fff;
    padding:12px 18px;
    border-radius:10px;
    text-decoration:none;
    font-weight:600;
    font-size:14px;
    transition:.2s;
}

.btn-cetak:hover{
    background:#1d4ed8;
}

.topbar{
    position:relative;
    z-index:10000;
}

.notif-box,
.notif-dropdown,
.dropdown-notif{
    position:absolute;
    z-index:10001 !important;
}

.card,
.table-list{
    position:relative;
    z-index:1;
}

.page-header{
    margin-bottom:25px;
}

</style>
</head>

<body>

<?php include "sidebar.php"; ?>

<div class="main">

<?php include "topbar.php"; ?>

<div class="page-header">
    <h1>Laporan Penerimaan Barang</h1>
    <p>Data barang yang telah diterima oleh bidang penerima beserta dokumentasi penerimaan barang.</p>
</div>

<div class="card">


<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; gap:12px;">
    <div class="search-box" style="flex:1;">
        <i class="fas fa-search"></i>
        <input type="text"
                id="searchInput"
                placeholder="Cari No Permintaan, Bidang, atau Nama Barang...">
    </div>

    <a href="cetak_riwayat_penerimaan.php"
        target="_blank"
        class="btn-cetak"
        id="btnCetak">
            <i class="fa-solid fa-file-pdf"></i>
            Cetak PDF
    </a>
</div>

<table class="table-list">
<thead>
<tr>
    <th>No Permintaan</th>
    <th>Tanggal</th>
    <th>Bidang</th>
    <th>Barang</th>
    <th>Jumlah</th>
    <th>Tgl Diterima</th>
    <th>Status</th>
    <th>Foto Bukti</th>
</tr>
</thead>

<tbody>

<?php while($r = mysqli_fetch_assoc($data)): ?>

<tr>

    <td><?= htmlspecialchars($r['no_permintaan']) ?></td>

    <td>
        <?= date('d-m-Y', strtotime($r['tanggal'])) ?>
    </td>

    <td><?= htmlspecialchars($r['bidang']) ?></td>

    <td><?= htmlspecialchars($r['nama_barang']) ?></td>

    <td><?= htmlspecialchars($r['jumlah']) ?></td>

    <td>
        <?= !empty($r['tanggal_diterima'])
            ? date('d-m-Y', strtotime($r['tanggal_diterima']))
            : '-' ?>
    </td>

    <td>
        <span class="badge-diterima">
            Diterima
        </span>
    </td>

    <td>

        <?php if(!empty($r['foto_diterima'])): ?>

            <button
                class="btn-foto"
                onclick="lihatFoto('../assets/img/bukti_diterima/<?= htmlspecialchars($r['foto_diterima']) ?>')">
                <i class="fa-solid fa-image"></i>
                Lihat
            </button>

        <?php else: ?>

            -

        <?php endif; ?>

    </td>

</tr>

<?php endwhile; ?>

</tbody>
</table>

</div>

</div>


<div id="modalFoto" class="modal-foto" onclick="tutupFoto()">
    <span class="close-foto">&times;</span>
    <img id="fotoPreview" src="">
</div>

<script>

function lihatFoto(src){
    document.getElementById('modalFoto').style.display='flex';
    document.getElementById('fotoPreview').src=src;
}

function tutupFoto(){
    document.getElementById('modalFoto').style.display='none';
}

const searchInput = document.getElementById('searchInput');
const btnCetak = document.getElementById('btnCetak');

searchInput.addEventListener('input', function(){

    let keyword = this.value.toLowerCase();
    let rows = document.querySelectorAll('.table-list tbody tr');

    rows.forEach(function(row){
        let text = row.innerText.toLowerCase();
        row.style.display = text.includes(keyword) ? '' : 'none';
    });

    btnCetak.href =
        'cetak_riwayat_penerimaan.php?q=' +
        encodeURIComponent(this.value);

});

</script>

</body>
</html>