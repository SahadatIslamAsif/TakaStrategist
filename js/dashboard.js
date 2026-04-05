let transactions   = [];
let currentFilter  = 'all';
let allCategories  = [];

document.addEventListener('DOMContentLoaded', async function () {
    const isAuth = await requireAuth();
    if (!isAuth) return;

    initEventListeners();

    const dateInput = document.getElementById('date');
    if (dateInput) dateInput.value = getTodayString();

    await loadCategories();
    updateCategories();
    await loadDashboardData();
});

function initEventListeners() {
    const btnAdd     = document.getElementById('btnAdd');
    const btnCancel  = document.getElementById('btnCancel');
    const btnSubmit  = document.getElementById('btnSubmit');
    const typeSelect = document.getElementById('type');

    if (btnAdd)     btnAdd.addEventListener('click',    e => { e.preventDefault(); toggleForm(); });
    if (btnCancel)  btnCancel.addEventListener('click',  e => { e.preventDefault(); toggleForm(); });
    if (btnSubmit)  btnSubmit.addEventListener('click',  e => { e.preventDefault(); handleAddTransaction(); });
    if (typeSelect) typeSelect.addEventListener('change', updateCategories);
}

function toggleForm() {
    const form = document.getElementById('formContainer');
    if (form) form.classList.toggle('active');
}

async function loadCategories() {
    const categories = await getCategories();
    if (categories.length > 0) allCategories = categories;
}

function updateCategories() {
    const typeSelect     = document.getElementById('type');
    const categorySelect = document.getElementById('category');
    if (!typeSelect || !categorySelect) return;

    const type       = typeSelect.value;
    const categories = allCategories.filter(cat => cat.type === type);

    categorySelect.innerHTML = '<option value="">Select category</option>';
    categories.forEach(cat => {
        const option       = document.createElement('option');
        option.value       = cat.id;
        option.textContent = cat.name;
        categorySelect.appendChild(option);
    });
}

async function handleAddTransaction() {
    const typeSelect       = document.getElementById('type');
    const amountInput      = document.getElementById('amount');
    const categorySelect   = document.getElementById('category');
    const dateInput        = document.getElementById('date');
    const descriptionInput = document.getElementById('description');

    if (!typeSelect || !amountInput || !categorySelect || !dateInput) {
        showError('Form elements not found');
        return;
    }

    const type             = typeSelect.value;
    const amount           = parseFloat(amountInput.value);
    const category_id      = parseInt(categorySelect.value);
    const transaction_date = dateInput.value;
    const description      = descriptionInput ? descriptionInput.value.trim() : '';

    if (!amount || amount <= 0)  { showError('Please enter a valid amount greater than 0'); amountInput.focus();    return; }
    if (!category_id)             { showError('Please select a category');                  categorySelect.focus(); return; }
    if (!transaction_date)        { showError('Please select a date');                      dateInput.focus();      return; }

    showLoading(true);
    const result = await addTransaction({ type, amount, category_id, transaction_date, description });
    showLoading(false);

    if (result.success) {
        showSuccess('Transaction added successfully!');
        amountInput.value = '';
        if (descriptionInput) descriptionInput.value = '';
        categorySelect.value = '';
        dateInput.value = getTodayString();
        toggleForm();
        await loadDashboardData();
    } else {
        showError(result.message || 'Failed to add transaction');
    }
}

async function deleteTransactionHandler(transactionId) {
    if (!confirm('Are you sure you want to delete this transaction?')) return;

    showLoading(true);
    const result = await deleteTransaction(transactionId);
    showLoading(false);

    if (result.success) {
        showSuccess('Transaction deleted successfully!');
        await loadDashboardData();
    } else {
        showError(result.message || 'Failed to delete transaction');
    }
}

async function loadDashboardData() {
    showLoading(true);
    const monthYear = currentFilter === 'all' ? null : currentFilter;
    const data      = await getDashboardData(monthYear);
    showLoading(false);

    if (data.success) {
        updateSummaryCards(data.summary);
        updateCategoryBreakdowns(data.category_breakdown, data.summary);
        updateMonthlySummary(data.monthly_summary);
        await loadTransactions(monthYear);
        updateMonthFilter(data.monthly_summary);

        if (typeof window.initTransactionSearch === 'function') {
            window.initTransactionSearch();
        }
    }
}

function updateSummaryCards(summary) {
    const incomeEl  = document.getElementById('totalIncome');
    const expenseEl = document.getElementById('totalExpense');
    const balanceEl = document.getElementById('balance');

    if (incomeEl)  incomeEl.textContent  = formatCurrency(summary.total_income);
    if (expenseEl) expenseEl.textContent = formatCurrency(summary.total_expense);

    if (balanceEl) {
        const balance = parseFloat(summary.balance);
        balanceEl.textContent = balance < 0
            ? '-' + formatCurrency(Math.abs(balance))
            : formatCurrency(balance);
    }
}

function updateCategoryBreakdowns(breakdown, summary) {
    updateCategoryBreakdown('expense', breakdown.expense, summary.total_expense);
    updateCategoryBreakdown('income',  breakdown.income,  summary.total_income);
}

function updateCategoryBreakdown(type, categoryData, total) {
    const containerId = type === 'expense' ? 'expenseCategories' : 'incomeCategories';
    const container   = document.getElementById(containerId);
    if (!container) return;

    if (!categoryData || categoryData.length === 0) {
        container.innerHTML = '<div class="empty-state">No transactions yet</div>';
        return;
    }

    const sorted = [...categoryData].sort((a, b) => parseFloat(b.total_amount) - parseFloat(a.total_amount));

    container.innerHTML = sorted.map(cat => {
        const amount     = parseFloat(cat.total_amount);
        const percentage = total > 0 ? (amount / total) * 100 : 0;
        return `
            <div class="category-item">
                <div class="category-header">
                    <strong>${cat.category_name}</strong>
                    <span>${formatCurrency(amount)}</span>
                </div>
                <div class="category-bar">
                    <div class="category-fill ${type}-fill" style="width: ${percentage}%"></div>
                </div>
            </div>`;
    }).join('');
}

function updateMonthlySummary(monthlySummary) {
    const container = document.getElementById('monthlySummary');
    if (!container) return;

    if (!monthlySummary || monthlySummary.length === 0) {
        container.innerHTML = '<div class="empty-state">No monthly records yet</div>';
        return;
    }

    container.innerHTML = monthlySummary.map(month => {
        const income  = parseFloat(month.total_income);
        const expense = parseFloat(month.total_expense);
        const balance = income - expense;

        const monthName = new Date(month.month_year + '-01').toLocaleDateString('en-US', {
            year: 'numeric', month: 'long',
        });

        const balanceDisplay = balance < 0
            ? '-' + formatCurrency(Math.abs(balance))
            : formatCurrency(balance);

        return `
            <div class="month-card" onclick="selectMonth('${month.month_year}')">
                <div class="month-card-title">${monthName}</div>
                <div>Income: <span class="income">${formatCurrency(income)}</span></div>
                <div>Expense: <span class="expense">${formatCurrency(expense)}</span></div>
                <div class="month-card-value ${balance >= 0 ? 'balance' : 'expense'}">
                    Balance: ${balanceDisplay}
                </div>
            </div>`;
    }).join('');
}

async function loadTransactions(monthYear = null) {
    transactions = await getTransactions(monthYear);
    updateTransactionsTable();
}

function updateTransactionsTable() {
    const container = document.getElementById('transactionsContainer');
    if (!container) return;

    if (transactions.length === 0) {
        container.innerHTML = '<div class="empty-state">No transactions yet. Click "+ Add Transaction" to get started!</div>';
        return;
    }

    const reversed = [...transactions].reverse();

    container.innerHTML = `
        <table class="transactions-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th style="text-align:right;">Amount</th>
                    <th style="text-align:center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                ${reversed.map(t => {
                    const amt        = parseFloat(t.amount);
                    const amtDisplay = t.type === 'income'
                        ? '+' + formatCurrency(amt)
                        : '-' + formatCurrency(amt);
                    return `
                        <tr>
                            <td>${formatDate(t.transaction_date)}</td>
                            <td><span class="badge badge-${t.type}">${t.category_name}</span></td>
                            <td>${t.description || '-'}</td>
                            <td style="text-align:right; font-weight:bold;" class="${t.type}">${amtDisplay}</td>
                            <td style="text-align:center;">
                                <button onclick="deleteTransactionHandler(${t.id})"
                                    style="background:none;border:none;color:#ef4444;cursor:pointer;padding:4px 8px;font-size:0.9rem;font-weight:600;">
                                    Delete
                                </button>
                            </td>
                        </tr>`;
                }).join('')}
            </tbody>
        </table>`;
}

function filterByMonth() {
    const monthFilter = document.getElementById('monthFilter');
    if (monthFilter) {
        currentFilter = monthFilter.value;
        loadDashboardData();
    }
}

function selectMonth(month) {
    currentFilter = month;
    const monthFilter = document.getElementById('monthFilter');
    if (monthFilter) monthFilter.value = month;
    loadDashboardData();
}

function updateMonthFilter(monthlySummary) {
    const monthFilter = document.getElementById('monthFilter');
    if (!monthFilter) return;

    const currentValue           = monthFilter.value;
    monthFilter.innerHTML        = '<option value="all">All Time</option>';

    if (monthlySummary && monthlySummary.length > 0) {
        monthlySummary.forEach(month => {
            const option       = document.createElement('option');
            option.value       = month.month_year;
            option.textContent = new Date(month.month_year + '-01').toLocaleDateString('en-US', {
                year: 'numeric', month: 'long',
            });
            monthFilter.appendChild(option);
        });
    }

    monthFilter.value = currentValue;
}

window.filterByMonth            = filterByMonth;
window.selectMonth              = selectMonth;
window.deleteTransactionHandler = deleteTransactionHandler;
