<?php

require_once __DIR__ . '/../core/base_class.php';

class OrderClass extends BaseClass
{
    // Generate a unique order reference
    public function generateOrderNumber()
    {
        return 'PL-' . date('Ymd') . '-' .
            strtoupper(bin2hex(random_bytes(8)));
    }

    // Create a pending order
    // Called inside the checkout transaction
    public function create($data)
    {
        $sql = "INSERT INTO orders
                (
                    user_id,
                    order_number,
                    promotion_id,
                    subtotal,
                    discount,
                    delivery_fee,
                    total_amount,
                    currency,
                    order_status,
                    payment_status,
                    delivery_method,
                    recipient_name,
                    recipient_phone,
                    delivery_address,
                    digital_address,
                    customer_notes
                )
                VALUES (
                    ?, ?, ?, ?, ?, ?, ?, 'GHS',
                    'pending', 'pending',
                    ?, ?, ?, ?, ?, ?
                )";

        return $this->insert(
            $sql,
            'isissssssssss',
            [
                $data['user_id'],
                $data['order_number']
                    ?? $this->generateOrderNumber(),
                $data['promotion_id'] ?? null,
                $data['subtotal'],
                $data['discount'] ?? '0.00',
                $data['delivery_fee'] ?? '0.00',
                $data['total_amount'],
                $data['delivery_method'],
                $data['recipient_name'],
                $data['recipient_phone'],
                $data['delivery_address'] ?? null,
                $data['digital_address'] ?? null,
                $data['customer_notes'] ?? null
            ]
        );
    }

    // Save a historical snapshot of an ordered item
    public function addItem($orderId, $data)
    {
        $sql = "INSERT INTO order_items
                (
                    order_id,
                    product_id,
                    variant_id,
                    product_name,
                    variant_name,
                    sku,
                    quantity,
                    unit_price,
                    total_price
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        return $this->insert(
            $sql,
            'iiisssiss',
            [
                $orderId,
                $data['product_id'],
                $data['variant_id'] ?? null,
                $data['product_name'],
                $data['variant_name'] ?? null,
                $data['sku'],
                $data['quantity'],
                $data['unit_price'],
                $data['total_price']
            ]
        );
    }

    // Find order by ID
    public function findById($id)
    {
        $sql = "SELECT o.*,
                       u.name AS customer_name,
                       u.email AS customer_email,
                       p.title AS promotion_title

                FROM orders o

                INNER JOIN users u
                    ON o.user_id = u.id

                LEFT JOIN promotions p
                    ON o.promotion_id = p.id

                WHERE o.id = ?";

        return $this->fetchOne($sql, 'i', [$id]);
    }

    // Find order by order number
    public function findByNumber($orderNumber)
    {
        return $this->fetchOne(
            "SELECT * FROM orders
             WHERE order_number = ?",
            's',
            [$orderNumber]
        );
    }

    // Lock order during a database transaction
    public function lockOrder($orderId)
    {
        return $this->fetchOne(
            "SELECT * FROM orders
             WHERE id = ? FOR UPDATE",
            'i',
            [$orderId]
        );
    }

    // Retrieve an order belonging to a customer
    public function findCustomerOrder(
        $userId,
        $orderId
    ) {
        return $this->fetchOne(
            "SELECT * FROM orders
             WHERE id = ? AND user_id = ?",
            'ii',
            [$orderId, $userId]
        );
    }

    // Retrieve ordered products
    public function getItems($orderId)
    {
        $sql = "SELECT oi.*,
                       p.slug AS product_slug,
                       COALESCE(
                           v.image,
                           p.image
                       ) AS product_image

                FROM order_items oi

                LEFT JOIN products p
                    ON oi.product_id = p.id

                LEFT JOIN product_variants v
                    ON oi.variant_id = v.id

                WHERE oi.order_id = ?

                ORDER BY oi.id ASC";

        return $this->fetchAll(
            $sql,
            'i',
            [$orderId]
        );
    }

    // Retrieve customer order history
    public function getCustomerOrders(
        $userId,
        $limit = 20,
        $offset = 0
    ) {
        $sql = "SELECT o.*,

                       (
                           SELECT COALESCE(
                               SUM(oi.quantity), 0
                           )
                           FROM order_items oi
                           WHERE oi.order_id = o.id
                       ) AS total_items

                FROM orders o

                WHERE o.user_id = ?

                ORDER BY o.created_at DESC, o.id DESC

                LIMIT ? OFFSET ?";

        return $this->fetchAll(
            $sql,
            'iii',
            [
                $userId,
                max(1, min(100, (int) $limit)),
                max(0, (int) $offset)
            ]
        );
    }

    // Count customer orders
    public function countCustomerOrders($userId)
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM orders
             WHERE user_id = ?",
            'i',
            [$userId]
        );

        return (int) $result['total'];
    }

    // Retrieve full order details
    public function getDetails($orderId)
    {
        $order = $this->findById($orderId);

        if (!$order) {
            return null;
        }

        $order['items'] = $this->getItems($orderId);

        $order['history'] = $this->getStatusHistory(
            $orderId
        );

        $order['delivery'] = $this->getDelivery(
            $orderId
        );

        return $order;
    }

    // Retrieve customer-owned order details
    public function getCustomerDetails(
        $userId,
        $orderId
    ) {
        if (!$this->findCustomerOrder($userId, $orderId)) {
            return null;
        }

        return $this->getDetails($orderId);
    }

    // ==========================================
    // ADMIN ORDER MANAGEMENT
    // ==========================================

    private function buildFilters($filters)
    {
        $conditions = ['1 = 1'];
        $types = '';
        $params = [];

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $conditions[] = "(
                o.order_number LIKE ?
                OR u.name LIKE ?
                OR u.email LIKE ?
            )";

            $types .= 'sss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['order_status'])) {
            $conditions[] = "o.order_status = ?";
            $types .= 's';
            $params[] = $filters['order_status'];
        }

        if (!empty($filters['payment_status'])) {
            $conditions[] = "o.payment_status = ?";
            $types .= 's';
            $params[] = $filters['payment_status'];
        }

        if (!empty($filters['delivery_method'])) {
            $conditions[] = "o.delivery_method = ?";
            $types .= 's';
            $params[] = $filters['delivery_method'];
        }

        if (!empty($filters['date_from'])) {
            $conditions[] = "o.created_at >= ?";
            $types .= 's';

            $params[] = $filters['date_from'] .
                ' 00:00:00';
        }

        if (!empty($filters['date_to'])) {
            $conditions[] = "o.created_at <
                DATE_ADD(?, INTERVAL 1 DAY)";

            $types .= 's';
            $params[] = $filters['date_to'];
        }

        return [
            'where' => implode(' AND ', $conditions),
            'types' => $types,
            'params' => $params
        ];
    }

    // Retrieve filtered orders for admin
    public function getAllAdmin(
        $filters = [],
        $limit = 20,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters);

        $sql = "SELECT o.*,
                       u.name AS customer_name,
                       u.email AS customer_email

                FROM orders o

                INNER JOIN users u
                    ON o.user_id = u.id

                WHERE " . $query['where'] . "

                ORDER BY o.created_at DESC, o.id DESC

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

    // Count filtered orders
    public function countAdmin($filters = [])
    {
        $query = $this->buildFilters($filters);

        $sql = "SELECT COUNT(*) AS total
                FROM orders o

                INNER JOIN users u
                    ON o.user_id = u.id

                WHERE " . $query['where'];

        $result = $this->fetchOne(
            $sql,
            $query['types'],
            $query['params']
        );

        return (int) $result['total'];
    }

    // ==========================================
    // ORDER STATUS MANAGEMENT
    // ==========================================

    // Check permitted order status transitions
    public function validTransition($old, $new)
    {
        $transitions = [
            'pending' => [
                'confirmed',
                'cancelled'
            ],
            'confirmed' => [
                'processing',
                'cancelled'
            ],
            'processing' => [
                'shipped',
                'delivered',
                'cancelled'
            ],
            'shipped' => [
                'delivered'
            ],
            'delivered' => [],
            'cancelled' => []
        ];

        return in_array(
            $new,
            $transitions[$old] ?? [],
            true
        );
    }

    // Update order status
    // Caller must hold the order lock in a transaction
    public function updateStatus(
        $orderId,
        $newStatus,
        $changedBy = null,
        $notes = null
    ) {
        $order = $this->lockOrder($orderId);

        if (!$order) {
            throw new RuntimeException(
                'Order not found.'
            );
        }

        $oldStatus = $order['order_status'];

        if ($oldStatus === $newStatus) {
            return true;
        }

        if (
            !$this->validTransition(
                $oldStatus,
                $newStatus
            )
        ) {
            throw new RuntimeException(
                'Invalid order status transition.'
            );
        }

        // Do not fulfil an unpaid order
        if (
            in_array(
                $newStatus,
                [
                    'confirmed',
                    'processing',
                    'shipped',
                    'delivered'
                ],
                true
            ) &&
            $order['payment_status'] !== 'paid'
        ) {
            throw new RuntimeException(
                'Payment must be verified first.'
            );
        }

        // Pickup orders cannot be shipped
        if (
            $newStatus === 'shipped' &&
            $order['delivery_method'] === 'pickup'
        ) {
            throw new RuntimeException(
                'Pickup orders cannot be shipped.'
            );
        }

        $affected = $this->modify(
            "UPDATE orders
             SET order_status = ?
             WHERE id = ?
             AND order_status = ?",
            'sis',
            [$newStatus, $orderId, $oldStatus]
        );

        if ($affected !== 1) {
            throw new RuntimeException(
                'Order status update failed.'
            );
        }

        $this->addStatusHistory(
            $orderId,
            $oldStatus,
            $newStatus,
            $changedBy,
            $notes
        );

        return true;
    }

    // Update order payment status
    // Used only by trusted payment processing actions
    public function updatePaymentStatus(
        $orderId,
        $status
    ) {
        $allowed = [
            'pending',
            'paid',
            'failed',
            'partially_refunded',
            'refunded'
        ];

        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException(
                'Invalid payment status.'
            );
        }

        return $this->modify(
            "UPDATE orders
             SET payment_status = ?
             WHERE id = ?",
            'si',
            [$status, $orderId]
        );
    }

    // Record order status history
    public function addStatusHistory(
        $orderId,
        $oldStatus,
        $newStatus,
        $changedBy = null,
        $notes = null
    ) {
        $sql = "INSERT INTO order_status_history
                (
                    order_id,
                    changed_by,
                    old_status,
                    new_status,
                    notes
                )
                VALUES (?, ?, ?, ?, ?)";

        return $this->insert(
            $sql,
            'iisss',
            [
                $orderId,
                $changedBy,
                $oldStatus,
                $newStatus,
                $notes
            ]
        );
    }

    // Retrieve order status timeline
    public function getStatusHistory($orderId)
    {
        $sql = "SELECT h.*,
                       u.name AS changed_by_name

                FROM order_status_history h

                LEFT JOIN users u
                    ON h.changed_by = u.id

                WHERE h.order_id = ?

                ORDER BY h.created_at ASC, h.id ASC";

        return $this->fetchAll(
            $sql,
            'i',
            [$orderId]
        );
    }

    // ==========================================
    // DELIVERY MANAGEMENT
    // ==========================================

    public function generateTrackingNumber()
    {
        return 'PL-TRK-' .
            strtoupper(bin2hex(random_bytes(8)));
    }

    // Create delivery record
    public function createDelivery($orderId, $data = [])
    {
        $sql = "INSERT INTO deliveries
                (
                    order_id,
                    tracking_number,
                    courier_name,
                    courier_phone,
                    estimated_delivery,
                    delivery_notes,
                    status
                )
                VALUES (?, ?, ?, ?, ?, ?, 'pending')";

        return $this->insert(
            $sql,
            'isssss',
            [
                $orderId,
                $data['tracking_number']
                    ?? $this->generateTrackingNumber(),
                $data['courier_name'] ?? null,
                $data['courier_phone'] ?? null,
                $data['estimated_delivery'] ?? null,
                $data['delivery_notes'] ?? null
            ]
        );
    }

    // Retrieve delivery information
    public function getDelivery($orderId)
    {
        return $this->fetchOne(
            "SELECT * FROM deliveries
             WHERE order_id = ?",
            'i',
            [$orderId]
        );
    }

    // Update courier and delivery information
    public function updateTracking($orderId, $trackingNumber, $courier)
    {
        return $this->modify(
            "UPDATE deliveries SET tracking_number = ?, courier_name = ? WHERE order_id = ?",
            'ssi', [$trackingNumber, $courier, $orderId]
        );
    }

    public function updateDelivery($orderId, $data)
    {
        $sql = "UPDATE deliveries
                SET courier_name = ?,
                    courier_phone = ?,
                    estimated_delivery = ?,
                    delivery_notes = ?
                WHERE order_id = ?";

        return $this->modify(
            $sql,
            'ssssi',
            [
                $data['courier_name'] ?? null,
                $data['courier_phone'] ?? null,
                $data['estimated_delivery'] ?? null,
                $data['delivery_notes'] ?? null,
                $orderId
            ]
        );
    }

    // Update delivery status
    public function updateDeliveryStatus(
        $orderId,
        $status
    ) {
        $allowed = [
            'pending',
            'dispatched',
            'in_transit',
            'delivered',
            'failed',
            'returned'
        ];

        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException(
                'Invalid delivery status.'
            );
        }

        $sql = "UPDATE deliveries
                SET status = ?,

                    dispatched_at = CASE
                        WHEN ? = 'dispatched'
                        THEN COALESCE(
                            dispatched_at, NOW()
                        )
                        ELSE dispatched_at
                    END,

                    delivered_at = CASE
                        WHEN ? = 'delivered'
                        THEN COALESCE(
                            delivered_at, NOW()
                        )
                        ELSE delivered_at
                    END

                WHERE order_id = ?";

        return $this->modify(
            $sql,
            'sssi',
            [$status, $status, $status, $orderId]
        );
    }

    // Track a delivery belonging to a customer
    public function trackOrder(
        $userId,
        $trackingNumber
    ) {
        $sql = "SELECT d.*,
                       o.order_number,
                       o.order_status

                FROM deliveries d

                INNER JOIN orders o
                    ON d.order_id = o.id

                WHERE d.tracking_number = ?
                AND o.user_id = ?";

        return $this->fetchOne(
            $sql,
            'si',
            [$trackingNumber, $userId]
        );
    }

    // ==========================================
    // ADMIN STATISTICS
    // ==========================================

    public function getStatistics()
    {
        $sql = "SELECT COUNT(*) AS total_orders,

                       COALESCE(SUM(
                           order_status = 'pending'
                       ), 0) AS pending_orders,

                       COALESCE(SUM(
                           order_status = 'processing'
                       ), 0) AS processing_orders,

                       COALESCE(SUM(
                           order_status = 'shipped'
                       ), 0) AS shipped_orders,

                       COALESCE(SUM(
                           order_status = 'delivered'
                       ), 0) AS delivered_orders,

                       COALESCE(SUM(
                           order_status = 'cancelled'
                       ), 0) AS cancelled_orders,

                       COALESCE(SUM(
                           CASE
                               WHEN payment_status = 'paid'
                               AND order_status != 'cancelled'
                               THEN total_amount
                               ELSE 0
                           END
                       ), 0) AS paid_order_value

                FROM orders";

        return $this->fetchOne($sql);
    }

    // Monthly paid order values for admin charts
    public function getMonthlySales($year)
    {
        $sql = "SELECT MONTH(created_at) AS month,
                       COUNT(*) AS total_orders,
                       SUM(total_amount) AS total_sales

                FROM orders

                WHERE created_at >= ?
                AND created_at < ?
                AND payment_status = 'paid'
                AND order_status != 'cancelled'

                GROUP BY MONTH(created_at)

                ORDER BY month ASC";

        return $this->fetchAll(
            $sql,
            'ss',
            [
                $year . '-01-01 00:00:00',
                ((int) $year + 1) . '-01-01 00:00:00'
            ]
        );
    }
}
