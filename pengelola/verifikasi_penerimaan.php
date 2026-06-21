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

/* STATISTIK */
$menunggu = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM penerimaan_barang WHERE status='Menunggu'"));
$disetujui = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM penerimaan_barang WHERE status='Disetujui'"));
$ditolak = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM penerimaan_barang WHERE status='Ditolak'"));

/* DATA HEADER PERMINTAAN */
$data = mysqli_query($conn, "
    SELECT pb.*
    FROM penerimaan_barang pb
    ORDER BY pb.id DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Verifikasi Permintaan</title>
<link rel="stylesheet" href="../assets/css/style.css?v=2">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">

<style>
.search-box{
    display:flex;
    align-items:center;
    gap:10px;
    background:#f8fafc;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:12px 16px;
    margin:16px 0;
}
.search-box input{
    width:100%;
    border:none;
    outline:none;
    background:transparent;
    font-size:14px;
}
.stat-grid{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:18px;
    margin-bottom:25px;
}
.stat-card{
    background:#fff;
    padding:18px;
    border-radius:12px;
    box-shadow:0 2px 8px rgba(0,0,0,.05);
    display:flex;
    align-items:center;
    gap:15px;
}
.stat-icon{
    width:45px;
    height:45px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:20px;
}
.bg-wait{background:#fff4db;color:#f39c12}
.bg-ok{background:#eafaf0;color:#27ae60}
.bg-no{background:#fdecec;color:#e74c3c}
.stat-card h3{margin:0}
.stat-card small{color:#777}

.table-box{
    background:#fff;
    padding:22px;
    border-radius:14px;
    box-shadow:0 3px 10px rgba(0,0,0,.08);
}
.table-list{
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}
.table-list th,
.table-list td{
    padding:12px;
    border-bottom:1px solid #eee;
    text-align:center;
    font-size:13px;
}
.table-list th{background:#f8f9fb}

.badge{
    padding:5px 12px;
    border-radius:12px;
    font-size:12px;
    font-weight:600;
}
.badge-wait{background:#fff4db;color:#f39c12}
.badge-ok{background:#eafaf0;color:#27ae60}
.badge-no{background:#fdecec;color:#e74c3c}
.badge-secondary{background:#e5e7eb;color:#4b5563}

.aksi{
    display:flex;
    justify-content:center;
    align-items:center;
    gap:14px;
}

.aksi a,
.aksi button{
    width:38px;
    height:32px;
    border-radius:12px;
    border:none;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    text-decoration:none;
    font-size:14px;
    cursor:pointer;
}
.aksi-ok{background:#e8f5e9;color:#2e7d32}
.aksi-no{background:#ffebee;color:#c62828}
.aksi-ba{background:#f3e8ff;color:#7e22ce}

.modal-overlay{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,.45);
    z-index:9999;
    justify-content:center;
    align-items:center;
}

.modal-box{
    background:#fff;
    width:950px;
    max-width:92%;
    max-height:88vh;
    overflow-y:auto;
    border-radius:18px;
    padding:0;
    box-shadow:0 20px 50px rgba(0,0,0,.25);
}

.modal-header{
    background:#f8fafc;
    padding:22px 28px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:0;
}

.modal-header h2{
    margin:0;
    color:#1f4c2a;
    font-size:22px;
}


#isiDetailPermintaan{
    padding:26px 28px;
}

.detail-info{
    background:#eef8f0;
    border-left:5px solid #4caf6d;
    padding:18px 20px;
    border-radius:12px;
    margin-bottom:18px;
    line-height:1.8;
}

.detail-table{
    width:100%;
    border-collapse:collapse;
    margin-top:18px;
}

.detail-table th{
    background:#eef8f0;
    color:#1f4c2a;
    padding:14px;
    text-align:left;
    font-size:14px;
}

.detail-table td{
    padding:14px;
    border-bottom:1px solid #eee;
    font-size:14px;
    color:#374151;
}
.toast-error,
.toast-success{
    position:fixed;
    top:50%;
    left:50%;
    transform:translate(-50%,-50%);
    padding:18px 28px;
    border-radius:16px;
    font-weight:600;
    display:flex;
    align-items:center;
    gap:12px;
    box-shadow:0 10px 30px rgba(0,0,0,.15);
    z-index:99999;
    min-width:350px;
}
.toast-error{background:#fff1f2;color:#b91c1c}
.toast-success{background:#ecfdf5;color:#15803d}

/* FIX NOTIF KHUSUS HALAMAN VERIFIKASI */
.main{
    overflow:visible !important;
}

.topbar{
    position:relative !important;
    z-index:9999999 !important;
    overflow:visible !important;
}

.notif-wrapper{
    position:relative !important;
    z-index:10000000 !important;
}

.notif-dropdown{
    position:absolute !important;
    z-index:10000001 !important;
}

.table-box,
.stat-grid,
.stat-card{
    position:relative;
    z-index:1;
}

.modal-overlay{
    z-index:5000 !important;
}

.toast-error,
.toast-success{
    z-index:6000 !important;
}

.btn-secondary{
    background:#e5e7eb;
    color:#374151;
    border:none;
    padding:10px 18px;
    border-radius:10px;
    cursor:pointer;
    font-weight:600;
}

.btn-secondary:hover{
    background:#d1d5db;
}

.foto-bukti-box{
    margin-top:20px;
    text-align:center;
}

.foto-bukti-box h4{
    margin-bottom:12px;
}

.foto-bukti{
    width:180px;
    height:180px;
    object-fit:cover;
    border-radius:12px;
    border:1px solid #ddd;
    cursor:pointer;
}

.aksi-bukti{
    margin-top:15px;
}

.btn-bukti{
    background:#4f86d9;
    color:#fff;
    text-decoration:none;
    padding:10px 16px;
    border-radius:8px;
    display:inline-block;
    font-weight:600;
}

.btn-bukti:hover{
    background:#3f75c7;
}

.foto-modal{
    display:none;
    position:fixed;
    left:0;
    top:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,.85);
    z-index:99999;
    align-items:center;
    justify-content:center;
}

.foto-modal img{
    max-width:85%;
    max-height:85%;
    border-radius:12px;
}

.close-foto{
    position:absolute;
    top:20px;
    right:30px;
    color:white;
    font-size:40px;
    cursor:pointer;
}

.detail-actions{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-top:20px;
}

.btn-secondary,
.btn-cetak-detail{
    width:110px;
    height:40px;

    padding:0;

    border:none;
    border-radius:8px;

    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:6px;

    font-size:13px;
    font-weight:600;
    text-decoration:none;
    box-sizing:border-box;
}

.btn-secondary{
    background:#64748b;
    color:#fff;
}

.btn-secondary:hover{
    background:#475569;
}

.btn-cetak-detail{
    background:#4f83cc;
    color:#fff;
}

.btn-cetak-detail:hover{
    background:#3483ce;
}

.aksi-view{
    background:#e0f2fe;
    color:#0369a1;
    border:none;
    cursor:pointer;
    width:38px;
    height:32px;
    border-radius:12px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    font-size:14px;
}

.aksi-view:hover{
    opacity:.8;
}

</style>
</head>

<body>

<?php include "sidebar.php"; ?>

<div class="main">
<?php include "topbar.php"; ?>

<?php if(isset($_SESSION['error'])): ?>
<div class="toast-error" id="toastError">
    <i class="fa-solid fa-circle-xmark"></i>
    <span><?= $_SESSION['error']; ?></span>
</div>
<?php unset($_SESSION['error']); endif; ?>

<?php if(isset($_SESSION['success'])): ?>
<div class="toast-success" id="toastSuccess">
    <i class="fa-solid fa-circle-check"></i>
    <span><?= $_SESSION['success']; ?></span>
</div>
<?php unset($_SESSION['success']); endif; ?>

<h1>Verifikasi Permintaan</h1>
<p class="subtitle">Sistem Pengelolaan Barang Milik Daerah</p>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon bg-wait"><i class="fa-solid fa-hourglass-half"></i></div>
        <div>
            <small>Menunggu Verifikasi</small>
            <h3><?= $menunggu ?></h3>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon bg-ok"><i class="fa-solid fa-circle-check"></i></div>
        <div>
            <small>Disetujui</small>
            <h3><?= $disetujui ?></h3>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon bg-no"><i class="fa-solid fa-circle-xmark"></i></div>
        <div>
            <small>Ditolak</small>
            <h3><?= $ditolak ?></h3>
        </div>
    </div>
</div>

<div class="table-box">
    <h3>Daftar Permintaan Barang</h3>

    <div class="search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="searchPermintaan" placeholder="Cari no permintaan, bidang, status...">
    </div>

    <table class="table-list">
        <thead>
            <tr>
                <th>No. Permintaan</th>
                <th>Tanggal</th>
                <th>Bidang</th>
                <th>Total Barang</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
        <?php if(mysqli_num_rows($data) > 0): ?>
            <?php while($r = mysqli_fetch_assoc($data)): ?>

                <?php
                $idP = $r['id'];

                $qTotal = mysqli_query($conn, "
                    SELECT COUNT(*) AS total
                    FROM penerimaan_barang_detail
                    WHERE id_permintaan='$idP'
                ");
                $totalDetail = mysqli_fetch_assoc($qTotal)['total'];

                if ($totalDetail == 0) {
                    $totalDetail = 1;
                }
                ?>

<tr>
    <td><?= htmlspecialchars($r['no_permintaan']) ?></td>
    <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
    <td><?= htmlspecialchars($r['bidang']) ?></td>
    <td><?= $totalDetail ?> barang</td>

    <td>
        <?php if($r['status']=='Menunggu'): ?>
            <span class="badge badge-wait">Menunggu</span>
        <?php elseif($r['status']=='Disetujui'): ?>
            <span class="badge badge-ok">Disetujui</span>
        <?php elseif($r['status']=='Ditolak'): ?>
            <span class="badge badge-no">Ditolak</span>
        <?php else: ?>
            <span class="badge badge-secondary"><?= htmlspecialchars($r['status']) ?></span>
        <?php endif; ?>
    </td>

    <td>
        <div class="aksi">
            <button type="button"
                    class="aksi-view"
                    onclick="openDetailPermintaan(<?= $r['id'] ?>)">
                <i class="fa-regular fa-eye"></i>
            </button>

            <?php if($r['status']=='Menunggu' && $_SESSION['user']['role'] == 'sekretaris'): ?>
                <a href="aksi_penerimaan.php?id=<?= $r['id'] ?>&aksi=setujui" class="aksi-ok" title="Setujui">
                    <i class="fa-solid fa-check"></i>
                </a>

                <a href="tolak_penerimaan.php?id=<?= $r['id'] ?>" class="aksi-no" title="Tolak">
                    <i class="fa-solid fa-xmark"></i>
                </a>
            <?php elseif($r['status']=='Disetujui'): ?>
                <a href="cetak_ba_penyerahan.php?id_permintaan=<?= $r['id'] ?>" class="aksi-ba" title="Cetak Berita Acara">
                    <i class="fa-solid fa-file-lines"></i>
                </a>
            <?php endif; ?>
        </div>
    </td>
</tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6" style="text-align:center; color:#777;">
                    Belum ada data permintaan barang.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

</div>
<!-- MODAL DETAIL PERMINTAAN -->
<div class="modal-overlay" id="modalDetailPermintaan">
    <div class="modal-box">
        <div class="modal-header">
            <h2>Detail Permintaan Barang</h2>
        </div>

        <div id="isiDetailPermintaan">
            Loading...
        </div>
    </div>
</div>

</div>

<!-- MODAL FOTO BUKTI -->
<div id="fotoModal" class="foto-modal" onclick="closeFotoModal()">
    <span class="close-foto">&times;</span>
    <img id="fotoPreview" src="">
</div>


<script>
document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('click', function(e){
        if(e.target === this){
            this.style.display = 'none';
        }
    });
});

setTimeout(function(){
    let error = document.getElementById('toastError');
    if(error){ error.remove(); }

    let success = document.getElementById('toastSuccess');
    if(success){ success.remove(); }
},2500);

document.addEventListener('DOMContentLoaded', function(){
    const searchInput = document.getElementById('searchPermintaan');
    const tableRows = document.querySelectorAll('.table-list tbody tr');

    if(searchInput){
        searchInput.addEventListener('input', function(){
            const keyword = this.value.toLowerCase();

            tableRows.forEach(function(row){
                const rowText = row.textContent.toLowerCase();
                row.style.display = rowText.includes(keyword) ? '' : 'none';
            });
        });
    }
});

function openDetailPermintaan(id){
    const modal = document.getElementById('modalDetailPermintaan');
    const isi = document.getElementById('isiDetailPermintaan');

    modal.style.display = 'flex';
    isi.innerHTML = '<p style="text-align:center;">Memuat detail...</p>';

    fetch('penerimaan_detail.php?id=' + id)
        .then(response => response.text())
        .then(data => {
            isi.innerHTML = data;
        })
        .catch(error => {
            isi.innerHTML = '<p style="color:red;">Gagal memuat detail.</p>';
        });
}

function closeDetailPermintaan(){
    document.getElementById('modalDetailPermintaan').style.display = 'none';
}

function openFotoModal(src){
    document.getElementById('fotoModal').style.display = 'flex';
    document.getElementById('fotoPreview').src = src;
}

function closeFotoModal(){
    document.getElementById('fotoModal').style.display = 'none';
}
</script>
</body>
</html>