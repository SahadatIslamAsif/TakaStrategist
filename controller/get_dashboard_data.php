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
    $month_year         = $_GET['month'] ?? null;

    echo json_encode($transactionService->getDashboardData($user_id, $month_year));

} catch (Exception $e) {
    error_log('Dashboard data error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load dashboard data']);
}
?>
