<?php
session_start();
require '../koneksi.php';

// Cek apakah admin biasa sudah login
$isAdmin = isset($_SESSION['admin_id']) && 
           isset($_SESSION['user_type']) && 
           $_SESSION['user_type'] === 'admin';

// Cek apakah super admin sudah login
$isSuperAdmin = isset($_SESSION['sadmin_id']) && 
                isset($_SESSION['user_type']) && 
                $_SESSION['user_type'] === 'superadmin';

// Jika tidak ada yang login, redirect ke login
if (!$isAdmin && !$isSuperAdmin) {
    header("Location: sadmin_login.php");
    exit();
}

// Ambil data berdasarkan tipe user yang login
if ($isAdmin) {
    // Jika admin biasa yang login
    $admin_role = $_SESSION['admin_role'];
    $admin_email = $_SESSION['admin_email'];
    $user_type = 'admin';
} elseif ($isSuperAdmin) {
    // Jika super admin yang login
    $admin_role = $_SESSION['sadmin_role'];
    $admin_email = $_SESSION['sadmin_email'];
    $user_type = 'superadmin';
}

// Cek apakah role adalah admin atau superadmin (validasi tambahan)
if ($admin_role !== 'admin' && $admin_role !== 'superadmin') {
    header("Location: sadmin_login.php");
    exit();
}

// Ambil tahun dari parameter URL atau gunakan tahun saat ini
$selected_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

// Validasi tahun (misalnya hanya tahun 2020-2030)
if ($selected_year < 2020 || $selected_year > 2030) {
    $selected_year = date('Y');
}

// Ambil jumlah produk, pesanan, dan pengguna dari database
// Ambil jumlah produk, pesanan, dan pengguna dari database
$query_products = "SELECT COUNT(*) AS total_products FROM produk";
$query_admins = "SELECT COUNT(*) AS total_admins FROM admin";  // Fixed: Removed space between COUNT and (*)
$query_users = "SELECT COUNT(*) AS total_users FROM users";

// Ambil data pendapatan per bulan untuk tahun yang dipilih
$query_pendapatan = "SELECT 
                           MONTH(p.tanggal_pesan) AS bulan, 
                           SUM(p.total_harga) AS total_pendapatan
                         FROM pesanan p
                         WHERE p.status = 'selesai' AND YEAR(p.tanggal_pesan) = $selected_year
                         GROUP BY MONTH(p.tanggal_pesan)
                         ORDER BY MONTH(p.tanggal_pesan)";

// Query untuk notifikasi pesanan baru (dalam 24 jam terakhir)
$query_new_orders = "SELECT COUNT(*) AS new_orders FROM pesanan WHERE status = 'pending' AND DATE(tanggal_pesan) >= DATE_SUB(NOW(), INTERVAL 1 DAY)";

// Query untuk mendapatkan detail pesanan baru
$query_new_orders_detail = "SELECT p.*, u.nama_lengkap FROM pesanan p 
                           JOIN users u ON p.user_id = u.id 
                           WHERE p.status = 'pending' AND DATE(p.tanggal_pesan) >= DATE_SUB(NOW(), INTERVAL 1 DAY)
                           ORDER BY p.tanggal_pesan DESC LIMIT 5";

// Ambil data pendapatan per bulan untuk tahun yang dipilih
$query_pendapatan = "SELECT 
                           MONTH(p.tanggal_pesan) AS bulan, 
                           SUM(p.total_harga) AS total_pendapatan
                         FROM pesanan p
                         WHERE p.status = 'selesai' AND YEAR(p.tanggal_pesan) = $selected_year
                         GROUP BY MONTH(p.tanggal_pesan)
                         ORDER BY MONTH(p.tanggal_pesan)";

$products_result = mysqli_query($conn, $query_products);
$admins_result = mysqli_query($conn, $query_admins);
$users_result = mysqli_query($conn, $query_users);
$new_orders_result = mysqli_query($conn, $query_new_orders);
$new_orders_detail_result = mysqli_query($conn, $query_new_orders_detail);
$pendapatan_result = mysqli_query($conn, $query_pendapatan);

$products_count = mysqli_fetch_assoc($products_result)['total_products'];
$admins_count = mysqli_fetch_assoc($admins_result)['total_admins'];  
$users_count = mysqli_fetch_assoc($users_result)['total_users'];
$new_orders_count = mysqli_fetch_assoc($new_orders_result)['new_orders'];

// Hitung total pendapatan dan siapkan data untuk chart
$total_pendapatan = 0;
$data_chart = array_fill(1, 12, 0); // Index 1-12 untuk bulan

// Proses data pendapatan
while ($row = mysqli_fetch_assoc($pendapatan_result)) {
    $total_pendapatan += $row['total_pendapatan'];
    $data_chart[$row['bulan']] = $row['total_pendapatan'];
}

// Konversi data chart ke format untuk JavaScript
$chart_values = array_values($data_chart); // Ambil nilai untuk chart
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Super Admin - Getuk Mbah Tambah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <!-- Tambahkan Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', sans-serif;
            background-color: #f8f9fa;
        }

        .sidebar {
            background-color: #198754;
            color: white;
            min-height: 100vh;
            padding: 20px 15px;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar h5 {
            font-weight: bold;
            margin-bottom: 30px;
        }

        .sidebar a {
            display: block;
            color: white;
            padding: 10px 15px;
            margin-bottom: 8px;
            border-radius: 5px;
            text-decoration: none;
            transition: all 0.3s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: #157347;
        }

        .sidebar .submenu a {
            font-size: 14px;
            padding-left: 30px;
            background-color: transparent;
        }

        .logout-btn {
            position: absolute;
            bottom: 20px;
            left: 15px;
            right: 15px;
        }

        .content {
            padding: 40px;
            min-height: 100vh;
            background-color: #f1f3f5;
            margin-left: 250px;
        }

       .card {
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: none;
            height: 100%;
        }

        .card-body {
            padding: 20px;
        }

        .card-title {
            font-weight: 600;
            color: #495057;
            margin-bottom: 10px;
            font-size: 0.8rem; /* Diperkecil dari 1rem */
        }

        .display-number {
            font-weight: bold;
            color: #0d6efd;
            font-size: 1.5rem; /* Diperkecil dari 2rem */
            margin-bottom: 15px;
        }

        .card-icon {
            font-size: 2rem; /* Diperkecil dari 2.5rem */
            margin-bottom: 15px;
        }

        .stats-card {
            text-align: center;
            transition: transform 0.2s ease-in-out;
            height: 220px;
        }

        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
        }

        .btn-detail {
            background-color: #f8f9fa;
            color: #6c757d;
            border: 1px solid #dee2e6;
            font-size: 0.75rem; /* Diperkecil dari 0.875rem */
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s;
        }

        .btn-detail:hover {
            background-color: #0d6efd;
            color: white;
            border-color: #0d6efd;
        }

        .text-success { color: #198754 !important; }
        .text-warning { color: #ffc107 !important; }
        .text-info { color: #0dcaf0 !important; }
        .text-primary { color: #007bff !important; }
        
        /* Style untuk chart container */
        .chart-container {
            position: relative;
            height: 350px;
            margin-top: 20px;
        }

        .chart-title {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }

        .chart-title h3 {
            margin: 0;
            font-size: 1.2rem;
            font-weight: 600;
            color: #495057;
        }

        /* Style untuk year selector */
        .year-selector {
            font-size: 0.875rem;
            padding: 6px 12px;
            border-radius: 20px;
            margin-left: 15px;
            border: none;
            background-color: #0d6efd;
            color: white;
            cursor: pointer;
            transition: all 0.3s;
        }

        .year-selector:hover {
            background-color: #0b5ed7;
            transform: translateY(-1px);
        }

        .year-selector:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.25);
        }

        .dropdown-menu {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .dropdown-item {
            padding: 8px 16px;
            font-size: 0.875rem;
            transition: all 0.2s;
        }

        .dropdown-item:hover {
            background-color: #f8f9fa;
        }

        .dropdown-item.active {
            background-color: #0d6efd;
            color: white;
        }

        /* Loading state */
        .loading {
            opacity: 0.6;
            pointer-events: none;
        }

        /* Notification Styles */
        .notification-bell {
            position: relative;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 50%;
            background-color: transparent;
            border: none;
            color: #495057;
            font-size: 1.5rem;
            transition: all 0.3s;
        }

        .notification-bell:hover {
            background-color: #f8f9fa;
            color: #0d6efd;
        }

        .notification-badge {
            position: absolute;
            top: 0;
            right: 0;
            background-color: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        .notification-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            width: 350px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1050;
            display: none;
        }

        .notification-dropdown.show {
            display: block;
        }

        .notification-header {
            padding: 15px 20px;
            background-color: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            font-weight: 600;
            color: #495057;
        }

        .notification-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f8f9fa;
            transition: all 0.2s;
            cursor: pointer;
        }

        .notification-item:hover {
            background-color: #f8f9fa;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item .time {
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 5px;
        }

        .notification-item .amount {
            font-weight: bold;
            color: #198754;
        }

        .notification-footer {
            padding: 15px 20px;
            text-align: center;
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
        }

        .notification-footer a {
            color: #0d6efd;
            text-decoration: none;
            font-weight: 500;
        }

        .notification-footer a:hover {
            text-decoration: underline;
        }

        .notification-container {
            position: relative;
        }

        .alert-new-order {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1060;
            max-width: 400px;
            display: none;
        }

        .alert-new-order.show {
            display: block;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Responsive untuk mobile */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: static;
                min-height: auto;
            }
            
            .content {
                margin-left: 0;
                padding: 20px;
            }

            .chart-container {
                height: 250px;
            }

            .chart-title {
                flex-direction: column;
                align-items: flex-start;
            }

            .year-selector {
                margin-left: 0;
                margin-top: 10px;
            }

            .notification-dropdown {
                width: 300px;
                right: -50px;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    <!-- Sidebar -->
    <div class="sidebar">
        <h5>Getuk Super Admin</h5>
        <a href="sadmin_home.php" class="active"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
        <a href="sadmin_produk.php"><i class="bi bi-box-seam me-2"></i>Produk</a>
        <a data-bs-toggle="collapse" href="#menuPesanan" role="button" aria-expanded="false" aria-controls="menuPesanan">
            <i class="bi bi-cart3 me-2"></i>Pesanan <i class="bi bi-chevron-down ms-1"></i>
        </a>
        <div class="collapse submenu" id="menuPesanan">
            <a href="sadmin_pesanan.php"><i class="bi bi-list-check me-2"></i>Semua Pesanan</a>
            <a href="sadmin_pesanan.php?status=pending"><i class="bi bi-clock me-2"></i>Pending</a>
            <a href="sadmin_pesanan.php?status=disetujui"><i class="bi bi-check-square me-2"></i>Disetujui</a>
            <a href="sadmin_pesanan.php?status=menunggu_verifikasi"><i class="bi bi-hourglass me-2"></i>Menunggu Verifikasi</a>
            <a href="sadmin_pesanan.php?status=diproses"><i class="bi bi-hourglass-split me-2"></i>Diproses</a>
            <a href="sadmin_pesanan.php?status=dikirim"><i class="bi bi-truck me-2"></i>Dikirim</a>
            <a href="sadmin_pesanan.php?status=selesai"><i class="bi bi-check-circle me-2"></i>Selesai</a>
            <a href="sadmin_pesanan.php?status=ditolak"><i class="bi bi-x-circle me-2"></i>Ditolak</a>
        </div>
        <a href="sadmin_pemasukan.php"><i class="bi bi-currency-dollar me-2"></i>Laporan Pemasukan</a>
        <a href="sadmin_user.php"><i class="bi bi-people me-2"></i>Kelola User</a>
        <a href="sadmin_admin.php"><i class="bi bi-shield-lock me-2"></i>Kelola Admin</a>
        <div class="logout-btn">
            <a href="sadmin_login.php" class="btn btn-danger w-100"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
        </div>
    </div>

    <!-- Alert untuk pesanan baru -->
    <div class="alert alert-success alert-dismissible fade alert-new-order" role="alert" id="newOrderAlert">
        <i class="bi bi-check-circle me-2"></i>
        <strong>Pesanan Baru!</strong> Ada <span id="newOrderCount"></span> pesanan baru yang masuk.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>

    <!-- Main content -->
    <main class="content">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Dashboard Super Admin</h1>
            <div class="d-flex align-items-center">
                <div class="text-muted me-3">
                    Selamat datang, <?= htmlspecialchars($admin_email) ?> (<?= ucfirst($admin_role) ?>)
                </div>
                
                <!-- Notification Bell -->
                <div class="notification-container">
                    <button class="notification-bell" id="notificationBell" onclick="toggleNotifications()">
                        <i class="bi bi-bell"></i>
                        <?php if ($new_orders_count > 0): ?>
                            <span class="notification-badge" id="notificationBadge"><?= $new_orders_count ?></span>
                        <?php endif; ?>
                    </button>
                    
                    <!-- Notification Dropdown -->
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <i class="bi bi-bell me-2"></i>Notifikasi Pesanan
                        </div>
                        <div id="notificationList">
                            <?php if ($new_orders_count > 0): ?>
                                <?php while ($order = mysqli_fetch_assoc($new_orders_detail_result)): ?>
                                    <div class="notification-item" onclick="window.location.href='sadmin_detail_pesanan.php?order_id=<?= $order['id'] ?>'">
                                        <div>
                                            <i class="bi bi-cart-plus text-success me-2"></i>
                                            <strong><?= htmlspecialchars($order['nama_lengkap']) ?></strong> memesan
                                        </div>
                                        <div class="amount">Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></div>
                                        <div class="time"><?= date('d M Y, H:i', strtotime($order['tanggal_pesan'])) ?></div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="notification-item text-center text-muted">
                                    <i class="bi bi-inbox me-2"></i>Tidak ada pesanan baru
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="notification-footer">
                            <a href="sadmin_pesanan.php?status=pending">Lihat Semua Pesanan</a>
                        </div>
                    </div>
                </div>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
                </ol>
            </nav>
        </div>

        <!-- Kartu statistik dalam satu baris dengan 4 kolom -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stats-card">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <i class="bi bi-box-seam card-icon text-primary"></i>
                            <h5 class="card-title">Total Produk</h5>
                            <p class="display-number"><?= $products_count ?></p>
                        </div>
                        <a href="sadmin_produk.php" class="btn btn-detail">
                            <i class="bi bi-eye me-1"></i>Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stats-card">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <i class="bi bi-currency-dollar card-icon text-success"></i>
                            <h5 class="card-title">Total Pemasukan (<?= $selected_year ?>)</h5>
                            <p class="display-number text-success">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></p>
                        </div>
                        <a href="sadmin_pemasukan.php" class="btn btn-detail">
                            <i class="bi bi-eye me-1"></i>Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stats-card">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <i class="bi bi-shield-lock me-2 card-icon text-purple "></i>
                            <h5 class="card-title">Total Admin</h5>
                            <p class="display-number text-purple"><?= $admins_count ?></p>
                        </div>
                        <a href="sadmin_admin.php" class="btn btn-detail">
                            <i class="bi bi-eye me-1"></i>Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stats-card">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <div>
                            <i class="bi bi-people card-icon text-info"></i>
                            <h5 class="card-title">Total Pengguna</h5>
                            <p class="display-number text-info"><?= $users_count ?></p>
                        </div>
                        <a href="sadmin_user.php" class="btn btn-detail">
                            <i class="bi bi-eye me-1"></i>Lihat Detail
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart Pendapatan per Bulan -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="chart-title">
                    <i class="bi bi-bar-chart me-2 text-primary"></i>
                    <h3>Grafik Pendapatan per Tahun</h3>
                    
                    <!-- Dropdown untuk memilih tahun -->
                    <div class="dropdown">
                        <button class="btn btn-primary dropdown-toggle year-selector" type="button" id="yearDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-calendar me-1"></i><?= $selected_year ?>
                        </button>
                        <ul class="dropdown-menu" aria-labelledby="yearDropdown">
                            <?php for ($year = 2020; $year <= 2030; $year++): ?>
                                <li>
                                    <a class="dropdown-item <?= $year == $selected_year ? 'active' : '' ?>" 
                                       href="?year=<?= $year ?>"
                                       onclick="showLoading()">
                                        <?= $year ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </div>
                </div>

                <!-- Container Chart -->
                <div class="chart-container">
                    <canvas id="pendapatanChart"></canvas>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Data dari PHP
    const chartValues = <?= json_encode($chart_values) ?>;
    const selectedYear = <?= $selected_year ?>;
    const currentNewOrdersCount = <?= $new_orders_count ?>;
    let lastOrderCount = currentNewOrdersCount;

    // Nama bulan dalam bahasa Indonesia
    const namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    // Fungsi untuk format rupiah
    function formatRupiah(angka) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0
        }).format(angka);
    }

    // Fungsi untuk menampilkan loading state
    function showLoading() {
        const chartContainer = document.querySelector('.chart-container');
        const yearSelector = document.querySelector('.year-selector');
        
        // Tambahkan loading state
        chartContainer.classList.add('loading');
        yearSelector.disabled = true;
        yearSelector.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i>Loading...';
        
        // Reset setelah delay (untuk UX yang lebih baik)
        setTimeout(() => {
            chartContainer.classList.remove('loading');
        }, 500);
    }

    // Fungsi untuk toggle notifikasi
    function toggleNotifications() {
        const dropdown = document.getElementById('notificationDropdown');
        dropdown.classList.toggle('show');
    }

    // Tutup dropdown jika klik di luar
    document.addEventListener('click', function(event) {
        const notificationContainer = document.querySelector('.notification-container');
        const dropdown = document.getElementById('notificationDropdown');
        
        if (!notificationContainer.contains(event.target)) {
            dropdown.classList.remove('show');
        }
    });

    // Fungsi untuk mengecek pesanan baru
    function checkNewOrders() {
        fetch('check_new_orders.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const newCount = data.new_orders_count;
                    const badge = document.getElementById('notificationBadge');
                    
                    // Jika ada pesanan baru
                    if (newCount > lastOrderCount) {
                        // Update badge
                        if (badge) {
                            badge.textContent = newCount;
                        } else if (newCount > 0) {
                            // Buat badge baru jika belum ada
                            const bell = document.getElementById('notificationBell');
                            const newBadge = document.createElement('span');
                            newBadge.className = 'notification-badge';
                            newBadge.id = 'notificationBadge';
                            newBadge.textContent = newCount;
                            bell.appendChild(newBadge);
                        }
                        
                        // Tampilkan alert
                        const alert = document.getElementById('newOrderAlert');
                        const countSpan = document.getElementById('newOrderCount');
                        countSpan.textContent = newCount;
                        alert.classList.add('show');
                        
                        // Auto hide alert setelah 5 detik
                        setTimeout(() => {
                            alert.classList.remove('show');
                        }, 5000);
                        
                        // Update notification list
                        updateNotificationList();
                        
                        // Play notification sound (optional)
                        playNotificationSound();
                    }
                    
                    lastOrderCount = newCount;
                    
                    // Update atau hapus badge
                    if (badge) {
                        if (newCount > 0) {
                            badge.textContent = newCount;
                        } else {
                            badge.remove();
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Error checking new orders:', error);
            });
    }

    // Fungsi untuk update notification list
    function updateNotificationList() {
        fetch('get_notifications.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const notificationList = document.getElementById('notificationList');
                    
                    if (data.notifications.length > 0) {
                        notificationList.innerHTML = '';
                        
                        data.notifications.forEach(notification => {
                            const item = document.createElement('div');
                            item.className = 'notification-item';
                            item.onclick = () => window.location.href = `sadmin_pesanan.php?id=${notification.id}`;
                            
                            item.innerHTML = `
                                <div>
                                    <i class="bi bi-cart-plus text-success me-2"></i>
                                    <strong>${notification.nama_lengkap}</strong> memesan
                                </div>
                                <div class="amount">Rp ${formatRupiah(notification.total_harga)}</div>
                                <div class="time">${formatTime(notification.tanggal_pesan)}</div>
                            `;
                            
                            notificationList.appendChild(item);
                        });
                    } else {
                        notificationList.innerHTML = `
                            <div class="notification-item text-center text-muted">
                                <i class="bi bi-inbox me-2"></i>Tidak ada pesanan baru
                            </div>
                        `;
                    }
                }
            })
            .catch(error => {
                console.error('Error updating notifications:', error);
            });
    }

    // Fungsi untuk format waktu
    function formatTime(dateString) {
        const date = new Date(dateString);
        const options = {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        return date.toLocaleDateString('id-ID', options);
    }

    // Fungsi untuk memainkan suara notifikasi
    function playNotificationSound() {
        // Buat audio context untuk suara notifikasi
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        
        // Buat oscillator untuk suara ding
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();
        
        // Hubungkan oscillator ke gain node ke destination
        oscillator.connect(gainNode);
        gainNode.connect(audioContext.destination);
        
        // Set frekuensi dan type
        oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
        oscillator.type = 'sine';
        
        // Set volume
        gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
        gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);
        
        // Mainkan suara
        oscillator.start(audioContext.currentTime);
        oscillator.stop(audioContext.currentTime + 0.5);
    }

    // Fungsi untuk menampilkan desktop notification
    function showDesktopNotification(message) {
        // Cek apakah browser mendukung notifikasi
        if ('Notification' in window) {
            // Cek permission
            if (Notification.permission === 'granted') {
                new Notification('Getuk Mbah Tambah - Pesanan Baru', {
                    body: message,
                    icon: 'favicon.ico',
                    tag: 'new-order'
                });
            } else if (Notification.permission !== 'denied') {
                Notification.requestPermission().then(permission => {
                    if (permission === 'granted') {
                        new Notification('Getuk Mbah Tambah - Pesanan Baru', {
                            body: message,
                            icon: 'favicon.ico',
                            tag: 'new-order'
                        });
                    }
                });
            }
        }
    }

// Inisialisasi chart
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('pendapatanChart').getContext('2d');
    
    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: namaBulan,
            datasets: [{
                label: `Pendapatan ${selectedYear}`,
                data: chartValues,
                backgroundColor: 'transparent',
                borderColor: function(context) {
                    const chart = context.chart;
                    const {ctx, chartArea} = chart;
                    if (!chartArea) return null;
                    
                    const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                    gradient.addColorStop(0, 'rgba(127, 234, 51, 1)');    // Purple
                    gradient.addColorStop(0.5, 'rgba(149, 246, 59, 1)');  // Blue
                    gradient.addColorStop(1, 'rgba(34, 197, 94, 1)');     // Green
                    return gradient;
                },
                borderWidth: 3,
                fill: false,
                tension: 0.1,
                pointRadius: 0,
                pointHoverRadius: 6,
                pointHoverBackgroundColor: 'rgba(182, 234, 51, 1)',
                pointHoverBorderColor: '#fff',
                pointHoverBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            onHover: (event, activeElements) => {
                event.native.target.style.cursor = activeElements.length > 0 ? 'pointer' : 'default';
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    enabled: true,
                    mode: 'index',
                    intersect: false,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: 'rgba(147, 51, 234, 1)',
                    borderWidth: 1,
                    cornerRadius: 8,
                    displayColors: false,
                    callbacks: {
                        title: function(context) {
                            return `Bulan ${context[0].label}`;
                        },
                        label: function(context) {
                            return `Pendapatan: ${formatRupiah(context.parsed.y)}`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return formatRupiah(value);
                        }
                    },
                    grid: {
                        color: 'rgba(0,0,0,0.05)',
                        lineWidth: 1
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            animation: {
                duration: 1000,
                easing: 'easeInOutQuart'
            }
        }
    });

    // Update chart ketika data berubah
    window.updateChart = function(newData, newYear) {
        chart.data.datasets[0].data = newData;
        chart.data.datasets[0].label = `Pendapatan ${newYear}`;
        chart.update();
    };
});

    // Auto-refresh untuk mengecek pesanan baru setiap 30 detik
    setInterval(checkNewOrders, 30000);

    // Cek pesanan baru saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function() {
        // Request permission untuk desktop notification
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission();
        }
        
        // Cek pesanan baru pertama kali
        setTimeout(checkNewOrders, 2000);
    });

    // Fungsi untuk refresh data dashboard
    function refreshDashboard() {
        window.location.reload();
    }

    // Keyboard shortcut untuk refresh (Ctrl+R atau F5)
    document.addEventListener('keydown', function(event) {
        if ((event.ctrlKey && event.key === 'r') || event.key === 'F5') {
            event.preventDefault();
            refreshDashboard();
        }
    });
</script>

</body>
</html>