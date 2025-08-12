<?php
// Simple test registration page to debug issues
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h1>Registration Test Page</h1>";

// Test database connection
try {
    require_once 'config/database.php';
    echo "<p>✅ Database connection successful</p>";
} catch (Exception $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
    exit;
}

// Test functions file
try {
    require_once 'includes/functions.php';
    echo "<p>✅ Functions loaded successfully</p>";
} catch (Exception $e) {
    echo "<p>❌ Functions error: " . $e->getMessage() . "</p>";
    exit;
}

// Check if cryptocurrencies table has data
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM cryptocurrencies");
    $crypto_count = $stmt->fetch()['count'];
    echo "<p>✅ Cryptocurrencies in database: $crypto_count</p>";
    
    if ($crypto_count == 0) {
        echo "<p>⚠️ No cryptocurrencies found. Adding sample data...</p>";
        $stmt = $pdo->prepare("
            INSERT INTO cryptocurrencies (symbol, name, icon_url) VALUES
            ('BTC', 'Bitcoin', 'https://assets.coingecko.com/coins/images/1/large/bitcoin.png'),
            ('ETH', 'Ethereum', 'https://assets.coingecko.com/coins/images/279/large/ethereum.png'),
            ('BNB', 'Binance Coin', 'https://assets.coingecko.com/coins/images/825/large/bnb-icon2_2x.png')
        ");
        $stmt->execute();
        echo "<p>✅ Sample cryptocurrencies added</p>";
    }
} catch (Exception $e) {
    echo "<p>❌ Cryptocurrencies error: " . $e->getMessage() . "</p>";
}

echo "<hr>";

// Simple registration form
if ($_POST) {
    echo "<h2>Processing Registration...</h2>";
    
    $first_name = sanitize_input($_POST['first_name'] ?? '');
    $last_name = sanitize_input($_POST['last_name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    echo "<p>First Name: " . htmlspecialchars($first_name) . "</p>";
    echo "<p>Last Name: " . htmlspecialchars($last_name) . "</p>";
    echo "<p>Email: " . htmlspecialchars($email) . "</p>";
    echo "<p>Password Length: " . strlen($password) . "</p>";
    
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        echo "<p style='color: red;'>❌ Please fill all fields</p>";
    } else {
        try {
            // Check if email exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                echo "<p style='color: red;'>❌ Email already exists</p>";
            } else {
                // Create user
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("
                    INSERT INTO users (email, password_hash, first_name, last_name, is_verified) 
                    VALUES (?, ?, ?, ?, 1)
                ");
                
                if ($stmt->execute([$email, $password_hash, $first_name, $last_name])) {
                    $user_id = $pdo->lastInsertId();
                    echo "<p style='color: green;'>✅ User created successfully! User ID: $user_id</p>";
                    
                    // Create wallets
                    try {
                        create_default_wallets($user_id);
                        echo "<p style='color: green;'>✅ Default wallets created</p>";
                    } catch (Exception $e) {
                        echo "<p style='color: orange;'>⚠️ Wallet creation error: " . $e->getMessage() . "</p>";
                    }
                    
                    echo "<p><a href='login.php'>Go to Login Page</a></p>";
                } else {
                    echo "<p style='color: red;'>❌ Failed to create user</p>";
                }
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<hr>";
}
?>

<h2>Test Registration Form</h2>
<form method="POST" style="max-width: 400px;">
    <p>
        <label>First Name:</label><br>
        <input type="text" name="first_name" required style="width: 100%; padding: 8px;">
    </p>
    <p>
        <label>Last Name:</label><br>
        <input type="text" name="last_name" required style="width: 100%; padding: 8px;">
    </p>
    <p>
        <label>Email:</label><br>
        <input type="email" name="email" required style="width: 100%; padding: 8px;">
    </p>
    <p>
        <label>Password:</label><br>
        <input type="password" name="password" required style="width: 100%; padding: 8px;">
    </p>
    <p>
        <input type="submit" value="Test Registration" style="padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer;">
    </p>
</form>

<hr>
<p><a href="register.php">Go to Real Registration Page</a> | <a href="debug.php">Debug Page</a> | <a href="index.php">Homepage</a></p>
