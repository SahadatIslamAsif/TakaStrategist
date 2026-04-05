<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../service/AnalyticsService.php';

header('Content-Type: application/json');

SessionManager::requireAuth();
$user_id = SessionManager::getCurrentUserId();

if (!$user_id) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

try {
    $database         = new Database();
    $db               = $database->getConnection();
    $analyticsService = new AnalyticsService($db);
    $chartType        = $_GET['chart'] ?? null;

    $result = $chartType
        ? $analyticsService->getChartData($user_id, $chartType)
        : $analyticsService->getAnalyticsData($user_id);

    echo json_encode($result);

} catch (Exception $e) {
    error_log('Analytics error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to load analytics data']);
}
?>
