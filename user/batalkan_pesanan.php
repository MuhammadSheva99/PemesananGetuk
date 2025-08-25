<?php
session_start();
require '../koneksi.php'; // Koneksi ke database

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: user_login.php");
    exit();
}

// Ambil ID pesanan dari URL
if (isset($_GET['id'])) {
    $pesanan_id = $_GET['id'];
    
    // Cek apakah pesanan yang akan dibatalkan milik user yang sedang login
    $query = "SELECT * FROM pesanan WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'ii', $pesanan_id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    // Jika pesanan tidak ditemukan atau bukan milik user
    if (mysqli_num_rows($result) == 0) {
        echo "Pesanan tidak ditemukan atau Anda tidak memiliki akses untuk membatalkan pesanan ini.";
        exit();
    }

    // Update status pesanan menjadi 'dibatalkan'
    $update_query = "UPDATE pesanan SET status = 'dibatalkan' WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($update_stmt, 'i', $pesanan_id);
    
    if (mysqli_stmt_execute($update_stmt)) {
        // Jika berhasil, redirect ke halaman riwayat pesanan dengan pesan sukses
        header("Location: user_keranjang.php?message=Pesanan berhasil dibatalkan");
    } else {
        echo "Terjadi kesalahan saat membatalkan pesanan. Silakan coba lagi.";
    }

    mysqli_stmt_close($update_stmt);
    mysqli_stmt_close($stmt);
} else {
    echo "ID pesanan tidak ditemukan.";
    exit();
}
?>
