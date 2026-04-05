const API_BASE = '/TakaStrategist/api';

// Currency configuration. Change these two values to match your region.
// Examples: USD/$  EUR/euro  GBP/pound  BDT/taka  INR/rupee

const CURRENCY_CODE   = 'BDT';
const CURRENCY_SYMBOL = '৳';

function formatCurrency(amount) {
    const num = parseFloat(amount) || 0;
    return CURRENCY_SYMBOL + num.toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

async function requireAuth() {
    try {
        const response = await fetch(`${API_BASE}/check-auth`);
        const data     = await response.json();
        if (!data.authenticated) {
            window.location.href = '/TakaStrategist/login';
            return false;
        }
        return true;
    } catch (error) {
        console.error('Auth check error:', error);
        window.location.href = '/TakaStrategist/login';
        return false;
    }
}

function logout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = '/TakaStrategist/api/logout';
    }
}

async function apiRequest(url, options = {}) {
    try {
        const response = await fetch(url, {
            ...options,
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                ...options.headers,
            },
        });
        return await response.json();
    } catch (error) {
        console.error('API request error:', error);
        return { success: false, message: 'Network error occurred' };
    }
}

async function apiGet(endpoint, params = {}) {
    const queryString = new URLSearchParams(params).toString();
    const url = `${API_BASE}/${endpoint}${queryString ? '?' + queryString : ''}`;
    return await apiRequest(url);
}

async function apiPost(endpoint, data = {}) {
    return await apiRequest(`${API_BASE}/${endpoint}`, { method: 'POST', body: JSON.stringify(data) });
}

async function apiDelete(endpoint, data = {}) {
    return await apiRequest(`${API_BASE}/${endpoint}`, { method: 'DELETE', body: JSON.stringify(data) });
}

async function getTransactions(monthYear = null) {
    const params = monthYear ? { month: monthYear } : {};
    const result = await apiGet('transaction', params);
    return result.success ? result.transactions : [];
}

async function addTransaction(transactionData) {
    return await apiPost('transaction', transactionData);
}

async function deleteTransaction(transactionId) {
    return await apiDelete('transaction', { id: transactionId });
}

async function getDashboardData(monthYear = null) {
    const params = monthYear ? { month: monthYear } : {};
    return await apiGet('dashboard', params);
}

let categoriesCache = null;

async function getCategories(type = null) {
    if (categoriesCache) {
        return type ? categoriesCache.filter(cat => cat.type === type) : categoriesCache;
    }
    const params = type ? { type } : {};
    const result = await apiGet('categories', params);
    if (result.success) {
        if (!type) categoriesCache = result.categories;
        return result.categories;
    }
    return [];
}

function clearCategoriesCache() {
    categoriesCache = null;
}

async function setBudget(budgetData)         { return await apiPost('budget', budgetData); }
async function getBudget(monthYear)          { return await apiGet('budget', { month: monthYear }); }
async function getBudgetHistory()            { return await apiGet('budget'); }
async function deleteBudget(budgetId)        { return await apiDelete('budget', { id: budgetId }); }
async function getAnalyticsData()            { return await apiGet('analytics'); }
async function getChartData(chartType)       { return await apiGet('analytics', { chart: chartType }); }
async function getUserProfile()              { return await apiGet('profile'); }
async function updateProfile(profileData)    { return await apiPost('profile', profileData); }
async function changePassword(passwordData)  { return await apiPost('profile', passwordData); }
async function submitContactMessage(data)    { return await apiPost('contact', data); }

async function getBudgetOverview(monthYear = null) {
    const params = monthYear ? { month: monthYear } : {};
    return await apiGet('budget-overview', params);
}

function formatDate(dateString) {
    if (!dateString) return '';
    return new Date(dateString).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

function getTodayString() {
    const today = new Date();
    return `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
}

function getCurrentMonthYear() {
    const today = new Date();
    return `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}`;
}

let loadingCount = 0;

function showLoading(show = true) {
    if (show) {
        loadingCount++;
        document.body.style.cursor = 'wait';
    } else {
        loadingCount = Math.max(0, loadingCount - 1);
        if (loadingCount === 0) document.body.style.cursor = 'default';
    }
}

// Default fallbacks — overridden by toast.js when loaded
function showError(message)   { alert('Error: '   + message); }
function showSuccess(message) { alert('Success: ' + message); }

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}
