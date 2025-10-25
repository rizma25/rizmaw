<?php
// Ganti seluruh isi file koneksi/user_simpan.php dengan ini
session_start(); // Praktik yang baik untuk memulai sesi
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username = $_POST['user_username'];
    $password = $_POST['user_pass'];                                                            
    $role = $_POST['user_role'];
    $status = $_POST['user_status'];
    $date = date('Y-m-d H:i:s');

    if (empty($username) || empty($password) || empty($role) || !isset($status)) {
        header("Location: ../manajemen.php?status=gagal&pesan=Semua kolom wajib diisi.");
        exit;
    }

    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    $query = "INSERT INTO users (user_username, user_pass, user_role, user_status, created_at) VALUES (?, ?, ?, ?, ?)";
    
    $stmt = $koneksi->prepare($query);
    $stmt->bind_param("ssiis", $username, $hashed_password, $role, $status, $date);

    if ($stmt->execute()) {
        header("Location: ../manajemen.php?status=sukses&pesan=Pengguna baru berhasil ditambahkan.");
    } else {
        // PERBAIKAN: Tambahkan ../ agar kembali ke folder utama
        header("Location: ../manajemen.php?status=gagal&pesan=" . urlencode($stmt->error));
    }

    $stmt->close();
    $koneksi->close();

} else {
    // Jika diakses langsung, arahkan ke halaman utama yang relevan
    header("Location: ../manajemen.php");
    exit();
}

// Tidak perlu $koneksi->close(); lagi di sini, karena sudah ada di dalam blok if
?>