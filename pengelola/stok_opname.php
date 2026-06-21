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

$today = date("Y-m-d");
$filter_lokasi = $_GET['lokasi'] ?? '';
$filter_kategori = $_GET['kategori'] ?? '';

$where = [];

if ($filter_lokasi != '') {
    $lokasi = mysqli_real_escape_string($conn, $filter_lokasi);
    $where[] = "lokasi = '$lokasi'";
}

if ($filter_kategori != '') {
    $kategori = mysqli_real_escape_string($conn, $filter_kategori);
    $where[] = "kategori = '$kategori'";
}

$sql = "SELECT * FROM barang";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY nama ASC";

$barang = mysqli_query($conn, $sql);
$total_barang = mysqli_num_rows($barang);

$riwayat = mysqli_query($conn, "
    SELECT * FROM stok_opname
    ORDER BY id_opname DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Stok Opname - Sistem BMD</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">

<style>
.opname-stats{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:16px;
    margin-bottom:24px;
}

.opname-card{
    background:#fff;
    padding:18px;
    border-radius:12px;
    box-shadow:0 2px 8px rgba(0,0,0,.05);
}

.bg-sesuai{background:#eafaf0;color:#1c7c32}
.bg-kurang{background:#fdecec;color:#c0392b}
.bg-lebih{background:#fff3e0;color:#e67e22}

.opname-box,
.riwayat-card{
    background:#fff;
    padding:24px;
    border-radius:14px;
    box-shadow:0 3px 10px rgba(0,0,0,.08);
    margin-bottom:30px;
}

.filter-opname{
    display:flex;
    align-items:center;
    gap:35px;
    width:100%;
    flex-wrap:wrap;
    margin-bottom:22px;
}

.filter-opname select{
    height:46px;
    padding:0 42px 0 14px;
    border:1px solid #d1d5db;
    border-radius:12px;
    min-width:220px;
    font-size:14px;
    background:#fff;
    color:#111827;
    outline:none;
}

.filter-opname select:focus{
    border-color:#2f855a;
    box-shadow:0 0 0 3px rgba(47,133,90,.15);
}

.filter-action{
    display:flex;
    align-items:center;
    gap:80px;
    flex-wrap:nowrap;
    margin-left:0;
}

.btn-filter,
#btnReset{
    height:46px;
    min-width:110px;
    padding:0 22px;
    font-size:14px;
    font-weight:600;
    border:none;
    border-radius:12px;
    cursor:pointer;

    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
}

.btn-filter{
    background:linear-gradient(135deg,#67b26f,#2f855a);
    color:#fff;
    box-shadow:0 8px 18px rgba(47,133,90,.22);
}

#btnReset{
    background:linear-gradient(135deg,#ef6b64,#c94f47);
    color:#fff;
    box-shadow:0 8px 18px rgba(201,79,71,.22);
}

.btn-filter:hover,
#btnReset:hover{
    transform:translateY(-1px);
}

.opname-form{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:16px;
    margin-bottom:20px;
}

.opname-form label{
    display:block;
    margin-bottom:6px;
    font-size:14px;
    font-weight:600;
    color:#111827;
}

.opname-form input{
    width:100%;
    height:46px;
    padding:0 12px;
    border:1px solid #ddd;
    border-radius:8px;
    box-sizing:border-box;
}

.opname-table,
.riwayat-table{
    width:100%;
    border-collapse:collapse;
}

.opname-table th,
.riwayat-table th{
    background:#f8f9fb;
    padding:12px;
    text-align:left;
    font-size:13px;
}

.opname-table td,
.riwayat-table td{
    padding:12px;
    border-bottom:1px solid #eee;
}

.opname-table input{
    width:90px;
    padding:8px;
    border:1px solid #ddd;
    border-radius:6px;
}

.status{
    font-weight:600;
}

.status.ok{color:#27ae60}
.status.kurang{color:#e74c3c}
.status.lebih{color:#f39c12}

.note-box{
    margin-top:18px;
    background:#eef5ff;
    border:1px solid #cfe0ff;
    border-radius:10px;
    padding:16px;
    font-size:13px;
}

.opname-actions{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    margin-top:20px;
}

.btn-save{
    height:46px;
    border:none;
    border-radius:14px;
    padding:0 24px;
    background:#2e7d32;
    color:#fff;
    font-weight:700;
    cursor:pointer;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    box-sizing:border-box;
}

.riwayat-card h2{
    margin-top:20px;
    margin-bottom:24px;
    padding-top:10px;
    color:#111827;
    font-size:20px;
    font-weight:800;
}

.search-riwayat-box{
    width:320px;
    height:44px;
    margin-bottom:18px;
    border:1px solid #d1d5db;
    border-radius:14px;
    display:flex;
    align-items:center;
    padding:0 14px;
    background:#fff;
    box-sizing:border-box;
}

.search-riwayat-box i{
    color:#6b7280;
    margin-right:10px;
}

.search-riwayat-box input{
    border:none;
    outline:none;
    width:100%;
    font-size:14px;
    background:transparent;
}

.toast-notif{
    position:fixed;
    bottom:20px;
    right:20px;
    padding:12px 20px;
    border-radius:8px;
    color:white;
    font-weight:bold;
    z-index:9999;
}

.toast-success{background:#27ae60}
.toast-error{background:#e74c3c}

.loading-overlay{
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,.5);
    display:none;
    justify-content:center;
    align-items:center;
    z-index:10000;
}

.loading-spinner{
    background:white;
    padding:20px;
    border-radius:10px;
    font-size:18px;
}

/* MODAL DETAIL */
.modal-detail{
    display:none;
    position:fixed;
    z-index:9999;
    left:0;
    top:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,.45);
    padding:40px 20px;
    overflow:auto;
    box-sizing:border-box;
}

.modal-content-detail{
    background:#fff;
    max-width:1000px;
    margin:0 auto;
    border-radius:14px;
    box-shadow:0 8px 25px rgba(0,0,0,.2);
    overflow:hidden;
}

.modal-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:15px;
    padding:18px 22px;
    border-bottom:1px solid #eee;
    background:#f8f9fb;
}

.modal-header h3{
    margin:0;
    color:#1f4c2a;
}

.modal-close{
    font-size:28px;
    font-weight:bold;
    cursor:pointer;
    color:#555;
    line-height:1;
}

.modal-close:hover{
    color:#000;
}

#isiDetail{
    padding:22px;
}

.btn-detail{
    width:35px;
    height:32px;
    border:none;
    border-radius:10px;
    background:#dbeafe;
    color:#1d4ed8;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    font-size:16px;
    transition:.2s;
}

.btn-detail:hover{
    background:#bfdbfe;
}

.pdf-footer{
    display:flex;
    justify-content:flex-end;
    padding:20px 25px;
    border-top:1px solid #eee;
    background:#fafafa;
}

.btn-print{
    background:#e74c3c;
    color:#fff;
    border:none;
    padding:11px 20px;
    border-radius:8px;
    cursor:pointer;
    font-weight:600;
    font-size:14px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
}

.btn-print:hover{
    background:#c0392b;
}

.ttd-box{
    margin:30px 22px 35px auto;
    width:260px;
    text-align:center;
}

.main{
    overflow:visible !important;
}

.topbar{
    position:relative !important;
    z-index:999999 !important;
    overflow:visible !important;
}

.notif-wrapper{
    position:relative !important;
    z-index:1000000 !important;
}

.notif-dropdown{
    position:absolute !important;
    z-index:1000001 !important;
}

@media screen{
    #kopPrint,
    .judul-cetak,
    .tanggal-cetak{
        display:none;
    }
}

@media print{
    @page{
        size:A4 portrait;
        margin:15mm;
    }

    body,
    body *{
        font-family:"Times New Roman", Times, serif !important;
    }

    body *{
        visibility:hidden;
    }

    #areaCetakOpname,
    #areaCetakOpname *{
        visibility:visible;
    }

    #areaCetakOpname{
        position:absolute;
        left:0;
        top:0;
        width:100%;
        background:#fff;
        color:#000;
    }

    #kopPrint,
    .judul-cetak,
    .tanggal-cetak{
        display:block !important;
    }

    .kop-surat{
        display:flex !important;
        align-items:center !important;
        justify-content:flex-start !important;
        gap:28px !important;
        margin-bottom:10px !important;
    }

    .logo-kop{
        width:120px !important;
        height:120px !important;
        object-fit:contain !important;
        flex-shrink:0 !important;
    }

    .kop-text{
        flex:1 !important;
        text-align:center !important;
        margin-left:-120px !important;
    }

    .kop-text h4{
        margin:0 !important;
        font-size:18px !important;
        font-weight:bold !important;
    }

    .kop-text h2{
        margin:4px 0 !important;
        font-size:30px !important;
        font-weight:bold !important;
    }

    .kop-text p{
        margin:0 !important;
        font-size:13px !important;
    }

    .garis-kop{
        border-top:3px solid #000 !important;
        margin-top:8px !important;
        margin-bottom:20px !important;
    }

    .judul-cetak{
        text-align:center !important;
        font-size:20px !important;
        font-weight:bold !important;
        margin:10px 0 4px !important;
        text-transform:uppercase;
    }

    .tanggal-cetak{
        text-align:center !important;
        font-size:13px !important;
        margin-bottom:18px !important;
    }

    .detail-info{
        display:none !important;
    }

    table{
        width:100% !important;
        border-collapse:collapse !important;
    }

    th{
        background:#fff !important;
        color:#000 !important;
        font-size:12px !important;
        font-weight:bold !important;
    }

    th, td{
        border:1px solid #000 !important;
        color:#000 !important;
        padding:7px !important;
        font-size:12px !important;
    }

    .badge-green,
    .badge-red,
    .badge-orange,
    .status,
    .status.ok,
    .status.kurang,
    .status.lebih{
        color:#000 !important;
        background:none !important;
        font-weight:normal !important;
        padding:0 !important;
        border-radius:0 !important;
    }

    .ttd-box{
        margin-top:60px !important;
        width:280px !important;
        text-align:center !important;
        margin-left:auto !important;
        margin-right:0 !important;
        color:#000 !important;
    }

    .sidebar,
    .topbar,
    .modal-header,
    .pdf-footer,
    .modal-close{
        display:none !important;
    }

    .modal-detail,
    .modal-content-detail{
        position:static !important;
        display:block !important;
        background:#fff !important;
        box-shadow:none !important;
        border-radius:0 !important;
        padding:0 !important;
        margin:0 !important;
        width:100% !important;
        max-width:none !important;
        overflow:visible !important;
    }

    #isiDetail{
        padding:0 !important;
    }
}

.filter-opname{
    display:flex !important;
    align-items:center !important;
    gap:12px !important;
    flex-wrap:nowrap !important;
}

.filter-opname select{
    width:220px !important;
    height:46px !important;
    flex:0 0 220px !important;
}

.filter-opname .btn-filter,
.filter-opname #btnReset{
    width:auto !important;
    height:40px !important;
    min-width:90px !important;
    flex:0 0 auto !important;
    margin:0 !important;
}

#tanggalOpname{
    cursor:pointer;
    position:relative;
}

#tanggalOpname::-webkit-calendar-picker-indicator{
    cursor:pointer;
    opacity:1;
    display:block;
}

</style>
</head>

<body>

<?php include "sidebar.php"; ?>

<div class="main">

    <?php include "topbar.php"; ?>

    <h1>Stok Opname</h1>
    <p class="subtitle">Sistem Pengelolaan Barang Milik Daerah</p>

    <div class="opname-stats">
        <div class="opname-card">
            <small>Total Barang</small>
            <h2><?= $total_barang ?></h2>
        </div>
        <div class="opname-card bg-sesuai">
            <small>Sesuai</small>
            <h2 id="cSesuai">0</h2>
        </div>
        <div class="opname-card bg-kurang">
            <small>Kurang</small>
            <h2 id="cKurang">0</h2>
        </div>
        <div class="opname-card bg-lebih">
            <small>Lebih</small>
            <h2 id="cLebih">0</h2>
        </div>
    </div>

    <div class="opname-box">

        <form method="GET" class="filter-opname">
            <select name="lokasi">
                <option value="">Semua Lokasi</option>
                <option value="Kantor Induk" <?= ($filter_lokasi == 'Kantor Induk') ? 'selected' : '' ?>>Kantor Induk</option>
                <option value="UPTD" <?= ($filter_lokasi == 'UPTD') ? 'selected' : '' ?>>UPTD</option>
            </select>

            <select name="kategori">
                <option value="">Semua Kategori</option>
                <option value="Furnitur" <?= ($filter_kategori == 'Furnitur') ? 'selected' : '' ?>>Furnitur</option>
                <option value="Elektronik dan Mesin" <?= ($filter_kategori == 'Elektronik dan Mesin') ? 'selected' : '' ?>>Elektronik dan Mesin</option>
                <option value="Komputer dan Periferal" <?= ($filter_kategori == 'Komputer dan Periferal') ? 'selected' : '' ?>>Komputer dan Periferal</option>
                <option value="Kendaraan" <?= ($filter_kategori == 'Kendaraan') ? 'selected' : '' ?>>Kendaraan</option>
                <option value="Gedung dan Bangunan" <?= ($filter_kategori == 'Gedung dan Bangunan') ? 'selected' : '' ?>>Gedung dan Bangunan</option>
                <option value="Jaringan dan Telekomunikasi" <?= ($filter_kategori == 'Jaringan dan Telekomunikasi') ? 'selected' : '' ?>>Jaringan dan Telekomunikasi</option>
                <option value="Kebersihan" <?= ($filter_kategori == 'Kebersihan') ? 'selected' : '' ?>>Kebersihan</option>
                <option value="Perlengkapan Ruangan" <?= ($filter_kategori == 'Perlengkapan Ruangan') ? 'selected' : '' ?>>Perlengkapan Ruangan</option>
                <option value="ATK" <?= ($filter_kategori == 'ATK') ? 'selected' : '' ?>>ATK</option>
            </select>

    <div class="filter-action">

        <button type="submit" class="btn-filter">
            Tampilkan
        </button>

        <button type="button" id="btnReset">
            <i class="fa-solid fa-rotate-left"></i>
                Reset
        </button>
    </div>
        </form>

        <form id="formOpname">

            <div class="opname-form">
                <div>
                <label>Tanggal Opname</label>

                <input
                    type="date"
                    id="tanggalOpname"
                    name="tanggal_opname"
                    value="<?= date('Y-m-d') ?>"
                    onclick="bukaKalender(this)"
                    required
                >
            </div>

                <div>
                    <label>Petugas Opname</label>
                    <input type="text" name="petugas_opname" id="petugasOpname" placeholder="Masukkan nama petugas" required>
                </div>
            </div>

            <table class="opname-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Lokasi</th>
                        <th>Stok Sistem</th>
                        <th>Stok Fisik</th>
                        <th>Selisih</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>

                <tbody id="tableBody">
                    <?php if(mysqli_num_rows($barang) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while($b = mysqli_fetch_assoc($barang)): ?>
                            <tr data-id="<?= $b['id'] ?>">
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($b['kode']) ?></td>
                                <td><?= htmlspecialchars($b['nama']) ?></td>
                                <td><?= htmlspecialchars($b['kategori']) ?></td>
                                <td><?= htmlspecialchars($b['lokasi']) ?></td>
                                <td>
                                    <span class="sistem"><?= htmlspecialchars($b['stok']) ?></span>
                                    <input type="hidden" class="id-barang" value="<?= $b['id'] ?>">
                                </td>
                                <td>
                                    <input type="number" class="stokFisik" min="0" value="<?= $b['stok'] ?>" oninput="hitungStatus()">
                                </td>
                                <td class="selisih">0</td>
                                <td class="status ok">Sesuai</td>
                                <td>
                                    <input type="text" class="keterangan" placeholder="Opsional">
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" style="text-align:center;color:#777;">
                                Tidak ada barang sesuai filter yang dipilih.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="note-box">
                Pilih lokasi dan kategori terlebih dahulu agar stok opname lebih mudah dicek berdasarkan kelompok barang.
            </div>

            <div class="opname-actions">
                <span>Total barang dicek: <strong><?= $total_barang ?></strong></span>
                <button type="submit" class="btn-save" id="btnSimpan">
                    <i class="fa-solid fa-save"></i>
                    Simpan Opname
                </button>
            </div>

        </form>
    </div>

    <div class="riwayat-card">
        <h2>Riwayat Stok Opname</h2>

        <div class="search-riwayat-box">
            <i class="fa-solid fa-search"></i>
            <input type="text" id="searchPetugas" placeholder="Cari petugas opname...">
        </div>

        <table class="riwayat-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal Opname</th>
                    <th>Petugas</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                <?php if(mysqli_num_rows($riwayat) > 0): ?>
                    <?php $no = 1; ?>
                    <?php while($r = mysqli_fetch_assoc($riwayat)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= date('d-m-Y', strtotime($r['tanggal_opname'])) ?></td>
                            <td><?= htmlspecialchars($r['petugas_opname'] ?? '-') ?></td>
                            <td>
                                <button type="button"
                                        class="btn-detail"
                                        onclick="lihatDetail(
                                            <?= (int)$r['id_opname'] ?>,
                                            '<?= htmlspecialchars($r['petugas_opname'] ?? '', ENT_QUOTES) ?>',
                                            '<?= date('d-m-Y', strtotime($r['tanggal_opname'])) ?>'
                                        )">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align:center;color:#777;">
                            Belum ada riwayat stok opname.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- MODAL DETAIL -->
<div id="modalDetail" class="modal-detail">
    <div class="modal-content-detail">

        <div class="modal-header">
            <h3>Detail Hasil Opname</h3>
            <span class="modal-close" onclick="tutupDetail()">&times;</span>
        </div>

        <div id="areaCetakOpname">
            <div id="kopPrint">
                <?php include 'kop_surat.php'; ?>
            </div>

            <h2 class="judul-cetak">STOK OPNAME</h2>
            <div class="tanggal-cetak">Tanggal: <span id="tanggalCetakText"></span></div>

            <div id="isiDetail">
                Loading...
            </div>

            <div class="ttd-box">
                <p>Petugas Opname</p>
                <br><br><br>
                <strong id="ttdPetugas"></strong>
            </div>
        </div>

        <div class="pdf-footer">
            <button type="button" class="btn-print" onclick="cetakDetailOpname()">
                <i class="fa-solid fa-file-pdf"></i>
                Cetak PDF
            </button>
        </div>

    </div>
</div>

<!-- LOADING OVERLAY -->
<div id="loadingOverlay" class="loading-overlay">
    <div class="loading-spinner">⏳ Menyimpan data...</div>
</div>

<script>
let petugasCetak = "";
let tanggalCetak = "";

function lihatDetail(id, petugas, tanggal){
    petugasCetak = petugas || "";
    tanggalCetak = tanggal || "";

    document.getElementById("modalDetail").style.display = "block";
    document.getElementById("isiDetail").innerHTML = "Loading...";
    document.getElementById("tanggalCetakText").innerText = tanggalCetak;

    fetch("get_detail_opname.php?id=" + id)
    .then(res => res.text())
    .then(data => {
        document.getElementById("isiDetail").innerHTML = data;

        let ttdPetugas = document.getElementById("ttdPetugas");
        if(ttdPetugas){
            ttdPetugas.innerText = petugasCetak;
        }
    })
    .catch(error => {
        console.error(error);
        document.getElementById("isiDetail").innerHTML = "Gagal memuat detail opname.";
    });
}

function tutupDetail(){
    document.getElementById("modalDetail").style.display = "none";
}

window.addEventListener("click", function(e){
    let modal = document.getElementById("modalDetail");
    if(e.target === modal){
        tutupDetail();
    }
});

function cetakDetailOpname(){
    window.print();
}

function hitungStatus(){
    let sesuai = 0;
    let kurang = 0;
    let lebih = 0;

    document.querySelectorAll("#tableBody tr").forEach(row => {
        let sistemEl = row.querySelector(".sistem");
        let fisikEl = row.querySelector(".stokFisik");
        let selisihEl = row.querySelector(".selisih");
        let statusEl = row.querySelector(".status");

        if(!sistemEl || !fisikEl || !selisihEl || !statusEl){
            return;
        }

        let sistem = parseInt(sistemEl.innerText) || 0;
        let fisik = parseInt(fisikEl.value) || 0;
        let selisih = fisik - sistem;

        selisihEl.innerText = selisih;

        if(selisih === 0){
            statusEl.className = "status ok";
            statusEl.innerHTML = "✔ Sesuai";
            sesuai++;
        }else if(selisih < 0){
            statusEl.className = "status kurang";
            statusEl.innerHTML = "⛔ Kurang (" + selisih + ")";
            kurang++;
        }else{
            statusEl.className = "status lebih";
            statusEl.innerHTML = "⚠ Lebih (+" + selisih + ")";
            lebih++;
        }
    });

    document.getElementById("cSesuai").innerText = sesuai;
    document.getElementById("cKurang").innerText = kurang;
    document.getElementById("cLebih").innerText = lebih;
}

function showToast(message, type = "success"){
    let toast = document.createElement("div");
    toast.className = "toast-notif toast-" + type;
    toast.innerText = message;
    document.body.appendChild(toast);

    setTimeout(() => {
        toast.remove();
    }, 3000);
}

document.querySelectorAll(".stokFisik").forEach(input => {
    input.addEventListener("input", hitungStatus);
    input.addEventListener("change", hitungStatus);
});

hitungStatus();

const tanggalInput = document.getElementById("tanggalOpname");

if(tanggalInput){
    tanggalInput.addEventListener("click", function(){
        if(this.showPicker){
            this.showPicker();
        }
    });
}

document.getElementById("formOpname").addEventListener("submit", async function(e){
    e.preventDefault();

    let tanggal = document.getElementById("tanggalOpname").value;
    let petugas = document.getElementById("petugasOpname").value.trim();

    if(!tanggal || !petugas){
        showToast("Tanggal dan petugas wajib diisi!", "error");
        return;
    }

    let dataBarang = [];

    document.querySelectorAll("#tableBody tr").forEach(row => {
        let stokFisikEl = row.querySelector(".stokFisik");
        let ketEl = row.querySelector(".keterangan");
        let idBarang = row.getAttribute("data-id");

        if(!idBarang || !stokFisikEl){
            return;
        }

        dataBarang.push({
            id_barang: idBarang,
            stok_fisik: parseInt(stokFisikEl.value) || 0,
            keterangan: ketEl ? ketEl.value : ""
        });
    });

    if(dataBarang.length === 0){
        showToast("Tidak ada data barang untuk disimpan!", "error");
        return;
    }

    let postData = {
        tanggal_opname: tanggal,
        petugas_opname: petugas,
        data_barang: dataBarang
};

    document.getElementById("loadingOverlay").style.display = "flex";
    document.getElementById("btnSimpan").disabled = true;
    document.getElementById("btnSimpan").innerHTML = "⏳ Menyimpan...";

    try{
        let response = await fetch("aksi_stok_opname.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(postData)
        });

        let result = await response.json();

        if(result.success){
            showToast(result.message, "success");

            setTimeout(function(){
                location.reload();
            }, 1200);
        }else{
            showToast(result.message, "error");
        }

    }catch(error){
        console.error(error);
        showToast("Terjadi kesalahan jaringan!", "error");

    }finally{
        document.getElementById("loadingOverlay").style.display = "none";
        document.getElementById("btnSimpan").disabled = false;
        document.getElementById("btnSimpan").innerHTML = '<i class="fa-solid fa-save"></i> Simpan Opname';
    }
});

let btnReset = document.getElementById("btnReset");

if(btnReset){
    btnReset.addEventListener("click", function(){
        if(confirm("Reset semua data opname?")){
            document.querySelectorAll("#tableBody tr").forEach(row => {
                let sistemEl = row.querySelector(".sistem");
                let fisikEl = row.querySelector(".stokFisik");
                let ketEl = row.querySelector(".keterangan");

                if(sistemEl && fisikEl && ketEl){
                    let sistem = sistemEl.innerText;
                    fisikEl.value = sistem;
                    ketEl.value = "";
                }
            });

            hitungStatus();
            document.getElementById("petugasOpname").value = "";
            showToast("Form telah direset", "success");
        }
    });
}

let searchPetugas = document.getElementById("searchPetugas");

if(searchPetugas){
    searchPetugas.addEventListener("keyup", function(){
        let keyword = this.value.toLowerCase();
        let rows = document.querySelectorAll(".riwayat-table tbody tr");

        rows.forEach(row => {
            let petugasCell = row.children[2];

            if(!petugasCell) return;

            let petugas = petugasCell.innerText.toLowerCase();

            row.style.display = petugas.includes(keyword) ? "" : "none";
        });
    });
}

</script>

</body>
</html>
