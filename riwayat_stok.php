<?php
// riwayat_stok.php

session_start();
require_once 'koneksi.php';

// Proteksi Halaman
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}
if ($_SESSION['user_role'] !== 'admin') {
    die("AKSES DITOLAK: Halaman ini hanya untuk Admin.");
}
$currentPage = 'inventory'; // Agar menu inventory tetap aktif

// Validasi input dari URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("ID Barang tidak valid.");
}
$barang_id = (int)$_GET['id'];

// Ambil detail barang dari database
$sql_barang = "SELECT barang_nama, barang_kode FROM barang WHERE barang_id = ?";
$stmt_barang = mysqli_prepare($koneksi, $sql_barang);
mysqli_stmt_bind_param($stmt_barang, 'i', $barang_id);
mysqli_stmt_execute($stmt_barang);
$result_barang = mysqli_stmt_get_result($stmt_barang);
$barang_info = mysqli_fetch_assoc($result_barang);

if (!$barang_info) {
    die("Barang dengan ID tersebut tidak ditemukan.");
}
$barang_nama = $barang_info['barang_nama'];
$barang_kode = $barang_info['barang_kode'];

// Mengambil data riwayat stok untuk barang yang dipilih
$riwayat_list = [];
// --- QUERY SQL DIMODIFIKASI: JOIN KE TABEL USER DIHAPUS ---
$sql = "
    SELECT 
        s.stok_transaksi_terakhir,
        s.stok_qty,
        s.stok_status,
        s.stok_keterangan,
        s.stok_user, -- Mengambil ID user langsung
        sup.supplier_nama
    FROM stok AS s
    LEFT JOIN supplier AS sup ON s.supplier_id = sup.supplier_id
    WHERE s.stok_barang = ?
    ORDER BY s.stok_transaksi_terakhir DESC
";

$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "i", $barang_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result) {
    $riwayat_list = mysqli_fetch_all($result, MYSQLI_ASSOC);
} else {
    die("Query gagal dijalankan: " . mysqli_error($koneksi));
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Stok - <?= htmlspecialchars($barang_nama) ?></title>
    <!-- CSS Anda (tidak perlu diubah) -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { 
            --primary-blue: #4361ee; --light-grey-bg: #f7f8fc; --white: #ffffff; 
            --dark-text: #343a40; --light-text: #8c909a; --border-color: #eef0f3;
        }
        body { font-family: 'Poppins', sans-serif; background-color: var(--light-grey-bg); }
        .main-wrapper { display: flex; }
        .sidebar { width: 250px; background-color: var(--white); padding: 25px; height: 100vh; position: fixed; border-right: 1px solid var(--border-color); }
        .main-content { margin-left: 250px; width: calc(100% - 250px); padding: 30px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .table { background-color: #fff; font-size: 0.875rem; }
        .badge.bg-success { background-color: #198754 !important; }
        .badge.bg-danger { background-color: #dc3545 !important; }
        .badge.bg-info { background-color: #0dcaf0 !important; }
    </style>
</head>
<body>
    <div class="main-wrapper">
        <?php include 'sidebar.php'; ?>
        <main class="main-content">
            <header class="page-header">
                <div>
                    <h2>Riwayat Stok</h2>
                    <h5 class="text-muted fw-normal"><?= htmlspecialchars($barang_nama) ?> (<?= htmlspecialchars($barang_kode) ?>)</h5>
                </div>
                <a href="inventory.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>
            </header>
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal & Waktu</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Kuantitas</th>
                                    <th>Keterangan</th>
                                    <th>User ID</th> <!-- Header diubah -->
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($riwayat_list)): ?>
                                    <tr><td colspan="5" class="text-center">Tidak ada riwayat.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($riwayat_list as $item): ?>
                                    <tr>
                                        <td>
                                            <?= !empty($item['stok_transaksi_terakhir']) ? (new DateTime($item['stok_transaksi_terakhir']))->format('d M Y, H:i:s') : '-' ?>
                                        </td>
                                        <td class="text-center">
                                            <?php
                                            if (!empty($item['stok_keterangan']) && stripos($item['stok_keterangan'], 'stock opname') !== false) {
                                                echo $item['stok_status'] == 1 ? '<span class="badge bg-success">Opname (+)</span>' : '<span class="badge bg-danger">Opname (-)</span>';
                                            } else {
                                                echo $item['stok_status'] == 1 ? '<span class="badge bg-info">Masuk</span>' : '<span class="badge bg-danger">Keluar</span>';
                                            }
                                            ?>
                                        </td>
                                        <td class="text-center fw-bold <?= $item['stok_status'] == 1 ? 'text-success' : 'text-danger' ?>">
                                            <?= ($item['stok_status'] == 1 ? '+' : '-') . (int)$item['stok_qty'] ?>
                                        </td>
                                        <td>
                                            <?php
                                                $keterangan_final = [];
                                                if (!empty($item['stok_keterangan'])) $keterangan_final[] = htmlspecialchars($item['stok_keterangan']);
                                                if (!empty($item['supplier_nama'])) $keterangan_final[] = 'Supplier: ' . htmlspecialchars($item['supplier_nama']);
                                                echo empty($keterangan_final) ? '-' : implode(' | ', $keterangan_final);
                                            ?>
                                        </td>
                                        <!-- Menampilkan User ID, bukan nama user -->
                                        <td><?= !empty($item['stok_user']) ? 'ID: ' . htmlspecialchars($item['stok_user']) : 'Sistem' ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>