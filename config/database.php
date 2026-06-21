<?php

date_default_timezone_set('Asia/Jayapura');

$host = "localhost";
$user = "root";
$pass = "";
$db   = "bmd_system";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Gagal terhubung ke database: " . mysqli_connect_error());
}
?>