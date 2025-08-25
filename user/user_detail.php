<?php
session_start();
require '../koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

// Cek apakah ada parameter ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: user_produk.php");
    exit();
}

$produk_id = (int)$_GET['id'];

// Ambil detail produk berdasarkan ID
$query = "SELECT * FROM produk WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $produk_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Cek apakah produk ditemukan
if (mysqli_num_rows($result) == 0) {
    header("Location: user_produk.php");
    exit();
}

$produk = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Hitung total item di keranjang untuk badge
$total_cart = 0;
$user_id = $_SESSION['user_id'];
$cart_query = "SELECT SUM(jumlah) as total FROM keranjang WHERE user_id = ?";
$cart_stmt = mysqli_prepare($conn, $cart_query);
mysqli_stmt_bind_param($cart_stmt, "i", $user_id);
mysqli_stmt_execute($cart_stmt);
$cart_result = mysqli_stmt_get_result($cart_stmt);
$cart_data = mysqli_fetch_assoc($cart_result);
$total_cart = $cart_data['total'] ?? 0;
mysqli_stmt_close($cart_stmt);

// Handle tambah ke keranjang
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_keranjang'])) {
    $jumlah = (int)$_POST['jumlah'];
    $user_id = $_SESSION['user_id'];
    
    if ($jumlah > 0) {
        // Cek apakah produk sudah ada di keranjang
        $check_query = "SELECT id, jumlah FROM keranjang WHERE user_id = ? AND produk_id = ?";
        $check_stmt = mysqli_prepare($conn, $check_query);
        mysqli_stmt_bind_param($check_stmt, "ii", $user_id, $produk_id);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Update jumlah jika produk sudah ada
            $existing = mysqli_fetch_assoc($check_result);
            $new_jumlah = $existing['jumlah'] + $jumlah;
            
            $update_query = "UPDATE keranjang SET jumlah = ? WHERE user_id = ? AND produk_id = ?";
            $update_stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($update_stmt, "iii", $new_jumlah, $user_id, $produk_id);
            mysqli_stmt_execute($update_stmt);
            mysqli_stmt_close($update_stmt);
        } else {
            // Insert produk baru ke keranjang
            $insert_query = "INSERT INTO keranjang (user_id, produk_id, jumlah) VALUES (?, ?, ?)";
            $insert_stmt = mysqli_prepare($conn, $insert_query);
            mysqli_stmt_bind_param($insert_stmt, "iii", $user_id, $produk_id, $jumlah);
            mysqli_stmt_execute($insert_stmt);
            mysqli_stmt_close($insert_stmt);
        }
        
        mysqli_stmt_close($check_stmt);
        
        // Redirect ke keranjang setelah berhasil menambah
        header("Location: user_keranjang.php");
        exit();
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Detail Produk - Getuk Mbah Tambah</title>
  <link href="../asset/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
  <style>
    .quantity-box {
      max-width: 120px;
    }
    input[type=number]::-webkit-inner-spin-button,
    input[type=number]::-webkit-outer-spin-button {
      -webkit-appearance: none;
      margin: 0;
    }
    input[type=number] {
      -moz-appearance: textfield;
    }
    .cart-badge {
      position: relative;
    }
    .cart-badge .badge {
      position: absolute;
      top: -5px;
      right: -10px;
      background-color: #dc3545;
      color: white;
      border-radius: 50%;
      padding: 2px 6px;
      font-size: 0.75rem;
      min-width: 18px;
      text-align: center;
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

<!-- Detail Produk -->
<div class="container my-5">
  <h2 class="mb-4 text-center">Detail Produk</h2>

  <div class="row">
    <div class="col-md-5">
      <img src="../asset/img/<?= htmlspecialchars($produk['gambar']) ?>" alt="<?= htmlspecialchars($produk['nama_produk']) ?>" class="img-fluid rounded shadow">
    </div>
    <div class="col-md-7">
      <h3><?= htmlspecialchars($produk['nama_produk']) ?></h3>
      <p><?= htmlspecialchars($produk['deskripsi']) ?></p>
      <p><strong>Harga Satuan:</strong> Rp <span id="harga-satuan"><?= number_format($produk['harga'], 0, ',', '.') ?></span></p>

      <form method="POST" action="">
        <div class="mb-3">
          <label class="form-label">Jumlah:</label>
          <div class="input-group quantity-box">
            <button class="btn btn-outline-secondary" type="button" id="minusBtn">−</button>
            <input type="number" name="jumlah" id="quantity" class="form-control text-center" value="1" min="1" required>
            <button class="btn btn-outline-secondary" type="button" id="plusBtn">+</button>
          </div>
        </div>

        <p class="mt-3"><strong>Total Harga:</strong> Rp <span id="total-harga"><?= number_format($produk['harga'], 0, ',', '.') ?></span></p>

        <!-- Tombol Tambah ke Keranjang -->
        <button type="submit" name="tambah_keranjang" class="btn btn-success w-100 mt-3">
          <i class="fas fa-cart-plus"></i> Tambah ke Keranjang
        </button>
      </form>

      <!-- Tombol Lihat Keranjang -->
      <a href="user_keranjang.php" class="btn btn-info w-100 mt-2">
        <i class="fas fa-shopping-cart"></i> Lihat Keranjang
      </a>

      <!-- Tombol Kembali -->
      <a href="user_produk.php" class="btn btn-secondary w-100 mt-2">Kembali ke Produk</a>
    </div>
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
  const hargaSatuan = <?= $produk['harga'] ?>;

  // Fungsi untuk menghitung total harga
  function updateTotal() {
    let qty = parseInt(document.getElementById('quantity').value);
    if (isNaN(qty) || qty < 1) {
      qty = 1;
      document.getElementById('quantity').value = qty;
    }
    const totalHarga = hargaSatuan * qty;
    document.getElementById('total-harga').textContent = totalHarga.toLocaleString('id-ID');
  }

  // Event listener untuk tombol +/- 
  document.getElementById('plusBtn').addEventListener('click', () => {
    const quantityInput = document.getElementById('quantity');
    quantityInput.value = parseInt(quantityInput.value) + 1;
    updateTotal();
  });

  document.getElementById('minusBtn').addEventListener('click', () => {
    const quantityInput = document.getElementById('quantity');
    const currentValue = parseInt(quantityInput.value);
    if (currentValue > 1) {
      quantityInput.value = currentValue - 1;
      updateTotal();
    }
  });

  // Update total saat input quantity berubah
  document.getElementById('quantity').addEventListener('input', updateTotal);
  document.getElementById('quantity').addEventListener('change', updateTotal);
</script>

</body>
</html>