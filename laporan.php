<?php
// Langkah 1: Mulai sesi di baris paling pertama. Ini akan memperbaiki error.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Langkah 2: Siapkan variabel yang dibutuhkan oleh sidebar.
$user_role = $_SESSION['user_role'] ?? 'tamu';
$currentPage = 'laporan_analitik';

require_once 'koneksi.php';

// Blok ini menangani permintaan AJAX untuk mengambil data struk.
// Pengecekan login di dalamnya juga telah dihapus.
if (isset($_GET['action']) && $_GET['action'] === 'get_receipt') {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'Terjadi kesalahan.'];
    try {
        // Pengecekan sesi login dihapus dari sini
        // if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) { throw new Exception('Sesi tidak valid.'); }

        $invoice_id = $_GET['invoice'] ?? null;
        if (!$invoice_id) { throw new Exception('ID Invoice tidak disediakan.'); }

        $sql_main = "SELECT p.jual_tanggal, p.total_bayar, p.uang_bayar, p.uang_kembali, u.user_username as kasir FROM penjualan p LEFT JOIN users u ON p.jual_user = u.user_id WHERE p.jual_invoice = ? LIMIT 1";
        $stmt_main = mysqli_prepare($koneksi, $sql_main);
        mysqli_stmt_bind_param($stmt_main, "s", $invoice_id);
        mysqli_stmt_execute($stmt_main);
        $main_result = mysqli_stmt_get_result($stmt_main)->fetch_assoc();
        if (!$main_result) { throw new Exception('Data transaksi tidak ditemukan.'); }

        $sql_items = "SELECT p.jual_qty, (p.jual_harga_total / p.jual_qty) as harga_satuan, p.jual_harga_total, b.barang_nama FROM penjualan p JOIN barang b ON p.jual_barang = b.barang_id WHERE p.jual_invoice = ?";
        $stmt_items = mysqli_prepare($koneksi, $sql_items);
        mysqli_stmt_bind_param($stmt_items, "s", $invoice_id);
        mysqli_stmt_execute($stmt_items);
        $items_result = mysqli_stmt_get_result($stmt_items);
        $items_for_receipt = [];
        while ($item = $items_result->fetch_assoc()) { $items_for_receipt[] = $item; }

        $receipt_data = [
            'invoice' => $invoice_id,
            'nama_toko' => 'TOKO STOKKU FURNITURE',
            'alamat_toko' => 'Jl. Prabot No. 88, Solo',
            'tanggal' => date("d/m/Y H:i", strtotime($main_result['jual_tanggal'])),
            'kasir' => $main_result['kasir'] ?? 'Guest', // Default ke 'Guest' jika tidak ada data kasir
            'items' => $items_for_receipt,
            'total_bayar' => (float) $main_result['total_bayar'],
            'uang_bayar' => (float) ($main_result['uang_bayar'] ?? $main_result['total_bayar']),
            'uang_kembali' => (float) ($main_result['uang_kembali'] ?? 0)
        ];
        $response = ['success' => true, 'data' => $receipt_data];
    } catch (Exception $e) { $response['message'] = $e->getMessage(); }
    echo json_encode($response);
    exit();
}

// -- BLOK LOGIN DAN ROLE CHECK DIHAPUS --
// if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) { header("Location: login.php"); exit; }
// if (!in_array($_SESSION['user_role'], ['admin', 'owner'])) { die("AKSES DITOLAK."); }
// -----------------------------------------

$currentPage = 'laporan_analitik';

// Sisa logika PHP untuk mengambil data laporan tetap sama
$periode = $_GET['periode'] ?? 'hari_ini';
$where_clause_penjualan = '';
$stok_condition = '';
$judul_laporan = '';
switch ($periode) {
    case 'minggu_ini': $where_clause_penjualan = "WHERE YEARWEEK(p.jual_tanggal, 1) = YEARWEEK(CURDATE(), 1)"; $stok_condition = "AND YEARWEEK(s.stok_transaksi_terakhir, 1) = YEARWEEK(CURDATE(), 1)"; $judul_laporan = "Laporan Minggu Ini"; break;
    case 'bulan_ini': $where_clause_penjualan = "WHERE MONTH(p.jual_tanggal) = MONTH(CURDATE()) AND YEAR(p.jual_tanggal) = YEAR(CURDATE())"; $stok_condition = "AND MONTH(s.stok_transaksi_terakhir) = MONTH(CURDATE()) AND YEAR(s.stok_transaksi_terakhir) = YEAR(CURDATE())"; $judul_laporan = "Laporan Bulan Ini"; break;
    default: $where_clause_penjualan = "WHERE DATE(p.jual_tanggal) = CURDATE()"; $stok_condition = "AND DATE(s.stok_transaksi_terakhir) = CURDATE()"; $judul_laporan = "Laporan Hari Ini"; break;
}

$laba_rugi = ['total_pendapatan' => 0, 'total_modal' => 0, 'total_keuntungan' => 0]; $sql_laba_rugi = "SELECT SUM(p.jual_harga_total) AS total_pendapatan, SUM(b.barang_harga_beli * p.jual_qty) AS total_modal FROM penjualan p JOIN barang b ON p.jual_barang = b.barang_id {$where_clause_penjualan}"; $result_laba_rugi = mysqli_query($koneksi, $sql_laba_rugi); if($result_laba_rugi) { $data_lr = mysqli_fetch_assoc($result_laba_rugi); $laba_rugi['total_pendapatan'] = $data_lr['total_pendapatan'] ?? 0; $laba_rugi['total_modal'] = $data_lr['total_modal'] ?? 0; $laba_rugi['total_keuntungan'] = $laba_rugi['total_pendapatan'] - $laba_rugi['total_modal']; }
$total_barang_masuk = 0; $sql_barang_masuk = "SELECT SUM(s.stok_qty) as total FROM stok s WHERE s.stok_status = 1 {$stok_condition}"; $result_barang_masuk = mysqli_query($koneksi, $sql_barang_masuk); if($result_barang_masuk) { $data_masuk = mysqli_fetch_assoc($result_barang_masuk); $total_barang_masuk = $data_masuk['total'] ?? 0; }
$total_barang_keluar = 0; $sql_barang_keluar = "SELECT SUM(s.stok_qty) as total FROM stok s WHERE s.stok_status = 2 {$stok_condition}"; $result_barang_keluar = mysqli_query($koneksi, $sql_barang_keluar); if($result_barang_keluar) { $data_keluar = mysqli_fetch_assoc($result_barang_keluar); $total_barang_keluar = $data_keluar['total'] ?? 0; }

// Batasan untuk DataTables (tidak lagi digunakan untuk paginasi PHP)
$laporan_penjualan = [];
$sql_detail = "SELECT p.jual_invoice, ANY_VALUE(p.jual_tanggal) as jual_tanggal, ANY_VALUE(u.user_username) as kasir, SUM(p.jual_qty) as total_item, ANY_VALUE(p.total_bayar) as total_bayar FROM penjualan p LEFT JOIN users u ON p.jual_user = u.user_id {$where_clause_penjualan} GROUP BY p.jual_invoice ORDER BY ANY_VALUE(p.jual_tanggal) DESC"; // Hapus LIMIT dan OFFSET
$result_detail = mysqli_query($koneksi, $sql_detail);
if (!$result_detail) { die("Error Laporan Penjualan: " . mysqli_error($koneksi)); }
while ($row = mysqli_fetch_assoc($result_detail)) { $laporan_penjualan[] = $row; }

$laporan_barang_masuk = [];
$sql_masuk_detail = "SELECT s.stok_transaksi_terakhir, b.barang_nama, sup.supplier_nama, s.stok_qty FROM stok s LEFT JOIN barang b ON s.stok_barang = b.barang_id LEFT JOIN supplier sup ON s.supplier_id = sup.supplier_id WHERE s.stok_status = 1 {$stok_condition} ORDER BY s.stok_transaksi_terakhir DESC"; // Hapus LIMIT dan OFFSET
$result_masuk_detail = mysqli_query($koneksi, $sql_masuk_detail);
while ($row = mysqli_fetch_assoc($result_masuk_detail)) { $laporan_barang_masuk[] = $row; }

$laporan_barang_keluar = [];
$sql_keluar_detail = "SELECT s.stok_transaksi_terakhir, b.barang_nama, s.stok_qty FROM stok s LEFT JOIN barang b ON s.stok_barang = b.barang_id WHERE s.stok_status = 2 {$stok_condition} ORDER BY s.stok_transaksi_terakhir DESC"; // Hapus LIMIT dan OFFSET
$result_keluar_detail = mysqli_query($koneksi, $sql_keluar_detail);
while ($row = mysqli_fetch_assoc($result_keluar_detail)) { $laporan_barang_keluar[] = $row; }

function format_rupiah($angka) { return "Rp " . number_format($angka ?? 0, 0, ',', '.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stokku - Laporan Analitik</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- DataTables CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css"/>
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap5.min.css"/>


    <style>
        :root {
            --primary-blue: #4361ee; --light-grey-bg: #f7f8fc; --white: #ffffff;
            --dark-text: #343a40; --light-text: #8c909a; --border-color: #eef0f3;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background-color: var(--light-grey-bg); color: var(--dark-text); font-size: 14px; margin: 0; }
        .main-wrapper { display: flex; }

        .sidebar {
            width: 250px;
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
            z-index: 1050; /* Higher than modal */
        }
        .sidebar.collapsed {
            transform: translateX(-100%);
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

        .main-content {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 30px;
            transition: margin-left 0.3s ease-in-out;
        }
        .main-content.sidebar-collapsed {
            margin-left: 0;
            width: 100%;
        }

        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-header h2 { font-size: 24px; font-weight: 600; }

        .report-table-container, .card { background-color: #fff; border: 1px solid var(--border-color); box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-radius: 0.75rem; }
        .table { margin-bottom: 0; }
        .table th { font-size: 12px; text-transform: uppercase; color: var(--light-text); }
        .search-feedback { display: none; text-align: center; padding: 2rem; }

        #receipt-content {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
            max-width: 300px;
            margin: 0 auto;
        }
        #receipt-content h1 { font-size: 16px; margin: 0; text-align: center; }
        #receipt-content p { margin: 0; font-size: 11px; text-align: center; }
        #receipt-content .info, #receipt-content .totals, #receipt-content .items {
            border-top: 1px dashed #000;
            padding-top: 5px;
            margin-top: 10px;
        }
        #receipt-content .info table,
        #receipt-content .totals table,
        #receipt-content .items table {
            width: 100%;
            border-collapse: collapse;
        }
        #receipt-content table td {
            padding: 2px 0;
            vertical-align: top;
        }
        #receipt-content .item-row .item-name {
            font-weight: bold;
        }
        #receipt-content .item-row .item-detail {
            padding-left: 10px;
            font-size: 10px;
        }
        #receipt-content .totals td:last-child,
        #receipt-content .items td:last-child {
            text-align: right;
        }
        #receipt-content .text-center { text-align: center; }
        #receipt-content .text-right { text-align: right; }

        /* DataTables Custom Styling */
        .dataTables_wrapper .dt-buttons {
            float: left;
            margin-bottom: 10px;
        }
        .dataTables_wrapper .dataTables_filter {
            float: right;
            margin-bottom: 10px;
        }
        .dataTables_wrapper .dataTables_length {
            float: left;
            margin-top: 10px;
        }
        .dataTables_wrapper .dataTables_info {
            float: left;
            margin-top: 10px;
            padding-top: 0;
            font-size: 0.85rem;
            color: var(--light-text);
        }
        .dataTables_wrapper .dataTables_paginate {
            float: right;
            margin-top: 10px;
        }
        .dataTables_wrapper .row:first-child,
        .dataTables_wrapper .row:last-child {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
        }
        .dataTables_wrapper .dataTables_filter label {
            display: flex;
            align-items: center;
            margin-left: 1rem;
        }
        .dataTables_wrapper .dataTables_filter input {
            margin-left: 0.5rem;
            width: auto;
        }
        .dt-buttons .btn {
            margin-right: 5px;
            margin-bottom: 5px;
            font-size: 0.85rem;
            padding: 0.4rem 0.8rem;
        }
        .dataTables_paginate .pagination .page-link {
            font-size: 0.85rem;
            padding: 0.4rem 0.75rem;
        }
        .dataTables_wrapper .table-responsive {
            border: none;
        }
        /* End DataTables Custom Styling */

        /* Mobile specific styles */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 250px; /* Lebar konsisten */
                padding: 15px;
                box-shadow: 0 0 15px rgba(0,0,0,0.2); /* Tambahkan shadow */
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 15px;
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
            .filter-tabs {
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
            }
            .filter-tabs .btn {
                flex-grow: 1;
                max-width: calc(50% - 5px);
                font-size: 13px;
            }
            .card {
                padding: 15px !important;
            }
            .card h4 {
                font-size: 18px;
            }
            .hamburger-toggler {
                display: block !important; /* Show hamburger menu */
                position: fixed;
                top: 15px;
                left: 15px;
                z-index: 1060; /* Higher than sidebar and overlay */
                background-color: var(--primary-blue);
                color: var(--white);
                border: none;
                padding: 8px 12px;
                border-radius: 5px;
                cursor: pointer;
            }
            .overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                z-index: 1040; /* Lower than sidebar but higher than main-content */
            }
            .overlay.active {
                display: block;
            }
            .main-content.blurred {
                /* Removed: This caused issues with interaction. Overlay handles the visual "blocking". */
            }
            .dataTables_wrapper .row:first-child,
            .dataTables_wrapper .row:last-child {
                flex-direction: column;
                align-items: center;
            }
            .dataTables_wrapper .dt-buttons,
            .dataTables_wrapper .dataTables_info,
            .dataTables_wrapper .dataTables_paginate {
                float: none;
                width: 100%;
                text-align: center;
                margin-bottom: 10px;
            }
            .dataTables_wrapper .dt-buttons {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
            }
            .dataTables_wrapper .dataTables_paginate ul.pagination {
                justify-content: center !important;
            }
            /* Adjust DataTables search input on mobile if needed */
            .dataTables_wrapper .dataTables_filter label {
                justify-content: center; /* Center search input and label */
                width: 100%;
            }
            .dataTables_wrapper .dataTables_filter input {
                width: 80%; /* Make search input wider */
                margin-left: 0.5rem;
            }
        }

        @media print {
            body.modal-open > *:not(.modal) {
                display: none !important;
            }
            #receiptModal.show {
                display: block !important;
            }
            #receiptModal .modal-dialog {
                max-width: 100% !important;
                margin: 0;
                padding: 0;
            }
            #receiptModal .modal-content {
                border: 0;
                box-shadow: none;
                border-radius: 0;
            }
            #receiptModal .modal-header,
            #receiptModal .modal-footer {
                display: none !important;
            }
            #receiptModal .modal-body {
                padding: 0 !important;
            }
            #receipt-content {
                max-width: none !important;
                width: 100%;
                margin: 0;
            }

            .dataTables_info,
            .dataTables_paginate,
            .dataTables_filter,
            .dataTables_length,
            .dt-buttons {
                display: none !important;
            }
            .table {
                width: 100%;
                border-collapse: collapse;
            }
            .table th, .table td {
                border: 1px solid #ccc;
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="main-wrapper">
        <button class="hamburger-toggler btn d-md-none" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        <?php include 'sidebar.php'; ?>

        <div class="overlay d-md-none" id="sidebarOverlay"></div>

        <main class="main-content" id="mainContent">
            <header class="page-header">
                <h2>Laporan Analitik</h2>
            </header>

            <div class="filter-tabs mb-4">
                <a href="laporan.php?periode=hari_ini" class="btn <?= ($periode == 'hari_ini') ? 'btn-primary' : 'btn-light' ?>">Hari Ini</a>
                <a href="laporan.php?periode=minggu_ini" class="btn <?= ($periode == 'minggu_ini') ? 'btn-primary' : 'btn-light' ?>">Minggu Ini</a>
                <a href="laporan.php?periode=bulan_ini" class="btn <?= ($periode == 'bulan_ini') ? 'btn-primary' : 'btn-light' ?>">Bulan Ini</a>
            </div>

            <div id="report-content-wrapper">
                <div class="report-section" data-keywords="ringkasan,pendapatan,keuntungan,laba,rugi">
                    <div class="row">
                        <div class="col-md-3 col-sm-6 mb-4"><div class="card p-3"><p class="text-muted mb-1">Total Pendapatan</p><h4 class="fw-bold mb-0"><?= format_rupiah($laba_rugi['total_pendapatan']) ?></h4></div></div>
                        <div class="col-md-3 col-sm-6 mb-4"><div class="card p-3"><p class="text-muted mb-1">Total Keuntungan</p><h4 class="fw-bold mb-0 <?= ($laba_rugi['total_keuntungan'] >= 0) ? 'text-success' : 'text-danger' ?>"><?= format_rupiah($laba_rugi['total_keuntungan']) ?></h4></div></div>
                        <div class="col-md-3 col-sm-6 mb-4"><div class="card p-3"><p class="text-muted mb-1">Barang Masuk</p><h4 class="fw-bold mb-0 text-primary"><?= number_format($total_barang_masuk) ?></h4></div></div>
                        <div class="col-md-3 col-sm-6 mb-4"><div class="card p-3"><p class="text-muted mb-1">Barang Keluar</p><h4 class="fw-bold mb-0 text-danger"><?= number_format($total_barang_keluar) ?></h4></div></div>
                    </div>
                    <h3 class="h5 fw-bold mb-3 mt-4">Laporan Laba Rugi (<?= htmlspecialchars(str_replace("Laporan ", "", $judul_laporan)) ?>)</h3>
                    <div class="report-table-container p-3 mb-5 table-responsive">
                        <table class="table" id="laba_rugi_table">
                            <thead>
                                <tr>
                                    <th>Deskripsi</th>
                                    <th class="text-end">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td>Total Pendapatan (Omzet)</td><td class="text-end fw-bold"><?= format_rupiah($laba_rugi['total_pendapatan']) ?></td></tr>
                                <tr><td>Total Modal (HPP)</td><td class="text-end fw-bold text-danger"><?= format_rupiah($laba_rugi['total_modal']) ?></td></tr>
                                <tr class="table-light"><td class="fw-bold">Keuntungan Bersih (Laba)</td><td class="text-end fw-bold <?= ($laba_rugi['total_keuntungan'] >= 0) ? 'text-success' : 'text-danger' ?>"><?= format_rupiah($laba_rugi['total_keuntungan']) ?></td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="report-section mb-5" data-keywords="penjualan,detail,invoice">
                    <h3 class="h5 fw-bold mb-3">Detail Penjualan</h3>
                    <div class="report-table-container p-3 table-responsive">
                        <table class="table table-hover" id="detail_penjualan_table">
                            <thead><tr><th>No</th><th>Invoice</th><th>Tanggal</th><th>Kasir</th><th class="text-center">Item</th><th class="text-end">Total</th><th class="text-center">Aksi</th></tr></thead>
                            <tbody>
                                <?php if (empty($laporan_penjualan)): ?>
                                    <tr><td colspan="7" class="text-center py-4">Belum ada data penjualan.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($laporan_penjualan as $index => $laporan): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><strong><?= htmlspecialchars($laporan['jual_invoice'] ?? '') ?></strong></td>
                                        <td><?= date('d M Y, H:i', strtotime($laporan['jual_tanggal'])) ?></td>
                                        <td><?= htmlspecialchars($laporan['kasir'] ?? 'N/A') ?></td>
                                        <td class="text-center"><?= $laporan['total_item'] ?></td>
                                        <td class="text-end"><strong><?= format_rupiah($laporan['total_bayar']) ?></strong></td>
                                        <td class="text-center"><button class="btn btn-sm btn-outline-primary action-print" data-invoice="<?= htmlspecialchars($laporan['jual_invoice'] ?? '') ?>" title="Cetak Resi"><i class="fas fa-receipt"></i></button></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-6 mb-4">
                        <div class="report-section" data-keywords="barang masuk,supplier,masuk">
                            <h3 class="h5 fw-bold mb-3">Detail Barang Masuk</h3>
                             <div class="report-table-container p-3 table-responsive">
                                <table class="table table-hover" id="detail_barang_masuk_table">
                                    <thead><tr><th>No</th><th>Tanggal</th><th>Barang</th><th>Supplier</th><th class="text-center">Jumlah</th></tr></thead>
                                    <tbody>
                                        <?php if (empty($laporan_barang_masuk)): ?>
                                            <tr><td colspan="5" class="text-center py-4">Belum ada barang masuk.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($laporan_barang_masuk as $index => $item): ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td class="text-nowrap"><?= date('d M Y, H:i', strtotime($item['stok_transaksi_terakhir'])) ?></td>
                                                <td><?= htmlspecialchars($item['barang_nama'] ?? 'Produk Dihapus') ?></td>
                                                <td><?= htmlspecialchars($item['supplier_nama'] ?? '-') ?></td>
                                                <td class="text-center"><strong><?= number_format($item['stok_qty']) ?></strong></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 mb-4">
                        <div class="report-section" data-keywords="barang keluar,keluar">
                            <h3 class="h5 fw-bold mb-3">Detail Barang Keluar</h3>
                            <div class="report-table-container p-3 table-responsive">
                                <table class="table table-hover" id="detail_barang_keluar_table">
                                     <thead><tr><th>No</th><th>Tanggal</th><th>Barang</th><th class="text-center">Jumlah</th></tr></thead>
                                    <tbody>
                                        <?php if (empty($laporan_barang_keluar)): ?>
                                            <tr><td colspan="4" class="text-center py-4">Belum ada barang keluar.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($laporan_barang_keluar as $index => $item): ?>
                                            <tr>
                                                <td><?= $index + 1 ?></td>
                                                <td class="text-nowrap"><?= date('d M Y, H:i', strtotime($item['stok_transaksi_terakhir'])) ?></td>
                                                <td><?= htmlspecialchars($item['barang_nama'] ?? 'Produk Dihapus') ?></td>
                                                <td class="text-center"><strong><?= number_format($item['stok_qty']) ?></strong></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal HTML -->
    <div class="modal fade" id="receiptModal" tabindex="-1" aria-labelledby="receiptModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="receiptModalLabel">Detail Struk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="receipt-content">
                        <!-- Konten struk akan dimuat di sini oleh JavaScript -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-primary" onclick="printReceiptContent();"><i class="fas fa-print"></i> Cetak Struk</button>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- DataTables JS -->
    <script type="text/javascript" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <!-- DataTables Buttons -->
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.bootstrap5.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.colVis.min.js"></script>

    <script>
    var dataTablesInstances = {}; // Object to store DataTable instances

    function formatRupiahJS(number) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);
    }

    function destroyDataTable(tableId) {
        if ($.fn.DataTable.isDataTable(`#${tableId}`)) {
            console.log(`[DEBUG] Destroying existing DataTable #${tableId}`);
            $(`#${tableId}`).DataTable().destroy();

            const $wrapper = $(`#${tableId}_wrapper`);
            if ($wrapper.length) {
                $wrapper.find('.dt-buttons').remove();
                $wrapper.find('.dataTables_filter, .dataTables_length').remove();
                $wrapper.find('.dataTables_info, .dataTables_paginate').remove();

                // Detach and re-append the original table to remove DataTables wrapper
                $(`#${tableId}`).detach().appendTo($(`#${tableId}`).parent());
                $wrapper.remove();
            }

            $(`#${tableId}`).removeClass('dataTable no-footer');
            $(`#${tableId} thead th`).removeClass('sorting_asc sorting_desc sorting');

            console.log(`[INFO] DataTable #${tableId} destroyed and cleaned.`);
        }
    }

    function initDataTableWithButtons(tableId, title, hasActionCol = false, customDom = null) {
        console.log(`[DEBUG] Attempting to initialize DataTable #${tableId}`);

        const $table = $(`#${tableId}`);
        if ($table.length === 0) {
            console.warn(`[WARNING] Table with ID #${tableId} not found in DOM.`);
            return;
        }

        // Destroy existing instance if it exists
        destroyDataTable(tableId);

        // Check if table has data rows (excluding "no data" message)
        const hasData = $table.find('tbody tr').not(':has(td.dataTables_empty)').length > 0 &&
                        $table.find('tbody tr td').text().toLowerCase().indexOf('belum ada data') === -1 &&
                        $table.find('tbody tr td').text().toLowerCase().indexOf('tidak ada data') === -1;

        let domString = "<'row'<'col-sm-12 col-md-6'B><'col-sm-12 col-md-6'f>>" + // Add filter 'f'
                        "<'row'<'col-sm-12'tr>>" +
                        "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>";

        if (tableId === 'laba_rugi_table') {
            domString = "<'row'<'col-sm-12 col-md-6'B><'col-sm-12 col-md-6'>>" +
                        "<'row'<'col-sm-12'tr>>"; // No filter for laba_rugi_table
        }

        const dtOptions = {
            dom: customDom || domString,
            buttons: [
                {
                    extend: 'excelHtml5',
                    className: 'btn btn-success btn-sm',
                    text: '<i class="fas fa-file-excel"></i> Excel',
                    title: title,
                    exportOptions: {
                        columns: hasActionCol ? ':not(:last-child)' : ':visible'
                    },
                    enabled: hasData
                },
                {
                    extend: 'pdfHtml5',
                    className: 'btn btn-danger btn-sm',
                    text: '<i class="fas fa-file-pdf"></i> PDF',
                    title: title,
                    orientation: 'portrait',
                    pageSize: 'A4',
                    exportOptions: {
                        columns: hasActionCol ? ':not(:last-child)' : ':visible'
                    },
                    customize: function (doc) {
                        doc.pageMargins = [20, 20, 20, 20];
                        doc.defaultStyle.fontSize = 9;
                        doc.styles.tableHeader.fontSize = 10;

                        var table = doc.content[1].table;
                        var totalCols = table.body[0].length;
                        table.widths = Array(totalCols).fill('*');

                        doc.content.splice(0, 1, {
                            text: title,
                            fontSize: 13,
                            bold: true,
                            alignment: 'center',
                            margin: [0, 0, 0, 10]
                        });
                        doc.footer = function (currentPage, pageCount) {
                            return {
                                text: currentPage + ' dari ' + pageCount,
                                alignment: 'center',
                                fontSize: 8,
                                margin: [0, 10, 0, 0]
                            };
                        };
                        var objLayout = {};
                        objLayout['hLineWidth'] = function (i) { return 0.5; };
                        objLayout['vLineWidth'] = function (i) { return 0.5; };
                        objLayout['hLineColor'] = function (i) { return '#aaa'; };
                        objLayout['vLineColor'] = function (i) { return '#aaa'; };
                        objLayout['paddingLeft'] = function (i) { return 6; };
                        objLayout['paddingRight'] = function (i) { return 6; };
                        table.layout = objLayout;
                    },
                    enabled: hasData
                },
                {
                    extend: 'print',
                    className: 'btn btn-primary btn-sm',
                    text: '<i class="fas fa-print"></i> Print',
                    title: title,
                    exportOptions: {
                        columns: hasActionCol ? ':not(:last-child)' : ':visible'
                    },
                    customize: function(win) {
                        $(win.document.body).find('h1').css('text-align','center').text(title);
                        $(win.document.body).find('table').addClass('table-bordered').css('font-size','10pt');
                        $(win.document.body).find('.dataTables_info, .dataTables_paginate, .dataTables_filter, .dataTables_length, .dt-buttons').remove();
                    },
                    enabled: hasData
                }
            ],
            responsive: true,
            paging: (tableId !== 'laba_rugi_table'),
            searching: (tableId !== 'laba_rugi_table'), // Enable searching for general tables
            info: (tableId !== 'laba_rugi_table'),
            language: {
                lengthMenu: "Tampilkan _MENU_ entri",
                search: "Cari:", // Custom search label
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
                infoEmpty: "Menampilkan 0 sampai 0 dari 0 entri",
                infoFiltered: "(difilter dari _MAX_ total entri)",
                paginate: {
                    first: "Awal",
                    last: "Akhir",
                    next: "Berikutnya",
                    previous: "Sebelumnya"
                },
                zeroRecords: "Tidak ada data yang ditemukan",
                emptyTable: "Tidak ada data tersedia di tabel"
            },
            columnDefs: hasActionCol ? [{ targets: -1, orderable: false, searchable: false }] : [],
            order: [],
            initComplete: function(settings, json) {
                console.log(`[DEBUG] DataTable #${tableId} initComplete. Buttons container: `, $(this).closest('.dataTables_wrapper').find('.dt-buttons'));
                if ($(this).closest('.dataTables_wrapper').find('.dt-buttons button').length === 0 && hasData) {
                    console.warn(`[WARNING] No DataTables buttons found for #${tableId} after initComplete, despite having data.`);
                }
            }
        };

        try {
            const dataTable = $table.DataTable(dtOptions);
            dataTablesInstances[tableId] = dataTable;
            console.log(`[SUCCESS] DataTable #${tableId} initialized.`);
        } catch (error) {
            console.error(`[ERROR] Failed to initialize DataTable #${tableId}:`, error);
        }
    }

    // Function to initialize all DataTables
    function initAllDataTables() {
        console.log("[DEBUG] Initializing all DataTables...");

        // For Laba Rugi, we want only buttons and the table, no search/pagination/info
        initDataTableWithButtons('laba_rugi_table', 'Laporan Laba Rugi (<?= htmlspecialchars(str_replace("Laporan ", "", $judul_laporan)) ?>)', false);

        // For other tables, use default behavior (with pagination and export buttons)
        initDataTableWithButtons('detail_penjualan_table', 'Detail Penjualan (<?= htmlspecialchars(str_replace("Laporan ", "", $judul_laporan)) ?>)', true);
        initDataTableWithButtons('detail_barang_masuk_table', 'Detail Barang Masuk (<?= htmlspecialchars(str_replace("Laporan ", "", $judul_laporan)) ?>)', false);
        initDataTableWithButtons('detail_barang_keluar_table', 'Detail Barang Keluar (<?= htmlspecialchars(str_replace("Laporan ", "", $judul_laporan)) ?>)', false);

        // Hide pagination from custom PHP generated if DataTables takes over
        // Since we removed PHP pagination generation, this might not be strictly necessary
        // but can be a safeguard if any pagination HTML slips through.
        $('.report-table-container .pagination').hide();
    }

    // Function to handle printing the receipt content only
    function printReceiptContent() {
        // Temporarily add a class to body to hide other elements during print
        document.body.classList.add('modal-print-active');

        const printWindow = window.open('', '_blank', 'height=600,width=800');
        printWindow.document.write('<html><head><title>Struk Penjualan</title>');
        printWindow.document.write('<style>');
        printWindow.document.write('body { font-family: \'Courier New\', Courier, monospace; font-size: 12px; color: #000; margin: 0; padding: 0; }');
        printWindow.document.write('.receipt-container { width: 80mm; margin: 0 auto; padding: 5mm; }');
        printWindow.document.write('.receipt-container h1 { font-size: 16px; margin: 0; text-align: center; }');
        printWindow.document.write('.receipt-container p { margin: 0; font-size: 11px; text-align: center; }');
        printWindow.document.write('.receipt-container .info, .receipt-container .totals, .receipt-container .items { border-top: 1px dashed #000; padding-top: 5px; margin-top: 10px; }');
        printWindow.document.write('.receipt-container .info table, .receipt-container .totals table, .receipt-container .items table { width: 100%; border-collapse: collapse; }');
        printWindow.document.write('.receipt-container table td { padding: 2px 0; vertical-align: top; }');
        printWindow.document.write('.receipt-container .item-row .item-name { font-weight: bold; }');
        printWindow.document.write('.receipt-container .item-row .item-detail { padding-left: 10px; font-size: 10px; }');
        printWindow.document.write('.receipt-container .totals td:last-child, .receipt-container .items td:last-child { text-align: right; }');
        printWindow.document.write('.receipt-container .text-center { text-align: center; }');
        printWindow.document.write('.receipt-container .text-right { text-align: right; }');
        printWindow.document.write('</style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write('<div class="receipt-container">');
        printWindow.document.write(document.getElementById('receipt-content').innerHTML);
        printWindow.document.write('</div>');
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.focus();

        setTimeout(() => {
            printWindow.print();
            printWindow.close();
            document.body.classList.remove('modal-print-active'); // Remove class after printing
        }, 250);
    }


    document.addEventListener('DOMContentLoaded', function() {
        console.log("[DEBUG] DOM Content Loaded.");

        const receiptModalElement = document.getElementById('receiptModal');
        const receiptModal = new bootstrap.Modal(receiptModalElement);
        const receiptContent = document.getElementById('receipt-content');
        const actionButtons = document.querySelectorAll('.action-print');
        const sidebar = document.querySelector('.sidebar');
        const mainContent = document.getElementById('mainContent');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        // Sidebar toggle functionality for mobile
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('active');
                sidebarOverlay.classList.toggle('active');
            });
        }

        if (sidebarOverlay) {
            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            });
        }

        actionButtons.forEach(button => {
            button.addEventListener('click', function(event) {
                event.preventDefault();
                const invoiceId = this.dataset.invoice;
                receiptContent.innerHTML = '<p class="text-center">Memuat data struk...</p>';
                receiptModal.show();
                fetch(`laporan.php?action=get_receipt&invoice=${invoiceId}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(result => {
                        if (result.success) {
                            const data = result.data;
                            let itemsHtml = '';
                            data.items.forEach(item => {
                                itemsHtml += `<tr class="item-row">
                                    <td colspan="2"><span class="item-name">${item.barang_nama}</span><br>
                                    <span class="item-detail">${item.jual_qty} x ${formatRupiahJS(item.harga_satuan)}</span></td>
                                    <td class="text-right">${formatRupiahJS(item.jual_harga_total)}</td>
                                </tr>`;
                            });

                            const receiptHtml = `
                                <div class="header text-center mb-2">
                                    <h1 style="font-size: 16px; margin: 0;">${data.nama_toko}</h1>
                                    <p style="margin: 0; font-size: 11px;">${data.alamat_toko}</p>
                                    <div style="border-top: 1px dashed #000; margin-top: 10px; padding-top: 5px;"></div>
                                </div>
                                <div class="info">
                                    <table style="width: 100%; border-collapse: collapse;">
                                        <tr><td style="width: 30%;">Invoice</td><td style="width: 5%;">:</td><td>${data.invoice}</td></tr>
                                        <tr><td style="width: 30%;">Tanggal</td><td style="width: 5%;">:</td><td>${data.tanggal}</td></tr>
                                        <tr><td style="width: 30%;">Kasir</td><td style="width: 5%;">:</td><td>${data.kasir}</td></tr>
                                    </table>
                                    <div style="border-top: 1px dashed #000; margin-top: 10px; padding-top: 5px;"></div>
                                </div>
                                <div class="items py-2">
                                    <table style="width: 100%; border-collapse: collapse;">
                                        ${itemsHtml}
                                    </table>
                                    <div style="border-top: 1px dashed #000; margin-top: 10px; padding-top: 5px;"></div>
                                </div>
                                <div class="totals">
                                    <table style="width: 100%; border-collapse: collapse;">
                                        <tr><td style="width: 30%;">Total</td><td style="width: 5%;">:</td><td style="text-align: right;">${formatRupiahJS(data.total_bayar)}</td></tr>
                                        <tr><td style="width: 30%;">Tunai</td><td style="width: 5%;">:</td><td style="text-align: right;">${formatRupiahJS(data.uang_bayar)}</td></tr>
                                        <tr><td style="width: 30%;">Kembali</td><td style="width: 5%;">:</td><td style="text-align: right;">${formatRupiahJS(data.uang_kembali)}</td></tr>
                                    </table>
                                    <div style="border-top: 1px dashed #000; margin-top: 10px; padding-top: 5px;"></div>
                                </div>
                                <div class="footer text-center mt-3">
                                    <p style="margin: 0;">Terima Kasih Telah Berbelanja!</p>
                                </div>
                            `;
                            receiptContent.innerHTML = receiptHtml;
                        } else {
                            receiptContent.innerHTML = `<p class="text-center text-danger">${result.message}</p>`;
                        }
                    })
                    .catch(error => {
                        receiptContent.innerHTML = `<p class="text-center text-danger">Gagal terhubung ke server atau terjadi kesalahan: ${error.message}</p>`;
                        console.error('Error fetching receipt:', error);
                    });
            });
        });

        // Initialize all DataTables on page load
        initAllDataTables();

        // Adjust main-content margin-left based on sidebar visibility on desktop
        const adjustMainContentMargin = () => {
            if (window.innerWidth > 768) {
                mainContent.style.marginLeft = '250px';
                mainContent.style.width = 'calc(100% - 250px)';
                sidebar.classList.remove('active'); // Ensure sidebar is hidden on larger screens if active from mobile
                sidebar.classList.remove('collapsed');
                sidebarOverlay.classList.remove('active');
            } else {
                mainContent.style.marginLeft = '0';
                mainContent.style.width = '100%';
                // Sidebar state (active/collapsed) will be handled by the toggle button on mobile
            }
        };

        window.addEventListener('resize', adjustMainContentMargin);
        adjustMainContentMargin(); // Call on initial load
    });
    </script>
</body>
</html>