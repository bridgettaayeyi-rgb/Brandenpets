<?php
class PromotionController extends BaseController
{
    private $promotions;
    private $products;
    private $content;

    public function __construct()
    {
        $this->promotions = new PromotionClass();
        $this->products = new ProductClass();
        $this->content = new ContentClass();
    }

    // ==========================================
    // CHECK HOLIDAY DEALS SETTING
    // ==========================================

    private function holidayDealsEnabled()
    {
        return $this->content->settingEnabled(
            'holiday_deals_enabled'
        );
    }

    // ==========================================
    // VALIDATE PROMOTION ID
    // ==========================================

    private function validId($value)
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $id = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1
                ]
            ]
        );

        return $id === false ? null : $id;
    }

    // ==========================================
    // CHECK PUBLIC PROMOTION AVAILABILITY
    // ==========================================

    private function isPublicPromotion($promotion)
{
    if (!is_array($promotion)) {
        return false;
    }

    if ((int) ($promotion['is_active'] ?? 0) !== 1) {
        return false;
    }

    $startDate = strtotime(
        $promotion['starts_at'] ?? ''
    );

    $endDate = strtotime(
        $promotion['ends_at'] ?? ''
    );

    if ($startDate === false || $endDate === false) {
        return false;
    }

    $now = time();

    if ($startDate > $now || $endDate <= $now) {
        return false;
    }

    // Private coupons must not appear publicly.
    if (!empty($promotion['coupon_code'])) {
        return false;
    }

    // Respect the holiday deals setting.
    if (
        (int) ($promotion['is_holiday_deal'] ?? 0) === 1 &&
        !$this->holidayDealsEnabled()
    ) {
        return false;
    }

    $usageLimit = $promotion['usage_limit'] ?? null;

    if ($usageLimit !== null) {

        $redemptions = $this->promotions->countRedemptions(
            (int) $promotion['id']
        );

        if ($redemptions >= (int) $usageLimit) {
            return false;
        }
    }

    return true;
}

    // ==========================================
    // PREPARE PUBLIC PROMOTION INFORMATION
    // ==========================================

    private function preparePromotion($promotion)
{
    $allowedFields = [
        'id',
        'title',
        'description',
        'discount_type',
        'discount_value',
        'minimum_order',
        'maximum_discount',
        'starts_at',
        'ends_at',
        'per_user_limit',
        'is_holiday_deal',
        'banner_image'
    ];

    $publicPromotion = array_intersect_key(
        $promotion,
        array_flip($allowedFields)
    );

    $publicPromotion['promotion_type'] =
        (int) ($promotion['is_holiday_deal'] ?? 0) === 1
            ? 'holiday_deal'
            : 'sale';

    $publicPromotion['details_url'] = url(
        'promotion_details',
        [
            'id' => (int) $promotion['id']
        ]
    );

    $publicPromotion['shop_url'] = url('shop');

    return $publicPromotion;
}
    // ==========================================
    // RETRIEVE ELIGIBLE PROMOTION PRODUCTS
    // ==========================================

    private function getPromotionProducts(
        $promotionId
    ) {
        $records = $this->promotions->getProducts(
            $promotionId
        );

        $eligibleProducts = [];

        $allowedFields = [
            'id',
            'name',
            'slug',
            'sku',
            'category_id',
            'category_name',
            'brand',
            'species',
            'short_description',
            'price',
            'sale_price',
            'image',
            'main_image',
            'stock_quantity',
            'has_variants',
            'is_featured'
        ];

        foreach ($records as $record) {

            $productId = $this->validId(
                $record['product_id']
                    ?? $record['id']
                    ?? null
            );

            if (!$productId) {
                continue;
            }

            // Retrieve the current product record
            // rather than relying on old campaign data.

            $product = $this->products->findById(
                $productId
            );

            if (!$product) {
                continue;
            }

            if (($product['status'] ?? '') !== 'active') {
                continue;
            }

            if (
                ($product['product_type'] ?? '') !==
                'regular'
            ) {
                continue;
            }

            $categoryId = $this->validId(
                $product['category_id'] ?? null
            );

            if (!$categoryId) {
                continue;
            }

            $categories = new CategoryClass();

            $category = $categories->findById(
                $categoryId
            );

            if (
                !$category ||
                (int) ($category['is_active'] ?? 0) !== 1
            ) {
                continue;
            }

            $publicProduct = array_intersect_key(
                $product,
                array_flip($allowedFields)
            );

            $publicProduct['details_url'] = url(
                'product_details',
                [
                    'id' => $productId
                ]
            );

            $eligibleProducts[$productId] =
                $publicProduct;
        }

        return array_values($eligibleProducts);
    }

    // ==========================================
    // PREPARE PUBLIC CAMPAIGNS
    // ==========================================

    private function getPublicCampaigns($records)
    {
        $campaigns = [];

        foreach ($records as $promotion) {

            if (!$this->isPublicPromotion($promotion)) {
                continue;
            }

            $promotionId = (int) $promotion['id'];

            $campaign = $this->preparePromotion(
                $promotion
            );

            $campaign['products'] =
                $this->getPromotionProducts(
                    $promotionId
                );

            $campaign['product_count'] = count(
                $campaign['products']
            );

            $campaigns[] = $campaign;
        }

        return $campaigns;
    }

    // ==========================================
    // HOLIDAY DEALS PAGE
    // ==========================================

    public function index()
    {
        $enabled = $this->holidayDealsEnabled();

        $campaigns = [];
        $dealProducts = [];

        if ($enabled) {

            $records =
                $this->promotions->getHolidayDeals();

            $campaigns = $this->getPublicCampaigns(
                $records
            );

            foreach ($campaigns as $campaign) {

                foreach (
                    $campaign['products']
                    as $product
                ) {
                    $productId = (int) $product['id'];

                    if (!isset(
                        $dealProducts[$productId]
                    )) {
                        $dealProducts[$productId] =
                            $product;
                    }
                }
            }
        }

        $isLoggedIn =
            Auth::validateSession() &&
            Auth::isCustomer();

        $this->view(
            'pages/holiday_deals',
            [
                'pageTitle' => 'Holiday Deals',

                'holidayDealsEnabled' =>
                    $enabled,

                'campaigns' => $campaigns,

                'dealProducts' =>
                    array_values($dealProducts),

                'totalCampaigns' =>
                    count($campaigns),

                'totalProducts' =>
                    count($dealProducts),

                'selectedPromotion' => null,

                'isLoggedIn' => $isLoggedIn,

                'shopRoute' => url('shop'),

                'cartRoute' => url('cart'),

                'loginRoute' => url('login'),

                'promotionRoute' =>
                    url('promotion_details'),

                'activePromotionsRoute' =>
                    url('active_promotions'),

                'pageContent' =>
                    $this->content->getPageContent(
                        'holiday_deals'
                    ),

                'settings' =>
                    $this->content->getPublicSettings()
            ]
        );
    }

    // ==========================================
    // INDIVIDUAL PROMOTION DETAILS
    // ==========================================

    public function details()
    {
        $promotionId = $this->validId(
            $_GET['id'] ?? null
        );

        if (!$promotionId) {
            $this->redirect(
                '?page=holiday_deals'
            );

            return;
        }

        $promotion = $this->promotions->findById(
            $promotionId
        );

        if (!$this->isPublicPromotion($promotion)) {

            $this->flash(
                'error',
                'This promotion is no longer available.'
            );

            $this->redirect(
                '?page=holiday_deals'
            );

            return;
        }

        $selectedPromotion =
            $this->preparePromotion(
                $promotion
            );

        $dealProducts =
            $this->getPromotionProducts(
                $promotionId
            );

        $selectedPromotion['products'] =
            $dealProducts;

        $selectedPromotion['product_count'] =
            count($dealProducts);

        $isLoggedIn =
            Auth::validateSession() &&
            Auth::isCustomer();

        // Reuse the Holiday Deals view instead
        // of creating another promotion page.

        $this->view(
            'pages/holiday_deals',
            [
                'pageTitle' =>
                    $selectedPromotion['title'],

                'holidayDealsEnabled' =>
                    $this->holidayDealsEnabled(),

                'campaigns' => [
                    $selectedPromotion
                ],

                'dealProducts' => $dealProducts,

                'totalCampaigns' => 1,

                'totalProducts' =>
                    count($dealProducts),

                'selectedPromotion' =>
                    $selectedPromotion,

                'isLoggedIn' => $isLoggedIn,

                'shopRoute' => url('shop'),

                'cartRoute' => url('cart'),

                'loginRoute' => url('login'),

                'promotionRoute' =>
                    url('promotion_details'),

                'activePromotionsRoute' =>
                    url('active_promotions'),

                'pageContent' =>
                    $this->content->getPageContent(
                        'holiday_deals'
                    ),

                'settings' =>
                    $this->content->getPublicSettings()
            ]
        );
    }

    // ==========================================
    // ACTIVE PUBLIC PROMOTIONS — JSON ENDPOINT
    // ==========================================

    public function active()
    {
        $records = $this->promotions->getActive();

        $campaigns = [];

        foreach ($records as $promotion) {

            if (!$this->isPublicPromotion($promotion)) {
                continue;
            }

            $campaigns[] = $this->preparePromotion(
                $promotion
            );
        }

        $this->json(
            [
                'success' => true,

                'holiday_deals_enabled' =>
                    $this->holidayDealsEnabled(),

                'promotions' => $campaigns,

                'total' => count($campaigns)
            ],
            200
        );
    }
}