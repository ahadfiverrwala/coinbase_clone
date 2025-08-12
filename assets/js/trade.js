// Trading page JavaScript functionality
document.addEventListener('DOMContentLoaded', function() {
    // Initialize trading components
    initTradingChart();
    initTradingForm();
    initOrderTypeToggle();
    initTimeframeButtons();
    initQuickAmountButtons();
    
    // Load initial data
    loadMarketData();
    
    // Start real-time updates
    startRealTimeUpdates();
});

// Trading chart
let tradingChart = null;

function initTradingChart() {
    const chartContainer = document.getElementById('tradingChart');
    if (!chartContainer) return;
    
    // Create lightweight chart
    tradingChart = LightweightCharts.createChart(chartContainer, {
        width: chartContainer.clientWidth,
        height: 400,
        layout: {
            backgroundColor: '#000000',
            textColor: '#ffffff',
        },
        grid: {
            vertLines: {
                color: '#2d2d2d',
            },
            horzLines: {
                color: '#2d2d2d',
            },
        },
        crosshair: {
            mode: LightweightCharts.CrosshairMode.Normal,
        },
        rightPriceScale: {
            borderColor: '#2d2d2d',
            textColor: '#ffffff',
        },
        timeScale: {
            borderColor: '#2d2d2d',
            textColor: '#ffffff',
        },
    });
    
    // Add candlestick series
    const candlestickSeries = tradingChart.addCandlestickSeries({
        upColor: '#00ff88',
        downColor: '#ff4757',
        borderDownColor: '#ff4757',
        borderUpColor: '#00ff88',
        wickDownColor: '#ff4757',
        wickUpColor: '#00ff88',
    });
    
    // Add volume series
    const volumeSeries = tradingChart.addHistogramSeries({
        color: '#FFD700',
        priceFormat: {
            type: 'volume',
        },
        priceScaleId: '',
        scaleMargins: {
            top: 0.8,
            bottom: 0,
        },
    });
    
    // Generate sample data
    const candleData = generateCandleData();
    const volumeData = generateVolumeData(candleData.length);
    
    candlestickSeries.setData(candleData);
    volumeSeries.setData(volumeData);
    
    // Store series for updates
    window.candlestickSeries = candlestickSeries;
    window.volumeSeries = volumeSeries;
    
    // Handle resize
    window.addEventListener('resize', () => {
        tradingChart.applyOptions({ width: chartContainer.clientWidth });
    });
}

// Generate sample candlestick data
function generateCandleData() {
    const data = [];
    const startPrice = window.currentPrice || 45000;
    let currentPrice = startPrice;
    const now = new Date();
    
    for (let i = 100; i >= 0; i--) {
        const time = new Date(now.getTime() - i * 24 * 60 * 60 * 1000);
        const open = currentPrice;
        const high = open + Math.random() * open * 0.05;
        const low = open - Math.random() * open * 0.05;
        const close = low + Math.random() * (high - low);
        
        data.push({
            time: time.getTime() / 1000,
            open: open,
            high: high,
            low: low,
            close: close,
        });
        
        currentPrice = close;
    }
    
    return data;
}

// Generate sample volume data
function generateVolumeData(length) {
    const data = [];
    const now = new Date();
    
    for (let i = length - 1; i >= 0; i--) {
        const time = new Date(now.getTime() - i * 24 * 60 * 60 * 1000);
        const volume = Math.random() * 100000 + 50000;
        
        data.push({
            time: time.getTime() / 1000,
            value: volume,
            color: Math.random() > 0.5 ? '#00ff88' : '#ff4757',
        });
    }
    
    return data;
}

// Trading form functionality
function initTradingForm() {
    const amountInput = document.getElementById('amountInput');
    const totalInput = document.getElementById('totalInput');
    const limitPriceInput = document.getElementById('limitPriceInput');
    
    if (amountInput) {
        amountInput.addEventListener('input', calculateTotal);
    }
    
    if (totalInput) {
        totalInput.addEventListener('input', calculateAmount);
    }
    
    if (limitPriceInput) {
        limitPriceInput.addEventListener('input', calculateTotal);
    }
    
    // Form submission
    const form = document.querySelector('.trading-form');
    if (form) {
        form.addEventListener('submit', handleTradeSubmission);
    }
}

// Order type toggle
function initOrderTypeToggle() {
    const orderTypeBtns = document.querySelectorAll('.order-type-btn');
    const limitPriceGroup = document.querySelector('.limit-price-group');
    const orderTypeInput = document.getElementById('orderTypeInput');
    
    orderTypeBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            // Remove active class from all buttons
            orderTypeBtns.forEach(b => b.classList.remove('active'));
            // Add active class to clicked button
            this.classList.add('active');
            
            const orderType = this.dataset.type;
            if (orderTypeInput) {
                orderTypeInput.value = orderType;
            }
            
            // Show/hide limit price input
            if (limitPriceGroup) {
                if (orderType === 'limit' || orderType === 'stop') {
                    limitPriceGroup.style.display = 'block';
                    document.getElementById('limitPriceInput').required = true;
                } else {
                    limitPriceGroup.style.display = 'none';
                    document.getElementById('limitPriceInput').required = false;
                }
            }
            
            // Update order summary
            updateOrderSummary();
        });
    });
}

// Timeframe buttons
function initTimeframeButtons() {
    const timeframeBtns = document.querySelectorAll('.timeframe-btn');
    
    timeframeBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            // Remove active class from all buttons
            timeframeBtns.forEach(b => b.classList.remove('active'));
            // Add active class to clicked button
            this.classList.add('active');
            
            const timeframe = this.dataset.timeframe;
            loadChartData(timeframe);
        });
    });
}

// Quick amount buttons
function initQuickAmountButtons() {
    const quickBtns = document.querySelectorAll('.quick-amount-btn');
    const amountInput = document.getElementById('amountInput');
    
    quickBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const percent = parseInt(this.dataset.percent);
            const maxAmount = window.userBalance || 0;
            const amount = (maxAmount * percent) / 100;
            
            if (amountInput) {
                amountInput.value = amount.toFixed(8);
                calculateTotal();
            }
        });
    });
}

// Calculate total from amount
function calculateTotal() {
    const amountInput = document.getElementById('amountInput');
    const totalInput = document.getElementById('totalInput');
    const limitPriceInput = document.getElementById('limitPriceInput');
    const orderTypeInput = document.getElementById('orderTypeInput');
    
    if (!amountInput || !totalInput) return;
    
    const amount = parseFloat(amountInput.value) || 0;
    const orderType = orderTypeInput ? orderTypeInput.value : 'market';
    
    let price = window.currentPrice || 0;
    if (orderType === 'limit' && limitPriceInput) {
        price = parseFloat(limitPriceInput.value) || price;
    }
    
    const total = amount * price;
    totalInput.value = total.toFixed(2);
    
    updateOrderSummary();
}

// Calculate amount from total
function calculateAmount() {
    const amountInput = document.getElementById('amountInput');
    const totalInput = document.getElementById('totalInput');
    const limitPriceInput = document.getElementById('limitPriceInput');
    const orderTypeInput = document.getElementById('orderTypeInput');
    
    if (!amountInput || !totalInput) return;
    
    const total = parseFloat(totalInput.value) || 0;
    const orderType = orderTypeInput ? orderTypeInput.value : 'market';
    
    let price = window.currentPrice || 0;
    if (orderType === 'limit' && limitPriceInput) {
        price = parseFloat(limitPriceInput.value) || price;
    }
    
    if (price > 0) {
        const amount = total / price;
        amountInput.value = amount.toFixed(8);
    }
    
    updateOrderSummary();
}

// Update order summary
function updateOrderSummary() {
    const amountInput = document.getElementById('amountInput');
    const orderTypeInput = document.getElementById('orderTypeInput');
    const limitPriceInput = document.getElementById('limitPriceInput');
    const tradeActionInput = document.getElementById('tradeActionInput');
    
    const amount = parseFloat(amountInput?.value) || 0;
    const orderType = orderTypeInput?.value || 'market';
    const action = tradeActionInput?.value || 'buy';
    
    let price = window.currentPrice || 0;
    if (orderType === 'limit' && limitPriceInput) {
        price = parseFloat(limitPriceInput.value) || price;
    }
    
    const total = amount * price;
    const fee = total * 0.005; // 0.5% trading fee
    const totalCost = action === 'buy' ? total + fee : total - fee;
    
    // Update summary elements
    const orderTypeSummary = document.getElementById('orderTypeSummary');
    const priceSummary = document.getElementById('priceSummary');
    const feeSummary = document.getElementById('feeSummary');
    const totalSummary = document.getElementById('totalSummary');
    const totalLabel = document.getElementById('totalLabel');
    
    if (orderTypeSummary) {
        orderTypeSummary.textContent = orderType.charAt(0).toUpperCase() + orderType.slice(1);
    }
    
    if (priceSummary) {
        priceSummary.textContent = utils.formatCurrency(price);
    }
    
    if (feeSummary) {
        feeSummary.textContent = utils.formatCurrency(fee);
    }
    
    if (totalSummary) {
        totalSummary.textContent = utils.formatCurrency(Math.abs(totalCost));
    }
    
    if (totalLabel) {
        totalLabel.textContent = action === 'buy' ? 'Total Cost:' : 'Total Received:';
    }
}

// Set trade action (buy/sell)
function setTradeAction(action) {
    const tradeActionInput = document.getElementById('tradeActionInput');
    const tradeButtonText = document.getElementById('tradeButtonText');
    const tradeSubmitBtn = document.getElementById('tradeSubmitBtn');
    const toggleBtns = document.querySelectorAll('.toggle-btn');
    
    // Update input value
    if (tradeActionInput) {
        tradeActionInput.value = action;
    }
    
    // Update button text
    if (tradeButtonText) {
        tradeButtonText.textContent = `${action === 'buy' ? 'Buy' : 'Sell'} ${window.selectedCrypto}`;
    }
    
    // Update button style
    if (tradeSubmitBtn) {
        tradeSubmitBtn.className = tradeSubmitBtn.className.replace(/\b(buy|sell)\b/g, '');
        tradeSubmitBtn.classList.add(action);
    }
    
    // Update toggle buttons
    toggleBtns.forEach(btn => {
        btn.classList.remove('active');
    });
    document.querySelector(`[onclick="setTradeAction('${action}')"]`)?.classList.add('active');
    
    // Update URL
    const url = new URL(window.location);
    url.searchParams.set('action', action);
    window.history.replaceState(null, '', url);
    
    updateOrderSummary();
}

// Change cryptocurrency
function changeCrypto(symbol) {
    const url = new URL(window.location);
    url.searchParams.set('symbol', symbol);
    window.location.href = url.toString();
}

// Load chart data for different timeframes
function loadChartData(timeframe) {
    if (!tradingChart || !window.candlestickSeries) return;
    
    // Generate new data based on timeframe
    let candleData, volumeData;
    
    switch (timeframe) {
        case '1D':
            candleData = generateHourlyData(24);
            break;
        case '7D':
            candleData = generateDailyData(7);
            break;
        case '1M':
            candleData = generateDailyData(30);
            break;
        case '3M':
            candleData = generateDailyData(90);
            break;
        case '1Y':
            candleData = generateWeeklyData(52);
            break;
        case 'ALL':
            candleData = generateMonthlyData(60);
            break;
        default:
            candleData = generateCandleData();
    }
    
    volumeData = generateVolumeData(candleData.length);
    
    window.candlestickSeries.setData(candleData);
    window.volumeSeries.setData(volumeData);
}

// Generate hourly data
function generateHourlyData(hours) {
    const data = [];
    const startPrice = window.currentPrice || 45000;
    let currentPrice = startPrice;
    const now = new Date();
    
    for (let i = hours; i >= 0; i--) {
        const time = new Date(now.getTime() - i * 60 * 60 * 1000);
        const open = currentPrice;
        const high = open + Math.random() * open * 0.02;
        const low = open - Math.random() * open * 0.02;
        const close = low + Math.random() * (high - low);
        
        data.push({
            time: time.getTime() / 1000,
            open: open,
            high: high,
            low: low,
            close: close,
        });
        
        currentPrice = close;
    }
    
    return data;
}

// Generate daily data
function generateDailyData(days) {
    const data = [];
    const startPrice = window.currentPrice || 45000;
    let currentPrice = startPrice;
    const now = new Date();
    
    for (let i = days; i >= 0; i--) {
        const time = new Date(now.getTime() - i * 24 * 60 * 60 * 1000);
        const open = currentPrice;
        const high = open + Math.random() * open * 0.05;
        const low = open - Math.random() * open * 0.05;
        const close = low + Math.random() * (high - low);
        
        data.push({
            time: time.getTime() / 1000,
            open: open,
            high: high,
            low: low,
            close: close,
        });
        
        currentPrice = close;
    }
    
    return data;
}

// Generate weekly data
function generateWeeklyData(weeks) {
    const data = [];
    const startPrice = window.currentPrice || 45000;
    let currentPrice = startPrice;
    const now = new Date();
    
    for (let i = weeks; i >= 0; i--) {
        const time = new Date(now.getTime() - i * 7 * 24 * 60 * 60 * 1000);
        const open = currentPrice;
        const high = open + Math.random() * open * 0.1;
        const low = open - Math.random() * open * 0.1;
        const close = low + Math.random() * (high - low);
        
        data.push({
            time: time.getTime() / 1000,
            open: open,
            high: high,
            low: low,
            close: close,
        });
        
        currentPrice = close;
    }
    
    return data;
}

// Generate monthly data
function generateMonthlyData(months) {
    const data = [];
    const startPrice = window.currentPrice || 45000;
    let currentPrice = startPrice;
    const now = new Date();
    
    for (let i = months; i >= 0; i--) {
        const time = new Date(now.getTime() - i * 30 * 24 * 60 * 60 * 1000);
        const open = currentPrice;
        const high = open + Math.random() * open * 0.2;
        const low = open - Math.random() * open * 0.2;
        const close = low + Math.random() * (high - low);
        
        data.push({
            time: time.getTime() / 1000,
            open: open,
            high: high,
            low: low,
            close: close,
        });
        
        currentPrice = close;
    }
    
    return data;
}

// Handle trade submission
async function handleTradeSubmission(e) {
    e.preventDefault();
    
    const form = e.target;
    const formData = new FormData(form);
    
    // Validation
    const amount = parseFloat(formData.get('amount'));
    const action = formData.get('action');
    
    if (amount <= 0) {
        utils.showToast('Please enter a valid amount', 'error');
        return;
    }
    
    if (action === 'sell' && amount > window.userBalance) {
        utils.showToast('Insufficient balance', 'error');
        return;
    }
    
    try {
        // Show loading state
        form.classList.add('loading');
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
        }
        
        // Simulate API call delay
        await new Promise(resolve => setTimeout(resolve, 2000));
        
        // In a real application, this would make an actual API call
        const success = Math.random() > 0.1; // 90% success rate for demo
        
        if (success) {
            utils.showToast('Trade executed successfully!', 'success');
            
            // Update balance (demo)
            if (action === 'buy') {
                window.userBalance += amount;
            } else {
                window.userBalance -= amount;
            }
            
            // Update UI
            updateBalanceDisplay();
            
            // Reset form
            form.reset();
            updateOrderSummary();
            
        } else {
            throw new Error('Trade execution failed');
        }
        
    } catch (error) {
        console.error('Trade error:', error);
        utils.showToast('Trade failed. Please try again.', 'error');
    } finally {
        // Remove loading state
        form.classList.remove('loading');
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = false;
        }
    }
}

// Update balance display
function updateBalanceDisplay() {
    const balanceElements = document.querySelectorAll('.balance');
    const currentPrice = window.currentPrice || 0;
    
    balanceElements.forEach(element => {
        if (element.textContent.includes(window.selectedCrypto)) {
            element.textContent = `${window.userBalance.toFixed(8)} ${window.selectedCrypto}`;
        } else if (element.textContent.includes('$')) {
            element.textContent = utils.formatCurrency(window.userBalance * currentPrice);
        }
    });
    
    // Update available balance help text
    const inputHelp = document.querySelector('.input-help');
    if (inputHelp) {
        inputHelp.textContent = `Available: ${window.userBalance.toFixed(8)} ${window.selectedCrypto}`;
    }
}

// Load market data
function loadMarketData() {
    // This would load real market data in production
    updateMarketStats();
}

// Update market statistics
function updateMarketStats() {
    const currentPrice = window.currentPrice || 0;
    
    // Update price display
    const priceElement = document.querySelector('.current-price');
    if (priceElement) {
        priceElement.textContent = utils.formatCurrency(currentPrice);
    }
    
    // Update 24h high/low (mock data)
    const highElement = document.querySelector('.stat-card:nth-child(3) p');
    const lowElement = document.querySelector('.stat-card:nth-child(4) p');
    
    if (highElement) {
        highElement.textContent = utils.formatCurrency(currentPrice * 1.05);
    }
    
    if (lowElement) {
        lowElement.textContent = utils.formatCurrency(currentPrice * 0.95);
    }
}

// Start real-time updates
function startRealTimeUpdates() {
    // Update prices every 5 seconds
    setInterval(() => {
        updateRealtimePrice();
    }, 5000);
    
    // Update chart every 30 seconds
    setInterval(() => {
        updateChartData();
    }, 30000);
}

// Update real-time price
function updateRealtimePrice() {
    // Simulate price movement
    const change = (Math.random() - 0.5) * window.currentPrice * 0.002; // ±0.1% change
    window.currentPrice += change;
    
    // Update price display
    const priceElement = document.querySelector('.current-price');
    if (priceElement) {
        priceElement.textContent = utils.formatCurrency(window.currentPrice);
    }
    
    // Update order summary if form is active
    if (document.getElementById('amountInput')?.value) {
        calculateTotal();
    }
    
    // Update market stats
    updateMarketStats();
}

// Update chart with new data point
function updateChartData() {
    if (!window.candlestickSeries) return;
    
    // Add new candlestick data point
    const lastTime = Math.floor(Date.now() / 1000);
    const open = window.currentPrice;
    const high = open + Math.random() * open * 0.01;
    const low = open - Math.random() * open * 0.01;
    const close = low + Math.random() * (high - low);
    
    window.candlestickSeries.update({
        time: lastTime,
        open: open,
        high: high,
        low: low,
        close: close,
    });
    
    // Add new volume data point
    window.volumeSeries.update({
        time: lastTime,
        value: Math.random() * 100000 + 50000,
        color: close >= open ? '#00ff88' : '#ff4757',
    });
    
    window.currentPrice = close;
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Escape key clears form
    if (e.key === 'Escape') {
        const form = document.querySelector('.trading-form');
        if (form) {
            form.reset();
            updateOrderSummary();
        }
    }
    
    // Enter key in amount input calculates total
    if (e.key === 'Enter' && e.target.id === 'amountInput') {
        e.preventDefault();
        calculateTotal();
    }
});
