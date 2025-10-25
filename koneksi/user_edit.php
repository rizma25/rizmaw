<?php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Ambil data dari POST
    $id = (int)$_POST['user_id'];
    $username = $_POST['user_username'];
    $password = $_POST['user_pass'];
    $role = (int)$_POST['user_role'];
    $status = (int)$_POST['user_status'];

    // Validasi
    if (empty($username) || empty($id)) {
        header("Location: manajemen.php?status=gagal&pesan=Data tidak lengkap.");
        exit();
    }

    // Cek apakah password diisi atau tidak
    if (!empty($password)) {
        // Jika password diisi, update password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $query = "UPDATE users SET user_username=?, user_pass=?, user_role=?, user_status=? WHERE user_id=?";
        $stmt = $koneksi->prepare($query);
        $stmt->bind_param("ssiii", $username, $hashed_password, $role, $status, $id);
    } else {
        // Jika password kosong, jangan update password
        $query = "UPDATE users SET user_username=?, user_role=?, user_status=? WHERE user_id=?";
        $stmt = $koneksi->prepare($query);
        $stmt->bind_param("siii", $username, $role, $status, $id);
    }

    // Eksekusi dan alihkan
    if ($stmt->execute()) {
        header("Location: ../manajemen.php?status=sukses&pesan=Data pengguna berhasil diperbarui.");
    } else {
        header("Location: manajemen.php?status=gagal&pesan=" . urlencode($stmt->error));
    }

    $stmt->close();
    $koneksi->close();
} else {
    header("Location: manajemen.php");
    exit();
}
?>