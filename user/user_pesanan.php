<?php
session_start();
require '../koneksi.php';

// Set timezone ke Indonesia (WIB - Waktu Indonesia Barat)
date_default_timezone_set('Asia/Jakarta');

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

// Array konfigurasi area pengiriman
$area_config = [
    'semarang' => [
        'kecamatan' => [
            'semarang barat', 'semarang timur', 'semarang tengah', 'semarang selatan', 
            'semarang utara', 'gayamsari', 'pedurungan', 'genuk', 'gajahmungkur', 
            'candisari', 'banyumanik', 'tembalang', 'gunungpati', 'mijen', 'ngaliyan', 'tugu'
        ],
        'ongkir' => 30000,
        'min_purchase' => 75,
        'display_name' => 'Kota Semarang'
    ],
    'demak' => [
        'dekat' => [
            'kecamatan' => ['karangawen', 'karangtengah', 'wonosalam', 'dempet'],
            'ongkir' => 20000,
            'min_purchase' => 20,
            'display_name' => 'Kabupaten Demak (Dekat)'
        ],
        'jauh' => [
            'kecamatan' => ['demak', 'bonang', 'wedung', 'kebonagung', 'gajah', 'guntur', 'mranggen', 'sayung', 'mijen'],
            'ongkir' => 25000,
            'min_purchase' => 75,
            'display_name' => 'Kabupaten Demak (Jauh)'
        ]
    ],
    'jepara' => [
        'dekat' => [
            'kecamatan' => ['batealit', 'jepara', 'mlonggo', 'pecangaan'],
            'ongkir' => 20000,
            'min_purchase' => 20,
            'display_name' => 'Kabupaten Jepara (Dekat)'
        ],
        'jauh' => [
            'kecamatan' => ['welahan', 'mayong', 'nalumsari', 'kalinyamatan', 'kembang', 'pakis_aji', 'bangsri', 'keling', 'donorojo', 'tahunan'],
            'ongkir' => 25000,
            'min_purchase' => 75,
            'display_name' => 'Kabupaten Jepara (Jauh)'
        ]
    ],
    'pati' => [
        'dekat' => [
            'kecamatan' => ['jaken', 'batangan', 'juwana', 'pati'],
            'ongkir' => 20000,
            'min_purchase' => 20,
            'display_name' => 'Kabupaten Pati (Dekat)'
        ],
        'jauh' => [
            'kecamatan' => ['sukolilo', 'kayen', 'tambakromo', 'winong', 'pucakwangi', 'jakenan', 'margoyoso', 'gunungwungkal', 'cluwak', 'tayu', 'dukuhseti', 'gabus', 'margorejo', 'gembong', 'tlogowungu', 'wedarijaksa', 'trangkil'],
            'ongkir' => 25000,
            'min_purchase' => 75,
            'display_name' => 'Kabupaten Pati (Jauh)'
        ]
    ],
    'kudus' => [
        'gratis' => [
            'kecamatan' => ['kota kudus', 'jati', 'bae', 'mejobo', 'kaliwungu'],
            'ongkir' => 0,
            'min_purchase' => 0,
            'display_name' => 'Kabupaten Kudus (Gratis)'
        ],
        'minimal_10' => [
            'kecamatan' => ['undaan', 'gebog', 'jekulo', 'dawe'],
            'ongkir' => 0,
            'min_purchase' => 10,
            'display_name' => 'Kabupaten Kudus (Min 10 pcs)'
        ]
    ]
];

// Fungsi helper untuk mendapatkan konfigurasi pengiriman berdasarkan kecamatan
function getShippingConfig($kecamatan, $area_config) {
    foreach ($area_config as $area => $config) {
        // Jika area memiliki sub-kategori (seperti dekat/jauh)
        if (isset($config['dekat']) || isset($config['jauh']) || isset($config['gratis']) || isset($config['minimal_10'])) {
            foreach ($config as $sub_area => $sub_config) {
                if (isset($sub_config['kecamatan']) && in_array($kecamatan, $sub_config['kecamatan'])) {
                    return [
                        'area' => $area,
                        'sub_area' => $sub_area,
                        'ongkir' => $sub_config['ongkir'],
                        'min_purchase' => $sub_config['min_purchase'],
                        'display_name' => $sub_config['display_name']
                    ];
                }
            }
        } 
        // Jika area tidak memiliki sub-kategori (seperti semarang)
        else {
            if (isset($config['kecamatan']) && in_array($kecamatan, $config['kecamatan'])) {
                return [
                    'area' => $area,
                    'sub_area' => null,
                    'ongkir' => $config['ongkir'],
                    'min_purchase' => $config['min_purchase'],
                    'display_name' => $config['display_name']
                ];
            }
        }
    }
    
    // Default jika tidak ditemukan
    return [
        'area' => 'unknown',
        'sub_area' => null,
        'ongkir' => 0,
        'min_purchase' => 0,
        'display_name' => 'Area Tidak Dikenal'
    ];
}

// Fungsi untuk mengkonversi konfigurasi ke JavaScript
function getAreaConfigForJS($area_config) {
    $js_config = [];
    
    foreach ($area_config as $area => $config) {
        $js_config[$area] = [];
        
        // Jika area memiliki sub-kategori
        if (isset($config['dekat']) || isset($config['jauh']) || isset($config['gratis']) || isset($config['minimal_10'])) {
            foreach ($config as $sub_area => $sub_config) {
                if (isset($sub_config['kecamatan'])) {
                    foreach ($sub_config['kecamatan'] as $kecamatan) {
                        $js_config[$area][] = [
                            'value' => $kecamatan,
                            'name' => ucwords(str_replace('_', ' ', $kecamatan)),
                            'ongkir' => $sub_config['ongkir'],
                            'minPurchase' => $sub_config['min_purchase']
                        ];
                    }
                }
            }
        } 
        // Jika area tidak memiliki sub-kategori
        else {
            if (isset($config['kecamatan'])) {
                foreach ($config['kecamatan'] as $kecamatan) {
                    $js_config[$area][] = [
                        'value' => $kecamatan,
                        'name' => ucwords(str_replace('_', ' ', $kecamatan)),
                        'ongkir' => $config['ongkir'],
                        'minPurchase' => $config['min_purchase']
                    ];
                }
            }
        }
    }
    
    return $js_config;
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

// Function to generate unique order number
function generateOrderNumber($conn) {
    $date = date('Ymd'); // Format: YYYYMMDD
    $prefix = 'ORD' . $date;
    
    // Get the last order number for today
    $query = "SELECT no_pesanan FROM pesanan WHERE no_pesanan LIKE ? ORDER BY no_pesanan DESC LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    $search_pattern = $prefix . '%';
    mysqli_stmt_bind_param($stmt, "s", $search_pattern);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if ($row = mysqli_fetch_assoc($result)) {
        // Extract the sequence number and increment
        $last_number = $row['no_pesanan'];
        $sequence = intval(substr($last_number, -3)) + 1;
    } else {
        // First order of the day
        $sequence = 1;
    }
    
    mysqli_stmt_close($stmt);
    
    // Format: ORD20241216001, ORD20241216002, etc.
    return $prefix . str_pad($sequence, 3, '0', STR_PAD_LEFT);
}

// Ambil data keranjang user
$user_id = $_SESSION['user_id'];
$query_keranjang = "SELECT k.*, p.nama_produk, p.harga, p.gambar 
                    FROM keranjang k 
                    JOIN produk p ON k.produk_id = p.id 
                    WHERE k.user_id = ?";
$stmt = mysqli_prepare($conn, $query_keranjang);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result_keranjang = mysqli_stmt_get_result($stmt);

$keranjang_items = [];
$total_harga_produk = 0;
$total_jumlah = 0;


// Setelah baris ini (sekitar baris 170):
while ($row = mysqli_fetch_assoc($result_keranjang)) {
    $keranjang_items[] = $row;
    $total_harga_produk += $row['harga'] * $row['jumlah'];
    $total_jumlah += $row['jumlah'];
}
mysqli_stmt_close($stmt);

// TAMBAHKAN BARIS INI:
$total_qty = $total_jumlah;

// Cek apakah keranjang kosong
if (empty($keranjang_items)) {
    header("Location: user_keranjang.php?error=keranjang_kosong");
    exit();
}

// Inisialisasi ongkir (nilai default 0)
$ongkir = 0;
$total_harga_final = $total_harga_produk;

// Tambahkan setelah query keranjang
$query_user = "SELECT alamat FROM users WHERE id = ?";
$stmt_user = mysqli_prepare($conn, $query_user);
mysqli_stmt_bind_param($stmt_user, "i", $user_id);
mysqli_stmt_execute($stmt_user);
$result_user = mysqli_stmt_get_result($stmt_user);
$user_data = mysqli_fetch_assoc($result_user);
$alamat_default = $user_data['alamat'] ?? '';
mysqli_stmt_close($stmt_user);

// Proses form pesanan ketika di-submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $metode_pengantaran = $_POST['metode_pengantaran'] ?? null;
    $kota_tujuan = $_POST['kota_tujuan'] ?? null;        
    $kecamatan_tujuan = $_POST['kecamatan_tujuan'] ?? null;
    $pilihan_alamat = $_POST['pilihan_alamat'] ?? 'default';
    if ($pilihan_alamat === 'default') {
        $alamat_pengiriman = $_POST['alamat_default'] ?? null;
    } else {
        $alamat_pengiriman = $_POST['alamat_pengiriman'] ?? null;
    }
    $tanggal_pengiriman = $_POST['tanggal_pengiriman'] ?? null;
    $jam_pengiriman = $_POST['jam_pengiriman'] ?? null;
    $catatan_customer = trim($_POST['catatan_customer'] ?? '');
    
    // Buat tanggal pesan otomatis dengan timezone Indonesia (WIB)
    $tanggal_pesan = date('Y-m-d H:i:s');

    // Generate unique order number
    $no_pesanan = generateOrderNumber($conn);
      
    // TANGGAL WAKTU
    // Hilangkan $datetime_pengiriman, gunakan terpisah
if (empty($jam_pengiriman)) {
    $jam_pengiriman = '08:00';
}

    // Validasi minimum pembelian menggunakan fungsi helper
    $error = "";
    
     if ($metode_pengantaran == 'antar' && $kecamatan_tujuan) {
        $shipping_config = getShippingConfig($kecamatan_tujuan, $area_config);  // PAKAI KECAMATAN
        
        // Validasi minimum purchase
        if ($shipping_config['min_purchase'] > 0 && $total_jumlah < $shipping_config['min_purchase']) {
            $error = "Untuk pengiriman ke {$kecamatan_tujuan}, minimum pembelian adalah {$shipping_config['min_purchase']} pcs. Jumlah pesanan Anda saat ini: {$total_jumlah} pcs.";
        } else {
            $ongkir = $shipping_config['ongkir'];
        }
    } else {
        $ongkir = 0;
        $kota_tujuan = null;
        $kecamatan_tujuan = null;  // TAMBAHKAN INI
        $alamat_pengiriman = null;
    }
    // Tambahkan setelah validasi minimum purchase
    if ($metode_pengantaran == 'antar') {
        if (empty($alamat_pengiriman)) {
            $error = "Alamat pengiriman harus diisi!";
        }
    }
    // Jika tidak ada error, proses pesanan
    if (empty($error)) {
        // Hitung total harga final
        $total_harga_final = $total_harga_produk + $ongkir;

        // Mulai transaksi database
        mysqli_autocommit($conn, false);
        
        try {
            // Simpan pesanan utama
          $insert_pesanan = "INSERT INTO pesanan (no_pesanan, user_id, total_qty, metode_pengantaran, kota_tujuan, kecamatan_tujuan, alamat_pengiriman, tanggal_pesan, tanggal_pengiriman, jam_pengiriman, ongkir, total_harga, catatan_customer, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
    
    $stmt_pesanan = mysqli_prepare($conn, $insert_pesanan);
   mysqli_stmt_bind_param($stmt_pesanan, "siisssssssdss", $no_pesanan, $user_id, $total_qty, $metode_pengantaran, $kota_tujuan, $kecamatan_tujuan, $alamat_pengiriman, $tanggal_pesan, $tanggal_pengiriman, $jam_pengiriman, $ongkir, $total_harga_final, $catatan_customer);

            if (!mysqli_stmt_execute($stmt_pesanan)) {
                throw new Exception("Gagal menyimpan pesanan utama: " . mysqli_stmt_error($stmt_pesanan));
            }
            
            $pesanan_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt_pesanan);

            // Simpan detail pesanan untuk setiap item di keranjang
           $insert_detail = "INSERT INTO pesanan_detail (pesanan_id, produk_id, nama_produk, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_detail = mysqli_prepare($conn, $insert_detail);
            
            foreach ($keranjang_items as $item) {
                $subtotal = $item['harga'] * $item['jumlah'];
            mysqli_stmt_bind_param($stmt_detail, "iisidd", $pesanan_id, $item['produk_id'], $item['nama_produk'], $item['jumlah'], $item['harga'], $subtotal);

                
                if (!mysqli_stmt_execute($stmt_detail)) {
                    throw new Exception("Gagal menyimpan detail pesanan: " . mysqli_stmt_error($stmt_detail));
                }
            }
            mysqli_stmt_close($stmt_detail);

            // Kosongkan keranjang setelah berhasil memesan
            $delete_keranjang = "DELETE FROM keranjang WHERE user_id = ?";
            $stmt_delete = mysqli_prepare($conn, $delete_keranjang);
            mysqli_stmt_bind_param($stmt_delete, "i", $user_id);
            
            if (!mysqli_stmt_execute($stmt_delete)) {
                throw new Exception("Gagal mengosongkan keranjang: " . mysqli_stmt_error($stmt_delete));
            }
            mysqli_stmt_close($stmt_delete);

            // Commit transaksi
            mysqli_commit($conn);
            
            header("Location: user_riwayat_pesanan.php?success=pesanan_berhasil&order_no=" . urlencode($no_pesanan));
            exit();
            
        } catch (Exception $e) {
            // Rollback jika ada error
            mysqli_rollback($conn);
            $error = "Gagal menyimpan pesanan: " . $e->getMessage();
        }
        
        mysqli_autocommit($conn, true);
    }
}

// Konversi konfigurasi untuk JavaScript
$js_area_config = getAreaConfigForJS($area_config);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Pesanan Anda - Getuk Mbah Tambah</title>
  <link href="../asset/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
    .shipping-info {
      background-color: #f8f9fa;
      padding: 15px;
      border-radius: 8px;
      margin-top: 15px;
      border-left: 4px solid #007bff;
    }
    .price-tag {
      font-weight: bold;
      color: #28a745;
    }
    .price-tag.paid {
      color: #dc3545;
    }
    .dropdown-section {
      background-color: #ffffff;
      border: 1px solid #dee2e6;
      border-radius: 8px;
      padding: 20px;
      margin-top: 15px;
    }
    .minimum-purchase-warning {
      background-color: #fff3cd;
      border: 1px solid #ffeaa7;
      border-radius: 8px;
      padding: 15px;
      margin-top: 15px;
      border-left: 4px solid #f39c12;
    }
    .minimum-purchase-warning .warning-icon {
      color: #f39c12;
      font-size: 1.2em;
      margin-right: 8px;
    }
    .pickup-info {
      background-color: #e3f2fd;
      border-left: 4px solid #2196f3;
      padding: 15px;
      margin-top: 10px;
      border-radius: 5px;
    }
    .pickup-info h6 {
      color: #1976d2;
      margin-bottom: 10px;
    }
    .pickup-info p {
      margin-bottom: 5px;
      color: #424242;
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

<!-- Pesanan -->
<div class="container my-5">
  <h2 class="text-center mb-4">Pesanan Anda</h2>

  <?php if (isset($error) && !empty($error)): ?>
    <div class="alert alert-danger">
      <i class="fas fa-exclamation-triangle me-2"></i>
      <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

<form method="POST" action="<?php echo $_SERVER['PHP_SELF']; ?>" id="pesananForm">

    <!-- Detail Produk -->
    <h5 class="card-title">Detail Produk</h5>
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
          foreach ($keranjang_items as $item): 
            $subtotal = $item['harga'] * $item['jumlah'];
          ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($item['nama_produk']) ?></td>
            <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
            <td><?= $item['jumlah'] ?></td>
            <td>Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Total Summary -->
    <div class="row">
      <div class="col-md-6 ms-auto">
        <table class="table table-borderless">
          <tr>
            <td><strong>Total Pesanan:</strong></td>
            <td class="text-end"><?= $total_jumlah ?> pcs</td>
          </tr>
          <tr>
            <td><strong>Total Harga:</strong></td>
            <td class="text-end">Rp <?= number_format($total_harga_produk, 0, ',', '.') ?></td>
          </tr>
        </table>
      </div>
    </div>

    <!-- Ongkir -->
    <p><strong>Ongkir:</strong> Rp <span id="ongkir-display"><?= number_format($ongkir, 0, ',', '.') ?></span></p>
    <p class="fw-bold fs-5"><strong>Total Pembayaran:</strong> Rp <span id="total-harga-display"><?= number_format($total_harga_final, 0, ',', '.') ?></span></p>

    <!-- Input Metode Pengantaran dan Alamat -->
    <h5 class="card-title">Metode Pengantaran</h5>
    <div class="mb-3">
      <div class="form-check">
        <input class="form-check-input" type="radio" name="metode_pengantaran" id="ambil" value="ambil" checked>
        <label class="form-check-label" for="ambil">Ambil di Tempat (Gratis)</label>
      </div>
      <div id="pickup-info" class="pickup-info">
        <h6><i class="fas fa-map-marker-alt me-2"></i>Alamat:</h6>
        <p class="mb-1"><strong>Jl. HOS. Cokroaminoto No 80A, Mlatinorowito</strong></p>
        <p class="mb-1">Kecamatan Kota, Kabupaten Kudus</p>
        <p class="mb-0 text-muted"><i class="fas fa-clock me-1"></i>Jam operasional: 08:00 - 17:00 WIB</p>
      </div>
      <div class="form-check mt-2">
        <input class="form-check-input" type="radio" name="metode_pengantaran" id="antar" value="antar">
        <label class="form-check-label" for="antar">Diantar</label>
      </div>

      <!-- Dropdown Bertingkat untuk Pengiriman -->
      <div id="kota-container" class="dropdown-section d-none">
        <div class="mb-3">
          <label for="kabupaten" class="form-label">Pilih Kabupaten/Kota</label>
          <select name="kabupaten" id="kabupaten" class="form-select">
            <option value="">-- Pilih Kabupaten/Kota --</option>
            <option value="kudus">Kabupaten Kudus</option>
            <option value="semarang">Kota Semarang</option>
            <option value="demak">Kabupaten Demak</option>
            <option value="jepara">Kabupaten Jepara</option>
            <option value="pati">Kabupaten Pati</option>
          </select>
        </div>

        <div id="kecamatan-container" class="mb-3 d-none">
  <label for="kecamatan_tujuan" class="form-label">Pilih Kecamatan</label>
  <select name="kecamatan_tujuan" id="kecamatan_tujuan" class="form-select">
    <option value="">-- Pilih Kecamatan --</option>
  </select>
  <!-- Hidden input untuk menyimpan nama kota/kabupaten -->
  <input type="hidden" name="kota_tujuan" id="kota_tujuan_hidden" value="">
</div>


        <!-- Info Ongkos Kirim -->
        <div id="shipping-info" class="shipping-info d-none">
          <h6><i class="fas fa-info-circle me-2"></i>Informasi Pengiriman:</h6>
          <p class="mb-1"><strong>Tujuan:</strong> <span id="destination-text"></span></p>
          <p class="mb-0"><strong>Ongkos Kirim:</strong> <span id="shipping-cost" class="price-tag"></span></p>
        </div>

        <!-- Warning Minimum Purchase -->
        <div id="minimum-purchase-warning" class="minimum-purchase-warning d-none">
          <div class="d-flex align-items-start">
            <span class="warning-icon">⚠️</span>
            <div>
              <h6 class="mb-1"><strong>Perhatian: Minimum Pembelian</strong></h6>
              <p class="mb-2">Untuk pengiriman ke daerah ini, <strong>minimum pembelian adalah <span id="min-purchase-amount">0</span> pcs</strong>.</p>
              <p class="mb-0">
                Jumlah pesanan Anda saat ini: <strong><?= $total_jumlah ?> pcs</strong>
                <span id="min-purchase-status"></span>
              </p>
            </div>
          </div>
        </div>
      </div>

        <div id="alamat-container" class="mt-3 d-none">
  <label class="form-label">Pilihan Alamat Pengiriman</label>
  
  <!-- Radio untuk alamat default -->
  <div class="form-check">
    <input class="form-check-input" type="radio" name="pilihan_alamat" id="alamat-default" value="default" checked>
    <label class="form-check-label" for="alamat-default">Gunakan Alamat Utama</label>
  </div>
  
  <!-- Preview alamat default (read-only) -->
  <div id="preview-alamat-default" class="alert alert-light mt-2">
    <small class="text-muted">Alamat Utama:</small><br>
    <?= !empty($alamat_default) ? htmlspecialchars($alamat_default) : '<em class="text-muted">Belum ada alamat default. Silakan isi alamat manual.</em>' ?>
  </div>
  
  <!-- Radio untuk alamat manual -->
  <div class="form-check mt-2">
    <input class="form-check-input" type="radio" name="pilihan_alamat" id="alamat-manual" value="manual">
    <label class="form-check-label" for="alamat-manual">Input Alamat Manual</label>
  </div>
  
  <!-- Input alamat manual (hidden by default) -->
  <div id="input-alamat-manual" class="mt-2 d-none">
    <textarea name="alamat_pengiriman" id="alamat_pengiriman" class="form-control" rows="3" placeholder="Masukkan alamat lengkap..."></textarea>
  </div>
  
  <!-- Hidden input untuk alamat default -->
  <input type="hidden" name="alamat_default" value="<?= htmlspecialchars($alamat_default) ?>">
</div>
    </div>

    <!-- Input Tanggal Pengiriman -->
    <h5 class="card-title">Tanggal & Jam Pengiriman</h5>
<div class="row mb-3">
  <div class="col-md-6">
    <label for="tanggal_pengiriman" class="form-label">Tanggal Pengiriman</label>
    <input type="date" name="tanggal_pengiriman" id="tanggal_pengiriman" class="form-control" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
  </div>
 <div class="col-md-6">
    <label for="jam_pengiriman" class="form-label">Jam Pengiriman</label>
    <input type="time" 
       name="jam_pengiriman" 
       id="jam_pengiriman" 
       class="form-control"
       min="08:00" 
       max="17:00"
       placeholder="Pilih jam pengiriman">
    <small class="form-text text-muted">Jam operasional: 08:00 - 17:00 WIB</small>
</div>
</div>
<div class="form-text mb-3">
  <small class="text-muted">
    <i class="fas fa-info-circle"></i> 
    Tanggal pesan akan otomatis tercatat sesuai Waktu Indonesia Barat (WIB) ketika Anda mengklik "Pesan Sekarang". 
    Jika jam tidak dipilih, akan diatur ke jam 08:00 WIB secara otomatis.
  </small>
</div>

<h5 class="card-title">Catatan Tambahan</h5>
<div class="mb-3">
  <label for="catatan_customer" class="form-label">Catatan untuk Penjual (Opsional)</label>
  <textarea name="catatan_customer" id="catatan_customer" class="form-control" rows="3" 
            placeholder="Contoh: Tolong dikirim pagi hari, alamat susah dicari pakai GPS, dll." 
            maxlength="500"></textarea>
  <div class="form-text">
    <small class="text-muted">Maksimal 500 karakter</small>
  </div>
</div>

    <!-- Informasi Pembayaran -->
    <h5 class="card-title">Informasi Pembayaran</h5>
    <div class="alert alert-info">
      <i class="fas fa-info-circle me-2"></i>
      <strong>Catatan Penting:</strong><br>
      Setelah memesan, pesanan Anda akan menunggu konfirmasi dari admin. Jika pesanan diterima, Anda akan diminta untuk melakukan pembayaran.<br><br>
      <strong>Informasi Rekening untuk pembayaran nanti:</strong><br>
      Bank BRI<br>
      No. Rekening: 1404793786<br>
      Atas Nama: AHMAD YUSUF
    </div>

    <button type="submit" name="submit_pesanan" class="btn btn-success w-100 mt-3" id="submit-btn">
        Pesan Sekarang
    </button>
    <a href="user_keranjang.php" class="btn btn-secondary w-100 mt-2">Kembali ke Keranjang</a>
  </form>
</div>

<script>
  document.getElementById('pesananForm').addEventListener('submit', function(e) {
  const tanggalPengiriman = document.getElementById('tanggal_pengiriman').value;
  const jamPengiriman = document.getElementById('jam_pengiriman').value;
  const catatanCustomer = document.getElementById('catatan_customer').value;
  
  // Validasi tanggal tidak boleh hari ini atau kemarin
  const today = new Date();
  const selectedDate = new Date(tanggalPengiriman);
  
  if (selectedDate <= today) {
    e.preventDefault();
    alert('Tanggal pengiriman harus minimal besok!');
    return false;
  }
  
  // Validasi jam untuk hari ini+1 (besok)
  const tomorrow = new Date(today);
  tomorrow.setDate(today.getDate() + 1);
  
  if (selectedDate.toDateString() === tomorrow.toDateString() && jamPengiriman) {
    const currentHour = today.getHours();
    const selectedHour = parseInt(jamPengiriman.split(':')[0]);
    
    // Jika besok dan jam yang dipilih sudah lewat (dengan buffer 2 jam)
    if (selectedHour <= currentHour + 2) {
      const minTime = String(currentHour + 3).padStart(2, '0') + ':00';
      if (confirm(`Untuk pengiriman besok, minimal jam ${minTime} WIB. Lanjutkan dengan jam otomatis?`)) {
        document.getElementById('jam_pengiriman').value = '';
      } else {
        e.preventDefault();
        return false;
      }
    }
  }
  
  // Validasi panjang catatan
  if (catatanCustomer.length > 500) {
    e.preventDefault();
    alert('Catatan terlalu panjang! Maksimal 500 karakter.');
    return false;
  }
});

// Counter karakter untuk catatan
    document.getElementById('catatan_customer').addEventListener('input', function() {
      const maxLength = 500;
      const currentLength = this.value.length;
      const remaining = maxLength - currentLength;
      
      let formText = this.parentNode.querySelector('.form-text small');
      if (remaining < 50) {
        formText.className = 'text-warning';
        formText.innerHTML = `Sisa ${remaining} karakter`;
      } else if (remaining < 20) {
        formText.className = 'text-danger';
        formText.innerHTML = `Sisa ${remaining} karakter`;
      } else {
        formText.className = 'text-muted';
        formText.innerHTML = `Maksimal 500 karakter`;
      }
    });

  // Data kecamatan berdasarkan kabupaten
 // Data kecamatan yang sinkron dengan PHP (replace yang lama)
// Ganti bagian kecamatanData di JavaScript dengan data yang benar ini:
const kecamatanData = {
    kudus: [
        // Gratis ongkir, no minimum (hanya 5 kecamatan ini yang benar-benar gratis)
        { value: 'kota kudus', name: 'Kudus', ongkir: 0, minPurchase: false, minQty: 0 },
        { value: 'jati', name: 'Jati', ongkir: 0, minPurchase: false, minQty: 0 },
        { value: 'bae', name: 'Bae', ongkir: 0, minPurchase: false, minQty: 0 },
        { value: 'mejobo', name: 'Mejobo', ongkir: 0, minPurchase: false, minQty: 0 },
        { value: 'kaliwungu', name: 'Kaliwungu', ongkir: 0, minPurchase: false, minQty: 0 },
        // Gratis ongkir, tapi MINIMUM 10 pcs (ini yang salah sebelumnya)
        { value: 'undaan', name: 'Undaan', ongkir: 0, minPurchase: true, minQty: 10 },
        { value: 'gebog', name: 'Gebog', ongkir: 0, minPurchase: true, minQty: 10 },
        { value: 'jekulo', name: 'Jekulo', ongkir: 0, minPurchase: true, minQty: 10 },
        { value: 'dawe', name: 'Dawe', ongkir: 0, minPurchase: true, minQty: 10 }
    ],
    semarang: [
        // Semua minimum 75 pcs (sudah benar)
        { value: 'semarang barat', name: 'Semarang Barat', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'semarang timur', name: 'Semarang Timur', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'semarang tengah', name: 'Semarang Tengah', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'semarang selatan', name: 'Semarang Selatan', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'semarang utara', name: 'Semarang Utara', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'gayamsari', name: 'Gayamsari', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'pedurungan', name: 'Pedurungan', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'genuk', name: 'Genuk', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'gajahmungkur', name: 'Gajahmungkur', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'candisari', name: 'Candisari', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'banyumanik', name: 'Banyumanik', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'tembalang', name: 'Tembalang', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'gunungpati', name: 'Gunungpati', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'mijen', name: 'Mijen', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'ngaliyan', name: 'Ngaliyan', ongkir: 30000, minPurchase: true, minQty: 75 },
        { value: 'tugu', name: 'Tugu', ongkir: 30000, minPurchase: true, minQty: 75 }
    ],
    demak: [
        // Kecamatan dekat - MINIMUM 20 pcs (ini yang salah, seharusnya ada minimum)
        { value: 'karangawen', name: 'Karangawen', ongkir: 20000, minPurchase: true, minQty: 20 },
        { value: 'karangtengah', name: 'Karangtengah', ongkir: 20000, minPurchase: true, minQty: 20 },
        { value: 'wonosalam', name: 'Wonosalam', ongkir: 20000, minPurchase: true, minQty: 20 },
        { value: 'dempet', name: 'Dempet', ongkir: 20000, minPurchase: true, minQty: 20 },
        // Kecamatan jauh - minimum 75 pcs (sudah benar)
        { value: 'demak', name: 'Demak', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'bonang', name: 'Bonang', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'wedung', name: 'Wedung', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'kebonagung', name: 'Kebonagung', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'gajah', name: 'Gajah', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'guntur', name: 'Guntur', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'mranggen', name: 'Mranggen', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'sayung', name: 'Sayung', ongkir: 25000, minPurchase: true, minQty: 75 }
    ],
    jepara: [
        // Kecamatan dekat - MINIMUM 20 pcs (ini yang salah, seharusnya ada minimum)
        { value: 'batealit', name: 'Batealit', ongkir: 20000, minPurchase: true, minQty: 20 },
        { value: 'jepara', name: 'Jepara', ongkir: 20000, minPurchase: true, minQty: 20 },
        { value: 'mlonggo', name: 'Mlonggo', ongkir: 20000, minPurchase: true, minQty: 20 },
        { value: 'pecangaan', name: 'Pecangaan', ongkir: 20000, minPurchase: true, minQty: 20 },
        // Kecamatan jauh - minimum 75 pcs (sudah benar)
        { value: 'welahan', name: 'Welahan', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'mayong', name: 'Mayong', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'nalumsari', name: 'Nalumsari', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'kalinyamatan', name: 'Kalinyamatan', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'kembang', name: 'Kembang', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'pakis_aji', name: 'Pakis Aji', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'bangsri', name: 'Bangsri', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'keling', name: 'Keling', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'donorojo', name: 'Donorojo', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'tahunan', name: 'Tahunan', ongkir: 25000, minPurchase: true, minQty: 75 }
    ],
    pati: [
        // Kecamatan dekat - MINIMUM 20 pcs (ini yang salah, seharusnya ada minimum)
        { value: 'jaken', name: 'Jaken', ongkir: 20000, minPurchase: true, minQty: 20 },
        { value: 'batangan', name: 'Batangan', ongkir: 20000, minPurchase: true, minQty: 20 },
        { value: 'juwana', name: 'Juwana', ongkir: 20000, minPurchase: true, minQty: 20 },
        { value: 'pati', name: 'Pati', ongkir: 20000, minPurchase: true, minQty: 20 },
        // Kecamatan jauh - minimum 75 pcs (sudah benar)
        { value: 'sukolilo', name: 'Sukolilo', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'kayen', name: 'Kayen', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'tambakromo', name: 'Tambakromo', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'winong', name: 'Winong', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'pucakwangi', name: 'Pucakwangi', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'jakenan', name: 'Jakenan', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'margoyoso', name: 'Margoyoso', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'gunungwungkal', name: 'Gunungwungkal', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'cluwak', name: 'Cluwak', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'tayu', name: 'Tayu', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'dukuhseti', name: 'Dukuhseti', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'gabus', name: 'Gabus', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'margorejo', name: 'Margorejo', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'gembong', name: 'Gembong', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'tlogowungu', name: 'Tlogowungu', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'wedarijaksa', name: 'Wedarijaksa', ongkir: 25000, minPurchase: true, minQty: 75 },
        { value: 'trangkil', name: 'Trangkil', ongkir: 25000, minPurchase: true, minQty: 75 }
    ]
};

  // Variabel untuk menyimpan total harga produk
  const totalHargaProduk = <?= $total_harga_produk ?>;
  const totalJumlah = <?= $total_jumlah ?>;

  // Event listeners
  document.addEventListener('DOMContentLoaded', function() {
    const radioAmbil = document.getElementById('ambil');
    const radioAntar = document.getElementById('antar');
    const pickupInfo = document.getElementById('pickup-info');
    const kotaContainer = document.getElementById('kota-container');
    const alamatContainer = document.getElementById('alamat-container');
    const kabupatenSelect = document.getElementById('kabupaten');
    const kecamatanContainer = document.getElementById('kecamatan-container');
    const kecamatanSelect = document.getElementById('kecamatan_tujuan');
    const kotaTujuanHidden = document.getElementById('kota_tujuan_hidden');
    const shippingInfo = document.getElementById('shipping-info');
    const minimumPurchaseWarning = document.getElementById('minimum-purchase-warning');
    const submitBtn = document.getElementById('submit-btn');
    
    // Event listeners untuk pilihan alamat
document.getElementById('alamat-default').addEventListener('change', function() {
  if (this.checked) {
    document.getElementById('input-alamat-manual').classList.add('d-none');
    document.getElementById('alamat_pengiriman').required = false;
  }
});

document.getElementById('alamat-manual').addEventListener('change', function() {
  if (this.checked) {
    document.getElementById('input-alamat-manual').classList.remove('d-none');
    document.getElementById('alamat_pengiriman').required = true;
    document.getElementById('alamat_pengiriman').focus();
  }
});

    radioAmbil.addEventListener('change', function() {
      if (this.checked) {
        pickupInfo.classList.remove('d-none'); // TAMBAHAN BARU
        kotaContainer.classList.add('d-none');
        alamatContainer.classList.add('d-none');
        updateTotalHarga(0);
        resetDropdowns();
      }
    });

    radioAntar.addEventListener('change', function() {
      if (this.checked) {
        pickupInfo.classList.add('d-none'); // TAMBAHAN BARU
        kotaContainer.classList.remove('d-none');
        alamatContainer.classList.remove('d-none');
        resetDropdowns();
      }
    });

    // Event kabupaten change
    kabupatenSelect.addEventListener('change', function() {
  const selectedKabupaten = this.value;
  const selectedKabupatenText = this.options[this.selectedIndex].text; // TAMBAHKAN INI
  
  if (selectedKabupaten) {
    kecamatanContainer.classList.remove('d-none');
    kecamatanSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
    
    // SET nilai kota tujuan ke hidden input
    kotaTujuanHidden.value = selectedKabupatenText; // TAMBAHKAN INI
    
    if (kecamatanData[selectedKabupaten]) {
      kecamatanData[selectedKabupaten].forEach(function(kecamatan) {
        const option = document.createElement('option');
        option.value = kecamatan.value;
        option.textContent = kecamatan.name;
        option.dataset.ongkir = kecamatan.ongkir;
        option.dataset.minPurchase = kecamatan.minPurchase;
        option.dataset.minQty = kecamatan.minQty;
        kecamatanSelect.appendChild(option);
      });
    }
  } else {
    kecamatanContainer.classList.add('d-none');
    kotaTujuanHidden.value = ''; // TAMBAHKAN INI
    // ... kode lainnya tetap sama
  }
  
  kecamatanSelect.value = '';
});

    // Event kecamatan change
    kecamatanSelect.addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    
    if (selectedOption.value) {
      const ongkir = parseInt(selectedOption.dataset.ongkir);
      const minPurchase = selectedOption.dataset.minPurchase === 'true';
      const minQty = parseInt(selectedOption.dataset.minQty) || 0;
      const kecamatanName = selectedOption.textContent;
      
      // Update shipping info
      document.getElementById('destination-text').textContent = kecamatanName;
      document.getElementById('shipping-cost').textContent = 'Rp ' + ongkir.toLocaleString('id-ID');
      shippingInfo.classList.remove('d-none');
      
      // Update total harga
      updateTotalHarga(ongkir);
      
      // Cek minimum purchase dengan logika yang lebih spesifik
      if (minPurchase && totalJumlah < minQty) {
        // Update warning message sesuai area
        let warningMessage = '';
        if (minQty === 10) {
          warningMessage = `Untuk pengiriman ke ${kecamatanName}, minimum pembelian adalah ${minQty} pcs.`;
        } else {
          warningMessage = `Untuk pengiriman ke daerah ini, minimum pembelian adalah ${minQty} pcs.`;
        }
        
        // Update warning display
        const warningDiv = document.getElementById('minimum-purchase-warning');
        warningDiv.querySelector('p:nth-child(2)').innerHTML = warningMessage;
        warningDiv.querySelector('p:last-child').innerHTML = `
          Jumlah pesanan Anda saat ini: <strong>${totalJumlah} pcs</strong>
          <span class="text-danger">
            <br>❌ Kurang ${minQty - totalJumlah} pcs dari minimum yang diperlukan.
            <br><small>Silakan tambah jumlah pesanan atau pilih lokasi pengiriman lain.</small>
          </span>
        `;
        
        minimumPurchaseWarning.classList.remove('d-none');
        submitBtn.disabled = true;
        submitBtn.textContent = `Minimum ${minQty} pcs untuk daerah ini`;
        submitBtn.classList.remove('btn-success');
        submitBtn.classList.add('btn-danger');
      } else {
        minimumPurchaseWarning.classList.add('d-none');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Pesan Sekarang';
        submitBtn.classList.remove('btn-danger');
        submitBtn.classList.add('btn-success');
      }
    } else {
      shippingInfo.classList.add('d-none');
      minimumPurchaseWarning.classList.add('d-none');
      updateTotalHarga(0);
      submitBtn.disabled = false;
      submitBtn.textContent = 'Pesan Sekarang';
      submitBtn.classList.remove('btn-danger');
      submitBtn.classList.add('btn-success');
    }
  });

    function updateTotalHarga(ongkir) {
      const totalFinal = totalHargaProduk + ongkir;
      document.getElementById('ongkir-display').textContent = ongkir.toLocaleString('id-ID');
      document.getElementById('total-harga-display').textContent = totalFinal.toLocaleString('id-ID');
    }

    function resetDropdowns() {
  kabupatenSelect.value = '';
  kecamatanSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
  kotaTujuanHidden.value = ''; // TAMBAHKAN INI
  kecamatanContainer.classList.add('d-none');
  shippingInfo.classList.add('d-none');
  minimumPurchaseWarning.classList.add('d-none');
  submitBtn.disabled = false;
  submitBtn.textContent = 'Pesan Sekarang';
  submitBtn.classList.remove('btn-danger');
  submitBtn.classList.add('btn-success');
}
  });
  // Auto-select manual jika alamat default kosong
document.addEventListener('DOMContentLoaded', function() {
    const alamatDefault = "<?= $alamat_default ?>";
    if (!alamatDefault.trim()) {
        document.getElementById('alamat-manual').checked = true;
        document.getElementById('input-alamat-manual').classList.remove('d-none');
        document.getElementById('alamat_pengiriman').required = true;
    }
});
</script>

<script src="../asset/js/bootstrap.bundle.min.js"></script>
</body>
</html>