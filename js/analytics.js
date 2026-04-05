document.addEventListener('DOMContentLoaded', async function () {
    const isAuth = await requireAuth();
    if (!isAuth) return;
    await loadAndRenderAnalytics();
});

async function loadAndRenderAnalytics() {
    const container = document.getElementById('analyticsContent');
    if (!container) return;

    showLoading(true);
    const data = await getAnalyticsData();
    showLoading(false);

    if (!data.success) {
        container.innerHTML = '<div class="empty-state">Failed to load analytics data</div>';
        return;
    }

    if (!data.has_data) {
        container.innerHTML = '<div class="empty-state">No data available. Add transactions in dashboard.</div>';
        return;
    }

    const stats = data.stats;

    const balanceDisplay = stats.balance < 0
        ? '-' + formatCurrency(Math.abs(stats.balance))
        : formatCurrency(stats.balance);

    container.innerHTML = `
        <div class="card" style="margin-bottom: 30px;">
            <h3 style="margin-top: 0; margin-bottom: 20px;">Overview Statistics</h3>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Transactions</div>
                    <div class="stat-value">${stats.total_transactions}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Net Balance</div>
                    <div class="stat-value" style="color: ${stats.balance >= 0 ? '#10b981' : '#ef4444'}">
                        ${balanceDisplay}
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Income</div>
                    <div class="stat-value" style="color: #10b981">${formatCurrency(stats.total_income)}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Expenses</div>
                    <div class="stat-value" style="color: #ef4444">${formatCurrency(stats.total_expense)}</div>
                </div>
            </div>
        </div>

        <div class="charts-grid">
            <div class="card">
                <div class="chart-header">
                    <div class="chart-title">Income vs Expenses</div>
                    <div class="chart-subtitle">Overall comparison</div>
                </div>
                <div class="chart-container"><canvas id="incomeExpenseChart"></canvas></div>
            </div>
            <div class="card">
                <div class="chart-header">
                    <div class="chart-title">Expense Breakdown</div>
                    <div class="chart-subtitle">By category</div>
                </div>
                <div class="chart-container"><canvas id="expensePieChart"></canvas></div>
            </div>
        </div>

        <div class="charts-grid">
            <div class="card">
                <div class="chart-header">
                    <div class="chart-title">Income Sources</div>
                    <div class="chart-subtitle">By category</div>
                </div>
                <div class="chart-container"><canvas id="incomePieChart"></canvas></div>
            </div>
            <div class="card">
                <div class="chart-header">
                    <div class="chart-title">Top Expense Categories</div>
                    <div class="chart-subtitle">Top 5 spending areas</div>
                </div>
                <div class="chart-container"><canvas id="topExpensesChart"></canvas></div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 30px;">
            <div class="chart-header">
                <div class="chart-title">Monthly Trends</div>
                <div class="chart-subtitle">Income and expenses over time</div>
            </div>
            <div class="large-chart-container"><canvas id="trendChart"></canvas></div>
        </div>`;

    setTimeout(() => createCharts(data), 100);
}

function createCharts(data) {
    createIncomeExpenseChart(data.stats);
    createExpensePieChart(data.categories.expense);
    createIncomePieChart(data.categories.income);
    createTopExpensesChart(data.categories.top_expenses);
    createTrendChart(data.trends);
}

function tooltipDefaults() {
    return {
        backgroundColor: '#1e293b',
        titleColor:      '#f1f5f9',
        bodyColor:       '#e2e8f0',
        borderColor:     '#334155',
        borderWidth:     1,
        padding:         12,
        displayColors:   false,
    };
}

function createIncomeExpenseChart(stats) {
    const canvas = document.getElementById('incomeExpenseChart');
    if (!canvas) return;

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: ['Income', 'Expenses', 'Balance'],
            datasets: [{
                label:           'Amount',
                data:            [stats.total_income, stats.total_expense, stats.balance],
                backgroundColor: ['#10b981', '#ef4444', '#3b82f6'],
                borderRadius:    8,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend:  { display: false },
                tooltip: { ...tooltipDefaults(), callbacks: { label: ctx => formatCurrency(ctx.parsed.y) } },
            },
            scales: {
                y: { beginAtZero: true, ticks: { color: '#94a3b8', callback: val => formatCurrency(val) }, grid: { color: '#334155' } },
                x: { ticks: { color: '#94a3b8' }, grid: { display: false } },
            },
        },
    });
}

function createExpensePieChart(expenseCategories) {
    const canvas = document.getElementById('expensePieChart');
    if (!canvas) return;

    if (!expenseCategories || expenseCategories.length === 0) {
        canvas.parentElement.innerHTML = '<div class="empty-state">No expense data available</div>';
        return;
    }

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels:   expenseCategories.map(c => c.category_name),
            datasets: [{
                data:            expenseCategories.map(c => parseFloat(c.total_amount)),
                backgroundColor: ['#ef4444','#f59e0b','#eab308','#84cc16','#10b981','#06b6d4','#3b82f6','#6366f1'],
                borderWidth:     0,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend:  { position: 'bottom', labels: { color: '#94a3b8', padding: 12, font: { size: 11 }, boxWidth: 12 } },
                tooltip: { ...tooltipDefaults(), displayColors: true, callbacks: { label: ctx => ctx.label + ': ' + formatCurrency(ctx.parsed) } },
            },
        },
    });
}

function createIncomePieChart(incomeCategories) {
    const canvas = document.getElementById('incomePieChart');
    if (!canvas) return;

    if (!incomeCategories || incomeCategories.length === 0) {
        canvas.parentElement.innerHTML = '<div class="empty-state">No income data available</div>';
        return;
    }

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels:   incomeCategories.map(c => c.category_name),
            datasets: [{
                data:            incomeCategories.map(c => parseFloat(c.total_amount)),
                backgroundColor: ['#10b981','#3b82f6','#f59e0b','#8b5cf6','#ec4899','#06b6d4'],
                borderWidth:     0,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend:  { position: 'bottom', labels: { color: '#94a3b8', padding: 12, font: { size: 11 }, boxWidth: 12 } },
                tooltip: { ...tooltipDefaults(), displayColors: true, callbacks: { label: ctx => ctx.label + ': ' + formatCurrency(ctx.parsed) } },
            },
        },
    });
}

function createTopExpensesChart(topExpenses) {
    const canvas = document.getElementById('topExpensesChart');
    if (!canvas) return;

    if (!topExpenses || topExpenses.length === 0) {
        canvas.parentElement.innerHTML = '<div class="empty-state">No expense data available</div>';
        return;
    }

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels:   topExpenses.map(c => c.category_name),
            datasets: [{
                label:           'Amount',
                data:            topExpenses.map(c => parseFloat(c.total_amount)),
                backgroundColor: ['#ef4444','#f59e0b','#eab308','#8b5cf6','#ec4899'],
                borderRadius:    6,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend:  { display: false },
                tooltip: { ...tooltipDefaults(), callbacks: { label: ctx => formatCurrency(ctx.parsed.x) } },
            },
            scales: {
                x: { beginAtZero: true, ticks: { color: '#94a3b8', callback: val => formatCurrency(val) }, grid: { color: '#334155' } },
                y: { ticks: { color: '#94a3b8' }, grid: { display: false } },
            },
        },
    });
}

function createTrendChart(trends) {
    const canvas = document.getElementById('trendChart');
    if (!canvas) return;

    if (!trends || !trends.months || trends.months.length === 0) {
        canvas.parentElement.innerHTML = '<div class="empty-state">No trend data available</div>';
        return;
    }

    const months = trends.months.map(m =>
        new Date(m + '-01').toLocaleDateString('en-US', { month: 'short', year: 'numeric' })
    );

    new Chart(canvas, {
        type: 'line',
        data: {
            labels: months,
            datasets: [
                {
                    label:           'Income',
                    data:            trends.income.map(v => parseFloat(v)),
                    borderColor:     '#10b981',
                    backgroundColor: 'rgba(16,185,129,0.1)',
                    tension: 0.4, fill: true, borderWidth: 3,
                    pointRadius: 4, pointBackgroundColor: '#10b981',
                },
                {
                    label:           'Expenses',
                    data:            trends.expense.map(v => parseFloat(v)),
                    borderColor:     '#ef4444',
                    backgroundColor: 'rgba(239,68,68,0.1)',
                    tension: 0.4, fill: true, borderWidth: 3,
                    pointRadius: 4, pointBackgroundColor: '#ef4444',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend:  { labels: { color: '#94a3b8', padding: 15, font: { size: 13 }, usePointStyle: true, pointStyle: 'circle' } },
                tooltip: { ...tooltipDefaults(), displayColors: true, callbacks: { label: ctx => ctx.dataset.label + ': ' + formatCurrency(ctx.parsed.y) } },
            },
            scales: {
                y: { beginAtZero: true, ticks: { color: '#94a3b8', callback: val => formatCurrency(val) }, grid: { color: '#334155' } },
                x: { ticks: { color: '#94a3b8' }, grid: { display: false } },
            },
        },
    });
}
