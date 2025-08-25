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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('ERROR: Invalid request method');
}

$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($order_id <= 0) {
    die('ERROR: Invalid order ID');
}

if (!in_array($action, ['approve', 'reject'])) {
    die('ERROR: Invalid action');
}

mysqli_autocommit($conn, false);

try {
    if ($action === 'approve') {
        // Setujui: Pindahkan jadwal baru ke jadwal utama dan hapus permintaan
        $query = "UPDATE pesanan SET 
                    tanggal_pengiriman = COALESCE(tanggal_pengiriman_baru, tanggal_pengiriman),
                    jam_pengiriman = COALESCE(jam_pengiriman_baru, jam_pengiriman),
                    tanggal_pengiriman_baru = NULL,
                    jam_pengiriman_baru = NULL,
                    status_perubahan_jadwal = 'disetujui',
                    updated_at = NOW()
                  WHERE id = ?";
    } else {
        // Tolak: Hapus permintaan perubahan jadwal
        $query = "UPDATE pesanan SET 
                    tanggal_pengiriman_baru = NULL,
                    jam_pengiriman_baru = NULL,
                    status_perubahan_jadwal = 'ditolak',
                    updated_at = NOW()
                  WHERE id = ?";
    }
    
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        throw new Exception('Prepare statement failed: ' . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, 'i', $order_id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Execute failed: ' . mysqli_stmt_error($stmt));
    }
    
    $affected_rows = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    
    if ($affected_rows === 0) {
        throw new Exception('No rows affected - order might not exist');
    }
    
    mysqli_commit($conn);
    
    $message = $action === 'approve' ? 
        'Perubahan jadwal berhasil disetujui' : 
        'Perubahan jadwal berhasil ditolak';
        
    echo "SUCCESS: $message";
    
} catch (Exception $e) {
    mysqli_rollback($conn);
    error_log("Schedule change error: " . $e->getMessage());
    echo "ERROR: " . $e->getMessage();
}

mysqli_close($conn);
?>