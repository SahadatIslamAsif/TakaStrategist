<?php
class UserRepository {
    public $conn;
    private string $table = 'users';

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($user): int|false {
        $stmt = $this->conn->prepare(
            "INSERT INTO {$this->table}
             (username, email, password_hash, full_name, created_at)
             VALUES (:username, :email, :password_hash, :full_name, :created_at)"
        );
        $stmt->bindParam(':username',      $user->username);
        $stmt->bindParam(':email',         $user->email);
        $stmt->bindParam(':password_hash', $user->password_hash);
        $stmt->bindParam(':full_name',     $user->full_name);
        $stmt->bindParam(':created_at',    $user->created_at);

        return $stmt->execute() ? $this->conn->lastInsertId() : false;
    }

    public function getByEmail(string $email): array|false {
        $stmt = $this->conn->prepare(
            "SELECT id, username, email, password_hash, full_name, created_at
             FROM {$this->table}
             WHERE email = :email AND status = 'active'"
        );
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        return $stmt->rowCount() > 0 ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    }

    public function getById(int $id): array|false {
        $stmt = $this->conn->prepare(
            "SELECT id, username, email, full_name, created_at
             FROM {$this->table}
             WHERE id = :id AND status = 'active'"
        );
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->rowCount() > 0 ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
    }

    public function getPasswordHash(int $user_id): ?string {
        $stmt = $this->conn->prepare(
            "SELECT password_hash FROM {$this->table} WHERE id = :id"
        );
        $stmt->execute([':id' => $user_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['password_hash'] : null;
    }

    public function isAdmin(int $user_id): bool {
        $stmt = $this->conn->prepare(
            "SELECT is_admin FROM {$this->table} WHERE id = :id"
        );
        $stmt->execute([':id' => $user_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row && (bool) $row['is_admin'];
    }

    public function emailExists(string $email): bool {
        $stmt = $this->conn->prepare(
            "SELECT id FROM {$this->table} WHERE email = :email"
        );
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function usernameExists(string $username): bool {
        $stmt = $this->conn->prepare(
            "SELECT id FROM {$this->table} WHERE username = :username"
        );
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function updateProfile(int $user_id, string $full_name): bool {
        $stmt = $this->conn->prepare(
            "UPDATE {$this->table}
             SET full_name = :full_name, updated_at = NOW()
             WHERE id = :id"
        );
        $stmt->bindParam(':full_name', $full_name);
        $stmt->bindParam(':id',        $user_id);
        return $stmt->execute();
    }

    public function updatePassword(int $user_id, string $new_password_hash): bool {
        $stmt = $this->conn->prepare(
            "UPDATE {$this->table}
             SET password_hash = :password_hash, updated_at = NOW()
             WHERE id = :id"
        );
        $stmt->bindParam(':password_hash', $new_password_hash);
        $stmt->bindParam(':id',            $user_id);
        return $stmt->execute();
    }

    // Returns all non-admin users ordered by registration date.
    public function getAllRegularUsers(): array {
        $stmt = $this->conn->prepare(
            "SELECT id, email, full_name, created_at, status
             FROM {$this->table}
             WHERE is_admin = 0
             ORDER BY created_at DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Deletes a non-admin user by ID. Admins cannot be deleted with this method.
    public function deleteRegularUser(int $user_id): bool {
        $stmt = $this->conn->prepare(
            "DELETE FROM {$this->table} WHERE id = :id AND is_admin = 0"
        );
        $stmt->bindParam(':id', $user_id);
        return $stmt->execute();
    }

    // Email verification methods

    public function createVerificationToken(int $user_id, string $token, string $expiresAt): bool {
        $this->conn->prepare(
            "DELETE FROM email_verifications WHERE user_id = :uid"
        )->execute([':uid' => $user_id]);

        $stmt = $this->conn->prepare(
            "INSERT INTO email_verifications (user_id, token, expires_at)
             VALUES (:uid, :token, :expires)"
        );
        return $stmt->execute([
            ':uid'     => $user_id,
            ':token'   => $token,
            ':expires' => $expiresAt,
        ]);
    }

    public function findVerificationToken(string $token): array|false {
        $stmt = $this->conn->prepare(
            "SELECT ev.*, u.email, u.full_name
             FROM email_verifications ev
             JOIN users u ON u.id = ev.user_id
             WHERE ev.token = :token"
        );
        $stmt->execute([':token' => $token]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function markEmailVerified(int $user_id, string $token): bool {
        $this->conn->prepare(
            "UPDATE email_verifications SET used = 1 WHERE token = :token"
        )->execute([':token' => $token]);

        $stmt = $this->conn->prepare(
            "UPDATE {$this->table}
             SET email_verified = 1, email_verified_at = NOW(), updated_at = NOW()
             WHERE id = :id"
        );
        return $stmt->execute([':id' => $user_id]);
    }

    public function isEmailVerified(int $user_id): bool {
        $stmt = $this->conn->prepare(
            "SELECT email_verified FROM {$this->table} WHERE id = :id"
        );
        $stmt->execute([':id' => $user_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row && (bool) $row['email_verified'];
    }
}
?>
