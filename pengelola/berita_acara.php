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

$tanggal = date("Y-m-d");

$barang = mysqli_query($conn, "SELECT * FROM barang ORDER BY nama ASC");

$riwayat = mysqli_query($conn, "
    SELECT * FROM berita_acara 
    ORDER BY id DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Berita Acara Penghapusan / Pelelangan</title>

<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">


<style>
.form-box,
.riwayat-box{
    background:#fff;
    padding:25px;
    border-radius:18px;
    box-shadow:0 8px 20px rgba(0,0,0,.06);
    margin-bottom:25px;
}

.row{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:18px;
    margin-bottom:18px;
}

.row label{
    display:block;
    margin-bottom:8px;
    font-weight:600;
    color:#1f4c2a;
}

.row input,
.row select{
    width:100%;
    padding:12px 14px;
    border:1px solid #ddd;
    border-radius:12px;
    font-family:inherit;
}

.table-list{
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}

.table-list th{
    background:#eef6ef;
    padding:13px;
    text-align:center;
    color:#1f4c2a;
    font-size:13px;
}

.table-list td{
    padding:13px;
    border-bottom:1px solid #eee;
    text-align:center;
    font-size:14px;
}

.table-list select,
.table-list input{
    width:100%;
    padding:10px 12px;
    border:1px solid #ddd;
    border-radius:10px;
    font-family:inherit;
}

.btn-blue,
.btn-batal{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    height:44px;
    padding:0 22px;
    border:none;
    border-radius:25px;
    cursor:pointer;
    font-size:15px;
    font-weight:700;
    box-sizing:border-box;
}

.btn-blue{
    background:#e8f5e9;
    color:#1b7f43;
    box-shadow:none;
}

.btn-batal{
    background:#fee2e2;
    color:#b91c1c;
    min-width:120px;
}

.btn-batal:hover{
    background:#fecaca;
}

.btn-secondary{
    background:#e5e7eb;
    color:#374151;
    border:none;
    padding:10px 18px;
    border-radius:20px;
    cursor:pointer;
    font-weight:700;
}

.btn-secondary:hover{
    background:#d1d5db;
}

.btn-hapus-item{
    width:38px;
    height:38px;
    border:none;
    border-radius:12px;
    background:#fee2e2;
    color:#dc2626;
    cursor:pointer;
    transition:.2s;
}

.btn-hapus-item:hover{
    background:#fecaca;
    transform:scale(1.05);
}

.badge-danger{
    background:#fdecec;
    color:#c0392b;
    padding:5px 12px;
    border-radius:20px;
    font-size:12px;
    font-weight:600;
}

.badge-success{
    background:#d4f8d8;
    color:#1c7c32;
    padding:5px 12px;
    border-radius:20px;
    font-size:12px;
    font-weight:600;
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

.action-buttons{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:25px;
    margin-top:25px;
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
    width:750px;
    max-width:95%;
    padding:26px;
    border-radius:18px;
    box-shadow:0 20px 50px rgba(0,0,0,.25);
}

.modal-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:18px;
}

.modal-header h3{
    margin:0;
    color:#1f4c2a;
}

.modal-close{
    border:none;
    background:transparent;
    font-size:28px;
    cursor:pointer;
}

@media(max-width:900px){
    .row{
        grid-template-columns:1fr;
    }

    .action-buttons{
        flex-direction:column;
        align-items:stretch;
    }

    .btn-blue,
    .btn-batal{
        width:100%;
    }
}

.btn-pdf{
    background:#2563eb;
    color:white;
    border:none;
    padding:10px 18px;
    border-radius:20px;
    cursor:pointer;
    font-weight:700;
}

.btn-pdf:hover{
    background:#1d4ed8;
}

.info-ba{
    padding:12px 14px;
    border-radius:8px;
    color:#166534;
    font-size:14px;
    margin-bottom:15px;
}


.footer-ba{
    margin-top:25px;
    border-top:1px solid #e5e7eb;
    padding-top:20px;
}

.info-ba{
    background:#eef7ef;
    border-left:4px solid #4fa256;
    padding:14px 16px;
    border-radius:10px;
    color:#166534;
    font-size:14px;
    margin-bottom:18px;
}

.footer-actions{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:20px;
}

.action-group{
    display:flex;
    gap:12px;
}

.btn-add{
    background:#e8f5e9;
    color:#2e7d32;
    border:none;
    padding:12px 22px;
    border-radius:12px;
    font-weight:600;
    cursor:pointer;
    display:flex;
    align-items:center;
    gap:8px;
}

.btn-add:hover{
    background:#d8eedb;
}

.footer-ba{
    margin-top:25px;
    border-top:1px solid #e5e7eb;
    padding-top:20px;
}

.info-ba{
    background:#eef7ef;
    border-left:4px solid #4fa256;
    padding:14px 16px;
    border-radius:10px;
    color:#166534;
    font-size:14px;
    margin-bottom:18px;
}

.footer-actions{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:20px;
}

.action-group{
    display:flex;
    align-items:center;
    gap:12px;
}

.btn-add{
    background:#e8f5e9;
    color:#2e7d32;
    border:none;
    padding:12px 22px;
    border-radius:12px;
    font-weight:600;
    cursor:pointer;
    display:flex;
    align-items:center;
    gap:8px;
}

.btn-add:hover{
    background:#d8eedb;
}

.btn-cancel{
    background:#ef5350;
    color:#fff;
    text-decoration:none;
}

.btn-save{
    background:#2e7d32;
    color:#fff;
    border:none;
    cursor:pointer;
    gap:8px;
    box-shadow:0 4px 12px rgba(46,125,50,.25);
}

.btn-cancel,
.btn-save{
    height:48px;
    padding:0 24px;

    display:flex;
    align-items:center;
    justify-content:center;

    border-radius:12px;
    font-weight:600;
    box-sizing:border-box;
}


</style>
</head>

<body>

<?php include "sidebar.php"; ?>

<div class="main">

<?php include "topbar.php"; ?>

<h1>Berita Acara Penghapusan / Pelelangan</h1>
<p class="subtitle">Sistem Pengelolaan Barang Milik Daerah</p>

<div class="form-box">

<form action="aksi_berita_acara.php" method="POST" enctype="multipart/form-data">

    <div class="row">
    <div>
        <label>Tanggal</label>
        <input type="date" name="tanggal" value="<?= $tanggal ?>" required>
    </div>

    <div>
        <label>Jenis</label>
        <select name="jenis" required>
            <option value="Penghapusan">Penghapusan</option>
            <option value="Pelelangan">Pelelangan</option>
        </select>
    </div>

    <div>
        <label>Lokasi</label>
        <select name="lokasi" id="filterLokasi" required>
            <option value="">-- Pilih Lokasi --</option>
            <option value="Kantor Induk">Kantor Induk</option>
            <option value="UPTD">UPTD</option>
        </select>
    </div>
</div>

        
    <div class="row" style="grid-template-columns:1fr;">
        <div>
            <label>Pejabat yang Bertanggung Jawab </label>
            <input type="text" name="pejabat" placeholder="Isi Nama" required>
        </div>
    </div>

    <hr>

    <h3>Daftar Barang</h3>

    <table class="table-list">
        <thead>
            <tr>
                <th>NO</th>
                <th>BARANG</th>
                <th>KODE</th>
                <th>STOK</th>
                <th>JUMLAH</th>
                <th>GAMBAR</th>
                <th>ALASAN</th>
                <th>AKSI</th>
            </tr>
        </thead>

        <tbody id="listBarang">
            <tr>
                <td class="no-urut">1</td>

                <td>
                    <select name="id_barang[]" class="pilih-barang" required>
                        <option value="">-- Pilih Barang --</option>

                        <?php while($b = mysqli_fetch_assoc($barang)): ?>
                            <option 
                                value="<?= $b['id'] ?>"
                                data-kode="<?= $b['kode'] ?>"
                                data-stok="<?= $b['stok'] ?>"
                                data-lokasi="<?= htmlspecialchars($b['lokasi']) ?>"
                            >
                                <?= htmlspecialchars($b['kode']) ?> - <?= htmlspecialchars($b['nama']) ?> | Stok: <?= $b['stok'] ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </td>

                <td class="kode-barang">-</td>
                <td class="stok-barang">-</td>

                <td>
                    <input type="number" name="jumlah[]" value="1" min="1" required>
                </td>

                <td>
                    <input type="file" name="foto[]" accept="image/*">
                </td>
                
                <td>
                    <input type="text" name="alasan[]" placeholder="Alasan..." required>
                </td>

                <td>
                    <button type="button" class="btn-hapus-item">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        </tbody>
    </table>

<div class="footer-ba">

    <div class="info-ba">
        <strong>Nomor berita acara akan dibuat otomatis setelah data disimpan sesuai format:</strong><br>
        <br>
    </div>

    <div class="footer-actions">

        <button type="button" id="btnTambahItem" class="btn-add">
            <i class="fas fa-plus"></i>
            Tambah Item
        </button>

        <div class="action-group">

            <a href="dashboard.php" class="btn-cancel">
                Batal
            </a>

            <button type="submit" class="btn-save">
                <i class="fas fa-save"></i>
                Simpan Berita Acara
            </button>

        </div>

    </div>

</div>

</form>

</div>

<div class="riwayat-box">

    <h3>Riwayat Berita Acara</h3>

    <div class="search-riwayat">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="searchRiwayat" placeholder="Cari berita acara...">
    </div>

    <table class="table-list" id="tableRiwayat">
        <thead>
            <tr>
                <th>NO. BA</th>
                <th>TANGGAL</th>
                <th>JENIS</th>
                <th>PEJABAT</th>
                <th>JUMLAH ITEM</th>
                <th>STATUS</th>
                <th>AKSI</th>
            </tr>
        </thead>

        <tbody>
            <?php if(mysqli_num_rows($riwayat) > 0): ?>
                <?php while($r = mysqli_fetch_assoc($riwayat)): ?>
                    <tr>
                        <td><?= $r['no_ba'] ?></td>
                        <td><?= $r['tanggal'] ?></td>
                        <td><span class="badge-danger"><?= $r['jenis'] ?></span></td>
                        <td><?= $r['pejabat'] ?></td>
                        <td><?= $r['total_item'] ?> item</td>
                        <td><span class="badge-success"><?= $r['status'] ?></span></td>
                        <td>
                        <button
                            class="aksi-view"
                            onclick="openDetail(
                                <?= $r['id'] ?>,
                                '<?= $r['no_ba'] ?>',
                                '<?= $r['tanggal'] ?>',
                                '<?= $r['jenis'] ?>',
                                '<?= addslashes($r['pejabat']) ?>'
                            )">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align:center; color:#777;">
                        Belum ada berita acara.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</div>

</div>

<div class="modal-overlay" id="modalDetail">
    <div class="modal-box">
        <div class="modal-header">
            <h3>Detail Berita Acara</h3>
        </div>

        <table class="table-list" id="detailTable">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Barang</th>
                    <th>Jumlah</th>
                    <th>Gambar</th>
                    <th>Alasan</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>

        <div style="display:flex; justify-content:space-between; gap:12px; margin-top:18px;">
            <button class="btn-secondary" onclick="closeDetail()">
                Tutup
            </button>

        <a
            id="btnCetakBA"
            href="#"
            target="_blank"
            class="btn-pdf"
            style="text-decoration:none;display:inline-flex;align-items:center;gap:8px;"
        >
            <i class="fa-solid fa-file-pdf"></i>
            Cetak PDF
        </a>
        </div>

    </div>
</div>

<script>

let detailBA = {};

function updateNomor(){
    document.querySelectorAll("#listBarang tr").forEach((row, index) => {
        row.querySelector(".no-urut").innerText = index + 1;
    });
}

function updateKodeStok(select){
    let option = select.options[select.selectedIndex];
    let row = select.closest("tr");

    let kode = option.getAttribute("data-kode") || "-";
    let stok = option.getAttribute("data-stok") || "-";

    row.querySelector(".kode-barang").innerText = kode;
    row.querySelector(".stok-barang").innerText = stok;
}

document.getElementById("btnTambahItem").addEventListener("click", function(){

    let tbody = document.getElementById("listBarang");

    let row = `
        <tr>
            <td class="no-urut"></td>

            <td>
                <select name="id_barang[]" class="pilih-barang" required>
                    <option value="">-- Pilih Barang --</option>

                    <?php
                    mysqli_data_seek($barang, 0);
                    while($b = mysqli_fetch_assoc($barang)):
                    ?>
                        <option 
                            value="<?= $b['id'] ?>"
                            data-kode="<?= $b['kode'] ?>"
                            data-stok="<?= $b['stok'] ?>"
                            data-lokasi="<?= htmlspecialchars($b['lokasi']) ?>"
                        >
                            <?= htmlspecialchars($b['kode']) ?> - <?= htmlspecialchars($b['nama']) ?> | Stok: <?= $b['stok'] ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </td>

            <td class="kode-barang">-</td>
            <td class="stok-barang">-</td>

            <td>
                <input type="number" name="jumlah[]" value="1" min="1" required>
            </td>

            <td>
                <input type="file" name="foto[]" accept="image/*">
            </td>

            <td>
                <input type="text" name="alasan[]" placeholder="Alasan..." required>
            </td>

            <td>
                <button type="button" class="btn-hapus-item">
                    <i class="fas fa-trash"></i>
                </button>
            </td>
        </tr>
    `;

    tbody.insertAdjacentHTML("beforeend", row);
    updateNomor();
});

document.addEventListener("change", function(e){
    if(e.target.classList.contains("pilih-barang")){
        updateKodeStok(e.target);
    }
});

document.addEventListener("click", function(e){
    let tombol = e.target.closest(".btn-hapus-item");

    if(tombol){
        let jumlahBaris = document.querySelectorAll("#listBarang tr").length;

        if(jumlahBaris > 1){
            tombol.closest("tr").remove();
            updateNomor();
        } else {
            alert("Minimal harus ada 1 barang.");
        }
    }
});

function openDetail(id,no,tanggal,jenis,pejabat){

    detailBA = {
        no: no,
        tanggal: tanggal,
        jenis: jenis,
        pejabat: pejabat
    };

    document.getElementById("btnCetakBA").href =
        "cetak_detail_ba.php?id=" + id;

    fetch("berita_acara_detail_ajax.php?id=" + id)
    .then(res => res.text())
    .then(html => {
        document.querySelector("#detailTable tbody").innerHTML = html;
        document.getElementById("modalDetail").style.display = "flex";
    });
}

function closeDetail(){
    document.getElementById("modalDetail").style.display = "none";
}

document.getElementById("modalDetail").addEventListener("click", function(e){
    if(e.target === this){
        closeDetail();
    }
});

const searchRiwayat = document.getElementById('searchRiwayat');

if(searchRiwayat){
    searchRiwayat.addEventListener('input', function(){
        let keyword = this.value.toLowerCase();

        document.querySelectorAll('#tableRiwayat tbody tr').forEach(row => {
            let text = row.innerText.toLowerCase();
            row.style.display = text.includes(keyword) ? '' : 'none';
        });
    });
}

function filterBarangByLokasi(){
    const lokasiDipilih = document.getElementById("filterLokasi").value;

    document.querySelectorAll(".pilih-barang").forEach(select => {
        select.value = "";

        select.querySelectorAll("option").forEach(option => {
            const lokasiBarang = option.getAttribute("data-lokasi");

            if (!lokasiBarang || lokasiDipilih === "" || lokasiBarang === lokasiDipilih) {
                option.hidden = false;
            } else {
                option.hidden = true;
            }
        });

        const row = select.closest("tr");
        row.querySelector(".kode-barang").innerText = "-";
        row.querySelector(".stok-barang").innerText = "-";
    });
}

document.getElementById("filterLokasi").addEventListener("change", filterBarangByLokasi);

</script>

</body>
</html>