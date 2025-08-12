<?php
// Script to add sample transactions and balance to test user
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>Adding Sample Trading Data</h1>";

try {
    // Find test user
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = 'testuser@example.com'");
    $stmt->execute();
    $user = $stmt->fetch();
    
    if (!$user) {
        echo "<p style='color: red;'>Test user not found. Please run create_test_user.php first.</p>";
        exit();
    }
    
    $user_id = $user['id'];
    echo "<p>✅ Found test user ID: $user_id</p>";
    
    // Sample transactions to add
    $sample_transactions = [
        ['type' => 'buy', 'symbol' => 'BTC', 'amount' => 0.1, 'price' => 45000, 'days_ago' => 5],
        ['type' => 'buy', 'symbol' => 'ETH', 'amount' => 1.5, 'price' => 3100, 'days_ago' => 4],
        ['type' => 'sell', 'symbol' => 'BTC', 'amount' => 0.05, 'price' => 46000, 'days_ago' => 3],
        ['type' => 'buy', 'symbol' => 'ADA', 'amount' => 500, 'price' => 0.80, 'days_ago' => 2],
        ['type' => 'buy', 'symbol' => 'DOGE', 'amount' => 1000, 'price' => 0.075, 'days_ago' => 1],
    ];
    
    echo "<h2>Adding Sample Transactions...</h2>";
    
    foreach ($sample_transactions as $trade) {
        // Get crypto ID
        $stmt = $pdo->prepare("SELECT id FROM cryptocurrencies WHERE symbol = ?");
        $stmt->execute([$trade['symbol']]);
        $crypto = $stmt->fetch();
        
        if (!$crypto) {
            echo "<p style='color: orange;'>⚠️ Cryptocurrency {$trade['symbol']} not found, skipping...</p>";
            continue;
        }
        
        $total_usd = $trade['amount'] * $trade['price'];
        $fee = $total_usd * 0.005; // 0.5% fee
        
        // Create transaction
        $created_at = date('Y-m-d H:i:s', strtotime("-{$trade['days_ago']} days"));
        
        $stmt = $pdo->prepare("
            INSERT INTO transactions (user_id, type, crypto_id, amount, price_usd, total_usd, fee, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'completed', ?)
        ");
        
        $stmt->execute([
            $user_id,
            $trade['type'],
            $crypto['id'],
            $trade['amount'],
            $trade['price'],
            $total_usd,
            $fee,
            $created_at
        ]);
        
        echo "<p>✅ Added {$trade['type']} transaction: {$trade['amount']} {$trade['symbol']} @ \${$trade['price']}</p>";
        
        // Update wallet balance
        $stmt = $pdo->prepare("
            SELECT id, balance FROM wallets 
            WHERE user_id = ? AND crypto_id = ?
        ");
        $stmt->execute([$user_id, $crypto['id']]);
        $wallet = $stmt->fetch();
        
        if ($wallet) {
            $balance_change = $trade['type'] === 'buy' ? $trade['amount'] : -$trade['amount'];
            $new_balance = $wallet['balance'] + $balance_change;
            
            $stmt = $pdo->prepare("UPDATE wallets SET balance = ? WHERE id = ?");
            $stmt->execute([$new_balance, $wallet['id']]);
            
            echo "<p style='margin-left: 20px;'>📈 Updated {$trade['symbol']} balance: {$new_balance}</p>";
        }
    }
    
    echo "<h2>Final Wallet Balances:</h2>";
    
    // Show current balances
    $stmt = $pdo->prepare("
        SELECT c.symbol, c.name, w.balance 
        FROM wallets w 
        JOIN cryptocurrencies c ON w.crypto_id = c.id 
        WHERE w.user_id = ? AND w.balance > 0
        ORDER BY w.balance DESC
    ");
    $stmt->execute([$user_id]);
    $wallets = $stmt->fetchAll();
    
    if (empty($wallets)) {
        echo "<p>No crypto balances found.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; margin: 1rem 0;'>";
        echo "<tr style='background: #f8f9fa;'><th style='padding: 0.5rem;'>Crypto</th><th style='padding: 0.5rem;'>Balance</th><th style='padding: 0.5rem;'>Value (USD)</th></tr>";
        
        $total_value = 0;
        foreach ($wallets as $wallet) {
            $price = get_crypto_price($wallet['symbol']);
            $value = $wallet['balance'] * $price;
            $total_value += $value;
            
            echo "<tr>";
            echo "<td style='padding: 0.5rem;'>{$wallet['name']} ({$wallet['symbol']})</td>";
            echo "<td style='padding: 0.5rem;'>" . number_format($wallet['balance'], 8) . "</td>";
            echo "<td style='padding: 0.5rem;'>$" . number_format($value, 2) . "</td>";
            echo "</tr>";
        }
        
        echo "<tr style='background: #e8f5e8; font-weight: bold;'>";
        echo "<td style='padding: 0.5rem;' colspan='2'>Total Portfolio Value</td>";
        echo "<td style='padding: 0.5rem;'>$" . number_format($total_value, 2) . "</td>";
        echo "</tr>";
        echo "</table>";
    }
    
    echo "<hr>";
    echo "<h2>✅ Sample Data Added Successfully!</h2>";
    echo "<p><strong>Now you can:</strong></p>";
    echo "<ol>";
    echo "<li>Login with: <strong>testuser@example.com</strong> / <strong>Test123!@#</strong></li>";
    echo "<li>View Portfolio: <a href='portfolio.php'>portfolio.php</a></li>";
    echo "<li>View Transactions: <a href='transactions.php'>transactions.php</a></li>";
    echo "<li>Try buying/selling crypto from Dashboard or Portfolio</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>
