<?php
// Simple test for transactions page
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>Testing Transactions Page</h1>";

// Test if user is logged in
if (!is_logged_in()) {
    echo "<p style='color: red;'>❌ Please login first</p>";
    echo "<p><a href='login.php'>Go to Login</a></p>";
    exit();
}

$user = get_logged_in_user();
echo "<p>✅ User logged in: {$user['first_name']} {$user['last_name']}</p>";

try {
    echo "<h2>Testing Transaction Statistics Query...</h2>";
    
    // Test the stats query
    $stats_stmt = $pdo->prepare("
        SELECT 
            t.type,
            COUNT(*) as count,
            SUM(t.total_usd) as total_amount
        FROM transactions t 
        WHERE t.user_id = ? AND t.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY t.type
    ");
    $stats_stmt->execute([$user['id']]);
    $stats_data = $stats_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>✅ Stats query executed successfully</p>";
    echo "<p>Raw stats data:</p>";
    echo "<pre>" . print_r($stats_data, true) . "</pre>";
    
    // Process stats data
    $stats = [];
    foreach ($stats_data as $row) {
        $stats[$row['type']] = [
            'count' => $row['count'],
            'total_amount' => $row['total_amount']
        ];
    }
    
    echo "<p>Processed stats:</p>";
    echo "<pre>" . print_r($stats, true) . "</pre>";
    
    // Calculate totals
    $total_deposits = ($stats['deposit']['total_amount'] ?? 0);
    $total_withdrawals = ($stats['withdrawal']['total_amount'] ?? 0);
    $total_trades = ($stats['buy']['total_amount'] ?? 0) + ($stats['sell']['total_amount'] ?? 0);
    
    echo "<h3>Calculated Totals:</h3>";
    echo "<ul>";
    echo "<li>Total Deposits: $" . number_format($total_deposits, 2) . "</li>";
    echo "<li>Total Withdrawals: $" . number_format($total_withdrawals, 2) . "</li>";
    echo "<li>Total Trades: $" . number_format($total_trades, 2) . "</li>";
    echo "</ul>";
    
    echo "<h2>Testing Transactions List Query...</h2>";
    
    // Test transactions query
    $stmt = $pdo->prepare("
        SELECT t.*, c.symbol, c.name, c.icon_url
        FROM transactions t 
        JOIN cryptocurrencies c ON t.crypto_id = c.id 
        WHERE t.user_id = ?
        ORDER BY t.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$user['id']]);
    $transactions = $stmt->fetchAll();
    
    echo "<p>✅ Transactions query executed successfully</p>";
    echo "<p>Found " . count($transactions) . " transactions</p>";
    
    if (!empty($transactions)) {
        echo "<h3>Recent Transactions:</h3>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr style='background: #f8f9fa;'>";
        echo "<th style='padding: 0.5rem;'>Date</th>";
        echo "<th style='padding: 0.5rem;'>Type</th>";
        echo "<th style='padding: 0.5rem;'>Crypto</th>";
        echo "<th style='padding: 0.5rem;'>Amount</th>";
        echo "<th style='padding: 0.5rem;'>Total USD</th>";
        echo "<th style='padding: 0.5rem;'>Status</th>";
        echo "</tr>";
        
        foreach (array_slice($transactions, 0, 5) as $transaction) {
            echo "<tr>";
            echo "<td style='padding: 0.5rem;'>" . date('M j, Y H:i', strtotime($transaction['created_at'])) . "</td>";
            echo "<td style='padding: 0.5rem;'>" . ucfirst($transaction['type']) . "</td>";
            echo "<td style='padding: 0.5rem;'>{$transaction['symbol']}</td>";
            echo "<td style='padding: 0.5rem;'>" . number_format($transaction['amount'], 8) . "</td>";
            echo "<td style='padding: 0.5rem;'>$" . number_format($transaction['total_usd'] ?? 0, 2) . "</td>";
            echo "<td style='padding: 0.5rem;'>" . ucfirst($transaction['status']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<hr>";
    echo "<h2>✅ All Tests Passed!</h2>";
    echo "<p>The transactions page should now work properly.</p>";
    echo "<p><a href='transactions.php' style='padding: 0.5rem 1rem; background: #007bff; color: white; text-decoration: none; border-radius: 4px;'>Open Transactions Page</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    echo "<p>Stack trace:</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<hr>";
echo "<p><a href='dashboard.php'>← Back to Dashboard</a></p>";
?>
