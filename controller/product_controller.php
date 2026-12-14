<?php

class ProductController extends BaseController
{
    // ========================================
    // REGULAR PRODUCT DETAILS
    // ========================================

    public function details()
    {
        $slug = $_GET['slug'] ?? '';

        if (
            !is_string($slug) ||
            trim($slug) === '' ||
            strlen($slug) > 255
        ) {
            http_response_code(404);
            exit('Product not found.');
        }

        $products = new ProductClass();
        $categories = new CategoryClass();
        $reviews = new ReviewClass();
        $promotions = new PromotionClass();
        $content = new ContentClass();

        $product = $products->findBySlug($slug);

        if (!$product) {
            http_response_code(404);
            exit('Product not found.');
        }

        $category = $categories->findById(
            $product['category_id']
        );

        if (
            !$category ||
            (int) $category['is_active'] !== 1
        ) {
            http_response_code(404);
            exit('Product not found.');
        }

        // Pharmacy products must pass through
        // the pharmacy-specific controller.

        if ($product['product_type'] === 'pharmacy') {
            $this->redirect(
                '?page=pharmacy_details&slug='
                . rawurlencode($slug)
            );
        }

        $productId = (int) $product['id'];

        // ========================================
        // PRODUCT IMAGES AND VARIANTS
        // ========================================

        $images = $products->getImages(
            $productId
        );

        $allVariants = $products->getVariants(
            $productId
        );

        $variants = array_values(
            array_filter(
                $allVariants,
                function ($variant) {
                    return
                        (int) $variant['is_active'] === 1;
                }
            )
        );

        $selectedVariant = null;

        // Select the first available variant.

        foreach ($variants as $variant) {
            if ((int) $variant['stock_quantity'] > 0) {
                $selectedVariant = $variant;
                break;
            }
        }

        // Display the first active variant
        // if all variants are out of stock.

        if (
            $selectedVariant === null &&
            !empty($variants)
        ) {
            $selectedVariant = $variants[0];
        }

        $selectedVariantId =
            $selectedVariant['id'] ?? null;

        // ========================================
        // PRICE AND STOCK
        // ========================================

        $price = $products->getPrice(
            $productId,
            $selectedVariantId
        );

        if ($selectedVariant !== null) {
            $availableStock = (int)
                $selectedVariant['stock_quantity'];

        } elseif ($price === null) {
            $availableStock = 0;

        } else {
            $availableStock = (int)
                $product['stock_quantity'];
        }

        $inStock =
            $price !== null &&
            $availableStock > 0;

        // ========================================
        // CUSTOMER SESSION AND WISHLIST
        // ========================================

        $isLoggedIn = Auth::validateSession();

        $isWishlisted = false;

        if ($isLoggedIn) {
            $wishlist = new WishlistClass();

            $isWishlisted = $wishlist->exists(
                Auth::id(),
                $productId
            );
        }

        // ========================================
        // SHARED PRODUCT DETAILS VIEW
        // ========================================

        $this->view('pages/product_details', [
            'pageTitle' => $product['name'],

            'catalogueMode' => 'shop',

            'isPharmacy' => false,

            'catalogueRoute' => 'shop',

            'detailsRoute' => 'product_details',

            'variantRoute' => 'product_variant',

            'product' => $product,

            'category' => $category,

            'images' => $images,

            'variants' => $variants,

            'selectedVariant' =>
                $selectedVariant,

            'selectedVariantId' =>
                $selectedVariantId,

            'displayPrice' => $price,

            'availableStock' =>
                max(0, $availableStock),

            'inStock' => $inStock,

            'isLoggedIn' => $isLoggedIn,

            'isWishlisted' => $isWishlisted,

            'canPurchase' => $inStock,

            'canRequestApproval' => false,

            'requiresApproval' => false,

            'requiresPrescription' => false,

            'pharmacyDetails' => null,

            'pets' => [],

            'existingRequests' => [],

            'reviews' =>
                $reviews->getProductReviews(
                    $productId
                ),

            'ratingSummary' =>
                $reviews->getRatingSummary([
                    'review_type' => 'product',
                    'product_id' => $productId
                ]),

            'relatedProducts' =>
                $products->getRelated(
                    $productId,
                    (int) $product['category_id']
                ),

            'promotions' =>
                $promotions->getForProduct(
                    $productId
                ),

            'settings' =>
                $content->getPublicSettings()
        ]);
    }

    // ========================================
    // PRODUCT VARIANT INFORMATION
    // ========================================

    public function variant()
    {
        header('Cache-Control: no-store');

        $action = new ProductAction();

        $result = $action->getVariantInformation(
            $_GET['product_id'] ?? null,
            $_GET['variant_id'] ?? null
        );

        $this->json(
            $result,
            $result['success'] ? 200 : 404
        );
    }
}