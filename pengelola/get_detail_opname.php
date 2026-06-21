<?php
include "../config/database.php";

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$opname = mysqli_query($conn, "
    SELECT * FROM stok_opname
    WHERE id_opname = '$id'
");

$o = mysqli_fetch_assoc($opname);

$query = mysqli_query($conn,"
    SELECT
        d.*,
        b.kode,
        b.nama
    FROM stok_opname_detail d
    LEFT JOIN barang b ON d.id_barang = b.id
    WHERE d.id_opname = '$id'
");
?>

<style>
.detail-info{
    background:#eef7ef;
    border-left:4px solid #4fa256;
    padding:12px 16px;
    border-radius:8px;
    margin-bottom:15px;
    font-size:14px;
}

.detail-info p{
    margin:4px 0;
}

.detail-table{
    width:100%;
    border-collapse:collapse;
    font-size:14px;
}

.detail-table th{
    background:#eef7ef;
    color:#1f4c2a;
    padding:12px;
    text-align:left;
    border-bottom:2px solid #d6e8d8;
}

.detail-table td{
    padding:12px;
    border-bottom:1px solid #e5e7eb;
    color:#1f2937;
}

.badge-green,
.badge-red,
.badge-orange{
    padding:5px 10px;
    border-radius:20px;
    font-size:12px;
    font-weight:700;
    display:inline-block;
}

.badge-green{
    background:#e8f5e9;
    color:#2e7d32;
}

.badge-red{
    background:#ffebee;
    color:#c62828;
}

.badge-orange{
    background:#fff3e0;
    color:#ef6c00;
}
</style>


<table class="detail-table">
    <thead>
        <tr>
            <th>No</th>
            <th>Kode</th>
            <th>Nama Barang</th>
            <th>Stok Sistem</th>
            <th>Stok Fisik</th>
            <th>Selisih</th>
            <th>Status</th>
            <th>Keterangan</th>
        </tr>
    </thead>

    <tbody>
        <?php $no = 1; ?>
        <?php while($d = mysqli_fetch_assoc($query)): ?>
        <tr>
            <td style="text-align:center;"><?= $no++ ?></td>
            <td><?= htmlspecialchars($d['kode'] ?? '-') ?></td>
            <td><?= htmlspecialchars($d['nama'] ?? '-') ?></td>
            <td><?= htmlspecialchars($d['stok_sistem']) ?></td>
            <td><?= htmlspecialchars($d['stok_fisik']) ?></td>
            <td><?= htmlspecialchars($d['selisih']) ?></td>

            <td>
                <?php
                if($d['status'] == "Sesuai"){
                    echo '<span class="badge-green">Sesuai</span>';
                }elseif($d['status'] == "Kurang"){
                    echo '<span class="badge-red">Kurang</span>';
                }else{
                    echo '<span class="badge-orange">Lebih</span>';
                }
                ?>
            </td>

            <td><?= !empty($d['keterangan']) ? htmlspecialchars($d['keterangan']) : '-' ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>