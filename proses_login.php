<?php
session_start();
include 'koneksi.php'; 

$username = $_POST['username'];
$password = $_POST['password'];

// Menggunakan prepared statement untuk keamanan
$stmt = $koneksi->prepare("SELECT user_id, user_username, user_pass, user_role FROM users WHERE user_username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    
    // Verifikasi password
    if (password_verify($password, $user['user_pass'])) {
        // Login berhasil, set semua sesi yang dibutuhkan
        $_SESSION['is_logged_in'] = true;
        $_SESSION['username'] = $user['user_username'];
        $_SESSION['login_status'] = true;
        $_SESSION['user_id'] = $user['user_id'];
        
        // Mengubah role dari angka menjadi teks (admin/kasir/owner)
        $role_text = '';
        switch ($user['user_role']) {
            case 1: $role_text = 'admin'; break;
            case 2: $role_text = 'kasir'; break;
            case 3: $role_text = 'owner'; break;
            default: $role_text = 'kasir'; // Default jika tidak terdefinisi
        }
        $_SESSION['user_role'] = $role_text;

        // ==========================================================
        // PERBAIKAN DI SINI: Arahkan ke halaman berdasarkan role
        // ==========================================================
        if ($role_text === 'kasir') {
            // Jika kasir, arahkan ke halaman Point of Sale (POS)
            header("Location: pos.php"); 
        } else {
            // Jika admin atau owner, arahkan ke halaman Dashboard
            header("Location: index.php");
        }
        exit(); // Penting: Hentikan eksekusi script setelah redirect

    }
}

// Jika username atau password salah, kembalikan ke halaman login dengan pesan error
header("Location: login.php?error=1");
exit();
?>