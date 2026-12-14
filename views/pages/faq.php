
<?php

// ==============================================
// FAQ PAGE
// Phase 5F.7
// ==============================================

$faqs = $faqs ?? [];
$groupedFaqs = $groupedFaqs ?? [];
$featuredFaqs = $featuredFaqs ?? [];
$categories = $categories ?? [];
$filters = $filters ?? [];

$totalFaqs = (int) ($totalFaqs ?? count($faqs));

$selectedCategory = $selectedCategory ?? '';
$searchQuery = $searchQuery ?? '';

$searchRoute = $searchRoute ?? 'faq_search';
$helpCentreRoute = $helpCentreRoute ?? 'help_centre';
$contactRoute = $contactRoute ?? 'contact';

$featuredOnly = !empty($filters['featured']);

$hasFilters =
    $selectedCategory !== '' ||
    $searchQuery !== '' ||
    $featuredOnly;

$placeholder = asset(
    'images/placeholders/product-placeholder.svg'
);

$banner = asset('images/information/faq-banner.jpg');

$supportImage = asset(
    'images/information/faq-support.jpg'
);


// ==============================================
// FILTER URL HELPER
// ==============================================

$faqLink = static function ($changes = []) use ($filters) {

    $parameters = array_merge($filters, $changes);

    foreach ($parameters as $key => $value) {

        if (
            $value === '' ||
            $value === null ||
            $value === false
        ) {
            unset($parameters[$key]);
        }
    }

    return url('faq', $parameters) . '#faq-results';
};


// ==============================================
// QUICK SUPPORT TOPICS
// ==============================================

$supportTopics = [
    [
        'number' => '01',
        'icon' => 'shopping-bag',
        'title' => 'Shopping & Orders',
        'description' =>
            'Explore products, manage your shopping cart and find information about your orders.',
        'route' => 'shop',
        'label' => 'Explore the shop'
    ],
    [
        'number' => '02',
        'icon' => 'calendar',
        'title' => 'Services & Appointments',
        'description' =>
            'Discover our pet care services and learn how to arrange your next appointment.',
        'route' => 'services',
        'label' => 'Explore services'
    ],
    [
        'number' => '03',
        'icon' => 'heart',
        'title' => 'Finding a Pet',
        'description' =>
            'Find out more about our available pets and the process of making an enquiry.',
        'route' => 'pets',
        'label' => 'Meet our pets'
    ],
    [
        'number' => '04',
        'icon' => 'medical',
        'title' => 'Pet Pharmacy',
        'description' =>
            'Explore pet wellness products and learn about products requiring professional approval.',
        'route' => 'pharmacy',
        'label' => 'Visit the pharmacy'
    ],
    [
        'number' => '05',
        'icon' => 'book',
        'title' => 'Training & Pet Care',
        'description' =>
            'Discover training programmes and educational resources for responsible pet ownership.',
        'route' => 'training',
        'label' => 'Explore training'
    ],
    [
        'number' => '06',
        'icon' => 'user',
        'title' => 'Your Account',
        'description' =>
            'Manage your personal information, pet profiles, orders and service requests.',
        'route' => Auth::validateSession()
            ? 'account'
            : 'login',
        'label' => 'Manage your account'
    ]
];


// ==============================================
// SUPPORT ICON HELPER
// ==============================================

$renderIcon = static function ($icon) {

    $paths = [
        'shopping-bag' =>
            '<path d="M4 7h16l1 14H3L4 7Z"/>
             <path d="M8 8V6a4 4 0 0 1 8 0v2"/>',

        'calendar' =>
            '<rect x="3" y="5" width="18" height="16" rx="2"/>
             <path d="M16 3v4M8 3v4M3 10h18"/>
             <path d="m9 15 2 2 4-4"/>',

        'heart' =>
            '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>',

        'medical' =>
            '<rect x="3" y="5" width="18" height="16" rx="3"/>
             <path d="M8 5V3h8v2M12 9v8M8 13h8"/>',

        'book' =>
            '<path d="M12 7C8 4 4 4 2 5v15c4-1 7 0 10 2"/>
             <path d="M12 7c4-3 8-3 10-2v15c-4-1-7 0-10 2V7Z"/>',

        'user' =>
            '<circle cx="12" cy="8" r="4"/>
             <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>'
    ];

    echo '<svg width="26" height="26"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.6"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true">';

    echo $paths[$icon] ?? $paths['heart'];

    echo '</svg>';
};


// ==============================================
// FAQ ACCORDION HELPER
// ==============================================

$renderFaq = static function ($faq, $prefix = 'faq') {

    $id = (int) ($faq['id'] ?? 0);

    $question = trim(
        (string) ($faq['question'] ?? '')
    );

    $answer = trim(
        (string) ($faq['answer'] ?? '')
    );

    $category = trim(
        (string) ($faq['category'] ?? 'General')
    );

    if ($question === '' || $answer === '') {
        return;
    }

    $elementId = $prefix . '-' . $id;

    ?>

    <details
        class="faq-item"
        id="<?= e($elementId) ?>"
        data-faq-item
        data-faq-id="<?= $id ?>"
    >

        <summary class="faq-item__question">

            <span class="faq-item__question-text">

                <?= e($question) ?>

            </span>

            <span
                class="faq-item__toggle"
                aria-hidden="true"
            >
                <svg
                    width="20"
                    height="20"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                >
                    <path d="M5 12h14"/>
                    <path
                        class="faq-toggle-vertical"
                        d="M12 5v14"
                    />
                </svg>
            </span>

        </summary>

        <div class="faq-item__answer">

            <p><?= nl2br(e($answer)) ?></p>

            <?php if ($prefix === 'featured'): ?>

                <span class="faq-item__category">
                    <?= e($category ?: 'General') ?>
                </span>

            <?php endif; ?>

        </div>

    </details>

    <?php
};

?>

<main
    class="faq-page"
    data-faq-page
    data-search-route="<?= e($searchRoute) ?>"
    data-faq-url="<?= e(url('faq')) ?>"
>


    <!-- ======================================
         01. HERO BANNER
    ======================================= -->

    <section class="faq-hero">

        <img
            class="faq-hero__image"
            src="<?= e($banner) ?>"
            alt="A pet enjoying a peaceful moment"
            fetchpriority="high"
            data-fallback="<?= e($placeholder) ?>"
        >

        <div
            class="faq-hero__overlay"
            aria-hidden="true"
        ></div>

        <div class="container faq-hero__content">

            <nav
                class="breadcrumbs"
                aria-label="Breadcrumb"
            >
                <a href="<?= e(url('home')) ?>">
                    Home
                </a>

                <span aria-hidden="true">/</span>

                <span aria-current="page">
                    FAQs
                </span>
            </nav>

            <span class="information-eyebrow">
                A LITTLE CLARITY GOES A LONG WAY
            </span>

            <h1>
                Curious about
                <em>something?</em>
            </h1>

            <p>
                From your first purchase to caring for
                your newest companion, we are here to
                make every step a little easier.
            </p>

            <form
                class="faq-hero-search"
                action="<?= e(BASE_URL . '/') ?>"
                method="GET"
                role="search"
                data-faq-hero-search
            >

                <input
                    type="hidden"
                    name="page"
                    value="faq"
                >

                <div class="faq-hero-search__input">

                    <svg
                        width="23"
                        height="23"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        aria-hidden="true"
                    >
                        <circle cx="10.5" cy="10.5" r="6.5"/>
                        <path d="m16 16 5 5"/>
                    </svg>

                    <input
                        type="search"
                        name="search"
                        aria-label="Search frequently asked questions"
                        placeholder="What would you like to know?"
                        maxlength="150"
                        value="<?= e($searchQuery) ?>"
                        data-faq-hero-input
                    >

                </div>

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Find answers
                    <span aria-hidden="true">→</span>
                </button>

            </form>

            <div class="faq-hero-suggestions">

                <span>Explore:</span>

                <a href="<?= e($faqLink([
                    'search' => 'delivery',
                    'category' => '',
                    'featured' => null
                ])) ?>">
                    Delivery
                </a>

                <a href="<?= e($faqLink([
                    'search' => 'payment',
                    'category' => '',
                    'featured' => null
                ])) ?>">
                    Payments
                </a>

                <a href="<?= e($faqLink([
                    'search' => 'appointment',
                    'category' => '',
                    'featured' => null
                ])) ?>">
                    Appointments
                </a>

                <a href="<?= e($faqLink([
                    'search' => 'pet',
                    'category' => '',
                    'featured' => null
                ])) ?>">
                    Pet care
                </a>

            </div>

        </div>

    </section>


    <!-- ======================================
         02. SUPPORT INTRODUCTION
    ======================================= -->

    <section class="container faq-introduction">

        <div class="faq-introduction__content">

            <span class="information-eyebrow">
                HERE TO HELP
            </span>

            <h2>
                Good care starts with
                <em>good information.</em>
            </h2>

            <p>
                We understand that every pet owner has
                questions. Whether you are welcoming a
                new companion, shopping for essentials
                or arranging professional care, finding
                the right information should be simple.
            </p>

        </div>

        <div class="faq-introduction__values">

            <article class="faq-introduction-value">

                <span aria-hidden="true">01</span>

                <div>
                    <h3>Clear answers</h3>
                    <p>
                        Helpful information without
                        unnecessary complications.
                    </p>
                </div>

            </article>

            <article class="faq-introduction-value">

                <span aria-hidden="true">02</span>

                <div>
                    <h3>Easy navigation</h3>
                    <p>
                        Find relevant answers by topic
                        or keyword.
                    </p>
                </div>

            </article>

            <article class="faq-introduction-value">

                <span aria-hidden="true">03</span>

                <div>
                    <h3>Personal support</h3>
                    <p>
                        Reach our team when you need
                        additional assistance.
                    </p>
                </div>

            </article>

        </div>

    </section>


    <!-- ======================================
         03. FEATURED QUESTIONS
    ======================================= -->

    <?php if (!$hasFilters && !empty($featuredFaqs)): ?>

        <section
            class="faq-featured-section"
            id="popular-questions"
        >

            <div class="container">

                <div class="faq-featured-layout">

                    <div class="faq-featured-introduction">

                        <span class="information-eyebrow">
                            THE QUESTIONS WE GET MOST
                        </span>

                        <h2>
                            A few things
                            <em>worth knowing.</em>
                        </h2>

                        <p>
                            Start with some of our most
                            helpful questions before
                            exploring the full collection.
                        </p>

                        <a
                            href="#faq-results"
                            class="information-text-link"
                        >
                            Browse all questions
                            <span aria-hidden="true">→</span>
                        </a>

                    </div>

                    <div class="faq-featured-questions">

                        <?php foreach ($featuredFaqs as $faq): ?>

                            <?php $renderFaq(
                                $faq,
                                'featured'
                            ); ?>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- ======================================
         04. FAQ KNOWLEDGE BASE
    ======================================= -->

    <section
        class="container faq-knowledge-section"
        id="faq-results"
    >

        <div class="information-section-heading">

            <div>

                <span class="information-eyebrow">
                    YOUR QUESTIONS, ANSWERED
                </span>

                <h2>
                    Explore our
                    <em>knowledge base.</em>
                </h2>

                <p>
                    Browse by category or search for
                    something specific.
                </p>

            </div>

        </div>

        <div class="faq-knowledge-layout">


            <!-- CATEGORY SIDEBAR -->

            <aside class="faq-sidebar">

                <div class="faq-category-card">

                    <div class="faq-category-heading">

                        <h3>Browse by topic</h3>

                        <span aria-hidden="true">↘</span>

                    </div>

                    <nav
                        class="faq-category-navigation"
                        aria-label="FAQ categories"
                        data-faq-categories
                    >

                        <a
                            href="<?= e($faqLink([
                                'category' => ''
                            ])) ?>"
                            class="faq-category-link
                                <?= $selectedCategory === ''
                                    ? 'is-active'
                                    : '' ?>"
                            data-faq-category=""
                            <?= $selectedCategory === ''
                                ? 'aria-current="true"'
                                : '' ?>
                        >
                            <span>All questions</span>
                            <span aria-hidden="true">→</span>
                        </a>

                        <?php foreach ($categories as $category): ?>

                            <?php
                            $category = (string) $category;

                            $active =
                                $selectedCategory === $category;
                            ?>

                            <a
                                href="<?= e($faqLink([
                                    'category' => $category
                                ])) ?>"
                                class="faq-category-link
                                    <?= $active
                                        ? 'is-active'
                                        : '' ?>"
                                data-faq-category="<?= e($category) ?>"
                                <?= $active
                                    ? 'aria-current="true"'
                                    : '' ?>
                            >

                                <span>
                                    <?= e($category) ?>
                                </span>

                                <span aria-hidden="true">
                                    →
                                </span>

                            </a>

                        <?php endforeach; ?>

                    </nav>

                </div>


                <!-- SIDEBAR SUPPORT CARD -->

                <div class="faq-sidebar-support">

                    <span class="faq-sidebar-support__icon">

                        <svg
                            width="30"
                            height="30"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            aria-hidden="true"
                        >
                            <path d="M21 11a9 9 0 0 1-9 9H4l1.8-4A9 9 0 1 1 21 11Z"/>
                            <path d="M8 10h8M8 14h5"/>
                        </svg>

                    </span>

                    <span class="information-eyebrow">
                        A HUMAN TOUCH
                    </span>

                    <h3>
                        Need a little more help?
                    </h3>

                    <p>
                        Our team is here to help with
                        questions that need a more
                        personal answer.
                    </p>

                    <a
                        href="<?= e(url('ask_our_team')) ?>"
                        class="btn btn-outline"
                    >
                        Ask our team
                    </a>

                </div>

            </aside>


            <!-- MAIN FAQ CONTENT -->

            <div class="faq-results-content">

                <form
                    class="faq-filter-form"
                    method="GET"
                    action="<?= e(BASE_URL . '/') ?>"
                    role="search"
                    data-faq-filter-form
                >

                    <input
                        type="hidden"
                        name="page"
                        value="faq"
                    >

                    <input
                        type="hidden"
                        name="category"
                        value="<?= e($selectedCategory) ?>"
                        data-faq-selected-category
                    >

                    <div class="faq-filter-search">

                        <label for="faq-search">
                            Search questions
                        </label>

                        <div class="faq-filter-search__input">

                            <svg
                                width="20"
                                height="20"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                aria-hidden="true"
                            >
                                <circle cx="10.5" cy="10.5" r="6.5"/>
                                <path d="m16 16 5 5"/>
                            </svg>

                            <input
                                id="faq-search"
                                type="search"
                                name="search"
                                placeholder="Search for an answer..."
                                maxlength="150"
                                value="<?= e($searchQuery) ?>"
                                data-faq-search-input
                            >

                        </div>

                    </div>

                    <label class="faq-featured-filter">

                        <input
                            type="checkbox"
                            name="featured"
                            value="1"
                            <?= $featuredOnly
                                ? 'checked'
                                : '' ?>
                            data-faq-featured-filter
                        >

                        <span>Popular questions only</span>

                    </label>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Search
                    </button>

                </form>


                <!-- RESULTS TOOLBAR -->

                <div class="faq-results-toolbar">

                    <p
                        class="faq-results-count"
                        aria-live="polite"
                        data-faq-results-count
                    >

                        <strong><?= $totalFaqs ?></strong>

                        <?= $totalFaqs === 1
                            ? 'question'
                            : 'questions' ?>

                        <?= $hasFilters
                            ? 'found'
                            : 'available' ?>

                    </p>

                    <a
                        href="<?= e(url('faq')) ?>#faq-results"
                        class="information-text-link"
                        data-faq-clear
                        <?= !$hasFilters ? 'hidden' : '' ?>
                    >
                        Clear filters
                    </a>

                </div>


                <!-- ACTIVE FILTERS -->

                <div
                    class="faq-active-filters"
                    data-faq-active-filters
                    <?= !$hasFilters ? 'hidden' : '' ?>
                >

                    <?php if ($searchQuery !== ''): ?>

                        <a
                            class="faq-filter-tag"
                            href="<?= e($faqLink([
                                'search' => ''
                            ])) ?>"
                            data-faq-remove-filter="search"
                            aria-label="Remove search filter"
                        >
                            Search: <?= e($searchQuery) ?>
                            <span aria-hidden="true">×</span>
                        </a>

                    <?php endif; ?>

                    <?php if ($selectedCategory !== ''): ?>

                        <a
                            class="faq-filter-tag"
                            href="<?= e($faqLink([
                                'category' => ''
                            ])) ?>"
                            data-faq-remove-filter="category"
                            aria-label="Remove category filter"
                        >
                            <?= e($selectedCategory) ?>
                            <span aria-hidden="true">×</span>
                        </a>

                    <?php endif; ?>

                    <?php if ($featuredOnly): ?>

                        <a
                            class="faq-filter-tag"
                            href="<?= e($faqLink([
                                'featured' => null
                            ])) ?>"
                            data-faq-remove-filter="featured"
                            aria-label="Remove popular questions filter"
                        >
                            Popular questions
                            <span aria-hidden="true">×</span>
                        </a>

                    <?php endif; ?>

                </div>


                <!-- AJAX FEEDBACK -->

                <div
                    class="faq-search-feedback"
                    data-faq-search-feedback
                    role="status"
                    aria-live="polite"
                    hidden
                ></div>


                <!-- FAQ GROUPS -->

                <div
                    class="faq-results"
                    data-faq-results
                    aria-busy="false"
                >

                    <?php if (!empty($groupedFaqs)): ?>

                        <?php
                        $groupIndex = 0;
                        ?>

                        <?php foreach ($groupedFaqs as $category => $questions): ?>

                            <?php $groupIndex++; ?>

                            <section
                                class="faq-group"
                                aria-labelledby="faq-group-<?= $groupIndex ?>"
                                data-faq-group
                            >

                                <div class="faq-group-heading">

                                    <div>

                                        <span class="faq-group-number">
                                            <?= e(str_pad(
                                                (string) $groupIndex,
                                                2,
                                                '0',
                                                STR_PAD_LEFT
                                            )) ?>
                                        </span>

                                        <h3 id="faq-group-<?= $groupIndex ?>">

                                            <?= e($category) ?>

                                        </h3>

                                    </div>

                                    <span class="faq-group-count">

                                        <?= count($questions) ?>

                                        <?= count($questions) === 1
                                            ? 'question'
                                            : 'questions' ?>

                                    </span>

                                </div>

                                <div class="faq-group-questions">

                                    <?php foreach ($questions as $faq): ?>

                                        <?php $renderFaq($faq); ?>

                                    <?php endforeach; ?>

                                </div>

                            </section>

                        <?php endforeach; ?>

                    <?php else: ?>


                        <!-- EMPTY STATE -->

                        <div class="faq-empty">

                            <span class="faq-empty__icon">

                                <svg
                                    width="34"
                                    height="34"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                    aria-hidden="true"
                                >
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4"/>
                                    <path d="M12 17h.01"/>
                                </svg>

                            </span>

                            <h3>

                                <?= $hasFilters
                                    ? 'No matching questions'
                                    : 'More answers are coming' ?>

                            </h3>

                            <p>

                                <?= $hasFilters
                                    ? 'Try a different keyword or remove your filters to explore more questions.'
                                    : 'Our knowledge base is being updated. In the meantime, our team is available to assist you.' ?>

                            </p>

                            <div class="faq-empty__actions">

                                <?php if ($hasFilters): ?>

                                    <a
                                        href="<?= e(url('faq')) ?>#faq-results"
                                        class="btn btn-primary"
                                        data-faq-reset
                                    >
                                        Browse all questions
                                    </a>

                                <?php endif; ?>

                                <a
                                    href="<?= e(url($contactRoute)) ?>"
                                    class="btn btn-outline"
                                >
                                    Contact our team
                                </a>

                            </div>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </section>


    <!-- ======================================
         05. QUICK SUPPORT TOPICS
    ======================================= -->

    <section
        class="faq-support-topics"
        id="faq-support-topics"
    >

        <div class="container">

            <div class="information-section-heading
                        information-section-heading--centred">

                <span class="information-eyebrow">
                    FIND WHAT YOU NEED
                </span>

                <h2>
                    A little direction.
                    <em>A lot of support.</em>
                </h2>

                <p>
                    Explore the different areas of our
                    website and find the resources that
                    are most relevant to you.
                </p>

            </div>

            <div class="faq-support-grid">

                <?php foreach ($supportTopics as $topic): ?>

                    <article class="faq-support-card">

                        <div class="faq-support-card__top">

                            <span class="faq-support-card__icon">

                                <?php $renderIcon(
                                    $topic['icon']
                                ); ?>

                            </span>

                            <span class="faq-support-card__number">

                                <?= e($topic['number']) ?>

                            </span>

                        </div>

                        <h3>
                            <?= e($topic['title']) ?>
                        </h3>

                        <p>
                            <?= e($topic['description']) ?>
                        </p>

                        <a
                            href="<?= e(url($topic['route'])) ?>"
                            class="faq-support-card__link"
                        >

                            <?= e($topic['label']) ?>

                            <span aria-hidden="true">→</span>

                        </a>

                    </article>

                <?php endforeach; ?>

            </div>

        </div>

    </section>


    <!-- ======================================
         06. PERSONAL CUSTOMER SUPPORT
    ======================================= -->

    <section class="container faq-personal-support">

        <div class="faq-personal-support__image">

            <img
                src="<?= e($supportImage) ?>"
                alt="A caring pet professional comforting a dog"
                loading="lazy"
                data-fallback="<?= e($placeholder) ?>"
            >

            <div class="faq-personal-support__caption">

                <span aria-hidden="true">♡</span>

                <div>
                    <strong>Care beyond the ordinary.</strong>
                    <small>
                        For you and your companions.
                    </small>
                </div>

            </div>

        </div>

        <div class="faq-personal-support__content">

            <span class="information-eyebrow">
                REAL PEOPLE. GENUINE CARE.
            </span>

            <h2>
                Some questions deserve
                <em>a conversation.</em>
            </h2>

            <p>
                Every pet is different, and sometimes
                a general answer is not quite enough.
                If you need guidance about our products,
                services or your experience with us,
                we would love to hear from you.
            </p>

            <div class="faq-personal-support__options">

                <article class="faq-support-option">

                    <span aria-hidden="true">01</span>

                    <div>

                        <h3>Ask our team</h3>

                        <p>
                            Send us a specific question
                            about our products or services.
                        </p>

                        <a
                            href="<?= e(url('ask_our_team')) ?>"
                            class="information-text-link"
                        >
                            Start a conversation →
                        </a>

                    </div>

                </article>

                <article class="faq-support-option">

                    <span aria-hidden="true">02</span>

                    <div>

                        <h3>Contact customer support</h3>

                        <p>
                            Get assistance with orders,
                            bookings, enquiries and other
                            customer concerns.
                        </p>

                        <a
                            href="<?= e(url($contactRoute)) ?>"
                            class="information-text-link"
                        >
                            Get in touch →
                        </a>

                    </div>

                </article>

            </div>

            <div class="faq-care-notice">

                <strong>A note on your pet's health</strong>

                <p>
                    Our general information does not
                    replace professional veterinary
                    advice. If your pet is unwell or
                    experiencing an emergency, contact
                    a qualified veterinarian promptly.
                </p>

            </div>

        </div>

    </section>


    <!-- ======================================
         07. FINAL CTA
    ======================================= -->

    <section class="container faq-final-section">

        <div class="faq-final-cta">

            <div>

                <span class="information-eyebrow">
                    WE ARE ALWAYS HERE TO HELP
                </span>

                <h2>
                    Still looking for an answer?
                </h2>

                <p>
                    Visit our Help Centre for more
                    resources, useful information and
                    ways to connect with our team.
                </p>

            </div>

            <div class="faq-final-cta__actions">

                <a
                    href="<?= e(url($helpCentreRoute)) ?>"
                    class="btn btn-primary"
                >
                    Visit Help Centre
                    <span aria-hidden="true">→</span>
                </a>

                <a
                    href="<?= e(url($contactRoute)) ?>"
                    class="btn btn-outline"
                >
                    Contact us
                </a>

            </div>

        </div>

    </section>

</main>
