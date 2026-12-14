<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I applied security concepts from another course to this project, and I made secure form
 * submissions and access control the priorities of my design.
 *
 * Code structure and execution:
 * I wrote this shared class to escape dynamic HTML, generate session-backed CSRF tokens, and
 * compare submitted tokens using hash_equals. It also uses PHP's password hashing and
 * verification functions. My controllers call requireCsrf before accepting any sensitive form
 * change. The class also sets HTTP headers that protect against framing, MIME sniffing, and
 * unwanted referrer leakage.
 *
 * AI assistance:
 * I used AI to review my existing CSRF, escaping, and password helpers and to check that they
 * were secure and free of mistakes. I then reused these helpers in the new routes.
 *
 * Source comparison:
 * Approximately 80% of this file is my own work and 20% was added with AI assistance. The 80%
 * is mine because I wrote the skeleton of the functions and methods myself. The AI's 20% was
 * limited to reviewing and refining the security-related code.
 */

class Security
{
    // Escape output to prevent XSS
    public static function escape($value)
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }

    // Generate a CSRF token
    public static function csrfToken()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    // Generate a hidden CSRF form field
    public static function csrfField()
    {
        return '<input type="hidden" name="csrf_token" value="'
            . self::escape(self::csrfToken())
            . '">';
    }

    // Validate a CSRF token
    public static function verifyCsrf($token)
    {
        return is_string($token)
            && !empty($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    // Reject invalid CSRF requests
    public static function requireCsrf()
    {
        $token = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? '';

        if (!self::verifyCsrf($token)) {
            http_response_code(403);
            requestError('Invalid or expired security token.', 403);
        }
    }

    // Hash passwords securely
    public static function hashPassword($password)
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    // Verify passwords
    public static function verifyPassword($password, $hash)
    {
        return password_verify($password, $hash);
    }

    // Apply security headers
    public static function headers()
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');

        header(
            'Permissions-Policy: camera=(), microphone=(), geolocation=()'
        );
    }
}
