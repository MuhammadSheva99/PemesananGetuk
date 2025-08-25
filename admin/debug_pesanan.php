<?php
session_start();
require '../koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id']) || $_SESSION['role'] !== 'admin') {
    die('Unauthorized access');
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id <= 0) {
    die('Invalid order ID');
}

echo "<h2>Debug Information for Order ID: $order_id</h2>";

// Check database structure
echo "<h3>1. Database Structure Check</h3>";
$structure_query = "DESCRIBE pesanan";
$structure_result = mysqli_query($conn, $structure_query);

echo "<table border='1'>";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while ($row = mysqli_fetch_assoc($structure_result)) {
    echo "<tr>";
    foreach ($row as $value) {
        echo "<td>" . htmlspecialchars($value ?? 'NULL') . "</td>";
    }
    echo "</tr>";
}
echo "</table>";

// Check current order data
echo "<h3>2. Current Order Data</h3>";
$order_query = "SELECT * FROM pesanan WHERE id = ?";
$order_stmt = mysqli_prepare($conn, $order_query);
mysqli_stmt_bind_param($order_stmt, 'i', $order_id);
mysqli_stmt_execute($order_stmt);
$order_result = mysqli_stmt_get_result($order_stmt);
$order = mysqli_fetch_assoc($order_result);

if ($order) {
    echo "<table border='1'>";
    foreach ($order as $key => $value) {
        echo "<tr><td><strong>$key</strong></td><td>" . htmlspecialchars($value ?? 'NULL') . "</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p>Order not found!</p>";
}

// Test update query
echo "<h3>3. Test Update Query</h3>";
if (isset($_POST['test_status'])) {
    $test_status = $_POST['test_status'];
    
    echo "<p>Attempting to update status to: <strong>$test_status</strong></p>";
    
    $update_query = "UPDATE pesanan SET status = ? WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param($update_stmt, 'si', $test_status, $order_id);
    
    if (mysqli_stmt_execute($update_stmt)) {
        $affected_rows = mysqli_stmt_affected_rows($update_stmt);
        echo "<p style='color: green;'>Update successful! Affected rows: $affected_rows</p>";
        
        // Check the result
        mysqli_stmt_execute($order_stmt);
        $updated_result = mysqli_stmt_get_result($order_stmt);
        $updated_order = mysqli_fetch_assoc($updated_result);
        
        echo "<p>New status in database: <strong>" . htmlspecialchars($updated_order['status']) . "</strong></p>";
    } else {
        echo "<p style='color: red;'>Update failed: " . mysqli_stmt_error($update_stmt) . "</p>";
    }
    
    mysqli_stmt_close($update_stmt);
}

mysqli_stmt_close($order_stmt);

// Check for triggers or other issues
echo "<h3>4. Check for Database Triggers</h3>";
$triggers_query = "SHOW TRIGGERS LIKE 'pesanan'";
$triggers_result = mysqli_query($conn, $triggers_query);

if (mysqli_num_rows($triggers_result) > 0) {
    echo "<table border='1'>";
    echo "<tr><th>Trigger</th><th>Event</th><th>Table</th><th>Statement</th><th>Timing</th></tr>";
    while ($trigger = mysqli_fetch_assoc($triggers_result)) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($trigger['Trigger']) . "</td>";
        echo "<td>" . htmlspecialchars($trigger['Event']) . "</td>";
        echo "<td>" . htmlspecialchars($trigger['Table']) . "</td>";
        echo "<td>" . htmlspecialchars($trigger['Statement']) . "</td>";
        echo "<td>" . htmlspecialchars($trigger['Timing']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No triggers found on pesanan table.</p>";
}

// Check MySQL version and settings
echo "<h3>5. MySQL Information</h3>";
$version_query = "SELECT VERSION() as version";
$version_result = mysqli_query($conn, $version_query);
$version = mysqli_fetch_assoc($version_result);
echo "<p>MySQL Version: " . htmlspecialchars($version['version']) . "</p>";

$autocommit_query = "SELECT @@autocommit as autocommit";
$autocommit_result = mysqli_query($conn, $autocommit_query);
$autocommit = mysqli_fetch_assoc($autocommit_result);
echo "<p>Autocommit: " . ($autocommit['autocommit'] ? 'ON' : 'OFF') . "</p>";
?>

<h3>6. Manual Test Update</h3>
<form method="post">
    <label>Test Status Update:</label>
    <select name="test_status">
        <option value="pending">Pending</option>
        <option value="diproses">Diproses</option>
        <option value="dikirim">Dikirim</option>
        <option value="selesai">Selesai</option>
        <option value="ditolak">Ditolak</option>
    </select>
    <button type="submit">Test Update</button>
</form>

<h3>7. Recent Order Updates</h3>
<?php
$recent_query = "SELECT id, status, updated_at, created_at FROM pesanan WHERE id = ? ORDER BY updated_at DESC, created_at DESC LIMIT 5";
$recent_stmt = mysqli_prepare($conn, $recent_query);
mysqli_stmt_bind_param($recent_stmt, 'i', $order_id);
mysqli_stmt_execute($recent_stmt);
$recent_result = mysqli_stmt_get_result($recent_stmt);

echo "<table border='1'>";
echo "<tr><th>ID</th><th>Status</th><th>Updated At</th><th>Created At</th></tr>";
while ($recent = mysqli_fetch_assoc($recent_result)) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($recent['id']) . "</td>";
    echo "<td>" . htmlspecialchars($recent['status']) . "</td>";
    echo "<td>" . htmlspecialchars($recent['updated_at'] ?? 'NULL') . "</td>";
    echo "<td>" . htmlspecialchars($recent['created_at'] ?? 'NULL') . "</td>";
    echo "</tr>";
}
echo "</table>";

mysqli_stmt_close($recent_stmt);
?>

<script>
// Check if AJAX is working properly
console.log('Debug page loaded');

// Test AJAX call
function testAjaxUpdate() {
    const formData = new FormData();
    formData.append('order_id', <?= $order_id ?>);
    formData.append('status', 'dikirim');
    
    console.log('Testing AJAX update...');
    
    fetch('admin_pesanan_update_status.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);
        return response.text(); // Changed from json() to text() to see raw response
    })
    .then(data => {
        console.log('Raw response:', data);
        try {
            const jsonData = JSON.parse(data);
            console.log('Parsed JSON:', jsonData);
        } catch (e) {
            console.error('Failed to parse JSON:', e);
        }
    })
    .catch(error => {
        console.error('AJAX error:', error);
    });
}

// Add button to test AJAX
document.addEventListener('DOMContentLoaded', function() {
    const button = document.createElement('button');
    button.textContent = 'Test AJAX Update';
    button.onclick = testAjaxUpdate;
    document.body.appendChild(button);
});
</script>