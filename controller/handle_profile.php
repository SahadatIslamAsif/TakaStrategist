<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../service/UserService.php';

header('Content-Type: application/json');

SessionManager::requireAuth();
$user_id = SessionManager::getCurrentUserId();

if (!$user_id) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

try {
    $database    = new Database();
    $db          = $database->getConnection();
    $userService = new UserService($db);
    $method      = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        echo json_encode($userService->getUserProfile($user_id));
        exit();
    }

    if ($method === 'PUT' || $method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

        $result = isset($input['current_password'])
            ? $userService->changePassword($user_id, $input)
            : $userService->updateProfile($user_id, $input);

        echo json_encode($result);
        exit();
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);

} catch (Exception $e) {
    error_log('Profile handler error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?>
