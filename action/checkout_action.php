<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I specified the cart, delivery and checkout requirements, so that customers could choose
 * between delivery and pickup and complete a purchase in one clear flow. I then tested the
 * payment flow in XAMPP, so that I could confirm the whole process worked end to end in a local
 * environment before the site was deployed.
 *
 * Code structure and execution:
 * I wrote this action to validate the delivery or pickup details, so that incomplete or invalid
 * orders are rejected before anything is saved. I made it calculate the amount on the server, so
 * that a customer cannot change the price by editing the form or the browser request. I made it
 * lock the cart and check inventory while writing the order, the order lines and the pending
 * payment inside a transaction, so that either everything is saved together or nothing is, and
 * two customers cannot buy the same last item at the same time. I reserve stock at this point,
 * so that an item is held for the customer while they pay. I clear the purchased cart lines on
 * commit, so that the cart only empties once the order has been safely recorded.
 *
 * AI assistance:
 * I used AI to review the order and stock processing for mistakes, such as stock being
 * miscounted or an order being half-saved. I also used it to connect saved addresses to
 * checkout, so that customers can reuse an address they have already stored instead of typing
 * it again.
 */
class CheckoutAction
{
    private $db;
    private $cart;
    private $orders;
    private $payments;
    private $inventory;
    private $promotions;
    private $content;

    public function __construct()
    {
        $this->db = Database::connect();
        $this->cart = new CartClass();
        $this->orders = new OrderClass();
        $this->payments = new PaymentClass();
        $this->inventory = new InventoryClass();
        $this->promotions = new PromotionClass();
        $this->content = new ContentClass();
    }

    private function minorUnits($amount)
    {
        return (int) round(
            (float) $amount * 100,
            0,
            PHP_ROUND_HALF_UP
        );
    }

    private function money($amount)
    {
        return number_format($amount / 100, 2, '.', '');
    }

    private function text($value, $maximum, $required = true)
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException(
                'Invalid checkout information.'
            );
        }

        $value = trim($value);

        if (
            ($required && $value === '') ||
            mb_strlen($value) > $maximum
        ) {
            throw new InvalidArgumentException(
                'Complete all required checkout fields correctly.'
            );
        }

        return $value;
    }

    public function getCheckout($userId)
    {
        $users = new UserClass();
        $cartAction = new CartAction();

        return [
            'customer' => $users->findById($userId),
            'addresses' => (new AddressClass())->getByUser($userId),
            'cart' => $cartAction->getCart($userId),

            'delivery_enabled' =>
                $this->content->settingEnabled(
                    'delivery_enabled'
                ),

            'pickup_enabled' =>
                $this->content->settingEnabled(
                    'pickup_enabled'
                ),

            'delivery_fee' =>
                $this->content->getSetting(
                    'default_delivery_fee'
                )
        ];
    }

    private function validateDelivery($data)
    {
        $method = $data['delivery_method'] ?? '';

        if (!in_array(
            $method,
            ['delivery', 'pickup'],
            true
        )) {
            throw new InvalidArgumentException(
                'Select a valid delivery method.'
            );
        }

        if (!$this->content->settingEnabled(
            $method . '_enabled'
        )) {
            throw new RuntimeException(
                'The selected delivery method is unavailable.'
            );
        }

        $name = $this->text(
            $data['recipient_name'] ?? '',
            150
        );

        $phone = $this->text(
            $data['recipient_phone'] ?? '',
            20
        );

        if (!preg_match('/^\+?[0-9]{9,15}$/D', $phone)) {
            throw new InvalidArgumentException(
                'Enter a valid recipient phone number.'
            );
        }

        $address = null;
        $digitalAddress = null;
        $fee = 0;

        if ($method === 'delivery') {
            $address = $this->text(
                $data['delivery_address'] ?? '',
                500
            );

            $digitalAddress = $this->text(
                $data['digital_address'] ?? '',
                30,
                false
            );

            $configuredFee = $this->content->getSetting(
                'default_delivery_fee'
            );

            if (
                $configuredFee === null ||
                !preg_match(
                    '/^\d{1,10}(\.\d{1,2})?$/D',
                    (string) $configuredFee
                )
            ) {
                throw new RuntimeException(
                    'Delivery pricing is not configured. '
                    . 'Please select pickup or contact our team.'
                );
            }

            $fee = $this->minorUnits($configuredFee);
        }

        return [
            'delivery_method' => $method,
            'recipient_name' => $name,
            'recipient_phone' => $phone,
            'delivery_address' => $address,
            'digital_address' => $digitalAddress ?: null,
            'delivery_fee' => $fee,
            'customer_notes' => $this->text(
                $data['customer_notes'] ?? '',
                1000,
                false
            )
        ];
    }

    public function placeOrder($userId, $data)
    {
        $gateway = new PaymentGatewayClass();

        if (!$gateway->isConfigured()) {
            return [
                'success' => false,
                'message' => 'Online payment is not configured.'
            ];
        }

        try {
            $delivery = $this->validateDelivery($data);

        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }

        $this->db->begin_transaction();

        try {
            // Serialize checkout and cart operations.
            $stmt = $this->db->prepare(
                "SELECT id FROM carts
                 WHERE user_id = ?
                 FOR UPDATE"
            );

            $stmt->bind_param('i', $userId);
            $stmt->execute();

            $cartRecord = $stmt->get_result()->fetch_assoc();

            $stmt->close();

            if (!$cartRecord) {
                throw new RuntimeException('Your cart is empty.');
            }

            $items = $this->cart->getItems($userId);

            if (empty($items)) {
                throw new RuntimeException('Your cart is empty.');
            }

            // Consistent product lock order.
            usort($items, function ($a, $b) {
                $comparison =
                    (int) $a['product_id']
                    <=> (int) $b['product_id'];

                if ($comparison !== 0) {
                    return $comparison;
                }

                return (int) $a['variant_id']
                    <=> (int) $b['variant_id'];
            });

            $products = new ProductClass();
            $categories = new CategoryClass();
            $pharmacy = new PharmacyClass();

            $subtotal = 0;

            foreach ($items as &$item) {
                $productId = (int) $item['product_id'];

                $variantId = !empty($item['variant_id'])
                    ? (int) $item['variant_id']
                    : null;

                // Lock product before validating price.
                $stmt = $this->db->prepare(
                    "SELECT id FROM products
                     WHERE id = ? FOR UPDATE"
                );

                $stmt->bind_param('i', $productId);
                $stmt->execute();
                $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($variantId !== null) {
                    $stmt = $this->db->prepare(
                        "SELECT id FROM product_variants
                         WHERE id = ?
                         AND product_id = ?
                         FOR UPDATE"
                    );

                    $stmt->bind_param(
                        'ii',
                        $variantId,
                        $productId
                    );

                    $stmt->execute();
                    $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                }

                $product = $products->findById($productId);

                if (!$product || $product['status'] !== 'active') {
                    throw new RuntimeException(
                        'A product in your cart is unavailable.'
                    );
                }

                $category = $categories->findById(
                    $product['category_id']
                );

                if (!$category || !(int) $category['is_active']) {
                    throw new RuntimeException(
                        'A product category is unavailable.'
                    );
                }

                if (
                    $product['product_type'] === 'pharmacy' &&
                    !$pharmacy->canPurchaseDirectly($productId)
                ) {
                    throw new RuntimeException(
                        'A pharmacy product requires approval.'
                    );
                }

                $price = $products->getPrice(
                    $productId,
                    $variantId
                );

                if ($price === null || (float) $price < 0) {
                    throw new RuntimeException(
                        'A product price is unavailable.'
                    );
                }

                $quantity = (int) $item['quantity'];

                if ($quantity < 1 || $quantity > 100) {
                    throw new RuntimeException(
                        'Invalid product quantity.'
                    );
                }

                if (!$this->inventory->hasEnoughStock(
                    $productId,
                    $quantity,
                    $variantId
                )) {
                    throw new RuntimeException(
                        'Insufficient stock for '
                        . $product['name'] . '.'
                    );
                }

                $unitPrice = $this->minorUnits($price);
                $lineTotal = $unitPrice * $quantity;

                $item['unit_price'] = $this->money($unitPrice);
                $item['line_total'] = $this->money($lineTotal);
                $item['product_type'] = $product['product_type'];
                $item['is_available'] = true;
                $subtotal += $lineTotal;
            }

            unset($item);

            // Revalidate the coupon inside the transaction.
            $discount = 0;
            $promotionId = null;

            $coupon = $_SESSION['cart_coupon'] ?? null;

            if ($coupon) {
                $promotion = $this->promotions
                    ->findByCode($coupon);

                if (!$promotion) {
                    throw new RuntimeException(
                        'Your coupon is no longer available.'
                    );
                }

                $promotionId = (int) $promotion['id'];

                $stmt = $this->db->prepare(
                    "SELECT id FROM promotions
                     WHERE id = ? FOR UPDATE"
                );

                $stmt->bind_param('i', $promotionId);
                $stmt->execute();
                $stmt->get_result()->fetch_assoc();
                $stmt->close();

                $validation = $this->promotions->validateCoupon(
                    $coupon,
                    $userId,
                    $items
                );

                if (!$validation['valid']) {
                    throw new RuntimeException(
                        $validation['message']
                    );
                }

                $discount = $this->minorUnits(
                    $validation['discount']
                );
            }

            $total = $subtotal
                - $discount
                + $delivery['delivery_fee'];

            if ($total <= 0) {
                throw new RuntimeException(
                    'Zero-value orders require assistance from our team.'
                );
            }

            $orderNumber = $this->orders
                ->generateOrderNumber();

            $orderId = $this->orders->create([
                'user_id' => $userId,
                'order_number' => $orderNumber,
                'promotion_id' => $promotionId,
                'subtotal' => $this->money($subtotal),
                'discount' => $this->money($discount),

                'delivery_fee' => $this->money(
                    $delivery['delivery_fee']
                ),

                'total_amount' => $this->money($total),
                'currency' => 'GHS',

                'delivery_method' =>
                    $delivery['delivery_method'],

                'recipient_name' =>
                    $delivery['recipient_name'],

                'recipient_phone' =>
                    $delivery['recipient_phone'],

                'delivery_address' =>
                    $delivery['delivery_address'],

                'digital_address' =>
                    $delivery['digital_address'],

                'customer_notes' =>
                    $delivery['customer_notes']
            ]);

            foreach ($items as $item) {
                $variantId = !empty($item['variant_id'])
                    ? (int) $item['variant_id']
                    : null;

                $this->orders->addItem($orderId, [
                    'product_id' => $item['product_id'],
                    'variant_id' => $variantId,
                    'product_name' => $item['product_name'],
                    'variant_name' => $item['variant_name'] ?? null,

                    'sku' => $item['variant_sku']
                        ?? $item['sku'],

                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['line_total']
                ]);

                $reserved = $this->inventory->reduceStock(
                    $item['product_id'],
                    $item['quantity'],
                    $variantId
                );

                if (!$reserved) {
                    throw new RuntimeException(
                        'Stock changed during checkout.'
                    );
                }
            }

            if ($promotionId !== null) {
                $this->promotions->recordRedemption(
                    $promotionId,
                    $userId,
                    $orderId,
                    $items
                );
            }

            $reference = $this->payments
                ->generateReference();

            $paymentId = $this->payments->create([
                'order_id' => $orderId,
                'reference' => $reference,
                'provider' => 'paystack',
                'amount' => $this->money($total),
                'currency' => 'GHS'
            ]);

            // Delete only the purchased cart lines.
            $stmt = $this->db->prepare(
                "DELETE FROM cart_items
                 WHERE id = ? AND cart_id = ?"
            );

            foreach ($items as $item) {
                $itemId = (int) $item['cart_item_id'];
                $cartId = (int) $cartRecord['id'];

                $stmt->bind_param(
                    'ii',
                    $itemId,
                    $cartId
                );

                $stmt->execute();
            }

            $stmt->close();

            $this->db->commit();

            unset($_SESSION['cart_coupon']);

            return [
                'success' => true,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'payment_id' => $paymentId,
                'reference' => $reference,
                'total' => $this->money($total)
            ];

        } catch (Throwable $e) {
            $this->db->rollback();

            error_log(
                'Checkout transaction failed: '
                . get_class($e)
            );

            return [
                'success' => false,
                'message' =>
                    'Checkout could not be completed. '
                    . 'Review your cart, stock and coupon before trying again.'
            ];
        }
    }
}
