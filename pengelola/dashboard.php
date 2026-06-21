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

/* ================= DATA CARD DASHBOARD ================= */

$qTotalBarang = mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang");
$totalBarang = mysqli_fetch_assoc($qTotalBarang)['total'] ?? 0;

$qMenunggu = mysqli_query($conn, "
    SELECT COUNT(*) AS total 
    FROM penerimaan_barang 
    WHERE status='Menunggu'
");
$permintaanMenunggu = mysqli_fetch_assoc($qMenunggu)['total'] ?? 0;

$qDiterima = mysqli_query($conn, "
    SELECT COUNT(*) AS total 
    FROM penerimaan_barang 
    WHERE status='Diterima'
");
$permintaanDiterima = mysqli_fetch_assoc($qDiterima)['total'] ?? 0;

$qOpname = mysqli_query($conn, "SELECT COUNT(*) AS total FROM stok_opname");
$totalOpname = mysqli_fetch_assoc($qOpname)['total'] ?? 0;

$qBA = mysqli_query($conn, "SELECT COUNT(*) AS total FROM berita_acara");
$totalBeritaAcara = mysqli_fetch_assoc($qBA)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Dashboard Pengelola - Sistem BMD</title>

<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">

<style>
.main{
    padding:30px;
}

.dashboard-welcome{
    margin-bottom:30px;
}

.dashboard-welcome h1{
    margin:0 0 10px;
    color:#1f4c2a;
    font-size:30px;
}

.dashboard-welcome h2{
    margin:0;
    font-size:18px;
    font-weight:600;
}

.dashboard-pengelola-cards{
    margin-top:30px;
    display:grid;
    grid-template-columns:repeat(5, 1fr);
    gap:18px;
    margin-bottom:25px;
}

.dashboard-pengelola-card{
    background:#fff;
    border-radius:16px;
    padding:22px;
    height:140px;
    box-shadow:0 8px 20px rgba(0,0,0,.06);
    border-left:5px solid #2e7d32;
    display:flex;
    flex-direction:column;
    justify-content:center;
}

.dashboard-pengelola-card h2{
    margin:0;
    font-size:38px;
    font-weight:700;
    color:#1f4c2a;
}

.dashboard-pengelola-card p{
    margin-top:12px;
    color:#666;
    font-size:15px;
}

.dashboard-pengelola-card.green{border-left-color:#4CAF50;}
.dashboard-pengelola-card.orange{border-left-color:#FF9800;}
.dashboard-pengelola-card.red{border-left-color:#F44336;}
.dashboard-pengelola-card.purple{border-left-color:#9C27B0;}

.aktivitas-box{
    background:#fff;
    padding:24px;
    border-radius:16px;
    box-shadow:0 8px 20px rgba(0,0,0,.06);
}

.aktivitas-box h3{
    margin:0 0 8px;
    color:#1f4c2a;
    font-size:22px;
}

.aktivitas-desc{
    margin:0 0 18px;
    color:#666;
    font-size:15px;
    line-height:1.6;
}

.aktivitas-item{
    padding:14px 0;
    border-bottom:1px solid #eee;
}

.aktivitas-item:last-child{
    border-bottom:none;
}

.aktivitas-item strong{
    display:block;
    color:#222;
    margin-bottom:5px;
    font-size:16px;
}


.aktivitas-item small{
    color:#777;
}

.empty-aktivitas{
    color:#777;
    margin-top:15px;
}

@media(max-width:1200px){
    .dashboard-pengelola-cards{
        grid-template-columns:repeat(2, 1fr);
    }
}

@media(max-width:700px){
    .dashboard-pengelola-cards{
        grid-template-columns:1fr;
    }
}
</style>
</head>

<body>

<?php include "sidebar.php"; ?>

<div class="main">

    <?php include "topbar.php"; ?>

    <div class="dashboard-welcome">
        <h1>Selamat Datang</h1>
        <h2>Semoga aktivitas pengelolaan barang hari ini berjalan lancar 😃</h2>
    </div>

    <div class="dashboard-pengelola-cards">

        <div class="dashboard-pengelola-card">
            <h2><?= $totalBarang ?></h2>
            <p>Total Barang</p>
        </div>

        <div class="dashboard-pengelola-card green">
            <h2><?= $permintaanMenunggu ?></h2>
            <p>Permintaan Menunggu</p>
        </div>

        <div class="dashboard-pengelola-card orange">
            <h2><?= $permintaanDiterima ?></h2>
            <p>Permintaan Diterima</p>
        </div>

        <div class="dashboard-pengelola-card red">
            <h2><?= $totalOpname ?></h2>
            <p>Stok Opname</p>
        </div>

        <div class="dashboard-pengelola-card purple">
            <h2><?= $totalBeritaAcara ?></h2>
            <p>Berita Acara</p>
        </div>

    </div>

    <div class="aktivitas-box">
        <h3>Aktivitas Terbaru</h3>

        
        <?php
        $aktivitas = mysqli_query($conn, "
    SELECT judul, deskripsi, dibuat_pada
    FROM aktivitas_sistem
    ORDER BY dibuat_pada DESC
    LIMIT 5
");
        ?>

        <?php if($aktivitas && mysqli_num_rows($aktivitas) > 0): ?>
            <?php while($a = mysqli_fetch_assoc($aktivitas)): ?>
                <div class="aktivitas-item">
                    <strong><?= htmlspecialchars($a['judul']) ?></strong>
                    <p><?= htmlspecialchars($a['deskripsi']) ?></p>
                    <small><?= date('d-m-Y', strtotime($a['dibuat_pada'])) ?></small>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="empty-aktivitas">Belum ada aktivitas terbaru.</p>
        <?php endif; ?>

    </div>

</div>

</body>
</html>