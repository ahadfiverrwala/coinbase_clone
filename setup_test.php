<?php
// Setup test to ensure database has the required tables
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Database Setup Test</h1>";

try {
    require_once 'config/database.php';
    
    echo "<h2>Checking Database Tables...</h2>";
    
    $required_tables = [
        'users',
        'cryptocurrencies', 
        'wallets',
        'transactions',
        'trading_orders',
        'price_history',
        'user_sessions',
        'user_activities',
        'kyc_documents',
        'notifications'
    ];
    
    $all_tables_exist = true;
    
    foreach ($required_tables as $table) {
        try {
            $stmt = $pdo->query("SELECT 1 FROM $table LIMIT 1");
            echo "✓ Table '$table' exists<br>";
        } catch (PDOException $e) {
            echo "<strong style='color: red;'>✗ Table '$table' missing or error: " . $e->getMessage() . "</strong><br>";
            $all_tables_exist = false;
        }
    }
    
    if ($all_tables_exist) {
        echo "<h2>✓ All required tables exist!</h2>";
        
        // Check if we have sample data
        echo "<h3>Sample Data Check:</h3>";
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM cryptocurrencies");
        $crypto_count = $stmt->fetch()['count'];
        echo "Cryptocurrencies: $crypto_count<br>";
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $user_count = $stmt->fetch()['count'];
        echo "Users: $user_count<br>";
        
        if ($crypto_count == 0) {
            echo "<h3>Adding Sample Cryptocurrencies...</h3>";
            $stmt = $pdo->prepare("
                INSERT INTO cryptocurrencies (symbol, name, icon_url) VALUES
                ('BTC', 'Bitcoin', 'https://assets.coingecko.com/coins/images/1/large/bitcoin.png'),
                ('ETH', 'Ethereum', 'https://assets.coingecko.com/coins/images/279/large/ethereum.png'),
                ('BNB', 'Binance Coin', 'https://assets.coingecko.com/coins/images/825/large/bnb-icon2_2x.png'),
                ('ADA', 'Cardano', 'https://assets.coingecko.com/coins/images/975/large/cardano.png'),
                ('DOGE', 'Dogecoin', 'https://assets.coingecko.com/coins/images/5/large/dogecoin.png'),
                ('XRP', 'XRP', 'https://assets.coingecko.com/coins/images/44/large/xrp-symbol-white-128.png'),
                ('DOT', 'Polkadot', 'https://assets.coingecko.com/coins/images/12171/large/polkadot.png'),
                ('LTC', 'Litecoin', 'https://assets.coingecko.com/coins/images/2/large/litecoin.png'),
                ('LINK', 'Chainlink', 'https://assets.coingecko.com/coins/images/877/large/chainlink-new-logo.png'),
                ('BCH', 'Bitcoin Cash', 'https://assets.coingecko.com/coins/images/780/large/bitcoin-cash-circle.png')
            ");
            $stmt->execute();
            echo "✓ Sample cryptocurrencies added!<br>";
        }
        
    } else {
        echo "<h2 style='color: red;'>✗ Some tables are missing!</h2>";
        echo "<p>Please run the SQL commands from coinbaseclone_database.sql to create the missing tables.</p>";
    }
    
} catch (Exception $e) {
    echo "<h2 style='color: red;'>Error: " . $e->getMessage() . "</h2>";
}

echo "<hr>";
echo "<p><a href='debug.php'>← Back to Debug Page</a> | <a href='index.php'>Go to Homepage</a></p>";
?>
