<?php
session_start();
require_once 'koneksi.php';

// Cek jika user sudah login
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    $_SESSION['error'] = "Anda harus login untuk melakukan aksi ini.";
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- AMBIL DATA FORM SEPERTI BIASA ---
    $kode = $_POST['barang_kode'];
    $nama = trim($_POST['barang_nama']);
    $kategori = $_POST['barang_kategori'];
    $harga_beli = $_POST['barang_harga_beli'];
    $harga_jual = $_POST['barang_harga_jual'];
    $stok = (int)$_POST['barang_stok'];
    $stok_minimum = $_POST['barang_stok_minimum'];
    $status = $_POST['barang_status'];

    if (empty($nama) || empty($kode)) {
        $_SESSION['error'] = "Kode dan Nama Produk tidak boleh kosong.";
        header("Location: produk.php");
        exit();
    }

    // --- AWAL BAGIAN BARU: PROSES UPLOAD GAMBAR ---
    $nama_file_gambar = null; // Default value jika tidak ada gambar yang diupload

    // Cek apakah ada file yang diupload dan tidak ada error
    if (isset($_FILES['barang_gambar']) && $_FILES['barang_gambar']['error'] === UPLOAD_ERR_OK) {
        
        $folder_tujuan = "uploads/";
        $nama_file_asli = basename($_FILES["barang_gambar"]["name"]);
        
        // Buat nama file yang unik untuk menghindari penimpaan file
        $ext = pathinfo($nama_file_asli, PATHINFO_EXTENSION);
        $nama_file_unik = uniqid('produk_', true) . '.' . $ext;
        $path_file_tujuan = $folder_tujuan . $nama_file_unik;

        // Validasi sederhana: Cek apakah file adalah gambar
        $cek_tipe_gambar = getimagesize($_FILES["barang_gambar"]["tmp_name"]);
        if ($cek_tipe_gambar === false) {
            $_SESSION['error'] = "File yang diupload bukan gambar.";
            header("Location: produk.php");
            exit();
        }

        // Pindahkan file dari lokasi sementara ke folder 'uploads'
        if (move_uploaded_file($_FILES["barang_gambar"]["tmp_name"], $path_file_tujuan)) {
            // Jika berhasil, simpan nama file uniknya untuk dimasukkan ke database
            $nama_file_gambar = $nama_file_unik;
        } else {
            $_SESSION['error'] = "Maaf, terjadi error saat mengupload file.";
            header("Location: produk.php");
            exit();
        }
    }
    // --- AKHIR BAGIAN BARU ---


    // --- PERUBAHAN PADA QUERY DATABASE (DENGAN TRANSAKSI) ---
    mysqli_begin_transaction($koneksi);

    try {
        // PERUBAHAN 1: Tambahkan kolom 'barang_gambar' di query
        $sql_barang = "INSERT INTO barang (barang_kode, barang_nama, barang_kategori, barang_harga_beli, barang_harga_jual, barang_stok, barang_stok_minimum, barang_status, barang_gambar) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt_barang = mysqli_prepare($koneksi, $sql_barang);
        
        // PERUBAHAN 2: Tambahkan 's' untuk string pada tipe data dan variabel $nama_file_gambar di akhir
        // Tipe data: s=string, i=integer, d=double
        mysqli_stmt_bind_param($stmt_barang, "ssisdsiis", $kode, $nama, $kategori, $harga_beli, $harga_jual, $stok, $stok_minimum, $status, $nama_file_gambar);
        
        if (!mysqli_stmt_execute($stmt_barang)) {
            throw new Exception(mysqli_error($koneksi));
        }
        
        $last_barang_id = mysqli_insert_id($koneksi);

        if ($stok > 0) {
            $sql_transaksi = "INSERT INTO transaksi (barang_id, jumlah, tipe, keterangan) VALUES (?, ?, 'masuk', 'Stok Awal')";
            $stmt_transaksi = mysqli_prepare($koneksi, $sql_transaksi);
            mysqli_stmt_bind_param($stmt_transaksi, "ii", $last_barang_id, $stok);
            
            if (!mysqli_stmt_execute($stmt_transaksi)) {
                throw new Exception(mysqli_error($koneksi));
            }
        }
        
        mysqli_commit($koneksi);
        $_SESSION['success'] = "Produk baru berhasil ditambahkan.";

    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        
        if (mysqli_errno($koneksi) == 1062) {
             $_SESSION['error'] = "Gagal menambahkan: Kode Produk '{$kode}' sudah ada.";
        } else {
             $_SESSION['error'] = "Gagal menambahkan produk: " . $e->getMessage();
        }
    }
    // --- AKHIR PERUBAHAN DATABASE ---

} else {
    $_SESSION['error'] = "Akses tidak sah.";
}

header("Location: produk.php");
exit();
?>