<?php
session_start();
require_once '../koneksi.php'; // Sesuaikan path ini jika perlu

// Pastikan hanya pengguna yang sudah login yang bisa menjalankan proses ini.
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    $_SESSION['error_message'] = "Akses ditolak. Silakan login terlebih dahulu.";
    header("Location: ../login.php"); // Sesuaikan path ini jika perlu
    exit();
}

// Proses hanya akan berjalan jika data dikirim melalui metode POST.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['barang_id'], $_POST['jumlah'])) {
    
    $barang_id = (int)$_POST['barang_id'];
    $jumlah = (int)$_POST['jumlah'];
    $supplier_id = $_POST['supplier_id'] ?? null;

    // Set supplier_id ke NULL jika string kosong, agar valid untuk database
    if (empty($supplier_id)) {
        $supplier_id = null;
    }

    if ($barang_id <= 0 || $jumlah <= 0) {
        $_SESSION['error_message'] = "Produk atau jumlah yang dimasukkan tidak valid.";
        header("Location: ../inventory.php"); // Sesuaikan path ini jika perlu
        exit();
    }

    mysqli_begin_transaction($koneksi);

    try {
        // 1. Catat transaksi di tabel stok dengan supplier_id
        $sql_insert = "INSERT INTO stok (stok_barang, supplier_id, stok_qty, stok_status, stok_transaksi_terakhir) VALUES (?, ?, ?, 1, NOW())";
        $stmt_insert = mysqli_prepare($koneksi, $sql_insert);
        mysqli_stmt_bind_param($stmt_insert, "iii", $barang_id, $supplier_id, $jumlah);
        mysqli_stmt_execute($stmt_insert);

        // 2. Update jumlah stok di tabel master 'barang'.
        $sql_update = "UPDATE barang SET barang_stok = barang_stok + ? WHERE barang_id = ?";
        $stmt_update = mysqli_prepare($koneksi, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "ii", $jumlah, $barang_id);
        mysqli_stmt_execute($stmt_update);

        mysqli_commit($koneksi);
        $_SESSION['success_message'] = "Stok berhasil ditambahkan!";

    } catch (mysqli_sql_exception $exception) {
        mysqli_rollback($koneksi);
        $_SESSION['error_message'] = "Terjadi kesalahan pada database: " . $exception->getMessage();
    }

} else {
    $_SESSION['error_message'] = "Permintaan tidak valid atau data tidak lengkap.";
}

header("Location: ../inventory.php"); // Sesuaikan path ini jika perlu
exit();
?>