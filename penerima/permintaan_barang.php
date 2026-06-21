<?php
session_start();


if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'penerima') {
    header("Location: ../login.php");
    exit;
}

include "../config/database.php";

/* NOMOR PERMINTAAN OTOMATIS */
$tahun = date("Y");

$qKode = mysqli_query($conn, "
    SELECT no_permintaan
    FROM penerimaan_barang
    WHERE no_permintaan LIKE 'PRM-$tahun%'
    ORDER BY id DESC
    LIMIT 1
");

if (mysqli_num_rows($qKode) > 0) {
    $data = mysqli_fetch_assoc($qKode);
    $lastNumber = substr($data['no_permintaan'], -3);
    $urutan = (int)$lastNumber + 1;
} else {
    $urutan = 1;
}

$no_permintaan = "PRM-" . $tahun . str_pad($urutan, 3, "0", STR_PAD_LEFT);

/* SIMPAN PERMINTAAN MULTI ITEM */
if (isset($_POST['simpan'])) {

    $no_permintaan = mysqli_real_escape_string($conn, $_POST['no_permintaan']);
    $bidang        = mysqli_real_escape_string($conn, $_SESSION['user']['bidang']);
    $id_barang = $_POST['id_barang'] ?? [];
    $jumlah    = $_POST['jumlah'] ?? [];
    $keperluan_umum = mysqli_real_escape_string(
    $conn,
    $_POST['keperluan_umum']
);

    if (count($id_barang) == 0) {
        $_SESSION['error'] = "Minimal pilih satu barang.";
        header("Location: permintaan_barang.php");
        exit;
    }

    mysqli_begin_transaction($conn);

    try {

        $status = "Menunggu";

        /* AMBIL BARANG PERTAMA UNTUK ISI KOLOM LAMA */
        $id_barang_pertama = (int)$id_barang[0];

        $qBarangPertama = mysqli_query($conn, "
            SELECT * FROM barang WHERE id='$id_barang_pertama'
        ");

        $barangPertama = mysqli_fetch_assoc($qBarangPertama);

        if (!$barangPertama) {
            throw new Exception("Barang pertama tidak ditemukan.");
        }

        $kode_barang_lama = mysqli_real_escape_string($conn, $barangPertama['kode']);
        $nama_barang_lama = mysqli_real_escape_string($conn, $barangPertama['nama']);
        $kondisi_lama     = mysqli_real_escape_string($conn, $barangPertama['kondisi']);
        $jumlah_lama      = (int)$jumlah[0];
        $kep = $keperluan_umum;

        /* SIMPAN HEADER KE TABEL penerimaan_barang */
        $queryHeader = mysqli_query($conn, "
            INSERT INTO penerimaan_barang
            (
                no_permintaan,
                tanggal,
                bidang,
                kode_barang,
                nama_barang,
                jumlah,
                keperluan,
                kondisi,
                status
            )
            VALUES
            (
                '$no_permintaan',
                CURDATE(),
                '$bidang',
                '$kode_barang_lama',
                '$nama_barang_lama',
                '$jumlah_lama',
                '$keperluan_umum',
                '$kondisi_lama',
                '$status'
            )
        ");

        if (!$queryHeader) {
            throw new Exception("Gagal simpan header: " . mysqli_error($conn));
        }

        $id_permintaan = mysqli_insert_id($conn);

        /* SIMPAN DETAIL BARANG */
        for ($i = 0; $i < count($id_barang); $i++) {

            $id_brg = (int)$id_barang[$i];
            $jml    = (int)$jumlah[$i];
            $kep = $keperluan_umum;

            if ($id_brg <= 0) {
                throw new Exception("Barang belum dipilih.");
            }

            if ($jml <= 0) {
                throw new Exception("Jumlah permintaan tidak valid.");
            }

            $qBarang = mysqli_query($conn, "
                SELECT * FROM barang WHERE id='$id_brg'
            ");

            $barang = mysqli_fetch_assoc($qBarang);

            if (!$barang) {
                throw new Exception("Barang tidak ditemukan.");
            }

            $stok_tersedia = (int)$barang['stok'];

            if ($jml > $stok_tersedia) {
                throw new Exception("Jumlah permintaan untuk barang " . $barang['nama'] . " melebihi stok tersedia.");
            }

            $queryDetail = mysqli_query($conn, "
                INSERT INTO penerimaan_barang_detail
                (
                    id_permintaan,
                    id_barang,
                    jumlah,
                    keperluan
                )
                VALUES
                (
                    '$id_permintaan',
                    '$id_brg',
                    '$jml',
                    '$kep'
                )
            ");

            if (!$queryDetail) {
                throw new Exception("Gagal simpan detail: " . mysqli_error($conn));
            }
        }

        mysqli_query($conn, "
            INSERT INTO notifikasi
            (role, judul, pesan, status)
            VALUES
            (
                'pengelola',
                'Permintaan Barang Baru',
                'Bidang $bidang mengajukan permintaan barang nomor $no_permintaan dan menunggu verifikasi.',
                'Belum Dibaca'
            )
        ");

        mysqli_query($conn, "
            INSERT INTO aktivitas_sistem
            (judul, deskripsi)
            VALUES
            (
                'Permintaan Barang Baru',
                'Bidang $bidang mengajukan permintaan barang nomor $no_permintaan.'
            )
        ");

        mysqli_commit($conn);

        $_SESSION['success'] = "Permintaan barang berhasil dikirim.";
        header("Location: dashboard_penerima.php");
        exit;

    } catch (Exception $e) {

        mysqli_rollback($conn);

        $_SESSION['error'] = $e->getMessage();
        header("Location: permintaan_barang.php");
        exit;
    }
}

/* DATA BARANG */
$dataBarang = mysqli_query($conn, "SELECT * FROM barang ORDER BY nama ASC");

/* SIMPAN DATA BARANG KE ARRAY UNTUK JS */
$barangOptions = [];
while ($b = mysqli_fetch_assoc($dataBarang)) {
    $barangOptions[] = $b;
}

/* RIWAYAT */
$bidang_login = mysqli_real_escape_string($conn, $_SESSION['user']['bidang']);

$riwayat = mysqli_query($conn, "
    SELECT *
    FROM penerimaan_barang
    WHERE bidang='$bidang_login'
    ORDER BY id DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Permintaan Barang - Sistem BMD</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
.main{
    margin-left:260px;
    padding:32px;
    min-height:100vh;
    background:#f3f8f4;
}

.form-box,
.table-box{
    background:#fff;
    padding:25px;
    border-radius:18px;
    box-shadow:0 8px 20px rgba(0,0,0,.06);
    margin-bottom:25px;
}

.form-grid{
    display:grid;
    grid-template-columns:repeat(2,1fr);
    gap:18px;
}

.form-group label{
    display:block;
    margin-bottom:8px;
    font-weight:600;
    color:#1f4c2a;
}

.form-group input,
.form-group select,
.form-group textarea{
    width:100%;
    padding:12px 14px;
    border:1px solid #ddd;
    border-radius:12px;
    font-family:inherit;
}

.btn-submit{
    background:linear-gradient(135deg,#1d9658,#379e75);
    color:#fff;
    border:none;
    padding:12px 28px;
    border-radius:30px;
    font-weight:600;
    cursor:pointer;
    margin-top:20px;
}

.table{
    width:100%;
    border-collapse:collapse;
}

.table th{
    background:#eef6ef;
    padding:13px;
    text-align:left;
    color:#1f4c2a;
}

.table td{
    padding:13px;
    border-bottom:1px solid #eee;
}

.item-table input,
.item-table select{
    width:100%;
    padding:10px 12px;
    border:1px solid #ddd;
    border-radius:10px;
}

.btn-add{
    background:#e8f5e9;
    color:#1b7f43;
    border:none;
    padding:10px 18px;
    border-radius:25px;
    font-weight:700;
    cursor:pointer;
    margin-top:15px;
}

.btn-delete{
    background:#fee2e2;
    color:#b91c1c;
    border:none;
    padding:8px 12px;
    border-radius:12px;
    cursor:pointer;
}

.badge{
    padding:5px 12px;
    border-radius:20px;
    font-size:12px;
    font-weight:600;
}

.badge-warning{background:#fff8e1;color:#f57f17;}
.badge-success{background:#e8f5e9;color:#2e7d32;}
.badge-danger{background:#ffebee;color:#c62828;}
.badge-diterima{background:#e3f2fd;color:#1565c0;}
.badge-secondary{background:#e5e7eb;color:#4b5563;}

.btn-batal,
.btn-detail{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:38px;
    height:32px;
    border:none;
    border-radius:12px;
    text-decoration:none;
    font-size:13px;
    font-weight:700;
    cursor:pointer;
    margin:2px;
}

.btn-batal{
    background:#fee2e2;
    color:#b91c1c;
}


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
    width:520px;
    max-width:90%;
    border-radius:18px;
    padding:26px;
    box-shadow:0 20px 50px rgba(0,0,0,.25);
}

.modal-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:18px;
}

.modal-header h2{
    margin:0;
    color:#1f4c2a;
    font-size:22px;
}

.modal-close{
    border:none;
    background:transparent;
    font-size:28px;
    cursor:pointer;
}

.modal-actions{
    display:flex;
    justify-content:flex-end;
    gap:14px;
    margin-top:28px;
}

.btn-modal-cancel,
.btn-modal-danger{
    min-width:110px;
    padding:11px 18px;
    border-radius:30px;
    border:none;
    font-size:14px;
    font-weight:700;
    text-align:center;
    text-decoration:none;
    cursor:pointer;
}

.btn-modal-cancel{
    background:#e5e7eb;
    color:#374151;
}

.btn-modal-danger{
    background:#dc3545;
    color:#fff;
}

.toast-error{
    position:fixed;
    top:50%;
    left:50%;
    transform:translate(-50%, -50%);
    background:#ffffff;
    color:#c62828;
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

.toast-error i{
    font-size:22px;
    color:#c62828;
}

.search-riwayat{
    position:relative;
    margin:15px 0 20px;
    max-width:380px;
}

.search-riwayat i{
    position:absolute;
    left:14px;
    top:50%;
    transform:translateY(-50%);
    color:#6b7280;
}

.search-riwayat input{
    width:100%;
    padding:12px 14px 12px 42px;
    border:1px solid #ddd;
    border-radius:30px;
    font-family:inherit;
    outline:none;
}

.search-riwayat input:focus{
    border-color:#1d9658;
}

.detail-info{
    background:#eef8f0;
    padding:14px 18px;
    border-radius:12px;
    margin-bottom:16px;
    line-height:1.8;
}

.detail-list{
    width:100%;
    border-collapse:collapse;
    margin-top:12px;
}

.detail-list th,
.detail-list td{
    padding:12px 14px;
    border-bottom:1px solid #eee;
    vertical-align:middle;
}

.detail-list th{
    background:#eef6ef;
    color:#1f4c2a;
    text-align:left;
}


.action-buttons{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:25px;
    margin-top:20px;
}

.btn-add{
    margin-top:0;
    min-width:180px;
}

.btn-submit{
    margin-top:0;
    min-width:200px;
}

.aksi-view{
    background:#dbeafe;
    color:#1d4ed8;
    border:none;
    width:35px;
    height:32px;
    border-radius:10px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    font-size:16px;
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
<?php unset($_SESSION['error']); ?>
<?php endif; ?>

<h1>Permintaan Barang</h1>
<p class="subtitle">Ajukan permintaan barang kepada Pengelola BMD</p>

<div class="form-box">
    <h3>Form Permintaan Barang</h3>
    <h3 style="margin-bottom:25px;"></h3>

    <form method="POST">
        <div class="form-grid">

            <div class="form-group">
                <label>No Permintaan</label>
                <input type="text" name="no_permintaan" value="<?= $no_permintaan ?>" readonly>
            </div>

            <div class="form-group">
                <label>Tanggal</label>
                <input type="text" value="<?= date('d-m-Y') ?>" readonly>
            </div>

            <div class="form-group">
                <label>Bidang</label>
                <input type="text" name="bidang" value="<?= $_SESSION['user']['bidang']; ?>" readonly>
            </div>
            <div class="form-group full">
                <label>Keperluan</label>
                <textarea
                    name="keperluan_umum"
                    placeholder="Tuliskan keperluan permintaan barang..."
                    required></textarea>
            </div>
        </div>

        <br>

        <table class="table item-table" id="itemTable">
            <thead>
                <tr>
                    <th style="width:50px;">No</th>
                    <th>Barang</th>
                    <th style="width:100px;">Stok</th>
                    <th style="width:120px;">Jumlah</th>
                    <th style="width:80px;">Aksi</th>
                </tr>
            </thead>
            <tbody id="itemBody">
                <tr>
                    <td class="nomor">1</td>
                    <td>
                        <select name="id_barang[]" class="select-barang" required onchange="updateStok(this)">
                            <option value="">-- Pilih Barang --</option>
                            <?php foreach($barangOptions as $b): ?>
                                <option value="<?= $b['id'] ?>" data-stok="<?= $b['stok'] ?>">
                                    <?= htmlspecialchars($b['kode']) ?> | 
                                    <?= htmlspecialchars($b['nama']) ?> | 
                                    <?= htmlspecialchars($b['lokasi']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <input type="text" class="stok" value="-" readonly>
                    </td>
                    <td>
                        <input type="number" name="jumlah[]" min="1" required>
                    </td>
                    <td>
                        <button type="button" class="btn-delete" onclick="hapusBaris(this)">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="action-buttons">

    <button type="button" class="btn-add" onclick="tambahBaris()">
        <i class="fa-solid fa-plus"></i>
        Tambah Item
    </button>

    <button type="submit" name="simpan" class="btn-submit">
        <i class="fa-solid fa-paper-plane"></i>
        Kirim Permintaan
    </button>

</div>

    </form>
</div>
<div class="table-box">
    <h3>Riwayat Permintaan Barang</h3>

    <div class="search-riwayat">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="searchRiwayat" placeholder="Cari riwayat permintaan...">
    </div>

    <table class="table" id="tableRiwayat">
        <thead>
            <tr>
                <th>No Permintaan</th>
                <th>Tanggal</th>
                <th>Bidang</th>
                <th>Status</th>
                <th style="text-align:center;">Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php if(mysqli_num_rows($riwayat) > 0): ?>
                <?php while($r = mysqli_fetch_assoc($riwayat)): ?>
                    <tr>
                        <td><?= $r['no_permintaan'] ?></td>
                        <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
                        <td><?= $r['bidang'] ?></td>
                        <td>
                            <?php if($r['status']=="Menunggu"): ?>
                                <span class="badge badge-warning">Menunggu</span>
                            <?php elseif($r['status']=="Disetujui"): ?>
                                <span class="badge badge-success">Disetujui</span>
                            <?php elseif($r['status']=="Ditolak"): ?>
                                <span class="badge badge-danger">Ditolak</span>
                            <?php elseif($r['status']=="Diterima"): ?>
                                <span class="badge badge-diterima">Diterima</span>
                            <?php elseif($r['status']=="Dibatalkan"): ?>
                                <span class="badge badge-secondary">Dibatalkan</span>
                            <?php endif; ?>
                        </td>

                        <td style="text-align:center;">
                            <button type="button" class="aksi-view" onclick="openDetail('detail<?= $r['id'] ?>')">
                                <i class="fa-regular fa-eye"></i>
                            </button>

                            <?php if($r['status']=="Menunggu"): ?>
                                <button type="button"
                                    class="btn-batal btn-batal-modal"
                                    data-url="batalkan_permintaan.php?id=<?= $r['id'] ?>">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align:center; color:#777;">
                        Belum ada permintaan barang.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>


<!-- MODAL BATAL PERMINTAAN -->
<div class="modal-overlay" id="batalModal">
    <div class="modal-box">
        <div class="modal-header">
            <h2>Konfirmasi Pembatalan</h2>
            <button class="modal-close" onclick="closeBatalModal()">&times;</button>
        </div>

        <p>Apakah Anda yakin ingin membatalkan permintaan ini?</p>

        <div class="modal-actions">
            <button type="button" class="btn-modal-cancel" onclick="closeBatalModal()">Tidak</button>
            <a href="#" id="btnConfirmBatal" class="btn-modal-danger">Batalkan</a>
        </div>
    </div>
</div>


<!-- MODAL DETAIL PERMINTAAN -->
<?php
mysqli_data_seek($riwayat, 0);
while($r = mysqli_fetch_assoc($riwayat)):
    $idP = $r['id'];
?>

<div class="modal-overlay" id="detail<?= $r['id'] ?>">
    <div class="modal-box">
        <div class="modal-header">
            <h2>Detail Permintaan</h2>
            <button class="modal-close" onclick="closeDetail('detail<?= $r['id'] ?>')">&times;</button>
        </div>

        <div class="detail-info">
            <div><b>No Permintaan:</b> <?= $r['no_permintaan'] ?></div>
            <div><b>Bidang:</b> <?= $r['bidang'] ?></div>
            <div><b>Status:</b> <?= $r['status'] ?></div>
        </div>

        <table class="detail-list">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th style="text-align:center;">Jumlah</th>
                    <th>Keperluan</th>
                </tr>
            </thead>

            <tbody>
                <?php
                $detail = mysqli_query($conn, "
                    SELECT d.*, b.nama, b.lokasi
                    FROM penerimaan_barang_detail d
                    JOIN barang b ON d.id_barang = b.id
                    WHERE d.id_permintaan='$idP'
                ");
                ?>

                <?php if(mysqli_num_rows($detail) > 0): ?>
                    <?php while($d = mysqli_fetch_assoc($detail)): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($d['nama']) ?><br>
                                <small style="color:#6b7280;">
                                    Lokasi: <?= htmlspecialchars($d['lokasi']) ?>
                                </small>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td><?= $r['nama_barang'] ?></td>
                        <td style="text-align:center;"><?= $r['jumlah'] ?></td>
                        <td><?= $r['keperluan'] ?? '-' ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endwhile; ?>


</div>

<script>
function updateStok(select){
    let stok = select.options[select.selectedIndex].getAttribute('data-stok') || '-';
    let row = select.closest('tr');
    row.querySelector('.stok').value = stok;
}

function tambahBaris(){
    let tbody = document.getElementById('itemBody');
    let firstRow = tbody.querySelector('tr');
    let newRow = firstRow.cloneNode(true);

    newRow.querySelectorAll('input').forEach(input => {
        if(input.classList.contains('stok')){
            input.value = '-';
        }else{
            input.value = '';
        }
    });

    newRow.querySelector('select').selectedIndex = 0;

    tbody.appendChild(newRow);
    updateNomor();
}

function hapusBaris(btn){
    let tbody = document.getElementById('itemBody');

    if(tbody.querySelectorAll('tr').length <= 1){
        alert('Minimal harus ada satu barang.');
        return;
    }

    btn.closest('tr').remove();
    updateNomor();
}

function updateNomor(){
    document.querySelectorAll('#itemBody tr').forEach((row, index) => {
        row.querySelector('.nomor').innerText = index + 1;
    });
}

document.querySelectorAll('.btn-batal-modal').forEach(btn => {
    btn.addEventListener('click', function(){
        document.getElementById('btnConfirmBatal').href = this.dataset.url;
        document.getElementById('batalModal').style.display = 'flex';
    });
});

function closeBatalModal(){
    document.getElementById('batalModal').style.display = 'none';
}

document.getElementById('batalModal').addEventListener('click', function(e){
    if(e.target === this){
        closeBatalModal();
    }
});

function openDetail(id){
    document.getElementById(id).style.display = 'flex';
}

function closeDetail(id){
    document.getElementById(id).style.display = 'none';
}

setTimeout(function() {
    let toastError = document.getElementById('toastError');

    if(toastError){
        toastError.remove();
    }
}, 2500);

const searchRiwayat = document.getElementById('searchRiwayat');

if(searchRiwayat){
    searchRiwayat.addEventListener('input', function(){
        let keyword = this.value.toLowerCase();
        let rows = document.querySelectorAll('#tableRiwayat tbody tr');

        rows.forEach(row => {
            let text = row.innerText.toLowerCase();
            row.style.display = text.includes(keyword) ? '' : 'none';
        });
    });
}
</script>

</body>
</html>