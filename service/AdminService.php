<?php
require_once __DIR__ . '/../repo/UserRepository.php';
require_once __DIR__ . '/../repo/ContactRepository.php';

class AdminService {
    private UserRepository    $userRepo;
    private ContactRepository $contactRepo;

    public function __construct($db) {
        $this->userRepo    = new UserRepository($db);
        $this->contactRepo = new ContactRepository($db);
    }

    public function adminLogin(string $email, string $password): array {
        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email and password are required'];
        }

        $admin = $this->userRepo->getByEmail($email);

        if (!$admin) {
            return ['success' => false, 'message' => 'Invalid email or password'];
        }

        if (!$this->userRepo->isAdmin($admin['id'])) {
            return ['success' => false, 'message' => 'Access denied. Admin privileges required.'];
        }

        if (password_verify($password, $admin['password_hash'])) {
            unset($admin['password_hash']);
            return ['success' => true, 'message' => 'Admin login successful', 'admin' => $admin];
        }

        return ['success' => false, 'message' => 'Invalid email or password'];
    }

    public function getAllUsers(): array {
        try {
            $users = $this->userRepo->getAllRegularUsers();
            return ['success' => true, 'users' => $users, 'total_users' => count($users)];
        } catch (Exception $e) {
            error_log('Get all users error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to retrieve users'];
        }
    }

    public function getAllMessages(): array {
        try {
            $messages = $this->contactRepo->getAll(500);
            return ['success' => true, 'messages' => $messages, 'total_messages' => count($messages)];
        } catch (Exception $e) {
            error_log('Get all messages error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to retrieve messages'];
        }
    }

    public function deleteMessage(int $message_id): array {
        try {
            return $this->contactRepo->delete($message_id)
                ? ['success' => true,  'message' => 'Message deleted successfully']
                : ['success' => false, 'message' => 'Failed to delete message'];
        } catch (Exception $e) {
            error_log('Delete message error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete message'];
        }
    }

    public function deleteUser(int $user_id): array {
        try {
            return $this->userRepo->deleteRegularUser($user_id)
                ? ['success' => true,  'message' => 'User deleted successfully']
                : ['success' => false, 'message' => 'Failed to delete user'];
        } catch (Exception $e) {
            error_log('Delete user error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to delete user'];
        }
    }
}
?>
