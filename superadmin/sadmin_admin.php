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

$error = '';

// Menambah admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $role = $_POST['role'];

    // Validasi role - hanya superadmin yang bisa menambah superadmin
    if ($role === 'superadmin' && $admin_role !== 'superadmin') {
        $error = "Hanya Super Admin yang dapat menambah Super Admin baru!";
    } elseif ($password !== $confirmPassword) {
        $error = "Konfirmasi password tidak cocok!";
    } else {
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Cek apakah email sudah terdaftar
        $query = "SELECT * FROM admin WHERE email = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $error = "Email sudah terdaftar!";
        } else {
            // Masukkan data admin ke database
            $insert_query = "INSERT INTO admin (email, password, role) VALUES (?, ?, ?)";
            $insert_stmt = mysqli_prepare($conn, $insert_query);
            mysqli_stmt_bind_param($insert_stmt, 'sss', $email, $hashedPassword, $role);

            if (mysqli_stmt_execute($insert_stmt)) {
                header("Location: sadmin_admin.php"); // Redirect setelah berhasil
                exit();
            } else {
                $error = "Gagal menambahkan admin.";
            }
            mysqli_stmt_close($insert_stmt);
        }

        mysqli_stmt_close($stmt);
    }
}

// Mengedit admin
if (isset($_GET['edit_id'])) {
    $admin_id = $_GET['edit_id'];
    $query = "SELECT * FROM admin WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $admin_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $admin = mysqli_fetch_assoc($result);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_admin'])) {
        $email = $_POST['email'];
        $password = $_POST['password'];
        $role = $_POST['role'];

        // Validasi role - hanya superadmin yang bisa mengubah ke superadmin
        if ($role === 'superadmin' && $admin_role !== 'superadmin') {
            $error = "Hanya Super Admin yang dapat mengubah role menjadi Super Admin!";
        } else {
            if ($password) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            } else {
                $hashedPassword = $admin['password']; // Tidak ada perubahan password
            }

            $update_query = "UPDATE admin SET email = ?, password = ?, role = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($update_stmt, 'sssi', $email, $hashedPassword, $role, $admin_id);

            if (mysqli_stmt_execute($update_stmt)) {
                header("Location: sadmin_admin.php"); // Redirect setelah update
                exit();
            } else {
                $error = "Gagal memperbarui data admin.";
            }
            mysqli_stmt_close($update_stmt);
        }
    }
}

// Menghapus admin
if (isset($_GET['delete_id'])) {
    $admin_id = $_GET['delete_id'];
    
    // Cek apakah admin yang akan dihapus adalah superadmin
    $check_query = "SELECT role FROM admin WHERE id = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, 'i', $admin_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    $admin_to_delete = mysqli_fetch_assoc($check_result);
    
    if ($admin_to_delete['role'] === 'superadmin') {
        $error = "Tidak dapat menghapus Super Admin!";
    } else {
        $query = "DELETE FROM admin WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 'i', $admin_id);
        
        if (mysqli_stmt_execute($stmt)) {
            header("Location: sadmin_admin.php"); // Redirect setelah hapus
            exit();
        } else {
            $error = "Gagal menghapus admin.";
        }
        mysqli_stmt_close($stmt);
    }
    mysqli_stmt_close($check_stmt);
}

// Ambil data admin dari database untuk ditampilkan
$query = "SELECT * FROM admin ORDER BY 
          CASE 
            WHEN role = 'superadmin' THEN 1 
            WHEN role = 'admin' THEN 2 
            ELSE 3 
          END, id";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Super Admin - Getuk Mbah Tambah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
        }
        .wrapper {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 240px;
            background-color: #198754;
            color: white;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: fixed;
            height: 100vh;
        }
        .nav-links {
            flex-grow: 1;
        }
        .sidebar h5 {
            font-weight: bold;
            margin-bottom: 30px;
        }
        .sidebar a {
            display: block;
            padding: 10px;
            color: white;
            text-decoration: none;
            margin-bottom: 8px;
            border-radius: 4px;
        }
        .sidebar a:hover, .sidebar a.active {
            background-color: #157347;
        }
        .logout-btn {
            background-color: #dc3545;
            padding: 10px;
            text-align: center;
            border-radius: 4px;
            text-decoration: none;
            color: white;
        }
        .logout-btn:hover {
            background-color: #c82333;
        }
        .content {
            margin-left: 240px;
            padding: 30px;
            width: 100%;
            background-color: #f5f7fa;
            min-height: 100vh;
        }
        .card {
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            border: none;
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
            border-color: #198754;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }
        .super-admin-badge {
            background-color: #dc3545;
            color: white;
            font-size: 12px;
            padding: 2px 8px;
            border-radius: 10px;
            margin-left: 5px;
        }
        .password-field {
            position: relative;
        }
        .password-field .toggle-icon {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #198754;
        }
        .password-toggle {
            cursor: pointer;
            color: #198754;
            font-size: 0.875rem;
        }
        .password-toggle:hover {
            text-decoration: underline;
        }
        .password-display {
            font-family: monospace;
            background-color: #f8f9fa;
            padding: 2px 6px;
            border-radius: 4px;
            border: 1px solid #dee2e6;
            display: inline-block;
            min-width: 100px;
        }
        .role-warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 0.875rem;
            margin-top: 5px;
        }
    </style>
</head>
<body>

<div class="wrapper">
    <div class="sidebar">
        <div class="nav-links">
            <h5>Getuk Super Admin</h5>
            <a href="sadmin_home.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
            <a href="sadmin_produk.php"><i class="bi bi-box-seam me-2"></i>Produk</a>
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
            <a href="sadmin_admin.php" class="active"><i class="bi bi-shield-lock me-2"></i>Kelola Admin</a>
        </div>
        <a href="sadmin_login.php" class="logout-btn"><i class="bi bi-box-arrow-right"></i> Logout</a>
    </div>

    <div class="content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">Manajemen Admin</h4>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="sadmin_home.php">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Kelola Admin</li>
                </ol>
            </nav>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Daftar Admin</h5>
            <div class="d-flex gap-2">
                <input type="text" class="form-control" style="width: 250px;" placeholder="Cari admin..." id="searchAdmin" onkeyup="searchTable()">
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#adminModal" onclick="openAddModal()">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Admin
                </button>
            </div>
        </div>

        <div class="card p-4">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="adminTable">
                    <thead class="table-primary">
                        <tr>
                            <th><i class="bi bi-hash me-2"></i>No</th>
                            <th><i class="bi bi-envelope me-2"></i>Email</th>
                            <th><i class="bi bi-lock me-2"></i>Password</th>
                            <th><i class="bi bi-shield me-2"></i>Role</th>
                            <th><i class="bi bi-gear me-2"></i>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($result)) { ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td class="email-cell"><?= htmlspecialchars($row['email']) ?></td>
                                <td>
                                    <span class="password-display" id="pwd-<?= $row['id'] ?>">••••••••••</span>
                                    <span class="password-toggle ms-2" onclick="togglePassword(<?= $row['id'] ?>, 'Password Hash')">
                                        <i class="bi bi-eye"></i> Lihat Hash
                                    </span>
                                </td>
                                <td>
                                    <?php if ($row['role'] === 'superadmin'): ?>
                                        <span class="badge bg-danger">Super Admin</span>
                                    <?php elseif ($row['role'] === 'admin'): ?>
                                        <span class="badge bg-primary">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= ucfirst($row['role']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-info text-white me-1" onclick="viewAdmin('<?= htmlspecialchars($row['email']) ?>', 'Password Hash', '<?= $row['role'] ?>')">
                                        <i class="bi bi-eye"></i> View
                                    </button>
                                    <?php if ($row['role'] !== 'superadmin'): ?>
                                        <a href="sadmin_admin.php?edit_id=<?= $row['id'] ?>" class="btn btn-sm btn-primary me-1">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <a href="sadmin_admin.php?delete_id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Apakah Anda yakin ingin menghapus admin ini?')">
                                            <i class="bi bi-trash"></i> Hapus
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-primary me-1" disabled>
                                            <i class="bi bi-pencil"></i> Edit
                                        </button>
                                        <button class="btn btn-sm btn-danger" disabled>
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit Admin -->
<div class="modal fade" id="adminModal" tabindex="-1" aria-labelledby="adminModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="adminForm" class="modal-content" method="POST">
            <div class="modal-header">
                <h5 class="modal-title" id="adminModalLabel">
                    <i class="bi bi-shield-plus me-2"></i>Tambah Admin
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label"><i class="bi bi-envelope me-2"></i>Email</label>
                    <input type="email" class="form-control" name="email" id="email" required 
                           value="<?= isset($admin) ? htmlspecialchars($admin['email']) : '' ?>" />
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3 password-field">
                            <label class="form-label"><i class="bi bi-lock me-2"></i>Password</label>
                            <input type="password" class="form-control" name="password" id="password" 
                                   <?= !isset($admin) ? 'required' : '' ?> />
                            <span class="toggle-icon" onclick="togglePasswordInput('password')">
                                <i class="bi bi-eye"></i>
                            </span>
                            <?php if (isset($admin)): ?>
                                <small class="text-muted">Kosongkan jika tidak ingin mengubah password</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3 password-field">
                            <label class="form-label"><i class="bi bi-lock-fill me-2"></i>Konfirmasi Password</label>
                            <input type="password" class="form-control" name="confirmPassword" id="confirmPassword" 
                                   <?= !isset($admin) ? 'required' : '' ?> />
                            <span class="toggle-icon" onclick="togglePasswordInput('confirmPassword')">
                                <i class="bi bi-eye"></i>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label"><i class="bi bi-shield me-2"></i>Role</label>
                    <select class="form-select" name="role" id="role" required>
                        <option value="admin" <?= (isset($admin) && $admin['role'] === 'admin') ? 'selected' : '' ?> selected>Admin</option>
                    </select>
                    <div id="roleWarning" class="role-warning" style="display: none;">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <strong>Perhatian:</strong> Hanya Super Admin yang dapat menambah atau mengubah role menjadi Super Admin.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-2"></i>Batal
                </button>
                <button type="submit" name="<?= isset($admin) ? 'update_admin' : 'add_admin' ?>" class="btn btn-success">
                    <i class="bi bi-check-circle me-2"></i>Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detail Admin -->
<div class="modal fade" id="viewModal" tabindex="-1" aria-labelledby="viewModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content p-3">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-shield-check me-2"></i>Detail Admin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3">
                    <div class="col-4"><strong>Email:</strong></div>
                    <div class="col-8" id="viewEmail"></div>
                </div>
                <div class="row mb-3">
                    <div class="col-4"><strong>Password:</strong></div>
                    <div class="col-8">
                        <div class="input-group">
                            <input type="password" class="form-control" id="viewPassword" readonly>
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordInput('viewPassword')">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-4"><strong>Role:</strong></div>
                    <div class="col-8" id="viewRole"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Fungsi untuk toggle password visibility di tabel
    function togglePassword(adminId, passwordHash) {
        const display = document.getElementById('pwd-' + adminId);
        const toggleBtn = display.nextElementSibling;
        
        if (display.textContent.includes('•')) {
            display.textContent = 'Password Hash (tidak dapat ditampilkan)';
            toggleBtn.innerHTML = '<i class="bi bi-eye-slash"></i> Sembunyikan';
        } else {
            display.textContent = '••••••••••';
            toggleBtn.innerHTML = '<i class="bi bi-eye"></i> Lihat Hash';
        }
    }

    function togglePasswordInput(inputId) {
        const input = document.getElementById(inputId);
        const icon = input.nextElementSibling ? input.nextElementSibling.querySelector('i') : input.parentElement.querySelector('i');
        const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
        input.setAttribute('type', type);
        
        if (icon) {
            if (type === 'text') {
                icon.className = 'bi bi-eye-slash';
            } else {
                icon.className = 'bi bi-eye';
            }
        }
    }

    function openAddModal() {
        document.getElementById("adminModalLabel").innerHTML = '<i class="bi bi-shield-plus me-2"></i>Tambah Admin';
        document.getElementById("adminForm").reset();
        
        // Set required untuk password saat tambah admin
        document.getElementById("password").required = true;
        document.getElementById("confirmPassword").required = true;
        
        // Hide role warning
        document.getElementById("roleWarning").style.display = 'none';
    }

    function viewAdmin(email, password, role) {
        document.getElementById("viewEmail").textContent = email;
        document.getElementById("viewPassword").value = password;
        
        // Format role display
        let roleDisplay = '';
        if (role === 'superadmin') {
            roleDisplay = 'Super Admin';
        } else if (role === 'admin') {
            roleDisplay = 'Admin';
        } else {
            roleDisplay = role.charAt(0).toUpperCase() + role.slice(1);
        }
        
        document.getElementById("viewRole").innerHTML = roleDisplay;
        new bootstrap.Modal(document.getElementById("viewModal")).show();
    }

    function searchTable() {
        const input = document.getElementById('searchAdmin');
        const filter = input.value.toLowerCase();
        const table = document.getElementById('adminTable');
        const rows = table.getElementsByTagName('tr');

        for (let i = 1; i < rows.length; i++) {
            const emailCell = rows[i].getElementsByClassName('email-cell')[0];
            if (emailCell) {
                const txtValue = emailCell.textContent || emailCell.innerText;
                if (txtValue.toLowerCase().indexOf(filter) > -1) {
                    rows[i].style.display = '';
                } else {
                    rows[i].style.display = 'none';
                }
            }
        }
    }

    function checkRolePermission() {
        const roleSelect = document.getElementById('role');
        const roleWarning = document.getElementById('roleWarning');
        const currentUserRole = '<?= $admin_role ?>';
        
        if (roleSelect.value === 'superadmin' && currentUserRole !== 'superadmin') {
            roleWarning.style.display = 'block';
        } else {
            roleWarning.style.display = 'none';
        }
    }

    <?php if (isset($admin)): ?>
    // Jika sedang edit, buka modal otomatis
    document.addEventListener('DOMContentLoaded', function() {
        var modal = new bootstrap.Modal(document.getElementById('adminModal'));
        document.getElementById("adminModalLabel").innerHTML = '<i class="bi bi-pencil me-2"></i>Edit Admin';
        
        // Password tidak required saat edit
        document.getElementById("password").required = false;
        document.getElementById("confirmPassword").required = false;
        
        // Check role permission on load
        checkRolePermission();
        
        modal.show();
    });
    <?php endif; ?>

    // Validasi konfirmasi password
    document.getElementById('confirmPassword').addEventListener('input', function() {
        var password = document.getElementById('password').value;
        var confirmPassword = this.value;
        
        if (password !== confirmPassword && password !== '' && confirmPassword !== '') {
            this.setCustomValidity('Password tidak cocok');
        } else {
            this.setCustomValidity('');
        }
    });

    // Validasi password saat input password berubah
    document.getElementById('password').addEventListener('input', function() {
        var password = this.value;
        var confirmPassword = document.getElementById('confirmPassword').value;
        
        if (password !== confirmPassword && password !== '' && confirmPassword !== '') {
            document.getElementById('confirmPassword').setCustomValidity('Password tidak cocok');
        } else {
            document.getElementById('confirmPassword').setCustomValidity('');
        }
    });
</script>

</body>
</html>