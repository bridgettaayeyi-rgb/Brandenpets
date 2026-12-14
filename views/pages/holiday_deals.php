<?php

$campaigns = $campaigns ?? [];
$dealProducts = $dealProducts ?? [];
$selectedPromotion = $selectedPromotion ?? null;

$holidayDealsEnabled = (bool) ($holidayDealsEnabled ?? false);

$isDetails = is_array($selectedPromotion);

$shopRoute = $shopRoute ?? url('shop');
$cartRoute = $cartRoute ?? url('cart');

$placeholder = asset('images/placeholders/product-placeholder.svg');

$banner = asset('images/information/holiday-banner.jpg');

// Format monetary values.
$money = static function ($amount) {
    return 'GH₵ ' . number_format((float) $amount, 2);
};

// Format promotion dates.
$formatDate = static function ($value) {
    $timestamp = strtotime((string) $value);

    return $timestamp !== false
        ? date('j M Y, g:i A', $timestamp)
        : 'Not specified';
};

// Resolve trusted local campaign images.
$resolveImage = static function ($path) use ($placeholder) {

    $path = trim((string) $path);

    if ($path === '') {
        return $placeholder;
    }

    if (
        strpos($path, '..') !== false ||
        strpos($path, '\\') !== false ||
        !preg_match(
            '~^[a-zA-Z0-9_./-]+\.(jpg|jpeg|png|webp|gif)$~i',
            $path
        )
    ) {
        return $placeholder;
    }

    $path = ltrim($path, '/');

    if (strpos($path, 'assets/') === 0) {
        return BASE_URL . '/' . $path;
    }

    if (strpos($path, 'uploads/') === 0) {
        return BASE_URL . '/' . $path;
    }

    if (strpos($path, 'images/') === 0) {
        return asset($path);
    }

    return $placeholder;
};

// Generate discount labels.
$discountLabel = static function ($promotion) use ($money) {

    $value = (float) ($promotion['discount_value'] ?? 0);

    if (($promotion['discount_type'] ?? '') === 'percentage') {

        $percentage = rtrim(
            rtrim(number_format($value, 2, '.', ''), '0'),
            '.'
        );

        return 'Up to ' . $percentage . '% OFF';
    }

    return 'Up to ' . $money($value) . ' OFF';
};

$heroTitle = $isDetails
    ? $selectedPromotion['title']
    : 'Little treats. Big savings.';

$heroDescription = $isDetails
    ? ($selectedPromotion['description'] ?? '')
    : 'Celebrate special moments with seasonal offers on products your pets will love.';

?>

<main class="holiday-page" data-holiday-page>

    <!-- ==========================================
         01. HERO BANNER
    =========================================== -->

    <section class="holiday-hero">

        <img
            class="holiday-hero__image"
            src="<?= e($banner) ?>"
            alt=""
            data-fallback="<?= e($placeholder) ?>"
            fetchpriority="high"
        >

        <div class="holiday-hero__overlay"></div>

        <div class="container holiday-hero__content">

            <nav
                class="breadcrumbs"
                aria-label="Breadcrumb"
            >
                <a href="<?= e(url('home')) ?>">
                    Home
                </a>

                <span aria-hidden="true">/</span>

                <?php if ($isDetails): ?>

                    <a href="<?= e(url('holiday_deals')) ?>">
                        Holiday Deals
                    </a>

                    <span aria-hidden="true">/</span>

                    <span aria-current="page">
                        <?= e($selectedPromotion['title']) ?>
                    </span>

                <?php else: ?>

                    <span aria-current="page">
                        Holiday Deals
                    </span>

                <?php endif; ?>

            </nav>

            <span class="information-eyebrow">
                Something special for every pet
            </span>

            <h1><?= e($heroTitle) ?></h1>

            <p><?= e($heroDescription) ?></p>

            <div class="holiday-hero__actions">

                <?php if (!empty($campaigns)): ?>

                    <a
                        href="#holiday-offers"
                        class="btn btn-primary"
                    >
                        Explore Offers
                    </a>

                <?php endif; ?>

                <a
                    href="<?= e($shopRoute) ?>"
                    class="btn btn-outline"
                >
                    Browse Shop
                </a>

            </div>

        </div>

    </section>


    <!-- ==========================================
         02. CAMPAIGN SUMMARY
    =========================================== -->

    <?php if (!empty($campaigns)): ?>

        <section class="container holiday-summary">

            <div class="holiday-summary__item">

                <strong><?= count($campaigns) ?></strong>

                <span>
                    <?= count($campaigns) === 1
                        ? 'Active offer'
                        : 'Active offers' ?>
                </span>

            </div>

            <div class="holiday-summary__item">

                <strong><?= count($dealProducts) ?></strong>

                <span>Featured offer products</span>

            </div>

            <div class="holiday-summary__item">

                <strong>Limited time</strong>

                <span>Subject to offer conditions</span>

            </div>

        </section>

    <?php endif; ?>


    <!-- ==========================================
         03. ACTIVE PROMOTIONS
    =========================================== -->

    <section
        class="container holiday-offers"
        id="holiday-offers"
    >

        <div class="information-section-heading">

            <div>

                <span class="information-eyebrow">
                    Seasonal collections
                </span>

                <h2>
                    <?= $isDetails
                        ? 'Offer details'
                        : 'Discover our latest offers' ?>
                </h2>

                <p>
                    Explore available campaigns and their
                    individual terms.
                </p>

            </div>

            <?php if ($isDetails): ?>

                <a
                    href="<?= e(url('holiday_deals')) ?>"
                    class="information-text-link"
                >
                    View all holiday deals &rarr;
                </a>

            <?php endif; ?>

        </div>

        <?php if (empty($campaigns)): ?>

            <div class="holiday-empty">

                <span
                    class="holiday-empty__icon"
                    aria-hidden="true"
                >
                    &#127873;
                </span>

                <h3>
                    <?= $holidayDealsEnabled
                        ? 'New offers are coming soon'
                        : 'Our seasonal offers are currently unavailable' ?>
                </h3>

                <p>
                    In the meantime, explore our collection
                    of pet essentials, accessories and more.
                </p>

                <a
                    href="<?= e($shopRoute) ?>"
                    class="btn btn-primary"
                >
                    Continue Shopping
                </a>

            </div>

        <?php else: ?>

            <div class="holiday-campaign-grid">

                <?php foreach ($campaigns as $campaign): ?>

                    <article class="holiday-campaign-card">

                        <div class="holiday-campaign-card__media">

                            <img
                                src="<?= e($resolveImage(
                                    $campaign['banner_image'] ?? ''
                                )) ?>"
                                alt="<?= e($campaign['title']) ?>"
                                loading="lazy"
                                data-fallback="<?= e($placeholder) ?>"
                            >

                            <span class="holiday-discount">
                                <?= e($discountLabel($campaign)) ?>
                            </span>

                        </div>

                        <div class="holiday-campaign-card__body">

                            <span class="information-eyebrow">

                                <?= ($campaign['promotion_type'] ?? '') === 'holiday_deal'
                                    ? 'Holiday offer'
                                    : 'Special promotion' ?>

                            </span>

                            <h3>
                                <?= e($campaign['title']) ?>
                            </h3>

                            <?php if (!empty($campaign['description'])): ?>

                                <p>
                                    <?= nl2br(e($campaign['description'])) ?>
                                </p>

                            <?php endif; ?>

                            <dl class="holiday-conditions">

                                <div>

                                    <dt>Valid until</dt>

                                    <dd>
                                        <?= e($formatDate(
                                            $campaign['ends_at'] ?? ''
                                        )) ?>
                                    </dd>

                                </div>

                                <?php if (
                                    (float) ($campaign['minimum_order'] ?? 0) > 0
                                ): ?>

                                    <div>

                                        <dt>Minimum order</dt>

                                        <dd>
                                            <?= e($money(
                                                $campaign['minimum_order']
                                            )) ?>
                                        </dd>

                                    </div>

                                <?php endif; ?>

                                <?php if (
                                    isset($campaign['maximum_discount'])
                                ): ?>

                                    <div>

                                        <dt>Maximum saving</dt>

                                        <dd>
                                            <?= e($money(
                                                $campaign['maximum_discount']
                                            )) ?>
                                        </dd>

                                    </div>

                                <?php endif; ?>

                                <?php if (
                                    isset($campaign['per_user_limit'])
                                ): ?>

                                    <div>

                                        <dt>Uses per customer</dt>

                                        <dd>
                                            <?= (int) $campaign['per_user_limit'] ?>
                                        </dd>

                                    </div>

                                <?php endif; ?>

                                <div>

                                    <dt>Product selection</dt>

                                    <dd>

                                        <?php if (
                                            !empty($campaign['products'])
                                        ): ?>

                                            <?= count($campaign['products']) ?>
                                            listed products

                                        <?php else: ?>

                                            See offer conditions

                                        <?php endif; ?>

                                    </dd>

                                </div>

                            </dl>

                            <div class="holiday-campaign-card__actions">

                                <?php if (!$isDetails): ?>

                                    <a
                                        href="<?= e(
                                            $campaign['details_url']
                                            ?? url(
                                                'promotion_details',
                                                ['id' => (int) $campaign['id']]
                                            )
                                        ) ?>"
                                        class="btn btn-primary"
                                    >
                                        View Offer
                                    </a>

                                <?php elseif (!empty($dealProducts)): ?>

                                    <a
                                        href="#holiday-products"
                                        class="btn btn-primary"
                                    >
                                        Explore Products
                                    </a>

                                <?php endif; ?>

                                <a
                                    href="<?= e($shopRoute) ?>"
                                    class="btn btn-outline"
                                >
                                    Browse Shop
                                </a>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>


    <!-- ==========================================
         04. PROMOTION PRODUCTS
    =========================================== -->

    <?php if (!empty($dealProducts)): ?>

        <section
            class="container holiday-products"
            id="holiday-products"
        >

            <div class="information-section-heading">

                <div>

                    <span class="information-eyebrow">
                        Selected for your pets
                    </span>

                    <h2>Explore offer products</h2>

                    <p>
                        Discover products associated with
                        the available promotions.
                    </p>

                </div>

                <a
                    href="<?= e($shopRoute) ?>"
                    class="information-text-link"
                >
                    Browse all products &rarr;
                </a>

            </div>

            <div class="responsive-grid grid-4">

                <?php foreach ($dealProducts as $product): ?>

                    <?php
                    require ROOT_PATH .
                        '/views/components/product_card.php';
                    ?>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>


    <!-- ==========================================
         05. OFFER CONDITIONS
    =========================================== -->

    <section class="holiday-terms">

        <div class="container">

            <div class="information-section-heading">

                <div>

                    <span class="information-eyebrow">
                        Shop with confidence
                    </span>

                    <h2>Good to know</h2>

                </div>

            </div>

            <div class="holiday-terms-grid">

                <article>

                    <span>01</span>

                    <h3>Limited-time offers</h3>

                    <p>
                        Promotions are available within their
                        specified dates and redemption limits.
                    </p>

                </article>

                <article>

                    <span>02</span>

                    <h3>Eligible purchases</h3>

                    <p>
                        Minimum order requirements, product
                        eligibility and discount limits may apply.
                    </p>

                </article>

                <article>

                    <span>03</span>

                    <h3>Pharmacy exclusions</h3>

                    <p>
                        Pharmacy products are excluded from
                        promotional discounts.
                    </p>

                </article>

            </div>

        </div>

    </section>


    <!-- ==========================================
         06. FINAL CALL TO ACTION
    =========================================== -->

    <section class="container holiday-final-section">

        <div class="holiday-final-cta">

            <div>

                <span class="information-eyebrow">
                    More reasons to spoil them
                </span>

                <h2>Find something your pet will love.</h2>

                <p>
                    Explore our range of everyday essentials,
                    toys, accessories and pet care products.
                </p>

            </div>

            <div class="holiday-final-cta__actions">

                <a
                    href="<?= e($shopRoute) ?>"
                    class="btn btn-primary"
                >
                    Shop Now
                </a>

                <a
                    href="<?= e(url('contact')) ?>"
                    class="btn btn-outline"
                >
                    Ask Our Team
                </a>

            </div>

        </div>

    </section>

</main>