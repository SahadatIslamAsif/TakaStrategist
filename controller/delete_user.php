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
    $input   = json_decode(file_get_contents('php://input'), true);
    $user_id = $input['id'] ?? null;

    if (!$user_id) {
        echo json_encode(['success' => false, 'message' => 'User ID is required']);
        exit();
    }

    if ($user_id == SessionManager::getCurrentAdminId()) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete your own admin account']);
        exit();
    }

    $database     = new Database();
    $db           = $database->getConnection();
    $adminService = new AdminService($db);

    echo json_encode($adminService->deleteUser((int)$user_id));

} catch (Exception $e) {
    error_log('Delete user error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to delete user']);
}
?>
