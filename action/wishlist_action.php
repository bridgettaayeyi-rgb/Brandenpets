<?php
class WishlistAction
{
    private $wishlist;
    private $products;
    private $categories;

    public function __construct()
    {
        $this->wishlist = new WishlistClass();
        $this->products = new ProductClass();
        $this->categories = new CategoryClass();
    }

    private function productId($data)
    {
        return filter_var(
            $data['product_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
    }

    public function getWishlist($userId)
    {
        return [
            'items' => $this->wishlist->getItems($userId),
            'count' => $this->wishlist->countItems($userId)
        ];
    }

    public function toggle($userId, $data)
    {
        $productId = $this->productId($data);

        if (!$productId) {
            return [
                'success' => false,
                'message' => 'Invalid product.'
            ];
        }

        $alreadySaved = $this->wishlist->exists(
            $userId,
            $productId
        );

        if (!$alreadySaved) {
            $product = $this->products->findById($productId);

            if (!$product || $product['status'] !== 'active') {
                return [
                    'success' => false,
                    'message' => 'Product unavailable.'
                ];
            }

            $category = $this->categories->findById(
                $product['category_id']
            );

            if (!$category || !(int) $category['is_active']) {
                return [
                    'success' => false,
                    'message' => 'Product unavailable.'
                ];
            }
        }

        $result = $this->wishlist->toggle($userId, $productId);
        if (!$result['success']) {
            return $result;
        }

        $saved = $this->wishlist->exists(
            $userId,
            $productId
        );

        return [
            'success' => true,
            'saved' => $saved,
            'message' => $saved
                ? 'Product saved to your wishlist.'
                : 'Product removed from your wishlist.',
            'count' => $this->wishlist->countItems($userId)
        ];
    }

    public function remove($userId, $data)
    {
        $productId = $this->productId($data);

        if (!$productId) {
            return [
                'success' => false,
                'message' => 'Invalid product.'
            ];
        }

        $this->wishlist->remove($userId, $productId);

        return [
            'success' => true,
            'message' => 'Product removed.',
            'count' => $this->wishlist->countItems($userId)
        ];
    }

    public function clear($userId)
    {
        $this->wishlist->clear($userId);

        return [
            'success' => true,
            'message' => 'Wishlist cleared.',
            'count' => 0
        ];
    }

    public function moveToCart($userId, $data)
    {
        $productId = $this->productId($data);

        if (
            !$productId ||
            !$this->wishlist->exists($userId, $productId)
        ) {
            return [
                'success' => false,
                'message' => 'Wishlist product not found.'
            ];
        }

        $cart = new CartAction();

        $result = $cart->add($userId, $data);

        // Remove only after successfully adding to cart.
        if ($result['success']) {
            $this->wishlist->remove($userId, $productId);

            $result['wishlist_count'] =
                $this->wishlist->countItems($userId);
        }

        return $result;
    }
}
