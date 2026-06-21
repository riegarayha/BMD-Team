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

// Ambil barang
$barang = mysqli_query($conn, "SELECT * FROM barang ORDER BY nama ASC");

// Nomor otomatis
$today = date("d-m-Y");
$kode = "BK-" . date("Y") . rand(100, 999);

// Riwayat barang keluar
$riwayat = mysqli_query($conn, "SELECT * FROM barang_keluar ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Barang Keluar - Sistem BMD</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.1/css/all.min.css">
</head>

<body>
<?php include "sidebar.php"; ?>

<div class="main">

    <div class="topbar">
        <span><?= $_SESSION["user"]["email"] ?></span>
        <div class="avatar">👤</div>
    </div>

    <h1>Barang Keluar</h1>
    <p class="subtitle">Sistem Pengelolaan Barang Milik Daerah</p>

    <!-- FORM PERMINTAAN -->
    <div class="form-box">
        <form action="aksi_barang_keluar.php" method="POST" id="formBarangKeluar">

            <h2>Form Permintaan Barang Keluar</h2>

            <div class="row">
                <div style="flex:1">
                    <label>Nomor Permintaan</label>
                    <input type="text" name="no_dok" value="<?= $kode ?>" readonly>
                </div>

                <div style="flex:1">
                    <label>Tanggal Permintaan *</label>
                    <input type="date" name="tanggal" value="<?= $today ?>" required>
                </div>
            </div>

            <div class="row">
                <div style="flex:1">
                    <label>bidang Penerima *</label>
                    <select name="bidang" required>
                        <option value="">-- Pilih Bidang--</option>
                        <option>Bidang Pembinaan Hutan Dan Perhutanan Sosial</option>
                        <option>Bidang Tata Hutan Dan Pemanfaatan Kawasan</option>
                        <option>Bidang Pengelolaan DAS & Rehabilitasi Hutan</option>
                        <option>Bidang Perlindungan Hutan</option>
                    </select>
                </div>

                <div style="flex:1">
                    <label>Pejabat Penerima *</label>
                    <input type="text" name="pejabat" placeholder="Nama pejabat penerima" required>
                </div>
            </div>

            <h3>Daftar Barang Diminta</h3>

            <table class="table-list">
                <thead>
                    <tr>
                        <th>NO</th>
                        <th>BARANG</th>
                        <th>STOK TERSEDIA</th>
                        <th>JUMLAH DIMINTA</th>
                        <th>KEPERLUAN</th>
                        <th>AKSI</th>
                    </tr>
                </thead>

                <tbody id="list-barang">

                    <?php mysqli_data_seek($barang, 0); ?>
                    <tr>
                        <td>1</td>
                        <td>
                            <select name="barang[]" class="barangSelect" required>
                                <option value="">-- Pilih Barang --</option>
                                <?php while ($b = mysqli_fetch_assoc($barang)): ?>
                                    <option value="<?= $b['id'] ?>" data-stok="<?= $b['stok'] ?>">
                                        <?= $b['nama'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </td>
                        <td class="stok">-</td>
                        <td><input type="number" name="jumlah[]" min="0" value="0" required></td>
                        <td><input type="text" name="keperluan[]" placeholder="Keperluan..." required></td>
                        <td><button type="button" class="btn-danger delete-row">🗑️</button></td>
                    </tr>

                </tbody>
            </table>

            <button type="button" id="addItem" class="btn-blue" style="margin-top:15px">+ Tambah Item</button>

            <div class="row" style="margin-top:20px;">
                <button type="reset" class="btn-danger">Batal</button>
                <button class="btn-blue">✈ Kirim Permintaan</button>
            </div>

        </form>
    </div>

    <!-- RIWAYAT -->
    <div class="form-box">
        <h2>Riwayat Barang Keluar</h2>

        <table class="table-list">
            <thead>
                <tr>
                    <th>NO. PERMINTAAN</th>
                    <th>TANGGAL</th>
                    <th>BIDANG</th>
                    <th>PEJABAT</th>
                    <th>TOTAL ITEM</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>

            <tbody>
                <?php while($r = mysqli_fetch_assoc($riwayat)): ?>
                <tr>
                    <td><?= $r['no_dok'] ?></td>
                    <td><?= $r['tanggal'] ?></td>
                    <td><?= $r['bidang'] ?></td>
                    <td><?= $r['pejabat'] ?></td>
                    <td><?= $r['total_item'] ?> item</td>
                    <td>
                        <?php if ($r['status'] == "Disetujui"): ?>
                            <span class="status-success">Disetujui</span>
                        <?php else: ?>
                            <span class="status-wait">Menunggu</span>
                        <?php endif; ?>
                    </td>
                    <td>👁️</td>
                </tr>
                <?php endwhile; ?>
            </tbody>

        </table>
    </div>

</div>

<!-- SCRIPT -->
<script>
let rowCount = 1;

// ============= UPDATE STOK =============
document.addEventListener("change", function(e){
    if (e.target.classList.contains("barangSelect")) {
        let stok = e.target.options[e.target.selectedIndex].dataset.stok || "-";
        e.target.closest("tr").querySelector(".stok").innerText = stok;
    }
});

// ============= TAMBAH ITEM =============
document.getElementById("addItem").addEventListener("click", function(){
    rowCount++;

    let table = document.getElementById("list-barang");
    let row = document.createElement("tr");

    row.innerHTML = `
        <td>${rowCount}</td>
        <td>
            <select name="barang[]" class="barangSelect" required>
                <option value="">-- Pilih Barang --</option>
                <?php mysqli_data_seek($barang, 0); while($b = mysqli_fetch_assoc($barang)): ?>
                    <option value="<?= $b['id'] ?>" data-stok="<?= $b['stok'] ?>">
                        <?= $b['nama'] ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </td>
        <td class="stok">-</td>
        <td><input type="number" name="jumlah[]" min="0" value="0" required></td>
        <td><input type="text" name="keperluan[]" placeholder="Keperluan..." required></td>
        <td><button type="button" class="btn-danger delete-row">🗑️</button></td>
    `;

    table.appendChild(row);
});

// ============= HAPUS ITEM =============
document.addEventListener("click", function(e){
    if (e.target.classList.contains("delete-row")) {
        e.target.closest("tr").remove();
    }
});
</script>

</body>
</html>
