<?php

require_once __DIR__ . '/../core/base_class.php';

class InventoryClass extends BaseClass
{
    // Validate positive whole-number quantities
    private function validQuantity($quantity)
    {
        if (
            is_bool($quantity) ||
            (!is_int($quantity) && !is_string($quantity))
        ) {
            return false;
        }

        return filter_var(
            $quantity,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        ) !== false;
    }

    // Retrieve current stock
    public function getStock(
        $productId,
        $variantId = null
    ) {
        if ($variantId !== null) {
            $sql = "SELECT stock_quantity
                    FROM product_variants
                    WHERE id = ? AND product_id = ?";

            $result = $this->fetchOne(
                $sql,
                'ii',
                [$variantId, $productId]
            );
        } else {
            $result = $this->fetchOne(
                "SELECT stock_quantity
                 FROM products
                 WHERE id = ?
                 AND NOT EXISTS (
                     SELECT 1 FROM product_variants
                     WHERE product_id = ?
                 )",
                'ii',
                [$productId, $productId]
            );
        }

        return $result
            ? (int) $result['stock_quantity']
            : null;
    }

    // Retrieve purchasable stock
    public function getAvailableStock(
        $productId,
        $variantId = null
    ) {
        if ($variantId !== null) {
            $sql = "SELECT v.stock_quantity
                    FROM product_variants v
                    INNER JOIN products p
                        ON v.product_id = p.id
                    INNER JOIN categories c
                        ON p.category_id = c.id
                    WHERE v.id = ?
                    AND v.product_id = ?
                    AND v.is_active = 1
                    AND p.status = 'active'
                    AND c.is_active = 1";

            $result = $this->fetchOne(
                $sql,
                'ii',
                [$variantId, $productId]
            );
        } else {
            $sql = "SELECT p.stock_quantity
                    FROM products p
                    INNER JOIN categories c
                        ON p.category_id = c.id
                    WHERE p.id = ?
                    AND p.status = 'active'
                    AND c.is_active = 1
                    AND NOT EXISTS (
                        SELECT 1
                        FROM product_variants v
                        WHERE v.product_id = p.id
                    )";

            $result = $this->fetchOne(
                $sql,
                'i',
                [$productId]
            );
        }

        return $result
            ? (int) $result['stock_quantity']
            : 0;
    }

    // Check if requested quantity is available
    public function hasEnoughStock(
        $productId,
        $quantity,
        $variantId = null
    ) {
        if (!$this->validQuantity($quantity)) {
            return false;
        }

        return $this->getAvailableStock(
            $productId,
            $variantId
        ) >= (int) $quantity;
    }

    // Reduce stock atomically
    public function reduceStock(
        $productId,
        $quantity,
        $variantId = null
    ) {
        if (!$this->validQuantity($quantity)) {
            return false;
        }

        if ($variantId !== null) {
            $sql = "UPDATE product_variants v
                    INNER JOIN products p
                        ON v.product_id = p.id
                    INNER JOIN categories c
                        ON p.category_id = c.id

                    SET v.stock_quantity =
                        v.stock_quantity - ?

                    WHERE v.id = ?
                    AND v.product_id = ?
                    AND v.stock_quantity >= ?
                    AND v.is_active = 1
                    AND p.status = 'active'
                    AND c.is_active = 1";

            $affected = $this->modify(
                $sql,
                'iiii',
                [
                    $quantity,
                    $variantId,
                    $productId,
                    $quantity
                ]
            );
        } else {
            $sql = "UPDATE products p
                    INNER JOIN categories c
                        ON p.category_id = c.id

                    SET p.stock_quantity =
                        p.stock_quantity - ?

                    WHERE p.id = ?
                    AND p.stock_quantity >= ?
                    AND p.status = 'active'
                    AND c.is_active = 1
                    AND NOT EXISTS (
                        SELECT 1
                        FROM product_variants v
                        WHERE v.product_id = p.id
                    )";

            $affected = $this->modify(
                $sql,
                'iii',
                [$quantity, $productId, $quantity]
            );
        }

        return $affected === 1;
    }

    // Increase stock after restocking or order cancellation
    public function increaseStock(
        $productId,
        $quantity,
        $variantId = null
    ) {
        if (!$this->validQuantity($quantity)) {
            return false;
        }

        if ($variantId !== null) {
            $sql = "UPDATE product_variants
                    SET stock_quantity =
                        stock_quantity + ?
                    WHERE id = ?
                    AND product_id = ?";

            $affected = $this->modify(
                $sql,
                'iii',
                [$quantity, $variantId, $productId]
            );
        } else {
            $sql = "UPDATE products
                    SET stock_quantity =
                        stock_quantity + ?
                    WHERE id = ?
                    AND NOT EXISTS (
                        SELECT 1
                        FROM product_variants
                        WHERE product_id = ?
                    )";

            $affected = $this->modify(
                $sql,
                'iii',
                [$quantity, $productId, $productId]
            );
        }

        return $affected === 1;
    }

    // Set exact stock quantity after physical stock count
    public function setStock(
        $productId,
        $quantity,
        $variantId = null
    ) {
        if (
            is_bool($quantity) ||
            (!is_int($quantity) && !is_string($quantity)) ||
            filter_var(
                $quantity,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0]]
            ) === false
        ) {
            return false;
        }

        if ($variantId !== null) {
            $sql = "UPDATE product_variants
                    SET stock_quantity = ?
                    WHERE id = ?
                    AND product_id = ?";

            $affected = $this->modify(
                $sql,
                'iii',
                [$quantity, $variantId, $productId]
            );
        } else {
            $sql = "UPDATE products
                    SET stock_quantity = ?
                    WHERE id = ?
                    AND NOT EXISTS (
                        SELECT 1
                        FROM product_variants
                        WHERE product_id = ?
                    )";

            $affected = $this->modify(
                $sql,
                'iii',
                [$quantity, $productId, $productId]
            );
        }

        // An unchanged quantity is also a valid result
        return $affected === 1 ||
            $this->getStock(
                $productId,
                $variantId
            ) === (int) $quantity;
    }

    // Retrieve low-stock products and variants
    public function getLowStock()
    {
        $sql = "
            SELECT p.id AS product_id,
                   NULL AS variant_id,
                   p.name AS product_name,
                   NULL AS variant_name,
                   p.sku,
                   p.stock_quantity,
                   p.low_stock_threshold

            FROM products p

            WHERE p.status = 'active'
            AND p.stock_quantity > 0
            AND p.stock_quantity <= p.low_stock_threshold

            AND NOT EXISTS (
                SELECT 1 FROM product_variants v
                WHERE v.product_id = p.id
            )

            UNION ALL

            SELECT p.id AS product_id,
                   v.id AS variant_id,
                   p.name AS product_name,
                   v.variant_name,
                   v.sku,
                   v.stock_quantity,
                   p.low_stock_threshold

            FROM product_variants v

            INNER JOIN products p
                ON v.product_id = p.id

            WHERE p.status = 'active'
            AND v.is_active = 1
            AND v.stock_quantity > 0
            AND v.stock_quantity <= p.low_stock_threshold

            ORDER BY stock_quantity ASC
        ";

        return $this->fetchAll($sql);
    }

    // Retrieve out-of-stock products and variants
    public function getOutOfStock()
    {
        $sql = "
            SELECT p.id AS product_id,
                   NULL AS variant_id,
                   p.name AS product_name,
                   NULL AS variant_name,
                   p.sku,
                   p.stock_quantity

            FROM products p

            WHERE p.status = 'active'
            AND p.stock_quantity = 0

            AND NOT EXISTS (
                SELECT 1 FROM product_variants v
                WHERE v.product_id = p.id
            )

            UNION ALL

            SELECT p.id AS product_id,
                   v.id AS variant_id,
                   p.name AS product_name,
                   v.variant_name,
                   v.sku,
                   v.stock_quantity

            FROM product_variants v

            INNER JOIN products p
                ON v.product_id = p.id

            WHERE p.status = 'active'
            AND v.is_active = 1
            AND v.stock_quantity = 0

            ORDER BY product_name ASC
        ";

        return $this->fetchAll($sql);
    }

    // Retrieve inventory records for admin
    public function getInventory()
    {
        $sql = "
            SELECT p.id AS product_id,
                   NULL AS variant_id,
                   p.name AS product_name,
                   NULL AS variant_name,
                   p.sku,
                   p.stock_quantity,
                   p.low_stock_threshold,
                   p.price,
                   p.status

            FROM products p

            WHERE NOT EXISTS (
                SELECT 1 FROM product_variants v
                WHERE v.product_id = p.id
            )

            UNION ALL

            SELECT p.id AS product_id,
                   v.id AS variant_id,
                   p.name AS product_name,
                   v.variant_name,
                   v.sku,
                   v.stock_quantity,
                   p.low_stock_threshold,
                   v.price,

                   CASE
                       WHEN v.is_active = 1
                       THEN p.status
                       ELSE 'inactive'
                   END AS status

            FROM product_variants v

            INNER JOIN products p
                ON v.product_id = p.id

            ORDER BY product_name ASC, variant_name ASC
        ";

        return $this->fetchAll($sql);
    }

    // Inventory statistics for admin dashboard
    public function getSummary()
    {
        $inventory = $this->getInventory();

        $summary = [
            'total_items' => 0,
            'total_units' => 0,
            'in_stock' => 0,
            'low_stock' => 0,
            'out_of_stock' => 0
        ];

        foreach ($inventory as $item) {
            if ($item['status'] !== 'active') {
                continue;
            }

            $stock = (int) $item['stock_quantity'];
            $threshold = (int) $item['low_stock_threshold'];

            $summary['total_items']++;
            $summary['total_units'] += $stock;

            if ($stock === 0) {
                $summary['out_of_stock']++;
            } elseif ($stock <= $threshold) {
                $summary['low_stock']++;
            } else {
                $summary['in_stock']++;
            }
        }

        return $summary;
    }

    // Change low-stock alert threshold
    public function updateThreshold($productId, $threshold)
    {
        if (
            is_bool($threshold) ||
            (!is_int($threshold) && !is_string($threshold)) ||
            filter_var(
                $threshold,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0]]
            ) === false
        ) {
            return false;
        }

        return $this->modify(
            "UPDATE products
             SET low_stock_threshold = ?
             WHERE id = ?",
            'ii',
            [$threshold, $productId]
        );
    }
}
