
<?php

// =============================================
// SERVICES & TRAINING DETAILS
// =============================================

$trainingMode = ($catalogueMode ?? 'services') === 'training';

$record = $trainingMode
    ? ($program ?? [])
    : ($service ?? []);

$recordId = (int) ($record['id'] ?? 0);

$name = $trainingMode
    ? ($record['title'] ?? 'Training Programme')
    : ($record['name'] ?? 'Pet Care Service');

$catalogueLabel = $trainingMode
    ? 'Training & Learning'
    : 'Our Services';

$route = $trainingMode ? 'training' : 'services';

$detailRoute = $trainingMode
    ? 'training_details'
    : 'service_details';

$relatedRecords = $trainingMode
    ? ($relatedPrograms ?? [])
    : ($relatedServices ?? []);

$pets = $pets ?? [];
$reviews = $reviews ?? [];
$availability = $availability ?? [];
$remainingCapacity = $remainingCapacity ?? null;

$loggedIn = !empty($isLoggedIn);

$isCustomer = $loggedIn && Auth::isCustomer();

$placeholder = asset(
    'images/placeholders/product-placeholder.svg'
);


// =============================================
// DISPLAY HELPERS
// =============================================

$mediaUrl = static function ($path) {

    if (!is_string($path)) {
        return null;
    }

    $path = trim($path);

    if (
        preg_match(
            '#^(assets|uploads)/[a-zA-Z0-9_./ -]+$#D',
            $path
        )
        && !str_contains($path, '..')
    ) {
        return rtrim(BASE_URL, '/') . '/' . $path;
    }

    return null;
};

$formatLabel = static function ($value) {
    return ucwords(
        str_replace('_', ' ', (string) $value)
    );
};

$formatPrice = static function ($item, $training = false) {

    $price = $item['price'] ?? null;

    if ($training) {

        if ($price === null) {
            return 'Contact us';
        }

        return (float) $price === 0.0
            ? 'Free'
            : 'GH₵ ' . number_format((float) $price, 2);
    }

    return match ($item['price_type'] ?? '') {

        'free' => 'Free',

        'fixed' => $price !== null
            ? 'GH₵ ' . number_format((float) $price, 2)
            : 'Contact us',

        'starting_from' => $price !== null
            ? 'From GH₵ ' . number_format((float) $price, 2)
            : 'Contact us',

        default => 'Request a quote'
    };
};

$formatDuration = static function ($minutes) {

    $minutes = (int) $minutes;

    if ($minutes <= 0) {
        return 'To be confirmed';
    }

    $hours = intdiv($minutes, 60);
    $remainder = $minutes % 60;

    if ($hours === 0) {
        return $remainder . ' min';
    }

    return $hours . ' hr'
        . ($remainder ? ' ' . $remainder . ' min' : '');
};

$image = $mediaUrl($record['image'] ?? null)
    ?? $placeholder;

$video = $mediaUrl($record['video'] ?? null);

$price = $formatPrice($record, $trainingMode);

$duration = $formatDuration(
    $record['duration_minutes'] ?? 0
);

$category = $trainingMode
    ? $formatLabel($record['difficulty'] ?? 'all_levels')
    : $formatLabel($record['category'] ?? 'Pet Care');

$description = $record['description'] ?? '';

$shortDescription = $record['short_description'] ?? '';

if (!$shortDescription && $description) {
    $shortDescription = mb_strimwidth(
        $description,
        0,
        220,
        '…'
    );
}

$availableSlots = array_values(
    array_filter(
        $availability,
        static function ($slot) {

            return (int) ($slot['remaining_places'] ?? 0) > 0
                && strtotime(
                    ($slot['available_date'] ?? '')
                    . ' '
                    . ($slot['start_time'] ?? '')
                ) > time();
        }
    )
);

$bookingUrl = url(
    'appointments',
    ['service_id' => $recordId]
);

?>

<main
    class="care-detail-page"
    data-care-detail
    data-mode="<?= $trainingMode ? 'training' : 'services' ?>"
    data-record-id="<?= $recordId ?>"
>

    <!-- =====================================
         01. BREADCRUMBS
    ====================================== -->

    <div class="container care-detail-navigation">

        <nav class="breadcrumbs" aria-label="Breadcrumb">

            <a href="<?= e(url('home')) ?>">Home</a>

            <span aria-hidden="true">/</span>

            <a href="<?= e(url($route)) ?>">
                <?= e($catalogueLabel) ?>
            </a>

            <span aria-hidden="true">/</span>

            <span aria-current="page">
                <?= e($name) ?>
            </span>

        </nav>

        <a
            class="care-detail-back"
            href="<?= e(url($route)) ?>"
        >
            <span aria-hidden="true">←</span>
            Back to <?= $trainingMode ? 'training' : 'services' ?>
        </a>

    </div>


    <!-- =====================================
         02. MAIN DETAILS
    ====================================== -->

    <section class="container care-detail-overview">

        <div class="care-detail-layout">

            <!-- IMAGE & VIDEO -->

            <div class="care-detail-gallery">

                <div class="care-detail-image">

                    <img
                        src="<?= e($image) ?>"
                        alt="<?= e($name) ?>"
                        data-fallback="<?= e($placeholder) ?>"
                        loading="eager"
                    >

                    <span class="care-detail-image-badge">
                        <?= e($category) ?>
                    </span>

                </div>

                <?php if ($video): ?>

                    <div class="care-detail-video">

                        <video
                            controls
                            playsinline
                            preload="metadata"
                            poster="<?= e($image) ?>"
                        >
                            <source src="<?= e($video) ?>">
                            Your browser does not support video playback.
                        </video>

                    </div>

                <?php endif; ?>

                <div class="care-detail-image-caption">

                    <span class="care-detail-caption-icon">
                        ♡
                    </span>

                    <div>

                        <strong>
                            Care that makes a difference.
                        </strong>

                        <p>
                            Thoughtfully designed for your
                            companion's wellbeing.
                        </p>

                    </div>

                </div>

            </div>


            <!-- SERVICE / PROGRAMME INFORMATION -->

            <div class="care-detail-information">

                <span class="care-eyebrow">

                    <?= $trainingMode
                        ? 'Learn. Grow. Connect.'
                        : 'Exceptional care for your companion.' ?>

                </span>

                <h1><?= e($name) ?></h1>

                <?php if (!$trainingMode && !empty($reviews)): ?>

                    <div class="care-detail-rating">

                        <?php

                        $ratings = array_filter(
                            array_column($reviews, 'rating'),
                            static fn($rating) =>
                                is_numeric($rating)
                                && $rating >= 1
                                && $rating <= 5
                        );

                        $averageRating = count($ratings)
                            ? array_sum($ratings) / count($ratings)
                            : null;

                        ?>

                        <?php if ($averageRating !== null): ?>

                            <span
                                class="care-detail-stars"
                                aria-hidden="true"
                            >
                                <?= str_repeat(
                                    '★',
                                    (int) round($averageRating)
                                ) ?>
                                <?= str_repeat(
                                    '☆',
                                    5 - (int) round($averageRating)
                                ) ?>
                            </span>

                            <strong>
                                <?= number_format($averageRating, 1) ?>
                            </strong>

                            <a href="#care-detail-reviews">
                                (<?= count($ratings) ?> displayed reviews)
                            </a>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

                <?php if ($shortDescription): ?>

                    <p class="care-detail-description">
                        <?= e($shortDescription) ?>
                    </p>

                <?php endif; ?>


                <!-- QUICK FACTS -->

                <div class="care-detail-facts">

                    <div class="care-detail-fact">

                        <span>Duration</span>

                        <strong><?= e($duration) ?></strong>

                    </div>

                    <?php if ($trainingMode): ?>

                        <div class="care-detail-fact">

                            <span>Sessions</span>

                            <strong>
                                <?= (int) ($record['number_of_sessions'] ?? 1) ?>
                            </strong>

                        </div>

                        <div class="care-detail-fact">

                            <span>Training mode</span>

                            <strong>
                                <?= e($formatLabel(
                                    $record['mode'] ?? ''
                                )) ?>
                            </strong>

                        </div>

                        <div class="care-detail-fact">

                            <span>Difficulty</span>

                            <strong><?= e($category) ?></strong>

                        </div>

                    <?php else: ?>

                        <div class="care-detail-fact">

                            <span>Category</span>

                            <strong><?= e($category) ?></strong>

                        </div>

                    <?php endif; ?>

                    <?php if (!empty($record['suitable_species'])): ?>

                        <div class="care-detail-fact">

                            <span>Suitable for</span>

                            <strong>
                                <?= e($record['suitable_species']) ?>
                            </strong>

                        </div>

                    <?php endif; ?>

                    <?php if (
                        $trainingMode
                        && !empty($record['location'])
                    ): ?>

                        <div class="care-detail-fact">

                            <span>Location</span>

                            <strong>
                                <?= e($record['location']) ?>
                            </strong>

                        </div>

                    <?php endif; ?>

                </div>


                <!-- PRICE -->

                <div class="care-detail-price-panel">

                    <span class="care-detail-price-label">
                        <?= $trainingMode
                            ? 'Programme fee'
                            : 'Service price' ?>
                    </span>

                    <strong class="care-detail-price">
                        <?= e($price) ?>
                    </strong>

                    <?php if (
                        !$trainingMode
                        && ($record['price_type'] ?? '') === 'starting_from'
                    ): ?>

                        <p>
                            Final pricing will be confirmed
                            based on your pet's requirements.
                        </p>

                    <?php elseif (!$trainingMode): ?>

                        <p>
                            Appointment requests are subject
                            to confirmation by our team.
                        </p>

                    <?php else: ?>

                        <p>
                            Your enrolment will be reviewed
                            and confirmed by our team.
                        </p>

                    <?php endif; ?>

                </div>


                <!-- =================================
                     SERVICE BOOKING ACTION
                ================================== -->

                <?php if (!$trainingMode): ?>

                    <div class="care-detail-actions">

                        <?php if (empty($canBook)): ?>

                            <button
                                class="btn btn-primary"
                                disabled
                            >
                                Currently Unavailable
                            </button>

                        <?php elseif (!$loggedIn): ?>

                            <a
                                class="btn btn-primary"
                                href="<?= e(url('login')) ?>"
                            >
                                Sign In to Book
                                <span aria-hidden="true">↗</span>
                            </a>

                        <?php elseif ($isCustomer): ?>

                            <a
                                class="btn btn-primary"
                                href="<?= e($bookingUrl) ?>"
                            >
                                Book an Appointment
                                <span aria-hidden="true">↗</span>
                            </a>

                        <?php else: ?>

                            <p class="care-detail-notice">
                                Please use a customer account
                                to book an appointment.
                            </p>

                        <?php endif; ?>

                        <a
                            class="btn btn-outline"
                            href="<?= e(url('contact')) ?>"
                        >
                            Ask Our Team
                        </a>

                    </div>

                <?php else: ?>


                    <!-- =================================
                         TRAINING ENROLMENT ACTION
                    ================================== -->

                    <div class="care-detail-capacity">

                        <?php if (empty($canEnroll)): ?>

                            <span class="care-capacity-dot is-full"></span>

                            Programme currently full

                        <?php elseif ($remainingCapacity === null): ?>

                            <span class="care-capacity-dot"></span>

                            Enrolment open

                        <?php else: ?>

                            <span class="care-capacity-dot"></span>

                            <?= (int) $remainingCapacity ?>
                            place(s) remaining

                        <?php endif; ?>

                    </div>

                    <div class="care-detail-actions">

                        <?php if (empty($canEnroll)): ?>

                            <button
                                class="btn btn-primary"
                                disabled
                            >
                                Programme Full
                            </button>

                        <?php elseif (!$loggedIn): ?>

                            <a
                                class="btn btn-primary"
                                href="<?= e(url('login')) ?>"
                            >
                                Sign In to Enrol
                                <span aria-hidden="true">↗</span>
                            </a>

                        <?php elseif ($isCustomer): ?>

                            <a
                                class="btn btn-primary"
                                href="#training-enrollment"
                            >
                                Enrol in Programme
                                <span aria-hidden="true">↗</span>
                            </a>

                        <?php else: ?>

                            <p class="care-detail-notice">
                                Please use a customer account
                                to enrol in this programme.
                            </p>

                        <?php endif; ?>

                        <a
                            class="btn btn-outline"
                            href="<?= e(url('contact')) ?>"
                        >
                            Ask Our Team
                        </a>

                    </div>

                <?php endif; ?>

                <div class="care-detail-reassurance">

                    <span>✓ Personalised care</span>

                    <span>✓ Customer support</span>

                    <span>✓ Confirmation before attendance</span>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================
         03. SECTION NAVIGATION
    ====================================== -->

    <div class="care-detail-section-navigation">

        <nav
            class="container care-detail-section-links"
            aria-label="Page sections"
        >

            <a href="#care-detail-about">
                Overview
            </a>

            <?php if ($trainingMode): ?>

                <?php if (!empty($record['learning_outcomes'])): ?>

                    <a href="#care-learning-outcomes">
                        Learning Outcomes
                    </a>

                <?php endif; ?>

                <?php if ($isCustomer && !empty($canEnroll)): ?>

                    <a href="#training-enrollment">
                        Enrolment
                    </a>

                <?php endif; ?>

            <?php else: ?>

                <a href="#care-availability">
                    Availability
                </a>

                <a href="#care-detail-reviews">
                    Reviews
                </a>

            <?php endif; ?>

            <?php if (!empty($record['requirements'])): ?>

                <a href="#care-requirements">
                    Requirements
                </a>

            <?php endif; ?>

            <?php if (!empty($relatedRecords)): ?>

                <a href="#care-related">
                    Explore More
                </a>

            <?php endif; ?>

        </nav>

    </div>


    <!-- =====================================
         04. FULL DESCRIPTION
    ====================================== -->

    <section class="container care-detail-body">

        <div class="care-detail-body-layout">

            <div class="care-detail-main-content">

                <article
                    class="care-detail-content-card"
                    id="care-detail-about"
                >

                    <span class="care-eyebrow">
                        The experience
                    </span>

                    <h2>
                        About this <?= $trainingMode
                            ? 'programme'
                            : 'service' ?>
                    </h2>

                    <?php if ($description): ?>

                        <div class="care-detail-rich-text">
                            <?= nl2br(e($description)) ?>
                        </div>

                    <?php else: ?>

                        <p>
                            Contact our team for more
                            information about this offering.
                        </p>

                    <?php endif; ?>

                </article>


                <!-- LEARNING OUTCOMES -->

                <?php if (
                    $trainingMode
                    && !empty($record['learning_outcomes'])
                ): ?>

                    <article
                        class="care-detail-content-card"
                        id="care-learning-outcomes"
                    >

                        <span class="care-eyebrow">
                            Build your confidence
                        </span>

                        <h2>What you will learn</h2>

                        <div class="care-learning-list">

                            <?php

                            $outcomes = preg_split(
                                '/\R+/',
                                $record['learning_outcomes'],
                                -1,
                                PREG_SPLIT_NO_EMPTY
                            );

                            ?>

                            <?php foreach ($outcomes as $outcome): ?>

                                <?php if (trim($outcome) !== ''): ?>

                                    <div class="care-learning-item">

                                        <span aria-hidden="true">✓</span>

                                        <p><?= e(trim($outcome)) ?></p>

                                    </div>

                                <?php endif; ?>

                            <?php endforeach; ?>

                        </div>

                    </article>

                <?php endif; ?>


                <!-- REQUIREMENTS -->

                <?php if (!empty($record['requirements'])): ?>

                    <article
                        class="care-detail-content-card"
                        id="care-requirements"
                    >

                        <span class="care-eyebrow">
                            Before you arrive
                        </span>

                        <h2>Requirements</h2>

                        <div class="care-detail-rich-text">
                            <?= nl2br(e($record['requirements'])) ?>
                        </div>

                    </article>

                <?php endif; ?>


                <!-- PREPARATION INSTRUCTIONS -->

                <?php if (
                    !$trainingMode
                    && !empty($record['preparation_instructions'])
                ): ?>

                    <article class="care-detail-content-card">

                        <span class="care-eyebrow">
                            Get your pet ready
                        </span>

                        <h2>How to prepare</h2>

                        <div class="care-detail-rich-text">
                            <?= nl2br(e(
                                $record['preparation_instructions']
                            )) ?>
                        </div>

                    </article>

                <?php endif; ?>


                <!-- INSTRUCTOR -->

                <?php if (
                    $trainingMode
                    && !empty($record['instructor_name'])
                ): ?>

                    <article class="care-detail-content-card">

                        <span class="care-eyebrow">
                            Learn with guidance
                        </span>

                        <h2>Your instructor</h2>

                        <div class="care-instructor">

                            <div
                                class="care-instructor-avatar"
                                aria-hidden="true"
                            >
                                <?= e(mb_strtoupper(
                                    mb_substr(
                                        $record['instructor_name'],
                                        0,
                                        1
                                    )
                                )) ?>
                            </div>

                            <div>

                                <h3>
                                    <?= e($record['instructor_name']) ?>
                                </h3>

                                <p>Programme instructor</p>

                            </div>

                        </div>

                    </article>

                <?php endif; ?>


                <!-- =================================
                     05. SERVICE AVAILABILITY
                ================================== -->

                <?php if (!$trainingMode): ?>

                    <article
                        class="care-detail-content-card"
                        id="care-availability"
                        data-care-availability
                        data-service-id="<?= $recordId ?>"
                    >

                        <span class="care-eyebrow">
                            Plan your visit
                        </span>

                        <h2>Upcoming availability</h2>

                        <p>
                            Explore published appointment
                            times and request a convenient slot.
                        </p>

                        <div class="care-availability-filter">

                            <label for="care-availability-date">
                                Filter by date
                            </label>

                            <div class="care-availability-controls">

                                <input
                                    type="date"
                                    id="care-availability-date"
                                    min="<?= date('Y-m-d') ?>"
                                    data-care-availability-date
                                >

                                <button
                                    type="button"
                                    class="btn btn-outline"
                                    data-care-availability-check
                                >
                                    Check Availability
                                </button>

                                <button
                                    type="button"
                                    class="care-clear"
                                    data-care-availability-reset
                                >
                                    Reset
                                </button>

                            </div>

                        </div>

                        <div
                            class="care-availability-results"
                            data-care-availability-results
                            aria-live="polite"
                        >

                            <?php if (empty($availableSlots)): ?>

                                <div class="care-availability-empty">

                                    <h3>No published slots available</h3>

                                    <p>
                                        Contact our team for
                                        assistance with scheduling.
                                    </p>

                                </div>

                            <?php else: ?>

                                <?php foreach (
                                    array_slice($availableSlots, 0, 6)
                                    as $slot
                                ): ?>

                                    <div class="care-availability-slot">

                                        <div>

                                            <strong>
                                                <?= e(date(
                                                    'D, d M Y',
                                                    strtotime(
                                                        $slot['available_date']
                                                    )
                                                )) ?>
                                            </strong>

                                            <span>
                                                <?= e(date(
                                                    'g:i A',
                                                    strtotime(
                                                        $slot['start_time']
                                                    )
                                                )) ?>
                                                –
                                                <?= e(date(
                                                    'g:i A',
                                                    strtotime(
                                                        $slot['end_time']
                                                    )
                                                )) ?>
                                            </span>

                                        </div>

                                        <span class="care-slot-places">
                                            <?= (int) $slot['remaining_places'] ?>
                                            place(s)
                                        </span>

                                    </div>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </div>

                        <p class="care-detail-small-print">

                            Availability is indicative.
                            Your appointment is only confirmed
                            after approval by our team.

                        </p>

                        <?php if ($isCustomer && !empty($canBook)): ?>

                            <a
                                href="<?= e($bookingUrl) ?>"
                                class="btn btn-primary"
                            >
                                Continue to Booking
                                <span aria-hidden="true">↗</span>
                            </a>

                        <?php elseif (!$loggedIn && !empty($canBook)): ?>

                            <a
                                href="<?= e(url('login')) ?>"
                                class="btn btn-primary"
                            >
                                Sign In to Book
                            </a>

                        <?php endif; ?>

                    </article>

                <?php endif; ?>


                <!-- =================================
                     06. TRAINING ENROLMENT FORM
                ================================== -->

                <?php if (
                    $trainingMode
                    && $isCustomer
                    && !empty($canEnroll)
                ): ?>

                    <article
                        class="care-detail-content-card care-enrollment"
                        id="training-enrollment"
                    >

                        <span class="care-eyebrow">
                            Start your learning journey
                        </span>

                        <h2>Request enrolment</h2>

                        <p>
                            Complete the form below and our
                            team will confirm your enrolment.
                        </p>

                        <form
                            class="care-enrollment-form"
                            action="<?= e(url(
                                $enrollmentRoute ?? 'training_enroll'
                            )) ?>"
                            method="POST"
                            data-training-enrollment-form
                            data-success-url="<?= e(url('account_training')) ?>"
                        >

                            <?= Security::csrfField() ?>

                            <input
                                type="hidden"
                                name="training_id"
                                value="<?= $recordId ?>"
                            >

                            <div class="care-enrollment-summary">

                                <div>

                                    <span>Selected programme</span>

                                    <strong><?= e($name) ?></strong>

                                </div>

                                <strong><?= e($price) ?></strong>

                            </div>

                            <div class="care-form-field">

                                <label for="training-pet">
                                    Select your pet
                                    <span>(Optional)</span>
                                </label>

                                <select
                                    name="pet_profile_id"
                                    id="training-pet"
                                >

                                    <option value="">
                                        No pet selected
                                    </option>

                                    <?php foreach ($pets as $pet): ?>

                                        <option
                                            value="<?= (int) $pet['id'] ?>"
                                        >
                                            <?= e($pet['name'] ?? 'My pet') ?>

                                            <?php if (!empty($pet['species'])): ?>

                                                — <?= e($pet['species']) ?>

                                            <?php endif; ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <?php if (empty($pets)): ?>

                                    <small>
                                        You can add a pet profile
                                        from your account.
                                    </small>

                                <?php endif; ?>

                            </div>

                            <div class="care-form-field">

                                <label for="training-date">
                                    Preferred training date
                                    <span>(Optional)</span>
                                </label>

                                <input
                                    type="date"
                                    name="preferred_date"
                                    id="training-date"
                                    min="<?= date('Y-m-d') ?>"
                                >

                                <small>
                                    Your final training schedule
                                    will be confirmed by our team.
                                </small>

                            </div>

                            <div class="care-form-field">

                                <label for="training-notes">
                                    Additional information
                                    <span>(Optional)</span>
                                </label>

                                <textarea
                                    name="customer_notes"
                                    id="training-notes"
                                    rows="5"
                                    maxlength="2000"
                                    placeholder="Tell us about your pet, learning goals or any special requirements..."
                                    data-training-notes
                                ></textarea>

                                <small
                                    class="care-character-count"
                                    data-training-character-count
                                >
                                    0 / 2000
                                </small>

                            </div>

                            <div class="care-enrollment-notice">

                                <strong>What happens next?</strong>

                                <p>
                                    Your request will be submitted
                                    for review. You can track its
                                    status from your account.
                                    Submitting this form does not
                                    collect payment.
                                </p>

                            </div>

                            <div
                                class="care-form-feedback"
                                data-training-feedback
                                role="status"
                                aria-live="polite"
                                hidden
                            ></div>

                            <button
                                type="submit"
                                class="btn btn-primary"
                                data-training-submit
                                disabled
                            >

                                <span data-training-submit-label>
                                    Submit Enrolment Request
                                </span>

                                <span aria-hidden="true">↗</span>

                            </button>

                            <noscript>
                                <p>
                                    Please enable JavaScript
                                    to submit your enrolment.
                                </p>
                            </noscript>

                        </form>

                    </article>

                <?php endif; ?>

            </div>


            <!-- =================================
                 07. SIDEBAR
            ================================== -->

            <aside class="care-detail-sidebar">

                <div class="care-detail-sidebar-card">

                    <span class="care-eyebrow">
                        Good to know
                    </span>

                    <h3>
                        <?= $trainingMode
                            ? 'How enrolment works'
                            : 'How booking works' ?>
                    </h3>

                    <div class="care-process">

                        <div class="care-process-step">

                            <span>01</span>

                            <div>

                                <strong>
                                    <?= $trainingMode
                                        ? 'Choose your programme'
                                        : 'Choose your service' ?>
                                </strong>

                                <p>
                                    Find the right option for
                                    you and your companion.
                                </p>

                            </div>

                        </div>

                        <div class="care-process-step">

                            <span>02</span>

                            <div>

                                <strong>Submit your request</strong>

                                <p>
                                    Share your preferred schedule
                                    and relevant pet information.
                                </p>

                            </div>

                        </div>

                        <div class="care-process-step">

                            <span>03</span>

                            <div>

                                <strong>Receive confirmation</strong>

                                <p>
                                    Our team reviews your request
                                    and confirms the arrangements.
                                </p>

                            </div>

                        </div>

                        <div class="care-process-step">

                            <span>04</span>

                            <div>

                                <strong>
                                    <?= $trainingMode
                                        ? 'Begin learning'
                                        : 'Enjoy exceptional care' ?>
                                </strong>

                                <p>
                                    Attend your confirmed session
                                    as arranged with our team.
                                </p>

                            </div>

                        </div>

                    </div>

                </div>

                <div class="care-detail-help-card">

                    <span class="care-eyebrow">
                        We're here for you
                    </span>

                    <h3>Need a little guidance?</h3>

                    <p>
                        Let us help you find the right care
                        for your companion.
                    </p>

                    <a
                        class="btn btn-primary"
                        href="<?= e(url('contact')) ?>"
                    >
                        Talk to Our Team
                        <span aria-hidden="true">↗</span>
                    </a>

                    <a
                        class="care-detail-help-link"
                        href="<?= e(url('faq')) ?>"
                    >
                        Frequently Asked Questions
                    </a>

                </div>

                <?php if ($isCustomer): ?>

                    <div class="care-detail-account-card">

                        <h3>Manage your requests</h3>

                        <p>
                            View updates and manage your
                            existing requests from your account.
                        </p>

                        <a
                            class="btn btn-outline"
                            href="<?= e(url(
                                $trainingMode
                                    ? 'account_training'
                                    : 'account_appointments'
                            )) ?>"
                        >
                            <?= $trainingMode
                                ? 'My Training'
                                : 'My Appointments' ?>
                        </a>

                    </div>

                <?php endif; ?>

            </aside>

        </div>

    </section>


    <!-- =====================================
         08. SERVICE REVIEWS
    ====================================== -->

    <?php if (!$trainingMode): ?>

        <section
            class="care-detail-reviews-section"
            id="care-detail-reviews"
        >

            <div class="container">

                <div class="care-section-heading">

                    <span class="care-eyebrow">
                        From our community
                    </span>

                    <h2>What pet parents say.</h2>

                    <p>
                        Experiences shared by our customers.
                    </p>

                </div>

                <?php if (empty($reviews)): ?>

                    <div class="care-detail-empty-reviews">

                        <span aria-hidden="true">☆</span>

                        <h3>No reviews yet</h3>

                        <p>
                            Customer experiences will appear here
                            once reviews have been published.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="care-detail-review-grid">

                        <?php foreach (
                            array_slice($reviews, 0, 6)
                            as $review
                        ): ?>

                            <?php require ROOT_PATH
                                . '/views/components/review_card.php'; ?>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

                <div class="care-detail-centred-action">

                    <a
                        href="<?= e(url('reviews')) ?>"
                        class="btn btn-outline"
                    >
                        Explore Customer Reviews
                        <span aria-hidden="true">↗</span>
                    </a>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================
         09. RELATED SERVICES & PROGRAMMES
    ====================================== -->

    <?php if (!empty($relatedRecords)): ?>

        <section
            class="container care-detail-related"
            id="care-related"
        >

            <div class="care-detail-related-heading">

                <div>

                    <span class="care-eyebrow">
                        Discover more
                    </span>

                    <h2>
                        <?= $trainingMode
                            ? 'Keep learning.'
                            : 'More ways to care.' ?>
                    </h2>

                </div>

                <a
                    class="btn btn-outline"
                    href="<?= e(url($route)) ?>"
                >
                    View All
                    <span aria-hidden="true">↗</span>
                </a>

            </div>

            <div class="care-detail-related-grid">

                <?php foreach ($relatedRecords as $related): ?>

                    <?php

                    $relatedName = $trainingMode
                        ? ($related['title'] ?? '')
                        : ($related['name'] ?? '');

                    $relatedImage = $mediaUrl(
                        $related['image'] ?? null
                    ) ?? $placeholder;

                    $relatedUrl = url(
                        $detailRoute,
                        ['slug' => $related['slug']]
                    );

                    $relatedCategory = $trainingMode
                        ? $formatLabel($related['difficulty'] ?? '')
                        : $formatLabel($related['category'] ?? '');

                    ?>

                    <article class="care-related-card">

                        <a
                            class="care-related-card__image"
                            href="<?= e($relatedUrl) ?>"
                        >

                            <img
                                src="<?= e($relatedImage) ?>"
                                alt="<?= e($relatedName) ?>"
                                loading="lazy"
                                data-fallback="<?= e($placeholder) ?>"
                            >

                        </a>

                        <div class="care-related-card__body">

                            <span class="care-eyebrow">
                                <?= e($relatedCategory) ?>
                            </span>

                            <h3>

                                <a href="<?= e($relatedUrl) ?>">
                                    <?= e($relatedName) ?>
                                </a>

                            </h3>

                            <span class="care-related-duration">
                                <?= e($formatDuration(
                                    $related['duration_minutes'] ?? 0
                                )) ?>
                            </span>

                            <div class="care-related-card__footer">

                                <strong>
                                    <?= e($formatPrice(
                                        $related,
                                        $trainingMode
                                    )) ?>
                                </strong>

                                <a
                                    href="<?= e($relatedUrl) ?>"
                                    class="care-related-link"
                                    aria-label="<?= e(
                                        'Learn more about ' . $relatedName
                                    ) ?>"
                                >
                                    ↗
                                </a>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================
         10. FINAL CALL TO ACTION
    ====================================== -->

    <section class="container care-detail-final-section">

        <div class="care-detail-final-cta">

            <div>

                <span class="care-eyebrow">
                    Because they deserve the best
                </span>

                <h2>
                    Happier pets.<br>
                    More confident pet parents.
                </h2>

                <p>
                    Discover thoughtful products, professional
                    care and practical guidance for every stage
                    of your companion's life.
                </p>

            </div>

            <div class="care-detail-final-actions">

                <a
                    href="<?= e(url('shop')) ?>"
                    class="btn btn-primary"
                >
                    Explore Our Shop
                    <span aria-hidden="true">↗</span>
                </a>

                <a
                    href="<?= e(url(
                        $trainingMode ? 'services' : 'training'
                    )) ?>"
                    class="btn btn-outline"
                >
                    <?= $trainingMode
                        ? 'Explore Services'
                        : 'Explore Training' ?>
                </a>

            </div>

        </div>

    </section>

</main>
