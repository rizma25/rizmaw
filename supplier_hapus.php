<?php
session_start();
require_once 'koneksi.php';

$id = $_GET['id'] ?? null;
if ($id) {
    // Sebaiknya ada pengecekan apakah supplier ini terkait dengan stok
    $sql = "DELETE FROM supplier WHERE supplier_id = ?";
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "Supplier berhasil dihapus.";
    } else {
        $_SESSION['error'] = "Gagal menghapus supplier.";
    }
}
header("Location: supplier.php");
exit();
?>