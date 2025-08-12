<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoinbaseClone - Professional Cryptocurrency Exchange</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/homepage.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <i class="fas fa-coins"></i>
                <span>CoinbaseClone</span>
            </div>
            <div class="nav-menu">
                <a href="#" class="nav-link">Prices</a>
                <a href="#" class="nav-link">Trade</a>
                <a href="#" class="nav-link">Earn</a>
                <a href="#" class="nav-link">NFTs</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="dashboard.php" class="nav-link">Dashboard</a>
                    <a href="logout.php" class="nav-link">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="nav-link login-btn">Sign In</a>
                    <a href="register.php" class="nav-link register-btn">Get Started</a>
                <?php endif; ?>
            </div>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-container">
            <div class="hero-content">
                <h1>Buy & sell crypto on the world's leading platform</h1>
                <p>Join millions of users who trust CoinbaseClone for secure, reliable cryptocurrency trading</p>
                <div class="hero-buttons">
                    <a href="register.php" class="btn btn-primary">Get Started</a>
                    <a href="#learn-more" class="btn btn-secondary">Learn More</a>
                </div>
            </div>
            <div class="hero-image">
                <div class="crypto-chart">
                    <canvas id="heroChart"></canvas>
                </div>
            </div>
        </div>
    </section>

    <!-- Market Overview -->
    <section class="market-overview">
        <div class="container">
            <h2>Today's cryptocurrency prices</h2>
            <div class="market-controls">
                <button class="market-btn active" data-filter="all">All</button>
                <button class="market-btn" data-filter="gainer">Top Gainers</button>
                <button class="market-btn" data-filter="loser">Top Losers</button>
                <button class="market-btn" data-filter="volume">Highest Volume</button>
            </div>
            <div class="market-table-container">
                <table class="market-table" id="marketTable">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Price</th>
                            <th>24h Change</th>
                            <th>Market Cap</th>
                            <th>Volume (24h)</th>
                            <th>Chart (7d)</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="marketTableBody">
                        <!-- Market data will be loaded here -->
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h2>Why choose CoinbaseClone?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Secure & Trusted</h3>
                    <p>Industry-leading security with 98% of funds stored offline in cold storage</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h3>Advanced Trading</h3>
                    <p>Professional trading tools with real-time charts and market analysis</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h3>Mobile First</h3>
                    <p>Trade on the go with our responsive mobile-optimized platform</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>24/7 Support</h3>
                    <p>Get help when you need it with our round-the-clock customer support</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <h3 id="totalUsers">0</h3>
                    <p>Verified Users</p>
                </div>
                <div class="stat-item">
                    <h3 id="totalVolume">$0</h3>
                    <p>Trading Volume</p>
                </div>
                <div class="stat-item">
                    <h3 id="totalAssets">0</h3>
                    <p>Supported Assets</p>
                </div>
                <div class="stat-item">
                    <h3 id="totalCountries">0</h3>
                    <p>Countries Supported</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>Company</h4>
                    <ul>
                        <li><a href="#">About</a></li>
                        <li><a href="#">Careers</a></li>
                        <li><a href="#">Press</a></li>
                        <li><a href="#">Legal</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Learn</h4>
                    <ul>
                        <li><a href="#">Browse crypto</a></li>
                        <li><a href="#">Crypto basics</a></li>
                        <li><a href="#">Tips & tutorials</a></li>
                        <li><a href="#">Market updates</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Individuals</h4>
                    <ul>
                        <li><a href="#">Buy & sell</a></li>
                        <li><a href="#">Earn rewards</a></li>
                        <li><a href="#">Mobile app</a></li>
                        <li><a href="#">Card</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="#">Help center</a></li>
                        <li><a href="#">Contact us</a></li>
                        <li><a href="#">Create account</a></li>
                        <li><a href="#">ID verification</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 CoinbaseClone. All rights reserved.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-facebook"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin"></i></a>
                </div>
            </div>
        </div>
    </footer>

    <script src="assets/js/homepage.js"></script>
    <script src="assets/js/market.js"></script>
</body>
</html>
