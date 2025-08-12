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

// Get filter parameters
$filter_type = $_GET['type'] ?? 'all';
$filter_status = $_GET['status'] ?? 'all';
$filter_period = $_GET['period'] ?? '30';

// Build WHERE clause
$where_conditions = ["t.user_id = ?"];
$params = [$user['id']];

if ($filter_type !== 'all') {
    $where_conditions[] = "t.type = ?";
    $params[] = $filter_type;
}

if ($filter_status !== 'all') {
    $where_conditions[] = "t.status = ?";
    $params[] = $filter_status;
}

if ($filter_period !== 'all') {
    $where_conditions[] = "t.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)";
    $params[] = $filter_period;
}

$where_clause = implode(' AND ', $where_conditions);

// Get transactions
$stmt = $pdo->prepare("
    SELECT t.*, c.symbol, c.name, c.icon_url
    FROM transactions t 
    JOIN cryptocurrencies c ON t.crypto_id = c.id 
    WHERE $where_clause
    ORDER BY t.created_at DESC 
    LIMIT 50
");
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Get transaction statistics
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

// Process stats data
$stats = [];
foreach ($stats_data as $row) {
    $stats[$row['type']] = [
        'count' => $row['count'],
        'total_amount' => $row['total_amount']
    ];
}

// Calculate totals from stats
$total_deposits = ($stats['deposit']['total_amount'] ?? 0);
$total_withdrawals = ($stats['withdrawal']['total_amount'] ?? 0);
$total_trades = ($stats['buy']['total_amount'] ?? 0) + ($stats['sell']['total_amount'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - CoinbaseClone</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/pages.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
            <a href="portfolio.php" class="nav-item">
                <i class="fas fa-wallet"></i>
                <span>Portfolio</span>
            </a>
            <a href="transactions.php" class="nav-item active">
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
                <h1>Transactions</h1>
            </div>
            
            <div class="top-bar-right">
                <div class="transaction-stats">
                    <div class="stat-item">
                        <span class="stat-label">30d Deposits</span>
                        <span class="stat-value positive"><?php echo format_currency($total_deposits); ?></span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">30d Withdrawals</span>
                        <span class="stat-value negative"><?php echo format_currency($total_withdrawals); ?></span>
                    </div>
                </div>
                
                <div class="top-bar-actions">
                    <button class="btn btn-primary btn-small" onclick="showDepositModal()">
                        <i class="fas fa-plus"></i>
                        Deposit
                    </button>
                    <button class="btn btn-secondary btn-small" onclick="showWithdrawModal()">
                        <i class="fas fa-minus"></i>
                        Withdraw
                    </button>
                </div>
            </div>
        </header>
        
        <!-- Transactions Content -->
        <div class="page-content">
            <!-- Transaction Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card-modern success">
                    <div class="stat-value-large">
                        <i class="fas fa-arrow-down" style="margin-right: 0.5rem;"></i>
                        <?php echo format_currency($total_deposits); ?>
                    </div>
                    <div class="stat-label-modern">Total Deposits</div>
                </div>
                
                <div class="stat-card-modern danger">
                    <div class="stat-value-large">
                        <i class="fas fa-arrow-up" style="margin-right: 0.5rem;"></i>
                        <?php echo format_currency($total_withdrawals); ?>
                    </div>
                    <div class="stat-label-modern">Total Withdrawals</div>
                </div>
                
                <div class="stat-card-modern">
                    <div class="stat-value-large">
                        <i class="fas fa-exchange-alt" style="margin-right: 0.5rem;"></i>
                        <?php echo format_currency($total_trades); ?>
                    </div>
                    <div class="stat-label-modern">Trading Volume</div>
                </div>
                
                <div class="stat-card-modern warning">
                    <div class="stat-value-large">
                        <i class="fas fa-list" style="margin-right: 0.5rem;"></i>
                        <?php echo count($transactions); ?>
                    </div>
                    <div class="stat-label-modern">Total Transactions</div>
                </div>
            </div>
            
            <!-- Transactions List -->
            <div class="transactions-container">
                <div class="transactions-header">
                    <h2 style="color: #2c3e50; font-size: 1.4rem; margin: 0;">Transaction History</h2>
                    
                    <!-- Filters -->
                    <div class="transaction-filters">
                        <select class="filter-select-modern" onchange="filterTransactions('type', this.value)">
                            <option value="all" <?php echo $filter_type === 'all' ? 'selected' : ''; ?>>All Types</option>
                            <option value="deposit" <?php echo $filter_type === 'deposit' ? 'selected' : ''; ?>>Deposits</option>
                            <option value="withdrawal" <?php echo $filter_type === 'withdrawal' ? 'selected' : ''; ?>>Withdrawals</option>
                            <option value="buy" <?php echo $filter_type === 'buy' ? 'selected' : ''; ?>>Buys</option>
                            <option value="sell" <?php echo $filter_type === 'sell' ? 'selected' : ''; ?>>Sells</option>
                            <option value="transfer" <?php echo $filter_type === 'transfer' ? 'selected' : ''; ?>>Transfers</option>
                        </select>
                        
                        <select class="filter-select-modern" onchange="filterTransactions('status', this.value)">
                            <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="completed" <?php echo $filter_status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="failed" <?php echo $filter_status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                            <option value="cancelled" <?php echo $filter_status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                        
                        <select class="filter-select-modern" onchange="filterTransactions('period', this.value)">
                            <option value="7" <?php echo $filter_period === '7' ? 'selected' : ''; ?>>Last 7 days</option>
                            <option value="30" <?php echo $filter_period === '30' ? 'selected' : ''; ?>>Last 30 days</option>
                            <option value="90" <?php echo $filter_period === '90' ? 'selected' : ''; ?>>Last 3 months</option>
                            <option value="365" <?php echo $filter_period === '365' ? 'selected' : ''; ?>>Last year</option>
                            <option value="all" <?php echo $filter_period === 'all' ? 'selected' : ''; ?>>All time</option>
                        </select>
                        
                        <button class="btn-cta" onclick="exportTransactions()">
                            <i class="fas fa-download"></i>
                            Export
                        </button>
                    </div>
                </div>
                
                <!-- Transactions Table -->
                <?php if (empty($transactions)): ?>
                    <div class="empty-state-modern">
                        <div class="empty-state-icon">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <h3 class="empty-state-title">No Transactions Found</h3>
                        <p class="empty-state-desc">No transactions match your current filters. Start trading to see your transaction history here.</p>
                        <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                            <a href="trade.php" class="btn-cta">Start Trading</a>
                            <button class="btn-cta" onclick="clearFilters()" style="background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);">Clear Filters</button>
                        </div>
                    </div>
                <?php else: ?>
                    <table class="transactions-table-modern">
                        <thead>
                            <tr>
                                <th>Asset</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Price</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $transaction): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                                            <img src="<?php echo htmlspecialchars($transaction['icon_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($transaction['name']); ?>" 
                                                 style="width: 32px; height: 32px; border-radius: 50%;">
                                            <div>
                                                <div style="font-weight: 600; color: #2c3e50;"><?php echo htmlspecialchars($transaction['name']); ?></div>
                                                <div style="font-size: 0.85rem; color: #7f8c8d;"><?php echo htmlspecialchars($transaction['symbol']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="transaction-type-badge <?php echo $transaction['type']; ?>">
                                            <i class="fas fa-<?php 
                                                echo $transaction['type'] === 'deposit' ? 'arrow-down' : 
                                                    ($transaction['type'] === 'withdrawal' ? 'arrow-up' : 
                                                    ($transaction['type'] === 'buy' ? 'plus' : 
                                                    ($transaction['type'] === 'sell' ? 'minus' : 'exchange-alt'))); 
                                            ?>"></i>
                                            <?php echo ucfirst($transaction['type']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #2c3e50;">
                                            <?php echo format_crypto($transaction['amount']); ?> <?php echo $transaction['symbol']; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="color: #2c3e50;">
                                            <?php echo $transaction['price_usd'] ? format_currency($transaction['price_usd']) : '-'; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600; color: #2c3e50;">
                                            <?php echo format_currency($transaction['total_usd'] ?? 0); ?>
                                        </div>
                                        <?php if ($transaction['fee'] > 0): ?>
                                            <div style="font-size: 0.8rem; color: #e74c3c;">Fee: <?php echo format_currency($transaction['fee']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span style="padding: 0.25rem 0.75rem; border-radius: 12px; font-size: 0.8rem; font-weight: 600; 
                                              background: <?php echo $transaction['status'] === 'completed' ? 'rgba(0, 212, 170, 0.1)' : 
                                                             ($transaction['status'] === 'pending' ? 'rgba(255, 193, 7, 0.1)' : 'rgba(255, 118, 117, 0.1)'); ?>;
                                              color: <?php echo $transaction['status'] === 'completed' ? '#00d4aa' : 
                                                        ($transaction['status'] === 'pending' ? '#ffc107' : '#ff7675'); ?>;">
                                            <?php echo ucfirst($transaction['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="color: #2c3e50; font-weight: 500;">
                                            <?php echo date('M j, Y', strtotime($transaction['created_at'])); ?>
                                        </div>
                                        <div style="font-size: 0.85rem; color: #7f8c8d;">
                                            <?php echo date('H:i', strtotime($transaction['created_at'])); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem;">
                                            <button style="padding: 0.5rem; background: #f8f9fa; border: none; border-radius: 6px; cursor: pointer; color: #667eea;" 
                                                    onclick="viewTransactionDetails(<?php echo $transaction['id']; ?>)" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($transaction['transaction_hash']): ?>
                                                <button style="padding: 0.5rem; background: #f8f9fa; border: none; border-radius: 6px; cursor: pointer; color: #667eea;" 
                                                        onclick="viewOnBlockchain('<?php echo $transaction['transaction_hash']; ?>')" title="View on Blockchain">
                                                    <i class="fas fa-external-link-alt"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <script>
        function filterTransactions(filterType, value) {
            const url = new URL(window.location);
            url.searchParams.set(filterType, value);
            window.location.href = url.toString();
        }
        
        function clearFilters() {
            window.location.href = 'transactions.php';
        }
        
        function showDepositModal() {
            alert('Deposit functionality coming soon!');
        }
        
        function showWithdrawModal() {
            alert('Withdrawal functionality coming soon!');
        }
        
        function viewTransactionDetails(transactionId) {
            alert('Transaction details for ID: ' + transactionId);
        }
        
        function viewOnBlockchain(txHash) {
            alert('View transaction on blockchain: ' + txHash);
        }
        
        function exportTransactions() {
            alert('Export functionality coming soon!');
        }
    </script>
    
    <script src="assets/js/dashboard.js"></script>
</body>
</html>
