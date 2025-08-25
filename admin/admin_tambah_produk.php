<?php
session_start();
require '../koneksi.php';

// Memastikan admin sudah login
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: admin_login.php");
    exit();
}

// Menangani penambahan produk baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $nama_produk = $_POST['nama_produk'];
    $harga = $_POST['harga'];
    $deskripsi = $_POST['deskripsi'];
    $gambar = $_FILES['gambar']['name'];

    if ($gambar) {
        $target_dir = "../asset/img/";
        $target_file = $target_dir . basename($gambar);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        if (in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
                // Menyimpan produk ke database
                $query = "INSERT INTO produk (nama_produk, harga, deskripsi, gambar, created_by) 
                          VALUES (?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, 'sdsdi', $nama_produk, $harga, $deskripsi, $gambar, $_SESSION['admin_id']);

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: admin_produk.php");
                    exit();
                } else {
                    echo "Gagal menambahkan produk.";
                }

                mysqli_stmt_close($stmt);
            } else {
                echo "Gagal meng-upload gambar.";
            }
        } else {
            echo "Format gambar tidak valid!";
        }
    } else {
        echo "Gambar belum dipilih!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tambah Produk - Getuk Mbah Tambah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
<style>
      body {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
    }

    /* Sidebar Style */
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

    /* Content Area */
    .content {
      margin-left: 240px;
      background-color: #f8f9fa;
      min-height: 100vh;
      padding: 30px;
    }

    .table-actions .btn {
      margin-right: 4px;
    }

    .status-badge {
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 500;
      text-transform: uppercase;
    }

    .filter-tabs {
      margin-bottom: 20px;
    }

    .filter-tabs .nav-link {
      color: #0d6efd;
      border: 1px solid #dee2e6;
    }

    .filter-tabs .nav-link.active {
      background-color: #0d6efd;
      color: white;
    }
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <h4>Getuk Admin</h4>
  <a href="admin_home.php">Dashboard</a>
  <a href="admin_produk.php">Produk</a>
  <a href="admin_pesanan.php">Pesanan</a>
  <a href="admin_user.php">Kelola User</a>
  <a href="admin_logout.php" class="btn btn-danger">Logout</a>
</div>

<!-- Content -->
<div class="content" style="margin-left: 240px; padding: 30px;">
  <h4>Tambah Produk</h4>
  <form action="admin_tambah_produk.php" method="POST" enctype="multipart/form-data">
    <div class="mb-3">
      <label for="nama_produk" class="form-label">Nama Produk</label>
      <input type="text" class="form-control" name="nama_produk" required>
    </div>
    <div class="mb-3">
      <label for="harga" class="form-label">Harga</label>
      <input type="number" class="form-control" name="harga" required>
    </div>
    <div class="mb-3">
      <label for="deskripsi" class="form-label">Deskripsi</label>
      <textarea class="form-control" name="deskripsi" required></textarea>
    </div>
    <div class="mb-3">
      <label for="gambar" class="form-label">Gambar Produk</label>
      <input type="file" class="form-control" name="gambar" accept="image/*" required>
    </div>
    <button type="submit" class="btn btn-primary" name="add_product">Tambah Produk</button>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
