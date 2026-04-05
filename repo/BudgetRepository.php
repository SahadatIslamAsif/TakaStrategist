<?php
class BudgetRepository {
    public $conn;
    private string $table = 'budgets';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($budget): int|false {
        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table}
             (user_id, month_year, amount, created_at)
             VALUES (:user_id, :month_year, :amount, :created_at)"
        );
        $stmt->bindParam(':user_id',    $budget->user_id);
        $stmt->bindParam(':month_year', $budget->month_year);
        $stmt->bindParam(':amount',     $budget->amount);
        $stmt->bindParam(':created_at', $budget->created_at);

        return $stmt->execute() ? $this->conn->lastInsertId() : false;
    }

    public function update($budget): bool {
        $stmt = $this->conn->prepare(
            "UPDATE {$this->table}
             SET amount = :amount
             WHERE user_id = :user_id AND month_year = :month_year"
        );
        $stmt->bindParam(':amount',     $budget->amount);
        $stmt->bindParam(':user_id',    $budget->user_id);
        $stmt->bindParam(':month_year', $budget->month_year);
        return $stmt->execute();
    }

    public function getByUserAndMonth(int $user_id, string $month_year): array|false {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table}
             WHERE user_id = :user_id AND month_year = :month_year"
        );
        $stmt->bindParam(':user_id',    $user_id);
        $stmt->bindParam(':month_year', $month_year);
        $stmt->execute();
        return $stmt->rowCount() > 0 ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    }

    public function getAllByUser(int $user_id): array {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table}
             WHERE user_id = :user_id
             ORDER BY month_year DESC"
        );
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $budget_id, int $user_id): bool {
        $stmt = $this->conn->prepare(
            "DELETE FROM {$this->table}
             WHERE id = :id AND user_id = :user_id"
        );
        $stmt->bindParam(':id',      $budget_id);
        $stmt->bindParam(':user_id', $user_id);
        return $stmt->execute();
    }

    public function getBudgetProgress(int $user_id, string $month_year): array|false {
        $stmt = $this->conn->prepare(
            "SELECT
               b.amount as budget_amount,
               COALESCE(SUM(CASE WHEN t.type = 'expense' THEN t.amount ELSE 0 END), 0) as total_expenses,
               COALESCE(SUM(CASE WHEN t.type = 'income'  THEN t.amount ELSE 0 END), 0) as total_income
             FROM budgets b
             LEFT JOIN transactions t
               ON b.user_id = t.user_id
               AND DATE_FORMAT(t.transaction_date, '%Y-%m') = b.month_year
             WHERE b.user_id = :user_id AND b.month_year = :month_year
             GROUP BY b.id, b.amount"
        );
        $stmt->bindParam(':user_id',    $user_id);
        $stmt->bindParam(':month_year', $month_year);
        $stmt->execute();
        return $stmt->rowCount() > 0 ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    }

    public function getBudgetHistoryWithProgress(int $user_id): array {
        $stmt = $this->conn->prepare(
            "SELECT
               b.*,
               COALESCE(SUM(CASE WHEN t.type = 'expense' THEN t.amount ELSE 0 END), 0) as total_expenses,
               COALESCE(SUM(CASE WHEN t.type = 'income'  THEN t.amount ELSE 0 END), 0) as total_income
             FROM budgets b
             LEFT JOIN transactions t
               ON b.user_id = t.user_id
               AND DATE_FORMAT(t.transaction_date, '%Y-%m') = b.month_year
             WHERE b.user_id = :user_id
             GROUP BY b.id, b.month_year, b.amount, b.created_at
             ORDER BY b.month_year DESC"
        );
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
