<?php
session_start();
include "../config/database.php";

header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

$tanggal_opname = $data['tanggal_opname'] ?? '';
$petugas_opname = mysqli_real_escape_string($conn, $data['petugas_opname'] ?? '');
$data_barang = $data['data_barang'] ?? [];

if ($tanggal_opname == '' || $petugas_opname == '' || empty($data_barang)) {
    echo json_encode([
        "success" => false,
        "message" => "Tanggal, petugas, dan data barang wajib diisi!"
    ]);
    exit;
}

$total_barang  = count($data_barang);
$jumlah_sesuai = 0;
$jumlah_kurang = 0;
$jumlah_lebih  = 0;

$detail_data = [];

foreach ($data_barang as $item) {
    $id_barang = (int) $item['id_barang'];
    $stok_fisik = (int) $item['stok_fisik'];
    $ket = mysqli_real_escape_string($conn, $item['keterangan'] ?? '');

    $q = mysqli_query($conn, "SELECT stok FROM barang WHERE id='$id_barang'");
    $b = mysqli_fetch_assoc($q);

    if (!$b) {
        continue;
    }

    $stok_sistem = (int) $b['stok'];
    $selisih = $stok_fisik - $stok_sistem;

    if ($selisih == 0) {
        $status = "Sesuai";
        $jumlah_sesuai++;
    } elseif ($selisih < 0) {
        $status = "Kurang";
        $jumlah_kurang++;
    } else {
        $status = "Lebih";
        $jumlah_lebih++;
    }

    $detail_data[] = [
        "id_barang" => $id_barang,
        "stok_sistem" => $stok_sistem,
        "stok_fisik" => $stok_fisik,
        "selisih" => $selisih,
        "status" => $status,
        "keterangan" => $ket
    ];
}

mysqli_query($conn, "
    INSERT INTO stok_opname
    (tanggal_opname, petugas_opname, total_barang, jumlah_sesuai, jumlah_kurang, jumlah_lebih, status)
    VALUES
    ('$tanggal_opname', '$petugas_opname', '$total_barang', '$jumlah_sesuai', '$jumlah_kurang', '$jumlah_lebih', 'Disimpan')
");

$id_opname = mysqli_insert_id($conn);

if (!$id_opname) {
    echo json_encode([
        "success" => false,
        "message" => "Gagal menyimpan data stok opname!"
    ]);
    exit;
}

mysqli_query($conn,"
    INSERT INTO aktivitas_sistem
    (judul, deskripsi)
    VALUES
    (
        'Stok Opname Disimpan',
        'Pengelola menyimpan hasil stok opname tanggal $tanggal_opname dengan total $total_barang barang.'
    )
");

foreach ($detail_data as $d) {
    mysqli_query($conn, "
        INSERT INTO stok_opname_detail
        (id_opname, id_barang, stok_sistem, stok_fisik, selisih, status, keterangan)
        VALUES
        (
            '$id_opname',
            '{$d['id_barang']}',
            '{$d['stok_sistem']}',
            '{$d['stok_fisik']}',
            '{$d['selisih']}',
            '{$d['status']}',
            '{$d['keterangan']}'
        )
    ");
}

echo json_encode([
    "success" => true,
    "message" => "Hasil stok opname berhasil disimpan!"
]);
exit;