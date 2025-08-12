<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/database.php';
require_once 'includes/functions.php';

// Log logout activity if user is logged in
if (isset($_SESSION['user_id'])) {
    log_user_activity($_SESSION['user_id'], 'logout', 'User logged out');
    
    // Clean up session records
    try {
        $stmt = $pdo->prepare("DELETE FROM user_sessions WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } catch (PDOException $e) {
        error_log('Error cleaning up sessions: ' . $e->getMessage());
    }
}

// Clear remember me cookie
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/', '', true, true);
}

// Destroy session
session_destroy();

// Redirect to homepage
header('Location: index.php?logged_out=1');
exit();
?>
