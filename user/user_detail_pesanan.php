<?php
session_start();
require '../koneksi.php'; // Koneksi ke database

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

// Proses pengajuan perubahan tanggal/jam
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ubah_jadwal'])) {
    $pesanan_id = $_POST['pesanan_id'];
    $tanggal_baru = $_POST['tanggal_pengiriman_baru'];
    $jam_baru = $_POST['jam_pengiriman_baru'];
    
    // Update hanya tanggal dan jam baru
    $query_update = "UPDATE pesanan SET tanggal_pengiriman_baru = ?, jam_pengiriman_baru = ? WHERE id = ? AND user_id = ?";
    $stmt_update = mysqli_prepare($conn, $query_update);
    mysqli_stmt_bind_param($stmt_update, 'ssii', $tanggal_baru, $jam_baru, $pesanan_id, $_SESSION['user_id']);
    
    if (mysqli_stmt_execute($stmt_update)) {
        $success_message = "Pengajuan perubahan jadwal berhasil dikirim. Menunggu konfirmasi admin.";
    } else {
        $error_message = "Gagal mengajukan perubahan jadwal. Silakan coba lagi.";
    }
    mysqli_stmt_close($stmt_update);
}

// Function untuk menentukan status badge dengan custom CSS classes
function getStatusBadge($status) {
    $status = trim(strtolower($status));
    
    switch($status) {
        case 'pending':
            return '<span class="status-badge status-pending">Menunggu Konfirmasi</span>';
        case 'dikonfirmasi':
        case 'disetujui':
            return '<span class="status-badge status-disetujui">Dikonfirmasi</span>';
        case 'menunggu_verifikasi':
            return '<span class="status-badge status-menunggu_verifikasi">Menunggu Verifikasi</span>';
        case 'diproses':
            return '<span class="status-badge status-diproses">Diproses</span>';
        case 'dikirim':
            return '<span class="status-badge status-dikirim">Dikirim</span>';
        case 'selesai':
            return '<span class="status-badge status-selesai">Selesai</span>';
        case 'dibatalkan':
            return '<span class="status-badge status-dibatalkan">Dibatalkan</span>';
        case 'ditolak':
            return '<span class="status-badge status-ditolak">Ditolak</span>';
        default:
            return '<span class="status-badge status-pending">Menunggu</span>';
    }
}

// Function untuk mendapatkan pesan alert berdasarkan status
function getStatusAlert($status, $alasan_dibatalkan = '') {
    $status = trim(strtolower($status));
    
    switch($status) {
        case 'pending':
            return [
                'class' => 'alert-warning',
                'icon' => 'fas fa-clock',
                'title' => 'Menunggu Konfirmasi',
                'message' => 'Pesanan Anda sedang menunggu konfirmasi dari admin. Silakan tunggu atau hubungi customer service.'
            ];
        case 'dikonfirmasi':
        case 'disetujui':
            return [
                'class' => 'alert-success',
                'icon' => 'fas fa-check-circle',
                'title' => 'Pesanan Dikonfirmasi',
                'message' => 'Pesanan Anda telah dikonfirmasi dan akan segera diproses.'
            ];
        case 'menunggu_verifikasi':
            return [
                'class' => 'alert-info',
                'icon' => 'fas fa-info-circle',
                'title' => 'Menunggu Verifikasi',
                'message' => 'Silakan upload bukti pembayaran untuk verifikasi pesanan.'
            ];
        case 'diproses':
            return [
                'class' => 'alert-primary',
                'icon' => 'fas fa-cogs',
                'title' => 'Sedang Diproses',
                'message' => 'Pesanan Anda sedang dalam proses pembuatan. Mohon bersabar.'
            ];
        case 'dikirim':
            return [
                'class' => 'alert-info',
                'icon' => 'fas fa-truck',
                'title' => 'Pesanan Dikirim',
                'message' => 'Pesanan Anda sedang dalam perjalanan. Silakan siapkan untuk menerima pesanan.'
            ];
        case 'selesai':
            return [
                'class' => 'alert-success',
                'icon' => 'fas fa-check-double',
                'title' => 'Pesanan Selesai',
                'message' => 'Pesanan Anda telah selesai dan berhasil diterima. Terima kasih!'
            ];
        case 'dibatalkan':
            $message = 'Anda telah membatalkan pesanan.';
            if (!empty($alasan_pembatalan)) {
                $message .= '<br><strong>Alasan pembatalan:</strong> ' . htmlspecialchars($alasan_pembatalan);
            }
            return [
                'class' => 'alert-danger',
                'icon' => 'fas fa-times-circle',
                'title' => 'Pesanan Dibatalkan',
                'message' => $message
            ];
        case 'ditolak':
            $message = 'Pesanan Anda telah ditolak.';
            if (!empty($alasan_penolakan)) {
                $message .= '<br><strong>Alasan penolakan:</strong> ' . htmlspecialchars($alasan_penolakan);
            }
            return [
                'class' => 'alert-danger',
                'icon' => 'fas fa-ban',
                'title' => 'Pesanan Ditolak',
                'message' => $message
            ];
        default:
            return [
                'class' => 'alert-warning',
                'icon' => 'fas fa-clock',
                'title' => 'Status Tidak Diketahui',
                'message' => 'Status pesanan sedang diperbarui. Silakan hubungi customer service.'
            ];
    }
}

// Function untuk cek apakah masih bisa mengubah jadwal (bukan H-1)
function canChangeSchedule($tanggal_pengiriman) {
    if (empty($tanggal_pengiriman)) return false;
    
    $today = new DateTime();
    $delivery_date = new DateTime($tanggal_pengiriman);
    $tomorrow = clone $today;
    $tomorrow->add(new DateInterval('P1D'));
    
    // Jika tanggal pengiriman besok atau hari ini, tidak bisa diubah
    return $delivery_date > $tomorrow;
}

// Ambil ID pesanan dari URL
if (isset($_GET['id'])) {
    $pesanan_id = $_GET['id'];

    // Ambil data pesanan header
    $query_pesanan = "
    SELECT p.*, u.no_hp as user_phone
    FROM pesanan p
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.id = ? AND p.user_id = ?
";

    $stmt = mysqli_prepare($conn, $query_pesanan);
    mysqli_stmt_bind_param($stmt, 'ii', $pesanan_id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $pesanan = mysqli_fetch_assoc($result);
    } else {
        echo "Pesanan tidak ditemukan.";
        exit();
    }
    mysqli_stmt_close($stmt);

    // Ambil detail produk pesanan
    $query_detail = "
        SELECT pd.*, p.gambar, p.nama_produk
        FROM pesanan_detail pd
        LEFT JOIN produk p ON pd.produk_id = p.id
        WHERE pd.pesanan_id = ?
        ORDER BY pd.id ASC
    ";
    $stmt_detail = mysqli_prepare($conn, $query_detail);
    mysqli_stmt_bind_param($stmt_detail, 'i', $pesanan_id);
    mysqli_stmt_execute($stmt_detail);
    $result_detail = mysqli_stmt_get_result($stmt_detail);
    $detail_produk = mysqli_fetch_all($result_detail, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt_detail);

} else {
    echo "ID pesanan tidak ditemukan.";
    exit();
}

// Ambil informasi alert berdasarkan status dengan alasan dibatalkan
$statusAlert = getStatusAlert($pesanan['status'] ?? 'pending', $pesanan['alasan_dibatalkan'] ?? '');

// Cek apakah bisa mengubah jadwal
$can_change_schedule = canChangeSchedule($pesanan['tanggal_pengiriman']) && 
                      in_array($pesanan['status'], ['dikonfirmasi', 'disetujui', 'diproses']) &&
                     in_array($pesanan['metode_pengantaran'], ['ambil', 'antar']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Detail Pesanan - Getuk Mbah Tambah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet"/>
  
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

    /* Custom Status Badge Styles */
    .status-badge {
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      display: inline-block;
    }

    .status-pending { 
      background-color: #fff3cd; 
      color: #664d03; 
      border: 1px solid #ffeaa7;
    }

    .status-disetujui { 
      background-color: #d4edda; 
      color: #155724; 
      border: 1px solid #c3e6cb;
    }

    .status-menunggu_verifikasi { 
      background-color: #00cfff; 
      color: #ffffff; 
      border: 1px solid rgb(198, 231, 245);
    }

    .status-diproses { 
      background-color: #cfe2ff; 
      color: #084298; 
      border: 1px solid #b6d4fe;
    }

    .status-dikirim { 
      background-color: #d1e0ff; 
      color: #002060; 
      border: 1px solid #adc5ff;
    }

    .status-selesai { 
      background-color: #d1e7dd; 
      color: #0a3622; 
      border: 1px solid #badbcc;
    }

    .status-dibatalkan { 
      background-color: #f8d7da; 
      color: #58151c; 
      border: 1px solid #f1aeb5;
    }

    .status-ditolak { 
      background-color: #f8d7da; 
      color: #58151c; 
      border: 1px solid #f1aeb5;
    }

    .change-schedule-card {
      border: 2px dashed #dee2e6;
      border-radius: 10px;
      padding: 20px;
      margin-top: 20px;
      background-color: #f8f9fa;
    }

    .schedule-info {
      background-color: #e3f2fd;
      padding: 15px;
      border-radius: 8px;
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

<!-- Detail Pesanan -->
<div class="container my-5">
  <h2 class="text-center mb-4">Detail Pesanan Anda</h2>

  <!-- Alert Success/Error -->
  <?php if (isset($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <i class="fas fa-check-circle me-2"></i>
      <?= $success_message ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if (isset($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <i class="fas fa-exclamation-circle me-2"></i>
      <?= $error_message ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <!-- Alert Status Dinamis -->
  <div class="alert <?= $statusAlert['class'] ?> alert-dismissible fade show" role="alert">
    <i class="<?= $statusAlert['icon'] ?> me-2"></i>
    <strong><?= $statusAlert['title'] ?>!</strong> <?= $statusAlert['message'] ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>

  <div class="card shadow-sm">
    <div class="card-body">

      <!-- Info Pesanan -->
      <div class="row mb-3">
        <div class="col-md-6">
          <p><strong>No Pesanan:</strong> <?= htmlspecialchars($pesanan['no_pesanan']) ?></p>
          <p><strong>Status:</strong> <?= getStatusBadge($pesanan['status'] ?? 'pending') ?></p>
        </div>
        <div class="col-md-6">
          <p><strong>Tanggal Pesan:</strong> 
            <?= date('d-m-Y H:i', strtotime($pesanan['tanggal_pesan'] ?? '')) ?>
          </p>
          <p><strong>Tanggal Pengiriman:</strong> 
            <?php if($pesanan['tanggal_pengiriman']): ?>
              <?= date('d-m-Y', strtotime($pesanan['tanggal_pengiriman'])) ?>
              <?php if($pesanan['jam_pengiriman']): ?>
                <?= date('H:i', strtotime($pesanan['jam_pengiriman'])) ?>
              <?php endif; ?>
            <?php else: ?>
              Belum ditentukan
            <?php endif; ?>
          </p>
        </div>
      </div>

     <!-- Informasi Perubahan Jadwal -->
  <?php if (!empty($pesanan['tanggal_pengiriman_baru']) || !empty($pesanan['jam_pengiriman_baru'])): ?>
    <div class="schedule-info">
      <?php 
      $status_perubahan = $pesanan['status_perubahan_jadwal'] ?? 'pending';
      
      if ($status_perubahan == 'disetujui'): ?>
        <h6><i class="fas fa-check-circle text-success me-2"></i>Jadwal Pengiriman Baru (Disetujui)</h6>
        <div class="alert alert-success">
          <i class="fas fa-check"></i> Perubahan jadwal Anda telah disetujui admin!
        </div>
      <?php elseif ($status_perubahan == 'ditolak'): ?>
        <h6><i class="fas fa-times-circle text-danger me-2"></i>Jadwal Pengiriman Baru (Ditolak)</h6>
        <div class="alert alert-danger">
          <i class="fas fa-times"></i> Perubahan jadwal ditolak: <?= htmlspecialchars($pesanan['alasan_penolakan_jadwal'] ?? 'Tidak ada alasan') ?>
        </div>
      <?php else: ?>
        <h6><i class="fas fa-clock text-warning me-2"></i>Jadwal Pengiriman Baru (Menunggu Konfirmasi)</h6>
        <div class="alert alert-warning">
          <i class="fas fa-hourglass-half"></i> Pengajuan perubahan jadwal sedang menunggu konfirmasi admin.
        </div>
      <?php endif; ?>
      
      <p class="mb-0">
        <strong>Tanggal:</strong> <?= date('d-m-Y', strtotime($pesanan['tanggal_pengiriman_baru'])) ?>
        <?php if($pesanan['jam_pengiriman_baru']): ?>
          <strong>Jam:</strong> <?= date('H:i', strtotime($pesanan['jam_pengiriman_baru'])) ?>
        <?php endif; ?>
      </p>
    </div>
  <?php
// Cek apakah ada tanggal baru yang diajukan
          $status_pengajuan = $pesanan['status_perubahan_jadwal'] ?? 'pending';
          ?>
          <?php if (!empty($status_pengajuan)): ?>
              <small class="text-muted">Status: <?= ucfirst($status_pengajuan) ?></small>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <hr>

      <!-- Detail Produk -->
      <h5 class="card-title">Detail Produk</h5>
      
      <?php if (empty($detail_produk)): ?>
        <div class="alert alert-warning">
          <i class="fas fa-exclamation-triangle"></i> Detail produk tidak ditemukan untuk pesanan ini.
        </div>
      <?php else: ?>
      
      <div class="table-responsive">
        <table class="table table-bordered text-center">
          <thead class="table-light">
            <tr>
              <th>No</th>
              <th>Nama Produk</th>
              <th>Harga Satuan</th>
              <th>Jumlah Pesanan</th>
              <th>Total Harga</th>
            </tr>
          </thead>
          <tbody>
            <?php 
            $no = 1;
            $grand_total = 0;
            $total_qty_calculated = 0;
            foreach ($detail_produk as $item): 
              $grand_total += $item['subtotal'];
              $total_qty_calculated += $item['jumlah'];
            ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><?= htmlspecialchars($item['nama_produk']) ?></td>
              <td>Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?></td>
              <td><?= $item['jumlah'] ?></td>
              <td>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="table-primary">
              <td colspan="3"><strong>Total Pembelian</strong></td>
              <td><strong><?= $total_qty_calculated ?> pcs</strong></td>
              <td><strong>Rp <?= number_format($grand_total, 0, ',', '.') ?></strong></td>
            </tr>
          </tbody>
        </table>
      </div>
      
      <?php endif; ?>

      <!-- Opsi Pengiriman -->
      <h5 class="card-title">Opsi Pengiriman</h5>
          <p><strong>Metode Pengiriman:</strong> <?= ucfirst($pesanan['metode_pengantaran']) ?></p>
          <?php if ($pesanan['metode_pengantaran'] == 'antar'): ?>
            <p><strong>Kota Tujuan:</strong> <?= htmlspecialchars($pesanan['kota_tujuan']) ?></p>
            <p><strong>Alamat Pengiriman:</strong> <?= htmlspecialchars($pesanan['alamat_pengiriman']) ?></p>
            <p><strong>No Telepon:</strong> <?= htmlspecialchars($pesanan['user_phone']) ?></p>
          <?php else: ?>
            <p><strong>Alamat Pickup:</strong> Jl. HOS. Cokroaminoto No 80A, Mlatinorowito, Kecamatan Kota, Kabupaten Kudus</p>
            <?php if (!empty($pesanan['alamat_pengiriman'])): ?>
              <p><strong>Alamat Customer:</strong> <?= htmlspecialchars($pesanan['alamat_pengiriman']) ?></p>
            <?php endif; ?>
            <?php if (!empty($pesanan['user_phone'])): ?>
              <p><strong>No Telepon:</strong> <?= htmlspecialchars($pesanan['user_phone']) ?></p>
            <?php endif; ?>
      <?php endif; ?>

      <!-- Form Perubahan Jadwal -->
      <?php if ($can_change_schedule): ?>
        <div class="change-schedule-card">
          <h6><i class="fas fa-calendar-edit me-2"></i>Ajukan Perubahan Jadwal Pengiriman</h6>
          <p class="text-muted mb-3">Anda dapat mengajukan perubahan jadwal pengiriman selama bukan H-1 pengiriman.</p>
          
          <form method="POST" action="">
            <input type="hidden" name="pesanan_id" value="<?= $pesanan_id ?>">
            <div class="row">
              <div class="col-md-6">
                <label for="tanggal_pengiriman_baru" class="form-label">Tanggal Pengiriman Baru</label>
                <input type="date" class="form-control" id="tanggal_pengiriman_baru" name="tanggal_pengiriman_baru" 
                       min="<?= date('Y-m-d', strtotime('+2 days')) ?>" required>
              </div>
              <div class="col-md-6">
                <label for="jam_pengiriman_baru" class="form-label">Jam Pengiriman Baru</label>
                <input type="time" class="form-control" id="jam_pengiriman_baru" name="jam_pengiriman_baru">
              </div>
            </div>
            <div class="mt-3">
              <button type="submit" name="ubah_jadwal" class="btn btn-warning">
                <i class="fas fa-paper-plane me-2"></i>Ajukan Perubahan Jadwal
              </button>
            </div>
          </form>
        </div>
      <?php elseif ($pesanan['metode_pengantaran'] == 'antar' && !empty($pesanan['tanggal_pengiriman'])): ?>
        <div class="alert alert-info mt-3">
          <i class="fas fa-info-circle me-2"></i>
          <?php if (!canChangeSchedule($pesanan['tanggal_pengiriman'])): ?>
            Perubahan jadwal tidak dapat dilakukan karena sudah memasuki H-1 pengiriman.
          <?php elseif (!in_array($pesanan['status'], ['dikonfirmasi', 'disetujui', 'diproses'])): ?>
            Perubahan jadwal hanya dapat dilakukan pada pesanan yang sudah dikonfirmasi atau sedang diproses.
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <hr>

      <!-- Pembayaran -->
      <h5 class="card-title">Detail Pembayaran</h5>
      <div class="row">
        <div class="col-md-6">
          <div class="bg-light p-3 rounded">
            <p class="mb-2"><strong>Subtotal Produk:</strong> 
              <span class="float-end">Rp <?= number_format($grand_total, 0, ',', '.') ?></span>
            </p>
            <?php if ($pesanan['ongkir'] > 0): ?>
            <p class="mb-2"><strong>Ongkos Kirim:</strong> 
              <span class="float-end">Rp <?= number_format($pesanan['ongkir'], 0, ',', '.') ?></span>
            </p>
            <?php endif; ?>
            <hr>
            <p class="mb-2"><strong>Total Pembayaran:</strong> 
              <span class="float-end text-primary fw-bold">Rp <?= number_format($pesanan['total_harga'], 0, ',', '.') ?></span>
            </p>
          </div>
        </div>

        <!-- Jika bukti pembayaran sudah diupload -->
        <?php if (!empty($pesanan['bukti_transfer'])): ?>
          <div class="col-md-6">
            <h6><strong>Bukti Pembayaran:</strong></h6>
            <img src="../uploads/<?= htmlspecialchars($pesanan['bukti_transfer']) ?>" alt="Bukti Pembayaran" class="img-fluid rounded" style="max-width: 300px;">
          </div>
        <?php endif; ?>
      </div>

      <hr>

      <!-- Catatan Customer -->
      <?php if (!empty($pesanan['catatan_customer'])): ?>
        <div class="alert alert-info">
          <strong>Catatan Anda:</strong> <?= htmlspecialchars($pesanan['catatan_customer']) ?>
        </div>
      <?php endif; ?>

      <!-- Catatan Admin -->
      <?php if (!empty($pesanan['catatan_admin'])): ?>
        <div class="alert alert-primary">
          <strong>Catatan Admin:</strong> <?= htmlspecialchars($pesanan['catatan_admin']) ?>
        </div>
      <?php endif; ?>

      <!-- Alasan Pembatalan jika ditolak -->
      <?php if ($pesanan['status'] == 'ditolak' && !empty($pesanan['alasan_penolakan'])): ?>
        <div class="alert alert-danger">
          <strong>Alasan Penolakan:</strong> <?= htmlspecialchars($pesanan['alasan_penolakan']) ?>
        </div>
      <?php endif; ?>

      <?php if ($pesanan['status'] == 'dibatalkan' && !empty($pesanan['alasan_pembatalan'])): ?>
        <div class="alert alert-danger">
          <strong>Alasan Dibatalkan:</strong> <?= htmlspecialchars($pesanan['alasan_pembatalan']) ?>
        </div>
      <?php endif; ?>

      <!-- Action Buttons -->
      <div class="row mt-4">
        <div class="col-md-6">
          <a href="user_keranjang.php" class="btn btn-outline-primary w-100">
            <i class="fas fa-shopping-cart"></i> Lihat Keranjang
          </a>
        </div>
        <div class="col-md-6">
          <a href="user_produk.php" class="btn btn-success w-100">
            <i class="fas fa-plus"></i> Pesan Lagi
          </a>
        </div>
      </div>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>