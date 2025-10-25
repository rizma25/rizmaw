<?php
session_start();

if (!isset($_SESSION['struk_data'])) {
    die("<h1>Akses Ditolak</h1><p>Data struk tidak ditemukan. Silakan lakukan transaksi baru dari halaman POS.</p>");
}

$struk = $_SESSION['struk_data'];
$nama_toko    = $struk['nama_toko'];
$alamat_toko  = $struk['alamat_toko'];
$tanggal      = $struk['tanggal'];
$kasir        = $struk['kasir'];
$items        = $struk['items'];
$subtotal     = $struk['subtotal'];
$bayar        = $struk['bayar'];
$kembali      = $struk['kembali'];

unset($_SESSION['struk_data']);

function format_rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Belanja - <?php echo htmlspecialchars($nama_toko); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Source+Code+Pro:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #808080;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .receipt-container {
            background-color: #fff;
            width: 380px; 
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
            border-radius: 5px;
        }
        .receipt-content {
            font-family: 'Source Code Pro', monospace;
            color: #000;
            font-size: 14px;
        }
        .header, .footer {
            text-align: center;
        }
        h1 {
            margin: 0 0 10px 0;
            font-size: 20px;
            font-weight: 500;
        }
        .store-info p {
            margin: 2px 0;
            font-size: 15px;
        }
        .transaction-info .row, .items-table .row, .summary-table .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 6px;
        }
        .separator {
            border-top: 1px dashed #000;
            margin: 15px 0;
        }
        .footer p {
            font-size: 15px;
            margin-top: 15px;
        }
        .buttons-container {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
        }
        .btn {
            flex: 1; padding: 10px; border: 1px solid #ccc; background-color: #fff;
            border-radius: 5px; cursor: pointer; font-family: 'Poppins', sans-serif;
            font-size: 14px; text-align: center;
        }
        .btn:first-child { margin-right: 10px; }
    </style>
    
    <style media="print">
        @page {
            size: A4; 
            margin: 20mm; 
        }

        body * {
            visibility: hidden;
        }
        .receipt-container, .receipt-container * {
            visibility: visible;
        }

        body {
            background-color: #fff;
            display: block; 
            margin: 0;
            padding: 0;
        }
        .receipt-container {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%; 
            box-shadow: none; 
            border-radius: 0; 
            padding: 0; 
        }
        
        .receipt-content, .receipt-content * {
            color: #000 !important;
        }
        
        .buttons-container {
            display: none !important;
        }
    </style>
</head>
<body>

    <div class="receipt-container">
        <div class="receipt-content">
            <header class="header">
                <h1>Struk Belanja</h1>
            </header>
            <div class="separator"></div>
            <section class="store-info">
                <p><strong><?php echo htmlspecialchars($nama_toko); ?></strong></p>
                <p><?php echo htmlspecialchars($alamat_toko); ?></p>
            </section>
            <div class="separator"></div>
            <section class="transaction-info">
                 <div class="row">
                    <span>Tanggal</span>
                    <span><?php echo htmlspecialchars($tanggal); ?></span>
                </div>
                 <div class="row">
                    <span>Kasir</span>
                    <span><?php echo htmlspecialchars($kasir); ?></span>
                </div>
            </section>
            <div class="separator"></div>
            <section class="items-table">
                <?php foreach ($items as $item): ?>
                    <div class="row">
                        <span><?php echo $item['qty'] . 'x ' . htmlspecialchars($item['nama']); ?></span>
                        <span><?php echo format_rupiah($item['harga']); ?></span>
                    </div>
                <?php endforeach; ?>
            </section>
            <div class="separator"></div>
            <section class="summary-table">
                <div class="row">
                    <span>Subtotal :</span>
                    <span><?php echo format_rupiah($subtotal); ?></span>
                </div>
                <div class="row">
                    <span>Bayar :</span>
                    <span><?php echo format_rupiah($bayar); ?></span>
                </div>
                <div class="row">
                    <span>Kembali :</span>
                    <span><?php echo format_rupiah($kembali); ?></span>
                </div>
            </section>
            <div class="separator" style="border-style: solid; margin: 20px 0;"></div>
            <footer class="footer">
                <p>Terima Kasih Telah Berbelanja !</p>
            </footer>
        </div>

        <div class="buttons-container">
            <button class="btn" onclick="window.print()">Cetak</button>
            <button class="btn" onclick="window.close()">Tutup</button>
        </div>
    </div>

    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>