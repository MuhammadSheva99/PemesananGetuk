<?php
// File untuk testing dan debugging - letakkan di folder admin
session_start();
require '../koneksi.php';

echo "<h2>Debug Information</h2>";

// 1. Check session
echo "<h3>1. Session Check:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// 2. Check database connection
echo "<h3>2. Database Connection:</h3>";
if ($conn) {
    echo "✅ Database connected successfully<br>";
    echo "Connection info: " . mysqli_get_host_info($conn) . "<br>";
} else {
    echo "❌ Database connection failed: " . mysqli_connect_error() . "<br>";
}

// 3. Check pesanan table structure
echo "<h3>3. Pesanan Table Structure:</h3>";
$result = mysqli_query($conn, "DESCRIBE pesanan");
if ($result) {
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . ($value ?? 'NULL') . "</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Failed to describe table: " . mysqli_error($conn);
}

// 4. Check if there are any orders
echo "<h3>4. Sample Orders:</h3>";
$result = mysqli_query($conn, "SELECT id, status, user_id FROM pesanan LIMIT 5");
if ($result) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Status</th><th>User ID</th></tr>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['status'] . "</td>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Failed to fetch orders: " . mysqli_error($conn);
}

// 5. Test manual update (uncomment to test)
/*
echo "<h3>5. Manual Update Test:</h3>";
$test_order_id = 1; // Change this to an existing order ID
$test_status = 'diproses';

$update_query = "UPDATE pesanan SET status = ? WHERE id = ?";
$stmt = mysqli_prepare($conn, $update_query);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'si', $test_status, $test_order_id);
    $result = mysqli_stmt_execute($stmt);
    if ($result) {
        echo "✅ Manual update successful<br>";
        echo "Affected rows: " . mysqli_stmt_affected_rows($stmt) . "<br>";
    } else {
        echo "❌ Manual update failed: " . mysqli_stmt_error($stmt) . "<br>";
    }
    mysqli_stmt_close($stmt);
} else {
    echo "❌ Failed to prepare statement: " . mysqli_error($conn) . "<br>";
}
*/
?>

<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    table { border-collapse: collapse; margin: 10px 0; }
    th, td { padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
    pre { background-color: #f5f5f5; padding: 10px; border-radius: 5px; }
</style>