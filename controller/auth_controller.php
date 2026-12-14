<?php

class AuthController extends BaseController
{
    private function requireGuest()
    {
        if (Auth::validateSession()) {
            $this->redirect(
                Auth::isStaff()
                    ? '?page=admin'
                    : '?page=account'
            );
        }
    }

    private function requireSubmission()
    {
        $this->requirePost();
        Security::requireCsrf();

        foreach ($_POST as $value) {
            if (!is_string($value)) {
                http_response_code(400);
                exit('Invalid form submission.');
            }
        }
    }

    // ========================================
    // SHARED AUTHENTICATION VIEW
    // ========================================

    private function renderAuth(
        $mode,
        $pageTitle,
        $data = []
    ) {
        $this->view('auth/auth', array_merge([
            'authMode' => $mode,
            'pageTitle' => $pageTitle,
            'errors' => [],
            'old' => [],
            'token' => ''
        ], $data));
    }

    // ========================================
    // LOGIN
    // ========================================

    public function login()
    {
        $this->requireGuest();

        $this->renderAuth(
            'login',
            'Sign In',
            [
                'old' => $_SESSION['old_input'] ?? []
            ]
        );

        unset($_SESSION['old_input']);
    }

    public function authenticate()
    {
        $this->requireGuest();
        $this->requireSubmission();

        $action = new LoginAction();

        $result = $action->execute($_POST);

        if (!$result['success']) {
            $_SESSION['old_input'] = [
                'email' => $_POST['email'] ?? ''
            ];

            $this->flash(
                'error',
                $result['message']
            );

            $this->redirect('?page=login');
        }

        unset($_SESSION['old_input']);

        $this->flash(
            'success',
            $result['message']
        );

        $this->redirect(
            '?page=' . $result['destination']
        );
    }

    // ========================================
    // REGISTRATION
    // ========================================

    public function register()
    {
        $this->requireGuest();

        $this->renderAuth(
            'register',
            'Create Account',
            [
                'errors' => $_SESSION['form_errors'] ?? [],
                'old' => $_SESSION['old_input'] ?? []
            ]
        );

        unset(
            $_SESSION['form_errors'],
            $_SESSION['old_input']
        );
    }

    public function storeRegistration()
{
    $this->requireGuest();
    $this->requireSubmission();

    $action = new RegisterAction();

    $result = $action->execute($_POST);

    if (empty($result['success'])) {

        $_SESSION['form_errors'] = $result['errors'] ?? [
            'general' => 'Registration failed. Please try again.'
        ];

        $_SESSION['old_input'] = [
            'name' => $_POST['name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'phone' => $_POST['phone'] ?? ''
        ];

        $this->redirect('?page=register');
        return;
    }

    unset(
        $_SESSION['form_errors'],
        $_SESSION['old_input']
    );

    $this->flash(
        'success',
        'Account created successfully. Please log in to continue.'
    );

    $this->redirect('?page=login');
}

    // ========================================
    // FORGOT PASSWORD
    // ========================================

    public function forgotPassword()
    {
        $this->requireGuest();

        $this->renderAuth(
            'forgot_password',
            'Forgot Password'
        );
    }

    public function sendResetLink()
    {
        $this->requireGuest();
        $this->requireSubmission();

        $action = new PasswordAction();

        $result = $action->forgotPassword($_POST);

        $this->flash(
            'success',
            $result['message']
        );

        $this->redirect('?page=forgot_password');
    }

    // ========================================
    // RESET PASSWORD
    // ========================================

    public function resetPassword()
    {
        $this->requireGuest();

        $token = $_GET['token'] ?? '';

        if (!is_string($token)) {
            $this->flash(
                'error',
                'Invalid password reset link.'
            );

            $this->redirect('?page=forgot_password');
        }

        $action = new PasswordAction();

        if (!$action->validToken($token)) {
            $this->flash(
                'error',
                'This password reset link is invalid or expired.'
            );

            $this->redirect('?page=forgot_password');
        }

        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');

        $this->renderAuth(
            'reset_password',
            'Reset Password',
            [
                'token' => $token
            ]
        );
    }

    public function processPasswordReset()
    {
        $this->requireGuest();
        $this->requireSubmission();

        $action = new PasswordAction();

        $result = $action->resetPassword($_POST);

        if (!$result['success']) {
            $this->flash(
                'error',
                $result['message']
            );

            $this->redirect(
                '?page=reset_password&token=' .
                rawurlencode($_POST['token'] ?? '')
            );
        }

        $this->flash(
            'success',
            $result['message']
        );

        $this->redirect('?page=login');
    }

    // ========================================
    // LOGOUT
    // ========================================

    public function logout()
    {
        $this->requireSubmission();

        $action = new LoginAction();

        $action->logout();

        $this->redirect('?page=login');
    }
}
