<?php
session_start();
include "config/database.php";

$error = "";

if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];

    if ($role === "sekretaris" || $role === "bendahara") {
        header("Location: pengelola/dashboard.php");
        exit;
    }

    if ($role === "penerima") {
        header("Location: penerima/dashboard_penerima.php");
        exit;
    }

    session_destroy();
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' LIMIT 1");
    $user = mysqli_fetch_assoc($query);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = $user;

    if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'];

    if ($role === "sekretaris" || $role === "bendahara") {
        header("Location: pengelola/dashboard.php");
        exit;
    }

    if ($role === "penerima") {
        header("Location: penerima/dashboard_penerima.php");
        exit;
    }

    session_destroy();
    header("Location: login.php");
    exit;
}
    } else {
        $error = "Username atau password salah!";
    }
}
?>

<link rel="stylesheet" href="assets/css/login.css?v=99">
<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<body>

<div class="login-page">
    <div class="login-card">

        <div class="login-header">
            <img src="assets/img/Logo.png?v=20" alt="Logo Papua" class="login-logo">
            <h1>Sistem Pengelolaan BMD</h1>
            <p>Dinas Kehutanan Provinsi Papua Barat</p>
        </div>

        <?php if ($error): ?>
            <div class="login-alert"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST" class="login-form">
            <label>Username</label>
            <input type="text" name="username" autocomplete="off" required>

            <label>Password</label>
            <div class="password-wrapper">
                <input
                    type="password"
                    name="password"
                    id="password"
                    autocomplete="current-password"
                    required
                >

                <span class="toggle-password" onclick="togglePassword()">
                    <i class="bi bi-eye" id="eyeIcon"></i>
                </span>
            </div>

            <button type="submit" class="login-btn">Masuk</button>

            <p class="login-forgot" onclick="toggleInfo()">Lupa username?</p>
        </form>

        <div class="login-info" id="infoAkun">
            <h3>Informasi Akun Penerima</h3>

            <p><b>Sekretariat</b><br>Username : sekretariat</p>
            <p><b>Bidang Tata Hutan dan Pemanfaatan Kawasan</b><br>Username : tata_hutan</p>
            <p><b>Bidang Pengelolaan Hutan Produksi Lestari</b><br>Username : pengelolaan_hutan</p>
            <p><b>Bidang Pembinaan Hutan dan Perhutanan Sosial</b><br>Username : pembinaan_hutan</p>
            <p><b>Bidang Perlindungan dan Penyuluhan Kehutanan</b><br>Username : perlindungan_hutan</p>
        </div>

    </div>
</div>

<script>
function toggleInfo() {
    document.getElementById("infoAkun").classList.toggle("aktif");
}
</script>

<script>
function togglePassword() {

    const password = document.getElementById("password");
    const eyeIcon = document.getElementById("eyeIcon");

    if (password.type === "password") {

        password.type = "text";

        eyeIcon.classList.remove("bi-eye");
        eyeIcon.classList.add("bi-eye-slash");

    } else {

        password.type = "password";

        eyeIcon.classList.remove("bi-eye-slash");
        eyeIcon.classList.add("bi-eye");

    }

}
</script>

</body>