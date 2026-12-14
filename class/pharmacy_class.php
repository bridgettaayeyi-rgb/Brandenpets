<?php

require_once __DIR__ . '/../core/base_class.php';
require_once __DIR__ . '/product_class.php';
require_once __DIR__ . '/inventory_class.php';
require_once __DIR__ . '/pet_profile_class.php';

class PharmacyClass extends BaseClass
{
    // Retrieve pharmacy information
    public function findByProduct($productId)
    {
        $sql = "SELECT pd.*,
                       p.name AS product_name,
                       p.slug,
                       p.price,
                       p.sale_price,
                       p.image,
                       p.status AS product_status,
                       p.stock_quantity

                FROM pharmacy_details pd

                INNER JOIN products p
                    ON pd.product_id = p.id

                WHERE pd.product_id = ?
                AND p.product_type = 'pharmacy'";

        return $this->fetchOne(
            $sql,
            'i',
            [$productId]
        );
    }

    // Create pharmacy-specific product information
    public function createDetails($productId, $data)
    {
        $product = new ProductClass();

        $record = $product->findById($productId);

        if (
            !$record ||
            $record['product_type'] !== 'pharmacy'
        ) {
            throw new RuntimeException(
                'A pharmacy product is required.'
            );
        }

        $sql = "INSERT INTO pharmacy_details
                (
                    product_id,
                    active_ingredients,
                    intended_use,
                    suitable_species,
                    usage_instructions,
                    warnings,
                    contraindications,
                    storage_instructions,
                    manufacturer,
                    batch_number,
                    expiry_date,
                    sale_restriction,
                    regulatory_reference
                )
                VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?
                )";

        return $this->insert(
            $sql,
            'issssssssssss',
            [
                $productId,
                $data['active_ingredients'] ?? null,
                $data['intended_use'] ?? null,
                $data['suitable_species'] ?? null,
                $data['usage_instructions'] ?? null,
                $data['warnings'] ?? null,
                $data['contraindications'] ?? null,
                $data['storage_instructions'] ?? null,
                $data['manufacturer'] ?? null,
                $data['batch_number'] ?? null,
                $data['expiry_date'] ?? null,
                $data['sale_restriction']
                    ?? 'professional_approval',
                $data['regulatory_reference'] ?? null
            ]
        );
    }

    // Update pharmacy product information
    public function updateDetails($productId, $data)
    {
        $sql = "UPDATE pharmacy_details
                SET active_ingredients = ?,
                    intended_use = ?,
                    suitable_species = ?,
                    usage_instructions = ?,
                    warnings = ?,
                    contraindications = ?,
                    storage_instructions = ?,
                    manufacturer = ?,
                    batch_number = ?,
                    expiry_date = ?,
                    sale_restriction = ?,
                    regulatory_reference = ?
                WHERE product_id = ?";

        return $this->modify(
            $sql,
            'ssssssssssssi',
            [
                $data['active_ingredients'] ?? null,
                $data['intended_use'] ?? null,
                $data['suitable_species'] ?? null,
                $data['usage_instructions'] ?? null,
                $data['warnings'] ?? null,
                $data['contraindications'] ?? null,
                $data['storage_instructions'] ?? null,
                $data['manufacturer'] ?? null,
                $data['batch_number'] ?? null,
                $data['expiry_date'] ?? null,
                $data['sale_restriction']
                    ?? 'professional_approval',
                $data['regulatory_reference'] ?? null,
                $productId
            ]
        );
    }

    // Build pharmacy catalogue filters
    private function buildFilters($filters)
    {
        $conditions = [
            "p.product_type = 'pharmacy'",
            "p.status = 'active'",
            "c.is_active = 1",
            "pd.expiry_date IS NOT NULL",
            "pd.expiry_date > CURDATE()"
        ];

        $types = '';
        $params = [];

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $conditions[] = "(
                p.name LIKE ?
                OR p.brand LIKE ?
                OR pd.active_ingredients LIKE ?
                OR pd.intended_use LIKE ?
            )";

            $types .= 'ssss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['species'])) {
            $conditions[] = "pd.suitable_species LIKE ?";
            $types .= 's';

            $params[] =
                '%' . $filters['species'] . '%';
        }

        if (!empty($filters['sale_restriction'])) {
            $conditions[] = "pd.sale_restriction = ?";
            $types .= 's';
            $params[] = $filters['sale_restriction'];
        }

        if (!empty($filters['category_id'])) {
            $conditions[] = "p.category_id = ?";
            $types .= 'i';
            $params[] = $filters['category_id'];
        }

        return [
            'where' => implode(' AND ', $conditions),
            'types' => $types,
            'params' => $params
        ];
    }

    // Retrieve public pharmacy products
    public function getProducts(
        $filters = [],
        $limit = 12,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters);

        $sql = "SELECT p.*,
                       c.name AS category_name,
                       pd.intended_use,
                       pd.suitable_species,
                       pd.sale_restriction,
                       pd.expiry_date,

                       COALESCE(
                           p.sale_price,
                           p.price
                       ) AS display_price

                FROM products p

                INNER JOIN pharmacy_details pd
                    ON p.id = pd.product_id

                INNER JOIN categories c
                    ON p.category_id = c.id

                WHERE " . $query['where'] . "

                ORDER BY p.name ASC, p.id ASC

                LIMIT ? OFFSET ?";

        $params = $query['params'];

        $params[] = max(1, min(100, (int) $limit));
        $params[] = max(0, (int) $offset);

        return $this->fetchAll(
            $sql,
            $query['types'] . 'ii',
            $params
        );
    }

    // Count public pharmacy products
    public function countProducts($filters = [])
    {
        $query = $this->buildFilters($filters);

        $sql = "SELECT COUNT(*) AS total
                FROM products p

                INNER JOIN pharmacy_details pd
                    ON p.id = pd.product_id

                INNER JOIN categories c
                    ON p.category_id = c.id

                WHERE " . $query['where'];

        $result = $this->fetchOne(
            $sql,
            $query['types'],
            $query['params']
        );

        return (int) $result['total'];
    }

    // Retrieve public pharmacy product details
    public function getDetails($productId)
    {
        $sql = "SELECT p.*,
                       pd.active_ingredients,
                       pd.intended_use,
                       pd.suitable_species,
                       pd.usage_instructions,
                       pd.warnings,
                       pd.contraindications,
                       pd.storage_instructions,
                       pd.manufacturer,
                       pd.batch_number,
                       pd.expiry_date,
                       pd.sale_restriction,
                       pd.regulatory_reference,
                       c.name AS category_name

                FROM products p

                INNER JOIN pharmacy_details pd
                    ON p.id = pd.product_id

                INNER JOIN categories c
                    ON p.category_id = c.id

                WHERE p.id = ?
                AND p.product_type = 'pharmacy'
                AND p.status = 'active'
                AND c.is_active = 1
                AND pd.expiry_date > CURDATE()";

        return $this->fetchOne(
            $sql,
            'i',
            [$productId]
        );
    }

    // Check whether professional approval is required
    public function requiresApproval($productId)
    {
        $details = $this->findByProduct($productId);

        // Missing information means approval is required
        if (!$details) {
            return true;
        }

        return $details['sale_restriction']
            !== 'unrestricted';
    }

    // Check whether a prescription is required
    public function requiresPrescription($productId)
    {
        $details = $this->findByProduct($productId);

        return $details !== null &&
            $details['sale_restriction']
                === 'prescription_required';
    }

    // Check whether regular checkout is permitted
    public function canPurchaseDirectly(
        $productId,
        $quantity = 1,
        $variantId = null
    ) {
        $details = $this->getDetails($productId);

        if (
            !$details ||
            $details['sale_restriction']
                !== 'unrestricted'
        ) {
            return false;
        }

        $inventory = new InventoryClass();

        return $inventory->hasEnoughStock(
            $productId,
            $quantity,
            $variantId
        );
    }

    // ==========================================
    // PHARMACY PURCHASE REQUESTS
    // ==========================================

    // Submit a request for a restricted product
    public function createRequest($userId, $data)
    {
        $quantity = $data['quantity'] ?? 1;

        if (
            is_bool($quantity) ||
            (!is_int($quantity) &&
             !is_string($quantity)) ||
            filter_var(
                $quantity,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 4294967295
                    ]
                ]
            ) === false
        ) {
            throw new InvalidArgumentException(
                'Invalid requested quantity.'
            );
        }

        $productId = $data['product_id'];
        $petId = $data['pet_profile_id'] ?? null;

        $this->beginTransaction();

        try {
            // Serialize requests belonging to this customer
            $user = $this->fetchOne(
                "SELECT id FROM users
                 WHERE id = ?
                 AND status = 'active'
                 FOR UPDATE",
                'i',
                [$userId]
            );

            if (!$user) {
                throw new RuntimeException(
                    'Active customer account required.'
                );
            }

            $details = $this->getDetails($productId);

            if (!$details) {
                throw new RuntimeException(
                    'Pharmacy product is unavailable.'
                );
            }

            if (
                $details['sale_restriction']
                    === 'unrestricted'
            ) {
                throw new RuntimeException(
                    'This product can be purchased directly.'
                );
            }

            // Restricted requests currently use simple products
            $product = new ProductClass();

            if (!empty(
                $product->getVariants($productId, false)
            )) {
                throw new RuntimeException(
                    'Contact our team for this product.'
                );
            }

            $inventory = new InventoryClass();

            if (!$inventory->hasEnoughStock(
                $productId,
                $quantity
            )) {
                throw new RuntimeException(
                    'Requested quantity is unavailable.'
                );
            }

            if ($petId !== null) {
                $petProfile = new PetProfileClass();

                if (!$petProfile->belongsToUser(
                    $petId,
                    $userId
                )) {
                    throw new RuntimeException(
                        'Invalid pet profile.'
                    );
                }
            }

            $document =
                $data['prescription_document'] ?? null;

            if (
                $details['sale_restriction']
                    === 'prescription_required' &&
                empty($document)
            ) {
                throw new RuntimeException(
                    'A prescription document is required.'
                );
            }

            // Prevent duplicate active requests
            $existing = $this->fetchOne(
                "SELECT id FROM pharmacy_requests
                 WHERE user_id = ?
                 AND product_id = ?
                 AND pet_profile_id <=> ?
                 AND (
                     status = 'pending'
                     OR (
                         status = 'approved'
                         AND expires_at > NOW()
                     )
                 )
                 LIMIT 1",
                'iii',
                [$userId, $productId, $petId]
            );

            if ($existing) {
                throw new RuntimeException(
                    'An active request already exists.'
                );
            }

            $sql = "INSERT INTO pharmacy_requests
                    (
                        user_id,
                        product_id,
                        pet_profile_id,
                        quantity,
                        prescription_document,
                        customer_message,
                        status
                    )
                    VALUES (
                        ?, ?, ?, ?, ?, ?, 'pending'
                    )";

            $id = $this->insert(
                $sql,
                'iiiiss',
                [
                    $userId,
                    $productId,
                    $petId,
                    $quantity,
                    $document,
                    $data['customer_message'] ?? null
                ]
            );

            $this->commit();

            return $id;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Retrieve request for authorized staff
    public function findRequest($requestId)
    {
        $sql = "SELECT pr.*,
                       p.name AS product_name,
                       p.price,
                       p.image,
                       u.name AS customer_name,
                       u.email AS customer_email,
                       pp.name AS pet_name,
                       pd.sale_restriction,
                       pd.expiry_date

                FROM pharmacy_requests pr

                INNER JOIN products p
                    ON pr.product_id = p.id

                INNER JOIN users u
                    ON pr.user_id = u.id

                LEFT JOIN pet_profiles pp
                    ON pr.pet_profile_id = pp.id

                LEFT JOIN pharmacy_details pd
                    ON pr.product_id = pd.product_id

                WHERE pr.id = ?";

        return $this->fetchOne(
            $sql,
            'i',
            [$requestId]
        );
    }

    // Retrieve customer-owned request
    public function findCustomerRequest(
        $userId,
        $requestId
    ) {
        $request = $this->findRequest($requestId);

        if (
            !$request ||
            (int) $request['user_id'] !== (int) $userId
        ) {
            return null;
        }

        // Do not expose internal document paths or staff notes
        unset(
            $request['prescription_document'],
            $request['reviewer_notes']
        );

        return $request;
    }

    // Retrieve customer's pharmacy requests
    public function getRequestsByUser($userId)
    {
        $sql = "SELECT pr.id,
                       pr.product_id,
                       pr.pet_profile_id,
                       pr.quantity,
                       pr.customer_message,
                       pr.status,
                       pr.created_at,
                       pr.reviewed_at,
                       pr.expires_at,
                       p.name AS product_name,
                       p.slug AS product_slug,
                       p.image,
                       pp.name AS pet_name

                FROM pharmacy_requests pr

                INNER JOIN products p
                    ON pr.product_id = p.id

                LEFT JOIN pet_profiles pp
                    ON pr.pet_profile_id = pp.id

                WHERE pr.user_id = ?

                ORDER BY pr.created_at DESC,
                         pr.id DESC";

        return $this->fetchAll(
            $sql,
            'i',
            [$userId]
        );
    }

    // Retrieve pharmacy requests for admin
    public function getAllRequests(
        $status = '',
        $limit = 20,
        $offset = 0
    ) {
        $sql = "SELECT pr.*,
                       (pr.prescription_document IS NOT NULL AND pr.prescription_document <> '') AS has_attachment,
                       p.name AS product_name,
                       u.name AS customer_name,
                       u.email AS customer_email,
                       pp.name AS pet_name

                FROM pharmacy_requests pr

                INNER JOIN products p
                    ON pr.product_id = p.id

                INNER JOIN users u
                    ON pr.user_id = u.id

                LEFT JOIN pet_profiles pp
                    ON pr.pet_profile_id = pp.id

                WHERE 1 = 1";

        $types = '';
        $params = [];

        if ($status !== '') {
            $sql .= " AND pr.status = ?";
            $types .= 's';
            $params[] = $status;
        }

        $sql .= " ORDER BY pr.created_at DESC,
                           pr.id DESC
                  LIMIT ? OFFSET ?";

        $types .= 'ii';

        $params[] = max(1, min(100, (int) $limit));
        $params[] = max(0, (int) $offset);

        return $this->fetchAll(
            $sql,
            $types,
            $params
        );
    }

    // Approve a request
    // Only qualified, authorized reviewers may call this
    public function approveRequest(
        $requestId,
        $reviewerId,
        $notes,
        $expiresAt
    ) {
        $expiry = DateTime::createFromFormat(
            '!Y-m-d H:i:s',
            $expiresAt
        );

        if (
            !$expiry ||
            $expiry->format('Y-m-d H:i:s')
                !== $expiresAt ||
            $expiry <= new DateTime()
        ) {
            throw new InvalidArgumentException(
                'Approval expiry must be a valid future date.'
            );
        }

        $this->beginTransaction();

        try {
            $request = $this->fetchOne(
                "SELECT * FROM pharmacy_requests
                 WHERE id = ? FOR UPDATE",
                'i',
                [$requestId]
            );

            if (
                !$request ||
                $request['status'] !== 'pending'
            ) {
                throw new RuntimeException(
                    'A pending request is required.'
                );
            }

            $details = $this->getDetails(
                $request['product_id']
            );

            if (!$details) {
                throw new RuntimeException(
                    'Product is unavailable or expired.'
                );
            }

            if (
                $details['sale_restriction']
                    === 'prescription_required' &&
                empty($request['prescription_document'])
            ) {
                throw new RuntimeException(
                    'Prescription documentation is missing.'
                );
            }

            if (
                $expiry >= new DateTime(
                    $details['expiry_date']
                )
            ) {
                throw new RuntimeException(
                    'Approval cannot extend to product expiry.'
                );
            }

            $inventory = new InventoryClass();

            if (!$inventory->hasEnoughStock(
                $request['product_id'],
                $request['quantity']
            )) {
                throw new RuntimeException(
                    'Requested stock is unavailable.'
                );
            }

            $affected = $this->modify(
                "UPDATE pharmacy_requests
                 SET status = 'approved',
                     reviewed_by = ?,
                     reviewer_notes = ?,
                     reviewed_at = NOW(),
                     expires_at = ?
                 WHERE id = ?
                 AND status = 'pending'",
                'issi',
                [
                    $reviewerId,
                    $notes,
                    $expiresAt,
                    $requestId
                ]
            );

            if ($affected !== 1) {
                throw new RuntimeException(
                    'Request approval failed.'
                );
            }

            $this->commit();

            return true;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Decline a pending request
    public function declineRequest(
        $requestId,
        $reviewerId,
        $notes
    ) {
        return $this->modify(
            "UPDATE pharmacy_requests
             SET status = 'declined',
                 reviewed_by = ?,
                 reviewer_notes = ?,
                 reviewed_at = NOW()
             WHERE id = ?
             AND status = 'pending'",
            'isi',
            [$reviewerId, $notes, $requestId]
        ) === 1;
    }

    // Check for valid approval
    public function hasValidApproval(
        $userId,
        $requestId,
        $productId,
        $quantity
    ) {
        $result = $this->fetchOne(
            "SELECT pr.id
             FROM pharmacy_requests pr

             INNER JOIN products p
                 ON pr.product_id = p.id

             INNER JOIN pharmacy_details pd
                 ON pr.product_id = pd.product_id

             INNER JOIN categories c
                 ON p.category_id = c.id

             WHERE pr.id = ?
             AND pr.user_id = ?
             AND pr.product_id = ?
             AND pr.quantity = ?
             AND pr.status = 'approved'
             AND pr.expires_at > NOW()
             AND p.product_type = 'pharmacy'
             AND p.status = 'active'
             AND c.is_active = 1
             AND pd.expiry_date > CURDATE()

             AND (
                 pd.sale_restriction !=
                     'prescription_required'
                 OR (
                     pr.prescription_document IS NOT NULL
                     AND pr.prescription_document != ''
                 )
             )",
            'iiii',
            [
                $requestId,
                $userId,
                $productId,
                $quantity
            ]
        );

        return $result !== null;
    }

    // Expire approvals that are no longer valid
    public function expireRequests()
    {
        return $this->modify(
            "UPDATE pharmacy_requests
             SET status = 'expired'
             WHERE status = 'approved'
             AND expires_at <= NOW()"
        );
    }

    // Revoke an unused approval
    public function revokeApproval(
        $requestId,
        $reviewerId,
        $notes
    ) {
        return $this->modify(
            "UPDATE pharmacy_requests
             SET status = 'expired',
                 reviewed_by = ?,
                 reviewer_notes = ?,
                 reviewed_at = NOW()
             WHERE id = ?
             AND status = 'approved'",
            'isi',
            [$reviewerId, $notes, $requestId]
        ) === 1;
    }

    // Mark request fulfilled after authorized dispensing
    // Caller must coordinate payment and inventory
    // inside a database transaction
    public function markFulfilled(
        $requestId,
        $userId,
        $productId,
        $quantity
    ) {
        if (!$this->hasValidApproval(
            $userId,
            $requestId,
            $productId,
            $quantity
        )) {
            return false;
        }

        return $this->modify(
            "UPDATE pharmacy_requests
             SET status = 'fulfilled'
             WHERE id = ?
             AND user_id = ?
             AND product_id = ?
             AND quantity = ?
             AND status = 'approved'
             AND expires_at > NOW()",
            'iiii',
            [
                $requestId,
                $userId,
                $productId,
                $quantity
            ]
        ) === 1;
    }

    // ==========================================
    // PHARMACY ADMINISTRATION
    // ==========================================

    // Retrieve all pharmacy inventory records
    public function getAllAdmin()
    {
        $sql = "SELECT p.*,
                       pd.id AS pharmacy_details_id,
                       pd.sale_restriction,
                       pd.batch_number,
                       pd.expiry_date,
                       pd.regulatory_reference

                FROM products p

                LEFT JOIN pharmacy_details pd
                    ON p.id = pd.product_id

                WHERE p.product_type = 'pharmacy'

                ORDER BY p.name ASC";

        return $this->fetchAll($sql);
    }

    // Retrieve expired pharmacy products
    public function getExpiredProducts()
    {
        return $this->fetchAll(
            "SELECT p.id,
                    p.name,
                    p.sku,
                    p.stock_quantity,
                    pd.batch_number,
                    pd.expiry_date

             FROM products p

             INNER JOIN pharmacy_details pd
                 ON p.id = pd.product_id

             WHERE p.product_type = 'pharmacy'
             AND pd.expiry_date <= CURDATE()

             ORDER BY pd.expiry_date ASC"
        );
    }

    // Retrieve products approaching expiry
    public function getExpiringProducts($days = 30)
    {
        $days = max(1, min(365, (int) $days));

        return $this->fetchAll(
            "SELECT p.id,
                    p.name,
                    p.sku,
                    p.stock_quantity,
                    pd.batch_number,
                    pd.expiry_date

             FROM products p

             INNER JOIN pharmacy_details pd
                 ON p.id = pd.product_id

             WHERE p.product_type = 'pharmacy'
             AND pd.expiry_date > CURDATE()
             AND pd.expiry_date <=
                 DATE_ADD(
                     CURDATE(),
                     INTERVAL ? DAY
                 )

             ORDER BY pd.expiry_date ASC",
            'i',
            [$days]
        );
    }

    // Deactivate expired pharmacy products
    public function deactivateExpiredProducts()
    {
        return $this->modify(
            "UPDATE products p

             INNER JOIN pharmacy_details pd
                 ON p.id = pd.product_id

             SET p.status = 'inactive'

             WHERE p.product_type = 'pharmacy'
             AND p.status = 'active'
             AND pd.expiry_date <= CURDATE()"
        );
    }

    // Pharmacy request statistics
    public function getStatistics()
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS total_requests,

                COALESCE(SUM(
                    status = 'pending'
                ), 0) AS pending_requests,

                COALESCE(SUM(
                    status = 'approved'
                    AND expires_at > NOW()
                ), 0) AS approved_requests,

                COALESCE(SUM(
                    status = 'declined'
                ), 0) AS declined_requests,

                COALESCE(SUM(
                    status = 'expired'
                    OR (
                        status = 'approved'
                        AND expires_at <= NOW()
                    )
                ), 0) AS expired_requests,

                COALESCE(SUM(
                    status = 'fulfilled'
                ), 0) AS fulfilled_requests

             FROM pharmacy_requests"
        );
    }
}
