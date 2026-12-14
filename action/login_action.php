<?php
class LoginAction
{
    private $users;

    public function __construct()
    {
        $this->users = new UserClass();
    }

    private function isRateLimited()
    {
        $attempts = $_SESSION['login_attempts'] ?? [];

        $attempts = array_values(
            array_filter(
                $attempts,
                function ($time) {
                    return $time > time() - 900;
                }
            )
        );

        $_SESSION['login_attempts'] = $attempts;

        return count($attempts) >= 5;
    }

    private function recordFailure()
    {
        $_SESSION['login_attempts'][] = time();
    }

    public function execute($data)
    {
        if ($this->isRateLimited()) {
            return [
                'success' => false,
                'message' =>
                    'Too many login attempts. Try again in 15 minutes.'
            ];
        }

        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';
        if (!is_string($email)) {
            $this->recordFailure();
            return [
                'success' => false,
                'message' => 'Invalid email or password.'
            ];
        }
        $email = strtolower(trim($email));
        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !is_string($password) ||
            $password === '' ||
            strlen($password) > 72
        ) {
            $this->recordFailure();

            return [
                'success' => false,
                'message' => 'Invalid email or password.'
            ];
        }

        $user = $this->users->findByEmail($email);

        // Perform a password check even when no user exists.
        $hash = $user['password'] ??
            '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

        $validPassword = Security::verifyPassword(
            $password,
            $hash
        );

        if (
            !$user ||
            !$validPassword ||
            $user['status'] !== 'active'
        ) {
            $this->recordFailure();

            return [
                'success' => false,
                'message' => 'Invalid email or password.'
            ];
        }

        unset($_SESSION['login_attempts']);

        if (password_needs_rehash(
            $user['password'],
            PASSWORD_DEFAULT
        )) {
            $this->users->updatePassword(
                $user['id'],
                Security::hashPassword($password)
            );
        }

        $this->users->updateLastLogin($user['id']);

        Auth::login($user);

        return [
            'success' => true,
            'message' => 'Welcome back!',
            'destination' => Auth::isStaff()
                ? 'admin'
                : 'account'
        ];
    }

    public function logout()
    {
        Auth::logout();

        return [
            'success' => true,
            'message' => 'You have been logged out.'
        ];
    }
}
