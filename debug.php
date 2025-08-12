<?php
// Debug page to test database connection and identify issues
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>CoinbaseClone Debug Page</h1>";

// Test 1: PHP Version
echo "<h2>1. PHP Information</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Server: " . $_SERVER['HTTP_HOST'] . "<br>";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";

// Test 2: Session
echo "<h2>2. Session Test</h2>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    echo "Session started successfully<br>";
} else {
    echo "Session already active<br>";
}
echo "Session ID: " . session_id() . "<br>";

// Test 3: Database Connection
echo "<h2>3. Database Connection Test</h2>";
try {
    require_once 'config/database.php';
    echo "Database configuration loaded successfully<br>";
    echo "Database Host: " . DB_HOST . "<br>";
    echo "Database Name: " . DB_NAME . "<br>";
    echo "Database User: " . DB_USER . "<br>";
    
    // Test query
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM cryptocurrencies");
    $result = $stmt->fetch();
    echo "Database connection successful!<br>";
    echo "Cryptocurrencies in database: " . $result['count'] . "<br>";
    
} catch (Exception $e) {
    echo "<strong style='color: red;'>Database Error:</strong> " . $e->getMessage() . "<br>";
}

// Test 4: Functions
echo "<h2>4. Functions Test</h2>";
try {
    require_once 'includes/functions.php';
    echo "Functions file loaded successfully<br>";
    
    // Test a simple function
    $test_input = "<script>alert('test')</script>";
    $sanitized = sanitize_input($test_input);
    echo "Sanitize function works: " . $sanitized . "<br>";
    
    // Test user function (should work without session)
    echo "User function available: " . (function_exists('get_logged_in_user') ? 'Yes' : 'No') . "<br>";
    
} catch (Exception $e) {
    echo "<strong style='color: red;'>Functions Error:</strong> " . $e->getMessage() . "<br>";
}

// Test 5: File Permissions
echo "<h2>5. File Permissions</h2>";
$files_to_check = [
    'config/database.php',
    'includes/functions.php',
    'index.php',
    'dashboard.php',
    'login.php',
    'trade.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        $perms = fileperms($file);
        echo $file . ": " . substr(sprintf('%o', $perms), -4) . " - ";
        echo (is_readable($file) ? "Readable" : "Not readable") . "<br>";
    } else {
        echo "<strong style='color: red;'>" . $file . ": File not found</strong><br>";
    }
}

// Test 6: Error Logs
echo "<h2>6. Error Log Location</h2>";
echo "Error log location: " . ini_get('error_log') . "<br>";
echo "Log errors enabled: " . (ini_get('log_errors') ? 'Yes' : 'No') . "<br>";

echo "<hr>";
echo "<p><strong>If you see this page without errors, your basic setup is working!</strong></p>";
echo "<p>If there are errors above, please share them with me for further debugging.</p>";
?>
