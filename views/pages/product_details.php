<?php
/**
 * brandenpets
 * SHARED PRODUCT DETAILS PAGE
 */

$product = $product ?? [];

if (empty($product['id'])) {
    echo '<div class="container">
        <h2>Product not found.</h2>
        <a href="' . e(url('shop')) . '">
            Return to Shop
        </a>
    </div>';

    return;
}


/* =========================================
   PRODUCT INFORMATION
========================================= */

$detailProduct = $product;

$detailId = (int) $product['id'];

$detailName = $product['name'] ?? 'Pet Product';

$detailIsPharmacy =
    ($catalogueMode ?? '') === 'pharmacy' ||
    ($product['product_type'] ?? '') === 'pharmacy';

$detailRoute = $detailIsPharmacy
    ? 'pharmacy'
    : 'shop';

$detailCategory =
    $product['category_name'] ?? 'Pet Essentials';

$detailBrand = $product['brand'] ?? '';

$detailDescription =
    $product['description'] ?? '';

$detailShortDescription =
    $product['short_description'] ?? '';

$detailPrice = max(
    0,
    (float) ($product['price'] ?? 0)
);

$detailSalePrice = (float) (
    $product['sale_price'] ?? 0
);

$detailOnSale =
    $detailSalePrice > 0 &&
    $detailSalePrice < $detailPrice;

$detailCurrentPrice = $detailOnSale
    ? $detailSalePrice
    : $detailPrice;

$detailDiscount = $detailOnSale
    ? (int) round(
        (($detailPrice - $detailSalePrice)
            / $detailPrice) * 100
    )
    : 0;

$detailStock = max(
    0,
    (int) ($product['stock_quantity'] ?? 0)
);

$detailActive =
    ($product['status'] ?? '') === 'active';

$detailCustomer =
    Auth::check() && Auth::isCustomer();


/* =========================================
   PRODUCT VARIANTS
========================================= */

$detailVariantRecords =
    $variants ?? $product['variants'] ?? [];

$detailVariantRecords = is_array(
    $detailVariantRecords
) ? $detailVariantRecords : [];

$detailVariants = array_values(
    array_filter(
        $detailVariantRecords,
        static function ($variant) {

            return is_array($variant) &&
                !empty($variant['id']) &&
                (int) (
                    $variant['is_active'] ?? 1
                ) === 1;
        }
    )
);

$detailHasVariants =
    !empty($detailVariantRecords) ||
    !empty($product['has_variants']) ||
    (int) ($product['variant_count'] ?? 0) > 0;


/* =========================================
   PHARMACY PURCHASE RESTRICTIONS
========================================= */

$detailCanPurchase =
    $detailActive &&
    (
        !$detailIsPharmacy ||
        !empty($canPurchase)
    );

$detailCanRequest =
    $detailActive &&
    $detailIsPharmacy &&
    !empty($canRequestApproval) &&
    !$detailHasVariants &&
    $detailStock > 0;

$detailCanAdd =
    $detailCanPurchase &&
    !$detailHasVariants &&
    $detailStock > 0;

$detailPets =
    $petProfiles ?? $customerPets ?? $pets ?? [];

$detailPets = is_array($detailPets)
    ? $detailPets
    : [];


/* =========================================
   PRODUCT IMAGE RESOLVER
========================================= */

$detailPlaceholder = asset(
    'images/placeholders/product-placeholder.svg'
);

$detailImageUrl = static function (
    $path
) use ($detailPlaceholder) {

    if (!is_string($path)) {
        return $detailPlaceholder;
    }

    $path = trim($path);

    if (
        $path === '' ||
        strpos($path, '..') !== false ||
        strpos($path, '\\') !== false ||
        preg_match('/[\x00-\x1F\x7F]/', $path)
    ) {
        return $detailPlaceholder;
    }

    if (
        preg_match('/^https?:\/\//i', $path) &&
        filter_var($path, FILTER_VALIDATE_URL)
    ) {
        return $path;
    }

    if (
        strpos($path, '//') === 0 ||
        strpos($path, ':') !== false
    ) {
        return $detailPlaceholder;
    }

    $path = ltrim($path, '/');

    if (
        strpos($path, 'uploads/') === 0 ||
        strpos($path, 'assets/') === 0
    ) {
        return BASE_URL . '/' . $path;
    }

    return asset($path);
};


/* =========================================
   IMAGE GALLERY
========================================= */

$detailImages = [];

$detailMainImage = $detailImageUrl(
    $product['image']
        ?? $product['main_image']
        ?? null
);

$detailImages[] = $detailMainImage;

$detailImageRecords =
    $images ?? $product['images'] ?? [];

if (is_array($detailImageRecords)) {

    foreach ($detailImageRecords as $image) {

        $path = is_array($image)
            ? (
                $image['image_path']
                ?? $image['image']
                ?? null
            )
            : $image;

        $imageUrl = $detailImageUrl($path);

        if ($imageUrl !== $detailPlaceholder) {
            $detailImages[] = $imageUrl;
        }
    }
}

$detailImages = array_values(
    array_unique($detailImages)
);

if (count($detailImages) > 1) {

    $detailImages = array_values(
        array_filter(
            $detailImages,
            static function ($image) use (
                $detailPlaceholder
            ) {
                return $image !== $detailPlaceholder;
            }
        )
    );
}


/* =========================================
   RELATED PRODUCTS
========================================= */

$detailRelated = $relatedProducts ?? [];

$detailRelated = is_array($detailRelated)
    ? $detailRelated
    : [];

?>

<div
    class="product-details-page"
    data-product-details
    data-product-id="<?= $detailId ?>"
    data-can-purchase="<?= $detailCanPurchase ? '1' : '0' ?>"
    data-base-stock="<?= $detailStock ?>"
>

    <div class="container">

        <!-- BREADCRUMBS -->

        <nav
            class="detail-breadcrumbs"
            aria-label="Breadcrumb"
        >

            <a href="<?= e(url('home')) ?>">
                Home
            </a>

            <span>/</span>

            <a href="<?= e(url($detailRoute)) ?>">

                <?= $detailIsPharmacy
                    ? 'Pharmacy'
                    : 'Shop' ?>

            </a>

            <span>/</span>

            <span aria-current="page">
                <?= e($detailName) ?>
            </span>

        </nav>


        <section class="product-detail-layout">

            <!-- ==========================
                 PRODUCT IMAGE GALLERY
            =========================== -->

            <div class="detail-gallery">

                <div class="detail-gallery__main">

                    <img
                        src="<?= e($detailImages[0]) ?>"
                        alt="<?= e($detailName) ?>"
                        data-main-product-image
                        data-fallback="<?= e(
                            $detailPlaceholder
                        ) ?>"
                        width="900"
                        height="900"
                        fetchpriority="high"
                    >

                    <?php if ($detailOnSale): ?>

                        <span
                            class="detail-gallery__badge"
                            data-product-discount
                            <?= $detailHasVariants
                                ? 'hidden'
                                : '' ?>
                        >

                            -<?= $detailDiscount ?>%

                        </span>

                    <?php endif; ?>

                </div>


                <?php if (count($detailImages) > 1): ?>

                    <div class="detail-thumbnails">

                        <?php foreach (
                            $detailImages as $index => $image
                        ): ?>

                            <button
                                type="button"
                                class="detail-thumbnail
                                    <?= $index === 0
                                        ? 'is-active'
                                        : '' ?>"
                                data-product-thumbnail
                                data-image="<?= e($image) ?>"
                                aria-label="View image
                                    <?= $index + 1 ?>"
                                aria-pressed="<?= $index === 0
                                    ? 'true'
                                    : 'false' ?>"
                            >

                                <img
                                    src="<?= e($image) ?>"
                                    alt=""
                                    loading="lazy"
                                    data-fallback="<?= e(
                                        $detailPlaceholder
                                    ) ?>"
                                >

                            </button>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>


            <!-- ==========================
                 PRODUCT INFORMATION
            =========================== -->

            <div class="detail-information">

                <span class="detail-eyebrow">

                    <?= e($detailCategory) ?>

                </span>

                <h1><?= e($detailName) ?></h1>

                <?php if ($detailBrand !== ''): ?>

                    <p class="detail-brand">

                        Brand:
                        <strong>
                            <?= e($detailBrand) ?>
                        </strong>

                    </p>

                <?php endif; ?>


                <!-- PRODUCT PRICE -->

                <div
                    class="detail-price"
                    aria-live="polite"
                >

                    <span data-product-price>

                        <?= $detailHasVariants
                            ? 'Select an option'
                            : 'GH₵ ' . number_format(
                                $detailCurrentPrice,
                                2
                            ) ?>

                    </span>

                    <del
                        data-product-original-price
                        <?= !$detailOnSale ||
                            $detailHasVariants
                            ? 'hidden'
                            : '' ?>
                    >

                        GH&#8373;
                        <?= number_format(
                            $detailPrice,
                            2
                        ) ?>

                    </del>

                </div>


                <?php if (
                    $detailShortDescription !== ''
                ): ?>

                    <p class="detail-description">

                        <?= e($detailShortDescription) ?>

                    </p>

                <?php endif; ?>


                <!-- STOCK STATUS -->

                <div
                    class="detail-stock
                        <?= !$detailHasVariants &&
                            $detailStock > 0 &&
                            $detailActive
                            ? 'is-available'
                            : '' ?>"
                    data-product-stock
                    aria-live="polite"
                >

                    <span class="detail-stock__dot"></span>

                    <span data-product-stock-text>

                        <?php if (!$detailActive): ?>

                            Currently unavailable

                        <?php elseif ($detailHasVariants): ?>

                            Select an option for availability

                        <?php elseif ($detailStock > 0): ?>

                            In stock

                        <?php else: ?>

                            Out of stock

                        <?php endif; ?>

                    </span>

                </div>


                <!-- ==========================
                     PURCHASE FORM
                =========================== -->

                <form
                    action="<?= e(url('cart_add')) ?>"
                    method="POST"
                    class="detail-purchase-form"
                    data-add-to-cart-form
                >

                    <?= Security::csrfField() ?>

                    <input
                        type="hidden"
                        name="product_id"
                        value="<?= $detailId ?>"
                    >


                    <!-- PRODUCT VARIANTS -->

                    <?php if ($detailHasVariants): ?>

                        <fieldset class="detail-options">

                            <legend>Select an option</legend>

                            <div class="detail-variant-list">

                                <?php foreach (
                                    $detailVariants as $variant
                                ): ?>

                                    <?php

                                    $variantStock = max(
                                        0,
                                        (int) (
                                            $variant['stock_quantity']
                                            ?? 0
                                        )
                                    );

                                    $variantPrice = max(
                                        0,
                                        (float) (
                                            $variant['price']
                                            ?? 0
                                        )
                                    );

                                    ?>

                                    <label
                                        class="detail-variant
                                            <?= $variantStock < 1
                                                ? 'is-unavailable'
                                                : '' ?>"
                                    >

                                        <input
                                            type="radio"
                                            name="variant_id"
                                            value="<?= (int)
                                                $variant['id'] ?>"
                                            data-product-variant
                                            data-price="<?= e(
                                                $variantPrice
                                            ) ?>"
                                            data-stock="<?= $variantStock ?>"
                                            required
                                            <?= $variantStock < 1
                                                ? 'disabled'
                                                : '' ?>
                                        >

                                        <span>

                                            <?= e(
                                                $variant['variant_name']
                                                ?? 'Option'
                                            ) ?>

                                            <?php if (
                                                $variantStock < 1
                                            ): ?>

                                                <small>
                                                    Sold out
                                                </small>

                                            <?php endif; ?>

                                        </span>

                                    </label>

                                <?php endforeach; ?>

                            </div>

                            <?php if (
                                empty($detailVariants)
                            ): ?>

                                <p>
                                    No options are currently
                                    available.
                                </p>

                            <?php endif; ?>

                        </fieldset>

                    <?php endif; ?>


                    <!-- QUANTITY -->

                    <?php if ($detailCanPurchase): ?>

                        <div class="detail-quantity">

                            <label for="product-quantity">
                                Quantity
                            </label>

                            <div class="quantity-control">

                                <button
                                    type="button"
                                    data-quantity-minus
                                    aria-label="Decrease quantity"
                                >
                                    &minus;
                                </button>

                                <input
                                    type="number"
                                    id="product-quantity"
                                    name="quantity"
                                    value="1"
                                    min="1"
                                    max="<?= max(
                                        1,
                                        min(100, $detailStock)
                                    ) ?>"
                                    step="1"
                                    required
                                    data-product-quantity
                                    <?= !$detailCanAdd
                                        ? 'disabled'
                                        : '' ?>
                                >

                                <button
                                    type="button"
                                    data-quantity-plus
                                    aria-label="Increase quantity"
                                >
                                    +
                                </button>

                            </div>

                        </div>

                    <?php endif; ?>


                    <!-- PURCHASE BUTTON -->

                    <?php if ($detailCanPurchase): ?>

                        <?php if ($detailCustomer): ?>

                            <button
                                type="submit"
                                class="detail-action
                                    detail-action--primary"
                                data-add-to-cart
                                <?= !$detailCanAdd
                                    ? 'disabled'
                                    : '' ?>
                            >

                                <svg
                                    viewBox="0 0 24 24"
                                    width="21"
                                    height="21"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    aria-hidden="true"
                                >
                                    <rect
                                        x="4" y="7"
                                        width="16"
                                        height="14"
                                        rx="3"
                                    />
                                    <path
                                        d="M8 9V6a4 4
                                        0 0 1 8 0v3"
                                    />
                                </svg>

                                <span data-purchase-label>

                                    <?= $detailHasVariants
                                        ? 'Select an Option'
                                        : (
                                            $detailStock > 0
                                                ? 'Add to Cart'
                                                : 'Out of Stock'
                                        ) ?>

                                </span>

                                <span
                                    class="detail-action__arrow"
                                >
                                    &#8599;
                                </span>

                            </button>

                        <?php elseif (!Auth::check()): ?>

                            <a
                                href="<?= e(url('login')) ?>"
                                class="detail-action
                                    detail-action--primary"
                            >

                                Login to Purchase

                                <span
                                    class="detail-action__arrow"
                                >
                                    &#8599;
                                </span>

                            </a>

                        <?php else: ?>

                            <p>
                                Purchases require a customer
                                account.
                            </p>

                        <?php endif; ?>

                    <?php endif; ?>

                </form>


                <!-- ==========================
                     PHARMACY RESTRICTIONS
                =========================== -->

                <?php if (
                    $detailIsPharmacy &&
                    !$detailCanPurchase
                ): ?>

                    <div class="detail-pharmacy-notice">

                        <strong>
                            Pharmacy purchase requirements
                        </strong>

                        <p>

                            This product cannot currently be
                            purchased directly. Contact our
                            team or submit an approval request
                            where available.

                        </p>

                    </div>

                    <?php if ($detailCanRequest): ?>

                        <?php if ($detailCustomer): ?>

                            <a
                                href="#pharmacy-request"
                                class="detail-action
                                    detail-action--primary"
                            >

                                Request Approval

                                <span
                                    class="detail-action__arrow"
                                >
                                    &#8599;
                                </span>

                            </a>

                        <?php elseif (!Auth::check()): ?>

                            <a
                                href="<?= e(url('login')) ?>"
                                class="detail-action
                                    detail-action--primary"
                            >

                                Login to Request Approval

                            </a>

                        <?php endif; ?>

                    <?php else: ?>

                        <a
                            href="<?= e(url('contact')) ?>"
                            class="detail-action
                                detail-action--outline"
                        >

                            Contact Our Team

                        </a>

                    <?php endif; ?>

                <?php endif; ?>


                <!-- WISHLIST -->

                <?php if (
                    $detailActive &&
                    $detailCustomer
                ): ?>

                    <form
                        method="POST"
                        action="<?= e(url('wishlist_toggle')) ?>"
                        data-wishlist-form
                    >

                        <?= Security::csrfField() ?>

                        <input
                            type="hidden"
                            name="product_id"
                            value="<?= $detailId ?>"
                        >

                        <button
                            type="submit"
                            class="detail-action
                                detail-action--outline <?= !empty($isWishlisted) ? 'is-wishlisted' : '' ?>"
                            aria-pressed="<?= !empty($isWishlisted) ? 'true' : 'false' ?>"
                            data-wishlist-toggle
                        >

                            <svg
                                viewBox="0 0 24 24"
                                width="21"
                                height="21"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                aria-hidden="true"
                            >
                                <path
                                    d="M20.8 4.6a5.5 5.5
                                    0 0 0-7.8 0L12 5.7
                                    l-1.1-1.1a5.5 5.5
                                    0 0 0-7.8 7.8
                                    L12 21l8.8-8.6
                                    a5.5 5.5 0 0 0 0-7.8Z"
                                />
                            </svg>

                            <span data-wishlist-label><?= !empty($isWishlisted) ? 'Remove from Wishlist' : 'Save to Wishlist' ?></span>
                        </button>

                    </form>

                <?php elseif (!Auth::check()): ?>

                    <a
                        href="<?= e(url('login')) ?>"
                        class="detail-action
                            detail-action--outline"
                    >
                        Login to Save to Wishlist
                    </a>

                <?php endif; ?>


                <!-- PRODUCT METADATA -->

                <div class="detail-meta">

                    <?php if (
                        !empty($detailProduct['sku'])
                    ): ?>

                        <div>
                            <span>SKU</span>
                            <strong>
                                <?= e($detailProduct['sku']) ?>
                            </strong>
                        </div>

                    <?php endif; ?>

                    <div>

                        <span>Category</span>

                        <strong>
                            <?= e($detailCategory) ?>
                        </strong>

                    </div>

                    <?php if (
                        !empty(
                            $detailProduct['suitable_for']
                        )
                    ): ?>

                        <div>

                            <span>Suitable for</span>

                            <strong>

                                <?= e(
                                    $detailProduct['suitable_for']
                                ) ?>

                            </strong>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </section>


        <!-- ==============================
             PRODUCT DESCRIPTION
        =============================== -->

        <section class="detail-content">

            <details
                class="detail-content__item"
                open
            >

                <summary>
                    Product Description
                    <span>+</span>
                </summary>

                <div class="detail-content__body">

                    <?php if ($detailDescription !== ''): ?>

                        <?= nl2br(e($detailDescription)) ?>

                    <?php else: ?>

                        Further product information is
                        available from our team.

                    <?php endif; ?>

                </div>

            </details>


            <details class="detail-content__item">

                <summary>
                    Delivery &amp; Collection
                    <span>+</span>
                </summary>

                <div class="detail-content__body">

                    Available delivery and collection
                    options will be presented during
                    checkout.

                    Contact our team for additional
                    information.

                </div>

            </details>

        </section>


        <!-- ==============================
             PHARMACY APPROVAL REQUEST
        =============================== -->

        <?php if (
            $detailCanRequest &&
            $detailCustomer
        ): ?>

            <section
                id="pharmacy-request"
                class="detail-request"
            >

                <span class="detail-eyebrow">
                    PHARMACY SUPPORT
                </span>

                <h2>Request professional approval.</h2>

                <p>
                    Provide the required information for
                    your request to be reviewed.
                    Submission does not guarantee approval.
                </p>

                <form
                    action="<?= e(url('pharmacy_request')) ?>"
                    method="POST"
                    enctype="multipart/form-data"
                    class="detail-request-form"
                    data-pharmacy-request-form
                >

                    <?= Security::csrfField() ?>

                    <input
                        type="hidden"
                        name="product_id"
                        value="<?= $detailId ?>"
                    >

                    <div class="detail-form-grid">

                        <label>

                            Quantity requested

                            <input
                                type="number"
                                name="quantity"
                                min="1"
                                max="<?= min(
                                    100,
                                    $detailStock
                                ) ?>"
                                value="1"
                                required
                            >

                        </label>

                        <label>

                            Pet profile

                            <select
                                name="pet_profile_id"
                            >

                                <option value="">
                                    Select your pet
                                </option>

                                <?php foreach (
                                    $detailPets as $petProfile
                                ): ?>

                                    <option
                                        value="<?= (int)
                                            $petProfile['id'] ?>"
                                    >

                                        <?= e(
                                            $petProfile['name']
                                            ?? 'My pet'
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </label>

                    </div>

                    <label>

                        Additional information

                        <textarea
                            name="message"
                            rows="5"
                            maxlength="2000"
                            required
                            placeholder="Provide relevant information for the reviewing professional."
                        ></textarea>

                    </label>

                    <label>

                        Prescription document
                        (where required)

                        <input
                            type="file"
                            name="prescription"
                            accept=".pdf,.jpg,.jpeg,.png"
                        >

                    </label>

                    <label class="detail-consent">

                        <input
                            type="checkbox"
                            name="consent"
                            value="1"
                            required
                        >

                        <span>

                            I consent to the submitted
                            information being used to review
                            this pharmacy request.

                        </span>

                    </label>

                    <button
                        type="submit"
                        class="detail-action
                            detail-action--primary"
                    >

                        Submit Request

                        <span
                            class="detail-action__arrow"
                        >
                            &#8599;
                        </span>

                    </button>

                </form>

            </section>

        <?php endif; ?>


        <!-- ==============================
             RELATED PRODUCTS
        =============================== -->

        <?php if (!empty($detailRelated)): ?>

            <section class="detail-related">

                <div class="detail-related__heading">

                    <div>

                        <span class="detail-eyebrow">
                            MORE TO EXPLORE
                        </span>

                        <h2>You may also love.</h2>

                    </div>

                    <a
                        href="<?= e(url($detailRoute)) ?>"
                        class="btn home-pill"
                    >

                        View Collection

                        <span class="home-pill__arrow">
                            &#8599;
                        </span>

                    </a>

                </div>

                <div class="product-grid">

                    <?php foreach (
                        $detailRelated as $product
                    ): ?>

                        <?php

                        if (
                            (int) ($product['id'] ?? 0)
                                === $detailId ||
                            ($product['status'] ?? '')
                                !== 'active' ||
                            ($product['product_type'] ?? '')
                                !== (
                                    $detailIsPharmacy
                                        ? 'pharmacy'
                                        : 'regular'
                                )
                        ) {
                            continue;
                        }

                        ?>

                        <?php require ROOT_PATH .
                            '/views/components/product_card.php'; ?>

                    <?php endforeach; ?>

                </div>

            </section>

        <?php endif; ?>

    </div>

</div>
