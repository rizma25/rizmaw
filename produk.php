<?php
session_start();

require_once 'koneksi.php'; 

$currentPage = 'produk';

$edit_request_id = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $edit_request_id = (int)$_GET['id'];
}

$kategori_options = [];
$query_kategori = "SELECT kategori_id, kategori_name FROM kategori WHERE kategori_status = 1 ORDER BY kategori_name ASC";
$result_kategori = mysqli_query($koneksi, $query_kategori);
if ($result_kategori) {
    $kategori_options = mysqli_fetch_all($result_kategori, MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produk - Stokku</title>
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
        
        /* Sidebar Styles */
        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--white);
            padding: 25px;
            height: 100vh;
            position: fixed; 
            left: 0;
            top: 0;
            border-right: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
            z-index: 1000;
            transition: transform 0.3s ease-in-out;
            box-shadow: 0 0 15px rgba(0,0,0,0.05); /* Tambahkan shadow ringan */
        }
        .sidebar-inner {
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        .sidebar-nav-wrapper {
            flex-grow: 1;
            overflow-y: auto; /* Agar menu bisa discroll jika terlalu panjang */
        }
        .sidebar-header { display: flex; align-items: center; margin-bottom: 40px; padding-left: 10px; text-decoration: none; }
        .sidebar-header .sidebar-logo { height: 30px; }
        .sidebar-menu-title { font-size: 12px; color: var(--light-text); text-transform: uppercase; font-weight: 500; margin: 20px 0 10px 10px; }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .sidebar-nav li a { display: flex; align-items: center; padding: 12px 15px; color: var(--light-text); text-decoration: none; border-radius: 8px; margin-bottom: 5px; font-weight: 500; transition: all 0.2s ease; }
        .sidebar-nav li a i { margin-right: 15px; width: 20px; text-align: center; font-size: 16px; }
        .sidebar-nav li a.active, .sidebar-nav li a:hover { background-color: var(--primary-blue); color: var(--white); }
        .sidebar-footer { margin-top: auto; border-top: 1px solid var(--border-color); padding-top: 20px; } /* Gunakan margin-top: auto */

        /* Main Content Styles */
        .main-content { 
            margin-left: var(--sidebar-width); 
            width: calc(100% - var(--sidebar-width)); 
            padding: 30px; 
            transition: margin-left 0.3s ease-in-out, width 0.3s ease-in-out; 
            min-height: 100vh; /* Pastikan main content minimal setinggi viewport */
        }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-header h2 { font-size: 24px; font-weight: 600; margin: 0; } /* Tambahkan margin:0 */
        
        /* CSS Khusus Halaman Produk */
        .table { background-color: #fff; }
        .action-buttons { display: flex; align-items: center; flex-wrap: nowrap; gap: 5px; }
        .product-image { width: 60px; height: 60px; object-fit: cover; border-radius: 5px; }
        .no-image-icon { font-size: 30px; color: #ccc; text-align: center; width: 60px; height: 60px; line-height: 60px; background-color: #f8f9fa; border-radius: 5px;}
        .header-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* --- Responsive Adjustments --- */

        .navbar-toggler {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1001; 
            background-color: var(--primary-blue);
            border: none;
            color: var(--white);
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 18px;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        .navbar-toggler:focus {
            outline: none;
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }

        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease-in-out, visibility 0.3s ease-in-out;
        }
        .sidebar-overlay.show {
            opacity: 1;
            visibility: visible;
        }
        body.overflow-hidden {
            overflow: hidden;
        }
        
        @media (max-width: 992px) {
            .navbar-toggler {
                display: block;
            }

            .sidebar {
                transform: translateX(-100%);
                width: 260px;
                box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            }

            .sidebar.show {
                transform: translateX(0%);
            }

            .main-content {
                margin-left: 0;
                width: 100%;
                padding-top: 70px; /* Tambahan padding agar konten tidak tertutup toggler */
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                padding-left: 0; /* Sesuaikan atau hapus padding jika tidak diperlukan */
                padding-right: 0;
                margin-top: 10px; /* Beri sedikit ruang dari toggler */
            }
            .page-header h2 {
                margin-bottom: 15px;
                width: 100%; /* Pastikan judul mengambil lebar penuh */
            }
            .header-actions {
                width: 100%;
                justify-content: flex-start;
                margin-top: 10px;
            }
            .header-actions .btn {
                flex-grow: 1;
                margin-bottom: 5px;
            }

            .table th, .table td {
                padding: 0.75rem 0.5rem;
                font-size: 13px;
            }
            .product-image, .no-image-icon {
                width: 50px;
                height: 50px;
                line-height: 50px;
                font-size: 25px;
            }
            .action-buttons {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
            .action-buttons .btn {
                width: auto;
                padding: .25rem .5rem;
            }
        }

        @media (max-width: 768px) {
            body { font-size: 13px; }
            .page-header h2 { font-size: 22px; }
            .header-actions .btn {
                padding: .4rem .8rem;
                font-size: 13px;
            }
            /* Sesuaikan padding main-content di tablet agar tidak terlalu lebar */
            .main-content {
                padding: 20px;
                padding-top: 70px; /* Pertahankan padding untuk toggler */
            }
        }
        @media (max-width: 480px) {
            .page-header h2 { font-size: 18px; }
            /* Sesuaikan padding main-content di mobile agar tidak terlalu lebar */
            .main-content {
                padding: 15px;
                padding-top: 65px; /* Sedikit kurang dari tablet */
            }
            .navbar-toggler {
                padding: 6px 10px;
                font-size: 16px;
                top: 10px;
                left: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="main-wrapper">
        <button class="navbar-toggler" id="sidebarToggle" aria-label="Toggle navigation">
            <i class="fas fa-bars"></i>
        </button>

        <?php include 'sidebar.php'; // Pastikan file sidebar.php ada dan berisi struktur sidebar ?>
        <!-- Overlay untuk menutup sidebar saat di mobile -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <main class="main-content" id="mainContent">
            <header class="page-header">
                <h2>Manajemen Produk</h2>
                <div class="header-actions">
                    <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#modalScraping">
                        <i class="fas fa-search"></i> Scraping Data
                    </button>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                        <i class="fas fa-plus"></i> Tambah Produk
                    </button>
                </div>
            </header>

            <?php
            if (isset($_SESSION['success'])) { echo "<div class='alert alert-success alert-dismissible fade show'>" . $_SESSION['success'] . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>"; unset($_SESSION['success']); }
            if (isset($_SESSION['error'])) { echo "<div class='alert alert-danger alert-dismissible fade show'>" . $_SESSION['error'] . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>"; unset($_SESSION['error']); }
            ?>

            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Gambar</th>
                                    <th>Kode</th>
                                    <th>Nama Produk</th>
                                    <th>Kategori</th>
                                    <th>Harga Beli</th>
                                    <th>Harga Jual</th>
                                    <th>Stok</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql = "SELECT b.*, k.kategori_name FROM barang b LEFT JOIN kategori k ON b.barang_kategori = k.kategori_id ORDER BY b.barang_id DESC";
                                $result_barang = mysqli_query($koneksi, $sql);

                                if ($result_barang && mysqli_num_rows($result_barang) > 0) {
                                    while ($row = mysqli_fetch_assoc($result_barang)) {
                                ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($row['barang_gambar']) && file_exists('uploads/' . $row['barang_gambar'])): ?>
                                            <img src="uploads/<?php echo htmlspecialchars($row['barang_gambar']); ?>" alt="<?php echo htmlspecialchars($row['barang_nama']); ?>" class="product-image">
                                        <?php else: ?>
                                            <div class="no-image-icon"><i class="fas fa-image"></i></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['barang_kode']); ?></td>
                                    <td><?php echo htmlspecialchars($row['barang_nama']); ?></td>
                                    <td><?php echo htmlspecialchars($row['kategori_name'] ?? 'Tanpa Kategori'); ?></td>
                                    <td><?php echo "Rp " . number_format($row['barang_harga_beli'] ?? 0, 0, ',', '.'); ?></td>
                                    <td>Rp <?php echo number_format($row['barang_harga_jual'], 0, ',', '.'); ?></td>
                                    <td><?php echo htmlspecialchars($row['barang_stok']); ?></td>
                                    <td>
                                        <?php if($row['barang_status'] == 1): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Tidak Aktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-buttons">
                                        <button type="button" class="btn btn-sm btn-warning edit-btn" 
                                                data-bs-toggle="modal" data-bs-target="#editProductModal"
                                                data-id="<?php echo $row['barang_id']; ?>"
                                                data-kode="<?php echo htmlspecialchars($row['barang_kode']); ?>"
                                                data-nama="<?php echo htmlspecialchars($row['barang_nama']); ?>"
                                                data-kategori_id="<?php echo $row['barang_kategori']; ?>"
                                                data-harga_modal="<?php echo $row['barang_harga_beli'] ?? 0; ?>"
                                                data-harga_jual="<?php echo $row['barang_harga_jual'] ?? 0; ?>"
                                                data-stok="<?php echo $row['barang_stok'] ?? 0; ?>"
                                                data-stok_minimum="<?php echo $row['barang_stok_minimum'] ?? 0; ?>"
                                                data-status="<?php echo $row['barang_status']; ?>"
                                                data-gambar="<?php echo htmlspecialchars($row['barang_gambar'] ?? ''); ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="produk_hapus.php?id=<?php echo $row['barang_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Anda yakin ingin menghapus produk ini?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php
                                    }
                                } else {
                                    echo "<tr><td colspan='9' class='text-center'>Belum ada produk.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Tambah Produk -->
    <div class="modal fade" id="addProductModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="produk_simpan.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-header"><h5 class="modal-title">Tambah Produk Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label">Kode Produk</label><input type="text" class="form-control" name="barang_kode" required></div>
                        <div class="mb-3"><label class="form-label">Nama Produk</label><input type="text" class="form-control" name="barang_nama" required></div>
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select class="form-select" name="barang_kategori" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($kategori_options as $kat): ?>
                                    <option value="<?php echo $kat['kategori_id']; ?>"><?php echo htmlspecialchars($kat['kategori_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Gambar Produk</label>
                            <input type="file" class="form-control" name="barang_gambar">
                            <small class="form-text text-muted">Opsional. Biarkan kosong jika tidak ada gambar.</small>
                        </div>
                        <div class="mb-3"><label class="form-label">Harga Beli (Modal)</label><input type="number" class="form-control" name="barang_harga_beli" required></div>
                        <div class="mb-3"><label class="form-label">Harga Jual</label><input type="number" class="form-control" name="barang_harga_jual" required></div>
                        <div class="mb-3"><label class="form-label">Stok Awal</label><input type="number" class="form-control" name="barang_stok" value="0" required></div>
                        <div class="mb-3"><label class="form-label">Stok Minimum Peringatan</label><input type="number" class="form-control" name="barang_stok_minimum" value="5" required></div>
                        <div class="mb-3"><label class="form-label">Status</label><select class="form-select" name="barang_status"><option value="1" selected>Aktif</option><option value="0">Tidak Aktif</option></select></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
                </form>    
            </div>
        </div>
    </div>

    <!-- Modal Edit Produk -->
    <div class="modal fade" id="editProductModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="produk_edit.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-header"><h5 class="modal-title">Edit Produk</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <input type="hidden" name="barang_id" id="edit_barang_id">
                        <div class="mb-3"><label class="form-label">Kode Produk</label><input type="text" class="form-control" name="barang_kode" id="edit_barang_kode" required></div>
                        <div class="mb-3"><label class="form-label">Nama Produk</label><input type="text" class="form-control" name="barang_nama" id="edit_barang_nama" required></div>
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select class="form-select" name="barang_kategori" id="edit_barang_kategori" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php foreach ($kategori_options as $kat): ?>
                                    <option value="<?php echo $kat['kategori_id']; ?>"><?php echo htmlspecialchars($kat['kategori_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Gambar Saat Ini</label><br>
                            <img src="" id="edit_gambar_preview" class="product-image mb-2" style="max-width: 100px; display: none;">
                            <div class="no-image-icon" id="edit_no_image" style="display: block;"><i class="fas fa-image"></i></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Ganti Gambar (Opsional)</label>
                            <input type="file" class="form-control" name="barang_gambar">
                            <input type="hidden" name="gambar_lama" id="edit_gambar_lama"> 
                        </div>

                        <div class="mb-3"><label class="form-label">Harga Beli (Modal)</label><input type="number" class="form-control" name="barang_harga_beli" id="edit_harga_beli" required></div>
                        <div class="mb-3"><label class="form-label">Harga Jual</label><input type="number" class="form-control" name="barang_harga_jual" id="edit_harga_jual" required></div>
                        <div class="mb-3"><label class="form-label">Stok</label><input type="number" class="form-control" name="barang_stok" id="edit_barang_stok" required></div>
                        <div class="mb-3"><label class="form-label">Stok Minimum Peringatan</label><input type="number" class="form-control" name="barang_stok_minimum" id="edit_barang_stok_minimum" required></div>
                        <div class="mb-3"><label class="form-label">Status</label><select class="form-select" name="barang_status" id="edit_barang_status"><option value="1">Aktif</option><option value="0">Tidak Aktif</option></select></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Update Data</button></div>
                </form>    
            </div>
        </div>
    </div>
    
    <!-- [KODE BARU] Modal Scraping Data -->
    <div class="modal fade" id="modalScraping" tabindex="-1">
      <div class="modal-dialog modal-md modal-dialog-scrollable">
        <form method="POST" action="scraping_produk.php">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Scraping Data Produk</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label class="form-label">Link Produk/Halaman</label>
                <input type="url" name="link_scraping" class="form-control form-control-sm" placeholder="Contoh: https://www.tokopedia.com/..." required>
                <small class="text-muted">Masukkan link URL halaman produk yang ingin di-scrape.</small>
              </div>
    
              <div class="mb-3">
                <label class="form-label">Kategori Tujuan</label>
                <select name="kategori_tujuan" class="form-select form-select-sm" required>
                  <option value="">--Pilih Kategori--</option>
                  <?php foreach ($kategori_options as $kat): ?>
                    <option value="<?php echo $kat['kategori_id']; ?>"><?php echo htmlspecialchars($kat['kategori_name']); ?></option>
                  <?php endforeach; ?>
                </select>
                <small class="text-muted">Pilih kategori untuk produk hasil scraping.</small>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" name="scrape" class="btn btn-success"><i class="fas fa-cloud-download-alt me-2"></i>Mulai Scraping</button>
            </div>
          </div>
        </form>
      </div>
    </div>
    
    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var editModalEl = document.getElementById('editProductModal');
        if (editModalEl) {
            editModalEl.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var id = button.getAttribute('data-id');
                var kode = button.getAttribute('data-kode');
                var nama = button.getAttribute('data-nama');
                var kategoriId = button.getAttribute('data-kategori_id');
                var hargaModal = button.getAttribute('data-harga_modal');
                var hargaJual = button.getAttribute('data-harga_jual');
                var stok = button.getAttribute('data-stok');
                var stokMinimum = button.getAttribute('data-stok_minimum');
                var status = button.getAttribute('data-status');
                var gambar = button.getAttribute('data-gambar');

                var modal = this;
                modal.querySelector('#edit_barang_id').value = id;
                modal.querySelector('#edit_barang_kode').value = kode;
                modal.querySelector('#edit_barang_nama').value = nama;
                modal.querySelector('#edit_barang_kategori').value = kategoriId;
                modal.querySelector('#edit_harga_beli').value = hargaModal;
                modal.querySelector('#edit_harga_jual').value = hargaJual;
                modal.querySelector('#edit_barang_stok').value = stok;
                modal.querySelector('#edit_barang_stok_minimum').value = stokMinimum;
                modal.querySelector('#edit_barang_status').value = status;
                
                modal.querySelector('#edit_gambar_lama').value = gambar; 

                var imgPreview = modal.querySelector('#edit_gambar_preview');
                var noImageDiv = modal.querySelector('#edit_no_image');
                if (gambar && gambar !== 'null' && gambar !== '') { /* Cek juga jika kosong string */
                    imgPreview.src = 'uploads/' + gambar;
                    imgPreview.style.display = 'block';
                    noImageDiv.style.display = 'none';
                } else {
                    imgPreview.src = '';
                    imgPreview.style.display = 'none';
                    noImageDiv.style.display = 'block';
                }
            });
        }

        const editProductId = <?php echo json_encode($edit_request_id); ?>;
        if (editProductId) {
            const editButton = document.querySelector(`.edit-btn[data-id="${editProductId}"]`);
            if (editButton) {
                editButton.click();
            }
        }

        // JavaScript untuk Toggling Sidebar
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const sidebarToggle = document.getElementById('sidebarToggle');
        
        function closeSidebar() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.classList.remove('overflow-hidden');
        }

        function openSidebar() {
            sidebar.classList.add('show');
            sidebarOverlay.classList.add('show');
            document.body.classList.add('overflow-hidden');
        }

        if (sidebarToggle && sidebar && sidebarOverlay) {
            sidebarToggle.addEventListener('click', function(event) {
                event.stopPropagation();
                if (sidebar.classList.contains('show')) {
                    closeSidebar();
                } else {
                    openSidebar();
                }
            });

            sidebarOverlay.addEventListener('click', function() {
                closeSidebar();
            });

            const navLinks = sidebar.querySelectorAll('.sidebar-nav li a');
            navLinks.forEach(link => {
                link.addEventListener('click', function() {
                    // Close sidebar only if it's currently open AND on a small screen
                    if (window.innerWidth <= 992 && sidebar.classList.contains('show')) {
                        closeSidebar();
                    }
                });
            });

            window.addEventListener('resize', function() {
                // If resized to desktop, ensure sidebar is visible and mobile classes are removed
                if (window.innerWidth > 992) {
                    sidebar.classList.remove('show');
                    sidebarOverlay.classList.remove('show');
                    document.body.classList.remove('overflow-hidden');
                }
            });
        }
    });
    </script>
</body>
</html>