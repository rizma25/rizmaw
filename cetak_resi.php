<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Keamanan: Cek sesi login
if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    die('Sesi tidak valid. Silakan login kembali.');
}

require_once 'koneksi.php'; 

$invoice_id = $_GET['invoice'] ?? null;
if (!$invoice_id) {
    die('ID Invoice tidak disediakan.');
}

// 1. Ambil data utama transaksi
// PERBAIKAN: Kolom 'uang_bayar' dan 'uang_kembali' dihapus dari query ini
$sql_main = "SELECT p.jual_tanggal, p.total_bayar, u.user_username as kasir
             FROM penjualan p
             LEFT JOIN users u ON p.jual_user = u.user_id
             WHERE p.jual_invoice = ?
             LIMIT 1";

$stmt_main = mysqli_prepare($koneksi, $sql_main);
mysqli_stmt_bind_param($stmt_main, "s", $invoice_id);
mysqli_stmt_execute($stmt_main);
$main_result = mysqli_stmt_get_result($stmt_main)->fetch_assoc();

if (!$main_result) {
    die('Data transaksi untuk invoice ini tidak ditemukan.');
}

// 2. Ambil item-item yang dibeli
$sql_items = "SELECT p.jual_qty, (p.jual_harga_total / p.jual_qty) as harga_satuan, p.jual_harga_total, b.barang_nama
              FROM penjualan p
              JOIN barang b ON p.jual_barang = b.barang_id
              WHERE p.jual_invoice = ?";

$stmt_items = mysqli_prepare($koneksi, $sql_items);
mysqli_stmt_bind_param($stmt_items, "s", $invoice_id);
mysqli_stmt_execute($stmt_items);
$items_result = mysqli_stmt_get_result($stmt_items);

$items_for_receipt = [];
while ($item = $items_result->fetch_assoc()) {
    $items_for_receipt[] = $item;
}

mysqli_close($koneksi);

function format_rupiah_struk($angka) {
    return number_format($angka ?? 0, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Resi - <?= htmlspecialchars($invoice_id) ?></title>
    <style>
        body { font-family: 'Courier New', Courier, monospace; font-size: 12px; color: #000; background-color: #fff; width: 300px; margin: 0 auto; padding: 10px; }
        .container { border: 1px solid #ccc; padding: 15px; }
        .header { text-align: center; margin-bottom: 10px; }
        .header h1 { margin: 0; font-size: 16px; }
        .header p { margin: 0; font-size: 11px; }
        .info { margin-bottom: 10px; border-top: 1px dashed #000; border-bottom: 1px dashed #000; padding: 5px 0; }
        .info table { width: 100%; }
        .items table { width: 100%; border-collapse: collapse; }
        .item-row .item-name { display: block; }
        .item-row .item-detail { display: block; padding-left: 5px; }
        .totals { margin-top: 10px; border-top: 1px dashed #000; padding-top: 5px; }
        .totals table { width: 100%; }
        .totals td:last-child { text-align: right; }
        .footer { text-align: center; margin-top: 15px; font-size: 11px; }
        @media print {
            body { width: auto; margin: 0; padding: 0; }
            .container { border: none; }
            .print-button-wrapper { display: none; }
        }
    </style>
</head>
<body onload="window.print()">

    <div class="container">
        <header class="header">
            <h1>TOKO STOKKU FURNITURE</h1>
            <p>Jl. Prabot No. 88, Solo</p>
        </header>
        <section class="info">
            <table>
                <tr><td>No. Invoice</td><td>: <?= htmlspecialchars($invoice_id) ?></td></tr>
                <tr><td>Tanggal</td><td>: <?= date("d/m/Y H:i", strtotime($main_result['jual_tanggal'])) ?></td></tr>
                <tr><td>Kasir</td><td>: <?= htmlspecialchars($main_result['kasir']) ?></td></tr>
            </table>
        </section>
        <section class="items">
            <table>
                <?php foreach ($items_for_receipt as $item): ?>
                <tr class="item-row">
                    <td colspan="3">
                        <span class="item-name"><?= htmlspecialchars($item['barang_nama']) ?></span>
                        <span class="item-detail"><?= $item['jual_qty'] ?> x <?= format_rupiah_struk($item['harga_satuan']) ?></span>
                    </td>
                    <td style="text-align: right; vertical-align: bottom;"><?= format_rupiah_struk($item['jual_harga_total']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </section>
        <section class="totals">
            <table>
                <tr>
                    <td>Subtotal</td>
                    <td>:</td>
                    <td>Rp <?= format_rupiah_struk($main_result['total_bayar']) ?></td>
                </tr>
                <!-- PERBAIKAN: Mengasumsikan uang yang dibayar sama dengan total bayar -->
                <tr>
                    <td>Tunai</td>
                    <td>:</td>
                    <td>Rp <?= format_rupiah_struk($main_result['total_bayar']) ?></td>
                </tr>
                <!-- PERBAIKAN: Mengasumsikan kembalian adalah 0 -->
                <tr>
                    <td>Kembali</td>
                    <td>:</td>
                    <td>Rp <?= format_rupiah_struk(0) ?></td>
                </tr>
            </table>
        </section>
        <footer class="footer">
            <p>Terima Kasih Telah Berbelanja!</p>
        </footer>
    </div>
    <div class="print-button-wrapper" style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()">Cetak Ulang</button>
    </div>

</body>
</html>