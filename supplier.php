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

$currentPage = 'supplier'; 

$supplier_list = [];
$sql = "SELECT * FROM supplier ORDER BY supplier_nama ASC";
$result = mysqli_query($koneksi, $sql);
if ($result) {
    $supplier_list = mysqli_fetch_all($result, MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Supplier - Stokku</title>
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
            transition: transform 0.3s ease-in-out;
            z-index: 1050; /* Higher than modal backdrop */
        }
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

        .main-content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); padding: 30px; transition: margin-left 0.3s ease-in-out; }
        
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px; }
        .page-header h2 { font-size: 24px; font-weight: 600; margin: 0; }
        
        .table { background-color: #fff; }
        .action-buttons { display: flex; gap: 8px; }

        /* Mobile specific styles */
        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
                width: 100%; /* Make sidebar full width on mobile */
                height: 100%; /* Occupy full height */
                padding: 15px;
            }
            .sidebar.show {
                transform: translateX(0%);
            }
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px; /* Reduce padding on mobile */
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                margin-bottom: 20px;
            }
            .page-header h2 {
                font-size: 20px;
                margin-bottom: 10px;
            }
            /* Adjust table for better mobile viewing */
            .table-responsive {
                border: 0; /* Remove border from table-responsive on smaller screens if desired */
            }
            .table tbody tr {
                display: block; /* Make table rows behave like blocks */
                margin-bottom: 15px;
                border: 1px solid var(--border-color);
                border-radius: 8px;
                padding: 10px;
                background-color: var(--white);
            }
            .table thead {
                display: none; /* Hide table header on mobile */
            }
            .table tbody td {
                display: flex; /* Make cells flex items */
                justify-content: space-between;
                align-items: center;
                padding: 8px 5px;
                border: none;
                border-bottom: 1px dashed var(--border-color);
            }
            .table tbody td:last-child {
                border-bottom: none;
            }
            .table tbody td::before {
                content: attr(data-label); /* Use data-label for pseudo-elements */
                font-weight: 600;
                margin-right: 10px;
                color: var(--dark-text);
            }
            /* Specific column adjustments */
            .table tbody td:first-child::before { content: "No."; }
            .table tbody td:nth-child(2)::before { content: "Nama Supplier"; }
            .table tbody td:nth-child(3)::before { content: "Telepon"; }
            .table tbody td:nth-child(4)::before { content: "Alamat"; }
            .table tbody td:nth-child(5)::before { content: "Status"; }
            .table tbody td:nth-child(6) { justify-content: flex-end; /* Align action buttons to the right */ }
            .table tbody td:nth-child(6)::before { content: "Aksi"; } /* Add label for actions */

            .navbar-toggler {
                display: block; /* Show hamburger menu button */
                position: fixed;
                top: 15px;
                left: 15px;
                z-index: 1060; /* Above sidebar */
                background-color: var(--primary-blue);
                border: none;
                color: var(--white);
                padding: 8px 12px;
                border-radius: 5px;
            }
            .navbar-toggler .fas {
                font-size: 1.2rem;
            }
            .overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background-color: rgba(0,0,0,0.5);
                z-index: 1040;
                display: none;
            }
            .overlay.show {
                display: block;
            }
        }
    </style>
</head>
<body>
    <div class="main-wrapper">
        <!-- Hamburger menu button for mobile -->
        <button class="navbar-toggler d-block d-lg-none" type="button" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>

        <?php include 'sidebar.php'; // Pastikan sidebar.php juga responsif atau sesuaikan ?>
        
        <div class="overlay" id="sidebarOverlay"></div>

        <main class="main-content">
            <header class="page-header">
                <h2>Manajemen Supplier</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSupplierModal"><i class="fas fa-plus"></i> Tambah Supplier</button>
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
                                    <th>No</th>
                                    <th>Nama Supplier</th>
                                    <th>Telepon</th>
                                    <th>Alamat</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($supplier_list)): ?>
                                <tr>
                                    <td colspan="6" class="text-center" data-label="Informasi">Belum ada data supplier.</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($supplier_list as $index => $supplier): ?>
                                <tr>
                                    <td data-label="No"><?= $index + 1 ?></td>
                                    <td data-label="Nama Supplier"><?= htmlspecialchars($supplier['supplier_nama']) ?></td>
                                    <td data-label="Telepon"><?= htmlspecialchars($supplier['supplier_telepon']) ?></td>
                                    <td data-label="Alamat"><?= htmlspecialchars($supplier['supplier_alamat']) ?></td>
                                    <td data-label="Status">
                                        <?php if($supplier['supplier_status'] == 1): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Tidak Aktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Aksi" class="action-buttons">
                                        <button class="btn btn-sm btn-warning edit-btn" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editSupplierModal"
                                                data-id="<?= $supplier['supplier_id'] ?>"
                                                data-nama="<?= htmlspecialchars($supplier['supplier_nama']) ?>"
                                                data-telepon="<?= htmlspecialchars($supplier['supplier_telepon']) ?>"
                                                data-alamat="<?= htmlspecialchars($supplier['supplier_alamat']) ?>"
                                                data-status="<?= $supplier['supplier_status'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="supplier_hapus.php?id=<?= $supplier['supplier_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus supplier ini?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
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

    <!-- Modal Tambah Supplier -->
    <div class="modal fade" id="addSupplierModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="supplier_simpan.php" method="POST">
                    <div class="modal-header"><h5 class="modal-title">Tambah Supplier Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label">Nama Supplier</label><input type="text" class="form-control" name="nama" required></div>
                        <div class="mb-3"><label class="form-label">No. Telepon</label><input type="text" class="form-control" name="telepon"></div>
                        <div class="mb-3"><label class="form-label">Alamat</label><textarea class="form-control" name="alamat" rows="3"></textarea></div>
                        <div class="mb-3"><label class="form-label">Status</label><select class="form-select" name="status"><option value="1" selected>Aktif</option><option value="0">Tidak Aktif</option></select></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
                </form>    
            </div>
        </div>
    </div>

    <!-- Modal Edit Supplier -->
    <div class="modal fade" id="editSupplierModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="supplier_edit.php" method="POST">
                    <div class="modal-header"><h5 class="modal-title">Edit Supplier</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3"><label class="form-label">Nama Supplier</label><input type="text" class="form-control" name="nama" id="edit_nama" required></div>
                        <div class="mb-3"><label class="form-label">No. Telepon</label><input type="text" class="form-control" name="telepon" id="edit_telepon"></div>
                        <div class="mb-3"><label class="form-label">Alamat</label><textarea class="form-control" name="alamat" id="edit_alamat" rows="3"></textarea></div>
                        <div class="mb-3"><label class="form-label">Status</label><select class="form-select" name="status" id="edit_status"><option value="1">Aktif</option><option value="0">Tidak Aktif</option></select></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Update Data</button></div>
                </form>    
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Edit Supplier Modal Logic
        var editModalEl = document.getElementById('editSupplierModal');
        editModalEl.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var modal = this;
            modal.querySelector('#edit_id').value = button.getAttribute('data-id');
            modal.querySelector('#edit_nama').value = button.getAttribute('data-nama');
            modal.querySelector('#edit_telepon').value = button.getAttribute('data-telepon');
            modal.querySelector('#edit_alamat').value = button.getAttribute('data-alamat');
            modal.querySelector('#edit_status').value = button.getAttribute('data-status');
        });

        // Sidebar Toggle Logic for Mobile
        const sidebar = document.querySelector('.sidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const mainContent = document.querySelector('.main-content');

        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
            sidebarOverlay.classList.toggle('show');
            // Prevent scrolling on body when sidebar is open
            document.body.classList.toggle('overflow-hidden');
        });

        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.classList.remove('overflow-hidden');
        });

        // Close sidebar on navigation item click (optional)
        const navLinks = document.querySelectorAll('.sidebar-nav li a');
        navLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 991.98) {
                    sidebar.classList.remove('show');
                    sidebarOverlay.classList.remove('show');
                    document.body.classList.remove('overflow-hidden');
                }
            });
        });

        // Adjust main-content margin based on sidebar visibility on desktop
        function adjustMainContentMargin() {
            if (window.innerWidth > 991.98) {
                mainContent.style.marginLeft = 'var(--sidebar-width)';
            } else {
                mainContent.style.marginLeft = '0';
            }
        }
        adjustMainContentMargin(); // Initial call
        window.addEventListener('resize', adjustMainContentMargin); // Adjust on resize
    });
    </script>
</body>
</html>