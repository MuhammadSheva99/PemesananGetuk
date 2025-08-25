<?php
session_start();
require '../koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle AJAX requests untuk update keranjang
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] == 'update_quantity') {
        $keranjang_id = (int)$_POST['keranjang_id'];
        $jumlah = (int)$_POST['jumlah'];
        
        if ($jumlah > 0) {
            $query = "UPDATE keranjang SET jumlah = ? WHERE id = ? AND user_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'iii', $jumlah, $keranjang_id, $user_id);
            $success = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            
            echo json_encode(['success' => $success]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Jumlah harus lebih dari 0']);
        }
        exit();
    }
    
    if ($_POST['action'] == 'remove_item') {
        $keranjang_id = (int)$_POST['keranjang_id'];
        
        $query = "DELETE FROM keranjang WHERE id = ? AND user_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'ii', $keranjang_id, $user_id);
        $success = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        echo json_encode(['success' => $success]);
        exit();
    }
    
    if ($_POST['action'] == 'clear_cart') {
        $query = "DELETE FROM keranjang WHERE user_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        $success = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        echo json_encode(['success' => $success]);
        exit();
    }
}

// Ambil data keranjang user
$query = "
    SELECT k.id as keranjang_id, k.jumlah, k.created_at,
           p.id as produk_id, p.nama_produk, p.harga, p.gambar, p.deskripsi
    FROM keranjang k
    JOIN produk p ON k.produk_id = p.id
    WHERE k.user_id = ?
    ORDER BY k.created_at DESC
";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$keranjang_items = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Hitung total
$total_qty = 0;
$total_harga = 0;
foreach ($keranjang_items as $item) {
    $total_qty += $item['jumlah'];
    $total_harga += $item['jumlah'] * $item['harga'];
}

// TAMBAHKAN BARIS INI untuk mengatasi error
$total_cart = $total_qty;

// Ambil data user untuk form checkout
$query_user = "SELECT * FROM users WHERE id = ?";
$stmt_user = mysqli_prepare($conn, $query_user);
mysqli_stmt_bind_param($stmt_user, 'i', $user_id);
mysqli_stmt_execute($stmt_user);
$user_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_user));
mysqli_stmt_close($stmt_user);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - Getuk Mbah Tambah</title>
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
        .cart-item {
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
            background: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .cart-item:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }
        
        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quantity-btn {
            width: 35px;
            height: 35px;
            border: 1px solid #dee2e6;
            background: #f8f9fa;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .quantity-btn:hover {
            background: #e9ecef;
            border-color: #adb5bd;
        }
        
        .quantity-input {
            width: 60px;
            text-align: center;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            padding: 8px;
        }
        
        .total-summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            padding: 25px;
            position: sticky;
            top: 20px;
        }
        
        .minimum-order-alert {
            border-left: 4px solid #ffc107;
            background-color: #fff3cd;
            border-radius: 8px;
        }
        
        .checkout-form {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 25px;
            margin-top: 20px;
        }
        
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        
        .loading-spinner {
            background: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
        }
    </style>
</head>
<body>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="loading-spinner">
        <div class="spinner-border text-primary" role="status"></div>
        <div class="mt-3">Memproses...</div>
    </div>
</div>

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
                  <a class="nav-link cart-badge active" href="user_keranjang.php">
                    <i class="fas fa-shopping-cart"></i> Keranjang
                    <?php if ($total_cart > 0): ?>
                      <span class="badge"><?= $total_cart ?></span>
                    <?php endif; ?>
                  </a>
                </li>
                <li class="nav-item"><a class="nav-link" href="user_riwayat_pesanan.php"><i class="fas fa-history"></i> Riwayat Pesanan</a></li>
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
    <div class="row">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3><i class="fas fa-shopping-cart me-2"></i>Keranjang Belanja</h3>
                <?php if (!empty($keranjang_items)): ?>
                    <button class="btn btn-outline-danger" onclick="clearCart()">
                        <i class="fas fa-trash me-1"></i>Kosongkan Keranjang
                    </button>
                <?php endif; ?>
            </div>

            <?php if (empty($keranjang_items)): ?>
                <!-- Keranjang Kosong -->
                <div class="text-center py-5">
                    <i class="fas fa-shopping-cart fa-5x text-muted mb-3"></i>
                    <h4 class="text-muted">Keranjang Belanja Kosong</h4>
                    <p class="text-muted mb-4">Belum ada produk yang ditambahkan ke keranjang. Ayo mulai berbelanja!</p>
                    <a href="user_produk.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-shopping-bag me-2"></i>Mulai Belanja
                    </a>
                </div>
            <?php else: ?>
                <!-- Daftar Item Keranjang -->
                <div id="cartItems">
                    <?php foreach ($keranjang_items as $item): ?>
                        <div class="cart-item" data-keranjang-id="<?= $item['keranjang_id'] ?>">
                            <div class="row align-items-center">
                                <div class="col-md-2">
                                    <?php if (!empty($item['gambar'])): ?>
                                        <img src="../asset/img/<?= htmlspecialchars($item['gambar']) ?>" 
                                             alt="<?= htmlspecialchars($item['nama_produk']) ?>" 
                                             class="product-image">
                                    <?php else: ?>
                                        <div class="product-image bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-image text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-4">
                                    <h5 class="mb-1"><?= htmlspecialchars($item['nama_produk']) ?></h5>
                                    <p class="text-muted mb-0 small"><?= htmlspecialchars($item['deskripsi']) ?></p>
                                    <strong class="text-primary">Rp <?= number_format($item['harga'], 0, ',', '.') ?></strong>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small">Jumlah:</label>
                                    <div class="quantity-controls">
                                        <div class="quantity-btn" onclick="updateQuantity(<?= $item['keranjang_id'] ?>, <?= $item['jumlah'] - 1 ?>)">
                                            <i class="fas fa-minus"></i>
                                        </div>
                                        <input type="number" 
                                               class="quantity-input" 
                                               value="<?= $item['jumlah'] ?>" 
                                               min="1" 
                                               max="100"
                                               onchange="updateQuantity(<?= $item['keranjang_id'] ?>, this.value)">
                                        <div class="quantity-btn" onclick="updateQuantity(<?= $item['keranjang_id'] ?>, <?= $item['jumlah'] + 1 ?>)">
                                            <i class="fas fa-plus"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="text-end">
                                        <strong class="text-success">
                                            Rp <?= number_format($item['jumlah'] * $item['harga'], 0, ',', '.') ?>
                                        </strong>
                                    </div>
                                </div>
                                <div class="col-md-1">
                                    <button class="btn btn-outline-danger btn-sm" 
                                            onclick="removeItem(<?= $item['keranjang_id'] ?>)"
                                            title="Hapus item">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        
        <?php if (!empty($keranjang_items)): ?>
        <div class="col-lg-4">
            <!-- Ringkasan Pesanan -->
            <div class="total-summary">
                <h4 class="mb-3"><i class="fas fa-receipt me-2"></i>Ringkasan Pesanan</h4>
                <div class="d-flex justify-content-between mb-2">
                    <span>Total Pesanan:</span>
                    <strong id="totalQty"><?= $total_qty ?> pcs</strong>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span>Total Harga:</span>
                    <strong id="totalHarga">Rp <?= number_format($total_harga, 0, ',', '.') ?></strong>
                </div>
                <hr class="bg-white">
                
                <?php if ($total_qty < 5): ?>
                    <div class="alert alert-warning minimum-order-alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Minimum Order: 5 pcs</strong><br>
                        <small>Tambah <?= 5 - $total_qty ?> pcs lagi untuk dapat memesan</small>
                    </div>
                    <button class="btn btn-light w-100" disabled>
                        <i class="fas fa-shopping-cart me-2"></i>Minimum 75 pcs
                    </button>
                <?php else: ?>
                     <a href="user_pesanan.php" class="btn btn-light w-100">
        <i class="fas fa-credit-card me-2"></i>Lanjut ke Checkout
    </a>
                <?php endif; ?>
            </div>

            <?php if ($total_qty >= 5): ?>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

 <!-- Footer -->
  <footer class="text-white py-5 bg-primary">
    <div class="container">
      <div class="row gy-4">
        <div class="col-md-4 text-center text-md-start">
          <h5 class="fw-bold">Getuk Mbah Tambah</h5>
          <p class="mb-0">Jl. HOS. Cokroaminoto No 80A,Mlatinorowito,</p>
          <p>Kecamatan Kota, Kabupaten Kudus, 59319</p>
        </div>
        <div class="col-md-4 text-center text-md-start">
          <h6 class="fw-bold">Navigasi</h6>
          <ul class="list-unstyled mb-0">
            <li><a href="user_home.php" class="text-white text-decoration-none">Beranda</a></li>
            <li><a href="user_produk.php" class="text-white text-decoration-none">Produk Kami</a></li>
          </ul>
        </div>
        <div class="col-md-4 text-center text-md-start">
          <h6 class="fw-bold">Hubungi Kami</h6>
          <p class="mb-1">✉️ getukmbahtambah@gmail.com</p>
          <p class="mb-0">
            <img src="https://cdn-icons-png.flaticon.com/512/733/733585.png" width="20" alt="WhatsApp" style="margin-right: 8px;">
            085866185647
          </p>
        </div>
      </div>
    </div>
  </footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showLoading() {
    document.getElementById('loadingOverlay').style.display = 'flex';
}

function hideLoading() {
    document.getElementById('loadingOverlay').style.display = 'none';
}

function updateQuantity(keranjangId, newQuantity) {
    if (newQuantity < 1) {
        if (confirm('Hapus item ini dari keranjang?')) {
            removeItem(keranjangId);
        }
        return;
    }
    
    showLoading();
    
    fetch('user_keranjang.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=update_quantity&keranjang_id=${keranjangId}&jumlah=${newQuantity}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            location.reload();
        } else {
            alert('Gagal mengupdate jumlah: ' + (data.message || 'Terjadi kesalahan'));
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        alert('Terjadi kesalahan saat mengupdate keranjang');
    });
}

function removeItem(keranjangId) {
    if (!confirm('Yakin ingin menghapus item ini dari keranjang?')) {
        return;
    }
    
    showLoading();
    
    fetch('user_keranjang.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=remove_item&keranjang_id=${keranjangId}`
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            location.reload();
        } else {
            alert('Gagal menghapus item dari keranjang');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        alert('Terjadi kesalahan saat menghapus item');
    });
}

function clearCart() {
    if (!confirm('Yakin ingin mengosongkan seluruh keranjang?')) {
        return;
    }
    
    showLoading();
    
    fetch('user_keranjang.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=clear_cart'
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            location.reload();
        } else {
            alert('Gagal mengosongkan keranjang');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        alert('Terjadi kesalahan saat mengosongkan keranjang');
    });
}

function showCheckoutForm() {
    document.getElementById('checkoutForm').style.display = 'block';
    document.getElementById('checkoutForm').scrollIntoView({ behavior: 'smooth' });
}

function hideCheckoutForm() {
    document.getElementById('checkoutForm').style.display = 'none';
}

function togglePengiriman() {
    const antarRadio = document.getElementById('antar');
    const pengirimanForm = document.getElementById('pengirimanForm');
    
    if (antarRadio.checked) {
        pengirimanForm.style.display = 'block';
        document.querySelector('input[name="kota_tujuan"]').required = true;
        document.querySelector('textarea[name="alamat_pengiriman"]').required = true;
    } else {
        pengirimanForm.style.display = 'none';
        document.querySelector('input[name="kota_tujuan"]').required = false;
        document.querySelector('textarea[name="alamat_pengiriman"]').required = false;
    }
}

// Handle form submission
document.getElementById('orderForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (!confirm('Yakin ingin membuat pesanan ini?')) {
        return;
    }
    
    showLoading();
    
    const formData = new FormData(this);
    
    fetch('proses_checkout.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            alert('Pesanan berhasil dibuat!');
            window.location.href = 'user_riwayat_pesanan.php?pesanan_baru=true';
        } else {
            alert('Gagal membuat pesanan: ' + (data.message || 'Terjadi kesalahan'));
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        alert('Terjadi kesalahan saat membuat pesanan');
    });
});

// Set minimum date to tomorrow
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date();
    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    
    const dateInput = document.querySelector('input[name="tanggal_pengiriman"]');
    if (dateInput) {
        dateInput.min = tomorrow.toISOString().split('T')[0];
    }
});
</script>

</body>
</html>