<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../service/AdminService.php';

header('Content-Type: application/json');

if (!SessionManager::isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    $input      = json_decode(file_get_contents('php://input'), true);
    $message_id = $input['id'] ?? null;

    if (!$message_id) {
        echo json_encode(['success' => false, 'message' => 'Message ID is required']);
        exit();
    }

    $database     = new Database();
    $db           = $database->getConnection();
    $adminService = new AdminService($db);

    echo json_encode($adminService->deleteMessage((int)$message_id));

} catch (Exception $e) {
    error_log('Delete message error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to delete message']);
}
?>
