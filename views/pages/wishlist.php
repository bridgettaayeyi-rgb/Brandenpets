
<?php
/**
 * brandenpets
 * CUSTOMER WISHLIST PAGE
 */

$wishlistData = $wishlist ?? [];

$wishlistItems =
    $wishlistItems
    ?? $wishlistData['items']
    ?? $items
    ?? $wishlistData;

$wishlistItems = is_array($wishlistItems)
    ? array_values(array_filter(
        $wishlistItems,
        static function ($item) {
            return is_array($item) &&
                !empty(
                    $item['product_id']
                    ?? $item['id']
                );
        }
    ))
    : [];

$wishlistCount = count($wishlistItems);

$wishlistPlaceholder = asset(
    'images/placeholders/product-placeholder.svg'
);


/* =========================================
   IMAGE RESOLVER
========================================= */

$wishlistImageUrl = static function (
    $path
) use ($wishlistPlaceholder) {

    if (!is_string($path)) {
        return $wishlistPlaceholder;
    }

    $path = trim($path);

    if (
        $path === '' ||
        strpos($path, '..') !== false ||
        strpos($path, '\\') !== false ||
        preg_match('/[\x00-\x1F\x7F]/', $path)
    ) {
        return $wishlistPlaceholder;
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
        return $wishlistPlaceholder;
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

?>

<div class="wishlist-page" data-wishlist-page>

    <!-- ==============================
         PAGE INTRODUCTION
    =============================== -->

    <section class="wishlist-hero">

        <div class="container">

            <nav
                class="detail-breadcrumbs"
                aria-label="Breadcrumb"
            >

                <a href="<?= e(url('home')) ?>">
                    Home
                </a>

                <span>/</span>

                <span aria-current="page">
                    Wishlist
                </span>

            </nav>

            <div class="wishlist-hero__content">

                <span class="wishlist-eyebrow">
                    A LITTLE SOMETHING FOR LATER
                </span>

                <h1>
                    Your favourite
                    <em>little things.</em>
                </h1>

                <p>
                    Keep everything you love in one
                    place, ready for your next treat.
                </p>

                <div
                    class="wishlist-hero__count"
                    aria-live="polite"
                >

                    <svg
                        viewBox="0 0 24 24"
                        width="20"
                        height="20"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.5"
                        aria-hidden="true"
                    >
                        <path d="M20.8 4.6a5.5 5.5
                            0 0 0-7.8 0L12 5.7
                            l-1.1-1.1a5.5 5.5
                            0 0 0-7.8 7.8L12 21
                            l8.8-8.6a5.5 5.5
                            0 0 0 0-7.8Z"/>
                    </svg>

                    <span data-wishlist-page-count>
                        <?= $wishlistCount ?>
                    </span>

                    <span>saved products</span>

                </div>

            </div>

        </div>

        <div
            class="wishlist-hero__decoration"
            aria-hidden="true"
        >
            &#9825;
        </div>

    </section>


    <!-- ==============================
         WISHLIST CONTENT
    =============================== -->

    <section class="wishlist-content">

        <div class="container">

            <div
                data-wishlist-content
                <?= $wishlistCount === 0
                    ? 'hidden'
                    : '' ?>
            >

                <div class="wishlist-toolbar">

                    <div>

                        <h2>Your saved collection</h2>

                        <p>
                            Something special for every paw.
                        </p>

                    </div>

                    <form
                        action="<?= e(
                            url('wishlist_clear')
                        ) ?>"
                        method="POST"
                        data-wishlist-clear-form
                    >

                        <?= Security::csrfField() ?>

                        <button
                            type="submit"
                            class="wishlist-clear-button"
                        >

                            <svg
                                viewBox="0 0 24 24"
                                width="18"
                                height="18"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                aria-hidden="true"
                            >
                                <path d="M3 6h18M8 6V3
                                    h8v3M5 6l1 15h12
                                    l1-15M10 10v7
                                    M14 10v7"/>
                            </svg>

                            Clear Wishlist

                        </button>

                    </form>

                </div>


                <!-- SAVED PRODUCT GRID -->

                <div
                    class="wishlist-grid"
                    data-wishlist-grid
                >

                    <?php foreach (
                        $wishlistItems as $item
                    ): ?>

                        <?php

                        $savedProductId = (int) (
                            $item['product_id']
                            ?? $item['id']
                        );

                        $savedName =
                            $item['product_name']
                            ?? $item['name']
                            ?? 'Pet Product';

                        $savedCategory =
                            $item['category_name']
                            ?? 'Pet Essentials';

                        $savedImage = $wishlistImageUrl(
                            $item['image']
                            ?? $item['product_image']
                            ?? $item['image_path']
                            ?? null
                        );

                        $savedPrice =
                            $item['price']
                            ?? $item['product_price']
                            ?? null;

                        $savedPrice =
                            is_numeric($savedPrice)
                            && $savedPrice >= 0
                                ? (float) $savedPrice
                                : null;

                        $savedSalePrice = (float) (
                            $item['sale_price'] ?? 0
                        );

                        $savedOnSale =
                            $savedPrice !== null &&
                            $savedSalePrice > 0 &&
                            $savedSalePrice < $savedPrice;

                        $savedCurrentPrice =
                            $savedOnSale
                                ? $savedSalePrice
                                : $savedPrice;

                        $savedStock = isset(
                            $item['stock_quantity']
                        )
                            ? max(
                                0,
                                (int) $item['stock_quantity']
                            )
                            : null;

                        $savedStatus =
                            $item['product_status']
                            ?? $item['status']
                            ?? '';

                        $savedActive =
                            $savedStatus === 'active';

                        $savedIsPharmacy =
                            ($item['product_type'] ?? '')
                                === 'pharmacy';

                        $savedIsRegular =
                            ($item['product_type'] ?? '')
                                === 'regular';

                        $savedVariantKnown =
                            isset($item['has_variants']) ||
                            isset($item['variant_count']) ||
                            isset($item['variants']);

                        $savedHasVariants =
                            !empty($item['has_variants']) ||
                            (int) (
                                $item['variant_count'] ?? 0
                            ) > 0 ||
                            !empty($item['variants']);

                        $savedCanMove =
                            $savedActive &&
                            $savedIsRegular &&
                            $savedStock !== null &&
                            $savedStock > 0 &&
                            $savedVariantKnown &&
                            !$savedHasVariants &&
                            $savedCurrentPrice !== null;

                        $savedDetailsUrl = url(
                            $savedIsPharmacy
                                ? 'pharmacy_details'
                                : 'product_details',
                            [
                                'id' => $savedProductId
                            ]
                        );

                        ?>

                        <article
                            class="wishlist-card"
                            data-wishlist-item
                            data-product-id="<?= $savedProductId ?>"
                        >

                            <!-- PRODUCT IMAGE -->

                            <div class="wishlist-card__media">

                                <a href="<?= e(
                                    $savedDetailsUrl
                                ) ?>">

                                    <img
                                        src="<?= e(
                                            $savedImage
                                        ) ?>"
                                        alt="<?= e(
                                            $savedName
                                        ) ?>"
                                        loading="lazy"
                                        width="500"
                                        height="500"
                                        data-fallback="<?= e(
                                            $wishlistPlaceholder
                                        ) ?>"
                                    >

                                </a>

                                <?php if ($savedOnSale): ?>

                                    <span
                                        class="wishlist-card__badge"
                                    >
                                        On Sale
                                    </span>

                                <?php endif; ?>


                                <!-- REMOVE PRODUCT -->

                                <form
                                    action="<?= e(
                                        url('wishlist_remove')
                                    ) ?>"
                                    method="POST"
                                    class="wishlist-card__remove"
                                    data-wishlist-remove-form
                                >

                                    <?= Security::csrfField() ?>

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?= $savedProductId ?>"
                                    >

                                    <button
                                        type="submit"
                                        aria-label="<?= e(
                                            'Remove ' . $savedName
                                            . ' from wishlist'
                                        ) ?>"
                                        title="Remove from wishlist"
                                    >

                                        <svg
                                            viewBox="0 0 24 24"
                                            width="20"
                                            height="20"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="M6 6l12 12
                                                M18 6L6 18"
                                            />
                                        </svg>

                                    </button>

                                </form>

                            </div>


                            <!-- PRODUCT INFORMATION -->

                            <div class="wishlist-card__body">

                                <span
                                    class="wishlist-card__category"
                                >

                                    <?= e($savedCategory) ?>

                                </span>

                                <h3>

                                    <a href="<?= e(
                                        $savedDetailsUrl
                                    ) ?>">

                                        <?= e($savedName) ?>

                                    </a>

                                </h3>


                                <!-- PRICE -->

                                <div class="wishlist-card__price">

                                    <strong>

                                        <?= $savedCurrentPrice
                                            !== null
                                            ? 'GH₵ ' . number_format(
                                                $savedCurrentPrice,
                                                2
                                            )
                                            : 'View price' ?>

                                    </strong>

                                    <?php if ($savedOnSale): ?>

                                        <del>

                                            GH&#8373;
                                            <?= number_format(
                                                $savedPrice,
                                                2
                                            ) ?>

                                        </del>

                                    <?php endif; ?>

                                </div>


                                <!-- AVAILABILITY -->

                                <div
                                    class="wishlist-card__stock
                                        <?= $savedActive &&
                                            $savedStock > 0 &&
                                            $savedVariantKnown &&
                                            !$savedHasVariants
                                            ? 'is-available'
                                            : '' ?>"
                                >

                                    <span></span>

                                    <?php if (
                                        $savedStatus !== '' &&
                                        !$savedActive
                                    ): ?>

                                        Currently unavailable

                                    <?php elseif (
                                        $savedHasVariants
                                    ): ?>

                                        Select product options

                                    <?php elseif (
                                        !$savedActive ||
                                        !$savedVariantKnown ||
                                        $savedStock === null
                                    ): ?>

                                        Check availability

                                    <?php elseif (
                                        $savedStock < 1
                                    ): ?>

                                        Out of stock

                                    <?php else: ?>

                                        In stock

                                    <?php endif; ?>

                                </div>


                                <!-- PRODUCT ACTION -->

                                <div class="wishlist-card__footer">

                                    <?php if ($savedCanMove): ?>

                                        <form
                                            action="<?= e(
                                                url('wishlist_to_cart')
                                            ) ?>"
                                            method="POST"
                                            data-wishlist-move-form
                                        >

                                            <?= Security::csrfField() ?>

                                            <input
                                                type="hidden"
                                                name="product_id"
                                                value="<?= $savedProductId ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="quantity"
                                                value="1"
                                            >

                                            <button
                                                type="submit"
                                                class="wishlist-action"
                                            >

                                                Move to Cart

                                                <span>
                                                    &#8599;
                                                </span>

                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <a
                                            href="<?= e(
                                                $savedDetailsUrl
                                            ) ?>"
                                            class="wishlist-action
                                                wishlist-action--outline"
                                        >

                                            <?= $savedHasVariants
                                                ? 'Select Options'
                                                : 'View Product' ?>

                                            <span>
                                                &#8599;
                                            </span>

                                        </a>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>


                <div class="wishlist-bottom">

                    <a
                        href="<?= e(url('shop')) ?>"
                        class="wishlist-action
                            wishlist-action--outline"
                    >

                        Continue Shopping

                        <span>&#8599;</span>

                    </a>

                    <a
                        href="<?= e(url('cart')) ?>"
                        class="wishlist-action"
                    >

                        View Shopping Cart

                        <span>&#8599;</span>

                    </a>

                </div>

            </div>


            <!-- ==============================
                 EMPTY WISHLIST
            =============================== -->

            <div
                class="wishlist-empty"
                data-wishlist-empty
                <?= $wishlistCount > 0
                    ? 'hidden'
                    : '' ?>
            >

                <div class="wishlist-empty__icon">

                    <svg
                        viewBox="0 0 24 24"
                        width="65"
                        height="65"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.1"
                        aria-hidden="true"
                    >
                        <path d="M20.8 4.6a5.5 5.5
                            0 0 0-7.8 0L12 5.7
                            l-1.1-1.1a5.5 5.5
                            0 0 0-7.8 7.8L12 21
                            l8.8-8.6a5.5 5.5
                            0 0 0 0-7.8Z"/>
                    </svg>

                    <span aria-hidden="true">+</span>

                </div>

                <span class="wishlist-eyebrow">
                    MAKE ROOM FOR LOVE
                </span>

                <h2>
                    Nothing saved just yet.
                </h2>

                <p>
                    Discover something your furry friend
                    will love. Tap the heart on your
                    favourite products to save them here.
                </p>

                <a
                    href="<?= e(url('shop')) ?>"
                    class="wishlist-action"
                >

                    Explore Our Shop

                    <span>&#8599;</span>

                </a>

            </div>

        </div>

    </section>

</div>
