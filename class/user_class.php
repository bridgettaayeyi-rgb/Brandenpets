<?php

require_once __DIR__ . '/../core/base_class.php';

class UserClass extends BaseClass
{
    // Register a new customer
    public function create($name, $email, $phone, $passwordHash)
    {
        $sql = "INSERT INTO users
                (name, email, phone, password, role, status)
                VALUES (?, ?, ?, ?, 'customer', 'active')";

        return $this->insert(
            $sql,
            'ssss',
            [$name, $email, $phone, $passwordHash]
        );
    }

    // Find a user by ID
    public function findById($id)
    {
        $sql = "SELECT id, name, email, phone, profile_image,
                       role, status, email_verified_at,
                       last_login, created_at, updated_at
                FROM users
                WHERE id = ?";

        return $this->fetchOne($sql, 'i', [$id]);
    }

    // Find a user by email for authentication
    public function findByEmail($email)
    {
        $sql = "SELECT *
                FROM users
                WHERE email = ?
                LIMIT 1";

        return $this->fetchOne($sql, 's', [$email]);
    }

    // Check whether an email already exists
    public function emailExists($email, $excludeId = null)
    {
        if ($excludeId !== null) {
            $sql = "SELECT id FROM users
                    WHERE email = ? AND id != ?";

            return $this->fetchOne(
                $sql,
                'si',
                [$email, $excludeId]
            ) !== null;
        }

        $sql = "SELECT id FROM users WHERE email = ?";

        return $this->fetchOne(
            $sql,
            's',
            [$email]
        ) !== null;
    }

    // Update a user's profile
    public function updateProfile($id, $name, $phone)
    {
        $sql = "UPDATE users
                SET name = ?, phone = ?
                WHERE id = ?";

        return $this->modify(
            $sql,
            'ssi',
            [$name, $phone, $id]
        );
    }

    // Update email and reset verification status
    public function updateEmail($id, $email)
    {
        $sql = "UPDATE users
                SET email = ?, email_verified_at = NULL
                WHERE id = ?";

        return $this->modify(
            $sql,
            'si',
            [$email, $id]
        );
    }

    // Update profile image
    public function updateProfileImage($id, $image)
    {
        $sql = "UPDATE users
                SET profile_image = ?
                WHERE id = ?";

        return $this->modify(
            $sql,
            'si',
            [$image, $id]
        );
    }

    // Retrieve password hash
    public function getPasswordHash($id)
    {
        $sql = "SELECT password
                FROM users
                WHERE id = ?";

        $user = $this->fetchOne($sql, 'i', [$id]);

        return $user['password'] ?? null;
    }

    // Update password
    public function updatePassword($id, $passwordHash)
    {
        $sql = "UPDATE users
                SET password = ?
                WHERE id = ?";

        return $this->modify(
            $sql,
            'si',
            [$passwordHash, $id]
        );
    }

    // Record successful login
    public function updateLastLogin($id)
    {
        $sql = "UPDATE users
                SET last_login = NOW()
                WHERE id = ?";

        return $this->modify($sql, 'i', [$id]);
    }

    // Mark email as verified
    public function verifyEmail($id)
    {
        $sql = "UPDATE users
                SET email_verified_at = NOW()
                WHERE id = ?";

        return $this->modify($sql, 'i', [$id]);
    }

  // ==========================================
// SHARED CUSTOMER FILTERS
// ==========================================

private function buildCustomerFilters($filters = [])
{
    // Maintain compatibility with older search calls.
    if (is_string($filters)) {
        $filters = ['search' => $filters];
    }

    if (!is_array($filters)) {
        $filters = [];
    }

    $conditions = ["role = 'customer'"];
    $types = '';
    $params = [];

    // Search filter
    $search = trim((string) ($filters['search'] ?? ''));

    if ($search !== '') {

        $search = '%' . $search . '%';

        $conditions[] = "(
            name LIKE ?
            OR email LIKE ?
            OR phone LIKE ?
        )";

        $types .= 'sss';

        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
    }

    // Account status filter
    $status = $filters['status'] ?? '';

    if (in_array(
        $status,
        ['active', 'inactive', 'suspended'],
        true
    )) {

        $conditions[] = 'status = ?';

        $types .= 's';

        $params[] = $status;
    }

    return [
        'where' => implode(' AND ', $conditions),
        'types' => $types,
        'params' => $params
    ];
}


// ==========================================
// RETRIEVE CUSTOMERS WITH PAGINATION
// ==========================================

public function getCustomers(
    $filters = [],
    $limit = 20,
    $offset = 0
) {
    $query = $this->buildCustomerFilters($filters);

    $limit = max(1, min(100, (int) $limit));
    $offset = max(0, (int) $offset);

    $sql = "SELECT id, name, email, phone,
                   status, last_login, created_at
            FROM users
            WHERE " . $query['where'] . "
            ORDER BY created_at DESC, id DESC
            LIMIT ? OFFSET ?";

    $types = $query['types'] . 'ii';

    $params = array_merge(
        $query['params'],
        [$limit, $offset]
    );

    return $this->fetchAll(
        $sql,
        $types,
        $params
    );
}


// ==========================================
// COUNT CUSTOMERS
// ==========================================

public function countCustomers($filters = [])
{
    $query = $this->buildCustomerFilters($filters);

    $sql = "SELECT COUNT(*) AS total
            FROM users
            WHERE " . $query['where'];

    $result = $this->fetchOne(
        $sql,
        $query['types'],
        $query['params']
    );

    return (int) ($result['total'] ?? 0);
} 

    public function updateStatus($id, $status)
    {
        $allowedStatuses = [
            'active',
            'inactive',
            'suspended'
        ];

        if (!in_array(
            $status,
            $allowedStatuses,
            true
        )) {
            return false;
        }

        $sql = "UPDATE users
                SET status = ?
                WHERE id = ?";

        return $this->modify(
            $sql,
            'si',
            [$status, $id]
        );
    }

    // ========================================
    // RETRIEVE STAFF AND ADMINISTRATORS
    // ========================================

    public function getStaff()
    {
        $sql = "SELECT id, name, email, phone,
                       role, status, created_at
                FROM users
                WHERE role IN (
                    'staff', 'admin', 'super_admin'
                )
                ORDER BY name ASC";

        return $this->fetchAll($sql);
    }

    // ========================================
    // CREATE STAFF ACCOUNT
    // ========================================

    public function createStaff(
        $name,
        $email,
        $phone,
        $passwordHash,
        $role
    ) {
        $allowedRoles = [
            'staff',
            'admin',
            'super_admin'
        ];

        if (!in_array(
            $role,
            $allowedRoles,
            true
        )) {
            return false;
        }

        $sql = "INSERT INTO users
                (name, email, phone, password, role, status)
                VALUES (?, ?, ?, ?, ?, 'active')";

        return $this->insert(
            $sql,
            'sssss',
            [$name, $email, $phone, $passwordHash, $role]
        );
    }

    // ========================================
    // UPDATE USER ROLE
    // ========================================

    public function updateRole($id, $role)
    {
        $allowedRoles = [
            'customer',
            'staff',
            'admin',
            'super_admin'
        ];

        if (!in_array(
            $role,
            $allowedRoles,
            true
        )) {
            return false;
        }

        $this->beginTransaction();

        try {
            $user = $this->fetchOne(
                "SELECT id, role
                 FROM users
                 WHERE id = ?
                 FOR UPDATE",
                'i',
                [$id]
            );

            if (!$user) {
                $this->rollback();
                return false;
            }

            if ($user['role'] === $role) {
                $this->commit();
                return 0;
            }

            $sql = "UPDATE users
                    SET role = ?
                    WHERE id = ?";

            $affected = $this->modify(
                $sql,
                'si',
                [$role, $id]
            );

            // Remove previous permissions whenever
            // an account changes role.

            $this->modify(
                "DELETE FROM staff_permissions
                 WHERE user_id = ?",
                'i',
                [$id]
            );

            $this->commit();

            return $affected;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // ========================================
    // VALIDATE PERMISSION IDENTIFIER
    // ========================================

    public static function validPermission($permission)
{
    return is_string($permission) &&
        in_array($permission, [
            'manage_customers',
            'manage_products',
            'manage_inventory',
            'manage_orders',
            'manage_payments',
            'manage_refunds',
            'manage_pets',
            'manage_pet_profiles',
            'manage_pharmacy',
            'approve_pharmacy',
            'manage_services',
            'manage_appointments',
            'manage_training',
            'manage_reviews',
            'manage_gallery',
            'manage_faqs',
            'manage_community',
            'manage_contacts',
            'manage_promotions',
            'manage_content',
            'manage_settings'
        ], true);
}

    // ========================================
    // RETRIEVE STAFF PERMISSIONS
    // ========================================

    public function getPermissions($userId)
    {
        $sql = "SELECT sp.permission
                FROM staff_permissions sp
                INNER JOIN users u
                    ON u.id = sp.user_id
                WHERE sp.user_id = ?
                AND u.status = 'active'
                AND u.role IN (
                    'staff',
                    'admin',
                    'super_admin'
                )
                AND sp.permission != 'manage_ai'
                ORDER BY sp.permission ASC";

        $records = $this->fetchAll(
            $sql,
            'i',
            [$userId]
        );

        return array_column(
            $records,
            'permission'
        );
    }

    // ========================================
    // CHECK EXPLICIT STAFF PERMISSION
    // ========================================

    public function hasPermission(
        $userId,
        $permission
    ) {
        if (!self::validPermission($permission)) {
            return false;
        }

        $sql = "SELECT sp.id
                FROM staff_permissions sp
                INNER JOIN users u
                    ON u.id = sp.user_id
                WHERE sp.user_id = ?
                AND sp.permission = ?
                AND u.status = 'active'
                AND u.role IN (
                    'staff',
                    'admin',
                    'super_admin'
                )
                LIMIT 1";

        return $this->fetchOne(
            $sql,
            'is',
            [$userId, $permission]
        ) !== null;
    }

    // ========================================
    // ASSIGN STAFF PERMISSION
    // ========================================

    public function addPermission(
        $userId,
        $permission
    ) {
        if (!self::validPermission($permission)) {
            return false;
        }

        $this->beginTransaction();

        try {
            $user = $this->fetchOne(
                "SELECT id, role, status
                 FROM users
                 WHERE id = ?
                 FOR UPDATE",
                'i',
                [$userId]
            );

            if (
                !$user ||
                $user['status'] !== 'active' ||
                !in_array(
                    $user['role'],
                    [
                        'staff',
                        'admin',
                        'super_admin'
                    ],
                    true
                )
            ) {
                $this->rollback();
                return false;
            }

            $sql = "INSERT INTO staff_permissions
                    (user_id, permission)
                    VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE
                    permission = VALUES(permission)";

            $affected = $this->modify(
                $sql,
                'is',
                [$userId, $permission]
            );

            $this->commit();

            return $affected;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // REMOVE STAFF PERMISSION

    public function removePermission(
        $userId,
        $permission
    ) {
        $sql = "DELETE FROM staff_permissions
                WHERE user_id = ?
                AND permission = ?";

        return $this->modify(
            $sql,
            'is',
            [$userId, $permission]
        );
    }

    // Create a password reset record
    public function createPasswordReset(
        $userId,
        $tokenHash,
        $expiresAt
    ) {
        $this->beginTransaction();

        try {
            // Lock user to serialize reset requests
            $user = $this->fetchOne(
                "SELECT id FROM users
                 WHERE id = ? FOR UPDATE",
                'i',
                [$userId]
            );

            if (!$user) {
                throw new RuntimeException('User not found.');
            }

            $this->invalidatePasswordResets($userId);

            $sql = "INSERT INTO password_resets
                    (user_id, token_hash, expires_at)
                    VALUES (?, ?, ?)";

            $id = $this->insert(
                $sql,
                'iss',
                [$userId, $tokenHash, $expiresAt]
            );

            $this->commit();

            return $id;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Find a valid password reset token
    public function findPasswordReset($tokenHash)
    {
        $sql = "SELECT pr.*, u.email, u.status
                FROM password_resets pr
                INNER JOIN users u ON u.id = pr.user_id
                WHERE pr.token_hash = ?
                AND pr.used_at IS NULL
                AND pr.expires_at > NOW()
                AND u.status = 'active'";

        return $this->fetchOne(
            $sql,
            's',
            [$tokenHash]
        );
    }

    // Invalidate previous reset tokens
    public function invalidatePasswordResets($userId)
    {
        $sql = "UPDATE password_resets
                SET used_at = NOW()
                WHERE user_id = ?
                AND used_at IS NULL";

        return $this->modify(
            $sql,
            'i',
            [$userId]
        );
    }

    // Securely reset password using a valid token
    public function resetPassword($tokenHash, $passwordHash)
    {
        $this->beginTransaction();

        try {
            $reset = $this->findPasswordReset($tokenHash);

            if (!$reset) {
                $this->rollback();
                return false;
            }

            $user = $this->fetchOne(
                "SELECT id, status FROM users
                 WHERE id = ? FOR UPDATE",
                'i',
                [$reset['user_id']]
            );

            if (!$user || $user['status'] !== 'active') {
                $this->rollback();
                return false;
            }

            $sql = "UPDATE password_resets
                    SET used_at = NOW()
                    WHERE id = ?
                    AND used_at IS NULL
                    AND expires_at > NOW()";

            $affected = $this->modify(
                $sql,
                'i',
                [$reset['id']]
            );

            if ($affected !== 1) {
                $this->rollback();
                return false;
            }

            $this->updatePassword(
                $reset['user_id'],
                $passwordHash
            );

            $this->invalidatePasswordResets(
                $reset['user_id']
            );

            $this->commit();

            return true;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }
}
