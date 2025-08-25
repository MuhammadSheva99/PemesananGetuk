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

// Cek apakah ada parameter ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = "ID pesanan tidak ditemukan!";
    header("Location: sadmin_pesanan.php");
    exit();
}

$pesanan_id = intval($_GET['id']);

// Ambil data pesanan untuk konfirmasi
$query_check = "SELECT pesanan.*, 
                       produk.nama_produk, 
                       users.nama_lengkap as nama_customer
                FROM pesanan 
                LEFT JOIN produk ON pesanan.produk_id = produk.id 
                LEFT JOIN users ON pesanan.user_id = users.id
                WHERE pesanan.id = ?";

$stmt_check = mysqli_prepare($conn, $query_check);
mysqli_stmt_bind_param($stmt_check, 'i', $pesanan_id);
mysqli_stmt_execute($stmt_check);
$result_check = mysqli_stmt_get_result($stmt_check);

if (mysqli_num_rows($result_check) == 0) {
    $_SESSION['error_message'] = "Pesanan dengan ID #$pesanan_id tidak ditemukan!";
    header("Location: sadmin_pesanan.php");
    exit();
}

$pesanan_data = mysqli_fetch_assoc($result_check);

// Jika ada konfirmasi untuk menghapus
if (isset($_POST['confirm_delete'])) {
    // Mulai transaksi
    mysqli_begin_transaction($conn);
    
    try {
        // Hapus pesanan
        $query_delete = "DELETE FROM pesanan WHERE id = ?";
        $stmt_delete = mysqli_prepare($conn, $query_delete);
        mysqli_stmt_bind_param($stmt_delete, 'i', $pesanan_id);
        
        if (mysqli_stmt_execute($stmt_delete)) {
            // Commit transaksi
            mysqli_commit($conn);
            
            // Set success message
            $_SESSION['success_message'] = "Pesanan #$pesanan_id berhasil dihapus!";
            
            // Redirect ke halaman pesanan dengan status yang sama jika ada
            $redirect_url = "sadmin_pesanan.php";
            if (isset($_POST['return_status']) && !empty($_POST['return_status'])) {
                $redirect_url .= "?status=" . urlencode($_POST['return_status']);
            }
            
            header("Location: $redirect_url");
            exit();
        } else {
            throw new Exception("Gagal menghapus pesanan dari database");
        }
        
    } catch (Exception $e) {
        // Rollback transaksi
        mysqli_rollback($conn);
        $_SESSION['error_message'] = "Gagal menghapus pesanan: " . $e->getMessage();
        header("Location: sadmin_pesanan.php");
        exit();
    }
}

// Ambil status untuk redirect
$return_status = isset($_GET['status']) ? $_GET['status'] : (isset($_POST['status']) ? $_POST['status'] : '');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hapus Pesanan - Getuk Mbah Tambah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }
        
        .delete-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
        }
        
        .delete-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .delete-header {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 20px;
            text-align: center;
        }
        
        .delete-header i {
            font-size: 3rem;
            margin-bottom: 10px;
        }
        
        .pesanan-info {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin: 20px 0;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding: 5px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .info-label {
            font-weight: 600;
            color: #495057;
        }
        
        .info-value {
            color: #212529;
        }
        
        .btn-danger-custom {
            background: linear-gradient(135deg, #dc3545, #c82333);
            border: none;
            border-radius: 25px;
            padding: 10px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-danger-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.4);
        }
        
        .btn-secondary-custom {
            border: 2px solid #6c757d;
            border-radius: 25px;
            padding: 8px 30px;
            font-weight: 600;
            background: transparent;
            color: #6c757d;
            transition: all 0.3s ease;
        }
        
        .btn-secondary-custom:hover {
            background-color: #6c757d;
            color: white;
            transform: translateY(-2px);
        }
        
        .warning-text {
            color: #dc3545;
            font-weight: 500;
            background-color: #fff5f5;
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid #dc3545;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="delete-container">
        <div class="card delete-card">
            <div class="delete-header">
                <i class="bi bi-exclamation-triangle"></i>
                <h4 class="mb-0">Konfirmasi Penghapusan</h4>
                <p class="mb-0 mt-2 opacity-75">Apakah Anda yakin ingin menghapus pesanan ini?</p>
            </div>
            
            <div class="card-body p-4">
                <!-- Informasi Pesanan -->
                <div class="pesanan-info">
                    <h6 class="mb-3 text-center">
                        <i class="bi bi-info-circle me-2"></i>Detail Pesanan
                    </h6>
                    
                    <div class="info-row">
                        <span class="info-label">ID Pesanan:</span>
                        <span class="info-value fw-bold">#<?= $pesanan_data['id'] ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Customer:</span>
                        <span class="info-value">
                            <?= !empty($pesanan_data['nama_customer']) ? 
                                htmlspecialchars($pesanan_data['nama_customer']) : 
                                'User ID: ' . $pesanan_data['user_id'] ?>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Produk:</span>
                        <span class="info-value">
                            <?= !empty($pesanan_data['nama_produk']) ? 
                                htmlspecialchars($pesanan_data['nama_produk']) : 
                                'Produk ID: ' . $pesanan_data['produk_id'] ?>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Jumlah:</span>
                        <span class="info-value"><?= $pesanan_data['jumlah'] ?> pcs</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Total Harga:</span>
                        <span class="info-value fw-bold text-success">
                            Rp <?= number_format($pesanan_data['total_harga'], 0, ',', '.') ?>
                        </span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Tanggal Pesan:</span>
                        <span class="info-value"><?= date('d-m-Y H:i', strtotime($pesanan_data['tanggal_pesan'])) ?></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <span class="badge bg-secondary"><?= ucfirst($pesanan_data['status'] ?? 'pending') ?></span>
                        </span>
                    </div>
                </div>
                
                <!-- Peringatan -->
                <div class="warning-text">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <strong>Peringatan:</strong> Tindakan ini tidak dapat dibatalkan. Semua data pesanan akan dihapus secara permanen dari sistem.
                </div>
                
                <!-- Form Konfirmasi -->
                <form method="POST" class="mt-4">
                    <input type="hidden" name="return_status" value="<?= htmlspecialchars($return_status) ?>">
                    
                    <div class="d-flex justify-content-center gap-3">
                        <a href="sadmin_pesanan.php<?= $return_status ? '?status=' . urlencode($return_status) : '' ?>" 
                           class="btn btn-secondary-custom">
                            <i class="bi bi-arrow-left me-2"></i>Batal
                        </a>
                        
                        <button type="submit" name="confirm_delete" class="btn btn-danger btn-danger-custom">
                            <i class="bi bi-trash me-2"></i>Ya, Hapus Pesanan
                        </button>
                    </div>
                </form>
                
                <!-- Informasi Tambahan -->
                <div class="text-center mt-4">
                    <small class="text-muted">
                        <i class="bi bi-shield-check me-1"></i>
                        Hanya Super Admin yang dapat menghapus pesanan
                    </small>
                </div>
            </div>
        </div>
        
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mt-3">
            <ol class="breadcrumb justify-content-center">
                <li class="breadcrumb-item">
                    <a href="sadmin_home.php" class="text-decoration-none">Dashboard</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="sadmin_pesanan.php<?= $return_status ? '?status=' . urlencode($return_status) : '' ?>" 
                       class="text-decoration-none">Pesanan</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">Hapus</li>
            </ol>
        </nav>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Konfirmasi tambahan dengan JavaScript
document.querySelector('form').addEventListener('submit', function(e) {
    const confirmed = confirm('Apakah Anda benar-benar yakin ingin menghapus pesanan #<?= $pesanan_data['id'] ?>?\n\nTindakan ini tidak dapat dibatalkan!');
    if (!confirmed) {
        e.preventDefault();
    }
});

// Auto focus pada tombol batal untuk keamanan
document.addEventListener('DOMContentLoaded', function() {
    document.querySelector('.btn-secondary-custom').focus();
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Escape key untuk batal
    if (e.key === 'Escape') {
        window.location.href = 'sadmin_pesanan.php<?= $return_status ? '?status=' . urlencode($return_status) : '' ?>';
    }
});
</script>

</body>
</html>