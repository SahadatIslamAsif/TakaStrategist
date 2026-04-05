<?php
class Transaction {
    public ?int    $id               = null;
    public ?int    $user_id          = null;
    public ?float  $amount           = null;
    public ?string $type             = null;
    public ?int    $category_id      = null;
    public ?string $description      = null;
    public ?string $transaction_date = null;
    public ?string $created_at       = null;

    public function __construct($db = null) {
        // db is handled by TransactionRepository, not the model
    }

    public function validate(): array {
        $errors = [];

        if (empty($this->user_id)) {
            $errors[] = 'User ID is required';
        }

        if (empty($this->amount) || $this->amount <= 0) {
            $errors[] = 'Valid amount is required';
        }

        if (!in_array($this->type, ['income', 'expense'])) {
            $errors[] = 'Transaction type must be income or expense';
        }

        if (empty($this->category_id)) {
            $errors[] = 'Category is required';
        }

        if (empty($this->transaction_date)) {
            $errors[] = 'Transaction date is required';
        }

        return $errors;
    }
}
?>
