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
    header("Location: admin_login.php");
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
    header("Location: admin_login.php");
    exit();
}
$error = '';

// Menambah user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $nama = $_POST['nama'];
    $nohp = $_POST['nohp'];
    $email = $_POST['email'];
    // $password = $_POST['password'];
    // $confirmPassword = $_POST['confirmPassword'];
    $alamat = $_POST['alamat'];

    // if ($password !== $confirmPassword) {
    //     $error = "Konfirmasi password tidak cocok!";
    // } else {
        // Hash password
        // $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $hashedPassword = password_hash('default123', PASSWORD_DEFAULT); // Default password

        // Cek apakah email sudah terdaftar
        $query = "SELECT * FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $error = "Email sudah terdaftar!";
        } else {
            // Masukkan data pengguna ke database
            $insert_query = "INSERT INTO users (nama_lengkap, no_hp, email, password, alamat) 
                             VALUES (?, ?, ?, ?, ?)";
            $insert_stmt = mysqli_prepare($conn, $insert_query);
            mysqli_stmt_bind_param($insert_stmt, 'sssss', $nama, $nohp, $email, $hashedPassword, $alamat);

            if (mysqli_stmt_execute($insert_stmt)) {
                header("Location: admin_user.php"); // Redirect setelah berhasil
                exit();
            } else {
                $error = "Gagal menambahkan user.";
            }
            mysqli_stmt_close($insert_stmt);
        }

        mysqli_stmt_close($stmt);
    // }
}

// Mengedit user
if (isset($_GET['edit_id'])) {
    $user_id = $_GET['edit_id'];
    $query = "SELECT * FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
        $nama = $_POST['nama'];
        $nohp = $_POST['nohp'];
        $email = $_POST['email'];
        // $password = $_POST['password'];
        $alamat = $_POST['alamat'];

        // if ($password) {
        //     $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        // } else {
            $hashedPassword = $user['password']; // Tidak ada perubahan password
        // }

        $update_query = "UPDATE users SET nama_lengkap = ?, no_hp = ?, email = ?, password = ?, alamat = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'sssssi', $nama, $nohp, $email, $hashedPassword, $alamat, $user_id);

        if (mysqli_stmt_execute($update_stmt)) {
            header("Location: admin_user.php"); // Redirect setelah update
            exit();
        } else {
            $error = "Gagal memperbarui data user.";
        }
        mysqli_stmt_close($update_stmt);
    }
}

// Menghapus user
if (isset($_GET['delete_id'])) {
    $user_id = $_GET['delete_id'];
    $query = "DELETE FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $user_id);
    
    if (mysqli_stmt_execute($stmt)) {
        header("Location: admin_user.php"); // Redirect setelah hapus
        exit();
    } else {
        $error = "Gagal menghapus user.";
    }
    mysqli_stmt_close($stmt);
}

// Ambil data user dari database untuk ditampilkan
$query = "SELECT * FROM users";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Getuk Mbah Tambah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
          body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', sans-serif;
            background-color: #f8f9fa;
        }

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
        .content {
            padding: 40px;
            min-height: 100vh;
            background-color: #f1f3f5;
        }

        .card {
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: none;
        }

        .card-body {
            padding: 30px;
        }

        .table {
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
        }

        .table th {
            font-weight: 600;
            background-color: #f8f9fa;
        }

        .table th, .table td {
            vertical-align: middle;
            padding: 12px;
        }

        /* Styling untuk kolom aksi yang lebih lebar */
        .table th:last-child,
        .table td:last-child {
            width: 150px;
            min-width: 150px;
            text-align: center;
        }

        .breadcrumb {
            background-color: transparent;
            padding: 0;
        }

        h1, h2, h3 {
            color: #212529;
            font-weight: 600;
        }

        .btn-primary {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }

        .btn-primary:hover {
            background-color: #0b5ed7;
            border-color: #0a58ca;
        }

        .modal-content {
            border-radius: 12px;
            border: none;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
        }

        .modal-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            border-radius: 12px 12px 0 0;
        }

        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }

        /* Responsive button styles */
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
            line-height: 1.5;
            border-radius: 0.2rem;
        }

        /* Styling untuk tombol aksi */
        .action-buttons {
            display: flex;
            gap: 5px;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
        }

        @media (max-width: 768px) {
            .action-buttons {
                flex-direction: column;
                gap: 3px;
            }
            
            .table th:last-child,
            .table td:last-child {
                width: 120px;
                min-width: 120px;
            }
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-md-3 col-lg-2 px-0">
            <div class="sidebar position-relative">
                <h4>Getuk Admin</h4>
                <a href="admin_home.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
                <a href="admin_produk.php"><i class="bi bi-box-seam me-2"></i>Produk</a>
                <a data-bs-toggle="collapse" href="#menuPesanan" role="button" aria-expanded="false" aria-controls="menuPesanan">
                    <i class="bi bi-cart3 me-2"></i>Pesanan <i class="bi bi-chevron-down ms-1"></i>
                </a>
                <div class="collapse submenu" id="menuPesanan">
                    <a href="admin_pesanan.php"><i class="bi bi-list-check me-2"></i>Semua Pesanan</a>
                    <a href="admin_pesanan.php?status=pending"><i class="bi bi-clock me-2"></i>Pending</a>
                    <a href="admin_pesanan.php?status=diproses"><i class="bi bi-hourglass-split me-2"></i>Diproses</a>
                    <a href="admin_pesanan.php?status=dikirim"><i class="bi bi-truck me-2"></i>Dikirim</a>
                    <a href="admin_pesanan.php?status=selesai"><i class="bi bi-check-circle me-2"></i>Selesai</a>
                    <a href="admin_pesanan.php?status=ditolak"><i class="bi bi-x-circle me-2"></i>Ditolak</a>
                </div>
                <a href="admin_pemasukan.php"><i class="bi bi-currency-dollar me-2"></i>Laporan Pemasukan</a>
                <a href="admin_user.php" class="active"><i class="bi bi-people me-2"></i>Kelola User</a>
                <div class="logout-btn">
                    <a href="admin_login.php" class="btn btn-danger w-100"><i class="bi bi-box-arrow-right me-2"></i>Logout</a>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <div class="col-md-9 col-lg-10">
            <main class="content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Kelola User</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="admin_home.php">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Kelola User</li>
                        </ol>
                    </nav>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i><?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h3 class="mb-0">Daftar Pengguna</h3>
                            <div class="d-flex gap-2">
                                <input type="text" class="form-control" style="width: 250px;" placeholder="Cari user..." id="searchUser" onkeyup="searchTable()">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="openAddModal()">
                                    <i class="bi bi-plus-circle me-2"></i>Tambah User
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" id="userTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 60px;">No</th>
                                        <th><i class="bi bi-person me-2"></i>Nama</th>
                                        <th><i class="bi bi-telephone me-2"></i>Nomor HP</th>
                                        <th><i class="bi bi-envelope me-2"></i>Email</th>
                                        <th><i class="bi bi-geo-alt me-2"></i>Alamat</th>
                                        <th><i class="bi bi-gear me-2"></i>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $no = 1;
                                    while ($row = mysqli_fetch_assoc($result)) { ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td class="nama-cell"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                            <td class="nohp-cell"><?= htmlspecialchars($row['no_hp']) ?></td>
                                            <td class="email-cell"><?= htmlspecialchars($row['email']) ?></td>
                                            <td class="alamat-cell"><?= htmlspecialchars(substr($row['alamat'], 0, 50)) ?><?= strlen($row['alamat']) > 50 ? '...' : '' ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-info text-white me-1" onclick="viewUser(<?= $row['id'] ?>, '<?= htmlspecialchars($row['nama_lengkap']) ?>', '<?= htmlspecialchars($row['no_hp']) ?>', '<?= htmlspecialchars($row['email']) ?>', '<?= htmlspecialchars($row['alamat']) ?>')">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <a href="admin_user.php?edit_id=<?= $row['id'] ?>" class="btn btn-sm btn-primary me-1">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="admin_user.php?delete_id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" 
                                                   onclick="return confirm('Apakah Anda yakin ingin menghapus user ini?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit User -->
<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="userForm" class="modal-content" method="POST">
            <div class="modal-header">
                <h5 class="modal-title" id="userModalLabel">
                    <i class="bi bi-person-plus me-2"></i>Tambah User
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editIndex" name="editIndex" />
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-person me-2"></i>Nama Lengkap</label>
                            <input type="text" class="form-control" name="nama" id="nama" required 
                                   value="<?= isset($user) ? htmlspecialchars($user['nama_lengkap']) : '' ?>" />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-telephone me-2"></i>Nomor HP</label>
                            <input type="text" class="form-control" name="nohp" id="nohp" required 
                                   value="<?= isset($user) ? htmlspecialchars($user['no_hp']) : '' ?>" />
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label"><i class="bi bi-envelope me-2"></i>Email</label>
                    <input type="email" class="form-control" name="email" id="email" required 
                           value="<?= isset($user) ? htmlspecialchars($user['email']) : '' ?>" />
                </div>
                <!-- Password fields commented out -->
                <!--
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-lock me-2"></i>Password</label>
                            <input type="password" class="form-control" name="password" id="password" 
                                   <?= !isset($user) ? 'required' : '' ?> />
                            <?php if (isset($user)): ?>
                                <small class="text-muted">Kosongkan jika tidak ingin mengubah password</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-lock-fill me-2"></i>Konfirmasi Password</label>
                            <input type="password" class="form-control" name="confirmPassword" id="confirmPassword" 
                                   <?= !isset($user) ? 'required' : '' ?> />
                        </div>
                    </div>
                </div>
                -->
                <div class="mb-3">
                    <label class="form-label"><i class="bi bi-geo-alt me-2"></i>Alamat</label>
                    <textarea class="form-control" name="alamat" id="alamat" rows="3" required><?= isset($user) ? htmlspecialchars($user['alamat']) : '' ?></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-2"></i>Batal
                </button>
                <button type="submit" name="<?= isset($user) ? 'update_user' : 'add_user' ?>" class="btn btn-primary">
                    <i class="bi bi-check-circle me-2"></i>Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detail User -->
<div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content p-3">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-lines-fill me-2"></i>Detail User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-4"><strong>Nama:</strong></div>
                    <div class="col-8" id="viewNama"></div>
                </div>
                <div class="row mb-3">
                    <div class="col-4"><strong>Nomor HP:</strong></div>
                    <div class="col-8" id="viewNohp"></div>
                </div>
                <div class="row mb-3">
                    <div class="col-4"><strong>Email:</strong></div>
                    <div class="col-8" id="viewEmail"></div>
                </div>
                <div class="row mb-3">
                    <div class="col-4"><strong>Alamat:</strong></div>
                    <div class="col-8" id="viewAlamat"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Fungsi untuk membuka modal dengan data edit
    function openAddModal() {
        document.getElementById("userModalLabel").innerHTML = '<i class="bi bi-person-plus me-2"></i>Tambah User';
        document.getElementById("userForm").reset();
        document.getElementById("editIndex").value = "";
        
        // Password fields commented out, so no need to set required
        // document.getElementById("password").required = true;
        // document.getElementById("confirmPassword").required = true;
    }

    // Fungsi untuk view detail user
    function viewUser(id, nama, nohp, email, alamat) {
        document.getElementById("viewNama").textContent = nama;
        document.getElementById("viewNohp").textContent = nohp;
        document.getElementById("viewEmail").textContent = email;
        document.getElementById("viewAlamat").textContent = alamat;
        new bootstrap.Modal(document.getElementById("viewModal")).show();
    }

    // Fungsi pencarian
    function searchTable() {
        const input = document.getElementById('searchUser');
        const filter = input.value.toLowerCase();
        const table = document.getElementById('userTable');
        const rows = table.getElementsByTagName('tr');

        for (let i = 1; i < rows.length; i++) { // Mulai dari index 1 untuk skip header
            const cells = rows[i].getElementsByTagName('td');
            let found = false;
            
            // Cek kolom 1 (Nama), 2 (No HP), 3 (Email), 4 (Alamat)
            for (let j = 1; j <= 4; j++) {
                if (cells[j]) {
                    const cellText = cells[j].textContent || cells[j].innerText;
                    if (cellText.toLowerCase().indexOf(filter) > -1) {
                        found = true;
                        break;
                    }
                }
            }
            
            if (found) {
                rows[i].style.display = '';
            } else {
                rows[i].style.display = 'none';
            }
        }
    }

    <?php if (isset($user)): ?>
    // Jika sedang edit, buka modal otomatis
    document.addEventListener('DOMContentLoaded', function() {
        var modal = new bootstrap.Modal(document.getElementById('userModal'));
        document.getElementById("userModalLabel").innerHTML = '<i class="bi bi-pencil me-2"></i>Edit User';
        
        // Password fields commented out, so no need to set required
        // document.getElementById("password").required = false;
        // document.getElementById("confirmPassword").required = false;
        
        modal.show();
    });
    <?php endif; ?>

    // Password validation commented out since password fields are commented
    /*
    document.getElementById('confirmPassword').addEventListener('input', function() {
        var password = document.getElementById('password').value;
        var confirmPassword = this.value;
        
        if (password !== confirmPassword) {
            this.setCustomValidity('Password tidak cocok');
        } else {
            this.setCustomValidity('');
        }
    });
    */
</script>

</body>
</html>