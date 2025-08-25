<?php
session_start();
require '../koneksi.php'; // Koneksi ke database

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

$order_id = isset($_GET['id']) ? $_GET['id'] : null;
if (!$order_id) {
    die('Pesanan tidak ditemukan.');
}

// Ambil detail pesanan berdasarkan order_id
$query = "SELECT * FROM pesanan WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'ii', $order_id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$order_result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($order_result);

if (!$order) {
    die('Pesanan tidak ditemukan.');
}

// Pastikan status pesanan adalah 'diproses'
if ($order['status'] != 'disetujui') {
    die('Pesanan tidak dapat diubah karena statusnya bukan disetujui.');
}

// Proses upload bukti pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['bukti_transfer'])) {
    $file_tmp = $_FILES['bukti_transfer']['tmp_name'];
    $file_name = $_FILES['bukti_transfer']['name'];
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    // Validasi ekstensi file
    $allowed_ext = ['jpg', 'jpeg', 'png'];
    if (!in_array($file_ext, $allowed_ext)) {
        echo "File yang diupload harus berupa gambar (jpg, jpeg, png)!";
        exit();
    }

    $unique_name = uniqid('bukti_', true) . '.' . $file_ext;
    $upload_path = '../uploads/' . $unique_name;

    // Upload file
    if (move_uploaded_file($file_tmp, $upload_path)) {
        // Simpan bukti pembayaran ke database
        $update_query = "UPDATE pesanan SET bukti_transfer = ?, status = 'menunggu konfirmasi' WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, 'si', $unique_name, $order_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Tampilkan pesan sukses dan redirect
        echo "Bukti pembayaran berhasil diupload!";
        header("Location: user_keranjang.php");
        exit();
    } else {
        echo "Terjadi kesalahan saat mengupload file.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Upload Bukti Pembayaran - Getuk Mbah Tambah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="#">Getuk Mbah Tambah</a>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="user_home.php">Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="user_produk.php">Produk Kami</a></li>
                <li class="nav-item"><a class="nav-link" href="user_keranjang.php">Riwayat Pesanan</a></li>
                <li class="nav-item"><a class="nav-link" href="user_profil.php">Profil Saya</a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Upload Bukti Pembayaran Form -->
<div class="container mt-5">
    <h3 class="mb-4">Upload Bukti Pembayaran</h3>
    <p>Silakan upload bukti pembayaran Anda untuk pesanan #<?= $order['id'] ?></p>

    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="bukti_transfer" class="form-label">Bukti Pembayaran</label>
            <input type="file" name="bukti_transfer" id="bukti_transfer" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-upload me-2"></i>Upload Bukti Pembayaran
        </button>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
