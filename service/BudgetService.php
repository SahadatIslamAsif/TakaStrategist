<?php
require_once __DIR__ . '/../model/BudgetModel.php';
require_once __DIR__ . '/../repo/BudgetRepository.php';
require_once __DIR__ . '/../repo/TransactionRepository.php';

class BudgetService {
    private BudgetRepository      $budgetRepo;
    private TransactionRepository $transactionRepo;

    public function __construct($db) {
        $this->budgetRepo      = new BudgetRepository($db);
        $this->transactionRepo = new TransactionRepository($db);
    }

    public function setBudget(int $user_id, array $budgetData): array {
        if (empty($budgetData['month_year']) || empty($budgetData['amount'])) {
            return ['success' => false, 'message' => 'Month and amount are required'];
        }

        if (!preg_match('/^\d{4}-\d{2}$/', $budgetData['month_year'])) {
            return ['success' => false, 'message' => 'Month format must be YYYY-MM'];
        }

        $amount = floatval($budgetData['amount']);
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Budget amount must be greater than 0'];
        }

        $existing = $this->budgetRepo->getByUserAndMonth($user_id, $budgetData['month_year']);

        $budget             = new Budget();
        $budget->user_id    = $user_id;
        $budget->month_year = $budgetData['month_year'];
        $budget->amount     = $amount;

        if ($existing) {
            return $this->budgetRepo->update($budget)
                ? ['success' => true, 'message' => 'Budget updated successfully', 'action' => 'updated']
                : ['success' => false, 'message' => 'Failed to set budget'];
        }

        $budget->created_at = date('Y-m-d H:i:s');

        $errors = $budget->validate();
        if (!empty($errors)) {
            return ['success' => false, 'message' => implode(', ', $errors)];
        }

        $budget_id = $this->budgetRepo->create($budget);

        return $budget_id
            ? ['success' => true, 'message' => 'Budget set successfully', 'action' => 'created', 'budget_id' => $budget_id]
            : ['success' => false, 'message' => 'Failed to set budget'];
    }

    public function getBudget(int $user_id, string $month_year): array {
        try {
            $budget = $this->budgetRepo->getByUserAndMonth($user_id, $month_year);
            $progress = $budget ? $this->budgetRepo->getBudgetProgress($user_id, $month_year) : null;

            return ['success' => true, 'budget' => $budget ?: null, 'progress' => $progress];
        } catch (Exception $e) {
            error_log('Get budget error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to retrieve budget'];
        }
    }

    public function getBudgetHistory(int $user_id): array {
        try {
            $budgets = $this->budgetRepo->getBudgetHistoryWithProgress($user_id);
            return ['success' => true, 'budgets' => $budgets];
        } catch (Exception $e) {
            error_log('Get budget history error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to retrieve budget history'];
        }
    }

    public function deleteBudget(int $user_id, int $budget_id): array {
        try {
            return $this->budgetRepo->delete($budget_id, $user_id)
                ? ['success' => true,  'message' => 'Budget deleted successfully']
                : ['success' => false, 'message' => 'Budget not found or already deleted'];
        } catch (Exception $e) {
            error_log('Delete budget error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete budget'];
        }
    }

    public function getBudgetOverview(int $user_id, ?string $month_year = null): array {
        try {
            $month_year   = $month_year ?: date('Y-m');
            $budget       = $this->budgetRepo->getByUserAndMonth($user_id, $month_year);
            $transactions = $this->transactionRepo->getByMonth($user_id, $month_year);

            $totalIncome   = 0;
            $totalExpenses = 0;

            foreach ($transactions as $t) {
                if ($t['type'] === 'income') {
                    $totalIncome += floatval($t['amount']);
                } else {
                    $totalExpenses += floatval($t['amount']);
                }
            }

            $remaining    = $totalIncome - $totalExpenses;
            $budgetAmount = $budget ? floatval($budget['amount']) : 0;
            $isOverBudget = $totalExpenses > $budgetAmount;

            return [
                'success'    => true,
                'has_budget' => !is_null($budget),
                'overview'   => [
                    'month_year'          => $month_year,
                    'budget_amount'       => $budgetAmount,
                    'total_income'        => $totalIncome,
                    'total_expenses'      => $totalExpenses,
                    'remaining_money'     => $remaining,
                    'is_over_budget'      => $isOverBudget,
                    'over_budget_amount'  => $isOverBudget ? ($totalExpenses - $budgetAmount) : 0,
                    'under_budget_amount' => !$isOverBudget && $budgetAmount > 0 ? ($budgetAmount - $totalExpenses) : 0,
                ],
            ];
        } catch (Exception $e) {
            error_log('Budget overview error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to load budget overview'];
        }
    }
}
?>
