<?php

require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/security.php';

class EmailClass
{
    private $senderEmail;
    private $senderName;

    public function __construct()
    {
        $this->senderEmail = defined('MAIL_FROM_ADDRESS')
            ? MAIL_FROM_ADDRESS
            : '';

        $this->senderName = defined('MAIL_FROM_NAME')
            ? MAIL_FROM_NAME
            : APP_NAME;
    }

    // Send an email
    public function send($to, $subject, $message)
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if (
            !filter_var(
                $this->senderEmail,
                FILTER_VALIDATE_EMAIL
            )
        ) {
            error_log('Email sender is not configured.');

            return false;
        }

        // Prevent email header injection
        foreach (
            [$to, $subject, $this->senderName,
             $this->senderEmail] as $value
        ) {
            if (preg_match('/[\r\n]/', $value)) {
                return false;
            }
        }

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $this->senderName .
                ' <' . $this->senderEmail . '>',
            'Reply-To: ' . $this->senderEmail
        ];

        return mail(
            $to,
            $subject,
            $message,
            implode("\r\n", $headers)
        );
    }

    // Reusable branded email layout
    private function template(
        $heading,
        $body,
        $buttonText = null,
        $buttonUrl = null
    ) {
        $heading = Security::escape($heading);

        $button = '';

        if ($buttonText && $buttonUrl) {
            $buttonText = Security::escape($buttonText);
            $buttonUrl = Security::escape($buttonUrl);

            $button = "
                <p style='margin:30px 0;'>
                    <a href='{$buttonUrl}'
                       style='background:#5A3E2B;
                              color:#ffffff;
                              padding:14px 25px;
                              border-radius:6px;
                              text-decoration:none;'>
                        {$buttonText}
                    </a>
                </p>
            ";
        }

        $year = date('Y');

        return "
        <!DOCTYPE html>
        <html>
        <body style='margin:0;
                     padding:25px;
                     background:#F5EFE6;
                     font-family:Arial,sans-serif;'>

            <div style='max-width:600px;
                        margin:auto;
                        background:#ffffff;
                        border-radius:12px;
                        overflow:hidden;'>

                <div style='background:#5A3E2B;
                            color:#ffffff;
                            padding:25px;
                            text-align:center;'>

                    <h1>brandenpets</h1>

                    <p>Look Good, Feel Great</p>
                </div>

                <div style='padding:30px;
                            color:#333333;
                            line-height:1.7;'>

                    <h2 style='color:#5A3E2B;'>
                        {$heading}
                    </h2>

                    {$body}

                    {$button}

                    <p>
                        Warm regards,<br>
                        The brandenpets Team
                    </p>
                </div>

                <div style='background:#E4D9CC;
                            padding:20px;
                            text-align:center;
                            font-size:12px;'>

                    &copy; {$year} brandenpets.
                    All rights reserved.
                </div>

            </div>

        </body>
        </html>";
    }

    // Welcome email
    public function sendWelcome($email, $name)
    {
        $name = Security::escape($name);

        $body = "
            <p>Hello {$name},</p>

            <p>Welcome to the brandenpets community!</p>

            <p>Explore our pet-care products, grooming
            services, training programmes and helpful
            resources for your furry companions.</p>
        ";

        return $this->send(
            $email,
            'Welcome to brandenpets',
            $this->template(
                'Welcome to our community!',
                $body,
                'Explore brandenpets',
                BASE_URL
            )
        );
    }

    // Password reset email
    public function sendPasswordReset(
        $email,
        $name,
        $token
    ) {
        $name = Security::escape($name);

        $resetUrl = BASE_URL .
            '/?page=reset_password&token=' .
            rawurlencode($token);

        $body = "
            <p>Hello {$name},</p>

            <p>We received a request to reset your
            brandenpets password.</p>

            <p>Use the button below to create a new
            password before the link expires.</p>

            <p>If you did not request a password reset,
            you can ignore this email.</p>
        ";

        return $this->send(
            $email,
            'Reset your brandenpets password',
            $this->template(
                'Password reset request',
                $body,
                'Reset Password',
                $resetUrl
            )
        );
    }

    // Order confirmation email
    public function sendOrderConfirmation(
        $email,
        $name,
        $orderNumber,
        $total
    ) {
        $name = Security::escape($name);

        $orderNumber = Security::escape($orderNumber);

        $total = number_format((float) $total, 2);

        $body = "
            <p>Hello {$name},</p>

            <p>Thank you for shopping with brandenpets.
            Your order has been confirmed.</p>

            <p>
                <strong>Order number:</strong>
                {$orderNumber}
            </p>

            <p>
                <strong>Order total:</strong>
                GHS {$total}
            </p>

            <p>You can view your order and its progress
            through your customer account.</p>
        ";

        return $this->send(
            $email,
            'Your brandenpets order is confirmed',
            $this->template(
                'Order confirmed!',
                $body,
                'View My Orders',
                BASE_URL . '/?page=account_orders'
            )
        );
    }

    // Order status update
    public function sendOrderUpdate(
        $email,
        $name,
        $orderNumber,
        $status
    ) {
        $name = Security::escape($name);

        $orderNumber = Security::escape($orderNumber);

        $status = Security::escape(
            ucfirst(str_replace('_', ' ', $status))
        );

        $body = "
            <p>Hello {$name},</p>

            <p>Your order status has been updated.</p>

            <p><strong>Order:</strong> {$orderNumber}</p>

            <p><strong>Status:</strong> {$status}</p>
        ";

        return $this->send(
            $email,
            'brandenpets order update',
            $this->template(
                'Order status update',
                $body,
                'Track My Order',
                BASE_URL . '/?page=account_orders'
            )
        );
    }

    // Appointment status update
    public function sendAppointmentUpdate(
        $email,
        $name,
        $appointmentNumber,
        $service,
        $status,
        $date = null,
        $time = null
    ) {
        $name = Security::escape($name);

        $appointmentNumber = Security::escape(
            $appointmentNumber
        );

        $service = Security::escape($service);

        $status = Security::escape(
            ucfirst(str_replace('_', ' ', $status))
        );

        $schedule = '';

        if ($date) {
            $date = Security::escape($date);

            $schedule .= "
                <p><strong>Date:</strong> {$date}</p>
            ";
        }

        if ($time) {
            $time = Security::escape($time);

            $schedule .= "
                <p><strong>Time:</strong> {$time}</p>
            ";
        }

        $body = "
            <p>Hello {$name},</p>

            <p>Your appointment status has been updated.</p>

            <p>
                <strong>Reference:</strong>
                {$appointmentNumber}
            </p>

            <p><strong>Service:</strong> {$service}</p>

            <p><strong>Status:</strong> {$status}</p>

            {$schedule}
        ";

        return $this->send(
            $email,
            'brandenpets appointment update',
            $this->template(
                'Appointment update',
                $body,
                'View My Appointments',
                BASE_URL . '/?page=account_appointments'
            )
        );
    }

    // General customer notification
    public function sendNotification(
        $email,
        $name,
        $subject,
        $message
    ) {
        $name = Security::escape($name);

        $message = nl2br(
            Security::escape($message)
        );

        $body = "
            <p>Hello {$name},</p>
            <p>{$message}</p>
        ";

        return $this->send(
            $email,
            $subject,
            $this->template($subject, $body)
        );
    }
}
