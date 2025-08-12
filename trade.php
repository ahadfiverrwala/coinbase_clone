<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';
require_once 'includes/functions.php';

// Require login
require_login();

$user = get_logged_in_user();
if (!$user) {
    header('Location: login.php');
    exit();
}

// Get selected cryptocurrency
$selected_crypto = $_GET['symbol'] ?? 'BTC';
$action = $_GET['action'] ?? 'buy';

// Get user's wallet for this crypto
$stmt = $pdo->prepare("
    SELECT w.*, c.symbol, c.name, c.icon_url 
    FROM wallets w 
    JOIN cryptocurrencies c ON w.crypto_id = c.id 
    WHERE w.user_id = ? AND c.symbol = ?
");
$stmt->execute([$user['id'], $selected_crypto]);
$wallet = $stmt->fetch();

// Get all cryptocurrencies for dropdown
$stmt = $pdo->prepare("SELECT * FROM cryptocurrencies WHERE is_active = 1 ORDER BY symbol");
$stmt->execute();
$cryptocurrencies = $stmt->fetchAll();

// Get current price
$current_price = get_crypto_price($selected_crypto);

// Handle trade submission
if ($_POST && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $trade_action = $_POST['action'];
    $trade_symbol = $_POST['symbol'];
    $trade_amount = floatval($_POST['amount']);
    $order_type = $_POST['order_type'] ?? 'market';
    $limit_price = floatval($_POST['limit_price'] ?? 0);
    
    $error = '';
    $success = '';
    
    if ($trade_amount <= 0) {
        $error = 'Invalid amount';
    } elseif ($trade_action === 'sell' && $trade_amount > $wallet['balance']) {
        $error = 'Insufficient balance';
    } else {
        try {
            $pdo->beginTransaction();
            
            $price = $order_type === 'market' ? get_crypto_price($trade_symbol) : $limit_price;
            $total_usd = $trade_amount * $price;
            $fee = $total_usd * TRADING_FEE;
            
            // Create transaction record
            $transaction_id = create_transaction(
                $user['id'], 
                $trade_action, 
                $trade_symbol, 
                $trade_amount, 
                $price, 
                'completed'
            );
            
            if ($transaction_id) {
                // Update wallet balance
                $operation = $trade_action === 'buy' ? 'add' : 'subtract';
                if (update_wallet_balance($user['id'], $trade_symbol, $trade_amount, $operation)) {
                    
                    // Send notification
                    send_notification(
                        $user['id'],
                        ucfirst($trade_action) . ' Order Completed',
                        "Your {$trade_action} order for {$trade_amount} {$trade_symbol} has been completed.",
                        'success'
                    );
                    
                    $pdo->commit();
                    $success = "Trade completed successfully!";
                    
                    // Refresh wallet data
                    $stmt = $pdo->prepare("
                        SELECT w.*, c.symbol, c.name, c.icon_url 
                        FROM wallets w 
                        JOIN cryptocurrencies c ON w.crypto_id = c.id 
                        WHERE w.user_id = ? AND c.symbol = ?
                    ");
                    $stmt->execute([$user['id'], $selected_crypto]);
                    $wallet = $stmt->fetch();
                    
                } else {
                    throw new Exception('Failed to update wallet balance');
                }
            } else {
                throw new Exception('Failed to create transaction');
            }
            
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();
            error_log('Trade error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trade - CoinbaseClone</title>
    <meta name="csrf-token" content="<?php echo generate_csrf_token(); ?>">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/trade.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/lightweight-charts/dist/lightweight-charts.standalone.production.js"></script>
</head>
<body class="dashboard-body">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <i class="fas fa-coins"></i>
                <span>CoinbaseClone</span>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <a href="dashboard.php" class="nav-item">
                <i class="fas fa-chart-pie"></i>
                <span>Dashboard</span>
            </a>
            <a href="trade.php" class="nav-item active">
                <i class="fas fa-exchange-alt"></i>
                <span>Trade</span>
            </a>
            <a href="portfolio.php" class="nav-item">
                <i class="fas fa-wallet"></i>
                <span>Portfolio</span>
            </a>
            <a href="transactions.php" class="nav-item">
                <i class="fas fa-history"></i>
                <span>Transactions</span>
            </a>
            <a href="profile.php" class="nav-item">
                <i class="fas fa-user-cog"></i>
                <span>Profile</span>
            </a>
            <a href="security.php" class="nav-item">
                <i class="fas fa-shield-alt"></i>
                <span>Security</span>
            </a>
        </nav>
        
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-details">
                    <span class="user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></span>
                    <span class="user-email"><?php echo htmlspecialchars($user['email']); ?></span>
                </div>
            </div>
            <a href="logout.php" class="logout-btn" title="Logout">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Bar -->
        <header class="top-bar">
            <div class="top-bar-left">
                <button class="sidebar-toggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1>Trade</h1>
            </div>
            
            <div class="top-bar-right">
                <div class="crypto-selector">
                    <select id="cryptoSelect" onchange="changeCrypto(this.value)">
                        <?php foreach ($cryptocurrencies as $crypto): ?>
                            <option value="<?php echo $crypto['symbol']; ?>" 
                                    <?php echo $crypto['symbol'] === $selected_crypto ? 'selected' : ''; ?>>
                                <?php echo $crypto['symbol']; ?> - <?php echo $crypto['name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="user-menu">
                    <a href="dashboard.php" class="btn btn-secondary btn-small">
                        <i class="fas fa-arrow-left"></i>
                        Back to Dashboard
                    </a>
                </div>
            </div>
        </header>
        
        <!-- Trading Interface -->
        <div class="trading-container">
            <!-- Price Chart Section -->
            <section class="chart-section">
                <div class="chart-header">
                    <div class="crypto-info">
                        <img src="<?php echo htmlspecialchars($wallet['icon_url'] ?? ''); ?>" 
                             alt="<?php echo htmlspecialchars($wallet['name'] ?? $selected_crypto); ?>" 
                             class="crypto-icon-large">
                        <div class="crypto-details">
                            <h2><?php echo htmlspecialchars($wallet['name'] ?? $selected_crypto); ?></h2>
                            <span class="crypto-symbol"><?php echo htmlspecialchars($selected_crypto); ?></span>
                        </div>
                    </div>
                    
                    <div class="price-info">
                        <div class="current-price">
                            <?php echo format_currency($current_price); ?>
                        </div>
                        <div class="price-change positive">
                            <i class="fas fa-arrow-up"></i>
                            +2.34% (24h)
                        </div>
                    </div>
                </div>
                
                <div class="chart-container">
                    <div id="tradingChart"></div>
                </div>
                
                <div class="chart-controls">
                    <div class="timeframe-buttons">
                        <button class="timeframe-btn active" data-timeframe="1D">1D</button>
                        <button class="timeframe-btn" data-timeframe="7D">7D</button>
                        <button class="timeframe-btn" data-timeframe="1M">1M</button>
                        <button class="timeframe-btn" data-timeframe="3M">3M</button>
                        <button class="timeframe-btn" data-timeframe="1Y">1Y</button>
                        <button class="timeframe-btn" data-timeframe="ALL">ALL</button>
                    </div>
                </div>
            </section>
            
            <!-- Trading Panel -->
            <section class="trading-panel">
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Buy/Sell Toggle -->
                <div class="trade-toggle">
                    <button class="toggle-btn <?php echo $action === 'buy' ? 'active' : ''; ?>" 
                            onclick="setTradeAction('buy')">
                        Buy
                    </button>
                    <button class="toggle-btn <?php echo $action === 'sell' ? 'active' : ''; ?>" 
                            onclick="setTradeAction('sell')">
                        Sell
                    </button>
                </div>
                
                <!-- Order Type -->
                <div class="order-type-tabs">
                    <button class="order-type-btn active" data-type="market">Market</button>
                    <button class="order-type-btn" data-type="limit">Limit</button>
                    <button class="order-type-btn" data-type="stop">Stop</button>
                </div>
                
                <!-- Trading Form -->
                <form class="trading-form" method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    <input type="hidden" name="action" id="tradeActionInput" value="<?php echo $action; ?>">
                    <input type="hidden" name="symbol" value="<?php echo $selected_crypto; ?>">
                    <input type="hidden" name="order_type" id="orderTypeInput" value="market">
                    
                    <!-- Amount Input -->
                    <div class="form-group">
                        <label class="form-label">
                            Amount (<?php echo $selected_crypto; ?>)
                        </label>
                        <div class="input-group">
                            <input type="number" name="amount" id="amountInput" class="form-input" 
                                   placeholder="0.00000000" step="0.00000001" min="0" required>
                            <span class="input-addon"><?php echo $selected_crypto; ?></span>
                        </div>
                        <div class="input-help">
                            Available: <?php echo format_crypto($wallet['balance'] ?? 0); ?> <?php echo $selected_crypto; ?>
                        </div>
                    </div>
                    
                    <!-- Limit Price Input (hidden by default) -->
                    <div class="form-group limit-price-group" style="display: none;">
                        <label class="form-label">Limit Price (USD)</label>
                        <div class="input-group">
                            <input type="number" name="limit_price" id="limitPriceInput" class="form-input" 
                                   placeholder="0.00" step="0.01" min="0">
                            <span class="input-addon">USD</span>
                        </div>
                    </div>
                    
                    <!-- Total -->
                    <div class="form-group">
                        <label class="form-label">Total (USD)</label>
                        <div class="input-group">
                            <input type="number" id="totalInput" class="form-input" 
                                   placeholder="0.00" readonly>
                            <span class="input-addon">USD</span>
                        </div>
                    </div>
                    
                    <!-- Quick Amount Buttons -->
                    <div class="quick-amounts">
                        <button type="button" class="quick-amount-btn" data-percent="25">25%</button>
                        <button type="button" class="quick-amount-btn" data-percent="50">50%</button>
                        <button type="button" class="quick-amount-btn" data-percent="75">75%</button>
                        <button type="button" class="quick-amount-btn" data-percent="100">Max</button>
                    </div>
                    
                    <!-- Order Summary -->
                    <div class="order-summary">
                        <div class="summary-row">
                            <span>Order Type:</span>
                            <span id="orderTypeSummary">Market</span>
                        </div>
                        <div class="summary-row">
                            <span>Price:</span>
                            <span id="priceSummary"><?php echo format_currency($current_price); ?></span>
                        </div>
                        <div class="summary-row">
                            <span>Trading Fee (0.5%):</span>
                            <span id="feeSummary">$0.00</span>
                        </div>
                        <div class="summary-row total">
                            <span id="totalLabel">Total Cost:</span>
                            <span id="totalSummary">$0.00</span>
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-large w-full" id="tradeSubmitBtn">
                        <span id="tradeButtonText">Buy <?php echo $selected_crypto; ?></span>
                    </button>
                </form>
                
                <!-- Wallet Balance -->
                <div class="wallet-balance-card">
                    <h3>Your Wallet</h3>
                    <div class="balance-item">
                        <span><?php echo $selected_crypto; ?> Balance:</span>
                        <span class="balance"><?php echo format_crypto($wallet['balance'] ?? 0); ?> <?php echo $selected_crypto; ?></span>
                    </div>
                    <div class="balance-item">
                        <span>USD Value:</span>
                        <span class="balance"><?php echo format_currency(($wallet['balance'] ?? 0) * $current_price); ?></span>
                    </div>
                </div>
            </section>
        </div>
        
        <!-- Market Data Section -->
        <section class="market-data-section">
            <div class="market-stats">
                <div class="stat-card">
                    <h4>24h Volume</h4>
                    <p>$2.34B</p>
                </div>
                <div class="stat-card">
                    <h4>Market Cap</h4>
                    <p>$845.67B</p>
                </div>
                <div class="stat-card">
                    <h4>24h High</h4>
                    <p><?php echo format_currency($current_price * 1.05); ?></p>
                </div>
                <div class="stat-card">
                    <h4>24h Low</h4>
                    <p><?php echo format_currency($current_price * 0.95); ?></p>
                </div>
            </div>
        </section>
    </main>
    
    <script>
        // Pass PHP data to JavaScript
        window.currentPrice = <?php echo $current_price; ?>;
        window.selectedCrypto = '<?php echo $selected_crypto; ?>';
        window.userBalance = <?php echo $wallet['balance'] ?? 0; ?>;
    </script>
    <script src="assets/js/dashboard.js"></script>
    <script src="assets/js/trade.js"></script>
</body>
</html>
