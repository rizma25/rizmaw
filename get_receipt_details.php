<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Fungsi untuk mengirim respons yang konsisten
function send_json_response($success, $message, $data = []) {
    if (!$success) {
        http_response_code(400); // Kirim status error jika gagal
    }
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit();
}


try {
    // Keamanan: Cek sesi login
    if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
        throw new Exception('Sesi tidak valid. Silakan login kembali.');
    }
    
    // Sertakan koneksi setelah validasi sesi
    require_once 'koneksi.php'; 
    if (!$koneksi) {
        throw new Exception('Gagal terhubung ke database.');
    }

    $invoice_id = $_GET['invoice'] ?? null;
    if (!$invoice_id) {
        throw new Exception('ID Invoice tidak disediakan.');
    }

    $sql_main = "SELECT p.jual_tanggal, p.total_bayar, u.user_username as kasir
                 FROM penjualan p
                 LEFT JOIN users u ON p.jual_user = u.user_id
                 WHERE p.jual_invoice = ?
                 LIMIT 1";

    $stmt_main = mysqli_prepare($koneksi, $sql_main);
    mysqli_stmt_bind_param($stmt_main, "i", $invoice_id);
    mysqli_stmt_execute($stmt_main);
    $main_result = mysqli_stmt_get_result($stmt_main)->fetch_assoc();

    if (!$main_result) {
        throw new Exception('Data transaksi untuk invoice ini tidak ditemukan.');
    }

    $sql_items = "SELECT p.jual_qty, p.jual_harga_total, b.barang_nama
                  FROM penjualan p
                  JOIN barang b ON p.jual_barang = b.barang_id
                  WHERE p.jual_invoice = ?";
    
    $stmt_items = mysqli_prepare($koneksi, $sql_items);
    mysqli_stmt_bind_param($stmt_items, "i", $invoice_id);
    mysqli_stmt_execute($stmt_items);
    $items_result = mysqli_stmt_get_result($stmt_items);

    $items_for_receipt = [];
    $subtotal = 0;
    while ($item = $items_result->fetch_assoc()) {
        $items_for_receipt[] = [
            'nama' => $item['barang_nama'], 'qty' => $item['jual_qty'],
            'harga' => (float)$item['jual_harga_total']
        ];
        $subtotal += (float)$item['jual_harga_total'];
    }

    $receipt_payload = [
        'invoice'       => $invoice_id,
        'nama_toko'     => 'TOKO STOKKU FURNITURE',
        'alamat_toko'   => 'Jl. Prabot No. 88, Solo',
        'tanggal'       => date("d M Y H:i:s", strtotime($main_result['jual_tanggal'])),
        'kasir'         => $main_result['kasir'],
        'items'         => $items_for_receipt,
        'subtotal'      => $subtotal,
        'bayar'         => $subtotal, // Uang bayar diasumsikan sama dengan subtotal
        'kembali'       => 0           // Kembalian selalu 0
    ];

    send_json_response(true, 'Data berhasil diambil', ['receipt_data' => $receipt_payload]);

} catch (Exception $e) {
    send_json_response(false, 'Gagal mengambil data: ' . $e->getMessage());
}
?>