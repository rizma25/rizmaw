<?php
session_start();
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

require_once 'koneksi.php';

$currentPage = 'kategori';

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah_kategori'])) {
        $nama = mysqli_real_escape_string($koneksi, $_POST['kategori_name']);
        $status = (int)$_POST['kategori_status'];

        if (!empty($nama)) {
            $sql = "INSERT INTO kategori (kategori_name, kategori_status) VALUES ('$nama', '$status')";
            if (mysqli_query($koneksi, $sql)) {
                $pesan = "<div class='alert alert-success alert-dismissible fade show'>Kategori berhasil ditambahkan.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            } else {
                $pesan = "<div class='alert alert-danger alert-dismissible fade show'>Gagal menambahkan kategori: " . mysqli_error($koneksi) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            }
        } else {
             $pesan = "<div class='alert alert-warning alert-dismissible fade show'>Nama kategori tidak boleh kosong.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    }

    if (isset($_POST['edit_kategori'])) {
        $id = (int)$_POST['kategori_id'];
        $nama = mysqli_real_escape_string($koneksi, $_POST['kategori_name']);
        $status = (int)$_POST['kategori_status'];

        if (!empty($nama) && $id > 0) {
            $sql = "UPDATE kategori SET kategori_name = '$nama', kategori_status = '$status' WHERE kategori_id = $id";
            if (mysqli_query($koneksi, $sql)) {
                $pesan = "<div class='alert alert-success alert-dismissible fade show'>Kategori berhasil diperbarui.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            } else {
                $pesan = "<div class='alert alert-danger alert-dismissible fade show'>Gagal memperbarui kategori: " . mysqli_error($koneksi) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            }
        } else {
             $pesan = "<div class='alert alert-warning alert-dismissible fade show'>Data tidak lengkap untuk pembaruan.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    }
}

if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($id > 0) {
        // Cek apakah kategori sedang digunakan oleh barang
        $check_sql = "SELECT COUNT(*) AS total_barang FROM barang WHERE barang_kategori = $id";
        $check_result = mysqli_query($koneksi, $check_sql);
        $check_data = mysqli_fetch_assoc($check_result);

        if ($check_data['total_barang'] > 0) {
            // Jika kategori digunakan, berikan pesan error
            header("Location: kategori.php?status=error&pesan=" . urlencode("Kategori tidak bisa dihapus karena sedang digunakan oleh {$check_data['total_barang']} produk."));
            exit;
        } else {
            // Jika tidak digunakan, hapus kategori
            $sql = "DELETE FROM kategori WHERE kategori_id = $id";
             if (mysqli_query($koneksi, $sql)) {
                header("Location: kategori.php?status=deleted");
                exit;
            } else {
                $pesan = "<div class='alert alert-danger alert-dismissible fade show'>Gagal menghapus kategori: " . mysqli_error($koneksi) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
            }
        }
    }
}

// Menampilkan pesan dari parameter URL
if(isset($_GET['status'])){
    if($_GET['status'] == 'deleted'){
        $pesan = "<div class='alert alert-success alert-dismissible fade show'>Kategori berhasil dihapus.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    } elseif($_GET['status'] == 'error' && isset($_GET['pesan'])){
        $pesan = "<div class='alert alert-danger alert-dismissible fade show'>" . htmlspecialchars($_GET['pesan']) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
    }
}


$daftar_kategori = [];
$sql = "SELECT kategori_id, kategori_name, kategori_status FROM kategori ORDER BY kategori_id DESC";
$result = mysqli_query($koneksi, $sql);
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $daftar_kategori[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stokku - Manajemen Kategori</title>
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
            z-index: 1050;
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
        .sidebar-footer { margin-top: auto; border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: 1rem; }

        .main-content {
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            padding: 30px;
            transition: margin-left 0.3s ease-in-out, width 0.3s ease-in-out;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap; /* Added for responsiveness */
            gap: 15px; /* Added for spacing on wrap */
        }
        .page-header h2 { font-size: 24px; font-weight: 600; margin: 0; }

        .table {
            background-color: #fff;
            border-radius: .5rem;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
        }
        .action-btn { margin-right: 5px; }

        /* Overlay untuk mobile */
        .overlay {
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
        .overlay.active {
            opacity: 1;
            visibility: visible;
        }

        /* Sidebar Toggle Button for Mobile */
        .sidebar-toggle {
            display: none; /* Sembunyikan secara default */
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--dark-text);
            padding: 5px 10px;
            border-radius: 5px;
            background-color: var(--primary-blue); /* Changed background for better visibility */
            color: var(--white); /* Changed icon color */
            border: none;
            transition: background-color 0.2s ease;
            position: fixed; /* Fixed position */
            top: 15px;
            left: 15px;
            z-index: 1060; /* Above sidebar and overlay */
        }
        .sidebar-toggle:hover {
            background-color: #3653d3; /* Slightly darker blue on hover */
        }


        /* Responsive Styles */
        @media (max-width: 991.98px) { /* Untuk tablet dan mobile, using Bootstrap's `lg` breakpoint */
            .sidebar {
                transform: translateX(-100%); /* Sembunyikan sidebar secara default */
                width: 100%; /* Full width on mobile */
                height: 100%; /* Full height on mobile */
                padding: 15px;
            }
            .sidebar.active {
                transform: translateX(0); /* Tampilkan sidebar saat aktif */
            }
            .main-content {
                margin-left: 0; /* Konten utama mengambil seluruh lebar */
                width: 100%;
                padding: 15px; /* Kurangi padding di mobile */
            }
            .sidebar-toggle {
                display: block; /* Tampilkan tombol toggle di mobile */
            }
            .page-header {
                flex-direction: column; /* Stack items vertically */
                align-items: flex-start; /* Align to the start */
                margin-bottom: 20px;
            }
            .page-header h2 {
                width: 100%; /* Pastikan judul mengambil lebar penuh */
                margin-bottom: 15px; /* Spasi bawah untuk judul */
                font-size: 20px; /* Smaller font size for mobile header */
            }
            .page-header .btn {
                width: 100%; /* Tombol "Tambah Kategori" mengambil lebar penuh */
            }

            /* Perbaiki tampilan modal untuk layar kecil */
            .modal-dialog {
                margin: 0.5rem; /* Memberi sedikit margin agar tidak terlalu rapat ke tepi */
                max-width: none; /* Izinkan modal mengambil lebar penuh */
                width: calc(100% - 1rem); /* Sesuaikan lebar dengan margin */
            }
            .modal-content {
                border-radius: 0.3rem;
            }
            /* Memastikan tabel dapat di-scroll secara horizontal */
            .table-responsive {
                border: none; /* Remove default border */
                overflow-x: auto;
                -webkit-overflow-scrolling: touch; /* Untuk smooth scrolling di iOS */
            }

            /* Card-like table rows for mobile */
            .table thead {
                display: none; /* Hide table header */
            }
            .table tbody tr {
                display: block; /* Make rows behave like blocks */
                margin-bottom: 15px;
                border: 1px solid var(--border-color);
                border-radius: 8px;
                padding: 10px;
                background-color: var(--white);
            }
            .table tbody td {
                display: flex; /* Make cells flex items */
                justify-content: space-between;
                align-items: center;
                padding: 8px 5px;
                border: none;
                border-bottom: 1px dashed var(--border-color); /* Separator between fields */
            }
            .table tbody td:last-child {
                border-bottom: none; /* No separator for the last cell */
            }
            .table tbody td::before {
                content: attr(data-label); /* Use data-label for pseudo-elements */
                font-weight: 600;
                margin-right: 10px;
                color: var(--dark-text);
            }
            /* Specific data-label content for each column */
            .table tbody td:nth-child(1)::before { content: "No."; }
            .table tbody td:nth-child(2)::before { content: "Nama Kategori"; }
            .table tbody td:nth-child(3)::before { content: "Status"; }
            .table tbody td:nth-child(4) { justify-content: flex-end; /* Align action buttons to the right */ }
            .table tbody td:nth-child(4)::before { content: "Aksi"; } /* Add label for actions */
        }

        @media (max-width: 575.98px) { /* Untuk smartphone */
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
            .table tbody td {
                font-size: 13px; /* Ukuran font tabel lebih kecil */
            }
            .action-btn {
                margin-right: 3px; /* Kurangi margin antar link aksi */
                padding: 5px 8px; /* Sesuaikan padding tombol */
                font-size: 12px;
            }
            .btn {
                padding: 8px 12px; /* Sesuaikan padding tombol utama */
                font-size: 13px;
            }
            .sidebar-toggle {
                top: 10px;
                left: 10px;
                font-size: 1.3rem;
                padding: 6px 10px;
            }
        }
    </style>
</head>
<body>
   <div class="main-wrapper">
        <?php include 'sidebar.php'; ?>
        <div class="overlay" id="sidebarOverlay"></div>

        <main class="main-content">
             <header class="page-header">
                <!-- Tombol Toggle Sidebar untuk Mobile -->
                <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle navigation">
                    <i class="fas fa-bars"></i>
                </button>
                <h2>Manajemen Kategori</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#tambahModal">
                    <i class="fas fa-plus"></i> Tambah Kategori
                </button>
            </header>

            <!-- Menampilkan pesan notifikasi -->
            <?php echo $pesan; ?>

            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Nama Kategori</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($daftar_kategori)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center" data-label="Informasi">Belum ada data kategori.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($daftar_kategori as $index => $kategori): ?>
                                    <tr>
                                        <td data-label="#"><?php echo $index + 1; ?></td>
                                        <td data-label="Nama Kategori"><?php echo htmlspecialchars($kategori['kategori_name']); ?></td>
                                        <td data-label="Status">
                                            <?php if ($kategori['kategori_status'] == 1): ?>
                                                <span class="badge bg-success">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Tidak Aktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Aksi">
                                            <button class="btn btn-sm btn-warning action-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editModal"
                                                    data-id="<?php echo $kategori['kategori_id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($kategori['kategori_name']); ?>"
                                                    data-status="<?php echo $kategori['kategori_status']; ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="kategori.php?action=delete&id=<?php echo $kategori['kategori_id']; ?>"
                                               class="btn btn-sm btn-danger action-btn"
                                               onclick="return confirm('Yakin ingin menghapus kategori ini secara permanen?');">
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

    <!-- Modal Tambah Kategori -->
    <div class="modal fade" id="tambahModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kategori Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="kategori.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="kategori_name" class="form-label">Nama Kategori</label>
                            <input type="text" class="form-control" id="kategori_name" name="kategori_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="kategori_status" class="form-label">Status</label>
                            <select class="form-select" id="kategori_status" name="kategori_status">
                                <option value="1" selected>Aktif</option>
                                <option value="0">Tidak Aktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_kategori" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Kategori -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="kategori.php">
                    <input type="hidden" name="kategori_id" id="edit_kategori_id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_kategori_name" class="form-label">Nama Kategori</label>
                            <input type="text" class="form-control" id="edit_kategori_name" name="kategori_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_kategori_status" class="form-label">Status</label>
                            <select class="form-select" id="edit_kategori_status" name="kategori_status">
                                <option value="1">Aktif</option>
                                <option value="0">Tidak Aktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit_kategori" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Edit Modal Logic
            const editModal = document.getElementById('editModal');
            editModal.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const id = button.getAttribute('data-id');
                const name = button.getAttribute('data-name');
                const status = button.getAttribute('data-status');
                const modalTitle = editModal.querySelector('.modal-title');
                const idInput = editModal.querySelector('#edit_kategori_id');
                const nameInput = editModal.querySelector('#edit_kategori_name');
                const statusSelect = editModal.querySelector('#edit_kategori_status');

                modalTitle.textContent = 'Edit Kategori: ' + name;
                idInput.value = id;
                nameInput.value = name;
                statusSelect.value = status;
            });

            // Sidebar Toggle Logic for Mobile
            const sidebar = document.querySelector('.sidebar');
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            const mainContent = document.querySelector('.main-content'); // Get main content for margin adjustment

            if (sidebarToggle) { // Check if the toggle button exists
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('active');
                    sidebarOverlay.classList.toggle('active');
                    document.body.classList.toggle('overflow-hidden'); // Prevent scrolling body when sidebar is open
                });
            }

            if (sidebarOverlay) { // Check if the overlay exists
                sidebarOverlay.addEventListener('click', function() {
                    sidebar.classList.remove('active');
                    sidebarOverlay.classList.remove('active');
                    document.body.classList.remove('overflow-hidden');
                });
            }

            // Close sidebar on navigation item click (optional but good for UX)
            const navLinks = document.querySelectorAll('.sidebar-nav li a');
            navLinks.forEach(link => {
                link.addEventListener('click', () => {
                    if (window.innerWidth <= 991.98) { // Only close on mobile widths
                        sidebar.classList.remove('active');
                        sidebarOverlay.classList.remove('active');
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