<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../service/AdminService.php';

ob_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    header('Location: /TakaStrategist/admin/login');
    exit();
}

$email    = trim($_POST['email']    ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    ob_end_clean();
    header('Location: /TakaStrategist/admin/login?error=Email+and+password+required');
    exit();
}

$database = new Database();
$db       = $database->getConnection();

if (!$db) {
    ob_end_clean();
    header('Location: /TakaStrategist/admin/login?error=Database+connection+failed');
    exit();
}

$adminService = new AdminService($db);
$result       = $adminService->adminLogin($email, $password);

if ($result['success']) {
    SessionManager::loginAdmin($result['admin']);
    ob_end_clean();
    header('Location: /TakaStrategist/admin');
    exit();
}

ob_end_clean();
header('Location: /TakaStrategist/admin/login?error=' . urlencode($result['message']));
exit();
?>
