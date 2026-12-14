
<?php
/**
 * =========================================================
 * brandenpets
 * REUSABLE PET LISTING CARD
 *
 * Required variable:
 * $pet
 * =========================================================
 */

if (
    !isset($pet) ||
    !is_array($pet) ||
    empty($pet['id'])
) {
    return;
}


/* =========================================================
   01. PET INFORMATION
========================================================= */

$petId = (int) $pet['id'];

$petName = trim(
    (string) ($pet['name'] ?? '')
);

$petSpecies = trim(
    (string) ($pet['species'] ?? '')
);

$petBreed = trim(
    (string) ($pet['breed'] ?? '')
);

if ($petName === '') {
    $petName = $petBreed !== ''
        ? $petBreed
        : 'Meet Your New Companion';
}

$petGender = strtolower(
    trim((string) ($pet['sex'] ?? 'unknown'))
);

$petGenderLabel = match ($petGender) {
    'male' => 'Male',
    'female' => 'Female',
    default => 'Not specified'
};

$petIsFeatured = (int) (
    $pet['is_featured'] ?? 0
) === 1;


/* =========================================================
   02. PET AGE
========================================================= */

$petAgeMonths = null;

if (
    isset($pet['age_months']) &&
    is_numeric($pet['age_months']) &&
    (int) $pet['age_months'] >= 0
) {

    $petAgeMonths = (int) $pet['age_months'];

} elseif (!empty($pet['date_of_birth'])) {

    try {

        $birthDate = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            (string) $pet['date_of_birth']
        );

        $today = new DateTimeImmutable('today');

        if (
            $birthDate !== false &&
            $birthDate->format('Y-m-d') ===
                $pet['date_of_birth'] &&
            $birthDate <= $today
        ) {

            $difference = $birthDate->diff($today);

            $petAgeMonths =
                ($difference->y * 12) +
                $difference->m;

        }

    } catch (Throwable $exception) {

        $petAgeMonths = null;

    }
}

$petAgeLabel = 'Age not specified';

if ($petAgeMonths !== null) {

    if ($petAgeMonths === 0) {

        $petAgeLabel = 'Under 1 month';

    } elseif ($petAgeMonths < 12) {

        $petAgeLabel =
            $petAgeMonths .
            ($petAgeMonths === 1
                ? ' month'
                : ' months');

    } else {

        $years = intdiv($petAgeMonths, 12);

        $months = $petAgeMonths % 12;

        $petAgeLabel =
            $years .
            ($years === 1
                ? ' year'
                : ' years');

        if ($months > 0) {

            $petAgeLabel .=
                ' ' .
                $months .
                ($months === 1
                    ? ' month'
                    : ' months');

        }
    }
}


/* =========================================================
   03. PET AVAILABILITY
========================================================= */

$petStatus = strtolower(
    trim(
        (string) (
            $pet['status']
            ?? $pet['availability_status']
            ?? 'unknown'
        )
    )
);

$petIsActive =
    !isset($pet['is_active']) ||
    (int) $pet['is_active'] === 1;

if (!$petIsActive) {
    $petStatus = 'unavailable';
}

$petIsAvailable =
    $petStatus === 'available';

$petStatusLabel = match ($petStatus) {
    'available' => 'Available',
    'reserved' => 'Reserved',
    'sold' => 'New Home Found',
    'adopted' => 'Adopted',
    default => 'Unavailable'
};

$petStatusClass = match ($petStatus) {
    'available' => 'available',
    'reserved' => 'reserved',
    'sold', 'adopted' => 'completed',
    default => 'unavailable'
};


/* =========================================================
   04. PET PRICING
========================================================= */

$petPrice = null;

if (
    isset($pet['price']) &&
    is_numeric($pet['price']) &&
    (float) $pet['price'] >= 0
) {

    $petPrice = (float) $pet['price'];

}


/* =========================================================
   05. PET DESCRIPTION
========================================================= */

$petDescription = trim(
    strip_tags(
        (string) (
            $pet['short_description']
            ?? $pet['description']
            ?? ''
        )
    )
);

if (mb_strlen($petDescription) > 105) {

    $petDescription =
        mb_substr($petDescription, 0, 102) .
        '...';

}


/* =========================================================
   06. PET PHOTOGRAPHY
========================================================= */

$petPlaceholder = asset(
    'images/placeholders/product-placeholder.svg'
);

$petImage = $petPlaceholder;

$petImagePath =
    $pet['image']
    ?? $pet['main_image']
    ?? $pet['image_path']
    ?? '';

if (is_string($petImagePath)) {

    $petImagePath = trim($petImagePath);

    if (
        $petImagePath !== '' &&
        strpos($petImagePath, '..') === false &&
        strpos($petImagePath, '\\') === false &&
        strpos($petImagePath, '//') !== 0 &&
        !preg_match(
            '/[\x00-\x1F\x7F]/',
            $petImagePath
        )
    ) {

        if (
            filter_var(
                $petImagePath,
                FILTER_VALIDATE_URL
            )
        ) {

            $scheme = strtolower(
                parse_url(
                    $petImagePath,
                    PHP_URL_SCHEME
                ) ?? ''
            );

            if (
                in_array(
                    $scheme,
                    ['http', 'https'],
                    true
                )
            ) {

                $petImage = $petImagePath;

            }

        } elseif (
            strpos($petImagePath, 'uploads/') === 0 ||
            strpos($petImagePath, 'assets/') === 0
        ) {

            $petImage =
                BASE_URL . '/' . $petImagePath;

        } else {

            $petImage = asset(
                ltrim($petImagePath, '/')
            );

        }
    }
}


/* =========================================================
   07. PET DETAILS NAVIGATION
========================================================= */

$petDetailsUrl = url(
    'pet_details',
    ['id' => $petId]
);

$petButtonLabel = $petIsAvailable
    ? 'Meet ' . $petName
    : 'View Profile';

if (mb_strlen($petButtonLabel) > 35) {
    $petButtonLabel = 'Meet This Pet';
}

?>


<article
    class="pet-card"
    data-pet-card
    data-pet-id="<?= $petId ?>"
    data-pet-status="<?= e($petStatus) ?>"
>

    <!-- =============================================
         PET PHOTOGRAPHY
    ============================================== -->

    <div class="pet-card__media">

        <a
            href="<?= e($petDetailsUrl) ?>"
            class="pet-card__image-link"
            aria-label="Meet <?= e($petName) ?>"
        >

            <img
                src="<?= e($petImage) ?>"
                alt="<?= e($petName) ?>"
                class="pet-card__image"
                width="800"
                height="700"
                loading="lazy"
                decoding="async"
                data-fallback="<?= e($petPlaceholder) ?>"
            >

            <span
                class="pet-card__image-overlay"
                aria-hidden="true"
            ></span>

        </a>


        <!-- Availability badge -->

        <span
            class="pet-card__status
                   pet-card__status--<?= e($petStatusClass) ?>"
        >

            <span
                class="pet-card__status-dot"
                aria-hidden="true"
            ></span>

            <?= e($petStatusLabel) ?>

        </span>


        <!-- Featured pet indicator -->

        <?php if ($petIsFeatured): ?>

            <span
                class="pet-card__featured"
                title="Featured pet"
                aria-label="Featured pet"
            >

                <svg
                    viewBox="0 0 24 24"
                    width="21"
                    height="21"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.6"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="
                        M12 2
                        l3.1 6.3
                        6.9 1
                        -5 4.9
                        1.2 6.9
                        L12 17.8
                        l-6.2 3.3
                        1.2-6.9
                        -5-4.9
                        6.9-1Z
                    "/>
                </svg>

            </span>

        <?php endif; ?>


        <!-- Species label -->

        <?php if ($petSpecies !== ''): ?>

            <span class="pet-card__species">

                <?= e(ucfirst($petSpecies)) ?>

            </span>

        <?php endif; ?>

    </div>


    <!-- =============================================
         PET PROFILE INFORMATION
    ============================================== -->

    <div class="pet-card__body">

        <div class="pet-card__identity">

            <h3 class="pet-card__name">

                <a href="<?= e($petDetailsUrl) ?>">

                    <?= e($petName) ?>

                </a>

            </h3>

            <?php if ($petBreed !== ''): ?>

                <span class="pet-card__breed">

                    <?= e($petBreed) ?>

                </span>

            <?php endif; ?>

        </div>


        <!-- Pet description -->

        <?php if ($petDescription !== ''): ?>

            <p class="pet-card__description">

                <?= e($petDescription) ?>

            </p>

        <?php endif; ?>


        <!-- =========================================
             AGE AND GENDER
        ========================================== -->

        <div class="pet-card__attributes">

            <div class="pet-card__attribute">

                <span class="pet-card__attribute-icon">

                    <svg
                        viewBox="0 0 24 24"
                        width="19"
                        height="19"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.6"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <rect
                            x="3" y="5"
                            width="18" height="16"
                            rx="3"
                        />

                        <path d="M16 3v4M8 3v4M3 10h18"/>
                    </svg>

                </span>

                <div>

                    <span class="pet-card__attribute-label">
                        Age
                    </span>

                    <span class="pet-card__attribute-value">
                        <?= e($petAgeLabel) ?>
                    </span>

                </div>

            </div>


            <div class="pet-card__attribute">

                <span class="pet-card__attribute-icon">

                    <?php if ($petGender === 'male'): ?>

                        <svg
                            viewBox="0 0 24 24"
                            width="19"
                            height="19"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <circle cx="9" cy="15" r="6"/>
                            <path d="m13 11 8-8M15 3h6v6"/>
                        </svg>

                    <?php elseif ($petGender === 'female'): ?>

                        <svg
                            viewBox="0 0 24 24"
                            width="19"
                            height="19"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            stroke-linecap="round"
                            aria-hidden="true"
                        >
                            <circle cx="12" cy="8" r="6"/>
                            <path d="M12 14v8M8 18h8"/>
                        </svg>

                    <?php else: ?>

                        <svg
                            viewBox="0 0 24 24"
                            width="19"
                            height="19"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            aria-hidden="true"
                        >
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 11v6M12 7v1"/>
                        </svg>

                    <?php endif; ?>

                </span>

                <div>

                    <span class="pet-card__attribute-label">
                        Gender
                    </span>

                    <span class="pet-card__attribute-value">
                        <?= e($petGenderLabel) ?>
                    </span>

                </div>

            </div>

        </div>


        <!-- =========================================
             PRICE
        ========================================== -->

        <?php if ($petIsAvailable): ?>

            <div class="pet-card__pricing">

                <span class="pet-card__price-label">
                    Price
                </span>

                <span class="pet-card__price">

                    <?php if (
                        $petPrice === null ||
                        $petPrice === 0.0
                    ): ?>

                        Price on enquiry

                    <?php else: ?>

                        GH&#8373;
                        <?= number_format($petPrice, 2) ?>

                    <?php endif; ?>

                </span>

            </div>

        <?php endif; ?>


        <!-- =========================================
             PET DETAILS BUTTON
        ========================================== -->

        <div class="pet-card__footer">

            <a
                href="<?= e($petDetailsUrl) ?>"
                class="btn pet-card__button
                    <?= !$petIsAvailable
                        ? 'pet-card__button--outline'
                        : '' ?>"
            >

                <span>

                    <?= e($petButtonLabel) ?>

                </span>

                <span class="pet-card__button-icon">

                    <svg
                        viewBox="0 0 24 24"
                        width="19"
                        height="19"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M7 17 17 7M7 7h10v10"/>
                    </svg>

                </span>

            </a>

        </div>

    </div>

</article>
