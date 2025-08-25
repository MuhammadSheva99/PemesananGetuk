<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Getuk Mbah Tambah</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet"/>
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

    .product-img {
      height: 250px;
      object-fit: cover;
      transition: transform 0.3s ease;
    }

    .card:hover .product-img {
      transform: scale(1.05);
    }

    .card {
      transition: all 0.3s ease;
      border: none;
      border-radius: 15px;
    }

    .card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    }

    .btn-cart {
      background: linear-gradient(135deg, #28a745, #20c997);
      border: none;
      color: white;
      transition: all 0.3s ease;
    }

    .btn-cart:hover {
      background: linear-gradient(135deg, #20c997, #28a745);
      transform: translateY(-2px);
      color: white;
    }

    .quantity-control {
      margin-bottom: 15px;
    }

    .input-group-sm .form-control {
      font-size: 0.875rem;
    }

    .btn-minus, .btn-plus {
      width: 40px;
    }

    .products-section {
      padding: 80px 0;
      background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    }

    .section-title {
      text-align: center;
      margin-bottom: 50px;
    }

    .section-title h2 {
      color: #00796b;
      font-weight: bold;
      font-size: 2.5rem;
    }

    .section-title p {
      color: #6c757d;
      font-size: 1.1rem;
    }

    .price-badge {
      background: linear-gradient(135deg, #28a745, #20c997);
      color: white;
      padding: 5px 10px;
      border-radius: 20px;
      font-weight: bold;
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
        <li class="nav-item"><a class="nav-link active" href="#"><i class="fas fa-home"></i> Beranda</a></li>
        <li class="nav-item"><a class="nav-link" href="#products"><i class="fas fa-tags"></i> Produk</a></li>
        <li class="nav-item"><a class="nav-link" href="../getuk/user/user_login.php"><i class="fas fa-sign-in-alt"></i> Login</a></li>
        <li class="nav-item"><a class="nav-link" href="../getuk/user/user_register.php"><i class="fas fa-user-plus"></i> Daftar</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- Hero Section -->
<div class="hero">
  <div class="hero-content">
    <h1 class="display-4 fw-bold">Selamat datang di <br>Getuk Mbah Tambah</h1>
    <p class="lead mb-4">Nikmati kelezatan getuk tradisional dengan cita rasa autentik</p>
    <a href="#products" class="btn btn-light btn-lg mt-4 me-3">Lihat Produk</a>
    <a href="../getuk/user/user_register.php" class="btn btn-outline-light btn-lg mt-4">Daftar Sekarang</a>
  </div>
</div>

<!-- Products Section -->
<section id="products" class="products-section">
  <div class="container">
    <div class="section-title">
      <h2><i class="fas fa-cookie-bite me-2"></i>Produk Kami</h2>
      <p>Berbagai varian getuk tradisional dengan kualitas terbaik</p>
    </div>

    <div class="row">
      <!-- Product 1 -->
      <div class="col-lg-4 col-md-6 mb-4">
        <div class="card shadow-sm h-100">
          <img src="../getuk/asset/img/getuk.png" 
               class="product-img card-img-top" 
               alt="Getuk Original">
          
          <div class="card-body d-flex flex-column">
            <h5 class="card-title">Getuk Original</h5>
            <p class="card-text text-muted">
              Makanan tradisional yang terbuat dari singkong yang dihaluskan, 
              dicampur gula, lalu dicetak dan disajikan dengan parutan kelapa.
            </p>
            <p class="card-text">
                Rp 2.000
              </span>
              <small class="text-muted">/pcs</small>
            </p>
          </div>
        </div>
      </div>

      <!-- Product 2 -->
      <div class="col-lg-4 col-md-6 mb-4">
        <div class="card shadow-sm h-100">
          <img src="../getuk/asset/img/gudir.jpg" 
               class="product-img card-img-top" 
               alt="Gudir">
          
          <div class="card-body d-flex flex-column">
            <h5 class="card-title">Gudir</h5>
            <p class="card-text text-muted">
               Makanan tradisional yang dibuat dari campuran tepung ketan,
            santan, gula merah, dan potongan pisang, menghasilkan rasa manis gurih dan tekstur lembut.
            </p>
            <p class="card-text">
                Rp 2.000
              </span>
              <small class="text-muted">/pcs</small>
            </p>
          </div>
        </div>
      </div>

      <!-- Product 3 -->
      <div class="col-lg-4 col-md-6 mb-4">
        <div class="card shadow-sm h-100">
          <img src="../getuk/asset/img/ketan.png" 
               class="product-img card-img-top" 
               alt="Ketan">
          
          <div class="card-body d-flex flex-column">
            <h5 class="card-title">Ketan</h5>
            <p class="card-text text-muted">
                Makanan tradisional dari beras ketan putih yang dikukus, dipadatkan, dan biasanya dinikmati bersama kelapa parut.
            </p>
            <p class="card-text">
                Rp 2.000
              </span>
              <small class="text-muted">/pcs</small>
            </p>
          </div>
        </div>
      </div>

      <!-- Product 4 -->
      <div class="col-lg-4 col-md-6 mb-4">
        <div class="card shadow-sm h-100">
          <img src="../getuk/asset/img/tiwul.png" 
               class="product-img card-img-top" 
               alt="Tiwul">
          
          <div class="card-body d-flex flex-column">
            <h5 class="card-title">Tiwul</h5>
            <p class="card-text text-muted">
              Makanan tradisional berbahan dasar gaplek (singkong kering), dikukus dan disajikan sebagai pengganti nasi. 
              Teksturnya agak kasar dengan rasa manis alami.
            <p class="card-text">
                Rp 2.000
              </span>
              <small class="text-muted">/pcs</small>
            </p>
            </div>
        </div>
      </div>

      <!-- Product 5 -->
      <div class="col-lg-4 col-md-6 mb-4">
        <div class="card shadow-sm h-100">
          <img src="../getuk/asset/img/puli.png" 
               class="product-img card-img-top" 
               alt="Puli">
          
          <div class="card-body d-flex flex-column">
            <h5 class="card-title">Puli</h5>
            <p class="card-text text-muted">
             Makanan tradisional Jawa yang terbuat dari beras putih biasa (bukan beras ketan), \
             yang dimasak seperti nasi biasa, kemudian saat masih panas ditumbuk atau dipadatkan hingga lembut dan menyatu, lalu dibentuk bulat pipih seperti lontong gepeng.
            </p>
            <p class="card-text">
                Rp 2.000
              </span>
              <small class="text-muted">/pcs</small>
            </p>

          </div>
        </div>
      </div>
    </div>

    <div class="text-center mt-5">
      <a href="../getuk/user/user_login.php" class="btn btn-primary btn-lg">
        <i class="fas fa-shopping-cart"></i> Pesan Sekarang
      </a>
    </div>
  </div>
</section>

<!-- Footer -->
<footer class="text-white py-5" style="background: linear-gradient(135deg, #00796b, #26a69a);">
  <div class="container">
    <div class="row gy-4">
      <div class="col-md-4 text-center text-md-start">
        <h5 class="fw-bold">Getuk Mbah Tambah</h5>
        <p class="mb-0">Jl. HOS. Cokroaminoto No 80, Kota Kudus</p>
        <p>Indonesia</p>
      </div>
      <div class="col-md-4 text-center text-md-start">
        <h6 class="fw-bold">Navigasi</h6>
        <ul class="list-unstyled mb-0">
          <li><a href="#" class="text-white text-decoration-none">Beranda</a></li>
          <li><a href="#products" class="text-white text-decoration-none">Produk</a></li>
          <li><a href="#" class="text-white text-decoration-none">Tentang Kami</a></li>
        </ul>
      </div>
      <div class="col-md-4 text-center text-md-start">
        <h6 class="fw-bold">Hubungi Kami</h6>
        <p class="mb-1">✉️ getukmbahtambah@gmail.com</p>
        <p class="mb-0">
          <img src="https://cdn-icons-png.flaticon.com/512/733/733585.png" width="20" alt="WhatsApp" style="margin-right: 8px;">
          <a href="https://wa.me/6285819914356" class="text-white text-decoration-none">085-819-914-356</a
        </p>
      </div>
    </div>
  </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>