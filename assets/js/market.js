// Market data functionality
class MarketData {
    constructor() {
        this.cryptoData = [];
        this.charts = new Map();
        this.updateInterval = null;
        this.init();
    }
    
    init() {
        this.loadMarketData();
        this.initMarketControls();
        this.startAutoUpdate();
    }
    
    // Load cryptocurrency market data
    async loadMarketData() {
        try {
            // Show loading state
            const tableBody = document.getElementById('marketTableBody');
            if (tableBody) {
                utils.showLoading(tableBody);
            }
            
            // Simulate API call - in production, this would call a real API
            const mockData = this.generateMockData();
            this.cryptoData = mockData;
            
            // Render the market table
            this.renderMarketTable();
            
        } catch (error) {
            console.error('Error loading market data:', error);
            utils.showToast('Error loading market data', 'error');
        }
    }
    
    // Generate mock cryptocurrency data
    generateMockData() {
        const cryptos = [
            { symbol: 'BTC', name: 'Bitcoin', icon: 'https://assets.coingecko.com/coins/images/1/large/bitcoin.png' },
            { symbol: 'ETH', name: 'Ethereum', icon: 'https://assets.coingecko.com/coins/images/279/large/ethereum.png' },
            { symbol: 'BNB', name: 'Binance Coin', icon: 'https://assets.coingecko.com/coins/images/825/large/bnb-icon2_2x.png' },
            { symbol: 'ADA', name: 'Cardano', icon: 'https://assets.coingecko.com/coins/images/975/large/cardano.png' },
            { symbol: 'DOGE', name: 'Dogecoin', icon: 'https://assets.coingecko.com/coins/images/5/large/dogecoin.png' },
            { symbol: 'XRP', name: 'XRP', icon: 'https://assets.coingecko.com/coins/images/44/large/xrp-symbol-white-128.png' },
            { symbol: 'DOT', name: 'Polkadot', icon: 'https://assets.coingecko.com/coins/images/12171/large/polkadot.png' },
            { symbol: 'LTC', name: 'Litecoin', icon: 'https://assets.coingecko.com/coins/images/2/large/litecoin.png' },
            { symbol: 'LINK', name: 'Chainlink', icon: 'https://assets.coingecko.com/coins/images/877/large/chainlink-new-logo.png' },
            { symbol: 'BCH', name: 'Bitcoin Cash', icon: 'https://assets.coingecko.com/coins/images/780/large/bitcoin-cash-circle.png' }
        ];
        
        return cryptos.map((crypto, index) => {
            const basePrice = [45000, 3200, 310, 0.85, 0.08, 0.65, 28, 145, 15, 320][index];
            const change = (Math.random() - 0.5) * 20;
            const price = basePrice * (1 + change / 100);
            const marketCap = price * (Math.random() * 1000000000 + 100000000);
            const volume = marketCap * (Math.random() * 0.3 + 0.05);
            
            return {
                ...crypto,
                price: price,
                change24h: change,
                marketCap: marketCap,
                volume24h: volume,
                sparklineData: this.generateSparklineData(),
                rank: index + 1
            };
        });
    }
    
    // Generate sparkline chart data
    generateSparklineData() {
        const data = [];
        let value = 100;
        for (let i = 0; i < 7; i++) {
            value += (Math.random() - 0.5) * 10;
            data.push(value);
        }
        return data;
    }
    
    // Render the market table
    renderMarketTable(filter = 'all') {
        const tableBody = document.getElementById('marketTableBody');
        if (!tableBody) return;
        
        let filteredData = [...this.cryptoData];
        
        // Apply filters
        switch (filter) {
            case 'gainer':
                filteredData = filteredData.filter(crypto => crypto.change24h > 0)
                    .sort((a, b) => b.change24h - a.change24h);
                break;
            case 'loser':
                filteredData = filteredData.filter(crypto => crypto.change24h < 0)
                    .sort((a, b) => a.change24h - b.change24h);
                break;
            case 'volume':
                filteredData = filteredData.sort((a, b) => b.volume24h - a.volume24h);
                break;
            default:
                filteredData = filteredData.sort((a, b) => a.rank - b.rank);
        }
        
        tableBody.innerHTML = filteredData.map(crypto => this.createTableRow(crypto)).join('');
        
        // Initialize mini charts
        this.initMiniCharts(filteredData);
    }
    
    // Create a table row for cryptocurrency
    createTableRow(crypto) {
        const changeClass = crypto.change24h >= 0 ? 'positive' : 'negative';
        const changeIcon = crypto.change24h >= 0 ? '▲' : '▼';
        
        return `
            <tr data-crypto="${crypto.symbol}">
                <td>
                    <div class="crypto-name">
                        <img src="${crypto.icon}" alt="${crypto.name}" class="crypto-icon">
                        <div>
                            <div class="crypto-symbol">${crypto.symbol}</div>
                            <div class="crypto-fullname">${crypto.name}</div>
                        </div>
                    </div>
                </td>
                <td>
                    <strong>${utils.formatCurrency(crypto.price)}</strong>
                </td>
                <td>
                    <span class="price-change ${changeClass}">
                        ${changeIcon} ${utils.formatPercentage(Math.abs(crypto.change24h))}
                    </span>
                </td>
                <td>${this.formatMarketCap(crypto.marketCap)}</td>
                <td>${this.formatVolume(crypto.volume24h)}</td>
                <td>
                    <canvas class="mini-chart" id="chart-${crypto.symbol}" width="80" height="40"></canvas>
                </td>
                <td>
                    <button class="btn btn-primary btn-small trade-btn" onclick="window.location.href='trade.php?symbol=${crypto.symbol}'">
                        Trade
                    </button>
                </td>
            </tr>
        `;
    }
    
    // Initialize mini charts for cryptocurrencies
    initMiniCharts(cryptoData) {
        cryptoData.forEach(crypto => {
            const canvas = document.getElementById(`chart-${crypto.symbol}`);
            if (canvas) {
                const ctx = canvas.getContext('2d');
                const isPositive = crypto.change24h >= 0;
                
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: crypto.sparklineData.map(() => ''),
                        datasets: [{
                            data: crypto.sparklineData,
                            borderColor: isPositive ? '#00ff88' : '#ff4757',
                            backgroundColor: isPositive ? 'rgba(0, 255, 136, 0.1)' : 'rgba(255, 71, 87, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 0
                        }]
                    },
                    options: {
                        responsive: false,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: { enabled: false }
                        },
                        scales: {
                            x: { display: false },
                            y: { display: false }
                        },
                        animation: { duration: 0 }
                    }
                });
            }
        });
    }
    
    // Initialize market control buttons
    initMarketControls() {
        const marketButtons = document.querySelectorAll('.market-btn');
        marketButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                // Remove active class from all buttons
                marketButtons.forEach(b => b.classList.remove('active'));
                // Add active class to clicked button
                btn.classList.add('active');
                
                // Get filter type and render table
                const filter = btn.dataset.filter;
                this.renderMarketTable(filter);
            });
        });
    }
    
    // Start auto-update for market data
    startAutoUpdate() {
        this.updateInterval = setInterval(() => {
            this.updatePrices();
        }, 10000); // Update every 10 seconds
    }
    
    // Update cryptocurrency prices
    updatePrices() {
        this.cryptoData.forEach(crypto => {
            // Simulate price change
            const change = (Math.random() - 0.5) * 2; // ±1% change
            crypto.price *= (1 + change / 100);
            crypto.change24h += (Math.random() - 0.5) * 0.5;
            
            // Update sparkline data
            crypto.sparklineData.shift();
            crypto.sparklineData.push(crypto.sparklineData[crypto.sparklineData.length - 1] + (Math.random() - 0.5) * 5);
        });
        
        // Re-render the table with current filter
        const activeFilter = document.querySelector('.market-btn.active');
        const filter = activeFilter ? activeFilter.dataset.filter : 'all';
        this.renderMarketTable(filter);
    }
    
    // Format market cap
    formatMarketCap(value) {
        if (value >= 1e12) return `$${(value / 1e12).toFixed(2)}T`;
        if (value >= 1e9) return `$${(value / 1e9).toFixed(2)}B`;
        if (value >= 1e6) return `$${(value / 1e6).toFixed(2)}M`;
        return `$${value.toFixed(2)}`;
    }
    
    // Format volume
    formatVolume(value) {
        if (value >= 1e9) return `$${(value / 1e9).toFixed(2)}B`;
        if (value >= 1e6) return `$${(value / 1e6).toFixed(2)}M`;
        if (value >= 1e3) return `$${(value / 1e3).toFixed(2)}K`;
        return `$${value.toFixed(2)}`;
    }
    
    // Stop auto-update
    stopAutoUpdate() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
            this.updateInterval = null;
        }
    }
    
    // Get cryptocurrency data by symbol
    getCryptoData(symbol) {
        return this.cryptoData.find(crypto => crypto.symbol === symbol);
    }
    
    // Search cryptocurrencies
    searchCrypto(query) {
        const lowercaseQuery = query.toLowerCase();
        return this.cryptoData.filter(crypto => 
            crypto.symbol.toLowerCase().includes(lowercaseQuery) ||
            crypto.name.toLowerCase().includes(lowercaseQuery)
        );
    }
}

// Initialize market data when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('marketTable')) {
        window.marketData = new MarketData();
    }
});

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (window.marketData) {
        window.marketData.stopAutoUpdate();
    }
});
