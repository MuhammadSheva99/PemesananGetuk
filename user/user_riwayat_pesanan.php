<?php
session_start();
require '../koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

$total_cart = 0;
if (isset($_SESSION['user_id'])) {
    $query_cart = "SELECT SUM(jumlah) as total FROM keranjang WHERE user_id = ?";
    $stmt_cart = mysqli_prepare($conn, $query_cart);
    mysqli_stmt_bind_param($stmt_cart, 'i', $_SESSION['user_id']);
    mysqli_stmt_execute($stmt_cart);
    $result_cart = mysqli_stmt_get_result($stmt_cart);
    $cart_data = mysqli_fetch_assoc($result_cart);
    $total_cart = $cart_data['total'] ?? 0;
    mysqli_stmt_close($stmt_cart);
}

$user_id = $_SESSION['user_id'];

// Ambil data user
$query_user = "SELECT nama_lengkap FROM users WHERE id = ?";
$stmt_user = mysqli_prepare($conn, $query_user);
mysqli_stmt_bind_param($stmt_user, 'i', $user_id);
mysqli_stmt_execute($stmt_user);
$result_user = mysqli_stmt_get_result($stmt_user);
$user = mysqli_fetch_assoc($result_user);
mysqli_stmt_close($stmt_user);

// Filter dan pagination
$status_filter = $_GET['status'] ?? '';
$page = $_GET['page'] ?? 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Query untuk menghitung total pesanan
$count_query = "SELECT COUNT(*) as total FROM pesanan WHERE user_id = ?";
$count_params = [$user_id];
$count_types = 'i';

if (!empty($status_filter)) {
    $count_query .= " AND status = ?";
    $count_params[] = $status_filter;
    $count_types .= 's';
}

$stmt_count = mysqli_prepare($conn, $count_query);
mysqli_stmt_bind_param($stmt_count, $count_types, ...$count_params);
mysqli_stmt_execute($stmt_count);
$result_count = mysqli_stmt_get_result($stmt_count);
$total_pesanan = mysqli_fetch_assoc($result_count)['total'];
$total_pages = ceil($total_pesanan / $limit);
mysqli_stmt_close($stmt_count);

// Query untuk mengambil data pesanan
$query_pesanan = "
    SELECT p.*, 
           COUNT(pd.id) as jumlah_item,
           GROUP_CONCAT(DISTINCT pr.nama_produk SEPARATOR ', ') as nama_produk_list
    FROM pesanan p
    LEFT JOIN pesanan_detail pd ON p.id = pd.pesanan_id
    LEFT JOIN produk pr ON pd.produk_id = pr.id
    WHERE p.user_id = ?
";

$params = [$user_id];
$types = 'i';

if (!empty($status_filter)) {
    $query_pesanan .= " AND p.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$query_pesanan .= " GROUP BY p.id ORDER BY p.tanggal_pesan DESC, p.id DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt_pesanan = mysqli_prepare($conn, $query_pesanan);
mysqli_stmt_bind_param($stmt_pesanan, $types, ...$params);
mysqli_stmt_execute($stmt_pesanan);
$result_pesanan = mysqli_stmt_get_result($stmt_pesanan);
$pesanan_list = mysqli_fetch_all($result_pesanan, MYSQLI_ASSOC);
mysqli_stmt_close($stmt_pesanan);

// Function untuk status badge
function getStatusBadge($status) {
    $status = strtolower(trim($status));
    $statusMap = [
        'pending' => '<span class="badge bg-warning text-dark">Menunggu Konfirmasi</span>',
        'disetujui' => '<span class="badge bg-success">Disetujui - Silakan Bayar</span>',
        'menunggu_verifikasi' => '<span class="badge bg-info">Menunggu Verifikasi</span>',
        'diproses' => '<span class="badge bg-primary">Diproses</span>',
        'dikirim' => '<span class="badge bg-info">Dikirim</span>',
        'selesai' => '<span class="badge bg-success">Selesai</span>',
        'ditolak' => '<span class="badge bg-danger">Ditolak</span>',
        'dibatalkan' => '<span class="badge bg-danger">Dibatalkan</span>'
    ];
    return $statusMap[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
}

// Function untuk mendapatkan action buttons
function getActionButtons($pesanan) {
    $buttons = [];
    $status = strtolower(trim($pesanan['status']));
    
    // Tombol lihat detail selalu ada
    $buttons[] = '<a href="user_detail_pesanan.php?id=' . $pesanan['id'] . '" class="btn btn-outline-primary btn-sm" title="Lihat Detail">
                    <i class="fas fa-eye"></i>
                  </a>';
    
    // Tombol upload bukti pembayaran hanya untuk status disetujui
    if ($status === 'disetujui') {
        $buttons[] = '<a href="user_upload_bukti.php?id=' . $pesanan['id'] . '" class="btn btn-success btn-sm" title="Upload Bukti Pembayaran">
                        <i class="fas fa-upload"></i>
                      </a>';
    }
    
    // Tombol konfirmasi penerimaan untuk status dikirim
    if ($status === 'dikirim') {
        $buttons[] = '<button onclick="confirmReceived(' . $pesanan['id'] . ')" class="btn btn-outline-success btn-sm" title="Konfirmasi Terima">
                        <i class="fas fa-check"></i>
                      </button>';
    }
    
    // Tombol batalkan pesanan untuk status pending
    if ($status === 'pending') {
        $buttons[] = '<button onclick="confirmCancel(' . $pesanan['id'] . ')" class="btn btn-danger btn-sm" title="Batalkan Pesanan">
                        <i class="fas fa-times"></i>
                    </button>';
    }

    return '<div class="btn-group" role="group">' . implode('', $buttons) . '</div>';
}

// Handle pembatalan pesanan dengan alasan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $pesanan_id = $_POST['pesanan_id'] ?? 0;
    $cancel_reason = $_POST['cancel_reason'] ?? '';
    
    // Validasi input
    if ($pesanan_id && !empty(trim($cancel_reason))) {
        // Update status pesanan dan simpan alasan pembatalan
        $query_update = "UPDATE pesanan SET status = 'dibatalkan', alasan_pembatalan = ?, tanggal_pembatalan = NOW(), updated_at = NOW() WHERE id = ? AND user_id = ? AND status = 'pending'";
        $stmt_update = mysqli_prepare($conn, $query_update);
        mysqli_stmt_bind_param($stmt_update, 'sii', $cancel_reason, $pesanan_id, $user_id);
        
        if (mysqli_stmt_execute($stmt_update)) {
            $affected_rows = mysqli_stmt_affected_rows($stmt_update);
            if ($affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Pesanan berhasil dibatalkan.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Pesanan tidak dapat dibatalkan atau tidak ditemukan.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal membatalkan pesanan.']);
        }
        mysqli_stmt_close($stmt_update);
        exit();
    } else {
        echo json_encode(['success' => false, 'message' => 'Data tidak lengkap. Pesanan ID dan alasan pembatalan harus diisi.']);
        exit();
    }
}

// Handle konfirmasi penerimaan pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_received'])) {
    $pesanan_id = $_POST['pesanan_id'] ?? 0;
    
    if ($pesanan_id) {
        $query_update = "UPDATE pesanan SET status = 'selesai', updated_at = NOW() WHERE id = ? AND user_id = ? AND status = 'dikirim'";
        $stmt_update = mysqli_prepare($conn, $query_update);
        mysqli_stmt_bind_param($stmt_update, 'ii', $pesanan_id, $user_id);
        
        if (mysqli_stmt_execute($stmt_update)) {
            $affected_rows = mysqli_stmt_affected_rows($stmt_update);
            if ($affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Pesanan berhasil dikonfirmasi sebagai selesai.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Pesanan tidak dapat dikonfirmasi atau tidak ditemukan.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal mengupdate status pesanan.']);
        }
        mysqli_stmt_close($stmt_update);
        exit();
    }
}

        // Ambil statistik pesanan
        $query_stats = "
            SELECT 
                status,
                COUNT(*) as jumlah,
                SUM(total_harga) as total_nilai
            FROM pesanan 
            WHERE user_id = ? 
            GROUP BY status
        ";
        $stmt_stats = mysqli_prepare($conn, $query_stats);
        mysqli_stmt_bind_param($stmt_stats, 'i', $user_id);
        mysqli_stmt_execute($stmt_stats);
        $result_stats = mysqli_stmt_get_result($stmt_stats);
        $stats = [];
        while ($row = mysqli_fetch_assoc($result_stats)) {
            $stats[$row['status']] = $row;
        }
        mysqli_stmt_close($stmt_stats);
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan - Getuk Mbah Tambah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
    .cart-badge {
      position: relative;
}

    .cart-badge .badge {
      position: absolute;
      top: -8px;
      right: -8px;
      background: #dc3545;
      color: white;
      border-radius: 50%;
      padding: 4px 6px;
      font-size: 10px;
      min-width: 18px;
      text-align: center;
}

.stats-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 25px;
    border: none;
}

.stats-card .row {
    display: flex;
    flex-wrap: nowrap;
    gap: 10px;
}

.stats-card .stats-item {
    flex: 1;
    min-width: 0;
    text-align: center;
    padding: 10px 5px;
}

.stats-card .stats-number {
    font-size: 1.1rem;
    font-weight: bold;
    margin-bottom: 5px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.stats-card .stats-label {
    font-size: 0.7rem;
    opacity: 0.9;
    line-height: 1.2;
}

/* Responsive untuk mobile */
@media (max-width: 768px) {
    .stats-card .stats-number {
        font-size: 0.9rem;
    }
    
    .stats-card .stats-label {
        font-size: 0.6rem;
    }
    
    .stats-card .stats-item {
        padding: 8px 3px;
    }
}
        .filter-tabs {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 8px;
            margin-bottom: 25px;
        }
        
        .filter-tab {
            border: none;
            background: transparent;
            padding: 8px 16px;
            border-radius: 6px;
            color: #6c757d;
            text-decoration: none;
            display: inline-block;
            margin: 2px;
            transition: all 0.3s ease;
        }
        
        .filter-tab.active {
            background: #007bff;
            color: white;
        }
        
        .filter-tab:hover {
            background: #e9ecef;
            color: #495057;
        }
        
        .filter-tab.active:hover {
            background: #0056b3;
            color: white;
        }
        
        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            /* Pastikan scroll horizontal berfungsi */
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .table {
            margin-bottom: 0;
            /* Pastikan tabel memiliki lebar minimum */
            min-width: 800px;
        }
        
        .table th {
            background-color: #f8f9fa;
            border-top: none;
            font-weight: 600;
            color: #495057;
            padding: 15px 12px;
            /* Mencegah text wrapping di header */
            white-space: nowrap;
        }
        
        .table td {
            padding: 15px 12px;
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .product-info {
            font-size: 0.9rem;
            color: #6c757d;
            margin-top: 3px;
        }
        
        .order-total {
            font-weight: 600;
            color: #28a745;
            white-space: nowrap;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
            background: white;
            border-radius: 8px;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .pagination-wrapper {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
        }
        
        /* Styling untuk badge di mobile */
        .badge {
            font-size: 0.75rem;
            white-space: nowrap;
        }
        
        /* Styling untuk tombol aksi */
        .btn-group {
            white-space: nowrap;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
        
        @media (max-width: 768px) {
            .container {
                padding-left: 10px;
                padding-right: 10px;
            }
            
            .table-responsive {
                /* Pastikan scroll horizontal terlihat di mobile */
                border-radius: 8px;
                margin-left: -10px;
                margin-right: -10px;
                padding-left: 10px;
                padding-right: 10px;
            }
            
            .table {
                /* Perbesar minimum width untuk mobile */
                min-width: 900px;
                font-size: 0.85rem;
            }
            
            .table th,
            .table td {
                padding: 10px 8px;
                font-size: 0.8rem;
            }
            
            .btn-sm {
                padding: 0.2rem 0.4rem;
                font-size: 0.75rem;
            }
            
            .stats-card .row {
                flex-wrap: wrap;
            }
            
            .stats-item {
                padding: 10px 5px;
            }
            
            .stats-number {
                font-size: 1.5rem;
            }
            
            .filter-tabs {
                overflow-x: auto;
                white-space: nowrap;
                padding-bottom: 12px;
            }
            
            .filter-tab {
                display: inline-block;
                white-space: nowrap;
            }
            
            /* Tambahkan indikator scroll */
            .table-responsive::after {
                content: "← Geser untuk melihat lebih banyak →";
                display: block;
                text-align: center;
                font-size: 0.75rem;
                color: #6c757d;
                padding: 10px;
                background: #f8f9fa;
                border-top: 1px solid #dee2e6;
            }
            
            /* Sembunyikan indikator jika sudah di scroll maksimal */
            .table-responsive.scrolled-max::after {
                display: none;
            }
        }
        
        /* Styling untuk kolom tertentu */
        .table th:nth-child(1), .table td:nth-child(1) { min-width: 120px; } /* No. Pesanan */
        .table th:nth-child(2), .table td:nth-child(2) { min-width: 90px; }  /* Tanggal */
        .table th:nth-child(3), .table td:nth-child(3) { min-width: 150px; } /* Produk */
        .table th:nth-child(4), .table td:nth-child(4) { min-width: 100px; } /* Total Harga */
        .table th:nth-child(5), .table td:nth-child(5) { min-width: 100px; } /* Pengantaran */
        .table th:nth-child(6), .table td:nth-child(6) { min-width: 150px; } /* Status */
        .table th:nth-child(7), .table td:nth-child(7) { min-width: 120px; } /* Aksi */
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="#"><i class="fas fa-cookie-bite me-2"></i>Getuk Mbah Tambah</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
             <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="user_home.php"><i class="fas fa-home"></i> Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="user_produk.php"><i class="fas fa-tags"></i> Produk Kami</a></li>
                <li class="nav-item">
                  <a class="nav-link cart-badge" href="user_keranjang.php">
                    <i class="fas fa-shopping-cart"></i> Keranjang
                    <?php if ($total_cart > 0): ?>
                      <span class="badge"><?= $total_cart ?></span>
                    <?php endif; ?>
                  </a>
                </li>
                <li class="nav-item"><a class="nav-link active" href="user_riwayat_pesanan.php"><i class="fas fa-history"></i> Riwayat Pesanan</a></li>
            </ul>
            <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link active" href="user_profil.php">
            <i class="fas fa-user-circle fa-lg"></i>
          </a>
        </li>
      </ul>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="fas fa-history me-2"></i>Riwayat Pesanan</h2>
            <p class="text-muted mb-0">Kelola dan pantau status pesanan Anda</p>
        </div>
    </div>

    <!-- Statistics Cards -->
   <div class="stats-card">
        <div class="row">
            <div class="stats-item col-md-2 col-6">
                <div class="stats-number"><?= array_sum(array_column($stats, 'jumlah')) ?: 0 ?></div>
                <div class="stats-label">Total Pesanan</div>
            </div>
            <div class="stats-item col-md-2 col-6">
                <div class="stats-number"><?= $stats['pending']['jumlah'] ?? 0 ?></div>
                <div class="stats-label">Pending</div>
            </div>
            <div class="stats-item col-md-2 col-6">
                <div class="stats-number"><?= $stats['diproses']['jumlah'] ?? 0 ?></div>
                <div class="stats-label">Diproses</div>
            </div>
            <div class="stats-item col-md-2 col-6">
                <div class="stats-number"><?= $stats['dikirim']['jumlah'] ?? 0 ?></div>
                <div class="stats-label">Dikirim</div>
            </div>
            <div class="stats-item col-md-2 col-6">
                <div class="stats-number"><?= $stats['selesai']['jumlah'] ?? 0 ?></div>
                <div class="stats-label">Selesai</div>
            </div>
            <div class="stats-item col-md-2 col-6">
                <div class="stats-number"><?= ($stats['ditolak']['jumlah'] ?? 0) + ($stats['dibatalkan']['jumlah'] ?? 0) ?></div>
                <div class="stats-label">Ditolak/Dibatalkan</div>
            </div>
            <div class="stats-item col-md-2 col-6">
                <div class="stats-number">Rp <?= number_format(array_sum(array_column($stats, 'total_nilai')) ?: 0, 0, ',', '.') ?></div>
                <div class="stats-label">Total Nilai</div>
            </div>
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="filter-tabs">
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => '', 'page' => 1])) ?>" 
           class="filter-tab <?= empty($status_filter) ? 'active' : '' ?>">
            <i class="fas fa-list me-1"></i>Semua
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'pending', 'page' => 1])) ?>" 
           class="filter-tab <?= $status_filter === 'pending' ? 'active' : '' ?>">
            <i class="fas fa-clock me-1"></i>Pending
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'disetujui', 'page' => 1])) ?>" 
           class="filter-tab <?= $status_filter === 'disetujui' ? 'active' : '' ?>">
            <i class="fas fa-check-circle me-1"></i>Disetujui
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'menunggu_verifikasi', 'page' => 1])) ?>" 
           class="filter-tab <?= $status_filter === 'menunggu_verifikasi' ? 'active' : '' ?>">
            <i class="fas fa-search me-1"></i>Verifikasi
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'diproses', 'page' => 1])) ?>" 
           class="filter-tab <?= $status_filter === 'diproses' ? 'active' : '' ?>">
            <i class="fas fa-cog me-1"></i>Diproses
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'dikirim', 'page' => 1])) ?>" 
           class="filter-tab <?= $status_filter === 'dikirim' ? 'active' : '' ?>">
            <i class="fas fa-truck me-1"></i>Dikirim
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'selesai', 'page' => 1])) ?>" 
           class="filter-tab <?= $status_filter === 'selesai' ? 'active' : '' ?>">
            <i class="fas fa-check-double me-1"></i>Selesai
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'ditolak', 'page' => 1])) ?>" 
           class="filter-tab <?= $status_filter === 'ditolak' ? 'active' : '' ?>">
            <i class="fas fa-times-circle me-1"></i>Ditolak
        </a>
        <a href="?<?= http_build_query(array_merge($_GET, ['status' => 'dibatalkan', 'page' => 1])) ?>" 
            class="filter-tab <?= $status_filter === 'dibatalkan' ? 'active' : '' ?>">
            <i class="fas fa-ban me-1"></i>Dibatalkan
        </a>
    </div>

    <!-- Orders Table -->
    <?php if (empty($pesanan_list)): ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <h4>Belum Ada Pesanan</h4>
            <p>Anda belum memiliki riwayat pesanan<?= !empty($status_filter) ? ' dengan status ' . ucfirst($status_filter) : '' ?>.</p>
            <a href="user_produk.php" class="btn btn-primary">
                <i class="fas fa-shopping-cart me-2"></i>Mulai Berbelanja
            </a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th>Total Harga</th>
                        <th>Pengantaran</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pesanan_list as $pesanan): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($pesanan['no_pesanan']) ?></strong>
                            </td>
                            <td>
                                <div><?= date('d/m/Y', strtotime($pesanan['tanggal_pesan'])) ?></div>
                                <small class="text-muted"><?= date('H:i', strtotime($pesanan['tanggal_pesan'])) ?></small>
                            </td>
                            <td>
                                <div><?= $pesanan['jumlah_item'] ?> item</div>
                                <div class="product-info">
                                    <?php 
                                    $produk_list = explode(', ', $pesanan['nama_produk_list']);
                                    $produk_display = array_slice($produk_list, 0, 2);
                                    echo htmlspecialchars(implode(', ', $produk_display));
                                    if (count($produk_list) > 2) echo '<br><small>+' . (count($produk_list) - 2) . ' lainnya</small>';
                                    ?>
                                </div>
                            </td>
                            <td>
                                <span class="order-total">Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?></span>
                            </td>
                            <td>
                                <div><?= ucfirst($pesanan['metode_pengantaran']) ?></div>
                                <?php if ($pesanan['metode_pengantaran'] === 'antar'): ?>
                                    <small class="text-muted"><?= htmlspecialchars($pesanan['kota_tujuan']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= getStatusBadge($pesanan['status']) ?>
                                <?php if (!empty($pesanan['catatan_admin'])): ?>
                                    <div class="mt-1">
                                        <small class="text-muted" title="<?= htmlspecialchars($pesanan['catatan_admin']) ?>">
                                            <i class="fas fa-comment"></i> Ada catatan
                                        </small>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= getActionButtons($pesanan) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination-wrapper">
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == $page || $i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php elseif ($i == $page - 3 || $i == $page + 3): ?>
                                <li class="page-item disabled">
                                    <span class="page-link">...</span>
                                </li>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                
                <div class="text-center text-muted mt-3">
                    Menampilkan <?= min($offset + 1, $total_pesanan) ?> - <?= min($offset + $limit, $total_pesanan) ?> 
                    dari <?= $total_pesanan ?> pesanan
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
    <!-- Modal Konfirmasi -->
    <div class="modal fade" id="confirmModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Penerimaan Pesanan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda sudah menerima pesanan ini dengan baik?</p>
                    <p class="text-muted small">Dengan mengkonfirmasi, status pesanan akan berubah menjadi "Selesai" dan tidak dapat diubah lagi.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-success" id="confirmButton">
                        <i class="fas fa-check me-1"></i>Ya, Sudah Diterima
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Pembatalan -->
    <div class="modal fade" id="cancelModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Pembatalan Pesanan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin membatalkan pesanan ini?</p>
                    <p class="text-muted small">Pesanan yang sudah dibatalkan tidak dapat dikembalikan.</p>
                    
                    <!-- Field Alasan Pembatalan -->
                    <div class="mt-3">
                        <label for="cancelReason" class="form-label">Alasan Pembatalan <span class="text-danger">*</span></label>
                        <textarea 
                            class="form-control" 
                            id="cancelReason" 
                            rows="3" 
                            placeholder="Masukkan alasan pembatalan pesanan..."
                            required
                        ></textarea>
                        <div class="invalid-feedback">
                            Silakan masukkan alasan pembatalan
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tidak</button>
                    <button type="button" class="btn btn-danger" id="cancelButton">
                        <i class="fas fa-times me-1"></i>Ya, Batalkan
                    </button>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
        let selectedPesananId = null;

        function confirmReceived(pesananId) {
            selectedPesananId = pesananId;
            const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
            modal.show();
        }

        let selectedCancelId = null;

        function confirmCancel(pesananId) {
            selectedCancelId = pesananId;
            const modal = new bootstrap.Modal(document.getElementById('cancelModal'));
            modal.show();
        }

        // Function untuk menampilkan alert
        function showAlert(type, message) {
            const alertContainer = document.getElementById('alertContainer');
            const alertHtml = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            alertContainer.innerHTML = alertHtml;
            
            // Auto dismiss after 5 seconds
            setTimeout(() => {
                const alert = alertContainer.querySelector('.alert');
                if (alert) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }
            }, 5000);
        }

        document.getElementById('cancelButton')?.addEventListener('click', function() {
        if (selectedCancelId) {
            // Validasi alasan pembatalan
            const reasonTextarea = document.getElementById('cancelReason');
            const reason = reasonTextarea.value.trim();
            
            if (!reason) {
                reasonTextarea.classList.add('is-invalid');
                return;
            }
            
            // Hapus class invalid jika ada
            reasonTextarea.classList.remove('is-invalid');
            
            // Show loading
            this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Membatalkan...';
            this.disabled = true;
            
            // Buat FormData untuk mengirim data dengan benar
            const formData = new FormData();
            formData.append('cancel_order', '1');
            formData.append('pesanan_id', selectedCancelId);
            formData.append('cancel_reason', reason);
            
            // Send AJAX request
            fetch(window.location.href, {
                method: 'POST',
                body: formData  // Gunakan FormData, bukan string
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Close modal
                    bootstrap.Modal.getInstance(document.getElementById('cancelModal')).hide();
                    
                    // Show success message
                    showAlert('success', data.message);
                    
                    // Reload page after short delay
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showAlert('danger', data.message);
                    // Reset button
                    this.innerHTML = '<i class="fas fa-times me-1"></i>Ya, Batalkan';
                    this.disabled = false;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('danger', 'Terjadi kesalahan saat memproses permintaan.');
                // Reset button
                this.innerHTML = '<i class="fas fa-times me-1"></i>Ya, Batalkan';
                this.disabled = false;
                });
             }
        });

        document.getElementById('confirmButton')?.addEventListener('click', function() {
            if (selectedPesananId) {
                // Show loading
                this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Memproses...';
                this.disabled = true;
                
                // Send AJAX request
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `confirm_received=1&pesanan_id=${selectedPesananId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Close modal
                        bootstrap.Modal.getInstance(document.getElementById('confirmModal')).hide();
                        
                        // Show success message
                        showAlert('success', data.message);
                        
                        // Reload page after short delay
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    } else {
                        showAlert('danger', data.message);
                        // Reset button
                        this.innerHTML = '<i class="fas fa-check me-1"></i>Ya, Sudah Diterima';
                        this.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('danger', 'Terjadi kesalahan saat memproses permintaan.');
                    // Reset button
                    this.innerHTML = '<i class="fas fa-check me-1"></i>Ya, Sudah Diterima';
                    this.disabled = false;
                });
            }
        });

        // Reset form saat modal ditutup
        document.getElementById('cancelModal').addEventListener('hidden.bs.modal', function() {
            const reasonTextarea = document.getElementById('cancelReason');
            reasonTextarea.classList.remove('is-invalid');
            reasonTextarea.value = '';
            
            // Reset button
            const cancelButton = document.getElementById('cancelButton');
            cancelButton.innerHTML = '<i class="fas fa-times me-1"></i>Ya, Batalkan';
            cancelButton.disabled = false;
        });

        // Reset button saat modal konfirmasi ditutup
        document.getElementById('confirmModal').addEventListener('hidden.bs.modal', function() {
            const confirmButton = document.getElementById('confirmButton');
            confirmButton.innerHTML = '<i class="fas fa-check me-1"></i>Ya, Sudah Diterima';
            confirmButton.disabled = false;
        });


function showAlert(type, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Insert at top of container
    const container = document.querySelector('.container');
    container.insertBefore(alertDiv, container.firstChild.nextSibling);
    
    // Auto hide after 5 seconds
    setTimeout(() => {
        if (alertDiv) {
            const bsAlert = new bootstrap.Alert(alertDiv);
            bsAlert.close();
        }
    }, 5000);
}

// Auto-refresh page every 5 minutes to check for status updates
setInterval(() => {
    // Only refresh if user is not actively interacting
    if (document.hidden === false && Date.now() - lastInteraction > 60000) {
        window.location.reload();
    }
}, 300000);

let lastInteraction = Date.now();
document.addEventListener('click', () => lastInteraction = Date.now());
document.addEventListener('scroll', () => lastInteraction = Date.now());
</script>

</body>
</html>