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
    $result       = $adminService->getAllUsers();

    if ($result['success'] && !empty($result['users'])) {
        $result['users'] = array_map(fn($user) => [
            'id'         => (int) $user['id'],
            'email'      => h($user['email']),
            'full_name'  => h($user['full_name']),
            'status'     => h($user['status']),
            'created_at' => h($user['created_at']),
        ], $result['users']);
    }

    echo json_encode($result);

} catch (Exception $e) {
    error_log('Get users error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load users']);
}
?>
