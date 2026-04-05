<?php
// Two-step password reset.
// Step 1 POST { step:"request", email }   - generates token, sends reset email
// Step 2 POST { step:"reset", token, new_password, confirm_password } - updates password

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../service/MailService.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$step  = $input['step'] ?? 'request';

try {
    $database = new Database();
    $db       = $database->getConnection();

    if ($step === 'request') {
        $email = trim($input['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
            exit;
        }

        $stmt = $db->prepare("SELECT id, full_name FROM users WHERE email = :email AND status = 'active'");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'No account found with that email address. Please check and try again.']);
            exit;
        }

        $token     = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 3600);

        $db->exec("
            CREATE TABLE IF NOT EXISTS password_resets (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                user_id    INT NOT NULL,
                token      VARCHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                used       TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_token (token),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )
        ");

        $db->prepare("DELETE FROM password_resets WHERE user_id = :uid")->execute([':uid' => $user['id']]);
        $db->prepare("INSERT INTO password_resets (user_id, token, expires_at) VALUES (:uid, :token, :expires)")
           ->execute([':uid' => $user['id'], ':token' => $token, ':expires' => $expiresAt]);

        $mailService = new MailService();
        $emailSent   = $mailService->sendPasswordResetEmail($email, $user['full_name'] ?: $email, $token);

        $response = [
            'success' => true,
            'message' => 'A password reset link has been sent to your email. Check your inbox (and spam folder).',
        ];

        // In local dev only, show the token on screen if email failed
        if (env('APP_ENV', 'local') === 'local' && !$emailSent) {
            $response['token']    = $token;
            $response['dev_note'] = 'Email sending failed. Token shown for local testing only.';
        }

        echo json_encode($response);
        exit;
    }

    if ($step === 'reset') {
        $token      = trim($input['token']           ?? '');
        $newPwd     = $input['new_password']         ?? '';
        $confirmPwd = $input['confirm_password']     ?? '';

        if (empty($token) || empty($newPwd) || empty($confirmPwd)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            exit;
        }

        if ($newPwd !== $confirmPwd) {
            echo json_encode(['success' => false, 'message' => 'Passwords do not match']);
            exit;
        }

        if (strlen($newPwd) < 8) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters']);
            exit;
        }

        if (!preg_match('/[A-Z]/', $newPwd) || !preg_match('/[a-z]/', $newPwd) ||
            !preg_match('/[0-9]/', $newPwd) || !preg_match('/[!@#$%^&*()\-_=+\[\]{};:\'",.<>?\/\\|]/', $newPwd)) {
            echo json_encode(['success' => false, 'message' => 'Password must contain uppercase, lowercase, number and special character']);
            exit;
        }

        $stmt = $db->prepare("SELECT user_id, expires_at, used FROM password_resets WHERE token = :token");
        $stmt->execute([':token' => $token]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$reset) {
            echo json_encode(['success' => false, 'message' => 'Invalid or expired reset link']);
            exit;
        }
        if ($reset['used']) {
            echo json_encode(['success' => false, 'message' => 'This link has already been used']);
            exit;
        }
        if (strtotime($reset['expires_at']) < time()) {
            echo json_encode(['success' => false, 'message' => 'Reset link has expired. Please request a new one.']);
            exit;
        }

        $hash = password_hash($newPwd, PASSWORD_DEFAULT);
        $db->prepare("UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE id = :uid")
           ->execute([':hash' => $hash, ':uid' => $reset['user_id']]);

        $db->prepare("UPDATE password_resets SET used = 1 WHERE token = :token")
           ->execute([':token' => $token]);

        echo json_encode(['success' => true, 'message' => 'Password reset successfully! You can now log in.']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid step']);

} catch (Exception $e) {
    error_log('Forgot password error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
?>
