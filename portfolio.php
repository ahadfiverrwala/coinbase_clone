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
    ORDER BY w.balance DESC, c.symbol
");
$stmt->execute([$user['id']]);
$wallets = $stmt->fetchAll();

// Calculate total portfolio value and add current prices
$total_portfolio_value = 0;
$total_change_24h = 0;
foreach ($wallets as &$wallet) {
    $price = get_crypto_price($wallet['symbol']);
    $wallet['price'] = $price;
    $wallet['value'] = $wallet['balance'] * $price;
    $wallet['change_24h'] = rand(-10, 15) / 100; // Mock 24h change
    $wallet['change_value'] = $wallet['value'] * $wallet['change_24h'] / 100;
    $total_portfolio_value += $wallet['value'];
    $total_change_24h += $wallet['change_value'];
}

// Get trading history
$stmt = $pdo->prepare("
    SELECT t.*, c.symbol, c.name, c.icon_url
    FROM transactions t 
    JOIN cryptocurrencies c ON t.crypto_id = c.id 
    WHERE t.user_id = ? AND t.type IN ('buy', 'sell')
    ORDER BY t.created_at DESC 
    LIMIT 20
");
$stmt->execute([$user['id']]);
$trades = $stmt->fetchAll();

// Calculate portfolio performance
$portfolio_change_percent = $total_portfolio_value > 0 ? ($total_change_24h / $total_portfolio_value) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portfolio - CoinbaseClone</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/pages.css">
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
            <a href="dashboard.php" class="nav-item">
                <i class="fas fa-chart-pie"></i>
                <span>Dashboard</span>
            </a>
            <a href="trade.php" class="nav-item">
                <i class="fas fa-exchange-alt"></i>
                <span>Trade</span>
            </a>
            <a href="portfolio.php" class="nav-item active">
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
                <h1>Portfolio</h1>
            </div>
            
            <div class="top-bar-right">
                <div class="portfolio-summary">
                    <div class="summary-item">
                        <span class="summary-label">Total Balance</span>
                        <span class="summary-value"><?php echo format_currency($total_portfolio_value); ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">24h Change</span>
                        <span class="summary-value <?php echo $portfolio_change_percent >= 0 ? 'positive' : 'negative'; ?>">
                            <i class="fas fa-arrow-<?php echo $portfolio_change_percent >= 0 ? 'up' : 'down'; ?>"></i>
                            <?php echo number_format(abs($portfolio_change_percent), 2); ?>%
                        </span>
                    </div>
                </div>
                
                <div class="user-menu">
                    <a href="dashboard.php" class="btn btn-secondary btn-small">
                        <i class="fas fa-arrow-left"></i>
                        Dashboard
                    </a>
                </div>
            </div>
        </header>
        
        <!-- Portfolio Content -->
        <div class="page-content">
            <!-- Portfolio Overview -->
            <div class="portfolio-overview-grid">
                <div class="portfolio-chart-container">
                    <div class="chart-header">
                        <h2 style="margin: 0 0 1rem; color: #2c3e50; font-size: 1.5rem;">Portfolio Performance</h2>
                        <div class="chart-controls">
                            <button class="chart-btn active" data-period="1D">1D</button>
                            <button class="chart-btn" data-period="7D">7D</button>
                            <button class="chart-btn" data-period="1M">1M</button>
                            <button class="chart-btn" data-period="3M">3M</button>
                            <button class="chart-btn" data-period="1Y">1Y</button>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="portfolioChart"></canvas>
                    </div>
                </div>
                
                <div class="portfolio-stats-sidebar">
                    <div class="stat-card-modern">
                        <div class="stat-value-large"><?php echo format_currency($total_portfolio_value); ?></div>
                        <div class="stat-label-modern">Total Portfolio Value</div>
                    </div>
                    
                    <div class="stat-card-modern <?php echo $portfolio_change_percent >= 0 ? 'success' : 'danger'; ?>">
                        <div class="stat-value-large">
                            <i class="fas fa-arrow-<?php echo $portfolio_change_percent >= 0 ? 'up' : 'down'; ?>"></i>
                            <?php echo number_format(abs($portfolio_change_percent), 2); ?>%
                        </div>
                        <div class="stat-label-modern">24H Change</div>
                    </div>
                    
                    <div class="stat-card-modern warning">
                        <div class="stat-value-large"><?php echo count(array_filter($wallets, function($w) { return $w['balance'] > 0; })); ?></div>
                        <div class="stat-label-modern">Active Assets</div>
                    </div>
                </div>
            </div>
            
            <!-- Your Assets -->
            <div class="enhanced-card">
                <div class="section-header">
                    <h2 style="color: #2c3e50; font-size: 1.4rem; margin: 0;">Your Crypto Assets</h2>
                    <a href="trade.php" class="btn-cta">
                        <i class="fas fa-plus"></i>
                        Buy More
                    </a>
                </div>
                
                <?php if (empty($wallets) || array_sum(array_column($wallets, 'balance')) == 0): ?>
                    <div class="empty-state-modern">
                        <div class="empty-state-icon">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <h3 class="empty-state-title">No Assets Yet</h3>
                        <p class="empty-state-desc">Start building your crypto portfolio by making your first purchase. Buy, hold, and trade over 100+ cryptocurrencies.</p>
                        <a href="trade.php" class="btn-cta">Start Trading Now</a>
                    </div>
                <?php else: ?>
                    <div class="assets-grid">
                        <?php foreach ($wallets as $wallet): ?>
                            <?php if ($wallet['balance'] > 0): ?>
                                <div class="asset-card-modern">
                                    <div class="asset-header">
                                        <img src="<?php echo htmlspecialchars($wallet['icon_url']); ?>" 
                                             alt="<?php echo htmlspecialchars($wallet['name']); ?>" 
                                             class="asset-icon-large">
                                        <div class="asset-info">
                                            <h3><?php echo htmlspecialchars($wallet['name']); ?></h3>
                                            <div class="asset-symbol"><?php echo htmlspecialchars($wallet['symbol']); ?></div>
                                        </div>
                                    </div>
                                    
                                    <div class="asset-balance">
                                        <div class="balance-amount"><?php echo format_crypto($wallet['balance']); ?> <?php echo $wallet['symbol']; ?></div>
                                        <div class="balance-value"><?php echo format_currency($wallet['value']); ?></div>
                                    </div>
                                    
                                    <div class="holding-change <?php echo $wallet['change_24h'] >= 0 ? 'positive' : 'negative'; ?>" style="text-align: center; margin: 1rem 0; font-weight: 600;">
                                        <i class="fas fa-arrow-<?php echo $wallet['change_24h'] >= 0 ? 'up' : 'down'; ?>"></i>
                                        <?php echo number_format(abs($wallet['change_24h']), 2); ?>% (24h)
                                    </div>
                                    
                                    <div class="asset-actions-modern">
                                        <button class="btn-modern btn-buy" onclick="openTradeModal('<?php echo $wallet['symbol']; ?>', 'buy')">
                                            <i class="fas fa-plus"></i> Buy
                                        </button>
                                        <button class="btn-modern btn-sell" onclick="openTradeModal('<?php echo $wallet['symbol']; ?>', 'sell')">
                                            <i class="fas fa-minus"></i> Sell
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
                
            <!-- Trading History -->
            <div class="enhanced-card">
                <div class="section-header">
                    <h2 style="color: #2c3e50; font-size: 1.4rem; margin: 0;">Recent Trading Activity</h2>
                    <a href="transactions.php" class="btn-cta">View All Transactions</a>
                </div>
                
                <?php if (empty($trades)): ?>
                    <div class="empty-state-modern">
                        <div class="empty-state-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3 class="empty-state-title">No Trades Yet</h3>
                        <p class="empty-state-desc">Your trading history will appear here once you start buying and selling cryptocurrencies. Start your trading journey today!</p>
                        <a href="trade.php" class="btn-cta">Make Your First Trade</a>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach (array_slice($trades, 0, 5) as $trade): ?>
                            <div style="display: flex; align-items: center; padding: 1rem; background: #f8f9fa; border-radius: 12px; border-left: 4px solid <?php echo $trade['type'] === 'buy' ? '#00d4aa' : '#ff7675'; ?>;">
                                <div style="display: flex; align-items: center; gap: 1rem; flex: 1;">
                                    <img src="<?php echo htmlspecialchars($trade['icon_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($trade['name']); ?>" 
                                         style="width: 40px; height: 40px; border-radius: 50%;">
                                    
                                    <div>
                                        <div style="font-weight: 600; color: #2c3e50; margin-bottom: 4px;">
                                            <?php echo ucfirst($trade['type']); ?> <?php echo $trade['symbol']; ?>
                                        </div>
                                        <div style="font-size: 0.9rem; color: #7f8c8d;">
                                            <?php echo date('M j, Y - H:i', strtotime($trade['created_at'])); ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div style="text-align: right;">
                                    <div style="font-weight: 600; color: #2c3e50; margin-bottom: 4px;">
                                        <?php echo format_crypto($trade['amount']); ?> <?php echo $trade['symbol']; ?>
                                    </div>
                                    <div style="font-size: 0.9rem; color: #7f8c8d;">
                                        <?php echo format_currency($trade['total_usd'] ?? ($trade['amount'] * $trade['price_usd'])); ?>
                                    </div>
                                </div>
                                
                                <div style="margin-left: 1rem;">
                                    <span class="transaction-type-badge <?php echo $trade['type']; ?>">
                                        <i class="fas fa-<?php echo $trade['type'] === 'buy' ? 'plus' : 'minus'; ?>"></i>
                                        <?php echo ucfirst($trade['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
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
        
        // Open trade modal function
        function openTradeModal(symbol, action) {
            currentCrypto = symbol;
            currentAction = action;
            currentPrice = cryptoPrices[symbol] || 0;
            
            // Create and show modal
            const modal = document.createElement('div');
            modal.className = 'modal-overlay';
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 1000;
            `;
            
            modal.innerHTML = `
                <div style="background: white; border-radius: 12px; padding: 2rem; max-width: 400px; width: 90%;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                        <h3 style="margin: 0; color: #2c3e50;">${action.charAt(0).toUpperCase() + action.slice(1)} ${symbol}</h3>
                        <button onclick="closeTradeModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
                    </div>
                    
                    <form id="quickTradeForm">
                        <div style="margin-bottom: 1rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Amount (${symbol})</label>
                            <input type="number" id="quickTradeAmount" step="0.00000001" min="0" 
                                   style="width: 100%; padding: 0.75rem; border: 2px solid #ecf0f1; border-radius: 8px;" 
                                   placeholder="Enter amount">
                        </div>
                        
                        <div style="margin-bottom: 1rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 600;">Price per ${symbol}</label>
                            <input type="text" readonly value="$${currentPrice.toLocaleString()}" 
                                   style="width: 100%; padding: 0.75rem; border: 2px solid #ecf0f1; border-radius: 8px; background: #f8f9fa;">
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span>Total:</span>
                                <span id="quickTradeTotal">$0.00</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                <span>Fee (0.5%):</span>
                                <span id="quickTradeFee">$0.00</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 1.1rem;">
                                <span>Total Cost:</span>
                                <span id="quickTradeTotalCost">$0.00</span>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-cta" style="width: 100%; margin: 0;">
                            <span id="quickTradeButtonText">${action.charAt(0).toUpperCase() + action.slice(1)} ${symbol}</span>
                        </button>
                    </form>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Add event listeners
            document.getElementById('quickTradeAmount').addEventListener('input', updateQuickTradeValues);
            document.getElementById('quickTradeForm').addEventListener('submit', submitQuickTrade);
            
            // Close on background click
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeTradeModal();
                }
            });
            
            window.currentModal = modal;
        }
        
        // Close trade modal
        function closeTradeModal() {
            if (window.currentModal) {
                document.body.removeChild(window.currentModal);
                window.currentModal = null;
            }
        }
        
        // Update trade values
        function updateQuickTradeValues() {
            const amount = parseFloat(document.getElementById('quickTradeAmount').value) || 0;
            const total = amount * currentPrice;
            const fee = total * 0.005; // 0.5% fee
            const totalCost = total + fee;
            
            document.getElementById('quickTradeTotal').textContent = '$' + total.toFixed(2);
            document.getElementById('quickTradeFee').textContent = '$' + fee.toFixed(2);
            document.getElementById('quickTradeTotalCost').textContent = '$' + totalCost.toFixed(2);
        }
        
        // Submit trade
        function submitQuickTrade(event) {
            event.preventDefault();
            
            const amount = parseFloat(document.getElementById('quickTradeAmount').value);
            if (!amount || amount <= 0) {
                alert('Please enter a valid amount');
                return;
            }
            
            // Show loading
            const submitBtn = document.querySelector('#quickTradeForm button[type="submit"]');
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
        
        // Portfolio chart
        const ctx = document.getElementById('portfolioChart').getContext('2d');
        
        // Generate sample portfolio data
        const generatePortfolioData = () => {
            const data = [];
            const labels = [];
            let value = <?php echo $total_portfolio_value; ?>;
            
            for (let i = 29; i >= 0; i--) {
                const date = new Date();
                date.setDate(date.getDate() - i);
                labels.push(date.toLocaleDateString());
                
                value += (Math.random() - 0.5) * value * 0.05;
                data.push(value);
            }
            
            return { data, labels };
        };
        
        const chartData = generatePortfolioData();
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartData.labels,
                datasets: [{
                    label: 'Portfolio Value',
                    data: chartData.data,
                    borderColor: '#00d4aa',
                    backgroundColor: 'rgba(0, 212, 170, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        ticks: {
                            callback: function(value) {
                                return '$' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
        
        // Chart period controls
        document.querySelectorAll('.chart-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.chart-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // In a real app, this would fetch new data based on the period
                console.log('Switching to period:', this.dataset.period);
            });
        });
        
        // Trade modal functions (placeholder)
        function openTradeModal(symbol, action) {
            window.location.href = `trade.php?symbol=${symbol}&action=${action}`;
        }
    </script>
    
    <script src="assets/js/dashboard.js"></script>
</body>
</html>
