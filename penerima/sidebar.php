<div class="sidebar sidebar-penerima">

    <div class="logo-area">
        <img src="../assets/img/logo.png" class="logo">
        <h3>Sistem BMD</h3>
        <p>Penerima</p>
    </div>

    <ul class="menu">

        <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard_penerima.php' ? 'active' : '' ?>">
            <a href="dashboard_penerima.php">
                <span><i class="fa-solid fa-chart-line"></i></span>
                Dashboard
            </a>
        </li>

        <li class="<?= basename($_SERVER['PHP_SELF']) == 'permintaan_barang.php' ? 'active' : '' ?>">
            <a href="permintaan_barang.php">
                <span><i class="fa-solid fa-box-open"></i></span>
                Permintaan Barang
            </a>
        </li>

        <li class="<?= basename($_SERVER['PHP_SELF']) == 'laporan_barang_diterima.php' ? 'active' : '' ?>">
            <a href="laporan_barang_diterima.php">
                <span><i class="fa-solid fa-file-lines"></i></span>
                Laporan Barang Diterima
            </a>
        </li>

    </ul>

    <div class="logout-section">
        <a href="../logout.php" class="logout-btn">
            <span><i class="fa-solid fa-right-from-bracket"></i></span>
            Keluar
        </a>
    </div>

</div>