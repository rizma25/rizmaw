<?php
session_start();
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}
if ($_SESSION['user_role'] !== 'admin') {
    die("AKSES DITOLAK: Halaman ini hanya untuk Admin.");
}

$currentPage = 'manajemen_user';

include 'koneksi.php';

$query = "SELECT user_id, user_username, user_role, user_status, created_at FROM users ORDER BY user_id DESC";
$result = mysqli_query($koneksi, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stokku - Manajemen User</title>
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

        /* Sidebar Styling */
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
            z-index: 1050; /* Pastikan sidebar di atas konten lain */
            transition: transform 0.3s ease-in-out;
        }
        .sidebar-header { display: flex; align-items: center; margin-bottom: 40px; padding-left: 10px; text-decoration: none; }
        .sidebar-header .sidebar-logo { height: 30px; }
        .sidebar-menu-title { font-size: 12px; color: var(--light-text); text-transform: uppercase; font-weight: 500; margin: 20px 0 10px 10px; }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .main-menu-wrapper { flex-grow: 1; }
        .sidebar-nav li a { display: flex; align-items: center; padding: 12px 15px; color: var(--light-text); text-decoration: none; border-radius: 8px; margin-bottom: 5px; font-weight: 500; transition: all 0.2s ease; }
        .sidebar-nav li a i { margin-right: 15px; width: 20px; text-align: center; font-size: 16px; }
        .sidebar-nav li a.active, .sidebar-nav li a:hover { background-color: var(--primary-blue); color: var(--white); }
        .sidebar-footer { margin-top: auto; } /* Dorong footer ke bawah */
        .sidebar-footer .nav-item { border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: 1rem; }

        /* Main Content Styling */
        .main-content { 
            margin-left: var(--sidebar-width); 
            width: calc(100% - var(--sidebar-width)); 
            padding: 30px; 
            transition: margin-left 0.3s ease-in-out, width 0.3s ease-in-out; 
        }

        .user-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }
        .table {
            background-color: #ffffff;
            border-radius: .5rem;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
        }
        .action-link { text-decoration: none; font-weight: 500; margin: 0 5px; }
        .action-edit { color: #198754; }
        .action-hapus { color: #dc3545; }

        /* Overlay for mobile sidebar */
        .sidebar-overlay { /* Renamed from .overlay to be consistent with previous code */
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1040;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease-in-out, visibility 0.3s ease-in-out;
        }
        .sidebar-overlay.show { /* Renamed from .active to be consistent with previous code */
            opacity: 1;
            visibility: visible;
        }
        body.overflow-hidden {
            overflow: hidden; /* Prevent body scroll when sidebar is open */
        }

        /* Sidebar Toggle Button for Mobile */
        .navbar-toggler { /* Renamed from .sidebar-toggle for consistency with previous code */
            display: none; /* Hidden by default */
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1051; /* Pastikan di atas sidebar dan overlay */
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

        /* Responsive Styles */
        @media (max-width: 992px) { /* Untuk tablet dan mobile */
            .navbar-toggler {
                display: block; /* Tampilkan tombol toggle di mobile */
            }
            .sidebar {
                transform: translateX(-100%); /* Sembunyikan sidebar secara default */
                width: 260px; /* Lebar sidebar di mobile */
                box-shadow: 3px 0 10px rgba(0,0,0,0.1);
                padding-left: 15px;
                padding-right: 15px;
            }
            .sidebar.show { /* Menggunakan .show untuk konsistensi */
                transform: translateX(0); /* Tampilkan sidebar saat aktif */
            }
            .main-content {
                margin-left: 0; /* Konten utama mengambil seluruh lebar */
                width: 100%;
                padding: 15px; /* Kurangi padding di mobile */
                padding-top: 70px; /* Beri ruang untuk tombol toggler */
            }
            
            .d-flex.justify-content-between.align-items-center.mb-4 {
                flex-direction: column; /* Ubah ke kolom untuk mobile */
                align-items: flex-start; /* Sejajarkan ke kiri */
                padding-left: 15px; /* Beri padding agar tidak terlalu mepet */
                padding-right: 15px;
            }
            .h3 {
                margin-bottom: 10px; /* Spasi bawah untuk judul di mobile */
                font-size: 24px; /* Sesuaikan ukuran font judul */
            }
            .card-body .d-flex.justify-content-end.mb-3 {
                justify-content: flex-start !important; /* Pindahkan tombol 'Tambah User' ke kiri */
            }
            .table th, .table td {
                padding: 0.75rem 0.5rem; /* Sesuaikan padding tabel di mobile */
                font-size: 13px;
            }
            .user-avatar {
                width: 35px;
                height: 35px;
            }
            .action-link {
                display: block; /* Buat link aksi menjadi blok agar punya ruang */
                margin: 5px 0; /* Spasi antar link aksi */
            }
        }

        @media (max-width: 768px) { /* Untuk tablet kecil */
            .h3 { font-size: 22px; }
            .btn {
                padding: .4rem .8rem;
                font-size: 13px;
            }
        }

        @media (max-width: 576px) { /* Untuk smartphone */
            body {
                font-size: 13px; /* Ukuran font lebih kecil */
            }
            .main-content {
                padding: 10px; /* Padding lebih kecil lagi */
            }
            .sidebar-header {
                margin-bottom: 20px;
            }
            .sidebar-nav li a {
                padding: 10px 10px;
            }
            .sidebar-nav li a i {
                margin-right: 10px;
            }
            /* Menyesuaikan modal agar lebih baik di layar kecil */
            .modal-dialog {
                margin: 0.5rem;
            }
            .modal-content {
                border-radius: 0.3rem;
            }
            /* Memastikan tabel dapat di-scroll secara horizontal */
            .table-responsive {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch; /* Untuk smooth scrolling di iOS */
            }
            .h3 { font-size: 18px; }
        }
    </style>
</head>

<body>
    <div class="main-wrapper">
        <!-- Tombol Toggle Sidebar untuk Mobile -->
        <button class="navbar-toggler" id="sidebarToggle" aria-label="Toggle navigation">
            <i class="fas fa-bars"></i>
        </button>

        <?php include 'sidebar.php'; ?>
        <!-- Overlay untuk menutup sidebar saat di mobile -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Manajemen User</h1>
                <!-- Tombol "Tambah User" akan dipindahkan ke dalam card-body untuk mobile -->
            </div>

            <?php if(isset($_GET['status'])): ?>
            <div class="alert alert-<?php echo $_GET['status'] == 'sukses' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_GET['pesan']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-end mb-3">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                            <i class="fas fa-plus me-2"></i>Tambah User
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Username</th>
                                    <th scope="col">Role</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Tanggal Dibuat</th>
                                    <th scope="col" class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($user = mysqli_fetch_assoc($result)):
                                    // Pastikan user_role adalah integer untuk perbandingan
                                    $user_role_int = (int)$user['user_role'];
                                    $role_text = ($user_role_int === 1) ? 'Admin' : (($user_role_int === 2) ? 'Kasir' : 'Owner');
                                    $status_text = ($user['user_status'] == 1) ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-danger">Tidak Aktif</span>';
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="https://i.pravatar.cc/40?u=<?php echo $user['user_id']; ?>" alt="avatar" class="user-avatar me-3" />
                                            <span><?php echo htmlspecialchars($user['user_username']); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo $role_text; ?></td>
                                    <td><?php echo $status_text; ?></td>
                                    <td><?php echo $user['created_at'] ? date('d M Y, H:i', strtotime($user['created_at'])) : '-'; ?></td>
                                    <td class="text-end">
                                        <a href="#" class="action-link action-edit" data-bs-toggle="modal" data-bs-target="#editUserModal"
                                            data-id="<?php echo $user['user_id']; ?>"
                                            data-username="<?php echo htmlspecialchars($user['user_username']); ?>"
                                            data-role="<?php echo $user['user_role']; ?>"
                                            data-status="<?php echo $user['user_status']; ?>">
                                            Edit
                                        </a>
                                        <a href="koneksi/user_hapus.php?id=<?php echo $user['user_id']; ?>" class="action-link action-hapus" onclick="return confirm('Yakin ingin menghapus user ini?')">
                                            Hapus
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah User -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Tambah User Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form action="koneksi/user_simpan.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label">Username</label><input type="text" class="form-control" name="user_username" required></div>
                        <div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="user_pass" required></div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="user_role" required>
                                <option value="" disabled selected>Pilih Role...</option>
                                <option value="1">Admin</option>
                                <option value="2">Kasir</option>
                                <option value="3">Owner</option>
                            </select>
                        </div>
                        <div class="mb-3"><label class="form-label">Status</label><select class="form-select" name="user_status" required><option value="1">Aktif</option><option value="0">Tidak Aktif</option></select></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit User -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Edit User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form action="koneksi/user_edit.php" method="POST">
                    <input type="hidden" name="user_id" id="editUserId">
                    <div class="modal-body">
                        <div class="mb-3"><label class="form-label">Username</label><input type="text" class="form-control" id="editUserName" name="user_username" required></div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" id="editUserRole" name="user_role" required>
                                <option value="" disabled>Pilih Role...</option>
                                <option value="1">Admin</option>
                                <option value="2">Kasir</option>
                                <option value="3">Owner</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" id="editUserStatus" name="user_status" required>
                                <option value="1">Aktif</option>
                                <option value="0">Tidak Aktif</option>
                            </select>
                        </div>
                        <div class="mb-3"><label class="form-label">Password Baru (Kosongkan jika tidak diubah)</label><input type="password" class="form-control" name="user_pass"></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan Perubahan</button></div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var editModal = document.getElementById('editUserModal');
            editModal.addEventListener('show.bs.modal', function (event) {
                var button = event.relatedTarget;
                var id = button.getAttribute('data-id');
                var username = button.getAttribute('data-username');
                var role = button.getAttribute('data-role');
                var status = button.getAttribute('data-status');

                editModal.querySelector('#editUserId').value = id;
                editModal.querySelector('#editUserName').value = username;
                editModal.querySelector('#editUserRole').value = role;
                editModal.querySelector('#editUserStatus').value = status;
            });

            // JavaScript untuk Toggling Sidebar
            const sidebar = document.getElementById('sidebar'); // Asumsi ada ID 'sidebar' di sidebar.php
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

                // Menutup sidebar saat link navigasi di-klik (hanya di mode mobile)
                // Asumsi sidebar.php memiliki struktur .sidebar-nav li a
                const navLinks = sidebar.querySelectorAll('.sidebar-nav li a');
                navLinks.forEach(link => {
                    link.addEventListener('click', function() {
                        if (window.innerWidth <= 992) {
                            closeSidebar();
                        }
                    });
                });

                window.addEventListener('resize', function() {
                    if (window.innerWidth > 992 && sidebar.classList.contains('show')) {
                        closeSidebar();
                    }
                });
            }
        });
    </script>
</body>
</html>