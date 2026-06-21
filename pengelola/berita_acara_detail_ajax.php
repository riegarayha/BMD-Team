<?php
include "../config/database.php";

$id = $_GET['id'] ?? '';

$q = mysqli_query($conn, "
    SELECT d.*, b.nama 
    FROM berita_acara_detail d
    JOIN barang b ON d.id_barang = b.id
    WHERE d.id_ba = '$id'
");

$no = 1;
while($d = mysqli_fetch_assoc($q)){
    echo "
    <tr>
        <td>{$no}</td>
        <td>{$d['nama']}</td>
        <td>{$d['jumlah']}</td>
        <td>{$d['alasan']}</td>
    </tr>";
    $no++;
}
