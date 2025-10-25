<?php
session_start();
require_once '../koneksi.php';

// Pastikan hanya admin yang bisa mengakses
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $barang_id = (int)$_POST['barang_id'];
    $stok_fisik = (int)$_POST['stok_fisik'];
    $admin_id = $_SESSION['user_id']; // Asumsikan user_id ada di session

    mysqli_begin_transaction($koneksi);

    try {
        // 1. Ambil stok saat ini dari tabel barang (dengan lock untuk keamanan)
        $sql_get_stok = "SELECT barang_stok FROM barang WHERE barang_id = ? FOR UPDATE";
        $stmt_get_stok = mysqli_prepare($koneksi, $sql_get_stok);
        mysqli_stmt_bind_param($stmt_get_stok, "i", $barang_id);
        mysqli_stmt_execute($stmt_get_stok);
        $result_stok = mysqli_stmt_get_result($stmt_get_stok);
        $data_barang = mysqli_fetch_assoc($result_stok);
        
        if (!$data_barang) {
            throw new Exception("Barang tidak ditemukan.");
        }
        $stok_sistem = (int)$data_barang['barang_stok'];

        // 2. Hitung selisih
        $selisih = $stok_fisik - $stok_sistem;

        // 3. Jika ada selisih, buat catatan di tabel 'stok'
        if ($selisih != 0) {
            $stok_status = ($selisih > 0) ? 1 : 2; // 1: Masuk, 2: Keluar
            $qty = abs($selisih);
            $keterangan = "Stock Opname"; // Keterangan bisa disederhanakan

            // ======================= PERBAIKAN PADA QUERY INSERT =======================
            // Menambahkan 'stok_transaksi_terakhir' dan 'NOW()'
            $sql_insert_stok = "INSERT INTO stok (stok_barang, stok_qty, stok_status, stok_keterangan, stok_user, stok_transaksi_terakhir) VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt_insert_stok = mysqli_prepare($koneksi, $sql_insert_stok);
            mysqli_stmt_bind_param($stmt_insert_stok, "iiisi", $barang_id, $qty, $stok_status, $keterangan, $admin_id);
            mysqli_stmt_execute($stmt_insert_stok);
            // ========================= AKHIR PERBAIKAN =========================


            // 4. Update stok utama di tabel 'barang'
            $sql_update_barang = "UPDATE barang SET barang_stok = ? WHERE barang_id = ?";
            $stmt_update_barang = mysqli_prepare($koneksi, $sql_update_barang);
            mysqli_stmt_bind_param($stmt_update_barang, "ii", $stok_fisik, $barang_id);
            mysqli_stmt_execute($stmt_update_barang);
        }

        mysqli_commit($koneksi);
        $_SESSION['success_message'] = "Stock opname berhasil disimpan. Stok telah disesuaikan.";

    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $_SESSION['error_message'] = "Gagal melakukan stock opname: " . $e->getMessage();
    }

    header("Location: ../inventory.php");
    exit;

} else {
    header("Location: ../inventory.php");
    exit;
}
?>