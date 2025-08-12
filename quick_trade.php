<?php
// Quick trading API endpoint for AJAX requests
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';
require_once 'includes/functions.php';

// Set JSON header
header('Content-Type: application/json');

// Require login
if (!is_logged_in()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

$user = get_logged_in_user();
if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get input data
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST; // Fallback to form data
}

$action = $input['action'] ?? '';
$symbol = $input['symbol'] ?? '';
$amount = floatval($input['amount'] ?? 0);
$price = floatval($input['price'] ?? 0);

// Validation
if (!in_array($action, ['buy', 'sell'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit();
}

if (empty($symbol) || $amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid symbol or amount']);
    exit();
}

try {
    // Get crypto info
    $stmt = $pdo->prepare("SELECT id, name FROM cryptocurrencies WHERE symbol = ? AND is_active = 1");
    $stmt->execute([$symbol]);
    $crypto = $stmt->fetch();
    
    if (!$crypto) {
        echo json_encode(['success' => false, 'message' => 'Cryptocurrency not found']);
        exit();
    }
    
    // Get user's wallet for this crypto
    $stmt = $pdo->prepare("
        SELECT w.*, c.symbol, c.name 
        FROM wallets w 
        JOIN cryptocurrencies c ON w.crypto_id = c.id 
        WHERE w.user_id = ? AND c.symbol = ?
    ");
    $stmt->execute([$user['id'], $symbol]);
    $wallet = $stmt->fetch();
    
    if (!$wallet) {
        echo json_encode(['success' => false, 'message' => 'Wallet not found']);
        exit();
    }
    
    // Use provided price or get current market price
    $current_price = $price > 0 ? $price : get_crypto_price($symbol);
    $total_usd = $amount * $current_price;
    $fee = $total_usd * TRADING_FEE;
    
    // Check if selling and user has enough balance
    if ($action === 'sell' && $amount > $wallet['balance']) {
        echo json_encode([
            'success' => false, 
            'message' => "Insufficient balance. You have {$wallet['balance']} {$symbol}"
        ]);
        exit();
    }
    
    // For buying, simulate having enough USD (in real app, check USD wallet)
    if ($action === 'buy') {
        // Simulate USD balance check - always allow for demo
        $required_usd = $total_usd + $fee;
        // In real app: check if user has enough USD balance
    }
    
    $pdo->beginTransaction();
    
    // Create transaction record
    $stmt = $pdo->prepare("
        INSERT INTO transactions (user_id, type, crypto_id, amount, price_usd, total_usd, fee, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'completed', NOW())
    ");
    $stmt->execute([
        $user['id'], 
        $action, 
        $crypto['id'], 
        $amount, 
        $current_price, 
        $total_usd, 
        $fee
    ]);
    
    $transaction_id = $pdo->lastInsertId();
    
    // Update wallet balance
    if ($action === 'buy') {
        $new_balance = $wallet['balance'] + $amount;
    } else { // sell
        $new_balance = $wallet['balance'] - $amount;
    }
    
    $stmt = $pdo->prepare("UPDATE wallets SET balance = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$new_balance, $wallet['id']]);
    
    // Log activity
    log_user_activity(
        $user['id'], 
        'trade_' . $action, 
        "User {$action} {$amount} {$symbol} for {$total_usd} USD"
    );
    
    // Send notification
    send_notification(
        $user['id'],
        ucfirst($action) . ' Order Completed',
        "Your {$action} order for {$amount} {$symbol} has been completed successfully!",
        'success'
    );
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => "Successfully {$action} {$amount} {$symbol} for " . format_currency($total_usd),
        'transaction_id' => $transaction_id,
        'new_balance' => $new_balance,
        'total_cost' => $total_usd,
        'fee' => $fee,
        'price' => $current_price
    ]);
    
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Quick trade error: ' . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'Trading error: ' . $e->getMessage()
        ]);
    }
?>
