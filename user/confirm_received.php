<?php
session_start();
require '../koneksi.php';

// Set header untuk JSON response
header('Content-Type: application/json');

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Cek method request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$user_id = $_SESSION['user_id'];
$pesanan_id = $_POST['pesanan_id'] ?? 0;

if (!$pesanan_id) {
    echo json_encode(['success' => false, 'message' => 'ID pesanan tidak valid']);
    exit();
}

try {
    // Update status pesanan menjadi selesai
    $query_update = "UPDATE pesanan SET status = 'selesai', updated_at = NOW() WHERE id = ? AND user_id = ? AND status = 'dikirim'";
    $stmt_update = mysqli_prepare($conn, $query_update);
    mysqli_stmt_bind_param($stmt_update, 'ii', $pesanan_id, $user_id);
    
    if (!mysqli_stmt_execute($stmt_update)) {
        throw new Exception('Gagal mengupdate status pesanan.');
    }
    
    $affected_rows = mysqli_stmt_affected_rows($stmt_update);
    mysqli_stmt_close($stmt_update);
    
    if ($affected_rows > 0) {
        echo json_encode([
            'success' => true, 
            'message' => 'Pesanan berhasil dikonfirmasi sebagai selesai.',
            'debug' => [
                'pesanan_id' => $pesanan_id,
                'user_id' => $user_id,
                'affected_rows' => $affected_rows
            ]
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Pesanan tidak dapat dikonfirmasi atau tidak ditemukan.',
            'debug' => [
                'pesanan_id' => $pesanan_id,
                'user_id' => $user_id,
                'affected_rows' => $affected_rows
            ]
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage(),
        'debug' => [
            'pesanan_id' => $pesanan_id,
            'user_id' => $user_id,
            'error' => $e->getMessage()
        ]
    ]);
}
?>