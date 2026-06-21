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

/* ===============================
    AMBIL FILTER
================================ */
$tahun    = $_GET['tahun'] ?? date('Y');
$periode  = $_GET['periode'] ?? 'tahunan';
$kategori = $_GET['kategori'] ?? '';
$lokasi   = $_GET['lokasi'] ?? '';

$tahun    = mysqli_real_escape_string($conn, $tahun);
$periode  = mysqli_real_escape_string($conn, $periode);
$kategori = mysqli_real_escape_string($conn, $kategori);
$lokasi   = mysqli_real_escape_string($conn, $lokasi);

/* ===============================
    TENTUKAN RENTANG TANGGAL
================================ */
if ($periode == 'semester1') {
    $tanggal_awal  = "$tahun-01-01";
    $tanggal_akhir = "$tahun-06-30";
    $label_periode = "Semester 1 (Januari - Juni)";
} elseif ($periode == 'semester2') {
    $tanggal_awal  = "$tahun-07-01";
    $tanggal_akhir = "$tahun-12-31";
    $label_periode = "Semester 2 (Juli - Desember)";
} else {
    $tanggal_awal  = "$tahun-01-01";
    $tanggal_akhir = "$tahun-12-31";
    $label_periode = "Tahunan";
}

/* ===============================
    AMBIL KATEGORI & LOKASI
================================ */
$qKategori = mysqli_query($conn, "
    SELECT DISTINCT kategori 
    FROM barang 
    WHERE kategori IS NOT NULL AND kategori != ''
    ORDER BY kategori ASC
");

$qLokasi = mysqli_query($conn, "
    SELECT DISTINCT lokasi 
    FROM barang 
    WHERE lokasi IS NOT NULL AND lokasi != ''
    ORDER BY lokasi ASC
");

/* ===============================
    FILTER BARANG
================================ */
$whereBarang = [];

if ($kategori != '') {
    $whereBarang[] = "b.kategori='$kategori'";
}

if ($lokasi != '') {
    $whereBarang[] = "b.lokasi='$lokasi'";
}

$whereSQL = '';
if (!empty($whereBarang)) {
    $whereSQL = " WHERE " . implode(" AND ", $whereBarang);
}

/* ===============================
    QUERY LAPORAN INVENTARIS
================================ */
$query = "
SELECT 
    b.id,
    b.kode,
    b.nama,
    b.kategori,
    b.lokasi,
    b.foto_awal,
    b.foto_terbaru,
    b.stok AS stok_akhir,
    IFNULL(m.masuk,0) AS masuk,
    IFNULL(k.keluar,0) AS keluar,
    (b.stok + IFNULL(k.keluar,0) - IFNULL(m.masuk,0)) AS stok_awal,
    (b.stok * b.harga) AS nilai_total
FROM barang b

LEFT JOIN (
    SELECT 
        d.id_barang, 
        SUM(d.jumlah) AS masuk
    FROM barang_masuk_detail d
    JOIN barang_masuk bm ON d.id_masuk = bm.id
    WHERE bm.tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
    GROUP BY d.id_barang
) m ON b.id = m.id_barang

LEFT JOIN (
    SELECT 
        d.id_barang,
        SUM(d.jumlah) AS keluar
    FROM penerimaan_barang_detail d
    JOIN penerimaan_barang p ON d.id_permintaan = p.id
    WHERE p.status = 'Disetujui'
    AND p.tanggal BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
    GROUP BY d.id_barang
) k ON b.id = k.id_barang

$whereSQL
ORDER BY b.id ASC
";

$data = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">

<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
<link rel="stylesheet" href="../assets/css/print.css">

<style>
.filter-box{
    background:#fff;
    padding:20px;
    border-radius:14px;
    box-shadow:0 2px 8px rgba(0,0,0,.06);
    margin-bottom:20px;
}

.filter-grid{
    display:grid;
    grid-template-columns:repeat(4, 1fr);
    gap:15px;
}

.filter-grid label{
    display:block;
    margin-bottom:6px;
    font-size:14px;
    color:#111827;
}

.filter-grid select,
.filter-grid input{
    width:100%;
    padding:10px;
    border-radius:8px;
    border:1px solid #ddd;
    outline:none;
}

.btn-export{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-top:15px;
}

.btn-right{
    display:flex;
    gap:10px;
}

.btn-filter,
.btn-print{
    min-width:140px;
    height:46px;

    display:flex;
    align-items:center;
    justify-content:center;
    gap:8px;

    background:#4caf6d;
    color:#fff;

    border:none;
    border-radius:10px;

    cursor:pointer;
    font-weight:600;

    transition:.2s;
}

.btn-filter:hover,
.btn-print:hover{
    background:#3f985c;
}

.btn-reset{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;

    height:42px;
    min-width:100px;

    padding:0 18px;

    background:linear-gradient(
        135deg,
        #ff8a8a 0%,
        #ef4444 35%,
        #b82e2e 100%
    );

    color:#fff;

    border:none;
    border-radius:999px;

    text-decoration:none;
    font-size:13px;
    font-weight:600;

    box-shadow:0 6px 16px rgba(220,38,38,.25);

    transition:.25s ease;
}

.btn-reset:hover{
    transform:translateY(-2px);

    background:linear-gradient(
        135deg,
        #ff9b9b 0%,
        #f05252 35%,
        #b91c1c 100%
    );

    box-shadow:0 10px 22px rgba(220,38,38,.35);
}

.btn-reset i{
    font-size:13px;
}

.report-box{
    background:#fff;
    padding:25px;
    border-radius:14px;
    box-shadow:0 3px 10px rgba(0,0,0,.08);
}

.report-title{
    text-align:center;
    margin-bottom:15px;
}

.report-title h3{
    margin:0;
    font-size:18px;
}

.report-title small{
    color:#777;
}

.table-report{
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}

.table-report th,
.table-report td{
    padding:12px;
    border-bottom:1px solid #eee;
    text-align:center;
    font-size:13px;
}

.table-report th{
    background:#f8f9fb;
}

.text-green{
    color:#27ae60;
}

.text-red{
    color:#e74c3c;
}

.footer-report{
    margin-top:20px;
    font-size:12px;
    text-align:center;
    color:#777;
}

.empty-data{
    text-align:center;
    color:#777;
    padding:20px;
}

@media print{
    body{ background:#fff; }

    .sidebar,
    .topbar,
    .filter-box,
    h1,
    .subtitle{
        display:none !important;
    }

    .main{
        margin:0 !important;
        padding:0 !important;
        width:100% !important;
    }

    .report-box{
        box-shadow:none;
        border-radius:0;
        padding:0;
    }

    .table-report th,
    .table-report td{
        border:1px solid #ccc;
    }
}

.report-actions{
    display:flex;
    justify-content:flex-end;
    margin-top:20px;
}

.btn-print{
    min-width:160px;
    height:46px;

    display:flex;
    align-items:center;
    justify-content:center;
    gap:8px;

    background:#4caf6d;
    color:#fff;

    border:none;
    border-radius:10px;

    cursor:pointer;
    font-weight:600;

    transition:.2s;
}

.btn-print:hover{
    background:#3f985c;
}

.foto-laporan{
    width:55px;
    height:55px;
    object-fit:cover;
    border-radius:8px;
    border:1px solid #ddd;
}

@media print{
    .foto-laporan{
        width:45px;
        height:45px;
        border-radius:4px;
    }
}


</style>
</head>

<body>

<?php include "sidebar.php"; ?>

<div class="main">

<?php include "topbar.php"; ?>


<form method="GET" class="filter-box">
    <div class="filter-grid">
        <div>
            <label>Tahun Laporan</label>
            <input type="number" name="tahun" value="<?= htmlspecialchars($tahun) ?>" min="2000" max="2100">
        </div>

        <div>
            <label>Periode</label>
            <select name="periode">
                <option value="tahunan" <?= ($periode == 'tahunan') ? 'selected' : '' ?>>Tahunan</option>
                <option value="semester1" <?= ($periode == 'semester1') ? 'selected' : '' ?>>Semester 1</option>
                <option value="semester2" <?= ($periode == 'semester2') ? 'selected' : '' ?>>Semester 2</option>
            </select>
        </div>

        <div>
            <label>Kategori</label>
            <select name="kategori">
                <option value="">Semua Kategori</option>
                <?php while($k = mysqli_fetch_assoc($qKategori)): ?>
                    <option value="<?= htmlspecialchars($k['kategori']) ?>" 
                        <?= ($kategori == $k['kategori'] ? 'selected' : '') ?>>
                        <?= htmlspecialchars($k['kategori']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div>
            <label>Lokasi</label>
            <select name="lokasi">
                <option value="">Semua Lokasi</option>
                <?php while($l = mysqli_fetch_assoc($qLokasi)): ?>
                    <option value="<?= htmlspecialchars($l['lokasi']) ?>" 
                        <?= ($lokasi == $l['lokasi'] ? 'selected' : '') ?>>
                        <?= htmlspecialchars($l['lokasi']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>

    <div class="btn-export">

    <a href="laporan_inventaris.php" class="btn-reset">
        <i class="fa-solid fa-rotate-left"></i>
        Reset
    </a>

    <div class="btn-right">

        <button type="submit" class="btn-filter">
            Tampilkan
        </button>


    </div>

</div>
</form>

<div class="report-box" id="areaLaporan">

            <?php include "kop_surat.php"; ?>           

    <div class="report-title">
        <h3>LAPORAN INVENTARIS BARANG</h3>
        <small>
            Tahun <?= htmlspecialchars($tahun) ?> | <?= htmlspecialchars($label_periode) ?><br>
            Periode <?= date('d/m/Y', strtotime($tanggal_awal)) ?> - <?= date('d/m/Y', strtotime($tanggal_akhir)) ?>
        </small>
    </div>

    <table class="table-report" id="tabelLaporan">
        <thead>
            <tr>
                <th>NO</th>
                <th>FOTO AWAL</th>
                <th>FOTO TERBARU</th>
                <th>KODE</th>
                <th>NAMA BARANG</th>
                <th>KATEGORI</th>
                <th>LOKASI</th>
                <th>STOK AWAL</th>
                <th>MASUK</th>
                <th>KELUAR</th>
                <th>STOK AKHIR</th>
                <th>NILAI TOTAL</th>
            </tr>
        </thead>

        <tbody>
        <?php 
        $no = 1; 
        $grandTotal = 0;

        if(mysqli_num_rows($data) > 0):
            while($d = mysqli_fetch_assoc($data)): 
                $grandTotal += $d['nilai_total'];
        ?>
            <tr>
                <td><?= $no++ ?></td>

                <?php
                $foto_tampil = !empty($d['foto_terbaru']) ? $d['foto_terbaru'] : ($d['foto_awal'] ?? '');
                ?>

                <td>
                    <?php if (!empty($d['foto_awal'])): ?>
                        <img src="../assets/img/barang/<?= htmlspecialchars($d['foto_awal']) ?>" class="foto-laporan">
                    <?php else: ?>
                        <span style="color:#999;">-</span>
                    <?php endif; ?>
                </td>

                <td>
                    <?php if (!empty($d['foto_terbaru'])): ?>
                        <img src="../assets/img/barang/<?= htmlspecialchars($d['foto_terbaru']) ?>" class="foto-laporan">
                    <?php else: ?>
                        <span style="color:#999;">-</span>
                    <?php endif; ?>
                </td>

                <td><?= htmlspecialchars($d['kode']) ?></td>
                <td><?= htmlspecialchars($d['nama']) ?></td>
                <td><?= htmlspecialchars($d['kategori']) ?></td>
                <td><?= htmlspecialchars($d['lokasi']) ?></td>
                <td><?= $d['stok_awal'] ?></td>
                <td class="text-green"><?= $d['masuk'] ?></td>
                <td class="text-red"><?= $d['keluar'] ?></td>
                <td><?= $d['stok_akhir'] ?></td>
                <td>Rp <?= number_format($d['nilai_total'],0,',','.') ?></td>
            </tr>
        <?php 
            endwhile;
        else:
        ?>
            <tr>
                <td colspan="11" class="empty-data">
                    Tidak ada data ditemukan.
                </td>
            </tr>
        <?php endif; ?>
        </tbody>

        <tfoot>
            <tr>
                <th colspan="11" style="text-align:right">Total Nilai Aset</th>
                <th>Rp <?= number_format($grandTotal,0,',','.') ?></th>
            </tr>

</tfoot>
</table>

<div class="report-actions">
    <button type="button" class="btn-print" onclick="window.print()">
        <i class="fa-solid fa-file-pdf"></i>
        Cetak PDF
    </button>
</div>

<div class="ttd-section">
    <div class="ttd-kiri">
        Mengetahui,<br>
        Sekretaris
        <br><br><br><br>
        <strong>SANDI IRYAWATI, SP</strong><br>
        NIP. 19740413 200112 2 002
    </div>

    <div class="ttd-kanan">
        Manokwari, <?= date("d F Y") ?><br>
        Bendahara Barang
        <br><br><br><br>
        <strong>DESY FEBIOLA WOISIRI, S.Hut</strong><br>
        NIP. 198712162014122001
    </div>
</div>

</div> 
</div> 

</body>
</html>