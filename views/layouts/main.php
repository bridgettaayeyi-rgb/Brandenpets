<?php
/*
 * Contribution declaration
 *
 * My contribution to the idea and the project:
 * I set the design direction for the shared pages, so that the whole site has one consistent
 * look and feel instead of each page being styled separately. I also chose the brandenpets
 * name, so that the site has a clear, memorable identity that customers can recognise on every
 * page.
 *
 * Code structure and execution:
 * I wrote the layout to define the shared document head, stylesheet links, site header, content
 * area, alert region and footer in one place, so that these parts do not have to be repeated in
 * every page and a change to one of them updates the whole site. I made pages render inside this
 * shell, so that customers get the same navigation everywhere and can move around the site
 * without getting lost. I loaded the shared component rules before the responsive styles, so
 * that the responsive rules can override them where needed and the site adapts properly to
 * phones, tablets and desktop screens.
 *
 * AI assistance:
 * I used AI to adjust the order in which the shared stylesheets are loaded, so that the
 * responsive styles apply after the shared component rules instead of being overridden by them.
 * I also used it to update the displayed brand, so that the brandenpets name appears
 * consistently in the places customers see it.
 */

/**
 * brandenpets
 * Main public website layout
 */

$pageTitle = $pageTitle ?? 'Premium Pet Care & Essentials';

$metaDescription = $metaDescription
    ?? 'Discover premium pet essentials, professional grooming, '
    . 'training and personalised pet care at brandenpets.';

$currentPage = $_GET['page'] ?? 'home';

if (!is_string($currentPage)) {
    $currentPage = 'home';
}

$settings = isset($settings) && is_array($settings)
    ? $settings
    : (new ContentClass())->getPublicSettings();

    $isHomePage = $currentPage === 'home';

    $bodyClass = 'page-' . preg_replace(
        '/[^a-zA-Z0-9_-]/',
        '',
        $currentPage
    );
    
    $bodyClass .= $isHomePage
        ? ' has-overlay-header'
        : ' has-solid-header';

$successMessage = flash('success');
$errorMessage = flash('error');
$warningMessage = flash('warning');
$infoMessage = flash('info');

?>
<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="<?= e($metaDescription) ?>">

    <meta name="theme-color" content="#AD6246">

    <meta name="csrf-token"
          content="<?= e(Security::csrfToken()) ?>">

    <title>
        <?= e($pageTitle) ?> | <?= e(APP_NAME) ?>
    </title>

    <!-- Typography -->
    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <!-- Global styles -->
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/checkout.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/services.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/pets.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/information.css')) ?>">

    <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">

    <!-- Optional page-specific styles -->
    <?php if (!empty($pageStyles) && is_array($pageStyles)): ?>

        <?php foreach ($pageStyles as $stylesheet): ?>

            <link rel="stylesheet" href="<?= e(asset($stylesheet)) ?>">

        <?php endforeach; ?>

    <?php endif; ?>

</head>

<body
    class="<?= e($bodyClass) ?>"
    data-page="<?= e($currentPage) ?>"
    data-base-url="<?= e(BASE_URL) ?>"
    data-authenticated="<?= Auth::check() ? 'true' : 'false' ?>"
>

    <!-- Accessibility -->
    <a href="#main-content" class="skip-link">
        Skip to main content
    </a>

    <!-- Global header -->
    <div class="site-shell <?= $isHomePage
    ? 'site-shell--home'
    : 'site-shell--inner' ?>">

    <!-- Global header -->
    <?php require ROOT_PATH . '/views/components/header.php'; ?>

    <!-- Notifications -->
    <div
        id="toast-container"
        class="toast-container"
        aria-live="polite"
        aria-atomic="false"
    >

        <?php
        $flashMessages = [
            'success' => $successMessage,
            'error'   => $errorMessage,
            'warning' => $warningMessage,
            'info'    => $infoMessage
        ];

        $flashIcons = [
            'success' => 'circle-check',
            'error'   => 'circle-x',
            'warning' => 'triangle-alert',
            'info'    => 'info'
        ];
        ?>

        <?php foreach ($flashMessages as $type => $message): ?>

            <?php if (is_string($message) && $message !== ''): ?>

                <div
                    class="toast toast--<?= e($type) ?>"
                    data-toast
                    role="<?= $type === 'error' ? 'alert' : 'status' ?>"
                >

                    <div class="toast__icon">
                        <i data-lucide="<?= e($flashIcons[$type]) ?>"
                           aria-hidden="true"></i>
                    </div>

                    <div class="toast__content">
                        <strong>
                            <?= e(ucfirst($type)) ?>
                        </strong>

                        <p><?= e($message) ?></p>
                    </div>

                    <button
                        type="button"
                        class="toast__close"
                        data-dismiss-toast
                        aria-label="Dismiss notification"
                    >
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>

                </div>

            <?php endif; ?>

        <?php endforeach; ?>

    </div>

    <!-- Main page content -->
    <main id="main-content" class="site-main" tabindex="-1">

        <?= $content ?? '' ?>

        </main>
    </div><!-- End site-shell -->

    <!-- Global footer -->
    <?php require ROOT_PATH . '/views/components/footer.php'; ?>

    <!-- Back to top -->
    <button
        type="button"
        id="back-to-top"
        class="back-to-top"
        aria-label="Back to top"
        hidden
    >
        <i data-lucide="arrow-up" aria-hidden="true"></i>
    </button>

    <!-- Global loading indicator -->
    <div
        id="global-loader"
        class="global-loader"
        role="status"
        aria-label="Loading"
        hidden
    >
        <div class="global-loader__spinner"></div>
        <span>Please wait...</span>
    </div>

    <!-- Screen-reader announcements -->
    <div
        id="live-announcement"
        class="sr-only"
        aria-live="polite"
    ></div>

    <!-- JavaScript-disabled notice -->
    <noscript>
        <div class="noscript-notice">
            Please enable JavaScript to enjoy all the
            interactive features of brandenpets.
        </div>
    </noscript>

    <!-- Lucide icons -->
    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>

    <!-- Shared JavaScript -->
    <script src="<?= e(asset('js/main.js')) ?>" defer></script>
    <script src="<?= e(asset('js/hero_slider.js')) ?>" defer></script>
    <script src="<?= e(asset('js/shop.js')) ?>" defer></script>
    <script src="<?= e(asset('js/cart.js')) ?>" defer></script>
    <script src="<?= e(asset('js/booking.js')) ?>" defer></script>

    <!-- Optional page-specific scripts -->
    <?php if (!empty($pageScripts) && is_array($pageScripts)): ?>

        <?php foreach ($pageScripts as $script): ?>

            <script
                src="<?= e(asset($script)) ?>"
                defer
            ></script>

        <?php endforeach; ?>

    <?php endif; ?>

</body>
</html>
