
<?php
$trainingMode = ($catalogueMode ?? 'services') === 'training';
$route = $trainingMode ? 'training' : 'services';
$detailRoute = $trainingMode ? 'training_details' : 'service_details';

$records = $trainingMode ? ($programs ?? []) : ($services ?? []);
$filters = $filters ?? [];
$pagination = $pagination ?? [];
$categories = $categories ?? [];

$currentPage = (int) ($pagination['current_page'] ?? 1);
$totalPages = (int) ($pagination['total_pages'] ?? 1);

$totalItems = (int) (
    $pagination['total_programs']
    ?? $pagination['total_services']
    ?? count($records)
);

$filterValue = static function ($key) use ($filters) {
    return is_scalar($filters[$key] ?? '')
        ? (string) ($filters[$key] ?? '')
        : '';
};

$placeholder = asset('images/placeholders/product-placeholder.svg');

$mediaUrl = static function ($path) use ($placeholder) {
    if (!is_string($path) || trim($path) === '') {
        return $placeholder;
    }

    $path = ltrim(trim($path), '/');

    if (
        !preg_match('#^(assets|uploads)/[a-zA-Z0-9_./ -]+$#D', $path)
        || strpos($path, '..') !== false
    ) {
        return $placeholder;
    }

    return BASE_URL . '/' . $path;
};

$formatLabel = static function ($value) {
    return ucwords(str_replace('_', ' ', (string) $value));
};

$formatPrice = static function ($record) use ($trainingMode) {
    $price = $record['price'] ?? null;
    $type = $trainingMode
        ? 'fixed'
        : ($record['price_type'] ?? 'fixed');

    if ($type === 'free' || ($trainingMode && $price !== null && (float) $price === 0.0)) {
        return 'Free';
    }

    if ($price === null || !is_numeric($price) || $type === 'quote') {
        return 'Request a quote';
    }

    $amount = 'GH₵ ' . number_format((float) $price, 2);

    return match ($type) {
        'fixed' => $amount,
        'starting_from' => 'From ' . $amount,
        default => 'Request a quote'
    };
};

$banner = asset(
    $trainingMode
        ? 'images/services/training-banner.jpg'
        : 'images/services/service-banner.jpg'
);
$tipFilters = $tipFilters ?? [];
$pageLink = static function ($number) use ($route, $filters, $tipFilters) {
    $query = $filters;

    foreach (($tipFilters ?? []) as $key => $value) {
        $query['tip_' . $key] = $value;
    }

    $query['p'] = $number;

    return url($route, $query);
};
?>

<main class="care-catalogue"
      data-care-catalogue
      data-mode="<?= e($route) ?>">

    <!-- HERO -->

    <section class="care-hero">
        <img
            class="care-hero__image"
            src="<?= e($banner) ?>"
            alt=""
            data-fallback="<?= e($placeholder) ?>"
        >

        <div class="care-hero__overlay"></div>

        <div class="container care-hero__content">

            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="<?= e(url('home')) ?>">Home</a>
                <span>/</span>
                <span><?= $trainingMode ? 'Training' : 'Services' ?></span>
            </nav>

            <span class="care-eyebrow">
                <?= $trainingMode
                    ? 'LEARN. CONNECT. GROW.'
                    : 'EXCEPTIONAL PET CARE' ?>
            </span>

            <h1>
                <?= $trainingMode
                    ? 'Better together, every day.'
                    : 'Care beyond the ordinary.' ?>
            </h1>

            <p>
                <?= $trainingMode
                    ? 'Build confidence, strengthen your bond and discover better ways to care for your companion.'
                    : 'Thoughtful care and dedicated attention for every stage of your pet’s life.' ?>
            </p>

            <a href="#care-catalogue-results" class="btn btn-primary">
                <?= $trainingMode
                    ? 'Explore Programmes'
                    : 'Discover Our Services' ?>
                <span aria-hidden="true">↗</span>
            </a>

        </div>
    </section>

    <!-- CATALOGUE NAVIGATION -->

    <div class="container">

        <nav class="care-tabs" aria-label="Pet care navigation">

            <a href="<?= e(url('services')) ?>"
               class="care-tab <?= !$trainingMode ? 'is-active' : '' ?>"
               <?= !$trainingMode ? 'aria-current="page"' : '' ?>>
                Our Services
            </a>

            <a href="<?= e(url('training')) ?>"
               class="care-tab <?= $trainingMode ? 'is-active' : '' ?>"
               <?= $trainingMode ? 'aria-current="page"' : '' ?>>
                Training &amp; Learning
            </a>

            <a href="<?= e(url('appointments')) ?>"
               class="care-tab">
                Book an Appointment
            </a>

        </nav>

    </div>

    <!-- INTRODUCTION -->

    <section class="care-introduction container">

        <span class="care-eyebrow">
            <?= $trainingMode ? 'GROW WITH US' : 'MADE FOR YOUR COMPANION' ?>
        </span>

        <h2>
            <?= $trainingMode
                ? 'Small lessons. Lasting bonds.'
                : 'Everything your pet deserves.' ?>
        </h2>

        <p>
            <?= $trainingMode
                ? 'Explore training programmes and practical educational resources designed to support your pet-care journey.'
                : 'Find the right service for your companion, explore what is included and request an appointment with our team.' ?>
        </p>

    </section>

    <!-- FILTERS AND RESULTS -->

    <section class="container care-results"
             id="care-catalogue-results">

        <form class="care-filters"
              action="<?= e(BASE_URL . '/') ?>"
              method="GET">

            <input type="hidden" name="page" value="<?= e($route) ?>">

            <?php foreach (($tipFilters ?? []) as $key => $value): ?>
                <input type="hidden"
                       name="<?= e('tip_' . $key) ?>"
                       value="<?= e($value) ?>">
            <?php endforeach; ?>

            <div class="care-filter-field">

                <label for="care-search">Search</label>

                <input
                    id="care-search"
                    type="search"
                    name="search"
                    maxlength="100"
                    placeholder="<?= $trainingMode
                        ? 'Find a programme...'
                        : 'Find a service...' ?>"
                    value="<?= e($filterValue('search')) ?>"
                >

            </div>

            <?php if (!$trainingMode): ?>

                <div class="care-filter-field">

                    <label for="care-category">Category</label>

                    <select id="care-category" name="category">

                        <option value="">All categories</option>

                        <?php foreach ($categories as $category): ?>

                            <option
                                value="<?= e($category) ?>"
                                <?= $filterValue('category') === $category
                                    ? 'selected' : '' ?>
                            >
                                <?= e($formatLabel($category)) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            <?php else: ?>

                <div class="care-filter-field">

                    <label for="care-mode">Learning format</label>

                    <select id="care-mode" name="mode">

                        <option value="">All formats</option>

                        <?php foreach (['online', 'in_person', 'hybrid'] as $mode): ?>

                            <option
                                value="<?= e($mode) ?>"
                                <?= $filterValue('mode') === $mode
                                    ? 'selected' : '' ?>
                            >
                                <?= e($formatLabel($mode)) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="care-filter-field">

                    <label for="care-difficulty">Difficulty</label>

                    <select id="care-difficulty" name="difficulty">

                        <option value="">All difficulties</option>

                        <?php foreach (
                            ['beginner', 'intermediate', 'advanced', 'all_levels']
                            as $difficulty
                        ): ?>

                            <option
                                value="<?= e($difficulty) ?>"
                                <?= $filterValue('difficulty') === $difficulty
                                    ? 'selected' : '' ?>
                            >
                                <?= e($formatLabel($difficulty)) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

            <?php endif; ?>

            <div class="care-filter-field">

                <label for="care-species">Pet species</label>

                <input
                    id="care-species"
                    type="text"
                    name="species"
                    maxlength="100"
                    placeholder="e.g. Dog, Cat"
                    value="<?= e($filterValue('species')) ?>"
                >

            </div>

            <?php if ($trainingMode): ?>

                <label class="care-checkbox">

                    <input type="checkbox"
                           name="free_only"
                           value="1"
                           <?= !empty($filters['free_only'])
                               ? 'checked' : '' ?>>

                    Free programmes only

                </label>

            <?php endif; ?>

            <div class="care-filter-actions">

                <button type="submit" class="btn btn-primary">
                    Apply Filters
                </button>

                <a href="<?= e(url($route)) ?>" class="care-clear">
                    Reset
                </a>

            </div>

        </form>

        <!-- RESULTS HEADING -->

        <div class="care-results-heading">

            <div>
                <h2>
                    <?= $trainingMode
                        ? 'Training Programmes'
                        : 'Our Services' ?>
                </h2>

                <p>
                    <?= $totalItems ?>
                    <?= $trainingMode ? 'programme' : 'service' ?>
                    <?= $totalItems === 1 ? 'available' : 'results available' ?>
                </p>
            </div>

            <?php if (!empty($filterValue('search'))): ?>

                <span class="care-search-tag">
                    Results for “<?= e($filterValue('search')) ?>”
                </span>

            <?php endif; ?>

        </div>

        <!-- CARDS -->

        <?php if (!empty($records)): ?>

            <div class="care-card-grid">

                <?php foreach ($records as $record): ?>

                    <?php
                    $name = $trainingMode
                        ? ($record['title'] ?? '')
                        : ($record['name'] ?? '');

                    $description = $record['short_description']
                        ?? $record['description']
                        ?? '';

                    $description = trim(strip_tags($description));

                    if (mb_strlen($description) > 145) {
                        $description = mb_substr($description, 0, 145) . '…';
                    }

                    $detailsUrl = url($detailRoute, [
                        'slug' => $record['slug']
                    ]);

                    $duration = (int) ($record['duration_minutes'] ?? 0);
                    ?>

                    <article class="care-card">

                        <a class="care-card__media"
                           href="<?= e($detailsUrl) ?>">

                            <img
                                src="<?= e($mediaUrl($record['image'] ?? '')) ?>"
                                alt="<?= e($name) ?>"
                                loading="lazy"
                                data-fallback="<?= e($placeholder) ?>"
                            >

                            <?php if (!$trainingMode && !empty($record['is_featured'])): ?>

                                <span class="care-card__badge">
                                    Featured
                                </span>

                            <?php elseif ($trainingMode): ?>

                                <span class="care-card__badge">
                                    <?= e($formatLabel($record['mode'] ?? '')) ?>
                                </span>

                            <?php endif; ?>

                        </a>

                        <div class="care-card__body">

                            <span class="care-card__category">

                                <?= e($formatLabel(
                                    $trainingMode
                                        ? ($record['difficulty'] ?? 'All levels')
                                        : ($record['category'] ?? 'Pet care')
                                )) ?>

                            </span>

                            <h3>
                                <a href="<?= e($detailsUrl) ?>">
                                    <?= e($name) ?>
                                </a>
                            </h3>

                            <p><?= e($description) ?></p>

                            <div class="care-card__meta">

                                <?php if ($duration > 0): ?>

                                    <span>
                                        <?= $duration ?> min
                                        <?= $trainingMode ? 'per session' : '' ?>
                                    </span>

                                <?php endif; ?>

                                <?php if ($trainingMode): ?>

                                    <span>
                                        <?= (int) ($record['number_of_sessions'] ?? 1) ?>
                                        session(s)
                                    </span>

                                <?php endif; ?>

                                <?php if (!empty($record['suitable_species'])): ?>

                                    <span>
                                        <?= e($record['suitable_species']) ?>
                                    </span>

                                <?php endif; ?>

                            </div>

                            <div class="care-card__footer">

                                <strong class="care-card__price">
                                    <?= e($formatPrice($record)) ?>
                                </strong>

                                <a href="<?= e($detailsUrl) ?>"
                                   class="btn btn-outline">

                                    Learn More
                                    <span aria-hidden="true">↗</span>

                                </a>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="care-empty">

                <span class="care-empty__symbol" aria-hidden="true">
                    ♡
                </span>

                <h3>
                    <?= empty($filters)
                        ? 'Something wonderful is coming.'
                        : 'No matching results.' ?>
                </h3>

                <p>
                    <?= empty($filters)
                        ? 'We are preparing more experiences for you and your companion.'
                        : 'Try adjusting your search or removing some filters.' ?>
                </p>

                <?php if (!empty($filters)): ?>

                    <a href="<?= e(url($route)) ?>"
                       class="btn btn-primary">
                        Clear Filters
                    </a>

                <?php else: ?>

                    <a href="<?= e(url('contact')) ?>"
                       class="btn btn-primary">
                        Contact Our Team
                    </a>

                <?php endif; ?>

            </div>

        <?php endif; ?>

        <!-- PAGINATION -->

        <?php if ($totalPages > 1): ?>

            <nav class="care-pagination"
                 aria-label="Catalogue pagination">

                <?php if ($currentPage > 1): ?>

                    <a href="<?= e($pageLink($currentPage - 1)) ?>">
                        ← Previous
                    </a>

                <?php endif; ?>

                <?php for (
                    $number = max(1, $currentPage - 2);
                    $number <= min($totalPages, $currentPage + 2);
                    $number++
                ): ?>

                    <a
                        href="<?= e($pageLink($number)) ?>"
                        class="<?= $number === $currentPage ? 'is-active' : '' ?>"
                        <?= $number === $currentPage
                            ? 'aria-current="page"' : '' ?>
                    >
                        <?= $number ?>
                    </a>

                <?php endfor; ?>

                <?php if ($currentPage < $totalPages): ?>

                    <a href="<?= e($pageLink($currentPage + 1)) ?>">
                        Next →
                    </a>

                <?php endif; ?>

            </nav>

        <?php endif; ?>

    </section>

    <!-- EDUCATIONAL RESOURCES -->

    <?php if ($trainingMode): ?>

        <section class="care-resources" id="pet-care-resources">

            <div class="container">

                <div class="care-section-heading">

                    <span class="care-eyebrow">THE PET PARENT EDIT</span>

                    <h2>Good things to know.</h2>

                    <p>
                        Discover practical advice, helpful guides
                        and educational videos for everyday pet care.
                    </p>

                </div>

                <form class="care-filters"
                      action="<?= e(BASE_URL . '/') ?>#pet-care-resources"
                      method="GET">

                    <input type="hidden" name="page" value="training">

                    <?php foreach ($filters as $key => $value): ?>
                        <input type="hidden"
                               name="<?= e($key) ?>"
                               value="<?= e((string) $value) ?>">
                    <?php endforeach; ?>

                    <div class="care-filter-field">

                        <label for="tip-search">Search resources</label>

                        <input id="tip-search"
                               name="tip_search"
                               type="search"
                               maxlength="100"
                               value="<?= e($tipFilters['search'] ?? '') ?>"
                               placeholder="Search pet-care tips...">

                    </div>

                    <div class="care-filter-field">

                        <label for="tip-category">Topic</label>

                        <input id="tip-category"
                               name="tip_category"
                               maxlength="100"
                               value="<?= e($tipFilters['category'] ?? '') ?>"
                               placeholder="e.g. Nutrition">

                    </div>

                    <div class="care-filter-field">

                        <label for="tip-species">Species</label>

                        <input id="tip-species"
                               name="tip_species"
                               maxlength="100"
                               value="<?= e($tipFilters['species'] ?? '') ?>"
                               placeholder="e.g. Dog">

                    </div>

                    <button type="submit" class="btn btn-primary">
                        Find Resources
                    </button>

                </form>

                <?php
                $resourceRecords = [];

                foreach (array_merge($tips ?? [], $videos ?? []) as $tip) {
                    if (!empty($tip['id'])) {
                        $resourceRecords[$tip['id']] = $tip;
                    }
                }
                ?>

                <?php if (!empty($resourceRecords)): ?>

                    <div class="care-resource-grid">

                        <?php foreach ($resourceRecords as $tip): ?>

                            <article class="care-resource-card">

                                <div class="care-resource-card__media">

                                    <img
                                        src="<?= e($mediaUrl($tip['thumbnail'] ?? '')) ?>"
                                        alt="<?= e($tip['title']) ?>"
                                        loading="lazy"
                                        data-fallback="<?= e($placeholder) ?>"
                                    >

                                    <span class="care-card__badge">
                                        <?= !empty($tip['video_path'])
                                            ? 'Video'
                                            : 'Article' ?>
                                    </span>

                                </div>

                                <div class="care-resource-card__body">

                                    <span class="care-eyebrow">
                                        <?= e($tip['category'] ?? 'Pet care') ?>
                                    </span>

                                    <h3><?= e($tip['title']) ?></h3>

                                    <p>
                                        <?= e($tip['short_description'] ?? '') ?>
                                    </p>

                                    <button
                                        type="button"
                                        class="btn btn-outline"
                                        data-care-tip
                                        data-tip-slug="<?= e($tip['slug']) ?>"
                                    >
                                        <?= !empty($tip['video_path'])
                                            ? 'Watch Video'
                                            : 'Read Article' ?>
                                        ↗
                                    </button>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="care-empty">
                        <h3>No resources available.</h3>
                        <p>Check back for more pet-care guides and videos.</p>
                    </div>

                <?php endif; ?>

            </div>

        </section>

        <!-- RESOURCE DIALOG -->

        <dialog class="care-tip-dialog" data-care-tip-dialog>

            <div class="care-tip-dialog__header">

                <span class="care-eyebrow">PET CARE JOURNAL</span>

                <button type="button"
                        data-care-tip-close
                        aria-label="Close resource">
                    ×
                </button>

            </div>

            <div data-care-tip-content aria-live="polite"></div>

        </dialog>

    <?php endif; ?>

    <!-- APPOINTMENT CTA -->

    <section class="container care-cta-section">

        <div class="care-cta">

            <div>

                <span class="care-eyebrow">HERE FOR EVERY PAW</span>

                <h2>Good care starts with a conversation.</h2>

                <p>
                    Not sure which service or programme is right
                    for your companion? Our team is here to help.
                </p>

            </div>

            <div class="care-cta__actions">

                <a href="<?= e(url('appointments')) ?>"
                   class="btn btn-primary">
                    Book an Appointment ↗
                </a>

                <a href="<?= e(url('contact')) ?>"
                   class="btn btn-outline">
                    Talk to Our Team
                </a>

            </div>

        </div>

    </section>

</main>
