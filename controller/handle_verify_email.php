<?php
// Handles GET /verify-email?token=XXX (link from email)
// Handles POST /api/resend-verification (resend request)

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../service/UserService.php';

$database    = new Database();
$db          = $database->getConnection();
$userService = new UserService($db);
$method      = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $token  = trim($_GET['token'] ?? '');
    $result = $userService->verifyEmail($token);

    if ($result['success']) {
        header('Location: /TakaStrategist/login?success=' . urlencode($result['message']));
    } else {
        header('Location: /TakaStrategist/login?error=' . urlencode($result['message']));
    }
    exit();
}

if ($method === 'POST') {
    header('Content-Type: application/json');

    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $email = trim($input['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please provide a valid email address']);
        exit();
    }

    echo json_encode($userService->resendVerificationEmail($email));
    exit();
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
?>
