<?php
session_start();
require '../koneksi.php';

// Cek apakah admin biasa sudah login
$isAdmin = isset($_SESSION['admin_id']) && 
           isset($_SESSION['user_type']) && 
           $_SESSION['user_type'] === 'admin';

// Cek apakah super admin sudah login
$isSuperAdmin = isset($_SESSION['sadmin_id']) && 
                isset($_SESSION['user_type']) && 
                $_SESSION['user_type'] === 'superadmin';

// Jika tidak ada yang login, redirect ke login
if (!$isAdmin && !$isSuperAdmin) {
    header("Location: sadmin_login.php");
    exit();
}

// Ambil data berdasarkan tipe user yang login
if ($isAdmin) {
    // Jika admin biasa yang login
    $admin_role = $_SESSION['admin_role'];
    $admin_email = $_SESSION['admin_email'];
    $user_type = 'admin';
} elseif ($isSuperAdmin) {
    // Jika super admin yang login
    $admin_role = $_SESSION['sadmin_role'];
    $admin_email = $_SESSION['sadmin_email'];
    $user_type = 'superadmin';
}

// Cek apakah role adalah admin atau superadmin (validasi tambahan)
if ($admin_role !== 'admin' && $admin_role !== 'superadmin') {
    header("Location: sadmin_login.php");
    exit();
}

// Menangani penambahan produk baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $nama_produk = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $harga = floatval($_POST['harga']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $gambar = $_FILES['gambar']['name'];

    // Memeriksa apakah gambar di-upload dan valid
    if ($gambar && $_FILES['gambar']['error'] == 0) {
        // Mendapatkan ekstensi gambar
        $target_dir = "../asset/img/";
        $target_file = $target_dir . basename($gambar);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Cek apakah file gambar valid
        if (in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
            // Memindahkan gambar ke folder tujuan
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
                // Menyimpan produk ke database
                $query = "INSERT INTO produk (nama_produk, harga, deskripsi, gambar) 
                          VALUES (?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $query);
                
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'sdss', $nama_produk, $harga, $deskripsi, $gambar);
                    
                    if (mysqli_stmt_execute($stmt)) {
                        echo "<script>alert('Produk berhasil ditambahkan!');</script>";
                        header("Location: sadmin_produk.php");
                        exit();
                    } else {
                        echo "<script>alert('Gagal menambahkan produk: " . mysqli_error($conn) . "');</script>";
                    }
                    
                    mysqli_stmt_close($stmt);
                } else {
                    echo "<script>alert('Error preparing statement: " . mysqli_error($conn) . "');</script>";
                }
            } else {
                echo "<script>alert('Gagal meng-upload gambar.');</script>";
            }
        } else {
            echo "<script>alert('Format gambar tidak valid! Gunakan JPG, JPEG, PNG, atau GIF.');</script>";
        }
    } else {
        // Jika tidak ada gambar yang di-upload, simpan produk tanpa gambar
        $query = "INSERT INTO produk (nama_produk, harga, deskripsi) 
                  VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sds', $nama_produk, $harga, $deskripsi);
            
            if (mysqli_stmt_execute($stmt)) {
                echo "<script>alert('Produk berhasil ditambahkan tanpa gambar!');</script>";
                header("Location: sadmin_produk.php");
                exit();
            } else {
                echo "<script>alert('Gagal menambahkan produk: " . mysqli_error($conn) . "');</script>";
            }
            
            mysqli_stmt_close($stmt);
        } else {
            echo "<script>alert('Error preparing statement: " . mysqli_error($conn) . "');</script>";
        }
    }
}

// Menangani edit produk
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $query = "SELECT * FROM produk WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $edit_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $produk = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

// Menangani update produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $id = intval($_POST['id']);
    $nama_produk = mysqli_real_escape_string($conn, $_POST['nama_produk']);
    $harga = floatval($_POST['harga']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $gambar_baru = $_FILES['gambar']['name'];
    
    // Ambil nama gambar lama dari database
    $query_gambar = "SELECT gambar FROM produk WHERE id = ?";
    $stmt_gambar = mysqli_prepare($conn, $query_gambar);
    mysqli_stmt_bind_param($stmt_gambar, 'i', $id);
    mysqli_stmt_execute($stmt_gambar);
    $result_gambar = mysqli_stmt_get_result($stmt_gambar);
    $row_gambar = mysqli_fetch_assoc($result_gambar);
    $gambar_lama = $row_gambar['gambar'];
    mysqli_stmt_close($stmt_gambar);

    // Jika gambar baru di-upload, lakukan pemindahan gambar
    if ($gambar_baru && $_FILES['gambar']['error'] == 0) {
        $target_dir = "../asset/img/";
        $target_file = $target_dir . basename($gambar_baru);
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Cek apakah file gambar valid
        if (in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
                // Gunakan gambar baru
                $gambar_final = $gambar_baru;
                
                // Hapus gambar lama jika ada dan berbeda
                if ($gambar_lama && $gambar_lama != $gambar_baru && file_exists($target_dir . $gambar_lama)) {
                    unlink($target_dir . $gambar_lama);
                }
            } else {
                echo "<script>alert('Gagal meng-upload gambar baru.');</script>";
                $gambar_final = $gambar_lama;
            }
        } else {
            echo "<script>alert('Format gambar tidak valid! Gunakan JPG, JPEG, PNG, atau GIF.');</script>";
            $gambar_final = $gambar_lama;
        }
    } else {
        // Jika tidak ada gambar baru, gunakan gambar lama
        $gambar_final = $gambar_lama;
    }

    // Update produk di database
    $query = "UPDATE produk SET nama_produk = ?, harga = ?, deskripsi = ?, gambar = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'sdssi', $nama_produk, $harga, $deskripsi, $gambar_final, $id);

        if (mysqli_stmt_execute($stmt)) {
            echo "<script>alert('Produk berhasil diupdate!');</script>";
            header("Location: sadmin_produk.php");
            exit();
        } else {
            echo "<script>alert('Gagal mengupdate produk: " . mysqli_error($conn) . "');</script>";
        }

        mysqli_stmt_close($stmt);
    } else {
        echo "<script>alert('Error preparing statement: " . mysqli_error($conn) . "');</script>";
    }
}

// Mengambil semua produk untuk ditampilkan
$query = "SELECT * FROM produk ORDER BY id DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Super Admin Produk - Getuk Mbah Tambah</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
    }

    .sidebar {
      background-color: #198754;
      color: white;
      width: 240px;
      min-height: 100vh;
      position: fixed;
      padding: 20px 15px;
    }

    .sidebar h5 {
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
      background-color: #157347;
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

    .content {
      margin-left: 240px;
      background-color: #f8f9fa;
      min-height: 100vh;
      padding: 30px;
    }

    .card {
      border: none;
      box-shadow: 0 0 20px rgba(0,0,0,0.1);
      border-radius: 10px;
    }

    .table-actions .btn {
      margin-right: 4px;
    }

    .preview-image {
      max-width: 150px;
      max-height: 150px;
      object-fit: cover;
      border-radius: 8px;
      border: 2px solid #dee2e6;
    }

    .upload-info {
      background-color: #d4edda;
      padding: 10px;
      border-radius: 5px;
      margin-top: 10px;
      font-size: 12px;
    }

    .form-container {
      transition: all 0.3s ease;
    }

    .btn-add-product {
      background: linear-gradient(45deg, #28a745, #20c997);
      border: none;
      color: white;
      padding: 12px 20px;
      border-radius: 8px;
      font-weight: 500;
      box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
      transition: all 0.3s ease;
    }

    .btn-add-product:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
      color: white;
    }

    .quick-actions {
      background: white;
      padding: 20px;
      border-radius: 10px;
      box-shadow: 0 0 15px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }

  </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <h5>Getuk Super Admin</h5>
  <a href="sadmin_home.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
  <a href="sadmin_produk.php" class="active"><i class="bi bi-box-seam me-2"></i>Produk</a>
  <a data-bs-toggle="collapse" href="#menuPesanan" role="button" aria-expanded="false" aria-controls="menuPesanan">
    <i class="bi bi-cart3 me-2"></i>Pesanan <i class="bi bi-chevron-down ms-1"></i>
  </a>
  <div class="collapse submenu" id="menuPesanan">
    <a href="sadmin_pesanan.php"><i class="bi bi-list-check me-2"></i>Semua Pesanan</a>
    <a href="sadmin_pesanan.php?status=pending"><i class="bi bi-clock me-2"></i>Pending</a>
    <a href="sadmin_pesanan.php?status=diproses"><i class="bi bi-hourglass-split me-2"></i>Diproses</a>
    <a href="sadmin_pesanan.php?status=dikirim"><i class="bi bi-truck me-2"></i>Dikirim</a>
    <a href="sadmin_pesanan.php?status=selesai"><i class="bi bi-check-circle me-2"></i>Selesai</a>
    <a href="sadmin_pesanan.php?status=ditolak"><i class="bi bi-x-circle me-2"></i>Ditolak</a>
  </div>
  <a href="sadmin_pemasukan.php"><i class="bi bi-currency-dollar me-2"></i>Laporan Pemasukan</a>
  <a href="sadmin_user.php"><i class="bi bi-people me-2"></i>Kelola User</a>
  <a href="sadmin_admin.php"><i class="bi bi-shield-lock me-2"></i>Kelola Admin</a>
  <div class="logout-btn">
    <a href="sadmin_login.php" class="btn btn-danger w-100"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
  </div>
</div>

<!-- Content -->
<div class="content">
  <!-- Header Section -->
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h4>Manajemen Produk <span class="superadmin-badge">Super Admin</span></h4>
      <nav style="font-size: 14px;">
        <a href="sadmin_home.php" class="text-decoration-none">Home</a> 
        <span class="text-muted"> / </span>
        <span class="text-muted">Produk</span>
      </nav>
    </div>
    <div class="text-end">
      <small class="text-muted">
        Total: <?= mysqli_num_rows($result) ?> produk
      </small>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="quick-actions">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <small class="text-muted">Kelola produk dengan akses penuh sebagai Super Admin</small>
      </div>
      <div>
        <button class="btn btn-add-product me-2" onclick="toggleForm()">
          <i class="bi bi-plus-circle me-2"></i>Tambah Produk Baru
        </button>
        <button class="btn btn-outline-success" onclick="location.reload()">
          <i class="bi bi-arrow-clockwise me-1"></i>Refresh
        </button>
      </div>
    </div>
  </div>
    
  <!-- Form Tambah/Edit Produk -->
  <div class="card shadow-sm mb-4 form-container" id="formContainer" style="<?= isset($produk) ? '' : 'display: none;' ?>">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span class="fw-bold">
        <i class="bi bi-<?= isset($produk) ? 'pencil' : 'plus-circle' ?> me-2"></i>
        <?= isset($produk) ? 'Edit Produk' : 'Tambah Produk Baru' ?>
      </span>
      <button type="button" class="btn btn-outline-secondary btn-sm" onclick="hideForm()">
        <i class="bi bi-x-lg me-1"></i>Tutup
      </button>
    </div>
    <div class="card-body">
      <form action="sadmin_produk.php" method="POST" enctype="multipart/form-data" id="productForm">
        <input type="hidden" name="id" value="<?= isset($produk) ? $produk['id'] : '' ?>">
        
        <div class="row">
          <div class="col-md-8">
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-tag me-2"></i>Nama Produk</label>
              <input type="text" class="form-control" name="nama_produk" value="<?= isset($produk) ? htmlspecialchars($produk['nama_produk']) : '' ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-card-text me-2"></i>Deskripsi</label>
              <textarea class="form-control" name="deskripsi" rows="3" required><?= isset($produk) ? htmlspecialchars($produk['deskripsi']) : '' ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-currency-dollar me-2"></i>Harga</label>
              <input type="number" class="form-control" name="harga" value="<?= isset($produk) ? $produk['harga'] : '' ?>" required>
            </div>
          </div>
          
          <div class="col-md-4">
            <div class="mb-3">
              <label class="form-label"><i class="bi bi-image me-2"></i>Gambar Produk</label>
              <input type="file" class="form-control" name="gambar" accept="image/jpeg,image/jpg,image/png,image/gif" id="gambarInput" onchange="previewImage(event)">
              <small class="form-text text-muted">Format: JPG, JPEG, PNG, GIF. Maksimal 5MB.</small>
              
              <div class="upload-info">
                <i class="bi bi-info-circle me-1"></i>
                <?= isset($produk) ? 'Kosongkan jika tidak ingin mengubah gambar' : 'Pilih gambar untuk produk Anda' ?>
              </div>
              
              <!-- Preview Gambar -->
              <div class="mt-3 text-center">
                <?php if (isset($produk) && $produk['gambar']): ?>
                  <img src="../asset/img/<?= $produk['gambar'] ?>" alt="Product Image" class="preview-image" id="imagePreview">
                  <p class="mt-2 small text-muted">Gambar Saat Ini: <?= $produk['gambar'] ?></p>
                <?php else: ?>
                  <img id="imagePreview" class="preview-image" style="display: none;">
                  <p class="text-muted small" id="noImageText">Belum ada gambar</p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
        
        <div class="d-flex justify-content-end gap-2">
          <button type="button" class="btn btn-secondary" onclick="resetForm()">
            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
          </button>
          <button type="submit" class="btn btn-success" name="<?= isset($produk) ? 'update_product' : 'add_product' ?>">
            <i class="bi bi-<?= isset($produk) ? 'check-lg' : 'plus-lg' ?> me-1"></i>
            <?= isset($produk) ? 'Update Produk' : 'Tambah Produk' ?>
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Daftar Produk -->
  <div class="card" id="daftar-produk">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span class="fw-bold">
        <i class="bi bi-table me-2"></i>Data Produk
      </span>
      <div>
        <span class="badge bg-success me-2"><?= mysqli_num_rows($result) ?> Total</span>
        
      </div>
    </div>
    <div class="card-body">
      <?php if (mysqli_num_rows($result) > 0): ?>
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle">
            <thead class="table-success">
              <tr>
                <th width="8%">No</th>
                <th width="15%">Gambar</th>
                <th width="25%">Nama Produk</th>
                <th width="20%">Deskripsi</th>
                <th width="12%">Harga</th>
                <th width="20%">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              mysqli_data_seek($result, 0); // Reset pointer
              $no = 1; 
              while ($row = mysqli_fetch_assoc($result)): 
              ?>
                <tr>
                  <td class="text-center fw-bold"><?= $no++ ?></td>
                  <td class="text-center">
                    <?php if ($row['gambar']): ?>
                      <img src="../asset/img/<?= $row['gambar'] ?>" alt="<?= htmlspecialchars($row['nama_produk']) ?>" 
                           style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;"
                           onerror="this.style.display='none'; this.parentNode.innerHTML='<div class=\'bg-light d-flex align-items-center justify-content-center\' style=\'width: 60px; height: 60px; border-radius: 8px;\'><i class=\'bi bi-image-fill text-muted\'></i></div>';">
                    <?php else: ?>
                      <div class="bg-light d-flex align-items-center justify-content-center" 
                           style="width: 60px; height: 60px; border-radius: 8px;">
                        <i class="bi bi-image text-muted"></i>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td class="fw-semibold"><?= htmlspecialchars($row['nama_produk']) ?></td>
                  <td>
                    <small class="text-muted">
                      <?= strlen($row['deskripsi']) > 50 ? substr(htmlspecialchars($row['deskripsi']), 0, 50) . '...' : htmlspecialchars($row['deskripsi']) ?>
                    </small>
                  </td>
                  <td class="fw-bold text-success">Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
                  <td class="table-actions">
                    <div class="btn-group" role="group">
                      <a href="sadmin_produk.php?edit_id=<?= $row['id'] ?>" 
                         class="btn btn-primary btn-sm" 
                         title="Edit Produk">
                        <i class="bi bi-pencil"></i>
                      </a>
                      <a href="sadmin_produk_delete.php?id=<?= $row['id'] ?>" 
                         class="btn btn-danger btn-sm" 
                         title="Hapus Produk"
                         onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?')">
                        <i class="bi bi-trash"></i>
                      </a>
                    </div>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="text-center py-5">
          <i class="bi bi-box display-1 text-muted"></i>
          <h5 class="text-muted mt-3">Belum Ada Produk</h5>
          <p class="text-muted">Silakan tambahkan produk baru menggunakan tombol di atas</p>
          <button class="btn btn-success mt-3" onclick="toggleForm()">
            <i class="bi bi-plus-circle me-2"></i>Tambah Produk Pertama
          </button>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <footer class="mt-5 text-center text-muted" style="font-size: 13px;">
    &copy; Copyright <strong>Getuk Mbah Tambah</strong>. All Rights Reserved | Super Admin Panel
  </footer>
</div>

<!-- Modal View Product -->
<div class="modal fade" id="viewProductModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detail Produk</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="text-center mb-3">
          <img id="viewProductImage" class="img-fluid rounded" style="max-height: 200px;">
        </div>
        <h5 id="viewProductName" class="fw-bold"></h5>
        <p id="viewProductDescription" class="text-muted"></p>
        <h6 class="text-success">Harga: Rp <span id="viewProductPrice"></span></h6>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- JavaScript untuk Preview Gambar dan Validasi -->
<script>
  // Toggle form visibility
  function toggleForm() {
    const formContainer = document.getElementById('formContainer');
    
    if (formContainer.style.display === 'none' || formContainer.style.display === '') {
      formContainer.style.display = 'block';
      setTimeout(() => {
        formContainer.scrollIntoView({ behavior: 'smooth' });
      }, 100);
    } else {
      formContainer.style.display = 'none';
    }
  }

  // Hide form
  function hideForm() {
    const formContainer = document.getElementById('formContainer');
    formContainer.style.display = 'none';
  }

  // Reset form
  function resetForm() {
    document.getElementById('productForm').reset();
    const preview = document.getElementById('imagePreview');
    const noImageText = document.getElementById('noImageText');
    
    if (preview) {
      preview.style.display = 'none';
      preview.src = '';
    }
    if (noImageText) {
      noImageText.style.display = 'block';
    }
  }

  // Preview image function
  function previewImage(event) {
    var input = event.target;
    var reader = new FileReader();
    var preview = document.getElementById('imagePreview');
    var noImageText = document.getElementById('noImageText');

    reader.onload = function() {
      preview.src = reader.result;
      preview.style.display = 'block';
      if (noImageText) noImageText.style.display = 'none';
    }

     if (input.files && input.files[0]) {
      // Validasi ukuran file (5MB)
      if (input.files[0].size > 5 * 1024 * 1024) {
        alert('Ukuran file terlalu besar! Maksimal 5MB.');
        input.value = '';
        return;
      }
      
      // Validasi tipe file
      var allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
      if (!allowedTypes.includes(input.files[0].type)) {
        alert('Format file tidak didukung! Gunakan JPG, JPEG, PNG, atau GIF.');
        input.value = '';
        return;
      }
      
      reader.readAsDataURL(input.files[0]);
    }
  }

  // Validasi form sebelum submit
  document.getElementById('productForm').addEventListener('submit', function(e) {
    var fileInput = document.getElementById('gambarInput');
    
    if (fileInput.files.length > 0) {
      var file = fileInput.files[0];
      
      // Cek ukuran file
      if (file.size > 5 * 1024 * 1024) {
        e.preventDefault();
        alert('Ukuran file terlalu besar! Maksimal 5MB.');
        return false;
      }
      
      // Cek tipe file
      var allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
      if (!allowedTypes.includes(file.type)) {
        e.preventDefault();
        alert('Format file tidak didukung! Gunakan JPG, JPEG, PNG, atau GIF.');
        return false;
      }
    }
  });

  // Show form if editing
  <?php if (isset($produk)): ?>
  document.addEventListener('DOMContentLoaded', function() {
    const formContainer = document.getElementById('formContainer');
    formContainer.style.display = 'block';
    setTimeout(() => {
      formContainer.scrollIntoView({ behavior: 'smooth' });
    }, 100);
  });
  <?php endif; ?>
</script>

</body>
</html>