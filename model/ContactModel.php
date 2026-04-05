<?php
class Contact {
    public ?int    $id         = null;
    public ?string $name       = null;
    public ?string $email      = null;
    public ?string $message    = null;
    public ?string $created_at = null;

    public function __construct($db = null) {
    // db is handled by ContactRepository, not the model
    }

    public function validate(): array {
        $errors = [];

        if (empty($this->name) || strlen($this->name) < 2) {
            $errors[] = 'Name must be at least 2 characters long';
        }

        if (empty($this->email) || !filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }

        if (empty($this->message) || strlen($this->message) < 10) {
            $errors[] = 'Message must be at least 10 characters long';
        }

        return $errors;
    }
}
?>
