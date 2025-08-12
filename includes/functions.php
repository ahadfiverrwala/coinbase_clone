<?php
// Helper functions for the application

// Enable proper session configuration
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
    ini_set('session.use_strict_mode', 1);
    session_start();
}

/**
 * Sanitize user input
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Redirect if not logged in
 */
function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Get current user data
 */
function get_logged_in_user() {
    global $pdo;
    
    if (!is_logged_in()) {
        return null;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log('Error getting current user: ' . $e->getMessage());
        return null;
    }
}

/**
 * Create user session
 */
function create_user_session($user_id, $remember = false) {
    global $pdo;
    
    $session_token = bin2hex(random_bytes(32));
    $expires_at = $remember ? 
        date('Y-m-d H:i:s', strtotime('+30 days')) : 
        date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $user_id,
            $session_token,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $expires_at
        ]);
        
        if ($remember) {
            setcookie('remember_token', $session_token, strtotime('+30 days'), '/', '', true, true);
        }
        
        return $session_token;
    } catch (PDOException $e) {
        error_log('Error creating user session: ' . $e->getMessage());
        return false;
    }
}

/**
 * Log user activity
 */
function log_user_activity($user_id, $action, $description = '') {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO user_activities (user_id, action, description, ip_address, user_agent, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $user_id,
            $action,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? '',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
    } catch (PDOException $e) {
        error_log('Error logging user activity: ' . $e->getMessage());
    }
}

/**
 * Create default wallets for new user
 */
function create_default_wallets($user_id) {
    global $pdo;
    
    try {
        // Get all active cryptocurrencies
        $stmt = $pdo->prepare("SELECT id, symbol FROM cryptocurrencies WHERE is_active = 1");
        $stmt->execute();
        $cryptos = $stmt->fetchAll();
        
        foreach ($cryptos as $crypto) {
            // Generate unique wallet address
            $address = generate_wallet_address($crypto['symbol']);
            
            $stmt = $pdo->prepare("
                INSERT INTO wallets (user_id, crypto_id, address, balance) 
                VALUES (?, ?, ?, 0)
            ");
            
            $stmt->execute([$user_id, $crypto['id'], $address]);
        }
    } catch (PDOException $e) {
        error_log('Error creating default wallets: ' . $e->getMessage());
    }
}

/**
 * Generate wallet address (simplified for demo)
 */
function generate_wallet_address($symbol) {
    $prefix = strtolower($symbol);
    $hash = hash('sha256', uniqid() . time() . rand());
    return $prefix . '_' . substr($hash, 0, 32);
}

/**
 * Get user's wallet balance for a cryptocurrency
 */
function get_wallet_balance($user_id, $crypto_symbol) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT w.balance 
            FROM wallets w 
            JOIN cryptocurrencies c ON w.crypto_id = c.id 
            WHERE w.user_id = ? AND c.symbol = ?
        ");
        
        $stmt->execute([$user_id, $crypto_symbol]);
        $result = $stmt->fetch();
        
        return $result ? $result['balance'] : 0;
    } catch (PDOException $e) {
        error_log('Error getting wallet balance: ' . $e->getMessage());
        return 0;
    }
}

/**
 * Update wallet balance
 */
function update_wallet_balance($user_id, $crypto_symbol, $amount, $operation = 'add') {
    global $pdo;
    
    try {
        // Don't start a new transaction if one is already active
        $start_transaction = !$pdo->inTransaction();
        
        if ($start_transaction) {
            $pdo->beginTransaction();
        }
        
        $stmt = $pdo->prepare("
            SELECT w.id, w.balance 
            FROM wallets w 
            JOIN cryptocurrencies c ON w.crypto_id = c.id 
            WHERE w.user_id = ? AND c.symbol = ?
        ");
        
        $stmt->execute([$user_id, $crypto_symbol]);
        $wallet = $stmt->fetch();
        
        if (!$wallet) {
            throw new Exception("Wallet not found");
        }
        
        $new_balance = $operation === 'add' ? 
            $wallet['balance'] + $amount : 
            $wallet['balance'] - $amount;
        
        if ($new_balance < 0) {
            throw new Exception("Insufficient balance");
        }
        
        $stmt = $pdo->prepare("UPDATE wallets SET balance = ? WHERE id = ?");
        $stmt->execute([$new_balance, $wallet['id']]);
        
        if ($start_transaction) {
            $pdo->commit();
        }
        return true;
    } catch (Exception $e) {
        if ($start_transaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Error updating wallet balance: ' . $e->getMessage());
        return false;
    }
}

/**
 * Create transaction record
 */
function create_transaction($user_id, $type, $crypto_symbol, $amount, $price_usd = null, $status = 'pending') {
    global $pdo;
    
    try {
        // Get crypto ID
        $stmt = $pdo->prepare("SELECT id FROM cryptocurrencies WHERE symbol = ?");
        $stmt->execute([$crypto_symbol]);
        $crypto = $stmt->fetch();
        
        if (!$crypto) {
            throw new Exception("Cryptocurrency not found");
        }
        
        $total_usd = $price_usd ? $amount * $price_usd : null;
        $fee = $total_usd ? $total_usd * TRADING_FEE : 0;
        
        $stmt = $pdo->prepare("
            INSERT INTO transactions (user_id, type, crypto_id, amount, price_usd, total_usd, fee, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $user_id, $type, $crypto['id'], $amount, 
            $price_usd, $total_usd, $fee, $status
        ]);
        
        return $pdo->lastInsertId();
    } catch (Exception $e) {
        error_log('Error creating transaction: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get cryptocurrency price (mock function)
 */
function get_crypto_price($symbol) {
    // In production, this would call a real API like CoinGecko
    $mock_prices = [
        'BTC' => 45234.56,
        'ETH' => 3156.78,
        'BNB' => 312.45,
        'ADA' => 0.85,
        'DOGE' => 0.08,
        'XRP' => 0.65,
        'DOT' => 28.32,
        'LTC' => 145.67,
        'LINK' => 15.43,
        'BCH' => 320.12
    ];
    
    return $mock_prices[$symbol] ?? 0;
}

/**
 * Format currency
 */
function format_currency($amount, $decimals = 2) {
    return '$' . number_format($amount, $decimals);
}

/**
 * Format crypto amount
 */
function format_crypto($amount, $decimals = 8) {
    return number_format($amount, $decimals);
}

/**
 * Generate CSRF token
 */
function generate_csrf_token() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Send notification to user
 */
function send_notification($user_id, $title, $message, $type = 'info') {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type) 
            VALUES (?, ?, ?, ?)
        ");
        
        $stmt->execute([$user_id, $title, $message, $type]);
        return true;
    } catch (PDOException $e) {
        error_log('Error sending notification: ' . $e->getMessage());
        return false;
    }
}

/**
 * Get user notifications
 */
function get_user_notifications($user_id, $unread_only = false, $limit = 50) {
    global $pdo;
    
    try {
        $sql = "SELECT * FROM notifications WHERE user_id = ?";
        $params = [$user_id];
        
        if ($unread_only) {
            $sql .= " AND is_read = 0";
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT ?";
        $params[] = $limit;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Error getting notifications: ' . $e->getMessage());
        return [];
    }
}

/**
 * Mark notification as read
 */
function mark_notification_read($notification_id, $user_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            UPDATE notifications SET is_read = 1 
            WHERE id = ? AND user_id = ?
        ");
        
        $stmt->execute([$notification_id, $user_id]);
        return true;
    } catch (PDOException $e) {
        error_log('Error marking notification as read: ' . $e->getMessage());
        return false;
    }
}

/**
 * Encrypt sensitive data
 */
function encrypt_data($data) {
    $key = ENCRYPTION_KEY;
    $iv = random_bytes(16);
    $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
    return base64_encode($iv . $encrypted);
}

/**
 * Decrypt sensitive data
 */
function decrypt_data($encrypted_data) {
    $key = ENCRYPTION_KEY;
    $data = base64_decode($encrypted_data);
    $iv = substr($data, 0, 16);
    $encrypted = substr($data, 16);
    return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
}

/**
 * Generate 2FA secret
 */
function generate_2fa_secret() {
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $secret = '';
    for ($i = 0; $i < 32; $i++) {
        $secret .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $secret;
}

/**
 * Verify 2FA code
 */
function verify_2fa_code($secret, $code) {
    // Simplified TOTP verification
    // In production, use a proper TOTP library like Google Authenticator
    $time = floor(time() / 30);
    
    for ($i = -1; $i <= 1; $i++) {
        $hash = hash_hmac('sha1', pack('N*', 0) . pack('N*', $time + $i), base32_decode($secret), true);
        $offset = ord($hash[19]) & 0xf;
        $otp = (
            ((ord($hash[$offset]) & 0x7f) << 24) |
            ((ord($hash[$offset + 1]) & 0xff) << 16) |
            ((ord($hash[$offset + 2]) & 0xff) << 8) |
            (ord($hash[$offset + 3]) & 0xff)
        ) % 1000000;
        
        if (sprintf('%06d', $otp) === $code) {
            return true;
        }
    }
    
    return false;
}

/**
 * Base32 decode (simplified)
 */
function base32_decode($input) {
    // Simplified base32 decode for 2FA
    // In production, use a proper base32 library
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $output = '';
    $v = 0;
    $vbits = 0;
    
    for ($i = 0; $i < strlen($input); $i++) {
        $value = strpos($alphabet, $input[$i]);
        if ($value === false) continue;
        
        $v = ($v << 5) | $value;
        $vbits += 5;
        
        while ($vbits >= 8) {
            $output .= chr(($v >> ($vbits - 8)) & 255);
            $vbits -= 8;
        }
    }
    
    return $output;
}

/**
 * Rate limiting
 */
function check_rate_limit($action, $limit = 5, $window = 300) {
    $key = $action . '_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $file = sys_get_temp_dir() . '/' . md5($key);
    
    $attempts = [];
    if (file_exists($file)) {
        $attempts = json_decode(file_get_contents($file), true) ?? [];
    }
    
    $now = time();
    $attempts = array_filter($attempts, function($time) use ($now, $window) {
        return ($now - $time) < $window;
    });
    
    if (count($attempts) >= $limit) {
        return false;
    }
    
    $attempts[] = $now;
    file_put_contents($file, json_encode($attempts));
    
    return true;
}

/**
 * Validate file upload
 */
function validate_file_upload($file, $allowed_types = ['jpg', 'jpeg', 'png', 'pdf'], $max_size = 5242880) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error'];
    }
    
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'File too large'];
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed_types)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }
    
    return ['success' => true, 'extension' => $extension];
}
?>
