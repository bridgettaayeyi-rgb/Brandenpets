<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I chose the account features customers should be able to reach from their dashboard, so that
 * everything they need to manage, such as their orders, pets, appointments and delivery
 * addresses, is available from one place and they do not have to search the site for it.
 *
 * Code structure and execution:
 * I wrote this layout to wrap the customer dashboard and group the links by account activity, so
 * that related features sit together and customers can find what they need quickly. I made it
 * mark the active section, so that customers always know which part of their account they are
 * viewing. I used the same sidebar for orders, pets, appointments and addresses, so that
 * navigation looks and behaves the same on every account page and does not have to be rewritten
 * for each one. I kept the address form itself in the account view, so that the layout only
 * handles navigation and structure while each view handles its own content.
 *
 * AI assistance:
 * I used AI to add Delivery Addresses to the shared account navigation, so that customers can
 * reach the address pages from the same sidebar as the rest of their account and the new feature
 * is easy to find.
 */

$customer = $customer ?? [];
$activeTab = $activeTab ?? 'overview';
$pageTitle = $pageTitle ?? 'My Account';

$unreadNotifications = max(
    0,
    (int) ($unreadNotifications ?? 0)
);

$customerName = trim(
    (string) ($customer['name'] ?? 'Customer')
);

$customerEmail = $customer['email'] ?? '';

$firstName = explode(' ', $customerName)[0];

$initial = mb_strtoupper(
    mb_substr($customerName, 0, 1)
);

// Resolve profile picture safely.
$profileImage = trim(
    (string) ($customer['profile_image'] ?? '')
);

$profileImageUrl = null;

if (
    strpos($profileImage, 'uploads/profiles/') === 0 &&
    strpos($profileImage, '..') === false &&
    preg_match(
        '~^uploads/profiles/[a-zA-Z0-9_./-]+\.(jpg|jpeg|png|webp)$~i',
        $profileImage
    )
) {
    $profileImageUrl = BASE_URL . '/' . $profileImage;
}

// Account navigation.
$accountNavigation = [

    'Account' => [

        [
            'tab' => 'overview',
            'route' => 'account',
            'label' => 'Overview',
            'icon' => 'layout-dashboard'
        ],

        [
            'tab' => 'profile',
            'route' => 'account_profile',
            'label' => 'My Profile',
            'icon' => 'user-round'
        ],

        [
            'tab' => 'orders',
            'route' => 'account_orders',
            'label' => 'My Orders',
            'icon' => 'package'
        ],

        [
            'tab' => 'wishlist',
            'route' => 'wishlist',
            'label' => 'My Wishlist',
            'icon' => 'heart'
        ]

    ],

    'Pet Care' => [

        [
            'tab' => 'my_pets',
            'route' => 'account_pets',
            'label' => 'My Pets',
            'icon' => 'paw-print'
        ],

        [
            'tab' => 'appointments',
            'route' => 'account_appointments',
            'label' => 'Appointments',
            'icon' => 'calendar-days'
        ],

        [
            'tab' => 'training',
            'route' => 'account_training',
            'label' => 'My Training',
            'icon' => 'graduation-cap'
        ],

        [
            'tab' => 'pharmacy',
            'route' => 'account_pharmacy',
            'label' => 'Pharmacy Requests',
            'icon' => 'pill'
        ],

        [
            'tab' => 'pet_inquiries',
            'route' => 'account_pet_inquiries',
            'label' => 'Pet Enquiries',
            'icon' => 'message-circle'
        ]

    ],

    'Preferences' => [

        [
            'tab' => 'notifications',
            'route' => 'account_notifications',
            'label' => 'Notifications',
            'icon' => 'bell'
        ],

        [
            'tab' => 'addresses',
            'route' => 'account_addresses',
            'label' => 'Delivery Addresses',
            'icon' => 'map-pin'
        ],

        [
            'tab' => 'security',
            'route' => 'account_security',
            'label' => 'Account Security',
            'icon' => 'shield-check'
        ]

    ]

];

// Register account-specific assets.
$pageStyles = array_unique(array_merge(
    $pageStyles ?? [],
    ['css/account.css']
));

$pageScripts = array_unique(array_merge(
    $pageScripts ?? [],
    ['js/account.js']
));

$metaDescription = 'Manage your account, orders, '
    . 'appointments and pet care.';

// Preserve dashboard view content.
$dashboardContent = $content ?? '';

ob_start();

?>

<div
    class="account-page"
    data-account-page
    data-active-tab="<?= e($activeTab) ?>"
>

    <!-- 01. Account heading -->

    <section class="account-heading">

        <div class="container">

            <nav
                class="breadcrumbs"
                aria-label="Breadcrumb"
            >

                <a href="<?= e(url('home')) ?>">
                    Home
                </a>

                <span aria-hidden="true">/</span>

                <?php if ($activeTab !== 'overview'): ?>

                    <a href="<?= e(url('account')) ?>">
                        My Account
                    </a>

                    <span aria-hidden="true">/</span>

                <?php endif; ?>

                <span aria-current="page">
                    <?= e($pageTitle) ?>
                </span>

            </nav>

            <div class="account-heading__content">

                <div>

                    <span class="information-eyebrow">
                        Your personal space
                    </span>

                    <h1>My Account</h1>

                    <p>
                        Manage your purchases, pets and
                        personalised pet care.
                    </p>

                </div>

                <a
                    href="<?= e(url('shop')) ?>"
                    class="btn btn-outline"
                >

                    <i
                        data-lucide="shopping-bag"
                        aria-hidden="true"
                    ></i>

                    Continue Shopping

                </a>

            </div>

        </div>

    </section>


    <!-- 02. Dashboard layout -->

    <div class="container account-layout">

        <!-- Mobile navigation -->

        <button
            type="button"
            class="account-mobile-toggle"
            data-account-menu-toggle
            aria-controls="account-sidebar"
            aria-expanded="false"
            hidden
        >

            <i
                data-lucide="menu"
                aria-hidden="true"
            ></i>

            <span>Account Menu</span>

            <i
                data-lucide="chevron-down"
                aria-hidden="true"
            ></i>

        </button>


        <!-- 03. Account sidebar -->

        <aside
            class="account-sidebar"
            id="account-sidebar"
            data-account-sidebar
        >

            <div class="account-identity">

                <div class="account-avatar">

                    <?php if ($profileImageUrl): ?>

                        <img
                            src="<?= e($profileImageUrl) ?>"
                            alt="<?= e($customerName) ?>"
                            data-account-avatar
                        >

                    <?php else: ?>

                        <span aria-hidden="true">
                            <?= e($initial) ?>
                        </span>

                    <?php endif; ?>

                </div>

                <div class="account-identity__details">

                    <strong>
                        <?= e($customerName) ?>
                    </strong>

                    <span>
                        <?= e($customerEmail) ?>
                    </span>

                    <small>Customer Account</small>

                </div>

            </div>

            <nav
                class="account-navigation"
                aria-label="Account navigation"
            >

                <?php foreach (
                    $accountNavigation as $group => $items
                ): ?>

                    <div class="account-navigation__group">

                        <h2><?= e($group) ?></h2>

                        <?php foreach ($items as $item): ?>

                            <?php
                            $isActive =
                                $activeTab === $item['tab'];
                            ?>

                            <a
                                href="<?= e(url($item['route'])) ?>"
                                class="account-nav-link <?= $isActive
                                    ? 'is-active'
                                    : '' ?>"
                                <?= $isActive
                                    ? 'aria-current="page"'
                                    : '' ?>
                            >

                                <i
                                    data-lucide="<?= e($item['icon']) ?>"
                                    aria-hidden="true"
                                ></i>

                                <span>
                                    <?= e($item['label']) ?>
                                </span>

                                <?php if (
                                    $item['tab'] === 'notifications'
                                ): ?>

                                    <span
                                        class="account-nav-count"
                                        data-notifications-count
                                        <?= $unreadNotifications === 0
                                            ? 'hidden'
                                            : '' ?>
                                    >
                                        <?= $unreadNotifications ?>
                                    </span>

                                <?php endif; ?>

                            </a>

                        <?php endforeach; ?>

                    </div>

                <?php endforeach; ?>

                <div class="account-navigation__group">

                    <h2>Support</h2>

                    <a
                        href="<?= e(url('help_centre')) ?>"
                        class="account-nav-link"
                    >

                        <i
                            data-lucide="circle-help"
                            aria-hidden="true"
                        ></i>

                        <span>Help Centre</span>

                    </a>

                    <a
                        href="<?= e(url('contact')) ?>"
                        class="account-nav-link"
                    >

                        <i
                            data-lucide="headset"
                            aria-hidden="true"
                        ></i>

                        <span>Contact Support</span>

                    </a>

                </div>

            </nav>


            <!-- Sign out -->

            <div class="account-sidebar__footer">

                <form
                    method="POST"
                    action="<?= e(url('logout')) ?>"
                >

                    <?= Security::csrfField() ?>

                    <button
                        type="submit"
                        class="account-logout"
                    >

                        <i
                            data-lucide="log-out"
                            aria-hidden="true"
                        ></i>

                        <span>Sign Out</span>

                    </button>

                </form>

            </div>

        </aside>


        <!-- 04. Dynamic dashboard content -->

        <section
            class="account-content"
            id="account-content"
            aria-label="<?= e($pageTitle) ?>"
        >

            <div class="account-content__heading">

                <div>

                    <?php if ($activeTab === 'overview'): ?>

                        <h2>
                            Welcome back,
                            <?= e($firstName) ?>!
                        </h2>

                        <p>
                            Here's what's happening with
                            your account.
                        </p>

                    <?php else: ?>

                        <h2><?= e($pageTitle) ?></h2>

                        <p>
                            View and manage your account
                            information.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

            <div
                class="account-feedback"
                data-account-feedback
                role="status"
                aria-live="polite"
                hidden
            ></div>

            <?= $dashboardContent ?>

        </section>

    </div>

</div>

<?php

// Pass the complete account layout to the main layout.
$content = ob_get_clean();

require ROOT_PATH . '/views/layouts/main.php';