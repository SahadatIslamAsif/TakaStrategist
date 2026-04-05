<?php
class ContactRepository {
    public $conn;
    private string $table = 'contact_messages';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($contact): int|false {
        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table}
             SET name = :name, email = :email, message = :message, created_at = :created_at"
        );
        $stmt->bindParam(':name',       $contact->name);
        $stmt->bindParam(':email',      $contact->email);
        $stmt->bindParam(':message',    $contact->message);
        $stmt->bindParam(':created_at', $contact->created_at);

        return $stmt->execute() ? $this->conn->lastInsertId() : false;
    }

    public function getAll(int $limit = 50): array {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table}
             ORDER BY created_at DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): array|false {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table} WHERE id = :id"
        );
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function delete(int $id): bool {
        $stmt = $this->conn->prepare(
            "DELETE FROM {$this->table} WHERE id = :id"
        );
        $stmt->bindParam(':id', $id);
        return $stmt->execute();
    }
}
?>
