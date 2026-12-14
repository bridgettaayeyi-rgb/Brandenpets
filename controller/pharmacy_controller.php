<?php

class PharmacyController extends BaseController
{
    // ========================================
    // AUTHENTICATION AND SUBMISSION SECURITY
    // ========================================

    private function submission()
    {
        Auth::requireLogin();

        $this->requirePost();

        Security::requireCsrf();

        foreach ($_POST as $value) {
            if (!is_string($value)) {
                $this->json([
                    'success' => false,
                    'message' => 'Invalid submission.'
                ], 400);
            }
        }

        return Auth::id();
    }

    // ========================================
    // PHARMACY CATALOGUE
    // ========================================

    public function index()
    {
        $action = new PharmacyAction();
        $content = new ContentClass();
        $categories = new CategoryClass();

        $result = $action->getCatalogue($_GET);

        $wishlistIds = [];

        if (Auth::validateSession()) {
            $wishlist = new WishlistClass();

            $wishlistIds = $wishlist->getProductIds(
                Auth::id()
            );
        }

        $this->view('pages/shop', [
            'pageTitle' => 'Pet Pharmacy',

            'catalogueMode' => 'pharmacy',

            'isPharmacy' => true,

            'catalogueRoute' => 'pharmacy',

            'detailsRoute' => 'pharmacy_details',

            'searchRoute' => 'pharmacy_search',

            'products' =>
                $result['products'],

            'filters' =>
                $result['filters'],

            'pagination' =>
                $result['pagination'],

            'categories' =>
                $categories->getActive(),

            'brands' => [],

            'wishlistIds' => $wishlistIds,

            'pageContent' =>
                $content->getPageContent('pharmacy'),

            'settings' =>
                $content->getPublicSettings()
        ]);
    }

    // ========================================
    // PHARMACY PRODUCT SEARCH
    // ========================================

    public function search()
    {
        $action = new PharmacyAction();

        $result = $action->getCatalogue($_GET);

        $items = [];

        foreach ($result['products'] as $product) {
            $items[] = [
                'id' => $product['id'],

                'name' => $product['name'],

                'slug' => $product['slug'],

                'image' => $product['image'],

                'product_type' => 'pharmacy',

                'price' => $product['price'],

                'sale_price' =>
                    $product['sale_price'] ?? null,

                'display_price' =>
                    $product['display_price']
                    ?? $product['sale_price']
                    ?? $product['price'],

                'sale_restriction' =>
                    $product['sale_restriction'] ?? null,

                'url' => url(
                    'pharmacy_details',
                    ['slug' => $product['slug']]
                )
            ];
        }

        $this->json([
            'success' => true,

            'catalogueMode' => 'pharmacy',

            'products' => $items,

            'filters' =>
                $result['filters'],

            'pagination' =>
                $result['pagination']
        ]);
    }

    // ========================================
    // PHARMACY PRODUCT DETAILS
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
            exit('Pharmacy product not found.');
        }

        $products = new ProductClass();
        $pharmacy = new PharmacyClass();
        $categories = new CategoryClass();
        $content = new ContentClass();
        $reviews = new ReviewClass();
        $inventory = new InventoryClass();

        $product = $products->findBySlug($slug);

        if (
            !$product ||
            $product['status'] !== 'active' ||
            $product['product_type'] !== 'pharmacy'
        ) {
            http_response_code(404);
            exit('Pharmacy product not found.');
        }

        $category = $categories->findById(
            $product['category_id']
        );

        if (
            !$category ||
            (int) $category['is_active'] !== 1
        ) {
            http_response_code(404);
            exit('Pharmacy product not found.');
        }

        $productId = (int) $product['id'];

        // ========================================
        // PHARMACY SAFETY AND EXPIRY CHECKS
        // ========================================

        $details = $pharmacy->findByProduct(
            $productId
        );

        if (
            !$details ||
            (
                !empty($details['expiry_date']) &&
                $details['expiry_date'] <= date('Y-m-d')
            )
        ) {
            http_response_code(404);
            exit('Pharmacy product unavailable.');
        }

        $restriction = $details['sale_restriction'];

        $requiresApproval = in_array(
            $restriction,
            [
                'professional_approval',
                'prescription_required'
            ],
            true
        );

        $requiresPrescription =
            $restriction === 'prescription_required';

        // ========================================
        // CUSTOMER INFORMATION
        // ========================================

        $pets = [];
        $requests = [];
        $isWishlisted = false;

        $isLoggedIn = Auth::validateSession();

        if ($isLoggedIn) {
            header('Cache-Control: no-store');

            $profiles = new PetProfileClass();
            $action = new PharmacyAction();
            $wishlist = new WishlistClass();

            $pets = $profiles->getByUser(
                Auth::id()
            );

            $isWishlisted = $wishlist->exists(
                Auth::id(),
                $productId
            );

            foreach (
                $action->getRequests(Auth::id())
                as $request
            ) {
                if (
                    (int) $request['product_id']
                    === $productId
                ) {
                    $requests[] = $request;
                }
            }
        }

        // ========================================
        // PRODUCT VARIANTS
        // ========================================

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

        foreach ($variants as $variant) {
            if ((int) $variant['stock_quantity'] > 0) {
                $selectedVariant = $variant;
                break;
            }
        }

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

        $availableStock = 0;

        if ($selectedVariant !== null) {
            $availableStock = (int)
                $selectedVariant['stock_quantity'];

        } elseif (
            empty($allVariants) &&
            $price !== null
        ) {
            $availableStock = (int)
                $inventory->getAvailableStock(
                    $productId
                );
        }

        $availableStock = max(
            0,
            $availableStock
        );

        $inStock =
            $price !== null &&
            $availableStock > 0;

        // ========================================
        // PURCHASING RESTRICTIONS
        // ========================================

        $canPurchase =
            $restriction === 'unrestricted'
            && $pharmacy->canPurchaseDirectly(
                $productId
            )
            && $inStock;

        $canRequestApproval =
            $requiresApproval
            && empty($allVariants)
            && $inStock;

        // ========================================
        // SHARED PRODUCT DETAILS VIEW
        // ========================================

        $this->view('pages/product_details', [
            'pageTitle' => $product['name'],

            'catalogueMode' => 'pharmacy',

            'isPharmacy' => true,

            'catalogueRoute' => 'pharmacy',

            'detailsRoute' => 'pharmacy_details',

            'variantRoute' => null,

            'product' => $product,

            'category' => $category,

            'pharmacyDetails' => $details,

            'images' =>
                $products->getImages($productId),

            'variants' => $variants,

            'selectedVariant' =>
                $selectedVariant,

            'selectedVariantId' =>
                $selectedVariantId,

            'displayPrice' => $price,

            'availableStock' => $availableStock,

            'inStock' => $inStock,

            'saleRestriction' => $restriction,

            'canPurchase' => $canPurchase,

            'canRequestApproval' =>
                $canRequestApproval,

            'requiresApproval' =>
                $requiresApproval,

            'requiresPrescription' =>
                $requiresPrescription,

            'isLoggedIn' => $isLoggedIn,

            'isWishlisted' => $isWishlisted,

            'pets' => $pets,

            'existingRequests' => $requests,

            'relatedProducts' => [],

            'promotions' => [],

            'reviews' =>
                $reviews->getProductReviews(
                    $productId
                ),

            'ratingSummary' =>
                $reviews->getRatingSummary([
                    'review_type' => 'product',
                    'product_id' => $productId
                ]),

            'settings' =>
                $content->getPublicSettings()
        ]);
    }

    // ========================================
    // REQUEST PROFESSIONAL APPROVAL
    // ========================================

    public function requestApproval()
    {
        $userId = $this->submission();

        $action = new PharmacyAction();

        $result = $action->requestApproval(
            $userId,
            $_POST,
            $_FILES
        );

        $this->json(
            $result,
            $result['success'] ? 200 : 422
        );
    }

    // ========================================
    // MY PHARMACY REQUESTS
    // ========================================

    public function myRequests()
    {
        Auth::requireLogin();

        $this->redirect(
            '?page=account_pharmacy'
        );
    }

    // ========================================
    // INDIVIDUAL REQUEST DETAILS
    // ========================================

    public function requestDetails()
    {
        Auth::requireLogin();

        header('Cache-Control: no-store');

        $requestId = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!$requestId) {
            $this->json([
                'success' => false,
                'message' => 'Request not found.'
            ], 404);

            return;
        }

        $action = new PharmacyAction();

        $request = $action->getRequestDetails(
            Auth::id(),
            $requestId
        );

        if (!$request) {
            $this->json([
                'success' => false,
                'message' => 'Request not found.'
            ], 404);

            return;
        }

        $this->json([
            'success' => true,
            'request' => $request
        ]);
    }
}