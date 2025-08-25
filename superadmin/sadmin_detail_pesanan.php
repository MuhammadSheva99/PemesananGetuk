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
// Ambil ID Pesanan dari URL
$order_id = isset($_GET['order_id']) ? $_GET['order_id'] : null;
if (!$order_id) {
    die('Pesanan tidak ditemukan.');
}

// Ambil data pesanan header
$query = "SELECT pesanan.*, pesanan.jam_pengiriman, users.nama_lengkap as nama_customer, users.no_hp,
          pesanan.status_perubahan_jadwal
          FROM pesanan 
          LEFT JOIN users ON pesanan.user_id = users.id 
          WHERE pesanan.id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $order_id);
mysqli_stmt_execute($stmt);
$order_result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($order_result);

if (!$order) {
    die('Pesanan tidak ditemukan.');
}
mysqli_stmt_close($stmt);

// Ambil detail produk pesanan
$detail_query = "SELECT pd.*, p.gambar, p.nama_produk
    FROM pesanan_detail pd
    LEFT JOIN produk p ON pd.produk_id = p.id
    WHERE pd.pesanan_id = ?
    ORDER BY pd.id
";
$detail_stmt = mysqli_prepare($conn, $detail_query);
mysqli_stmt_bind_param($detail_stmt, 'i', $order_id);
mysqli_stmt_execute($detail_stmt);
$detail_result = mysqli_stmt_get_result($detail_stmt);
$order_details = mysqli_fetch_all($detail_result, MYSQLI_ASSOC);
mysqli_stmt_close($detail_stmt);


// Hitung total qty dan harga untuk verifikasi
$total_qty = 0;
$total_harga = 0;
foreach ($order_details as $detail) {
    $total_qty += $detail['jumlah'];
    $total_harga += $detail['subtotal'];
}

// Cek apakah ada permintaan perubahan jadwal
// Cek apakah ada permintaan perubahan jadwal yang BELUM DIPROSES
$has_schedule_change = (!empty($order['tanggal_pengiriman_baru']) || !empty($order['jam_pengiriman_baru'])) 
                      && (empty($order['status_perubahan_jadwal']) || $order['status_perubahan_jadwal'] === 'pending');
$is_schedule_change_valid = true;

// Validasi H-1 jika ada perubahan jadwal
if ($has_schedule_change && !empty($order['tanggal_pengiriman_baru'])) {
    $new_delivery_date = new DateTime($order['tanggal_pengiriman_baru']);
    $tomorrow = new DateTime();
    $tomorrow->add(new DateInterval('P1D'));
    
    if ($new_delivery_date < $tomorrow) {
        $is_schedule_change_valid = false;
    }
}

$query = "SELECT p.*, u.nama_lengkap, u.email, u.no_hp 
          FROM pesanan p 
          JOIN users u ON p.user_id = u.id 
          WHERE p.id = ?";

$query = "SELECT p.id, p.user_id, p.total_qty, p.total_harga, p.ongkir, 
                 p.metode_pengantaran, p.kota_tujuan, p.kecamatan_tujuan, 
                 p.alamat_pengiriman, p.no_hp, p.tanggal_pesan, p.tanggal_pengiriman, 
                 p.jam_pengiriman, p.tanggal_pengiriman_baru, p.jam_pengiriman_baru, 
                 p.status_perubahan_jadwal, p.alasan_penolakan_jadwal, p.bukti_transfer, 
                 p.catatan_customer, p.catatan_admin, p.alasan_penolakan, p.status,
                 p.alasan_pembatalan, p.tanggal_pembatalan,
                 u.nama_lengkap, u.email, u.no_hp as user_phone
          FROM pesanan p 
          JOIN users u ON p.user_id = u.id 
          WHERE p.id = ?";

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Detail Pesanan - Getuk Super Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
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
      width: 240px;
      min-height: 100vh;
      position: fixed;
      padding: 20px 15px;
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

    /* Main Content with Fixed Sidebar */
    .main-wrapper {
      margin-left: 250px;
      width: calc(100% - 250px);
      min-height: 100vh;
    }

    .content {
      padding: 30px;
      background-color: #f1f3f5;
      min-height: 100vh;
    }

    /* Mobile Menu Toggle */
    .mobile-menu-toggle {
      display: none;
      position: fixed;
      top: 15px;
      left: 15px;
      z-index: 1001;
      background-color: #0d6efd;
      color: white;
      border: none;
      padding: 10px;
      border-radius: 5px;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      .sidebar {
        transform: translateX(-100%);
        transition: transform 0.3s ease;
      }
      
      .sidebar.show {
        transform: translateX(0);
      }
      
      .main-wrapper {
        margin-left: 0;
        width: 100%;
      }
      
      .mobile-menu-toggle {
        display: block;
      }
      
      .content {
        padding: 60px 15px 30px 15px;
      }
    }

    /* Page Header */
    .page-header {
      background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
      border-radius: 12px;
      padding: 25px 30px;
      margin-bottom: 30px;
      border: 1px solid #dee2e6;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }

    .page-header h1 {
      margin: 0;
      color: #2c3e50;
      font-weight: 700;
    }

    .breadcrumb {
      background-color: transparent;
      padding: 0;
      margin: 0;
    }

    .breadcrumb-item a {
      color: #0d6efd;
      text-decoration: none;
    }

    .breadcrumb-item a:hover {
      text-decoration: underline;
    }

    /* Rest of your existing styles */
    .order-detail-card {
      background-color: #ffffff;
      border-radius: 12px;
      padding: 30px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
      border: none;
      margin-bottom: 30px;
    }

    .order-detail-title {
      border-bottom: 2px solid #0d6efd;
      padding-bottom: 15px;
      margin-bottom: 25px;
    }

    .order-detail-title h3 {
      color: #0d6efd;
      font-weight: 700;
      margin: 0;
    }

    .order-detail-card h5 {
      margin-bottom: 20px;
      border-bottom: 1px solid #dee2e6;
      padding-bottom: 8px;
      color: #495057;
      font-weight: 600;
    }

    .table {
      background-color: white;
    }

    .table th {
      font-weight: 600;
      background-color: #f8f9fa;
      border-top: none;
    }

    .table th, .table td {
      vertical-align: middle;
      padding: 15px 12px;
    }

    .status-badge {
      padding: 8px 15px;
      border-radius: 25px;
      font-size: 14px;
      font-weight: 600;
      display: inline-block;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .status-pending {
      background: linear-gradient(45deg, #fff3cd, #ffeaa7);
      color: #664d03;
      border: 1px solid #ffc107;
    }

    .status-disetujui {
      background: linear-gradient(45deg, #d4edda, #b8e6c1);
      color: #155724;
      border: 1px solid #28a745;
    }

    .status-menunggu_verifikasi {
      background: linear-gradient(45deg, #fce4e1, #f5c6cb);
      color: #721c24;
      border: 1px solid #dc3545;
    }

    .status-diproses {
      background: linear-gradient(45deg, #cfe2ff, #b3d7ff);
      color: #084298;
      border: 1px solid #0d6efd;
    }

    .status-dikirim {
      background: linear-gradient(45deg, #d1e0ff, #a8c8ff);
      color: #002060;
      border: 1px solid #0056b3;
    }

    .status-selesai {
      background: linear-gradient(45deg, #d1e7dd, #b8e6c1);
      color: #0a3622;
      border: 1px solid #198754;
    }

    .status-ditolak {
      background: linear-gradient(45deg, #f8d7da, #f5c6cb);
      color: #58151c;
      border: 1px solid #dc3545;
    }

    .img-fluid {
      border: 1px solid #dee2e6;
    }

    .alert {
      border-radius: 8px;
      border: none;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .alasan-penolakan {
      background-color: #f8f9fa;
      border: 1px solid #dee2e6;
      border-radius: 8px;
      padding: 15px;
      margin-top: 10px;
    }

    #alasan-container {
      display: none;
    }
    
    .alasan-pembatalan {
      background-color: #fff3cd;
      border: 1px solid #ffeaa7;
      border-radius: 8px;
      padding: 15px;
    }

    .alasan-pembatalan strong {
      color: #856404;
    }

    .alasan-pembatalan p {
      color: #664d03;
      background-color: #fff;
      padding: 10px;
      border-radius: 4px;
      border-left: 4px solid #ffc107;
    }

    .status-badge.status-dibatalkan {
      background-color: #dc3545;
      color: white;
      padding: 8px 12px;
      border-radius: 20px;
      font-size: 0.9rem;
      font-weight: 500;
    }

    .product-image {
      width: 60px;
      height: 60px;
      object-fit: cover;
      border-radius: 8px;
      border: 2px solid #dee2e6;
    }

    .product-table {
      background-color: #ffffff;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
      border: 1px solid #dee2e6;
    }

    .summary-card {
      background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
      border-radius: 12px;
      padding: 25px;
      border: 1px solid #dee2e6;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }

    .info-section {
      background-color: #fff;
      border-radius: 12px;
      padding: 25px;
      margin-bottom: 20px;
      border: 1px solid #dee2e6;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }

    .info-section h5 {
      color: #0d6efd;
      font-weight: 600;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid #e9ecef;
    }

    /* Tambahkan di bagian CSS */
    .status-needs-reason {
        border-left: 4px solid #ffc107;
        background-color: #fff3cd;
    }
    .schedule-change-card {
      background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
      border: 2px solid #ffc107;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 20px;
      position: relative;
      overflow: hidden;
    }

    .schedule-change-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: linear-gradient(90deg, #ffc107, #ff9800);
    }

    .schedule-change-invalid {
      background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
      border: 2px solid #dc3545;
    }

    .schedule-change-invalid::before {
      background: linear-gradient(90deg, #dc3545, #c82333);
    }

    .schedule-compare {
      background-color: rgba(255, 255, 255, 0.8);
      border-radius: 8px;
      padding: 15px;
      margin: 10px 0;
    }

    .schedule-actions {
      display: flex;
      gap: 10px;
      margin-top: 15px;
    }

    .btn-approve {
      background: linear-gradient(135deg, #28a745, #20c997);
      border: none;
      color: white;
      transition: all 0.3s ease;
      font-weight: 600;
    }

    .btn-approve:hover {
      background: linear-gradient(135deg, #218838, #1ea37f);
      transform: translateY(-2px);
      color: white;
      box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
    }

    .btn-reject {
      background: linear-gradient(135deg, #dc3545, #e74c3c);
      border: none;
      color: white;
      transition: all 0.3s ease;
      font-weight: 600;
    }

    .btn-reject:hover {
      background: linear-gradient(135deg, #c82333, #c0392b);
      transform: translateY(-2px);
      color: white;
      box-shadow: 0 4px 15px rgba(220, 53, 69, 0.4);
    }

    .pulse {
      animation: pulse 2s infinite;
    }

    @keyframes pulse {
      0% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.7); }
      70% { box-shadow: 0 0 0 10px rgba(255, 193, 7, 0); }
      100% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0); }
    }

    /* Button Styles */
    .btn-primary {
      background: linear-gradient(45deg, #0d6efd, #0b5ed7);
      border: none;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .btn-primary:hover {
      background: linear-gradient(45deg, #0b5ed7, #0a58ca);
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(13, 110, 253, 0.4);
    }

    .btn-secondary {
      background: linear-gradient(45deg, #6c757d, #5a6268);
      border: none;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .btn-secondary:hover {
      background: linear-gradient(45deg, #5a6268, #545b62);
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(108, 117, 125, 0.4);
    }

    .btn-outline-primary {
      border: 2px solid #0d6efd;
      color: #0d6efd;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .btn-outline-primary:hover {
      background: linear-gradient(45deg, #0d6efd, #0b5ed7);
      border-color: #0d6efd;
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(13, 110, 253, 0.4);
    }
  </style>
</head>
<body>
  <!-- Mobile menu toggle -->
  <button class="mobile-menu-toggle d-md-none" id="mobile-menu-toggle">
    <i class="bi bi-list"></i>
  </button>

  <div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar">
      <h5>Getuk Super Admin</h5>
      <a href="sadmin_home.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
      <a href="sadmin_produk.php"><i class="bi bi-box-seam me-2"></i>Produk</a>
      <a data-bs-toggle="collapse" href="#menuPesanan" role="button" aria-expanded="true" aria-controls="menuPesanan" class="active">
        <i class="bi bi-cart3 me-2"></i>Pesanan <i class="bi bi-chevron-down ms-1"></i>
      </a>
      <div class="collapse show submenu" id="menuPesanan">
        <a href="sadmin_pesanan.php" class="<?= empty($status) ? 'fw-bold' : '' ?>"><i class="bi bi-list-check me-2"></i>Semua Pesanan</a>
        <a href="sadmin_pesanan.php?status=pending" class="<?= $status == 'pending' ? 'fw-bold' : '' ?>"><i class="bi bi-clock me-2"></i>Pending</a>
        <a href="sadmin_pesanan.php?status=disetujui" class="<?= $status == 'disetujui' ? 'fw-bold' : '' ?>"><i class="bi bi-check-circle me-2"></i>Disetujui</a>
        <a href="sadmin_pesanan.php?status=menunggu_verifikasi" class="<?= $status == 'menunggu_verifikasi' ? 'fw-bold' : '' ?>"><i class="bi bi-hourglass-split me-2"></i>Menunggu Verifikasi</a>
        <a href="sadmin_pesanan.php?status=diproses" class="<?= $status == 'diproses' ? 'fw-bold' : '' ?>"><i class="bi bi-gear me-2"></i>Diproses</a>
        <a href="sadmin_pesanan.php?status=dikirim" class="<?= $status == 'dikirim' ? 'fw-bold' : '' ?>"><i class="bi bi-truck me-2"></i>Dikirim</a>
        <a href="sadmin_pesanan.php?status=selesai" class="<?= $status == 'selesai' ? 'fw-bold' : '' ?>"><i class="bi bi-check-circle-fill me-2"></i>Selesai</a>
        <a href="sadmin_pesanan.php?status=ditolak" class="<?= $status == 'ditolak' ? 'fw-bold' : '' ?>"><i class="bi bi-x-circle me-2"></i>Ditolak</a>
        <a href="sadmin_pesanan.php?status=dibatalkan" class="<?= $status == 'dibatalkan' ? 'fw-bold' : '' ?>"><i class="bi bi-x-circle me-2"></i>Dibatalkan</a>
      </div>
      <a href="sadmin_pemasukan.php"><i class="bi bi-currency-dollar me-2"></i>Laporan Pemasukan</a>  
      <a href="sadmin_user.php"><i class="bi bi-people me-2"></i>Kelola User</a>
      <div class="logout-btn">
        <a href="sadmin_login.php" class="btn btn-danger w-100"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
      </div>
    </div>

    <!-- Main content -->
    <main class="main-wrapper">
      <div class="content">
        <!-- Page Header -->
        <div class="page-header">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <h1><i class="bi bi-file-text me-3"></i>Detail Pesanan</h1>
              <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                  <li class="breadcrumb-item"><a href="sadmin_home.php">Home</a></li>
                  <li class="breadcrumb-item"><a href="sadmin_pesanan.php">Pesanan</a></li>
                  <li class="breadcrumb-item active" aria-current="page">Detail Pesanan</li>
                </ol>
              </nav>
            </div>
          </div>
        </div>

        <!-- Alert untuk feedback -->
        <div id="alert-container"></div>

        <div class="order-detail-card">
          <div class="order-detail-title">
            <h3><i class="bi bi-shop me-2"></i>Getuk Mbah Tambah</h3>
            <p class="text-muted mb-0">Pesanan #<?= htmlspecialchars($order['no_pesanan']) ?></p>
          </div>

          <!-- Permintaan Perubahan Jadwal -->
          <?php if ($has_schedule_change): ?>
          <div class="schedule-change-card <?= !$is_schedule_change_valid ? 'schedule-change-invalid' : '' ?> <?= $is_schedule_change_valid ? 'pulse' : '' ?>">
            <div class="d-flex align-items-center mb-3">
              <i class="bi bi-<?= $is_schedule_change_valid ? 'calendar-event' : 'exclamation-triangle' ?> fs-4 me-3 <?= $is_schedule_change_valid ? 'text-warning' : 'text-danger' ?>"></i>
              <div>
                <h5 class="mb-1 <?= $is_schedule_change_valid ? 'text-warning' : 'text-danger' ?>">
                  <?= $is_schedule_change_valid ? 'Permintaan Perubahan Jadwal Pengiriman' : 'Permintaan Perubahan Jadwal Tidak Valid' ?>
                </h5>
                <p class="mb-0 <?= $is_schedule_change_valid ? 'text-dark' : 'text-danger' ?>">
                  <?= $is_schedule_change_valid ? 'Customer meminta perubahan jadwal pengiriman' : 'Tanggal yang diminta terlalu dekat (H-1)' ?>
                </p>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6">
                <div class="schedule-compare">
                  <h6><i class="bi bi-calendar-check me-2"></i>Jadwal Saat Ini</h6>
                  <div class="mb-2">
                    <strong>Tanggal:</strong> 
                    <?php 
                    if (!empty($order['tanggal_pengiriman'])) {
                        echo date('d-m-Y', strtotime($order['tanggal_pengiriman']));
                    } else {
                        echo 'Belum ditentukan';
                    }
                    ?>
                  </div>
                  <div>
                    <strong>Jam:</strong> 
                    <?php 
                    if (!empty($order['jam_pengiriman'])) {
                        echo date('H:i', strtotime($order['jam_pengiriman']));
                    } else {
                        echo 'Belum ditentukan';
                    }
                    ?>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="schedule-compare">
                  <h6><i class="bi bi-calendar-plus me-2"></i>Jadwal yang Diminta</h6>
                  <div class="mb-2">
                    <strong>Tanggal:</strong> 
                    <?php 
                    if (!empty($order['tanggal_pengiriman_baru'])) {
                        echo date('d-m-Y', strtotime($order['tanggal_pengiriman_baru']));
                    } else {
                        echo '<span class="text-muted">Tidak ada perubahan</span>';
                    }
                    ?>
                  </div>
                  <div>
                    <strong>Jam:</strong> 
                    <?php 
                    if (!empty($order['jam_pengiriman_baru'])) {
                        echo date('H:i', strtotime($order['jam_pengiriman_baru']));
                    } else {
                        echo '<span class="text-muted">Tidak ada perubahan</span>';
                    }
                    ?>
                  </div>
                </div>
              </div>
            </div>

          <?php if ($is_schedule_change_valid && 
           $order['status'] !== 'selesai' && 
           $order['status'] !== 'ditolak' &&
           (empty($order['status_perubahan_jadwal']) || $order['status_perubahan_jadwal'] === 'pending')): ?>
              <div class="schedule-actions">
                  <button class="btn btn-approve px-4" id="btn-approve-schedule">
                      <i class="bi bi-check-circle me-2"></i>Setujui Perubahan
                  </button>
                  <button class="btn btn-reject px-4" id="btn-reject-schedule">
                      <i class="bi bi-x-circle me-2"></i>Tolak Perubahan
                  </button>
              </div>
              <?php else: ?>
              <div class="schedule-actions">
                  <button class="btn btn-reject px-4" id="btn-reject-schedule">
                      <i class="bi bi-x-circle me-2"></i>Tolak Perubahan (H-1)
                  </button>
              </div>
              <?php endif; ?>
          </div>
          <?php endif; ?>

          <div class="row">
            <!-- Informasi Pesanan -->
            <div class="col-md-6">
              <div class="info-section">
                <h5><i class="bi bi-info-circle me-2"></i>Informasi Pesanan</h5>
                <div class="row mb-2">
                  <div class="col-sm-5"><strong>ID Pesanan:</strong></div>
                  <div class="col-sm-7">#<?= $order['id'] ?></div>
                </div>
                <div class="row mb-2">
                  <div class="col-sm-5"><strong>No. Pesanan:</strong></div>
                  <div class="col-sm-7"><?= htmlspecialchars($order['no_pesanan']) ?></div>
                </div>
                <div class="row mb-2">
                  <div class="col-sm-5"><strong>Customer:</strong></div>
                  <div class="col-sm-7"><?= !empty($order['nama_customer']) ? htmlspecialchars($order['nama_customer']) : 'User ID: ' . $order['user_id'] ?></div>
                </div>
                <div class="row mb-2">
                  <div class="col-sm-5"><strong>Telepon:</strong></div>
                  <div class="col-sm-7"><?= htmlspecialchars($order['no_hp'] ?? '-') ?></div>
                </div>
                <div class="row mb-2">
                  <div class="col-sm-5"><strong>Tanggal Pesan:</strong></div>
                  <div class="col-sm-7">
                    <?php 
                    if (isset($order['tanggal_pesan']) && !empty($order['tanggal_pesan'])) {
                        echo date('d-m-Y H:i', strtotime($order['tanggal_pesan']));
                    } else {
                        echo 'Tidak tersedia';
                    }
                    ?>
                  </div>
                </div>
                <div class="row mb-2">
                  <div class="col-sm-5"><strong>Tanggal Kirim:</strong></div>
                  <div class="col-sm-7">
                    <?php 
                    if (isset($order['tanggal_pengiriman']) && !empty($order['tanggal_pengiriman'])) {
                        echo date('d-m-Y', strtotime($order['tanggal_pengiriman']));
                        
                        // Tampilkan jam jika tersedia
                        if (isset($order['jam_pengiriman']) && !empty($order['jam_pengiriman'])) {
                            echo ' ' . date('H:i', strtotime($order['jam_pengiriman']));
                        }
                    } else {
                        echo 'Belum ditentukan';
                    }
                    ?>
                  </div>
                </div>
              </div>
            </div>

<!-- Informasi Pengiriman -->
<div class="col-md-6">
  <div class="info-section">
    <h5><i class="bi bi-truck me-2"></i>Informasi Pengiriman</h5>
    <div class="row">
      <div class="col-sm-5"><strong>Metode:</strong></div>
      <div class="col-sm-7">
        <span class="badge bg-<?= $order['metode_pengantaran'] == 'antar' ? 'primary' : 'secondary' ?>">
          <?= $order['metode_pengantaran'] == 'antar' ? 'Diantar' : 'Ambil Sendiri' ?>
        </span>
      </div>
    </div>
    
    <?php if ($order['metode_pengantaran'] == 'antar'): ?>
      <div class="row">
        <div class="col-sm-5"><strong>Kota Tujuan:</strong></div>
        <div class="col-sm-7"><?= htmlspecialchars($order['kota_tujuan'] ?? '-') ?></div>
      </div>
      <div class="row">
        <div class="col-sm-5"><strong>Ongkir:</strong></div>
        <div class="col-sm-7">Rp <?= number_format($order['ongkir'], 0, ',', '.') ?></div>
      </div>
      <div class="row">
        <div class="col-sm-5"><strong>Alamat Pengiriman:</strong></div>
        <div class="col-sm-7"><?= htmlspecialchars($order['alamat_pengiriman']) ?></div>
      </div>
    <?php else: ?>
      <!-- Alamat Pickup untuk Ambil Sendiri -->
<div class="row">
        <div class="col-sm-5"><strong>Alamat:</strong></div>
        <div class="col-sm-7">
          Jl. HOS. Cokroaminoto No 80A, Mlatinorowito, Kecamatan Kota, Kabupaten Kudus<br>
        </div>
      </div>
      <?php if (!empty($order['alamat_pengiriman'])): ?>
      <div class="row">
        <div class="col-sm-5"><strong>Alamat Customer:</strong></div>
        <div class="col-sm-7"><?= htmlspecialchars($order['alamat_pengiriman']) ?></div>
      </div>
      <?php endif; ?>
    <?php endif; ?>
    
    <?php if (!empty($order['catatan_customer'])): ?>
    <div class="row">
      <div class="col-sm-5"><strong>Catatan:</strong></div>
      <div class="col-sm-7"><?= htmlspecialchars($order['catatan_customer']) ?></div>
    </div>
    <?php endif; ?>
  </div>
</div>

         <!-- Status Management -->
          <div class="row mb-4">
            <div class="col-12">
              <div class="info-section">
                <h5><i class="bi bi-gear me-2"></i>Status Pesanan</h5>
                <div class="row align-items-center">
                  <div class="col-md-4">
                    <select class="form-select" id="status-pesanan">
                      <option value="pending" <?= $order['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                      <option value="disetujui" <?= $order['status'] == 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                      <option value="menunggu_verifikasi" <?= $order['status'] == 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                      <option value="diproses" <?= $order['status'] == 'diproses' ? 'selected' : '' ?>>Diproses</option>
                      <option value="dikirim" <?= $order['status'] == 'dikirim' ? 'selected' : '' ?>>Dikirim</option>
                      <option value="selesai" <?= $order['status'] == 'selesai' ? 'selected' : '' ?>>Selesai</option>
                      <option value="ditolak" <?= $order['status'] == 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                      <option value="dibatalkan" <?= $order['status'] == 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <span id="status-display" class="status-badge status-<?= strtolower($order['status']) ?>">
                      <?php 
                      $status_labels = [
                        'pending' => 'Pending',
                        'disetujui' => 'Disetujui',
                        'menunggu_verifikasi' => 'Menunggu Verifikasi',
                        'diproses' => 'Diproses',
                        'dikirim' => 'Dikirim',
                        'selesai' => 'Selesai',
                        'ditolak' => 'Ditolak',
                        'dibatalkan' => 'Dibatalkan'
                      ];
                      echo $status_labels[$order['status']] ?? ucfirst($order['status']);
                      ?>
                    </span>
                  </div>
                  <div class="col-md-4">
                    <button class="btn btn-primary" id="btn-save">
                      <i class="bi bi-check-circle me-2"></i>Simpan Status
                    </button>
                  </div>
                </div>

                <!-- Container untuk alasan penolakan -->
                <?php if ($order['status'] == 'ditolak' && !empty($order['alasan_penolakan'])): ?>
                  <div class="alasan-penolakan mt-3">
                    <strong>Alasan Penolakan:</strong>
                    <p class="mb-0 mt-2"><?= htmlspecialchars($order['alasan_penolakan']) ?></p>
                  </div>
                <?php endif; ?>

                <!-- Container untuk alasan pembatalan -->
                <?php if ($order['status'] == 'dibatalkan' && !empty($order['alasan_pembatalan'])): ?>
                  <div class="alasan-pembatalan mt-3">
                    <strong>Alasan Pembatalan:</strong>
                    <p class="mb-0 mt-2"><?= htmlspecialchars($order['alasan_pembatalan']) ?></p>
                    <?php if (!empty($order['tanggal_pembatalan'])): ?>
                      <small class="text-muted">
                        <i class="bi bi-calendar me-1"></i>
                        Dibatalkan pada: <?= date('d/m/Y H:i', strtotime($order['tanggal_pembatalan'])) ?>
                      </small>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>

                <!-- Container untuk input alasan penolakan -->
                <div id="alasan-container" style="display: none;">
                  <div class="mt-3">
                    <label for="alasan-penolakan" class="form-label">Alasan Penolakan:</label>
                    <textarea class="form-control" id="alasan-penolakan" rows="3" placeholder="Masukkan alasan penolakan..."></textarea>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Daftar Produk -->
          <div class="row">
            <div class="col-12">
              <h5><i class="bi bi-cart3 me-2"></i>Daftar Produk (<?= count($order_details) ?> item)</h5>
              <div class="table-responsive">
                <table class="table table-hover product-table">
                  <thead class="table-light">
                    <tr>
                      <th width="80">Gambar</th>
                      <th>Nama Produk</th>
                      <th width="120" class="text-center">Jumlah</th>
                      <th width="150" class="text-end">Harga Satuan</th>
                      <th width="150" class="text-end">Subtotal</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($order_details as $detail): ?>
                    <tr>
                      <td>
                        <?php if (!empty($detail['gambar'])): ?>
                          <img src="../asset/img/<?= htmlspecialchars($detail['gambar']) ?>" 
                               alt="<?= htmlspecialchars($detail['nama_produk']) ?>" 
                               class="product-image">
                        <?php else: ?>
                          <div class="product-image bg-light d-flex align-items-center justify-content-center">
                            <i class="bi bi-image text-muted"></i>
                          </div>
                        <?php endif; ?>
                      </td>
                      <td>
                        <strong><?= htmlspecialchars($detail['nama_produk']) ?></strong>
                        <br>
                        <small class="text-muted">ID: <?= $detail['produk_id'] ?></small>
                      </td>
                      <td class="text-center">
                        <span class="badge bg-secondary"><?= number_format($detail['jumlah']) ?> pcs</span>
                      </td>
                      <td class="text-end">
                        Rp <?= number_format($detail['harga_satuan'], 0, ',', '.') ?>
                      </td>
                      <td class="text-end">
                        <strong>Rp <?= number_format($detail['subtotal'], 0, ',', '.') ?></strong>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Summary -->
          <div class="row mt-4">
            <div class="col-md-8">
              <?php if (!empty($order['catatan_admin'])): ?>
              <div class="info-section">
                <h6><i class="bi bi-chat-left-text me-2"></i>Catatan Admin</h6>
                <p class="mb-0"><?= htmlspecialchars($order['catatan_admin']) ?></p>
              </div>
              <?php endif; ?>
            </div>
            <div class="col-md-4">
              <div class="summary-card">
                <h6><i class="bi bi-calculator me-2"></i>Ringkasan Pesanan</h6>
                <div class="d-flex justify-content-between">
                  <span>Jumlah:</span>
                <strong><?= number_format($total_qty) ?> pcs</strong>
                </div>
                <div class="d-flex justify-content-between">
                  <span>Subtotal:</span>
                  <span>Rp <?= number_format($total_harga, 0, ',', '.') ?></span>
                </div>
                <?php if ($order['ongkir'] > 0): ?>
                <div class="d-flex justify-content-between">
                  <span>Ongkir:</span>
                  <span>Rp <?= number_format($order['ongkir'], 0, ',', '.') ?></span>
                </div>
                <?php endif; ?>
                <hr>
                <div class="d-flex justify-content-between">
                  <strong>Total Bayar:</strong>
                  <strong class="text-primary">Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></strong>
                </div>
              </div>
            </div>
          </div>

          <!-- Bukti Pembayaran -->
          <?php if (!empty($order['bukti_transfer'])): ?>
          <div class="row mt-4">
            <div class="col-12">
              <div class="info-section">
                <h5><i class="bi bi-receipt me-2"></i>Bukti Pembayaran</h5>
                <div class="text-center">
                  <img id="admin-detail-bukti" 
                       src="../uploads/<?= htmlspecialchars($order['bukti_transfer']) ?>" 
                       alt="Bukti Pembayaran" 
                       class="img-fluid rounded shadow-sm" 
                       style="max-width: 500px; cursor: pointer;" 
                       data-bs-toggle="modal" 
                       data-bs-target="#buktiModal" />
                  <br>
                  <small class="text-muted mt-2 d-block">Klik untuk memperbesar</small>
                </div>
              </div>
            </div>
          </div>
          <?php endif; ?>

          <!-- Actions -->
          <div class="mt-4 d-flex gap-2">
            <button class="btn btn-secondary" onclick="window.history.back()">
              <i class="bi bi-arrow-left me-2"></i>Kembali
            </button>
            <button class="btn btn-outline-primary" onclick="window.print()">
              <i class="bi bi-printer me-2"></i>Cetak
            </button>
          </div>
        </div>
      </main>
    </div>
  </div>
</div>

<!-- Modal untuk bukti pembayaran -->
<?php if (!empty($order['bukti_transfer'])): ?>
<div class="modal fade" id="buktiModal" tabindex="-1" aria-labelledby="buktiModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="buktiModalLabel">Bukti Pembayaran</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center">
        <img src="../uploads/<?= htmlspecialchars($order['bukti_transfer']) ?>" 
             alt="Bukti Pembayaran" 
             class="img-fluid rounded" />
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// PASTIKAN VARIABEL INI HANYA DIDEKLARASIKAN SEKALI
let originalStatus = '<?= $order['status'] ?>';

// Status hierarchy yang lebih ketat
const statusHierarchy = {
    'pending': 0,
    'disetujui': 1, 
    'menunggu_verifikasi': 2,
    'diproses': 3,
    'dikirim': 4,
    'selesai': 5,
    'ditolak': 999 // Status final
};

// Status labels mapping
const statusLabels = {
    'pending': 'Pending',
    'disetujui': 'Disetujui',
    'menunggu_verifikasi': 'Menunggu Verifikasi',
    'diproses': 'Diproses',
    'dikirim': 'Dikirim',
    'selesai': 'Selesai',
    'ditolak': 'Ditolak'
};

// Definisi status yang bisa dipilih dari setiap status
const allowedTransitions = {
    'pending': ['disetujui', 'ditolak'],
    'disetujui': ['menunggu_verifikasi', 'ditolak'],
    'menunggu_verifikasi': ['diproses', 'ditolak'],
    'diproses': ['dikirim', 'ditolak'],
    'dikirim': ['selesai', 'ditolak'],
    'selesai': ['selesai'], // Tidak bisa diubah
    'ditolak': ['ditolak'] // Tidak bisa diubah
};

// Fungsi untuk mengatur option yang bisa dipilih
function updateStatusOptions() {
    const statusSelect = document.getElementById('status-pesanan');
    if (!statusSelect) {
        console.error('Status select element not found!');
        return;
    }
    
    console.log('Current status:', originalStatus);
    console.log('Allowed transitions:', allowedTransitions[originalStatus]);
    
    // Loop semua option di select
    Array.from(statusSelect.options).forEach(option => {
        const optionValue = option.value;
        
        // Tentukan apakah option ini diizinkan
        const isAllowed = allowedTransitions[originalStatus] && 
                         allowedTransitions[originalStatus].includes(optionValue);
        
        // Atau jika option value sama dengan status saat ini (untuk maintain current selection)
        const isCurrentStatus = optionValue === originalStatus;
        
        // Apply disable/enable
        if (isAllowed || isCurrentStatus) {
            option.disabled = false;
            option.style.color = '';
            option.style.backgroundColor = '';
        } else {
            option.disabled = true;
            option.style.color = '#999';
            option.style.backgroundColor = '#f8f9fa';
        }
    });
    
    // Set current status sebagai selected
    statusSelect.value = originalStatus;
}

// Fungsi helper untuk menampilkan alert
function showAlert(message, type = 'info') {
    let alertContainer = document.getElementById('alert-container');
    
    if (!alertContainer) {
        alertContainer = document.createElement('div');
        alertContainer.id = 'alert-container';
        alertContainer.className = 'position-fixed top-0 end-0 p-3';
        alertContainer.style.zIndex = '9999';
        document.body.appendChild(alertContainer);
    }
    
    const alertElement = document.createElement('div');
    alertElement.className = `alert alert-${type} alert-dismissible fade show`;
    alertElement.setAttribute('role', 'alert');
    alertElement.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;
    
    alertContainer.appendChild(alertElement);
    
    const dismissTime = type === 'success' ? 5000 : 8000;
    setTimeout(() => {
        if (alertElement && alertElement.parentNode) {
            alertElement.remove();
        }
    }, dismissTime);
}

// Fungsi untuk validasi transisi status
function validateStatusTransition(fromStatus, toStatus) {
    if (fromStatus === toStatus) {
        return { valid: true, message: '' };
    }
    
    const allowed = allowedTransitions[fromStatus];
    if (!allowed || !allowed.includes(toStatus)) {
        const fromLabel = statusLabels[fromStatus] || fromStatus;
        const toLabel = statusLabels[toStatus] || toStatus;
        
        return {
            valid: false,
            message: `Tidak dapat mengubah status dari "${fromLabel}" ke "${toLabel}". Silakan ikuti urutan status yang benar.`
        };
    }
    
    return { valid: true, message: '' };
}

// Event listener setelah DOM ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM Content Loaded');
    
    // Setup status options
    updateStatusOptions();
    
    // Event listener untuk tombol approve/reject schedule
    const btnApprove = document.getElementById('btn-approve-schedule');
    const btnReject = document.getElementById('btn-reject-schedule');
    
    if (btnApprove) {
        btnApprove.addEventListener('click', function() {
            handleScheduleChange('approve');
        });
    }
    
    if (btnReject) {
        btnReject.addEventListener('click', function() {
            handleScheduleChange('reject');
        });
    }

    // Event listener untuk status change
    const statusSelect = document.getElementById('status-pesanan');
    if (statusSelect) {
        statusSelect.addEventListener('change', function() {
            const newStatus = this.value;
            
            // Validasi transisi status
            const validation = validateStatusTransition(originalStatus, newStatus);
            if (!validation.valid) {
                showAlert(validation.message, 'warning');
                // Reset ke status asli
                this.value = originalStatus;
                return;
            }
            
            const statusDisplay = document.getElementById('status-display');
            const alasanContainer = document.getElementById('alasan-container');
            const alasanTextarea = document.getElementById('alasan-penolakan');

            if (statusDisplay) {
                statusDisplay.className = 'status-badge';
                statusDisplay.textContent = statusLabels[newStatus] || newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                statusDisplay.classList.add('status-' + newStatus);
            }

            // Status yang membutuhkan alasan/keterangan
            const statusNeedsReason = ['ditolak', 'dikirim', 'menunggu_verifikasi'];
            
            if (statusNeedsReason.includes(newStatus) && alasanContainer) {
                alasanContainer.style.display = 'block';
                
                // Ubah label dan placeholder sesuai status
                const labelText = document.querySelector('label[for="alasan-penolakan"]');
                if (labelText && alasanTextarea) {
                    if (newStatus === 'ditolak') {
                        labelText.innerHTML = '<strong>Alasan Penolakan: <span class="text-danger">*</span></strong>';
                        alasanTextarea.placeholder = 'Masukkan alasan penolakan...';
                        alasanTextarea.required = true;
                    } else if (newStatus === 'dikirim') {
                        labelText.innerHTML = '<strong>Informasi Pengiriman:</strong>';
                        alasanTextarea.placeholder = 'Contoh: Dikirim via JNE dengan nomor resi 123456789';
                        alasanTextarea.required = false;
                    } else if (newStatus === 'menunggu_verifikasi') {
                        labelText.innerHTML = '<strong>Keterangan Verifikasi:</strong>';
                        alasanTextarea.placeholder = 'Contoh: Menunggu customer upload ulang bukti pembayaran';
                        alasanTextarea.required = false;
                    }
                }
            } else if (alasanContainer) {
                alasanContainer.style.display = 'none';
                if (alasanTextarea) {
                    alasanTextarea.required = false;
                }
            }
        });
    }

    // Event listener untuk tombol save
    const saveButton = document.getElementById('btn-save');
    if (saveButton) {
        console.log('Save button found, adding event listener');
        
        saveButton.addEventListener('click', function() {
            console.log('Save button clicked!');
            
            const statusSelectEl = document.getElementById('status-pesanan');
            const alasanTextareaEl = document.getElementById('alasan-penolakan');
            
            if (!statusSelectEl) {
                console.error('Status select not found');
                showAlert('Element status tidak ditemukan!', 'danger');
                return;
            }
            
            const updatedStatus = statusSelectEl.value;
            const alasanPenolakan = alasanTextareaEl ? alasanTextareaEl.value : '';
            const orderId = <?= $order['id'] ?>;

            console.log('Updating order:', orderId, 'from status:', originalStatus, 'to status:', updatedStatus);

            // Validasi transisi status
            const validation = validateStatusTransition(originalStatus, updatedStatus);
            if (!validation.valid) {
                showAlert(validation.message, 'warning');
                return;
            }

            // Validasi: jika status ditolak, alasan harus diisi
            if (updatedStatus === 'ditolak' && !alasanPenolakan.trim()) {
                showAlert('Alasan penolakan harus diisi!', 'warning');
                return;
            }

            // Tambahkan konfirmasi pop-up
            const confirmMessage = `Yakin ingin mengubah status pesanan menjadi "${statusLabels[updatedStatus]}"?`;
            if (!confirm(confirmMessage)) {
                return;
            }

            // Check if status actually changed
            if (updatedStatus === originalStatus && 
                (updatedStatus !== 'ditolak' || alasanPenolakan === '<?= addslashes($order['alasan_penolakan'] ?? '') ?>')) {
                showAlert('Tidak ada perubahan status yang perlu disimpan.', 'info');
                return;
            }

            // Disable button and show loading
            this.disabled = true;
            this.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Menyimpan...';

            // Create FormData for POST request
            const formData = new FormData();
            formData.append('order_id', orderId);
            formData.append('status', updatedStatus);
            formData.append('previous_status', originalStatus);
            if (updatedStatus === 'ditolak') {
                formData.append('alasan_penolakan', alasanPenolakan);
            }

            // Debug: Log what we're sending
            console.log('Sending data:', {
                order_id: orderId,
                status: updatedStatus,
                previous_status: originalStatus,
                alasan_penolakan: updatedStatus === 'ditolak' ? alasanPenolakan : 'N/A'
            });

            fetch('sadmin_pesanan_update_status.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.text();
            })
            .then(data => {
                console.log('Response data:', data);
                
                if (data.includes('SUCCESS') || data.includes('berhasil')) {
                    showAlert('Status pesanan berhasil diperbarui!', 'success');
                    originalStatus = updatedStatus; // Update original status
                    updateStatusOptions(); // Update available options
                    
                    // Update display status
                    const statusDisplay = document.getElementById('status-display');
                    if (statusDisplay) {
                        statusDisplay.className = 'status-badge ms-2 status-' + updatedStatus;
                        statusDisplay.textContent = statusLabels[updatedStatus] || updatedStatus.charAt(0).toUpperCase() + updatedStatus.slice(1);
                    }
                    
                } else if (data.includes('ERROR')) {
                    const errorMsg = data.replace('ERROR: ', '');
                    showAlert('Error: ' + errorMsg, 'danger');
                    console.error('Server error:', errorMsg);
                } else {
                    throw new Error('Unexpected response: ' + data);
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                showAlert('Gagal memperbarui status pesanan: ' + error.message, 'danger');
                
                // Reset status to original
                statusSelectEl.value = originalStatus;
                const statusDisplay = document.getElementById('status-display');
                if (statusDisplay) {
                    statusDisplay.className = 'status-badge ms-2 status-' + originalStatus;
                    statusDisplay.textContent = statusLabels[originalStatus] || originalStatus.charAt(0).toUpperCase() + originalStatus.slice(1);
                }
                
                // Reset alasan container visibility
                const alasanContainer = document.getElementById('alasan-container');
                if (alasanContainer) {
                    const statusNeedsReason = ['ditolak', 'dikirim', 'menunggu_verifikasi'];
                    if (statusNeedsReason.includes(originalStatus)) {
                        alasanContainer.style.display = 'block';
                    } else {
                        alasanContainer.style.display = 'none';
                    }
                }
            })
            .finally(() => {
                // Re-enable button
                this.disabled = false;
                this.innerHTML = '<i class="bi bi-check-circle me-2"></i>Simpan Perubahan';
            });
        });
    } else {
        console.error('Save button with ID "btn-save" not found!');
    }
});

// Fungsi untuk handle schedule change
function handleScheduleChange(action) {
    const orderId = <?= $order['id'] ?>;
    const button = document.getElementById('btn-' + action + '-schedule');
    
    if (!button) {
        console.error('Button not found:', 'btn-' + action + '-schedule');
        showAlert('Tombol tidak ditemukan!', 'danger');
        return;
    }
    
    if (!orderId || orderId <= 0) {
        console.error('Invalid order ID:', orderId);
        showAlert('ID pesanan tidak valid!', 'danger');
        return;
    }
    
    const confirmMessage = action === 'approve' ? 
        'Yakin ingin menyetujui perubahan jadwal pengiriman ini?\n\nJadwal pengiriman akan diubah sesuai permintaan customer.' : 
        'Yakin ingin menolak perubahan jadwal pengiriman ini?\n\nJadwal pengiriman akan tetap sesuai jadwal awal.';
        
    if (!confirm(confirmMessage)) {
        return;
    }
    
    button.disabled = true;
    const originalText = button.innerHTML;
    button.innerHTML = action === 'approve' ? 
        '<i class="bi bi-hourglass-split me-2"></i>Menyetujui...' : 
        '<i class="bi bi-hourglass-split me-2"></i>Menolak...';
    
    const otherAction = action === 'approve' ? 'reject' : 'approve';
    const otherButton = document.getElementById('btn-' + otherAction + '-schedule');
    if (otherButton) {
        otherButton.disabled = true;
    }
    
    const formData = new FormData();
    formData.append('order_id', orderId);
    formData.append('action', action);
    
    fetch('sadmin_pesanan_schedule_change.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.text();
    })
    .then(data => {
        console.log('Response:', data);
        
        if (data.trim().startsWith('SUCCESS')) {
            const message = action === 'approve' ? 
                'Perubahan jadwal berhasil disetujui! Customer akan menerima notifikasi dan jadwal pengiriman telah diperbarui.' : 
                'Perubahan jadwal berhasil ditolak! Customer akan menerima notifikasi dan jadwal tetap sesuai rencana awal.';
            
            showAlert(message, 'success');
            
            setTimeout(() => {
                location.reload();
            }, 2000);
            
        } else if (data.trim().startsWith('ERROR')) {
            const errorMsg = data.replace('ERROR: ', '').trim();
            showAlert('Gagal memproses perubahan jadwal: ' + errorMsg, 'danger');
            console.error('Server Error:', errorMsg);
        } else {
            showAlert('Response server tidak dikenali. Silakan coba lagi atau hubungi administrator.', 'warning');
            console.warn('Unexpected response:', data);
        }
    })
    .catch(error => {
        console.error('Fetch Error:', error);
        
        let errorMessage = 'Gagal memproses perubahan jadwal. ';
        if (error.name === 'TypeError' && error.message.includes('fetch')) {
            errorMessage += 'Periksa koneksi internet Anda.';
        } else if (error.message.includes('HTTP error')) {
            errorMessage += 'Server mengalami masalah. Silakan coba lagi.';
        } else {
            errorMessage += error.message;
        }
        
        showAlert(errorMessage, 'danger');
    })
    .finally(() => {
        button.disabled = false;
        button.innerHTML = originalText;
        
        if (otherButton) {
            otherButton.disabled = false;
        }
    });
}
document.addEventListener('DOMContentLoaded', function() {
    const statusSelect = document.getElementById('status-pesanan');
    const alasanContainer = document.getElementById('alasan-container');
    
    // Show/hide alasan penolakan based on status
    statusSelect.addEventListener('change', function() {
        if (this.value === 'ditolak') {
            alasanContainer.style.display = 'block';
        } else {
            alasanContainer.style.display = 'none';
        }
    });
    
    // Handle save button
    document.getElementById('btn-save').addEventListener('click', function() {
        const status = statusSelect.value;
        const alasan = document.getElementById('alasan-penolakan').value;
        
        if (status === 'ditolak' && !alasan.trim()) {
            alert('Alasan penolakan harus diisi!');
            return;
        }
        
        // AJAX call to save status
        // Implementasi AJAX di sini
    });
});
</script>
</body>
</html>