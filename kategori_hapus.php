<?php
session_start();
require_once 'koneksi.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    $_SESSION['error'] = "Anda harus login untuk melakukan aksi ini.";
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Permintaan tidak valid. ID Kategori tidak ditemukan.";
    header("Location: kategori.php");
    exit();
}

$id = (int)$_GET['id'];
$stmt_update = null;
$stmt_delete = null;

try {
    mysqli_begin_transaction($koneksi);

    
    $sql_update = "UPDATE produk SET kategori_id = NULL WHERE kategori_id = ?";
    $stmt_update = mysqli_prepare($koneksi, $sql_update);
    mysqli_stmt_bind_param($stmt_update, "i", $id);
    mysqli_stmt_execute($stmt_update);

    $sql_delete = "DELETE FROM kategori WHERE kategori_id = ?";
    $stmt_delete = mysqli_prepare($koneksi, $sql_delete);
    mysqli_stmt_bind_param($stmt_delete, "i", $id);
    mysqli_stmt_execute($stmt_delete);

    if (mysqli_stmt_affected_rows($stmt_delete) > 0) {
        $_SESSION['success'] = "Kategori berhasil dihapus secara permanen. Produk terkait kini tidak memiliki kategori.";
    } else {
        $_SESSION['error'] = "Kategori tidak ditemukan atau sudah dihapus sebelumnya.";
    }

    mysqli_commit($koneksi);

} catch (mysqli_sql_exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['error'] = "Terjadi kesalahan pada database: " . $e->getMessage();

} finally {
    if ($stmt_update) {
        mysqli_stmt_close($stmt_update);
    }
    if ($stmt_delete) {
        mysqli_stmt_close($stmt_delete);
    }
    mysqli_close($koneksi);
}

header("Location: kategori.php");
exit();
?>