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

// Get user's wallet balances
$stmt = $pdo->prepare("
    SELECT c.symbol, c.name, c.icon_url, w.balance, w.address 
    FROM wallets w 
    JOIN cryptocurrencies c ON w.crypto_id = c.id 
    WHERE w.user_id = ? AND c.is_active = 1
    ORDER BY c.symbol
");
$stmt->execute([$user['id']]);
$wallets = $stmt->fetchAll();

// Calculate total portfolio value
$total_portfolio_value = 0;
foreach ($wallets as &$wallet) {
    $price = get_crypto_price($wallet['symbol']);
    $wallet['price'] = $price;
    $wallet['value'] = $wallet['balance'] * $price;
    $total_portfolio_value += $wallet['value'];
}

// Get recent transactions
$stmt = $pdo->prepare("
    SELECT t.*, c.symbol, c.name 
    FROM transactions t 
    JOIN cryptocurrencies c ON t.crypto_id = c.id 
    WHERE t.user_id = ? 
    ORDER BY t.created_at DESC 
    LIMIT 10
");
$stmt->execute([$user['id']]);
$recent_transactions = $stmt->fetchAll();

// Get user notifications
$notifications = get_user_notifications($user['id'], true, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CoinbaseClone</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            <a href="dashboard.php" class="nav-item active">
                <i class="fas fa-chart-pie"></i>
                <span>Dashboard</span>
            </a>
            <a href="trade.php" class="nav-item">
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
                <h1>Dashboard</h1>
            </div>
            
            <div class="top-bar-right">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search cryptocurrencies...">
                </div>
                
                <div class="notifications">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <?php if (count($notifications) > 0): ?>
                            <span class="notification-badge"><?php echo count($notifications); ?></span>
                        <?php endif; ?>
                    </button>
                    
                    <div class="notification-dropdown">
                        <div class="notification-header">
                            <h4>Notifications</h4>
                            <button class="mark-all-read">Mark all read</button>
                        </div>
                        <div class="notification-list">
                            <?php if (empty($notifications)): ?>
                                <div class="no-notifications">
                                    <i class="fas fa-bell-slash"></i>
                                    <p>No new notifications</p>
                                </div>
                            <?php else: ?>
                                <?php foreach ($notifications as $notification): ?>
                                    <div class="notification-item">
                                        <div class="notification-icon">
                                            <i class="fas fa-<?php echo $notification['type'] === 'success' ? 'check-circle' : ($notification['type'] === 'warning' ? 'exclamation-triangle' : 'info-circle'); ?>"></i>
                                        </div>
                                        <div class="notification-content">
                                            <h5><?php echo htmlspecialchars($notification['title']); ?></h5>
                                            <p><?php echo htmlspecialchars($notification['message']); ?></p>
                                            <span class="notification-time"><?php echo time_ago($notification['created_at']); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="user-menu">
                    <button class="user-menu-btn">
                        <div class="user-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <span><?php echo htmlspecialchars($user['first_name']); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    
                    <div class="user-menu-dropdown">
                        <a href="profile.php">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                        <a href="security.php">
                            <i class="fas fa-shield-alt"></i>
                            Security
                        </a>
                        <a href="settings.php">
                            <i class="fas fa-cog"></i>
                            Settings
                        </a>
                        <hr>
                        <a href="logout.php">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <!-- Portfolio Overview -->
            <section class="portfolio-overview">
                <div class="portfolio-card">
                    <div class="portfolio-header">
                        <h2>Portfolio Balance</h2>
                        <div class="portfolio-actions">
                            <button class="btn btn-primary btn-small">
                                <i class="fas fa-plus"></i>
                                Buy Crypto
                            </button>
                            <button class="btn btn-secondary btn-small">
                                <i class="fas fa-arrow-up"></i>
                                Send
                            </button>
                        </div>
                    </div>
                    
                    <div class="portfolio-balance">
                        <h1><?php echo format_currency($total_portfolio_value); ?></h1>
                        <span class="balance-change positive">
                            <i class="fas fa-arrow-up"></i>
                            +2.34% (24h)
                        </span>
                    </div>
                    
                    <div class="portfolio-chart">
                        <canvas id="portfolioChart"></canvas>
                    </div>
                </div>
            </section>
            
            <!-- Quick Actions -->
            <section class="quick-actions">
                <div class="action-grid">
                    <a href="trade.php?action=buy" class="action-card">
                        <div class="action-icon buy">
                            <i class="fas fa-plus"></i>
                        </div>
                        <h3>Buy Crypto</h3>
                        <p>Purchase cryptocurrencies</p>
                    </a>
                    
                    <a href="trade.php?action=sell" class="action-card">
                        <div class="action-icon sell">
                            <i class="fas fa-minus"></i>
                        </div>
                        <h3>Sell Crypto</h3>
                        <p>Sell your holdings</p>
                    </a>
                    
                    <a href="send.php" class="action-card">
                        <div class="action-icon send">
                            <i class="fas fa-paper-plane"></i>
                        </div>
                        <h3>Send</h3>
                        <p>Transfer to external wallet</p>
                    </a>
                    
                    <a href="receive.php" class="action-card">
                        <div class="action-icon receive">
                            <i class="fas fa-download"></i>
                        </div>
                        <h3>Receive</h3>
                        <p>Get your wallet address</p>
                    </a>
                </div>
            </section>
            
            <!-- Wallets and Recent Transactions -->
            <div class="dashboard-grid">
                <!-- Your Wallets -->
                <section class="wallets-section">
                    <div class="section-header">
                        <h2>Your Wallets</h2>
                        <a href="portfolio.php" class="view-all">View All</a>
                    </div>
                    
                    <div class="wallets-list">
                        <?php foreach (array_slice($wallets, 0, 5) as $wallet): ?>
                            <div class="wallet-item">
                                <div class="wallet-info">
                                    <img src="<?php echo htmlspecialchars($wallet['icon_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($wallet['name']); ?>" 
                                         class="crypto-icon">
                                    <div class="wallet-details">
                                        <span class="crypto-name"><?php echo htmlspecialchars($wallet['name']); ?></span>
                                        <span class="crypto-symbol"><?php echo htmlspecialchars($wallet['symbol']); ?></span>
                                    </div>
                                </div>
                                
                                <div class="wallet-balance">
                                    <span class="balance-amount"><?php echo format_crypto($wallet['balance']); ?> <?php echo $wallet['symbol']; ?></span>
                                    <span class="balance-value"><?php echo format_currency($wallet['value']); ?></span>
                                </div>
                                
                                <div class="wallet-actions">
                                    <button class="btn btn-small btn-primary" onclick="openTradeModal('<?php echo $wallet['symbol']; ?>', 'buy')">
                                        Buy
                                    </button>
                                    <button class="btn btn-small btn-secondary" onclick="openTradeModal('<?php echo $wallet['symbol']; ?>', 'sell')">
                                        Sell
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
                
                <!-- Recent Transactions -->
                <section class="transactions-section">
                    <div class="section-header">
                        <h2>Recent Activity</h2>
                        <a href="transactions.php" class="view-all">View All</a>
                    </div>
                    
                    <div class="transactions-list">
                        <?php if (empty($recent_transactions)): ?>
                            <div class="no-transactions">
                                <i class="fas fa-receipt"></i>
                                <p>No transactions yet</p>
                                <a href="trade.php" class="btn btn-primary">Start Trading</a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_transactions as $transaction): ?>
                                <div class="transaction-item">
                                    <div class="transaction-icon">
                                        <i class="fas fa-<?php echo $transaction['type'] === 'buy' ? 'plus' : ($transaction['type'] === 'sell' ? 'minus' : 'exchange-alt'); ?>"></i>
                                    </div>
                                    
                                    <div class="transaction-details">
                                        <span class="transaction-type"><?php echo ucfirst($transaction['type']); ?> <?php echo $transaction['name']; ?></span>
                                        <span class="transaction-time"><?php echo time_ago($transaction['created_at']); ?></span>
                                    </div>
                                    
                                    <div class="transaction-amount">
                                        <span class="amount"><?php echo format_crypto($transaction['amount']); ?> <?php echo $transaction['symbol']; ?></span>
                                        <?php if ($transaction['total_usd']): ?>
                                            <span class="amount-usd"><?php echo format_currency($transaction['total_usd']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <span class="transaction-status status-<?php echo $transaction['status']; ?>">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
            
            <!-- Market Overview -->
            <section class="market-section">
                <div class="section-header">
                    <h2>Market Overview</h2>
                    <div class="market-controls">
                        <button class="market-btn active" data-filter="all">All</button>
                        <button class="market-btn" data-filter="gainer">Gainers</button>
                        <button class="market-btn" data-filter="loser">Losers</button>
                    </div>
                </div>
                
                <div class="market-table-container">
                    <table class="market-table" id="dashboardMarketTable">
                        <thead>
                            <tr>
                                <th>Asset</th>
                                <th>Price</th>
                                <th>24h Change</th>
                                <th>Chart</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="dashboardMarketTableBody">
                            <!-- Market data will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
    
    <!-- Trade Modal -->
    <div class="modal-overlay" id="tradeModal">
        <div class="modal">
            <div class="modal-header">
                <h3 id="tradeModalTitle">Trade Cryptocurrency</h3>
                <button class="modal-close" onclick="closeTradeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="modal-body">
                <form id="tradeForm" class="trade-form">
                    <input type="hidden" id="tradeSymbol" name="symbol">
                    <input type="hidden" id="tradeAction" name="action">
                    
                    <div class="form-group">
                        <label class="form-label">Amount</label>
                        <div class="input-group">
                            <input type="number" id="tradeAmount" name="amount" class="form-input" 
                                   placeholder="0.00" step="0.00000001" min="0">
                            <span class="input-addon" id="tradeCurrency">BTC</span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Total</label>
                        <div class="input-group">
                            <input type="number" id="tradeTotal" name="total" class="form-input" 
                                   placeholder="0.00" readonly>
                            <span class="input-addon">USD</span>
                        </div>
                    </div>
                    
                    <div class="trade-summary">
                        <div class="summary-row">
                            <span>Current Price:</span>
                            <span id="currentPrice">$0.00</span>
                        </div>
                        <div class="summary-row">
                            <span>Trading Fee:</span>
                            <span id="tradingFee">$0.00</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total Cost:</span>
                            <span id="totalCost">$0.00</span>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-large w-full">
                        <span id="tradeButtonText">Buy</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Global variables for trading
        let currentCrypto = '';
        let currentAction = '';
        let currentPrice = 0;
        
        // Sample crypto prices (in real app, fetch from API)
        const cryptoPrices = {
            'BTC': 45234.56,
            'ETH': 3156.78,
            'BNB': 312.45,
            'ADA': 0.85,
            'DOGE': 0.08,
            'XRP': 0.65,
            'DOT': 28.32,
            'LTC': 145.67,
            'LINK': 15.43,
            'BCH': 320.12
        };
        
        // Open trade modal
        function openTradeModal(symbol, action) {
            currentCrypto = symbol;
            currentAction = action;
            currentPrice = cryptoPrices[symbol] || 0;
            
            document.getElementById('tradeSymbol').value = symbol;
            document.getElementById('tradeAction').value = action;
            document.getElementById('tradeCurrency').textContent = symbol;
            document.getElementById('tradeModalTitle').textContent = action.charAt(0).toUpperCase() + action.slice(1) + ' ' + symbol;
            document.getElementById('tradeButtonText').textContent = action.charAt(0).toUpperCase() + action.slice(1) + ' ' + symbol;
            document.getElementById('currentPrice').textContent = '$' + currentPrice.toLocaleString();
            
            // Reset form
            document.getElementById('tradeAmount').value = '';
            document.getElementById('tradeTotal').value = '';
            document.getElementById('tradingFee').textContent = '$0.00';
            document.getElementById('totalCost').textContent = '$0.00';
            
            document.getElementById('tradeModal').style.display = 'flex';
        }
        
        // Close trade modal
        function closeTradeModal() {
            document.getElementById('tradeModal').style.display = 'none';
        }
        
        // Calculate trade values
        function updateTradeValues() {
            const amount = parseFloat(document.getElementById('tradeAmount').value) || 0;
            const total = amount * currentPrice;
            const fee = total * 0.005; // 0.5% fee
            const totalCost = total + fee;
            
            document.getElementById('tradeTotal').value = total.toFixed(2);
            document.getElementById('tradingFee').textContent = '$' + fee.toFixed(2);
            document.getElementById('totalCost').textContent = '$' + totalCost.toFixed(2);
        }
        
        // Submit trade
        function submitTrade(event) {
            event.preventDefault();
            
            const amount = parseFloat(document.getElementById('tradeAmount').value);
            if (!amount || amount <= 0) {
                alert('Please enter a valid amount');
                return;
            }
            
            // Show loading
            const submitBtn = document.querySelector('#tradeForm button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;
            
            // Send AJAX request
            fetch('quick_trade.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: currentAction,
                    symbol: currentCrypto,
                    amount: amount,
                    price: currentPrice
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Success! ' + data.message);
                    closeTradeModal();
                    // Refresh page to show updated balances
                    window.location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Trading failed. Please try again.');
            })
            .finally(() => {
                // Reset button
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            });
        }
        
        // Event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Amount input listener
            document.getElementById('tradeAmount').addEventListener('input', updateTradeValues);
            
            // Form submit listener
            document.getElementById('tradeForm').addEventListener('submit', submitTrade);
            
            // Close modal when clicking outside
            document.getElementById('tradeModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeTradeModal();
                }
            });
        });
    </script>
    <script src="assets/js/dashboard.js"></script>
    <script src="assets/js/market.js"></script>
</body>
</html>

<?php
// Helper function for time ago
function time_ago($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    return date('M j, Y', strtotime($datetime));
}
?>
