<?php
// 1. WAJIB: Memulai sesi di baris paling pertama.
session_start();

// 2. WAJIB: Memeriksa apakah pengguna sudah login.
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// 3. WAJIB: Memeriksa HAK AKSES (ROLE). Hanya admin dan kasir yang boleh masuk.
if (!in_array($_SESSION['user_role'], ['admin', 'kasir'])) {
    // Anda bisa membuat halaman error yang lebih baik jika mau
    die("<h1>AKSES DITOLAK</h1><p>Anda tidak memiliki izin untuk mengakses halaman ini.</p>");
}

// 4. Setelah semua pemeriksaan lolos, lanjutkan memuat halaman.
$currentPage = 'pos';
require_once 'koneksi.php';

$products_from_db = [];
$sql = "SELECT barang_id, barang_nama, barang_harga_jual, barang_stok, barang_gambar FROM barang WHERE barang_status = 1";
$result = mysqli_query($koneksi, $sql);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $gambar_path = 'assets/placeholder.png'; // Gambar default
        if (!empty($row['barang_gambar']) && file_exists('uploads/' . $row['barang_gambar'])) {
            $gambar_path = 'uploads/' . $row['barang_gambar'];
        }

        $products_from_db[] = [
            'id' => (int)$row['barang_id'],
            'name' => $row['barang_nama'],
            'price' => (float)$row['barang_harga_jual'],
            'stock' => (int)$row['barang_stok'],
            'image' => $gambar_path
        ];
    }
}
$products_json = json_encode($products_from_db);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stokku - POS</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@400;500&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-blue: #4361ee; --light-grey-bg: #f7f8fc; --white: #ffffff;
            --dark-text: #343a40; --light-text: #8c909a; --border-color: #eef0f3;
            --success-green: #28a745; --logo-color: #ff6347; --sidebar-width: 250px;
            --cart-bg-color: #1E88E5;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background-color: var(--light-grey-bg); color: var(--dark-text); font-size: 14px; margin: 0; }
        .main-wrapper { display: flex; }
        
        /* Style Sidebar */
        .sidebar { width: var(--sidebar-width); background-color: var(--white); padding: 25px; height: 100vh; position: fixed; left: 0; top: 0; border-right: 1px solid var(--border-color); display: flex; flex-direction: column; z-index: 100; }
        .sidebar-header { display: flex; align-items: center; margin-bottom: 40px; padding-left: 10px; text-decoration: none; }
        .sidebar-header .sidebar-logo { height: 30px; }
        .sidebar-menu-title { font-size: 12px; color: var(--light-text); text-transform: uppercase; font-weight: 500; margin: 20px 0 10px 10px; }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .main-menu-wrapper { flex-grow: 1; }
        .sidebar-nav li a { display: flex; align-items: center; padding: 12px 15px; color: var(--light-text); text-decoration: none; border-radius: 8px; margin-bottom: 5px; font-weight: 500; transition: all 0.2s ease; }
        .sidebar-nav li a i { margin-right: 15px; width: 20px; text-align: center; font-size: 16px; }
        .sidebar-nav li a.active, .sidebar-nav li a:hover { background-color: var(--primary-blue); color: var(--white); }
        .sidebar-logout { margin-top: auto; }

        /* Style Main Content */
        .main-content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); padding: 30px; transition: margin-left 0.3s ease; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-header h2 { font-size: 24px; font-weight: 600; }
        .header-icons { display: flex; align-items: center; gap: 25px; }
        .header-icons img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }

        /* Mobile specific header elements */
        .menu-toggle { display: none; font-size: 24px; cursor: pointer; color: var(--dark-text); }

        /* Style Khusus Halaman POS */
        .pos-container { display: grid; grid-template-columns: 2fr 1fr; gap: 30px; height: calc(100vh - 120px); }
        .product-list-section { display: flex; flex-direction: column; overflow: hidden; }
        .product-search { position: relative; margin-bottom: 20px; }
        .product-search input { width: 100%; border: 1px solid var(--border-color); background-color: var(--white); border-radius: 8px; padding: 12px 15px 12px 45px; font-size: 15px; }
        .product-search i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: var(--light-text); font-size: 18px; }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 20px; overflow-y: auto; padding: 10px; margin: 0 -10px; }
        .pos-product-card { background-color: var(--white); border-radius: 12px; padding: 10px; text-align: left; cursor: pointer; transition: all 0.2s; border: 1px solid var(--border-color); }
        .pos-product-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.08); }
        .pos-product-card.disabled { opacity: 0.5; cursor: not-allowed; background-color: #f3f4f6; }
        .pos-product-card img { width: 100%; height: 120px; object-fit: cover; border-radius: 8px; margin-bottom: 10px; }
        .pos-product-card h6 { font-size: 14px; margin: 0 0 5px 0; font-weight: 600; color: var(--dark-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pos-product-card .price { font-size: 14px; color: var(--primary-blue); font-weight: 600; margin-bottom: 5px; }
        .pos-product-card .stock { font-size: 12px; color: var(--light-text); }
        .cart-section { background-color: var(--cart-bg-color); padding: 30px; border-radius: 16px; display: flex; flex-direction: column; color: var(--white); }
        .cart-section h4 { font-weight: 700; margin: 0 0 25px 0; font-size: 24px; }
        .cart-items { flex-grow: 1; overflow-y: auto; margin-right: -15px; padding-right: 15px; }
        .cart-item { background: rgba(255,255,255,0.1); color: var(--white); padding: 15px; border-radius: 12px; margin-bottom: 15px; display: flex; align-items: center; gap: 15px; }
        .cart-item img { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; }
        .cart-item-details { flex-grow: 1; }
        .cart-item-name { font-size: 15px; font-weight: 600; margin: 0; }
        .cart-item-price { font-size: 13px; color: var(--white); opacity: 0.8; margin: 0; }
        .cart-item-actions { display: flex; align-items: center; gap: 15px; color: var(--white); }
        .qty-btn { cursor: pointer; font-weight: 500; user-select: none; font-size: 20px; line-height: 1; width: 25px; height: 25px; display: flex; justify-content: center; align-items: center; }
        .cart-summary { background: rgba(255,255,255,0.1); border-radius: 12px; padding: 20px; margin-top: 20px; }
        .cart-total { display: flex; justify-content: space-between; font-weight: 700; font-size: 20px; margin-bottom: 20px; }
        .summary-buttons button { width: 100%; padding: 15px; font-weight: 600; border: none; border-radius: 8px; cursor: pointer; font-size: 16px; }
        #checkout-button { background-color: var(--white); color: var(--cart-bg-color); }
        #checkout-button:disabled { background-color: #ccc; cursor: not-allowed; }
        #cancel-button { background-color: transparent; border: 1px solid rgba(255,255,255,0.5); color: var(--white); margin-top: 10px; }
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.6); display: none; justify-content: center; align-items: center; z-index: 1000; }
        .modal-overlay.visible { display: flex; }
        .modal-content { background-color: #fff; width: 420px; padding: 30px; border-radius: 8px; box-shadow: 0 5px 20px rgba(0,0,0,0.2); }
        .modal-buttons { display: flex; justify-content: space-between; margin-top: 25px; gap: 10px; }
        .modal-buttons .btn { flex: 1; font-family: 'Poppins', sans-serif; font-weight: 500; padding: 10px; border-radius: 6px; border: none; cursor: pointer; }
        .btn-primary { background-color: var(--primary-blue); color: var(--white); }
        .btn-secondary { background-color: #f0f0f0; color: var(--dark-text); }
        .receipt-content { font-family: 'Source Code Pro', monospace; color: #000; font-size: 14px; }
        .receipt-content h2, .receipt-content .store-info, .receipt-content .footer { text-align: center; }
        .receipt-content h2 { margin: 0 0 15px 0; font-size: 20px; }
        .receipt-content .store-info p { margin: 2px 0; }
        .receipt-content .row { display: flex; justify-content: space-between; margin-bottom: 6px; }
        .receipt-content .separator { border-top: 1px dashed #000; margin: 15px 0; }
        .payment-modal-header { text-align: center; margin-bottom: 20px; }
        .payment-modal-header h3 { font-size: 22px; font-weight: 600; margin-bottom: 5px; }
        .payment-modal-total { font-size: 16px; color: var(--light-text); }
        .payment-input-group { margin-bottom: 15px; }
        .payment-input-group label { display: block; font-weight: 500; margin-bottom: 8px; }
        .payment-input-group input { width: 100%; padding: 12px; font-size: 20px; border-radius: 6px; border: 1px solid var(--border-color); text-align: right; }
        .payment-change-display { text-align: right; font-size: 18px; }
        .payment-change-display span { font-weight: 600; color: #16a34a; }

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
                justify-content: center; /* Center header items */
                margin-bottom: 20px;
            }
            .page-header h2 {
                width: 100%;
                text-align: center;
                margin-bottom: 15px;
            }
            .menu-toggle {
                display: block; /* Show menu toggle button */
                position: absolute;
                left: 15px;
                top: 30px;
                z-index: 101; /* Above sidebar */
            }

            .pos-container {
                grid-template-columns: 1fr; /* Stack product list and cart vertically */
                height: auto; /* Allow height to adjust */
                gap: 20px;
            }
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); /* Smaller cards on mobile */
                gap: 15px;
                padding: 0;
                margin: 0;
            }
            .pos-product-card img {
                height: 100px; /* Smaller image height */
            }
            .cart-section {
                padding: 20px;
                /* REMOVED: order: -1; */ /* This was placing cart on top. Remove it. */
                border-radius: 12px;
            }
            .cart-section h4 {
                font-size: 20px;
                margin-bottom: 15px;
            }
            .cart-item {
                padding: 12px;
                margin-bottom: 10px;
            }
            .cart-total {
                font-size: 18px;
                margin-bottom: 15px;
            }
            .summary-buttons button {
                padding: 12px;
                font-size: 15px;
            }

            .modal-content {
                width: 90%; /* Make modal wider on small screens */
                max-width: 380px; /* Limit max width */
                padding: 20px;
            }
            .payment-input-group input {
                padding: 10px;
                font-size: 18px;
            }
            .payment-change-display {
                font-size: 16px;
            }
        }

        @media (max-width: 576px) {
            .page-header {
                padding-top: 40px; /* Make space for the menu toggle */
            }
            .page-header h2 {
                font-size: 20px;
                margin-bottom: 10px;
            }
            .header-icons {
                gap: 15px;
            }
            .header-icons img {
                width: 35px;
                height: 35px;
            }
            .product-search input {
                padding: 10px 15px 10px 40px;
                font-size: 14px;
            }
            .product-search i {
                font-size: 16px;
                left: 12px;
            }
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); /* Even smaller cards */
                gap: 10px;
            }
            .pos-product-card img {
                height: 80px;
            }
            .pos-product-card h6 {
                font-size: 13px;
            }
            .pos-product-card .price {
                font-size: 13px;
            }
            .pos-product-card .stock {
                font-size: 11px;
            }
            .cart-item img {
                width: 40px;
                height: 40px;
            }
            .cart-item-name {
                font-size: 14px;
            }
            .cart-item-price {
                font-size: 12px;
            }
            .qty-btn {
                font-size: 18px;
                width: 22px;
                height: 22px;
            }
        }
    </style>
    <style media="print">
        body * { visibility: hidden; }
        .modal-receipt-content, .modal-receipt-content * { visibility: visible; }
        .modal-receipt-content { position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 1cm; box-shadow: none; border: none; }
        .modal-buttons { display: none !important; }
    </style>
</head>
<body>
   <div class="main-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
             <header class="page-header">
                <i class="fas fa-bars menu-toggle" id="menu-toggle"></i> <!-- Added menu toggle for mobile -->
                <h2>Point of Sale</h2>
                <div class="header-icons">
                    <i class="fas fa-bell"></i>
                    <img src="https://i.ibb.co/1q2HhC5/profile-hat.png" alt="Profile">
                </div>
            </header>
            <div class="pos-container">
                <div class="product-list-section">
                    <div class="product-search"><i class="fas fa-search"></i><input type="text" id="productSearchInput" placeholder="Cari Produk..."></div>
                    <div class="product-grid" id="product-grid"></div>
                </div>
                <div class="cart-section">
                    <h4>Keranjang</h4>
                    <div class="cart-items" id="cart-items"></div>
                    <div class="cart-summary">
                        <div class="cart-total"><span>Total:</span><span id="cart-total">Rp 0</span></div>
                        <div class="summary-buttons">
                            <button id="checkout-button">Checkout</button>
                            <button id="cancel-button">Batalkan Transaksi</button>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Pembayaran -->
    <div id="payment-modal" class="modal-overlay">
        <div class="modal-content">
            <div class="payment-modal-header">
                <h3>Detail Pembayaran</h3>
                <p class="payment-modal-total" id="payment-total">Total Belanja: Rp 0</p>
            </div>
            <div class="payment-input-group">
                <label for="payment-input">Jumlah Bayar (Rp)</label>
                <input type="number" id="payment-input" placeholder="0">
            </div>
            <div class="payment-change-display">
                Kembali: <span id="payment-change">Rp 0</span>
            </div>
            <div class="modal-buttons">
                <button id="cancel-payment-btn" class="btn btn-secondary">Batal</button>
                <button id="process-payment-btn" class="btn btn-primary">Bayar Sekarang</button>
            </div>
        </div>
    </div>
    
    <!-- Modal untuk Struk -->
    <div id="receipt-modal" class="modal-overlay">
        <div id="receipt-modal-content" class="modal-content modal-receipt-content"></div>
    </div>

    <!-- JavaScript -->
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const products = <?php echo $products_json; ?>;
        let cart = [];
        let grandTotal = 0;
        
        const productGrid = document.getElementById('product-grid');
        const cartItemsContainer = document.getElementById('cart-items');
        const cartTotalElement = document.getElementById('cart-total');
        const productSearchInput = document.getElementById('productSearchInput');
        const cancelButton = document.getElementById('cancel-button');
        const checkoutButton = document.getElementById('checkout-button');
        const paymentModal = document.getElementById('payment-modal');
        const paymentTotal = document.getElementById('payment-total');
        const paymentInput = document.getElementById('payment-input');
        const paymentChange = document.getElementById('payment-change');
        const cancelPaymentBtn = document.getElementById('cancel-payment-btn');
        const processPaymentBtn = document.getElementById('process-payment-btn');
        const receiptModal = document.getElementById('receipt-modal');
        const receiptModalContent = document.getElementById('receipt-modal-content');
        const menuToggle = document.getElementById('menu-toggle');
        const sidebar = document.querySelector('.sidebar');
        
        // Mobile sidebar toggle
        if (menuToggle && sidebar) {
            menuToggle.addEventListener('click', () => {
                sidebar.classList.toggle('active');
            });
            // Close sidebar when clicking outside on mobile
            document.addEventListener('click', (e) => {
                if (window.innerWidth <= 992 && !sidebar.contains(e.target) && !menuToggle.contains(e.target) && sidebar.classList.contains('active')) {
                    sidebar.classList.remove('active');
                }
            });
        }

        const formatRupiah = (number) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);

        const renderProducts = (filteredProducts) => {
            productGrid.innerHTML = '';
            const productsToRender = filteredProducts || products;
            productsToRender.forEach(product => {
                const cartItem = cart.find(item => item.id === product.id);
                const remainingStock = cartItem ? product.stock - cartItem.quantity : product.stock;
                const productCard = document.createElement('div');
                productCard.className = 'pos-product-card';
                productCard.dataset.productId = product.id;
                if (remainingStock <= 0) productCard.classList.add('disabled');
                productCard.innerHTML = `<img src="${product.image}" alt="${product.name}"><h6 class="name">${product.name}</h6><p class="price">${formatRupiah(product.price)}</p><p class="stock">Stok: ${remainingStock}</p>`;
                productGrid.appendChild(productCard);
            });
        };

        const renderCart = () => {
            cartItemsContainer.innerHTML = '';
            grandTotal = 0;
            if (cart.length === 0) {
                cartItemsContainer.innerHTML = '<p style="text-align: center; opacity: 0.7;">Keranjang Anda kosong.</p>';
            } else {
                cart.forEach(cartItem => {
                    const product = products.find(p => p.id === cartItem.id);
                    const itemElement = document.createElement('div');
                    itemElement.className = 'cart-item';
                    itemElement.innerHTML = `<img src="${product.image}" alt="${product.name}"><div class="cart-item-details"><h6 class="cart-item-name">${product.name}</h6><p class="cart-item-price">${formatRupiah(product.price)}</p></div><div class="cart-item-actions"><span class="qty-btn decrease-qty" data-id="${product.id}">-</span><b>${cartItem.quantity}</b><span class="qty-btn increase-qty" data-id="${product.id}">+</span></div>`;
                    cartItemsContainer.appendChild(itemElement);
                    grandTotal += product.price * cartItem.quantity;
                });
            }
            cartTotalElement.textContent = formatRupiah(grandTotal);
            checkoutButton.disabled = cart.length === 0;
        };

        const addToCart = (productId) => {
            const product = products.find(p => p.id === productId);
            const cartItem = cart.find(item => item.id === productId);
            const currentStockInCart = cartItem ? cartItem.quantity : 0;
            if (product.stock > currentStockInCart) {
                if (cartItem) {
                    cartItem.quantity++;
                } else {
                    cart.push({ id: productId, quantity: 1 });
                }
            } else {
                alert('Stok produk tidak mencukupi!');
            }
            renderCart();
            renderProducts();
        };

        const increaseQuantity = (productId) => { addToCart(productId); };

        const decreaseQuantity = (productId) => {
            const cartItemIndex = cart.findIndex(item => item.id === productId);
            if (cartItemIndex > -1) {
                if (cart[cartItemIndex].quantity > 1) {
                    cart[cartItemIndex].quantity--;
                } else {
                    cart.splice(cartItemIndex, 1);
                }
            }
            renderCart();
            renderProducts();
        };

        productGrid.addEventListener('click', (e) => {
            const card = e.target.closest('.pos-product-card');
            if (card && !card.classList.contains('disabled')) {
                addToCart(parseInt(card.dataset.productId));
            }
        });

        cartItemsContainer.addEventListener('click', (e) => {
            const target = e.target;
            const productId = parseInt(target.dataset.id);
            if (target.classList.contains('increase-qty')) {
                increaseQuantity(productId);
            }
            if (target.classList.contains('decrease-qty')) {
                decreaseQuantity(productId);
            }
        });

        productSearchInput.addEventListener('input', (e) => {
            const searchTerm = e.target.value.toLowerCase();
            const filteredProducts = products.filter(p => p.name.toLowerCase().includes(searchTerm));
            renderProducts(filteredProducts);
        });

        cancelButton.addEventListener('click', () => {
            if (cart.length > 0 && confirm('Yakin ingin mengosongkan keranjang?')) {
                cart = [];
                renderCart();
                renderProducts();
            }
        });
        
        const generateReceiptHtml = (data) => {
            let itemsHtml = '';
            data.items.forEach(item => {
                itemsHtml += `<div class="row"><span>${item.qty}x ${item.nama}</span><span>${formatRupiah(item.harga * item.qty)}</span></div>`;
            });
            return `
                <div class="receipt-content">
                    <h2>Struk Belanja</h2><div class="separator"></div>
                    <section class="store-info"><p><strong>${data.nama_toko}</strong></p><p>${data.alamat_toko}</p></section><div class="separator"></div>
                    <section class="transaction-info"><div class="row"><span>Tanggal</span><span>${data.tanggal}</span></div><div class="row"><span>Kasir</span><span>${data.kasir}</span></div></section><div class="separator"></div>
                    <section class="items-table">${itemsHtml}</section><div class="separator"></div>
                    <section class="summary-table">
                        <div class="row"><span>Subtotal :</span><span>${formatRupiah(data.subtotal)}</span></div>
                        <div class="row"><span>Bayar :</span><span>${formatRupiah(data.bayar)}</span></div>
                        <div class="row"><span>Kembali :</span><span>${formatRupiah(data.kembali)}</span></div>
                    </section>
                    <div class="separator" style="border-style: solid; margin: 20px 0;"></div>
                    <footer class="footer"><p>Terima Kasih Telah Berbelanja !</p></footer>
                </div>
                <div class="modal-buttons"><button id="modal-print-btn" class="btn btn-primary">Cetak</button><button id="modal-close-btn" class="btn btn-secondary">Tutup</button></div>
            `;
        };
        
        receiptModal.addEventListener('click', (e) => {
            if (e.target.id === 'modal-close-btn' || e.target === receiptModal) {
                receiptModal.classList.remove('visible');
                // Reload halaman untuk memulai transaksi baru
                window.location.reload();
            }
            if (e.target.id === 'modal-print-btn') {
                window.print();
            }
        });

        checkoutButton.addEventListener('click', () => {
            if (cart.length === 0) return;
            paymentTotal.textContent = "Total Belanja: " + formatRupiah(grandTotal);
            paymentInput.value = '';
            paymentChange.textContent = "Rp 0";
            processPaymentBtn.disabled = true;
            paymentModal.classList.add('visible');
            paymentInput.focus();
        });
        
        paymentInput.addEventListener('input', () => {
            const amountPaid = parseFloat(paymentInput.value) || 0;
            const change = amountPaid - grandTotal;
            if (change >= 0) {
                paymentChange.textContent = formatRupiah(change);
                processPaymentBtn.disabled = false;
            } else {
                paymentChange.textContent = "Rp 0";
                processPaymentBtn.disabled = true;
            }
        });
        
        cancelPaymentBtn.addEventListener('click', () => {
            paymentModal.classList.remove('visible');
        });

        processPaymentBtn.addEventListener('click', () => {
            const paymentAmount = parseFloat(paymentInput.value);
            if (isNaN(paymentAmount) || paymentAmount < grandTotal) {
                alert("Jumlah pembayaran tidak valid atau kurang.");
                return;
            }
            processPaymentBtn.disabled = true;
            processPaymentBtn.innerHTML = 'Memproses...';
            
            fetch('pos_checkout.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ cart: cart, payment: paymentAmount, total: grandTotal })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.receipt_data) {
                    paymentModal.classList.remove('visible');
                    receiptModalContent.innerHTML = generateReceiptHtml(data.receipt_data);
                    receiptModal.classList.add('visible');
                } else {
                    throw new Error(data.message || 'Terjadi kegagalan saat memproses transaksi.');
                }
            })
            .catch(error => {
                alert('Transaksi Gagal: ' + error.message);
            })
            .finally(() => {
                processPaymentBtn.disabled = false;
                processPaymentBtn.innerHTML = 'Bayar Sekarang';
            });
        });
        
        renderProducts();
        renderCart();
    });
    </script>
</body>
</html>