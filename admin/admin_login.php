<?php
session_start();
require '../koneksi.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']); // Tambahkan trim untuk konsistensi
    $password = $_POST['password'];

    // Cek apakah admin dengan email tersebut ada DAN role = 'admin'
    $query = "SELECT * FROM admin WHERE email = ? AND role = 'admin'";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 1) {
        $admin = mysqli_fetch_assoc($result);

        // Cek apakah password cocok - PERBAIKAN DI SINI
        // Jika password di database sudah di-hash (dimulai dengan $2y$)
        if (substr($admin['password'], 0, 4) === '$2y$') {
            // Password ter-hash, gunakan password_verify()
            if (password_verify($password, $admin['password'])) {
                // Password valid, set session dengan keys yang berbeda untuk admin
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_role'] = $admin['role'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['user_type'] = 'admin';
                $_SESSION['login_time'] = time();

                // Redirect ke halaman dashboard admin
                header("Location: admin_home.php");
                exit();
            } else {
                $error = "Password salah!";
            }
        } else {
            // Password masih plaintext (untuk backward compatibility)
            if ($password === $admin['password']) {
                // Password valid, set session dengan keys yang berbeda untuk admin
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_role'] = $admin['role'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['user_type'] = 'admin';
                $_SESSION['login_time'] = time();

                // OPSIONAL: Update password ke format hash
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $updateQuery = "UPDATE admin SET password = ? WHERE id = ?";
                $updateStmt = mysqli_prepare($conn, $updateQuery);
                mysqli_stmt_bind_param($updateStmt, 'si', $hashedPassword, $admin['id']);
                mysqli_stmt_execute($updateStmt);
                mysqli_stmt_close($updateStmt);

                header("Location: admin_home.php");
                exit();
            } else {
                $error = "Password salah!";
            }
        }
    } else {
        // Email tidak ditemukan atau bukan admin
        $error = "Email tidak ditemukan atau Anda bukan Admin!";
    }

    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin</title>
    <link href="../asset/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome untuk icon eye -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .password-toggle {
            position: relative;
        }
        .password-toggle-btn {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6c757d;
            cursor: pointer;
            padding: 5px;
            z-index: 10;
        }
        .password-toggle-btn:hover {
            color: #495057;
        }
        .password-toggle-btn:focus {
            outline: none;
            box-shadow: none;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-lg rounded-4">
                    <div class="card-header text-center bg-primary text-white">
                        <h4 class="mb-0">Login Admin</h4>
                    </div>
                    <div class="card-body">
                        <!-- Menampilkan pesan error jika ada -->
                        <?php if ($error): ?>
                            <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>
                        
                        <form action="admin_login.php" method="POST">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" placeholder="admin@example.com" required />
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="password-toggle">
                                    <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required />
                                    <button type="button" class="password-toggle-btn" id="togglePassword">
                                        <i class="fas fa-eye" id="eyeIcon"></i>
                                    </button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Login</button>
                        </form>
                    </div>
                    <div class="card-footer text-center small text-muted">
                        &copy; 2025 Getuk Mbah Tambah
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../asset/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordField = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            }
        });
    </script>
</body>
</html>