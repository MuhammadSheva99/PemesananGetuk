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
$pesanan_id = $_GET['id'] ?? 0;
$message = '';
$message_type = '';

// Validasi pesanan ID
if (!$pesanan_id) {
    header("Location: user_riwayat_pesanan.php");
    exit();
}

// Ambil data pesanan
$query_pesanan = "
    SELECT p.*, u.nama_lengkap, u.email, u.no_hp
    FROM pesanan p
    JOIN users u ON p.user_id = u.id
    WHERE p.id = ? AND p.user_id = ?
";
$stmt_pesanan = mysqli_prepare($conn, $query_pesanan);
mysqli_stmt_bind_param($stmt_pesanan, 'ii', $pesanan_id, $user_id);
mysqli_stmt_execute($stmt_pesanan);
$result_pesanan = mysqli_stmt_get_result($stmt_pesanan);
$pesanan = mysqli_fetch_assoc($result_pesanan);
mysqli_stmt_close($stmt_pesanan);

// Validasi pesanan
if (!$pesanan) {
    header("Location: user_riwayat_pesanan.php");
    exit();
}

// Cek status pesanan - hanya bisa upload jika status 'disetujui'
if ($pesanan['status'] !== 'disetujui') {
    $message = 'Upload bukti pembayaran hanya dapat dilakukan jika pesanan sudah disetujui admin.';
    $message_type = 'warning';
}

// Ambil detail pesanan
$query_detail = "
    SELECT pd.*, p.gambar, p.nama_produk
    FROM pesanan_detail pd
    LEFT JOIN produk p ON pd.produk_id = p.id
    WHERE pd.pesanan_id = ?
    ORDER BY pd.id
";

$stmt_detail = mysqli_prepare($conn, $query_detail);
mysqli_stmt_bind_param($stmt_detail, 'i', $pesanan_id);
mysqli_stmt_execute($stmt_detail);
$result_detail = mysqli_stmt_get_result($stmt_detail);
$detail_pesanan = mysqli_fetch_all($result_detail, MYSQLI_ASSOC);
mysqli_stmt_close($stmt_detail);

// Handle upload bukti pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_bukti'])) {
    
    if ($pesanan['status'] !== 'disetujui') {
        $message = 'Pesanan belum disetujui admin. Tidak dapat upload bukti pembayaran.';
        $message_type = 'error';
    } else {
        
        $upload_dir = '../uploads/';
        
        // Buat direktori jika belum ada
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Validasi file upload
        if (!isset($_FILES['bukti_transfer']) || $_FILES['bukti_transfer']['error'] !== UPLOAD_ERR_OK) {
            $message = 'Pilih file bukti pembayaran terlebih dahulu.';
            $message_type = 'error';
        } else {
            $file = $_FILES['bukti_transfer'];
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            // Validasi tipe file
            if (!in_array($file['type'], $allowed_types)) {
                $message = 'Tipe file tidak valid. Hanya diperbolehkan JPG, PNG, GIF.';
                $message_type = 'error';
            }
            // Validasi ukuran file
            elseif ($file['size'] > $max_size) {
                $message = 'Ukuran file terlalu besar. Maksimal 5MB.';
                $message_type = 'error';
            } else {
                // Generate nama file unik
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $new_filename = 'bukti_' . $pesanan['no_pesanan'] . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                // Upload file
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    
                    // Hapus file lama jika ada
                    if (!empty($pesanan['bukti_transfer']) && file_exists($upload_dir . $pesanan['bukti_transfer'])) {
                        unlink($upload_dir . $pesanan['bukti_transfer']);
                    }
                    
                    // Update database
                    $query_update = "
                        UPDATE pesanan 
                        SET bukti_transfer = ?, status = 'menunggu_verifikasi', updated_at = NOW()
                        WHERE id = ? AND user_id = ?
                    ";
                    $stmt_update = mysqli_prepare($conn, $query_update);
                    mysqli_stmt_bind_param($stmt_update, 'sii', $new_filename, $pesanan_id, $user_id);
                    
                    if (mysqli_stmt_execute($stmt_update)) {
                        $message = 'Bukti pembayaran berhasil diupload! Pesanan Anda akan diverifikasi oleh admin.';
                        $message_type = 'success';
                        
                        // Update data pesanan
                        $pesanan['bukti_transfer'] = $new_filename;
                        $pesanan['status'] = 'menunggu_verifikasi';
                        
                    } else {
                        $message = 'Gagal menyimpan data ke database: ' . mysqli_error($conn);
                        $message_type = 'error';
                        
                        // Hapus file yang sudah diupload
                        if (file_exists($upload_path)) {
                            unlink($upload_path);
                        }
                    }
                    mysqli_stmt_close($stmt_update);
                    
                } else {
                    $message = 'Gagal mengupload file. Silakan coba lagi.';
                    $message_type = 'error';
                }
            }
        }
    }
}

// Function untuk status badge
function getStatusBadge($status) {
    $status = strtolower(trim($status));
    $statusMap = [
        'pending' => '<span class="badge bg-warning">Menunggu Konfirmasi</span>',
        'disetujui' => '<span class="badge bg-success">Disetujui - Silakan Bayar</span>',
        'menunggu_verifikasi' => '<span class="badge bg-info">Menunggu Verifikasi</span>',
        'diproses' => '<span class="badge bg-primary">Diproses</span>',
        'dikirim' => '<span class="badge bg-info">Dikirim</span>',
        'selesai' => '<span class="badge bg-success">Selesai</span>',
        'ditolak' => '<span class="badge bg-danger">Ditolak</span>'
    ];
    return $statusMap[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Bukti Pembayaran - Getuk Mbah Tambah</title>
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
        .order-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
        }
        
        .payment-info {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            border-left: 4px solid #28a745;
        }
        
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            background: #f8f9fa;
            transition: all 0.3s ease;
        }
        
        .upload-area:hover {
            border-color: #667eea;
            background: #f0f4ff;
        }
        
        .upload-area.dragover {
            border-color: #28a745;
            background: #f0fff4;
        }
        
        .product-item {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            border: 1px solid #e9ecef;
        }
        
        .product-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
        }
        
        .preview-image {
            max-width: 200px;
            max-height: 200px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        
        .bank-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .copy-button {
            background: none;
            border: none;
            color: #007bff;
            cursor: pointer;
            font-size: 0.9em;
        }
        
        .copy-button:hover {
            color: #0056b3;
        }
        
        .qr-code {
            max-width: 200px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 10px;
            background: white;
        }
        
        .shipping-info {
            background: #e7f3ff;
            border: 1px solid #bee5eb;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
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
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="user_riwayat_pesanan.php">Riwayat Pesanan</a></li>
            <li class="breadcrumb-item active" aria-current="page">Upload Bukti Pembayaran</li>
        </ol>
    </nav>

    <!-- Alert Messages -->
    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $message_type === 'success' ? 'success' : ($message_type === 'error' ? 'danger' : 'warning') ?> alert-dismissible fade show" role="alert">
            <i class="fas fa-<?= $message_type === 'success' ? 'check-circle' : ($message_type === 'error' ? 'exclamation-triangle' : 'info-circle') ?> me-2"></i>
            <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Order Header -->
    <div class="order-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h4 class="mb-2"><i class="fas fa-receipt me-2"></i>Pesanan <?= htmlspecialchars($pesanan['no_pesanan']) ?></h4>
                <p class="mb-1"><i class="fas fa-calendar me-2"></i>Tanggal: <?= date('d F Y', strtotime($pesanan['tanggal_pesan'])) ?></p>
                <p class="mb-1"><i class="fas fa-truck me-2"></i>Pengiriman: 
                    <?php if($pesanan['tanggal_pengiriman']): ?>
                        <?= date('d F Y', strtotime($pesanan['tanggal_pengiriman'])) ?>
                        <?php if($pesanan['jam_pengiriman']): ?>
                            <?= date('H:i', strtotime($pesanan['jam_pengiriman'])) ?>
                        <?php endif; ?>
                    <?php else: ?>
                        Belum ditentukan
                    <?php endif; ?>
                </p>
                <p class="mb-0"><i class="fas fa-user me-2"></i>Pemesan: <?= htmlspecialchars($pesanan['nama_lengkap']) ?></p>
            </div>
            <div class="col-md-4 text-end">
                <div class="mb-2"><?= getStatusBadge($pesanan['status']) ?></div>
                <h5 class="mb-0">Total: <strong>Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?></strong></h5>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Detail Pesanan -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Detail Pesanan</h5>
                </div>
                <div class="card-body">
                    <?php foreach ($detail_pesanan as $detail): ?>
                        <div class="product-item">
                            <div class="row align-items-center">
                                <div class="col-md-1">
                                    <?php if (!empty($detail['gambar'])): ?>
                                        <img src="../asset/img/<?= htmlspecialchars($detail['gambar']) ?>" 
                                             alt="<?= htmlspecialchars($detail['nama_produk']) ?>" 
                                             class="product-image">
                                    <?php else: ?>
                                        <div class="product-image bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-image text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-5">
                                    <strong><?= htmlspecialchars($detail['nama_produk']) ?></strong>
                                </div>
                                <div class="col-md-2 text-center">
                                    <?= $detail['jumlah'] ?> pcs
                                </div>
                                <div class="col-md-2 text-end">
                                    Rp <?= number_format($detail['harga_satuan'], 0, ',', '.') ?>
                                </div>
                                <div class="col-md-2 text-end">
                                    <strong>Rp <?= number_format($detail['subtotal'], 0, ',', '.') ?></strong>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <hr>
                    <div class="row">
                        <div class="col-md-8"></div>
                        <div class="col-md-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <span>Rp <?= number_format($pesanan['total_harga'] - $pesanan['ongkir'], 0, ',', '.') ?></span>
                            </div>
                            <?php if ($pesanan['ongkir'] > 0): ?>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Ongkir:</span>
                                    <span>Rp <?= number_format($pesanan['ongkir'], 0, ',', '.') ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex justify-content-between">
                                <strong>Total:</strong>
                                <strong>Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Upload Bukti Pembayaran -->
            <?php if ($pesanan['status'] === 'disetujui'): ?>
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-upload me-2"></i>Upload Bukti Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="upload-area" id="uploadArea">
                                <input type="file" name="bukti_transfer" id="buktiTransfer" accept="image/*" required style="display: none;">
                                <div id="uploadContent">
                                    <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                                    <h5>Pilih File Bukti Pembayaran</h5>
                                    <p class="text-muted mb-3">Klik untuk memilih file atau drag & drop</p>
                                    <button type="button" class="btn btn-primary" onclick="document.getElementById('buktiTransfer').click()">
                                        <i class="fas fa-folder-open me-2"></i>Pilih File
                                    </button>
                                    <p class="small text-muted mt-2">Format: JPG, PNG, GIF (Max: 5MB)</p>
                                </div>
                                <div id="previewArea" style="display: none;">
                                    <img id="previewImage" class="preview-image mb-3" alt="Preview">
                                    <div>
                                        <button type="button" class="btn btn-outline-secondary btn-sm me-2" onclick="changeFile()">
                                            <i class="fas fa-edit me-1"></i>Ganti File
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeFile()">
                                            <i class="fas fa-trash me-1"></i>Hapus
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 mt-3">
                                <button type="submit" name="upload_bukti" class="btn btn-success btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>Upload Bukti Pembayaran
                                </button>
                                <a href="user_riwayat_pesanan.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Kembali ke Riwayat Pesanan
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Bukti Pembayaran yang Sudah Diupload -->
            <?php if (!empty($pesanan['bukti_transfer'])): ?>
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-image me-2"></i>Bukti Pembayaran</h5>
                    </div>
                    <div class="card-body text-center">
                        <img src="../uploads/<?= htmlspecialchars($pesanan['bukti_transfer']) ?>" 
                             alt="Bukti Pembayaran" 
                             class="img-fluid" 
                             style="max-height: 400px; border-radius: 8px;">
                        <p class="text-muted mt-2">Bukti pembayaran telah diupload dan sedang diverifikasi</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-4">
            <!-- Informasi Pembayaran -->
            <div class="payment-info mb-4">
                <h5 class="mb-3"><i class="fas fa-info-circle me-2"></i>Informasi Pembayaran</h5>
                
                <div class="bank-info">
                    <h6><i class="fas fa-university me-2"></i>Rekening Pembayaran</h6>
                    <p class="mb-1"><strong>Bank BNI</strong></p>
                    <p class="mb-1">No. Rekening: <strong>404793786</strong> 
                        <button class="copy-button" onclick="copyToClipboard('404793786')" title="Copy nomor rekening">
                            <i class="fas fa-copy"></i>
                        </button>
                    </p>
                    <p class="mb-0">a.n. <strong>AHMAD YUSUF</strong></p>
                </div>

                <div class="bank-info">
                    <h6><i class="fas fa-wallet me-2"></i>E-Wallet Dana</h6>
                    <p class="mb-1">No. Hp: <strong>082313355913</strong> 
                        <button class="copy-button" onclick="copyToClipboard('082313355913')" title="Copy nomor rekening">
                            <i class="fas fa-copy"></i>
                        </button>
                    </p>
                </div>

                <div class="alert alert-info">
                    <h6><i class="fas fa-exclamation-circle me-2"></i>Catatan Penting:</h6>
                    <ul class="mb-0 small">
                        <li>Transfer sesuai dengan jumlah total pesanan</li>
                        <li>Upload bukti pembayaran yang jelas</li>
                        <li>Pesanan akan diproses setelah pembayaran diverifikasi</li>
                        <li>Hubungi admin jika ada kendala pembayaran</li>
                    </ul>
                </div>
            </div>

            <!-- Informasi Pengiriman -->
            <?php if (!empty($pesanan['alamat_pengiriman'])): ?>
                <div class="shipping-info">
                    <h6><i class="fas fa-truck me-2"></i>Informasi Pengiriman</h6>
                    <p class="mb-1"><strong>Metode:</strong> <?= ucfirst($pesanan['metode_pengantaran']) ?></p>
                    <?php if ($pesanan['metode_pengantaran'] === 'antar'): ?>
                        <p class="mb-1"><strong>Kota:</strong> <?= htmlspecialchars($pesanan['kota_tujuan']) ?></p>
                        <p class="mb-1"><strong>Alamat:</strong></p>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($pesanan['alamat_pengiriman'])) ?></p>
                    <?php endif; ?>
                    <p class="mb-1"><strong>Tanggal:</strong> <?= date('d F Y', strtotime($pesanan['tanggal_pengiriman'])) ?></p>
                    <p class="mb-0"><strong>No. Telepon:</strong> <?= htmlspecialchars($pesanan['no_hp']) ?></p>
                    <?php if (!empty($pesanan['catatan_customer'])): ?>
                        <p class="mb-1"><strong>Catatan:</strong></p>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($pesanan['catatan_customer'])) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Kontak Admin -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-headset me-2"></i>Butuh Bantuan?</h6>
                </div>
                <div class="card-body">
                    <p class="mb-2">Hubungi admin jika ada kendala:</p>
                    <p class="mb-1">
                        <i class="fas fa-phone me-2"></i>
                        <a href="tel:+6281234567890" class="text-decoration-none">+62 812-3456-7890</a>
                    </p>
                    <p class="mb-0">
                        <i class="fab fa-whatsapp me-2"></i>
                        <a href="https://wa.me/6281234567890" target="_blank" class="text-decoration-none">WhatsApp</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// File Upload Handler
document.getElementById('buktiTransfer')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        showPreview(file);
    }
});

// Drag & Drop Handler
const uploadArea = document.getElementById('uploadArea');
if (uploadArea) {
    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        uploadArea.classList.add('dragover');
    });
    
    uploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
    });
    
    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            const file = files[0];
            if (file.type.startsWith('image/')) {
                document.getElementById('buktiTransfer').files = files;
                showPreview(file);
            } else {
                alert('Hanya file gambar yang diperbolehkan.');
            }
        }
    });
}

function showPreview(file) {
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('previewImage').src = e.target.result;
        document.getElementById('uploadContent').style.display = 'none';
        document.getElementById('previewArea').style.display = 'block';
    };
    reader.readAsDataURL(file);
}

function changeFile() {
    document.getElementById('buktiTransfer').click();
}

function removeFile() {
    document.getElementById('buktiTransfer').value = '';
    document.getElementById('uploadContent').style.display = 'block';
    document.getElementById('previewArea').style.display = 'none';
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        // Create temporary tooltip
        const tooltip = document.createElement('div');
        tooltip.textContent = 'Copied!';
        tooltip.style.cssText = `
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #28a745;
            color: white;
            padding: 8px 16px;
            border-radius: 4px;
            z-index: 9999;
            font-size: 14px;
        `;
        document.body.appendChild(tooltip);
        
        setTimeout(() => {
            document.body.removeChild(tooltip);
        }, 2000);
    }).catch(function() {
        alert('Gagal menyalin ke clipboard. Silakan salin manual: ' + text);
    });
}


// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});
</script>

</body>
</html>