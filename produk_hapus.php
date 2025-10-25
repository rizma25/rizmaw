<?php
session_start();
require_once 'koneksi.php';

// Mengaktifkan pelaporan error mysqli sebagai exception.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Cek jika user sudah login
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    $_SESSION['error'] = "Anda harus login untuk melakukan aksi ini.";
    header("Location: login.php");
    exit;
}

// Pastikan ada parameter ID dari URL dan valid
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Permintaan tidak valid. ID Produk tidak ditemukan.";
    header("Location: produk.php");
    exit();
}

// Menggunakan (int) untuk keamanan
$id_produk = (int)$_GET['id'];
$stmt_transaksi = null;
$stmt_produk = null;

try {
    // Memulai transaksi
    mysqli_begin_transaction($koneksi);

    // LANGKAH 1: HAPUS RIWAYAT DATA TERKAIT (misalnya: transaksi)
    // PENTING: Pastikan tabel transaksi Anda benar-benar menggunakan kolom 'barang_id'
    // Jika nama tabel/kolomnya beda, sesuaikan di baris ini.
    $sql_transaksi = "DELETE FROM transaksi WHERE barang_id = ?";
    $stmt_transaksi = mysqli_prepare($koneksi, $sql_transaksi);
    mysqli_stmt_bind_param($stmt_transaksi, "i", $id_produk);
    mysqli_stmt_execute($stmt_transaksi);

    // LANGKAH 2: HAPUS PRODUK UTAMA
    // Menggunakan nama tabel 'barang' dan kolom 'barang_id' sesuai file produk.php Anda
    $sql_produk = "DELETE FROM barang WHERE barang_id = ?";
    $stmt_produk = mysqli_prepare($koneksi, $sql_produk);
    mysqli_stmt_bind_param($stmt_produk, "i", $id_produk);
    mysqli_stmt_execute($stmt_produk);

    // Cek apakah produk benar-benar terhapus
    if (mysqli_stmt_affected_rows($stmt_produk) > 0) {
        $_SESSION['success'] = "Produk berhasil dihapus secara permanen.";
    } else {
        $_SESSION['error'] = "Produk tidak ditemukan atau sudah dihapus sebelumnya.";
    }

    // Jika semua berhasil, simpan perubahan
    mysqli_commit($koneksi);

} catch (mysqli_sql_exception $e) {
    // Jika ada error, batalkan semua perubahan
    mysqli_rollback($koneksi);
    // Tampilkan pesan error yang lebih spesifik untuk membantu debugging
    $_SESSION['error'] = "Gagal menghapus produk. Pesan Error: " . $e->getMessage();

} finally {
    // Selalu tutup statement dan koneksi
    if ($stmt_transaksi) {
        mysqli_stmt_close($stmt_transaksi);
    }
    if ($stmt_produk) {
        mysqli_stmt_close($stmt_produk);
    }
    mysqli_close($koneksi);
}

// Arahkan kembali ke halaman daftar produk
header("Location: produk.php");
exit();
?>