<?php
session_start();
include "../config/database.php";


$id = $_GET['id'];

$data = mysqli_query($conn, "SELECT * FROM barang WHERE id='$id'");
$b = mysqli_fetch_assoc($data);

if (!$b) {
    echo "<script>
            alert('Data barang tidak ditemukan!');
            window.location='input_data_barang.php';
            </script>";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama           = mysqli_real_escape_string($conn, $_POST['nama']);
    $kategori       = mysqli_real_escape_string($conn, $_POST['kategori']);
    $satuan         = mysqli_real_escape_string($conn, $_POST['satuan']);
    $harga          = preg_replace("/[^0-9]/", "", $_POST['harga']);
    $stok           = mysqli_real_escape_string($conn, $_POST['stok']);
    $tanggal_masuk  = mysqli_real_escape_string($conn, $_POST['tanggal_masuk']);
    $lokasi         = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $kondisi        = mysqli_real_escape_string($conn, $_POST['kondisi']);
    $alasan         = mysqli_real_escape_string($conn, $_POST['alasan']);

    $foto_lama = !empty($b['foto_terbaru']) ? $b['foto_terbaru'] : ($b['foto_awal'] ?? '');
    $foto_terbaru = $foto_lama;

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {

        $folder = "../assets/img/barang/";
        $nama_file = $_FILES['foto']['name'];
        $tmp_file  = $_FILES['foto']['tmp_name'];

        $ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($ext, $allowed)) {
            $foto_baru = 'barang_' . time() . '_' . rand(100,999) . '.' . $ext;

            if (move_uploaded_file($tmp_file, $folder . $foto_baru)) {
                $foto_terbaru = $foto_baru;
        }
    }
}

    $daftar_perubahan = [
        'Nama Barang'    => [$b['nama'], $nama],
        'Kategori'       => [$b['kategori'], $kategori],
        'Satuan'        => [$b['satuan'], $satuan],
        'Harga'         => [$b['harga'], $harga],
        'Stok'          => [$b['stok'], $stok],
        'Tanggal Masuk' => [$b['tanggal_masuk'], $tanggal_masuk],
        'Lokasi'        => [$b['lokasi'], $lokasi],
        'Kondisi'       => [$b['kondisi'], $kondisi],
        'Foto' => [$foto_lama, $foto_terbaru]
    ];

    $ada_perubahan = false;

    foreach ($daftar_perubahan as $tipe => $nilai) {
        if ($nilai[0] != $nilai[1]) {
            $ada_perubahan = true;

            $nilai_lama = mysqli_real_escape_string($conn, $nilai[0]);
            $nilai_baru = mysqli_real_escape_string($conn, $nilai[1]);

            mysqli_query($conn, "INSERT INTO riwayat_barang
                (barang_id, tipe, nilai_lama, nilai_baru, alasan)
                VALUES
                ('$id', '$tipe', '$nilai_lama', '$nilai_baru', '$alasan')
            ");
        }
    }

    mysqli_query($conn, "UPDATE barang SET
        nama='$nama',
        kategori='$kategori',
        satuan='$satuan',
        harga='$harga',
        stok='$stok',
        tanggal_masuk='$tanggal_masuk',
        lokasi='$lokasi',
        kondisi='$kondisi',
        foto_terbaru='$foto_terbaru'
    WHERE id='$id'");

    $kode = mysqli_real_escape_string($conn, $b['kode']);
    $nama_log = mysqli_real_escape_string($conn, $nama);

    if ($ada_perubahan) {
        mysqli_query($conn,"
            INSERT INTO aktivitas_sistem
            (judul, deskripsi)
            VALUES
            (
                'Data Barang Diperbarui',
                'Pengelola memperbarui data barang dengan kode $kode dan nama barang $nama_log.'
            )
        ");
    }

    header("Location: input_data_barang.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Barang</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
.form-container{
    position:relative;
}

.form-container h2{
    padding-top:40px;
}

.btn-back-icon{
    position:absolute;
    top:40px;
    left:40px;
    color:#111827;
    text-decoration:none;
    font-size:22px;
    font-weight:bold;
    background:transparent;
    box-shadow:none;
    width:auto;
    height:auto;
    border-radius:0;
    display:inline-flex;
    align-items:center;
    justify-content:center;
}

.btn-back-icon:hover{
    color:#2f855a;
    background:transparent;
}

.form-actions{
    margin-top:25px;
    text-align:left;
}

.form-actions .btn-save{
    width:auto;
    min-width:140px;
}

.preview-foto{
    width:110px;
    height:110px;
    object-fit:cover;
    border-radius:12px;
    border:1px solid #ddd;
    cursor:pointer;
    transition:.2s;
}

.preview-foto:hover{
    transform:scale(1.03);
    box-shadow:0 6px 18px rgba(0,0,0,.18);
}

.modal-foto{
    display:none;
    position:fixed;
    z-index:9999;
    left:0;
    top:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,.75);
    align-items:center;
    justify-content:center;
}

.modal-foto img{
    max-width:90%;
    max-height:85%;
    border-radius:12px;
    background:white;
}

.close-foto{
    position:absolute;
    top:25px;
    right:35px;
    color:white;
    font-size:36px;
    font-weight:bold;
    cursor:pointer;
}

</style>
</head>
<body>

<div class="form-container">

    <a href="input_data_barang.php" class="btn-back-icon">
        <i class="fas fa-arrow-left"></i>
    </a>

    <h2>Edit Barang</h2>

    <form method="POST" class="form-box" enctype="multipart/form-data">

        <label>Kode Barang</label>
        <input type="text" value="<?= htmlspecialchars($b['kode']) ?>" readonly style="background:#f1f5f9; cursor:not-allowed;">

        <label>Nama Barang</label>
        <input type="text" name="nama" value="<?= htmlspecialchars($b['nama']) ?>" required>

        <label>Kategori</label>
        <input type="text" name="kategori" value="<?= htmlspecialchars($b['kategori']) ?>" required>

        <input type="text"
        name="satuan"
        value="<?= htmlspecialchars($b['satuan']) ?>"
        readonly
        style="background:#f1f5f9; cursor:not-allowed;">

        <label>Harga <span style="color:red"></span></label>
        <input type="number" name="harga" value="<?= htmlspecialchars($b['harga']) ?>" required>

        <label>Stok <span style="color:red"></span></label>
        <input type="number" name="stok" value="<?= htmlspecialchars($b['stok']) ?>" required>

        <label>Tanggal Masuk <span style="color:red"></span></label>
        <input type="date" name="tanggal_masuk" value="<?= htmlspecialchars($b['tanggal_masuk']) ?>" required>


        <label>Lokasi <span style="color:red"></span></label>
        <select name="lokasi" required>
            <option value="">-- Pilih Lokasi --</option>
            <option value="Kantor Induk" <?= $b['lokasi']=="Kantor Induk" ? "selected" : "" ?>>Kantor Induk</option>
            <option value="UPTD" <?= $b['lokasi']=="UPTD" ? "selected" : "" ?>>UPTD</option>
        </select>

        <label>Kondisi <span style="color:red"></span></label>
        <select name="kondisi" required>
            <option value="">-- Pilih Kondisi --</option>
            <option value="Baik" <?= $b['kondisi']=="Baik" ? "selected" : "" ?>>Baik</option>
            <option value="Rusak Ringan" <?= $b['kondisi']=="Rusak Ringan" ? "selected" : "" ?>>Rusak Ringan</option>
            <option value="Rusak Berat" <?= $b['kondisi']=="Rusak Berat" ? "selected" : "" ?>>Rusak Berat</option>
        </select>

        <label>Foto Barang</label>

            <?php
            $foto_tampil = !empty($b['foto_terbaru']) ? $b['foto_terbaru'] : ($b['foto_awal'] ?? '');
            ?>

            <?php if (!empty($foto_tampil)): ?>
                <div style="margin-bottom:12px;">
                    <img src="../assets/img/barang/<?= htmlspecialchars($foto_tampil) ?>" 
                        class="preview-foto"
                        onclick="openFotoModal(this.src)">
                    <p style="font-size:12px;color:#666;margin-top:6px;">Foto saat ini</p>
                </div>
            <?php else: ?>
                <p style="font-size:13px;color:#777;">Belum ada foto barang.</p>
            <?php endif; ?>

            <input type="file" name="foto" accept="image/*">
            <small style="color:#777;display:block;margin-top:6px;margin-bottom:14px;">
                Kosongkan jika tidak ingin mengganti foto.
            </small>

            <label>Alasan Perubahan <span style="color:red"></span></label>
                    <textarea name="alasan" required placeholder="Masukkan alasan perubahan data barang" rows="4"></textarea>

                    <div class="form-actions">
                        <button type="submit" class="btn-save">Update</button>
                    </div>
        
    </form>
</div>

<div id="modalFoto" class="modal-foto" onclick="closeFotoModal()">
    <span class="close-foto">&times;</span>
    <img id="modalFotoImg" src="">
</div>

<script>
function openFotoModal(src){
    document.getElementById("modalFoto").style.display = "flex";
    document.getElementById("modalFotoImg").src = src;
}

function closeFotoModal(){
    document.getElementById("modalFoto").style.display = "none";
}
</script>

</body>
</html>