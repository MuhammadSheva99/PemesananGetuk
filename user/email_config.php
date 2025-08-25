<?php
/**
 * Email Configuration File
 * Getuk Mbah Tambah - Email Settings
 * 
 * File ini berisi konfigurasi email yang dapat disesuaikan
 * Pastikan untuk mengamankan file ini dan tidak mengekspos kredensial
 */

// =============================================================================
// EMAIL CONFIGURATION SETTINGS
// =============================================================================

// SMTP Server Configuration
define('SMTP_HOST', 'smtp.gmail.com');              // SMTP server host
define('SMTP_PORT', 587);                           // SMTP port (587 untuk TLS, 465 untuk SSL)
define('SMTP_SECURE', 'tls');                       // Encryption type: 'tls' atau 'ssl'
define('SMTP_AUTH', true);                          // Enable SMTP authentication

// Email Account Credentials
define('SMTP_USERNAME', 'mariajenova2.com');    // Email address untuk login SMTP
define('SMTP_PASSWORD', 'wanshfntiaiwugkz');       // App Password atau password email

// Sender Information
define('FROM_EMAIL', 'getukmbahtambah@gmail.com');       // Email pengirim
define('FROM_NAME', 'Getuk Mbah Tambah');          // Nama pengirim
define('REPLY_TO_EMAIL', 'getukmbahtambah@gmail.com');   // Email untuk reply
define('REPLY_TO_NAME', 'Getuk Mbah Tambah Support'); // Nama untuk reply

// Email Settings
define('EMAIL_CHARSET', 'UTF-8');                   // Character set
define('EMAIL_ENCODING', 'base64');                 // Email encoding

// =============================================================================
// VERIFICATION CODE SETTINGS
// =============================================================================

define('VERIFICATION_CODE_LENGTH', 6);              // Panjang kode verifikasi
define('VERIFICATION_CODE_EXPIRY', 5 * 60);        // Waktu expired dalam detik (5 menit)
define('MAX_VERIFICATION_ATTEMPTS', 3);             // Maksimal percobaan verifikasi

// =============================================================================
// EMAIL TEMPLATES CONFIGURATION
// =============================================================================

// Brand Colors
define('BRAND_PRIMARY_COLOR', '#ffc107');           // Warna utama brand
define('BRAND_SECONDARY_COLOR', '#ffb300');         // Warna sekunder
define('BRAND_DANGER_COLOR', '#dc3545');            // Warna untuk kode/warning
define('BRAND_SUCCESS_COLOR', '#28a745');           // Warna success
define('BRAND_BACKGROUND_COLOR', '#f8f9fa');        // Background color

// Company Information
define('COMPANY_NAME', 'Getuk Mbah Tambah');        // Nama perusahaan
define('COMPANY_WEBSITE', 'https://getukmbah.com'); // Website perusahaan (opsional)
define('COMPANY_ADDRESS', 'Jl. Raya Malang No. 123, Malang, Jawa Timur'); // Alamat perusahaan
define('COMPANY_PHONE', '+62 812-3456-7890');       // Nomor telepon

// =============================================================================
// ALTERNATIVE EMAIL PROVIDERS CONFIGURATION
// =============================================================================
// Uncomment dan sesuaikan jika menggunakan provider email lain

/*
// OUTLOOK/HOTMAIL CONFIGURATION
define('SMTP_HOST', 'smtp-mail.outlook.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');
*/

/*
// YAHOO MAIL CONFIGURATION
define('SMTP_HOST', 'smtp.mail.yahoo.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');
*/

/*
// CUSTOM SMTP SERVER CONFIGURATION
define('SMTP_HOST', 'mail.yourdomain.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');
define('SMTP_USERNAME', 'noreply@yourdomain.com');
define('SMTP_PASSWORD', 'your-password');
define('FROM_EMAIL', 'noreply@yourdomain.com');
define('FROM_NAME', 'Your Company Name');
*/

// =============================================================================
// EMAIL RATE LIMITING (OPSIONAL)
// =============================================================================

define('EMAIL_RATE_LIMIT_ENABLED', true);           // Enable rate limiting
define('EMAIL_RATE_LIMIT_MAX_EMAILS', 5);          // Max emails per time window
define('EMAIL_RATE_LIMIT_TIME_WINDOW', 3600);      // Time window dalam detik (1 jam)

// =============================================================================
// DEBUG SETTINGS
// =============================================================================

define('EMAIL_DEBUG_MODE', false);                  // Set true untuk debug mode
define('EMAIL_LOG_ENABLED', true);                  // Enable email logging
define('EMAIL_LOG_FILE', '../logs/email.log');      // Path ke log file

// =============================================================================
// SECURITY SETTINGS
// =============================================================================

// Allowed email domains untuk reset password (kosongkan untuk allow semua)
// Format: ['gmail.com', 'yahoo.com', 'outlook.com']
define('ALLOWED_EMAIL_DOMAINS', []);

// Maximum reset attempts per email per day
define('MAX_RESET_ATTEMPTS_PER_DAY', 3);

// =============================================================================
// FUNCTIONS
// =============================================================================

/**
 * Validasi konfigurasi email
 * @return bool
 */
function validateEmailConfig() {
    $required_constants = [
        'SMTP_HOST', 'SMTP_PORT', 'SMTP_USERNAME', 'SMTP_PASSWORD',
        'FROM_EMAIL', 'FROM_NAME'
    ];
    
    foreach ($required_constants as $constant) {
        if (!defined($constant) || empty(constant($constant))) {
            error_log("Email Config Error: {$constant} tidak terdefinisi atau kosong");
            return false;
        }
    }
    
    // Validasi format email
    if (!filter_var(FROM_EMAIL, FILTER_VALIDATE_EMAIL)) {
        error_log("Email Config Error: FROM_EMAIL format tidak valid");
        return false;
    }
    
    return true;
}

/**
 * Get email configuration as array
 * @return array
 */
function getEmailConfig() {
    return [
        'smtp' => [
            'host' => SMTP_HOST,
            'port' => SMTP_PORT,
            'secure' => SMTP_SECURE,
            'auth' => SMTP_AUTH,
            'username' => SMTP_USERNAME,
            'password' => SMTP_PASSWORD
        ],
        'sender' => [
            'email' => FROM_EMAIL,
            'name' => FROM_NAME,
            'reply_to_email' => REPLY_TO_EMAIL,
            'reply_to_name' => REPLY_TO_NAME
        ],
        'settings' => [
            'charset' => EMAIL_CHARSET,
            'encoding' => EMAIL_ENCODING
        ],
        'brand' => [
            'name' => COMPANY_NAME,
            'primary_color' => BRAND_PRIMARY_COLOR,
            'secondary_color' => BRAND_SECONDARY_COLOR,
            'danger_color' => BRAND_DANGER_COLOR,
            'success_color' => BRAND_SUCCESS_COLOR,
            'background_color' => BRAND_BACKGROUND_COLOR
        ]
    ];
}

/**
 * Check if email domain is allowed
 * @param string $email
 * @return bool
 */
function isEmailDomainAllowed($email) {
    if (empty(ALLOWED_EMAIL_DOMAINS)) {
        return true; // Jika tidak ada batasan domain
    }
    
    $domain = strtolower(substr(strrchr($email, "@"), 1));
    return in_array($domain, ALLOWED_EMAIL_DOMAINS);
}

/**
 * Log email activity
 * @param string $message
 * @param string $level (INFO, ERROR, WARNING)
 */
function logEmailActivity($message, $level = 'INFO') {
    if (!EMAIL_LOG_ENABLED) {
        return;
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
    
    // Pastikan direktori log exists
    $logDir = dirname(EMAIL_LOG_FILE);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    file_put_contents(EMAIL_LOG_FILE, $logMessage, FILE_APPEND | LOCK_EX);
}

// =============================================================================
// INITIALIZATION
// =============================================================================

// Validasi konfigurasi saat file di-include
if (!validateEmailConfig()) {
    die('Email configuration error. Please check your email settings.');
}

// Log ketika konfigurasi dimuat
if (EMAIL_LOG_ENABLED) {
    logEmailActivity('Email configuration loaded successfully');
}

?>