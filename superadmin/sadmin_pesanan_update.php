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
    header("Location: sadmin_login.php");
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
    header("Location: sadmin_login.php");
    exit();
}

// Debug: Log all received data
error_log("POST Data received: " . print_r($_POST, true));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
    $status = isset($_POST['status']) ? trim($_POST['status']) : '';
    
    // Validate inputs
    if ($order_id <= 0) {
        echo "ERROR: Invalid order ID";
        exit();
    }
    
    if (empty($status)) {
        echo "ERROR: Status cannot be empty";
        exit();
    }
    
    // Validate status values
    $valid_statuses = ['pending', 'diproses', 'dikirim', 'selesai', 'ditolak'];
    if (!in_array($status, $valid_statuses)) {
        echo "ERROR: Invalid status value";
        exit();
    }
    
    // Debug: Check current order data
    $check_query = "SELECT * FROM pesanan WHERE id = ?";
    $check_stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($check_stmt, 'i', $order_id);
    mysqli_stmt_execute($check_stmt);
    $current_result = mysqli_stmt_get_result($check_stmt);
    $current_order = mysqli_fetch_assoc($current_result);
    
    if (!$current_order) {
        echo "ERROR: Order not found";
        exit();
    }
    
    error_log("Current order data: " . print_r($current_order, true));
    
    // Update the order status with additional logging
    $update_query = "UPDATE pesanan SET status = ? WHERE id = ?";
    $update_stmt = mysqli_prepare($conn, $update_query);
    
    if (!$update_stmt) {
        error_log("Prepare failed: " . mysqli_error($conn));
        echo "ERROR: Database prepare failed - " . mysqli_error($conn);
        exit();
    }
    
    mysqli_stmt_bind_param($update_stmt, 'si', $status, $order_id);
    
    error_log("Executing query: UPDATE pesanan SET status = '$status' WHERE id = $order_id");
    error_log("Current status in DB: '" . $current_order['status'] . "' (length: " . strlen($current_order['status']) . ")");
    
    if (mysqli_stmt_execute($update_stmt)) {
        $affected_rows = mysqli_stmt_affected_rows($update_stmt);
        error_log("Affected rows: " . $affected_rows);
        
        if ($affected_rows > 0) {
            // Verify the update by checking again
            $verify_query = "SELECT status FROM pesanan WHERE id = ?";
            $verify_stmt = mysqli_prepare($conn, $verify_query);
            mysqli_stmt_bind_param($verify_stmt, 'i', $order_id);
            mysqli_stmt_execute($verify_stmt);
            $verify_result = mysqli_stmt_get_result($verify_stmt);
            $updated_order = mysqli_fetch_assoc($verify_result);
            
            error_log("Status after update: '" . $updated_order['status'] . "'");
            echo "SUCCESS: Status updated successfully from '" . $current_order['status'] . "' to '" . $updated_order['status'] . "'";
            mysqli_stmt_close($verify_stmt);
        } else {
            // Try alternative approach - direct query without prepared statement
            error_log("No rows affected, trying direct query");
            
            $direct_query = "UPDATE pesanan SET status = '" . mysqli_real_escape_string($conn, $status) . "' WHERE id = " . (int)$order_id;
            error_log("Direct query: " . $direct_query);
            
            if (mysqli_query($conn, $direct_query)) {
                $direct_affected = mysqli_affected_rows($conn);
                error_log("Direct query affected rows: " . $direct_affected);
                
                if ($direct_affected > 0) {
                    echo "SUCCESS: Status updated successfully (direct query)";
                } else {
                    echo "ERROR: No rows were updated. Current status: '" . $current_order['status'] . "', New status: '$status'";
                }
            } else {
                error_log("Direct query failed: " . mysqli_error($conn));
                echo "ERROR: Direct query failed - " . mysqli_error($conn);
            }
        }
    } else {
        error_log("Execute failed: " . mysqli_error($conn));
        echo "ERROR: Failed to execute query - " . mysqli_error($conn);
    }
    
    mysqli_stmt_close($update_stmt);
    mysqli_stmt_close($check_stmt);
} else {
    echo "ERROR: Invalid request method";
}

mysqli_close($conn);
?>