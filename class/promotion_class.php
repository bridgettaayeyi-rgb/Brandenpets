<?php

require_once __DIR__ . '/../core/base_class.php';

class PromotionClass extends BaseClass
{
    // Convert decimal amounts into pesewas
    private function toPesewas($amount)
    {
        $parts = explode('.', (string) $amount, 2);

        return ((int) $parts[0] * 100) +
            (int) str_pad(
                $parts[1] ?? '',
                2,
                '0',
                STR_PAD_RIGHT
            );
    }

    // Convert pesewas into decimal cedis
    private function toCedis($amount)
    {
        return intdiv($amount, 100) . '.' .
            str_pad(
                (string) ($amount % 100),
                2,
                '0',
                STR_PAD_LEFT
            );
    }

    // Normalize coupon codes
    private function normalizeCode($code)
    {
        if ($code === null || trim($code) === '') {
            return null;
        }

        return strtoupper(trim($code));
    }

    // Create a promotion
    public function create($data)
    {
        $sql = "INSERT INTO promotions
                (
                    title,
                    description,
                    coupon_code,
                    discount_type,
                    discount_value,
                    minimum_order,
                    maximum_discount,
                    usage_limit,
                    per_user_limit,
                    banner_image,
                    starts_at,
                    ends_at,
                    is_holiday_deal,
                    is_active
                )
                VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?
                )";

        return $this->insert(
            $sql,
            'sssssssiisssii',
            [
                $data['title'],
                $data['description'] ?? null,
                $this->normalizeCode(
                    $data['coupon_code'] ?? null
                ),
                $data['discount_type'],
                $data['discount_value'],
                $data['minimum_order'] ?? '0.00',
                $data['maximum_discount'] ?? null,
                $data['usage_limit'] ?? null,
                $data['per_user_limit'] ?? 1,
                $data['banner_image'] ?? null,
                $data['starts_at'],
                $data['ends_at'],
                $data['is_holiday_deal'] ?? 0,
                $data['is_active'] ?? 1
            ]
        );
    }

    // Retrieve promotion by ID
    public function findById($id)
    {
        return $this->fetchOne(
            "SELECT * FROM promotions WHERE id = ?",
            'i',
            [$id]
        );
    }

    // Retrieve promotion by coupon code
    public function findByCode($code)
    {
        return $this->fetchOne(
            "SELECT * FROM promotions
             WHERE coupon_code = ?",
            's',
            [$this->normalizeCode($code)]
        );
    }

    // Check for duplicate coupon codes
    public function codeExists($code, $excludeId = null)
    {
        $code = $this->normalizeCode($code);

        if ($code === null) {
            return false;
        }

        if ($excludeId !== null) {
            return $this->fetchOne(
                "SELECT id FROM promotions
                 WHERE coupon_code = ?
                 AND id != ?",
                'si',
                [$code, $excludeId]
            ) !== null;
        }

        return $this->findByCode($code) !== null;
    }

    // Retrieve active promotions
    public function getActive()
    {
        $sql = "SELECT p.*,

                       (
                           SELECT COUNT(*)
                           FROM coupon_redemptions cr
                           WHERE cr.promotion_id = p.id
                       ) AS total_redemptions

                FROM promotions p

                WHERE p.is_active = 1
                AND p.starts_at <= NOW()
                AND p.ends_at > NOW()

                AND (
                    p.usage_limit IS NULL
                    OR p.usage_limit > (
                        SELECT COUNT(*)
                        FROM coupon_redemptions cr
                        WHERE cr.promotion_id = p.id
                    )
                )

                ORDER BY p.starts_at DESC";

        return $this->fetchAll($sql);
    }

    // Retrieve active holiday deals
    public function getHolidayDeals()
    {
        $sql = "SELECT p.*
                FROM promotions p

                WHERE p.is_holiday_deal = 1
                AND p.is_active = 1
                AND (
                p.coupon_code IS NULL
                OR p.coupon_code = ''
                )
                AND p.starts_at <= NOW()
                AND p.ends_at > NOW()

                AND (
                    p.usage_limit IS NULL
                    OR p.usage_limit > (
                        SELECT COUNT(*)
                        FROM coupon_redemptions cr
                        WHERE cr.promotion_id = p.id
                    )
                )

                ORDER BY p.ends_at ASC";

        return $this->fetchAll($sql);
    }

    // Retrieve promotions for admin
    public function getAllAdmin(
        $search = '',
        $limit = 50,
        $offset = 0
    ) {
        $search = '%' . $search . '%';

        $sql = "SELECT p.*,

                       (
                           SELECT COUNT(*)
                           FROM coupon_redemptions cr
                           WHERE cr.promotion_id = p.id
                       ) AS total_redemptions,

                       CASE
                           WHEN p.is_active = 0
                           THEN 'inactive'

                           WHEN p.starts_at > NOW()
                           THEN 'scheduled'

                           WHEN p.ends_at <= NOW()
                           THEN 'expired'

                           ELSE 'active'
                       END AS promotion_status

                FROM promotions p

                WHERE p.title LIKE ?
                OR p.coupon_code LIKE ?

                ORDER BY p.created_at DESC, p.id DESC

                LIMIT ? OFFSET ?";

        return $this->fetchAll(
            $sql,
            'ssii',
            [
                $search,
                $search,
                max(1, min(100, (int) $limit)),
                max(0, (int) $offset)
            ]
        );
    }

    // Update promotion details
    public function update($id, $data)
    {
        $sql = "UPDATE promotions
                SET title = ?,
                    description = ?,
                    coupon_code = ?,
                    discount_type = ?,
                    discount_value = ?,
                    minimum_order = ?,
                    maximum_discount = ?,
                    usage_limit = ?,
                    per_user_limit = ?,
                    banner_image = ?,
                    starts_at = ?,
                    ends_at = ?,
                    is_holiday_deal = ?,
                    is_active = ?
                WHERE id = ?";

        return $this->modify(
            $sql,
            'sssssssiisssiii',
            [
                $data['title'],
                $data['description'] ?? null,
                $this->normalizeCode(
                    $data['coupon_code'] ?? null
                ),
                $data['discount_type'],
                $data['discount_value'],
                $data['minimum_order'] ?? '0.00',
                $data['maximum_discount'] ?? null,
                $data['usage_limit'] ?? null,
                $data['per_user_limit'] ?? 1,
                $data['banner_image'] ?? null,
                $data['starts_at'],
                $data['ends_at'],
                $data['is_holiday_deal'] ?? 0,
                $data['is_active'] ?? 1,
                $id
            ]
        );
    }

    // Activate or deactivate a promotion
    public function updateBanner($id, $path)
    {
        return $this->modify('UPDATE promotions SET banner_image = ? WHERE id = ?', 'si', [$path, $id]);
    }

    public function updateStatus($id, $isActive)
    {
        return $this->modify(
            "UPDATE promotions
             SET is_active = ?
             WHERE id = ?",
            'ii',
            [$isActive, $id]
        );
    }

    // Archive a promotion
    public function delete($id)
    {
        return $this->updateStatus($id, 0);
    }

    // ==========================================
    // PROMOTION PRODUCTS
    // ==========================================

    // Associate a product with a promotion
    public function addProduct($promotionId, $productId)
    {
        return $this->modify(
            "INSERT INTO promotion_products
             (promotion_id, product_id)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE
             product_id = VALUES(product_id)",
            'ii',
            [$promotionId, $productId]
        );
    }

    // Remove a product from a promotion
    public function removeProduct(
        $promotionId,
        $productId
    ) {
        return $this->modify(
            "DELETE FROM promotion_products
             WHERE promotion_id = ?
             AND product_id = ?",
            'ii',
            [$promotionId, $productId]
        );
    }

    // Retrieve associated product IDs
    public function getProductIds($promotionId)
    {
        $records = $this->fetchAll(
            "SELECT product_id
             FROM promotion_products
             WHERE promotion_id = ?",
            'i',
            [$promotionId]
        );

        return array_map(
            'intval',
            array_column($records, 'product_id')
        );
    }

    // Retrieve associated products
    public function getProducts($promotionId)
    {
        $sql = "SELECT p.*
                FROM promotion_products pp

                INNER JOIN products p
                    ON pp.product_id = p.id

                INNER JOIN categories c
                    ON p.category_id = c.id

                WHERE pp.promotion_id = ?
                AND p.status = 'active'
                AND c.is_active = 1

                ORDER BY p.name ASC";

        return $this->fetchAll(
            $sql,
            'i',
            [$promotionId]
        );
    }

    // Retrieve active promotions for a product
    public function getForProduct($productId)
    {
        $sql = "SELECT p.*
                FROM promotions p

                WHERE p.is_active = 1
                AND p.starts_at <= NOW()
                AND p.ends_at > NOW()
                AND (
                p.coupon_code IS NULL
                OR p.coupon_code = ''
                )

                AND (
                    NOT EXISTS (
                        SELECT 1
                        FROM promotion_products pp
                        WHERE pp.promotion_id = p.id
                    )
                    OR EXISTS (
                        SELECT 1
                        FROM promotion_products pp
                        WHERE pp.promotion_id = p.id
                        AND pp.product_id = ?
                    )
                )

                AND (
                    p.usage_limit IS NULL
                    OR p.usage_limit > (
                        SELECT COUNT(*)
                        FROM coupon_redemptions cr
                        WHERE cr.promotion_id = p.id
                    )
                )

                ORDER BY p.ends_at ASC";

        return $this->fetchAll(
            $sql,
            'i',
            [$productId]
        );
    }

    // ==========================================
    // COUPON VALIDATION
    // ==========================================

    // Count total redemptions
    public function countRedemptions($promotionId)
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM coupon_redemptions
             WHERE promotion_id = ?",
            'i',
            [$promotionId]
        );

        return (int) $result['total'];
    }

    // Count redemptions by a particular customer
    public function countUserRedemptions(
        $promotionId,
        $userId
    ) {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM coupon_redemptions
             WHERE promotion_id = ?
             AND user_id = ?",
            'ii',
            [$promotionId, $userId]
        );

        return (int) $result['total'];
    }

    // Standard unsuccessful validation response
    private function invalid($message)
    {
        return [
            'valid' => false,
            'message' => $message,
            'discount' => '0.00',
            'promotion_id' => null
        ];
    }

    // Validate a coupon against trusted cart items
    public function validateCoupon(
        $code,
        $userId,
        $cartItems
    ) {
        $promotion = $this->findByCode($code);

        if (!$promotion) {
            return $this->invalid(
                'Invalid coupon code.'
            );
        }

        return $this->validatePromotion(
            $promotion['id'],
            $userId,
            $cartItems
        );
    }

    // Validate any promotion
    public function validatePromotion(
        $promotionId,
        $userId,
        $cartItems
    ) {
        $promotion = $this->findById($promotionId);

        if (!$promotion || !$promotion['is_active']) {
            return $this->invalid(
                'This promotion is unavailable.'
            );
        }

        $now = date('Y-m-d H:i:s');

        if ($promotion['starts_at'] > $now) {
            return $this->invalid(
                'This promotion has not started.'
            );
        }

        if ($promotion['ends_at'] <= $now) {
            return $this->invalid(
                'This promotion has expired.'
            );
        }

        if (empty($cartItems)) {
            return $this->invalid(
                'Your cart is empty.'
            );
        }

        // Check global usage limit
        if (
            $promotion['usage_limit'] !== null &&
            $this->countRedemptions($promotionId) >=
                (int) $promotion['usage_limit']
        ) {
            return $this->invalid(
                'This promotion has reached its usage limit.'
            );
        }

        // Check individual customer usage limit
        if (
            $promotion['per_user_limit'] !== null &&
            $this->countUserRedemptions(
                $promotionId,
                $userId
            ) >= (int) $promotion['per_user_limit']
        ) {
            return $this->invalid(
                'You have already used this promotion.'
            );
        }

        $eligibleIds = $this->getProductIds(
            $promotionId
        );

        $subtotal = 0;
        $eligibleSubtotal = 0;

        foreach ($cartItems as $item) {
            if (empty($item['is_available'])) {
                return $this->invalid(
                    'Resolve unavailable cart items first.'
                );
            }

            $lineTotal = $this->toPesewas(
                $item['line_total']
            );

            $subtotal += $lineTotal;

            // Exclude pharmacy products from discounts
            if (
                ($item['product_type'] ?? '')
                    === 'pharmacy'
            ) {
                continue;
            }

            // No associated products means storewide
            if (
                empty($eligibleIds) ||
                in_array(
                    (int) $item['product_id'],
                    $eligibleIds,
                    true
                )
            ) {
                $eligibleSubtotal += $lineTotal;
            }
        }

        $minimumOrder = $this->toPesewas(
            $promotion['minimum_order']
        );

        if ($subtotal < $minimumOrder) {
            return $this->invalid(
                'Minimum order value of GHS ' .
                $promotion['minimum_order'] .
                ' is required.'
            );
        }

        if ($eligibleSubtotal <= 0) {
            return $this->invalid(
                'No eligible products are in your cart.'
            );
        }

        // Calculate percentage discount
        if ($promotion['discount_type'] === 'percentage') {
            $rate = $this->toPesewas(
                $promotion['discount_value']
            );

            if ($rate <= 0 || $rate > 10000) {
                return $this->invalid(
                    'Invalid promotion configuration.'
                );
            }

            // 1500 represents 15.00 percent
            $whole = intdiv($eligibleSubtotal, 10000);
            $remainder = $eligibleSubtotal % 10000;

            $discount = ($whole * $rate) +
                intdiv(
                    ($remainder * $rate) + 5000,
                    10000
                );

        } elseif ($promotion['discount_type'] === 'fixed') {
            $discount = $this->toPesewas(
                $promotion['discount_value']
            );

        } else {
            return $this->invalid(
                'Invalid discount type.'
            );
        }

        // Apply maximum discount if configured
        if ($promotion['maximum_discount'] !== null) {
            $discount = min(
                $discount,
                $this->toPesewas(
                    $promotion['maximum_discount']
                )
            );
        }

        // Prevent discounts exceeding eligible value
        $discount = min(
            $discount,
            $eligibleSubtotal
        );

        if ($discount <= 0) {
            return $this->invalid(
                'No discount is available for this cart.'
            );
        }

        return [
            'valid' => true,
            'message' => 'Promotion applied successfully.',
            'promotion_id' => (int) $promotionId,
            'promotion_title' => $promotion['title'],
            'coupon_code' => $promotion['coupon_code'],
            'subtotal' => $this->toCedis($subtotal),
            'eligible_subtotal' =>
                $this->toCedis($eligibleSubtotal),
            'discount' => $this->toCedis($discount),
            'discounted_subtotal' =>
                $this->toCedis($subtotal - $discount)
        ];
    }

    // ==========================================
    // COUPON REDEMPTION
    // ==========================================

    // Record a redemption inside checkout transaction
    public function recordRedemption(
        $promotionId,
        $userId,
        $orderId,
        $cartItems
    ) {
        // Caller must already have an open transaction.
        // Lock promotion to serialize competing redemptions.
        $promotion = $this->fetchOne(
            "SELECT id FROM promotions
             WHERE id = ? FOR UPDATE",
            'i',
            [$promotionId]
        );

        if (!$promotion) {
            throw new RuntimeException(
                'Promotion not found.'
            );
        }

        $order = $this->fetchOne(
            "SELECT id, user_id, promotion_id, discount,
                    order_status
             FROM orders
             WHERE id = ? FOR UPDATE",
            'i',
            [$orderId]
        );

        if (
            !$order ||
            (int) $order['user_id'] !== (int) $userId ||
            (int) $order['promotion_id']
                !== (int) $promotionId ||
            $order['order_status'] === 'cancelled'
        ) {
            throw new RuntimeException(
                'Invalid order for promotion redemption.'
            );
        }

        // Return existing redemption for repeated requests
        $existing = $this->fetchOne(
            "SELECT * FROM coupon_redemptions
             WHERE order_id = ?",
            'i',
            [$orderId]
        );

        if ($existing) {
            if (
                (int) $existing['promotion_id']
                    !== (int) $promotionId ||
                (int) $existing['user_id']
                    !== (int) $userId
            ) {
                throw new RuntimeException(
                    'Order redemption does not match.'
                );
            }

            return (int) $existing['id'];
        }

        // Lock redemption rows and read current usage
        $redemptions = $this->fetchAll(
            "SELECT id, user_id
             FROM coupon_redemptions
             WHERE promotion_id = ?
             FOR UPDATE",
            'i',
            [$promotionId]
        );

        $current = $this->fetchOne(
            "SELECT usage_limit, per_user_limit
             FROM promotions
             WHERE id = ? FOR UPDATE",
            'i',
            [$promotionId]
        );

        $userCount = 0;

        foreach ($redemptions as $redemption) {
            if (
                (int) $redemption['user_id']
                    === (int) $userId
            ) {
                $userCount++;
            }
        }

        if (
            $current['usage_limit'] !== null &&
            count($redemptions) >=
                (int) $current['usage_limit']
        ) {
            throw new RuntimeException(
                'Promotion usage limit reached.'
            );
        }

        if (
            $current['per_user_limit'] !== null &&
            $userCount >= (int) $current['per_user_limit']
        ) {
            throw new RuntimeException(
                'Customer promotion limit reached.'
            );
        }

        $validation = $this->validatePromotion(
            $promotionId,
            $userId,
            $cartItems
        );

        if (!$validation['valid']) {
            throw new RuntimeException(
                $validation['message']
            );
        }

        if (
            $this->toPesewas($order['discount']) !==
            $this->toPesewas($validation['discount'])
        ) {
            throw new RuntimeException(
                'Order discount does not match promotion.'
            );
        }

        return $this->insert(
            "INSERT INTO coupon_redemptions
             (promotion_id, user_id,
              order_id, discount_amount)
             VALUES (?, ?, ?, ?)",
            'iiis',
            [
                $promotionId,
                $userId,
                $orderId,
                $validation['discount']
            ]
        );
    }

    // Release a redemption for a cancelled order
    public function releaseRedemption($orderId)
    {
        // Caller must hold the promotion lock
        // inside the order cancellation transaction.
        return $this->modify(
            "DELETE cr FROM coupon_redemptions cr
             INNER JOIN orders o ON cr.order_id = o.id
             WHERE cr.order_id = ?
             AND o.order_status = 'cancelled'
             AND o.payment_status IN ('pending', 'failed')",
            'i',
            [$orderId]
        );
    }

    // Retrieve redemption history for admin
    public function getRedemptions($promotionId)
    {
        $sql = "SELECT cr.*,
                       u.name AS customer_name,
                       u.email,
                       o.order_number,
                       o.order_status,
                       o.payment_status

                FROM coupon_redemptions cr

                INNER JOIN users u
                    ON cr.user_id = u.id

                INNER JOIN orders o
                    ON cr.order_id = o.id

                WHERE cr.promotion_id = ?

                ORDER BY cr.redeemed_at DESC";

        return $this->fetchAll(
            $sql,
            'i',
            [$promotionId]
        );
    }

    // Promotion performance statistics
    public function getStatistics($promotionId)
    {
        $sql = "SELECT COUNT(*) AS total_redemptions,

                       COALESCE(
                           SUM(cr.discount_amount), 0
                       ) AS total_discounts,

                       COALESCE(
                           SUM(
                               CASE
                                   WHEN o.payment_status = 'paid'
                                   AND o.order_status != 'cancelled'
                                   THEN o.total_amount
                                   ELSE 0
                               END
                           ), 0
                       ) AS paid_order_value

                FROM coupon_redemptions cr

                INNER JOIN orders o
                    ON cr.order_id = o.id

                WHERE cr.promotion_id = ?";

        return $this->fetchOne(
            $sql,
            'i',
            [$promotionId]
        );
    }
}
