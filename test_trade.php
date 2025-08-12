<?php
// Simple test script to verify trading functionality
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>Testing Trading Functionality</h1>";

// Test if user is logged in
if (!is_logged_in()) {
    echo "<p style='color: red;'>❌ Please login first</p>";
    echo "<p><a href='login.php'>Go to Login</a></p>";
    exit();
}

$user = get_logged_in_user();
if (!$user) {
    echo "<p style='color: red;'>❌ User not found</p>";
    exit();
}

echo "<p>✅ User logged in: {$user['first_name']} {$user['last_name']}</p>";

// Test database connection
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM cryptocurrencies");
    $crypto_count = $stmt->fetch()['count'];
    echo "<p>✅ Database connection working. Cryptocurrencies: $crypto_count</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database error: " . $e->getMessage() . "</p>";
    exit();
}

// Test wallet existence
try {
    $stmt = $pdo->prepare("
        SELECT c.symbol, c.name, w.balance 
        FROM wallets w 
        JOIN cryptocurrencies c ON w.crypto_id = c.id 
        WHERE w.user_id = ? 
        ORDER BY c.symbol
    ");
    $stmt->execute([$user['id']]);
    $wallets = $stmt->fetchAll();
    
    echo "<h2>Current Wallet Balances:</h2>";
    if (empty($wallets)) {
        echo "<p style='color: orange;'>⚠️ No wallets found</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th style='padding: 0.5rem;'>Crypto</th><th style='padding: 0.5rem;'>Balance</th></tr>";
        foreach ($wallets as $wallet) {
            echo "<tr>";
            echo "<td style='padding: 0.5rem;'>{$wallet['symbol']}</td>";
            echo "<td style='padding: 0.5rem;'>" . number_format($wallet['balance'], 8) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Wallet error: " . $e->getMessage() . "</p>";
}

// Test quick trade functionality
if ($_POST && isset($_POST['test_trade'])) {
    echo "<h2>Testing Trade...</h2>";
    
    $symbol = $_POST['symbol'];
    $amount = floatval($_POST['amount']);
    $action = $_POST['action'];
    
    try {
        $pdo->beginTransaction();
        
        // Get crypto info
        $stmt = $pdo->prepare("SELECT id, name FROM cryptocurrencies WHERE symbol = ?");
        $stmt->execute([$symbol]);
        $crypto = $stmt->fetch();
        
        if (!$crypto) {
            throw new Exception("Cryptocurrency not found");
        }
        
        $price = get_crypto_price($symbol);
        $total_usd = $amount * $price;
        $fee = $total_usd * TRADING_FEE;
        
        echo "<p>📊 Trade Details:</p>";
        echo "<ul>";
        echo "<li>Action: {$action}</li>";
        echo "<li>Amount: {$amount} {$symbol}</li>";
        echo "<li>Price: $" . number_format($price, 2) . "</li>";
        echo "<li>Total: $" . number_format($total_usd, 2) . "</li>";
        echo "<li>Fee: $" . number_format($fee, 2) . "</li>";
        echo "</ul>";
        
        // Create transaction
        $stmt = $pdo->prepare("
            INSERT INTO transactions (user_id, type, crypto_id, amount, price_usd, total_usd, fee, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'completed', NOW())
        ");
        $stmt->execute([
            $user['id'], 
            $action, 
            $crypto['id'], 
            $amount, 
            $price, 
            $total_usd, 
            $fee
        ]);
        
        $transaction_id = $pdo->lastInsertId();
        echo "<p>✅ Transaction created with ID: $transaction_id</p>";
        
        // Update wallet balance
        $stmt = $pdo->prepare("
            SELECT id, balance FROM wallets 
            WHERE user_id = ? AND crypto_id = ?
        ");
        $stmt->execute([$user['id'], $crypto['id']]);
        $wallet = $stmt->fetch();
        
        if ($wallet) {
            $balance_change = $action === 'buy' ? $amount : -$amount;
            $new_balance = $wallet['balance'] + $balance_change;
            
            if ($new_balance < 0) {
                throw new Exception("Insufficient balance");
            }
            
            $stmt = $pdo->prepare("UPDATE wallets SET balance = ? WHERE id = ?");
            $stmt->execute([$new_balance, $wallet['id']]);
            
            echo "<p>✅ Wallet balance updated: $new_balance {$symbol}</p>";
        }
        
        $pdo->commit();
        echo "<p style='color: green;'>🎉 Trade completed successfully!</p>";
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "<p style='color: red;'>❌ Trade failed: " . $e->getMessage() . "</p>";
    }
}

echo "<hr>";
echo "<h2>Test Trading Form</h2>";
echo "<form method='POST'>";
echo "<p>";
echo "<label>Cryptocurrency:</label><br>";
echo "<select name='symbol' required>";
echo "<option value='BTC'>Bitcoin (BTC)</option>";
echo "<option value='ETH'>Ethereum (ETH)</option>";
echo "<option value='BNB'>Binance Coin (BNB)</option>";
echo "<option value='ADA'>Cardano (ADA)</option>";
echo "</select>";
echo "</p>";

echo "<p>";
echo "<label>Action:</label><br>";
echo "<select name='action' required>";
echo "<option value='buy'>Buy</option>";
echo "<option value='sell'>Sell</option>";
echo "</select>";
echo "</p>";

echo "<p>";
echo "<label>Amount:</label><br>";
echo "<input type='number' name='amount' step='0.00000001' min='0.00000001' value='0.001' required>";
echo "</p>";

echo "<p>";
echo "<input type='hidden' name='test_trade' value='1'>";
echo "<input type='submit' value='Test Trade' style='padding: 0.5rem 1rem; background: #007bff; color: white; border: none; cursor: pointer;'>";
echo "</p>";
echo "</form>";

echo "<hr>";
echo "<p><a href='dashboard.php'>← Back to Dashboard</a></p>";
?>
