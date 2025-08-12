<?php
// Script to create a test user account
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>Creating Test User Account</h1>";

// Test user details
$test_email = 'testuser@example.com';
$test_password = 'Test123!@#';
$test_first_name = 'Test';
$test_last_name = 'User';

echo "<h2>Test Account Details:</h2>";
echo "<p><strong>Email:</strong> $test_email</p>";
echo "<p><strong>Password:</strong> $test_password</p>";
echo "<p><strong>Name:</strong> $test_first_name $test_last_name</p>";

try {
    // Check if user already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$test_email]);
    
    if ($existing_user = $stmt->fetch()) {
        echo "<p style='color: orange;'>⚠️ User already exists with ID: " . $existing_user['id'] . "</p>";
        echo "<p>You can login with the above credentials.</p>";
    } else {
        // Create password hash
        $password_hash = password_hash($test_password, PASSWORD_DEFAULT);
        
        // Insert new user
        $stmt = $pdo->prepare("
            INSERT INTO users (email, password_hash, first_name, last_name, is_verified, created_at) 
            VALUES (?, ?, ?, ?, 1, NOW())
        ");
        
        if ($stmt->execute([$test_email, $password_hash, $test_first_name, $test_last_name])) {
            $user_id = $pdo->lastInsertId();
            echo "<p style='color: green;'>✅ Test user created successfully! User ID: $user_id</p>";
            
            // Create default wallets
            try {
                // First ensure we have cryptocurrencies
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM cryptocurrencies");
                $crypto_count = $stmt->fetch()['count'];
                
                if ($crypto_count == 0) {
                    echo "<p>Adding sample cryptocurrencies...</p>";
                    $stmt = $pdo->prepare("
                        INSERT INTO cryptocurrencies (symbol, name, icon_url) VALUES
                        ('BTC', 'Bitcoin', 'https://assets.coingecko.com/coins/images/1/large/bitcoin.png'),
                        ('ETH', 'Ethereum', 'https://assets.coingecko.com/coins/images/279/large/ethereum.png'),
                        ('BNB', 'Binance Coin', 'https://assets.coingecko.com/coins/images/825/large/bnb-icon2_2x.png'),
                        ('ADA', 'Cardano', 'https://assets.coingecko.com/coins/images/975/large/cardano.png'),
                        ('DOGE', 'Dogecoin', 'https://assets.coingecko.com/coins/images/5/large/dogecoin.png')
                    ");
                    $stmt->execute();
                    echo "<p>✅ Sample cryptocurrencies added</p>";
                }
                
                // Create wallets for the user
                $stmt = $pdo->prepare("SELECT id, symbol FROM cryptocurrencies WHERE is_active = 1");
                $stmt->execute();
                $cryptos = $stmt->fetchAll();
                
                foreach ($cryptos as $crypto) {
                    $address = strtolower($crypto['symbol']) . '_' . substr(hash('sha256', uniqid() . time() . rand()), 0, 32);
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO wallets (user_id, crypto_id, address, balance) 
                        VALUES (?, ?, ?, 0)
                    ");
                    $stmt->execute([$user_id, $crypto['id'], $address]);
                }
                
                echo "<p style='color: green;'>✅ Default wallets created for all cryptocurrencies</p>";
                
                // Add some sample balance for testing
                $stmt = $pdo->prepare("
                    UPDATE wallets w 
                    JOIN cryptocurrencies c ON w.crypto_id = c.id 
                    SET w.balance = CASE 
                        WHEN c.symbol = 'BTC' THEN 0.5
                        WHEN c.symbol = 'ETH' THEN 2.0
                        WHEN c.symbol = 'BNB' THEN 10.0
                        ELSE 100.0
                    END
                    WHERE w.user_id = ?
                ");
                $stmt->execute([$user_id]);
                echo "<p style='color: green;'>✅ Sample balances added for testing</p>";
                
            } catch (Exception $e) {
                echo "<p style='color: orange;'>⚠️ Wallet creation error: " . $e->getMessage() . "</p>";
                echo "<p>User created but wallets may not be available.</p>";
            }
            
        } else {
            echo "<p style='color: red;'>❌ Failed to create user</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>Next Steps:</h2>";
echo "<ol>";
echo "<li>Go to: <a href='login.php'>Login Page</a></li>";
echo "<li>Use Email: <strong>$test_email</strong></li>";
echo "<li>Use Password: <strong>$test_password</strong></li>";
echo "<li>After login, you should see the dashboard with sample crypto balances</li>";
echo "</ol>";

echo "<hr>";
echo "<p><a href='index.php'>← Back to Homepage</a></p>";
?>
