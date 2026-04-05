<?php
require_once __DIR__ . '/../model/UserModel.php';
require_once __DIR__ . '/../repo/UserRepository.php';
require_once __DIR__ . '/../service/MailService.php';
require_once __DIR__ . '/../config/env.php';

class UserService {
    private UserRepository $userRepo;
    private MailService    $mailService;

    public function __construct($db) {
        $this->userRepo    = new UserRepository($db);
        $this->mailService = new MailService();
    }

    private function validatePassword(string $password): array {
        return [
            'length'    => strlen($password) >= 8,
            'uppercase' => (bool) preg_match('/[A-Z]/', $password),
            'lowercase' => (bool) preg_match('/[a-z]/', $password),
            'number'    => (bool) preg_match('/[0-9]/', $password),
            'special'   => (bool) preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $password),
        ];
    }

    public function register(array $userData): array {
        if (empty($userData['email']) || empty($userData['password']) || empty($userData['confirm_password'])) {
            return ['success' => false, 'message' => 'All fields are required'];
        }

        if (!filter_var($userData['email'], FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Please enter a valid email address'];
        }

        if ($userData['password'] !== $userData['confirm_password']) {
            return ['success' => false, 'message' => 'Passwords do not match'];
        }

        $checks = $this->validatePassword($userData['password']);

        if (!$checks['length']) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters long'];
        }

        if (!$checks['uppercase'] || !$checks['lowercase'] || !$checks['number'] || !$checks['special']) {
            return ['success' => false, 'message' => 'Password must contain at least one uppercase letter, lowercase letter, number and special character'];
        }

        if ($this->userRepo->emailExists($userData['email'])) {
            return ['success' => false, 'message' => 'This email is already registered. Please use a different email or login.'];
        }

        $user                = new User();
        $user->username      = strtolower(trim($userData['email']));
        $user->email         = trim($userData['email']);
        $user->password_hash = password_hash($userData['password'], PASSWORD_DEFAULT);
        $user->full_name     = trim($userData['full_name'] ?? '');
        $user->created_at    = date('Y-m-d H:i:s');

        $errors = $user->validate();
        if (!empty($errors)) {
            return ['success' => false, 'message' => implode(', ', $errors)];
        }

        $user_id = $this->userRepo->create($user);

        if (!$user_id) {
            return ['success' => false, 'message' => 'Registration failed. Please try again.'];
        }

        $token     = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 86400);

        $this->userRepo->createVerificationToken($user_id, $token, $expiresAt);

        $emailSent = $this->mailService->sendVerificationEmail(
            $user->email,
            $user->full_name ?: $user->email,
            $token
        );

        return [
            'success'               => true,
            'message'               => 'Registration successful! Please check your email to verify your account.',
            'email_sent'            => $emailSent,
            'user_id'               => $user_id,
            'requires_verification' => true,
            'user'                  => [
                'id'        => $user_id,
                'username'  => $user->username,
                'email'     => $user->email,
                'full_name' => $user->full_name,
            ],
        ];
    }

    public function login(string $email, string $password): array {
        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email and password are required'];
        }

        $user = $this->userRepo->getByEmail($email);

        if ($user && password_verify($password, $user['password_hash'])) {
            if (!$this->userRepo->isEmailVerified((int)$user['id'])) {
                return [
                    'success'               => false,
                    'requires_verification' => true,
                    'message'               => 'Please verify your email address before logging in. Check your inbox for the verification link.',
                    'email'                 => $email,
                ];
            }

            unset($user['password_hash']);
            return ['success' => true, 'message' => 'Login successful', 'user' => $user];
        }

        return ['success' => false, 'message' => 'Invalid email or password'];
    }

    public function verifyEmail(string $token): array {
        if (empty($token)) {
            return ['success' => false, 'message' => 'Verification token is required'];
        }

        $record = $this->userRepo->findVerificationToken($token);

        if (!$record) {
            return ['success' => false, 'message' => 'Invalid verification link. Please request a new one.'];
        }

        if ($record['used']) {
            return ['success' => false, 'message' => 'This verification link has already been used. You can log in now.'];
        }

        if (strtotime($record['expires_at']) < time()) {
            return ['success' => false, 'message' => 'This verification link has expired. Please register again or contact support.'];
        }

        $ok = $this->userRepo->markEmailVerified((int)$record['user_id'], $token);

        return $ok
            ? ['success' => true,  'message' => 'Email verified successfully! You can now log in.']
            : ['success' => false, 'message' => 'Verification failed. Please try again.'];
    }

    public function resendVerificationEmail(string $email): array {
        $user = $this->userRepo->getByEmail($email);

        // Always return success to avoid email enumeration
        if (!$user) {
            return ['success' => true, 'message' => 'If that email is registered and unverified, a new link has been sent.'];
        }

        if ($this->userRepo->isEmailVerified((int)$user['id'])) {
            return ['success' => false, 'message' => 'This email is already verified. Please log in.'];
        }

        $token     = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 86400);
        $this->userRepo->createVerificationToken((int)$user['id'], $token, $expiresAt);

        $this->mailService->sendVerificationEmail(
            $user['email'],
            $user['full_name'] ?: $user['email'],
            $token
        );

        return ['success' => true, 'message' => 'If that email is registered and unverified, a new link has been sent.'];
    }

    public function getUserProfile(int $user_id): array {
        try {
            $user = $this->userRepo->getById($user_id);
            return $user
                ? ['success' => true,  'user' => $user]
                : ['success' => false, 'message' => 'User not found'];
        } catch (Exception $e) {
            error_log('Get user profile error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to retrieve user profile'];
        }
    }

    public function updateProfile(int $user_id, array $profileData): array {
        try {
            if (empty($profileData['full_name']) || strlen(trim($profileData['full_name'])) < 2) {
                return ['success' => false, 'message' => 'Name must be at least 2 characters long'];
            }

            $result = $this->userRepo->updateProfile($user_id, trim($profileData['full_name']));

            return $result
                ? ['success' => true,  'message' => 'Profile updated successfully']
                : ['success' => false, 'message' => 'Failed to update profile'];
        } catch (Exception $e) {
            error_log('Update profile error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update profile'];
        }
    }

    public function changePassword(int $user_id, array $passwordData): array {
        try {
            if (empty($passwordData['current_password']) ||
                empty($passwordData['new_password'])     ||
                empty($passwordData['confirm_password'])) {
                return ['success' => false, 'message' => 'All password fields are required'];
            }

            if ($passwordData['new_password'] !== $passwordData['confirm_password']) {
                return ['success' => false, 'message' => 'New passwords do not match'];
            }

            $checks = $this->validatePassword($passwordData['new_password']);

            if (!$checks['length']) {
                return ['success' => false, 'message' => 'New password must be at least 8 characters long'];
            }

            if (!$checks['uppercase'] || !$checks['lowercase'] || !$checks['number'] || !$checks['special']) {
                return ['success' => false, 'message' => 'New password must contain uppercase, lowercase, number and special character'];
            }

            if ($passwordData['new_password'] === $passwordData['current_password']) {
                return ['success' => false, 'message' => 'New password must be different from current password'];
            }

            $currentHash = $this->userRepo->getPasswordHash($user_id);

            if (!$currentHash) {
                return ['success' => false, 'message' => 'User not found'];
            }

            if (!password_verify($passwordData['current_password'], $currentHash)) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }

            $result = $this->userRepo->updatePassword($user_id, password_hash($passwordData['new_password'], PASSWORD_DEFAULT));

            return $result
                ? ['success' => true,  'message' => 'Password changed successfully']
                : ['success' => false, 'message' => 'Failed to change password'];
        } catch (Exception $e) {
            error_log('Change password error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to change password'];
        }
    }
}
?>
