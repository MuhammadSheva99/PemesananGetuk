<?php
session_start();

// Cek apakah user sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: user_login.php");
    exit();
}

// Tambahkan koneksi database dan hitung total keranjang
include '../koneksi.php'; // Menggunakan file koneksi.php yang sudah ada

// Hitung total item di keranjang untuk user yang sedang login
$user_id = $_SESSION['user_id'];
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
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Getuk Mbah Tambah</title>
  <link href="../asset/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <style>
    html, body {
      margin: 0;
      padding: 0;
    }

    .hero {
      background: url('https://www.cimbniaga.co.id/content/dam/cimb/inspirasi/getuk.webp') center center/cover no-repeat;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      color: white;
      position: relative;
      padding-bottom: 50px;
    }

    .hero::before {
      content: "";
      position: absolute;
      top: 0; left: 0; right: 0; bottom: 0;
      background: rgba(0, 0, 0, 0.5);
    }

    .hero-content {
      position: relative;
      z-index: 1;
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
                <li class="nav-item"><a class="nav-link active" href="user_home.php"><i class="fas fa-home"></i> Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="user_produk.php"><i class="fas fa-tags"></i> Produk Kami</a></li>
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
          <a class="nav-link" href="user_profil.php">
            <i class="fas fa-user-circle fa-lg"></i>
          </a>
        </li>
      </ul>
        </div>
    </div>
</nav>

  <!-- Hero Section -->
  <div class="hero">
    <div class="hero-content">
      <h1 class="display-4 fw-bold">Selamat datang di <br>Getuk Mbah Tambah</h1>
      <a href="user_produk.php" class="btn btn-light btn-lg mt-4">Produk Kami</a>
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

  <script src="../asset/js/bootstrap.bundle.min.js"></script>
</body>
</html>