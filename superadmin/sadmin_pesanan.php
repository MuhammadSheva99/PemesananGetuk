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

$current_admin_id = $_SESSION['admin_id'];

// DEFINE PAGINATION VARIABLES EARLY - FIX FOR DIVISION BY ZERO
$records_per_page = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page); // Pastikan minimal page 1
$offset = ($page - 1) * $records_per_page;

// HANDLER UNTUK ADMIN ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $order_id = (int)($_POST['order_id'] ?? 0);
    $status = $_GET['status'] ?? ''; // Ambil status dari URL untuk redirect
    
    if ($order_id > 0) {
        switch ($action) {
            case 'take_order':
                // Logic untuk ambil pesanan kosong
                $update_query = "UPDATE pesanan SET handled_by = ?, handled_at = NOW() WHERE id = ? AND handled_by IS NULL";
                $update_stmt = mysqli_prepare($conn, $update_query);
                mysqli_stmt_bind_param($update_stmt, 'ii', $current_admin_id, $order_id);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    $_SESSION['success_message'] = "Pesanan berhasil diambil!";
                } else {
                    $_SESSION['error_message'] = "Gagal mengambil pesanan. Mungkin sudah diambil admin lain.";
                }
                break;
                
            case 'take_over_order': 
                // Logic untuk ambil alih pesanan
                $update_query = "UPDATE pesanan SET handled_by = ?, handled_at = NOW() WHERE id = ?";
                $update_stmt = mysqli_prepare($conn, $update_query);
                mysqli_stmt_bind_param($update_stmt, 'ii', $current_admin_id, $order_id);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    $_SESSION['success_message'] = "Pesanan berhasil diambil alih!";
                } else {
                    $_SESSION['error_message'] = "Gagal mengambil alih pesanan.";
                }
                break;
                
            case 'release_order':
                // Logic untuk lepas pesanan
                $update_query = "UPDATE pesanan SET handled_by = NULL, handled_at = NULL WHERE id = ? AND handled_by = ?";
                $update_stmt = mysqli_prepare($conn, $update_query);
                mysqli_stmt_bind_param($update_stmt, 'ii', $order_id, $current_admin_id);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    $_SESSION['success_message'] = "Pesanan berhasil dilepas!";
                } else {
                    $_SESSION['error_message'] = "Gagal melepas pesanan.";
                }
                break;
        }
    }
    header("Location: " . $_SERVER['PHP_SELF'] . ($status ? "?status=$status" : ""));
    exit();
}

// HANDLER UNTUK EXPORT EXCEL
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $export_status = isset($_GET['status']) ? $_GET['status'] : '';
    
    // Query untuk export
    $export_query = "SELECT pesanan.*, 
                           users.nama_lengkap as nama_customer,
                           users.no_hp,
                           admin.email as handler_name
                    FROM pesanan 
                    LEFT JOIN users ON pesanan.user_id = users.id
                    LEFT JOIN admin ON pesanan.handled_by = admin.id";
    
    if ($export_status) {
        $export_query .= " WHERE pesanan.status = ?";
    }
    $export_query .= " ORDER BY pesanan.id DESC";
    
    $export_stmt = mysqli_prepare($conn, $export_query);
    if ($export_status) {
        mysqli_stmt_bind_param($export_stmt, 's', $export_status);
    }
    mysqli_stmt_execute($export_stmt);
    $export_result = mysqli_stmt_get_result($export_stmt);
    
    // Set header untuk Excel download (bukan CSV)
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="pesanan_getuk_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    // Output HTML table yang bisa dibaca Excel
    echo '<table border="1">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>No Pesanan</th>';
    echo '<th>Customer</th>';
    echo '<th>Telepon</th>';
    echo '<th>Items Detail</th>';
    echo '<th>Jumlah Total</th>';
    echo '<th>Total Harga</th>';
    echo '<th>Ongkir</th>';
    echo '<th>Pengantaran</th>';
    echo '<th>Kota Tujuan</th>';
    echo '<th>Tanggal Kirim</th>';
    echo '<th>Admin Handler</th>';
    echo '<th>Status</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    while ($pesanan = mysqli_fetch_assoc($export_result)) {
        // Get items detail untuk pesanan ini
        $items_query = "SELECT pesanan_detail.*, produk.nama_produk 
                        FROM pesanan_detail 
                        LEFT JOIN produk ON pesanan_detail.produk_id = produk.id 
                        WHERE pesanan_detail.pesanan_id = ?";
        $items_stmt = mysqli_prepare($conn, $items_query);
        mysqli_stmt_bind_param($items_stmt, 'i', $pesanan['id']);
        mysqli_stmt_execute($items_stmt);
        $items_result = mysqli_stmt_get_result($items_stmt);
        
        $items_detail = [];
        $total_qty = 0;
        
        while ($item = mysqli_fetch_assoc($items_result)) {
            $items_detail[] = $item['nama_produk'] . ' (' . $item['jumlah'] . ')';
            $total_qty += $item['jumlah'];
        }
        
        $items_string = implode('; ', $items_detail);
        
        echo '<tr>';
        echo '<td>' . htmlspecialchars($pesanan['no_pesanan']) . '</td>';
        echo '<td>' . htmlspecialchars($pesanan['nama_customer'] ?: 'User ID: ' . $pesanan['user_id']) . '</td>';
        echo '<td>' . htmlspecialchars($pesanan['no_hp'] ?: '') . '</td>';
        echo '<td>' . htmlspecialchars($items_string) . '</td>';
        echo '<td>' . $total_qty . ' pcs</td>';
        echo '<td>Rp ' . number_format($pesanan['total_harga'], 0, ',', '.') . '</td>';
        echo '<td>' . ($pesanan['ongkir'] > 0 ? 'Rp ' . number_format($pesanan['ongkir'], 0, ',', '.') : '') . '</td>';
        echo '<td>' . htmlspecialchars(ucfirst($pesanan['metode_pengantaran'])) . '</td>';
        echo '<td>' . htmlspecialchars($pesanan['kota_tujuan'] ?: '') . '</td>';
        echo '<td>' . ($pesanan['tanggal_pengiriman'] ? date('d-m-Y', strtotime($pesanan['tanggal_pengiriman'])) : 'Belum diset') . '</td>';
        echo '<td>' . htmlspecialchars($pesanan['handler_name'] ?: 'Belum diambil') . '</td>';
        echo '<td>' . htmlspecialchars(ucfirst($pesanan['status'] ?: 'pending')) . '</td>';
        echo '</tr>';
    }
    
    echo '</tbody>';
    echo '</table>';
    
    exit(); // Stop execution setelah export
}

// Mengambil status filter dari URL untuk tampilan normal
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Query untuk multi-product system dengan LIMIT
$query = "SELECT pesanan.*, 
                 COALESCE(pesanan.status, 'pending') as status_clean,
                 users.nama_lengkap as nama_customer,
                 admin.email as handler_name,
                 pesanan.handled_by,
                 pesanan.handled_at,
                 COUNT(pesanan_detail.id) as jumlah_item,
                 COALESCE(SUM(pesanan_detail.jumlah), 0) as total_qty
          FROM pesanan 
          LEFT JOIN users ON pesanan.user_id = users.id
          LEFT JOIN admin ON pesanan.handled_by = admin.id
          LEFT JOIN pesanan_detail ON pesanan.id = pesanan_detail.pesanan_id";

if ($status) {
    $query .= " WHERE pesanan.status = ?";
}
$query .= " GROUP BY pesanan.id ORDER BY pesanan.id DESC LIMIT ? OFFSET ?";

$stmt = mysqli_prepare($conn, $query);
if ($status) {
    mysqli_stmt_bind_param($stmt, 'sii', $status, $records_per_page, $offset);
} else {
    mysqli_stmt_bind_param($stmt, 'ii', $records_per_page, $offset);
}
mysqli_stmt_execute($stmt);
$pesanan_result = mysqli_stmt_get_result($stmt);

// Query untuk menghitung total records
$count_query = "SELECT COUNT(DISTINCT pesanan.id) as total 
                FROM pesanan 
                LEFT JOIN pesanan_detail ON pesanan.id = pesanan_detail.pesanan_id";
if ($status) {
    $count_query .= " WHERE pesanan.status = ?";
}

$count_stmt = mysqli_prepare($conn, $count_query);
if ($status) {
    mysqli_stmt_bind_param($count_stmt, 's', $status);
}
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$total_records = mysqli_fetch_assoc($count_result)['total'];

// NOW THIS WON'T CAUSE DIVISION BY ZERO ERROR
$total_pages = ceil($total_records / $records_per_page);

// Function untuk menentukan status badge class
function getStatusClass($status) {
    $status = strtolower(trim($status ?? ''));
    
    switch($status) {
        case 'pending':
            return 'status-pending';
        case 'disetujui':
            return 'status-disetujui';
        case 'menunggu_verifikasi':
            return 'status-menunggu-verifikasi';
        case 'diproses':
            return 'status-diproses';
        case 'dikirim':
            return 'status-dikirim';
        case 'selesai':
            return 'status-selesai';
        case 'ditolak':
            return 'status-ditolak';
        case 'dibatalkan' :
            return 'status-dibatalkan';
        case '':
        case null:
            return 'status-pending';
        default:
            return 'status-pending';
    }
}

// Function untuk mendapatkan teks status yang proper
function getStatusText($status) {
    $status = trim($status ?? '');
    
    switch($status) {
        case 'pending':
            return 'Pending';
        case 'disetujui':
            return 'Disetujui';
        case 'menunggu_verifikasi':
            return 'Menunggu Verifikasi';
        case 'diproses':
            return 'Diproses';
        case 'dikirim':
            return 'Dikirim';
        case 'selesai':
            return 'Selesai';
        case 'ditolak':
            return 'Ditolak';
        case 'dibatalkan':
            return 'Dibatalkan';
        case '':
        case null:
            return 'Pending';
        default:
            return ucfirst(strtolower($status));
    }
}

// Function untuk mendapatkan jumlah pesanan per status
function getStatusCount($conn, $status) {
    $query = "SELECT COUNT(*) as count FROM pesanan WHERE status = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 's', $status);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    return $row['count'];
}

// Function untuk mendapatkan detail produk dalam pesanan
function getOrderItems($conn, $pesanan_id, $limit = 3) {
    $query = "SELECT pesanan_detail.*, produk.nama_produk, produk.gambar 
              FROM pesanan_detail 
              LEFT JOIN produk ON pesanan_detail.produk_id = produk.id 
              WHERE pesanan_detail.pesanan_id = ? 
              ORDER BY pesanan_detail.id 
              LIMIT ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'ii', $pesanan_id, $limit);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

// Hitung total per status untuk badge
$status_counts = [
    'pending' => getStatusCount($conn, 'pending'),
    'disetujui' => getStatusCount($conn, 'disetujui'),
    'menunggu_verifikasi' => getStatusCount($conn, 'menunggu_verifikasi'),
    'diproses' => getStatusCount($conn, 'diproses'),
    'dikirim' => getStatusCount($conn, 'dikirim'),
    'selesai' => getStatusCount($conn, 'selesai'),
    'ditolak' => getStatusCount($conn, 'ditolak'),
    'dibatalkan' => getStatusCount($conn,'dibatalkan')
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Super Admin Pesanan - Getuk Mbah Tambah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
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

    .content {
      margin-left: 240px;
      background-color: #f8f9fa;
      min-height: 100vh;
      padding: 30px;
    }

    .table-actions .btn {
      margin-right: 4px;
    }

    .status-badge {
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
      text-transform: uppercase;
      min-width: 80px;
      display: inline-block;
      text-align: center;
    }

    .status-pending {
      background-color: #fff3cd;
      color: #664d03;
    }

    .status-disetujui {
      background-color: #d4edda;
      color: #155724;
    }

    .status-menunggu-verifikasi {
      background-color: #ffeaa7;
      color: #856404;
    }

    .status-diproses {
      background-color: #cfe2ff;
      color: #084298;
    }

    .status-dikirim {
      background-color: #d1e0ff; 
      color: #002060;           
    }

    .status-selesai {
      background-color: #d1e7dd;
      color: #0a3622;
    }

    .status-ditolak {
      background-color: #f8d7da;
      color: #58151c;
    }
    .status-dibatalkan {
      background-color: #f8d7da;
      color: #58151c;
    }
    .filter-tabs {
      margin-bottom: 20px;
    }

    .filter-tabs .nav-link {
      color: #0d6efd;
      border: 1px solid #dee2e6;
      position: relative;
    }

    .filter-tabs .nav-link.active {
      background-color: #0d6efd;
      color: white;
    }

    .status-count {
      background-color: #dc3545;
      color: white;
      font-size: 10px;
      padding: 2px 6px;
      border-radius: 50%;
      position: absolute;
      top: -5px;
      right: -5px;
      min-width: 18px;
      text-align: center;
    }

    .nav-link.active .status-count {
      background-color: #fff;
      color: #0d6efd;
    }

    .search-container {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 20px;
    }

    .search-input {
      min-width: 300px;
    }

    .highlight {
      background-color: #ffeb3b;
      font-weight: bold;
    }

          /* Handler Styles - TAMBAH INI */
      .handler-badge {
        font-size: 11px;
        padding: 4px 8px;
        border-radius: 12px;
        font-weight: 500;
        display: inline-block;
        min-width: 80px;
        text-align: center;
      }

      .handler-assigned {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
      }

      .handler-empty {
        background-color: #f8f9fa;
        color: #6c757d;
        border: 1px solid #dee2e6;
      }

      .handler-info small {
        font-size: 9px;
        margin-top: 2px;
      }
    /* Multi-product styles */
    .order-items {
      max-width: 300px;
    }

    .item-preview {
      display: flex;
      align-items: center;
      margin-bottom: 3px;
      font-size: 12px;
    }

    .item-preview img {
      width: 20px;
      height: 20px;
      object-fit: cover;
      border-radius: 3px;
      margin-right: 5px;
    }

    .item-count-badge {
      background-color: #6c757d;
      color: white;
      font-size: 10px;
      padding: 2px 6px;
      border-radius: 10px;
      margin-left: auto;
    }

    .pengantaran-badge {
      font-size: 10px;
      padding: 2px 6px;
      border-radius: 8px;
    }

    .pengantaran-ambil {
      background-color: #e7f3ff;
      color: #0066cc;
    }

    .pengantaran-antar {
      background-color: #fff2e7;
      color: #cc6600;
    }

    .order-number {
      font-family: monospace;
      font-weight: bold;
    }

    .qty-badge {
      background-color: #198754;
      color: white;
      font-size: 11px;
      padding: 2px 6px;
      border-radius: 10px;
    }

    /* Pagination Styles */
.pagination .page-link {
  color: #0d6efd;
  border: 1px solid #dee2e6;
  padding: 8px 12px;
}

.pagination .page-item.active .page-link {
  background-color: #0d6efd;
  border-color: #0d6efd;
  color: white;
}

.pagination .page-link:hover {
  background-color: #e9ecef;
  border-color: #adb5bd;
}

.pagination .page-item.disabled .page-link {
  color: #6c757d;
  background-color: #fff;
  border-color: #dee2e6;
}
  </style>
</head>
<body>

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
  <a href="sadmin_admin.php"><i class="bi bi-shield-lock me-2"></i>Kelola Admin</a>
  <div class="logout-btn">
    <a href="sadmin_login.php" class="btn btn-danger w-100"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
  </div>
</div>

<!-- Content -->
<div class="content">
  <!-- Success/Error Messages - TAMBAH INI -->
<?php if (isset($_SESSION['success_message'])): ?>
  <div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle me-2"></i>
    <?= $_SESSION['success_message'] ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
  <div class="alert alert-danger alert-dismissible fade show">
    <i class="bi bi-exclamation-circle me-2"></i>
    <?= $_SESSION['error_message'] ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php unset($_SESSION['error_message']); ?>
<?php endif; ?>
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4>Manajemen Pesanan</h4>
      <nav style="font-size: 14px;">
        <a href="sadmin_home.php" class="text-decoration-none">Home</a> 
        <span class="text-muted"> / </span>
        <span class="text-muted">Pesanan</span>
        <?php if ($status): ?>
          <span class="text-muted"> / </span>
          <span class="text-primary"><?= getStatusText($status) ?></span>
        <?php endif; ?>
      </nav>
    </div>
    <div class="text-end">
      <small class="text-muted">
          Halaman <?= $page ?> dari <?= $total_pages ?> | 
          Total: <span id="totalPesanan"><?= $total_records ?></span> pesanan
        <?= $status ? "dengan status " . getStatusText($status) : "" ?>
      </small>
    </div>
  </div>

  <!-- Filter Tabs -->
  <ul class="nav nav-tabs filter-tabs">
    <li class="nav-item">
      <a class="nav-link <?= empty($status) ? 'active' : '' ?>" href="sadmin_pesanan.php">
        <i class="bi bi-list-ul me-1"></i>Semua
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $status == 'pending' ? 'active' : '' ?>" href="sadmin_pesanan.php?status=pending">
        <i class="bi bi-clock me-1"></i>Pending
        <?php if ($status_counts['pending'] > 0): ?>
          <span class="status-count"><?= $status_counts['pending'] > 99 ? '99+' : $status_counts['pending'] ?></span>
        <?php endif; ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $status == 'disetujui' ? 'active' : '' ?>" href="sadmin_pesanan.php?status=disetujui">
        <i class="bi bi-check-circle me-1"></i>Disetujui
        <?php if ($status_counts['disetujui'] > 0): ?>
          <span class="status-count"><?= $status_counts['disetujui'] ?></span>
        <?php endif; ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $status == 'menunggu_verifikasi' ? 'active' : '' ?>" href="sadmin_pesanan.php?status=menunggu_verifikasi">
        <i class="bi bi-hourglass-split me-1"></i>Verifikasi
        <?php if ($status_counts['menunggu_verifikasi'] > 0): ?>
          <span class="status-count"><?= $status_counts['menunggu_verifikasi'] ?></span>
        <?php endif; ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $status == 'diproses' ? 'active' : '' ?>" href="sadmin_pesanan.php?status=diproses">
        <i class="bi bi-gear me-1"></i>Diproses
        <?php if ($status_counts['diproses'] > 0): ?>
          <span class="status-count"><?= $status_counts['diproses'] ?></span>
        <?php endif; ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $status == 'dikirim' ? 'active' : '' ?>" href="sadmin_pesanan.php?status=dikirim">
        <i class="bi bi-truck me-1"></i>Dikirim
        <?php if ($status_counts['dikirim'] > 0): ?>
          <span class="status-count"><?= $status_counts['dikirim'] ?></span>
        <?php endif; ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $status == 'selesai' ? 'active' : '' ?>" href="sadmin_pesanan.php?status=selesai">
        <i class="bi bi-check-circle-fill me-1"></i>Selesai
        <?php if ($status_counts['selesai'] > 0): ?>
          <span class="status-count"><?= $status_counts['selesai'] ?></span>
        <?php endif; ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $status == 'ditolak' ? 'active' : '' ?>" href="sadmin_pesanan.php?status=ditolak">
        <i class="bi bi-x-circle me-1"></i>Ditolak
        <?php if ($status_counts['ditolak'] > 0): ?>
          <span class="status-count"><?= $status_counts['ditolak'] ?></span>
        <?php endif; ?>
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $status == 'dibatalkan' ? 'active' : '' ?>" href="sadmin_pesanan.php?status=dibatalkan">
        <i class="bi bi-x-circle me-1"></i>Dibatalkan
        <?php if ($status_counts['dibatalkan'] > 0): ?>
          <span class="status-count"><?= $status_counts['dibatalkan'] ?></span>
        <?php endif; ?>
      </a>
    </li>
  </ul>

  <!-- Search Section -->
<div class="search-container" style="display: flex; justify-content: flex-end;">
  <div class="input-group" style="width: 350px;">
    <input type="text" class="form-control" placeholder="Cari berdasarkan nomor pesanan, customer, atau status..." id="searchPesanan" onkeyup="searchTable()">
    <span class="input-group-text"><i class="bi bi-search"></i></span>
  </div>
</div>

  <!-- Tabel Pesanan -->
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span class="fw-bold">
        <i class="bi bi-table me-2"></i>Data Pesanan
        <?= $status ? "- " . getStatusText($status) : "" ?>
      </span>
        <div>
      <!-- Tambahkan tombol export di admin_pesanan.php -->
<a href="?export=excel<?= $status ? '&status=' . $status : '' ?>" 
   class="btn btn-success btn-sm me-2" 
   title="Export ke Excel">
  <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
</a>
      <button class="btn btn-outline-primary btn-sm" onclick="location.reload()">
        <i class="bi bi-arrow-clockwise me-1"></i>Refresh
      </button>
    </div>
    </div>
    <div class="card-body">
      <?php if (mysqli_num_rows($pesanan_result) > 0): ?>
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle" id="pesananTable">
            <thead class="table-light">
              <tr>
                <th width="8%">No. Pesanan</th>
                <th width="11%">Customer</th>
                <th width="20%">Produk & Jumlah</th>
                <th width="9%">Total</th>
                <th width="7%">Pengantaran</th>
                <th width="9%">Tgl Kirim</th>
                <th width="11%">Admin Handler</th>
                <th width="9%">Status</th>
                <th width="16%">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php mysqli_data_seek($pesanan_result, 0); // Reset pointer ?>
              <?php while ($order = mysqli_fetch_assoc($pesanan_result)): ?>
                  <tr>
                      <td class="fw-bold id-cell">
                        <span class="order-number"><?= htmlspecialchars($order['no_pesanan']) ?></span>
                        <br><small class="text-muted">#<?= $order['id'] ?></small>
                      </td>
                      <td class="customer-cell">
                        <div>
                          <?= !empty($order['nama_customer']) ? htmlspecialchars($order['nama_customer']) : 'User ID: ' . $order['user_id'] ?>
                        </div>
                        <?php if (!empty($order['no_hp'])): ?>
                          <small class="text-muted"><?= htmlspecialchars($order['no_hp']) ?></small>
                        <?php endif; ?>
                      </td>
                      <td class="produk-cell order-items">
                        <?php 
                        $items_result = getOrderItems($conn, $order['id'], 3);
                        $item_count = 0;
                        ?>
                        
                        <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                        <div class="item-preview">
                          <?php if (!empty($item['gambar']) && file_exists('../asset/img/' . $item['gambar'])): ?>
                            <img src="../asset/img/<?= htmlspecialchars($item['gambar']) ?>" alt="Produk">
                          <?php else: ?>
                            <div style="width: 20px; height: 20px; background: #dee2e6; border-radius: 3px; margin-right: 5px;"></div>
                          <?php endif; ?>
                          <span class="item-name" data-nama="<?= htmlspecialchars($item['nama_produk']) ?>">
                            <?= htmlspecialchars($item['nama_produk']) ?>
                          </span>
                          <span class="qty-badge" data-qty="<?= $item['jumlah'] ?>"><?= $item['jumlah'] ?></span>
                        </div>
                        <?php $item_count++; ?>
                      <?php endwhile; ?>
                        
                        <?php if ($order['jumlah_item'] > 3): ?>
                          <div class="text-muted" style="font-size: 11px; text-align: center; margin-top: 5px;">
                            +<?= ($order['jumlah_item'] - 3) ?> item lainnya
                          </div>
                        <?php endif; ?>
                        
                        <div class="mt-2">
                          <small class="text-muted">Total: <?= $order['total_qty'] ?> pcs (<?= $order['jumlah_item'] ?> jenis)</small>
                        </div>
                      </td>
                      <td class="fw-bold text-success total-cell">
                        <div>Rp <?= number_format($order['total_harga'], 0, ',', '.') ?></div>
                        <?php if ($order['ongkir'] > 0): ?>
                          <small class="text-muted">+ Ongkir: Rp <?= number_format($order['ongkir'], 0, ',', '.') ?></small>
                        <?php endif; ?>
                      </td>
                      <td class="pengantaran-cell">
                        <span class="pengantaran-badge <?= $order['metode_pengantaran'] == 'ambil' ? 'pengantaran-ambil' : 'pengantaran-antar' ?>">
                          <?= $order['metode_pengantaran'] == 'ambil' ? 'Ambil' : 'Antar' ?>
                        </span>
                        <?php if ($order['metode_pengantaran'] == 'antar' && !empty($order['kota_tujuan'])): ?>
                          <br><small class="text-muted"><?= htmlspecialchars($order['kota_tujuan']) ?></small>
                        <?php endif; ?>
                      </td>
                      <td class="tanggal-cell">
                        <?php if ($order['tanggal_pengiriman']): ?>
                          <?= date('d-m-Y', strtotime($order['tanggal_pengiriman'])) ?>
                        <?php else: ?>
                          <span class="text-muted">Belum diset</span>
                        <?php endif; ?>
                      </td>
                      <td class="handler-cell">
                        <?php if ($order['handled_by']): ?>
                          <div class="handler-info">
                            <span class="handler-badge handler-assigned">

                              <?= htmlspecialchars($order['handler_name']) ?>
                            </span>
                            <small class="text-muted d-block">
                              <?= date('d/m H:i', strtotime($order['handled_at'])) ?>
                            </small>
                          </div>
                        <?php else: ?>
                          <span class="handler-badge handler-empty">

                            Belum diambil
                          </span>
                        <?php endif; ?>
                      </td>
                      <td class="status-cell">
                        <?php 
                        $current_status = $order['status_clean'] ?? 'pending';
                        $status_text = getStatusText($current_status);
                        $status_class = getStatusClass($current_status);
                        ?>
                        <span class="status-badge <?= $status_class ?>">
                          <?= htmlspecialchars($status_text) ?>
                        </span>
                      </td>
                      <td class="table-actions">
                      <div class="btn-group-vertical" role="group">
                        <!-- Button Handler Logic -->
                        <?php if (!$order['handled_by']): ?>
                          <!-- Pesanan kosong - Tombol Ambil -->
                          <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="take_order">
                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                            <button type="submit" class="btn btn-success btn-sm" title="Ambil Pesanan">
                              <i class="bi bi-hand-thumbs-up me-1"></i>Ambil
                            </button>
                          </form>
                        <?php elseif ($order['handled_by'] == $current_admin_id): ?>
                          <!-- Pesanan sendiri - Tombol Lepas -->
                          <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="release_order">
                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                            <button type="submit" class="btn btn-warning btn-sm" title="Lepas Pesanan">
                              <i class="bi bi-hand-thumbs-down me-1"></i>Lepas
                            </button>
                          </form>
                        <?php else: ?>
                          <!-- Pesanan admin lain - Tombol Ambil Alih -->
                          <button type="button" class="btn btn-info btn-sm" 
                                  onclick="showTakeOverModal(<?= $order['id'] ?>, '<?= htmlspecialchars($order['handler_name']) ?>')" 
                                  title="Ambil Alih dari <?= htmlspecialchars($order['handler_name']) ?>">
                            <i class="bi bi-arrow-left-right me-1"></i>Ambil Alih
                          </button>
                        <?php endif; ?>
                        
                        <!-- Tombol Edit & Hapus tetap ada -->
                        <a href="sadmin_detail_pesanan.php?order_id=<?= $order['id'] ?>" 
                          class="btn btn-primary btn-sm" title="Edit Status">
                          <i class="bi bi-pencil me-1"></i>Edit
                        </a>
                        <a href="sadmin_pesanan_delete.php?order_id=<?= $order['id'] ?>" 
                          class="btn btn-danger btn-sm" title="Hapus Pesanan"
                          onclick="return confirm('Apakah Anda yakin ingin menghapus pesanan ini?')">
                          <i class="bi bi-trash me-1"></i>Hapus
                        </a>
                      </div>
                    </td>
                  </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
        
        <!-- Search Info -->
        <div id="searchInfo" class="mt-3" style="display: none;">
          <div class="alert alert-info">
            <i class="bi bi-info-circle me-2"></i>
            Menampilkan <strong id="visibleCount">0</strong> dari <strong><?= mysqli_num_rows($pesanan_result) ?></strong> pesanan
          </div>
        </div>
        
      <?php else: ?>
        <div class="text-center py-5">
          <i class="bi bi-inbox display-1 text-muted"></i>
          <h5 class="text-muted mt-3">Tidak Ada Pesanan</h5>
          <p class="text-muted">
            <?php if ($status): ?>
              Belum ada pesanan dengan status "<?= getStatusText($status) ?>"
            <?php else: ?>
              Belum ada pesanan yang masuk
            <?php endif; ?>
          </p>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="d-flex justify-content-between align-items-center mt-4">
          <div>
            <small class="text-muted">
              Menampilkan <?= ($offset + 1) ?> - <?= min($offset + $records_per_page, $total_records) ?> 
              dari <?= $total_records ?> pesanan
            </small>
          </div>
          
          <nav aria-label="Pagination">
            <ul class="pagination pagination-sm mb-0">
              <!-- Previous Button -->
              <?php if ($page > 1): ?>
                <li class="page-item">
                  <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                    <i class="bi bi-chevron-left"></i>
                  </a>
                </li>
              <?php else: ?>
                <li class="page-item disabled">
                  <span class="page-link"><i class="bi bi-chevron-left"></i></span>
                </li>
              <?php endif; ?>
              
              <!-- Page Numbers -->
              <?php
              $start_page = max(1, $page - 2);
              $end_page = min($total_pages, $page + 2);
              
              if ($start_page > 1): ?>
                <li class="page-item">
                  <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">1</a>
                </li>
                <?php if ($start_page > 2): ?>
                  <li class="page-item disabled"><span class="page-link">...</span></li>
                <?php endif; ?>
              <?php endif; ?>
              
              <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                  <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                </li>
              <?php endfor; ?>
              
              <?php if ($end_page < $total_pages): ?>
                <?php if ($end_page < $total_pages - 1): ?>
                  <li class="page-item disabled"><span class="page-link">...</span></li>
                <?php endif; ?>
                <li class="page-item">
                  <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>"><?= $total_pages ?></a>
                </li>
              <?php endif; ?>
              
              <!-- Next Button -->
              <?php if ($page < $total_pages): ?>
                <li class="page-item">
                  <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                    <i class="bi bi-chevron-right"></i>
                  </a>
                </li>
              <?php else: ?>
                <li class="page-item disabled">
                  <span class="page-link"><i class="bi bi-chevron-right"></i></span>
                </li>
              <?php endif; ?>
            </ul>
          </nav>
        </div>
        <?php endif; ?>

  <!-- Info Multi-Product -->
  <div class="alert alert-info mt-3">
    <div class="row">
      <div class="col-md-6">
        <h6><i class="bi bi-info-circle me-2"></i>Informasi</h6>
        <ul class="mb-0" style="font-size: 13px;">
          <li>Setiap pesanan dapat berisi berbagai jenis produk</li>
          <li>Menampilkan preview 3 item pertama</li>
        </ul>
      </div>
      <div class="col-md-6">
        <h6><i class="bi bi-truck me-2"></i>Metode Pengantaran</h6>
        <ul class="mb-0" style="font-size: 13px;">
          <li><span class="pengantaran-badge pengantaran-ambil">Ambil</span> - Customer datang ke toko</li>
          <li><span class="pengantaran-badge pengantaran-antar">Antar</span> - Diantar ke alamat customer</li>
        </ul>
      </div>
    </div>
  </div>

  <footer class="mt-5 text-center text-muted" style="font-size: 13px;">
    &copy; Copyright <strong>Getuk Mbah Tambah</strong>. All Rights Reserved
  </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Modal Take Over Confirmation - TAMBAH INI -->
<div class="modal fade" id="takeOverModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Konfirmasi Ambil Alih Pesanan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p>Anda yakin ingin mengambil alih pesanan ini dari <strong id="currentHandler"></strong>?</p>
        <div class="alert alert-warning">
          <i class="bi bi-exclamation-triangle me-2"></i>
          Admin yang sebelumnya menangani akan kehilangan akses ke pesanan ini.
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <form method="POST" style="display: inline;" id="takeOverForm">
          <input type="hidden" name="action" value="take_over_order">
          <input type="hidden" name="order_id" id="takeOverOrderId">
          <button type="submit" class="btn btn-info">Ya, Ambil Alih</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
// Fungsi pencarian
function searchTable() {
    const input = document.getElementById('searchPesanan');
    const filter = input.value.toLowerCase();
    const table = document.getElementById('pesananTable');
    const rows = table.getElementsByTagName('tr');
    let visibleCount = 0;

    for (let i = 1; i < rows.length; i++) {
        const idCell = rows[i].getElementsByClassName('id-cell')[0];
        const customerCell = rows[i].getElementsByClassName('customer-cell')[0];
        const produkCell = rows[i].getElementsByClassName('produk-cell')[0];
        const statusCell = rows[i].getElementsByClassName('status-cell')[0];
        const handlerCell = rows[i].getElementsByClassName('handler-cell')[0];
        const totalCell = rows[i].getElementsByClassName('total-cell')[0];
        const tanggalCell = rows[i].getElementsByClassName('tanggal-cell')[0];
        const pengantaranCell = rows[i].getElementsByClassName('pengantaran-cell')[0];
        
        if (idCell && customerCell && produkCell && statusCell) {
            const idText = idCell.textContent || idCell.innerText;
            const customerText = customerCell.textContent || customerCell.innerText;
            const produkText = produkCell.textContent || produkCell.innerText;
            const statusText = statusCell.textContent || statusCell.innerText;
            const jumlahText = '';
            const handlerText = handlerCell ? (handlerCell.textContent || handlerCell.innerText) : '';
            const totalText = totalCell ? (totalCell.textContent || totalCell.innerText) : '';
            const tanggalText = tanggalCell ? (tanggalCell.textContent || tanggalCell.innerText) : '';
            
            
            // Hapus highlight sebelumnya
            clearHighlight(rows[i]);
            
            if (idText.toLowerCase().indexOf(filter) > -1 ||
                customerText.toLowerCase().indexOf(filter) > -1 ||
                produkText.toLowerCase().indexOf(filter) > -1 ||
                statusText.toLowerCase().indexOf(filter) > -1 ||
                handlerText.toLowerCase().indexOf(filter) > -1 ||
                totalText.toLowerCase().indexOf(filter) > -1 ||
                tanggalText.toLowerCase().indexOf(filter) > -1) {
                
                rows[i].style.display = '';
                visibleCount++;
                
                // Highlight text yang cocok
                if (filter.length > 0) {
                    highlightText(idCell, filter);
                    highlightText(customerCell, filter);
                    highlightText(produkCell, filter);
                    highlightText(statusCell, filter);
                    if (handlerCell) highlightText(handlerCell, filter);
                    if (totalCell) highlightText(totalCell, filter);
                    if (tanggalCell) highlightText(tanggalCell, filter);
                }
            } else {
                rows[i].style.display = 'none';
            }
        }
    }
    
    // Update informasi pencarian
    updateSearchInfo(filter, visibleCount);
}

// Fungsi untuk highlight text
function highlightText(element, searchTerm) {
    if (searchTerm.length === 0) return;
    
    const originalText = element.textContent;
    const regex = new RegExp(`(${searchTerm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
    const highlightedText = originalText.replace(regex, '<span class="highlight">$1</span>');
    
    if (highlightedText !== originalText) {
        element.innerHTML = highlightedText;
    }
}

// Fungsi untuk clear highlight
function clearHighlight(row) {
    const highlightedElements = row.querySelectorAll('.highlight');
    highlightedElements.forEach(element => {
        const parent = element.parentNode;
        parent.replaceChild(document.createTextNode(element.textContent), element);
        parent.normalize();
    });
}

// Fungsi untuk update informasi pencarian
function updateSearchInfo(filter, visibleCount) {
    const searchInfo = document.getElementById('searchInfo');
    const visibleCountElement = document.getElementById('visibleCount');
    const totalPesananElement = document.getElementById('totalPesanan');
    
    if (filter.length > 0) {
        searchInfo.style.display = 'block';
        visibleCountElement.textContent = visibleCount;
        totalPesananElement.textContent = visibleCount;
    } else {
        searchInfo.style.display = 'none';
        totalPesananElement.textContent = <?= mysqli_num_rows($pesanan_result) ?>;
    }
}

// Fungsi untuk clear search
function clearSearch() {
    const input = document.getElementById('searchPesanan');
    input.value = '';
    searchTable();
    input.focus();
}

// Event listener untuk Enter key
document.getElementById('searchPesanan').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        searchTable();
    }
});

// Event listener untuk real-time search
document.getElementById('searchPesanan').addEventListener('input', function() {
    // Debounce untuk performance
    clearTimeout(this.searchTimeout);
    this.searchTimeout = setTimeout(() => {
        searchTable();
    }, 300);
});

// Auto focus pada search input
document.addEventListener('DOMContentLoaded', function() {
    // Focus search input jika ada parameter pencarian di URL
    const urlParams = new URLSearchParams(window.location.search);
    const searchParam = urlParams.get('search');
    
    if (searchParam) {
        document.getElementById('searchPesanan').value = searchParam;
        searchTable();
    }
});

// Fungsi export ke Excel
// Fungsi export ke Excel - DIPERBAIKI
function exportToExcel() {
    const table = document.getElementById('pesananTable');
    const rows = table.querySelectorAll('tbody tr');
    let csvContent = 'data:text/csv;charset=utf-8,\ufeff'; // BOM untuk Excel
    
    // Header
    csvContent += 'No Pesanan,Customer,Telepon,Items,Jumlah Total,Total Harga,Ongkir,Pengantaran,Kota Tujuan,Tanggal Kirim,Status\n';
    
    // Data rows (skip yang hidden dari search)
    for (let i = 0; i < rows.length; i++) {
        if (rows[i].style.display !== 'none') {
            const cells = rows[i].querySelectorAll('td');
            
            // Extract data yang lebih detail
            const noPesanan = cells[0].querySelector('.order-number')?.textContent || '';
            const namaCustomer = cells[1].textContent.split('\n')[0].trim();
            const telepon = cells[1].querySelector('small')?.textContent || '';
            
            // Items detail - PERBAIKAN UTAMA
            const itemElements = cells[2].querySelectorAll('.item-preview');
            let itemsList = [];
            
            itemElements.forEach(item => {
                // METODE 1: Gunakan data attribute (jika HTML sudah diperbaiki)
                const namaElement = item.querySelector('.item-name');
                const qtyElement = item.querySelector('.qty-badge');
                
                if (namaElement && qtyElement) {
                    const nama = namaElement.getAttribute('data-nama') || namaElement.textContent.trim();
                    const qty = qtyElement.getAttribute('data-qty') || qtyElement.textContent.trim();
                    itemsList.push(`${nama} (${qty})`);
                } else {
                    // METODE 2: Fallback manual parsing
                    const itemText = item.textContent.trim();
                    const qtyBadge = item.querySelector('.qty-badge');
                    
                    if (qtyBadge) {
                        const qty = qtyBadge.textContent.trim();
                        // Hapus qty dari text content untuk mendapatkan nama produk
                        const nama = itemText.replace(qty, '').trim();
                        if (nama) {
                            itemsList.push(`${nama} (${qty})`);
                        }
                    }
                }
            });
            
            const items = itemsList.join('; ');
            
            // Jika items kosong, coba ambil dari text content mentah
            if (!items && cells[2]) {
                const rawText = cells[2].textContent.replace(/\s+/g, ' ').trim();
                const match = rawText.match(/([^0-9]+)\s*(\d+)/g);
                if (match) {
                    const parsedItems = match.map(item => {
                        const parts = item.trim().split(/\s+/);
                        const qty = parts.pop();
                        const nama = parts.join(' ');
                        return `${nama} (${qty})`;
                    });
                    items = parsedItems.join('; ');
                }
            }
            
            const totalQty = cells[2].querySelector('small')?.textContent.match(/Total: (\d+) pcs/)?.[1] || '';
            const totalHarga = cells[3].textContent.match(/Rp ([\d.,]+)/)?.[1] || '';
            const ongkir = cells[3].textContent.match(/Ongkir: Rp ([\d.,]+)/)?.[1] || '0';
            const pengantaran = cells[4].querySelector('.pengantaran-badge')?.textContent || '';
            const kotaTujuan = cells[4].querySelector('small')?.textContent || '';
            const tanggalKirim = cells[5].textContent.trim();
            const status = cells[6].querySelector('.status-badge')?.textContent || '';
            
            const rowData = [
                noPesanan,
                namaCustomer,
                telepon,
                items || 'Data tidak tersedia', // Fallback jika items kosong
                totalQty + ' pcs',
                'Rp ' + totalHarga,
                ongkir === '0' ? '' : 'Rp ' + ongkir,
                pengantaran,
                kotaTujuan,
                tanggalKirim,
                status
            ];
            
            csvContent += rowData.map(field => `"${field.replace(/"/g, '""')}"`).join(',') + '\n';
        }
    }
    
    // Download file
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute('download', `pesanan_getuk_${new Date().toISOString().split('T')[0]}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
// Function untuk modal take over - TAMBAH INI
function showTakeOverModal(orderId, handlerName) {
    document.getElementById('takeOverOrderId').value = orderId;
    document.getElementById('currentHandler').textContent = handlerName;
    new bootstrap.Modal(document.getElementById('takeOverModal')).show();
}
</script>

</body>
</html>