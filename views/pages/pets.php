
<?php

/**
 * =============================================
 * brandenpets
 * PUBLIC PET CATALOGUE
 * PHASE 5E.1
 * =============================================
 */

$pets = $pets ?? [];
$featuredPets = $featuredPets ?? [];
$species = $species ?? [];
$breeds = $breeds ?? [];
$filters = $filters ?? [];
$pagination = $pagination ?? [];

$sort = $sort ?? 'newest';

$currentPage = max(
    1,
    (int) ($pagination['current_page'] ?? 1)
);

$totalPages = max(
    1,
    (int) ($pagination['total_pages'] ?? 1)
);

$totalPets = (int) (
    $pagination['total_pets'] ?? count($pets)
);

$catalogueRoute = $catalogueRoute ?? 'pets';

$isLoggedIn = !empty($isLoggedIn);

$banner = asset('images/pets/pets-banner.jpg');

$placeholder = asset(
    'images/placeholders/product-placeholder.svg'
);


/* =============================================
   FILTER HELPERS
============================================= */

$filterValue = static function ($key) use ($filters) {

    $value = $filters[$key] ?? '';

    return is_scalar($value)
        ? (string) $value
        : '';
};

$hasFilters = !empty($filters)
    || $sort !== 'newest';

$sortOptions = [
    'newest' => 'Newest arrivals',
    'oldest' => 'Oldest listings',
    'price_low' => 'Price: Low to high',
    'price_high' => 'Price: High to low',
    'name_asc' => 'Name: A–Z'
];

$sexOptions = [
    'male' => 'Male',
    'female' => 'Female',
    'unknown' => 'Not specified'
];

$statusOptions = [
    'available' => 'Available',
    'reserved' => 'Reserved'
];

$filterLabels = [
    'search' => 'Search',
    'species' => 'Species',
    'breed' => 'Breed',
    'sex' => 'Gender',
    'size' => 'Size',
    'status' => 'Availability',
    'min_price' => 'Minimum price',
    'max_price' => 'Maximum price',
    'vaccination_verified' => 'Vaccination verified'
];

$pageLink = static function ($pageNumber) use (
    $filters,
    $sort,
    $catalogueRoute
) {

    return url(
        $catalogueRoute,
        array_merge(
            $filters,
            [
                'sort' => $sort,
                'p' => max(1, (int) $pageNumber)
            ]
        )
    );
};

?>

<main
    class="pets-catalogue"
    data-pets-catalogue
>


    <!-- =====================================
         01. HERO SECTION
    ====================================== -->

    <section class="pets-hero">

        <img
            class="pets-hero__image"
            src="<?= e($banner) ?>"
            alt="Find your new animal companion"
            fetchpriority="high"
            data-fallback="<?= e($placeholder) ?>"
        >

        <div
            class="pets-hero__overlay"
            aria-hidden="true"
        ></div>

        <div class="container pets-hero__content">

            <nav
                class="breadcrumbs"
                aria-label="Breadcrumb"
            >

                <a href="<?= e(url('home')) ?>">
                    Home
                </a>

                <span aria-hidden="true">/</span>

                <span aria-current="page">
                    Our Pets
                </span>

            </nav>

            <span class="pets-eyebrow">
                A LITTLE MORE LOVE
            </span>

            <h1>
                Your next best friend
                <em>is waiting.</em>
            </h1>

            <p>
                Discover wonderful companions,
                learn about their personalities
                and find the perfect addition
                to your family.
            </p>

            <div class="pets-hero__actions">

                <a
                    href="#pet-catalogue-results"
                    class="btn btn-primary"
                >
                    Meet Our Pets
                    <span aria-hidden="true">↗</span>
                </a>

                <a
                    href="#pet-enquiry-process"
                    class="btn pets-hero__secondary"
                >
                    How It Works
                </a>

            </div>

        </div>

    </section>


    <!-- =====================================
         02. INTRODUCTION
    ====================================== -->

    <section class="container pets-introduction">

        <div class="pets-introduction__content">

            <span class="pets-eyebrow">
                MORE THAN A PET
            </span>

            <h2>
                Little paws.
                <em>Big beginnings.</em>
            </h2>

            <p>
                Bringing a pet into your home is
                the beginning of a meaningful
                relationship. At brandenpets,
                we encourage thoughtful decisions,
                responsible ownership and a lifetime
                of love and care.
            </p>

        </div>

        <div class="pets-introduction__values">

            <div class="pets-value">

                <span
                    class="pets-value__number"
                    aria-hidden="true"
                >
                    01
                </span>

                <div>
                    <h3>Thoughtful matching</h3>

                    <p>
                        Find a companion that suits
                        your lifestyle and home.
                    </p>
                </div>

            </div>

            <div class="pets-value">

                <span
                    class="pets-value__number"
                    aria-hidden="true"
                >
                    02
                </span>

                <div>
                    <h3>Informed decisions</h3>

                    <p>
                        Explore individual pet profiles,
                        care needs and health information.
                    </p>
                </div>

            </div>

            <div class="pets-value">

                <span
                    class="pets-value__number"
                    aria-hidden="true"
                >
                    03
                </span>

                <div>
                    <h3>Continued support</h3>

                    <p>
                        Discover supplies, training
                        and services for your new pet.
                    </p>
                </div>

            </div>

        </div>

    </section>


    <!-- =====================================
         03. FEATURED PETS
    ====================================== -->

    <?php if (
        !empty($featuredPets)
        && !$hasFilters
        && $currentPage === 1
    ): ?>

        <section class="pets-featured">

            <div class="container">

                <div class="pets-section-heading">

                    <div>

                        <span class="pets-eyebrow">
                            MEET THE LITTLE STARS
                        </span>

                        <h2>
                            Featured companions
                        </h2>

                        <p>
                            Get to know some of the
                            wonderful pets currently
                            available.
                        </p>

                    </div>

                    <a
                        href="#pet-catalogue-results"
                        class="btn btn-outline"
                    >
                        Explore All Pets ↗
                    </a>

                </div>

                <div class="pets-featured-grid">

                    <?php foreach (
                        $featuredPets as $pet
                    ): ?>

                        <?php include ROOT_PATH .
                            '/views/components/pet_card.php'; ?>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================
         04. SPECIES NAVIGATION
    ====================================== -->

    <?php if (!empty($species)): ?>

        <section class="container pets-species-section">

            <div class="pets-species-heading">

                <span class="pets-eyebrow">
                    FIND YOUR COMPANION
                </span>

                <h2>Explore by species</h2>

            </div>

            <nav
                class="pets-species-tabs"
                aria-label="Browse pet species"
            >

                <a
                    href="<?= e(url($catalogueRoute)) ?>#pet-catalogue-results"
                    class="pets-species-tab
                    <?= $filterValue('species') === ''
                        ? 'is-active'
                        : '' ?>"
                    <?= $filterValue('species') === ''
                        ? 'aria-current="true"'
                        : '' ?>
                >
                    All Pets
                </a>

                <?php foreach ($species as $item): ?>

                    <?php
                    $activeSpecies =
                        $filterValue('species') === $item;
                    ?>

                    <a
                        href="<?= e(url(
                            $catalogueRoute,
                            ['species' => $item]
                        )) ?>#pet-catalogue-results"
                        class="pets-species-tab
                        <?= $activeSpecies
                            ? 'is-active'
                            : '' ?>"
                        <?= $activeSpecies
                            ? 'aria-current="true"'
                            : '' ?>
                    >
                        <?= e(ucfirst($item)) ?>
                    </a>

                <?php endforeach; ?>

            </nav>

        </section>

    <?php endif; ?>


    <!-- =====================================
         05. MAIN PET CATALOGUE
    ====================================== -->

    <section
        class="container pets-results"
        id="pet-catalogue-results"
    >

        <div class="pets-section-heading">

            <div>

                <span class="pets-eyebrow">
                    FIND YOUR PERFECT MATCH
                </span>

                <h2>Meet our pets</h2>

                <p>
                    Every companion has a story.
                    Find the one that feels right
                    for you.
                </p>

            </div>

        </div>


        <div class="pets-catalogue-layout">


            <!-- =============================
                 FILTER SIDEBAR
            ============================== -->

            <aside class="pets-filter-sidebar">

                <form
                    id="pets-filter-form"
                    class="pets-filter-form"
                    method="GET"
                    action="<?= e(BASE_URL . '/') ?>"
                    data-pets-filter-form
                >

                    <input
                        type="hidden"
                        name="page"
                        value="<?= e($catalogueRoute) ?>"
                    >

                    <div class="pets-filter-heading">

                        <h3>Refine your search</h3>

                        <a
                            href="<?= e(url(
                                $catalogueRoute
                            )) ?>#pet-catalogue-results"
                            class="pets-filter-clear"
                        >
                            Reset
                        </a>

                    </div>


                    <!-- Search -->

                    <div class="pets-filter-field">

                        <label for="pet-search">
                            Search
                        </label>

                        <input
                            id="pet-search"
                            type="search"
                            name="search"
                            value="<?= e(
                                $filterValue('search')
                            ) ?>"
                            placeholder="Name, breed or species"
                            maxlength="100"
                        >

                    </div>


                    <!-- Species -->

                    <div class="pets-filter-field">

                        <label for="pet-species">
                            Species
                        </label>

                        <select
                            id="pet-species"
                            name="species"
                            data-pets-species
                        >

                            <option value="">
                                All species
                            </option>

                            <?php foreach (
                                $species as $item
                            ): ?>

                                <option
                                    value="<?= e($item) ?>"
                                    <?= $filterValue('species')
                                        === $item
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= e(ucfirst($item)) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Breed -->

                    <div class="pets-filter-field">

                        <label for="pet-breed">
                            Breed
                        </label>

                        <select
                            id="pet-breed"
                            name="breed"
                            data-pets-breed
                        >

                            <option value="">
                                All breeds
                            </option>

                            <?php if (
                                $filterValue('breed') !== ''
                                && !in_array(
                                    $filterValue('breed'),
                                    $breeds,
                                    true
                                )
                            ): ?>

                                <option
                                    value="<?= e(
                                        $filterValue('breed')
                                    ) ?>"
                                    selected
                                >
                                    <?= e(
                                        $filterValue('breed')
                                    ) ?>
                                </option>

                            <?php endif; ?>

                            <?php foreach (
                                $breeds as $breed
                            ): ?>

                                <option
                                    value="<?= e($breed) ?>"
                                    <?= $filterValue('breed')
                                        === $breed
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= e($breed) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <small class="pets-filter-hint">
                            Apply filters to update breeds
                            for your selected species.
                        </small>

                    </div>


                    <!-- Gender -->

                    <div class="pets-filter-field">

                        <label for="pet-sex">
                            Gender
                        </label>

                        <select
                            id="pet-sex"
                            name="sex"
                        >

                            <option value="">
                                Any gender
                            </option>

                            <?php foreach (
                                $sexOptions as $value => $label
                            ): ?>

                                <option
                                    value="<?= e($value) ?>"
                                    <?= $filterValue('sex')
                                        === $value
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= e($label) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Size -->

                    <div class="pets-filter-field">

                        <label for="pet-size">
                            Size
                        </label>

                        <input
                            id="pet-size"
                            type="text"
                            name="size"
                            maxlength="100"
                            placeholder="e.g. Small"
                            value="<?= e(
                                $filterValue('size')
                            ) ?>"
                        >

                    </div>


                    <!-- Availability -->

                    <div class="pets-filter-field">

                        <label for="pet-status">
                            Availability
                        </label>

                        <select
                            id="pet-status"
                            name="status"
                        >

                            <option value="">
                                All listings
                            </option>

                            <?php foreach (
                                $statusOptions as $value => $label
                            ): ?>

                                <option
                                    value="<?= e($value) ?>"
                                    <?= $filterValue('status')
                                        === $value
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= e($label) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- Price range -->

                    <fieldset class="pets-price-filter">

                        <legend>Price range (GH&#8373;)</legend>

                        <div class="pets-price-filter__inputs">

                            <div class="pets-filter-field">

                                <label for="pet-min-price">
                                    Minimum
                                </label>

                                <input
                                    id="pet-min-price"
                                    type="number"
                                    name="min_price"
                                    min="0"
                                    max="9999999999.99"
                                    step="0.01"
                                    placeholder="0"
                                    value="<?= e(
                                        $filterValue('min_price')
                                    ) ?>"
                                    data-pets-min-price
                                >

                            </div>

                            <div class="pets-filter-field">

                                <label for="pet-max-price">
                                    Maximum
                                </label>

                                <input
                                    id="pet-max-price"
                                    type="number"
                                    name="max_price"
                                    min="0"
                                    max="9999999999.99"
                                    step="0.01"
                                    placeholder="Any"
                                    value="<?= e(
                                        $filterValue('max_price')
                                    ) ?>"
                                    data-pets-max-price
                                >

                            </div>

                        </div>

                    </fieldset>


                    <!-- Vaccination verification -->

                    <label class="pets-filter-checkbox">

                        <input
                            type="checkbox"
                            name="vaccination_verified"
                            value="1"
                            <?= !empty(
                                $filters['vaccination_verified']
                            )
                                ? 'checked'
                                : '' ?>
                        >

                        <span>

                            <strong>
                                Vaccination verified
                            </strong>

                            <small>
                                Show listings whose
                                vaccination records have
                                been verified.
                            </small>

                        </span>

                    </label>


                    <div
                        class="pets-filter-feedback"
                        data-pets-filter-feedback
                        role="alert"
                        hidden
                    ></div>

                    <button
                        type="submit"
                        class="btn btn-primary pets-filter-submit"
                    >
                        Apply Filters
                    </button>

                </form>


                <!-- Sidebar assistance -->

                <div class="pets-filter-help">

                    <span class="pets-eyebrow">
                        NEED A LITTLE HELP?
                    </span>

                    <h3>
                        Not sure which pet
                        is right for you?
                    </h3>

                    <p>
                        Speak with our team about
                        your lifestyle and the needs
                        of your future companion.
                    </p>

                    <a
                        href="<?= e(url('ask_our_team')) ?>"
                        class="pets-text-link"
                    >
                        Ask Our Team ↗
                    </a>

                </div>

            </aside>


            <!-- =============================
                 CATALOGUE RESULTS
            ============================== -->

            <div class="pets-results-content">

                <div class="pets-results-toolbar">

                    <div class="pets-results-count">

                        <strong>
                            <?= number_format($totalPets) ?>
                            <?= $totalPets === 1
                                ? 'pet'
                                : 'pets' ?>
                        </strong>

                        <span>
                            <?= $hasFilters
                                ? 'matching your search'
                                : 'in our catalogue' ?>
                        </span>

                    </div>

                    <div class="pets-sort">

                        <label for="pets-sort">
                            Sort by
                        </label>

                        <select
                            id="pets-sort"
                            name="sort"
                            form="pets-filter-form"
                            data-pets-sort
                        >

                            <?php foreach (
                                $sortOptions as $value => $label
                            ): ?>

                                <option
                                    value="<?= e($value) ?>"
                                    <?= $sort === $value
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= e($label) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <button
                            type="submit"
                            form="pets-filter-form"
                            class="pets-sort-apply"
                        >
                            Apply
                        </button>

                    </div>

                </div>


                <!-- Active filters -->

                <?php if (!empty($filters)): ?>

                    <div
                        class="pets-active-filters"
                        aria-label="Active filters"
                    >

                        <?php foreach (
                            $filters as $key => $value
                        ): ?>

                            <?php

                            if (!isset($filterLabels[$key])) {
                                continue;
                            }

                            $remainingFilters = $filters;

                            unset($remainingFilters[$key]);

                            // Changing species invalidates
                            // the existing breed selection.

                            if ($key === 'species') {
                                unset(
                                    $remainingFilters['breed']
                                );
                            }

                            $remainingFilters['sort'] = $sort;

                            $label = $filterLabels[$key];

                            if (
                                $key !== 'vaccination_verified'
                            ) {

                                $label .= ': ' . (string) $value;
                            }

                            ?>

                            <a
                                class="pets-filter-tag"
                                href="<?= e(url(
                                    $catalogueRoute,
                                    $remainingFilters
                                )) ?>#pet-catalogue-results"
                                aria-label="Remove <?= e($label) ?> filter"
                            >
                                <?= e($label) ?>

                                <span aria-hidden="true">
                                    ×
                                </span>
                            </a>

                        <?php endforeach; ?>

                        <a
                            href="<?= e(url(
                                $catalogueRoute
                            )) ?>#pet-catalogue-results"
                            class="pets-filter-clear"
                        >
                            Clear all
                        </a>

                    </div>

                <?php endif; ?>


                <!-- =========================
                     PET GRID
                ========================== -->

                <?php if (!empty($pets)): ?>

                    <div class="pets-catalogue-grid">

                        <?php foreach ($pets as $pet): ?>

                            <?php include ROOT_PATH .
                                '/views/components/pet_card.php'; ?>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="pets-empty">

                        <div
                            class="pets-empty__icon"
                            aria-hidden="true"
                        >

                            <svg
                                viewBox="0 0 48 48"
                                width="48"
                                height="48"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                            >
                                <ellipse
                                    cx="10" cy="15"
                                    rx="4" ry="6"
                                    transform="rotate(-25 10 15)"
                                />
                                <ellipse
                                    cx="20" cy="9"
                                    rx="4" ry="6"
                                />
                                <ellipse
                                    cx="30" cy="9"
                                    rx="4" ry="6"
                                />
                                <ellipse
                                    cx="39" cy="16"
                                    rx="4" ry="6"
                                    transform="rotate(25 39 16)"
                                />
                                <path d="
                                    M24 22
                                    C17 22 9 33 12 38
                                    C15 44 21 38 24 38
                                    C27 38 33 44 36 38
                                    C39 33 31 22 24 22Z
                                "/>
                            </svg>

                        </div>

                        <h3>
                            <?= $hasFilters
                                ? 'No matching companions'
                                : 'New companions coming soon' ?>
                        </h3>

                        <p>
                            <?= $hasFilters
                                ? 'Try adjusting your filters to discover more pets.'
                                : 'There are no public pet listings at the moment. Contact our team for more information.' ?>
                        </p>

                        <?php if ($hasFilters): ?>

                            <a
                                href="<?= e(url(
                                    $catalogueRoute
                                )) ?>#pet-catalogue-results"
                                class="btn btn-primary"
                            >
                                Clear Filters
                            </a>

                        <?php else: ?>

                            <a
                                href="<?= e(url('contact')) ?>"
                                class="btn btn-primary"
                            >
                                Contact Our Team
                            </a>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>


                <!-- =========================
                     PAGINATION
                ========================== -->

                <?php if ($totalPages > 1): ?>

                    <nav
                        class="pets-pagination"
                        aria-label="Pet catalogue pages"
                    >

                        <?php if ($currentPage > 1): ?>

                            <a
                                href="<?= e($pageLink(
                                    $currentPage - 1
                                )) ?>#pet-catalogue-results"
                                aria-label="Previous page"
                            >
                                ←
                            </a>

                        <?php endif; ?>

                        <?php

                        $firstPage = max(
                            1,
                            $currentPage - 2
                        );

                        $lastPage = min(
                            $totalPages,
                            $currentPage + 2
                        );

                        ?>

                        <?php if ($firstPage > 1): ?>

                            <a
                                href="<?= e($pageLink(1)) ?>#pet-catalogue-results"
                            >
                                1
                            </a>

                            <?php if ($firstPage > 2): ?>

                                <span>…</span>

                            <?php endif; ?>

                        <?php endif; ?>

                        <?php for (
                            $number = $firstPage;
                            $number <= $lastPage;
                            $number++
                        ): ?>

                            <a
                                href="<?= e($pageLink(
                                    $number
                                )) ?>#pet-catalogue-results"
                                class="<?= $number === $currentPage
                                    ? 'is-active'
                                    : '' ?>"
                                <?= $number === $currentPage
                                    ? 'aria-current="page"'
                                    : '' ?>
                                aria-label="Page <?= $number ?>"
                            >
                                <?= $number ?>
                            </a>

                        <?php endfor; ?>

                        <?php if (
                            $lastPage < $totalPages
                        ): ?>

                            <?php if (
                                $lastPage < $totalPages - 1
                            ): ?>

                                <span>…</span>

                            <?php endif; ?>

                            <a
                                href="<?= e($pageLink(
                                    $totalPages
                                )) ?>#pet-catalogue-results"
                            >
                                <?= $totalPages ?>
                            </a>

                        <?php endif; ?>

                        <?php if (
                            $currentPage < $totalPages
                        ): ?>

                            <a
                                href="<?= e($pageLink(
                                    $currentPage + 1
                                )) ?>#pet-catalogue-results"
                                aria-label="Next page"
                            >
                                →
                            </a>

                        <?php endif; ?>

                    </nav>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <!-- =====================================
         06. PET ENQUIRY PROCESS
    ====================================== -->

    <section
        class="pets-process-section"
        id="pet-enquiry-process"
    >

        <div class="container">

            <div class="pets-section-heading pets-section-heading--centred">

                <span class="pets-eyebrow">
                    FROM HELLO TO HOME
                </span>

                <h2>
                    Your journey starts here.
                </h2>

                <p>
                    Finding your new companion
                    begins with three simple steps.
                </p>

            </div>

            <div class="pets-process-grid">

                <article class="pets-process-card">

                    <span class="pets-process-card__number">
                        01
                    </span>

                    <h3>Find your companion</h3>

                    <p>
                        Browse our listings and explore
                        each pet's personality, age,
                        breed and care requirements.
                    </p>

                </article>

                <article class="pets-process-card">

                    <span class="pets-process-card__number">
                        02
                    </span>

                    <h3>Send an enquiry</h3>

                    <p>
                        Open the profile of an available
                        pet and submit your contact
                        information and questions.
                    </p>

                </article>

                <article class="pets-process-card">

                    <span class="pets-process-card__number">
                        03
                    </span>

                    <h3>Connect with our team</h3>

                    <p>
                        Our team reviews your enquiry
                        and discusses availability,
                        suitability and the next steps.
                    </p>

                </article>

            </div>

            <div class="pets-process-notice">

                <strong>
                    A lifetime commitment.
                </strong>

                <p>
                    Submitting an enquiry does not
                    automatically reserve or purchase
                    a pet. Availability and arrangements
                    are confirmed by our team.
                </p>

            </div>

        </div>

    </section>


    <!-- =====================================
         07. PET CARE SUPPORT
    ====================================== -->

    <section class="container pets-support">

        <div class="pets-section-heading">

            <div>

                <span class="pets-eyebrow">
                    BEYOND THE FIRST HELLO
                </span>

                <h2>
                    Everything your new pet needs.
                </h2>

                <p>
                    Support your companion at
                    every stage of their journey.
                </p>

            </div>

        </div>

        <div class="pets-support-grid">

            <article class="pets-support-card">

                <span class="pets-support-card__label">
                    01 / SHOP
                </span>

                <h3>Pet essentials</h3>

                <p>
                    Explore food, accessories,
                    toys and everyday supplies.
                </p>

                <a
                    href="<?= e(url('shop')) ?>"
                    class="pets-text-link"
                >
                    Explore the Shop ↗
                </a>

            </article>

            <article class="pets-support-card">

                <span class="pets-support-card__label">
                    02 / SERVICES
                </span>

                <h3>Professional care</h3>

                <p>
                    Discover services that support
                    your pet's wellbeing and comfort.
                </p>

                <a
                    href="<?= e(url('services')) ?>"
                    class="pets-text-link"
                >
                    Discover Services ↗
                </a>

            </article>

            <article class="pets-support-card">

                <span class="pets-support-card__label">
                    03 / TRAINING
                </span>

                <h3>Learn together</h3>

                <p>
                    Build confidence and strengthen
                    your bond through pet-care
                    education and training.
                </p>

                <a
                    href="<?= e(url('training')) ?>"
                    class="pets-text-link"
                >
                    Explore Training ↗
                </a>

            </article>

        </div>

    </section>


    <!-- =====================================
         08. FINAL CALL TO ACTION
    ====================================== -->

    <section class="container pets-final-section">

        <div class="pets-final-cta">

            <div>

                <span class="pets-eyebrow">
                    LET'S FIND YOUR MATCH
                </span>

                <h2>
                    Ready for a little more love?
                </h2>

                <p>
                    Whether you are welcoming your
                    first pet or growing your family,
                    we are here to help.
                </p>

            </div>

            <div class="pets-final-cta__actions">

                <a
                    href="<?= e(url('contact')) ?>"
                    class="btn btn-primary"
                >
                    Contact Our Team ↗
                </a>

                <?php if ($isLoggedIn): ?>

                    <a
                        href="<?= e(url(
                            'account_pet_inquiries'
                        )) ?>"
                        class="btn btn-outline"
                    >
                        My Pet Enquiries
                    </a>

                <?php else: ?>

                    <a
                        href="#pet-catalogue-results"
                        class="btn btn-outline"
                    >
                        Browse Our Pets
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </section>

</main>
