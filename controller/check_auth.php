<?php
require_once __DIR__ . '/../config/session.php';

header('Content-Type: application/json');

$type     = $_GET['type'] ?? 'user';
$response = ['type' => $type, 'session_id' => session_id()];

if ($type === 'admin') {
    $authenticated            = SessionManager::isAdminLoggedIn();
    $response['authenticated'] = $authenticated;
    if ($authenticated) {
        $response['admin_id']    = SessionManager::getCurrentAdminId();
        $response['admin_email'] = SessionManager::getCurrentAdminEmail();
        $response['admin_name']  = SessionManager::getCurrentAdminName();
    }
} else {
    $authenticated            = SessionManager::isLoggedIn();
    $response['authenticated'] = $authenticated;
    if ($authenticated) {
        $response['user_id']  = SessionManager::getCurrentUserId();
        $response['email']    = SessionManager::getCurrentUserEmail();
        $response['username'] = SessionManager::getCurrentUserName();
    }
}

echo json_encode($response);
?>
