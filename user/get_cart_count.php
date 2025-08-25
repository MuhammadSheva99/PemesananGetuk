<?php
session_start();
require '../koneksi.php';

// Set content type to JSON
header('Content-Type: application/json');

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'User belum login',
        'count' => 0
    ]);
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    // Query untuk mendapatkan total jumlah item di keranjang
    $query = "SELECT SUM(jumlah) as total_cart FROM keranjang WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    
    if (!$stmt) {
        throw new Exception('Prepare statement failed: ' . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (!$result) {
        throw new Exception('Query execution failed: ' . mysqli_error($conn));
    }
    
    $cart_data = mysqli_fetch_assoc($result);
    $total_cart = $cart_data['total_cart'] ?? 0;
    
    mysqli_stmt_close($stmt);
    
    // Return JSON response
    echo json_encode([
        'success' => true,
        'count' => (int)$total_cart,
        'message' => 'Cart count retrieved successfully'
    ]);
    
} catch (Exception $e) {
    // Handle error
    error_log('Error in get_cart_count.php: ' . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan saat mengambil data keranjang',
        'count' => 0,
        'error' => $e->getMessage()
    ]);
}

// Tutup koneksi database
mysqli_close($conn);
?>