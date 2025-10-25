<?php
session_start();
require_once 'koneksi.php';

// Validasi login admin
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
$currentPage = 'laporan_kerugian'; 

// Query untuk mengambil semua data penyesuaian stok yang merugikan
$sql = "
    SELECT 
        s.stok_transaksi_terakhir,
        b.barang_nama,
        b.barang_kode,
        b.barang_harga_beli,
        s.stok_qty,
        s.stok_keterangan
    FROM stok AS s
    JOIN barang AS b ON s.stok_barang = b.barang_id
    WHERE 
        s.stok_keterangan LIKE '%Stock Opname%' AND s.stok_status = 2 
    ORDER BY s.stok_transaksi_terakhir DESC
";
$result = mysqli_query($koneksi, $sql);
$laporan_data = [];
if ($result) {
    $laporan_data = mysqli_fetch_all($result, MYSQLI_ASSOC);
} else {
    die("Query gagal: " . mysqli_error($koneksi));
}


$total_kerugian = 0; 
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stokku - Laporan Kerugian Opname</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { 
            --primary-blue: #4361ee; --light-grey-bg: #f7f8fc; --white: #ffffff; 
            --dark-text: #343a40; --light-text: #8c909a; --border-color: #eef0f3;
            --success-green: #28a745; --logo-color: #ff6347; --sidebar-width: 250px;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background-color: var(--light-grey-bg); color: var(--dark-text); font-size: 14px; margin: 0; }
        .main-wrapper { display: flex; }
        .sidebar { width: var(--sidebar-width); background-color: var(--white); padding: 25px; height: 100vh; position: fixed; left: 0; top: 0; border-right: 1px solid var(--border-color); display: flex; flex-direction: column; }
        .sidebar-header { display: flex; align-items: center; margin-bottom: 40px; padding-left: 10px; text-decoration: none; }
        .sidebar-logo { height: 30px; }
        .sidebar-menu-title { font-size: 12px; color: var(--light-text); text-transform: uppercase; font-weight: 500; margin: 20px 0 10px 10px; }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .main-menu-wrapper { flex-grow: 1; } 
        .sidebar-nav li a { display: flex; align-items: center; padding: 12px 15px; color: var(--light-text); text-decoration: none; border-radius: 8px; margin-bottom: 5px; font-weight: 500; transition: all 0.2s ease; }
        .sidebar-nav li a i { margin-right: 15px; width: 20px; text-align: center; font-size: 16px; }
        .sidebar-nav li a.active, .sidebar-nav li a:hover { background-color: var(--primary-blue); color: var(--white); }
        .logout-link { margin-top: auto; }
        .logout-link a { margin-top: 1rem; border-top: 1px solid var(--border-color); padding-top: 1rem; }
        .main-content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); padding: 30px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-header h2 { font-size: 24px; font-weight: 600; }
        .table { background-color: #fff; }
    </style>
</head>
<body>
    <div class="main-wrapper">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <header class="page-header">
                <h2>Laporan Kerugian Akibat Penyesuaian Stok</h2>
            </header>
            
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th class="text-center">Jml Hilang/Rusak</th>
                                    <th class="text-end">Harga Beli (Modal)</th>
                                    <th class="text-end">Total Kerugian</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($laporan_data)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Tidak ada data kerugian dari stock opname.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($laporan_data as $item): ?>
                                        <?php
                                            $kerugian_item = (int)$item['stok_qty'] * (float)$item['barang_harga_beli'];
                                            $total_kerugian += $kerugian_item;
                                        ?>
                                        <tr>
                                            <!-- ======================= PERBAIKAN DI BARIS INI ======================= -->
                                            <td><?= !empty($item['stok_transaksi_terakhir']) ? (new DateTime($item['stok_transaksi_terakhir']))->format('d M Y, H:i') : '-' ?></td>
                                            <td><?= htmlspecialchars($item['barang_kode']) ?></td>
                                            <td><?= htmlspecialchars($item['barang_nama']) ?></td>
                                            <td class="text-center text-danger fw-bold">-<?= (int)$item['stok_qty'] ?></td>
                                            <td class="text-end">Rp <?= number_format($item['barang_harga_beli'], 0, ',', '.') ?></td>
                                            <td class="text-end">Rp <?= number_format($kerugian_item, 0, ',', '.') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <td colspan="5" class="text-end fw-bold fs-5">TOTAL ESTIMASI KERUGIAN</td>
                                    <td class="text-end fw-bold fs-5 text-danger">Rp <?= number_format($total_kerugian, 0, ',', '.') ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>