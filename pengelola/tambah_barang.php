<?php
session_start();
include "../config/database.php";

$q = mysqli_query($conn, "SELECT MAX(id) as terakhir FROM barang");
$d = mysqli_fetch_assoc($q);

$nomor = $d['terakhir'] + 1;
$kode_otomatis = "BMD-" . str_pad($nomor, 3, "0", STR_PAD_LEFT);

if ($_SERVER['REQUEST_METHOD'] === "POST") {

    $kode = strtoupper(mysqli_real_escape_string($conn, trim($_POST['kode'])));
    $nama = ucwords(strtolower(mysqli_real_escape_string($conn, trim($_POST['nama']))));
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $satuan   = mysqli_real_escape_string($conn, $_POST['satuan']);
    $harga    = preg_replace("/[^0-9]/", "", $_POST['harga']);
    $stok     = mysqli_real_escape_string($conn, $_POST['stok']);
    $lokasi   = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $tanggal_masuk = mysqli_real_escape_string($conn, $_POST['tanggal_masuk']);
    $kondisi  = mysqli_real_escape_string($conn, $_POST['kondisi']);


$foto = '';

/* VALIDASI FOTO WAJIB */
if (!isset($_FILES['foto']) || $_FILES['foto']['error'] != 0) {
    echo "<script>
            alert('Foto barang wajib diunggah!');
            window.location='tambah_barang.php';
            </script>";
    exit;
}

/* PROSES UPLOAD FOTO */
$folder = "../assets/img/barang/";

$nama_file = $_FILES['foto']['name'];
$tmp_file  = $_FILES['foto']['tmp_name'];

$ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
$allowed = ['jpg','jpeg','png','webp'];

if (!in_array($ext, $allowed)) {
    echo "<script>
            alert('Format foto harus JPG, JPEG, PNG, atau WEBP!');
            window.location='tambah_barang.php';
            </script>";
    exit;
}

$foto = 'barang_' . time() . '_' . rand(100,999) . '.' . $ext;

move_uploaded_file($tmp_file, $folder . $foto);
    $cek = mysqli_query($conn, "SELECT id FROM barang WHERE kode='$kode'");
    if (mysqli_num_rows($cek) > 0) {
        echo "<script>
                alert('Kode barang sudah digunakan!');
                window.location='tambah_barang.php';
                </script>";
        exit;
    }


mysqli_query($conn, "INSERT INTO barang
(kode, nama, kategori, satuan, harga, stok, lokasi, tanggal_masuk, kondisi, foto_awal, foto_terbaru )
VALUES (
    '$kode',
    '$nama',
    '$kategori',
    '$satuan',
    '$harga',
    '$stok',
    '$lokasi',
    '$tanggal_masuk',
    '$kondisi',
    '$foto',
    '$foto'
)
");

mysqli_query($conn,"
    INSERT INTO aktivitas_sistem
    (judul, deskripsi)
    VALUES
    (
        'Data Barang Ditambahkan',
        'Pengelola menambahkan data barang baru dengan kode $kode dan nama barang $nama.'
    )
");

    header("Location: input_data_barang.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Barang</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">


    <style>
        .form-container{
            position:relative;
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
    </style>
</head>
<body>

<div class="form-container">
    
    <a href="input_data_barang.php" class="btn-back-icon">
    <i class="fas fa-arrow-left"></i>
    </a>
    
    <h2>Tambah Barang</h2>
    <p class="form-subtitle">Silakan isi data barang dengan lengkap.</p>

    <form method="POST" class="form-box" enctype="multipart/form-data">

        <label>Kode Barang <span style="color:red"></span></label>
        <input type="text" name="kode" value="<?= $kode_otomatis ?>"
        readonly
        style="background:#f1f5f9; cursor:not-allowed;">

        <label>Nama Barang <span style="color:red"></span></label>
        <input type="text"
        name="nama"
        placeholder="Masukkan nama barang"
        required
        oninput="
        this.value = this.value.toLowerCase().replace(/\b\w/g, function(c){
            return c.toUpperCase();
        });
        ">
        <label>Kategori <span style="color:red"></span></label>
        <select name="kategori" required>
            <option value="">-- Pilih Kategori --</option>
            <option value="Furnitur">Furnitur</option>
            <option value="Elektronik dan Mesin">Elektronik dan Mesin</option>
            <option value="Komputer dan Periferal">Komputer dan Periferal</option>
            <option value="Kendaraan">Kendaraan</option>
            <option value="Gedung dan Bangunan">Gedung dan Bangunan</option>
            <option value="Kebersihan">Kebersihan</option>
            <option value="Perlengkapan Ruangan">Perlengkapan Ruangan</option>
            <option value="ATK">ATK</option>
        </select>

        <label>Satuan <span style="color:red"></span></label>
        <input type="text" name="satuan" value="unit" readonly>

        <label>Harga <span style="color:red"></span></label>
        <input type="number" name="harga" required>

        <label>Stok <span style="color:red"></span></label>
        <input type="number" name="stok" required>

        <label>Lokasi <span style="color:red"></span></label>
        <select name="lokasi" required>
            <option value="">-- Pilih Lokasi --</option>
            <option value="Kantor Induk">Kantor Induk</option>
            <option value="UPTD">UPTD</option>
        </select>

        <label>Tanggal Masuk</label>
            <input
                type="date"
                name="tanggal_masuk"
                id="tanggal_masuk"
                value="<?= date('Y-m-d') ?>"
                onclick="bukaKalender(this)"
                onfocus="bukaKalender(this)"
                required>

            <script>
            function bukaKalender(input){
                if(input.showPicker){
                    input.showPicker();
                }
            }
            </script>

        <label>Kondisi <span style="color:red"></span></label>
        <select name="kondisi" required>
            <option value="">-- Pilih Kondisi --</option>
            <option value="Baik">Baik</option>
            <option value="Rusak Ringan">Rusak Ringan</option>
            <option value="Rusak Berat">Rusak Berat</option>  
        </select>

        <label>Foto Barang <span style=></span></label>
        <small style="display:block;color:#dc2626;margin-bottom:6px;">
            Foto barang wajib diunggah.
        </small>
        <input type="file" name="foto" accept="image/*" required>
        
        <div class="button-group">
        <button type="submit" class="btn-save">Simpan</button>
</div>

</form>
</div>

</body>
</html>