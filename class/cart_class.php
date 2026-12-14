<?php

require_once __DIR__ . '/../core/base_class.php';
require_once __DIR__ . '/product_class.php';
require_once __DIR__ . '/inventory_class.php';

class CartClass extends BaseClass
{
    // Retrieve a customer's cart
    public function getCart($userId)
    {
        return $this->fetchOne(
            "SELECT * FROM carts WHERE user_id = ?",
            'i',
            [$userId]
        );
    }

    // Retrieve or create a customer's cart
    public function getOrCreateCart($userId)
    {
        $this->modify(
            "INSERT INTO carts (user_id)
             VALUES (?)
             ON DUPLICATE KEY UPDATE id = id",
            'i',
            [$userId]
        );

        $cart = $this->getCart($userId);

        return (int) $cart['id'];
    }

    // Validate cart quantity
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
            [
                'options' => [
                    'min_range' => 1,
                    'max_range' => 4294967295
                ]
            ]
        ) !== false;
    }

    // Convert a decimal price into pesewas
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

    // Convert pesewas back into Ghana cedis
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

    // Find an existing cart item
    public function findItem(
        $cartId,
        $productId,
        $variantId = null
    ) {
        $sql = "SELECT * FROM cart_items
                WHERE cart_id = ?
                AND product_id = ?
                AND variant_id <=> ?
                LIMIT 1";

        return $this->fetchOne(
            $sql,
            'iii',
            [$cartId, $productId, $variantId]
        );
    }

    // Retrieve a cart item belonging to a customer
    public function findItemById($userId, $itemId)
    {
        $sql = "SELECT ci.*
                FROM cart_items ci
                INNER JOIN carts c
                    ON ci.cart_id = c.id
                WHERE ci.id = ?
                AND c.user_id = ?";

        return $this->fetchOne(
            $sql,
            'ii',
            [$itemId, $userId]
        );
    }

    // Check whether a product can enter a regular cart
    public function isPurchasable(
        $productId,
        $variantId = null
    ) {
        $productClass = new ProductClass();

        $product = $productClass->findById($productId);

        if (
            !$product ||
            $product['status'] !== 'active'
        ) {
            return false;
        }

        $category = $this->fetchOne(
            "SELECT is_active FROM categories
             WHERE id = ?",
            'i',
            [$product['category_id']]
        );

        if (!$category || !$category['is_active']) {
            return false;
        }

        // Restricted pharmacy items require approval
        if ($product['product_type'] === 'pharmacy') {
            $pharmacy = $this->fetchOne(
                "SELECT sale_restriction, expiry_date
                 FROM pharmacy_details
                 WHERE product_id = ?",
                'i',
                [$productId]
            );

            if (
                !$pharmacy ||
                $pharmacy['sale_restriction']
                    !== 'unrestricted' ||
                empty($pharmacy['expiry_date']) ||
                $pharmacy['expiry_date'] <= date('Y-m-d')
            ) {
                return false;
            }
        }

        return $productClass->getPrice(
            $productId,
            $variantId
        ) !== null;
    }

    // Add a product to the customer's cart
    public function addItem(
        $userId,
        $productId,
        $quantity = 1,
        $variantId = null
    ) {
        if (!$this->validQuantity($quantity)) {
            throw new InvalidArgumentException(
                'Invalid product quantity.'
            );
        }

        $quantity = (int) $quantity;

        $this->beginTransaction();

        try {
            $cartId = $this->getOrCreateCart($userId);

            // Lock cart to prevent duplicate concurrent additions
            $this->fetchOne(
                "SELECT id FROM carts
                 WHERE id = ? FOR UPDATE",
                'i',
                [$cartId]
            );

            if (
                !$this->isPurchasable(
                    $productId,
                    $variantId
                )
            ) {
                throw new DomainException(
                    'This product is not available for purchase.'
                );
            }

            $existing = $this->findItem(
                $cartId,
                $productId,
                $variantId
            );

            $newQuantity = $quantity;

            if ($existing) {
                $newQuantity += (int) $existing['quantity'];
            }

            $inventory = new InventoryClass();

            if (
                !$inventory->hasEnoughStock(
                    $productId,
                    $newQuantity,
                    $variantId
                )
            ) {
                throw new DomainException(
                    'Insufficient stock for the requested quantity.'
                );
            }

            if ($existing) {
                $this->modify(
                    "UPDATE cart_items
                     SET quantity = ?
                     WHERE id = ?",
                    'ii',
                    [$newQuantity, $existing['id']]
                );

                $itemId = (int) $existing['id'];

            } else {
                $itemId = $this->insert(
                    "INSERT INTO cart_items
                     (cart_id, product_id,
                      variant_id, quantity)
                     VALUES (?, ?, ?, ?)",
                    'iiii',
                    [
                        $cartId,
                        $productId,
                        $variantId,
                        $quantity
                    ]
                );
            }

            $this->touchCart($cartId);

            $this->commit();

            return $itemId;

        } catch (DomainException $e) {
            $this->rollback();
            return false;
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Retrieve all items in a customer's cart
    public function getItems($userId)
    {
        $sql = "SELECT ci.id AS cart_item_id,
                       ci.product_id,
                       ci.variant_id,
                       ci.quantity,
                       p.name AS product_name,
                       p.slug,
                       p.sku,
                       p.product_type,
                       p.status AS product_status,
                       p.price,
                       p.sale_price,
                       p.image,
                       v.variant_name,
                       v.size,
                       v.colour,
                       v.price AS variant_price,
                       v.image AS variant_image,
                       v.sku AS variant_sku

                FROM cart_items ci

                INNER JOIN carts c
                    ON ci.cart_id = c.id

                INNER JOIN products p
                    ON ci.product_id = p.id

                LEFT JOIN product_variants v
                    ON ci.variant_id = v.id
                    AND ci.product_id = v.product_id

                WHERE c.user_id = ?

                ORDER BY ci.created_at DESC, ci.id DESC";

        $items = $this->fetchAll(
            $sql,
            'i',
            [$userId]
        );

        $inventory = new InventoryClass();

        foreach ($items as &$item) {
            $productId = $item['product_id'];
            $variantId = $item['variant_id'];

            $item['unit_price'] =
                $variantId !== null
                ? $item['variant_price']
                : ($item['sale_price'] ?? $item['price']);

            $item['display_image'] =
                $item['variant_image'] ?? $item['image'];

            $item['available_stock'] =
                $inventory->getAvailableStock(
                    $productId,
                    $variantId
                );

            $item['is_purchasable'] =
                $this->isPurchasable(
                    $productId,
                    $variantId
                );

            $item['is_available'] =
                $item['is_purchasable'] &&
                $item['available_stock'] >=
                    (int) $item['quantity'];

            $unitPesewas = $this->toPesewas(
                $item['unit_price']
            );

            $item['line_total'] = $this->toCedis(
                $unitPesewas * (int) $item['quantity']
            );
        }

        unset($item);

        return $items;
    }

    // Update the quantity of a cart item
    public function updateQuantity(
        $userId,
        $itemId,
        $quantity
    ) {
        if (!$this->validQuantity($quantity)) {
            throw new InvalidArgumentException(
                'Invalid product quantity.'
            );
        }

        $this->beginTransaction();

        try {
            $cart = $this->getCart($userId);

            if (!$cart) {
                throw new DomainException(
                    'Cart not found.'
                );
            }

            $this->fetchOne(
                "SELECT id FROM carts
                 WHERE id = ? FOR UPDATE",
                'i',
                [$cart['id']]
            );

            $item = $this->findItemById(
                $userId,
                $itemId
            );

            if (!$item) {
                throw new DomainException(
                    'Cart item not found.'
                );
            }

            if (
                !$this->isPurchasable(
                    $item['product_id'],
                    $item['variant_id']
                )
            ) {
                throw new DomainException(
                    'This product is no longer available.'
                );
            }

            $inventory = new InventoryClass();

            if (
                !$inventory->hasEnoughStock(
                    $item['product_id'],
                    $quantity,
                    $item['variant_id']
                )
            ) {
                throw new DomainException(
                    'Insufficient stock.'
                );
            }

            $this->modify(
                "UPDATE cart_items
                 SET quantity = ?
                 WHERE id = ? AND cart_id = ?",
                'iii',
                [
                    $quantity,
                    $itemId,
                    $cart['id']
                ]
            );

            $this->touchCart($cart['id']);

            $this->commit();

            return true;

        } catch (DomainException $e) {
            $this->rollback();
            return false;
        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Remove a specific cart item
    public function removeItem($userId, $itemId)
    {
        $this->beginTransaction();

        try {
            $cart = $this->getCart($userId);

            if (!$cart) {
                $this->rollback();
                return false;
            }

            $this->fetchOne(
                "SELECT id FROM carts
                 WHERE id = ? FOR UPDATE",
                'i',
                [$cart['id']]
            );

            $affected = $this->modify(
                "DELETE FROM cart_items
                 WHERE id = ? AND cart_id = ?",
                'ii',
                [$itemId, $cart['id']]
            );

            $this->touchCart($cart['id']);

            $this->commit();

            return $affected === 1;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // Remove all cart items
    public function clearCart($userId)
    {
        return $this->modify(
            "DELETE ci FROM cart_items ci
             INNER JOIN carts c ON ci.cart_id = c.id
             WHERE c.user_id = ?",
            'i',
            [$userId]
        );
    }

    // Count total units in a customer's cart
    public function countItems($userId)
    {
        $sql = "SELECT COALESCE(SUM(ci.quantity), 0)
                       AS total
                FROM cart_items ci
                INNER JOIN carts c
                    ON ci.cart_id = c.id
                WHERE c.user_id = ?";

        $result = $this->fetchOne(
            $sql,
            'i',
            [$userId]
        );

        return (int) $result['total'];
    }

    // Count distinct cart selections
    public function countLines($userId)
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM cart_items ci
             INNER JOIN carts c ON ci.cart_id = c.id
             WHERE c.user_id = ?",
            'i',
            [$userId]
        );

        return (int) $result['total'];
    }

    // Calculate cart subtotal
    public function getSubtotal($userId)
    {
        $items = $this->getItems($userId);

        $subtotal = 0;

        foreach ($items as $item) {
            $subtotal += $this->toPesewas(
                $item['line_total']
            );
        }

        return $this->toCedis($subtotal);
    }

    // Retrieve complete cart summary
    public function getSummary($userId)
    {
        $items = $this->getItems($userId);

        $subtotal = 0;
        $quantity = 0;
        $unavailable = [];

        foreach ($items as $item) {
            $subtotal += $this->toPesewas(
                $item['line_total']
            );

            $quantity += (int) $item['quantity'];

            if (!$item['is_available']) {
                $unavailable[] = $item;
            }
        }

        return [
            'items' => $items,
            'total_items' => $quantity,
            'total_lines' => count($items),
            'subtotal' => $this->toCedis($subtotal),
            'unavailable_items' => $unavailable,
            'can_checkout' =>
                !empty($items) && empty($unavailable)
        ];
    }

    // Validate cart before checkout
    public function validateCart($userId)
    {
        $summary = $this->getSummary($userId);

        $errors = [];

        if (empty($summary['items'])) {
            $errors[] = 'Your shopping cart is empty.';
        }

        foreach ($summary['unavailable_items'] as $item) {
            $errors[] = $item['product_name'] .
                ' is unavailable in the requested quantity.';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'summary' => $summary
        ];
    }

    // Update cart modification time
    private function touchCart($cartId)
    {
        return $this->modify(
            "UPDATE carts
             SET updated_at = CURRENT_TIMESTAMP
             WHERE id = ?",
            'i',
            [$cartId]
        );
    }
}
