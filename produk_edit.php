<?php
session_start();
require_once 'koneksi.php';

// Cek login
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['barang_id'];
    $kode = $_POST['barang_kode'];
    $nama = $_POST['barang_nama'];
    $kategori = $_POST['barang_kategori'];
    $harga_beli = $_POST['barang_harga_beli']; 
    $harga_jual = $_POST['barang_harga_jual'];
    $stok_baru = (int)$_POST['barang_stok'];
    $stok_minimum = $_POST['barang_stok_minimum'];
    $status = $_POST['barang_status'];

    // --- PERUBAHAN DARI PDO KE MYSQLI (DENGAN TRANSAKSI) ---
    mysqli_begin_transaction($koneksi);

    try {
        // Ambil stok lama sebelum diupdate
        $stmt_stok_lama = mysqli_prepare($koneksi, "SELECT barang_stok FROM barang WHERE barang_id = ?");
        mysqli_stmt_bind_param($stmt_stok_lama, "i", $id);
        mysqli_stmt_execute($stmt_stok_lama);
        mysqli_stmt_bind_result($stmt_stok_lama, $stok_lama_db);
        mysqli_stmt_fetch($stmt_stok_lama);
        $stok_lama = (int)$stok_lama_db;
        mysqli_stmt_close($stmt_stok_lama);

        // Update data barang
        $sql_update = "UPDATE barang SET 
                    barang_kode = ?, barang_nama = ?, barang_kategori = ?, 
                    barang_harga_beli = ?, barang_harga_jual = ?, barang_stok = ?, 
                    barang_stok_minimum = ?, barang_status = ? 
                WHERE barang_id = ?";
        
        $stmt_update = mysqli_prepare($koneksi, $sql_update);
        mysqli_stmt_bind_param($stmt_update, "ssisdsiii", $kode, $nama, $kategori, $harga_beli, $harga_jual, $stok_baru, $stok_minimum, $status, $id);
        
        if (!mysqli_stmt_execute($stmt_update)) {
            throw new Exception(mysqli_error($koneksi));
        }
        
        // Hitung selisih stok untuk mencatat transaksi
        $selisih_stok = $stok_baru - $stok_lama;

        if ($selisih_stok != 0) {
            $tipe = ($selisih_stok > 0) ? 'masuk' : 'keluar';
            $jumlah = abs($selisih_stok);

            $sql_transaksi = "INSERT INTO transaksi (barang_id, jumlah, tipe, keterangan) VALUES (?, ?, ?, 'Penyesuaian Stok (Edit)')";
            $stmt_transaksi = mysqli_prepare($koneksi, $sql_transaksi);
            mysqli_stmt_bind_param($stmt_transaksi, "iis", $id, $jumlah, $tipe);
            
            if (!mysqli_stmt_execute($stmt_transaksi)) {
                throw new Exception(mysqli_error($koneksi));
            }
        }

        // Jika semua berhasil
        mysqli_commit($koneksi);
        $_SESSION['success'] = "Data produk berhasil diperbarui.";

    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $_SESSION['error'] = "Gagal memperbarui produk: " . $e->getMessage();
    }
    // --- AKHIR PERUBAHAN ---

} else {
    $_SESSION['error'] = "Akses tidak sah.";
}

header("Location: produk.php");
exit();
?>