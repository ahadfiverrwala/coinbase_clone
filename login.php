<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_POST) {
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, email, password_hash, first_name, last_name, is_verified, two_factor_enabled, two_factor_secret FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                if (!$user['is_verified']) {
                    $error = 'Please verify your email address before logging in.';
                } else {
                    // Check if 2FA is enabled
                    if ($user['two_factor_enabled']) {
                        $_SESSION['temp_user_id'] = $user['id'];
                        header('Location: verify-2fa.php');
                        exit();
                    } else {
                        // Login successful
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                        
                        // Create session record
                        create_user_session($user['id'], $remember);
                        
                        // Log login activity
                        log_user_activity($user['id'], 'login', 'User logged in successfully');
                        
                        header('Location: dashboard.php');
                        exit();
                    }
                }
            } else {
                $error = 'Invalid email or password.';
                
                // Log failed login attempt
                if ($user) {
                    log_user_activity($user['id'], 'login_failed', 'Failed login attempt');
                }
            }
        } catch (PDOException $e) {
            $error = 'An error occurred. Please try again.';
            error_log('Login error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - CoinbaseClone</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <i class="fas fa-coins"></i>
                    <span>CoinbaseClone</span>
                </div>
                <h1>Welcome back</h1>
                <p>Sign in to your account to continue trading</p>
            </div>
            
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
            
            <form class="auth-form" method="POST" action="">
                <div class="form-group">
                    <label for="email" class="form-label">
                        <i class="fas fa-envelope"></i>
                        Email Address
                    </label>
                    <input type="email" id="email" name="email" class="form-input" 
                           placeholder="Enter your email" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock"></i>
                        Password
                    </label>
                    <div class="password-input-container">
                        <input type="password" id="password" name="password" class="form-input" 
                               placeholder="Enter your password" required>
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-group form-options">
                    <label class="checkbox-label">
                        <input type="checkbox" name="remember" id="remember">
                        <span class="checkmark"></span>
                        Remember me
                    </label>
                    <a href="forgot-password.php" class="forgot-link">Forgot password?</a>
                </div>
                
                <button type="submit" class="btn btn-primary btn-large w-full">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign In
                </button>
            </form>
            
            <div class="auth-divider">
                <span>or</span>
            </div>
            
            <div class="social-login">
                <button type="button" class="btn btn-secondary social-btn">
                    <i class="fab fa-google"></i>
                    Continue with Google
                </button>
                <button type="button" class="btn btn-secondary social-btn">
                    <i class="fab fa-apple"></i>
                    Continue with Apple
                </button>
            </div>
            
            <div class="auth-footer">
                <p>Don't have an account? <a href="register.php" class="auth-link">Sign up</a></p>
                <p><a href="index.php" class="auth-link">Back to Home</a></p>
            </div>
        </div>
        
        <div class="auth-sidebar">
            <div class="auth-sidebar-content">
                <h2>Start trading today</h2>
                <ul class="feature-list">
                    <li>
                        <i class="fas fa-shield-alt"></i>
                        <span>Bank-level security</span>
                    </li>
                    <li>
                        <i class="fas fa-chart-line"></i>
                        <span>Professional trading tools</span>
                    </li>
                    <li>
                        <i class="fas fa-mobile-alt"></i>
                        <span>Mobile-first design</span>
                    </li>
                    <li>
                        <i class="fas fa-users"></i>
                        <span>24/7 customer support</span>
                    </li>
                </ul>
                
                <div class="crypto-preview">
                    <div class="crypto-item">
                        <img src="https://assets.coingecko.com/coins/images/1/large/bitcoin.png" alt="Bitcoin">
                        <div class="crypto-info">
                            <span class="crypto-name">Bitcoin</span>
                            <span class="crypto-price">$45,234.56</span>
                        </div>
                        <span class="crypto-change positive">+2.34%</span>
                    </div>
                    <div class="crypto-item">
                        <img src="https://assets.coingecko.com/coins/images/279/large/ethereum.png" alt="Ethereum">
                        <div class="crypto-info">
                            <span class="crypto-name">Ethereum</span>
                            <span class="crypto-price">$3,156.78</span>
                        </div>
                        <span class="crypto-change negative">-1.23%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="assets/js/auth.js"></script>
</body>
</html>
