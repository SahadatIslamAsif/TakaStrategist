<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../service/TransactionService.php';

header('Content-Type: application/json');

try {
    $database           = new Database();
    $db                 = $database->getConnection();
    $transactionService = new TransactionService($db);
    $type               = $_GET['type'] ?? null;

    echo json_encode($transactionService->getCategories($type));

} catch (Exception $e) {
    error_log('Get categories error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load categories']);
}
?>
