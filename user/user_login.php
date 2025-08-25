<?php
session_start();
require '../koneksi.php'; // Pastikan koneksi DB sudah dibuat di file ini

$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Gunakan prepared statement untuk menghindari SQL injection
    $query = "SELECT * FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($result && mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);

        // Verifikasi password menggunakan password_verify
        if (password_verify($password, $user['password'])) {
            // Login berhasil, simpan session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = 'user';
            $_SESSION['nama'] = $user['nama_lengkap'];

            // Redirect ke halaman home user
            header("Location: user_home.php");
            exit();
        } else {
            // Password salah
            $error = "Password salah!";
        }
    } else {
        // Email tidak ditemukan
        $error = "Email tidak ditemukan!";
    }

    mysqli_stmt_close($stmt);
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login User</title>
  <link href="../asset/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-6">
        <div class="card shadow-lg rounded-4">
          <div class="card-header text-center bg-primary text-white">
            <h4 class="mb-0">Login User</h4>
          </div>
          <div class="card-body">
            <!-- Menampilkan pesan error jika ada -->
            <?php if ($error): ?>
              <div class="alert alert-danger text-center"><?= $error ?></div>
            <?php endif; ?>
            <form action="user_login.php" method="post">
              <div class="mb-3">
                <label for="userEmail" class="form-label">Email</label>
                <input type="email" name="email" class="form-control" id="userEmail" placeholder="user@example.com" required />
              </div>
              <div class="mb-3 position-relative">
                <label for="userPassword" class="form-label">Password</label>
                <div class="input-group">
                  <input type="password" name="password" class="form-control" id="userPassword" placeholder="••••••••" required />
                  <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                    <i class="bi bi-eye-slash" id="toggleIcon"></i>
                  </button>
                </div>
              </div>
              
               <!-- Link Lupa Password -->
              <div class="mb-3 text-end">
                <a href="user_katasandi.php" class="forgot-password-link">
                  <i class="bi bi-key me-1"></i>Lupa kata sandi?
                </a>
              </div>
              
              <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>
            <p class="mt-3 text-center">
              Belum punya akun? <a href="user_register.php">Daftar di sini</a>.
            </p>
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
    const togglePassword = document.getElementById('togglePassword');
    const passwordField = document.getElementById('userPassword');
    const toggleIcon = document.getElementById('toggleIcon');

    togglePassword.addEventListener('click', function () {
      const type = passwordField.type === 'password' ? 'text' : 'password';
      passwordField.type = type;
      toggleIcon.classList.toggle('bi-eye');
      toggleIcon.classList.toggle('bi-eye-slash');
    });
  </script>
</body>
</html>