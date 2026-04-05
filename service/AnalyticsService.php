<?php
require_once __DIR__ . '/../repo/TransactionRepository.php';
require_once __DIR__ . '/../repo/BudgetRepository.php';

class AnalyticsService {
    private TransactionRepository $transactionRepo;
    private BudgetRepository      $budgetRepo;

    public function __construct($db) {
        $this->transactionRepo = new TransactionRepository($db);
        $this->budgetRepo      = new BudgetRepository($db);
    }

    public function getAnalyticsData(int $user_id): array {
        try {
            $transactions = $this->transactionRepo->getByUserId($user_id, 1000);

            if (empty($transactions)) {
                return [
                    'success'  => true,
                    'has_data' => false,
                    'message'  => 'No transaction data available for analytics'
                ];
            }

            return [
                'success'            => true,
                'has_data'           => true,
                'stats'              => $this->calculateStatistics($transactions),
                'categories'         => $this->getCategoryBreakdowns($user_id),
                'trends'             => $this->getMonthlyTrends($user_id),
                'budget_performance' => $this->getBudgetPerformance($user_id),
            ];
        } catch (Exception $e) {
            error_log('Analytics data error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to load analytics data'];
        }
    }

    private function calculateStatistics(array $transactions): array {
        $totalIncome  = 0;
        $totalExpense = 0;
        $incomeCount  = 0;
        $expenseCount = 0;

        foreach ($transactions as $t) {
            if ($t['type'] === 'income') {
                $totalIncome += floatval($t['amount']);
                $incomeCount++;
            } else {
                $totalExpense += floatval($t['amount']);
                $expenseCount++;
            }
        }

        return [
            'total_transactions' => count($transactions),
            'total_income'       => $totalIncome,
            'total_expense'      => $totalExpense,
            'balance'            => $totalIncome - $totalExpense,
            'income_count'       => $incomeCount,
            'expense_count'      => $expenseCount,
            'avg_income'         => $incomeCount  > 0 ? $totalIncome  / $incomeCount  : 0,
            'avg_expense'        => $expenseCount > 0 ? $totalExpense / $expenseCount : 0,
        ];
    }

    private function getCategoryBreakdowns(int $user_id): array {
        $incomeBreakdown  = $this->transactionRepo->getCategoryBreakdown($user_id, 'income');
        $expenseBreakdown = $this->transactionRepo->getCategoryBreakdown($user_id, 'expense');

        return [
            'income'       => $incomeBreakdown,
            'expense'      => $expenseBreakdown,
            'top_expenses' => array_slice($expenseBreakdown, 0, 5),
        ];
    }

    private function getMonthlyTrends(int $user_id): array {
        $summary  = $this->transactionRepo->getMonthlySummary($user_id);
        $months   = [];
        $income   = [];
        $expense  = [];
        $balance  = [];

        foreach ($summary as $month) {
            $months[]  = $month['month_year'];
            $inc       = floatval($month['total_income']);
            $exp       = floatval($month['total_expense']);
            $income[]  = $inc;
            $expense[] = $exp;
            $balance[] = $inc - $exp;
        }

        return ['months' => $months, 'income' => $income, 'expense' => $expense, 'balance' => $balance];
    }

    private function getBudgetPerformance(int $user_id): array {
        $budgets     = $this->budgetRepo->getBudgetHistoryWithProgress($user_id);
        $performance = [];

        foreach ($budgets as $budget) {
            $budgetAmount   = floatval($budget['amount']);
            $actualExpenses = floatval($budget['total_expenses']);
            $rate           = $budgetAmount > 0 ? ($actualExpenses / $budgetAmount) * 100 : 0;

            $performance[] = [
                'month_year'      => $budget['month_year'],
                'budget_amount'   => $budgetAmount,
                'actual_expenses' => $actualExpenses,
                'performance_rate'=> $rate,
                'is_over_budget'  => $actualExpenses > $budgetAmount,
                'variance'        => $budgetAmount - $actualExpenses,
            ];
        }

        return $performance;
    }

    public function getChartData(int $user_id, string $chartType): array {
        try {
            return match($chartType) {
                'income_vs_expense' => $this->getIncomeVsExpenseData($user_id),
                'expense_breakdown' => $this->getExpenseBreakdownData($user_id),
                'income_breakdown'  => $this->getIncomeBreakdownData($user_id),
                'monthly_trends'    => $this->getMonthlyTrendsData($user_id),
                default             => ['success' => false, 'message' => 'Invalid chart type'],
            };
        } catch (Exception $e) {
            error_log('Chart data error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to load chart data'];
        }
    }

    private function getIncomeVsExpenseData(int $user_id): array {
        $summary = $this->transactionRepo->getSummary($user_id);
        $income  = 0;
        $expense = 0;

        foreach ($summary as $item) {
            if ($item['type'] === 'income') {
                $income = floatval($item['total_amount']);
            } else {
                $expense = floatval($item['total_amount']);
            }
        }

        return [
            'labels' => ['Income', 'Expenses', 'Balance'],
            'data'   => [$income, $expense, $income - $expense],
            'colors' => ['#10b981', '#ef4444', '#3b82f6'],
        ];
    }

    private function getExpenseBreakdownData(int $user_id): array {
        $breakdown = $this->transactionRepo->getCategoryBreakdown($user_id, 'expense');
        $colors    = ['#ef4444','#f59e0b','#eab308','#84cc16','#10b981','#06b6d4','#3b82f6','#6366f1'];

        return [
            'labels' => array_column($breakdown, 'category_name'),
            'data'   => array_map(fn($i) => floatval($i['total_amount']), $breakdown),
            'colors' => array_slice($colors, 0, count($breakdown)),
        ];
    }

    private function getIncomeBreakdownData(int $user_id): array {
        $breakdown = $this->transactionRepo->getCategoryBreakdown($user_id, 'income');
        $colors    = ['#10b981','#3b82f6','#f59e0b','#8b5cf6','#ec4899','#06b6d4'];

        return [
            'labels' => array_column($breakdown, 'category_name'),
            'data'   => array_map(fn($i) => floatval($i['total_amount']), $breakdown),
            'colors' => array_slice($colors, 0, count($breakdown)),
        ];
    }

    private function getMonthlyTrendsData(int $user_id): array {
        $trends = $this->getMonthlyTrends($user_id);
        return [
            'labels'  => $trends['months'],
            'income'  => $trends['income'],
            'expense' => $trends['expense'],
        ];
    }
}
?>
