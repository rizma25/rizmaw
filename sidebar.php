<?php
// Memastikan session dimulai dengan aman. Kode ini sekarang berada di baris 2.
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Ini adalah baris 3 yang sekarang akan berhasil.
}

// Pemeriksaan keamanan untuk variabel $currentPage agar tidak error.
if (!isset($currentPage)) {
    $currentPage = '';
}

// Mengambil user_role dengan aman dari session.
$user_role = $_SESSION['user_role'] ?? 'tamu'; 
?>
<aside class="sidebar">
    <div class="main-menu-wrapper"> 
        <a href="index.php" class="sidebar-header">
            <!-- Pastikan nama file dan path gambar logo Anda sudah benar -->
            <img src="stokku.png" alt="Logo Stokku" class="sidebar-logo">
            <span class="logo-text"></span>
        </a>
        
        <h6 class="sidebar-menu-title">MENU</h6>
        <ul class="sidebar-nav">
            <?php if ($user_role == 'admin'): ?>
                <li><a href="index.php" class="nav-link <?= ($currentPage == 'dashboard') ? 'active' : '' ?>"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="produk.php" class="nav-link <?= ($currentPage == 'produk') ? 'active' : '' ?>"><i class="fas fa-box-open"></i> Produk</a></li>
                <li><a href="kategori.php" class="nav-link <?= ($currentPage == 'kategori') ? 'active' : '' ?>"><i class="fas fa-tags"></i> Kategori</a></li>
                <li><a href="supplier.php" class="nav-link <?= ($currentPage == 'supplier') ? 'active' : '' ?>"><i class="fas fa-truck"></i> Supplier</a></li>
                <li><a href="inventory.php" class="nav-link <?= ($currentPage == 'inventory') ? 'active' : '' ?>"><i class="fas fa-warehouse"></i> Inventory</a></li>
                <li><a href="pos.php" class="nav-link <?= ($currentPage == 'pos') ? 'active' : '' ?>"><i class="fas fa-cash-register"></i> POS</a></li>
                <li><a href="laporan.php" class="nav-link <?= ($currentPage == 'laporan_analitik') ? 'active' : '' ?>"><i class="fas fa-chart-pie"></i> Laporan Analitik</a></li>
                <li><a href="manajemen.php" class="nav-link <?= ($currentPage == 'manajemen_user') ? 'active' : '' ?>"><i class="fas fa-users-cog"></i> Manajemen User</a></li>

            <?php elseif ($user_role == 'kasir'): ?>
                <li><a href="pos.php" class="nav-link <?= ($currentPage == 'pos') ? 'active' : '' ?>"><i class="fas fa-cash-register"></i> POS</a></li>
            
            <?php elseif ($user_role == 'owner'): ?>
                <li><a href="index.php" class="nav-link <?= ($currentPage == 'dashboard') ? 'active' : '' ?>"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="laporan.php" class="nav-link <?= ($currentPage == 'laporan_analitik') ? 'active' : '' ?>"><i class="fas fa-chart-pie"></i> Laporan Analitik</a></li>
            <?php endif; ?>
        </ul>
    </div>
    
    <div class="logout-link">
        <ul class="sidebar-nav">
             <li>
                <a href="logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</aside>