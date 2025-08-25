<?php
session_start();
require '../koneksi.php'; // Pastikan koneksi DB sudah dibuat di file ini

// Import PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require '../vendor/autoload.php'; // Pastikan Composer autoload sudah di-include

$error = '';
$success = '';
$step = isset($_POST['step']) ? $_POST['step'] : 1;

// Konfigurasi Email - Ganti dengan kredensial email Anda
define('SMTP_HOST', 'smtp.gmail.com'); // Untuk Gmail
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'mariajenova2@gmail.com'); // Ganti dengan email Anda
define('SMTP_PASSWORD', 'wanshfntiaiwugkz'); // App Password Gmail atau password email
define('FROM_EMAIL', 'your-email@gmail.com'); // Email pengirim
define('FROM_NAME', 'Getuk Mbah Tambah'); // Nama pengirim

// Function untuk generate kode verifikasi
function generateVerificationCode() {
    return sprintf("%06d", mt_rand(100000, 999999));
}

// Function untuk kirim email menggunakan PHPMailer
function sendVerificationEmail($email, $code, $userName) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        
        // Charset
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        
        // Recipients
        $mail->setFrom(FROM_EMAIL, FROM_NAME);
        $mail->addAddress($email, $userName);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Kode Verifikasi Reset Password - Getuk Mbah Tambah';
        
        // HTML body
        $htmlBody = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                .container { max-width: 600px; margin: 0 auto; font-family: Arial, sans-serif; }
                .header { background-color: #0d6efd; padding: 20px; text-align: center; color: #fff; }
                .content { padding: 30px; background-color: #f8f9fa; }
                .code-box { 
                    background-color: #fff; 
                    border: 2px dashed #0d6efd; 
                    padding: 20px; 
                    text-align: center; 
                    margin: 20px 0;
                    border-radius: 8px;
                }
                .code { font-size: 32px; font-weight: bold; color: #dc3545; letter-spacing: 5px; }
                .footer { padding: 20px; text-align: center; font-size: 12px; color: #6c757d; }
                .warning { color: #dc3545; font-weight: bold; margin-top: 15px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1> Getuk Mbah Tambah</h1>
                    <h2>Reset Password</h2>
                </div>
                <div class='content'>
                    <h3>Halo, " . htmlspecialchars($userName) . "!</h3>
                    <p>Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.</p>
                    <p>Gunakan kode verifikasi berikut untuk melanjutkan proses reset password:</p>
                    
                    <div class='code-box'>
                        <div class='code'>" . $code . "</div>
                    </div>
                    
                    <p><strong>Kode ini akan kedaluwarsa dalam 5 menit.</strong></p>
                    
                    <div class='warning'>
                        ⚠️ Pesan Sheva, jika Anda tidak meminta reset password, abaikan email ini dan kata sandi Anda akan tetap aman.
                    </div>
                    
                    <hr style='margin: 30px 0; border: 1px solid #dee2e6;'>
                    
                    <p><strong>Tips Keamanan:</strong></p>
                    <ul>
                        <li>Jangan bagikan kode ini kepada siapa pun</li>
                        <li>Pastikan Anda mengakses situs web kami dari URL resmi</li>
                        <li>Gunakan password yang kuat dan unik</li>
                    </ul>
                </div>
                <div class='footer'>
                    <p>&copy; 2025 Getuk Mbah Tambah. Semua hak dilindungi.</p>
                    <p>Email ini dikirim secara otomatis, mohon jangan membalas email ini.</p>
                </div>
            </div>
        </body>
        </html>";
        
        $mail->Body = $htmlBody;
        
        // Alternative plain text body
        $mail->AltBody = "
        Halo " . $userName . ",
        
        Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda di Getuk Mbah Tambah.
        
        Kode Verifikasi: " . $code . "
        
        Kode ini akan kedaluwarsa dalam 5 menit.
        
        Jika Anda tidak meminta reset password, abaikan email ini.
        
        Terima kasih,
        Tim Getuk Mbah Tambah
        ";
        
        $mail->send();
        
        // Simpan kode di session untuk verifikasi
        $_SESSION['verification_code'] = $code;
        $_SESSION['verification_email'] = $email;
        $_SESSION['code_expiry'] = time() + (5 * 60); // 5 menit expired
        
        return true;
        
    } catch (Exception $e) {
        error_log("Mailer Error: " . $mail->ErrorInfo);
        return false;
    }
}

// Function untuk log aktivitas (optional)
function logUserActivity($userId, $activity, $conn) {
    try {
        // Cek apakah tabel user_activity_log ada
        $checkTable = "SHOW TABLES LIKE 'user_activity_log'";
        $result = mysqli_query($conn, $checkTable);
        
        if (mysqli_num_rows($result) > 0) {
            $logQuery = "INSERT INTO user_activity_log (user_id, activity, ip_address, created_at) VALUES (?, ?, ?, NOW())";
            $logStmt = mysqli_prepare($conn, $logQuery);
            $userIP = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
            mysqli_stmt_bind_param($logStmt, 'iss', $userId, $activity, $userIP);
            mysqli_stmt_execute($logStmt);
            mysqli_stmt_close($logStmt);
        }
        // Jika tabel tidak ada, skip logging tanpa error
    } catch (Exception $e) {
        // Log error tapi tidak hentikan proses
        error_log("Activity log error: " . $e->getMessage());
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if ($step == 1) {
        // Step 1: Kirim kode verifikasi
        $email = trim($_POST['email']);
        
        if (empty($email)) {
            $error = "Email tidak boleh kosong.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Format email tidak valid.";
        } else {
            // Cek apakah email ada di database
            $query = "SELECT id, nama_lengkap FROM users WHERE email = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            if (mysqli_num_rows($result) === 1) {
                $user = mysqli_fetch_assoc($result);
                $code = generateVerificationCode();
                
                if (sendVerificationEmail($email, $code, $user['nama_lengkap'])) {
                    $_SESSION['reset_user_id'] = $user['id'];
                    $_SESSION['reset_user_name'] = $user['nama_lengkap'];
                    $success = "Kode verifikasi telah dikirim ke email Anda. Silakan periksa inbox dan folder spam.";
                    $step = 2;
                } else {
                    $error = "Gagal mengirim email. Silakan coba lagi atau hubungi administrator.";
                }
            } else {
                $error = "Email tidak terdaftar dalam sistem.";
            }
            mysqli_stmt_close($stmt);
        }
    } 
    elseif ($step == 2) {
        // Step 2: Verifikasi kode
        $inputCode = trim($_POST['verification_code']);
        
        if (empty($inputCode)) {
            $error = "Kode verifikasi tidak boleh kosong.";
        } elseif (!isset($_SESSION['verification_code']) || !isset($_SESSION['code_expiry'])) {
            $error = "Sesi verifikasi tidak valid. Silakan mulai ulang.";
            $step = 1;
        } elseif (time() > $_SESSION['code_expiry']) {
            $error = "Kode verifikasi telah kedaluwarsa. Silakan minta kode baru.";
            unset($_SESSION['verification_code'], $_SESSION['code_expiry']);
            $step = 1;
        } elseif ($inputCode !== $_SESSION['verification_code']) {
            $error = "Kode verifikasi salah. Silakan coba lagi.";
        } else {
            $success = "Kode verifikasi benar!";
            $step = 3;
        }
    }
    elseif ($step == 3) {
        // Step 3: Update password
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        if (empty($newPassword) || empty($confirmPassword)) {
            $error = "Semua field harus diisi.";
        } elseif (strlen($newPassword) < 6) {
            $error = "Password harus minimal 6 karakter.";
        } elseif ($newPassword !== $confirmPassword) {
            $error = "Konfirmasi password tidak cocok.";
        } elseif (!isset($_SESSION['reset_user_id'])) {
            $error = "Sesi reset tidak valid. Silakan mulai ulang.";
            $step = 1;
        } else {
            // Update password di database
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $query = "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, 'si', $hashedPassword, $_SESSION['reset_user_id']);
            
            if (mysqli_stmt_execute($stmt)) {
                // Log aktivitas (opsional - tidak akan error jika tabel tidak ada)
                logUserActivity($_SESSION['reset_user_id'], 'Password Reset', $conn);
                
                // Bersihkan session
                unset($_SESSION['verification_code'], $_SESSION['code_expiry'], 
                      $_SESSION['verification_email'], $_SESSION['reset_user_id'], 
                      $_SESSION['reset_user_name']);
                
                $success = "Password berhasil diubah! Anda akan dialihkan ke halaman login dalam 3 detik.";
                echo "<script>
                        setTimeout(function() {
                            window.location.href = 'user_login.php';
                        }, 3000);
                      </script>";
            } else {
                $error = "Gagal mengubah password. Silakan coba lagi.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Handle resend kode
if (isset($_GET['resend']) && $_GET['resend'] == '1') {
    if (isset($_SESSION['verification_email']) && isset($_SESSION['reset_user_name'])) {
        $newCode = generateVerificationCode();
        if (sendVerificationEmail($_SESSION['verification_email'], $newCode, $_SESSION['reset_user_name'])) {
            $success = "Kode verifikasi baru telah dikirim ke email Anda.";
            $step = 2;
        } else {
            $error = "Gagal mengirim ulang kode. Silakan coba lagi.";
        }
    } else {
        $error = "Sesi tidak valid untuk mengirim ulang kode.";
        $step = 1;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Lupa Kata Sandi - Getuk Mbah Tambah</title>
  <link href="../asset/css/bootstrap.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>
    body {
      background-color: #ffffff;
      min-height: 100vh;
      padding: 20px 0;
    }
    .form-container {
      max-width: 450px;
      margin: auto;
    }
    .step-indicator {
      display: flex;
      justify-content: center;
      margin-bottom: 2rem;
    }
    .step {
      width: 35px;
      height: 35px;
      border-radius: 50%;
      background-color: #dee2e6;
      color: #6c757d;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      margin: 0 15px;
      position: relative;
      transition: all 0.3s ease;
    }
    .step.active {
      background-color: #0d6efd;
      color: #fff;
      transform: scale(1.1);
      box-shadow: 0 4px 8px rgba(13, 110, 253, 0.3);
    }
    .step.completed {
      background-color: #0d6efd;
      color: #fff;
    }
    .step::after {
      content: '';
      position: absolute;
      top: 50%;
      left: 100%;
      width: 30px;
      height: 3px;
      background-color: #dee2e6;
      transform: translateY(-50%);
      transition: background-color 0.3s ease;
    }
    .step:last-child::after {
      display: none;
    }
    .step.completed::after {
      background-color: #0d6efd;
    }
    .verification-code-input {
      font-size: 1.5rem;
      letter-spacing: 0.8rem;
      text-align: center;
      font-weight: bold;
    }
    .card {
      border: none;
      box-shadow: 0 15px 35px rgba(0,0,0,0.1);
    }
    .btn-primary {
      background: #0d6efd;
      border: none;
      box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
      transition: all 0.3s ease;
    }
    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(13, 110, 253, 0.4);
      background: #0b5ed7;
    }
    .alert {
      border: none;
      border-radius: 10px;
    }
    .email-info {
      background: linear-gradient(45deg, #e7f3ff, #f0f8ff);
      border-radius: 10px;
      padding: 15px;
      margin: 15px 0;
      border-left: 4px solid #0d6efd;
    }
  </style>
</head>
<body>
  <div class="container py-5">
    <div class="form-container">
      
      <div class="card shadow-lg rounded-4">
        <div class="card-header text-center bg-primary text-white">
          <h4 class="mb-0"> Lupa Kata Sandi</h4>
          <small>Getuk Mbah Tambah</small>
        </div>
        <div class="card-body p-4">
          <!-- Step Indicator -->
          <div class="step-indicator">
            <div class="step <?= $step >= 1 ? ($step == 1 ? 'active' : 'completed') : '' ?>">1</div>
            <div class="step <?= $step >= 2 ? ($step == 2 ? 'active' : 'completed') : '' ?>">2</div>
            <div class="step <?= $step >= 3 ? ($step == 3 ? 'active' : 'completed') : '' ?>">3</div>
          </div>

          <!-- Alert Messages -->
          <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
              <i class="bi bi-exclamation-triangle-fill me-2"></i>
              <?= htmlspecialchars($error) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          <?php endif; ?>

          <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
              <i class="bi bi-check-circle-fill me-2"></i>
              <?= htmlspecialchars($success) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          <?php endif; ?>

          <?php if ($step == 1): ?>
          <!-- Step 1: Email Form -->
          <form method="POST" novalidate>
            <input type="hidden" name="step" value="1">
            <h5 class="text-center mb-3"> Masukkan Email Anda</h5>
            <p class="text-center text-muted mb-4">Kami akan mengirimkan kode verifikasi ke email yang terdaftar.</p>
            <div class="mb-3">
              <label for="email" class="form-label">Alamat Email</label>
              <input type="email" name="email" id="email" class="form-control form-control-lg" 
                     placeholder="nama@gmail.com" required autocomplete="email"
                     value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" />
              <div class="form-text">
                <i class="bi bi-info-circle me-1"></i>
                Pastikan email yang dimasukkan benar dan dapat diakses.
              </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
              <i class="bi bi-envelope me-2"></i>Kirim Kode Verifikasi
            </button>
            <div class="text-center">
              <a href="user_login.php" class="btn btn-link">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Login
              </a>
            </div>
          </form>

          <?php elseif ($step == 2): ?>
          <!-- Step 2: Code Verification Form -->
          <form method="POST">
            <input type="hidden" name="step" value="2">
            <h5 class="text-center mb-3">🔑 Verifikasi Kode</h5>
            
            <div class="email-info text-center">
              <i class="bi bi-envelope-check fs-3 text-primary d-block mb-2"></i>
              <p class="mb-2">Kode verifikasi telah dikirim ke:</p>
              <strong class="text-primary"><?= htmlspecialchars($_SESSION['verification_email']) ?></strong>
              <small class="d-block text-muted mt-1">
                Periksa inbox dan folder spam Anda
              </small>
            </div>
            
            <div class="mb-3">
              <label for="verification_code" class="form-label">Kode Verifikasi (6 digit)</label>
              <input type="text" name="verification_code" id="verification_code" 
                     class="form-control form-control-lg verification-code-input" 
                     placeholder="123456" maxlength="6" required pattern="[0-9]{6}" 
                     autocomplete="one-time-code" />
              <div class="form-text">
                <i class="bi bi-clock me-1"></i>
                Kode berlaku selama 5 menit
              </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
              <i class="bi bi-check-circle me-2"></i>Verifikasi Kode
            </button>
            <div class="text-center">
              <a href="?resend=1" class="btn btn-outline-primary btn-sm me-2">
                <i class="bi bi-arrow-clockwise me-1"></i>Kirim Ulang
              </a>
              <a href="user_katasandi.php" class="btn btn-link btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Mulai Ulang
              </a>
            </div>
          </form>

          <?php elseif ($step == 3): ?>
          <!-- Step 3: Change Password Form -->
          <form method="POST" id="passwordForm">
            <input type="hidden" name="step" value="3">
            <h5 class="text-center mb-3">🛡️ Buat Kata Sandi Baru</h5>
            
            <div class="email-info text-center">
              <p class="mb-2">Mengatur ulang kata sandi untuk:</p>
              <strong class="text-primary"><?= htmlspecialchars($_SESSION['verification_email']) ?></strong>
            </div>
            
            <div class="mb-3">
              <label for="new_password" class="form-label">Kata Sandi Baru</label>
              <div class="input-group">
                <input type="password" name="new_password" id="new_password" 
                       class="form-control form-control-lg" placeholder="••••••••" 
                       required minlength="6" autocomplete="new-password" />
                <button class="btn btn-outline-secondary" type="button" id="toggleNewPassword">
                  <i class="bi bi-eye-slash" id="toggleNewIcon"></i>
                </button>
              </div>
              <div class="form-text">
                <i class="bi bi-shield-check me-1"></i>
                Minimal 6 karakter, gunakan kombinasi huruf dan angka
              </div>
            </div>
            <div class="mb-3">
              <label for="confirm_password" class="form-label">Konfirmasi Kata Sandi</label>
              <div class="input-group">
                <input type="password" name="confirm_password" id="confirm_password" 
                       class="form-control form-control-lg" placeholder="••••••••" 
                       required minlength="6" autocomplete="new-password" />
                <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                  <i class="bi bi-eye-slash" id="toggleConfirmIcon"></i>
                </button>
              </div>
              <div id="passwordMatchInfo" class="form-text"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3" id="submitBtn">
              <i class="bi bi-shield-check me-2"></i>Simpan Kata Sandi Baru
            </button>
            <div class="text-center">
              <a href="user_katasandi.php" class="btn btn-link btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Mulai Ulang
              </a>
            </div>
          </form>
          <?php endif; ?>

        </div>
        <div class="card-footer text-center small text-muted bg-light">
          &copy; 2025 Getuk Mbah Tambah - Keamanan Data Terjamin
        </div>
      </div>
    </div>
  </div>

  <script src="../asset/js/bootstrap.bundle.min.js"></script>
  <script>
    // Toggle password visibility
    function setupPasswordToggle(toggleId, passwordId, iconId) {
      const toggleButton = document.getElementById(toggleId);
      const passwordField = document.getElementById(passwordId);
      const toggleIcon = document.getElementById(iconId);
      
      if (toggleButton && passwordField && toggleIcon) {
        toggleButton.addEventListener('click', function () {
          const type = passwordField.type === 'password' ? 'text' : 'password';
          passwordField.type = type;
          toggleIcon.classList.toggle('bi-eye');
          toggleIcon.classList.toggle('bi-eye-slash');
        });
      }
    }

    // Setup toggle untuk kedua password field
    setupPasswordToggle('toggleNewPassword', 'new_password', 'toggleNewIcon');
    setupPasswordToggle('toggleConfirmPassword', 'confirm_password', 'toggleConfirmIcon');

    // Auto format kode verifikasi (hanya angka)
    const codeInput = document.getElementById('verification_code');
    if (codeInput) {
      codeInput.addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '');
        
        // Auto submit jika 6 digit terisi
        if (this.value.length === 6) {
          this.form.submit();
        }
      });
      
      // Focus otomatis
      codeInput.focus();
    }

    // Password strength and confirmation validation
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    const passwordMatchInfo = document.getElementById('passwordMatchInfo');
    const submitBtn = document.getElementById('submitBtn');
    
    if (newPassword && confirmPassword && passwordMatchInfo) {
      function validatePassword() {
        const password = newPassword.value;
        const confirmPass = confirmPassword.value;
        
        // Reset custom validity
        confirmPassword.setCustomValidity('');
        
        if (confirmPass.length > 0) {
          if (password === confirmPass) {
            passwordMatchInfo.innerHTML = '<i class="bi bi-check-circle text-success me-1"></i>Password cocok';
            passwordMatchInfo.className = 'form-text text-success';
            submitBtn.disabled = false;
          } else {
            passwordMatchInfo.innerHTML = '<i class="bi bi-x-circle text-danger me-1"></i>Password tidak cocok';
            passwordMatchInfo.className = 'form-text text-danger';
            confirmPassword.setCustomValidity('Password tidak cocok');
            submitBtn.disabled = true;
          }
        } else {
          passwordMatchInfo.innerHTML = '';
          submitBtn.disabled = false;
        }
      }
      
      newPassword.addEventListener('input', validatePassword);
      confirmPassword.addEventListener('input', validatePassword);
    }

    // Form validation
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
      form.addEventListener('submit', function(e) {
        if (!form.checkValidity()) {
          e.preventDefault();
          e.stopPropagation();
        }
        form.classList.add('was-validated');
      });
    });

    // Auto focus untuk email input
    const emailInput = document.getElementById('email');
    if (emailInput) {
      emailInput.focus();
    }
  </script>
</body>
</html>