<?php
session_start();
require_once 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $nama = trim($_POST['nama']);
    $telepon = trim($_POST['telepon']);
    $alamat = trim($_POST['alamat']);
    $status = $_POST['status'];

    if (empty($nama) || empty($id)) {
        $_SESSION['error'] = "Data tidak valid.";
    } else {
        $sql = "UPDATE supplier SET supplier_nama=?, supplier_telepon=?, supplier_alamat=?, supplier_status=? WHERE supplier_id=?";
        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "sssii", $nama, $telepon, $alamat, $status, $id);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Data supplier berhasil diperbarui.";
        } else {
            $_SESSION['error'] = "Gagal memperbarui data supplier.";
        }
    }
}
header("Location: supplier.php");
exit();
?>