<?php
// Memulai sesi untuk pesan notifikasi
session_start();

// Base URL aplikasi Anda
$base_url_app = 'http://localhost/rizmaaw/'; 

// Inisialisasi variabel
$nama = $email = "";
$nama_err = $email_err = $password_err = $konfirmasi_password_err = "";

// Proses data HANYA jika form disubmit
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Validasi Nama
    if (empty(trim($_POST["nama"]))) {
        $nama_err = "Nama lengkap tidak boleh kosong.";
    } else {
        $nama = trim($_POST["nama"]);
    }

    // 2. Validasi Email (TANPA PENGECEKAN KE DATABASE)
    if (empty(trim($_POST["email"]))) {
        $email_err = "Email tidak boleh kosong.";
    } elseif (!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)) {
        $email_err = "Format email tidak valid.";
    } else {
        $email = trim($_POST["email"]);
    }

    // 3. Validasi Password
    if (empty(trim($_POST["password"]))) {
        $password_err = "Password tidak boleh kosong.";
    } elseif (strlen(trim($_POST["password"])) < 6) {
        $password_err = "Password minimal harus 6 karakter.";
    } else {
        $password = trim($_POST["password"]);
    }
    
    // 4. Validasi Konfirmasi Password
    if (empty($password_err) && ($_POST["password"] != $_POST["konfirmasi_password"])) {
        $konfirmasi_password_err = "Konfirmasi password tidak cocok.";
    }

    // 5. Jika tidak ada error, SIMULASIKAN pendaftaran berhasil
    if (empty($nama_err) && empty($email_err) && empty($password_err) && empty($konfirmasi_password_err)) {
        
        // --- TIDAK ADA INTERAKSI DATABASE DI SINI ---
        
        // Langsung set pesan sukses dan arahkan ke halaman login
        $_SESSION['pesan_sukses'] = "Pendaftaran berhasil! Silakan login.";
        header("location: login.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Stokku Gratis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { 
            background-color: #f8f9fa; 
            display: flex; 
            flex-direction: column; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
            margin: 0; 
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; 
        }
        .register-card { 
            background-color: #ffffff; 
            padding: 25px; /* Mengurangi padding */
            border-radius: 10px; 
            box-shadow: 0 6px 20px rgba(0,0,0,0.1); 
            width: 90%; /* Lebih responsif */
            max-width: 380px; /* Mengurangi max-width */
            margin: 20px; 
            animation: fadeIn 0.5s ease-out; 
            box-sizing: border-box; /* Pastikan padding dihitung dalam lebar */
        }
        .register-card .logo { 
            display: block; 
            margin: 0 auto 15px auto; /* Mengurangi margin bawah */
            max-width: 120px; /* Mengurangi ukuran logo */
        }
        .register-card h2 { 
            font-size: 1.7rem; /* Mengurangi ukuran font */
            font-weight: 700; 
            margin-bottom: 5px; /* Mengurangi margin */
        }
        .register-card p.subtitle { 
            color: #6c757d; 
            margin-bottom: 25px; /* Mengurangi margin bawah */
            font-size: 0.95rem; /* Mengurangi ukuran font */
        }
        .form-label {
            font-size: 0.9rem; /* Mengurangi ukuran font label */
        }
        .form-control {
            font-size: 0.95rem; /* Mengurangi ukuran font input */
            padding: 0.75rem 1rem; /* Menyesuaikan padding input */
        }
        .form-control:focus { 
            border-color: #8a63d2; 
            box-shadow: 0 0 0 0.25rem rgba(111, 66, 193, 0.25); 
        }
        .btn-blue { 
            background-color: #2998d8; /* Warna biru sesuai link login */
            border-color: #2998d8; 
            font-size: 1.05rem; /* Menyesuaikan ukuran font tombol */
            padding: 0.75rem 1rem; /* Menyesuaikan padding tombol */
        }
        .btn-blue:hover { 
            background-color: #207bb4; 
            border-color: #207bb4; 
        }
        .page-footer { 
            margin-top: 25px; /* Mengurangi margin atas */
            font-size: 0.8rem; /* Mengurangi ukuran font */
            color: #777; 
            text-align: center; 
        }
        .text-center a {
            font-size: 0.9rem; /* Menyesuaikan ukuran font link */
        }
        @keyframes fadeIn { 
            from { opacity: 0; transform: translateY(20px); } 
            to { opacity: 1; transform: translateY(0); } 
        }

        /* Media Queries untuk responsif */
        @media (max-width: 576px) {
            .register-card {
                padding: 20px;
                margin: 15px;
            }
            .register-card .logo {
                max-width: 100px;
                margin-bottom: 10px;
            }
            .register-card h2 {
                font-size: 1.5rem;
            }
            .register-card p.subtitle {
                font-size: 0.9rem;
                margin-bottom: 20px;
            }
            .form-control {
                font-size: 0.9rem;
                padding: 0.65rem 0.9rem;
            }
            .btn-blue {
                font-size: 1rem;
                padding: 0.7rem 0.9rem;
            }
            .page-footer {
                margin-top: 20px;
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="text-center mb-3"> <!-- Mengurangi margin-bottom -->
            <img src="<?php echo $base_url_app; ?>stokku.png" alt="Logo Stokku" class="logo mb-2">
            <h2 class="mb-0">Daftar Akun</h2>
            <p class="subtitle">Mulai kelola bisnismu lebih baik hari ini!</p>
        </div>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
            <div class="mb-3">
                <label for="nama" class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control <?php echo (!empty($nama_err)) ? 'is-invalid' : ''; ?>" id="nama" name="nama" value="<?php echo htmlspecialchars($nama); ?>" required>
                <div class="invalid-feedback"><?php echo $nama_err; ?></div>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
                <div class="invalid-feedback"><?php echo $email_err; ?></div>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" id="password" name="password" required>
                <div class="invalid-feedback"><?php echo $password_err; ?></div>
            </div>
            <div class="mb-4">
                <label for="konfirmasi_password" class="form-label">Konfirmasi Password</label>
                <input type="password" class="form-control <?php echo (!empty($konfirmasi_password_err)) ? 'is-invalid' : ''; ?>" id="konfirmasi_password" name="konfirmasi_password" required>
                <div class="invalid-feedback"><?php echo $konfirmasi_password_err; ?></div>
            </div>
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg btn-blue">Daftar Sekarang</button>
            </div>
        </form>
        <div class="text-center mt-4">
            Sudah punya akun? <a href="login.php" style="color: #2998d8; text-decoration: none;">Login di sini</a>
        </div>
    </div>
    
    <div class="page-footer">&copy; 2025 Stokku. Aplikasi Kasir Pintar.</div>
</body>
</html>