<?php
session_start();
require_once 'koneksi.php';

// Cek jika metode adalah POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['kategori_id'];
    $nama = $_POST['kategori_name'];
    $status = $_POST['kategori_status'];

    // Validasi
    if (empty($id)) {
        $_SESSION['error'] = "ID Kategori tidak valid.";
        header("Location: kategori.php");
        exit();
    }

    // --- PERUBAHAN DARI PDO KE MYSQLI ---
    // Gunakan prepared statement
    $sql = "UPDATE kategori SET kategori_name = ?, kategori_status = ? WHERE kategori_id = ?";
    
    $stmt = mysqli_prepare($koneksi, $sql);

    if ($stmt) {
        // Bind parameter
        mysqli_stmt_bind_param($stmt, "sii", $nama, $status, $id);

        // Eksekusi
        if (mysqli_stmt_execute($stmt)) {
            // Cek apakah ada baris yang benar-benar terupdate
            if (mysqli_stmt_affected_rows($stmt) > 0) {
                $_SESSION['success'] = "Data kategori berhasil diperbarui.";
            } else {
                $_SESSION['success'] = "Tidak ada perubahan pada data."; // Atau bisa dianggap 'success'
            }
        } else {
            $_SESSION['error'] = "Gagal memperbarui kategori: " . mysqli_error($koneksi);
        }
        mysqli_stmt_close($stmt);
    } else {
        $_SESSION['error'] = "Gagal menyiapkan query: " . mysqli_error($koneksi);
    }
    // --- AKHIR PERUBAHAN ---

} else {
    $_SESSION['error'] = "Akses tidak sah.";
}

header("Location: kategori.php");
exit();
?>