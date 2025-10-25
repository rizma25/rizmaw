<?php
// Logika session_start() dan pengecekan login telah dihapus
require_once 'koneksi.php'; 

$currentPage = 'kategori'; 

$pesan = '';

// Logika untuk menambah, mengedit, dan menghapus kategori tetap sama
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
        $sql = "DELETE FROM kategori WHERE kategori_id = $id";
         if (mysqli_query($koneksi, $sql)) {
            header("Location: kategori.php?status=deleted");
            exit;
        } else {
            $pesan = "<div class='alert alert-danger alert-dismissible fade show'>Gagal menghapus kategori: " . mysqli_error($koneksi) . "<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
        }
    }
}

if(isset($_GET['status']) && $_GET['status'] == 'deleted'){
    $pesan = "<div class='alert alert-success alert-dismissible fade show'>Kategori berhasil dihapus.<button type='button' class='btn-close' data-bs-dismiss='alert'></button></div>";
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
        
        /* Style Sidebar dari index.php */
        .sidebar { width: var(--sidebar-width); background-color: var(--white); padding: 25px; height: 100vh; position: fixed; left: 0; top: 0; border-right: 1px solid var(--border-color); display: flex; flex-direction: column; }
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

        /* Style Main Content dari index.php */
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
                                        <td colspan="4" class="text-center">Belum ada data kategori.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($daftar_kategori as $index => $kategori): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars($kategori['kategori_name']); ?></td>
                                        <td>
                                            <?php if ($kategori['kategori_status'] == 1): ?>
                                                <span class="badge bg-success">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Tidak Aktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-warning edit-btn"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editModal"
                                                    data-id="<?php echo $kategori['kategori_id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($kategori['kategori_name']); ?>"
                                                    data-status="<?php echo $kategori['kategori_status']; ?>">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="kategori.php?action=delete&id=<?php echo $kategori['kategori_id']; ?>" 
                                               class="btn btn-sm btn-danger" 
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

    <!-- Modal Tambah Kategori  -->
    <div class="modal fade" id="tambahModal" tabindex="-1">
        <div class="modal-dialog">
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

    <!-- Modal Edit Kategori  -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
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

    <!-- JavaScript  -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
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
        });
    </script>
</body>
</html>