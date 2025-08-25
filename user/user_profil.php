<?php
session_start();
require '../koneksi.php'; // Koneksi ke database

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

// Ambil data profil dari database
$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Ambil jumlah item di keranjang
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

// Variabel untuk menyimpan pesan notifikasi
$message = '';
$message_type = '';

// Proses update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $nama = $_POST['nama_lengkap'];
    $no_hp = $_POST['no_hp'];
    $email = $_POST['email'];
    $alamat = $_POST['alamat'];

    // Update data profil
    $query = "UPDATE users SET nama_lengkap = ?, no_hp = ?, email = ?, alamat = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'ssssi', $nama, $no_hp, $email, $alamat, $user_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $message = "Profil berhasil diperbarui!";
        $message_type = "success";
        // Refresh data user setelah update
        $user['nama_lengkap'] = $nama;
        $user['no_hp'] = $no_hp;
        $user['email'] = $email;
        $user['alamat'] = $alamat;
    } else {
        $message = "Gagal memperbarui profil. Silakan coba lagi.";
        $message_type = "danger";
    }

    mysqli_stmt_close($stmt);
}

// Proses ganti password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Debug: Ambil ulang data user terbaru dari database
    $query_debug = "SELECT password FROM users WHERE id = ?";
    $stmt_debug = mysqli_prepare($conn, $query_debug);
    mysqli_stmt_bind_param($stmt_debug, 'i', $user_id);
    mysqli_stmt_execute($stmt_debug);
    $result_debug = mysqli_stmt_get_result($stmt_debug);
    $user_fresh = mysqli_fetch_assoc($result_debug);
    mysqli_stmt_close($stmt_debug);

    // Validasi input
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = "Semua field password harus diisi!";
        $message_type = "danger";
    } elseif (strlen($new_password) < 6) {
        $message = "Password baru minimal 6 karakter!";
        $message_type = "danger";
    } elseif ($new_password !== $confirm_password) {
        $message = "Konfirmasi password tidak cocok!";
        $message_type = "danger";
    } else {
        // Cek berbagai kemungkinan password
        $password_match = false;
        $debug_info = "";
        
        // 1. Cek dengan password_verify (untuk password yang di-hash)
        if (password_verify($current_password, $user_fresh['password'])) {
            $password_match = true;
            $debug_info = "Password cocok dengan hash";
        }
        // 2. Cek dengan MD5 (jika password lama menggunakan MD5)
        elseif (md5($current_password) === $user_fresh['password']) {
            $password_match = true;
            $debug_info = "Password cocok dengan MD5";
        }
        // 3. Cek dengan SHA1 (jika password lama menggunakan SHA1)
        elseif (sha1($current_password) === $user_fresh['password']) {
            $password_match = true;
            $debug_info = "Password cocok dengan SHA1";
        }
        // 4. Cek plain text (jika password tidak di-hash)
        elseif ($current_password === $user_fresh['password']) {
            $password_match = true;
            $debug_info = "Password cocok dengan plain text";
        }
        
        if (!$password_match) {
            // Debug information (hapus setelah masalah teratasi)
            $message = "Password lama salah! Debug: Panjang password di DB: " . strlen($user_fresh['password']) . 
                      ", Hash dimulai dengan: " . substr($user_fresh['password'], 0, 10) . "...";
            $message_type = "danger";
        } else {
            // Hash password baru dengan metode yang benar
            $new_password_hashed = password_hash($new_password, PASSWORD_DEFAULT);

            // Update password di database
            $query = "UPDATE users SET password = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'si', $new_password_hashed, $user_id);

            if (mysqli_stmt_execute($stmt)) {
                $message = "Password berhasil diperbarui! (" . $debug_info . ")";
                $message_type = "success";
                
                // Update data user di session
                $user['password'] = $new_password_hashed;
            } else {
                $message = "Gagal memperbarui password. Silakan coba lagi.";
                $message_type = "danger";
            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Profil Saya - Getuk Mbah Tambah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <style>

  
    .alert-dismissible {
      animation: slideDown 0.3s ease-out;
    }
    
    @keyframes slideDown {
      from {
        opacity: 0;
        transform: translateY(-20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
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
      font-size: 0.7em;
      padding: 2px 6px;
      border-radius: 50%;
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
                <li class="nav-item"><a class="nav-link" href="user_home.php"><i class="fas fa-home"></i>Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="user_produk.php"><i class="fas fa-tags"></i>Produk Kami</a></li>
                <li class="nav-item">
                  <a class="nav-link cart-badge" href="user_keranjang.php">
                    <i class="fas fa-shopping-cart"></i> Keranjang
                    <?php if ($total_cart > 0): ?>
                      <span class="badge"><?= $total_cart ?></span>
                    <?php endif; ?>
                  </a>
                </li>
                <li class="nav-item"><a class="nav-link" href="user_riwayat_pesanan.php"><i class="fas fa-history"></i> Riwayat Pesanan</a></li>
                <li class="nav-item">
                  <a class="nav-link active" href="user_profil.php">
                    <i class="fas fa-user-circle fa-lg"></i> Profil
                  </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

  <div class="container my-5">
    <h2 class="text-center mb-4">Profil Saya</h2>
    
    <!-- Tampilkan notifikasi jika ada -->
    <?php if (!empty($message)): ?>
      <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
        <strong><?= $message_type === 'success' ? 'Berhasil!' : 'Error!' ?></strong> <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>
    
    <ul class="nav nav-tabs justify-content-center mb-4" id="profilTab" role="tablist">
      <li class="nav-item" role="presentation">
        <button class="nav-link active" id="profil-tab" data-bs-toggle="tab" data-bs-target="#profil" type="button" role="tab">Profil Saya</button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link" id="edit-tab" data-bs-toggle="tab" data-bs-target="#edit" type="button" role="tab">Edit Profil</button>
      </li>
    </ul>

    <div class="tab-content" id="profilTabContent">
      <!-- Tab Profil Saya -->
      <div class="tab-pane fade show active" id="profil" role="tabpanel">
        <div class="card shadow-sm mx-auto" style="max-width: 600px;">
          <div class="card-body">
            <p><strong>Nama Lengkap:</strong> <?= htmlspecialchars($user['nama_lengkap']) ?></p>
            <p><strong>No HP:</strong> <?= htmlspecialchars($user['no_hp']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
            <p><strong>Alamat:</strong> <?= htmlspecialchars($user['alamat']) ?></p>
            <a href="user_login.php" class="btn btn-danger mt-3">Logout</a>
          </div>
        </div>
      </div>

      <!-- Tab Edit Profil -->
      <div class="tab-pane fade" id="edit" role="tabpanel">
        <div class="card shadow-sm mx-auto" style="max-width: 600px;">
          <div class="card-body">
            <form action="user_profil.php" method="POST">
              <div class="mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label">No HP</label>
                <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($user['no_hp']) ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Alamat</label>
                <textarea name="alamat" class="form-control" rows="3" required><?= htmlspecialchars($user['alamat']) ?></textarea>
              </div>
              <button type="submit" name="update_profile" class="btn btn-primary mb-4">Simpan Perubahan</button>
            </form>

            <hr>
            <h5>Ganti Password</h5>
            <form action="user_profil.php" method="POST" id="passwordForm">
              <div class="mb-3">
                <label class="form-label">Password Sekarang</label>
                <input type="password" name="current_password" class="form-control" required>
                <div class="form-text">Masukkan password yang sedang Anda gunakan</div>
              </div>
              <div class="mb-3">
                <label class="form-label">Password Baru</label>
                <input type="password" name="new_password" class="form-control" required minlength="6">
                <div class="form-text">Password minimal 6 karakter</div>
              </div>
              <div class="mb-3">
                <label class="form-label">Konfirmasi Password Baru</label>
                <input type="password" name="confirm_password" class="form-control" required>
                <div class="form-text">Masukkan ulang password baru</div>
              </div>
              <button type="submit" name="update_password" class="btn btn-warning">Ubah Password</button>
            </form>
          </div>
        </div>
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
    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
      const alerts = document.querySelectorAll('.alert');
      alerts.forEach(function(alert) {
        const bootstrapAlert = new bootstrap.Alert(alert);
        bootstrapAlert.close();
      });
    }, 5000);

    // Client-side validation for password form
    document.getElementById('passwordForm').addEventListener('submit', function(e) {
      const newPassword = document.querySelector('input[name="new_password"]').value;
      const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
      
      if (newPassword !== confirmPassword) {
        e.preventDefault();
        alert('Password baru dan konfirmasi password tidak cocok!');
      }
    });
  </script>
</body>
</html>