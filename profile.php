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

$error = '';
$success = '';

// Handle profile update
if ($_POST && verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $first_name = sanitize_input($_POST['first_name'] ?? '');
    $last_name = sanitize_input($_POST['last_name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $phone = sanitize_input($_POST['phone'] ?? '');
    $date_of_birth = $_POST['date_of_birth'] ?? '';
    $country = sanitize_input($_POST['country'] ?? '');
    $bio = sanitize_input($_POST['bio'] ?? '');
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            // Check if email is taken by another user
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user['id']]);
            
            if ($stmt->fetch()) {
                $error = 'This email is already in use by another account.';
            } else {
                // Handle profile picture upload
                $profile_picture = $user['profile_picture'] ?? null;
                if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                    $upload_result = validate_file_upload($_FILES['profile_picture'], ['jpg', 'jpeg', 'png'], 2097152); // 2MB max
                    
                    if ($upload_result['success']) {
                        $upload_dir = 'uploads/profiles/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        $filename = 'profile_' . $user['id'] . '_' . time() . '.' . $upload_result['extension'];
                        $upload_path = $upload_dir . $filename;
                        
                        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                            // Delete old profile picture
                            if ($user['profile_picture'] && file_exists($user['profile_picture'])) {
                                unlink($user['profile_picture']);
                            }
                            $profile_picture = $upload_path;
                        } else {
                            $error = 'Failed to upload profile picture.';
                        }
                    } else {
                        $error = $upload_result['message'];
                    }
                }
                
                if (!$error) {
                    // Update user profile
                    $stmt = $pdo->prepare("
                        UPDATE users SET 
                            first_name = ?, 
                            last_name = ?, 
                            email = ?, 
                            phone = ?, 
                            date_of_birth = ?, 
                            country = ?,
                            bio = ?,
                            profile_picture = ?,
                            updated_at = NOW()
                        WHERE id = ?
                    ");
                    
                    $dob = $date_of_birth ? $date_of_birth : null;
                    
                    if ($stmt->execute([$first_name, $last_name, $email, $phone, $dob, $country, $bio, $profile_picture, $user['id']])) {
                        // Log activity
                        log_user_activity($user['id'], 'profile_update', 'User updated profile information');
                        
                        $success = 'Profile updated successfully!';
                        
                        // Refresh user data
                        $user = get_logged_in_user();
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    } else {
                        $error = 'Failed to update profile. Please try again.';
                    }
                }
            }
        } catch (PDOException $e) {
            $error = 'An error occurred. Please try again.';
            error_log('Profile update error: ' . $e->getMessage());
        }
    }
}

// Add bio column if it doesn't exist
try {
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS bio TEXT");
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS profile_picture VARCHAR(255)");
} catch (PDOException $e) {
    // Column might already exist
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - CoinbaseClone</title>
    <meta name="csrf-token" content="<?php echo generate_csrf_token(); ?>">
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
            <a href="transactions.php" class="nav-item">
                <i class="fas fa-history"></i>
                <span>Transactions</span>
            </a>
            <a href="profile.php" class="nav-item active">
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
                    <?php if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])): ?>
                        <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile">
                    <?php else: ?>
                        <i class="fas fa-user"></i>
                    <?php endif; ?>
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
                <h1>Profile Settings</h1>
            </div>
            
            <div class="top-bar-right">
                <div class="profile-actions">
                    <a href="security.php" class="btn btn-secondary btn-small">
                        <i class="fas fa-shield-alt"></i>
                        Security
                    </a>
                    <a href="dashboard.php" class="btn btn-primary btn-small">
                        <i class="fas fa-arrow-left"></i>
                        Dashboard
                    </a>
                </div>
            </div>
        </header>
        
        <!-- Profile Content -->
        <div class="page-content">
            <div class="profile-container">
                <!-- Profile Header -->
                <div class="profile-banner-modern">
                    <div class="profile-avatar-container">
                        <div class="profile-avatar-xl">
                            <?php if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])): ?>
                                <img src="<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture" id="profilePreview">
                            <?php else: ?>
                                <i class="fas fa-user" id="profileIcon" style="font-size: 3rem;"></i>
                            <?php endif; ?>
                            <div class="avatar-overlay">
                                <i class="fas fa-camera"></i>
                            </div>
                        </div>
                        
                        <div class="profile-info-center">
                            <h2 class="profile-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h2>
                            <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
                            
                            <div class="profile-badges">
                                <span class="badge-modern <?php echo $user['is_verified'] ? 'verified' : ''; ?>">
                                    <i class="fas fa-<?php echo $user['is_verified'] ? 'check-circle' : 'clock'; ?>"></i>
                                    <?php echo $user['is_verified'] ? 'Verified Account' : 'Unverified'; ?>
                                </span>
                                <span class="badge-modern">
                                    <i class="fas fa-calendar"></i>
                                    Joined <?php echo date('M Y', strtotime($user['created_at'])); ?>
                                </span>
                                <?php if ($user['two_factor_enabled']): ?>
                                    <span class="badge-modern verified">
                                        <i class="fas fa-shield-alt"></i>
                                        2FA Enabled
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Form -->
                <?php if ($error): ?>
                    <div class="alert alert-danger" style="margin: 2rem; padding: 1rem; background: rgba(255, 118, 117, 0.1); border: 1px solid #ff7675; border-radius: 12px; color: #e74c3c;">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success" style="margin: 2rem; padding: 1rem; background: rgba(0, 212, 170, 0.1); border: 1px solid #00d4aa; border-radius: 12px; color: #00b894;">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                
                <form class="profile-form" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                    
                    <!-- Personal Information -->
                    <div class="form-section-modern">
                        <h3 style="display: flex; align-items: center; gap: 0.75rem; color: #2c3e50; margin-bottom: 2rem; font-size: 1.3rem;">
                            <i class="fas fa-user" style="color: #667eea;"></i>
                            Personal Information
                        </h3>
                            
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                            <div class="form-group-modern">
                                <label for="profile_picture" class="form-label-modern">Profile Picture</label>
                                <div class="file-upload-container">
                                    <input type="file" id="profile_picture" name="profile_picture" accept="image/*" class="file-input">
                                    <label for="profile_picture" class="file-upload-label">
                                        <i class="fas fa-upload"></i>
                                        Choose Picture
                                    </label>
                                    <span class="file-upload-info">Max size: 2MB. Formats: JPG, PNG</span>
                                </div>
                            </div>
                            
                            <div class="form-group-modern">
                                <label for="first_name" class="form-label-modern">First Name *</label>
                                <input type="text" id="first_name" name="first_name" class="form-input-modern" 
                                       value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            </div>
                            
                            <div class="form-group-modern">
                                <label for="last_name" class="form-label-modern">Last Name *</label>
                                <input type="text" id="last_name" name="last_name" class="form-input-modern" 
                                       value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                            </div>
                            
                            <div class="form-group-modern">
                                <label for="email" class="form-label-modern">Email Address *</label>
                                <input type="email" id="email" name="email" class="form-input-modern" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            
                            <div class="form-group-modern">
                                <label for="phone" class="form-label-modern">Phone Number</label>
                                <input type="tel" id="phone" name="phone" class="form-input-modern" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                       placeholder="+1 (555) 123-4567">
                            </div>
                            
                            <div class="form-group-modern">
                                <label for="date_of_birth" class="form-label-modern">Date of Birth</label>
                                <input type="date" id="date_of_birth" name="date_of_birth" class="form-input-modern" 
                                       value="<?php echo htmlspecialchars($user['date_of_birth'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group-modern">
                                <label for="country" class="form-label-modern">Country</label>
                                <select id="country" name="country" class="form-input-modern">
                                    <option value="">Select Country</option>
                                    <option value="US" <?php echo ($user['country'] ?? '') === 'US' ? 'selected' : ''; ?>>United States</option>
                                    <option value="CA" <?php echo ($user['country'] ?? '') === 'CA' ? 'selected' : ''; ?>>Canada</option>
                                    <option value="UK" <?php echo ($user['country'] ?? '') === 'UK' ? 'selected' : ''; ?>>United Kingdom</option>
                                    <option value="IN" <?php echo ($user['country'] ?? '') === 'IN' ? 'selected' : ''; ?>>India</option>
                                    <option value="AU" <?php echo ($user['country'] ?? '') === 'AU' ? 'selected' : ''; ?>>Australia</option>
                                    <option value="DE" <?php echo ($user['country'] ?? '') === 'DE' ? 'selected' : ''; ?>>Germany</option>
                                    <option value="FR" <?php echo ($user['country'] ?? '') === 'FR' ? 'selected' : ''; ?>>France</option>
                                    <option value="JP" <?php echo ($user['country'] ?? '') === 'JP' ? 'selected' : ''; ?>>Japan</option>
                                    <option value="OTHER" <?php echo ($user['country'] ?? '') === 'OTHER' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                            
                            <div class="form-group-modern" style="grid-column: 1 / -1;">
                                <label for="bio" class="form-label-modern">Bio</label>
                                <textarea id="bio" name="bio" class="form-input-modern" rows="4" 
                                          placeholder="Tell us about yourself..." style="resize: vertical; min-height: 100px;"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                                <div class="char-counter" style="text-align: right; font-size: 0.875rem; color: #666; margin-top: 0.25rem;">
                                    <span id="bioCounter">0</span>/500 characters
                                </div>
                            </div>
                        </div>
                    </div>
                        
                        <!-- Account Statistics -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-chart-bar"></i>
                                Account Statistics
                            </h3>
                            
                            <div class="stats-grid">
                                <div class="stat-item">
                                    <i class="fas fa-calendar-alt"></i>
                                    <div class="stat-details">
                                        <span class="stat-label">Member Since</span>
                                        <span class="stat-value"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></span>
                                    </div>
                                </div>
                                
                                <div class="stat-item">
                                    <i class="fas fa-shield-alt"></i>
                                    <div class="stat-details">
                                        <span class="stat-label">Account Status</span>
                                        <span class="stat-value <?php echo $user['is_verified'] ? 'verified' : 'unverified'; ?>">
                                            <?php echo $user['is_verified'] ? 'Verified' : 'Unverified'; ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="stat-item">
                                    <i class="fas fa-key"></i>
                                    <div class="stat-details">
                                        <span class="stat-label">2FA Status</span>
                                        <span class="stat-value <?php echo $user['two_factor_enabled'] ? 'enabled' : 'disabled'; ?>">
                                            <?php echo $user['two_factor_enabled'] ? 'Enabled' : 'Disabled'; ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="stat-item">
                                    <i class="fas fa-clock"></i>
                                    <div class="stat-details">
                                        <span class="stat-label">Last Updated</span>
                                        <span class="stat-value"><?php echo date('M j, Y', strtotime($user['updated_at'])); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                    <!-- Form Actions -->
                    <div style="display: flex; gap: 1rem; justify-content: center; padding: 2rem; border-top: 2px solid #ecf0f1; margin-top: 2rem;">
                        <button type="button" class="btn-cta" onclick="resetForm()" style="background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);">
                            <i class="fas fa-undo"></i>
                            Reset Changes
                        </button>
                        <button type="submit" class="btn-cta">
                            <i class="fas fa-save"></i>
                            Save Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
    
    <script>
        // Profile picture preview
        document.getElementById('profile_picture').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('profilePreview');
                    const icon = document.getElementById('profileIcon');
                    
                    if (preview) {
                        preview.src = e.target.result;
                    } else {
                        // Create new img element
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.alt = 'Profile Picture';
                        img.id = 'profilePreview';
                        
                        const avatar = document.querySelector('.profile-avatar-large');
                        if (icon) icon.style.display = 'none';
                        avatar.insertBefore(img, avatar.firstChild);
                    }
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Bio character counter
        const bioTextarea = document.getElementById('bio');
        const bioCounter = document.getElementById('bioCounter');
        
        function updateBioCounter() {
            const length = bioTextarea.value.length;
            bioCounter.textContent = length;
            
            if (length > 500) {
                bioCounter.style.color = '#ff4757';
                bioTextarea.style.borderColor = '#ff4757';
            } else {
                bioCounter.style.color = '#666';
                bioTextarea.style.borderColor = '';
            }
        }
        
        bioTextarea.addEventListener('input', updateBioCounter);
        updateBioCounter(); // Initial count
        
        // Form validation
        document.querySelector('.profile-form').addEventListener('submit', function(e) {
            const bio = document.getElementById('bio').value;
            if (bio.length > 500) {
                e.preventDefault();
                alert('Bio must be 500 characters or less.');
                return false;
            }
        });
        
        // Reset form
        function resetForm() {
            if (confirm('Are you sure you want to reset all changes?')) {
                document.querySelector('.profile-form').reset();
                updateBioCounter();
                
                // Reset profile picture preview
                const preview = document.getElementById('profilePreview');
                const icon = document.getElementById('profileIcon');
                if (preview && icon) {
                    preview.style.display = 'none';
                    icon.style.display = 'block';
                }
            }
        }
        
        // Phone number formatting
        document.getElementById('phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 10) {
                value = value.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
            }
            e.target.value = value;
        });
    </script>
    
    <script src="assets/js/dashboard.js"></script>
</body>
</html>
