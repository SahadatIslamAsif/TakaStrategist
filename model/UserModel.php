<?php
class User {
    public ?int    $id            = null;
    public ?string $username      = null;
    public ?string $email         = null;
    public ?string $password_hash = null;
    public ?string $full_name     = null;
    public ?string $created_at    = null;
    public ?string $updated_at    = null;

    public function __construct($db = null) {
        // db is handled by UserRepository, not the model
    }

    public function validate(): array {
        $errors = [];

        if (empty($this->username)) {
            $errors[] = 'Username is required';
        } elseif (strlen($this->username) < 3) {
            $errors[] = 'Username must be at least 3 characters';
        }

        if (empty($this->email) || !filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }

        // Only check that a password hash exists (it is already hashed at this point)
        if (empty($this->password_hash)) {
            $errors[] = 'Password is required';
        }

        return $errors;
    }
}
?>
