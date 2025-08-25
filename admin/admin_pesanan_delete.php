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
// Mengambil ID pesanan dari query string
if (isset($_GET['order_id'])) {
    $order_id = $_GET['order_id'];

    // Query untuk menghapus pesanan berdasarkan ID
    $query = "DELETE FROM pesanan WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, 'i', $order_id);

    if (mysqli_stmt_execute($stmt)) {
        header("Location: admin_pesanan.php"); // Setelah berhasil dihapus, kembali ke halaman pesanan
        exit();
    } else {
        echo "Gagal menghapus pesanan.";
    }

    mysqli_stmt_close($stmt);
} else {
    echo "ID pesanan tidak ditemukan.";
}
?>