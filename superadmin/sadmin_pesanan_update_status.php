<?php
session_start();
require '../koneksi.php';

// Set header untuk response
header('Content-Type: text/plain');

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
// Cek apakah request method adalah POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "ERROR: Invalid request method";
    exit();
}

// Ambil data dari POST
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
$status = isset($_POST['status']) ? trim($_POST['status']) : '';
$alasan_penolakan = isset($_POST['alasan_penolakan']) ? trim($_POST['alasan_penolakan']) : '';

// Validasi input
if ($order_id <= 0) {
    echo "ERROR: Invalid order ID";
    exit();
}

// Validasi status
$valid_statuses = ['pending', 'disetujui', 'menunggu_verifikasi', 'diproses', 'dikirim', 'selesai', 'ditolak'];
if (!in_array($status, $valid_statuses)) {
    echo "ERROR: Invalid status value";
    exit();
}

// Validasi alasan penolakan jika status ditolak
if ($status === 'ditolak' && empty($alasan_penolakan)) {
    echo "ERROR: Alasan penolakan harus diisi jika status ditolak";
    exit();
}

try {
    // Cek apakah pesanan ada
    $check_query = "SELECT id, status FROM pesanan WHERE id = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, 'i', $order_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) === 0) {
        echo "ERROR: Pesanan tidak ditemukan";
        exit();
    }
    
    $current_order = mysqli_fetch_assoc($check_result);
    mysqli_stmt_close($check_stmt);
    
    // Mulai transaksi
    mysqli_autocommit($conn, false);
    
    // Update status pesanan
    if ($status === 'ditolak') {
        // Update dengan alasan penolakan
        $update_query = "UPDATE pesanan SET status = ?, alasan_penolakan = ?, updated_at = NOW() WHERE id = ?";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'ssi', $status, $alasan_penolakan, $order_id);
    } else {
        // Update tanpa alasan penolakan (reset alasan_penolakan jika ada)
        $update_query = "UPDATE pesanan SET status = ?, alasan_penolakan = NULL, updated_at = NOW() WHERE id = ?";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'si', $status, $order_id);
    }
    
    if (!mysqli_stmt_execute($update_stmt)) {
        throw new Exception("Gagal mengupdate status pesanan: " . mysqli_error($conn));
    }
    
    $affected_rows = mysqli_stmt_affected_rows($update_stmt);
    mysqli_stmt_close($update_stmt);
    
    if ($affected_rows === 0) {
        throw new Exception("Tidak ada perubahan data atau pesanan tidak ditemukan");
    }
    // Commit transaksi
    mysqli_commit($conn);
    
    echo "SUCCESS: Status pesanan berhasil diperbarui dari '{$current_order['status']}' ke '$status'";
    
} catch (Exception $e) {
    // Rollback transaksi jika terjadi error
    mysqli_rollback($conn);
    echo "ERROR: " . $e->getMessage();
} finally {
    // Kembalikan autocommit
    mysqli_autocommit($conn, true);
}
?>