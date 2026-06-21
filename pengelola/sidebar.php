<div class="sidebar sidebar-pengelola">

    <div class="logo-area">
        <img src="../assets/img/logo.png" class="logo">
        <h3>Sistem BMD</h3>
        <p>Pengelola</p>
    </div>

    <ul class="menu">

        <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
            <a href="dashboard.php">
                <span><i class="fa-solid fa-chart-line"></i></span> Dashboard
            </a>
        </li>

        <li class="<?= basename($_SERVER['PHP_SELF']) == 'input_data_barang.php' ? 'active' : '' ?>">
            <a href="input_data_barang.php">
                <span><i class="fa-solid fa-box"></i></span> Data Barang
            </a>
        </li>

        <li class="<?= basename($_SERVER['PHP_SELF']) == 'stok_opname.php' ? 'active' : '' ?>">
            <a href="stok_opname.php">
                <span><i class="fa-solid fa-book"></i></span> Stok Opname
            </a>
        </li>

        <li class="<?= basename($_SERVER['PHP_SELF']) == 'laporan_inventaris.php' ? 'active' : '' ?>">
            <a href="laporan_inventaris.php">
                <span><i class="fa-solid fa-file-lines"></i></span> Laporan Inventaris
            </a>
        </li>

        <li>
            <a href="verifikasi_penerimaan.php">
                <i class="fa-solid fa-circle-check"></i>
                <span>Verifikasi Permintaan</span>
            </a>
        </li>

        <li class="<?= basename($_SERVER['PHP_SELF']) == 'berita_acara.php' ? 'active' : '' ?>">
            <a href="berita_acara.php">
                <span><i class="fa-solid fa-file"></i></span> Berita Acara
            </a>
        </li>

    </ul>

    <!-- Tombol Logout Terpisah -->
    <div class="logout-section">
        <a href="../logout.php" class="logout-btn">
            <span><i class="fa-solid fa-right-from-bracket"></i></span>
            Keluar
        </a>
    </div>

</div>