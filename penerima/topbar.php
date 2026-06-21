<?php
if (!isset($conn)) {
    include "../config/database.php";
}

$bidang_login = mysqli_real_escape_string($conn, $_SESSION['user']['bidang']);

$qNotif = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM notifikasi
    WHERE role='penerima'
    AND bidang='$bidang_login'
    AND status='Belum Dibaca'
");

$notif = mysqli_fetch_assoc($qNotif);
$jumlahNotif = $notif['total'] ?? 0;

$qListNotif = mysqli_query($conn, "
    SELECT *
    FROM notifikasi
    WHERE role='penerima'
    AND bidang='$bidang_login'
    ORDER BY created_at DESC
    LIMIT 5
");
?>

<style>
.topbar{
    position:relative;
    z-index:9999;
}

.notif-wrapper{
    position:relative;
}

.notif-icon{
    position:relative;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:38px;
    height:38px;
    border:none;
    background:transparent;
    cursor:pointer;
    font-size:20px;
    color:#1f2937;
}

.notif-badge{
    position:absolute;
    top:-6px;
    right:-6px;
    min-width:18px;
    height:18px;
    padding:0 5px;
    background:#e53935;
    color:#fff;
    border-radius:999px;
    font-size:11px;
    font-weight:700;
    display:flex;
    align-items:center;
    justify-content:center;
    border:2px solid #fff;
}

.notif-dropdown{
    display:none;
    position:absolute;
    top:48px;
    right:0;
    width:360px;
    max-height:380px;
    overflow-y:auto;
    background:#fff;
    border-radius:16px;
    box-shadow:0 15px 40px rgba(0,0,0,.15);
    z-index:99999 !important;
}

.notif-dropdown.show{
    display:block;
}

.notif-header{
    padding:15px 18px;
    background:#f8fafc;
    border-bottom:1px solid #e5e7eb;
    display:flex;
    justify-content:space-between;
    align-items:center;
    position:sticky;
    top:0;
    z-index:10;
}

.notif-header b{
    color:#1f4c2a;
    font-size:15px;
}

.notif-header small{
    color:#6b7280;
    font-size:12px;
}

.notif-item{
    display:block;
    padding:14px 18px;
    text-decoration:none;
    color:#1f2937;
    border-bottom:1px solid #f1f1f1;
    transition:.2s;
}

.notif-item:hover{
    background:#f3f8f4;
}

.notif-item.unread{
    background:#f0fdf4;
}

.notif-title{
    font-weight:700;
    font-size:14px;
    margin-bottom:5px;
    color:#1f4c2a;
}

.notif-message{
    font-size:13px;
    line-height:1.5;
    color:#4b5563;
}

.notif-time{
    margin-top:7px;
    font-size:11px;
    color:#9ca3af;
}

.notif-empty{
    padding:20px;
    text-align:center;
    color:#777;
    font-size:13px;
}
</style>

<div class="topbar topbar-penerima">

    <div class="notif-wrapper">
        <button type="button" class="notif-icon" onclick="toggleNotif()">
            <i class="fa-regular fa-bell"></i>

            <?php if ($jumlahNotif > 0): ?>
                <span class="notif-badge"><?= $jumlahNotif ?></span>
            <?php endif; ?>
        </button>

        <div class="notif-dropdown" id="notifDropdown">
            <div class="notif-header">
                <b>Notifikasi</b>
                <small><?= $jumlahNotif ?> belum dibaca</small>
            </div>

            <?php if(mysqli_num_rows($qListNotif) > 0): ?>
                <?php while($n = mysqli_fetch_assoc($qListNotif)): ?>

                    <?php
                    if ($n['judul'] == 'Permintaan Disetujui') {
                        $link = 'laporan_barang_diterima.php';
                    } elseif ($n['judul'] == 'Permintaan Ditolak') {
                        $link = 'permintaan_barang.php';
                    } else {
                        $link = 'dashboard_penerima.php';
                    }
                    ?>

                    <a href="baca_notifikasi.php?id=<?= $n['id'] ?>&to=<?= urlencode($link) ?>"
                        class="notif-item <?= $n['status'] == 'Belum Dibaca' ? 'unread' : ''; ?>">

                        <div class="notif-title">
                            <?= htmlspecialchars($n['judul']) ?>
                        </div>

                        <div class="notif-message">
                            <?= htmlspecialchars($n['pesan']) ?>
                        </div>

                        <div class="notif-time">
                            <?= date('d-m-Y H:i', strtotime($n['created_at'])) ?>
                        </div>
                    </a>

                <?php endwhile; ?>
            <?php else: ?>
                <div class="notif-empty">Tidak ada notifikasi</div>
            <?php endif; ?>
        </div>
    </div>

    <span><?= $_SESSION["user"]["bidang"] ?></span>
    <div class="avatar">👤</div>
</div>

<script>
function toggleNotif(){
    document.getElementById('notifDropdown').classList.toggle('show');
}

document.addEventListener('click', function(e){
    const wrapper = document.querySelector('.notif-wrapper');

    if(wrapper && !wrapper.contains(e.target)){
        document.getElementById('notifDropdown').classList.remove('show');
    }
});
</script>