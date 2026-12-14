<?php

/**
 * =============================================
 * brandenpets
 * PHASE 5F.3 — CUSTOMER REVIEWS
 * =============================================
 */

$reviews = $reviews ?? [];
$featuredReviews = $featuredReviews ?? [];
$ratingSummary = $ratingSummary ?? [];
$filters = $filters ?? [];
$pagination = $pagination ?? [];
$myReviews = $myReviews ?? [];
$pageContent = $pageContent ?? [];
$settings = $settings ?? [];

$isLoggedIn = !empty($isLoggedIn);
$canReview = !empty($canReview);
$sort = $sort ?? 'newest';

$submitRoute = $submitRoute ?? 'submit_review';
$updateRoute = $updateRoute ?? 'update_review';
$deleteRoute = $deleteRoute ?? 'delete_review';

$placeholder = asset(
    'images/placeholders/product-placeholder.svg'
);


/* =============================================
   01. CONTENT HELPERS
============================================= */

$textValue = static function ($value, $fallback = '') {

    if (!is_scalar($value)) {
        return $fallback;
    }

    $value = trim((string) $value);

    return $value !== ''
        ? $value
        : $fallback;
};

$businessName = $textValue(
    $settings['business_name'] ?? null,
    APP_NAME
);

$getContent = static function (
    $section,
    $field,
    $fallback = ''
) use ($pageContent, $textValue) {

    return $textValue(
        $pageContent[$section][$field] ?? null,
        $fallback
    );
};

$mediaUrl = static function ($path, $fallback = '') {

    if (!is_string($path)) {
        return $fallback;
    }

    $path = ltrim(trim($path), '/');

    if (
        $path === ''
        || strpos($path, '..') !== false
        || !preg_match(
            '#^(assets|uploads)/[a-zA-Z0-9_./ -]+$#D',
            $path
        )
    ) {
        return $fallback;
    }

    return rtrim(BASE_URL, '/') . '/' . $path;
};

$heroImage = $mediaUrl(
    $pageContent['hero']['image'] ?? null,
    asset('images/reviews/reviews-banner.jpg')
);


/* =============================================
   02. RATING SUMMARY
============================================= */

$totalReviews = max(
    0,
    (int) ($ratingSummary['total_reviews'] ?? 0)
);

$averageRating = max(
    0,
    min(
        5,
        (float) ($ratingSummary['average_rating'] ?? 0)
    )
);

$ratingDistribution = [

    5 => (int) ($ratingSummary['five_star'] ?? 0),

    4 => (int) ($ratingSummary['four_star'] ?? 0),

    3 => (int) ($ratingSummary['three_star'] ?? 0),

    2 => (int) ($ratingSummary['two_star'] ?? 0),

    1 => (int) ($ratingSummary['one_star'] ?? 0)
];

$positiveReviews = max(
    0,
    $ratingDistribution[5] + $ratingDistribution[4]
);

$positivePercentage = $totalReviews > 0
    ? min(
        100,
        (int) round(
            ($positiveReviews / $totalReviews) * 100
        )
    )
    : 0;


/* =============================================
   03. FILTERS AND PAGINATION
============================================= */

$reviewTypes = [

    'business' => 'Business',

    'product' => 'Product',

    'service' => 'Service'
];

$sortOptions = [

    'newest' => 'Most Recent',

    'oldest' => 'Oldest First',

    'highest_rating' => 'Highest Rating',

    'lowest_rating' => 'Lowest Rating'
];

$filterValue = static function (
    $key,
    $fallback = ''
) use ($filters) {

    $value = $filters[$key] ?? $fallback;

    return is_scalar($value)
        ? (string) $value
        : $fallback;
};

$hasFilters = !empty($filters)
    || $sort !== 'newest';

$currentPage = max(
    1,
    (int) ($pagination['current_page'] ?? 1)
);

$totalPages = max(
    1,
    (int) ($pagination['total_pages'] ?? 1)
);

$totalItems = max(
    0,
    (int) (
        $pagination['total_items']
        ?? count($reviews)
    )
);

$pageLink = static function (
    $page
) use ($filters, $sort) {

    return url(
        'reviews',
        array_merge(
            $filters,
            [
                'sort' => $sort,
                'p' => max(1, (int) $page)
            ]
        )
    ) . '#review-results';
};

$removeFilterLink = static function (
    $key
) use ($filters, $sort) {

    $remainingFilters = $filters;

    unset($remainingFilters[$key]);

    return url(
        'reviews',
        array_merge(
            $remainingFilters,
            ['sort' => $sort]
        )
    ) . '#review-results';
};

$activeFilterLabels = [];

foreach ($filters as $key => $value) {

    switch ($key) {

        case 'review_type':

            $activeFilterLabels[$key] =
                $reviewTypes[$value] ?? 'Review Type';

            break;

        case 'rating':

            $activeFilterLabels[$key] =
                (int) $value . ' Star Rating';

            break;

        case 'search':

            $activeFilterLabels[$key] =
                'Search: ' . $value;

            break;

        case 'verified':

            $activeFilterLabels[$key] =
                'Verified Reviews';

            break;
    }
}


/* =============================================
   04. PERSONAL REVIEW HELPERS
============================================= */

$statusLabels = [

    'pending' => 'Awaiting Moderation',

    'approved' => 'Published',

    'rejected' => 'Not Published'
];

$statusDescriptions = [

    'pending' =>
        'Your review is awaiting moderation before publication.',

    'approved' =>
        'Your review is currently visible on our website.',

    'rejected' =>
        'This review has not been published. You may edit and resubmit it.'
];

$hasBusinessReview = false;

foreach ($myReviews as $personalReview) {

    if (
        ($personalReview['review_type'] ?? '')
        === 'business'
    ) {

        $hasBusinessReview = true;

        break;
    }
}

$formatDate = static function ($date) {

    if (!is_string($date) || $date === '') {
        return '';
    }

    $timestamp = strtotime($date);

    return $timestamp !== false
        ? date('d M Y', $timestamp)
        : '';
};

$ratingLabels = [

    1 => 'Very Poor',

    2 => 'Poor',

    3 => 'Average',

    4 => 'Good',

    5 => 'Excellent'
];

?>

<main
    class="reviews-page"
    data-reviews-page
    data-can-review="<?= $canReview ? '1' : '0' ?>"
    data-submit-route="<?= e($submitRoute) ?>"
    data-update-route="<?= e($updateRoute) ?>"
    data-delete-route="<?= e($deleteRoute) ?>"
>


    <!-- =====================================
         01. HERO SECTION
    ====================================== -->

    <section class="reviews-hero">

        <img
            class="reviews-hero__image"
            src="<?= e($heroImage) ?>"
            alt=""
            fetchpriority="high"
            data-fallback="<?= e($placeholder) ?>"
        >

        <div
            class="reviews-hero__overlay"
            aria-hidden="true"
        ></div>

        <div class="container reviews-hero__content">

            <nav
                class="breadcrumbs"
                aria-label="Breadcrumb"
            >

                <a href="<?= e(url('home')) ?>">
                    Home
                </a>

                <span aria-hidden="true">/</span>

                <span aria-current="page">
                    Customer Reviews
                </span>

            </nav>

            <span class="information-eyebrow">

                <?= e($getContent(
                    'hero',
                    'subheading',
                    'REAL PEOPLE. REAL EXPERIENCES.'
                )) ?>

            </span>

            <h1>

                <?php if (!empty(
                    $pageContent['hero']['heading']
                )): ?>

                    <?= e($getContent(
                        'hero',
                        'heading'
                    )) ?>

                <?php else: ?>

                    Little moments.

                    <em>Big love.</em>

                <?php endif; ?>

            </h1>

            <p>

                <?= nl2br(e($getContent(
                    'hero',
                    'content',
                    'Discover the experiences of our pet-loving community and share a little of your own story.'
                ))) ?>

            </p>

            <div class="reviews-hero__actions">

                <a
                    href="#review-results"
                    class="btn btn-primary"
                >
                    Explore Reviews ↗
                </a>

                <a
                    href="#write-review"
                    class="btn reviews-hero__secondary"
                >
                    Write a Review
                </a>

            </div>

        </div>

        <?php if ($totalReviews > 0): ?>

            <div class="reviews-hero__rating">

                <span
                    class="reviews-hero__stars"
                    aria-hidden="true"
                >
                    ★
                </span>

                <strong>

                    <?= number_format($averageRating, 1) ?>

                    <small>/ 5</small>

                </strong>

                <span>

                    <?= number_format($totalReviews) ?>

                    published
                    <?= $totalReviews === 1
                        ? 'review'
                        : 'reviews' ?>

                </span>

            </div>

        <?php endif; ?>

    </section>


    <!-- =====================================
         02. INTRODUCTION
    ====================================== -->

    <section class="container reviews-introduction">

        <div>

            <span class="information-eyebrow">

                <?= e($getContent(
                    'introduction',
                    'subheading',
                    'YOUR VOICE MATTERS'
                )) ?>

            </span>

            <h2>

                <?= e($getContent(
                    'introduction',
                    'heading',
                    'Good experiences deserve to be shared.'
                )) ?>

            </h2>

        </div>

        <p>

            <?= nl2br(e($getContent(
                'introduction',
                'content',
                'Your feedback helps other pet owners make informed decisions and helps us understand where we are doing well and where we can improve.'
            ))) ?>

        </p>

    </section>


    <!-- =====================================
         03. OVERALL RATING SUMMARY
    ====================================== -->

    <section class="container reviews-overview">

        <div class="reviews-overview__layout">


            <!-- Average Rating -->

            <article class="reviews-average">

                <span class="information-eyebrow">
                    OVERALL RATING
                </span>

                <div class="reviews-average__number">

                    <?= $totalReviews > 0
                        ? number_format($averageRating, 1)
                        : '—' ?>

                    <span>/ 5</span>

                </div>

                <div
                    class="reviews-average__stars"
                    role="img"
                    aria-label="<?= e(
                        $totalReviews > 0
                            ? $averageRating . ' out of 5 stars'
                            : 'No ratings yet'
                    ) ?>"
                >

                    <span
                        class="reviews-stars-background"
                        aria-hidden="true"
                    >
                        ★★★★★
                    </span>

                    <span
                        class="reviews-stars-fill"
                        aria-hidden="true"
                        style="width: <?= $averageRating * 20 ?>%"
                    >
                        ★★★★★
                    </span>

                </div>

                <p>

                    <?php if ($totalReviews > 0): ?>

                        Based on
                        <?= number_format($totalReviews) ?>
                        published
                        <?= $totalReviews === 1
                            ? 'review'
                            : 'reviews' ?>

                    <?php else: ?>

                        No published reviews yet.

                    <?php endif; ?>

                </p>

                <a
                    href="#write-review"
                    class="btn btn-primary"
                >
                    Share Your Experience ↗
                </a>

            </article>


            <!-- Rating Distribution -->

            <article class="reviews-distribution">

                <div class="reviews-distribution__heading">

                    <h3>
                        Rating breakdown
                    </h3>

                    <span>
                        All published reviews
                    </span>

                </div>

                <div class="reviews-distribution__rows">

                    <?php foreach (
                        $ratingDistribution as $stars => $count
                    ):

                        $count = max(0, $count);

                        $percentage = $totalReviews > 0
                            ? min(
                                100,
                                round(
                                    ($count / $totalReviews)
                                    * 100,
                                    1
                                )
                            )
                            : 0;

                    ?>

                        <a
                            class="reviews-distribution__row"
                            href="<?= e(url(
                                'reviews',
                                ['rating' => $stars]
                            )) ?>#review-results"
                            aria-label="<?= e(
                                $stars . ' stars: '
                                . $count . ' reviews'
                            ) ?>"
                        >

                            <span class="reviews-distribution__label">

                                <?= $stars ?>

                                <span aria-hidden="true">
                                    ★
                                </span>

                            </span>

                            <span
                                class="reviews-distribution__track"
                                aria-hidden="true"
                            >

                                <span
                                    class="reviews-distribution__fill"
                                    style="width: <?= $percentage ?>%"
                                ></span>

                            </span>

                            <span class="reviews-distribution__count">

                                <?= number_format($count) ?>

                            </span>

                            <span class="reviews-distribution__percentage">

                                <?= $percentage ?>%

                            </span>

                        </a>

                    <?php endforeach; ?>

                </div>

            </article>


            <!-- Positive Rating Percentage -->

            <article class="reviews-positive">

                <span class="reviews-positive__icon"
                      aria-hidden="true">
                    ♡
                </span>

                <?php if ($totalReviews > 0): ?>

                    <strong>
                        <?= $positivePercentage ?>%
                    </strong>

                    <h3>
                        Positive ratings
                    </h3>

                    <p>
                        Published reviews rated
                        four or five stars.
                    </p>

                <?php else: ?>

                    <h3>
                        Every voice counts.
                    </h3>

                    <p>
                        Be among the first to share
                        your experience with us.
                    </p>

                <?php endif; ?>

            </article>

        </div>

    </section>


    <!-- =====================================
         04. FEATURED REVIEWS
    ====================================== -->

    <?php if (
        !empty($featuredReviews)
        && !$hasFilters
        && $currentPage === 1
    ): ?>

        <section class="reviews-featured">

            <div class="container">

                <div class="information-section-heading">

                    <div>

                        <span class="information-eyebrow">
                            COMMUNITY SPOTLIGHT
                        </span>

                        <h2>
                            Words worth sharing.
                        </h2>

                        <p>
                            Selected experiences from
                            our community.
                        </p>

                    </div>

                    <a
                        href="#review-results"
                        class="btn btn-outline"
                    >
                        Browse All Reviews ↗
                    </a>

                </div>

                <div class="reviews-featured-grid">

                    <?php foreach (
                        $featuredReviews as $review
                    ): ?>

                        <?php include ROOT_PATH .
                            '/views/components/review_card.php'; ?>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================
         05. REVIEW RESULTS
    ====================================== -->

    <section
        class="container reviews-results"
        id="review-results"
    >

        <div class="information-section-heading">

            <div>

                <span class="information-eyebrow">
                    FROM OUR COMMUNITY
                </span>

                <h2>
                    Customer experiences.
                </h2>

                <p>
                    Explore published feedback about
                    our business, products and services.
                </p>

            </div>

            <a
                href="#write-review"
                class="btn btn-primary"
            >
                Write a Review +
            </a>

        </div>


        <!-- Review Category Tabs -->

        <nav
            class="reviews-category-tabs"
            aria-label="Review categories"
        >

            <?php

            $categoryTabs = array_merge(
                ['' => 'All Reviews'],
                $reviewTypes
            );

            foreach (
                $categoryTabs as $type => $label
            ):

                $tabFilters = $filters;

                unset($tabFilters['review_type']);

                if ($type !== '') {

                    $tabFilters['review_type'] = $type;
                }

                $tabFilters['sort'] = $sort;

                $isActive =
                    $filterValue('review_type') === $type;

            ?>

                <a
                    class="reviews-category-tab
                    <?= $isActive ? 'is-active' : '' ?>"
                    href="<?= e(url(
                        'reviews',
                        $tabFilters
                    )) ?>#review-results"
                    <?= $isActive
                        ? 'aria-current="page"'
                        : '' ?>
                >

                    <?= e($label) ?>

                </a>

            <?php endforeach; ?>

        </nav>


        <!-- Review Filters -->

        <form
            class="reviews-filter-form"
            action="<?= e(BASE_URL . '/') ?>"
            method="GET"
            data-reviews-filter-form
        >

            <input
                type="hidden"
                name="page"
                value="reviews"
            >

            <?php if ($filterValue('review_type') !== ''): ?>

                <input
                    type="hidden"
                    name="review_type"
                    value="<?= e(
                        $filterValue('review_type')
                    ) ?>"
                >

            <?php endif; ?>

            <div class="reviews-filter-field
                        reviews-filter-field--search">

                <label for="review-search">
                    Search reviews
                </label>

                <div class="reviews-search-input">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        aria-hidden="true"
                    >

                        <circle cx="10.5" cy="10.5" r="6.5"/>

                        <path d="M16 16l5 5"/>

                    </svg>

                    <input
                        type="search"
                        id="review-search"
                        name="search"
                        maxlength="100"
                        value="<?= e(
                            $filterValue('search')
                        ) ?>"
                        placeholder="Search experiences..."
                    >

                </div>

            </div>

            <div class="reviews-filter-field">

                <label for="review-rating-filter">
                    Rating
                </label>

                <select
                    id="review-rating-filter"
                    name="rating"
                >

                    <option value="">
                        All Ratings
                    </option>

                    <?php for ($i = 5; $i >= 1; $i--): ?>

                        <option
                            value="<?= $i ?>"
                            <?= $filterValue('rating')
                                === (string) $i
                                ? 'selected'
                                : '' ?>
                        >

                            <?= $i ?>

                            <?= $i === 1
                                ? 'Star'
                                : 'Stars' ?>

                        </option>

                    <?php endfor; ?>

                </select>

            </div>

            <div class="reviews-filter-field">

                <label for="review-sort">
                    Sort by
                </label>

                <select
                    id="review-sort"
                    name="sort"
                >

                    <?php foreach (
                        $sortOptions as $key => $label
                    ): ?>

                        <option
                            value="<?= e($key) ?>"
                            <?= $sort === $key
                                ? 'selected'
                                : '' ?>
                        >

                            <?= e($label) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <label class="reviews-filter-checkbox">

                <input
                    type="checkbox"
                    name="verified"
                    value="1"
                    <?= $filterValue('verified') === '1'
                        ? 'checked'
                        : '' ?>
                >

                <span>
                    Verified only
                </span>

            </label>

            <button
                type="submit"
                class="btn btn-primary"
            >
                Apply Filters
            </button>

        </form>


        <!-- Results Toolbar -->

        <div class="reviews-results-toolbar">

            <p class="reviews-results-count">

                <strong>

                    <?= number_format($totalItems) ?>

                    <?= $totalItems === 1
                        ? 'review'
                        : 'reviews' ?>

                </strong>

                <?= $hasFilters
                    ? 'matching your selection'
                    : 'published' ?>

            </p>

            <?php if ($hasFilters): ?>

                <a
                    href="<?= e(url('reviews')) ?>#review-results"
                    class="information-text-link"
                >
                    Clear All Filters
                </a>

            <?php endif; ?>

        </div>


        <!-- Active Filters -->

        <?php if (!empty($activeFilterLabels)): ?>

            <div
                class="reviews-active-filters"
                aria-label="Active filters"
            >

                <?php foreach (
                    $activeFilterLabels as $key => $label
                ): ?>

                    <a
                        class="reviews-filter-tag"
                        href="<?= e(
                            $removeFilterLink($key)
                        ) ?>"
                        aria-label="<?= e(
                            'Remove filter: ' . $label
                        ) ?>"
                    >

                        <?= e($label) ?>

                        <span aria-hidden="true">×</span>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- Published Reviews -->

        <?php if (!empty($reviews)): ?>

            <div class="reviews-results-grid">

                <?php foreach ($reviews as $review): ?>

                    <div class="reviews-result-item">

                        <?php include ROOT_PATH .
                            '/views/components/review_card.php'; ?>


                        <!-- Review Attachment -->

                        <?php

                        $reviewImage = $mediaUrl(
                            $review['image'] ?? null
                        );

                        ?>

                        <?php if ($reviewImage !== ''): ?>

                            <div class="reviews-attachment">

                                <button
                                    type="button"
                                    class="reviews-attachment__button"
                                    data-review-image
                                    data-image="<?= e($reviewImage) ?>"
                                    data-image-alt="Customer review photograph"
                                    aria-label="Enlarge review photograph"
                                >

                                    <img
                                        src="<?= e($reviewImage) ?>"
                                        alt="Customer review photograph"
                                        loading="lazy"
                                        data-fallback="<?= e($placeholder) ?>"
                                    >

                                    <span aria-hidden="true">
                                        ↗
                                    </span>

                                </button>

                                <small>
                                    Customer photograph
                                </small>

                            </div>

                        <?php endif; ?>


                        <!-- Business Response -->

                        <?php if (!empty(
                            $review['admin_response']
                        )): ?>

                            <div class="reviews-business-response">

                                <div class="reviews-business-response__heading">

                                    <span aria-hidden="true">
                                        ↳
                                    </span>

                                    <strong>

                                        Response from
                                        <?= e($businessName) ?>

                                    </strong>

                                </div>

                                <p>

                                    <?= nl2br(e(
                                        $review['admin_response']
                                    )) ?>

                                </p>

                            </div>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="reviews-empty">

                <div
                    class="reviews-empty__icon"
                    aria-hidden="true"
                >

                    <svg
                        viewBox="0 0 48 48"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.5"
                    >

                        <path d="M24 4l6 13
                                 14 2-10 10
                                 2 15-12-7
                                 -12 7 2-15
                                 -10-10 14-2Z"/>

                    </svg>

                </div>

                <h3>

                    <?= $hasFilters
                        ? 'No matching reviews.'
                        : 'Every story starts somewhere.' ?>

                </h3>

                <p>

                    <?= $hasFilters
                        ? 'Try changing your filters to discover more customer experiences.'
                        : 'There are no published reviews yet. We would love to hear about your experience.' ?>

                </p>

                <?php if ($hasFilters): ?>

                    <a
                        href="<?= e(url('reviews')) ?>#review-results"
                        class="btn btn-outline"
                    >
                        Clear Filters
                    </a>

                <?php else: ?>

                    <a
                        href="#write-review"
                        class="btn btn-primary"
                    >
                        Share Your Experience
                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>


        <!-- Pagination -->

        <?php if ($totalPages > 1): ?>

            <nav
                class="reviews-pagination"
                aria-label="Review pages"
            >

                <?php if ($currentPage > 1): ?>

                    <a
                        href="<?= e(
                            $pageLink($currentPage - 1)
                        ) ?>"
                        aria-label="Previous page"
                    >
                        ←
                    </a>

                <?php endif; ?>

                <?php

                $startPage = max(
                    1,
                    $currentPage - 2
                );

                $endPage = min(
                    $totalPages,
                    $startPage + 4
                );

                $startPage = max(
                    1,
                    $endPage - 4
                );

                ?>

                <?php if ($startPage > 1): ?>

                    <a href="<?= e($pageLink(1)) ?>">
                        1
                    </a>

                    <?php if ($startPage > 2): ?>

                        <span aria-hidden="true">…</span>

                    <?php endif; ?>

                <?php endif; ?>

                <?php for (
                    $i = $startPage;
                    $i <= $endPage;
                    $i++
                ): ?>

                    <a
                        href="<?= e($pageLink($i)) ?>"
                        class="<?= $i === $currentPage
                            ? 'is-active'
                            : '' ?>"
                        <?= $i === $currentPage
                            ? 'aria-current="page"'
                            : '' ?>
                    >
                        <?= $i ?>
                    </a>

                <?php endfor; ?>

                <?php if ($endPage < $totalPages): ?>

                    <?php if (
                        $endPage < $totalPages - 1
                    ): ?>

                        <span aria-hidden="true">…</span>

                    <?php endif; ?>

                    <a
                        href="<?= e(
                            $pageLink($totalPages)
                        ) ?>"
                    >
                        <?= $totalPages ?>
                    </a>

                <?php endif; ?>

                <?php if (
                    $currentPage < $totalPages
                ): ?>

                    <a
                        href="<?= e(
                            $pageLink($currentPage + 1)
                        ) ?>"
                        aria-label="Next page"
                    >
                        →
                    </a>

                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </section>


    <!-- =====================================
         06. WRITE A REVIEW
    ====================================== -->

    <section
        class="reviews-write-section"
        id="write-review"
    >

        <div class="container reviews-write-layout">


            <!-- Review Introduction -->

            <aside class="reviews-write-introduction">

                <span class="information-eyebrow">

                    <?= e($getContent(
                        'write_review',
                        'subheading',
                        'WE WOULD LOVE TO HEAR FROM YOU'
                    )) ?>

                </span>

                <h2>

                    <?= e($getContent(
                        'write_review',
                        'heading',
                        'Tell us your story.'
                    )) ?>

                </h2>

                <p>

                    <?= nl2br(e($getContent(
                        'write_review',
                        'content',
                        'Every experience matters. Whether it was a wonderful moment or something we could have done better, we welcome your honest feedback.'
                    ))) ?>

                </p>

                <div class="reviews-guidelines">

                    <h3>
                        A few helpful guidelines
                    </h3>

                    <ul>

                        <li>
                            Share your genuine experience.
                        </li>

                        <li>
                            Be honest, specific and respectful.
                        </li>

                        <li>
                            Avoid sharing private information.
                        </li>

                        <li>
                            Only upload photographs you have
                            permission to share.
                        </li>

                    </ul>

                </div>

                <div class="reviews-moderation-notice">

                    <span aria-hidden="true">ⓘ</span>

                    <div>

                        <strong>
                            Review moderation
                        </strong>

                        <p>
                            New and edited reviews are
                            reviewed before being published.
                        </p>

                    </div>

                </div>

            </aside>


            <!-- Review Form Container -->

            <div class="reviews-write-card">

                <?php if (!$isLoggedIn): ?>


                    <!-- Guest State -->

                    <div class="reviews-auth-notice">

                        <span
                            class="reviews-auth-notice__icon"
                            aria-hidden="true"
                        >
                            ♡
                        </span>

                        <h3>
                            Your experience matters.
                        </h3>

                        <p>
                            Sign in to your customer account
                            to write a review and manage
                            your previous submissions.
                        </p>

                        <div class="reviews-auth-actions">

                            <a
                                href="<?= e(url('login')) ?>"
                                class="btn btn-primary"
                            >
                                Sign In
                            </a>

                            <a
                                href="<?= e(url('register')) ?>"
                                class="btn btn-outline"
                            >
                                Create an Account
                            </a>

                        </div>

                    </div>


                <?php elseif (!$canReview): ?>


                    <!-- Staff Account State -->

                    <div class="reviews-auth-notice">

                        <h3>
                            Customer access required.
                        </h3>

                        <p>
                            Reviews can only be submitted
                            through an active customer account.
                        </p>

                        <a
                            href="<?= e(url('home')) ?>"
                            class="btn btn-outline"
                        >
                            Return Home
                        </a>

                    </div>


                <?php else: ?>


                    <!-- Customer Review Form -->

                    <div class="reviews-form-heading">

                        <span class="information-eyebrow">
                            YOUR EXPERIENCE
                        </span>

                        <h3>
                            Write a review
                        </h3>

                        <p>
                            Fields marked with * are required.
                        </p>

                    </div>

                    <?php if ($hasBusinessReview): ?>

                        <div class="reviews-form-notice">

                            <p>
                                You have already submitted a
                                business review. You can edit
                                it under My Reviews below.
                            </p>

                            <a
                                href="#my-reviews"
                                class="information-text-link"
                            >
                                Manage My Reviews →
                            </a>

                        </div>

                    <?php endif; ?>

                    <form
                        class="reviews-form"
                        action="<?= e(url($submitRoute)) ?>"
                        method="POST"
                        enctype="multipart/form-data"
                        data-review-submit-form
                    >

                        <?= Security::csrfField() ?>


                        <!-- Review Type -->

                        <div class="information-form-field">

                            <label for="review-type">
                                What are you reviewing? *
                            </label>

                            <select
                                id="review-type"
                                name="review_type"
                                data-review-type
                                required
                            >

                                <option
                                    value=""
                                    selected
                                    disabled
                                >
                                    Select review type
                                </option>

                                <?php foreach (
                                    $reviewTypes as $key => $label
                                ): ?>

                                    <option
                                        value="<?= e($key) ?>"
                                        <?= $key === 'business'
                                            && $hasBusinessReview
                                            ? 'disabled'
                                            : '' ?>
                                    >

                                        <?= e($label) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <!-- Product Review Fields -->

                        <div
                            class="reviews-target-fields"
                            data-review-product-fields
                            hidden
                        >

                            <div class="information-form-field">

                                <label for="review-product-id">
                                    Product ID *
                                </label>

                                <input
                                    type="number"
                                    id="review-product-id"
                                    name="product_id"
                                    min="1"
                                    step="1"
                                    data-review-product-id
                                    disabled
                                    placeholder="Enter product ID"
                                >

                                <small>
                                    Select the product you
                                    wish to review.
                                </small>

                                <a
                                    href="<?= e(url('shop')) ?>"
                                    target="_blank"
                                    rel="noopener"
                                    class="information-text-link"
                                >
                                    Browse Products ↗
                                </a>

                            </div>

                            <div class="information-form-field">

                                <label for="review-order-id">
                                    Order ID (optional)
                                </label>

                                <input
                                    type="number"
                                    id="review-order-id"
                                    name="order_id"
                                    min="1"
                                    step="1"
                                    data-review-order-id
                                    disabled
                                    placeholder="Enter order ID"
                                >

                                <small>
                                    A matching paid and delivered
                                    order enables verified
                                    purchase status.
                                </small>

                                <a
                                    href="<?= e(url('account_orders')) ?>"
                                    target="_blank"
                                    rel="noopener"
                                    class="information-text-link"
                                >
                                    View My Orders ↗
                                </a>

                            </div>

                        </div>


                        <!-- Service Review Fields -->

                        <div
                            class="reviews-target-fields"
                            data-review-service-fields
                            hidden
                        >

                            <div class="information-form-field">

                                <label for="review-service-id">
                                    Service ID *
                                </label>

                                <input
                                    type="number"
                                    id="review-service-id"
                                    name="service_id"
                                    min="1"
                                    step="1"
                                    data-review-service-id
                                    disabled
                                    placeholder="Enter service ID"
                                >

                                <a
                                    href="<?= e(url('services')) ?>"
                                    target="_blank"
                                    rel="noopener"
                                    class="information-text-link"
                                >
                                    Browse Services ↗
                                </a>

                            </div>

                            <div class="information-form-field">

                                <label for="review-appointment-id">
                                    Appointment ID (optional)
                                </label>

                                <input
                                    type="number"
                                    id="review-appointment-id"
                                    name="appointment_id"
                                    min="1"
                                    step="1"
                                    data-review-appointment-id
                                    disabled
                                    placeholder="Enter appointment ID"
                                >

                                <small>
                                    A matching completed
                                    appointment enables
                                    verified service status.
                                </small>

                                <a
                                    href="<?= e(url(
                                        'account_appointments'
                                    )) ?>"
                                    target="_blank"
                                    rel="noopener"
                                    class="information-text-link"
                                >
                                    View My Appointments ↗
                                </a>

                            </div>

                        </div>


                        <!-- Star Rating -->

                        <fieldset class="reviews-rating-field">

                            <legend>
                                How was your experience? *
                            </legend>

                            <div
                                class="reviews-rating-input"
                                data-review-rating
                            >

                                <?php foreach (
                                    $ratingLabels as $value => $label
                                ): ?>

                                    <label
                                        class="reviews-rating-option"
                                        title="<?= e($label) ?>"
                                    >

                                        <input
                                            type="radio"
                                            name="rating"
                                            value="<?= $value ?>"
                                            required
                                            data-review-star
                                        >

                                        <span
                                            class="reviews-rating-option__star"
                                            aria-hidden="true"
                                        >
                                            ★
                                        </span>

                                        <span class="reviews-rating-option__label">

                                            <?= e($label) ?>

                                        </span>

                                    </label>

                                <?php endforeach; ?>

                            </div>

                            <p
                                class="reviews-rating-feedback"
                                data-review-rating-feedback
                                aria-live="polite"
                            >
                                Select a rating from 1 to 5.
                            </p>

                        </fieldset>


                        <!-- Review Title -->

                        <div class="information-form-field">

                            <label for="review-title">
                                Review title (optional)
                            </label>

                            <input
                                type="text"
                                id="review-title"
                                name="title"
                                maxlength="150"
                                placeholder="Summarise your experience"
                            >

                        </div>


                        <!-- Review Text -->

                        <div class="information-form-field">

                            <label for="review-text">
                                Your review *
                            </label>

                            <textarea
                                id="review-text"
                                name="review_text"
                                rows="6"
                                minlength="10"
                                maxlength="2000"
                                required
                                data-review-text
                                placeholder="Tell us about your experience..."
                            ></textarea>

                            <div class="information-field-meta">

                                <small>
                                    Minimum 10 characters
                                </small>

                                <small
                                    class="information-character-count"
                                    data-review-character-count
                                >
                                    0 / 2000
                                </small>

                            </div>

                        </div>


                        <!-- Optional Image Upload -->

                        <div class="information-form-field">

                            <label for="review-image">
                                Add a photograph (optional)
                            </label>

                            <div
                                class="reviews-upload"
                                data-review-upload
                            >

                                <div class="reviews-upload__icon"
                                     aria-hidden="true">

                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                    >

                                        <rect
                                            x="3"
                                            y="3"
                                            width="18"
                                            height="18"
                                            rx="3"
                                        />

                                        <circle
                                            cx="8"
                                            cy="8"
                                            r="2"
                                        />

                                        <path d="M3 17l6-6
                                                 4 4 3-3 5 5"/>

                                    </svg>

                                </div>

                                <strong>
                                    Share a little moment
                                </strong>

                                <p>
                                    Attach one photograph
                                    of your experience.
                                </p>

                                <input
                                    type="file"
                                    id="review-image"
                                    name="review_image"
                                    accept="image/*"
                                    data-review-image-input
                                >

                                <div
                                    class="reviews-upload-preview"
                                    data-review-image-preview
                                    hidden
                                >

                                    <img
                                        alt="Selected photograph preview"
                                        data-review-preview-image
                                    >

                                    <button
                                        type="button"
                                        class="reviews-upload-remove"
                                        data-review-remove-image
                                        aria-label="Remove selected photograph"
                                    >
                                        ×
                                    </button>

                                </div>

                            </div>

                        </div>


                        <!-- Form Feedback -->

                        <div
                            class="information-form-feedback"
                            data-review-feedback
                            role="status"
                            aria-live="polite"
                            tabindex="-1"
                            hidden
                        ></div>

                        <button
                            type="submit"
                            class="btn btn-primary reviews-submit"
                            data-review-submit
                            disabled
                        >

                            <span data-review-submit-label>
                                Submit My Review
                            </span>

                            <span aria-hidden="true">
                                ↗
                            </span>

                        </button>

                        <small class="reviews-form-footnote">

                            Your review will be submitted
                            for moderation before publication.

                        </small>

                        <noscript>

                            <p>
                                Please enable JavaScript
                                to submit your review.
                            </p>

                        </noscript>

                    </form>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <!-- =====================================
         07. MY REVIEWS
    ====================================== -->

    <?php if ($canReview): ?>

        <section
            class="container reviews-personal"
            id="my-reviews"
        >

            <div class="information-section-heading">

                <div>

                    <span class="information-eyebrow">
                        YOUR CONTRIBUTIONS
                    </span>

                    <h2>
                        My reviews.
                    </h2>

                    <p>
                        Manage your submissions and
                        check their publication status.
                    </p>

                </div>

                <span class="reviews-personal-count">

                    <?= count($myReviews) ?>

                    <?= count($myReviews) === 1
                        ? 'Submission'
                        : 'Submissions' ?>

                </span>

            </div>

            <?php if (!empty($myReviews)): ?>

                <div class="reviews-personal-list">

                    <?php foreach (
                        $myReviews as $personalReview
                    ):

                        $reviewId = (int) (
                            $personalReview['id'] ?? 0
                        );

                        if ($reviewId <= 0) {
                            continue;
                        }

                        $type =
                            $personalReview['review_type']
                            ?? 'business';

                        $status =
                            $personalReview['status']
                            ?? 'pending';

                        if (!isset($statusLabels[$status])) {
                            $status = 'pending';
                        }

                        $rating = max(
                            1,
                            min(
                                5,
                                (int) (
                                    $personalReview['rating']
                                    ?? 1
                                )
                            )
                        );

                        $targetName = $businessName;

                        if ($type === 'product') {

                            $targetName = $textValue(
                                $personalReview['product_name']
                                ?? null,
                                'Product Review'
                            );

                        } elseif ($type === 'service') {

                            $targetName = $textValue(
                                $personalReview['service_name']
                                ?? null,
                                'Service Review'
                            );
                        }

                        $personalImage = $mediaUrl(
                            $personalReview['image'] ?? null
                        );

                        $reviewDate = $formatDate(
                            $personalReview['created_at']
                            ?? ''
                        );

                    ?>

                        <article
                            class="reviews-personal-card"
                            data-personal-review
                            data-review-id="<?= $reviewId ?>"
                        >

                            <div class="reviews-personal-card__top">

                                <div>

                                    <span class="reviews-personal-card__type">

                                        <?= e(
                                            $reviewTypes[$type]
                                            ?? 'Review'
                                        ) ?>

                                        Review

                                    </span>

                                    <h3>

                                        <?= e($targetName) ?>

                                    </h3>

                                </div>

                                <span
                                    class="reviews-status
                                    reviews-status--<?= e($status) ?>"
                                    data-personal-review-status
                                >

                                    <span aria-hidden="true"></span>

                                    <?= e(
                                        $statusLabels[$status]
                                    ) ?>

                                </span>

                            </div>

                            <div class="reviews-personal-card__meta">

                                <span
                                    class="reviews-personal-stars"
                                    aria-label="<?= $rating ?> out of 5 stars"
                                >

                                    <span aria-hidden="true">

                                        <?= str_repeat(
                                            '★',
                                            $rating
                                        ) ?>

                                    </span>

                                    <span
                                        class="reviews-unfilled-stars"
                                        aria-hidden="true"
                                    >

                                        <?= str_repeat(
                                            '★',
                                            5 - $rating
                                        ) ?>

                                    </span>

                                </span>

                                <?php if ($reviewDate !== ''): ?>

                                    <span>
                                        <?= e($reviewDate) ?>
                                    </span>

                                <?php endif; ?>

                                <?php if (!empty(
                                    $personalReview['is_verified']
                                )): ?>

                                    <span class="reviews-verified">

                                        ✓

                                        Verified Experience

                                    </span>

                                <?php endif; ?>

                            </div>

                            <?php if (!empty(
                                $personalReview['title']
                            )): ?>

                                <h4>

                                    <?= e(
                                        $personalReview['title']
                                    ) ?>

                                </h4>

                            <?php endif; ?>

                            <p class="reviews-personal-card__text">

                                <?= nl2br(e(
                                    $personalReview['review_text']
                                    ?? ''
                                )) ?>

                            </p>

                            <?php if ($personalImage !== ''): ?>

                                <button
                                    type="button"
                                    class="reviews-personal-card__image"
                                    data-review-image
                                    data-image="<?= e($personalImage) ?>"
                                    data-image-alt="Your review photograph"
                                    aria-label="Enlarge your review photograph"
                                >

                                    <img
                                        src="<?= e($personalImage) ?>"
                                        alt="Your review photograph"
                                        loading="lazy"
                                        data-fallback="<?= e($placeholder) ?>"
                                    >

                                </button>

                            <?php endif; ?>

                            <div class="reviews-personal-card__notice">

                                <?= e(
                                    $statusDescriptions[$status]
                                ) ?>

                            </div>

                            <?php if (
                                $status === 'approved'
                                && !empty(
                                    $personalReview['admin_response']
                                )
                            ): ?>

                                <div class="reviews-business-response">

                                    <strong>

                                        Response from
                                        <?= e($businessName) ?>

                                    </strong>

                                    <p>

                                        <?= nl2br(e(
                                            $personalReview['admin_response']
                                        )) ?>

                                    </p>

                                </div>

                            <?php endif; ?>

                            <div class="reviews-personal-card__actions">

                                <button
                                    type="button"
                                    class="btn btn-outline"
                                    data-review-edit
                                    data-review-id="<?= $reviewId ?>"
                                >
                                    Edit Review
                                </button>

                                <button
                                    type="button"
                                    class="reviews-delete-button"
                                    data-review-delete
                                    data-review-id="<?= $reviewId ?>"
                                >
                                    Delete Review
                                </button>

                            </div>


                            <!-- Personal Review Edit Form -->

                            <dialog
                                class="reviews-edit-dialog"
                                data-review-edit-dialog="<?= $reviewId ?>"
                                aria-labelledby="edit-review-heading-<?= $reviewId ?>"
                            >

                                <div class="reviews-dialog-heading">

                                    <div>

                                        <span class="information-eyebrow">
                                            YOUR EXPERIENCE
                                        </span>

                                        <h3
                                            id="edit-review-heading-<?= $reviewId ?>"
                                        >
                                            Edit your review.
                                        </h3>

                                    </div>

                                    <button
                                        type="button"
                                        class="reviews-dialog-close"
                                        data-review-dialog-close
                                        aria-label="Close edit review"
                                    >
                                        ×
                                    </button>

                                </div>

                                <p class="reviews-dialog-description">

                                    Reviewing:
                                    <strong>
                                        <?= e($targetName) ?>
                                    </strong>

                                </p>

                                <form
                                    class="reviews-form"
                                    action="<?= e(url($updateRoute)) ?>"
                                    method="POST"
                                    enctype="multipart/form-data"
                                    data-review-update-form
                                >

                                    <?= Security::csrfField() ?>

                                    <input
                                        type="hidden"
                                        name="review_id"
                                        value="<?= $reviewId ?>"
                                    >

                                    <fieldset class="reviews-rating-field">

                                        <legend>
                                            Your rating *
                                        </legend>

                                        <div
                                            class="reviews-rating-input"
                                            data-review-rating
                                        >

                                            <?php foreach (
                                                $ratingLabels
                                                as $value => $label
                                            ): ?>

                                                <label
                                                    class="reviews-rating-option"
                                                    title="<?= e($label) ?>"
                                                >

                                                    <input
                                                        type="radio"
                                                        name="rating"
                                                        value="<?= $value ?>"
                                                        required
                                                        data-review-star
                                                        <?= $rating === $value
                                                            ? 'checked'
                                                            : '' ?>
                                                    >

                                                    <span
                                                        class="reviews-rating-option__star"
                                                        aria-hidden="true"
                                                    >
                                                        ★
                                                    </span>

                                                    <span class="reviews-rating-option__label">

                                                        <?= e($label) ?>

                                                    </span>

                                                </label>

                                            <?php endforeach; ?>

                                        </div>

                                        <p
                                            class="reviews-rating-feedback"
                                            data-review-rating-feedback
                                            aria-live="polite"
                                        >

                                            <?= e(
                                                $ratingLabels[$rating]
                                            ) ?>

                                        </p>

                                    </fieldset>

                                    <div class="information-form-field">

                                        <label
                                            for="edit-review-title-<?= $reviewId ?>"
                                        >
                                            Review title
                                        </label>

                                        <input
                                            type="text"
                                            id="edit-review-title-<?= $reviewId ?>"
                                            name="title"
                                            maxlength="150"
                                            value="<?= e(
                                                $personalReview['title']
                                                ?? ''
                                            ) ?>"
                                        >

                                    </div>

                                    <div class="information-form-field">

                                        <label
                                            for="edit-review-text-<?= $reviewId ?>"
                                        >
                                            Your review *
                                        </label>

                                        <textarea
                                            id="edit-review-text-<?= $reviewId ?>"
                                            name="review_text"
                                            rows="6"
                                            minlength="10"
                                            maxlength="2000"
                                            required
                                            data-review-text
                                        ><?= e(
                                            $personalReview['review_text']
                                            ?? ''
                                        ) ?></textarea>

                                        <small
                                            class="information-character-count"
                                            data-review-character-count
                                        >

                                            <?= mb_strlen(
                                                $personalReview['review_text']
                                                ?? ''
                                            ) ?>

                                            / 2000

                                        </small>

                                    </div>

                                    <?php if (
                                        $personalImage !== ''
                                    ): ?>

                                        <div class="reviews-existing-image">

                                            <img
                                                src="<?= e($personalImage) ?>"
                                                alt="Current review photograph"
                                                data-fallback="<?= e($placeholder) ?>"
                                            >

                                            <label>

                                                <input
                                                    type="checkbox"
                                                    name="remove_image"
                                                    value="1"
                                                >

                                                Remove current photograph

                                            </label>

                                        </div>

                                    <?php endif; ?>

                                    <div class="information-form-field">

                                        <label
                                            for="edit-review-image-<?= $reviewId ?>"
                                        >
                                            Add or replace photograph
                                        </label>

                                        <div data-review-upload>

                                            <input
                                                type="file"
                                                id="edit-review-image-<?= $reviewId ?>"
                                                name="review_image"
                                                accept="image/*"
                                                data-review-image-input
                                            >

                                            <div
                                                class="reviews-upload-preview"
                                                data-review-image-preview
                                                hidden
                                            >

                                                <img
                                                    alt="New photograph preview"
                                                    data-review-preview-image
                                                >

                                                <button
                                                    type="button"
                                                    class="reviews-upload-remove"
                                                    data-review-remove-image
                                                    aria-label="Remove selected photograph"
                                                >
                                                    ×
                                                </button>

                                            </div>

                                        </div>

                                    </div>

                                    <div class="reviews-form-notice">

                                        Edited reviews must
                                        be moderated again
                                        before publication.

                                    </div>

                                    <div
                                        class="information-form-feedback"
                                        data-review-feedback
                                        role="status"
                                        aria-live="polite"
                                        tabindex="-1"
                                        hidden
                                    ></div>

                                    <div class="reviews-dialog-actions">

                                        <button
                                            type="button"
                                            class="btn btn-outline"
                                            data-review-dialog-close
                                        >
                                            Cancel
                                        </button>

                                        <button
                                            type="submit"
                                            class="btn btn-primary"
                                            data-review-submit
                                            disabled
                                        >

                                            <span data-review-submit-label>
                                                Save Changes
                                            </span>

                                        </button>

                                    </div>

                                </form>

                            </dialog>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="reviews-personal-empty">

                    <span aria-hidden="true">♡</span>

                    <h3>
                        You have not submitted any reviews.
                    </h3>

                    <p>
                        Your reviews and their moderation
                        status will appear here.
                    </p>

                    <a
                        href="#write-review"
                        class="btn btn-outline"
                    >
                        Write Your First Review
                    </a>

                </div>

            <?php endif; ?>

        </section>


        <!-- Delete Confirmation Dialog -->

        <dialog
            class="reviews-delete-dialog"
            data-review-delete-dialog
            aria-labelledby="delete-review-heading"
        >

            <div class="reviews-dialog-heading">

                <h3 id="delete-review-heading">
                    Delete this review?
                </h3>

                <button
                    type="button"
                    class="reviews-dialog-close"
                    data-review-dialog-close
                    aria-label="Close delete confirmation"
                >
                    ×
                </button>

            </div>

            <p>

                Your review and its associated
                photograph will be removed.

                This action cannot be undone.

            </p>

            <form
                action="<?= e(url($deleteRoute)) ?>"
                method="POST"
                data-review-delete-form
            >

                <?= Security::csrfField() ?>

                <input
                    type="hidden"
                    name="review_id"
                    value=""
                    data-delete-review-id
                >

                <div
                    class="information-form-feedback"
                    data-review-feedback
                    role="status"
                    aria-live="polite"
                    tabindex="-1"
                    hidden
                ></div>

                <div class="reviews-dialog-actions">

                    <button
                        type="button"
                        class="btn btn-outline"
                        data-review-dialog-close
                    >
                        Keep Review
                    </button>

                    <button
                        type="submit"
                        class="btn reviews-danger-button"
                        data-review-submit
                        disabled
                    >

                        <span data-review-submit-label>
                            Delete Review
                        </span>

                    </button>

                </div>

            </form>

        </dialog>

    <?php endif; ?>


    <!-- =====================================
         08. REVIEW TRANSPARENCY
    ====================================== -->

    <section class="reviews-transparency">

        <div class="container">

            <div class="information-section-heading
                        information-section-heading--centred">

                <span class="information-eyebrow">
                    BUILT ON TRUST
                </span>

                <h2>
                    Feedback with transparency.
                </h2>

                <p>
                    Understanding how our review
                    system works.
                </p>

            </div>

            <div class="reviews-transparency-grid">

                <article class="reviews-transparency-card">

                    <span class="reviews-transparency-card__icon"
                          aria-hidden="true">
                        ✓
                    </span>

                    <h3>
                        Verified experiences
                    </h3>

                    <p>
                        Product and service reviews
                        receive verified status when
                        linked to an eligible purchase
                        or completed appointment.
                    </p>

                </article>

                <article class="reviews-transparency-card">

                    <span class="reviews-transparency-card__icon"
                          aria-hidden="true">
                        ♡
                    </span>

                    <h3>
                        Genuine customer voices
                    </h3>

                    <p>
                        Reviews are submitted through
                        active customer accounts,
                        helping us maintain accountable
                        feedback.
                    </p>

                </article>

                <article class="reviews-transparency-card">

                    <span class="reviews-transparency-card__icon"
                          aria-hidden="true">
                        ↻
                    </span>

                    <h3>
                        Thoughtful moderation
                    </h3>

                    <p>
                        Reviews undergo moderation
                        before appearing publicly.
                        Edited submissions are
                        reviewed again.
                    </p>

                </article>

            </div>

        </div>

    </section>


    <!-- =====================================
         09. FINAL CALL TO ACTION
    ====================================== -->

    <section class="container reviews-final-section">

        <div class="reviews-final-cta">

            <div>

                <span class="information-eyebrow">

                    <?= e($getContent(
                        'final_cta',
                        'subheading',
                        'LET US MAKE IT BETTER'
                    )) ?>

                </span>

                <h2>

                    <?= e($getContent(
                        'final_cta',
                        'heading',
                        'Need a little extra support?'
                    )) ?>

                </h2>

                <p>

                    <?= nl2br(e($getContent(
                        'final_cta',
                        'content',
                        'If you have a question, concern or an experience you would like us to address directly, our team is here to help.'
                    ))) ?>

                </p>

            </div>

            <div class="reviews-final-cta__actions">

                <a
                    href="<?= e(url('contact')) ?>"
                    class="btn btn-primary"
                >
                    Contact Our Team ↗
                </a>

                <a
                    href="<?= e(url('help_centre')) ?>"
                    class="btn btn-outline"
                >
                    Visit Help Centre
                </a>

            </div>

        </div>

    </section>


    <!-- =====================================
         10. IMAGE LIGHTBOX
    ====================================== -->

    <dialog
        class="reviews-image-dialog"
        data-review-image-dialog
        aria-label="Review photograph"
    >

        <button
            type="button"
            class="reviews-dialog-close"
            data-review-dialog-close
            aria-label="Close photograph"
        >
            ×
        </button>

        <img
            alt="Enlarged review photograph"
            data-review-dialog-image
        >

        <p>
            Customer photograph
        </p>

    </dialog>

</main>
