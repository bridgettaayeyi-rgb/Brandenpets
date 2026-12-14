<?php

require_once __DIR__ . '/../core/base_class.php';

class ReviewClass extends BaseClass
{
    // Submit a customer review
    public function create($userId, $data)
    {
        $type = $data['review_type'] ?? 'business';
        $rating = $data['rating'] ?? null;

        if (!in_array(
            $type,
            ['business', 'product', 'service'],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid review type.'
            );
        }

        if (
            is_bool($rating) ||
            filter_var(
                $rating,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 5
                    ]
                ]
            ) === false
        ) {
            throw new InvalidArgumentException(
                'Rating must be between 1 and 5.'
            );
        }

        $productId = $data['product_id'] ?? null;
        $serviceId = $data['service_id'] ?? null;
        $orderId = $data['order_id'] ?? null;
        $appointmentId = $data['appointment_id'] ?? null;

        $this->beginTransaction();

        try {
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
                    'An active account is required.'
                );
            }

            $verified = 0;

            if ($type === 'product') {
                $serviceId = null;
                $appointmentId = null;

                $product = $this->fetchOne(
                    "SELECT id FROM products
                     WHERE id = ?
                     AND status = 'active'",
                    'i',
                    [$productId]
                );

                if (!$product) {
                    throw new RuntimeException(
                        'Product not found.'
                    );
                }

                if ($orderId !== null) {
                    if (!$this->verifyPurchase(
                        $userId,
                        $productId,
                        $orderId
                    )) {
                        throw new RuntimeException(
                            'Invalid purchase reference.'
                        );
                    }

                    $verified = 1;
                }

            } elseif ($type === 'service') {
                $productId = null;
                $orderId = null;

                $service = $this->fetchOne(
                    "SELECT id FROM services
                     WHERE id = ?
                     AND is_active = 1",
                    'i',
                    [$serviceId]
                );

                if (!$service) {
                    throw new RuntimeException(
                        'Service not found.'
                    );
                }

                if ($appointmentId !== null) {
                    if (!$this->verifyAppointment(
                        $userId,
                        $serviceId,
                        $appointmentId
                    )) {
                        throw new RuntimeException(
                            'Invalid appointment reference.'
                        );
                    }

                    $verified = 1;
                }

            } else {
                $productId = null;
                $serviceId = null;
                $orderId = null;
                $appointmentId = null;
            }

            // Prevent duplicate reviews
            $existing = $this->fetchOne(
                "SELECT id FROM reviews
                 WHERE user_id = ?
                 AND review_type = ?
                 AND product_id <=> ?
                 AND service_id <=> ?
                 LIMIT 1",
                'isii',
                [
                    $userId,
                    $type,
                    $productId,
                    $serviceId
                ]
            );

            if ($existing) {
                throw new RuntimeException(
                    'You have already reviewed this item.'
                );
            }

            $id = $this->insert(
                "INSERT INTO reviews
                 (
                     user_id,
                     product_id,
                     service_id,
                     order_id,
                     appointment_id,
                     review_type,
                     rating,
                     title,
                     review_text,
                     image,
                     is_verified,
                     is_featured,
                     status
                 )
                 VALUES (
                     ?, ?, ?, ?, ?, ?, ?,
                     ?, ?, ?, ?, 0, 'pending'
                 )",
                'iiiiisisssi',
                [
                    $userId,
                    $productId,
                    $serviceId,
                    $orderId,
                    $appointmentId,
                    $type,
                    $rating,
                    $data['title'] ?? null,
                    $data['review_text'],
                    $data['image'] ?? null,
                    $verified
                ]
            );

            $this->commit();

            return $id;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Verify that a customer purchased a product
    public function verifyPurchase(
        $userId,
        $productId,
        $orderId
    ) {
        return $this->fetchOne(
            "SELECT o.id
             FROM orders o

             INNER JOIN order_items oi
                 ON o.id = oi.order_id

             WHERE o.id = ?
             AND o.user_id = ?
             AND oi.product_id = ?
             AND o.order_status = 'delivered'
             AND o.payment_status = 'paid'

             LIMIT 1",
            'iii',
            [$orderId, $userId, $productId]
        ) !== null;
    }

    // Verify that a customer completed a service
    public function verifyAppointment(
        $userId,
        $serviceId,
        $appointmentId
    ) {
        return $this->fetchOne(
            "SELECT id FROM appointments

             WHERE id = ?
             AND user_id = ?
             AND service_id = ?
             AND status = 'completed'",
            'iii',
            [$appointmentId, $userId, $serviceId]
        ) !== null;
    }

    // Retrieve review by ID
    public function findById($id)
    {
        return $this->fetchOne(
            "SELECT r.*,
                    u.name AS customer_name,
                    u.email AS customer_email

             FROM reviews r

             INNER JOIN users u
                 ON r.user_id = u.id

             WHERE r.id = ?",
            'i',
            [$id]
        );
    }

    // Retrieve a customer's reviews
    public function getByUser($userId)
    {
        return $this->fetchAll(
            "SELECT r.*,
                    p.name AS product_name,
                    s.name AS service_name

             FROM reviews r

             LEFT JOIN products p
                 ON r.product_id = p.id

             LEFT JOIN services s
                 ON r.service_id = s.id

             WHERE r.user_id = ?

             ORDER BY r.created_at DESC, r.id DESC",
            'i',
            [$userId]
        );
    }

    // Update a customer's own review
    // Edited reviews must be moderated again
    public function update($userId, $id, $data)
    {
        $rating = $data['rating'] ?? null;

        if (
            is_bool($rating) ||
            filter_var(
                $rating,
                FILTER_VALIDATE_INT,
                [
                    'options' => [
                        'min_range' => 1,
                        'max_range' => 5
                    ]
                ]
            ) === false
        ) {
            throw new InvalidArgumentException(
                'Invalid rating.'
            );
        }

        return $this->modify(
            "UPDATE reviews

             SET rating = ?,
                 title = ?,
                 review_text = ?,
                 image = ?,
                 status = 'pending',
                 is_featured = 0,
                 moderated_by = NULL,
                 admin_response = NULL

             WHERE id = ?
             AND user_id = ?",
            'isssii',
            [
                $rating,
                $data['title'] ?? null,
                $data['review_text'],
                $data['image'] ?? null,
                $id,
                $userId
            ]
        );
    }

    // Delete a customer's own review
    public function deleteByCustomer($userId, $id)
    {
        return $this->modify(
            "DELETE FROM reviews
             WHERE id = ?
             AND user_id = ?",
            'ii',
            [$id, $userId]
        ) === 1;
    }

    // Build reusable review filters
    private function buildFilters(
        $filters,
        $admin = false
    ) {
        $conditions = $admin
            ? ['1 = 1']
            : ["r.status = 'approved'"];

        $types = '';
        $params = [];

        foreach (
            ['review_type', 'product_id',
             'service_id', 'rating'] as $field
        ) {
            if (
                isset($filters[$field]) &&
                $filters[$field] !== ''
            ) {
                $conditions[] = 'r.' . $field . ' = ?';

                $types .= $field === 'review_type'
                    ? 's'
                    : 'i';

                $params[] = $filters[$field];
            }
        }

        if (!empty($filters['featured'])) {
            $conditions[] = 'r.is_featured = 1';
        }

        if (!empty($filters['verified'])) {
            $conditions[] = 'r.is_verified = 1';
        }

        if ($admin && !empty($filters['status'])) {
            $conditions[] = 'r.status = ?';
            $types .= 's';
            $params[] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $conditions[] = "(
                r.title LIKE ?
                OR r.review_text LIKE ?
                OR u.name LIKE ?
            )";

            $types .= 'sss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        return [
            'where' => implode(' AND ', $conditions),
            'types' => $types,
            'params' => $params
        ];
    }

    // Retrieve approved public reviews
    public function getReviews(
        $filters = [],
        $limit = 12,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters);

        $sortOptions = [
            'newest' => 'r.created_at DESC, r.id DESC',
            'oldest' => 'r.created_at ASC, r.id ASC',
            'highest' => 'r.rating DESC, r.id DESC',
            'lowest' => 'r.rating ASC, r.id DESC'
        ];

        $sort = $sortOptions[
            $filters['sort'] ?? 'newest'
        ] ?? $sortOptions['newest'];

        $sql = "SELECT r.id,
                       r.review_type,
                       r.rating,
                       r.title,
                       r.review_text,
                       r.image,
                       r.is_verified,
                       r.is_featured,
                       r.admin_response,
                       r.created_at,
                       u.name AS customer_name,
                       p.name AS product_name,
                       s.name AS service_name

                FROM reviews r

                INNER JOIN users u
                    ON r.user_id = u.id

                LEFT JOIN products p
                    ON r.product_id = p.id

                LEFT JOIN services s
                    ON r.service_id = s.id

                WHERE " . $query['where'] . "

                ORDER BY " . $sort . "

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

    public function getFeatured($limit = 6)
    {
        return $this->getReviews(
            ['featured' => true],
            $limit
        );
    }

    public function getProductReviews(
        $productId,
        $limit = 12,
        $offset = 0
    ) {
        return $this->getReviews(
            [
                'review_type' => 'product',
                'product_id' => $productId
            ],
            $limit,
            $offset
        );
    }

    public function getServiceReviews(
        $serviceId,
        $limit = 12,
        $offset = 0
    ) {
        return $this->getReviews(
            [
                'review_type' => 'service',
                'service_id' => $serviceId
            ],
            $limit,
            $offset
        );
    }

    // Count approved reviews
    public function countReviews($filters = [])
    {
        $query = $this->buildFilters($filters);

        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM reviews r
             INNER JOIN users u
                 ON r.user_id = u.id
             WHERE " . $query['where'],
            $query['types'],
            $query['params']
        );

        return (int) $result['total'];
    }

    // Rating average and star distribution
    public function getRatingSummary($filters = [])
    {
        $query = $this->buildFilters($filters);

        return $this->fetchOne(
            "SELECT COUNT(*) AS total_reviews,

                COALESCE(
                    ROUND(AVG(r.rating), 1), 0
                ) AS average_rating,

                COALESCE(SUM(r.rating = 5), 0)
                    AS five_star,

                COALESCE(SUM(r.rating = 4), 0)
                    AS four_star,

                COALESCE(SUM(r.rating = 3), 0)
                    AS three_star,

                COALESCE(SUM(r.rating = 2), 0)
                    AS two_star,

                COALESCE(SUM(r.rating = 1), 0)
                    AS one_star

             FROM reviews r

             INNER JOIN users u
                 ON r.user_id = u.id

             WHERE " . $query['where'],
            $query['types'],
            $query['params']
        );
    }

    // ==========================================
    // ADMIN REVIEW MANAGEMENT
    // ==========================================

    public function getAllAdmin(
        $filters = [],
        $limit = 20,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters, true);

        $sql = "SELECT r.*,
                       u.name AS customer_name,
                       u.email AS customer_email,
                       p.name AS product_name,
                       s.name AS service_name

                FROM reviews r

                INNER JOIN users u
                    ON r.user_id = u.id

                LEFT JOIN products p
                    ON r.product_id = p.id

                LEFT JOIN services s
                    ON r.service_id = s.id

                WHERE " . $query['where'] . "

                ORDER BY r.created_at DESC, r.id DESC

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

    // Approve a review
    public function approve($id, $staffId)
    {
        return $this->modify(
            "UPDATE reviews

             SET status = 'approved',
                 moderated_by = ?

             WHERE id = ?
             AND status IN ('pending', 'rejected')",
            'ii',
            [$staffId, $id]
        ) === 1;
    }

    // Reject or remove a review from public display
    public function reject($id, $staffId)
    {
        return $this->modify(
            "UPDATE reviews

             SET status = 'rejected',
                 moderated_by = ?,
                 is_featured = 0

             WHERE id = ?
             AND status IN ('pending', 'approved')",
            'ii',
            [$staffId, $id]
        ) === 1;
    }

    // Feature an approved review
    public function setFeatured($id, $featured)
    {
        return $this->modify(
            "UPDATE reviews

             SET is_featured = ?

             WHERE id = ?
             AND status = 'approved'",
            'ii',
            [$featured ? 1 : 0, $id]
        );
    }

    // Publish a business response
    public function respond($id, $staffId, $response)
    {
        return $this->modify(
            "UPDATE reviews

             SET admin_response = ?,
                 moderated_by = ?

             WHERE id = ?
             AND status = 'approved'",
            'sii',
            [$response, $staffId, $id]
        );
    }

    // Review statistics for admin dashboard
    public function getStatistics()
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS total_reviews,

                COALESCE(SUM(
                    status = 'pending'
                ), 0) AS pending_reviews,

                COALESCE(SUM(
                    status = 'approved'
                ), 0) AS approved_reviews,

                COALESCE(SUM(
                    status = 'rejected'
                ), 0) AS rejected_reviews,

                COALESCE(SUM(
                    is_verified = 1
                    AND status = 'approved'
                ), 0) AS verified_reviews,

                COALESCE(ROUND(AVG(
                    CASE
                        WHEN status = 'approved'
                        THEN rating
                        ELSE NULL
                    END
                ), 1), 0) AS average_rating

             FROM reviews"
        );
    }
}
