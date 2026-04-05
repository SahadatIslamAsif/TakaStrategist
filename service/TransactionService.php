<?php
require_once __DIR__ . '/../model/TransactionModel.php';
require_once __DIR__ . '/../repo/TransactionRepository.php';
require_once __DIR__ . '/../repo/CategoryRepository.php';

class TransactionService {
    private TransactionRepository $transactionRepo;
    private CategoryRepository    $categoryRepo;

    public function __construct($db) {
        $this->transactionRepo = new TransactionRepository($db);
        $this->categoryRepo    = new CategoryRepository($db);
    }

    public function createTransaction(int $user_id, array $data): array {
        if (empty($data['amount']) || empty($data['type']) ||
            empty($data['category_id']) || empty($data['transaction_date'])) {
            return ['success' => false, 'message' => 'All fields are required'];
        }

        $amount = floatval($data['amount']);
        if ($amount <= 0) {
            return ['success' => false, 'message' => 'Amount must be greater than 0'];
        }

        if (!in_array($data['type'], ['income', 'expense'])) {
            return ['success' => false, 'message' => 'Invalid transaction type'];
        }

        if (!$this->categoryRepo->getById($data['category_id'])) {
            return ['success' => false, 'message' => 'Invalid category'];
        }

        $transaction                   = new Transaction();
        $transaction->user_id          = $user_id;
        $transaction->amount           = $amount;
        $transaction->type             = $data['type'];
        $transaction->category_id      = $data['category_id'];
        $transaction->description      = $data['description'] ?? '';
        $transaction->transaction_date = $data['transaction_date'];
        $transaction->created_at       = date('Y-m-d H:i:s');

        $errors = $transaction->validate();
        if (!empty($errors)) {
            return ['success' => false, 'message' => implode(', ', $errors)];
        }

        $transaction_id = $this->transactionRepo->create($transaction);

        return $transaction_id
            ? ['success' => true, 'message' => 'Transaction added successfully', 'transaction_id' => $transaction_id]
            : ['success' => false, 'message' => 'Failed to add transaction'];
    }

    public function getUserTransactions(int $user_id, ?string $month_year = null): array {
        try {
            $transactions = $month_year
                ? $this->transactionRepo->getByMonth($user_id, $month_year)
                : $this->transactionRepo->getByUserId($user_id, 100);

            return ['success' => true, 'transactions' => $transactions];
        } catch (Exception $e) {
            error_log('Get transactions error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to retrieve transactions'];
        }
    }

    public function getDashboardData(int $user_id, ?string $month_year = null): array {
        try {
            $summary          = $this->transactionRepo->getSummary($user_id, $month_year);
            $incomeBreakdown  = $this->transactionRepo->getCategoryBreakdown($user_id, 'income',  $month_year);
            $expenseBreakdown = $this->transactionRepo->getCategoryBreakdown($user_id, 'expense', $month_year);
            $monthlySummary   = $this->transactionRepo->getMonthlySummary($user_id);

            $totalIncome  = 0;
            $totalExpense = 0;

            foreach ($summary as $item) {
                if ($item['type'] === 'income') {
                    $totalIncome = floatval($item['total_amount']);
                } elseif ($item['type'] === 'expense') {
                    $totalExpense = floatval($item['total_amount']);
                }
            }

            return [
                'success'            => true,
                'summary'            => [
                    'total_income'   => $totalIncome,
                    'total_expense'  => $totalExpense,
                    'balance'        => $totalIncome - $totalExpense,
                    'income_count'   => array_sum(array_column($incomeBreakdown,  'transaction_count')),
                    'expense_count'  => array_sum(array_column($expenseBreakdown, 'transaction_count')),
                ],
                'category_breakdown' => ['income' => $incomeBreakdown, 'expense' => $expenseBreakdown],
                'monthly_summary'    => $monthlySummary,
            ];
        } catch (Exception $e) {
            error_log('Dashboard data error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to load dashboard data'];
        }
    }

    public function deleteTransaction(int $user_id, int $transaction_id): array {
        try {
            return $this->transactionRepo->delete($transaction_id, $user_id)
                ? ['success' => true,  'message' => 'Transaction deleted successfully']
                : ['success' => false, 'message' => 'Transaction not found or already deleted'];
        } catch (Exception $e) {
            error_log('Delete transaction error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete transaction'];
        }
    }

    public function getCategories(?string $type = null): array {
        try {
            $categories = $this->categoryRepo->getAllByType($type);

            // Sort alphabetically with "Others/Other" always last
            usort($categories, function ($a, $b) {
                $aIsOther = in_array(strtolower($a['name']), ['others', 'other']);
                $bIsOther = in_array(strtolower($b['name']), ['others', 'other']);
                if ($aIsOther && !$bIsOther) return 1;
                if (!$aIsOther && $bIsOther) return -1;
                return strcasecmp($a['name'], $b['name']);
            });

            return ['success' => true, 'categories' => $categories];
        } catch (Exception $e) {
            error_log('Get categories error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to load categories'];
        }
    }
}
?>
