let budgets      = [];
let currentMonth = null;

document.addEventListener('DOMContentLoaded', async function () {
    const isAuth = await requireAuth();
    if (!isAuth) return;

    setDefaultMonth();
    setupEventListeners();
    await loadData();
    await updateDisplay();
});

function setupEventListeners() {
    const filterBtn    = document.getElementById('filterBtn');
    const setBudgetBtn = document.getElementById('setBudgetBtn');
    if (filterBtn)    filterBtn.addEventListener('click',    applyFilter);
    if (setBudgetBtn) setBudgetBtn.addEventListener('click', handleSetBudget);
}

function setDefaultMonth() {
    const monthString        = getCurrentMonthYear();
    const selectedMonthInput = document.getElementById('selectedMonth');
    const budgetMonthInput   = document.getElementById('budgetMonth');
    if (selectedMonthInput) selectedMonthInput.value = monthString;
    if (budgetMonthInput)   budgetMonthInput.value   = monthString;
    currentMonth = monthString;
}

async function loadData() {
    showLoading(true);
    try {
        const historyResult = await getBudgetHistory();
        if (historyResult.success) budgets = historyResult.budgets || [];
    } catch (error) {
        showError('Failed to load budget data');
    } finally {
        showLoading(false);
    }
}

async function applyFilter() {
    const selectedMonthInput = document.getElementById('selectedMonth');
    if (!selectedMonthInput)     { showError('Month input not found'); return; }
    if (!selectedMonthInput.value) { showError('Please select a month'); return; }
    currentMonth = selectedMonthInput.value;
    await updateDisplay();
}

async function handleSetBudget() {
    const monthInput  = document.getElementById('budgetMonth');
    const amountInput = document.getElementById('budgetAmount');
    if (!monthInput || !amountInput) { showError('Form inputs not found'); return; }

    const month_year = monthInput.value;
    const amount     = parseFloat(amountInput.value);

    if (!month_year)            { showError('Please select a month'); return; }
    if (!amount || amount <= 0) { showError('Please enter a valid amount greater than 0'); return; }

    showLoading(true);
    try {
        const result = await setBudget({ month_year, amount });
        if (result.success) {
            showSuccess(result.message);
            amountInput.value = '';
            await loadData();
            await updateDisplay();
        } else {
            showError(result.message || 'Failed to set budget');
        }
    } catch (error) {
        showError('Failed to set budget');
    } finally {
        showLoading(false);
    }
}

async function updateDisplay() {
    if (!currentMonth) return;
    showLoading(true);
    try {
        const overviewResult = await getBudgetOverview(currentMonth);
        if (overviewResult.success) {
            updateSummaryCards(overviewResult.overview);
            updateProgressBars(overviewResult.overview);
        } else {
            showError('Failed to load budget overview');
        }
    } catch (error) {
        showError('Failed to update display');
    } finally {
        showLoading(false);
    }
    updateBudgetHistory();
}

function updateSummaryCards(overview) {
    const totalIncomeEl    = document.getElementById('totalIncome');
    const totalExpensesEl  = document.getElementById('totalExpenses');
    const remainingMoneyEl = document.getElementById('remainingMoney');

    if (totalIncomeEl)   totalIncomeEl.textContent   = formatCurrency(overview.total_income);
    if (totalExpensesEl) totalExpensesEl.textContent = formatCurrency(overview.total_expenses);

    if (remainingMoneyEl) {
        const remaining = overview.remaining_money;
        remainingMoneyEl.textContent = remaining < 0
            ? '-' + formatCurrency(Math.abs(remaining))
            : formatCurrency(remaining);
        remainingMoneyEl.style.color = remaining >= 0 ? 'var(--success)' : 'var(--danger)';
    }
}

function updateProgressBars(overview) {
    const container = document.getElementById('progressContainer');
    if (!container) return;

    const income    = overview.total_income;
    const expenses  = overview.total_expenses;
    const budget    = overview.budget_amount;
    const remaining = overview.remaining_money;

    if (income === 0 && budget === 0 && expenses === 0) {
        container.innerHTML = '<div class="empty-state">No data for this month</div>';
        return;
    }

    const remainingPct = income > 0 ? Math.max(0, (remaining / income) * 100) : 0;
    const expensesPct  = income > 0 ? Math.min(100, (expenses / income) * 100) : 0;
    const budgetPct    = income > 0 ? Math.min(100, (budget / income) * 100)   : 0;

    const remainingDisplay = remaining < 0
        ? '-' + formatCurrency(Math.abs(remaining))
        : formatCurrency(remaining);

    let html = `
        <div style="margin-bottom: 24px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <strong style="color:var(--text-primary);font-size:1rem;">Total Income</strong>
                <span style="font-weight:600;color:var(--success);">${formatCurrency(income)}</span>
            </div>
            <div style="height:32px;background:rgba(255,255,255,0.03);border-radius:8px;overflow:hidden;">
                <div style="width:100%;height:100%;background:linear-gradient(90deg,#10b981,#059669);border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-weight:600;font-size:0.9rem;">100%</div>
            </div>
        </div>

        <div style="margin-bottom: 24px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <strong style="color:var(--text-primary);font-size:1rem;">Remaining Money</strong>
                <span style="font-weight:600;color:${remaining >= 0 ? 'var(--success)' : 'var(--danger)'};">
                    ${remainingDisplay} (${remainingPct.toFixed(1)}%)
                </span>
            </div>
            <div style="height:32px;background:rgba(255,255,255,0.03);border-radius:8px;overflow:hidden;">
                <div style="width:${Math.max(0, remainingPct)}%;height:100%;background:linear-gradient(90deg,${remaining >= 0 ? '#10b981,#059669' : '#ef4444,#dc2626'});border-radius:8px;display:flex;align-items:center;padding-left:12px;color:white;font-weight:600;font-size:0.9rem;transition:width 0.5s ease;">
                    ${remainingPct > 10 ? remainingPct.toFixed(1) + '%' : ''}
                </div>
            </div>
        </div>

        <div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <div>
                    <strong style="color:var(--text-primary);font-size:1rem;">Total Expenses</strong>
                    ${budget > 0 ? `<span style="color:#94a3b8;font-size:0.85rem;margin-left:8px;">(Budget: ${formatCurrency(budget)})</span>` : ''}
                </div>
                <span style="font-weight:600;color:var(--danger);">${formatCurrency(expenses)} (${expensesPct.toFixed(1)}%)</span>
            </div>
            <div style="height:32px;background:rgba(255,255,255,0.03);border-radius:8px;overflow:hidden;position:relative;">`;

    if (budget > 0) {
        html += `
            <div style="position:absolute;left:${budgetPct}%;top:0;bottom:0;width:2px;background:#3b82f6;z-index:2;"></div>
            <div style="position:absolute;left:${budgetPct}%;top:-6px;width:0;height:0;border-left:6px solid transparent;border-right:6px solid transparent;border-top:6px solid #3b82f6;transform:translateX(-50%);z-index:2;"></div>`;
    }

    html += `
                <div style="width:${expensesPct}%;height:100%;background:linear-gradient(90deg,#ef4444,#dc2626);border-radius:8px;display:flex;align-items:center;padding-left:12px;color:white;font-weight:600;font-size:0.9rem;transition:width 0.5s ease;position:relative;z-index:1;">
                    ${expensesPct > 10 ? expensesPct.toFixed(1) + '%' : ''}
                </div>
            </div>`;

    if (budget > 0) {
        if (overview.is_over_budget) {
            html += `<div style="margin-top:8px;color:var(--danger);font-size:0.9rem;font-weight:500;">Over budget by ${formatCurrency(overview.over_budget_amount)}</div>`;
        } else if (expenses === budget) {
            html += `<div style="margin-top:8px;color:var(--warning);font-size:0.9rem;font-weight:500;">On budget</div>`;
        } else {
            html += `<div style="margin-top:8px;color:var(--success);font-size:0.9rem;font-weight:500;">Under budget by ${formatCurrency(overview.under_budget_amount)}</div>`;
        }
    }

    html += `</div>`;
    container.innerHTML = html;
}

function updateBudgetHistory() {
    const container = document.getElementById('budgetHistory');
    if (!container) return;

    if (budgets.length === 0) {
        container.innerHTML = '<div class="empty-state">No budget history yet. Set a budget above!</div>';
        return;
    }

    const sorted = [...budgets].sort((a, b) => b.month_year.localeCompare(a.month_year));

    container.innerHTML = sorted.map(budget => {
        const [year, month] = budget.month_year.split('-');
        const monthName     = new Date(parseInt(year), parseInt(month) - 1, 1)
            .toLocaleDateString('en-US', { month: 'long', year: 'numeric' });

        const income       = parseFloat(budget.total_income   || 0);
        const expenses     = parseFloat(budget.total_expenses || 0);
        const remaining    = income - expenses;
        const budgetAmount = parseFloat(budget.amount);
        const isOverBudget = expenses > budgetAmount;
        const isCurrent    = budget.month_year === currentMonth;

        const remainingDisplay = remaining < 0
            ? '-' + formatCurrency(Math.abs(remaining))
            : formatCurrency(remaining);

        return `
            <div style="padding:20px;background:var(--bg-primary);border:${isCurrent ? '2px solid #6366f1' : '1px solid var(--border-color)'};border-radius:8px;margin-bottom:16px;">
                <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:12px;">
                    <div style="flex:1;min-width:200px;">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                            <div style="font-weight:700;font-size:1.1rem;color:var(--text-primary);">${monthName}</div>
                            ${isCurrent ? '<div style="display:inline-block;padding:4px 10px;background:rgba(99,102,241,0.1);color:#6366f1;border-radius:12px;font-size:0.75rem;font-weight:600;">Current</div>' : ''}
                        </div>
                        <div style="color:#94a3b8;font-size:0.9rem;margin-top:8px;">
                            <div>Income: <span style="color:#10b981;font-weight:600;">${formatCurrency(income)}</span></div>
                            <div>Expenses: <span style="color:#ef4444;font-weight:600;">${formatCurrency(expenses)}</span></div>
                            <div>Remaining: <span style="color:${remaining >= 0 ? '#10b981' : '#ef4444'};font-weight:600;">${remainingDisplay}</span></div>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="color:#94a3b8;font-size:0.85rem;margin-bottom:4px;">Budget</div>
                        <div style="font-weight:700;font-size:1.3rem;color:#3b82f6;margin-bottom:8px;">${formatCurrency(budgetAmount)}</div>
                        ${isOverBudget
                            ? '<div style="color:#ef4444;font-size:0.85rem;font-weight:600;">Over Budget</div>'
                            : '<div style="color:#10b981;font-size:0.85rem;font-weight:600;">Under Budget</div>'}
                        <button onclick="handleDeleteBudget(${budget.id})"
                            style="margin-top:8px;background:none;border:1px solid #ef4444;color:#ef4444;padding:6px 14px;border-radius:6px;cursor:pointer;font-size:0.85rem;font-weight:600;transition:all 0.2s;"
                            onmouseover="this.style.background='#ef4444';this.style.color='white';"
                            onmouseout="this.style.background='none';this.style.color='#ef4444';">
                            Delete
                        </button>
                    </div>
                </div>
            </div>`;
    }).join('');
}

async function handleDeleteBudget(budgetId) {
    if (!confirm('Are you sure you want to delete this budget?')) return;

    showLoading(true);
    try {
        const result = await deleteBudget(budgetId);
        if (result.success) {
            showSuccess('Budget deleted successfully!');
            await loadData();
            await updateDisplay();
        } else {
            showError(result.message || 'Failed to delete budget');
        }
    } catch (error) {
        showError('Failed to delete budget');
    } finally {
        showLoading(false);
    }
}

window.handleDeleteBudget = handleDeleteBudget;
