<?php
// session_start(); // DIHAPUS: Tidak lagi memerlukan sesi

// Menonaktifkan tampilan error untuk respons JSON yang bersih
ini_set('display_errors', 0);
error_reporting(0);

require_once 'koneksi.php';

// Fungsi untuk mengirim respons JSON yang konsisten
function send_json_response($success, $message, $data = []) {
    header('Content-Type: application/json');
    if (!$success) {
        http_response_code(400); // Kirim status error jika gagal
    }
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit();
}

try {
    // --- PENGECEKAN SESI LOGIN DIHAPUS DARI SINI ---

    // DIUBAH: Menetapkan user_id default jika tidak ada sesi.
    // Menggunakan NULL adalah praktik terbaik untuk database.
    $user_id = null;
    $username = 'Kasir Umum'; // Nama default untuk struk

    if (!$koneksi) {
        throw new Exception('Gagal terhubung ke database.');
    }

    $json_data = file_get_contents('php://input');
    $request_body = json_decode($json_data, true);
    $cart_items = $request_body['cart'] ?? [];
    $payment_amount = (float)($request_body['payment'] ?? 0);

    if (empty($cart_items) || !is_array($cart_items)) {
        throw new Exception('Keranjang kosong atau data tidak valid.');
    }

    mysqli_begin_transaction($koneksi);

    $jual_invoice = (int)(date('ymd') . rand(100, 999));
    $jual_tanggal = date('Y-m-d H:i:s');
    $grand_total = 0;
    
    $products_for_transaction = [];
    $items_for_receipt = [];

    foreach ($cart_items as $item) {
        $barang_id = (int)$item['id'];
        $jumlah_keluar = (int)$item['quantity'];
        if ($barang_id <= 0 || $jumlah_keluar <= 0) throw new Exception('Data item di keranjang tidak valid.');
        
        $sql_get_product = "SELECT barang_nama, barang_harga_jual, barang_stok FROM barang WHERE barang_id = ? FOR UPDATE";
        $stmt_get_product = mysqli_prepare($koneksi, $sql_get_product);
        if (!$stmt_get_product) throw new Exception('Gagal menyiapkan query produk.');
        
        mysqli_stmt_bind_param($stmt_get_product, "i", $barang_id);
        mysqli_stmt_execute($stmt_get_product);
        $product_data = mysqli_stmt_get_result($stmt_get_product)->fetch_assoc();
        
        if (!$product_data) throw new Exception("Produk ID {$barang_id} tidak ditemukan.");
        if ($jumlah_keluar > $product_data['barang_stok']) throw new Exception("Stok untuk '{$product_data['barang_nama']}' tidak cukup.");
        
        $harga_satuan = (float)$product_data['barang_harga_jual'];
        $harga_total_item = $harga_satuan * $jumlah_keluar;
        $grand_total += $harga_total_item;

        $products_for_transaction[] = ['id' => $barang_id, 'quantity' => $jumlah_keluar, 'harga_satuan' => $harga_satuan, 'harga_total' => $harga_total_item];
        $items_for_receipt[] = ['nama'  => $product_data['barang_nama'], 'qty'   => $jumlah_keluar, 'harga' => $harga_total_item];
    }

    if ($payment_amount < $grand_total) {
        throw new Exception("Jumlah pembayaran tidak mencukupi. Total belanja adalah " . number_format($grand_total));
    }

    // Eksekusi Query
    foreach ($products_for_transaction as $item_data) {
        $sql_insert_penjualan = "INSERT INTO penjualan (jual_invoice, jual_barang, jual_harga_satuan, jual_qty, jual_harga_total, jual_tanggal, jual_user, total_bayar) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_penjualan = mysqli_prepare($koneksi, $sql_insert_penjualan);
        // Perhatikan 's' untuk tipe data jual_user yang sekarang bisa NULL
        mysqli_stmt_bind_param($stmt_penjualan, "iiddisid", $jual_invoice, $item_data['id'], $item_data['harga_satuan'], $item_data['quantity'], $item_data['harga_total'], $jual_tanggal, $user_id, $grand_total);
        if (!mysqli_stmt_execute($stmt_penjualan)) throw new Exception("Gagal menyimpan data penjualan: " . mysqli_stmt_error($stmt_penjualan));

        $sql_insert_stok = "INSERT INTO stok (stok_barang, stok_qty, stok_status, stok_transaksi_terakhir) VALUES (?, ?, 2, NOW())";
        $stmt_stok = mysqli_prepare($koneksi, $sql_insert_stok);
        mysqli_stmt_bind_param($stmt_stok, "ii", $item_data['id'], $item_data['quantity']);
        if (!mysqli_stmt_execute($stmt_stok)) throw new Exception("Gagal mencatat riwayat stok keluar.");
        
        $sql_update_barang = "UPDATE barang SET barang_stok = barang_stok - ? WHERE barang_id = ?";
        $stmt_barang = mysqli_prepare($koneksi, $sql_update_barang);
        mysqli_stmt_bind_param($stmt_barang, "ii", $item_data['quantity'], $item_data['id']);
        if (!mysqli_stmt_execute($stmt_barang)) throw new Exception("Gagal mengurangi stok barang.");
    }
    
    $change_amount = $payment_amount - $grand_total;

    $receipt_payload = [
        'nama_toko'     => 'TOKO STOKKU FURNITURE', 'alamat_toko'   => 'Jl. Prabot No. 88, Solo',
        'tanggal'       => date("d M Y H:i:s"), 'kasir'         => $username, // DIUBAH: Menggunakan variabel
        'items'         => $items_for_receipt, 'subtotal'      => $grand_total,
        'bayar'         => $payment_amount, 'kembali'       => $change_amount,
    ];

    mysqli_commit($koneksi);

    send_json_response(true, 'Transaksi berhasil diproses!', ['receipt_data' => $receipt_payload]);

} catch (Exception $e) {
    if ($koneksi && mysqli_get_connection_stats($koneksi)['in_transaction']) {
        mysqli_rollback($koneksi);
    }
    send_json_response(false, $e->getMessage());
}
?>