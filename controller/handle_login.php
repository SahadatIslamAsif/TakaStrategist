<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../service/UserService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /TakaStrategist/login');
    exit();
}

try {
    $database = new Database();
    $db       = $database->getConnection();

    $userService = new UserService($db);

    $email    = $_POST['email']    ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember_me']) && $_POST['remember_me'] == '1';

    $result = $userService->login($email, $password);

    if ($result['success']) {
        // Block admin accounts from the regular login form
        $stmt = $db->prepare("SELECT is_admin FROM users WHERE id = :id");
        $stmt->execute([':id' => $result['user']['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && $row['is_admin'] == 1) {
            header('Location: /TakaStrategist/login?error=' . urlencode('Please use the admin login page.'));
            exit();
        }

        SessionManager::loginUser($result['user']);

        if ($remember) {
            $token   = bin2hex(random_bytes(32));
            $userId  = $result['user']['id'];
            $expires = time() + (30 * 24 * 60 * 60);

            $db->prepare("DELETE FROM remember_tokens WHERE user_id = :uid")->execute([':uid' => $userId]);
            $db->prepare("INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (:uid, :token, :expires)")
               ->execute([':uid' => $userId, ':token' => $token, ':expires' => date('Y-m-d H:i:s', $expires)]);

            setcookie('bb_remember', $token, [
                'expires'  => $expires,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        header('Location: /TakaStrategist/dashboard');
        exit();
    }

    header('Location: /TakaStrategist/login?error=' . urlencode($result['message']));
    exit();

} catch (Exception $e) {
    error_log('Login error: ' . $e->getMessage());
    header('Location: /TakaStrategist/login?error=' . urlencode('Login failed. Please try again.'));
    exit();
}
?>
