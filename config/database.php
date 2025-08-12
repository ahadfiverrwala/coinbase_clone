<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Database configuration
// Check if we're on production server or local environment
if (isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'millioncoders.net') !== false) {
    // Production environment settings
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'dbgejy1hwuhpsa');
    define('DB_USER', 'uccum1oo9ko4y');
    define('DB_PASS', 'ahad@server');
} else {
    // Local environment settings
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'coinbaseclone');
    define('DB_USER', 'root');
    define('DB_PASS', '');
}

// Create connection with better error handling
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
    // Test connection
    $pdo->query("SELECT 1");
    
} catch(PDOException $e) {
    // Log the error
    error_log("Database connection failed: " . $e->getMessage());
    
    // Show user-friendly error in production
    if (strpos($_SERVER['HTTP_HOST'], 'millioncoders.net') !== false) {
        die("<h1>Database Connection Error</h1><p>Unable to connect to database. Please contact administrator.</p><p>Error: " . $e->getMessage() . "</p>");
    } else {
        die("Connection failed: " . $e->getMessage());
    }
}

// API Configuration
define('COINGECKO_API_URL', 'https://api.coingecko.com/api/v3');
define('CRYPTOCOMPARE_API_URL', 'https://min-api.cryptocompare.com/data');
define('CRYPTOCOMPARE_API_KEY', 'YOUR_API_KEY_HERE'); // Get from cryptocompare.com

// Security Configuration
define('ENCRYPTION_KEY', 'your-secret-encryption-key-change-this');
define('JWT_SECRET', 'your-jwt-secret-key-change-this');
define('BCRYPT_ROUNDS', 12);

// Application Configuration
if (isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'millioncoders.net') !== false) {
    define('SITE_URL', 'http://rsk157.millioncoders.net');
} else {
    define('SITE_URL', 'http://localhost/coinbaseclone');
}
define('SITE_NAME', 'CoinbaseClone');
define('ADMIN_EMAIL', 'admin@coinbaseclone.com');

// Trading Configuration
define('TRADING_FEE', 0.005); // 0.5% trading fee
define('WITHDRAWAL_FEE', 0.001); // 0.1% withdrawal fee
define('MIN_TRADE_AMOUNT', 10); // Minimum $10 trade

// Two-Factor Authentication
define('GOOGLE_2FA_ISSUER', 'CoinbaseClone');

// Email Configuration (for notifications)
define('SMTP_HOST', 'localhost');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', '');
define('SMTP_PASSWORD', '');
define('SMTP_FROM_EMAIL', 'noreply@coinbaseclone.com');
define('SMTP_FROM_NAME', 'CoinbaseClone');
?>
