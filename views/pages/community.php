
<?php

$galleryItems = $galleryItems ?? [];
$featuredGallery = $featuredGallery ?? [];
$categories = $categories ?? [];
$filters = $filters ?? [];
$pagination = $pagination ?? [];
$customer = $customer ?? [];
$settings = $settings ?? [];
$canSubmit = $canSubmit ?? false;
$activeSection = $activeSection ?? 'gallery';

$submissionTypes = $submissionTypes ?? [
    'membership' => 'Community Membership',
    'collaboration' => 'Collaboration',
    'volunteering' => 'Volunteering',
    'partnership' => 'Partnership'
];

$currentPage = max(
    1,
    (int) ($pagination['current_page'] ?? 1)
);

$totalPages = max(
    1,
    (int) ($pagination['total_pages'] ?? 1)
);

$totalItems = (int) (
    $pagination['total_items'] ?? count($galleryItems)
);

$placeholder = asset(
    'images/placeholders/product-placeholder.svg'
);

$banner = asset(
    'images/community/community-banner.jpg'
);

$filterValue = static function ($key) use ($filters) {
    return is_scalar($filters[$key] ?? null)
        ? (string) $filters[$key]
        : '';
};

$mediaUrl = static function ($path) {

    if (!is_string($path)) {
        return '';
    }

    $path = ltrim(trim($path), '/');

    if (
        strpos($path, '..') !== false ||
        !preg_match(
            '#^(assets/|uploads/gallery/)[a-zA-Z0-9_./-]+$#D',
            $path
        )
    ) {
        return '';
    }

    return BASE_URL . '/' . $path;
};

$galleryLink = static function ($changes = [])
    use ($filters) {

    $parameters = array_merge(
        $filters,
        ['section' => 'gallery'],
        $changes
    );

    foreach ($parameters as $key => $value) {
        if ($value === '' || $value === null) {
            unset($parameters[$key]);
        }
    }

    return url('community', $parameters)
        . '#community-gallery';
};

$opportunities = [
    'membership' => [
        'number' => '01',
        'icon' => '♡',
        'title' => 'Become a member',
        'description' =>
            'Connect with fellow pet lovers, share experiences '
            . 'and become part of a community that celebrates '
            . 'responsible pet ownership.',
        'button' => 'Join Our Community'
    ],

    'volunteering' => [
        'number' => '02',
        'icon' => '✦',
        'title' => 'Give a little time',
        'description' =>
            'Express your interest in supporting community '
            . 'activities, animal welfare initiatives and '
            . 'pet care awareness.',
        'button' => 'Become a Volunteer'
    ],

    'collaboration' => [
        'number' => '03',
        'icon' => '◎',
        'title' => 'Create together',
        'description' =>
            'Are you a creator, photographer, pet enthusiast '
            . 'or animal welfare advocate? Share your ideas '
            . 'for working together.',
        'button' => 'Propose a Collaboration'
    ],

    'partnership' => [
        'number' => '04',
        'icon' => '◇',
        'title' => 'Build something bigger',
        'description' =>
            'We welcome conversations with organisations '
            . 'and businesses interested in improving '
            . 'the lives of pets and their owners.',
        'button' => 'Explore Partnerships'
    ]
];

$selectedType = $activeSection === 'collaboration'
    ? 'collaboration'
    : 'membership';

$requestedType = $_GET['type'] ?? '';

if (
    is_string($requestedType) &&
    isset($submissionTypes[$requestedType])
) {
    $selectedType = $requestedType;
}

/*
 * Shared gallery card renderer.
 * Only published records are supplied by the controller.
 */

$renderGalleryCard = static function ($item)
    use ($mediaUrl, $placeholder) {

    $id = (int) ($item['id'] ?? 0);

    $title = trim(
        (string) ($item['title'] ?? 'Community moment')
    );

    $description = trim(
        (string) ($item['description'] ?? '')
    );

    $category = trim(
        (string) ($item['category'] ?? '')
    );

    $isVideo = ($item['media_type'] ?? '') === 'video';

    $media = $mediaUrl($item['media_path'] ?? '');

    $thumbnail = $mediaUrl(
        $item['thumbnail'] ?? ''
    );

    $preview = $isVideo
        ? ($thumbnail ?: $placeholder)
        : ($media ?: $placeholder);

    $alt = trim(
        (string) ($item['alt_text'] ?? '')
    ) ?: $title;

    ?>

    <article
        class="community-gallery-card"
        data-gallery-card
        data-gallery-id="<?= e($id) ?>"
    >

        <div class="community-gallery-card__media">

            <?php if ($media !== ''): ?>

                <button
                    type="button"
                    class="community-gallery-card__button"
                    data-gallery-open
                    data-gallery-id="<?= e($id) ?>"
                    data-gallery-type="<?= $isVideo
                        ? 'video'
                        : 'image' ?>"
                    data-gallery-source="<?= e($media) ?>"
                    data-gallery-title="<?= e($title) ?>"
                    data-gallery-description="<?= e($description) ?>"
                    data-gallery-alt="<?= e($alt) ?>"
                    aria-label="View <?= e($title) ?>"
                >

                    <img
                        src="<?= e($preview) ?>"
                        alt="<?= e($alt) ?>"
                        loading="lazy"
                        decoding="async"
                        data-fallback="<?= e($placeholder) ?>"
                    >

                    <span class="community-gallery-card__overlay">
                    </span>

                    <span class="community-gallery-card__expand">

                        <?php if ($isVideo): ?>

                            <svg
                                viewBox="0 0 24 24"
                                fill="currentColor"
                                aria-hidden="true"
                            >
                                <path d="M8 5v14l11-7z"/>
                            </svg>

                        <?php else: ?>

                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                aria-hidden="true"
                            >
                                <path d="M8 3H3v5M16 3h5v5
                                         M3 16v5h5M21 16v5h-5"/>
                            </svg>

                        <?php endif; ?>

                    </span>

                </button>

            <?php else: ?>

                <img
                    src="<?= e($placeholder) ?>"
                    alt="Media unavailable"
                    loading="lazy"
                >

            <?php endif; ?>

            <div class="community-gallery-card__badges">

                <span class="community-media-type">
                    <?= $isVideo ? 'Video' : 'Photograph' ?>
                </span>

                <?php if (!empty($item['is_featured'])): ?>

                    <span class="community-gallery-featured">
                        Featured
                    </span>

                <?php endif; ?>

            </div>

        </div>

        <div class="community-gallery-card__body">

            <?php if ($category !== ''): ?>

                <span class="community-gallery-card__category">
                    <?= e($category) ?>
                </span>

            <?php endif; ?>

            <h3><?= e($title) ?></h3>

            <?php if ($description !== ''): ?>

                <p>
                    <?= e(
                        mb_strlen($description) > 120
                            ? mb_substr($description, 0, 120) . '…'
                            : $description
                    ) ?>
                </p>

            <?php endif; ?>

        </div>

    </article>

    <?php
};

?>

<main
    class="community-page"
    data-community-page
    data-active-section="<?= e($activeSection) ?>"
    data-gallery-route="<?= e($searchRoute ?? 'gallery_search') ?>"
    data-submit-route="<?= e($submitRoute ?? 'join_community') ?>"
    data-placeholder="<?= e($placeholder) ?>"
>

    <!-- =========================================
         01. COMMUNITY HERO
    ========================================== -->

    <section class="community-hero">

        <img
            class="community-hero__image"
            src="<?= e($banner) ?>"
            alt="Pet lovers spending time with their companions"
            fetchpriority="high"
            data-fallback="<?= e($placeholder) ?>"
        >

        <div class="community-hero__overlay"></div>

        <div class="container community-hero__content">

            <nav
                class="breadcrumbs"
                aria-label="Breadcrumb"
            >
                <a href="<?= e(url('home')) ?>">Home</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">
                    Gallery &amp; Community
                </span>
            </nav>

            <span class="information-eyebrow">
                GOOD COMPANY. GREAT COMPANIONS.
            </span>

            <h1>
                Life is better
                <em>together.</em>
            </h1>

            <p>
                A little more connection, a little more kindness,
                and a whole lot of love for the companions
                who make our lives extraordinary.
            </p>

            <div class="community-hero__actions">

                <a
                    href="#community-gallery"
                    class="btn btn-primary"
                >
                    Explore Our Gallery
                </a>

                <a
                    href="#join-community"
                    class="btn community-hero__secondary"
                >
                    Be Part of Our Community
                </a>

            </div>

        </div>

        <div class="community-hero__caption">
            <span>01</span>
            <span>Made for pet people.</span>
        </div>

    </section>


    <!-- =========================================
         02. SECTION NAVIGATION
    ========================================== -->

    <div class="community-section-navigation">

        <nav
            class="container community-section-links"
            aria-label="Community sections"
            data-community-navigation
        >

            <a
                href="#community-gallery"
                class="<?= $activeSection === 'gallery'
                    ? 'is-active'
                    : '' ?>"
            >
                Our Gallery
            </a>

            <a
                href="#community-opportunities"
                class="<?= $activeSection === 'collaboration'
                    ? 'is-active'
                    : '' ?>"
            >
                Get Involved
            </a>

            <a
                href="#join-community"
                class="<?= $activeSection === 'join_community'
                    ? 'is-active'
                    : '' ?>"
            >
                Join Our Community
            </a>

            <a
                href="#community-location"
                class="<?= $activeSection === 'location'
                    ? 'is-active'
                    : '' ?>"
            >
                Find Us
            </a>

        </nav>

    </div>


    <!-- =========================================
         03. COMMUNITY INTRODUCTION
    ========================================== -->

    <section class="container community-introduction">

        <div class="community-introduction__content">

            <span class="information-eyebrow">
                MORE THAN A PET SHOP
            </span>

            <h2>
                Different people.
                <em>One shared love.</em>
            </h2>

            <p>
                At <?= e(APP_NAME) ?>, we believe that caring
                for pets is about more than providing products
                and services. It is about building meaningful
                connections between people who share a genuine
                love for animals.
            </p>

            <p>
                Whether you are a first-time pet parent,
                an experienced animal lover or an organisation
                passionate about animal welfare, there is
                a place for you here.
            </p>

            <a
                href="<?= e(url('about')) ?>"
                class="information-text-link"
            >
                Discover Our Story &rarr;
            </a>

        </div>

        <div class="community-introduction__values">

            <article class="community-value">

                <span class="community-value__icon">♡</span>

                <div>
                    <h3>Connection</h3>
                    <p>
                        Bringing pet lovers together through
                        shared experiences and interests.
                    </p>
                </div>

            </article>

            <article class="community-value">

                <span class="community-value__icon">✦</span>

                <div>
                    <h3>Compassion</h3>
                    <p>
                        Encouraging kindness, responsible
                        ownership and animal wellbeing.
                    </p>
                </div>

            </article>

            <article class="community-value">

                <span class="community-value__icon">◎</span>

                <div>
                    <h3>Growth</h3>
                    <p>
                        Creating opportunities to learn,
                        contribute and grow together.
                    </p>
                </div>

            </article>

        </div>

    </section>


    <!-- =========================================
         04. FEATURED GALLERY
    ========================================== -->

    <?php if (
        !empty($featuredGallery) &&
        empty($filters) &&
        $currentPage === 1
    ): ?>

        <section class="community-featured">

            <div class="container">

                <div class="information-section-heading">

                    <div>

                        <span class="information-eyebrow">
                            MOMENTS WORTH KEEPING
                        </span>

                        <h2>Through our lens.</h2>

                        <p>
                            A selection of special moments
                            from our pet-loving world.
                        </p>

                    </div>

                    <a
                        href="#community-gallery"
                        class="btn btn-outline"
                    >
                        View Full Gallery
                    </a>

                </div>

                <div
                    class="community-featured-grid"
                    data-gallery-group="featured"
                >

                    <?php foreach ($featuredGallery as $item): ?>

                        <?php $renderGalleryCard($item); ?>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =========================================
         05. MAIN GALLERY
    ========================================== -->

    <section
        class="container community-gallery"
        id="community-gallery"
    >

        <div class="information-section-heading">

            <div>

                <span class="information-eyebrow">
                    THE LITTLE THINGS
                </span>

                <h2>Our gallery.</h2>

                <p>
                    Explore photographs, videos and memorable
                    moments from our community.
                </p>

            </div>

        </div>


        <!-- Category navigation -->

        <nav
            class="community-gallery-tabs"
            aria-label="Gallery categories"
        >

            <a
                href="<?= e($galleryLink([
                    'category' => null,
                    'p' => null
                ])) ?>"
                class="community-gallery-tab
                    <?= $filterValue('category') === ''
                        ? 'is-active'
                        : '' ?>"
                <?= $filterValue('category') === ''
                    ? 'aria-current="true"'
                    : '' ?>
            >
                All Moments
            </a>

            <?php foreach ($categories as $category): ?>

                <a
                    href="<?= e($galleryLink([
                        'category' => $category,
                        'p' => null
                    ])) ?>"
                    class="community-gallery-tab
                        <?= $filterValue('category') === $category
                            ? 'is-active'
                            : '' ?>"
                    <?= $filterValue('category') === $category
                        ? 'aria-current="true"'
                        : '' ?>
                >
                    <?= e($category) ?>
                </a>

            <?php endforeach; ?>

        </nav>


        <!-- Gallery filters -->

        <form
            class="community-gallery-filters"
            action="<?= e(BASE_URL . '/') ?>"
            method="GET"
            data-gallery-filter-form
        >

            <input
                type="hidden"
                name="page"
                value="community"
            >

            <input
                type="hidden"
                name="section"
                value="gallery"
            >

            <div class="community-filter-field">

                <label for="gallery-search">
                    Search gallery
                </label>

                <div class="community-search-input">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        aria-hidden="true"
                    >
                        <circle cx="11" cy="11" r="7"/>
                        <path d="m16 16 5 5"/>
                    </svg>

                    <input
                        type="search"
                        id="gallery-search"
                        name="search"
                        maxlength="100"
                        value="<?= e($filterValue('search')) ?>"
                        placeholder="Find a special moment..."
                    >

                </div>

            </div>

            <div class="community-filter-field">

                <label for="gallery-category">
                    Category
                </label>

                <select
                    id="gallery-category"
                    name="category"
                >

                    <option value="">All categories</option>

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?= e($category) ?>"
                            <?= $filterValue('category') === $category
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e($category) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="community-filter-field">

                <label for="gallery-media-type">
                    Media type
                </label>

                <select
                    id="gallery-media-type"
                    name="media_type"
                >

                    <option value="">All media</option>

                    <option
                        value="image"
                        <?= $filterValue('media_type') === 'image'
                            ? 'selected'
                            : '' ?>
                    >
                        Photographs
                    </option>

                    <option
                        value="video"
                        <?= $filterValue('media_type') === 'video'
                            ? 'selected'
                            : '' ?>
                    >
                        Videos
                    </option>

                </select>

            </div>

            <label class="community-filter-checkbox">

                <input
                    type="checkbox"
                    name="featured"
                    value="1"
                    <?= !empty($filters['featured'])
                        ? 'checked'
                        : '' ?>
                >

                <span>Featured only</span>

            </label>

            <button
                type="submit"
                class="btn btn-primary"
            >
                Apply Filters
            </button>

        </form>


        <!-- Results toolbar -->

        <div class="community-gallery-toolbar">

            <p
                class="community-gallery-count"
                data-gallery-count
                aria-live="polite"
            >
                <strong><?= e($totalItems) ?></strong>

                <?= $totalItems === 1
                    ? 'moment'
                    : 'moments' ?>

                <?= empty($filters)
                    ? 'in our gallery'
                    : 'matching your filters' ?>
            </p>

            <?php if (!empty($filters)): ?>

                <a
                    href="<?= e(url('community')) ?>#community-gallery"
                    class="information-text-link"
                >
                    Clear all filters
                </a>

            <?php endif; ?>

        </div>


        <!-- Active filters -->

        <?php if (!empty($filters)): ?>

            <div class="community-active-filters">

                <?php foreach ($filters as $key => $value): ?>

                    <?php

                    $filterLabels = [
                        'search' => 'Search',
                        'category' => 'Category',
                        'media_type' => 'Media',
                        'featured' => 'Featured'
                    ];

                    $label = $filterLabels[$key] ?? $key;

                    $displayValue = $key === 'featured'
                        ? 'Yes'
                        : ucfirst((string) $value);

                    ?>

                    <a
                        class="community-filter-tag"
                        href="<?= e($galleryLink([
                            $key => null,
                            'p' => null
                        ])) ?>"
                        aria-label="Remove <?= e($label) ?> filter"
                    >
                        <?= e($label . ': ' . $displayValue) ?>

                        <span aria-hidden="true">&times;</span>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- Gallery loading and error feedback -->

        <div
            class="community-gallery-feedback"
            data-gallery-feedback
            role="status"
            aria-live="polite"
            hidden
        ></div>


        <!-- Gallery results -->

        <div data-gallery-results>

            <?php if (!empty($galleryItems)): ?>

                <div
                    class="community-gallery-grid"
                    data-gallery-grid
                    data-gallery-group="results"
                >

                    <?php foreach ($galleryItems as $item): ?>

                        <?php $renderGalleryCard($item); ?>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="community-gallery-empty">

                    <span class="community-gallery-empty__icon">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            aria-hidden="true"
                        >
                            <rect
                                x="3"
                                y="3"
                                width="18"
                                height="18"
                                rx="3"
                            />
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <path d="m3 17 6-6 4 4 3-3 5 5"/>
                        </svg>

                    </span>

                    <h3>No moments found.</h3>

                    <p>
                        <?= empty($filters)
                            ? 'Our gallery is waiting for its next '
                                . 'special moment. Check back soon.'
                            : 'Try changing your search or filters '
                                . 'to discover more moments.' ?>
                    </p>

                    <?php if (!empty($filters)): ?>

                        <a
                            href="<?= e(url('community')) ?>#community-gallery"
                            class="btn btn-outline"
                        >
                            Reset Filters
                        </a>

                    <?php else: ?>

                        <a
                            href="#join-community"
                            class="btn btn-outline"
                        >
                            Join Our Community
                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>


        <!-- Pagination -->

        <?php if ($totalPages > 1): ?>

            <nav
                class="community-pagination"
                aria-label="Gallery pagination"
                data-gallery-pagination
            >

                <?php if ($currentPage > 1): ?>

                    <a
                        href="<?= e($galleryLink([
                            'p' => $currentPage - 1
                        ])) ?>"
                        aria-label="Previous page"
                    >
                        &larr;
                    </a>

                <?php endif; ?>

                <?php

                $start = max(1, $currentPage - 2);
                $end = min($totalPages, $currentPage + 2);

                ?>

                <?php if ($start > 1): ?>

                    <a href="<?= e($galleryLink(['p' => 1])) ?>">
                        1
                    </a>

                    <?php if ($start > 2): ?>
                        <span>&hellip;</span>
                    <?php endif; ?>

                <?php endif; ?>

                <?php for ($p = $start; $p <= $end; $p++): ?>

                    <a
                        href="<?= e($galleryLink(['p' => $p])) ?>"
                        class="<?= $p === $currentPage
                            ? 'is-active'
                            : '' ?>"
                        <?= $p === $currentPage
                            ? 'aria-current="page"'
                            : '' ?>
                    >
                        <?= e($p) ?>
                    </a>

                <?php endfor; ?>

                <?php if ($end < $totalPages): ?>

                    <?php if ($end < $totalPages - 1): ?>
                        <span>&hellip;</span>
                    <?php endif; ?>

                    <a
                        href="<?= e($galleryLink([
                            'p' => $totalPages
                        ])) ?>"
                    >
                        <?= e($totalPages) ?>
                    </a>

                <?php endif; ?>

                <?php if ($currentPage < $totalPages): ?>

                    <a
                        href="<?= e($galleryLink([
                            'p' => $currentPage + 1
                        ])) ?>"
                        aria-label="Next page"
                    >
                        &rarr;
                    </a>

                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </section>


    <!-- =========================================
         06. COMMUNITY OPPORTUNITIES
    ========================================== -->

    <section
        class="community-opportunities"
        id="community-opportunities"
    >

        <div class="container">

            <div class="information-section-heading
                        information-section-heading--centred">

                <span class="information-eyebrow">
                    MAKE A DIFFERENCE
                </span>

                <h2>Find your place with us.</h2>

                <p>
                    There is more than one way to be part
                    of something meaningful.
                </p>

            </div>

            <div class="community-opportunities-grid">

                <?php foreach (
                    $opportunities as $type => $opportunity
                ): ?>

                    <article class="community-opportunity-card">

                        <div class="community-opportunity-card__top">

                            <span class="community-opportunity-icon">
                                <?= e($opportunity['icon']) ?>
                            </span>

                            <span class="community-opportunity-number">
                                <?= e($opportunity['number']) ?>
                            </span>

                        </div>

                        <h3><?= e($opportunity['title']) ?></h3>

                        <p><?= e($opportunity['description']) ?></p>

                        <a
                            href="<?= e(url('community', [
                                'section' => 'join_community',
                                'type' => $type
                            ])) ?>#join-community"
                            class="community-opportunity-link"
                            data-community-select-type="<?= e($type) ?>"
                        >
                            <?= e($opportunity['button']) ?>
                            <span aria-hidden="true">&rarr;</span>
                        </a>

                    </article>

                <?php endforeach; ?>

            </div>

        </div>

    </section>


    <!-- =========================================
         07. COMMUNITY APPLICATION FORM
    ========================================== -->

    <section
        class="container community-join"
        id="join-community"
    >

        <div class="community-join-layout">

            <div class="community-join-introduction">

                <span class="information-eyebrow">
                    THE START OF SOMETHING GOOD
                </span>

                <h2>
                    Let’s make a
                    <em>little difference.</em>
                </h2>

                <p>
                    Tell us a little about yourself and how
                    you would like to get involved. We would
                    love to hear your ideas.
                </p>

                <div class="community-join-image">

                    <img
                        src="<?= e(asset(
                            'images/community/community-join.jpg'
                        )) ?>"
                        alt="A community member caring for a pet"
                        loading="lazy"
                        data-fallback="<?= e($placeholder) ?>"
                    >

                    <span>
                        Small acts. Meaningful connections.
                    </span>

                </div>

                <div class="community-join-process">

                    <h3>What happens next?</h3>

                    <div class="community-join-step">

                        <span>01</span>

                        <div>
                            <strong>Tell us about yourself</strong>
                            <p>
                                Complete the form with your
                                interests and ideas.
                            </p>
                        </div>

                    </div>

                    <div class="community-join-step">

                        <span>02</span>

                        <div>
                            <strong>Our team reviews your request</strong>
                            <p>
                                We consider your submission
                                and how we can work together.
                            </p>
                        </div>

                    </div>

                    <div class="community-join-step">

                        <span>03</span>

                        <div>
                            <strong>We get in touch</strong>
                            <p>
                                Our team will contact you
                                regarding the next steps.
                            </p>
                        </div>

                    </div>

                </div>

            </div>


            <div class="community-join-card">

                <?php if (!$canSubmit): ?>

                    <div class="community-auth-notice">

                        <span aria-hidden="true">♡</span>

                        <h3>Customer applications only</h3>

                        <p>
                            Community applications are available
                            to guests and customer accounts.
                            Staff accounts cannot submit applications.
                        </p>

                        <a
                            href="<?= e(url('contact')) ?>"
                            class="btn btn-outline"
                        >
                            Contact Our Team
                        </a>

                    </div>

                <?php else: ?>

                    <div class="community-form-heading">

                        <span class="information-eyebrow">
                            WE WOULD LOVE TO MEET YOU
                        </span>

                        <h3>Express your interest.</h3>

                        <p>
                            Fields marked with an asterisk
                            are required.
                        </p>

                    </div>

                    <?php if (!empty($customer)): ?>

                        <div class="community-customer-notice">

                            <span aria-hidden="true">✓</span>

                            <div>

                                <strong>
                                    Welcome, <?= e($customer['name'] ?? '') ?>
                                </strong>

                                <p>
                                    Your name and email address
                                    have been filled using your
                                    customer account.
                                </p>

                            </div>

                        </div>

                    <?php else: ?>

                        <div class="community-guest-notice">

                            Already have an account?

                            <a
                                href="<?= e(url('login')) ?>"
                                class="information-text-link"
                            >
                                Sign in
                            </a>

                            or continue as a guest.

                        </div>

                    <?php endif; ?>


                    <form
                        class="community-form"
                        action="<?= e(url(
                            $submitRoute ?? 'join_community'
                        )) ?>"
                        method="POST"
                        data-community-form
                    >

                        <?= Security::csrfField() ?>


                        <!-- Application type -->

                        <div class="information-form-field">

                            <label for="community-submission-type">
                                How would you like to get involved? *
                            </label>

                            <select
                                id="community-submission-type"
                                name="submission_type"
                                data-community-submission-type
                                required
                            >

                                <?php foreach (
                                    $submissionTypes as $type => $label
                                ): ?>

                                    <option
                                        value="<?= e($type) ?>"
                                        <?= $selectedType === $type
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= e($label) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div
                            class="community-type-description"
                            data-community-type-description
                        >
                            <?= e(
                                $opportunities[$selectedType]['description']
                                ?? ''
                            ) ?>
                        </div>


                        <!-- Personal details -->

                        <div class="community-form-grid">

                            <div class="information-form-field
                                        community-form-field--full">

                                <label for="community-full-name">
                                    Full name *
                                </label>

                                <input
                                    type="text"
                                    id="community-full-name"
                                    name="full_name"
                                    value="<?= e($customer['name'] ?? '') ?>"
                                    minlength="2"
                                    maxlength="150"
                                    autocomplete="name"
                                    placeholder="Your full name"
                                    <?= !empty($customer)
                                        ? 'readonly'
                                        : '' ?>
                                    required
                                >

                            </div>

                            <div class="information-form-field">

                                <label for="community-email">
                                    Email address *
                                </label>

                                <input
                                    type="email"
                                    id="community-email"
                                    name="email"
                                    value="<?= e($customer['email'] ?? '') ?>"
                                    maxlength="255"
                                    autocomplete="email"
                                    placeholder="you@example.com"
                                    <?= !empty($customer)
                                        ? 'readonly'
                                        : '' ?>
                                    required
                                >

                            </div>

                            <div class="information-form-field">

                                <label for="community-phone">
                                    Phone number
                                </label>

                                <input
                                    type="tel"
                                    id="community-phone"
                                    name="phone"
                                    value="<?= e($customer['phone'] ?? '') ?>"
                                    maxlength="16"
                                    pattern="\+?[0-9]{9,15}"
                                    autocomplete="tel"
                                    placeholder="+233XXXXXXXXX"
                                >

                                <small>
                                    Include the country code where
                                    applicable. Do not use spaces.
                                </small>

                            </div>

                            <div class="information-form-field">

                                <label for="community-occupation">
                                    Occupation or organisation
                                </label>

                                <input
                                    type="text"
                                    id="community-occupation"
                                    name="occupation"
                                    maxlength="150"
                                    placeholder="Your role or organisation"
                                >

                            </div>

                            <div class="information-form-field">

                                <label for="community-interests">
                                    Areas of interest
                                </label>

                                <input
                                    type="text"
                                    id="community-interests"
                                    name="interests"
                                    maxlength="150"
                                    placeholder="Pet care, photography..."
                                >

                            </div>

                        </div>


                        <!-- Application message -->

                        <div class="information-form-field">

                            <label
                                for="community-message"
                                data-community-message-label
                            >
                                Tell us about your interest *
                            </label>

                            <textarea
                                id="community-message"
                                name="message"
                                rows="7"
                                minlength="10"
                                maxlength="2000"
                                placeholder="Tell us a little about yourself and how you would like to get involved..."
                                data-community-message
                                required
                            ></textarea>

                            <div class="information-field-meta">

                                <small>
                                    Minimum 10 characters
                                </small>

                                <small
                                    class="information-character-count"
                                    data-community-character-count
                                >
                                    0 / 2000
                                </small>

                            </div>

                        </div>


                        <!-- Required processing consent -->

                        <div class="community-consent-group">

                            <label class="community-consent">

                                <input
                                    type="checkbox"
                                    name="consent"
                                    value="1"
                                    required
                                >

                                <span>

                                    <strong>
                                        Application consent *
                                    </strong>

                                    <small>
                                        I consent to the processing
                                        of my information for the
                                        purpose of reviewing and
                                        responding to this submission.
                                    </small>

                                </span>

                            </label>


                            <!-- Independent marketing consent -->

                            <label class="community-consent">

                                <input
                                    type="checkbox"
                                    name="marketing_consent"
                                    value="1"
                                >

                                <span>

                                    <strong>
                                        Keep me updated
                                    </strong>

                                    <small>
                                        I would like to receive
                                        community news, updates
                                        and promotional communications.
                                        This is optional.
                                    </small>

                                </span>

                            </label>

                        </div>


                        <!-- Submission information -->

                        <div class="community-form-notice">

                            <strong>
                                A little note before submitting
                            </strong>

                            <p>
                                Submitting this form expresses
                                your interest. It does not
                                automatically confirm membership,
                                volunteering or a partnership.
                            </p>

                        </div>


                        <!-- Server response -->

                        <div
                            class="information-form-feedback"
                            data-community-form-feedback
                            role="status"
                            aria-live="polite"
                            tabindex="-1"
                            hidden
                        ></div>


                        <!-- Submit button -->

                        <button
                            type="submit"
                            class="btn btn-primary community-submit"
                            data-community-submit
                            disabled
                        >

                            <span data-community-submit-label>
                                Submit My Interest
                            </span>

                            <span aria-hidden="true">&rarr;</span>

                        </button>

                        <noscript>

                            <p class="community-form-notice">
                                Please enable JavaScript to
                                submit your application.
                            </p>

                        </noscript>

                        <p class="community-form-footnote">
                            Your information will be used to
                            process your submission and contact
                            you regarding your request.
                        </p>

                    </form>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <!-- =========================================
         08. COMMUNITY LOCATION
    ========================================== -->

    <section
        class="community-location"
        id="community-location"
    >

        <div class="container community-location-layout">

            <div class="community-location-image">

                <img
                    src="<?= e(asset(
                        'images/community/community-location.jpg'
                    )) ?>"
                    alt="A welcoming space for pet lovers"
                    loading="lazy"
                    data-fallback="<?= e($placeholder) ?>"
                >

            </div>

            <div class="community-location-content">

                <span class="information-eyebrow">
                    COME SAY HELLO
                </span>

                <h2>
                    Good things happen
                    <em>when we connect.</em>
                </h2>

                <p>
                    Have a question about our community,
                    an upcoming visit or an idea you would
                    like to share? Get in touch with our team.
                </p>

                <div class="community-location-details">

                    <div class="community-location-detail">

                        <span aria-hidden="true">◎</span>

                        <div>

                            <strong>Visit us</strong>

                            <p>
                                Contact our team for our location,
                                directions and visiting arrangements.
                            </p>

                        </div>

                    </div>

                    <div class="community-location-detail">

                        <span aria-hidden="true">♡</span>

                        <div>

                            <strong>Meet our team</strong>

                            <p>
                                Discover the people behind
                                <?= e(APP_NAME) ?>.
                            </p>

                        </div>

                    </div>

                </div>

                <div class="community-location-actions">

                    <a
                        href="<?= e(url('contact')) ?>"
                        class="btn btn-primary"
                    >
                        Contact Us
                    </a>

                    <a
                        href="<?= e(url('about')) ?>"
                        class="btn btn-outline"
                    >
                        Meet Our Team
                    </a>

                </div>

            </div>

        </div>

    </section>


    <!-- =========================================
         09. FINAL CALL TO ACTION
    ========================================== -->

    <section class="container community-final-section">

        <div class="community-final-cta">

            <div>

                <span class="information-eyebrow">
                    FOR THE LOVE OF PETS
                </span>

                <h2>
                    A happier world for pets starts with us.
                </h2>

                <p>
                    Discover thoughtful products, dedicated
                    pet care services and a community that
                    shares your love for animals.
                </p>

            </div>

            <div class="community-final-cta__actions">

                <a
                    href="<?= e(url('services')) ?>"
                    class="btn btn-primary"
                >
                    Explore Our Services
                </a>

                <a
                    href="<?= e(url('shop')) ?>"
                    class="btn btn-outline"
                >
                    Shop Pet Essentials
                </a>

            </div>

        </div>

    </section>


    <!-- =========================================
         10. GALLERY LIGHTBOX
    ========================================== -->

    <dialog
        class="community-gallery-dialog"
        data-gallery-dialog
        aria-labelledby="gallery-dialog-title"
    >

        <div class="community-gallery-dialog__header">

            <span
                class="community-gallery-dialog__counter"
                data-gallery-dialog-counter
                aria-live="polite"
            ></span>

            <button
                type="button"
                class="community-gallery-dialog__close"
                data-gallery-dialog-close
                aria-label="Close gallery viewer"
            >
                &times;
            </button>

        </div>

        <div class="community-gallery-dialog__stage">

            <button
                type="button"
                class="community-gallery-dialog__previous"
                data-gallery-previous
                aria-label="Previous gallery item"
            >
                &larr;
            </button>

            <div
                class="community-gallery-dialog__media"
                data-gallery-dialog-media
            >

                <img
                    data-gallery-dialog-image
                    alt=""
                    hidden
                >

                <video
                    data-gallery-dialog-video
                    controls
                    playsinline
                    preload="metadata"
                    hidden
                ></video>

                <p
                    class="community-gallery-dialog__error"
                    data-gallery-dialog-error
                    role="status"
                    hidden
                >
                    This media could not be loaded.
                </p>

            </div>

            <button
                type="button"
                class="community-gallery-dialog__next"
                data-gallery-next
                aria-label="Next gallery item"
            >
                &rarr;
            </button>

        </div>

        <div class="community-gallery-dialog__caption">

            <h3
                id="gallery-dialog-title"
                data-gallery-dialog-title
            ></h3>

            <p data-gallery-dialog-description></p>

        </div>

    </dialog>

</main>
