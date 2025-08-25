<?php
session_start();
require '../koneksi.php';

// Set header untuk JSON response
header('Content-Type: application/json');

// DEBUG: Log semua data yang diterima
error_log("REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD']);
error_log("POST data: " . print_r($_POST, true));
error_log("Raw input: " . file_get_contents("php://input"));

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Cek method request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid request method',
        'debug' => [
            'method' => $_SERVER['REQUEST_METHOD'],
            'post_data' => $_POST,
            'raw_input' => file_get_contents("php://input")
        ]
    ]);
    exit();
}

$user_id = $_SESSION['user_id'];
$pesanan_id = $_POST['pesanan_id'] ?? 0;

if (!$pesanan_id) {
    echo json_encode(['success' => false, 'message' => 'ID pesanan tidak valid']);
    exit();
}

// Mulai transaction untuk memastikan konsistensi data
mysqli_autocommit($conn, false);

try {
    // Log untuk debugging
    error_log("Attempting to cancel order - ID: $pesanan_id, User: $user_id");
    
    // Cek apakah pesanan masih bisa dibatalkan
    $query_check = "SELECT status FROM pesanan WHERE id = ? AND user_id = ?";
    $stmt_check = mysqli_prepare($conn, $query_check);
    mysqli_stmt_bind_param($stmt_check, 'ii', $pesanan_id, $user_id);
    mysqli_stmt_execute($stmt_check);
    $result_check = mysqli_stmt_get_result($stmt_check);
    $pesanan_data = mysqli_fetch_assoc($result_check);
    mysqli_stmt_close($stmt_check);
    
    error_log("Order found: " . json_encode($pesanan_data));
    
    if (!$pesanan_data) {
        throw new Exception('Pesanan tidak ditemukan.');
    }
    
    if (strtolower($pesanan_data['status']) !== 'pending') {
        throw new Exception('Pesanan tidak dapat dibatalkan karena sudah diproses.');
    }
    
    // Kembalikan stok produk
    $query_restore_stock = "
        UPDATE produk p
        INNER JOIN pesanan_detail pd ON p.id = pd.produk_id
        SET p.stok = p.stok + pd.jumlah
        WHERE pd.pesanan_id = ?
    ";
    $stmt_restore = mysqli_prepare($conn, $query_restore_stock);
    mysqli_stmt_bind_param($stmt_restore, 'i', $pesanan_id);
    
    if (!mysqli_stmt_execute($stmt_restore)) {
        throw new Exception('Gagal mengembalikan stok produk.');
    }
    
    $affected_stock = mysqli_stmt_affected_rows($stmt_restore);
    mysqli_stmt_close($stmt_restore);
    
    // Update status pesanan menjadi dibatalkan
    $query_cancel = "
        UPDATE pesanan 
        SET status = 'dibatalkan', 
            catatan_admin = CONCAT(IFNULL(catatan_admin, ''), '\nPesanan dibatalkan oleh customer pada ', NOW()),
            updated_at = NOW() 
        WHERE id = ? AND user_id = ?
    ";
    $stmt_cancel = mysqli_prepare($conn, $query_cancel);
    mysqli_stmt_bind_param($stmt_cancel, 'ii', $pesanan_id, $user_id);
    
    if (!mysqli_stmt_execute($stmt_cancel)) {
        throw new Exception('Gagal membatalkan pesanan.');
    }
    
    $affected_rows = mysqli_stmt_affected_rows($stmt_cancel);
    mysqli_stmt_close($stmt_cancel);
    
    if ($affected_rows === 0) {
        throw new Exception('Pesanan tidak dapat dibatalkan atau tidak ditemukan.');
    }
    
    // Commit transaction
    mysqli_commit($conn);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Pesanan berhasil dibatalkan dan stok produk telah dikembalikan.',
        'debug' => [
            'pesanan_id' => $pesanan_id,
            'user_id' => $user_id,
            'affected_rows' => $affected_rows,
            'affected_stock' => $affected_stock
        ]
    ]);
    
} catch (Exception $e) {
    // Rollback transaction jika terjadi error
    mysqli_rollback($conn);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage(),
        'debug' => [
            'pesanan_id' => $pesanan_id,
            'user_id' => $user_id,
            'error' => $e->getMessage()
        ]
    ]);
} finally {
    // Kembalikan autocommit
    mysqli_autocommit($conn, true);
}
?>