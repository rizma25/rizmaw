<?php
// Memastikan session dimulai dengan aman.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pemeriksaan keamanan untuk variabel $currentPage.
if (!isset($currentPage)) {
    $currentPage = '';
}

// Mengambil user_role dengan aman dari session.
$user_role = $_SESSION['user_role'] ?? 'tamu';
?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-inner">
        <div class="sidebar-header">
            <a href="index.php" class="sidebar-brand">
                <!-- Pastikan nama file dan path gambar logo Anda sudah benar -->
                <img src="stokku.png" alt="Logo Stokku" class="sidebar-logo">
                <span class="sidebar-brand-text"></span>
            </a>
        </div>

        <nav class="sidebar-nav-wrapper">
            <h6 class="sidebar-menu-title">MENU</h6>
            <ul class="sidebar-nav">
                <?php if ($user_role == 'admin'): ?>
                    <li class="nav-item">
                        <a href="index.php" class="nav-link <?= ($currentPage == 'dashboard') ? 'active' : '' ?>">
                            <i class="fas fa-home nav-icon"></i> <span class="nav-text">Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="produk.php" class="nav-link <?= ($currentPage == 'produk') ? 'active' : '' ?>">
                            <i class="fas fa-box-open nav-icon"></i> <span class="nav-text">Produk</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="kategori.php" class="nav-link <?= ($currentPage == 'kategori') ? 'active' : '' ?>">
                            <i class="fas fa-tags nav-icon"></i> <span class="nav-text">Kategori</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="supplier.php" class="nav-link <?= ($currentPage == 'supplier') ? 'active' : '' ?>">
                            <i class="fas fa-truck nav-icon"></i> <span class="nav-text">Supplier</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="inventory.php" class="nav-link <?= ($currentPage == 'inventory') ? 'active' : '' ?>">
                            <i class="fas fa-warehouse nav-icon"></i> <span class="nav-text">Inventory</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="pos.php" class="nav-link <?= ($currentPage == 'pos') ? 'active' : '' ?>">
                            <i class="fas fa-cash-register nav-icon"></i> <span class="nav-text">POS</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="laporan.php" class="nav-link <?= ($currentPage == 'laporan_analitik') ? 'active' : '' ?>">
                            <i class="fas fa-chart-pie nav-icon"></i> <span class="nav-text">Laporan Analitik</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="manajemen.php" class="nav-link <?= ($currentPage == 'manajemen_user') ? 'active' : '' ?>">
                            <i class="fas fa-users-cog nav-icon"></i> <span class="nav-text">Manajemen User</span>
                        </a>
                    </li>

                <?php elseif ($user_role == 'kasir'): ?>
                    <li class="nav-item">
                        <a href="pos.php" class="nav-link <?= ($currentPage == 'pos') ? 'active' : '' ?>">
                            <i class="fas fa-cash-register nav-icon"></i> <span class="nav-text">POS</span>
                        </a>
                    </li>

                <?php elseif ($user_role == 'owner'): ?>
                    <li class="nav-item">
                        <a href="index.php" class="nav-link <?= ($currentPage == 'dashboard') ? 'active' : '' ?>">
                            <i class="fas fa-home nav-icon"></i> <span class="nav-text">Dashboard</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="laporan.php" class="nav-link <?= ($currentPage == 'laporan_analitik') ? 'active' : '' ?>">
                            <i class="fas fa-chart-pie nav-icon"></i> <span class="nav-text">Laporan Analitik</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>

    <div class="sidebar-footer">
        <ul class="sidebar-nav">
             <li class="nav-item">
                <a href="logout.php" class="nav-link">
                    <i class="fas fa-sign-out-alt nav-icon"></i> <span class="nav-text">Logout</span>
                </a>
            </li>
        </ul>
    </div>
</aside>

<!-- Overlay ada di file HTML utama (kategori.php) sekarang -->
<!-- <div class="overlay" id="sidebarOverlay"></div> -->

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        let touchstartX = 0;
        let touchendX = 0;
        const minSwipeDistance = 50; // Jarak swipe minimum untuk menutup sidebar

        function closeSidebar() {
            sidebar.classList.remove('active');
            // Hanya hapus overlay active jika ada
            if (sidebarOverlay) {
                sidebarOverlay.classList.remove('active');
            }
        }

        function openSidebar() {
            sidebar.classList.add('active');
            if (sidebarOverlay) {
                sidebarOverlay.classList.add('active');
            }
        }

        if (sidebarToggle && sidebar) { // sidebarOverlay mungkin tidak selalu ada di semua page yang include sidebar.php
            // Toggle biasa
            sidebarToggle.addEventListener('click', function() {
                if (sidebar.classList.contains('active')) {
                    closeSidebar();
                } else {
                    openSidebar();
                }
            });

            // Klik overlay untuk menutup
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', function() {
                    closeSidebar();
                });
            }

            // --- Fungsionalitas Swipe untuk Sidebar ---
            // Mencegah scroll saat swipe di sidebar saat sidebar terbuka
            sidebar.addEventListener('touchmove', function(event) {
                if (sidebar.classList.contains('active')) {
                    event.preventDefault();
                }
            }, { passive: false }); // Gunakan passive: false untuk memungkinkan preventDefault

            sidebar.addEventListener('touchstart', function(event) {
                touchstartX = event.changedTouches[0].screenX;
            }, false);

            sidebar.addEventListener('touchend', function(event) {
                touchendX = event.changedTouches[0].screenX;
                handleGesure();
            }, false);

            function handleGesure() {
                const distance = touchendX - touchstartX;
                // Jika sidebar aktif dan swipe ke kiri (dari dalam sidebar ke luar)
                if (sidebar.classList.contains('active') && distance < -minSwipeDistance) {
                    closeSidebar();
                }
            }
        }

        // Adjust main-content margin-left based on sidebar visibility on desktop
         Ini dipindahkan ke laporan.php karena main-content ada di sana
         const mainContent = document.getElementById('mainContent');
         const adjustMainContentMargin = () => {
             if (window.innerWidth > 768) {
                 if (mainContent) {
                     mainContent.style.marginLeft = '250px';
                     mainContent.style.width = 'calc(100% - 250px)';
                 }
                 sidebar.classList.remove('active'); // Ensure sidebar is hidden on larger screens if active from mobile
                 sidebarOverlay?.classList.remove('active'); // Use optional chaining for sidebarOverlay
             } else {
                 if (mainContent) {
                     mainContent.style.marginLeft = '0';
                     mainContent.style.width = '100%';
                 }
                 Sidebar state (active/collapsed) will be handled by the toggle button on mobile
             }
         };

        window.addEventListener('resize', adjustMainContentMargin);
        adjustMainContentMargin(); // Call on initial load
    });
</script>