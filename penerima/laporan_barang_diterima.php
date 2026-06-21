<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'penerima') {
    header("Location: ../login.php");
    exit;
}

include "../config/database.php";

/* ===============================
GENERATE NOMOR LAPORAN
================================ */
$kode_laporan = "LBD-" . date("Y") . "-" . rand(100,999);
$tanggal = date("d-m-Y");

/* ===============================
    AMBIL DATA BARANG (DROPDOWN)
================================ */
$barang = mysqli_query($conn, "SELECT * FROM barang ORDER BY nama ASC");

$bidang_login = mysqli_real_escape_string($conn, $_SESSION['user']['bidang']);

$riwayat = mysqli_query($conn, "
    SELECT *
    FROM penerimaan_barang
    WHERE status IN ('Disetujui', 'Diterima')
    AND bidang='$bidang_login'
    ORDER BY id DESC
");

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Barang Diterima</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
<style>
/* ================= RESET GLOBAL ================= */
*{
    box-sizing: border-box;
}

html, body{
    width:100%;
    margin:0;
    padding:0;
    overflow-x:hidden;
}

/* ================= MAIN (SAMA SEPERTI DASHBOARD) ================= */
/* asumsi sidebar width = 260px */
.main{
    margin-left:260px;
    padding:24px 32px;
    min-height:100vh;
    background:#f5f6fa;
}


/* ================= CARD ================= */
.form-box{
    background:#fff;
    padding:24px;
    border-radius:14px;
    box-shadow:0 3px 10px rgba(0,0,0,.08);
    margin-bottom:24px;
}

/* ================= FORM ================= */
.row{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:16px;
    margin-bottom:16px;
}

.row input,
.row select{
    width:100%;
    padding:12px;
    border:1px solid #ddd;
    border-radius:8px;
}

/* ================= TABLE ================= */
.table-list{
    width:100%;
    border-collapse:collapse;
    margin-top:12px;
}

.table-list th,
.table-list td{
    padding:12px;
    border-bottom:1px solid #eee;
    text-align:center;
}

.table-list th{
    background:#f8f9fb;
    font-size:13px;
}

/* ================= BUTTON ================= */
.btn-blue{
    background:#445dfc;
    color:#fff;
    border:none;
    padding:10px 18px;
    border-radius:8px;
    cursor:pointer;
}

.btn-danger{
    background:#e74c3c;
    color:#fff;
    border:none;
    padding:10px 18px;
    border-radius:8px;
    cursor:pointer;
}

.search-form{
    display:block;
    margin-top:12px;
    margin-bottom:22px;
}

.search-box{
    position:relative;
    width:100%;
}

.search-box i{
    position:absolute;
    left:16px;
    top:15px;
    color:#9ca3af;
    font-size:18px;
    line-height:1;
}

.search-box input{
    width:100%;
    height:48px;
    padding-left:42px;
    border:1px solid #ddd;
    border-radius:10px;
    font-size:14px;
}

.search-box input:focus{
    border-color:#5fa06f;
    box-shadow:0 0 0 3px rgba(95,160,111,.12);
}

.aksi-cell{
    text-align:center;
    vertical-align:middle;
}

.btn-cetak{
    background:#4f83d1 !important;
    color:#fff !important;
    border:none;
    padding:8px 14px;
    border-radius:8px;
    cursor:pointer;
    text-decoration:none;
    font-weight:600;
    font-size:12px;

    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:5px;
}

.btn-cetak:hover{
    background:#3483ce !important;
}


.btn-print{
    background:#4f83d1 !important;
    color:#fff !important;
    border:none;
    padding:8px 14px;
    border-radius:8px;
    cursor:pointer;
    text-decoration:none;
    font-weight:600;
    font-size:12px;

    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:5px;
}


.btn-print:hover{
    background:#3483ce !important;
}
</style>
</head>

<body>

<?php include "sidebar.php"; ?>

<div class="main">

    <?php include "topbar.php"; ?>

    <h1>Laporan Barang Diterima</h1>
    <p class="subtitle">Sistem Pengelolaan Barang Milik Daerah</p>


    <!-- ================= RIWAYAT ================= -->
    <div class="form-box">
        <h3 style="margin-bottom:20px;">Riwayat Laporan Barang Diterima</h3>


    <div class="search-box">
        <i class="fas fa-search"></i>
        <input type="text"
            id="searchInput"
            placeholder="Cari No Permintaan atau Nama Barang..">
    </div>
    
        <table class="table-list" id="tableRiwayat">
            <thead>
            <tr>
                <th>No Permintaan</th>
                <th>Tanggal</th>
                <th>Bidang</th>
                <th>Barang</th>
                <th>Jumlah</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>     
            <?php while($r=mysqli_fetch_assoc($riwayat)): ?>
            <tr>
                <td><?= $r['no_permintaan'] ?></td>
                <td><?= date('d-m-Y', strtotime($r['tanggal'])) ?></td>
                <td><?= $r['bidang'] ?></td>
                <td><?= $r['nama_barang'] ?></td>
                <td><?= $r['jumlah'] ?> item</td>
                <td>
                    <span style="background:#d4f8d8;color:#1c7c32;padding:5px 12px;border-radius:20px;font-size:12px;font-weight:600;">
                        <?= $r['status'] ?>
                    </span>
                </td>

    <td class="aksi-cell">
    <?php if($r['status'] == 'Disetujui'): ?>

        <form action="proses_barang_diterima.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= $r['id'] ?>">

            <input type="file"
                    name="foto_diterima"
                    accept="image/*"
                    required
                    style="width:160px;margin-bottom:6px;">

            <button type="submit" class="btn-cetak" onclick="return confirm('Konfirmasi barang sudah diterima?')">
                <i class="fa-solid fa-check"></i>
                Diterima
            </button>
        </form>

    <?php elseif($r['status'] == 'Diterima'): ?>

        <a href="laporan_diterima_pdf.php?id=<?= $r['id'] ?>"
        target="_blank"
        class="btn-cetak">
            <i class="fa-solid fa-file-pdf"></i>
            Cetak PDF
        </a>

    <?php endif; ?>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

</div>

<script>
document.getElementById('searchInput').addEventListener('input', function() {

    let keyword = this.value.toLowerCase();
    let rows = document.querySelectorAll('#tableRiwayat tbody tr');

    rows.forEach(function(row) {

        let text = row.innerText.toLowerCase();

        if(text.includes(keyword)){
            row.style.display = '';
        }else{
            row.style.display = 'none';
        }

    });

});
</script>

</body>
</html>

