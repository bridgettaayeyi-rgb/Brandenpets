<?php
class CartAction
{
    private $cart;
    private $promotions;

    public function __construct()
    {
        $this->cart = new CartClass();
        $this->promotions = new PromotionClass();
    }

    private function positiveInteger($value)
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $number = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        return $number === false ? null : $number;
    }

    private function failure($message)
    {
        return [
            'success' => false,
            'message' => $message
        ];
    }

    public function getCart($userId)
    {
        $items = $this->cart->getItems($userId);

        $subtotal = $this->cart->getSubtotal($userId);

        $discount = 0;
        $promotion = null;

        $coupon = $_SESSION['cart_coupon'] ?? null;

        if ($coupon && !empty($items)) {
            $result = $this->promotions->validateCoupon(
                $coupon,
                $userId,
                $items
            );

            if ($result['valid']) {
                $discount = $result['discount'];
                $promotion = $result;
            } else {
                unset($_SESSION['cart_coupon']);
            }
        }

        return [
            'items' => $items,
            'item_count' => $this->cart->countItems($userId),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'promotion' => $promotion,
            'total' => max(0, $subtotal - $discount),
            'currency' => 'GHS'
        ];
    }

    public function add($userId, $data)
    {
        $productId = $this->positiveInteger(
            $data['product_id'] ?? null
        );

        $quantity = $this->positiveInteger(
            $data['quantity'] ?? 1
        );

        $variantId = null;

        if (
            isset($data['variant_id']) &&
            $data['variant_id'] !== ''
        ) {
            $variantId = $this->positiveInteger(
                $data['variant_id']
            );

            if (!$variantId) {
                return $this->failure(
                    'Invalid product option.'
                );
            }
        }

        if (!$productId || !$quantity || $quantity > 100) {
            return $this->failure(
                'Invalid product or quantity.'
            );
        }

        $result = $this->cart->addItem(
            $userId,
            $productId,
            $quantity,
            $variantId
            
        );

        if ($result === false) {
            return $this->failure(
                'Product unavailable or insufficient stock.'
            );
        }

        return [
            'success' => true,
            'message' => 'Product added to your cart.',
            'cart' => $this->getCart($userId)
        ];
    }

    public function update($userId, $data)
    {
        $itemId = $this->positiveInteger(
            $data['item_id'] ?? null
        );

        $quantity = $this->positiveInteger(
            $data['quantity'] ?? null
        );

        if (!$itemId || !$quantity || $quantity > 100) {
            return $this->failure(
                'Invalid cart item or quantity.'
            );
        }

        $result = $this->cart->updateQuantity(
            $userId,
            $itemId,
            $quantity
        );

        if ($result === false) {
            return $this->failure(
                'Unable to update quantity. Check available stock.'
            );
        }

        return [
            'success' => true,
            'message' => 'Cart updated.',
            'cart' => $this->getCart($userId)
        ];
    }

    public function remove($userId, $data)
    {
        $itemId = $this->positiveInteger(
            $data['item_id'] ?? null
        );

        if (!$itemId) {
            return $this->failure('Invalid cart item.');
        }

        if (!$this->cart->removeItem($userId, $itemId)) {
            return $this->failure('Cart item not found.');
        }

        return [
            'success' => true,
            'message' => 'Item removed from your cart.',
            'cart' => $this->getCart($userId)
        ];
    }

    public function clear($userId)
    {
        $this->cart->clearCart($userId);

        unset($_SESSION['cart_coupon']);

        return [
            'success' => true,
            'message' => 'Your cart has been cleared.',
            'cart' => $this->getCart($userId)
        ];
    }

    public function applyCoupon($userId, $data)
    {
        $code = $data['coupon_code'] ?? '';

        if (!is_string($code)) {
            return $this->failure('Invalid coupon code.');
        }

        $code = strtoupper(trim($code));

        if (
            $code === '' ||
            strlen($code) > 50
        ) {
            return $this->failure('Enter a valid coupon code.');
        }

        $items = $this->cart->getItems($userId);

        if (empty($items)) {
            return $this->failure('Your cart is empty.');
        }

        $result = $this->promotions->validateCoupon(
            $code,
            $userId,
            $items
        );

        if (!$result['valid']) {
            return $this->failure($result['message']);
        }

        $_SESSION['cart_coupon'] = $code;

        return [
            'success' => true,
            'message' => 'Coupon applied successfully.',
            'cart' => $this->getCart($userId)
        ];
    }

    public function removeCoupon($userId)
    {
        unset($_SESSION['cart_coupon']);

        return [
            'success' => true,
            'message' => 'Coupon removed.',
            'cart' => $this->getCart($userId)
        ];
    }
}
