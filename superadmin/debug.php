<?php
// File: debug_pesanan.php
session_start();
require '../koneksi.php';

$order_id = 4; // ID yang bermasalah

echo "<h2>Debug Pesanan ID: $order_id</h2>";

// 1. Cek apakah record ada
echo "<h3>1. Cek Keberadaan Record:</h3>";
$check_query = "SELECT * FROM pesanan WHERE id = ?";
$stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($stmt, 'i', $order_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($result);

if ($order) {
    echo "✅ Record ditemukan!<br>";
    echo "<pre>";
    print_r($order);
    echo "</pre>";
} else {
    echo "❌ Record TIDAK ditemukan!<br>";
    echo "Kemungkinan ID 4 tidak ada di database.<br>";
}
mysqli_stmt_close($stmt);

// 2. Cek struktur tabel
echo "<h3>2. Struktur Tabel Pesanan:</h3>";
$structure_query = "DESCRIBE pesanan";
$structure_result = mysqli_query($conn, $structure_query);
echo "<table border='1'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while ($row = mysqli_fetch_assoc($structure_result)) {
    echo "<tr>";
    echo "<td>{$row['Field']}</td>";
    echo "<td>{$row['Type']}</td>";
    echo "<td>{$row['Null']}</td>";
    echo "<td>{$row['Key']}</td>";
    echo "<td>{$row['Default']}</td>";
    echo "<td>{$row['Extra']}</td>";
    echo "</tr>";
}
echo "</table>";

// 3. Cek semua pesanan yang ada
echo "<h3>3. Semua Pesanan di Database:</h3>";
$all_orders_query = "SELECT id, status, user_id FROM pesanan ORDER BY id";
$all_orders_result = mysqli_query($conn, $all_orders_query);
echo "<table border='1'>";
echo "<tr><th>ID</th><th>Status</th><th>User ID</th></tr>";
while ($row = mysqli_fetch_assoc($all_orders_result)) {
    echo "<tr>";
    echo "<td>{$row['id']}</td>";
    echo "<td>{$row['status']}</td>";
    echo "<td>{$row['user_id']}</td>";
    echo "</tr>";
}
echo "</table>";

// 4. Test UPDATE query
if ($order) {
    echo "<h3>4. Test UPDATE Query:</h3>";
    $new_status = 'diproses';
    $current_status = $order['status'];
    
    echo "Status saat ini: $current_status<br>";
    echo "Status baru: $new_status<br>";
    
    if ($current_status === $new_status) {
        echo "⚠️ Status sama, tidak perlu update!<br>";
    } else {
        $update_query = "UPDATE pesanan SET status = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, 'si', $new_status, $order_id);
        $execute_result = mysqli_stmt_execute($stmt);
        $affected_rows = mysqli_stmt_affected_rows($stmt);
        
        echo "Execute result: " . ($execute_result ? 'TRUE' : 'FALSE') . "<br>";
        echo "Affected rows: $affected_rows<br>";
        
        if ($affected_rows > 0) {
            echo "✅ UPDATE berhasil!<br>";
        } else {
            echo "❌ UPDATE gagal - No rows affected!<br>";
            echo "Error: " . mysqli_stmt_error($stmt) . "<br>";
        }
        
        mysqli_stmt_close($stmt);
    }
}

// 5. Cek koneksi database
echo "<h3>5. Info Koneksi Database:</h3>";
echo "Connection status: " . (mysqli_ping($conn) ? 'Connected' : 'Disconnected') . "<br>";
echo "MySQL version: " . mysqli_get_server_info($conn) . "<br>";
echo "Character set: " . mysqli_character_set_name($conn) . "<br>";

mysqli_close($conn);
?>