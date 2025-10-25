<?php
session_start();
require_once 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = trim($_POST['nama']);
    $telepon = trim($_POST['telepon']);
    $alamat = trim($_POST['alamat']);
    $status = $_POST['status'];

    if (empty($nama)) {
        $_SESSION['error'] = "Nama supplier tidak boleh kosong.";
    } else {
        $sql = "INSERT INTO supplier (supplier_nama, supplier_telepon, supplier_alamat, supplier_status) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "sssi", $nama, $telepon, $alamat, $status);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Supplier baru berhasil ditambahkan.";
        } else {
            $_SESSION['error'] = "Gagal menambahkan supplier.";
        }
    }
}
header("Location: supplier.php");
exit();
?>