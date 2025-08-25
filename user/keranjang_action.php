<?php
session_start();
require '../koneksi.php';

header('Content-Type: application/json');

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Anda harus login terlebih dahulu']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Validasi input
if (!isset($_POST['action']) || !isset($_POST['produk_id'])) {
    echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']);
    exit();
}

$action = $_POST['action'];
$produk_id = (int)$_POST['produk_id'];

try {
    if ($action === 'add') {
        $jumlah = isset($_POST['jumlah']) ? (int)$_POST['jumlah'] : 1;
        
        // Validasi jumlah
        if ($jumlah < 1 || $jumlah > 999) {
            echo json_encode(['success' => false, 'message' => 'Jumlah tidak valid']);
            exit();
        }
        
        // Ambil data produk
        $query_produk = "SELECT nama_produk, harga FROM produk WHERE id = ?";
        $stmt_produk = mysqli_prepare($conn, $query_produk);
        mysqli_stmt_bind_param($stmt_produk, "i", $produk_id);
        mysqli_stmt_execute($stmt_produk);
        $result_produk = mysqli_stmt_get_result($stmt_produk);
        $produk = mysqli_fetch_assoc($result_produk);
        
        if (!$produk) {
            echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
            exit();
        }
        
        // Cek apakah produk sudah ada di keranjang
        $query_check = "SELECT id, jumlah FROM keranjang WHERE user_id = ? AND produk_id = ?";
        $stmt_check = mysqli_prepare($conn, $query_check);
        mysqli_stmt_bind_param($stmt_check, "ii", $user_id, $produk_id);
        mysqli_stmt_execute($stmt_check);
        $result_check = mysqli_stmt_get_result($stmt_check);
        
        if (mysqli_num_rows($result_check) > 0) {
            // Update jumlah jika sudah ada
            $existing = mysqli_fetch_assoc($result_check);
            $new_quantity = $existing['jumlah'] + $jumlah;
            
            $query_update = "UPDATE keranjang SET jumlah = ?, updated_at = NOW() WHERE id = ?";
            $stmt_update = mysqli_prepare($conn, $query_update);
            mysqli_stmt_bind_param($stmt_update, "ii", $new_quantity, $existing['id']);
            
            if (mysqli_stmt_execute($stmt_update)) {
                echo json_encode([
                    'success' => true, 
                    'message' => 'Keranjang berhasil diperbarui',
                    'nama_produk' => $produk['nama_produk']
                ]);
            } else {
                throw new Exception('Gagal memperbarui keranjang');
            }
            mysqli_stmt_close($stmt_update);
            
        } else {
            // Tambah item baru ke keranjang
            $query_insert = "INSERT INTO keranjang (user_id, produk_id, jumlah, created_at) VALUES (?, ?, ?, NOW())";
            $stmt_insert = mysqli_prepare($conn, $query_insert);
            mysqli_stmt_bind_param($stmt_insert, "iii", $user_id, $produk_id, $jumlah);
            
            if (mysqli_stmt_execute($stmt_insert)) {
                echo json_encode([
                    'success' => true, 
                    'message' => 'Produk berhasil ditambahkan ke keranjang',
                    'nama_produk' => $produk['nama_produk']
                ]);
            } else {
                throw new Exception('Gagal menambahkan ke keranjang');
            }
            mysqli_stmt_close($stmt_insert);
        }
        
        mysqli_stmt_close($stmt_check);
        mysqli_stmt_close($stmt_produk);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Action tidak valid']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

mysqli_close($conn);
?>