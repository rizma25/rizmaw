<?php
// ==========================================================
// AWAL DARI BLOK PERBAIKAN
// ==========================================================

// Selalu mulai sesi di awal
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah ada pesan sukses dari halaman pendaftaran
if (isset($_SESSION['pesan_sukses'])) {
    
    // Simpan pesan untuk ditampilkan nanti
    $pesan_sukses = $_SESSION['pesan_sukses'];
    
    // HAPUS SEMUA SESI LAMA (ini akan mencegah redirect otomatis dan memaksa login baru)
    $_SESSION = array(); // Kosongkan array sesi
    session_destroy();   // Hancurkan file sesi di server
    session_start();     // Mulai sesi baru yang bersih
    
    // Kembalikan pesan sukses ke sesi yang baru agar bisa ditampilkan di bawah
    $_SESSION['pesan_untuk_ditampilkan'] = $pesan_sukses;
} 
// JIKA TIDAK datang dari registrasi, jalankan pengecekan login standar
else if (isset($_SESSION['is_logged_in']) && $_SESSION['is_logged_in'] === true) {
    header("location: index.php");
    exit;
}

// ==========================================================
// AKHIR DARI BLOK PERBAIKAN
// ==========================================================
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stokku - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .login-container { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { max-width: 400px; padding: 2rem; box-shadow: 0 0 20px rgba(0,0,0,0.05); border: none; border-radius: 1rem; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="card login-card">
            <div class="card-body">
                <div class="text-center mb-4">
                    <img src="stokku.png" alt="logo" width="80">
                    <h3 class="mt-3">Selamat Datang!</h3>
                    <p class="text-muted">Silakan masuk untuk melanjutkan.</p>
                </div>

                <?php 
                // Tampilkan pesan sukses dari pendaftaran
                if(isset($_SESSION['pesan_untuk_ditampilkan'])){
                    echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['pesan_untuk_ditampilkan']) . '</div>';
                    unset($_SESSION['pesan_untuk_ditampilkan']); // Hapus setelah ditampilkan
                }
                
                // Tampilkan pesan error login
                if (isset($_GET['error'])): ?>
                    <div class="alert alert-danger">Username atau password salah.</div>
                <?php endif; ?>

                <?php 
                // Tampilkan pesan sukses logout
                if (isset($_GET['status']) && $_GET['status'] == 'logout_sukses'): ?>
                    <div class="alert alert-success">Anda telah berhasil logout.</div>
                <?php endif; ?>

                <form action="proses_login.php" method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" name="username" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary">Login</button>
                    </div>
                </form>
                 <div class="text-center mt-3">
                    <p>Belum punya akun? <a href="register.php">Daftar di sini</a></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>