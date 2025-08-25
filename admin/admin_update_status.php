<?php
// File: update_status_pesanan.php
session_start();
require '../koneksi.php';

// Set header untuk JSON response
header('Content-Type: application/json');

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

// Cek method request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Ambil data JSON dari request
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit();
}

// Validasi input
$order_id = isset($input['order_id']) ? intval($input['order_id']) : 0;
$new_status = isset($input['status']) ? trim($input['status']) : '';
$alasan_penolakan = isset($input['alasan_penolakan']) ? trim($input['alasan_penolakan']) : '';

if (!$order_id || !$new_status) {
    echo json_encode(['success' => false, 'message' => 'Order ID dan status harus diisi']);
    exit();
}

// Validasi status yang diizinkan
$allowed_statuses = ['pending', 'disetujui', 'menunggu_verifikasi', 'diproses', 'dikirim', 'selesai', 'ditolak'];
if (!in_array($new_status, $allowed_statuses)) {
    echo json_encode(['success' => false, 'message' => 'Status tidak valid']);
    exit();
}

// Validasi alasan penolakan jika status ditolak
if ($new_status === 'ditolak' && empty($alasan_penolakan)) {
    echo json_encode(['success' => false, 'message' => 'Alasan penolakan harus diisi']);
    exit();
}

try {
    // Mulai transaction
    mysqli_begin_transaction($conn);
    
    // Cek apakah pesanan exists
    $check_query = "SELECT id, status FROM pesanan WHERE id = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, 'i', $order_id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    $existing_order = mysqli_fetch_assoc($check_result);
    mysqli_stmt_close($check_stmt);
    
    if (!$existing_order) {
        throw new Exception('Pesanan tidak ditemukan');
    }
    
    // Siapkan query update
    if ($new_status === 'ditolak') {
        $update_query = "UPDATE pesanan SET status = ?, alasan_penolakan = ?, updated_at = NOW() WHERE id = ?";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'ssi', $new_status, $alasan_penolakan, $order_id);
    } else {
        // Jika status bukan ditolak, reset alasan penolakan
        $update_query = "UPDATE pesanan SET status = ?, alasan_penolakan = NULL, updated_at = NOW() WHERE id = ?";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'si', $new_status, $order_id);
    }
    
    // Eksekusi update
    if (!mysqli_stmt_execute($update_stmt)) {
        throw new Exception('Gagal memperbarui status pesanan');
    }
    
    mysqli_stmt_close($update_stmt);
    
    // Log activity (opsional)
    $log_query = "INSERT INTO log_activity (admin_id, activity, order_id, created_at) VALUES (?, ?, ?, NOW())";
    $log_stmt = mysqli_prepare($conn, $log_query);
    $activity = "Update status pesanan dari '{$existing_order['status']}' ke '{$new_status}'";
    mysqli_stmt_bind_param($log_stmt, 'isi', $_SESSION['admin_id'], $activity, $order_id);
    mysqli_stmt_execute($log_stmt);
    mysqli_stmt_close($log_stmt);
    
    // Commit transaction
    mysqli_commit($conn);
    
    // Response sukses
    echo json_encode([
        'success' => true, 
        'message' => 'Status pesanan berhasil diperbarui',
        'new_status' => $new_status,
        'alasan_penolakan' => $alasan_penolakan
    ]);
    
} catch (Exception $e) {
    // Rollback transaction
    mysqli_rollback($conn);
    
    // Log error
    error_log("Update status error: " . $e->getMessage());
    
    // Response error
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}
?>