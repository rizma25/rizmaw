<?php
// -- BLOK LOGIN DAN ROLE CHECK DIHAPUS --
// session_start();
// if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
//     header("Location: login.php");
//     exit;
// }
// if ($_SESSION['user_role'] !== 'admin') {
//     die("AKSES DITOLAK: Halaman ini hanya untuk Admin.");
// }
// -----------------------------------------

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

        .main-content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); padding: 30px; }

        .user-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }
        .table {
            background-color: #ffffff;
            border-radius: .5rem;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
        }
        .action-link { text-decoration: none; font-weight: 500; margin: 0 5px; }
        .action-edit { color: #198754; }
        .action-hapus { color: #dc3545; }
    </style>
</head>

<body>
    <div class="main-wrapper">
        <?php include 'sidebar.php'; ?>

        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3">Manajemen User</h1>
                <!-- Pesan "Halo" yang menggunakan sesi telah dihapus -->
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
                                    $role_text = ($user['user_role'] == 1) ? 'Admin' : (($user['user_role'] == 2) ? 'Kasir' : 'Owner');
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
        });
    </script>
</body>
</html>