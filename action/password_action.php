<?php
class PasswordAction
{
    private $users;
    private $email;

    public function __construct()
    {
        $this->users = new UserClass();
        $this->email = new EmailClass();
    }

    private function validatePassword(
        $password,
        $confirmation
    ) {
        if (
            !is_string($password) ||
            strlen($password) < 8 ||
            strlen($password) > 72
        ) {
            return 'Password must contain 8 to 72 bytes.';
        }

        if ($password !== $confirmation) {
            return 'Passwords do not match.';
        }

        return null;
    }

    public function forgotPassword($data)
    {
        $email = $data['email'] ?? '';
        $email = is_string($email)
        ? strtolower(trim($email))
        : '';

        $response = [
            'success' => true,
            'message' =>
                'If an eligible account exists, password reset instructions will be sent.'
        ];

        $lastRequest = $_SESSION['last_password_request'] ?? 0;

        if (time() - $lastRequest < 60) {
            return $response;
        }

        $_SESSION['last_password_request'] = time();

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $response;
        }

        $user = $this->users->findByEmail($email);

        if (!$user || $user['status'] !== 'active') {
            return $response;
        }

        $token = bin2hex(random_bytes(32));

        $tokenHash = hash('sha256', $token);

        $expiresAt = date(
            'Y-m-d H:i:s',
            time() + 1800
        );

        $this->users->createPasswordReset(
            $user['id'],
            $tokenHash,
            $expiresAt
        );

        try {
            $this->email->sendPasswordReset(
                $user['email'],
                $user['name'],
                $token
            );

        } catch (Throwable $e) {
            error_log('Password reset email failed.');
        }

        return $response;
    }

    public function validToken($token)
    {
        if (
            !is_string($token) ||
            !preg_match('/^[a-f0-9]{64}$/D', $token)
        ) {
            return false;
        }

        return $this->users->findPasswordReset(
            hash('sha256', $token)
        ) !== null;
    }

    public function resetPassword($data)
    {
        $token = $data['token'] ?? '';
        $password = $data['password'] ?? '';
        $confirmation =
            $data['password_confirmation'] ?? '';

        if (!$this->validToken($token)) {
            return [
                'success' => false,
                'message' =>
                    'This password reset link is invalid or expired.'
            ];
        }

        $error = $this->validatePassword(
            $password,
            $confirmation
        );

        if ($error !== null) {
            return [
                'success' => false,
                'message' => $error
            ];
        }

        $updated = $this->users->resetPassword(
            hash('sha256', $token),
            Security::hashPassword($password)
        );

        if (!$updated) {
            return [
                'success' => false,
                'message' =>
                    'Password reset failed. Request a new link.'
            ];
        }

        return [
            'success' => true,
            'message' =>
                'Password reset successfully. You can now sign in.'
        ];
    }

    public function changePassword($userId, $data)
    {
        $currentPassword =
            $data['current_password'] ?? '';

        $password = $data['password'] ?? '';

        $confirmation =
            $data['password_confirmation'] ?? '';

        $hash = $this->users->getPasswordHash($userId);

        if (
            !$hash ||
            !is_string($currentPassword) ||
            !Security::verifyPassword(
                $currentPassword,
                $hash
            )
        ) {
            return [
                'success' => false,
                'message' => 'Current password is incorrect.'
            ];
        }

        $error = $this->validatePassword(
            $password,
            $confirmation
        );

        if ($error !== null) {
            return [
                'success' => false,
                'message' => $error
            ];
        }

        if (Security::verifyPassword($password, $hash)) {
            return [
                'success' => false,
                'message' =>
                    'Choose a password different from your current password.'
            ];
        }

        $this->users->updatePassword(
            $userId,
            Security::hashPassword($password)
        );

        $this->users->invalidatePasswordResets($userId);

        session_regenerate_id(true);

        return [
            'success' => true,
            'message' => 'Password changed successfully.'
        ];
    }
}
