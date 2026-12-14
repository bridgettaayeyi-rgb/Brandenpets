<?php
class ShopController extends BaseController
{
    // ========================================
    // REGULAR SHOP CATALOGUE
    // ========================================

    public function index()
    {
        $action = new ProductAction();
        $categories = new CategoryClass();
        $products = new ProductClass();
        $content = new ContentClass();

        $result = $action->search(array_merge($_GET, ['product_type' => 'regular']), 12);

        $wishlistIds = [];

        if (Auth::validateSession()) {
            $wishlist = new WishlistClass();

            $wishlistIds = $wishlist->getProductIds(
                Auth::id()
            );
        }

        $this->view('pages/shop', [
            'pageTitle' => 'Shop',

            'catalogueMode' => 'shop',

            'isPharmacy' => false,

            'catalogueRoute' => 'shop',

            'detailsRoute' => 'product_details',

            'searchRoute' => 'shop_search',

            'products' =>
                $result['products'],

            'filters' =>
                $result['filters'],

            'pagination' =>
                $result['pagination'],

            'categories' =>
                $categories->getActive(),

            'brands' =>
                $products->getBrands(),

            'wishlistIds' => $wishlistIds,
            'wishlistProductIds' => $wishlistIds,

            'settings' =>
                $content->getPublicSettings(),

            'pageContent' =>
                $content->getPageContent('shop')
        ]);
    }

    // ========================================
    // PRODUCT SEARCH
    // ========================================

    public function search()
    {
        $action = new ProductAction();

        $result = $action->search(array_merge($_GET, ['product_type' => 'regular']), 12);

        $items = [];

        foreach ($result['products'] as $product) {
            $items[] = [
                'id' => $product['id'],

                'name' => $product['name'],

                'slug' => $product['slug'],

                'image' => $product['image'],

                'product_type' => 'regular',

                'price' => $product['price'],

                'sale_price' =>
                    $product['sale_price'] ?? null,

                'display_price' =>
                    $product['display_price']
                    ?? $product['sale_price']
                    ?? $product['price'],

                'url' => url(
                    'product_details',
                    ['slug' => $product['slug']]
                )
            ];
        }

        $this->json([
            'success' => true,

            'catalogueMode' => 'shop',

            'products' => $items,

            'filters' =>
                $result['filters'],

            'pagination' =>
                $result['pagination']
        ]);
    }
}