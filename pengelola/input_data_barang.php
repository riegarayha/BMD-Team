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

$search = $_GET['search'] ?? "";
$search_safe = mysqli_real_escape_string($conn, $search);

$sql = "SELECT * FROM barang";

if ($search !== "") {
    $sql .= " WHERE kode LIKE '%$search_safe%'
                OR nama LIKE '%$search_safe%' ";
}           


$sql .= " ORDER BY id DESC";

$result = mysqli_query($conn, $sql);

$riwayat_sql = "
    SELECT r.*, b.kode, b.nama 
    FROM riwayat_barang r
    JOIN barang b ON r.barang_id = b.id
";

if ($search !== "") {
    $riwayat_sql .= "
        WHERE b.kode LIKE '%$search_safe%'
        OR b.nama LIKE '%$search_safe%'
    ";
}

$riwayat_sql .= "
    ORDER BY r.tanggal DESC
    LIMIT 10
";

$riwayat = mysqli_query($conn, $riwayat_sql);


?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Data Barang - Sistem BMD</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">

    <style>
        .top-actions{
            display:flex;
            justify-content:space-between;
            align-items:center;
            gap:20px;
            margin:28px 0 25px;
        }

        .search-wrapper{
            position:relative;
            width:360px;
            max-width:100%;
        }

        .search-wrapper .search-icon{
            position:absolute;
            left:16px;
            top:50%;
            transform:translateY(-50%);
            color:#6b7280;
            font-size:15px;
            pointer-events:none;
            z-index:2;
        }

        .search-wrapper .search{
            width:100%;
            height:44px;
            padding:0 16px 0 45px !important;
            border:1px solid #d1d5db;
            border-radius:14px;
            background:#fff;
            color:#1f2937;
            font-size:15px;
            outline:none;
            transition:.2s;
        }

        .search-wrapper .search:focus{
            border-color:#4fa256;
            box-shadow:0 0 0 3px rgba(79,162,86,.15);
        }

        .btn-add{
            background:linear-gradient(135deg,#4fa256,#3c8a43);
            color:#fff;
            padding:11px 18px;
            border-radius:12px;
            text-decoration:none;
            font-weight:600;
            font-size:14px;
            border:none !important;
            outline:none !important;
            box-shadow:none !important;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            white-space:nowrap;
        }

        .btn-add:hover{
            opacity:.9;
            transform:translateY(-1px);
        }

        .table-container{
            width:100%;
            overflow-x:auto;
            background:#fff;
            border-radius:18px;
            box-shadow:0 3px 12px rgba(0,0,0,.06);
        }

        .table-container table{
            width:100%;
            border-collapse:collapse;
        }

        .table-container th,
        .table-container td{
            padding:13px 16px;
            text-align:left;
            vertical-align:middle;
            border-bottom:1px solid #e5e7eb;
            white-space:nowrap;
        }

        .table-container th{
            font-weight:700;
            color:#111827;
            font-size:14px;
            background:#f8fafc;
        }

        .table-container td{
            color:#1f2937;
            font-size:14px;
        }

        .table-container tr:hover{
            background:#f9fafb;
        }

        td.aksi{
            white-space:nowrap;
            text-align:center;
        }

        td.aksi a.aksi-icon,
        td.aksi a.aksi-icon:link,
        td.aksi a.aksi-icon:visited,
        td.aksi a.aksi-icon:hover,
        td.aksi a.aksi-icon:active,
        td.aksi a.aksi-icon i{
            color:#222 !important;
            font-size:15px !important;
            background:transparent !important;
            text-decoration:none !important;
            padding:0 !important;
            margin:0 5px !important;
            display:inline-block !important;
        }

        .badge-green{
            background:#e8f5e9;
            color:#2e7d32;
            padding:5px 10px;
            border-radius:20px;
            font-size:12px;
            font-weight:600;
        }

        .badge-yellow{
            background:#fff8e1;
            color:#f59e0b;
            padding:5px 10px;
            border-radius:20px;
            font-size:12px;
            font-weight:600;
        }

        .badge-red{
            background:#fdecea;
            color:#d32f2f;
            padding:5px 10px;
            border-radius:20px;
            font-size:12px;
            font-weight:600;
        }

        .section-title{
            margin-top:35px;
            margin-bottom:15px;
            font-size:22px;
            color:#111827;
        }

.foto-barang{
    width:55px;
    height:55px;
    object-fit:cover;
    border-radius:10px;
    border:1px solid #e5e7eb;
    cursor:pointer;
    display:block;
}

.foto-barang:hover{
    transform:scale(1.08);
}

.modal-foto{
    display:none;
    position:fixed;
    z-index:9999;
    left:0;
    top:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,.82);
    align-items:center;
    justify-content:center;
}

.modal-foto img{
    max-width:85%;
    max-height:85%;
    border-radius:16px;
    background:#fff;
    padding:8px;
}

.modal-foto span{
    position:absolute;
    top:24px;
    right:42px;
    color:#fff;
    font-size:42px;
    font-weight:bold;
    cursor:pointer;
}

.btn-eye{
    width:34px;
    height:34px;
    border-radius:10px;
    border:none;
    background:#eef2ff;
    color:#2563eb;
    cursor:pointer;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    font-size:15px;
}

.btn-eye:hover{
    background:#dbeafe;
    transform:translateY(-1px);
}

.btn-eye-disabled{
    color:#9ca3af;
    background:#f3f4f6;
    cursor:not-allowed;
}

    </style>

    <script>
        let searchTimer;
        function doSearch(text) {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function(){
                window.location = "input_data_barang.php?search=" + encodeURIComponent(text);
            }, 400);
        }
    </script>
</head>

<body>

<?php include "sidebar.php"; ?>

<div class="main">

    <?php include "topbar.php"; ?>

    <h1>Input Data Barang</h1>
    <p class="subtitle">Sistem Pengelolaan Barang Milik Daerah</p>

    <div class="top-actions">
        <div class="search-wrapper">
            <i class="fa-solid fa-magnifying-glass search-icon"></i>

            <input type="text"
                    class="search"
                    placeholder="Cari barang..."
                    value="<?= htmlspecialchars($search) ?>"
                    onkeyup="doSearch(this.value)">
        </div>

        <a href="tambah_barang.php" class="btn-add">+ Tambah Barang</a>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>KODE</th>
                    <th>NAMA BARANG</th>
                    <th>KATEGORI</th>
                    <th>SATUAN</th>
                    <th>HARGA</th>
                    <th>STOK</th>
                    <th>TGL MASUK</th>
                    <th>LOKASI</th>
                    <th>KONDISI</th>
                    <th>FOTO</th>
                    <th>AKSI</th>
                    
                </tr>
            </thead>

            <tbody>
                <?php while($b = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?= htmlspecialchars($b['kode']) ?></td>
                    <td><?= htmlspecialchars($b['nama']) ?></td>
                    <td><?= htmlspecialchars($b['kategori']) ?></td>
                    <td>unit</td>
                    <td>Rp <?= number_format($b['harga'], 0, ',', '.') ?></td>
                    <td><?= htmlspecialchars($b['stok']) ?></td>
                    <td><?= date('d/m/Y', strtotime($b['tanggal_masuk'])) ?></td>
                    <td><?= htmlspecialchars($b['lokasi']) ?></td>
                    <td>
                        <?php
                        if($b['kondisi'] == 'Baik'){
                            echo '<span class="badge-green">Baik</span>';
                        }elseif($b['kondisi'] == 'Rusak Ringan'){
                            echo '<span class="badge-yellow">Rusak Ringan</span>';
                        }else{
                            echo '<span class="badge-red">Rusak Berat</span>';
                        }
                        ?>
                    </td>

                    <td style="text-align:center;">
                        <?php if (!empty($b['foto_terbaru'])): ?>
                            <button
                                type="button"
                                class="btn-eye"
                                onclick="lihatFoto('../assets/img/barang/<?= htmlspecialchars($b['foto_terbaru']) ?>')"
                                title="Lihat Foto">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        <?php elseif (!empty($b['foto_awal'])): ?>
                            <button
                                type="button"
                                class="btn-eye"
                                onclick="lihatFoto('../assets/img/barang/<?= htmlspecialchars($b['foto_awal']) ?>')"
                                title="Lihat Foto">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        <?php else: ?>
                            <button
                                type="button"
                                class="btn-eye btn-eye-disabled"
                                disabled
                                title="Tidak ada foto">
                                <i class="fa-regular fa-eye-slash"></i>
                            </button>
                        <?php endif; ?>
                    </td>

                    <td class="aksi">
                        <a href="edit_barang.php?id=<?= $b['id'] ?>" class="aksi-icon">
                            <i class="fa-regular fa-pen-to-square"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <h2 class="section-title">Riwayat Perubahan Barang</h2>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>TANGGAL</th>
                    <th>KODE</th>
                    <th>NAMA BARANG</th>
                    <th>TIPE</th>
                    <th>NILAI LAMA</th>
                    <th>NILAI BARU</th>
                    <th>ALASAN</th>
                </tr>
            </thead>

            <tbody>
                <?php if(mysqli_num_rows($riwayat) > 0): ?>
                    <?php while($r = mysqli_fetch_assoc($riwayat)): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
                        <td><?= htmlspecialchars($r['kode']) ?></td>
                        <td><?= htmlspecialchars($r['nama']) ?></td>
                        <td><?= htmlspecialchars($r['tipe']) ?></td>
                        <td>
                            <?php if ($r['tipe'] == 'Foto' && !empty($r['nilai_lama'])): ?>
                                <img 
                                    src="../assets/img/barang/<?= htmlspecialchars($r['nilai_lama']) ?>"
                                    class="foto-barang"
                                    onclick="lihatFoto(this.src)">
                            <?php else: ?>
                                <?= htmlspecialchars($r['nilai_lama'] ?? '-') ?>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if ($r['tipe'] == 'Foto' && !empty($r['nilai_baru'])): ?>
                                <img 
                                    src="../assets/img/barang/<?= htmlspecialchars($r['nilai_baru']) ?>"
                                    class="foto-barang"
                                    onclick="lihatFoto(this.src)">
                            <?php else: ?>
                                <?= htmlspecialchars($r['nilai_baru'] ?? '-') ?>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($r['alasan'] ?? '-') ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align:center; color:#6b7280;">
                            Belum ada riwayat perubahan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<div id="fotoModal" class="modal-foto" onclick="tutupFoto()">
    <span>&times;</span>
    <img id="previewFoto" onclick="event.stopPropagation()">
</div>

<script>
function lihatFoto(src){
    document.getElementById("fotoModal").style.display = "flex";
    document.getElementById("previewFoto").src = src;
}

function tutupFoto(){
    document.getElementById("fotoModal").style.display = "none";
    document.getElementById("previewFoto").src = "";
}

</script>

</body>
</html>