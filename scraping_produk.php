<?php
session_start();

require_once 'koneksi.php';

if (!isset($_SESSION['login_status']) || $_SESSION['login_status'] !== true) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['user_role'] !== 'admin') {
    $_SESSION['error'] = "AKSES DITOLAK: Fitur ini hanya untuk Admin.";
    header("Location: produk.php");
    exit;
}

if (isset($_POST['scrape'])) {
    
    if (!isset($_POST['link_scraping']) || !filter_var($_POST['link_scraping'], FILTER_VALIDATE_URL)) {
        $_SESSION['error'] = "Link URL produk tidak valid atau kosong.";
        header("Location: produk.php");
        exit;
    }
    
    if (!isset($_POST['kategori_tujuan']) || empty($_POST['kategori_tujuan'])) {
        $_SESSION['error'] = "Anda harus memilih kategori tujuan untuk produk hasil scraping.";
        header("Location: produk.php");
        exit;
    }

    $link_scraping = $_POST['link_scraping'];
    $kategori_tujuan_id = (int)$_POST['kategori_tujuan'];

    $scraped_product_name = "Produk Scraping Tanpa Nama";
    $scraped_product_price = 0;
    $scraped_product_image_url = "";
    $scraped_product_stock = 50;

    // --- Logika cURL (Tidak ada perubahan) ---
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $link_scraping);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $user_agents = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/92.0.4515.107 Safari/537.36'
    ];
    curl_setopt($ch, CURLOPT_USERAGENT, $user_agents[array_rand($user_agents)]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    $html = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    if ($html === false || $http_code != 200) {
        $_SESSION['error'] = "Gagal mengambil konten dari link. Kode HTTP: " . $http_code . ". Error cURL: " . $curl_error;
        header("Location: produk.php");
        exit;
    }

    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    @$dom->loadHTML($html);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);
    $hostname = parse_url($link_scraping, PHP_URL_HOST);

    // [BAGIAN XPATH TETAP SAMA SEPERTI KODE ASLI ANDA]
    // ... (kode XPath untuk title, price, image, stock diletakkan di sini) ...
    $title_xpaths = []; $price_xpaths = []; $image_xpaths = []; $stock_xpaths = [];
    if (strpos($hostname, 'tokopedia.com') !== false) {
        $title_xpaths = ["//h1[@data-testid='lblPDPDetailProductName']", "//meta[@property='og:title']/@content", "//title"];
        $price_xpaths = ["//div[@data-testid='lblPDPDetailProductPrice']", "//meta[@property='product:price:amount']/@content"];
        $image_xpaths = ["//meta[@property='og:image']/@content", "//div[@data-testid='PDPImageMain']//img/@src"];
        $stock_xpaths = ["//p[@data-testid='stock-label']//b", "//p[@data-testid='stock-label']"];
    } elseif (strpos($hostname, 'ikea.com') !== false) {
        $title_xpaths = ["//h1[contains(@class, 'pip-header-section__title-text')]", "//meta[@property='og:title']/@content", "//title"];
        $price_xpaths = ["//span[contains(@class, 'pip-price__integer')]", "//meta[@property='product:price:amount']/@content"];
        $image_xpaths = ["//meta[@property='og:image']/@content", "//img[contains(@class, 'pip-image')]/@src"];
        $stock_xpaths = ["//div[contains(@class, 'pip-product-availability__quantity')]/span", "//div[contains(@class, 'pip-product-availability__text')]"];
    } elseif (strpos($hostname, 'shopee.co.id') !== false) {
        $title_xpaths = ["//div[contains(@class, 'flex-auto')]//span", "//meta[@property='og:title']/@content", "//title"];
        $price_xpaths = ["//div[contains(@class, 'product-price')]//div", "//meta[@property='product:price:amount']/@content"];
        $image_xpaths = ["//meta[@property='og:image']/@content", "//div[contains(@class, 'shopee-image-item')]//img/@src"];
        $stock_xpaths = ["//div[contains(text(), 'stok')]/following-sibling::div", "//div[contains(@class, 'shopee-product-quantity__stock')]"];
    } else {
        $title_xpaths = ["//h1", "//meta[@property='og:title']/@content", "//title"];
        $price_xpaths = ["//span[contains(@class, 'price') or contains(@class, 'amount')]", "//meta[@property='product:price:amount']/@content"];
        $image_xpaths = ["//meta[@property='og:image']/@content", "//img[contains(@class, 'product-image')]/@src"];
        $stock_xpaths = ["//*[contains(text(), 'Stok') or contains(text(), 'Stock')]/following-sibling::*", "//*[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'tersedia')]"];
    }

    foreach ($title_xpaths as $xp) { $node = $xpath->query($xp); if ($node && $node->length > 0) { $scraped_product_name = trim($node->item(0)->nodeValue ?: $node->item(0)->textContent); if (!empty($scraped_product_name)) break; } }
    $price_text_raw = ""; foreach ($price_xpaths as $xp) { $node = $xpath->query($xp); if ($node && $node->length > 0) { $price_text_raw = trim($node->item(0)->nodeValue ?: $node->item(0)->textContent); if (!empty($price_text_raw)) break; } }
    if (!empty($price_text_raw)) { $scraped_product_price = (float)preg_replace('/[^0-9]/', '', $price_text_raw); }
    foreach ($image_xpaths as $xp) { $node = $xpath->query($xp); if ($node && $node->length > 0) { $scraped_product_image_url = trim($node->item(0)->nodeValue ?: $node->item(0)->textContent); if (!empty($scraped_product_image_url)) break; } }
    $stock_text_raw = ""; foreach ($stock_xpaths as $xp) { $node = $xpath->query($xp); if ($node && $node->length > 0) { $stock_text_raw = trim($node->item(0)->nodeValue ?: $node->item(0)->textContent); if (!empty($stock_text_raw)) break; } }
    if (!empty($stock_text_raw)) { preg_match('/\d+/', $stock_text_raw, $matches); if (!empty($matches[0])) { $scraped_product_stock = (int)$matches[0]; } }

    // --- Simpan Data ke Database ---
    $barang_kode = "SCR-" . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
    
    // PERBAIKAN DI SINI: Memastikan nama produk tidak terlalu panjang sebelum disimpan
    $raw_barang_nama = (empty($scraped_product_name) || $scraped_product_name == "Produk Scraping Tanpa Nama") ? "Produk dari " . $hostname : $scraped_product_name;
    // Menggunakan substr sebagai pengaman, potong di 1000 karakter, karena TEXT juga punya batas
    $barang_nama = substr($raw_barang_nama, 0, 1000); 

    $barang_harga_jual = round($scraped_product_price);
    $barang_harga_beli = round($barang_harga_jual * 0.8);
    $barang_stok = $scraped_product_stock;
    $barang_status = 1;
    $barang_kategori = $kategori_tujuan_id;
    $barang_gambar = "";

    if (!empty($scraped_product_image_url) && filter_var($scraped_product_image_url, FILTER_VALIDATE_URL)) {
        $image_extension = pathinfo(parse_url($scraped_product_image_url, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
        $image_filename = 'img_' . uniqid() . '.' . $image_extension;
        $image_path = "uploads/" . $image_filename;
        $img_ch = curl_init($scraped_product_image_url);
        curl_setopt($img_ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($img_ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($img_ch, CURLOPT_USERAGENT, $user_agents[array_rand($user_agents)]);
        $image_data = curl_exec($img_ch);
        $img_http_code = curl_getinfo($img_ch, CURLINFO_HTTP_CODE);
        curl_close($img_ch);
        if ($image_data !== false && $img_http_code == 200) {
            if (file_put_contents($image_path, $image_data)) {
                $barang_gambar = $image_filename;
            } else {
                $_SESSION['warning'] = "Produk disimpan, tapi gagal menyimpan gambar.";
            }
        } else {
             $_SESSION['warning'] = "Produk disimpan, tapi gagal download gambar.";
        }
    }

    $stmt = mysqli_prepare($koneksi, "INSERT INTO barang (barang_kode, barang_nama, barang_kategori, barang_harga_beli, barang_harga_jual, barang_stok, barang_status, barang_gambar, barang_stok_minimum) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 5)");
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ssiiidss", $barang_kode, $barang_nama, $barang_kategori, $barang_harga_beli, $barang_harga_jual, $barang_stok, $barang_status, $barang_gambar);

        // INI ADALAH BARIS 182 ANDA YANG ERROR
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Produk '" . htmlspecialchars($barang_nama) . "' berhasil di-scrape!";
        } else {
            // Memberikan pesan error yang lebih detail
            $_SESSION['error'] = "Gagal menyimpan produk: " . mysqli_stmt_error($stmt);
        }
        mysqli_stmt_close($stmt);
    } else {
        $_SESSION['error'] = "Gagal menyiapkan query: " . mysqli_error($koneksi);
    }

    header("Location: produk.php");
    exit;

} else {
    header("Location: produk.php");
    exit;
}
?>