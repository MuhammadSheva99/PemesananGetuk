<?php
// tambah_keranjang.php - Sistem keranjang yang otomatis update jumlah
session_start();
require '../koneksi.php';

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    if (isset($_POST['ajax'])) {
        echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
        exit();
    }
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $produk_id = (int)$_POST['produk_id'];
    $jumlah = (int)$_POST['jumlah'];
    
    // Validasi input
    if ($produk_id <= 0 || $jumlah <= 0) {
        $response = ['success' => false, 'message' => 'Data produk tidak valid'];
    } else {
        // Cek apakah produk ada di database
        $check_produk = "SELECT id, nama_produk, stok FROM produk WHERE id = ?";
        $stmt_check = mysqli_prepare($conn, $check_produk);
        mysqli_stmt_bind_param($stmt_check, "i", $produk_id);
        mysqli_stmt_execute($stmt_check);
        $result_check = mysqli_stmt_get_result($stmt_check);
        
        if (mysqli_num_rows($result_check) == 0) {
            $response = ['success' => false, 'message' => 'Produk tidak ditemukan'];
        } else {
            $produk = mysqli_fetch_assoc($result_check);
            
            // Cek stok (opsional, jika ada kolom stok)
            if (isset($produk['stok']) && $produk['stok'] < $jumlah) {
                $response = ['success' => false, 'message' => 'Stok tidak mencukupi'];
            } else {
                
                // SOLUSI: INSERT dengan ON DUPLICATE KEY UPDATE (tanpa timestamp)
                $query = "INSERT INTO keranjang (user_id, produk_id, jumlah) 
                          VALUES (?, ?, ?) 
                          ON DUPLICATE KEY UPDATE 
                          jumlah = jumlah + VALUES(jumlah)";
                
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "iii", $user_id, $produk_id, $jumlah);
                
                if (mysqli_stmt_execute($stmt)) {
                    // Cek apakah ini insert baru atau update
                    $affected_rows = mysqli_stmt_affected_rows($stmt);
                    
                    if ($affected_rows == 1) {
                        $message = 'Produk berhasil ditambahkan ke keranjang!';
                    } else {
                        $message = 'Jumlah produk di keranjang berhasil diperbarui!';
                    }
                    
                    // Get updated cart count untuk badge
                    $count_query = "SELECT SUM(jumlah) as total FROM keranjang WHERE user_id = ?";
                    $count_stmt = mysqli_prepare($conn, $count_query);
                    mysqli_stmt_bind_param($count_stmt, "i", $user_id);
                    mysqli_stmt_execute($count_stmt);
                    $count_result = mysqli_stmt_get_result($count_stmt);
                    $cart_count = mysqli_fetch_assoc($count_result)['total'] ?? 0;
                    mysqli_stmt_close($count_stmt);
                    
                    $response = [
                        'success' => true, 
                        'message' => $message,
                        'cart_count' => $cart_count,
                        'product_name' => $produk['nama_produk']
                    ];
                } else {
                    $response = [
                        'success' => false, 
                        'message' => 'Gagal menambahkan produk: ' . mysqli_error($conn)
                    ];
                }
                
                mysqli_stmt_close($stmt);
            }
        }
        mysqli_stmt_close($stmt_check);
    }
    
    // Response untuk AJAX
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    
    // Response untuk form biasa
    if ($response['success']) {
        $_SESSION['cart_message'] = $response['message'];
        header("Location: user_keranjang.php");
    } else {
        $_SESSION['error_message'] = $response['message'];
        header("Location: user_produk.php");
    }
    exit();
}

// Jika tidak ada POST data
header("Location: user_produk.php");
exit();
?>

<?php
// user_produk.php - Update untuk menampilkan tombol add to cart yang lebih baik
session_start();
require '../koneksi.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get cart count untuk badge
$user_id = $_SESSION['user_id'];
$cart_count_query = "SELECT SUM(jumlah) as total FROM keranjang WHERE user_id = ?";
$cart_count_stmt = mysqli_prepare($conn, $cart_count_query);
mysqli_stmt_bind_param($cart_count_stmt, "i", $user_id);
mysqli_stmt_execute($cart_count_stmt);
$cart_count_result = mysqli_stmt_get_result($cart_count_stmt);
$cart_count = mysqli_fetch_assoc($cart_count_result)['total'] ?? 0;
mysqli_stmt_close($cart_count_stmt);

// Get produk
$produk_query = "SELECT * FROM produk ORDER BY nama_produk";
$produk_result = mysqli_query($conn, $produk_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produk - Toko Getuk</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .cart-badge { 
            background: #ff6b6b; color: white; border-radius: 50%; 
            padding: 5px 10px; text-decoration: none; font-weight: bold;
        }
        .product-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .product-card { 
            border: 1px solid #ddd; border-radius: 8px; padding: 15px; 
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .product-card h3 { margin-top: 0; color: #333; }
        .price { font-size: 18px; font-weight: bold; color: #2c5282; margin: 10px 0; }
        .add-to-cart-form { display: flex; gap: 10px; align-items: center; margin-top: 15px; }
        .quantity-input { width: 60px; padding: 5px; border: 1px solid #ddd; border-radius: 4px; }
        .btn-add-cart { 
            background: #4CAF50; color: white; border: none; padding: 8px 15px; 
            border-radius: 4px; cursor: pointer; font-weight: bold;
        }
        .btn-add-cart:hover { background: #45a049; }
        .btn-add-cart:disabled { background: #ccc; cursor: not-allowed; }
        .message { 
            padding: 10px; border-radius: 4px; margin-bottom: 20px;
            animation: fadeIn 0.5s ease-in;
        }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .loading { opacity: 0.6; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    </style>
</head>
<body>
    <div class="header">
        <h1>Produk Getuk</h1>
        <div>
            <a href="user_keranjang.php" class="cart-badge">🛒 <?= $cart_count ?></a>
            <a href="logout.php" style="margin-left: 15px;">Logout</a>
        </div>
    </div>

    <!-- Pesan -->
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="message error">
            <?= htmlspecialchars($_SESSION['error_message']) ?>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <div id="message-container"></div>

    <div class="product-grid">
        <?php while ($produk = mysqli_fetch_assoc($produk_result)): ?>
            <div class="product-card">
                <h3><?= htmlspecialchars($produk['nama_produk']) ?></h3>
                <div class="price">Rp <?= number_format($produk['harga'], 0, ',', '.') ?></div>
                
                <?php if (isset($produk['deskripsi'])): ?>
                    <p><?= htmlspecialchars($produk['deskripsi']) ?></p>
                <?php endif; ?>
                
                <form class="add-to-cart-form" onsubmit="addToCart(event, <?= $produk['id'] ?>)">
                    <label>Jumlah:</label>
                    <input type="number" name="jumlah" value="1" min="1" max="100" class="quantity-input" required>
                    <button type="submit" class="btn-add-cart">
                        <span class="btn-text">Tambah ke Keranjang</span>
                        <span class="btn-loading" style="display: none;">⏳ Loading...</span>
                    </button>
                </form>
            </div>
        <?php endwhile; ?>
    </div>

    <script>
        function addToCart(event, produkId) {
            event.preventDefault();
            
            const form = event.target;
            const button = form.querySelector('.btn-add-cart');
            const btnText = button.querySelector('.btn-text');
            const btnLoading = button.querySelector('.btn-loading');
            const jumlah = form.querySelector('input[name="jumlah"]').value;
            
            // Disable button dan show loading
            button.disabled = true;
            btnText.style.display = 'none';
            btnLoading.style.display = 'inline';
            form.classList.add('loading');
            
            // AJAX request
            const formData = new FormData();
            formData.append('produk_id', produkId);
            formData.append('jumlah', jumlah);
            formData.append('ajax', '1');
            
            fetch('tambah_keranjang.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                // Update cart badge
                if (data.cart_count) {
                    document.querySelector('.cart-badge').innerHTML = '🛒 ' + data.cart_count;
                }
                
                // Show message
                showMessage(data.message, data.success ? 'success' : 'error');
                
                // Reset form jika berhasil
                if (data.success) {
                    form.querySelector('input[name="jumlah"]').value = 1;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Terjadi kesalahan saat menambahkan produk', 'error');
            })
            .finally(() => {
                // Re-enable button
                button.disabled = false;
                btnText.style.display = 'inline';
                btnLoading.style.display = 'none';
                form.classList.remove('loading');
            });
        }
        
        function showMessage(message, type) {
            const container = document.getElementById('message-container');
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${type}`;
            messageDiv.textContent = message;
            
            container.innerHTML = '';
            container.appendChild(messageDiv);
            
            // Auto hide after 5 seconds
            setTimeout(() => {
                messageDiv.style.opacity = '0';
                setTimeout(() => {
                    if (messageDiv.parentNode) {
                        messageDiv.parentNode.removeChild(messageDiv);
                    }
                }, 500);
            }, 5000);
        }
    </script>
</body>
</html>

<?php
// user_keranjang.php - Update untuk menampilkan keranjang dengan lebih baik
session_start();
require '../koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get keranjang dengan detail produk
$keranjang_query = "SELECT k.*, p.nama_produk, p.harga, (k.jumlah * p.harga) as subtotal
                    FROM keranjang k 
                    JOIN produk p ON k.produk_id = p.id 
                    WHERE k.user_id = ? 
                    ORDER BY k.created_at DESC";

$keranjang_stmt = mysqli_prepare($conn, $keranjang_query);
mysqli_stmt_bind_param($keranjang_stmt, "i", $user_id);
mysqli_stmt_execute($keranjang_stmt);
$keranjang_result = mysqli_stmt_get_result($keranjang_stmt);

// Hitung total
$total = 0;
$items = [];
while ($row = mysqli_fetch_assoc($keranjang_result)) {
    $items[] = $row;
    $total += $row['subtotal'];
}
mysqli_stmt_close($keranjang_stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang - Toko Getuk</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f8f9fa; font-weight: bold; }
        .total-row { font-weight: bold; font-size: 18px; background-color: #f8f9fa; }
        .btn { padding: 8px 15px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-primary { background: #007bff; color: white; }
        .btn-success { background: #28a745; color: white; }
        .empty-cart { text-align: center; padding: 50px; color: #666; }
        .quantity-control { display: flex; align-items: center; gap: 5px; }
        .quantity-control button { width: 30px; height: 30px; border: 1px solid #ddd; background: white; cursor: pointer; }
        .quantity-control input { width: 50px; text-align: center; border: 1px solid #ddd; padding: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Keranjang Belanja</h1>
        <div>
            <a href="user_produk.php" class="btn btn-primary">← Lanjut Belanja</a>
            <a href="logout.php" style="margin-left: 15px;">Logout</a>
        </div>
    </div>

    <?php if (isset($_SESSION['cart_message'])): ?>
        <div class="message success">
            <?= htmlspecialchars($_SESSION['cart_message']) ?>
        </div>
        <?php unset($_SESSION['cart_message']); ?>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <div class="empty-cart">
            <h2>🛒 Keranjang Kosong</h2>
            <p>Belum ada produk dalam keranjang Anda.</p>
            <a href="user_produk.php" class="btn btn-primary">Mulai Belanja</a>
        </div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Harga</th>
                    <th>Jumlah</th>
                    <th>Subtotal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['nama_produk']) ?></td>
                        <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                        <td>
                            <div class="quantity-control">
                                <button onclick="updateQuantity(<?= $item['id'] ?>, -1)">-</button>
                                <input type="number" value="<?= $item['jumlah'] ?>" min="1" max="100" 
                                       onchange="updateQuantity(<?= $item['id'] ?>, 'set', this.value)">
                                <button onclick="updateQuantity(<?= $item['id'] ?>, 1)">+</button>
                            </div>
                        </td>
                        <td>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                        <td>
                            <button onclick="removeItem(<?= $item['id'] ?>)" class="btn btn-danger">Hapus</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="3">TOTAL</td>
                    <td>Rp <?= number_format($total, 0, ',', '.') ?></td>
                    <td>
                        <a href="checkout.php" class="btn btn-success">Checkout</a>
                    </td>
                </tr>
            </tfoot>
        </table>
    <?php endif; ?>

    <script>
        function updateQuantity(cartId, action, value = null) {
            let newQuantity;
            
            if (action === 'set') {
                newQuantity = parseInt(value);
            } else {
                // Get current quantity from input
                const input = document.querySelector(`input[onchange*="${cartId}"]`);
                const currentQuantity = parseInt(input.value);
                newQuantity = currentQuantity + action;
            }
            
            if (newQuantity < 1) return;
            
            const formData = new FormData();
            formData.append('cart_id', cartId);
            formData.append('quantity', newQuantity);
            formData.append('action', 'update');
            
            fetch('update_keranjang.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload(); // Refresh halaman
                } else {
                    alert(data.message);
                }
            });
        }
        
        function removeItem(cartId) {
            if (!confirm('Yakin ingin menghapus item ini dari keranjang?')) return;
            
            const formData = new FormData();
            formData.append('cart_id', cartId);
            formData.append('action', 'remove');
            
            fetch('update_keranjang.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            });
        }
    </script>
</body>
</html>

<?php
// update_keranjang.php - Handler untuk update dan hapus item keranjang
session_start();
require '../koneksi.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $cart_id = (int)$_POST['cart_id'];
    $action = $_POST['action'];
    
    // Pastikan item milik user yang sedang login
    $verify_query = "SELECT id FROM keranjang WHERE id = ? AND user_id = ?";
    $verify_stmt = mysqli_prepare($conn, $verify_query);
    mysqli_stmt_bind_param($verify_stmt, "ii", $cart_id, $user_id);
    mysqli_stmt_execute($verify_stmt);
    $verify_result = mysqli_stmt_get_result($verify_stmt);
    
    if (mysqli_num_rows($verify_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'Item tidak ditemukan']);
        exit();
    }
    mysqli_stmt_close($verify_stmt);
    
    if ($action == 'update') {
        $quantity = (int)$_POST['quantity'];
        if ($quantity < 1) {
            echo json_encode(['success' => false, 'message' => 'Jumlah tidak valid']);
            exit();
        }
        
        $update_query = "UPDATE keranjang SET jumlah = ? WHERE id = ? AND user_id = ?";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, "iii", $quantity, $cart_id, $user_id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            echo json_encode(['success' => true, 'message' => 'Jumlah berhasil diperbarui']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal memperbarui jumlah']);
        }
        mysqli_stmt_close($update_stmt);
        
    } elseif ($action == 'remove') {
        $delete_query = "DELETE FROM keranjang WHERE id = ? AND user_id = ?";
        $delete_stmt = mysqli_prepare($conn, $delete_query);
        mysqli_stmt_bind_param($delete_stmt, "ii", $cart_id, $user_id);
        
        if (mysqli_stmt_execute($delete_stmt)) {
            echo json_encode(['success' => true, 'message' => 'Item berhasil dihapus']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menghapus item']);
        }
        mysqli_stmt_close($delete_stmt);
    }
}

mysqli_close($conn);
?>