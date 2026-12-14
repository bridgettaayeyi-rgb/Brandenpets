<?php

/**
 * brandenpets
 * Global responsive website footer
 */

$footerSettings = isset($settings) && is_array($settings)
    ? $settings
    : (new ContentClass())->getPublicSettings();

$footerBusinessName = $footerSettings['business_name']
    ?? APP_NAME;

$footerSlogan = $footerSettings['business_slogan']
    ?? 'Care. Comfort. Companionship.';

$footerPhone = trim(
    (string) ($footerSettings['contact_phone'] ?? '')
);

$footerEmail = trim(
    (string) ($footerSettings['contact_email'] ?? '')
);

$footerAddress = trim(
    (string) ($footerSettings['business_address'] ?? '')
);

$footerHours = trim(
    (string) ($footerSettings['business_hours'] ?? '')
);

$footerWhatsApp = preg_replace(
    '/[^0-9]/',
    '',
    (string) ($footerSettings['whatsapp_number'] ?? '')
);

$footerPhoneLink = preg_replace(
    '/[^0-9+]/',
    '',
    $footerPhone
);

$footerLoggedIn = Auth::check();

$footerIsStaff = $footerLoggedIn
    && Auth::isStaff();

$footerAccountPage = $footerLoggedIn
    ? ($footerIsStaff ? 'admin' : 'account')
    : 'login';

$footerCurrentPage = $_GET['page'] ?? 'home';

if (!is_string($footerCurrentPage)) {
    $footerCurrentPage = 'home';
}


/* =========================================
   SAFE EXTERNAL LINKS
========================================= */

$footerSafeUrl = static function ($value) {

    if (!is_string($value)) {
        return '';
    }

    $value = trim($value);

    if (
        $value === ''
        || !filter_var($value, FILTER_VALIDATE_URL)
    ) {
        return '';
    }

    $scheme = strtolower(
        (string) parse_url($value, PHP_URL_SCHEME)
    );

    return in_array($scheme, ['http', 'https'], true)
        ? $value
        : '';
};

$footerDirections = $footerSafeUrl(
    $footerSettings['google_maps_directions_url'] ?? ''
);


/* =========================================
   SOCIAL MEDIA
========================================= */

$footerSocials = [

    [
        'label' => 'Instagram',
        'icon' => 'instagram',
        'url' => $footerSafeUrl(
            $footerSettings['instagram_url'] ?? ''
        )
    ],

    [
        'label' => 'Facebook',
        'icon' => 'facebook',
        'url' => $footerSafeUrl(
            $footerSettings['facebook_url'] ?? ''
        )
    ],

    [
        'label' => 'TikTok',
        'icon' => 'music-2',
        'url' => $footerSafeUrl(
            $footerSettings['tiktok_url'] ?? ''
        )
    ]

];

if (
    $footerWhatsApp !== ''
    && preg_match('/^[1-9][0-9]{7,14}$/D', $footerWhatsApp)
) {

    $footerSocials[] = [
        'label' => 'WhatsApp',
        'icon' => 'message-circle',
        'url' => 'https://wa.me/' . $footerWhatsApp
    ];

}


/* =========================================
   FOOTER NAVIGATION
========================================= */

$footerExploreLinks = [

    ['label' => 'Our Story', 'page' => 'about'],

    ['label' => 'Shop Pet Essentials', 'page' => 'shop'],

    ['label' => 'Our Services', 'page' => 'services'],

    ['label' => 'Pet Training', 'page' => 'training'],

    ['label' => 'Meet Our Pets', 'page' => 'pets'],

    ['label' => 'Pet Pharmacy', 'page' => 'pharmacy'],

    ['label' => 'Our Gallery', 'page' => 'gallery']

];

$footerCustomerLinks = [

    [
        'label' => $footerIsStaff
            ? 'Admin Dashboard'
            : 'My Account',

        'page' => $footerAccountPage
    ],

    [
        'label' => 'My Orders',
        'page' => $footerLoggedIn && !$footerIsStaff
            ? 'account_orders'
            : ($footerIsStaff ? 'admin' : 'login')
    ],

    [
        'label' => 'My Wishlist',
        'page' => $footerLoggedIn && !$footerIsStaff
            ? 'wishlist'
            : ($footerIsStaff ? 'admin' : 'login')
    ],

    [
        'label' => 'Book an Appointment',
        'page' => 'appointments'
    ],

    [
        'label' => 'Frequently Asked Questions',
        'page' => 'faq'
    ],

    [
        'label' => 'Help Centre',
        'page' => 'help_centre'
    ],

    [
        'label' => 'Contact Us',
        'page' => 'contact'
    ]

];

$footerCommunityLinks = [

    ['label' => 'Our Community', 'page' => 'community'],

    ['label' => 'Customer Reviews', 'page' => 'reviews'],

    ['label' => 'Meet Our Team', 'page' => 'team'],

    ['label' => 'Ask Our Team', 'page' => 'ask_our_team']

];

$footerHolidayEnabled = filter_var(
    $footerSettings['holiday_deals_enabled'] ?? false,
    FILTER_VALIDATE_BOOLEAN
);

if ($footerHolidayEnabled) {

    $footerExploreLinks[] = [
        'label' => 'Holiday Deals',
        'page' => 'holiday_deals'
    ];

}


/*
 * Avoid displaying the promotional banner
 * during transactional and authentication journeys.
 */

$footerCompactPages = [

    'cart',
    'checkout',
    'order_confirmation',
    'login',
    'register',
    'forgot_password',
    'reset_password'

];

$footerShowPromo = !in_array(
    $footerCurrentPage,
    $footerCompactPages,
    true
);

?>


<!-- =========================================
     FOOTER PROMOTIONAL SECTION
========================================== -->

<?php if ($footerShowPromo): ?>

    <section
        class="footer-promo"
        aria-labelledby="footer-promo-title"
    >

        <div class="container">

            <div class="footer-promo__inner">


                <!-- Decorative background elements -->

                <div
                    class="footer-promo__decoration footer-promo__decoration--one"
                    aria-hidden="true"
                >

                    <i data-lucide="paw-print"></i>

                </div>

                <div
                    class="footer-promo__decoration footer-promo__decoration--two"
                    aria-hidden="true"
                >

                    <i data-lucide="paw-print"></i>

                </div>

                <div
                    class="footer-promo__decoration footer-promo__decoration--three"
                    aria-hidden="true"
                >

                    <i data-lucide="bone"></i>

                </div>


                <!-- Promotional content -->

                <div class="footer-promo__content">

                    <span class="footer-promo__eyebrow">

                        <i
                            data-lucide="heart"
                            aria-hidden="true"
                        ></i>

                        A little extra love

                    </span>

                    <h2 id="footer-promo-title">

                        Happy pets.
                        <span>Happier homes.</span>

                    </h2>

                    <p>

                        From everyday essentials to exceptional
                        care, give your companion the love
                        they deserve.

                    </p>

                    <div class="footer-promo__actions">

                        <a
                            href="<?= e(url('shop')) ?>"
                            class="btn btn--light btn--pill"
                        >

                            <span>Explore Our Shop</span>

                            <i
                                data-lucide="arrow-up-right"
                                aria-hidden="true"
                            ></i>

                        </a>

                        <a
                            href="<?= e(url('services')) ?>"
                            class="btn btn--outline-light btn--pill"
                        >

                            <span>Discover Our Services</span>

                            <i
                                data-lucide="arrow-right"
                                aria-hidden="true"
                            ></i>

                        </a>

                    </div>

                </div>


                <!-- Decorative pet photography -->

                <div
                    class="footer-promo__visual"
                    aria-hidden="true"
                >

                    <div class="footer-promo__image-shape">

                        <?php if (
                            is_file(
                                ROOT_PATH
                                . '/assets/images/home/affection.png'
                            )
                        ): ?>

                            <img
                                src="<?= e(
                                    asset(
                                        'images/home/affection.png'
                                    )
                                ) ?>"
                                alt=""
                                loading="lazy"
                                decoding="async"
                                width="500"
                                height="500"
                            >

                        <?php else: ?>

                            <div class="footer-promo__image-placeholder">

                                <i data-lucide="paw-print"></i>

                            </div>

                        <?php endif; ?>

                    </div>

                    <div class="footer-promo__floating-icon">

                        <i data-lucide="heart"></i>

                    </div>

                </div>

            </div>

        </div>

    </section>

<?php endif; ?>


<!-- =========================================
     MAIN FOOTER
========================================== -->

<footer
    class="site-footer"
    id="site-footer"
>

    <!-- Organic curved section transition -->

    <div
        class="footer-wave"
        aria-hidden="true"
    >

        <svg
            viewBox="0 0 1440 90"
            preserveAspectRatio="none"
            xmlns="http://www.w3.org/2000/svg"
            focusable="false"
        >

            <path
                d="M0,50 C240,100 480,0 720,35
                   C960,70 1200,5 1440,40
                   L1440,90 L0,90 Z"
                fill="currentColor"
            />

        </svg>

    </div>


    <!-- Decorative paw prints -->

    <div
        class="footer-decoration footer-decoration--left"
        aria-hidden="true"
    >

        <i data-lucide="paw-print"></i>

    </div>

    <div
        class="footer-decoration footer-decoration--right"
        aria-hidden="true"
    >

        <i data-lucide="paw-print"></i>

    </div>


    <div class="container">


        <!-- =================================
             FOOTER BRAND AND COMMUNITY
        ================================== -->

        <div class="footer-top">

            <div class="footer-brand">

                <a
                    href="<?= e(url('home')) ?>"
                    class="brand brand--footer"
                    aria-label="<?= e($footerBusinessName) ?> home"
                >

                    <span class="brand__mark">

                        <i
                            data-lucide="paw-print"
                            aria-hidden="true"
                        ></i>

                    </span>

                    <span class="brand__identity">

                        <span class="brand__name">branden<span class="brand__accent">pets</span></span>

                        <span class="brand__tagline">

                            Life is better with pets

                        </span>

                    </span>

                </a>

                <p class="footer-brand__description">

                    Thoughtfully selected pet essentials,
                    professional care and meaningful experiences
                    for the companions who make life special.

                </p>

                <p class="footer-brand__slogan">

                    <?= e($footerSlogan) ?>

                </p>


                <!-- Social media icons -->

                <div
                    class="footer-socials"
                    aria-label="Connect with brandenpets"
                >

                    <?php foreach ($footerSocials as $social): ?>

                        <?php if ($social['url'] !== ''): ?>

                            <a
                                href="<?= e($social['url']) ?>"
                                class="footer-social"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="<?= e($social['label']) ?>"
                                title="<?= e($social['label']) ?>"
                            >

                                <i
                                    data-lucide="<?= e($social['icon']) ?>"
                                    aria-hidden="true"
                                ></i>

                            </a>

                        <?php endif; ?>

                    <?php endforeach; ?>

                    <?php if (
                        filter_var(
                            $footerEmail,
                            FILTER_VALIDATE_EMAIL
                        )
                    ): ?>

                        <a
                            href="mailto:<?= e($footerEmail) ?>"
                            class="footer-social"
                            aria-label="Email us"
                            title="Email us"
                        >

                            <i
                                data-lucide="mail"
                                aria-hidden="true"
                            ></i>

                        </a>

                    <?php endif; ?>

                </div>

            </div>


            <!-- Community invitation -->

            <div class="footer-community">

                <div class="footer-community__icon">

                    <i
                        data-lucide="heart-handshake"
                        aria-hidden="true"
                    ></i>

                </div>

                <div class="footer-community__content">

                    <span class="footer-community__label">

                        Better together

                    </span>

                    <h3>Join our pet-loving community.</h3>

                    <p>

                        Connect with fellow pet lovers,
                        discover helpful advice and share
                        your journey with us.

                    </p>

                </div>

                <a
                    href="<?= e(url('community')) ?>"
                    class="btn btn--outline-light btn--pill"
                >

                    <span>Join Our Community</span>

                    <i
                        data-lucide="arrow-up-right"
                        aria-hidden="true"
                    ></i>

                </a>

            </div>

        </div>


        <!-- =================================
             FOOTER NAVIGATION GRID
        ================================== -->

        <div class="footer-grid">


            <!-- Explore -->

            <div class="footer-column">

                <h3 class="footer-column__title">

                    Explore

                </h3>

                <ul class="footer-links">

                    <?php foreach ($footerExploreLinks as $link): ?>

                        <li>

                            <a href="<?= e(url($link['page'])) ?>">

                                <i
                                    data-lucide="arrow-up-right"
                                    aria-hidden="true"
                                ></i>

                                <span><?= e($link['label']) ?></span>

                            </a>

                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>


            <!-- Customer care -->

            <div class="footer-column">

                <h3 class="footer-column__title">

                    Customer Care

                </h3>

                <ul class="footer-links">

                    <?php foreach ($footerCustomerLinks as $link): ?>

                        <li>

                            <a href="<?= e(url($link['page'])) ?>">

                                <i
                                    data-lucide="arrow-up-right"
                                    aria-hidden="true"
                                ></i>

                                <span><?= e($link['label']) ?></span>

                            </a>

                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>


            <!-- Community -->

            <div class="footer-column">

                <h3 class="footer-column__title">

                    Our Community

                </h3>

                <ul class="footer-links">

                    <?php foreach ($footerCommunityLinks as $link): ?>

                        <li>

                            <a href="<?= e(url($link['page'])) ?>">

                                <i
                                    data-lucide="arrow-up-right"
                                    aria-hidden="true"
                                ></i>

                                <span><?= e($link['label']) ?></span>

                            </a>

                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>


            <!-- Business contact information -->

            <div class="footer-column footer-column--contact">

                <h3 class="footer-column__title">

                    Get in Touch

                </h3>

                <div class="footer-contact">


                    <!-- Phone -->

                    <?php if (
                        $footerPhone !== ''
                        && $footerPhoneLink !== ''
                    ): ?>

                        <a
                            href="tel:<?= e($footerPhoneLink) ?>"
                            class="footer-contact__item"
                        >

                            <span class="footer-contact__icon">

                                <i
                                    data-lucide="phone-call"
                                    aria-hidden="true"
                                ></i>

                            </span>

                            <span class="footer-contact__details">

                                <small>Call us</small>

                                <strong><?= e($footerPhone) ?></strong>

                            </span>

                        </a>

                    <?php endif; ?>


                    <!-- Email -->

                    <?php if (
                        filter_var(
                            $footerEmail,
                            FILTER_VALIDATE_EMAIL
                        )
                    ): ?>

                        <a
                            href="mailto:<?= e($footerEmail) ?>"
                            class="footer-contact__item"
                        >

                            <span class="footer-contact__icon">

                                <i
                                    data-lucide="mail"
                                    aria-hidden="true"
                                ></i>

                            </span>

                            <span class="footer-contact__details">

                                <small>Email us</small>

                                <strong><?= e($footerEmail) ?></strong>

                            </span>

                        </a>

                    <?php endif; ?>


                    <!-- Business address -->

                    <?php if ($footerAddress !== ''): ?>

                        <div class="footer-contact__item">

                            <span class="footer-contact__icon">

                                <i
                                    data-lucide="map-pin"
                                    aria-hidden="true"
                                ></i>

                            </span>

                            <div class="footer-contact__details">

                                <small>Visit us</small>

                                <address>

                                    <?= nl2br(e($footerAddress)) ?>

                                </address>

                                <?php if ($footerDirections !== ''): ?>

                                    <a
                                        href="<?= e($footerDirections) ?>"
                                        class="footer-directions"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >

                                        Get Directions

                                        <i
                                            data-lucide="arrow-up-right"
                                            aria-hidden="true"
                                        ></i>

                                    </a>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endif; ?>


                    <!-- Business hours -->

                    <?php if ($footerHours !== ''): ?>

                        <div class="footer-contact__item">

                            <span class="footer-contact__icon">

                                <i
                                    data-lucide="clock"
                                    aria-hidden="true"
                                ></i>

                            </span>

                            <div class="footer-contact__details">

                                <small>Opening hours</small>

                                <p><?= nl2br(e($footerHours)) ?></p>

                            </div>

                        </div>

                    <?php endif; ?>


                    <!-- Contact fallback -->

                    <a
                        href="<?= e(url('contact')) ?>"
                        class="footer-contact__button"
                    >

                        Send us a message

                        <i
                            data-lucide="arrow-up-right"
                            aria-hidden="true"
                        ></i>

                    </a>

                </div>

            </div>

        </div>


        <!-- =================================
             TRUST AND SERVICE STRIP
        ================================== -->

        <div class="footer-trust">

            <div class="footer-trust__item">

                <span class="footer-trust__icon">

                    <i
                        data-lucide="shield-check"
                        aria-hidden="true"
                    ></i>

                </span>

                <div>

                    <strong>Payment Protection</strong>

                    <small>Paystack integration</small>

                </div>

            </div>

            <div class="footer-trust__item">

                <span class="footer-trust__icon">

                    <i
                        data-lucide="heart"
                        aria-hidden="true"
                    ></i>

                </span>

                <div>

                    <strong>Care Comes First</strong>

                    <small>For every companion</small>

                </div>

            </div>

            <div class="footer-trust__item">

                <span class="footer-trust__icon">

                    <i
                        data-lucide="headphones"
                        aria-hidden="true"
                    ></i>

                </span>

                <div>

                    <strong>Here to Help</strong>

                    <small>Dedicated customer support</small>

                </div>

            </div>

            <?php if (
                filter_var(
                    $footerSettings['delivery_enabled'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                )
            ): ?>

                <div class="footer-trust__item">

                    <span class="footer-trust__icon">

                        <i
                            data-lucide="truck"
                            aria-hidden="true"
                        ></i>

                    </span>

                    <div>

                        <strong>Delivery Available</strong>

                        <small>Shop from the comfort of home</small>

                    </div>

                </div>

            <?php endif; ?>

        </div>


        <!-- =================================
             FOOTER BOTTOM
        ================================== -->

        <div class="footer-bottom">

            <div class="footer-bottom__copyright">

                <p>

                    &copy; <?= date('Y') ?>

                    <?= e($footerBusinessName) ?>.

                    All rights reserved.

                </p>

                <span>

                    Made with love for every little paw.

                    <i
                        data-lucide="heart"
                        aria-hidden="true"
                    ></i>

                </span>

            </div>


            <!-- Payment provider -->

            <div class="footer-payment">

                <span class="footer-payment__label">

                    Payment provider

                </span>

                <div class="footer-payment__methods">

                    <span
                        class="footer-payment__badge"
                        title="Paystack"
                    >

                        <i
                            data-lucide="credit-card"
                            aria-hidden="true"
                        ></i>

                        Paystack

                    </span>

                </div>

            </div>


            <!-- Scroll to top shortcut -->

            <button
                type="button"
                class="footer-back-to-top"
                data-scroll-top
                aria-label="Scroll back to top"
            >

                <span>Back to top</span>

                <span class="footer-back-to-top__icon">

                    <i
                        data-lucide="arrow-up"
                        aria-hidden="true"
                    ></i>

                </span>

            </button>

        </div>

    </div>

</footer>
