<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../service/TransactionService.php';

header('Content-Type: application/json');

SessionManager::requireAuth();
$user_id = SessionManager::getCurrentUserId();

if (!$user_id) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

try {
    $database           = new Database();
    $db                 = $database->getConnection();
    $transactionService = new TransactionService($db);
    $method             = $_SERVER['REQUEST_METHOD'];

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        echo json_encode($transactionService->createTransaction($user_id, $input));
        exit();
    }

    if ($method === 'GET') {
        $month_year = $_GET['month'] ?? null;
        echo json_encode($transactionService->getUserTransactions($user_id, $month_year));
        exit();
    }

    if ($method === 'DELETE') {
        $input          = json_decode(file_get_contents('php://input'), true);
        $transaction_id = $input['id'] ?? $_GET['id'] ?? null;

        if (!$transaction_id) {
            echo json_encode(['success' => false, 'message' => 'Transaction ID is required']);
            exit();
        }

        echo json_encode($transactionService->deleteTransaction($user_id, (int)$transaction_id));
        exit();
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);

} catch (Exception $e) {
    error_log('Transaction handler error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?>
