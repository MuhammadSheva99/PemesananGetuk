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
    header("Location: admin_login.php");
    exit();
}

// Ambil data berdasarkan tipe user yang login
if ($isAdmin) {
    $admin_role = $_SESSION['admin_role'];
    $admin_email = $_SESSION['admin_email'];
    $user_type = 'admin';
} elseif ($isSuperAdmin) {
    $admin_role = $_SESSION['sadmin_role'];
    $admin_email = $_SESSION['sadmin_email'];
    $user_type = 'superadmin';
}

// Cek apakah role adalah admin atau superadmin
if ($admin_role !== 'admin' && $admin_role !== 'superadmin') {
    header("Location: admin_login.php");
    exit();
}

// Ambil ID produk dari parameter URL
$produk_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($produk_id <= 0) {
    header("Location: admin_produk.php");
    exit();
}

// Query untuk mengambil detail produk
$query = "SELECT * FROM produk WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $produk_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$produk = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Jika produk tidak ditemukan
if (!$produk) {
    header("Location: admin_produk.php");
    exit();
}

// Query untuk mengambil statistik penjualan produk (jika ada tabel pesanan)
$query_stats = "SELECT 
                  COUNT(*) as total_pesanan,
                  SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as pesanan_selesai,
                  SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pesanan_pending
                FROM pesanan_detail pd 
                JOIN pesanan p ON pd.pesanan_id = p.id 
                WHERE pd.produk_id = ?";
$stmt_stats = mysqli_prepare($conn, $query_stats);
mysqli_stmt_bind_param($stmt_stats, 'i', $produk_id);
mysqli_stmt_execute($stmt_stats);
$result_stats = mysqli_stmt_get_result($stmt_stats);
$stats = mysqli_fetch_assoc($result_stats);
mysqli_stmt_close($stmt_stats);

// Jika tidak ada tabel pesanan, set default values
if (!$stats) {
    $stats = [
        'total_pesanan' => 0,
        'pesanan_selesai' => 0,
        'pesanan_pending' => 0
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detail Produk - <?= htmlspecialchars($produk['nama_produk']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', sans-serif;
            background-color: #f8f9fa;
        }

        .sidebar {
            background-color: #0d6efd;
            color: white;
            width: 240px;
            min-height: 100vh;
            position: fixed;
            padding: 20px 15px;
        }

        .sidebar h4 {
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
            background-color: #0b5ed7;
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
            padding: 30px;
            min-height: 100vh;
        }

        .card {
            border: none;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border-radius: 10px;
        }

        .product-image {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .product-info {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }

        .price-tag {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            padding: 10px 20px;
            border-radius: 50px;
            font-size: 1.2em;
            font-weight: bold;
            display: inline-block;
            margin: 10px 0;
        }

        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .stats-number {
            font-size: 2em;
            font-weight: bold;
            color: #0d6efd;
        }

        .breadcrumb {
            background: transparent;
            padding: 0;
            margin-bottom: 20px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-back:hover {
            background: #5a6268;
            color: white;
            transform: translateY(-2px);
        }

        .btn-edit {
            background: #0d6efd;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .btn-edit:hover {
            background: #0b5ed7;
            color: white;
            transform: translateY(-2px);
        }

        .description-box {
            background: #f8f9fa;
            border-left: 4px solid #0d6efd;
            padding: 20px;
            border-radius: 0 8px 8px 0;
            margin: 20px 0;
        }

        .no-image-placeholder {
            width: 100%;
            height: 400px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            border: 2px dashed #dee2e6;
        }

        .info-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 5px;
        }

        .info-value {
            color: #212529;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h4>Getuk Admin</h4>
    <a href="admin_home.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
    <a href="admin_produk.php" class="active"><i class="bi bi-box-seam me-2"></i>Produk</a>
    <a data-bs-toggle="collapse" href="#menuPesanan" role="button" aria-expanded="false" aria-controls="menuPesanan">
        <i class="bi bi-cart3 me-2"></i>Pesanan <i class="bi bi-chevron-down ms-1"></i>
    </a>
    <div class="collapse submenu" id="menuPesanan">
        <a href="admin_pesanan.php"><i class="bi bi-list-check me-2"></i>Semua Pesanan</a>
        <a href="admin_pesanan.php?status=pending"><i class="bi bi-clock me-2"></i>Pending</a>
        <a href="admin_pesanan.php?status=diproses"><i class="bi bi-hourglass-split me-2"></i>Diproses</a>
        <a href="admin_pesanan.php?status=dikirim"><i class="bi bi-truck me-2"></i>Dikirim</a>
        <a href="admin_pesanan.php?status=selesai"><i class="bi bi-check-circle me-2"></i>Selesai</a>
        <a href="admin_pesanan.php?status=ditolak"><i class="bi bi-x-circle me-2"></i>Ditolak</a>
    </div>
    <a href="admin_pemasukan.php"><i class="bi bi-currency-dollar me-2"></i>Laporan Pemasukan</a>
    <a href="admin_user.php"><i class="bi bi-people me-2"></i>Kelola User</a>
    <div class="logout-btn">
        <a href="admin_login.php" class="btn btn-danger w-100"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
    </div>
</div>

<!-- Content -->
<div class="content">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="admin_home.php" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="admin_produk.php" class="text-decoration-none">Produk</a></li>
            <li class="breadcrumb-item active" aria-current="page">Detail Produk</li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-0">
                <i class="bi bi-eye me-2"></i>Detail Produk
            </h4>
            <small class="text-muted">Informasi lengkap produk <?= htmlspecialchars($produk['nama_produk']) ?></small>
        </div>
        <div class="action-buttons">
            <a href="admin_produk.php" class="btn-back">
                <i class="bi bi-arrow-left me-2"></i>Kembali
            </a>
            <a href="admin_produk.php?edit_id=<?= $produk['id'] ?>" class="btn-edit">
                <i class="bi bi-pencil me-2"></i>Edit Produk
            </a>
        </div>
    </div>

    <!-- Statistik Produk -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stats-card">
                <div class="stats-number"><?= $stats['total_pesanan'] ?></div>
                <div class="text-muted">Total Pesanan</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stats-card">
                <div class="stats-number text-success"><?= $stats['pesanan_selesai'] ?></div>
                <div class="text-muted">Pesanan Selesai</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stats-card">
                <div class="stats-number text-warning"><?= $stats['pesanan_pending'] ?></div>
                <div class="text-muted">Pesanan Pending</div>
            </div>
        </div>
    </div>

    <!-- Detail Produk -->
    <div class="row">
        <!-- Gambar Produk -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-body p-3">
                    <?php if ($produk['gambar'] && file_exists("../asset/img/" . $produk['gambar'])): ?>
                        <img src="../asset/img/<?= $produk['gambar'] ?>" 
                             alt="<?= htmlspecialchars($produk['nama_produk']) ?>" 
                             class="product-image">
                    <?php else: ?>
                        <div class="no-image-placeholder">
                            <div class="text-center">
                                <i class="bi bi-image display-1 text-muted mb-3"></i>
                                <p class="text-muted">Tidak ada gambar</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Informasi Produk -->
        <div class="col-md-6">
            <div class="product-info">
                <div class="mb-3">
                    <div class="info-label">
                        <i class="bi bi-tag me-2"></i>Nama Produk
                    </div>
                    <div class="info-value">
                        <h3 class="mb-0"><?= htmlspecialchars($produk['nama_produk']) ?></h3>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="info-label">
                        <i class="bi bi-currency-dollar me-2"></i>Harga
                    </div>
                    <div class="info-value">
                        <span class="price-tag">
                            Rp <?= number_format($produk['harga'], 0, ',', '.') ?>
                        </span>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="info-label">
                        <i class="bi bi-card-text me-2"></i>Deskripsi
                    </div>
                    <div class="description-box">
                        <?= nl2br(htmlspecialchars($produk['deskripsi'])) ?>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="info-label">
                        <i class="bi bi-info-circle me-2"></i>Informasi Tambahan
                    </div>
                    <div class="info-value">
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">ID Produk:</small><br>
                                <strong>#<?= $produk['id'] ?></strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Status:</small><br>
                                <span class="badge bg-success">Aktif</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="mt-4">
                    <h6 class="mb-3">
                        <i class="bi bi-lightning me-2"></i>Aksi Cepat
                    </h6>
                    <div class="d-flex gap-2">
                        <a href="admin_produk.php?edit_id=<?= $produk['id'] ?>" 
                           class="btn btn-primary btn-sm">
                            <i class="bi bi-pencil me-1"></i>Edit
                        </a>
                        <a href="admin_produk_delete.php?id=<?= $produk['id'] ?>" 
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?')">
                            <i class="bi bi-trash me-1"></i>Hapus
                        </a>
                        <button class="btn btn-info btn-sm" onclick="window.print()">
                            <i class="bi bi-printer me-1"></i>Print
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="mt-5 text-center text-muted" style="font-size: 13px;">
        &copy; Copyright <strong>Getuk Mbah Tambah</strong>. All Rights Reserved
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Print functionality
function printProduct() {
    window.print();
}

// Smooth scroll for back button
document.addEventListener('DOMContentLoaded', function() {
    // Add smooth transitions
    const actionButtons = document.querySelectorAll('.btn-back, .btn-edit');
    actionButtons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});

// Add print styles
const printStyles = `
    @media print {
        .sidebar, .action-buttons, .btn, footer {
            display: none !important;
        }
        
        .content {
            margin-left: 0 !important;
            padding: 20px !important;
        }
        
        .card {
            box-shadow: none !important;
            border: 1px solid #ddd !important;
        }
        
        .product-image {
            max-height: 300px !important;
        }
    }
`;

// Add print styles to head
const styleSheet = document.createElement('style');
styleSheet.textContent = printStyles;
document.head.appendChild(styleSheet);
</script>

</body>
</html>