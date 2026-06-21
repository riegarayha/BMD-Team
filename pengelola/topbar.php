<?php
if (!isset($conn)) {
    include "../config/database.php";
}

$qNotif = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM notifikasi
    WHERE role='pengelola'
    AND status='Belum Dibaca'
");

$notif = mysqli_fetch_assoc($qNotif);
$jumlahNotif = $notif['total'] ?? 0;

$listNotif = mysqli_query($conn, "
    SELECT id, judul, pesan, status, created_at
    FROM notifikasi
    WHERE role='pengelola'
    ORDER BY created_at DESC
    LIMIT 5
");
?>

<div class="topbar">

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

            <?php if (mysqli_num_rows($listNotif) > 0): ?>
                <?php while($n = mysqli_fetch_assoc($listNotif)): ?>
                    <a href="baca_notifikasi.php?id=<?= $n['id']; ?>&to=verifikasi_penerimaan.php"
                        class="notif-item <?= $n['status'] == 'Belum Dibaca' ? 'unread' : ''; ?>">

                        <div class="notif-title">
                            <?= htmlspecialchars($n['judul']); ?>
                        </div>

                        <div class="notif-message">
                            <?= htmlspecialchars($n['pesan']); ?>
                        </div>

                        <div class="notif-time">
                            <?= date('d-m-Y H:i', strtotime($n['created_at'])); ?>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="notif-empty">
                    Belum ada notifikasi.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <span><?= $_SESSION["user"]["username"] ?></span>
    <div class="avatar">👤</div>
</div>

<style>
<style>
.topbar{
    position:relative;
    z-index:99999 !important;
    overflow:visible !important;
}

.notif-wrapper{
    position:relative;
    z-index:100000 !important;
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
    z-index:100001 !important;
}

.notif-badge{
    position:absolute;
    top:-4px;
    right:-4px;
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
    top:55px;
    right:0;
    width:340px;
    background:#fff;
    border-radius:16px;
    box-shadow:0 15px 40px rgba(0,0,0,.15);
    overflow:hidden;
    z-index:100002 !important;
}

.notif-dropdown.show{
    display:block;
}

.notif-header{
    padding:15px 18px;
    border-bottom:1px solid #eee;
    display:flex;
    justify-content:space-between;
    align-items:center;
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
    color:#374151;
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
</style>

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