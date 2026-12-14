<?php

require_once __DIR__ . '/../core/base_class.php';

class WishlistClass extends BaseClass
{
    // Add a product to the wishlist
    public function add($userId, $productId)
    {
        $sql = "INSERT INTO wishlists
                (user_id, product_id)

                SELECT ?, p.id
                FROM products p

                INNER JOIN categories c
                    ON p.category_id = c.id

                WHERE p.id = ?
                AND p.status = 'active'
                AND c.is_active = 1

                ON DUPLICATE KEY UPDATE
                    product_id = VALUES(product_id)";

        $this->modify(
            $sql,
            'ii',
            [$userId, $productId]
        );

        return $this->exists($userId, $productId);
    }

    // Check whether a product is already saved
    public function exists($userId, $productId)
    {
        $result = $this->fetchOne(
            "SELECT id FROM wishlists
             WHERE user_id = ?
             AND product_id = ?",
            'ii',
            [$userId, $productId]
        );

        return !empty($result);
    }

    // Remove a product from the wishlist
    public function remove($userId, $productId)
    {
        return $this->modify(
            "DELETE FROM wishlists
             WHERE user_id = ?
             AND product_id = ?",
            'ii',
            [$userId, $productId]
        ) > 0;
    }

    // Toggle wishlist status
    public function toggle($userId, $productId)
    {
        $this->beginTransaction();

        try {
            // Serialize wishlist changes for this customer
            $user = $this->fetchOne(
                "SELECT id FROM users
                 WHERE id = ? FOR UPDATE",
                'i',
                [$userId]
            );

            if (!$user) {
                throw new RuntimeException(
                    'Customer not found.'
                );
            }

            if ($this->exists($userId, $productId)) {
                $this->remove($userId, $productId);

                $result = [
                    'success' => true,
                    'saved' => false,
                    'message' => 'Removed from your wishlist.'
                ];

            } else {
                $saved = $this->add(
                    $userId,
                    $productId
                );

                $result = [
                    'success' => $saved,
                    'saved' => $saved,
                    'message' => $saved
                        ? 'Added to your wishlist.'
                        : 'This product is unavailable.'
                ];
            }

            $this->commit();

            return $result;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Retrieve wishlist products
    public function getItems(
        $userId,
        $limit = 50,
        $offset = 0
    ) {
        $sql = "SELECT w.id AS wishlist_id,
                       w.created_at AS saved_at,
                       p.*,
                       c.name AS category_name,

                       CASE
                           WHEN EXISTS (
                               SELECT 1
                               FROM product_variants v
                               WHERE v.product_id = p.id
                           )
                           THEN (
                               SELECT MIN(v.price)
                               FROM product_variants v
                               WHERE v.product_id = p.id
                               AND v.is_active = 1
                           )
                           ELSE COALESCE(
                               p.sale_price,
                               p.price
                           )
                       END AS display_price,

                       CASE
                           WHEN EXISTS (
                               SELECT 1
                               FROM product_variants v
                               WHERE v.product_id = p.id
                           )
                           THEN COALESCE((
                               SELECT SUM(v.stock_quantity)
                               FROM product_variants v
                               WHERE v.product_id = p.id
                               AND v.is_active = 1
                           ), 0)
                           ELSE p.stock_quantity
                       END AS available_stock,

                       CASE
                           WHEN EXISTS (
                               SELECT 1
                               FROM product_variants v
                               WHERE v.product_id = p.id
                           )
                           THEN 1 ELSE 0
                       END AS has_variants,

                       CASE
                           WHEN p.status = 'active'
                           AND c.is_active = 1
                           THEN 1 ELSE 0
                       END AS is_available

                FROM wishlists w

                INNER JOIN products p
                    ON w.product_id = p.id

                INNER JOIN categories c
                    ON p.category_id = c.id

                WHERE w.user_id = ?

                ORDER BY w.created_at DESC, w.id DESC

                LIMIT ? OFFSET ?";

        $items = $this->fetchAll(
            $sql,
            'iii',
            [
                $userId,
                max(1, min(100, (int) $limit)),
                max(0, (int) $offset)
            ]
        );

        foreach ($items as &$item) {
            $item['is_available'] =
                (bool) $item['is_available'] &&
                $item['display_price'] !== null &&
                (int) $item['available_stock'] > 0;
        }

        unset($item);

        return $items;
    }

    // Retrieve saved product IDs
    public function getProductIds($userId)
    {
        $records = $this->fetchAll(
            "SELECT product_id
             FROM wishlists
             WHERE user_id = ?",
            'i',
            [$userId]
        );

        return array_map(
            'intval',
            array_column($records, 'product_id')
        );
    }

    // Count saved products
    public function countItems($userId)
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM wishlists
             WHERE user_id = ?",
            'i',
            [$userId]
        );

        return (int) $result['total'];
    }

    // Clear the customer's wishlist
    public function clear($userId)
    {
        return $this->modify(
            "DELETE FROM wishlists
             WHERE user_id = ?",
            'i',
            [$userId]
        );
    }

    // Count customers who saved a particular product
    public function countProductSaves($productId)
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM wishlists
             WHERE product_id = ?",
            'i',
            [$productId]
        );

        return (int) $result['total'];
    }

    // Most wishlisted products for admin analytics
    public function getMostSaved($limit = 10)
    {
        $sql = "SELECT p.id,
                       p.name,
                       p.image,
                       COUNT(w.id) AS total_saves

                FROM wishlists w

                INNER JOIN products p
                    ON w.product_id = p.id

                WHERE p.status = 'active'

                GROUP BY p.id, p.name, p.image

                ORDER BY total_saves DESC, p.id DESC

                LIMIT ?";

        return $this->fetchAll(
            $sql,
            'i',
            [max(1, min(100, (int) $limit))]
        );
    }
}
