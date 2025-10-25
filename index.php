<?php
// 1. WAJIB: Memulai sesi di baris paling pertama.
// Ini adalah kunci agar semua variabel $_SESSION bisa diakses di seluruh halaman.
session_start();

// 2. WAJIB: Memeriksa apakah pengguna sudah login atau belum.
// Jika belum, skrip akan berhenti dan mengalihkan pengguna ke halaman login.
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// 3. Hubungkan ke database setelah pemeriksaan keamanan.
require_once 'koneksi.php';

// 4. Set variabel untuk menandai menu aktif di sidebar.
$currentPage = 'dashboard';

// Fungsi bantuan untuk format mata uang
function formatUang($number, $symbol = 'Rp ') {
    return $symbol . number_format($number, 0, ',', '.');
}

// =============================================================================
// DATA UNTUK GRAFIK PENJUALAN (LINE CHART)
// =============================================================================
$periode = $_GET['periode'] ?? 'Bulan';
$where_clause = '';
switch (strtolower($periode)) {
    case 'hari': $where_clause = "WHERE DATE(jual_tanggal) = CURDATE()"; break;
    case 'minggu': $where_clause = "WHERE YEARWEEK(jual_tanggal, 1) = YEARWEEK(CURDATE(), 1)"; break;
    case 'tahun': $where_clause = "WHERE YEAR(jual_tanggal) = YEAR(CURDATE())"; break;
    case 'bulan':
    default: $where_clause = "WHERE MONTH(jual_tanggal) = MONTH(CURDATE()) AND YEAR(jual_tanggal) = YEAR(CURDATE())"; break;
}

$total_pendapatan_grafik = 0;
$sql_pendapatan_filter = "SELECT SUM(jual_harga_total) as total FROM penjualan {$where_clause}";
$result_pendapatan_filter = mysqli_query($koneksi, $sql_pendapatan_filter);
if ($result_pendapatan_filter) {
    $data = mysqli_fetch_assoc($result_pendapatan_filter);
    $total_pendapatan_grafik = $data['total'] ?? 0;
}

$sales_chart_data = ['labels' => [], 'values' => []];
$sql_sales_chart = "SELECT DATE(jual_tanggal) as tanggal_asli, DATE_FORMAT(jual_tanggal, '%d %b') as label, SUM(jual_harga_total) as total
                    FROM penjualan {$where_clause}
                    GROUP BY tanggal_asli, label ORDER BY tanggal_asli ASC";
$result_sales_chart = mysqli_query($koneksi, $sql_sales_chart);
if ($result_sales_chart) {
    while($row = mysqli_fetch_assoc($result_sales_chart)) {
        $sales_chart_data['labels'][] = $row['label'];
        $sales_chart_data['values'][] = (float)$row['total'];
    }
}

// =============================================================================
// DATA UNTUK WIDGET RINGKASAN
// =============================================================================
$jumlah_transaksi_hari_ini = 0;
$sql_transaksi_today = "SELECT COUNT(DISTINCT jual_invoice) as total FROM penjualan WHERE DATE(jual_tanggal) = CURDATE()";
$result_transaksi_today = mysqli_query($koneksi, $sql_transaksi_today);
if ($result_transaksi_today) {
    $data = mysqli_fetch_assoc($result_transaksi_today);
    $jumlah_transaksi_hari_ini = $data['total'] ?? 0;
}

$total_penjualan_semua = 0;
$sql_penjualan_semua = "SELECT SUM(jual_harga_total) as total FROM penjualan";
$result_penjualan_semua = mysqli_query($koneksi, $sql_penjualan_semua);
if ($result_penjualan_semua) {
    $data = mysqli_fetch_assoc($result_penjualan_semua);
    $total_penjualan_semua = $data['total'] ?? 0;
}

// =============================================================================
// DATA UNTUK PRODUK TERLARIS BULAN INI (DOUGHNUT CHART)
// =============================================================================
$top_products_data = ['labels' => [], 'values' => []];
$total_penjualan_bulan_ini = 0;

$sql_all_products_month = "
    SELECT
        b.barang_nama,
        SUM(p.jual_harga_total) as total_penjualan
    FROM penjualan p
    JOIN barang b ON p.jual_barang = b.barang_id
    WHERE MONTH(p.jual_tanggal) = MONTH(CURDATE()) AND YEAR(p.jual_tanggal) = YEAR(CURDATE())
    GROUP BY p.jual_barang
    ORDER BY total_penjualan DESC";

$result_all_products = mysqli_query($koneksi, $sql_all_products_month);
$all_products = [];
if ($result_all_products) {
    while($row = mysqli_fetch_assoc($result_all_products)) {
        $all_products[] = $row;
        $total_penjualan_bulan_ini += $row['total_penjualan'];
    }
}

$top_3_products = array_slice($all_products, 0, 3);
$other_products = array_slice($all_products, 3);
$other_total = 0;
foreach($other_products as $product) {
    $other_total += $product['total_penjualan'];
}

foreach($top_3_products as $product) {
    $top_products_data['labels'][] = $product['barang_nama'];
    $top_products_data['values'][] = (float)$product['total_penjualan'];
}

if ($other_total > 0) {
    $top_products_data['labels'][] = 'Lainnya';
    $top_products_data['values'][] = (float)$other_total;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stokku - Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        :root {
            --primary-blue: #4361ee; --light-grey-bg: #f7f8fc; --white: #ffffff;
            --dark-text: #343a40; --light-text: #8c909a; --border-color: #eef0f3;
            --success-green: #28a745; --logo-color: #ff6347; --sidebar-width: 250px;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background-color: var(--light-grey-bg); color: var(--dark-text); font-size: 14px; margin: 0; }
        .main-wrapper { display: flex; }

        /* Anda bisa memindahkan CSS ini ke file .css terpisah agar lebih rapi */
        .sidebar { width: var(--sidebar-width); background-color: var(--white); padding: 25px; height: 100vh; position: fixed; left: 0; top: 0; border-right: 1px solid var(--border-color); display: flex; flex-direction: column; }
        .sidebar-header { display: flex; align-items: center; margin-bottom: 40px; padding-left: 10px; text-decoration: none; }
        .sidebar-header .sidebar-logo { height: 30px; }
        .sidebar-menu-title { font-size: 12px; color: var(--light-text); text-transform: uppercase; font-weight: 500; margin: 20px 0 10px 10px; }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .main-menu-wrapper { flex-grow: 1; }
        .sidebar-nav li a { display: flex; align-items: center; padding: 12px 15px; color: var(--light-text); text-decoration: none; border-radius: 8px; margin-bottom: 5px; font-weight: 500; transition: all 0.2s ease; }
        .sidebar-nav li a i { margin-right: 15px; width: 20px; text-align: center; font-size: 16px; }
        .sidebar-nav li a.active, .sidebar-nav li a:hover { background-color: var(--primary-blue); color: var(--white); }
        .sidebar-logout { margin-top: auto; } /* Mendorong logout ke bawah */

        .main-content { margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); padding: 30px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .page-header h2 { font-size: 24px; font-weight: 600; }
        .header-icons { display: flex; align-items: center; gap: 25px; }
        .header-icons img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; }

        .widget-card { background-color: var(--white); padding: 25px; border-radius: 12px; border: 1px solid var(--border-color); margin-bottom: 30px; height: 100%;}
        .widget-card .card-title { font-size: 14px; font-weight: 500; color: var(--light-text); margin-bottom: 10px; }
        .widget-card .card-value { font-size: 28px; font-weight: 600; line-height: 1.2; }

        .summary-widget-text { display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; }
        .summary-widget-text .card-value { font-size: 24px; }

        .time-filters a { border: 1px solid var(--border-color); background: var(--white); border-radius: 6px; padding: 5px 15px; margin-left: 5px; font-weight: 500; cursor: pointer; text-decoration: none; color: var(--dark-text); }
        .time-filters a.active { background-color: var(--primary-blue); color: var(--white); border-color: var(--primary-blue); }
        .no-data-message { display: flex; align-items: center; justify-content: center; height: 100%; color: var(--light-text); }

        .doughnut-chart-container { display: flex; align-items: center; justify-content: space-around; margin-top: 15px; }
        .chart-canvas-wrapper { position: relative; height: 140px; width: 140px; }
        .chart-legend ul { list-style: none; padding: 0; margin: 0; }
        .chart-legend li { display: flex; align-items: center; margin-bottom: 12px; font-size: 13px; font-weight: 500; }
        .chart-legend .legend-color-box { width: 12px; height: 12px; border-radius: 4px; margin-right: 10px; }
    </style>
</head>
<body>
    <div class="main-wrapper">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <header class="page-header">
                <h2>Dashboard</h2>
                 <div class="header-icons">
                    <i class="fas fa-bell"></i>
                    <img src="https://i.ibb.co/1q2HhC5/profile-hat.png" alt="Profile">
                </div>
            </header>

            <div class="row">
                <!-- Row ini membutuhkan struktur grid dari framework seperti Bootstrap agar berfungsi -->
                <!-- Jika tidak menggunakan Bootstrap, Anda perlu menambahkan CSS untuk .row dan .col-* -->
                
                <!-- Grafik Penjualan (Penuh) -->
                <div class="col-lg-12" style="margin-bottom: 30px;">
                    <div class="widget-card">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                            <div>
                                <h5 class="card-title">Grafik Penjualan</h5>
                                <p class="card-value mb-0"><?php echo formatUang($total_pendapatan_grafik); ?></p>
                            </div>
                            <div class="time-filters">
                                <a href="index.php?periode=Hari" class="<?= (strtolower($periode) == 'hari') ? 'active' : '' ?>">Hari</a>
                                <a href="index.php?periode=Minggu" class="<?= (strtolower($periode) == 'minggu') ? 'active' : '' ?>">Minggu</a>
                                <a href="index.php?periode=Bulan" class="<?= (strtolower($periode) == 'bulan') ? 'active' : '' ?>">Bulan</a>
                                <a href="index.php?periode=Tahun" class="<?= (strtolower($periode) == 'tahun') ? 'active' : '' ?>">Tahun</a>
                            </div>
                        </div>
                        <div style="height: 260px;">
                            <?php if (empty($sales_chart_data['values'])): ?>
                                <div class="no-data-message"><p>Belum ada data penjualan untuk periode ini.</p></div>
                            <?php else: ?>
                                <canvas id="salesChart"></canvas>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Kolom-kolom di bawahnya -->
                <div style="display: flex; width: 100%; gap: 30px;">
                    <div style="flex: 5;"> <!-- Lebar 5/12 -->
                        <div class="widget-card">
                            <h5 class="card-title">Penjualan Bulan Ini</h5>
                            <p class="card-value"><?= formatUang($total_penjualan_bulan_ini) ?></p>
                            <?php if (empty($top_products_data['values'])): ?>
                                <div class="no-data-message" style="height: 100px;"><p>Belum ada data penjualan.</p></div>
                            <?php else: ?>
                            <div class="doughnut-chart-container">
                                <div class="chart-canvas-wrapper">
                                    <canvas id="topProductsChart"></canvas>
                                </div>
                                <div id="topProductsLegend" class="chart-legend">
                                    <!-- Legend akan di-generate oleh JavaScript -->
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="flex: 3;"> <!-- Lebar 3/12 -->
                        <div class="widget-card summary-widget-text">
                            <h5 class="card-title">Transaksi Hari Ini</h5>
                            <p class="card-value"><?php echo number_format($jumlah_transaksi_hari_ini); ?></p>
                        </div>
                    </div>
                    <div style="flex: 4;"> <!-- Lebar 4/12 -->
                        <div class="widget-card summary-widget-text">
                             <h5 class="card-title">Penjualan (Semua)</h5>
                             <p class="card-value"><?php echo formatUang($total_penjualan_semua); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // 1. Line Chart Penjualan
        const salesChartCanvas = document.getElementById('salesChart');
        if (salesChartCanvas) {
            const salesLabels = <?php echo json_encode($sales_chart_data['labels']); ?>;
            const salesValues = <?php echo json_encode($sales_chart_data['values']); ?>;
            new Chart(salesChartCanvas, {
                type: 'line',
                data: {
                    labels: salesLabels,
                    datasets: [{
                        label: 'Penjualan',
                        data: salesValues,
                        borderColor: 'rgba(67, 97, 238, 1)',
                        backgroundColor: 'rgba(67, 97, 238, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4, 
                        pointRadius: 2,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(context.parsed.y);
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { drawBorder: false },
                            ticks: {
                                callback: function(value) {
                                    return new Intl.NumberFormat('id-ID', { notation: 'compact' }).format(value);
                                }
                            }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });
        }

        // 2. Doughnut Chart Produk Terlaris
        const topProductsCanvas = document.getElementById('topProductsChart');
        if (topProductsCanvas) {
            const productLabels = <?php echo json_encode($top_products_data['labels']); ?>;
            const productValues = <?php echo json_encode($top_products_data['values']); ?>;
            const productColors = ['#4361ee', '#28a745', '#ffc107', '#6c757d'];

            new Chart(topProductsCanvas, {
                type: 'doughnut',
                data: {
                    labels: productLabels,
                    datasets: [{ data: productValues, backgroundColor: productColors, borderWidth: 0, hoverOffset: 4 }]
                },
                options: {
                    responsive: true, maintainAspectRatio: false, cutout: '75%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let total = context.chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
                                    let percentage = total > 0 ? ((context.parsed / total) * 100).toFixed(0) + '%' : '0%';
                                    return `${context.label}: ${percentage}`;
                                }
                            }
                        }
                    }
                }
            });

            const legendContainer = document.getElementById('topProductsLegend');
            if (legendContainer) {
                let legendHtml = '<ul>';
                productLabels.forEach((label, index) => {
                    legendHtml += `<li><span class="legend-color-box" style="background-color: ${productColors[index % productColors.length]}"></span> ${label}</li>`;
                });
                legendHtml += '</ul>';
                legendContainer.innerHTML = legendHtml;
            }
        }
    });
    </script>
</body>
</html>