<?php
/**
 * =========================================================
 * brandenpets
 * HOMEPAGE
 * =========================================================
 */


/* =========================================================
   01. PREPARE HOMEPAGE DATA
========================================================= */

$homeCategories = $categories ?? [];
$homeProducts = $featuredProducts ?? [];
$homeNewArrivals = $newArrivals ?? [];
$homeServices = $featuredServices ?? [];
$homePets = $featuredPets ?? [];
$homeTeam = $teamMembers ?? [];
$homeReviews = $featuredReviews ?? [];
$homeFaqs = $featuredFaqs ?? [];
$homeGallery = $featuredGallery ?? [];
$homeVideos = $petCareVideos ?? [];
$homeDeals = $holidayDeals ?? [];

$homeSettings = $settings ?? [];
$homeContent = $pageContent ?? [];

$homeBusinessName =
    $homeSettings['business_name']
    ?? 'brandenpets';


/* =========================================================
   02. HOMEPAGE HELPERS
========================================================= */

$homeImage = static function ($path, $fallback = '') {

    $fallbackUrl = asset(
        $fallback !== ''
            ? $fallback
            : 'images/placeholders/product-placeholder.svg'
    );

    if (!is_string($path)) {
        return $fallbackUrl;
    }

    $path = trim($path);

    if (
        $path === '' ||
        strpos($path, '..') !== false ||
        strpos($path, '\\') !== false ||
        strpos($path, '//') === 0 ||
        preg_match('/[\x00-\x1F\x7F]/', $path)
    ) {
        return $fallbackUrl;
    }

    if (filter_var($path, FILTER_VALIDATE_URL)) {

        $scheme = strtolower(
            parse_url($path, PHP_URL_SCHEME) ?? ''
        );

        return in_array(
            $scheme,
            ['http', 'https'],
            true
        ) ? $path : $fallbackUrl;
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


$homeExcerpt = static function ($value, $length = 150) {

    $value = trim(
        strip_tags((string) $value)
    );

    return mb_strlen($value) > $length
        ? mb_substr($value, 0, $length - 3) . '...'
        : $value;
};


$homeText = static function (
    $key,
    $default
) use ($homeContent) {

    $value = $homeContent[$key] ?? null;

    if (is_array($value)) {
        $value = $value['content']
            ?? $value['value']
            ?? null;
    }

    return is_string($value) &&
        trim($value) !== ''
        ? trim(strip_tags($value))
        : $default;
};


/* =========================================================
   03. REUSABLE SECTION HEADING
========================================================= */

$homeHeading = static function (
    $eyebrow,
    $title,
    $description = '',
    $linkText = '',
    $linkPage = ''
) {
?>

    <div class="home-section-heading">

        <div class="home-section-heading__copy">

            <span class="home-eyebrow">
                <span></span>
                <?= e($eyebrow) ?>
            </span>

            <h2 class="home-section-title">
                <?= e($title) ?>
            </h2>

            <?php if ($description !== ''): ?>

                <p class="home-section-description">
                    <?= e($description) ?>
                </p>

            <?php endif; ?>

        </div>

        <?php if (
            $linkText !== '' &&
            $linkPage !== ''
        ): ?>

            <a
                href="<?= e(url($linkPage)) ?>"
                class="home-text-link"
            >
                <?= e($linkText) ?>

                <span aria-hidden="true">
                    &#8599;
                </span>

            </a>

        <?php endif; ?>

    </div>

<?php
};

?>


<div class="homepage">

    <!-- =============================================
         01. SIGNATURE HERO
    ============================================== -->

    <?php require ROOT_PATH .
        '/views/components/hero_slider.php'; ?>


    <!-- =============================================
         02. BRAND TRUST STRIP
    ============================================== -->

    <section
        class="home-trust"
        aria-label="Our commitment"
    >

        <div class="container home-trust__grid">

            <?php

            $homeTrustItems = [

                [
                    'icon' => 'quality',
                    'title' => 'Quality Essentials',
                    'description' =>
                        'Thoughtfully selected for your pets.'
                ],

                [
                    'icon' => 'care',
                    'title' => 'Care With Heart',
                    'description' =>
                        'Your companion always comes first.'
                ],

                [
                    'icon' => 'support',
                    'title' => 'Here to Help',
                    'description' =>
                        'Support throughout your pet journey.'
                ],

                [
                    'icon' => 'community',
                    'title' => 'A Pet-Loving Community',
                    'description' =>
                        'Connecting people who love pets.'
                ]

            ];

            ?>

            <?php foreach ($homeTrustItems as $item): ?>

                <div class="home-trust__item">

                    <span class="home-trust__icon">

                        <svg
                            viewBox="0 0 24 24"
                            width="27"
                            height="27"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >

                            <?php switch ($item['icon']):

                                case 'quality': ?>

                                    <path d="M12 2 21 6v6
                                        c0 5-9 10-9 10
                                        S3 17 3 12V6Z"/>
                                    <path d="m8 12 3 3 5-6"/>

                                <?php break;

                                case 'care': ?>

                                    <path d="M20.8 4.6
                                        a5.5 5.5 0 0 0-7.8 0
                                        L12 5.7l-1.1-1.1
                                        a5.5 5.5 0 0 0-7.8 7.8
                                        L12 21l8.8-8.6
                                        a5.5 5.5 0 0 0 0-7.8Z"/>

                                <?php break;

                                case 'support': ?>

                                    <path d="M3 14v-3a9 9
                                        0 0 1 18 0v3"/>
                                    <rect x="3" y="12"
                                        width="4" height="7" rx="2"/>
                                    <rect x="17" y="12"
                                        width="4" height="7" rx="2"/>
                                    <path d="M19 19v1h-7"/>

                                <?php break;

                                default: ?>

                                    <circle cx="9" cy="7" r="3"/>
                                    <path d="M2 21v-3a7 7
                                        0 0 1 14 0v3"/>
                                    <path d="M17 4a3 3 0 0 1
                                        0 6M18 14a6 6 0 0 1 4 7"/>

                            <?php endswitch; ?>

                        </svg>

                    </span>

                    <div>

                        <h3><?= e($item['title']) ?></h3>

                        <p><?= e($item['description']) ?></p>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- =============================================
         03. OUR STORY
    ============================================== -->

    <section
        id="our-story"
        class="home-section home-story"
    >

        <div class="container home-story__grid">

            <div
                class="home-story__visual"
                data-reveal="left"
            >

                <img
                    src="<?= e(asset(
                        'images/home/our-story.jpg'
                    )) ?>"
                    alt="A pet owner spending time with her dog"
                    width="900"
                    height="1000"
                    loading="lazy"
                    data-fallback="<?= e($homeImage('')) ?>"
                >

                <div class="home-story__floating">

                    <span>Made for paws.</span>

                    <strong>
                        Built with love.
                    </strong>

                </div>

            </div>


            <div
                class="home-story__content"
                data-reveal="right"
            >

                <span class="home-eyebrow">
                    <span></span>
                    GET TO KNOW US
                </span>

                <h2 class="home-display-title">

                    <?= e($homeText(
                        'home_story_title',
                        'More than a pet shop.'
                    )) ?>

                    <em>We care.</em>

                </h2>

                <p>

                    <?= e($homeText(
                        'home_story_description',
                        'At brandenpets, we believe pets are family.
                        From everyday essentials to personalised
                        care, we are creating a welcoming space
                        where pets and their people can thrive.'
                    )) ?>

                </p>

                <div class="home-story__values">

                    <span>&#10003; Pet-first approach</span>

                    <span>&#10003; Thoughtful essentials</span>

                    <span>&#10003; Personalised attention</span>

                    <span>&#10003; Community-centred care</span>

                </div>

                <a
                    href="<?= e(url('about')) ?>"
                    class="btn home-pill"
                >

                    Discover Our Story

                    <span class="home-pill__arrow">
                        &#8599;
                    </span>

                </a>

            </div>

        </div>

    </section>


    <!-- =============================================
         04. SHOP BY CATEGORY
    ============================================== -->

    <?php if (!empty($homeCategories)): ?>

        <section class="home-section home-categories">

            <div class="container">

                <?php $homeHeading(
                    'EXPLORE THE SHOP',
                    'Everything your pet needs.',
                    'Discover essentials for every stage of
                    your companion’s life.',
                    'Explore All Products',
                    'shop'
                ); ?>

                <div class="home-category-grid">

                    <?php foreach (
                        array_slice($homeCategories, 0, 6)
                        as $category
                    ): ?>

                        <?php

                        $categoryId =
                            (int) ($category['id'] ?? 0);

                        if ($categoryId < 1) {
                            continue;
                        }

                        $categoryName =
                            $category['name'] ?? 'Pet Essentials';

                        ?>

                        <a
                            href="<?= e(url('shop', [
                                'category' => $categoryId
                            ])) ?>"
                            class="home-category-card"
                            data-reveal
                        >

                            <div class="home-category-card__image">

                                <img
                                    src="<?= e($homeImage(
                                        $category['image'] ?? ''
                                    )) ?>"
                                    alt="<?= e($categoryName) ?>"
                                    width="400"
                                    height="400"
                                    loading="lazy"
                                    data-fallback="<?= e(
                                        $homeImage('')
                                    ) ?>"
                                >

                            </div>

                            <div class="home-category-card__body">

                                <h3>
                                    <?= e($categoryName) ?>
                                </h3>

                                <span aria-hidden="true">
                                    &#8599;
                                </span>

                            </div>

                        </a>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =============================================
         05. FEATURED PRODUCTS
    ============================================== -->

    <section class="home-section home-featured-products">

        <div class="container">

            <?php $homeHeading(
                'HANDPICKED FOR YOUR PET',
                'The little things they love.',
                'Explore our featured pet essentials.',
                'Shop All Products',
                'shop'
            ); ?>

            <?php if (!empty($homeProducts)): ?>

                <div class="product-grid">

                    <?php foreach (
                        array_slice($homeProducts, 0, 8)
                        as $product
                    ): ?>

                        <?php require ROOT_PATH .
                            '/views/components/product_card.php'; ?>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="home-empty-state">

                    <span class="home-empty-state__icon">
                        &#9825;
                    </span>

                    <h3>Something lovely is coming.</h3>

                    <p>
                        We are preparing our collection
                        of pet essentials.
                    </p>

                    <a
                        href="<?= e(url('shop')) ?>"
                        class="btn home-pill"
                    >
                        Explore the Shop

                        <span class="home-pill__arrow">
                            &#8599;
                        </span>
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- =============================================
         06. HOLIDAY DEALS
    ============================================== -->

    <?php if (
        !empty($homeDeals) &&
        (int) (
            $homeSettings['holiday_deals_enabled'] ?? 0
        ) === 1
    ): ?>

        <section class="home-section home-holiday">

            <div class="container">

                <div class="home-holiday__banner">

                    <div class="home-holiday__content">

                        <span class="home-eyebrow">
                            <span></span>
                            SEASONAL SPECIALS
                        </span>

                        <h2>
                            Little treats.
                            <em>Lovely deals.</em>
                        </h2>

                        <p>
                            Discover our available seasonal
                            offers and special promotions.
                        </p>

                        <a
                            href="<?= e(url('holiday_deals')) ?>"
                            class="btn home-pill home-pill--white"
                        >
                            Explore Holiday Deals

                            <span class="home-pill__arrow">
                                &#8599;
                            </span>
                        </a>

                    </div>

                    <div class="home-holiday__visual">

                        <img
                            src="<?= e(asset(
                                'images/home/holiday.jpg'
                            )) ?>"
                            alt="Pet-themed seasonal gifts"
                            loading="lazy"
                            data-fallback="<?= e(
                                $homeImage('')
                            ) ?>"
                        >

                    </div>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =============================================
         07. OUR SERVICES
    ============================================== -->

    <section
        id="our-services"
        class="home-section home-services"
    >

        <div class="container">

            <?php $homeHeading(
                'CARE BEYOND THE BASICS',
                'Happy paws start here.',
                'Discover services designed around the
                comfort and wellbeing of your pet.',
                'View All Services',
                'services'
            ); ?>

            <?php if (!empty($homeServices)): ?>

                <div class="service-grid">

                    <?php foreach (
                        array_slice($homeServices, 0, 6)
                        as $service
                    ): ?>

                        <?php require ROOT_PATH .
                            '/views/components/service_card.php'; ?>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="home-empty-state">

                    <h3>Let us care for your companion.</h3>

                    <p>
                        Contact our team for information
                        about available pet care services.
                    </p>

                    <a
                        href="<?= e(url('contact')) ?>"
                        class="btn home-pill"
                    >
                        Contact Our Team

                        <span class="home-pill__arrow">
                            &#8599;
                        </span>
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- =============================================
         08. WHY CHOOSE brandenpets
    ============================================== -->

    <section class="home-section home-why">

        <div class="container home-why__grid">

            <div class="home-why__content" data-reveal="left">

                <span class="home-eyebrow">
                    <span></span>
                    THE brandenpets DIFFERENCE
                </span>

                <h2 class="home-display-title">

                    Because they deserve

                    <em>a little more love.</em>

                </h2>

                <p>
                    We bring pet essentials, care services
                    and a supportive community together
                    in one convenient experience.
                </p>

                <?php

                $homeReasons = [

                    [
                        'title' => 'Everything in one place',
                        'text' => 'Shop, discover services and
                            explore pet care resources.'
                    ],

                    [
                        'title' => 'Care that feels personal',
                        'text' => 'Find products and services
                            suited to your companion’s needs.'
                    ],

                    [
                        'title' => 'Convenience at every step',
                        'text' => 'Manage orders, appointments
                            and pet profiles from your account.'
                    ],

                    [
                        'title' => 'A community that understands',
                        'text' => 'Connect with people who share
                            your love for animals.'
                    ]

                ];

                ?>

                <div class="home-why__reasons">

                    <?php foreach (
                        $homeReasons as $index => $reason
                    ): ?>

                        <div class="home-why__reason">

                            <span class="home-why__number">

                                <?= str_pad(
                                    $index + 1,
                                    2,
                                    '0',
                                    STR_PAD_LEFT
                                ) ?>

                            </span>

                            <div>

                                <h3>
                                    <?= e($reason['title']) ?>
                                </h3>

                                <p>
                                    <?= e($reason['text']) ?>
                                </p>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>


            <div class="home-why__visual" data-reveal="right">

                <img
                    src="<?= e(asset(
                        'images/home/affection.png'
                    )) ?>"
                    alt="A happy dog receiving affectionate care"
                    width="900"
                    height="1100"
                    loading="lazy"
                    data-fallback="<?= e($homeImage('')) ?>"
                >

                <div class="home-why__stamp">

                    <span>CARE</span>
                    <strong>&#9825;</strong>
                    <span>COMFORT</span>

                </div>

            </div>

        </div>

    </section>


    <!-- =============================================
         09. FEATURED PETS
    ============================================== -->

    <section class="home-section home-pets">

        <div class="container">

            <?php $homeHeading(
                'MEET YOUR NEW COMPANION',
                'Love comes on four paws.',
                'Discover our pet listings and enquire
                about welcoming a new companion.',
                'Meet All Our Pets',
                'pets'
            ); ?>

            <?php if (!empty($homePets)): ?>

                <div class="pet-grid">

                    <?php foreach (
                        array_slice($homePets, 0, 4)
                        as $pet
                    ): ?>

                        <?php require ROOT_PATH .
                            '/views/components/pet_card.php'; ?>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="home-empty-state">

                    <h3>New companions coming soon.</h3>

                    <p>
                        Explore our Pets page for
                        current listing availability.
                    </p>

                    <a
                        href="<?= e(url('pets')) ?>"
                        class="btn home-pill"
                    >
                        Explore Pets

                        <span class="home-pill__arrow">
                            &#8599;
                        </span>
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- =============================================
         10. NEW ARRIVALS
    ============================================== -->

    <?php if (!empty($homeNewArrivals)): ?>

        <section class="home-section home-new-arrivals">

            <div class="container">

                <?php $homeHeading(
                    'FRESH FINDS',
                    'New things to wag about.',
                    'Discover the latest additions
                    to our collection.',
                    'Explore the Shop',
                    'shop'
                ); ?>

                <div class="product-grid">

                    <?php foreach (
                        array_slice($homeNewArrivals, 0, 4)
                        as $product
                    ): ?>

                        <?php require ROOT_PATH .
                            '/views/components/product_card.php'; ?>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =============================================
         11. TRAINING AND PHARMACY
    ============================================== -->

    <section class="home-section home-specialties">

        <div class="container home-specialties__grid">

            <article
                class="home-specialty-card"
                data-reveal="left"
            >

                <img
                    src="<?= e(asset(
                        'images/home/training.jpg'
                    )) ?>"
                    alt="Dog participating in a training session"
                    loading="lazy"
                    data-fallback="<?= e($homeImage('')) ?>"
                >

                <div class="home-specialty-card__content">

                    <span>LEARN. GROW. CONNECT.</span>

                    <h2>
                        Better behaviour.
                        Stronger bonds.
                    </h2>

                    <p>
                        Explore training opportunities
                        for you and your companion.
                    </p>

                    <a
                        href="<?= e(url('training')) ?>"
                        class="btn home-pill home-pill--white"
                    >
                        Explore Training

                        <span class="home-pill__arrow">
                            &#8599;
                        </span>
                    </a>

                </div>

            </article>


            <article
                class="home-specialty-card"
                data-reveal="right"
            >

                <img
                    src="<?= e(asset(
                        'images/home/pharmacy.jpg'
                    )) ?>"
                    alt="Pet healthcare essentials"
                    loading="lazy"
                    data-fallback="<?= e($homeImage('')) ?>"
                >

                <div class="home-specialty-card__content">

                    <span>WELLNESS MATTERS</span>

                    <h2>
                        A healthier,
                        happier companion.
                    </h2>

                    <p>
                        Explore pet healthcare essentials
                        and pharmacy products.
                    </p>

                    <a
                        href="<?= e(url('pharmacy')) ?>"
                        class="btn home-pill home-pill--white"
                    >
                        Visit Pharmacy

                        <span class="home-pill__arrow">
                            &#8599;
                        </span>
                    </a>

                </div>

            </article>

        </div>

    </section>


    <!-- =============================================
         12. PET CARE RESOURCES
    ============================================== -->

    <?php if (!empty($homeVideos)): ?>

        <section class="home-section home-resources">

            <div class="container">

                <?php $homeHeading(
                    'THE PET PARENT GUIDE',
                    'A little knowledge goes a long way.',
                    'Explore helpful pet care tips
                    and educational resources.',
                    'Explore Training',
                    'training'
                ); ?>

                <div class="home-resource-grid">

                    <?php foreach (
                        array_slice($homeVideos, 0, 4)
                        as $tip
                    ): ?>

                        <?php

                        $tipId = (int) ($tip['id'] ?? 0);

                        if ($tipId < 1) {
                            continue;
                        }

                        ?>

                        <article class="home-resource-card">

                            <a href="<?= e(url(
                                'pet_care_tip',
                                ['id' => $tipId]
                            )) ?>">

                                <div class="home-resource-card__media">

                                    <img
                                        src="<?= e($homeImage(
                                            $tip['thumbnail']
                                            ?? $tip['image']
                                            ?? ''
                                        )) ?>"
                                        alt=""
                                        loading="lazy"
                                        data-fallback="<?= e(
                                            $homeImage('')
                                        ) ?>"
                                    >

                                    <span class="home-resource-card__play">
                                        &#9654;
                                    </span>

                                </div>

                                <div class="home-resource-card__body">

                                    <span>PET CARE GUIDE</span>

                                    <h3>
                                        <?= e(
                                            $tip['title']
                                            ?? 'Pet Care Tips'
                                        ) ?>
                                    </h3>

                                    <p>
                                        <?= e($homeExcerpt(
                                            $tip['short_description'] ?? $tip['description'] ?? '',
                                            100
                                        )) ?>
                                    </p>

                                    <strong>
                                        Explore Resource &#8599;
                                    </strong>

                                </div>

                            </a>

                        </article>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =============================================
         13. MEET OUR TEAM
    ============================================== -->

    <?php if (!empty($homeTeam)): ?>

        <section class="home-section home-team">

            <div class="container">

                <?php $homeHeading(
                    'THE PEOPLE BEHIND THE PAWS',
                    'Meet the humans who care.',
                    'Get to know the people behind
                    the brandenpets experience.',
                    'Meet Our Team',
                    'team'
                ); ?>

                <div class="home-team-grid">

                    <?php foreach (
                        array_slice($homeTeam, 0, 4)
                        as $member
                    ): ?>

                        <article
                            class="home-team-card"
                            data-reveal
                        >

                            <div class="home-team-card__image">

                                <img
                                    src="<?= e($homeImage(
                                        $member['image']
                                        ?? $member['photo']
                                        ?? $member['profile_image']
                                        ?? ''
                                    )) ?>"
                                    alt="<?= e(
                                        $member['full_name'] ?? $member['name'] ?? 'Team member'
                                    ) ?>"
                                    loading="lazy"
                                    data-fallback="<?= e(
                                        $homeImage('')
                                    ) ?>"
                                >

                            </div>

                            <h3>
                                <?= e(
                                    $member['full_name'] ?? $member['name'] ?? 'Team Member'
                                ) ?>
                            </h3>

                            <p>
                                <?= e(
                                    $member['job_title'] ?? $member['position']
                                    ?? $member['role']
                                    ?? ''
                                ) ?>
                            </p>

                        </article>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =============================================
         14. CUSTOMER REVIEWS
    ============================================== -->

    <section class="home-section home-reviews">

        <div class="container">

            <?php $homeHeading(
                'LOVE FROM OUR COMMUNITY',
                'Happy pets. Happy people.',
                'Hear from the people who share
                their pet journey with us.',
                'Read All Reviews',
                'reviews'
            ); ?>

            <?php if (!empty($homeReviews)): ?>

                <div
                    class="review-grid review-grid--scroll"
                    tabindex="0"
                    aria-label="Customer testimonials"
                >

                    <?php foreach (
                        array_slice($homeReviews, 0, 6)
                        as $review
                    ): ?>

                        <?php require ROOT_PATH .
                            '/views/components/review_card.php'; ?>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="home-empty-state">

                    <h3>Every experience matters.</h3>

                    <p>
                        Be among the first to share your
                        brandenpets experience.
                    </p>

                    <a
                        href="<?= e(url('reviews')) ?>"
                        class="btn home-pill"
                    >
                        Visit Our Reviews

                        <span class="home-pill__arrow">
                            &#8599;
                        </span>
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- =============================================
         15. COMMUNITY AND GALLERY
    ============================================== -->

    <section class="home-section home-community">

        <div class="container">

            <?php $homeHeading(
                'LIFE WITH brandenpets',
                'Little moments. Big memories.',
                'A space for pet lovers, shared experiences
                and unforgettable moments.',
                'Explore Our Gallery',
                'gallery'
            ); ?>

            <?php if (!empty($homeGallery)): ?>

                <div class="home-gallery-grid">

                    <?php foreach (
                        array_slice($homeGallery, 0, 6)
                        as $galleryItem
                    ): ?>

                        <a
                            href="<?= e(url('gallery')) ?>"
                            class="home-gallery-item"
                        >

                            <img
                                src="<?= e($homeImage(
                                    $galleryItem['thumbnail']
                                    ?? $galleryItem['image']
                                    ?? $galleryItem['media_path'] ?? $galleryItem['image_path']
                                    ?? ''
                                )) ?>"
                                alt="<?= e(
                                    $galleryItem['title']
                                    ?? 'brandenpets gallery'
                                ) ?>"
                                loading="lazy"
                                data-fallback="<?= e(
                                    $homeImage('')
                                ) ?>"
                            >

                            <span class="home-gallery-item__overlay">
                                &#8599;
                            </span>

                        </a>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <div class="home-community__banner">

                <div>

                    <span class="home-eyebrow">
                        <span></span>
                        BETTER TOGETHER
                    </span>

                    <h3>
                        Find your kind of people.
                    </h3>

                    <p>
                        Join a community that celebrates
                        the joy of life with pets.
                    </p>

                </div>

                <a
                    href="<?= e(url('community')) ?>"
                    class="btn home-pill"
                >
                    Join Our Community

                    <span class="home-pill__arrow">
                        &#8599;
                    </span>
                </a>

            </div>

        </div>

    </section>


    <!-- =============================================
         16. FREQUENTLY ASKED QUESTIONS
    ============================================== -->

    <section class="home-section home-faq">

        <div class="container home-faq__grid">

            <div class="home-faq__intro">

                <span class="home-eyebrow">
                    <span></span>
                    WE ARE HERE TO HELP
                </span>

                <h2 class="home-display-title">

                    Curious?

                    <em>Ask away.</em>

                </h2>

                <p>
                    Find answers to common questions
                    about shopping, appointments
                    and pet care.
                </p>

                <a
                    href="<?= e(url('faq')) ?>"
                    class="btn home-pill"
                >
                    View All FAQs

                    <span class="home-pill__arrow">
                        &#8599;
                    </span>
                </a>

                <a
                    href="<?= e(url('contact')) ?>"
                    class="home-text-link"
                >
                    Still have a question? &#8599;
                </a>

            </div>


            <div class="home-faq__questions">

                <?php if (!empty($homeFaqs)): ?>

                    <div class="accordion">

                        <?php foreach (
                            array_slice($homeFaqs, 0, 4)
                            as $index => $faq
                        ): ?>

                            <?php

                            $faqId =
                                'home-faq-' . ($index + 1);

                            ?>

                            <div class="accordion__item">

                                <button
                                    type="button"
                                    class="accordion__trigger"
                                    data-accordion-toggle
                                    aria-expanded="false"
                                    aria-controls="<?= e($faqId) ?>"
                                >

                                    <span>
                                        <?= e(
                                            $faq['question'] ?? ''
                                        ) ?>
                                    </span>

                                    <span
                                        class="home-faq__plus"
                                        aria-hidden="true"
                                    >
                                        +
                                    </span>

                                </button>

                                <div
                                    id="<?= e($faqId) ?>"
                                    class="accordion__content"
                                    hidden
                                >

                                    <p>

                                        <?= nl2br(e(
                                            $faq['answer'] ?? ''
                                        )) ?>

                                    </p>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="home-empty-state">

                        <h3>Need a little help?</h3>

                        <p>
                            Visit our Help Centre or
                            contact our team directly.
                        </p>

                        <a
                            href="<?= e(url('help_centre')) ?>"
                            class="home-text-link"
                        >
                            Visit Help Centre &#8599;
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <!-- =============================================
         17. APPOINTMENT CALL TO ACTION
    ============================================== -->

    <section class="home-section home-appointment">

        <div class="container">

            <div class="home-appointment__banner">

                <div class="home-appointment__content">

                    <span class="home-eyebrow">
                        <span></span>
                        A LITTLE EXTRA CARE
                    </span>

                    <h2>

                        Their happiness.

                        <em>Our favourite thing.</em>

                    </h2>

                    <p>
                        Give your companion the attention
                        they deserve. Explore our services
                        and find the right care for your pet.
                    </p>

                    <div class="home-appointment__actions">

                        <a
                            href="<?= e(url('services')) ?>"
                            class="btn home-pill home-pill--white"
                        >
                            Book an Appointment

                            <span class="home-pill__arrow">
                                &#8599;
                            </span>
                        </a>

                        <a
                            href="<?= e(url('contact')) ?>"
                            class="home-appointment__contact"
                        >
                            Talk to Our Team &#8599;
                        </a>

                    </div>

                </div>


                <div class="home-appointment__image">

                    <img
                        src="<?= e(asset(
                            'images/home/appointments.webp'
                        )) ?>"
                        alt="A happy pet enjoying affectionate care"
                        loading="lazy"
                        data-fallback="<?= e($homeImage('')) ?>"
                    >

                </div>

            </div>

        </div>

    </section>

</div>
