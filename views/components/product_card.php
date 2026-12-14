
<?php
/**
 * =========================================================
 * brandenpets
 * REUSABLE PRODUCT CARD
 *
 * Required variable:
 * $product
 * =========================================================
 */

if (
    !isset($product) ||
    !is_array($product) ||
    empty($product['id'])
) {
    return;
}


/* =========================================================
   01. PRODUCT INFORMATION
========================================================= */

$productId = (int) $product['id'];

$productName = $product['name'] ?? 'Pet product';

$productSlug = $product['slug'] ?? '';

$productBrand = $product['brand'] ?? '';

$productCategory = $product['category_name']
    ?? 'Pet essentials';

$productType = $product['product_type'] ?? 'regular';

$isPharmacy = $productType === 'pharmacy';

$isFeatured = (int) (
    $product['is_featured'] ?? 0
) === 1;

$stockQuantity = max(
    0,
    (int) ($product['stock_quantity'] ?? 0)
);

$lowStockThreshold = max(
    0,
    (int) ($product['low_stock_threshold'] ?? 5)
);

$isActive = (
    $product['status'] ?? 'draft'
) === 'active';

$isInStock = $stockQuantity > 0 && $isActive;

$isLowStock =
    $isInStock &&
    $stockQuantity <= $lowStockThreshold;


/* =========================================================
   02. PRODUCT PRICING
========================================================= */

$regularPrice = max(
    0,
    (float) ($product['price'] ?? 0)
);

$salePrice = isset($product['sale_price'])
    ? (float) $product['sale_price']
    : null;

$hasDiscount =
    $salePrice !== null &&
    $salePrice > 0 &&
    $salePrice < $regularPrice;

$currentPrice = $hasDiscount
    ? $salePrice
    : $regularPrice;

$discountPercentage = $hasDiscount
    ? (int) round(
        (
            ($regularPrice - $salePrice) /
            $regularPrice
        ) * 100
    )
    : 0;


/* =========================================================
   03. PRODUCT IMAGE
========================================================= */

$placeholderImage = asset(
    'images/placeholders/product-placeholder.svg'
);

$productImage = $placeholderImage;

$imagePath = $product['image'] ?? '';

if (is_string($imagePath)) {

    $imagePath = trim($imagePath);

    if (
        $imagePath !== '' &&
        strpos($imagePath, '..') === false &&
        strpos($imagePath, '\\') === false &&
        !preg_match('/[\x00-\x1F\x7F]/', $imagePath)
    ) {

        if (
            filter_var(
                $imagePath,
                FILTER_VALIDATE_URL
            )
        ) {

            $scheme = strtolower(
                parse_url(
                    $imagePath,
                    PHP_URL_SCHEME
                ) ?? ''
            );

            if (
                in_array(
                    $scheme,
                    ['http', 'https'],
                    true
                )
            ) {
                $productImage = $imagePath;
            }

        } elseif (
            strpos($imagePath, '//') !== 0
        ) {

            if (
                strpos($imagePath, 'uploads/') === 0 ||
                strpos($imagePath, 'assets/') === 0
            ) {

                $productImage =
                    BASE_URL . '/' . $imagePath;

            } else {

                $productImage = asset(
                    ltrim($imagePath, '/')
                );

            }
        }
    }
}


/* =========================================================
   04. PRODUCT DETAILS URL
========================================================= */

$productDetailsUrl = url(
    $isPharmacy
        ? 'pharmacy_details'
        : 'product_details',
    [
        'id' => $productId,
        'slug' => $productSlug
    ]
);


/* =========================================================
   05. AUTHENTICATION AND WISHLIST
========================================================= */

$isLoggedIn = Auth::check();

$isCustomer =
    $isLoggedIn &&
    Auth::isCustomer();

$isWishlisted = false;
$wishlistProductIds = $wishlistProductIds ?? $wishlistIds ?? null;

if (
    isset($wishlistProductIds) &&
    is_array($wishlistProductIds)
) {

    $isWishlisted = in_array(
        $productId,
        array_map('intval', $wishlistProductIds),
        true
    );

} elseif (isset($product['is_wishlisted'])) {

    $isWishlisted =
        (int) $product['is_wishlisted'] === 1;

}


/* =========================================================
   06. PRODUCT VARIANTS

   Unknown variant status is handled conservatively.
========================================================= */

$variantInformationAvailable =
    isset($product['has_variants']) ||
    isset($product['variant_count']) ||
    (
        isset($product['variants']) &&
        is_array($product['variants'])
    );

$hasVariants =
    !empty($product['has_variants']) ||
    (int) ($product['variant_count'] ?? 0) > 0 ||
    (
        isset($product['variants']) &&
        is_array($product['variants']) &&
        count($product['variants']) > 0
    );


/* =========================================================
   07. RATINGS

   Display only when real review data is available.
========================================================= */

$averageRating = min(
    5,
    max(
        0,
        (float) ($product['average_rating'] ?? 0)
    )
);

$reviewCount = max(
    0,
    (int) ($product['review_count'] ?? 0)
);

$hasRatings = $reviewCount > 0;

if ($hasVariants && isset($product['display_price'])) {
    $currentPrice = max(0, (float) $product['display_price']);
    $hasDiscount = false;
    $discountPercentage = 0;
}


/* =========================================================
   08. PURCHASE BEHAVIOUR

   Pharmacy products always open the details page
   for eligibility and prescription checks.
========================================================= */

$canQuickAdd =
    $isInStock &&
    $isCustomer &&
    !$isPharmacy &&
    $variantInformationAvailable &&
    !$hasVariants;

?>

<article
    class="product-card"
    data-product-card
    data-product-id="<?= $productId ?>"
    data-product-type="<?= e($productType) ?>"
>

    <!-- =============================================
         PRODUCT IMAGE AREA
    ============================================== -->

    <div class="product-card__media">

        <a
            href="<?= e($productDetailsUrl) ?>"
            class="product-card__image-link"
            aria-label="View <?= e($productName) ?>"
        >

            <img
                src="<?= e($productImage) ?>"
                alt="<?= e($productName) ?>"
                class="product-card__image"
                width="500"
                height="500"
                loading="lazy"
                decoding="async"
                data-fallback="<?= e($placeholderImage) ?>"
            >

        </a>


        <!-- Product badges -->

        <div class="product-card__badges">

            <?php if (!$isInStock && !$hasVariants): ?>

                <span class="product-badge
                             product-badge--sold-out">
                    Out of Stock
                </span>

            <?php elseif ($hasDiscount): ?>

                <span class="product-badge
                             product-badge--sale">
                    -<?= $discountPercentage ?>%
                </span>

            <?php elseif ($isFeatured): ?>

                <span class="product-badge
                             product-badge--featured">
                    Featured
                </span>

            <?php endif; ?>


            <?php if ($isPharmacy): ?>

                <span class="product-badge
                             product-badge--pharmacy">

                    <svg
                        viewBox="0 0 24 24"
                        width="13"
                        height="13"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        aria-hidden="true"
                    >
                        <path d="M12 5v14M5 12h14"/>
                    </svg>

                    Pharmacy

                </span>

            <?php endif; ?>

        </div>


        <!-- Wishlist button -->

        <div class="product-card__quick-actions">

            <?php if ($isCustomer): ?>

                <form
                    method="POST"
                    action="<?= e(url('wishlist_toggle')) ?>"
                    class="product-card__wishlist-form"
                    data-wishlist-form
                >

                    <?= Security::csrfField() ?>

                    <input
                        type="hidden"
                        name="product_id"
                        value="<?= $productId ?>"
                    >

                    <button
                        type="submit"
                        class="product-card__icon-button
                            <?= $isWishlisted
                                ? 'is-wishlisted'
                                : '' ?>"
                        data-wishlist-toggle
                        aria-label="<?= $isWishlisted
                            ? 'Remove from wishlist'
                            : 'Add to wishlist' ?>"
                        aria-pressed="<?= $isWishlisted
                            ? 'true'
                            : 'false' ?>"
                        title="Wishlist"
                    >

                        <svg
                            viewBox="0 0 24 24"
                            width="21"
                            height="21"
                            fill="<?= $isWishlisted
                                ? 'currentColor'
                                : 'none' ?>"
                            stroke="currentColor"
                            stroke-width="1.6"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="
                                M20.8 4.6
                                a5.5 5.5 0 0 0-7.8 0
                                L12 5.7
                                l-1.1-1.1
                                a5.5 5.5 0 0 0-7.8 7.8
                                l1.1 1.1
                                L12 21
                                l7.8-7.5
                                1.1-1.1
                                a5.5 5.5 0 0 0-.1-7.8Z
                            "/>
                        </svg>

                    </button>

                </form>

            <?php elseif (!$isLoggedIn): ?>

                <a
                    href="<?= e(url('login')) ?>"
                    class="product-card__icon-button"
                    aria-label="Sign in to save to wishlist"
                    title="Sign in to save"
                >

                    <svg
                        viewBox="0 0 24 24"
                        width="21"
                        height="21"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="
                            M20.8 4.6
                            a5.5 5.5 0 0 0-7.8 0
                            L12 5.7
                            l-1.1-1.1
                            a5.5 5.5 0 0 0-7.8 7.8
                            L12 21
                            l8.8-8.6
                            a5.5 5.5 0 0 0 0-7.8Z
                        "/>
                    </svg>

                </a>

            <?php endif; ?>


            <!-- View product -->

            <a
                href="<?= e($productDetailsUrl) ?>"
                class="product-card__icon-button
                       product-card__view-button"
                aria-label="View product details"
                title="View product"
            >

                <svg
                    viewBox="0 0 24 24"
                    width="21"
                    height="21"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.6"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="
                        M2 12
                        s3.5-7 10-7
                        10 7 10 7
                        -3.5 7-10 7
                        -10-7-10-7Z
                    "/>

                    <circle cx="12" cy="12" r="3"/>
                </svg>

            </a>

        </div>

    </div>


    <!-- =============================================
         PRODUCT INFORMATION
    ============================================== -->

    <div class="product-card__body">

        <div class="product-card__meta">

            <span class="product-card__category">
                <?= e($productCategory) ?>
            </span>

            <?php if ($productBrand !== ''): ?>

                <span class="product-card__meta-dot"
                      aria-hidden="true">
                    &bull;
                </span>

                <span class="product-card__brand">
                    <?= e($productBrand) ?>
                </span>

            <?php endif; ?>

        </div>


        <!-- Product name -->

        <h3 class="product-card__title">

            <a href="<?= e($productDetailsUrl) ?>">
                <?= e($productName) ?>
            </a>

        </h3>


        <!-- Product rating -->

        <?php if ($hasRatings): ?>

            <div
                class="product-card__rating"
                aria-label="<?= e(
                    number_format($averageRating, 1)
                ) ?> out of 5 stars,
                    <?= $reviewCount ?> reviews"
            >

                <div class="star-rating"
                     aria-hidden="true">

                    <?php for ($star = 1; $star <= 5; $star++): ?>

                        <svg
                            viewBox="0 0 24 24"
                            width="15"
                            height="15"
                            class="<?= $star <= round(
                                $averageRating
                            ) ? 'is-filled' : '' ?>"
                            fill="currentColor"
                        >
                            <path d="
                                M12 2
                                l3.1 6.3
                                6.9 1
                                -5 4.9
                                1.2 6.9
                                L12 17.8
                                l-6.2 3.3
                                1.2-6.9
                                -5-4.9
                                6.9-1Z
                            "/>
                        </svg>

                    <?php endfor; ?>

                </div>

                <span class="product-card__rating-value">
                    <?= number_format($averageRating, 1) ?>
                </span>

                <span class="product-card__review-count">
                    (<?= $reviewCount ?>)
                </span>

            </div>

        <?php endif; ?>


        <!-- Product price -->

        <div class="product-card__price">

            <span class="product-card__current-price">

                <?php if ($hasVariants): ?>
                    <small>From</small>
                <?php endif; ?>

                GH&#8373;
                <?= number_format($currentPrice, 2) ?>

            </span>

            <?php if ($hasDiscount): ?>

                <del class="product-card__original-price">

                    GH&#8373;
                    <?= number_format($regularPrice, 2) ?>

                </del>

            <?php endif; ?>

        </div>


        <!-- Stock status -->

        <div class="product-card__stock">

            <?php if (!$isActive): ?>

                <span class="product-stock
                             product-stock--unavailable">
                    Unavailable
                </span>

            <?php elseif ($hasVariants): ?>

                <span class="product-stock">
                    View available options
                </span>

            <?php elseif (!$variantInformationAvailable): ?>

                <span class="product-stock">
                    Check availability
                </span>

            <?php elseif (!$isInStock): ?>

                <span class="product-stock
                             product-stock--unavailable">

                    <span class="product-stock__dot"></span>
                    Out of stock

                </span>

            <?php elseif ($isLowStock): ?>

                <span class="product-stock
                             product-stock--low">

                    <span class="product-stock__dot"></span>

                    Only <?= $stockQuantity ?> left

                </span>

            <?php else: ?>

                <span class="product-stock
                             product-stock--available">

                    <span class="product-stock__dot"></span>
                    In stock

                </span>

            <?php endif; ?>

        </div>


        <!-- =========================================
             PRODUCT ACTION
        ========================================== -->

        <div class="product-card__footer">

            <?php if (!$isActive): ?>

                <button
                    type="button"
                    class="btn product-card__button
                           product-card__button--disabled"
                    disabled
                >
                    Unavailable
                </button>

            <?php elseif ($isPharmacy): ?>

                <a
                    href="<?= e($productDetailsUrl) ?>"
                    class="btn product-card__button
                           product-card__button--outline"
                >

                    <span>View Medication</span>

                    <svg
                        viewBox="0 0 24 24"
                        width="18"
                        height="18"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        aria-hidden="true"
                    >
                        <path d="M5 12h14m-7-7 7 7-7 7"/>
                    </svg>

                </a>

            <?php elseif (
                $hasVariants ||
                !$variantInformationAvailable
            ): ?>

                <a
                    href="<?= e($productDetailsUrl) ?>"
                    class="btn product-card__button"
                >

                    <span>
                        <?= $hasVariants
                            ? 'Select Options'
                            : 'View Product' ?>
                    </span>

                    <svg
                        viewBox="0 0 24 24"
                        width="18"
                        height="18"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        aria-hidden="true"
                    >
                        <path d="M5 12h14m-7-7 7 7-7 7"/>
                    </svg>

                </a>

            <?php elseif (!$isInStock): ?>

                <button
                    type="button"
                    class="btn product-card__button
                           product-card__button--disabled"
                    disabled
                >
                    Sold Out
                </button>

            <?php elseif ($canQuickAdd): ?>

                <form
                    method="POST"
                    action="<?= e(url('cart_add')) ?>"
                    class="product-card__cart-form"
                    data-add-to-cart-form
                >

                    <?= Security::csrfField() ?>

                    <input
                        type="hidden"
                        name="product_id"
                        value="<?= $productId ?>"
                    >

                    <input
                        type="hidden"
                        name="quantity"
                        value="1"
                    >

                    <button
                        type="submit"
                        class="btn product-card__button"
                        data-add-to-cart
                        data-loading-text="Adding..."
                    >

                        <svg
                            viewBox="0 0 24 24"
                            width="19"
                            height="19"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            stroke-linejoin="round"
                            stroke-linecap="round"
                            aria-hidden="true"
                        >
                            <path d="M4 7h16l1 14H3L4 7Z"/>
                            <path d="M8 9V6a4 4 0 0 1 8 0v3"/>
                        </svg>

                        <span>Add to Cart</span>

                        <span class="product-card__button-arrow">

                            <svg
                                viewBox="0 0 24 24"
                                width="17"
                                height="17"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                aria-hidden="true"
                            >
                                <path d="M7 17 17 7M7 7h10v10"/>
                            </svg>

                        </span>

                    </button>

                </form>

            <?php elseif (!$isLoggedIn): ?>

                <a
                    href="<?= e(url('login')) ?>"
                    class="btn product-card__button"
                >

                    <svg
                        viewBox="0 0 24 24"
                        width="19"
                        height="19"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                        aria-hidden="true"
                    >
                        <path d="M4 7h16l1 14H3L4 7Z"/>
                        <path d="M8 9V6a4 4 0 0 1 8 0v3"/>
                    </svg>

                    <span>Sign in to Buy</span>

                </a>

            <?php else: ?>

                <a
                    href="<?= e($productDetailsUrl) ?>"
                    class="btn product-card__button
                           product-card__button--outline"
                >
                    View Product
                </a>

            <?php endif; ?>

        </div>

    </div>

</article>
