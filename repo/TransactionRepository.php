<?php
class TransactionRepository {
    public $conn;
    private string $table = 'transactions';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($transaction): int|false {
        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table}
             (user_id, amount, type, category_id, description, transaction_date, created_at)
             VALUES (:user_id, :amount, :type, :category_id, :description, :transaction_date, :created_at)"
        );
        $stmt->bindParam(':user_id',          $transaction->user_id);
        $stmt->bindParam(':amount',           $transaction->amount);
        $stmt->bindParam(':type',             $transaction->type);
        $stmt->bindParam(':category_id',      $transaction->category_id);
        $stmt->bindParam(':description',      $transaction->description);
        $stmt->bindParam(':transaction_date', $transaction->transaction_date);
        $stmt->bindParam(':created_at',       $transaction->created_at);

        return $stmt->execute() ? $this->conn->lastInsertId() : false;
    }

    public function getByUserId(int $user_id, ?int $limit = null, int $offset = 0): array {
        $query = "SELECT t.*, c.name as category_name
                  FROM {$this->table} t
                  LEFT JOIN categories c ON t.category_id = c.id
                  WHERE t.user_id = :user_id
                  ORDER BY t.transaction_date DESC, t.created_at DESC";

        if ($limit) {
            $query .= ' LIMIT :limit OFFSET :offset';
        }

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);

        if ($limit) {
            $stmt->bindParam(':limit',  $limit,  PDO::PARAM_INT);
            $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByMonth(int $user_id, string $month_year): array {
        $stmt = $this->conn->prepare(
            "SELECT t.*, c.name as category_name
             FROM {$this->table} t
             LEFT JOIN categories c ON t.category_id = c.id
             WHERE t.user_id = :user_id
               AND DATE_FORMAT(t.transaction_date, '%Y-%m') = :month_year
             ORDER BY t.transaction_date DESC"
        );
        $stmt->bindParam(':user_id',    $user_id);
        $stmt->bindParam(':month_year', $month_year);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSummary(int $user_id, ?string $month_year = null): array {
        $query  = "SELECT type, SUM(amount) as total_amount, COUNT(*) as transaction_count
                   FROM {$this->table}
                   WHERE user_id = :user_id";
        $params = [':user_id' => $user_id];

        if ($month_year) {
            $query .= " AND DATE_FORMAT(transaction_date, '%Y-%m') = :month_year";
            $params[':month_year'] = $month_year;
        }

        $query .= ' GROUP BY type';

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getCategoryBreakdown(int $user_id, string $type, ?string $month_year = null): array {
        $query  = "SELECT c.name as category_name, SUM(t.amount) as total_amount, COUNT(*) as transaction_count
                   FROM {$this->table} t
                   JOIN categories c ON t.category_id = c.id
                   WHERE t.user_id = :user_id AND t.type = :type";
        $params = [':user_id' => $user_id, ':type' => $type];

        if ($month_year) {
            $query .= " AND DATE_FORMAT(t.transaction_date, '%Y-%m') = :month_year";
            $params[':month_year'] = $month_year;
        }

        $query .= ' GROUP BY c.id, c.name ORDER BY total_amount DESC';

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMonthlySummary(int $user_id): array {
        $stmt = $this->conn->prepare(
            "SELECT
               DATE_FORMAT(transaction_date, '%Y-%m') as month_year,
               SUM(CASE WHEN type = 'income'  THEN amount ELSE 0 END) as total_income,
               SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense,
               COUNT(*) as transaction_count
             FROM {$this->table}
             WHERE user_id = :user_id
             GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
             ORDER BY month_year DESC"
        );
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function delete(int $transaction_id, int $user_id): bool {
        $stmt = $this->conn->prepare(
            "DELETE FROM {$this->table}
             WHERE id = :id AND user_id = :user_id"
        );
        $stmt->bindParam(':id',      $transaction_id);
        $stmt->bindParam(':user_id', $user_id);
        return $stmt->execute();
    }

    public function getById(int $transaction_id, int $user_id): array|false {
        $stmt = $this->conn->prepare(
            "SELECT t.*, c.name as category_name
             FROM {$this->table} t
             LEFT JOIN categories c ON t.category_id = c.id
             WHERE t.id = :id AND t.user_id = :user_id"
        );
        $stmt->bindParam(':id',      $transaction_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->rowCount() > 0 ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    }
}
?>
