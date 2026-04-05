<?php
class Budget {
    public ?int    $id         = null;
    public ?int    $user_id    = null;
    public ?string $month_year = null;
    public ?float  $amount     = null;
    public ?string $created_at = null;

    public function __construct($db = null) {
        // db is handled by BudgetRepository, not the model
    }

    public function validate(): array {
        $errors = [];

        if (empty($this->user_id)) {
            $errors[] = 'User ID is required';
        }

        if (empty($this->month_year)) {
            $errors[] = 'Month is required';
        } elseif (!preg_match('/^\d{4}-\d{2}$/', $this->month_year)) {
            $errors[] = 'Month format must be YYYY-MM';
        }

        if (empty($this->amount) || $this->amount <= 0) {
            $errors[] = 'Valid budget amount is required';
        }

        return $errors;
    }
}
?>
