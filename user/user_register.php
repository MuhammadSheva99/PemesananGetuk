<?php
session_start();
require '../koneksi.php'; // Pastikan koneksi DB sudah dibuat di file ini

$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama_lengkap = $_POST['nama_lengkap'];
    $no_hp = $_POST['no_hp'];
    $email_username = $_POST['email_username'];
    $email = $email_username . '@gmail.com'; // Tambahkan domain gmail
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $alamat = $_POST['alamat'];

    // Validasi email username (tidak boleh kosong dan tidak boleh mengandung karakter khusus)
    if (empty($email_username)) {
        $error = "Username email tidak boleh kosong!";
    } elseif (!preg_match('/^[a-zA-Z0-9._-]+$/', $email_username)) {
        $error = "Username email hanya boleh mengandung huruf, angka, titik, garis bawah, dan tanda minus!";
    } elseif ($password !== $confirm_password) {
        $error = "Password dan konfirmasi password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        // Cek apakah email sudah terdaftar
        $query = "SELECT * FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $error = "Email sudah terdaftar!";
        } else {
            // PERBAIKAN: Hash password sebelum menyimpan ke database
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Masukkan data pengguna ke database dengan password yang sudah di-hash
            $insert_query = "INSERT INTO users (nama_lengkap, no_hp, email, password, alamat) 
                             VALUES (?, ?, ?, ?, ?)";
            $insert_stmt = mysqli_prepare($conn, $insert_query);
            mysqli_stmt_bind_param($insert_stmt, 'sssss', $nama_lengkap, $no_hp, $email, $hashed_password, $alamat);
            
            if (mysqli_stmt_execute($insert_stmt)) {
                $_SESSION['user_id'] = mysqli_insert_id($conn); // Set session user
                $_SESSION['role'] = 'user';
                $_SESSION['nama'] = $nama_lengkap;

                // Arahkan ke halaman login setelah berhasil registrasi
                header("Location: user_login.php");
                exit();
            } else {
                $error = "Terjadi kesalahan, silakan coba lagi.";
            }
        }
        
        // Tutup statement untuk mencegah memory leak
        mysqli_stmt_close($stmt);
        if (isset($insert_stmt)) {
            mysqli_stmt_close($insert_stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register User</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
</head>
<body class="bg-light">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-6">
        <div class="card shadow-lg rounded-4">
          <div class="card-header text-center bg-primary text-white">
            <h4 class="mb-0">Register Akun User</h4>
          </div>
          <div class="card-body">
            <?php if ($error): ?>
              <div class="alert alert-danger text-center"><?= $error ?></div>
            <?php endif; ?>
            <form action="user_register.php" method="post">
              <div class="mb-3">
                <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" placeholder="Nama Anda" required />
              </div>
              <div class="mb-3">
                <label for="no_hp" class="form-label">Nomor HP</label>
                <input type="tel" class="form-control" id="no_hp" name="no_hp" placeholder="08xxxxxxxxxx" required />
              </div>
              <div class="mb-3">
                <label for="email_username" class="form-label">Email Gmail</label>
                <div class="input-group">
                  <input type="text" class="form-control" id="email_username" name="email_username" 
                         placeholder="username" pattern="[a-zA-Z0-9._-]+" 
                         title="Hanya huruf, angka, titik, garis bawah, dan tanda minus yang diperbolehkan" required />
                  <span class="input-group-text">@gmail.com</span>
                </div>
                <small class="form-text text-muted">Masukkan username Gmail Anda tanpa @gmail.com</small>
              </div>
              <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                  <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required />
                  <span class="input-group-text" style="cursor:pointer" onclick="togglePassword('password', this)">
                    <i class="bi bi-eye-slash"></i>
                  </span>
                </div>
              </div>
              <div class="mb-3">
                <label for="confirmPassword" class="form-label">Konfirmasi Password</label>
                <div class="input-group">
                  <input type="password" class="form-control" id="confirmPassword" name="confirm_password" placeholder="••••••••" required />
                  <span class="input-group-text" style="cursor:pointer" onclick="togglePassword('confirmPassword', this)">
                    <i class="bi bi-eye-slash"></i>
                  </span>
                </div>
              </div>
              <div class="mb-3">
                <label for="alamat" class="form-label">Alamat</label>
                <input type="text" class="form-control" id="alamat" name="alamat" placeholder="Alamat Anda" required />
              </div>
              <button type="submit" class="btn btn-primary w-100">Daftar</button>
            </form>
            <p class="mt-3 text-center">
              Sudah punya akun? <a href="user_login.php">Login di sini</a>.
            </p>
          </div>
          <div class="card-footer text-center small text-muted">
            &copy; 2025 Your Company
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    function togglePassword(inputId, el) {
      const input = document.getElementById(inputId);
      const icon = el.querySelector('i');
      if (input.type === "password") {
        input.type = "text";
        icon.classList.remove("bi-eye-slash");
        icon.classList.add("bi-eye");
      } else {
        input.type = "password";
        icon.classList.remove("bi-eye");
        icon.classList.add("bi-eye-slash");
      }
    }

    // Validasi input email username saat mengetik
    document.getElementById('email_username').addEventListener('input', function(e) {
      const value = e.target.value;
      const validPattern = /^[a-zA-Z0-9._-]*$/;
      
      if (!validPattern.test(value)) {
        e.target.setCustomValidity('Hanya huruf, angka, titik, garis bawah, dan tanda minus yang diperbolehkan');
      } else {
        e.target.setCustomValidity('');
      }
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>