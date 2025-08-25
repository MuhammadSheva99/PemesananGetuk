<?php
session_start();
require '../koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Ambil semua produk dari database
$query = "SELECT * FROM produk ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Ambil jumlah item di keranjang untuk badge
$query_cart = "SELECT SUM(jumlah) as total_cart FROM keranjang WHERE user_id = ?";
$stmt_cart = mysqli_prepare($conn, $query_cart);
mysqli_stmt_bind_param($stmt_cart, "i", $user_id);
mysqli_stmt_execute($stmt_cart);
$result_cart = mysqli_stmt_get_result($stmt_cart);
$cart_data = mysqli_fetch_assoc($result_cart);
$total_cart = $cart_data['total_cart'] ?? 0;

mysqli_stmt_close($stmt);
mysqli_stmt_close($stmt_cart);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Produk Kami - Getuk Mbah Tambah</title>
  <link href="../asset/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
  <style>
    .product-img {
      object-fit: cover;
      height: 200px;
      width: 100%;
      border-bottom: 1px solid #ddd;
    }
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
    .btn-cart {
      background: #28a745;
      border: none;
      color: white;
      transition: all 0.3s;
    }
    .btn-cart:hover {
      background: #218838;
      color: white;
      transform: translateY(-1px);
    }
    .quantity-control {
      max-width: 120px;
      margin: 10px auto;
    }
    .card {
      transition: transform 0.3s;
    }
    .card:hover {
      transform: translateY(-5px);
    }
    .cart-summary-card {
    transition: all 0.5s ease-out;
    }

    .fixed-bottom {
        z-index: 1000;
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
                <li class="nav-item"><a class="nav-link active" href="user_produk.php"><i class="fas fa-tags"></i> Produk Kami</a></li>
                <li class="nav-item">
                  <a class="nav-link cart-badge" href="user_keranjang.php">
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

<!-- Alert Messages -->
<div class="container mt-3">
  <div id="alertContainer"></div>
</div>

<!-- Produk -->
<div class="container my-5">
  <div class="text-center mb-4">
    <h2>Produk Kami</h2>
    <p class="text-muted">Pilih produk favorit Anda dan tambahkan ke keranjang</p>
    <div class="alert alert-info">
      <i class="fas fa-info-circle"></i> 
      <strong>Minimal Pemesanan:</strong> 5 pcs (bisa kombinasi berbagai produk)
    </div>
  </div>

  <div class="row">
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
      <div class="col-lg-4 col-md-6 mb-4">
        <div class="card shadow-sm h-100">
          <img src="../asset/img/<?= htmlspecialchars($row['gambar']) ?>" 
               class="product-img card-img-top" 
               alt="<?= htmlspecialchars($row['nama_produk']) ?>">
          
          <div class="card-body d-flex flex-column">
            <h5 class="card-title"><?= htmlspecialchars($row['nama_produk']) ?></h5>
            <p class="card-text text-muted">
            </p>
            <p class="card-text">
              <strong class="text-success fs-5">
                Rp <?= number_format($row['harga'], 0, ',', '.') ?>
              </strong>
              <small class="text-muted">/pcs</small>
            </p>

            <!-- Quantity Control -->
            <div class="quantity-control">
              <label class="form-label small">Jumlah:</label>
              <div class="input-group input-group-sm">
                <button class="btn btn-outline-secondary btn-minus" type="button" data-id="<?= $row['id'] ?>">
                  <i class="fas fa-minus"></i>
                </button>
                <input type="number" class="form-control text-center quantity-input" 
                       id="qty-<?= $row['id'] ?>" value="1" min="1" max="999">
                <button class="btn btn-outline-secondary btn-plus" type="button" data-id="<?= $row['id'] ?>">
                  <i class="fas fa-plus"></i>
                </button>
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="mt-auto">
              <div class="d-grid gap-2">
                <button class="btn btn-cart btn-add-to-cart" data-id="<?= $row['id'] ?>">
                  <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
                </button>
                <a href="user_detail.php?id=<?= $row['id'] ?>" class="btn btn-outline-primary btn-sm">
                  <i class="fas fa-eye"></i> Lihat Detail
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    <?php endwhile; ?>
  </div>

  <!-- Quick Cart Summary -->
  <?php if ($total_cart > 0): ?>
    <div class="fixed-bottom">
      <div class="container">
        <div class="row justify-content-end">
          <div class="col-md-4">
            <div class="card bg-success text-white mb-3">
              <div class="card-body text-center">
                <h6 class="mb-2">
                  <i class="fas fa-shopping-cart"></i> 
                  Keranjang: <?= $total_cart ?> items
                </h6>
                <a href="user_keranjang.php" class="btn btn-light btn-sm">
                  Lihat Keranjang <i class="fas fa-arrow-right"></i>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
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
document.addEventListener('DOMContentLoaded', function() {
    // Quantity controls
    document.querySelectorAll('.btn-plus').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const input = document.getElementById(`qty-${id}`);
            input.value = parseInt(input.value) + 1;
        });
    });

    document.querySelectorAll('.btn-minus').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const input = document.getElementById(`qty-${id}`);
            if (parseInt(input.value) > 1) {
                input.value = parseInt(input.value) - 1;
            }
        });
    });

    // Add to cart functionality
    document.querySelectorAll('.btn-add-to-cart').forEach(btn => {
        btn.addEventListener('click', function() {
            const produkId = this.dataset.id;
            const quantity = document.getElementById(`qty-${produkId}`).value;
            
            // Validasi quantity
            if (!quantity || quantity < 1) {
                showAlert('warning', 'Jumlah produk harus minimal 1');
                return;
            }
            
            // Disable button temporarily
            this.disabled = true;
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menambah...';
            
            // AJAX request to add to cart
            fetch('keranjang_action.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=add&produk_id=${produkId}&jumlah=${quantity}`
            })
            .then(response => {
                console.log('Response status:', response.status);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                return response.text(); // Ambil sebagai text dulu untuk debugging
            })
            .then(text => {
                console.log('Response text:', text);
                
                try {
                    const data = JSON.parse(text);
                    
                    if (data.success) {
                        showAlert('success', `${data.nama_produk} berhasil ditambahkan ke keranjang!`);
                        // Reset quantity to 1
                        document.getElementById(`qty-${produkId}`).value = 1;
                        
                        // Update cart badge dan dapatkan count terbaru
                        updateCartBadge().then((count) => {
                            // Tampilkan popup dengan count yang benar
                            showCartSummaryPopup(count);
                        });
                    } else {
                        showAlert('danger', data.message || 'Gagal menambahkan ke keranjang');
                    }
                    
                } catch (e) {
                    console.error('JSON parse error:', e);
                    console.error('Response was:', text);
                    showAlert('danger', 'Response dari server tidak valid');
                }
            })
            .catch(error => {
                console.error('Fetch error:', error);
                
                // Berikan pesan error yang lebih spesifik
                let errorMessage = 'Terjadi kesalahan jaringan';
                
                if (error.message.includes('Failed to fetch')) {
                    errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.';
                } else if (error.message.includes('HTTP error')) {
                    errorMessage = `Server error: ${error.message}`;
                } else if (error.message.includes('JSON')) {
                    errorMessage = 'Response dari server tidak valid';
                }
                
                showAlert('danger', errorMessage);
            })
            .finally(() => {
                // Re-enable button
                this.disabled = false;
                this.innerHTML = '<i class="fas fa-cart-plus"></i> Tambah ke Keranjang';
            });
        });
    });

    function showAlert(type, message) {
        const alertContainer = document.getElementById('alertContainer');
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show`;
        alert.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'exclamation-circle'}"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        alertContainer.appendChild(alert);
        
        // Auto dismiss after 5 seconds
        setTimeout(() => {
            if (alert.parentNode) {
                alert.remove();
            }
        }, 5000);
    }

    function updateCartBadge() {
        return fetch('get_cart_count.php')
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            const badge = document.querySelector('.cart-badge .badge');
            
            if (data.count > 0) {
                if (badge) {
                    badge.textContent = data.count;
                } else {
                    // Create badge if doesn't exist
                    const cartLink = document.querySelector('.cart-badge');
                    const newBadge = document.createElement('span');
                    newBadge.className = 'badge';
                    newBadge.textContent = data.count;
                    cartLink.appendChild(newBadge);
                }
                
                // Update cart summary di bottom
                updateCartSummary(data.count);
                // Return count untuk digunakan di showCartSummaryPopup
                return data.count;
            } else {
                // Remove badge if count is 0
                if (badge) {
                    badge.remove();
                }
                // Remove cart summary
                const cartSummary = document.querySelector('.fixed-bottom');
                if (cartSummary) {
                    cartSummary.style.display = 'none';
                }
                return 0;
            }
        })
        .catch(error => {
            console.error('Error updating cart badge:', error);
            return 0;
        });
    }
    
    function updateCartSummary(count) {
        let cartSummary = document.querySelector('.fixed-bottom');
        
        if (count > 0) {
            if (!cartSummary) {
                // Create cart summary if doesn't exist
                cartSummary = document.createElement('div');
                cartSummary.className = 'fixed-bottom';
                cartSummary.innerHTML = `
                    <div class="container">
                        <div class="row justify-content-end">
                            <div class="col-md-4">
                                <div class="card bg-success text-white mb-3">
                                    <div class="card-body text-center">
                                        <h6 class="mb-2">
                                            <i class="fas fa-shopping-cart"></i> 
                                            Keranjang: <span id="cart-count">${count}</span> items
                                        </h6>
                                        <a href="user_keranjang.php" class="btn btn-light btn-sm">
                                            Lihat Keranjang <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                document.body.appendChild(cartSummary);
            } else {
                // Update existing count
                const countElement = cartSummary.querySelector('#cart-count');
                if (countElement) {
                    countElement.textContent = count;
                }
                cartSummary.style.display = 'block';
            }
        }
    }
    
    // Fungsi untuk menampilkan cart summary popup dengan animasi
    // PERBAIKAN: Tambahkan parameter count
    function showCartSummaryPopup(count) {
        let cartSummary = document.querySelector('.fixed-bottom');
        
        if (!cartSummary) {
            // Jika belum ada, buat dengan count yang benar
            cartSummary = document.createElement('div');
            cartSummary.className = 'fixed-bottom';
            cartSummary.style.display = 'none';
            cartSummary.innerHTML = `
                <div class="container">
                    <div class="row justify-content-end">
                        <div class="col-md-4">
                            <div class="card bg-success text-white mb-3 cart-summary-card">
                                <div class="card-body text-center">
                                    <h6 class="mb-2">
                                        <i class="fas fa-shopping-cart"></i> 
                                        Keranjang: <span id="cart-count">${count}</span> items
                                    </h6>
                                    <a href="user_keranjang.php" class="btn btn-light btn-sm">
                                        Lihat Keranjang <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(cartSummary);
        } else {
            // Jika sudah ada, update count-nya
            const countElement = cartSummary.querySelector('#cart-count');
            if (countElement) {
                countElement.textContent = count;
            }
        }
        
        // Pastikan cart summary terlihat
        cartSummary.style.display = 'block';
        const card = cartSummary.querySelector('.cart-summary-card');
        
        // Reset posisi untuk animasi
        card.style.transform = 'translateY(100px)';
        card.style.opacity = '0';
        card.style.transition = 'all 0.5s ease-out';
        
        // Trigger animasi setelah element di-render
        setTimeout(() => {
            card.style.transform = 'translateY(0)';
            card.style.opacity = '1';
        }, 50);
    }
});
</script>

</body>
</html>