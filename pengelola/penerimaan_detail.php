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

$id = $_GET['id'] ?? '';

if ($id == '') {
    echo "<p style='color:red;'>ID permintaan tidak ditemukan.</p>";
    exit;
}

$id = mysqli_real_escape_string($conn, $id);

$q = mysqli_query($conn, "
    SELECT 
        pb.*,
        b.lokasi
    FROM penerimaan_barang pb
    LEFT JOIN barang b ON pb.kode_barang = b.kode
    WHERE pb.id='$id'
");

$data = mysqli_fetch_assoc($q);

if (!$data) {
    echo "<p style='color:red;'>Data permintaan tidak ditemukan.</p>";
    exit;
}
?>

<div class="detail-info">
    <b>No Permintaan:</b> <?= htmlspecialchars($data['no_permintaan']) ?><br>
    <b>Tanggal:</b> <?= date('d-m-Y', strtotime($data['tanggal'])) ?><br>
    <b>Bidang:</b> <?= htmlspecialchars($data['bidang']) ?><br>
    <b>Status:</b> <?= htmlspecialchars($data['status']) ?>
</div>

<table class="detail-table">
    <thead>
        <tr>
            <th>Barang</th>
            <th>Kode Barang</th>
            <th>Lokasi</th>
            <th>Jumlah</th>
            <th>Kondisi</th>
            <th>Keperluan</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><?= htmlspecialchars($data['nama_barang']) ?></td>
            <td><?= htmlspecialchars($data['kode_barang']) ?></td>
            <td><?= htmlspecialchars($data['lokasi']) ?></td>
            <td><?= htmlspecialchars($data['jumlah']) ?></td>
            <td><?= htmlspecialchars($data['kondisi']) ?></td>
            <td><?= htmlspecialchars($data['keperluan']) ?></td>
        </tr>
    </tbody>
</table>

<?php if(
    $data['status'] == 'Diterima' &&
    !empty($data['foto_diterima'])
): ?>

<div class="foto-bukti-box">

    <h4>Foto Bukti Penerimaan</h4>

    <img
        src="../assets/img/bukti_diterima/<?= htmlspecialchars($data['foto_diterima']) ?>"
        class="foto-bukti"
        onclick="openFotoModal(this.src)"
    >


</div>

<?php endif; ?>


<div class="detail-actions">

    <button
        type="button"
        class="btn-secondary"
        onclick="closeDetailPermintaan()">
        Tutup
    </button>

    <?php if(
        $data['status'] == 'Diterima' &&
        !empty($data['foto_diterima'])
    ): ?>

        <a
            href="cetak_bukti_penerimaan.php?id=<?= $data['id'] ?>"
            target="_blank"
            class="btn-cetak-detail"
        >
            <i class="fa-solid fa-file-pdf"></i>
            Cetak PDF
        </a>

    <?php endif; ?>

</div>