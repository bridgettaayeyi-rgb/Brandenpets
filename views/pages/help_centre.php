<?php

// ==================================================
// PHASE 5F.11 — HELP CENTRE
// ==================================================

$supportTopics = $supportTopics ?? [];
$featuredFaqs = $featuredFaqs ?? [];
$faqCategories = $faqCategories ?? [];
$searchResults = $searchResults ?? [];
$supportMessages = $supportMessages ?? [];
$contactInformation = $contactInformation ?? [];
$filters = $filters ?? [];

$searchQuery = $searchQuery ?? '';
$selectedCategory = $selectedCategory ?? '';

$loggedIn = !empty($isLoggedIn);
$isCustomer = $loggedIn && !empty($customer);
$hasSearch = !empty($filters);
$canContact = !empty($canSubmit);

$banner = asset('images/information/help-banner.jpg');
$helpImage = asset('images/information/help-support.jpg');

$placeholder = asset(
    'images/placeholders/product-placeholder.svg'
);

$contactUrl = url('contact', [
    'source' => 'help_centre'
]);

$email = trim($contactInformation['email'] ?? '');
$phone = trim($contactInformation['phone'] ?? '');
$whatsapp = trim($contactInformation['whatsapp'] ?? '');
$businessHours = trim($contactInformation['hours'] ?? '');

$validEmail = filter_var(
    $email,
    FILTER_VALIDATE_EMAIL
);

$phoneNumber = preg_replace(
    '/[^0-9+]/',
    '',
    $phone
);

$validPhone = preg_match(
    '/^\+?[0-9]{9,15}$/D',
    $phoneNumber
);

$whatsappNumber = preg_replace(
    '/[^0-9]/',
    '',
    $whatsapp
);

// Convert a Ghanaian local number to international format.

if (preg_match('/^0[0-9]{9}$/D', $whatsappNumber)) {
    $whatsappNumber = '233' . substr(
        $whatsappNumber,
        1
    );
}

$validWhatsapp = preg_match(
    '/^[1-9][0-9]{8,14}$/D',
    $whatsappNumber
);

$hasContactChannels =
    $validEmail ||
    $validPhone ||
    $validWhatsapp;

$formatDate = static function ($date) {

    if (empty($date)) {
        return '';
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date('j M Y, g:i A', $timestamp)
        : '';
};

$statusLabels = [
    'unread' => 'Awaiting review',
    'read' => 'Under review',
    'responded' => 'Responded',
    'closed' => 'Closed'
];

$sourceLabels = [
    'contact' => 'Contact Us',
    'ask_our_team' => 'Ask Our Team',
    'community' => 'Community',
    'help_centre' => 'Help Centre',
    'other' => 'General support'
];

// ==================================================
// SUPPORT ICONS
// ==================================================

$iconPaths = [

    'package' =>
        '<path d="m7.5 4.3 9 5.2"/>
         <path d="M21 8v8l-9 5-9-5V8l9-5z"/>
         <path d="m3 8 9 5 9-5"/>
         <path d="M12 13v8"/>',

    'credit-card' =>
        '<rect x="3" y="5" width="18" height="14"
            rx="2"/>
         <path d="M3 10h18"/>
         <path d="M7 15h4"/>',

    'calendar' =>
        '<rect x="3" y="5" width="18" height="16"
            rx="2"/>
         <path d="M16 3v4M8 3v4M3 10h18"/>
         <path d="m8 15 3 3 5-5"/>',

    'graduation-cap' =>
        '<path d="m2 10 10-5 10 5-10 5z"/>
         <path d="M6 12v5c3 3 9 3 12 0v-5"/>
         <path d="M22 10v6"/>',

    'paw-print' =>
        '<ellipse cx="6" cy="8" rx="2" ry="3"/>
         <ellipse cx="11" cy="5" rx="2" ry="3"/>
         <ellipse cx="16" cy="6" rx="2" ry="3"/>
         <ellipse cx="20" cy="10" rx="2" ry="3"/>
         <path d="M12 11c-3 0-7 4-7 7
            0 3 4 3 7 1 3 2 7 2 7-1
            0-3-4-7-7-7z"/>',

    'pill' =>
        '<path d="M8 4a6 6 0 0 1 9 9l-4 4
            a6 6 0 0 1-9-9z"/>
         <path d="m7 7 10 10"/>',

    'shield' =>
        '<path d="m12 3 8 3v6c0 5-4 8-8 10
            -4-2-8-5-8-10V6z"/>
         <path d="m9 12 2 2 4-4"/>',

    'users' =>
        '<circle cx="9" cy="7" r="3"/>
         <path d="M3 21v-3a6 6 0 0 1 12 0v3"/>
         <path d="M16 4a3 3 0 0 1 0 6"/>
         <path d="M18 14a5 5 0 0 1 3 5v2"/>',

    'search' =>
        '<circle cx="10.5" cy="10.5" r="6.5"/>
         <path d="m16 16 5 5"/>',

    'mail' =>
        '<rect x="3" y="5" width="18" height="14"
            rx="2"/>
         <path d="m3 7 9 6 9-6"/>',

    'phone' =>
        '<path d="M7 3H4a1 1 0 0 0-1 1
            c0 9 8 17 17 17a1 1 0 0 0 1-1v-3
            l-5-2-2 2a14 14 0 0 1-7-7l2-2z"/>',

    'message-circle' =>
        '<path d="M21 11.5a9 9 0 0 1-9 9
            9 9 0 0 1-4-.9L3 21l1.4-4.6
            A9 9 0 1 1 21 11.5z"/>
         <path d="M8 11h8M8 15h5"/>',

    'clock' =>
        '<circle cx="12" cy="12" r="9"/>
         <path d="M12 7v5l3 2"/>',

    'bell' =>
        '<path d="M18 8a6 6 0 0 0-12 0
            c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
         <path d="M10 21h4"/>',

    'heart' =>
        '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0
            L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8
            L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z"/>'
];

$renderIcon = static function ($name, $size = 24)
    use ($iconPaths) {

    $path = $iconPaths[$name]
        ?? $iconPaths['message-circle'];

    return '<svg xmlns="http://www.w3.org/2000/svg"
        width="' . (int) $size . '"
        height="' . (int) $size . '"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.6"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true">'
        . $path .
        '</svg>';
};

// ==================================================
// QUICK ACTIONS
// ==================================================

$quickActions = [
    [
        'title' => 'My orders',
        'description' => 'View orders and delivery updates.',
        'icon' => 'package',
        'route' => 'account_orders'
    ],
    [
        'title' => 'My appointments',
        'description' => 'Manage your upcoming bookings.',
        'icon' => 'calendar',
        'route' => 'account_appointments'
    ],
    [
        'title' => 'My account',
        'description' => 'Manage your personal information.',
        'icon' => 'shield',
        'route' => 'account'
    ],
    [
        'title' => 'My notifications',
        'description' => 'Keep up with important updates.',
        'icon' => 'bell',
        'route' => 'account_notifications'
    ]
];

?>

<main class="help-page"
      data-help-centre
      data-search-route="<?= e($searchRoute ?? 'faq_search') ?>"
      data-logged-in="<?= $isCustomer ? '1' : '0' ?>">

    <!-- ==========================================
         01. HERO & SEARCH
    =========================================== -->

    <section class="help-hero">

        <img
            class="help-hero__image"
            src="<?= e($banner) ?>"
            alt=""
            fetchpriority="high"
            data-fallback="<?= e($placeholder) ?>"
        >

        <div class="help-hero__overlay"></div>

        <div class="container help-hero__content">

            <nav class="breadcrumbs"
                 aria-label="Breadcrumb">

                <a href="<?= e(url('home')) ?>">
                    Home
                </a>

                <span aria-hidden="true">/</span>

                <span aria-current="page">
                    Help Centre
                </span>

            </nav>

            <span class="information-eyebrow">
                HERE FOR EVERY LITTLE MOMENT
            </span>

            <h1>
                How can we
                <em>help you today?</em>
            </h1>

            <p>
                From your first purchase to your pet's
                everyday needs, find the answers and
                support you need in one place.
            </p>

            <form
                class="help-search-form"
                id="help-search-form"
                action="<?= e(BASE_URL . '/') ?>"
                method="GET"
                role="search"
                data-help-search-form
            >

                <input type="hidden"
                       name="page"
                       value="help_centre">

                <label class="help-visually-hidden"
                       for="help-search">
                    Search help articles and questions
                </label>

                <div class="help-search-input">

                    <?= $renderIcon('search', 23) ?>

                    <input
                        type="search"
                        id="help-search"
                        name="search"
                        value="<?= e($searchQuery) ?>"
                        placeholder="What do you need help with?"
                        maxlength="150"
                        autocomplete="off"
                        data-help-search-input
                    >

                    <button
                        class="btn btn-primary"
                        type="submit"
                    >
                        Search
                    </button>

                </div>

            </form>

            <div class="help-popular-searches">

                <span>Popular searches:</span>

                <?php foreach (
                    ['Delivery', 'Payment', 'Appointments']
                    as $term
                ): ?>

                    <a href="<?= e(
                        url('help_centre', [
                            'search' => $term
                        ]) . '#help-search-results'
                    ) ?>">
                        <?= e($term) ?>
                    </a>

                <?php endforeach; ?>

            </div>

        </div>

    </section>


    <!-- ==========================================
         02. HELP NAVIGATION
    =========================================== -->

    <div class="container help-navigation">

        <nav class="help-tabs"
             aria-label="Help Centre navigation">

            <a class="help-tab is-active"
               href="#help-topics">
                Support topics
            </a>

            <a class="help-tab"
               href="#help-questions">
                Popular questions
            </a>

            <a class="help-tab"
               href="#help-history">
                My enquiries
            </a>

            <a class="help-tab"
               href="#help-contact">
                Contact support
            </a>

        </nav>

    </div>


    <!-- ==========================================
         03. SEARCH RESULTS
    =========================================== -->

    <section
        class="container help-search-results"
        id="help-search-results"
        data-help-search-results
        <?= !$hasSearch ? 'hidden' : '' ?>
    >

        <div class="information-section-heading">

            <div>

                <span class="information-eyebrow">
                    FIND YOUR ANSWER
                </span>

                <h2>Search results</h2>

                <p data-help-results-summary>

                    <?= count($searchResults) ?>
                    matching
                    <?= count($searchResults) === 1
                        ? 'question'
                        : 'questions' ?>

                    <?php if ($searchQuery !== ''): ?>
                        for “<?= e($searchQuery) ?>”
                    <?php endif; ?>.

                </p>

            </div>

            <a
                class="information-text-link"
                href="<?= e(url('help_centre')) ?>"
                data-help-clear-search
            >
                Clear search &times;
            </a>

        </div>

        <?php if (!empty($faqCategories)): ?>

            <div class="help-category-filter">

                <label for="help-category">
                    Filter by category
                </label>

                <select
                    id="help-category"
                    name="category"
                    form="help-search-form"
                    data-help-category
                >

                    <option value="">
                        All categories
                    </option>

                    <?php foreach (
                        $faqCategories as $category
                    ): ?>

                        <?php if (!is_string($category)) {
                            continue;
                        } ?>

                        <option
                            value="<?= e($category) ?>"
                            <?= $selectedCategory === $category
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e($category) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <button
                    type="submit"
                    form="help-search-form"
                    class="btn btn-outline"
                >
                    Apply
                </button>

            </div>

        <?php endif; ?>

        <div
            class="help-search-feedback"
            data-help-search-feedback
            role="status"
            aria-live="polite"
            hidden
        ></div>

        <div class="help-results-list"
             data-help-results-list>

            <?php if (empty($searchResults)): ?>

                <div class="help-empty-state">

                    <span class="help-empty-state__icon">
                        <?= $renderIcon('search', 34) ?>
                    </span>

                    <h3>No matching questions</h3>

                    <p>
                        Try a different keyword or contact
                        our team for further assistance.
                    </p>

                    <a class="btn btn-primary"
                       href="<?= e($contactUrl) ?>">
                        Contact support
                    </a>

                </div>

            <?php else: ?>

                <?php foreach ($searchResults as $faq): ?>

                    <details class="help-question">

                        <summary>

                            <div>

                                <span class="help-question__category">
                                    <?= e(
                                        $faq['category']
                                        ?? 'General'
                                    ) ?>
                                </span>

                                <strong>
                                    <?= e(
                                        $faq['question'] ?? ''
                                    ) ?>
                                </strong>

                            </div>

                            <span
                                class="help-question__toggle"
                                aria-hidden="true"
                            ></span>

                        </summary>

                        <div class="help-question__answer">

                            <p>
                                <?= nl2br(e(
                                    $faq['answer'] ?? ''
                                )) ?>
                            </p>

                        </div>

                    </details>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </section>


    <!-- ==========================================
         04. INTRODUCTION
    =========================================== -->

    <section class="container help-introduction">

        <div class="help-introduction__content">

            <span class="information-eyebrow">
                SUPPORT MADE SIMPLE
            </span>

            <h2>
                A little guidance.
                <em>A lot of reassurance.</em>
            </h2>

            <p>
                Caring for your pet should be a joyful
                experience. Whether you have a question
                about an order, need assistance with
                a booking or simply want to understand
                our services better, we are here to help.
            </p>

        </div>

        <div class="help-introduction__values">

            <article class="help-value">

                <span>01</span>

                <div>
                    <h3>Find answers easily</h3>
                    <p>
                        Explore frequently asked questions
                        and dedicated support topics.
                    </p>
                </div>

            </article>

            <article class="help-value">

                <span>02</span>

                <div>
                    <h3>Manage everything in one place</h3>
                    <p>
                        Access your orders, appointments
                        and account information.
                    </p>
                </div>

            </article>

            <article class="help-value">

                <span>03</span>

                <div>
                    <h3>Speak to a real person</h3>
                    <p>
                        Reach out to our team when you
                        need more personalised assistance.
                    </p>
                </div>

            </article>

        </div>

    </section>


    <!-- ==========================================
         05. QUICK ACCOUNT ACTIONS
    =========================================== -->

    <section class="help-quick-section">

        <div class="container">

            <div class="information-section-heading">

                <div>

                    <span class="information-eyebrow">
                        YOUR ACCOUNT, SIMPLIFIED
                    </span>

                    <h2>Quick actions</h2>

                    <p>
                        Go directly to the things
                        you need most.
                    </p>

                </div>

                <?php if (!$loggedIn): ?>

                    <a
                        class="information-text-link"
                        href="<?= e(url('login')) ?>"
                    >
                        Sign in to your account &rarr;
                    </a>

                <?php endif; ?>

            </div>

            <div class="help-quick-grid">

                <?php foreach ($quickActions as $action): ?>

                    <a
                        class="help-quick-card"
                        href="<?= e(url(
                            $isCustomer
                                ? $action['route']
                                : 'login'
                        )) ?>"
                    >

                        <span class="help-quick-card__icon">

                            <?= $renderIcon(
                                $action['icon'],
                                27
                            ) ?>

                        </span>

                        <div class="help-quick-card__body">

                            <h3>
                                <?= e($action['title']) ?>
                            </h3>

                            <p>
                                <?= e($action['description']) ?>
                            </p>

                            <?php if (!$isCustomer): ?>

                                <small>
                                    Customer sign-in required
                                </small>

                            <?php endif; ?>

                        </div>

                        <span
                            class="help-quick-card__arrow"
                            aria-hidden="true"
                        >
                            &rarr;
                        </span>

                    </a>

                <?php endforeach; ?>

            </div>

        </div>

    </section>


    <!-- ==========================================
         06. SUPPORT TOPICS
    =========================================== -->

    <section
        class="container help-topics-section"
        id="help-topics"
    >

        <div class="information-section-heading
                    information-section-heading--centred">

            <span class="information-eyebrow">
                EXPLORE OUR SUPPORT
            </span>

            <h2>
                What do you
                <em>need help with?</em>
            </h2>

            <p>
                Choose a topic below to find the right
                information or manage your request.
            </p>

        </div>

        <div class="help-topics-grid">

            <?php foreach (
                $supportTopics as $index => $topic
            ): ?>

                <article class="help-topic-card">

                    <div class="help-topic-card__top">

                        <span class="help-topic-card__icon">

                            <?= $renderIcon(
                                $topic['icon'] ?? '',
                                30
                            ) ?>

                        </span>

                        <span class="help-topic-card__number">

                            <?= e(str_pad(
                                (string) ($index + 1),
                                2,
                                '0',
                                STR_PAD_LEFT
                            )) ?>

                        </span>

                    </div>

                    <h3>
                        <?= e($topic['title'] ?? '') ?>
                    </h3>

                    <p>
                        <?= e($topic['description'] ?? '') ?>
                    </p>

                    <div class="help-topic-card__footer">

                        <?php if (
                            !empty($topic['requires_login'])
                            && !$isCustomer
                        ): ?>

                            <small class="help-topic-login">

                                <?= $renderIcon('shield', 14) ?>

                                Customer sign-in required

                            </small>

                        <?php endif; ?>

                        <a
                            class="help-topic-card__link"
                            href="<?= e(
                                $topic['url'] ?? $contactUrl
                            ) ?>"
                        >

                            <?= !empty($topic['requires_login'])
                                && !$isCustomer
                                ? 'Sign in to continue'
                                : 'Explore support' ?>

                            <span aria-hidden="true">
                                &rarr;
                            </span>

                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- ==========================================
         07. POPULAR QUESTIONS
    =========================================== -->

    <section
        class="help-questions-section"
        id="help-questions"
    >

        <div class="container help-questions-layout">

            <div class="help-questions-intro">

                <span class="information-eyebrow">
                    GOOD TO KNOW
                </span>

                <h2>
                    A few things
                    <em>you might be wondering.</em>
                </h2>

                <p>
                    Find answers to some of our most
                    frequently asked questions.
                </p>

                <a
                    class="btn btn-outline"
                    href="<?= e(url('faq')) ?>"
                >
                    View all FAQs &rarr;
                </a>

                <div class="help-questions-note">

                    <?= $renderIcon('message-circle', 24) ?>

                    <div>

                        <strong>
                            Can't find your answer?
                        </strong>

                        <p>
                            Our team is available to assist
                            with more specific questions.
                        </p>

                        <a
                            class="information-text-link"
                            href="<?= e($contactUrl) ?>"
                        >
                            Send us a message &rarr;
                        </a>

                    </div>

                </div>

            </div>

            <div class="help-questions-list">

                <?php if (empty($featuredFaqs)): ?>

                    <div class="help-empty-state">

                        <span class="help-empty-state__icon">

                            <?= $renderIcon(
                                'message-circle',
                                32
                            ) ?>

                        </span>

                        <h3>Have a question?</h3>

                        <p>
                            Browse our FAQ page or contact
                            our team for assistance.
                        </p>

                        <a
                            class="btn btn-outline"
                            href="<?= e(url('faq')) ?>"
                        >
                            Browse FAQs
                        </a>

                    </div>

                <?php else: ?>

                    <?php foreach ($featuredFaqs as $faq): ?>

                        <details class="help-question">

                            <summary>

                                <div>

                                    <span class="help-question__category">

                                        <?= e(
                                            $faq['category']
                                            ?? 'General'
                                        ) ?>

                                    </span>

                                    <strong>

                                        <?= e(
                                            $faq['question']
                                            ?? ''
                                        ) ?>

                                    </strong>

                                </div>

                                <span
                                    class="help-question__toggle"
                                    aria-hidden="true"
                                ></span>

                            </summary>

                            <div class="help-question__answer">

                                <p>
                                    <?= nl2br(e(
                                        $faq['answer'] ?? ''
                                    )) ?>
                                </p>

                            </div>

                        </details>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <!-- ==========================================
         08. CUSTOMER SUPPORT HISTORY
    =========================================== -->

    <section
        class="container help-history-section"
        id="help-history"
    >

        <div class="information-section-heading">

            <div>

                <span class="information-eyebrow">
                    YOUR SUPPORT JOURNEY
                </span>

                <h2>
                    My support enquiries
                </h2>

                <p>
                    Keep track of your messages and
                    responses from our team.
                </p>

            </div>

            <?php if ($canContact): ?>

                <a
                    class="btn btn-primary"
                    href="<?= e($contactUrl) ?>"
                >
                    New enquiry &rarr;
                </a>

            <?php endif; ?>

        </div>

        <?php if (!$isCustomer): ?>

            <div class="help-history-guest">

                <span class="help-history-guest__icon">

                    <?= $renderIcon('shield', 36) ?>

                </span>

                <div>

                    <h3>
                        <?= $loggedIn
                            ? 'Customer account required'
                            : 'Your enquiries, all together.' ?>
                    </h3>

                    <p>
                        Sign in with a customer account
                        to view your previous messages,
                        enquiry statuses and team responses.
                    </p>

                </div>

                <?php if (!$loggedIn): ?>

                    <div class="help-history-guest__actions">

                        <a
                            class="btn btn-primary"
                            href="<?= e(url('login')) ?>"
                        >
                            Sign in
                        </a>

                        <a
                            class="btn btn-outline"
                            href="<?= e(url('register')) ?>"
                        >
                            Create an account
                        </a>

                    </div>

                <?php endif; ?>

            </div>

        <?php else: ?>

            <div class="help-history-welcome">

                <div>

                    <strong>
                        Welcome, <?= e(
                            $customer['name'] ?? 'Customer'
                        ) ?>
                    </strong>

                    <p>
                        Your most recent support
                        enquiries appear below.
                    </p>

                </div>

                <span class="help-history-count">

                    <?= count($supportMessages) ?>

                    <?= count($supportMessages) === 1
                        ? 'enquiry'
                        : 'enquiries' ?>

                </span>

            </div>

            <?php if (empty($supportMessages)): ?>

                <div class="help-empty-state">

                    <span class="help-empty-state__icon">

                        <?= $renderIcon(
                            'message-circle',
                            36
                        ) ?>

                    </span>

                    <h3>No support enquiries yet</h3>

                    <p>
                        When you contact our team using
                        your customer account, your
                        enquiries will appear here.
                    </p>

                    <a
                        class="btn btn-primary"
                        href="<?= e($contactUrl) ?>"
                    >
                        Send your first enquiry
                    </a>

                </div>

            <?php else: ?>

                <div class="help-history-list">

                    <?php foreach (
                        $supportMessages as $message
                    ): ?>

                        <?php

                        $status = $message['status'] ?? '';

                        $statusClass = isset(
                            $statusLabels[$status]
                        ) ? $status : 'unknown';

                        $statusLabel =
                            $statusLabels[$status]
                            ?? 'Status unavailable';

                        $sourceLabel =
                            $sourceLabels[
                                $message['source'] ?? ''
                            ] ?? 'General support';

                        $response = trim(
                            $message['admin_response'] ?? ''
                        );

                        ?>

                        <details
                            class="help-history-card"
                            data-help-history-card
                        >

                            <summary class="help-history-card__summary">

                                <span class="help-history-card__icon">

                                    <?= $renderIcon(
                                        'message-circle',
                                        25
                                    ) ?>

                                </span>

                                <div class="help-history-card__identity">

                                    <div class="help-history-card__meta">

                                        <span>
                                            Enquiry
                                            #<?= (int) (
                                                $message['id']
                                                ?? 0
                                            ) ?>
                                        </span>

                                        <span aria-hidden="true">
                                            &middot;
                                        </span>

                                        <span>
                                            <?= e($sourceLabel) ?>
                                        </span>

                                    </div>

                                    <h3>

                                        <?= e(
                                            $message['subject']
                                            ?? 'Support enquiry'
                                        ) ?>

                                    </h3>

                                    <small>

                                        <?= e($formatDate(
                                            $message['created_at']
                                            ?? null
                                        )) ?>

                                    </small>

                                </div>

                                <span
                                    class="help-status
                                           help-status--<?= e(
                                               $statusClass
                                           ) ?>"
                                >

                                    <span
                                        class="help-status__dot"
                                        aria-hidden="true"
                                    ></span>

                                    <?= e($statusLabel) ?>

                                </span>

                                <span
                                    class="help-history-card__toggle"
                                    aria-hidden="true"
                                ></span>

                            </summary>

                            <div class="help-history-card__content">

                                <div class="help-message">

                                    <div class="help-message__heading">

                                        <strong>Your message</strong>

                                        <small>

                                            <?= e($formatDate(
                                                $message['created_at']
                                                ?? null
                                            )) ?>

                                        </small>

                                    </div>

                                    <p>

                                        <?= nl2br(e(
                                            $message['message']
                                            ?? ''
                                        )) ?>

                                    </p>

                                </div>

                                <?php if ($response !== ''): ?>

                                    <div class="help-message
                                                help-message--response">

                                        <div class="help-message__heading">

                                            <strong>

                                                <?= e(APP_NAME) ?>
                                                Support Team

                                            </strong>

                                            <small>

                                                <?= e($formatDate(
                                                    $message['responded_at']
                                                    ?? null
                                                )) ?>

                                            </small>

                                        </div>

                                        <p>
                                            <?= nl2br(e($response)) ?>
                                        </p>

                                    </div>

                                <?php elseif ($status === 'closed'): ?>

                                    <div class="help-message-pending">

                                        <strong>
                                            This enquiry is closed.
                                        </strong>

                                        <p>
                                            Contact our team if you
                                            require further assistance.
                                        </p>

                                    </div>

                                <?php else: ?>

                                    <div class="help-message-pending">

                                        <?= $renderIcon(
                                            'clock',
                                            21
                                        ) ?>

                                        <div>

                                            <strong>
                                                Awaiting a response
                                            </strong>

                                            <p>
                                                A response will appear
                                                here once our team
                                                has replied.
                                            </p>

                                        </div>

                                    </div>

                                <?php endif; ?>

                                <div class="help-history-card__footer">

                                    <a
                                        class="information-text-link"
                                        href="<?= e($contactUrl) ?>"
                                    >
                                        Need further assistance? &rarr;
                                    </a>

                                </div>

                            </div>

                        </details>

                    <?php endforeach; ?>

                </div>

                <p class="help-history-note">
                    Showing up to your 10 most recent
                    support enquiries.
                </p>

            <?php endif; ?>

        <?php endif; ?>

    </section>


    <!-- ==========================================
         09. DIRECT CUSTOMER SUPPORT
    =========================================== -->

    <section
        class="help-contact-section"
        id="help-contact"
    >

        <div class="container">

            <div class="information-section-heading
                        information-section-heading--centred">

                <span class="information-eyebrow">
                    REAL PEOPLE. GENUINE CARE.
                </span>

                <h2>
                    We're here
                    <em>when you need us.</em>
                </h2>

                <p>
                    Choose the contact method that
                    works best for you.
                </p>

            </div>

            <div class="help-contact-layout">

                <article class="help-contact-image">

                    <img
                        src="<?= e($helpImage) ?>"
                        alt="Pet care and customer assistance"
                        loading="lazy"
                        data-fallback="<?= e($placeholder) ?>"
                    >

                    <div class="help-contact-image__overlay"></div>

                    <div class="help-contact-image__caption">

                        <span>
                            <?= $renderIcon('heart', 27) ?>
                        </span>

                        <div>

                            <h3>
                                Every question matters.
                            </h3>

                            <p>
                                Because every pet matters.
                            </p>

                        </div>

                    </div>

                </article>

                <div class="help-contact-channels">

                    <?php if ($validEmail): ?>

                        <article class="help-channel-card">

                            <span class="help-channel-card__icon">
                                <?= $renderIcon('mail', 25) ?>
                            </span>

                            <div>

                                <h3>Email us</h3>

                                <p>
                                    Send us your questions
                                    or detailed enquiries.
                                </p>

                                <a href="<?= e(
                                    'mailto:' . $email
                                ) ?>">
                                    <?= e($email) ?>
                                </a>

                            </div>

                        </article>

                    <?php endif; ?>

                    <?php if ($validPhone): ?>

                        <article class="help-channel-card">

                            <span class="help-channel-card__icon">
                                <?= $renderIcon('phone', 25) ?>
                            </span>

                            <div>

                                <h3>Call our team</h3>

                                <p>
                                    Speak directly with
                                    our customer support team.
                                </p>

                                <a href="<?= e(
                                    'tel:' . $phoneNumber
                                ) ?>">
                                    <?= e($phone) ?>
                                </a>

                            </div>

                        </article>

                    <?php endif; ?>

                    <?php if ($validWhatsapp): ?>

                        <article class="help-channel-card">

                            <span class="help-channel-card__icon">

                                <?= $renderIcon(
                                    'message-circle',
                                    25
                                ) ?>

                            </span>

                            <div>

                                <h3>WhatsApp</h3>

                                <p>
                                    Reach out through
                                    our WhatsApp channel.
                                </p>

                                <a
                                    href="<?= e(
                                        'https://wa.me/'
                                        . $whatsappNumber
                                    ) ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    Start a conversation &rarr;
                                </a>

                            </div>

                        </article>

                    <?php endif; ?>

                    <article class="help-channel-card">

                        <span class="help-channel-card__icon">

                            <?= $renderIcon(
                                'message-circle',
                                25
                            ) ?>

                        </span>

                        <div>

                            <h3>Online enquiry</h3>

                            <p>
                                Submit a message directly
                                through our website.
                            </p>

                            <a href="<?= e($contactUrl) ?>">
                                Contact our team &rarr;
                            </a>

                        </div>

                    </article>

                    <?php if (!$hasContactChannels): ?>

                        <p class="help-contact-note">
                            Additional contact channels
                            will appear here when available.
                            You can still use our online
                            enquiry form.
                        </p>

                    <?php endif; ?>

                    <?php if ($businessHours !== ''): ?>

                        <div class="help-business-hours">

                            <?= $renderIcon('clock', 23) ?>

                            <div>

                                <strong>Business hours</strong>

                                <p>
                                    <?= nl2br(e($businessHours)) ?>
                                </p>

                            </div>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </section>


    <!-- ==========================================
         10. SUPPORT PROCESS
    =========================================== -->

    <section class="container help-process-section">

        <div class="information-section-heading
                    information-section-heading--centred">

            <span class="information-eyebrow">
                WHAT HAPPENS NEXT?
            </span>

            <h2>
                Getting help
                <em>is simple.</em>
            </h2>

        </div>

        <div class="help-process-grid">

            <article class="help-process-card">

                <span class="help-process-card__number">
                    01
                </span>

                <h3>Tell us what you need</h3>

                <p>
                    Choose a support topic or send
                    a detailed message explaining
                    your question or concern.
                </p>

            </article>

            <article class="help-process-card">

                <span class="help-process-card__number">
                    02
                </span>

                <h3>Our team reviews it</h3>

                <p>
                    Your enquiry is reviewed so that
                    our team can provide appropriate
                    information or assistance.
                </p>

            </article>

            <article class="help-process-card">

                <span class="help-process-card__number">
                    03
                </span>

                <h3>Receive your response</h3>

                <p>
                    Signed-in customers can return
                    to the Help Centre to check their
                    enquiry status and staff responses.
                </p>

            </article>

        </div>

    </section>


    <!-- ==========================================
         11. VETERINARY & SECURITY NOTICES
    =========================================== -->

    <section class="container help-notices-section">

        <article class="help-notice help-notice--care">

            <span class="help-notice__icon">
                <?= $renderIcon('heart', 27) ?>
            </span>

            <div>

                <h3>Is your pet experiencing an emergency?</h3>

                <p>
                    Our online support channels are not
                    emergency veterinary services. If your
                    pet is seriously injured, struggling
                    to breathe or showing other urgent
                    symptoms, contact a qualified
                    veterinarian immediately.
                </p>

            </div>

        </article>

        <article class="help-notice help-notice--security">

            <span class="help-notice__icon">
                <?= $renderIcon('shield', 27) ?>
            </span>

            <div>

                <h3>Keep your information secure</h3>

                <p>
                    Never include your password, payment
                    card details, mobile money PIN or
                    one-time verification codes in
                    support messages.
                </p>

            </div>

        </article>

    </section>


    <!-- ==========================================
         12. FINAL CALL TO ACTION
    =========================================== -->

    <section class="container help-final-section">

        <div class="help-final-cta">

            <div>

                <span class="information-eyebrow">
                    LET'S FIND A SOLUTION
                </span>

                <h2>
                    A helping hand for you.
                    A little extra love for your pet.
                </h2>

                <p>
                    Whatever your question, we're here
                    to make your experience with
                    <?= e(APP_NAME) ?> a little easier.
                </p>

            </div>

            <div class="help-final-cta__actions">

                <a
                    class="btn btn-primary"
                    href="<?= e($contactUrl) ?>"
                >
                    Contact support &rarr;
                </a>

                <a
                    class="btn btn-outline"
                    href="<?= e(url('ask_our_team')) ?>"
                >
                    Ask our team
                </a>

            </div>

        </div>

    </section>

</main>
