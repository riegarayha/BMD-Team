<?php 
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'penerima') {
    header("Location: ../login.php");
    exit;
}

include "../config/database.php";

/* =======================
    DATA STATISTIK
======================= */
$qTotal = mysqli_query($conn, "
    SELECT COUNT(*) total 
    FROM penerimaan_barang
");
$totalPermintaan = mysqli_fetch_assoc($qTotal)['total'];

$qMenunggu = mysqli_query($conn, "
    SELECT COUNT(*) total 
    FROM penerimaan_barang 
    WHERE TRIM(status) = 'Menunggu'
");
$menunggu = mysqli_fetch_assoc($qMenunggu)['total'];

$qDisetujui = mysqli_query($conn, "
    SELECT COUNT(*) total 
    FROM penerimaan_barang 
    WHERE TRIM(status) = 'Disetujui'
");
$disetujui = mysqli_fetch_assoc($qDisetujui)['total'];

$qDiterima = mysqli_query($conn, "
    SELECT COUNT(*) total 
    FROM penerimaan_barang 
    WHERE TRIM(status) = 'Diterima'
");
$diterima = mysqli_fetch_assoc($qDiterima)['total'];

/* =======================
    RIWAYAT TERBARU
======================= */
$data = mysqli_query($conn, "
    SELECT * FROM penerimaan_barang
    ORDER BY tanggal DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Dashboard Penerima - Sistem BMD</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>

/* ================= js auto ilang ================= */
.toast-success{
    position:fixed;
    top:50%;
    left:50%;
    transform:translate(-50%, -50%);
    
    background:#ffffff;
    color:#2e7d32;

    padding:20px 30px;
    border-radius:18px;

    font-size:16px;
    font-weight:600;

    display:flex;
    align-items:center;
    gap:12px;

    box-shadow:0 15px 40px rgba(0,0,0,.15);

    z-index:9999;
}


*{
    box-sizing:border-box;
}

html, body{
    margin:0;
    padding:0;
    width:100%;
    overflow-x:hidden;
    font-family:"Segoe UI", sans-serif;
}

/* ================= MAIN PENERIMA ================= */
.main{
    margin-left:260px;
    padding:32px 46px;
    min-height:100vh;
    background:linear-gradient(180deg, #eef6ff 0%, #f7fbff 100%);
}

.stat-cards{
    display:grid;
    grid-template-columns:repeat(3, 1fr);
    gap:20px;
    margin-bottom:28px;
    width:100%;
}

.table-box{
    width:100%;
    background:#fff;
    padding:30px;
    border-radius:20px;
    box-shadow:0 10px 25px rgba(0,0,0,.06);
}

.main > .topbar,
.main > .page-title,
.main > .stat-cards,
.main > .content-grid{
    width:100%;
    max-width:none;
}

/* ================= TITLE ================= */
.page-title{
    margin-bottom:26px;
}

.page-title h1{
    margin:0;
    font-size:30px;
    color:#1d3557;
}

.page-title p{
    margin-top:6px;
    color:#6c757d;
}

/* ================= STAT CARD ================= */
.stat-cards{
    display:grid;
    grid-template-columns:repeat(3, 1fr);
    gap:20px;
    margin-bottom:28px;
}

.stat-card{
    background:#fff;
    border-radius:18px;
    padding:24px;
    min-height:130px;

    display:flex;
    align-items:center;
    justify-content:space-between;

    border-left:6px solid #2e7d32;

}

.stat-card h2{
    margin:8px 0 0;
    font-size:34px;
    color:#1d3557;
}

.stat-card small{
    color:#6c757d;
    font-weight:600;
    font-size:14px;
}


.icon-box{
    width:52px;
    height:52px;
    border-radius:16px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:24px;
}

.bg-total{background:#e8f5e9;color:#2e7d32}
.bg-warning{background:#fff3cd;color:#b7791f}
.bg-success{background:#e6fffa;color:#0f766e}
.bg-diterima{background:#e8f7ee;color:#15803d}

/* ================= CONTENT GRID ================= */
.content-grid{
    width:100%;
    display:block;
}

.table-box{
    width:100%;
}

.table-box{
    background:#fff;
    padding:26px;
    border-radius:20px;
    box-shadow:0 10px 25px rgba(0,0,0,.06);
}

.table-box h3{
    margin:0 0 20px;
    color:#1f4c2a;
    font-size:22px;
}

.table{
    width:100%;
    border-collapse:separate;
    border-spacing:0 10px;
}

.table thead th{
    background:#eef6ef;
    padding:15px 16px;
    font-size:14px;
    text-align:left;
    color:#1f4c2a;
    font-weight:700;
}

.table thead th:first-child{
    border-radius:14px 0 0 14px;
}

.table thead th:last-child{
    border-radius:0 14px 14px 0;
}

.table tbody tr{
    background:#fff;
    box-shadow:0 4px 12px rgba(0,0,0,.04);
}

.table td{
    padding:16px;
    border-bottom:1px solid #f1f1f1;
    font-size:14px;
    color:#1f2937;
    vertical-align:middle;
}

.table tbody tr:hover{
    background:#f8fbf8;
}

.badge{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    min-width:90px;
    padding:7px 13px;
    border-radius:30px;
    font-size:12px;
    font-weight:700;
}

.badge-warning{
    background:#fff8e1;
    color:#b7791f;
}

.badge-success{
    background:#dcfce7;
    color:#15803d;
}

.badge-danger{
    background:#fee2e2;
    color:#b91c1c;
}

.badge-diterima{
    background:#dbeafe;
    color:#1d4ed8;
}

.badge-secondary{
    background:#f3f4f6;
    color:#4b5563;
}

/* ================= AKSI ================= */
.btn-detail{
    text-decoration:none;
    background:#DFF5E1;
    color:#fff;
    padding:7px 14px;
    border-radius:10px;
    font-size:13px;
    font-weight:600;
}

.btn-detail:hover{
    background:#174fc2;
}

/* ================= NOTIF ================= */
.notif-item{
    padding:14px;
    border-radius:14px;
    background:#f1f7ff;
    margin-bottom:12px;
    color:#1d3557;
    font-size:14px;
    line-height:1.5;
}

.notif-item.success{
    background:#e8f7ee;
    color:#166534;
}

.notif-item.warning{
    background:#fff8e1;
    color:#856404;
}

/* ================= RESPONSIVE ================= */
@media(max-width:1100px){
    .stat-cards{
        grid-template-columns:repeat(2,1fr);
    }

    .content-grid{
        grid-template-columns:1fr;
    }

    .topbar-card{
        min-width:100%;
    }

}


</style>
</head>

<body>

<?php include "sidebar.php"; ?>

<div class="main">

    <?php include "topbar.php"; ?>




    <?php if(isset($_SESSION['success'])): ?>
<div class="toast-success" id="toastSuccess">
    <i class="fa-solid fa-circle-check"></i>
    <?= $_SESSION['success']; ?>
</div>
<?php unset($_SESSION['success']); ?>
<?php endif; ?>

    <div class="page-title">

    <!-- STAT -->
<div class="stat-cards">

    <div class="stat-card card-total">
        <div>
            <small>Total Permintaan</small>
            <h2><?= $totalPermintaan ?></h2>
        </div>
        <div class="icon-box bg-total">
            <i class="fa-solid fa-file-signature"></i>
        </div>
    </div>

    <div class="stat-card card-menunggu">
        <div>
            <small>Menunggu</small>
            <h2><?= $menunggu ?></h2>
        </div>
        <div class="icon-box bg-warning">
            <i class="fa-solid fa-hourglass-half"></i>
        </div>
    </div>

    <div class="stat-card card-disetujui">
        <div>
            <small>Disetujui</small>
            <h2><?= $disetujui ?></h2>
        </div>
        <div class="icon-box bg-success">
            <i class="fa-solid fa-circle-check"></i>
        </div>
    </div>

</div>

    <div class="content-grid">

        <!-- RIWAYAT -->
        <div class="table-box">
            <h3>Riwayat Permintaan Terbaru</h3>

            <table class="table">
                <thead>
                    <tr>
                        <th>No Permintaan</th>
                        <th>Tanggal</th>
                        <th>Bidang</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(mysqli_num_rows($data) > 0): ?>
                    <?php while($d = mysqli_fetch_assoc($data)): ?>
                        <tr>
                            <td><?= $d['no_permintaan'] ?></td>
                            <td><?= date('d/m/Y', strtotime($d['tanggal'])) ?></td>
                            <td><?= $d['bidang'] ?></td>
                            <td>
    <?php if($d['status']=="Menunggu"): ?>
        <span class="badge badge-warning">Menunggu</span>

    <?php elseif($d['status']=="Disetujui"): ?>
        <span class="badge badge-success">Disetujui</span>

    <?php elseif($d['status']=="Ditolak"): ?>
        <span class="badge badge-danger">Ditolak</span>

    <?php elseif($d['status']=="Diterima"): ?>
        <span class="badge badge-diterima">Diterima</span>
    
        <?php elseif($d['status']=="Dibatalkan"): ?>
    <span class="badge badge-secondary">Dibatalkan</span>
    <?php endif; ?>
</td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align:center; color:#777;">
                            Belum ada data permintaan barang.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>


</div>

<script>
setTimeout(() => {

    const toast = document.getElementById('toastSuccess');

    if(toast){

        toast.style.opacity = '0';
        toast.style.transform = 'translateX(30px)';
        toast.style.transition = '0.3s';

        setTimeout(() => {
            toast.remove();
        }, 300);

    }

}, 2000);
</script>
</body>
</html>