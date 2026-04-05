<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../service/UserService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /TakaStrategist/register');
    exit();
}

try {
    $database    = new Database();
    $db          = $database->getConnection();
    $userService = new UserService($db);

    $result = $userService->register([
        'full_name'        => $_POST['full_name']        ?? '',
        'email'            => $_POST['email']            ?? '',
        'password'         => $_POST['password']         ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
    ]);

    if ($result['success']) {
        header('Location: /TakaStrategist/login?success=' . urlencode(
            'Account created! Please check your email (' . ($result['user']['email'] ?? '') .
            ') and click the verification link before logging in.'
        ));
        exit();
    }

    header('Location: /TakaStrategist/register?error=' . urlencode($result['message']));
    exit();

} catch (Exception $e) {
    error_log('Registration error: ' . $e->getMessage());
    header('Location: /TakaStrategist/register?error=' . urlencode('Registration failed. Please try again.'));
    exit();
}
?>
