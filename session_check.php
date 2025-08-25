<?php
/**
 * Helper functions untuk pengecekan session
 * File ini dapat di-include di setiap halaman yang memerlukan autentikasi
 */

/**
 * Cek apakah admin biasa sudah login
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && 
           isset($_SESSION['user_type']) && 
           $_SESSION['user_type'] === 'admin';
}

/**
 * Cek apakah super admin sudah login
 */
function isSuperAdminLoggedIn() {
    return isset($_SESSION['sadmin_id']) && 
           isset($_SESSION['user_type']) && 
           $_SESSION['user_type'] === 'superadmin';
}

/**
 * Cek apakah user sudah login (admin atau super admin)
 */
function isUserLoggedIn() {
    return isAdminLoggedIn() || isSuperAdminLoggedIn();
}

/**
 * Redirect ke halaman login yang sesuai jika belum login
 */
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header("Location: admin_login.php");
        exit();
    }
}

/**
 * Redirect ke halaman login super admin jika belum login
 */
function requireSuperAdminLogin() {
    if (!isSuperAdminLoggedIn()) {
        header("Location: sadmin_login.php");
        exit();
    }
}

/**
 * Redirect ke halaman login yang sesuai jika belum login (admin atau super admin)
 */
function requireLogin() {
    if (!isUserLoggedIn()) {
        // Redirect ke halaman login admin sebagai default
        header("Location: admin_login.php");
        exit();
    }
}

/**
 * Dapatkan data user yang sedang login
 */
function getCurrentUser() {
    if (isAdminLoggedIn()) {
        return [
            'id' => $_SESSION['admin_id'],
            'email' => $_SESSION['admin_email'],
            'role' => $_SESSION['admin_role'],
            'type' => 'admin'
        ];
    } elseif (isSuperAdminLoggedIn()) {
        return [
            'id' => $_SESSION['sadmin_id'],
            'email' => $_SESSION['sadmin_email'],
            'role' => $_SESSION['sadmin_role'],
            'type' => 'superadmin'
        ];
    }
    return null;
}

/**
 * Logout user yang sedang login
 */
function logout() {
    // Hapus session keys yang terkait dengan admin
    if (isAdminLoggedIn()) {
        unset($_SESSION['admin_id']);
        unset($_SESSION['admin_email']);
        unset($_SESSION['admin_role']);
    }
    
    // Hapus session keys yang terkait dengan super admin
    if (isSuperAdminLoggedIn()) {
        unset($_SESSION['sadmin_id']);
        unset($_SESSION['sadmin_email']);
        unset($_SESSION['sadmin_role']);
    }
    
    // Hapus session keys umum
    unset($_SESSION['user_type']);
    unset($_SESSION['login_time']);
    
    // Destroy session jika tidak ada data lain
    if (empty($_SESSION)) {
        session_destroy();
    }
}

/**
 * Cek apakah user punya akses ke halaman tertentu
 */
function hasAccess($requiredRole) {
    $user = getCurrentUser();
    if (!$user) {
        return false;
    }
    
    // Super admin punya akses ke semua
    if ($user['type'] === 'superadmin') {
        return true;
    }
    
    // Admin biasa hanya punya akses ke role admin
    if ($user['type'] === 'admin' && $requiredRole === 'admin') {
        return true;
    }
    
    return false;
}

/**
 * Contoh penggunaan session timeout (opsional)
 */
function checkSessionTimeout($timeoutMinutes = 30) {
    if (isset($_SESSION['login_time'])) {
        $timeoutSeconds = $timeoutMinutes * 60;
        if (time() - $_SESSION['login_time'] > $timeoutSeconds) {
            logout();
            return true; // Session expired
        }
        // Update login time untuk extend session
        $_SESSION['login_time'] = time();
    }
    return false; // Session masih valid
}
?>