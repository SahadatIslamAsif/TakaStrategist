<?php
class CategoryRepository {
    public $conn;
    private string $table = 'categories';

    public function __construct($db) {
        $this->conn = $db;
    }

    // Returns global (non-user-specific) categories. Pass type to filter by 'income' or 'expense'.
    public function getAllByType(?string $type = null): array {
        $query = "SELECT * FROM {$this->table} WHERE user_id IS NULL";

        if ($type) {
            $query .= ' AND type = :type';
        }

        $query .= ' ORDER BY type, name';

        $stmt = $this->conn->prepare($query);

        if ($type) {
            $stmt->bindParam(':type', $type);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $category_id): array|false {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table} WHERE id = :id"
        );
        $stmt->bindParam(':id', $category_id);
        $stmt->execute();
        return $stmt->rowCount() > 0 ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    }
}
?>
