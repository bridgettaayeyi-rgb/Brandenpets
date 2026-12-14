<?php
/**
 * =========================================================
 * brandenpets
 * SHARED SHOP AND PHARMACY CATALOGUE
 * =========================================================
 */

$shopIsPharmacy =
    ($catalogueMode ?? 'shop') === 'pharmacy';

$shopRoute = $shopIsPharmacy
    ? 'pharmacy'
    : 'shop';

$shopTitle = $shopIsPharmacy
    ? 'Pharmacy'
    : 'Shop';

$shopProducts = $products ?? [];
$shopCategories = $categories ?? [];
$shopFilters = $filters ?? [];
$shopPagination = $pagination ?? [];

$shopProducts = is_array($shopProducts)
    ? $shopProducts
    : [];

$shopCategories = is_array($shopCategories)
    ? $shopCategories
    : [];

$shopFilters = is_array($shopFilters)
    ? $shopFilters
    : [];

$shopPagination = is_array($shopPagination)
    ? $shopPagination
    : [];


/* =========================================================
   01. PREPARE FILTER VALUES
========================================================= */

$shopFilterValue = static function (
    $key,
    $default = ''
) use ($shopFilters) {

    $value = $shopFilters[$key]
        ?? $_GET[$key]
        ?? $default;

    return is_scalar($value)
        ? (string) $value
        : (string) $default;
};

$shopSearch = $shopFilterValue('search');

$shopCategory = $shopFilterValue('category_id', $shopFilterValue('category'));

$shopMinPrice = $shopFilterValue('min_price');

$shopMaxPrice = $shopFilterValue('max_price');

$shopSort = $shopFilterValue('sort', 'newest');

$shopSortOptions = [
    'newest' => 'Latest arrivals',
    'price_low' => 'Price: Low to high',
    'price_high' => 'Price: High to low',
    'name_asc' => 'Name: A to Z',
    'name_desc' => 'Name: Z to A'
];

if (!isset($shopSortOptions[$shopSort])) {
    $shopSort = 'newest';
}


/* =========================================================
   02. PAGINATION
========================================================= */

$shopCurrentPage = max(
    1,
    (int) (
        $shopPagination['current_page']
        ?? $shopPagination['page']
        ?? 1
    )
);

$shopTotalPages = max(
    1,
    (int) (
        $shopPagination['total_pages']
        ?? 1
    )
);

$shopTotalProducts = max(
    0,
    (int) (
        $shopPagination['total_items']
        ?? $shopPagination['total']
        ?? $totalProducts
        ?? count($shopProducts)
    )
);


/* =========================================================
   03. PRESERVE ACTIVE FILTERS IN LINKS
========================================================= */

$shopQuery = array_filter(
    [
        'search' => $shopSearch,
        'category_id' => $shopCategory,
        'min_price' => $shopMinPrice,
        'max_price' => $shopMaxPrice,
        'sort' => $shopSort
    ],
    static function ($value) {
        return $value !== '';
    }
);

$shopPageUrl = static function (
    $number
) use ($shopRoute, $shopQuery) {

    return url(
        $shopRoute,
        array_merge(
            $shopQuery,
            ['p' => max(1, (int) $number)]
        )
    );
};

$shopHasFilters =
    $shopSearch !== '' ||
    $shopCategory !== '' ||
    $shopMinPrice !== '' ||
    $shopMaxPrice !== '';


/* =========================================================
   04. CATALOGUE BANNER
========================================================= */

$shopBannerImage = asset(
    $shopIsPharmacy
        ? 'images/home/pharmacy.jpg'
        : 'images/shop/shop-banner.jpg'
);

$shopPlaceholder = asset(
    'images/placeholders/product-placeholder.svg'
);

?>


<div
    class="catalogue-page"
    data-catalogue
    data-catalogue-mode="<?= e(
        $shopIsPharmacy ? 'pharmacy' : 'shop'
    ) ?>"
>

    <!-- =============================================
         CATALOGUE HERO
    ============================================== -->

    <section class="catalogue-hero">

        <img
            src="<?= e($shopBannerImage) ?>"
            alt=""
            class="catalogue-hero__image"
            data-fallback="<?= e($shopPlaceholder) ?>"
            fetchpriority="high"
        >

        <div class="container catalogue-hero__inner">

            <nav
                class="catalogue-breadcrumbs"
                aria-label="Breadcrumb"
            >

                <a href="<?= e(url('home')) ?>">
                    Home
                </a>

                <span aria-hidden="true">/</span>

                <span aria-current="page">
                    <?= e($shopTitle) ?>
                </span>

            </nav>

            <span class="catalogue-hero__eyebrow">

                <?= $shopIsPharmacy
                    ? 'WELLNESS FOR EVERY PAW'
                    : 'THE brandenpets COLLECTION' ?>

            </span>

            <h1>

                <?php if ($shopIsPharmacy): ?>

                    A healthier,

                    <em>happier companion.</em>

                <?php else: ?>

                    Little essentials.

                    <em>Big happiness.</em>

                <?php endif; ?>

            </h1>

            <p>

                <?= $shopIsPharmacy
                    ? 'Explore pet healthcare essentials
                       and pharmacy products.'
                    : 'Discover thoughtful essentials for
                       every stage of your pet’s life.' ?>

            </p>

        </div>

    </section>


    <!-- =============================================
         SHOP AND PHARMACY NAVIGATION
    ============================================== -->

    <div class="container">

        <nav
            class="catalogue-tabs"
            aria-label="Product catalogues"
        >

            <a
                href="<?= e(url('shop')) ?>"
                class="catalogue-tab
                    <?= !$shopIsPharmacy
                        ? 'is-active'
                        : '' ?>"
                <?= !$shopIsPharmacy
                    ? 'aria-current="page"'
                    : '' ?>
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
                    <rect x="4" y="7"
                        width="16" height="14" rx="3"/>
                    <path d="M8 9V6a4 4
                        0 0 1 8 0v3"/>
                </svg>

                Pet Shop

            </a>

            <a
                href="<?= e(url('pharmacy')) ?>"
                class="catalogue-tab
                    <?= $shopIsPharmacy
                        ? 'is-active'
                        : '' ?>"
                <?= $shopIsPharmacy
                    ? 'aria-current="page"'
                    : '' ?>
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
                    <rect x="3" y="3"
                        width="18" height="18" rx="5"/>
                    <path d="M12 7v10M7 12h10"/>
                </svg>

                Pharmacy

            </a>

            <?php
            $shopCustomer = Auth::check() && Auth::isCustomer();
            $shopCartCount = $shopCustomer ? (int) (new CartClass())->countItems(Auth::id()) : 0;
            $shopWishlistCount = $shopCustomer ? (int) (new WishlistClass())->countItems(Auth::id()) : 0;
            ?>
            <a class="catalogue-tab" href="<?= e(url($shopCustomer ? 'wishlist' : 'login')) ?>" style="display:inline-flex!important;visibility:visible!important;opacity:1!important;">View Wishlist (<span data-wishlist-count><?= $shopWishlistCount ?></span>)</a>
            <a class="catalogue-tab is-active" href="<?= e(url($shopCustomer ? 'cart' : 'login')) ?>" style="display:inline-flex!important;visibility:visible!important;opacity:1!important;">View Cart (<span data-cart-count><?= $shopCartCount ?></span>)</a>



        </nav>

    </div>


    <!-- =============================================
         PHARMACY INFORMATION
    ============================================== -->

    <?php if ($shopIsPharmacy): ?>

        <div class="container">

            <div class="catalogue-notice">

                <span class="catalogue-notice__icon">
                    +
                </span>

                <div>

                    <strong>
                        Your pet's wellbeing comes first.
                    </strong>

                    <p>
                        Certain pharmacy products require
                        professional approval or a valid
                        prescription. Check the individual
                        product page for its requirements.
                    </p>

                </div>

                <a href="<?= e(url('contact')) ?>">
                    Ask Our Team &#8599;
                </a>

            </div>

        </div>

    <?php endif; ?>


    <!-- =============================================
         MAIN CATALOGUE
    ============================================== -->

    <section class="catalogue-section">

        <div class="container">

        <form
        action="<?= e(BASE_URL . '/') ?>"
        method="GET"
        id="catalogue-filter-form"
        data-catalogue-filter-form>
        <input
            type="hidden"
            name="page"
            form="catalogue-filter-form"
            value="<?= e($shopRoute) ?>"
            >
        </form>


                <!-- =================================
                     SEARCH AND SORT TOOLBAR
                ================================== -->

                <div class="catalogue-toolbar">

                    <div class="catalogue-search">

                        <svg
                            viewBox="0 0 24 24"
                            width="21"
                            height="21"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            aria-hidden="true"
                        >
                            <circle cx="10.5"
                                cy="10.5" r="6.5"/>
                            <path d="m16 16 5 5"/>
                        </svg>

                        <input
                            type="search"
                            name="search"
                            form="catalogue-filter-form"
                            value="<?= e($shopSearch) ?>"
                            placeholder="Find something for your pet..."
                            aria-label="Search products"
                            maxlength="150"
                        >

                        <button
                            type="submit"
                            form="catalogue-filter-form"
                            class="catalogue-search__button"
                        >
                            Search
                        </button>

                    </div>


                    <div class="catalogue-sort">

                        <label for="catalogue-sort">
                            Sort by
                        </label>

                        <select
                            id="catalogue-sort"
                            name="sort"
                            form="catalogue-filter-form"
                            data-catalogue-sort
                        >

                            <?php foreach (
                                $shopSortOptions
                                as $value => $label
                            ): ?>

                                <option
                                    value="<?= e($value) ?>"
                                    <?= $shopSort === $value
                                        ? 'selected'
                                        : '' ?>
                                >

                                    <?= e($label) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>


                <!-- =================================
                     SIDEBAR AND RESULTS
                ================================== -->

                <div class="catalogue-layout">


                    <!-- =============================
                         FILTER SIDEBAR
                    ============================== -->

                    <aside class="catalogue-sidebar">

                        <details
                            class="catalogue-filter-panel"
                            open
                            data-catalogue-filters
                        >

                            <summary
                                class="catalogue-filter-heading"
                            >

                                <span>

                                    <svg
                                        viewBox="0 0 24 24"
                                        width="20"
                                        height="20"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.6"
                                        aria-hidden="true"
                                    >
                                        <path d="M4 6h16
                                            M4 12h16
                                            M4 18h16"/>
                                        <circle cx="8"
                                            cy="6" r="2"
                                            fill="white"/>
                                        <circle cx="15"
                                            cy="12" r="2"
                                            fill="white"/>
                                        <circle cx="10"
                                            cy="18" r="2"
                                            fill="white"/>
                                    </svg>

                                    Filters

                                </span>

                                <span
                                    class="catalogue-filter-chevron"
                                    aria-hidden="true"
                                >
                                    &#8964;
                                </span>

                            </summary>


                            <div class="catalogue-filter-body">

                                <fieldset
                                    class="catalogue-filter-group"
                                >

                                    <legend>Categories</legend>

                                    <label
                                        class="catalogue-radio"
                                    >

                                        <input
                                            type="radio"
                                            name="category_id"
                                            form="catalogue-filter-form"
                                            value=""
                                            <?= $shopCategory === ''
                                                ? 'checked'
                                                : '' ?>
                                        >

                                        <span>All products</span>

                                    </label>

                                    <?php foreach (
                                        $shopCategories
                                        as $category
                                    ): ?>

                                        <?php

                                        $categoryId = (int) (
                                            $category['id'] ?? 0
                                        );

                                        if ($categoryId < 1) {
                                            continue;
                                        }

                                        ?>

                                        <label
                                            class="catalogue-radio"
                                        >

                                            <input
                                                type="radio"
                                                name="category_id"
                                                form="catalogue-filter-form"
                                                value="<?= $categoryId ?>"
                                                <?= $shopCategory ===
                                                    (string) $categoryId
                                                    ? 'checked'
                                                    : '' ?>
                                            >

                                            <span>

                                                <?= e(
                                                    $category['name']
                                                    ?? 'Category'
                                                ) ?>

                                            </span>

                                        </label>

                                    <?php endforeach; ?>

                                </fieldset>


                                <fieldset
                                    class="catalogue-filter-group"
                                >

                                    <legend>
                                        Price range
                                    </legend>

                                    <div
                                        class="catalogue-price-inputs"
                                    >

                                        <label>

                                            <span>Minimum (GH&#8373;)</span>

                                            <input
                                                type="number"
                                                name="min_price"
                                                form="catalogue-filter-form"
                                                min="0"
                                                step="0.01"
                                                placeholder="0"
                                                value="<?= e(
                                                    $shopMinPrice
                                                ) ?>"
                                            >

                                        </label>

                                        <label>

                                            <span>Maximum (GH&#8373;)</span>

                                            <input
                                                type="number"
                                                name="max_price"
                                                form="catalogue-filter-form"
                                                min="0"
                                                step="0.01"
                                                placeholder="Any"
                                                value="<?= e(
                                                    $shopMaxPrice
                                                ) ?>"
                                            >

                                        </label>

                                    </div>

                                </fieldset>


                                <div
                                    class="catalogue-filter-actions"
                                >

                                    <button
                                        type="submit"
                                        form="catalogue-filter-form"
                                        class="btn home-pill"
                                    >

                                        Apply Filters

                                        <span
                                            class="home-pill__arrow"
                                        >
                                            &#8599;
                                        </span>

                                    </button>

                                    <a
                                        href="<?= e(url(
                                            $shopRoute
                                        )) ?>"
                                        class="catalogue-clear"
                                    >

                                        Clear All Filters

                                    </a>

                                </div>

                            </div>

                        </details>


                        <!-- Sidebar promotional panel -->

                        <div class="catalogue-sidebar-promo">

                            <span>NEED A LITTLE HELP?</span>

                            <h3>
                                Find the right essentials.
                            </h3>

                            <p>
                                Our team is here to help
                                you explore your options.
                            </p>

                            <a href="<?= e(url('contact')) ?>">

                                Ask Our Team &#8599;

                            </a>

                        </div>

                    </aside>


                    <!-- =============================
                         PRODUCT RESULTS
                    ============================== -->

                    <div class="catalogue-results">

                        <div class="catalogue-results__header">

                            <div>

                                <h2>

                                    <?= $shopIsPharmacy
                                        ? 'Healthcare essentials'
                                        : 'Explore our collection' ?>

                                </h2>

                                <p>

                                    <?= number_format(
                                        $shopTotalProducts
                                    ) ?>

                                    <?= $shopTotalProducts === 1
                                        ? 'product'
                                        : 'products' ?>

                                    found

                                </p>

                            </div>

                            <?php if ($shopHasFilters): ?>

                                <a
                                    href="<?= e(url(
                                        $shopRoute
                                    )) ?>"
                                    class="catalogue-clear"
                                >
                                    Reset filters
                                </a>

                            <?php endif; ?>

                        </div>


                        <!-- Active search -->

                        <?php if ($shopSearch !== ''): ?>

                            <div class="catalogue-search-result">

                                Search results for:

                                <strong>
                                    <?= e($shopSearch) ?>
                                </strong>

                            </div>

                        <?php endif; ?>


                        <!-- Product grid -->

                        <?php if (!empty($shopProducts)): ?>

                            <div
                                class="product-grid catalogue-product-grid"
                                data-catalogue-products
                            >

                                <?php foreach (
                                    $shopProducts as $product
                                ): ?>

                                    <?php

                                    if (!is_array($product)) {
                                        continue;
                                    }

                                    $expectedType =
                                        $shopIsPharmacy
                                            ? 'pharmacy'
                                            : 'regular';

                                    if (
                                        ($product['product_type']
                                            ?? '') !== $expectedType
                                    ) {
                                        continue;
                                    }

                                    if (
                                        ($product['status']
                                            ?? 'active') !== 'active'
                                    ) {
                                        continue;
                                    }

                                    ?>

                                    <?php require ROOT_PATH .
                                        '/views/components/product_card.php'; ?>

                                <?php endforeach; ?>

                            </div>

                        <?php else: ?>

                            <div class="catalogue-empty">

                                <span class="catalogue-empty__icon">

                                    <svg
                                        viewBox="0 0 24 24"
                                        width="45"
                                        height="45"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.3"
                                        aria-hidden="true"
                                    >
                                        <circle cx="10"
                                            cy="10" r="6"/>
                                        <path d="m15 15 6 6"/>
                                        <path d="M7 10h6"/>
                                    </svg>

                                </span>

                                <h3>No products found.</h3>

                                <p>

                                    <?= $shopHasFilters
                                        ? 'Try adjusting your search
                                           or clearing your filters.'
                                        : 'Our collection is being
                                           prepared. Check back soon.' ?>

                                </p>

                                <a
                                    href="<?= e(url(
                                        $shopRoute
                                    )) ?>"
                                    class="btn home-pill"
                                >

                                    <?= $shopHasFilters
                                        ? 'Clear Filters'
                                        : 'Refresh Catalogue' ?>

                                    <span
                                        class="home-pill__arrow"
                                    >
                                        &#8599;
                                    </span>

                                </a>

                            </div>

                        <?php endif; ?>


                        <!-- =========================
                             PAGINATION
                        ========================== -->

                        <?php if ($shopTotalPages > 1): ?>

                            <nav
                                class="catalogue-pagination"
                                aria-label="Product pages"
                            >

                                <?php if (
                                    $shopCurrentPage > 1
                                ): ?>

                                    <a
                                        href="<?= e($shopPageUrl(
                                            $shopCurrentPage - 1
                                        )) ?>"
                                        aria-label="Previous page"
                                    >
                                        &#8592;
                                    </a>

                                <?php endif; ?>


                                <?php

                                $startPage = max(
                                    1,
                                    $shopCurrentPage - 2
                                );

                                $endPage = min(
                                    $shopTotalPages,
                                    $shopCurrentPage + 2
                                );

                                ?>


                                <?php if ($startPage > 1): ?>

                                    <a href="<?= e(
                                        $shopPageUrl(1)
                                    ) ?>">
                                        1
                                    </a>

                                    <?php if ($startPage > 2): ?>

                                        <span>...</span>

                                    <?php endif; ?>

                                <?php endif; ?>


                                <?php for (
                                    $number = $startPage;
                                    $number <= $endPage;
                                    $number++
                                ): ?>

                                    <a
                                        href="<?= e(
                                            $shopPageUrl($number)
                                        ) ?>"
                                        class="<?= $number ===
                                            $shopCurrentPage
                                            ? 'is-active'
                                            : '' ?>"
                                        <?= $number ===
                                            $shopCurrentPage
                                            ? 'aria-current="page"'
                                            : '' ?>
                                    >

                                        <?= $number ?>

                                    </a>

                                <?php endfor; ?>


                                <?php if (
                                    $endPage < $shopTotalPages
                                ): ?>

                                    <?php if (
                                        $endPage <
                                        $shopTotalPages - 1
                                    ): ?>

                                        <span>...</span>

                                    <?php endif; ?>

                                    <a href="<?= e(
                                        $shopPageUrl(
                                            $shopTotalPages
                                        )
                                    ) ?>">

                                        <?= $shopTotalPages ?>

                                    </a>

                                <?php endif; ?>


                                <?php if (
                                    $shopCurrentPage <
                                    $shopTotalPages
                                ): ?>

                                    <a
                                        href="<?= e($shopPageUrl(
                                            $shopCurrentPage + 1
                                        )) ?>"
                                        aria-label="Next page"
                                    >
                                        &#8594;
                                    </a>

                                <?php endif; ?>

                            </nav>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>

    </section>

</div>
