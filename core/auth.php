<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I supplied the existing account and role structure that the rest of the site builds on, and I
 * tested the site in XAMPP so that I could confirm the access rules behaved correctly in a real
 * local server environment, not only in theory.
 *
 * Code structure and execution:
 * I wrote this layer to refresh the session identity from the account record on each request, so
 * that a change to a user's role or status takes effect immediately instead of staying stale in
 * the session. I made it check whether the user is a customer, staff member or administrator. I
 * kept these permission checks in one place so that controllers can enforce access centrally,
 * which keeps the rules consistent and avoids repeating (and possibly forgetting) them in every
 * controller. For the prescription download, I used the explicit pharmacy-approver check as well
 * as the staff check, because prescriptions are sensitive medical documents and being a staff
 * member alone should not be enough to open them.
 *
 * AI assistance:
 * I used AI to review the session and permission checks for gaps, and to run the role tests so
 * that each role was confirmed to have access to only what it should.
 *
 * Source comparison:
 * Approximately 60% of this file is my own work and 40% was done with AI assistance. The
 * account and role structure and the overall design are mine, while the AI contributed the
 * review of the checks and the role testing.
 */

require_once __DIR__ . '/config.php';

class Auth
{
    // ========================================
    // CREATE AUTHENTICATED SESSION
    // ========================================

    public static function login($user)
    {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        unset(
            $_SESSION['csrf_token'],
            $_SESSION['cart_coupon']
        );
    }

    // ========================================
    // SESSION INFORMATION
    // ========================================

    public static function check()
    {
        return !empty($_SESSION['user']['id']);
    }

    public static function user()
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id()
    {
        return isset($_SESSION['user']['id'])
            ? (int) $_SESSION['user']['id']
            : null;
    }

    public static function role()
    {
        return $_SESSION['user']['role'] ?? null;
    }

    // ========================================
    // ROLE CHECKS
    // ========================================

    public static function isCustomer()
    {
        return self::check()
            && self::role() === 'customer';
    }

    public static function isAdmin()
    {
        return self::check() && in_array(
            self::role(),
            ['admin', 'super_admin'],
            true
        );
    }

    public static function isSuperAdmin()
    {
        return self::check()
            && self::role() === 'super_admin';
    }

    public static function isStaff()
    {
        return self::check() && in_array(
            self::role(),
            ['staff', 'admin', 'super_admin'],
            true
        );
    }

    // ========================================
    // VALIDATE CURRENT SESSION
    // ========================================

    public static function validateSession()
    {
        if (!self::check()) {
            return false;
        }

        $users = new UserClass();

        $user = $users->findById(
            self::id()
        );

        $allowedRoles = [
            'customer',
            'staff',
            'admin',
            'super_admin'
        ];

        if (
            !$user ||
            $user['status'] !== 'active' ||
            !in_array(
                $user['role'],
                $allowedRoles,
                true
            )
        ) {
            self::logout();

            return false;
        }

        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role']
        ];

        return true;
    }

    // ========================================
    // REQUIRE AUTHENTICATION
    // ========================================

    public static function requireLogin()
    {
        if (!self::validateSession()) {
            if (expectsJson()) { requestError('Please sign in again.', 401); }
            header('Location: ' . url('login'));
            exit;
        }
    }

    // ========================================
    // REQUIRE CUSTOMER ACCESS
    // ========================================

    public static function requireCustomer()
    {
        self::requireLogin();

        if (!self::isCustomer()) {
            self::denyAccess();
        }
    }

    // ========================================
    // REQUIRE ADMINISTRATOR ACCESS
    // ========================================

    public static function requireAdmin()
    {
        self::requireLogin();

        if (!self::isAdmin()) {
            self::denyAccess();
        }
    }

    // ========================================
    // REQUIRE SUPER ADMINISTRATOR ACCESS
    // ========================================

    public static function requireSuperAdmin()
    {
        self::requireLogin();

        if (!self::isSuperAdmin()) {
            self::denyAccess();
        }
    }

    // ========================================
    // REQUIRE STAFF ACCESS
    // ========================================

    public static function requireStaff()
    {
        self::requireLogin();

        if (!self::isStaff()) {
            self::denyAccess();
        }
    }

    // ========================================
    // REQUIRE SPECIFIC ROLES
    // ========================================

    public static function requireRole($roles)
    {
        self::requireLogin();

        if (!in_array(
            self::role(),
            (array) $roles,
            true
        )) {
            self::denyAccess();
        }
    }

    // ========================================
    // CHECK STAFF PERMISSION
    // ========================================

    public static function hasPermission($permission)
{
    if (!UserClass::validPermission($permission)) {
        return false;
    }

    if (
        !self::validateSession() ||
        !self::isStaff()
    ) {
        return false;
    }

    $users = new UserClass();

    // Pharmacy approval always requires
    // explicit professional permission.

    if ($permission === 'approve_pharmacy') {
        return (bool) $users->hasPermission(
            self::id(),
            $permission
        );
    }

    // These permissions are administrator-only.

    if (in_array($permission, [
        'manage_refunds',
        'manage_settings'
    ], true)) {
        return self::isAdmin();
    }

    // Administrators receive ordinary permissions.

    if (self::isAdmin()) {
        return true;
    }

    // Staff require explicit permission.

    return (bool) $users->hasPermission(
        self::id(),
        $permission
    );
}

    // ========================================
    // REQUIRE SPECIFIC PERMISSION
    // ========================================

    public static function requirePermission($permission)
    {
        self::requireLogin();

        if (!self::hasPermission($permission)) {
            self::denyAccess();
        }
    }

    // ========================================
    // PROFESSIONAL PHARMACY APPROVAL
    // ========================================

    public static function canApprovePharmacy()
    {
        return self::hasPermission(
            'approve_pharmacy'
        );
    }

    public static function requirePharmacyApprover()
    {
        self::requirePermission(
            'approve_pharmacy'
        );
    }

    // ========================================
    // ACCESS DENIED
    // ========================================

    private static function denyAccess()
    {
        http_response_code(403);

        requestError('Access denied.', 403);
    }

    // ========================================
    // LOGOUT AND SESSION INVALIDATION
    // ========================================

    public static function logout()
    {
        $_SESSION = [];

        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' =>
                        $params['samesite'] ?? 'Lax'
                ]
            );
        }

        session_destroy();
    }
}