<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../service/BudgetService.php';

header('Content-Type: application/json');

SessionManager::requireAuth();
$user_id = SessionManager::getCurrentUserId();

if (!$user_id) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

try {
    $database      = new Database();
    $db            = $database->getConnection();
    $budgetService = new BudgetService($db);
    $method        = $_SERVER['REQUEST_METHOD'];

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        echo json_encode($budgetService->setBudget($user_id, $input));
        exit();
    }

    if ($method === 'GET') {
        $month_year = $_GET['month'] ?? null;
        $result     = $month_year
            ? $budgetService->getBudget($user_id, $month_year)
            : $budgetService->getBudgetHistory($user_id);
        echo json_encode($result);
        exit();
    }

    if ($method === 'DELETE') {
        $input     = json_decode(file_get_contents('php://input'), true);
        $budget_id = $input['id'] ?? $_GET['id'] ?? null;

        if (!$budget_id) {
            echo json_encode(['success' => false, 'message' => 'Budget ID is required']);
            exit();
        }

        echo json_encode($budgetService->deleteBudget($user_id, (int)$budget_id));
        exit();
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);

} catch (Exception $e) {
    error_log('Budget handler error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?>
