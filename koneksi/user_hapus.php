<?php
include 'koneksi.php';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // Query DELETE menggunakan prepared statement
    $query = "DELETE FROM users WHERE user_id = ?";
    $stmt = $koneksi->prepare($query);
    $stmt->bind_param("i", $id);

    // Eksekusi dan alihkan
    if ($stmt->execute()) {
        header("Location: ../manajemen.php?status=sukses&pesan=Pengguna berhasil dihapus.");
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