// Dashboard JavaScript functionality
document.addEventListener('DOMContentLoaded', function() {
    // Initialize dashboard components
    initSidebar();
    initTopBar();
    initPortfolioChart();
    initNotifications();
    initUserMenu();
    initTradeModal();
    initDashboardMarket();
    
    // Load dashboard data
    loadDashboardData();
});

// Sidebar functionality
function initSidebar() {
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            
            // Save state to localStorage
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        });
        
        // Restore sidebar state
        const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        if (isCollapsed) {
            sidebar.classList.add('collapsed');
        }
    }
    
    // Mobile sidebar toggle
    const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', function() {
            sidebar.classList.toggle('open');
        });
    }
    
    // Close sidebar on mobile when clicking outside
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(e.target) && !e.target.closest('.sidebar-toggle')) {
                sidebar.classList.remove('open');
            }
        }
    });
}

// Top bar functionality
function initTopBar() {
    // Search functionality
    const searchInput = document.querySelector('.search-box input');
    if (searchInput) {
        searchInput.addEventListener('input', utils.debounce(function(e) {
            const query = e.target.value.trim();
            if (query.length > 2) {
                searchCryptocurrencies(query);
            }
        }, 300));
    }
}

// Portfolio chart
function initPortfolioChart() {
    const ctx = document.getElementById('portfolioChart');
    if (!ctx) return;
    
    // Generate sample portfolio data
    const generatePortfolioData = () => {
        const data = [];
        const labels = [];
        let value = 10000;
        
        for (let i = 30; i >= 0; i--) {
            const date = new Date();
            date.setDate(date.getDate() - i);
            
            value += (Math.random() - 0.5) * 500;
            data.push(value);
            labels.push(date.toLocaleDateString());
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
                borderColor: '#FFD700',
                backgroundColor: 'rgba(255, 215, 0, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 0,
                pointHoverRadius: 6,
                pointHoverBackgroundColor: '#FFD700',
                pointHoverBorderColor: '#000000',
                pointHoverBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#FFD700',
                    bodyColor: '#ffffff',
                    borderColor: '#FFD700',
                    borderWidth: 1,
                    cornerRadius: 8,
                    displayColors: false,
                    callbacks: {
                        title: (context) => context[0].label,
                        label: (context) => `Portfolio: ${utils.formatCurrency(context.parsed.y)}`
                    }
                }
            },
            scales: {
                x: {
                    display: false,
                    grid: { display: false }
                },
                y: {
                    display: false,
                    grid: { display: false }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            },
            animation: {
                duration: 1000,
                easing: 'easeInOutQuart'
            }
        }
    });
}

// Notifications
function initNotifications() {
    const notificationBtn = document.querySelector('.notification-btn');
    const notifications = document.querySelector('.notifications');
    const markAllReadBtn = document.querySelector('.mark-all-read');
    
    if (notificationBtn && notifications) {
        notificationBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            notifications.classList.toggle('active');
        });
        
        // Close notifications when clicking outside
        document.addEventListener('click', function(e) {
            if (!notifications.contains(e.target)) {
                notifications.classList.remove('active');
            }
        });
    }
    
    if (markAllReadBtn) {
        markAllReadBtn.addEventListener('click', function() {
            markAllNotificationsRead();
        });
    }
}

// User menu
function initUserMenu() {
    const userMenuBtn = document.querySelector('.user-menu-btn');
    const userMenu = document.querySelector('.user-menu');
    
    if (userMenuBtn && userMenu) {
        userMenuBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            userMenu.classList.toggle('active');
        });
        
        // Close user menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!userMenu.contains(e.target)) {
                userMenu.classList.remove('active');
            }
        });
    }
}

// Trade modal
function initTradeModal() {
    const modal = document.getElementById('tradeModal');
    const form = document.getElementById('tradeForm');
    const amountInput = document.getElementById('tradeAmount');
    const totalInput = document.getElementById('tradeTotal');
    
    if (amountInput && totalInput) {
        amountInput.addEventListener('input', function() {
            calculateTradeTotal();
        });
        
        totalInput.addEventListener('input', function() {
            calculateTradeAmount();
        });
    }
    
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            submitTrade();
        });
    }
    
    // Close modal when clicking outside
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeTradeModal();
            }
        });
    }
}

// Dashboard market data
function initDashboardMarket() {
    const marketButtons = document.querySelectorAll('.market-btn');
    marketButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            marketButtons.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            const filter = this.dataset.filter;
            loadDashboardMarketData(filter);
        });
    });
    
    // Load initial market data
    loadDashboardMarketData('all');
}

// Load dashboard data
async function loadDashboardData() {
    try {
        // This would be replaced with actual API calls
        updateDashboardStats();
        updateRecentActivity();
        
    } catch (error) {
        console.error('Error loading dashboard data:', error);
        utils.showToast('Error loading dashboard data', 'error');
    }
}

// Update dashboard statistics
function updateDashboardStats() {
    // Simulate real-time updates
    const stats = {
        portfolioValue: 45234.56,
        portfolioChange: 2.34,
        totalWallets: 8,
        pendingTransactions: 2
    };
    
    // Update portfolio value (if elements exist)
    const portfolioValueEl = document.querySelector('.portfolio-balance h1');
    if (portfolioValueEl) {
        portfolioValueEl.textContent = utils.formatCurrency(stats.portfolioValue);
    }
    
    const portfolioChangeEl = document.querySelector('.balance-change');
    if (portfolioChangeEl) {
        portfolioChangeEl.className = `balance-change ${stats.portfolioChange >= 0 ? 'positive' : 'negative'}`;
        portfolioChangeEl.innerHTML = `
            <i class="fas fa-arrow-${stats.portfolioChange >= 0 ? 'up' : 'down'}"></i>
            ${stats.portfolioChange >= 0 ? '+' : ''}${stats.portfolioChange.toFixed(2)}% (24h)
        `;
    }
}

// Load dashboard market data
function loadDashboardMarketData(filter = 'all') {
    const tableBody = document.getElementById('dashboardMarketTableBody');
    if (!tableBody) return;
    
    // Show loading state
    utils.showLoading(tableBody);
    
    // Simulate API call delay
    setTimeout(() => {
        const mockData = generateDashboardMarketData(filter);
        renderDashboardMarketTable(mockData);
    }, 500);
}

// Generate dashboard market data
function generateDashboardMarketData(filter) {
    const cryptos = [
        { symbol: 'BTC', name: 'Bitcoin', price: 45234.56, change: 2.34 },
        { symbol: 'ETH', name: 'Ethereum', price: 3156.78, change: -1.23 },
        { symbol: 'BNB', name: 'Binance Coin', price: 312.45, change: 4.56 },
        { symbol: 'ADA', name: 'Cardano', price: 0.85, change: -3.21 },
        { symbol: 'DOGE', name: 'Dogecoin', price: 0.08, change: 8.90 }
    ];
    
    let filteredData = [...cryptos];
    
    switch (filter) {
        case 'gainer':
            filteredData = filteredData.filter(crypto => crypto.change > 0)
                .sort((a, b) => b.change - a.change);
            break;
        case 'loser':
            filteredData = filteredData.filter(crypto => crypto.change < 0)
                .sort((a, b) => a.change - b.change);
            break;
        default:
            break;
    }
    
    return filteredData;
}

// Render dashboard market table
function renderDashboardMarketTable(data) {
    const tableBody = document.getElementById('dashboardMarketTableBody');
    if (!tableBody) return;
    
    tableBody.innerHTML = data.map(crypto => `
        <tr>
            <td>
                <div class="crypto-info">
                    <strong>${crypto.symbol}</strong>
                    <span class="crypto-fullname">${crypto.name}</span>
                </div>
            </td>
            <td><strong>${utils.formatCurrency(crypto.price)}</strong></td>
            <td>
                <span class="price-change ${crypto.change >= 0 ? 'positive' : 'negative'}">
                    ${crypto.change >= 0 ? '▲' : '▼'} ${Math.abs(crypto.change).toFixed(2)}%
                </span>
            </td>
            <td>
                <div class="mini-chart" style="width: 60px; height: 30px; background: ${crypto.change >= 0 ? '#00ff88' : '#ff4757'}; opacity: 0.3; border-radius: 4px;"></div>
            </td>
            <td>
                <button class="btn btn-small btn-primary" onclick="openTradeModal('${crypto.symbol}', 'buy')">
                    Trade
                </button>
            </td>
        </tr>
    `).join('');
}

// Search cryptocurrencies
async function searchCryptocurrencies(query) {
    // This would call a real search API
    const results = [
        { symbol: 'BTC', name: 'Bitcoin', price: 45234.56 },
        { symbol: 'ETH', name: 'Ethereum', price: 3156.78 }
    ].filter(crypto => 
        crypto.symbol.toLowerCase().includes(query.toLowerCase()) ||
        crypto.name.toLowerCase().includes(query.toLowerCase())
    );
    
    // Show search results (implement dropdown)
    console.log('Search results:', results);
}

// Mark all notifications as read
async function markAllNotificationsRead() {
    try {
        // This would call the backend API
        const response = await fetch('/api/notifications/mark-all-read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content
            }
        });
        
        if (response.ok) {
            // Update UI
            document.querySelectorAll('.notification-item').forEach(item => {
                item.classList.add('read');
            });
            
            const badge = document.querySelector('.notification-badge');
            if (badge) {
                badge.style.display = 'none';
            }
            
            utils.showToast('All notifications marked as read', 'success');
        }
    } catch (error) {
        console.error('Error marking notifications as read:', error);
        utils.showToast('Error updating notifications', 'error');
    }
}

// Trade modal functions
function openTradeModal(symbol, action) {
    const modal = document.getElementById('tradeModal');
    const title = document.getElementById('tradeModalTitle');
    const symbolInput = document.getElementById('tradeSymbol');
    const actionInput = document.getElementById('tradeAction');
    const currencySpan = document.getElementById('tradeCurrency');
    const buttonText = document.getElementById('tradeButtonText');
    
    if (modal) {
        symbolInput.value = symbol;
        actionInput.value = action;
        currencySpan.textContent = symbol;
        title.textContent = `${action === 'buy' ? 'Buy' : 'Sell'} ${symbol}`;
        buttonText.textContent = action === 'buy' ? 'Buy' : 'Sell';
        
        modal.classList.add('active');
        
        // Load current price
        loadCurrentPrice(symbol);
    }
}

function closeTradeModal() {
    const modal = document.getElementById('tradeModal');
    if (modal) {
        modal.classList.remove('active');
        
        // Reset form
        document.getElementById('tradeForm').reset();
    }
}

// Load current price for trading
async function loadCurrentPrice(symbol) {
    try {
        // This would call a real price API
        const price = {
            'BTC': 45234.56,
            'ETH': 3156.78,
            'BNB': 312.45,
            'ADA': 0.85,
            'DOGE': 0.08
        }[symbol] || 0;
        
        const currentPriceEl = document.getElementById('currentPrice');
        if (currentPriceEl) {
            currentPriceEl.textContent = utils.formatCurrency(price);
        }
        
        // Store price for calculations
        window.currentCryptoPrice = price;
        
    } catch (error) {
        console.error('Error loading price:', error);
        utils.showToast('Error loading current price', 'error');
    }
}

// Calculate trade total
function calculateTradeTotal() {
    const amount = parseFloat(document.getElementById('tradeAmount').value) || 0;
    const price = window.currentCryptoPrice || 0;
    const total = amount * price;
    const fee = total * 0.005; // 0.5% fee
    const totalCost = total + fee;
    
    document.getElementById('tradeTotal').value = total.toFixed(2);
    document.getElementById('tradingFee').textContent = utils.formatCurrency(fee);
    document.getElementById('totalCost').textContent = utils.formatCurrency(totalCost);
}

// Calculate trade amount
function calculateTradeAmount() {
    const total = parseFloat(document.getElementById('tradeTotal').value) || 0;
    const price = window.currentCryptoPrice || 0;
    const amount = price > 0 ? total / price : 0;
    
    document.getElementById('tradeAmount').value = amount.toFixed(8);
    
    // Recalculate fees
    const fee = total * 0.005;
    const totalCost = total + fee;
    
    document.getElementById('tradingFee').textContent = utils.formatCurrency(fee);
    document.getElementById('totalCost').textContent = utils.formatCurrency(totalCost);
}

// Submit trade
async function submitTrade() {
    const form = document.getElementById('tradeForm');
    const formData = new FormData(form);
    
    try {
        // Show loading state
        form.classList.add('loading');
        
        // This would call the backend API
        const response = await fetch('/api/trade', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.content
            }
        });
        
        if (response.ok) {
            const result = await response.json();
            utils.showToast('Trade executed successfully', 'success');
            closeTradeModal();
            
            // Reload dashboard data
            loadDashboardData();
        } else {
            const error = await response.json();
            utils.showToast(error.message || 'Trade failed', 'error');
        }
        
    } catch (error) {
        console.error('Error submitting trade:', error);
        utils.showToast('Error processing trade', 'error');
    } finally {
        form.classList.remove('loading');
    }
}

// Real-time updates
function startRealTimeUpdates() {
    // Update dashboard data every 30 seconds
    setInterval(() => {
        updateDashboardStats();
        loadDashboardMarketData('all');
    }, 30000);
    
    // Update prices every 10 seconds
    setInterval(() => {
        updateCryptoPrices();
    }, 10000);
}

// Update crypto prices
function updateCryptoPrices() {
    // Simulate price updates
    const priceElements = document.querySelectorAll('[data-crypto-price]');
    priceElements.forEach(element => {
        const currentPrice = parseFloat(element.textContent.replace(/[^0-9.-]+/g, ''));
        const change = (Math.random() - 0.5) * currentPrice * 0.02; // ±1% change
        const newPrice = currentPrice + change;
        
        element.textContent = utils.formatCurrency(newPrice);
    });
}

// Update recent activity
function updateRecentActivity() {
    // This would load real transaction data
    console.log('Updating recent activity...');
}

// Initialize real-time updates
document.addEventListener('DOMContentLoaded', function() {
    startRealTimeUpdates();
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Escape key closes modals
    if (e.key === 'Escape') {
        closeTradeModal();
        document.querySelector('.notifications')?.classList.remove('active');
        document.querySelector('.user-menu')?.classList.remove('active');
    }
    
    // Ctrl/Cmd + K opens search
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        const searchInput = document.querySelector('.search-box input');
        if (searchInput) {
            searchInput.focus();
        }
    }
});
