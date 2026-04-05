<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../service/ContactService.php';

header('Content-Type: application/json');

try {
    $database       = new Database();
    $db             = $database->getConnection();
    $contactService = new ContactService($db);
    $method         = $_SERVER['REQUEST_METHOD'];

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        echo json_encode($contactService->submitContactMessage($input));
        exit();
    }

    if ($method === 'GET') {
        echo json_encode($contactService->getContactMessages());
        exit();
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);

} catch (Exception $e) {
    error_log('Contact handler error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?>
