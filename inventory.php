<?php
// session_start() dipertahankan untuk notifikasi (flash messages)
session_start();
require_once 'koneksi.php';

// -- BLOK LOGIN DAN ROLE CHECK DIHAPUS --
// if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
//     header("Location: login.php");
//     exit;
// }
// if ($_SESSION['user_role'] !== 'admin') {
//     die("AKSES DITOLAK: Halaman ini hanya untuk Admin.");
// }
// -----------------------------------------

$currentPage = 'inventory'; // Set menu aktif

$inventory_list = [];
// Query SQL tidak perlu diubah
$sql = "
    SELECT 
        brg.barang_id, brg.barang_nama, brg.barang_kode, brg.barang_stok, brg.barang_satuan, brg.barang_harga_beli,
        COALESCE(SUM(CASE WHEN s.stok_status = 1 THEN s.stok_qty ELSE 0 END), 0) AS total_masuk,
        COALESCE(SUM(CASE WHEN s.stok_status = 2 THEN s.stok_qty ELSE 0 END), 0) AS total_keluar,
        MAX(s.stok_transaksi_terakhir) AS tanggal_terakhir,
        sup.supplier_nama,
        op.opname_qty,
        op.opname_status
    FROM barang AS brg
    LEFT JOIN stok AS s ON brg.barang_id = s.stok_barang
    LEFT JOIN (
        SELECT 
            stok_barang, 
            supplier_id,
            ROW_NUMBER() OVER(PARTITION BY stok_barang ORDER BY stok_transaksi_terakhir DESC) as rn
        FROM stok 
        WHERE stok_status = 1 AND supplier_id IS NOT NULL
    ) AS last_supplier_trans ON brg.barang_id = last_supplier_trans.stok_barang AND last_supplier_trans.rn = 1
    LEFT JOIN supplier AS sup ON last_supplier_trans.supplier_id = sup.supplier_id
    LEFT JOIN (
        SELECT
            stok_barang,
            stok_qty AS opname_qty,
            stok_status AS opname_status,
            ROW_NUMBER() OVER(PARTITION BY stok_barang ORDER BY stok_transaksi_terakhir DESC) as rn
        FROM stok
        WHERE stok_keterangan LIKE '%Stock Opname%'
    ) AS op ON brg.barang_id = op.stok_barang AND op.rn = 1
    GROUP BY brg.barang_id, brg.barang_nama, brg.barang_kode, brg.barang_stok, brg.barang_satuan, brg.barang_harga_beli, sup.supplier_nama, op.opname_qty, op.opname_status
    ORDER BY brg.barang_nama ASC
";

$result_inventory = mysqli_query($koneksi, $sql);
if ($result_inventory) {
    $inventory_list = mysqli_fetch_all($result_inventory, MYSQLI_ASSOC);
} else {
    die("Query gagal dijalankan: " . mysqli_error($koneksi));
}


// Mengambil data produk untuk fitur pencarian di modal
$produk_list_js = [];
$sql_produk = "SELECT barang_id, barang_nama FROM barang WHERE barang_status = 1 ORDER BY barang_nama ASC";
$result_produk = mysqli_query($koneksi, $sql_produk);
if ($result_produk) {
    $produk_list_js = mysqli_fetch_all($result_produk, MYSQLI_ASSOC);
}
$produk_json = json_encode($produk_list_js);

$supplier_options = [];
$sql_supplier = "SELECT supplier_id, supplier_nama FROM supplier WHERE supplier_status = 1 ORDER BY supplier_nama ASC";
$result_supplier = mysqli_query($koneksi, $sql_supplier);
if($result_supplier){
    $supplier_options = mysqli_fetch_all($result_supplier, MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stokku - Inventory</title>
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
        /* Sidebar */
        .sidebar { width: var(--sidebar-width); background-color: var(--white); padding: 25px; height: 100vh; position: fixed; left: 0; top: 0; border-right: 1px solid var(--border-color); display: flex; flex-direction: column; z-index: 100; /* Added for mobile */ }
        .sidebar-header { display: flex; align-items: center; margin-bottom: 40px; padding-left: 10px; text-decoration: none; }
        .sidebar-header .sidebar-logo { height: 30px; }
        .sidebar-menu-title { font-size: 12px; color: var(--light-text); text-transform: uppercase; font-weight: 500; margin: 20px 0 10px 10px; }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .main-menu-wrapper { flex-grow: 1; } 
        .sidebar-nav li a { display: flex; align-items: center; padding: 12px 15px; color: var(--light-text); text-decoration: none; border-radius: 8px; margin-bottom: 5px; font-weight: 500; transition: all 0.2s ease; }
        .sidebar-nav li a i { margin-right: 15px; width: 20px; text-align: center; font-size: 16px; }
        .sidebar-nav li a.active, .sidebar-nav li a:hover { background-color: var(--primary-blue); color: var(--white); }
        .logout-link { margin-top: auto; }
        .logout-link a { margin-top: 1rem; border-top: 1px solid var(--border-color); padding-top: 1rem; }

        /* Main Content */
        .main-content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); padding: 30px; transition: margin-left 0.3s ease; /* Added for mobile */ }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-header h2 { font-size: 24px; font-weight: 600; }

        /* Mobile specific header elements */
        .menu-toggle { display: none; font-size: 24px; cursor: pointer; color: var(--dark-text); }
        
        .table { background-color: #fff; font-size: 0.875rem; }
        .table th, .table td { padding: 0.8rem 0.75rem; vertical-align: middle; }
        .table th { font-weight: 600; }
        .btn-opname { font-size: 0.8rem; padding: 0.25rem 0.6rem; }
        .status-badge { padding: 5px 12px; border-radius: 15px; color: white; font-weight: 500; font-size: 0.75rem; }
        .status-tersedia { background-color: #198754; }
        .status-menipis { background-color: #fd7e14; }
        .status-habis { background-color: #dc3545; }
        .search-results-container { 
            position: absolute; width: 100%; max-height: 200px; overflow-y: auto; 
            border: 1px solid #ddd; background-color: white; z-index: 1056; 
            border-radius: 0 0 5px 5px; left: 0; top: 100%; 
            box-shadow: 0 5px 10px rgba(0,0,0,0.1); /* Added shadow for better visibility */
        }
        .search-result-item { padding: 10px; cursor: pointer; }
        .search-result-item:hover { background-color: #f0f0f0; }

        /* Custom Styles for Responsive Table */
        .table-responsive-stack .table {
            width: 100%;
            display: block;
            overflow-x: auto;
            white-space: nowrap; /* Prevent text wrapping */
        }
        .table-responsive-stack th,
        .table-responsive-stack td {
            min-width: 120px; /* Adjust as needed for better readability */
        }

        /* --- Mobile Responsiveness --- */
        @media (max-width: 992px) {
            .sidebar {
                left: -250px; /* Hide sidebar by default */
                transition: left 0.3s ease;
            }
            .sidebar.active {
                left: 0; /* Show sidebar when active */
            }
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px; /* Adjust padding for smaller screens */
            }
            .page-header {
                flex-wrap: wrap; /* Allow header items to wrap */
                justify-content: space-between; /* Keep space between h2 and button */
                margin-bottom: 20px;
                padding-top: 50px; /* Add space for menu toggle */
            }
            .page-header h2 {
                font-size: 22px;
                margin-bottom: 0; /* Adjust margin */
            }
            .page-header .btn {
                font-size: 0.85rem;
                padding: 8px 12px;
            }
            .menu-toggle {
                display: block; /* Show menu toggle button */
                position: absolute;
                left: 15px;
                top: 15px; /* Adjust top position */
                z-index: 101; /* Above sidebar */
            }

            .table-responsive-stack .table {
                font-size: 0.75rem; /* Smaller font size for table on mobile */
            }
            .table-responsive-stack th,
            .table-responsive-stack td {
                padding: 0.6rem 0.5rem; /* Adjust padding */
                min-width: 100px; /* Further reduce min-width for table columns */
            }
            .btn-opname {
                font-size: 0.7rem;
                padding: 0.2rem 0.4rem;
            }
            .status-badge {
                padding: 3px 8px;
                font-size: 0.65rem;
            }

            /* Modal adjustments for small screens */
            .modal-dialog {
                margin: 0.5rem;
            }
            .modal-content {
                width: 100%;
                max-width: none;
            }
        }

        @media (max-width: 576px) {
            .page-header h2 {
                font-size: 20px;
            }
            .page-header .btn {
                font-size: 0.8rem;
                padding: 7px 10px;
            }
            .menu-toggle {
                font-size: 22px;
            }
            .table-responsive-stack th,
            .table-responsive-stack td {
                min-width: 80px; /* Even smaller min-width for very small screens */
            }
            .modal-header .btn-close {
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="main-wrapper">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <header class="page-header">
                <i class="fas fa-bars menu-toggle" id="menu-toggle"></i> <!-- Added menu toggle for mobile -->
                <h2>Laporan Inventory</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#barangMasukModal"><i class="fas fa-plus"></i> Barang Masuk</button>
            </header>

            <?php
            if (isset($_SESSION['success_message'])) { echo '<div class="alert alert-success alert-dismissible fade show" role="alert">' . $_SESSION['success_message'] . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>'; unset($_SESSION['success_message']); }
            if (isset($_SESSION['error_message'])) { echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">' . $_SESSION['error_message'] . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>'; unset($_SESSION['error_message']); }
            ?>
            
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="table-responsive table-responsive-stack"> <!-- Added custom class -->
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Kode Barang</th>
                                    <th>Nama Barang</th>
                                    <th>Supplier</th>
                                    <th class="text-center">Jumlah Masuk</th>
                                    <th class="text-center" style="min-width: 200px;">Selisih (Rupiah)</th>
                                    <th class="text-center">Stock Opname</th>
                                    <th class="text-center">Jumlah Keluar</th>
                                    <th class="text-center">Stok Akhir</th>
                                    <th class="text-center text-nowrap">Transaksi Terakhir</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($inventory_list)): ?>
                                    <tr>
                                        <td colspan="11" class="text-center">Data inventory belum tersedia.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($inventory_list as $index => $item): ?>
                                    <tr>
                                        <td><?= $index + 1; ?></td>
                                        <td><?= htmlspecialchars($item['barang_kode']); ?></td>
                                        <td><?= htmlspecialchars($item['barang_nama']); ?></td>
                                        <td><?= htmlspecialchars($item['supplier_nama'] ?? '-'); ?></td>
                                        <td class="text-center text-success fw-bold"><?= (int)$item['total_masuk']; ?></td>
                                        
                                        <td class="text-center fw-bold" style="white-space: nowrap;">
                                            <?php
                                            if (!empty($item['opname_qty'])) {
                                                $qty_selisih = (int)$item['opname_qty'];
                                                $satuan = htmlspecialchars($item['barang_satuan'] ?? 'Pcs');
                                                $nilai_rupiah = $qty_selisih * (float)$item['barang_harga_beli'];
                                                $formatted_rupiah = 'Rp ' . number_format(abs($nilai_rupiah), 0, ',', '.');
                                                $tanda = ($item['opname_status'] == 1) ? '+' : '-';
                                                $warna_teks = ($item['opname_status'] == 1) ? 'text-success' : 'text-danger';
                                                echo "<span class='{$warna_teks}'>{$tanda}{$qty_selisih} {$satuan} ({$tanda}{$formatted_rupiah})</span>";
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                        
                                        <td class="text-center">
                                            <button 
                                                class="btn btn-info btn-opname" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#stockOpnameModal"
                                                data-id="<?= $item['barang_id'] ?>"
                                                data-nama="<?= htmlspecialchars($item['barang_nama']) ?>"
                                                data-stok="<?= (int)$item['barang_stok'] ?>">
                                                <i class="fas fa-boxes-stacked"></i>
                                            </button>
                                        </td>

                                        <td class="text-center text-danger fw-bold"><?= (int)$item['total_keluar']; ?></td>
                                        <td class="text-center fw-bold fs-6"><?= (int)$item['barang_stok']; ?></td>
                                        <td class="text-center text-nowrap"><?= !empty($item['tanggal_terakhir']) ? (new DateTime($item['tanggal_terakhir']))->format('d M Y, H:i') : '-'; ?></td>
                                        <td class="text-center">
                                            <?php
                                            $stok = (int)$item['barang_stok'];
                                            if ($stok > 10) echo '<span class="status-badge status-tersedia">Tersedia</span>';
                                            elseif ($stok > 0) echo '<span class="status-badge status-menipis">Stok Menipis</span>';
                                            else echo '<span class="status-badge status-habis">Habis</span>';
                                            ?>
                                        </td>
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

    <!-- Modal Barang Masuk -->
    <div class="modal fade" id="barangMasukModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="proses/proses_stok_masuk.php" id="formBarangMasuk">
                    <div class="modal-header"><h5 class="modal-title">Form Barang Masuk</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <input type="hidden" id="selected-product-id" name="barang_id" required>
                        <div class="mb-3 position-relative">
                            <label for="product-search-input" class="form-label">Cari Produk</label>
                            <input type="text" class="form-control" id="product-search-input" placeholder="Ketik nama produk..." autocomplete="off">
                            <div id="search-results-container" class="search-results-container d-none"></div>
                        </div>
                        <div class="mb-3">
                            <label for="supplier-select" class="form-label">Pilih Supplier</label>
                            <select class="form-select" id="supplier-select" name="supplier_id">
                                <option value="">-- Tanpa Supplier --</option>
                                <?php foreach($supplier_options as $supplier): ?>
                                <option value="<?= $supplier['supplier_id'] ?>"><?= htmlspecialchars($supplier['supplier_nama']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="jumlah_masuk" class="form-label">Jumlah Masuk</label>
                            <input type="number" class="form-control" id="jumlah_masuk" name="jumlah" min="1" required>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button><button type="submit" class="btn btn-primary">Simpan</button></div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal Stock Opname -->
    <div class="modal fade" id="stockOpnameModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="proses/proses_stock_opname.php">
                    <div class="modal-header">
                        <h5 class="modal-title">Form Stock Opname</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="opname-barang-id" name="barang_id" required>
                        <div class="mb-3">
                            <label class="form-label">Nama Barang</label>
                            <h6 id="opname-barang-nama" class="fw-bold"></h6>
                        </div>
                         <div class="mb-3">
                            <label class="form-label">Stok Sistem Saat Ini</label>
                            <input type="text" id="opname-stok-sistem" class="form-control" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="stok_fisik" class="form-label">Jumlah Stok Fisik (Sebenarnya)</label>
                            <input type="number" class="form-control" id="stok_fisik" name="stok_fisik" min="0" required>
                        </div>
                        <div class="form-text">
                            Masukkan jumlah stok yang sebenarnya ada di gudang. Sistem akan membuat penyesuaian (stok masuk/keluar) secara otomatis.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary">Simpan Penyesuaian</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            const allProducts = <?= $produk_json; ?>;
            const searchInput = $('#product-search-input');
            const resultsContainer = $('#search-results-container');
            const hiddenIdInput = $('#selected-product-id');
            const stokMasukForm = $('#formBarangMasuk');
            
            // Mobile sidebar toggle functionality
            const menuToggle = $('#menu-toggle');
            const sidebar = $('.sidebar');
            if (menuToggle.length && sidebar.length) {
                menuToggle.on('click', function() {
                    sidebar.toggleClass('active');
                });
                // Close sidebar when clicking outside on mobile
                $(document).on('click', function(e) {
                    if ($(window).width() <= 992 && !sidebar.is(e.target) && sidebar.has(e.target).length === 0 && !menuToggle.is(e.target) && sidebar.hasClass('active')) {
                        sidebar.removeClass('active');
                    }
                });
            }


            searchInput.on('keyup', function() {
                const searchTerm = $(this).val().toLowerCase();
                resultsContainer.html('').addClass('d-none'); hiddenIdInput.val('');
                if (searchTerm.length < 1) return;
                const filtered = allProducts.filter(p => p.barang_nama.toLowerCase().includes(searchTerm));
                if (filtered.length > 0) {
                    filtered.forEach(p => resultsContainer.append(`<div class="search-result-item" data-id="${p.barang_id}" data-name="${p.barang_nama}">${p.barang_nama}</div>`));
                    resultsContainer.removeClass('d-none');
                }
            });
            
            resultsContainer.on('click', '.search-result-item', function() {
                hiddenIdInput.val($(this).data('id'));
                searchInput.val($(this).data('name'));
                resultsContainer.addClass('d-none');
            });
            
            $(document).on('click', function(e) { 
                if (!$(e.target).closest('.position-relative').length) {
                    resultsContainer.addClass('d-none');
                }
            });
            
            $('#barangMasukModal').on('hidden.bs.modal', function () { 
                stokMasukForm.trigger('reset'); 
                hiddenIdInput.val(''); 
                resultsContainer.addClass('d-none'); 
            });
            
            $('#stockOpnameModal').on('show.bs.modal', function (event) {
                var button = $(event.relatedTarget);
                var barangId = button.data('id');
                var barangNama = button.data('nama');
                var barangStok = button.data('stok');
                var modal = $(this);
                modal.find('#opname-barang-id').val(barangId);
                modal.find('#opname-barang-nama').text(barangNama);
                modal.find('#opname-stok-sistem').val(barangStok);
                modal.find('#stok_fisik').val('').focus();
            });
        });
    </script>
</body>
</html>