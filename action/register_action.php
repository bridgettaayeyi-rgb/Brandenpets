<?php
class RegisterAction
{
    private $users;
    private $validator;
    private $email;

    public function __construct()
    {
        $this->users = new UserClass();
        $this->validator = new ValidatorClass();
        $this->email = new EmailClass();
    }

    public function execute($data)
    {
        $fields = [
            'name',
            'email',
            'phone',
            'password',
            'password_confirmation',
            'accept_terms'
        ];
        
        foreach ($fields as $field) {
            if (
                isset($data[$field]) &&
                !is_string($data[$field])
            ) {
                return [
                    'success' => false,
                    'errors' => [
                        $field => 'Invalid input.'
                    ]
                ];
            }
        }
        $name = trim($data['name'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $phone = trim($data['phone'] ?? '');
        $password = $data['password'] ?? '';
        $confirmation = $data['password_confirmation'] ?? '';

        $errors = [];

        if ($name === '' || mb_strlen($name) > 150) {
            $errors['name'] = 'Enter a valid full name.';
        }

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 191
        ) {
            $errors['email'] = 'Enter a valid email address.';
        }

        if (
            $phone !== '' &&
            !preg_match('/^\+?[0-9]{9,15}$/D', $phone)
        ) {
            $errors['phone'] = 'Enter a valid phone number.';
        }

        if (
            !is_string($password) ||
            strlen($password) < 8 ||
            strlen($password) > 72
        ) {
            $errors['password'] =
                'Password must contain 8 to 72 bytes.';
        }

        if ($password !== $confirmation) {
            $errors['password_confirmation'] =
                'Passwords do not match.';
        }

        if (($data['accept_terms'] ?? '') !== '1') {
            $errors['accept_terms'] =
                'You must accept the terms and conditions.';
        }

        if (
            !isset($errors['email']) &&
            $this->users->emailExists($email)
        ) {
            $errors['email'] =
                'Unable to register with this email address.';
        }

        if (!empty($errors)) {
            return [
                'success' => false,
                'errors' => $errors
            ];
        }

        try {
            $userId = $this->users->create(
                $name,
                $email,
                $phone ?: null,
                Security::hashPassword($password)
            );

        } catch (mysqli_sql_exception $e) {
            if ((int) $e->getCode() === 1062) {
                return [
                    'success' => false,
                    'errors' => [
                        'email' =>
                            'Unable to register with this email address.'
                    ]
                ];
            }

            throw $e;
        }

        try {
            $this->email->sendWelcome($email, $name);

        } catch (Throwable $e) {
            error_log('Welcome email delivery failed.');
        }

        return [
            'success' => true,
            'user_id' => $userId,
            'message' => 'Your account has been created successfully. Please log in.',
            'destination' => 'login'
        ];
    }
}
