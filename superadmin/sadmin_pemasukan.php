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

// Handle Export Excel
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    // Set headers untuk download Excel
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="laporan_pemasukan_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    // Start output buffering
    ob_start();
}

// Inisialisasi variabel filter
$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$filter_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '';
$filter_dari = isset($_GET['tanggal_dari']) ? $_GET['tanggal_dari'] : '';
$filter_sampai = isset($_GET['tanggal_sampai']) ? $_GET['tanggal_sampai'] : '';

// Base query
$where_conditions = ["p.status = 'selesai'"];
$params = [];
$param_types = "";

// Tambahkan kondisi filter
if (!empty($filter_bulan) && $filter_bulan !== 'semua') {
    $where_conditions[] = "MONTH(p.tanggal_pesan) = ?";
    $params[] = $filter_bulan;
    $param_types .= "i";
}

if (!empty($filter_tahun) && $filter_tahun !== 'semua') {
    $where_conditions[] = "YEAR(p.tanggal_pesan) = ?";
    $params[] = $filter_tahun;
    $param_types .= "i";
}

if (!empty($filter_dari)) {
    $where_conditions[] = "DATE(p.tanggal_pesan) >= ?";
    $params[] = $filter_dari;
    $param_types .= "s";
}

if (!empty($filter_sampai)) {
    $where_conditions[] = "DATE(p.tanggal_pesan) <= ?";
    $params[] = $filter_sampai;
    $param_types .= "s";
}

// Query untuk detail pemasukan
$query_detail = "SELECT 
                    p.id,
                    p.tanggal_pesan,
                    u.nama_lengkap as customer,
                    u.no_hp as kontak,
                    GROUP_CONCAT(
                        CONCAT(pr.nama_produk, ' (', dp.jumlah, ' pcs @ Rp ', 
                        FORMAT(dp.harga_satuan, 0), ')')
                        SEPARATOR ', '
                    ) as detail_produk,
                    SUM(dp.jumlah) as total_item,
                    p.total_harga,
                    p.tanggal_pesan as tanggal
                FROM pesanan p
                JOIN users u ON p.user_id = u.id
                JOIN pesanan_detail dp ON p.id = dp.pesanan_id
                JOIN produk pr ON dp.produk_id = pr.id
                WHERE " . implode(" AND ", $where_conditions) . "
                GROUP BY p.id
                ORDER BY p.tanggal_pesan DESC";

// Query untuk total pemasukan dan transaksi
$query_summary = "SELECT 
                    COUNT(DISTINCT p.id) as total_transaksi,
                    SUM(p.total_harga) as total_pemasukan
                FROM pesanan p
                WHERE " . implode(" AND ", $where_conditions);

// Prepare dan execute queries
if (!empty($params)) {
    $stmt_detail = mysqli_prepare($conn, $query_detail);
    mysqli_stmt_bind_param($stmt_detail, $param_types, ...$params);
    mysqli_stmt_execute($stmt_detail);
    $result_detail = mysqli_stmt_get_result($stmt_detail);
    
    $stmt_summary = mysqli_prepare($conn, $query_summary);
    mysqli_stmt_bind_param($stmt_summary, $param_types, ...$params);
    mysqli_stmt_execute($stmt_summary);
    $result_summary = mysqli_stmt_get_result($stmt_summary);
} else {
    $result_detail = mysqli_query($conn, $query_detail);
    $result_summary = mysqli_query($conn, $query_summary);
}

$summary = mysqli_fetch_assoc($result_summary);
$total_pemasukan = $summary['total_pemasukan'] ?? 0;
$total_transaksi = $summary['total_transaksi'] ?? 0;

// Query untuk mendapatkan daftar tahun yang tersedia
$query_tahun = "SELECT DISTINCT YEAR(tanggal_pesan) AS tahun 
                FROM pesanan 
                WHERE status = 'selesai' 
                ORDER BY tahun DESC";
$result_tahun = mysqli_query($conn, $query_tahun);

// Jika export Excel, tampilkan hanya tabel
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    ?>
    <table border="1">
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Customer</th>
                <th>Kontak</th>
                <th>Detail Produk</th>
                <th>Total Item</th>
                <th>Total Harga</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            while ($row = mysqli_fetch_assoc($result_detail)): 
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></td>
                <td><?= htmlspecialchars($row['customer']) ?></td>
                <td><?= htmlspecialchars($row['kontak']) ?></td>
                <td><?= htmlspecialchars($row['detail_produk']) ?></td>
                <td><?= $row['total_item'] ?></td>
                <td>Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6"><strong>Total Pemasukan</strong></td>
                <td><strong>Rp <?= number_format($total_pemasukan, 0, ',', '.') ?></strong></td>
            </tr>
        </tfoot>
    </table>
    <?php
    $excel_content = ob_get_clean();
    echo $excel_content;
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pemasukan - Getuk Mbah Tambah</title>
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
            margin-bottom: 20px;
        }

        .card-body {
            padding: 20px;
        }

        .filter-card {
            background: linear-gradient(135deg, #e3f2fd 0%, #f8f9fa 100%);
        }

        .summary-card {
            background: linear-gradient(135deg, #ffffffff 0%, #ffffffff 100%);
        }

        .summary-item {
            text-align: center;
            padding: 20px;
        }

        .summary-value {
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .summary-label {
            font-size: 0.9rem;
            color: #6c757d;
        }

        .table {
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
        }

        .table th {
            font-weight: 600;
            background-color: #f8f9fa;
            border: none;
        }

        .table td {
            border: none;
            border-bottom: 1px solid #f1f3f4;
            vertical-align: middle;
            padding: 12px;
        }

        .breadcrumb {
            background-color: transparent;
            padding: 0;
        }

        h1, h2, h3 {
            color: #212529;
            font-weight: 600;
        }

        .btn-primary {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }

        .btn-success {
            background-color: #198754;
            border-color: #198754;
        }

        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
        }

        .text-primary { color: #0d6efd !important; }
        .text-success { color: #198754 !important; }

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

            .summary-item {
                padding: 15px 10px;
            }

            .table-responsive {
                font-size: 0.875rem;
            }
        }

        .badge {
            font-size: 0.75em;
        }
    </style>
</head>
<body>
<div class="container-fluid p-0">
    <!-- Sidebar -->
    <div class="sidebar">
        <h5>Getuk Super Admin</h5>
        <a href="sadmin_home.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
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
        <a href="sadmin_pemasukan.php" class="active"><i class="bi bi-currency-dollar me-2"></i>Laporan Pemasukan</a>
<a href="sadmin_user.php"><i class="bi bi-people me-2"></i>Kelola User</a>
  <a href="sadmin_admin.php"><i class="bi bi-shield-lock me-2"></i>Kelola Admin</a>
  <div class="logout-btn">
    <a href="sadmin_login.php" class="btn btn-danger w-100"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
  </div>
</div>

    <!-- Main content -->
    <main class="content">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <h1 class="h2">Laporan Pemasukan</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="sadmin_home.php">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Laporan Pemasukan</li>
                </ol>
            </nav>
        </div>

        <!-- Filter Laporan -->
        <div class="card filter-card">
            <div class="card-body">
                <h5 class="card-title mb-3"><i class="bi bi-funnel me-2"></i>Filter Laporan</h5>
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-3">
                        <label for="bulan" class="form-label">Bulan</label>
                        <select class="form-select" id="bulan" name="bulan">
                            <option value="">Semua Bulan</option>
                            <option value="1" <?= $filter_bulan == '1' ? 'selected' : '' ?>>Januari</option>
                            <option value="2" <?= $filter_bulan == '2' ? 'selected' : '' ?>>Februari</option>
                            <option value="3" <?= $filter_bulan == '3' ? 'selected' : '' ?>>Maret</option>
                            <option value="4" <?= $filter_bulan == '4' ? 'selected' : '' ?>>April</option>
                            <option value="5" <?= $filter_bulan == '5' ? 'selected' : '' ?>>Mei</option>
                            <option value="6" <?= $filter_bulan == '6' ? 'selected' : '' ?>>Juni</option>
                            <option value="7" <?= $filter_bulan == '7' ? 'selected' : '' ?>>Juli</option>
                            <option value="8" <?= $filter_bulan == '8' ? 'selected' : '' ?>>Agustus</option>
                            <option value="9" <?= $filter_bulan == '9' ? 'selected' : '' ?>>September</option>
                            <option value="10" <?= $filter_bulan == '10' ? 'selected' : '' ?>>Oktober</option>
                            <option value="11" <?= $filter_bulan == '11' ? 'selected' : '' ?>>November</option>
                            <option value="12" <?= $filter_bulan == '12' ? 'selected' : '' ?>>Desember</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="tahun" class="form-label">Tahun</label>
                        <select class="form-select" id="tahun" name="tahun">
                            <option value="">Semua Tahun</option>
                            <?php while ($row_tahun = mysqli_fetch_assoc($result_tahun)): ?>
                                <option value="<?= $row_tahun['tahun'] ?>" <?= $filter_tahun == $row_tahun['tahun'] ? 'selected' : '' ?>>
                                    <?= $row_tahun['tahun'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="tanggal_dari" class="form-label">Tanggal Dari</label>
                        <input type="date" class="form-control" id="tanggal_dari" name="tanggal_dari" value="<?= $filter_dari ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="tanggal_sampai" class="form-label">Tanggal Sampai</label>
                        <input type="date" class="form-control" id="tanggal_sampai" name="tanggal_sampai" value="<?= $filter_sampai ?>">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="bi bi-search me-1"></i>Filter
                        </button>
                        <a href="sadmin_pemasukan.php" class="btn btn-secondary me-2">
                            <i class="bi bi-arrow-clockwise me-1"></i>Reset
                        </a>
                        <a href="?export=excel&<?= http_build_query($_GET) ?>" class="btn btn-success">
                            <i class="bi bi-file-earmark-excel me-1"></i>Export Excel
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card summary-card">
                    <div class="card-body">
                        <div class="summary-item">
                            <div class="summary-value text-success">
                                Rp <?= number_format($total_pemasukan, 0, ',', '.') ?>
                            </div>
                            <div class="summary-label">Total Pemasukan</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card summary-card">
                    <div class="card-body">
                        <div class="summary-item">
                            <div class="summary-value text-primary">
                                <i class="bi bi-receipt me-2"></i><?= $total_transaksi ?>
                            </div>
                            <div class="summary-label">Total Transaksi</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail Pemasukan -->
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3"><i class="bi bi-table me-2"></i>Detail Pemasukan</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Customer</th>
                                <th>Kontak</th>
                                <th>Detail Produk</th>
                                <th>Total Item</th>
                                <th>Pengantaran</th>
                                <th>Total Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            if (mysqli_num_rows($result_detail) > 0):
                                while ($row = mysqli_fetch_assoc($result_detail)): 
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <?= date('d/m/Y', strtotime($row['tanggal'])) ?><br>
                                    <small class="text-muted"><?= date('H:i', strtotime($row['tanggal'])) ?></small>
                                </td>
                                <td><?= htmlspecialchars($row['customer']) ?></td>
                                <td><?= htmlspecialchars($row['kontak']) ?></td>
                                <td>
                                    <small><?= htmlspecialchars($row['detail_produk']) ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-info"><?= $row['total_item'] ?> pcs</span>
                                </td>
                                <td>
                                    <span class="badge bg-success">Antar</span>
                                </td>
                                <td>
                                    <strong class="text-success">Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></strong>
                                </td>
                            </tr>
                            <?php 
                                endwhile;
                            else: 
                            ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <i class="bi bi-inbox display-4 text-muted d-block mb-2"></i>
                                    <span class="text-muted">Tidak ada data pemasukan untuk filter yang dipilih</span>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                        <?php if (mysqli_num_rows($result_detail) > 0): ?>
                        <tfoot>
                            <tr class="table-light">
                                <td colspan="7"><strong>Total Pemasukan</strong></td>
                                <td><strong class="text-success">Rp <?= number_format($total_pemasukan, 0, ',', '.') ?></strong></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>