<?php
session_start();
require_once 'koneksi.php';

// Cek jika user sudah login
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    $_SESSION['error'] = "Anda harus login untuk melakukan aksi ini.";
    header("Location: login.php");
    exit;
}

// Hanya proses jika metode adalah POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Ambil data dari form
    $nama = trim($_POST['kategori_name']);
    $status = (int)$_POST['kategori_status'];

    // Validasi sederhana
    if (empty($nama)) {
        $_SESSION['error'] = "Nama kategori tidak boleh kosong.";
        header("Location: kategori.php");
        exit();
    }

    // --- MENGGUNAKAN KODE MYSQLI YANG BENAR ---
    $sql = "INSERT INTO kategori (kategori_name, kategori_status) VALUES (?, ?)";
    
    // Menyiapkan statement dengan variabel $koneksi (BUKAN $pdo)
    $stmt = mysqli_prepare($koneksi, $sql);
    
    if ($stmt) {
        // Bind parameter ke placeholder ('s' untuk string, 'i' untuk integer)
        mysqli_stmt_bind_param($stmt, "si", $nama, $status);
        
        // Eksekusi statement
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Kategori baru berhasil ditambahkan.";
        } else {
            // Cek jika error karena duplikat entry
            if (mysqli_errno($koneksi) == 1062) {
                $_SESSION['error'] = "Gagal menambahkan: Nama kategori '{$nama}' sudah ada.";
            } else {
                $_SESSION['error'] = "Terjadi error saat menyimpan ke database: " . mysqli_error($koneksi);
            }
        }
        // Tutup statement
        mysqli_stmt_close($stmt);
    } else {
        $_SESSION['error'] = "Gagal menyiapkan query: " . mysqli_error($koneksi);
    }
    // --- AKHIR PERUBAHAN ---

} else {
    $_SESSION['error'] = "Akses tidak sah.";
}

// Redirect kembali ke halaman kategori
header("Location: kategori.php");
exit();
?>