
<?php

/**
 * =============================================
 * brandenpets
 * INDIVIDUAL PET DETAILS
 * PHASE 5E.3
 * =============================================
 */

$pet = $pet ?? [];
$images = $images ?? [];
$relatedPets = $relatedPets ?? [];
$customer = $customer ?? [];

$isLoggedIn = !empty($isLoggedIn);

$catalogueRoute = $catalogueRoute ?? 'pets';

$inquiryRoute = $inquiryRoute ?? 'pet_inquiry';

$inquiriesRoute = $inquiriesRoute
    ?? 'account_pet_inquiries';

$petId = (int) ($pet['id'] ?? 0);

$petName = $pet['name'] ?? 'Our Companion';

$status = $pet['status'] ?? 'unavailable';

$canInquire = !empty($canInquire)
    && $status === 'available'
    && $petId > 0;

$placeholder = asset(
    'images/placeholders/product-placeholder.svg'
);


/* =============================================
   01. DISPLAY HELPERS
============================================= */

$displayValue = static function (
    $value,
    $fallback = 'Not specified'
) {

    if (!is_scalar($value)) {
        return $fallback;
    }

    $value = trim((string) $value);

    return $value !== ''
        ? $value
        : $fallback;
};


$mediaUrl = static function ($path) use (
    $placeholder
) {

    if (!is_string($path)) {
        return $placeholder;
    }

    $path = ltrim(trim($path), '/');

    if (
        $path === ''
        || strpos($path, '..') !== false
        || !is_file(ROOT_PATH . '/' . $path)
        || !preg_match(
            '#^(assets|uploads)/[a-zA-Z0-9_./ -]+$#D',
            $path
        )
    ) {
        return $placeholder;
    }

    return BASE_URL . '/' . implode('/', array_map('rawurlencode', explode('/', $path)));
};


$species = $displayValue(
    $pet['species'] ?? null
);

$breed = $displayValue(
    $pet['breed'] ?? null
);

$gender = ucfirst(
    $displayValue($pet['sex'] ?? null)
);

if (strtolower($gender) === 'unknown') {
    $gender = 'Not specified';
}

$size = $displayValue(
    $pet['size'] ?? null
);

$colour = $displayValue(
    $pet['colour'] ?? null
);

$weight = $displayValue(
    $pet['weight'] ?? null
);

$vaccinationVerified =
    (int) ($pet['vaccination_verified'] ?? 0) === 1;

$isFeatured =
    (int) ($pet['is_featured'] ?? 0) === 1;


/* =============================================
   02. AGE CALCULATION
============================================= */

$ageMonths = null;

$birthDate = $pet['date_of_birth'] ?? null;

if (
    is_string($birthDate)
    && $birthDate !== ''
) {

    $birth = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $birthDate
    );

    $today = new DateTimeImmutable('today');

    if (
        $birth
        && $birth->format('Y-m-d') === $birthDate
        && $birth <= $today
    ) {

        $difference = $birth->diff($today);

        $ageMonths =
            ($difference->y * 12)
            + $difference->m;
    }
}

if (
    $ageMonths === null
    && isset($pet['age_months'])
    && is_numeric($pet['age_months'])
    && (int) $pet['age_months'] >= 0
) {

    $ageMonths = (int) $pet['age_months'];
}

$ageLabel = 'Not specified';

if ($ageMonths !== null) {

    if ($ageMonths === 0) {

        $ageLabel = 'Under 1 month';

    } elseif ($ageMonths < 12) {

        $ageLabel = $ageMonths
            . ($ageMonths === 1
                ? ' month'
                : ' months');

    } else {

        $years = intdiv($ageMonths, 12);

        $months = $ageMonths % 12;

        $ageLabel = $years
            . ($years === 1
                ? ' year'
                : ' years');

        if ($months > 0) {

            $ageLabel .= ', ' . $months
                . ($months === 1
                    ? ' month'
                    : ' months');
        }
    }
}


/* =============================================
   03. PRICING AND AVAILABILITY
============================================= */

$priceLabel = 'Contact us for pricing';

if (
    isset($pet['price'])
    && is_numeric($pet['price'])
    && (float) $pet['price'] >= 0
) {

    $priceLabel = 'GH₵ '
        . number_format(
            (float) $pet['price'],
            2
        );
}

$statusLabels = [
    'available' => 'Available',
    'reserved' => 'Reserved',
    'sold' => 'Sold',
    'unavailable' => 'Currently unavailable'
];

$statusLabel = $statusLabels[$status]
    ?? 'Currently unavailable';

$statusClass = array_key_exists(
    $status,
    $statusLabels
)
    ? $status
    : 'unavailable';

$statusMessages = [

    'available' =>
        'This companion is currently accepting enquiries.',

    'reserved' =>
        'This companion has been reserved. Explore our other available pets.',

    'sold' =>
        'This companion is no longer available for purchase.',

    'unavailable' =>
        'This companion is not currently accepting enquiries.'
];

$statusMessage = $statusMessages[$status]
    ?? $statusMessages['unavailable'];


/* =============================================
   04. PHOTO GALLERY
============================================= */

$gallery = [];

$mainImage = $mediaUrl(
    $pet['main_image'] ?? ''
);

if ($mainImage !== $placeholder) {

    $gallery[$mainImage] = [
        'url' => $mainImage,
        'alt' => $petName
    ];
}

foreach ($images as $image) {

    $imageUrl = $mediaUrl(
        $image['image_path'] ?? ''
    );

    if (
        $imageUrl === $placeholder
        || isset($gallery[$imageUrl])
    ) {
        continue;
    }

    $gallery[$imageUrl] = [
        'url' => $imageUrl,
        'alt' => $displayValue(
            $image['alt_text'] ?? null,
            'Photograph of ' . $petName
        )
    ];
}

if (empty($gallery)) {

    $gallery[$placeholder] = [
        'url' => $placeholder,
        'alt' => 'Pet photograph unavailable'
    ];
}

$gallery = array_values($gallery);

$firstImage = $gallery[0];


/* =============================================
   05. PET INFORMATION
============================================= */

$petFacts = [

    [
        'label' => 'Species',
        'value' => ucfirst($species)
    ],

    [
        'label' => 'Breed',
        'value' => $breed
    ],

    [
        'label' => 'Age',
        'value' => $ageLabel
    ],

    [
        'label' => 'Gender',
        'value' => $gender
    ],

    [
        'label' => 'Size',
        'value' => ucfirst($size)
    ],

    [
        'label' => 'Colour',
        'value' => ucfirst($colour)
    ],

    [
        'label' => 'Weight',
        'value' => $weight
    ]
];

$description = $displayValue(
    $pet['description'] ?? null,
    'Contact our team to learn more about this companion.'
);

$temperament = $displayValue(
    $pet['temperament'] ?? null,
    'Our team can provide further information about this pet’s personality and behaviour.'
);

$healthInformation = $displayValue(
    $pet['health_information'] ?? null,
    'Health information has not yet been provided. Please speak with our team.'
);

$vaccinationStatus = $displayValue(
    $pet['vaccination_status'] ?? null,
    'Vaccination information has not been provided.'
);

$careRequirements = $displayValue(
    $pet['care_requirements'] ?? null,
    'Please consult our team about appropriate nutrition, exercise, housing and veterinary care for this companion.'
);

?>

<main
    class="pet-detail-page"
    data-pet-detail
    data-pet-id="<?= $petId ?>"
    data-inquiry-route="<?= e($inquiryRoute) ?>"
    data-history-url="<?= e(url($inquiriesRoute)) ?>"
    data-logged-in="<?= $isLoggedIn ? '1' : '0' ?>"
    data-placeholder="<?= e($placeholder) ?>"
>


    <!-- =====================================
         01. PAGE NAVIGATION
    ====================================== -->

    <div class="container pet-detail-navigation">

        <nav
            class="breadcrumbs"
            aria-label="Breadcrumb"
        >

            <a href="<?= e(url('home')) ?>">
                Home
            </a>

            <span aria-hidden="true">/</span>

            <a href="<?= e(url($catalogueRoute)) ?>">
                Our Pets
            </a>

            <span aria-hidden="true">/</span>

            <span aria-current="page">
                <?= e($petName) ?>
            </span>

        </nav>

        <a
            href="<?= e(url($catalogueRoute)) ?>"
            class="pets-text-link"
        >
            ← Back to Our Pets
        </a>

    </div>


    <!-- =====================================
         02. PET OVERVIEW
    ====================================== -->

    <section class="container pet-detail-overview">

        <div class="pet-detail-layout">


            <!-- =============================
                 PHOTOGRAPHY GALLERY
            ============================== -->

            <div
                class="pet-detail-gallery"
                data-pet-gallery
            >

                <div class="pet-detail-main-image">

                    <img
                        src="<?= e($firstImage['url']) ?>"
                        alt="<?= e($firstImage['alt']) ?>"
                        data-pet-main-image
                        data-fallback="<?= e($placeholder) ?>"
                        fetchpriority="high"
                    >

                    <div class="pet-detail-image-badges">

                        <span
                            class="pet-detail-status
                            pet-detail-status--<?= e($statusClass) ?>"
                        >

                            <span
                                class="pet-detail-status-dot"
                                aria-hidden="true"
                            ></span>

                            <?= e($statusLabel) ?>

                        </span>

                        <?php if ($isFeatured): ?>

                            <span class="pet-detail-featured">
                                Featured Companion
                            </span>

                        <?php endif; ?>

                    </div>

                    <?php if (
                        $firstImage['url'] !== $placeholder
                    ): ?>

                        <button
                            type="button"
                            class="pet-gallery-expand"
                            data-pet-gallery-expand
                            aria-label="Enlarge pet photograph"
                            hidden
                        >

                            <svg
                                width="21"
                                height="21"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.6"
                                aria-hidden="true"
                            >
                                <path d="M8 3H3v5"/>
                                <path d="M16 3h5v5"/>
                                <path d="M21 16v5h-5"/>
                                <path d="M3 16v5h5"/>
                            </svg>

                        </button>

                    <?php endif; ?>

                </div>


                <?php if (count($gallery) > 1): ?>

                    <div
                        class="pet-gallery-thumbnails"
                        aria-label="Pet photographs"
                    >

                        <?php foreach (
                            $gallery as $index => $photo
                        ): ?>

                            <button
                                type="button"
                                class="pet-gallery-thumbnail
                                <?= $index === 0
                                    ? 'is-active'
                                    : '' ?>"
                                data-pet-thumbnail
                                data-image="<?= e($photo['url']) ?>"
                                data-alt="<?= e($photo['alt']) ?>"
                                data-image-index="<?= $index ?>"
                                aria-label="View photograph <?= $index + 1 ?>"
                                aria-pressed="<?= $index === 0
                                    ? 'true'
                                    : 'false' ?>"
                            >

                                <img
                                    src="<?= e($photo['url']) ?>"
                                    alt=""
                                    loading="lazy"
                                    data-fallback="<?= e($placeholder) ?>"
                                >

                            </button>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>


                <div class="pet-gallery-caption">

                    <span>
                        Meet <?= e($petName) ?>
                    </span>

                    <span data-pet-image-counter>

                        1 / <?= count($gallery) ?>

                    </span>

                </div>

            </div>


            <!-- =============================
                 PET SUMMARY
            ============================== -->

            <div class="pet-detail-information">

                <span class="pets-eyebrow">
                    A COMPANION LIKE NO OTHER
                </span>

                <h1>
                    Meet <?= e($petName) ?>.
                </h1>

                <div class="pet-detail-subtitle">

                    <span><?= e(ucfirst($species)) ?></span>

                    <?php if (
                        $breed !== 'Not specified'
                    ): ?>

                        <span aria-hidden="true">•</span>

                        <span><?= e($breed) ?></span>

                    <?php endif; ?>

                </div>

                <p class="pet-detail-description">

                    <?= nl2br(e($description)) ?>

                </p>


                <!-- Quick facts -->

                <div class="pet-detail-quick-facts">

                    <div class="pet-detail-quick-fact">

                        <span>Age</span>

                        <strong>
                            <?= e($ageLabel) ?>
                        </strong>

                    </div>

                    <div class="pet-detail-quick-fact">

                        <span>Gender</span>

                        <strong>
                            <?= e($gender) ?>
                        </strong>

                    </div>

                    <div class="pet-detail-quick-fact">

                        <span>Size</span>

                        <strong>
                            <?= e(ucfirst($size)) ?>
                        </strong>

                    </div>

                    <div class="pet-detail-quick-fact">

                        <span>Colour</span>

                        <strong>
                            <?= e(ucfirst($colour)) ?>
                        </strong>

                    </div>

                </div>


                <!-- Vaccination verification -->

                <div
                    class="pet-detail-verification
                    <?= $vaccinationVerified
                        ? 'is-verified'
                        : 'is-unverified' ?>"
                >

                    <span
                        class="pet-detail-verification__icon"
                        aria-hidden="true"
                    >
                        <?= $vaccinationVerified ? '✓' : 'i' ?>
                    </span>

                    <div>

                        <strong>

                            <?= $vaccinationVerified
                                ? 'Vaccination records verified'
                                : 'Vaccination verification pending or unavailable' ?>

                        </strong>

                        <p>

                            <?= $vaccinationVerified
                                ? 'Vaccination records have been checked by our team.'
                                : 'Please confirm vaccination information with our team before proceeding.' ?>

                        </p>

                    </div>

                </div>


                <!-- Price -->

                <div class="pet-detail-price">

                    <span>Listed price</span>

                    <strong>
                        <?= e($priceLabel) ?>
                    </strong>

                    <small>
                        Final arrangements are confirmed
                        by our team.
                    </small>

                </div>


                <!-- Availability -->

                <div class="pet-detail-availability">

                    <span
                        class="pet-detail-status
                        pet-detail-status--<?= e($statusClass) ?>"
                    >
                        <?= e($statusLabel) ?>
                    </span>

                    <p>
                        <?= e($statusMessage) ?>
                    </p>

                </div>


                <!-- Actions -->

                <div class="pet-detail-actions">

                    <?php if ($canInquire): ?>

                        <a
                            href="#pet-enquiry"
                            class="btn btn-primary"
                        >
                            Enquire About <?= e($petName) ?>

                            <span aria-hidden="true">↗</span>
                        </a>

                    <?php else: ?>

                        <a
                            href="<?= e(url($catalogueRoute)) ?>"
                            class="btn btn-primary"
                        >
                            Explore Other Pets ↗
                        </a>

                    <?php endif; ?>

                    <button
                        type="button"
                        class="btn btn-outline pet-share-button"
                        data-pet-share
                        hidden
                    >

                        <svg
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            aria-hidden="true"
                        >
                            <circle cx="18" cy="5" r="3"/>
                            <circle cx="6" cy="12" r="3"/>
                            <circle cx="18" cy="19" r="3"/>
                            <path d="M8.6 10.5l6.8-4"/>
                            <path d="M8.6 13.5l6.8 4"/>
                        </svg>

                        Share Profile

                    </button>

                </div>

                <div
                    class="pet-share-feedback"
                    data-pet-share-feedback
                    role="status"
                    hidden
                ></div>


                <div class="pet-detail-reassurance">

                    <span aria-hidden="true">♡</span>

                    <p>
                        Finding the right home matters.
                        Every enquiry is an opportunity
                        to discuss the wellbeing and
                        suitability of your future companion.
                    </p>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================
         03. SECTION NAVIGATION
    ====================================== -->

    <div class="pet-detail-section-navigation">

        <nav
            class="container pet-detail-section-links"
            aria-label="Pet profile sections"
            data-pet-section-navigation
        >

            <a href="#pet-about" class="is-active">
                About
            </a>

            <a href="#pet-temperament">
                Temperament
            </a>

            <a href="#pet-health">
                Health
            </a>

            <a href="#pet-care">
                Care Requirements
            </a>

            <?php if ($canInquire): ?>

                <a href="#pet-enquiry">
                    Enquiry
                </a>

            <?php endif; ?>

            <?php if (!empty($relatedPets)): ?>

                <a href="#pet-related">
                    Related Pets
                </a>

            <?php endif; ?>

        </nav>

    </div>


    <!-- =====================================
         04. PROFILE INFORMATION
    ====================================== -->

    <section class="container pet-detail-body">

        <div class="pet-detail-body-layout">

            <div class="pet-detail-main-content">


                <!-- =========================
                     ABOUT THIS PET
                ========================== -->

                <article
                    class="pet-information-card"
                    id="pet-about"
                >

                    <span class="pets-eyebrow">
                        GET TO KNOW ME
                    </span>

                    <h2>
                        All about <?= e($petName) ?>
                    </h2>

                    <p>
                        <?= nl2br(e($description)) ?>
                    </p>

                    <dl class="pet-information-facts">

                        <?php foreach (
                            $petFacts as $fact
                        ): ?>

                            <div class="pet-information-fact">

                                <dt>
                                    <?= e($fact['label']) ?>
                                </dt>

                                <dd>
                                    <?= e($fact['value']) ?>
                                </dd>

                            </div>

                        <?php endforeach; ?>

                    </dl>

                </article>


                <!-- =========================
                     TEMPERAMENT
                ========================== -->

                <article
                    class="pet-information-card"
                    id="pet-temperament"
                >

                    <span class="pets-eyebrow">
                        PERSONALITY & BEHAVIOUR
                    </span>

                    <h2>
                        A little personality.
                    </h2>

                    <p>
                        <?= nl2br(e($temperament)) ?>
                    </p>

                    <div class="pet-information-note">

                        <strong>
                            Finding the right match
                        </strong>

                        <p>
                            Individual behaviour may vary
                            depending on environment,
                            training and socialisation.
                            Speak with our team about
                            compatibility with your home.
                        </p>

                    </div>

                </article>


                <!-- =========================
                     HEALTH INFORMATION
                ========================== -->

                <article
                    class="pet-information-card"
                    id="pet-health"
                >

                    <span class="pets-eyebrow">
                        HEALTH & WELLBEING
                    </span>

                    <h2>
                        A healthy beginning.
                    </h2>

                    <div class="pet-health-grid">

                        <div class="pet-health-item">

                            <span
                                class="pet-health-item__icon"
                                aria-hidden="true"
                            >
                                +
                            </span>

                            <h3>Health information</h3>

                            <p>
                                <?= nl2br(e(
                                    $healthInformation
                                )) ?>
                            </p>

                        </div>

                        <div class="pet-health-item">

                            <span
                                class="pet-health-item__icon"
                                aria-hidden="true"
                            >
                                ✓
                            </span>

                            <h3>Vaccination status</h3>

                            <p>
                                <?= nl2br(e(
                                    $vaccinationStatus
                                )) ?>
                            </p>

                            <span
                                class="pet-health-verification
                                <?= $vaccinationVerified
                                    ? 'is-verified'
                                    : 'is-unverified' ?>"
                            >

                                <?= $vaccinationVerified
                                    ? 'Records verified'
                                    : 'Not verified' ?>

                            </span>

                        </div>

                    </div>

                    <div class="pet-information-note">

                        <strong>
                            Important health information
                        </strong>

                        <p>
                            Vaccination verification does
                            not guarantee that a pet is
                            free from all health conditions.
                            Arrange an appropriate veterinary
                            assessment and confirm the
                            recommended vaccination schedule.
                        </p>

                    </div>

                    <a
                        href="<?= e(url('services')) ?>"
                        class="pets-text-link"
                    >
                        Explore Pet Care Services ↗
                    </a>

                </article>


                <!-- =========================
                     CARE REQUIREMENTS
                ========================== -->

                <article
                    class="pet-information-card"
                    id="pet-care"
                >

                    <span class="pets-eyebrow">
                        A LIFETIME OF LOVE
                    </span>

                    <h2>
                        Caring for <?= e($petName) ?>
                    </h2>

                    <p>
                        <?= nl2br(e($careRequirements)) ?>
                    </p>

                    <div class="pet-care-links">

                        <a href="<?= e(url('shop')) ?>">

                            <strong>Pet essentials</strong>

                            <span>
                                Explore food and supplies ↗
                            </span>

                        </a>

                        <a href="<?= e(url('training')) ?>">

                            <strong>Training & education</strong>

                            <span>
                                Build a stronger bond ↗
                            </span>

                        </a>

                        <a href="<?= e(url('services')) ?>">

                            <strong>Professional care</strong>

                            <span>
                                Discover our services ↗
                            </span>

                        </a>

                    </div>

                </article>


                <!-- =========================
                     PET ENQUIRY FORM
                ========================== -->

                <?php if ($canInquire): ?>

                    <article
                        class="pet-information-card pet-enquiry-card"
                        id="pet-enquiry"
                    >

                        <span class="pets-eyebrow">
                            LET'S GET ACQUAINTED
                        </span>

                        <h2>
                            Interested in <?= e($petName) ?>?
                        </h2>

                        <p>
                            Tell us a little about yourself
                            and what you would like to know.
                            Our team will review your enquiry
                            and guide you through the next steps.
                        </p>


                        <!-- Selected pet -->

                        <div class="pet-enquiry-preview">

                            <img
                                src="<?= e($firstImage['url']) ?>"
                                alt="<?= e($petName) ?>"
                                loading="lazy"
                                data-fallback="<?= e($placeholder) ?>"
                            >

                            <div>

                                <small>
                                    YOUR SELECTED COMPANION
                                </small>

                                <h3>
                                    <?= e($petName) ?>
                                </h3>

                                <p>
                                    <?= e($breed) ?>
                                    ·
                                    <?= e($ageLabel) ?>
                                </p>

                                <strong>
                                    <?= e($priceLabel) ?>
                                </strong>

                            </div>

                        </div>


                        <?php if (!$isLoggedIn): ?>

                            <div class="pet-enquiry-guest-notice">

                                <strong>
                                    No account required.
                                </strong>

                                <p>
                                    You can submit an enquiry
                                    as a guest, or sign in
                                    to keep track of your
                                    enquiries.
                                </p>

                                <a
                                    href="<?= e(url('login')) ?>"
                                    class="pets-text-link"
                                >
                                    Sign In ↗
                                </a>

                            </div>

                        <?php endif; ?>


                        <form
                            class="pet-enquiry-form"
                            method="POST"
                            action="<?= e(url($inquiryRoute)) ?>"
                            data-pet-enquiry-form
                        >

                            <?= Security::csrfField() ?>

                            <input
                                type="hidden"
                                name="pet_listing_id"
                                value="<?= $petId ?>"
                            >


                            <!-- Contact information -->

                            <div class="pet-enquiry-fields">

                                <div class="pet-form-field">

                                    <label for="pet-enquiry-name">
                                        Full name *
                                    </label>

                                    <input
                                        id="pet-enquiry-name"
                                        name="name"
                                        type="text"
                                        autocomplete="name"
                                        maxlength="150"
                                        placeholder="Your full name"
                                        value="<?= e(
                                            $customer['name'] ?? ''
                                        ) ?>"
                                        required
                                    >

                                </div>

                                <div class="pet-form-field">

                                    <label for="pet-enquiry-email">
                                        Email address *
                                    </label>

                                    <input
                                        id="pet-enquiry-email"
                                        name="email"
                                        type="email"
                                        autocomplete="email"
                                        maxlength="190"
                                        placeholder="you@example.com"
                                        value="<?= e(
                                            $customer['email'] ?? ''
                                        ) ?>"
                                        required
                                    >

                                </div>

                                <div class="pet-form-field pet-form-field--full">

                                    <label for="pet-enquiry-phone">
                                        Phone number *
                                    </label>

                                    <input
                                        id="pet-enquiry-phone"
                                        name="phone"
                                        type="tel"
                                        autocomplete="tel"
                                        maxlength="20"
                                        placeholder="+233XXXXXXXXX"
                                        value="<?= e(
                                            $customer['phone'] ?? ''
                                        ) ?>"
                                        data-pet-enquiry-phone
                                        required
                                    >

                                    <small>
                                        Include your country
                                        code where applicable.
                                    </small>

                                </div>

                            </div>


                            <!-- Message -->

                            <div class="pet-form-field">

                                <label for="pet-enquiry-message">
                                    Your message *
                                </label>

                                <textarea
                                    id="pet-enquiry-message"
                                    name="message"
                                    rows="6"
                                    maxlength="2000"
                                    placeholder="Tell us about your interest in this pet, your home environment or any questions you may have..."
                                    data-pet-enquiry-message
                                    required
                                ></textarea>

                                <small
                                    class="pet-character-count"
                                    data-pet-enquiry-character-count
                                >
                                    0 / 2000
                                </small>

                            </div>


                            <!-- Contact permission -->

                            <label class="pet-enquiry-consent">

                                <input
                                    type="checkbox"
                                    name="consent"
                                    value="1"
                                    required
                                >

                                <span>
                                    I agree to be contacted
                                    by brandenpets regarding
                                    this enquiry.
                                </span>

                            </label>


                            <!-- Important notice -->

                            <div class="pet-enquiry-notice">

                                <strong>
                                    Before submitting
                                </strong>

                                <p>
                                    This enquiry does not
                                    constitute a purchase,
                                    reservation or payment.
                                    Our team will confirm
                                    availability and discuss
                                    the next steps with you.
                                </p>

                            </div>


                            <!-- Submission feedback -->

                            <div
                                class="pet-enquiry-feedback"
                                data-pet-enquiry-feedback
                                role="status"
                                aria-live="polite"
                                hidden
                            ></div>


                            <!-- Submit -->

                            <button
                                type="submit"
                                class="btn btn-primary pet-enquiry-submit"
                                data-pet-enquiry-submit
                                disabled
                            >

                                <span data-pet-enquiry-submit-label>
                                    Submit Pet Enquiry
                                </span>

                                <span aria-hidden="true">
                                    ↗
                                </span>

                            </button>

                            <noscript>

                                <p>
                                    Please enable JavaScript
                                    to submit your enquiry,
                                    or contact our team
                                    directly.
                                </p>

                            </noscript>

                        </form>

                    </article>

                <?php endif; ?>

            </div>


            <!-- =============================
                 INFORMATION SIDEBAR
            ============================== -->

            <aside class="pet-detail-sidebar">


                <!-- Enquiry process -->

                <div class="pet-sidebar-card">

                    <span class="pets-eyebrow">
                        WHAT HAPPENS NEXT?
                    </span>

                    <h3>
                        From hello to home.
                    </h3>

                    <div class="pet-sidebar-process">

                        <div class="pet-sidebar-step">

                            <span>01</span>

                            <div>

                                <strong>
                                    Submit your enquiry
                                </strong>

                                <p>
                                    Share your contact
                                    details and questions.
                                </p>

                            </div>

                        </div>

                        <div class="pet-sidebar-step">

                            <span>02</span>

                            <div>

                                <strong>
                                    Speak with our team
                                </strong>

                                <p>
                                    Discuss availability,
                                    suitability and care.
                                </p>

                            </div>

                        </div>

                        <div class="pet-sidebar-step">

                            <span>03</span>

                            <div>

                                <strong>
                                    Confirm arrangements
                                </strong>

                                <p>
                                    Agree on the appropriate
                                    next steps with our team.
                                </p>

                            </div>

                        </div>

                    </div>

                    <?php if ($canInquire): ?>

                        <a
                            href="#pet-enquiry"
                            class="btn btn-primary"
                        >
                            Start Your Enquiry
                        </a>

                    <?php endif; ?>

                </div>


                <!-- Responsible ownership -->

                <div class="pet-sidebar-card pet-sidebar-card--cream">

                    <span class="pets-eyebrow">
                        THINKING LONG TERM
                    </span>

                    <h3>
                        Is your home ready?
                    </h3>

                    <p>
                        Before welcoming a pet, consider
                        the time, space, financial resources
                        and commitment required.
                    </p>

                    <ul class="pet-readiness-list">

                        <li>
                            Suitable living environment
                        </li>

                        <li>
                            Regular nutrition and exercise
                        </li>

                        <li>
                            Veterinary care and vaccinations
                        </li>

                        <li>
                            Training and socialisation
                        </li>

                        <li>
                            Long-term financial commitment
                        </li>

                    </ul>

                </div>


                <!-- Contact assistance -->

                <div class="pet-sidebar-card pet-sidebar-card--dark">

                    <span class="pets-eyebrow">
                        WE ARE HERE FOR YOU
                    </span>

                    <h3>
                        Have a few questions?
                    </h3>

                    <p>
                        Our team can help you make
                        an informed decision about
                        your future companion.
                    </p>

                    <a
                        href="<?= e(url('ask_our_team')) ?>"
                        class="btn btn-outline"
                    >
                        Ask Our Team ↗
                    </a>

                </div>


                <?php if ($isLoggedIn): ?>

                    <div class="pet-sidebar-card">

                        <span class="pets-eyebrow">
                            YOUR ACCOUNT
                        </span>

                        <h3>
                            Keep track of your enquiries.
                        </h3>

                        <p>
                            View your previous pet enquiries
                            and their current status.
                        </p>

                        <a
                            href="<?= e(url($inquiriesRoute)) ?>"
                            class="pets-text-link"
                        >
                            My Pet Enquiries ↗
                        </a>

                    </div>

                <?php endif; ?>

            </aside>

        </div>

    </section>


    <!-- =====================================
         05. RELATED PETS
    ====================================== -->

    <?php if (!empty($relatedPets)): ?>

        <section
            class="pet-related-section"
            id="pet-related"
        >

            <div class="container">

                <div class="pets-section-heading">

                    <div>

                        <span class="pets-eyebrow">
                            MORE LITTLE PAWS
                        </span>

                        <h2>
                            Meet more companions.
                        </h2>

                        <p>
                            Discover other wonderful pets
                            in our catalogue.
                        </p>

                    </div>

                    <a
                        href="<?= e(url($catalogueRoute)) ?>"
                        class="btn btn-outline"
                    >
                        View All Pets ↗
                    </a>

                </div>

                <div class="pet-related-grid">

                    <?php

                    $currentPet = $pet;

                    foreach ($relatedPets as $relatedPet):

                        if (
                            (int) ($relatedPet['id'] ?? 0)
                            === $petId
                        ) {
                            continue;
                        }

                        $pet = $relatedPet;

                    ?>

                        <?php include ROOT_PATH .
                            '/views/components/pet_card.php'; ?>

                    <?php endforeach; ?>

                    <?php $pet = $currentPet; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================
         06. FINAL CALL TO ACTION
    ====================================== -->

    <section class="container pet-detail-final-section">

        <div class="pets-final-cta">

            <div>

                <span class="pets-eyebrow">
                    EVERY PAW DESERVES LOVE
                </span>

                <h2>
                    A beautiful journey awaits.
                </h2>

                <p>
                    From finding your companion to
                    supporting their everyday wellbeing,
                    brandenpets is here to help.
                </p>

            </div>

            <div class="pets-final-cta__actions">

                <a
                    href="<?= e(url('services')) ?>"
                    class="btn btn-primary"
                >
                    Explore Pet Care ↗
                </a>

                <a
                    href="<?= e(url($catalogueRoute)) ?>"
                    class="btn btn-outline"
                >
                    Meet More Pets
                </a>

            </div>

        </div>

    </section>


    <!-- =====================================
         07. IMAGE LIGHTBOX
    ====================================== -->

    <dialog
        class="pet-gallery-dialog"
        data-pet-gallery-dialog
        aria-label="Enlarged pet photograph"
    >

        <div class="pet-gallery-dialog__content">

            <button
                type="button"
                class="pet-gallery-dialog__close"
                data-pet-gallery-close
                aria-label="Close photograph"
            >
                ×
            </button>

            <?php if (count($gallery) > 1): ?>

                <button
                    type="button"
                    class="pet-gallery-dialog__previous"
                    data-pet-gallery-previous
                    aria-label="Previous photograph"
                >
                    ←
                </button>

            <?php endif; ?>

            <img
                src="<?= e($firstImage['url']) ?>"
                alt="<?= e($firstImage['alt']) ?>"
                data-pet-gallery-dialog-image
                data-fallback="<?= e($placeholder) ?>"
                loading="lazy"
            >

            <?php if (count($gallery) > 1): ?>

                <button
                    type="button"
                    class="pet-gallery-dialog__next"
                    data-pet-gallery-next
                    aria-label="Next photograph"
                >
                    →
                </button>

            <?php endif; ?>

            <div class="pet-gallery-dialog__caption">

                <span>
                    <?= e($petName) ?>
                </span>

                <span data-pet-gallery-dialog-counter>
                    1 / <?= count($gallery) ?>
                </span>

            </div>

        </div>

    </dialog>

</main>
