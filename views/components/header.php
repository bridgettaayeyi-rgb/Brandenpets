<?php
/*
 * Contribution declaration
 *
 * I contributed to the idea and project by doing the following.
 *
 * I asked for visible cart and wishlist shortcuts and chose the direction for the brandenpets
 * wordmark.
 *
 * Code structure and execution. The header builds navigation for desktop and the mobile drawer.
 * It contains route links for cart and wishlist, item counters and accessible labels. The
 * wordmark uses one accent span so CSS can change its colour over different backgrounds.
 *
 * AI assistance. AI adjusted the shortcut destinations and implemented the two-tone wordmark
 * markup.
 *
 */

/**
 * brandenpets
 * Global responsive header and navigation
 *
 * Homepage: Transparent overlay header
 * Internal pages: Solid header
 * Mobile: Responsive navigation drawer
 */

$headerPage = $_GET['page'] ?? 'home';

if (!is_string($headerPage)) {
    $headerPage = 'home';
}

$headerIsHome = $headerPage === 'home';

$headerLoggedIn = Auth::check();

$headerUser = $headerLoggedIn
    ? Auth::user()
    : null;

$headerIsStaff = $headerLoggedIn
    && Auth::isStaff();

$headerSettings = isset($settings) && is_array($settings)
    ? $settings
    : (new ContentClass())->getPublicSettings();

$headerBusinessName = $headerSettings['business_name']
    ?? APP_NAME;

$headerSlogan = $headerSettings['business_slogan']
    ?? 'Care. Comfort. Companionship.';

$headerPhone = trim(
    (string) ($headerSettings['contact_phone'] ?? '')
);

$headerPhoneLink = preg_replace(
    '/[^0-9+]/',
    '',
    $headerPhone
);

$headerHolidayEnabled = filter_var(
    $headerSettings['holiday_deals_enabled'] ?? false,
    FILTER_VALIDATE_BOOLEAN
);

$headerMode = $headerIsHome
    ? 'site-header--overlay'
    : 'site-header--solid';

$headerCartCount = 0;
$headerWishlistCount = 0;


/* =========================================
   NAVIGATION CONFIGURATION
========================================= */

$headerNavigation = [

    [
        'label' => 'Home',
        'page' => 'home',
        'icon' => 'house',
        'active' => ['home']
    ],

    [
        'label' => 'Shop',
        'page' => 'shop',
        'icon' => 'shopping-bag',
        'active' => [
            'shop',
            'product_details',
            'cart',
            'checkout',
            'wishlist',
            'order_confirmation'
        ]
    ],

    [
        'label' => 'About Us',
        'page' => 'about',
        'icon' => 'info',
        'active' => [
            'about',
            'team',
            'community'
        ],
        'children' => [
            [
                'label' => 'Our Story',
                'page' => 'about',
                'icon' => 'book-open'
            ],
            [
                'label' => 'Meet Our Team',
                'page' => 'team',
                'icon' => 'users-round'
            ],
            [
                'label' => 'Our Community',
                'page' => 'community',
                'icon' => 'heart-handshake'
            ],
            [
                'label' => 'Contact Us',
                'page' => 'contact',
                'icon' => 'mail'
            ]
        ]
    ],

    [
        'label' => 'Services',
        'page' => 'services',
        'icon' => 'scissors',
        'active' => [
            'services',
            'service_details',
            'appointments',
            'appointment_details',
            'training',
            'training_details',
            'pet_care_tip'
        ],
        'children' => [
            [
                'label' => 'Pet Care Services',
                'page' => 'services',
                'icon' => 'heart-pulse'
            ],
            [
                'label' => 'Pet Training',
                'page' => 'training',
                'icon' => 'graduation-cap'
            ],
            [
                'label' => 'Book an Appointment',
                'page' => 'appointments',
                'icon' => 'calendar-days'
            ]
        ]
    ],

    [
        'label' => 'Gallery',
        'page' => 'gallery',
        'icon' => 'images',
        'active' => ['gallery']
    ],

    [
        'label' => 'Reviews',
        'page' => 'reviews',
        'icon' => 'star',
        'active' => ['reviews']
    ],

    [
        'label' => 'Pets',
        'page' => 'pets',
        'icon' => 'paw-print',
        'active' => [
            'pets',
            'pet_details'
        ]
    ],

    [
        'label' => 'Pharmacy',
        'page' => 'pharmacy',
        'icon' => 'pill',
        'active' => [
            'pharmacy',
            'pharmacy_details'
        ]
    ],

    [
        'label' => 'Contact Us',
        'page' => 'contact',
        'icon' => 'mail',
        'active' => ['contact']
    ]

];

if ($headerHolidayEnabled) {

    $headerNavigation[] = [
        'label' => 'Holiday Deals',
        'page' => 'holiday_deals',
        'icon' => 'gift',
        'active' => [
            'holiday_deals',
            'promotion_details'
        ],
        'special' => true
    ];
}


/* =========================================
   AUTHENTICATION DESTINATIONS
========================================= */

$headerAccountUrl = $headerLoggedIn
    ? url($headerIsStaff ? 'admin' : 'account')
    : url('login');

$headerWishlistUrl = url('wishlist');
$headerCartUrl = url('cart');

$headerAccountLinks = [

    [
        'label' => 'My Orders',
        'page' => 'account_orders',
        'icon' => 'package'
    ],

    [
        'label' => 'My Appointments',
        'page' => 'account_appointments',
        'icon' => 'calendar-days'
    ],

    [
        'label' => 'My Pets',
        'page' => 'account_pets',
        'icon' => 'paw-print'
    ],

    [
        'label' => 'My Training',
        'page' => 'account_training',
        'icon' => 'graduation-cap'
    ],

    [
        'label' => 'Notifications',
        'page' => 'account_notifications',
        'icon' => 'bell'
    ],

    [
        'label' => 'Account Settings',
        'page' => 'account_security',
        'icon' => 'settings'
    ]

];

?>


<!-- =========================================
     ANNOUNCEMENT BAR
     Internal pages only
========================================== -->

<?php if (!$headerIsHome): ?>

    <div class="announcement-bar">

        <div class="container announcement-bar__inner">

            <div class="announcement-bar__message">

                <i
                    data-lucide="paw-print"
                    aria-hidden="true"
                ></i>

                <span><?= e($headerSlogan) ?></span>

            </div>

            <div class="announcement-bar__links">

                <a href="<?= e(url('help_centre')) ?>">
                    Help Centre
                </a>

                <span
                    class="announcement-bar__separator"
                    aria-hidden="true"
                ></span>

                <a href="<?= e(url('contact')) ?>">
                    Contact Us
                </a>

            </div>

        </div>

    </div>

<?php endif; ?>


<!-- =========================================
     MAIN HEADER
========================================== -->

<header
    class="site-header <?= e($headerMode) ?>"
    id="site-header"
    data-header-mode="<?= $headerIsHome ? 'overlay' : 'solid' ?>"
>

    <div class="container header-main">


        <!-- Mobile navigation trigger -->

        <button
            type="button"
            class="icon-btn mobile-menu-toggle"
            id="mobile-menu-toggle"
            data-open-mobile-menu
            aria-label="Open navigation menu"
            aria-controls="mobile-menu"
            aria-expanded="false"
        >

            <i
                data-lucide="menu"
                aria-hidden="true"
            ></i>

        </button>


        <!-- =================================
             BRAND LOGO
        ================================== -->

        <a
            href="<?= e(url('home')) ?>"
            class="brand"
            aria-label="<?= e($headerBusinessName) ?> home"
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


        <!-- =================================
             DESKTOP NAVIGATION
        ================================== -->

        <nav
            class="desktop-nav"
            aria-label="Main navigation"
        >

            <div class="desktop-nav__inner">

                <ul class="nav-list">

                    <?php foreach ($headerNavigation as $navItem): ?>

                        <?php

                        $navIsActive = in_array(
                            $headerPage,
                            $navItem['active'],
                            true
                        );

                        $navHasChildren = !empty(
                            $navItem['children']
                        );

                        $navDropdownId = 'nav-dropdown-'
                            . $navItem['page'];

                        ?>

                        <li class="nav-item
                            <?= $navIsActive ? 'is-active' : '' ?>
                            <?= $navHasChildren ? 'has-dropdown' : '' ?>
                            <?= !empty($navItem['special'])
                                ? 'nav-item--special'
                                : '' ?>"
                        >

                            <div class="nav-item__link-group">

                                <a
                                    href="<?= e(url($navItem['page'])) ?>"
                                    class="nav-link"
                                    <?= $headerPage === $navItem['page']
                                        ? 'aria-current="page"'
                                        : '' ?>
                                >

                                    <?php if (!empty($navItem['special'])): ?>

                                        <i
                                            data-lucide="gift"
                                            aria-hidden="true"
                                        ></i>

                                    <?php endif; ?>

                                    <?= e($navItem['label']) ?>

                                </a>

                                <?php if ($navHasChildren): ?>

                                    <button
                                        type="button"
                                        class="nav-dropdown-toggle"
                                        data-dropdown-toggle
                                        aria-label="Expand <?= e($navItem['label']) ?>"
                                        aria-controls="<?= e($navDropdownId) ?>"
                                        aria-expanded="false"
                                    >

                                        <i
                                            data-lucide="chevron-down"
                                            aria-hidden="true"
                                        ></i>

                                    </button>

                                <?php endif; ?>

                            </div>


                            <!-- Desktop dropdown -->

                            <?php if ($navHasChildren): ?>

                                <div
                                    class="header-dropdown nav-dropdown"
                                    id="<?= e($navDropdownId) ?>"
                                    hidden
                                >

                                    <?php foreach ($navItem['children'] as $child): ?>

                                        <a href="<?= e(url($child['page'])) ?>">

                                            <span class="nav-dropdown__icon">

                                                <i
                                                    data-lucide="<?= e($child['icon']) ?>"
                                                    aria-hidden="true"
                                                ></i>

                                            </span>

                                            <span>
                                                <?= e($child['label']) ?>
                                            </span>

                                            <i
                                                class="nav-dropdown__arrow"
                                                data-lucide="arrow-up-right"
                                                aria-hidden="true"
                                            ></i>

                                        </a>

                                    <?php endforeach; ?>

                                </div>

                            <?php endif; ?>

                        </li>

                    <?php endforeach; ?>

                </ul>

            </div>

        </nav>


        <!-- =================================
             HEADER ACTIONS
        ================================== -->

        <div class="header-actions">


            <!-- Business contact number -->

            <?php if ($headerPhone !== '' && $headerPhoneLink !== ''): ?>

                <a
                    href="tel:<?= e($headerPhoneLink) ?>"
                    class="header-phone"
                    aria-label="Call brandenpets"
                >

                    <span class="header-phone__icon">

                        <i
                            data-lucide="phone-call"
                            aria-hidden="true"
                        ></i>

                    </span>

                    <span class="header-phone__details">

                        <strong>Call us:</strong>

                        <span><?= e($headerPhone) ?></span>

                    </span>

                </a>

            <?php endif; ?>


            <!-- Search button -->

            <button
                type="button"
                class="icon-btn header-search-toggle"
                data-open-search
                aria-label="Search products"
                aria-controls="search-panel"
                aria-expanded="false"
            >

                <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>

            </button>


            <!-- Wishlist -->

            <a
                href="<?= e($headerWishlistUrl) ?>"
                class="icon-btn header-wishlist"
                aria-label="My wishlist"
            >

                <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z"/></svg>

                <span
                    class="header-counter"
                    data-wishlist-count
                    <?= $headerWishlistCount === 0
                        ? 'hidden'
                        : '' ?>
                >

                    <?= (int) $headerWishlistCount ?>

                </span>

            </a>


            <!-- Shopping cart -->

            <a
                href="<?= e($headerCartUrl) ?>"
                class="icon-btn header-cart"
                aria-label="Shopping cart"
            >

                <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>

                <span
                    class="header-counter"
                    data-cart-count
                    <?= $headerCartCount === 0
                        ? 'hidden'
                        : '' ?>
                >

                    <?= (int) $headerCartCount ?>

                </span>

            </a>


            <!-- =============================
                 AUTHENTICATED ACCOUNT
            ============================== -->

            <?php if ($headerLoggedIn): ?>

                <div class="header-account">

                    <button
                        type="button"
                        class="btn btn--outline btn--pill header-account__toggle"
                        data-dropdown-toggle
                        aria-label="My account"
                        aria-controls="account-dropdown"
                        aria-expanded="false"
                    >

                        <i
                            data-lucide="user-round"
                            aria-hidden="true"
                        ></i>

                        <span>

                            <?= $headerIsStaff
                                ? 'Dashboard'
                                : 'My Account' ?>

                        </span>

                        <i
                            data-lucide="chevron-down"
                            class="account-chevron"
                            aria-hidden="true"
                        ></i>

                    </button>


                    <!-- Account dropdown -->

                    <div
                        class="header-dropdown account-dropdown"
                        id="account-dropdown"
                        hidden
                    >

                        <div class="account-dropdown__intro">

                            <span class="account-dropdown__avatar">

                                <?= e(
                                    mb_strtoupper(
                                        mb_substr(
                                            $headerUser['name'] ?? 'U',
                                            0,
                                            1
                                        )
                                    )
                                ) ?>

                            </span>

                            <div>

                                <strong>

                                    <?= e(
                                        $headerUser['name']
                                        ?? 'My Account'
                                    ) ?>

                                </strong>

                                <small>

                                    <?= e(
                                        $headerUser['email']
                                        ?? ''
                                    ) ?>

                                </small>

                            </div>

                        </div>


                        <a href="<?= e($headerAccountUrl) ?>">

                            <i
                                data-lucide="layout-dashboard"
                                aria-hidden="true"
                            ></i>

                            <?= $headerIsStaff
                                ? 'Admin Dashboard'
                                : 'My Account' ?>

                        </a>


                        <?php if (!$headerIsStaff): ?>

                            <?php foreach ($headerAccountLinks as $accountLink): ?>

                                <a href="<?= e(url($accountLink['page'])) ?>">

                                    <i
                                        data-lucide="<?= e($accountLink['icon']) ?>"
                                        aria-hidden="true"
                                    ></i>

                                    <?= e($accountLink['label']) ?>

                                </a>

                            <?php endforeach; ?>

                        <?php endif; ?>


                        <!-- Secure logout -->

                        <form
                            method="POST"
                            action="<?= e(url('logout')) ?>"
                            class="account-dropdown__logout"
                        >

                            <?= Security::csrfField() ?>

                            <button type="submit">

                                <i
                                    data-lucide="log-out"
                                    aria-hidden="true"
                                ></i>

                                Sign Out

                            </button>

                        </form>

                    </div>

                </div>


            <!-- Guest login button -->

            <?php else: ?>

                <a
                    href="<?= e(url('login')) ?>"
                    class="btn btn--outline btn--pill header-login"
                    aria-label="Sign in to your account"
                >

                    <i
                        data-lucide="user-round"
                        aria-hidden="true"
                    ></i>

                    <span>Login</span>

                </a>

            <?php endif; ?>


            <!-- Primary shopping CTA -->

            <a
                href="<?= e(url('shop')) ?>"
                class="btn btn--primary btn--pill header-cta"
            >

                <span>Shop Now</span>

                <i
                    data-lucide="arrow-up-right"
                    aria-hidden="true"
                ></i>

            </a>

        </div>

    </div>

</header>


<!-- =========================================
     GLOBAL SEARCH OVERLAY
========================================== -->

<div
    class="search-panel"
    id="search-panel"
    role="dialog"
    aria-modal="true"
    aria-labelledby="search-panel-title"
    hidden
>

    <div
        class="search-panel__backdrop"
        data-close-search
        aria-hidden="true"
    ></div>

    <div class="search-panel__content">

        <div class="search-panel__header">

            <div>

                <span class="eyebrow">
                    Discover brandenpets
                </span>

                <h2 id="search-panel-title">
                    What are you looking for?
                </h2>

                <p>
                    Find something special for your companion.
                </p>

            </div>

            <button
                type="button"
                class="icon-btn"
                data-close-search
                aria-label="Close search"
            >

                <i
                    data-lucide="x"
                    aria-hidden="true"
                ></i>

            </button>

        </div>


        <!-- Search form -->

        <form
            method="GET"
            action="<?= e(BASE_URL . '/') ?>"
            class="global-search-form"
            role="search"
        >

            <input
                type="hidden"
                name="page"
                value="shop"
            >

            <div class="global-search-form__input">

                <i
                    data-lucide="search"
                    aria-hidden="true"
                ></i>

                <input
                    type="search"
                    name="search"
                    id="global-search-input"
                    placeholder="Search food, toys, accessories..."
                    aria-label="Search products"
                    maxlength="150"
                    autocomplete="off"
                    required
                >

                <button
                    type="submit"
                    class="btn btn--primary btn--pill"
                >

                    <span>Search</span>

                    <i
                        data-lucide="arrow-right"
                        aria-hidden="true"
                    ></i>

                </button>

            </div>

        </form>


        <!-- Suggested sections -->

        <div class="search-panel__suggestions">

            <h3>Popular destinations</h3>

            <div class="search-suggestions">

                <a href="<?= e(url('shop')) ?>">

                    <i
                        data-lucide="shopping-bag"
                        aria-hidden="true"
                    ></i>

                    Pet Essentials

                </a>

                <a href="<?= e(url('services')) ?>">

                    <i
                        data-lucide="scissors"
                        aria-hidden="true"
                    ></i>

                    Grooming

                </a>

                <a href="<?= e(url('pets')) ?>">

                    <i
                        data-lucide="paw-print"
                        aria-hidden="true"
                    ></i>

                    Meet Our Pets

                </a>

                <a href="<?= e(url('pharmacy')) ?>">

                    <i
                        data-lucide="pill"
                        aria-hidden="true"
                    ></i>

                    Pharmacy

                </a>

                <a href="<?= e(url('training')) ?>">

                    <i
                        data-lucide="graduation-cap"
                        aria-hidden="true"
                    ></i>

                    Training

                </a>

            </div>

        </div>


        <!-- Dynamic search results -->

        <div
            id="global-search-results"
            class="global-search-results"
            aria-live="polite"
            hidden
        ></div>

    </div>

</div>


<!-- =========================================
     MOBILE NAVIGATION BACKDROP
========================================== -->

<div
    class="mobile-menu-backdrop"
    data-close-mobile-menu
    aria-hidden="true"
    hidden
></div>


<!-- =========================================
     MOBILE NAVIGATION DRAWER
========================================== -->

<aside
    class="mobile-menu"
    id="mobile-menu"
    role="dialog"
    aria-modal="true"
    aria-labelledby="mobile-menu-title"
    hidden
>

    <!-- Mobile drawer heading -->

    <div class="mobile-menu__header">

        <a
            href="<?= e(url('home')) ?>"
            class="brand"
            id="mobile-menu-title"
        >

            <span class="brand__mark">

                <i
                    data-lucide="paw-print"
                    aria-hidden="true"
                ></i>

            </span>

            <span class="brand__name">branden<span class="brand__accent">pets</span></span>

        </a>

        <button
            type="button"
            class="icon-btn"
            data-close-mobile-menu
            aria-label="Close navigation menu"
        >

            <i
                data-lucide="x"
                aria-hidden="true"
            ></i>

        </button>

    </div>


    <!-- Mobile account -->

    <div class="mobile-menu__account">

        <div class="mobile-menu__account-icon">

            <i
                data-lucide="user-round"
                aria-hidden="true"
            ></i>

        </div>

        <div>

            <?php if ($headerLoggedIn): ?>

                <strong>

                    Hello,
                    <?= e($headerUser['name'] ?? 'Pet Lover') ?>

                </strong>

                <a href="<?= e($headerAccountUrl) ?>">

                    <?= $headerIsStaff
                        ? 'Admin Dashboard'
                        : 'Manage your account' ?>

                </a>

            <?php else: ?>

                <strong>Hello, Pet Lover!</strong>

                <a href="<?= e(url('login')) ?>">
                    Sign in to your account
                </a>

            <?php endif; ?>

        </div>

    </div>


    <!-- Mobile search shortcut -->

    <button
        type="button"
        class="mobile-menu__search"
        data-open-search
        aria-controls="search-panel"
        aria-expanded="false"
    >

        <i
            data-lucide="search"
            aria-hidden="true"
        ></i>

        <span>Search brandenpets</span>

        <i
            data-lucide="arrow-up-right"
            aria-hidden="true"
        ></i>

    </button>


    <!-- Mobile navigation links -->

    <nav
        class="mobile-menu__navigation"
        aria-label="Mobile navigation"
    >

        <?php foreach ($headerNavigation as $navItem): ?>

            <?php

            $mobileActive = in_array(
                $headerPage,
                $navItem['active'],
                true
            );

            $mobileHasChildren = !empty(
                $navItem['children']
            );

            $mobileDropdownId = 'mobile-dropdown-'
                . $navItem['page'];

            ?>

            <div class="mobile-nav-item
                <?= $mobileActive ? 'is-active' : '' ?>
                <?= !empty($navItem['special'])
                    ? 'mobile-nav-item--special'
                    : '' ?>"
            >

                <div class="mobile-nav-item__main">

                    <a
                        href="<?= e(url($navItem['page'])) ?>"
                        <?= $headerPage === $navItem['page']
                            ? 'aria-current="page"'
                            : '' ?>
                    >

                        <i
                            data-lucide="<?= e($navItem['icon']) ?>"
                            aria-hidden="true"
                        ></i>

                        <span><?= e($navItem['label']) ?></span>

                    </a>

                    <?php if ($mobileHasChildren): ?>

                        <button
                            type="button"
                            class="mobile-nav-toggle"
                            data-mobile-dropdown
                            aria-label="Expand <?= e($navItem['label']) ?>"
                            aria-controls="<?= e($mobileDropdownId) ?>"
                            aria-expanded="false"
                        >

                            <i
                                data-lucide="chevron-down"
                                aria-hidden="true"
                            ></i>

                        </button>

                    <?php else: ?>

                        <i
                            class="mobile-nav-item__arrow"
                            data-lucide="chevron-right"
                            aria-hidden="true"
                        ></i>

                    <?php endif; ?>

                </div>


                <!-- Expandable mobile submenu -->

                <?php if ($mobileHasChildren): ?>

                    <div
                        class="mobile-nav-submenu"
                        id="<?= e($mobileDropdownId) ?>"
                        hidden
                    >

                        <?php foreach ($navItem['children'] as $child): ?>

                            <a href="<?= e(url($child['page'])) ?>">

                                <i
                                    data-lucide="<?= e($child['icon']) ?>"
                                    aria-hidden="true"
                                ></i>

                                <?= e($child['label']) ?>

                            </a>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    </nav>


    <!-- Mobile quick actions -->

    <div class="mobile-menu__quick-actions">

        <a href="<?= e($headerWishlistUrl) ?>">

            <i
                data-lucide="heart"
                aria-hidden="true"
            ></i>

            <span>Wishlist</span>

            <span
                class="mobile-menu__counter"
                data-wishlist-count
                <?= $headerWishlistCount === 0
                    ? 'hidden'
                    : '' ?>
            >

                <?= (int) $headerWishlistCount ?>

            </span>

        </a>

        <a href="<?= e($headerCartUrl) ?>">

            <i
                data-lucide="shopping-cart"
                aria-hidden="true"
            ></i>

            <span>Shopping Cart</span>

            <span
                class="mobile-menu__counter"
                data-cart-count
                <?= $headerCartCount === 0
                    ? 'hidden'
                    : '' ?>
            >

                <?= (int) $headerCartCount ?>

            </span>

        </a>

        <a href="<?= e(url('help_centre')) ?>">

            <i
                data-lucide="circle-help"
                aria-hidden="true"
            ></i>

            <span>Help Centre</span>

        </a>

    </div>


    <!-- Mobile business contact -->

    <?php if ($headerPhone !== '' && $headerPhoneLink !== ''): ?>

        <a
            href="tel:<?= e($headerPhoneLink) ?>"
            class="mobile-menu__contact"
        >

            <span class="header-phone__icon">

                <i
                    data-lucide="phone-call"
                    aria-hidden="true"
                ></i>

            </span>

            <span>

                <strong>Need a little help?</strong>

                <small><?= e($headerPhone) ?></small>

            </span>

        </a>

    <?php endif; ?>


    <!-- Mobile drawer footer -->

    <div class="mobile-menu__footer">

        <a
            href="<?= e(url('shop')) ?>"
            class="btn btn--primary btn--pill btn--block"
        >

            Explore Our Shop

            <i
                data-lucide="arrow-up-right"
                aria-hidden="true"
            ></i>

        </a>

        <?php if (!$headerLoggedIn): ?>

            <a
                href="<?= e(url('register')) ?>"
                class="btn btn--outline btn--pill btn--block"
            >

                Create an Account

            </a>

        <?php else: ?>

            <form
                method="POST"
                action="<?= e(url('logout')) ?>"
            >

                <?= Security::csrfField() ?>

                <button
                    type="submit"
                    class="btn btn--outline btn--pill btn--block"
                >

                    <i
                        data-lucide="log-out"
                        aria-hidden="true"
                    ></i>

                    Sign Out

                </button>

            </form>

        <?php endif; ?>

        <p><?= e($headerSlogan) ?></p>

    </div>

</aside>
