<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../service/AdminService.php';
require_once __DIR__ . '/../helpers/sanitize_helper.php';

header('Content-Type: application/json');

if (!SessionManager::isAdminLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

try {
    $database     = new Database();
    $db           = $database->getConnection();
    $adminService = new AdminService($db);
    $result       = $adminService->getAllMessages();

    if ($result['success'] && !empty($result['messages'])) {
        $result['messages'] = array_map(fn($msg) => [
            'id'         => (int) $msg['id'],
            'name'       => h($msg['name']),
            'email'      => h($msg['email']),
            'message'    => h($msg['message']),
            'created_at' => h($msg['created_at']),
        ], $result['messages']);
    }

    echo json_encode($result);

} catch (Exception $e) {
    error_log('Get messages error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load messages']);
}
?>
