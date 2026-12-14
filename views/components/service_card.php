
<?php
/**
 * =========================================================
 * brandenpets
 * REUSABLE SERVICE CARD
 *
 * Required variable:
 * $service
 * =========================================================
 */

if (
    !isset($service) ||
    !is_array($service) ||
    empty($service['id'])
) {
    return;
}


/* =========================================================
   01. SERVICE INFORMATION
========================================================= */

$serviceId = (int) $service['id'];

$serviceName = $service['name']
    ?? $service['title']
    ?? 'Pet Care Service';

$serviceSlug = $service['slug'] ?? '';

$serviceCategory = $service['category_name']
    ?? $service['service_type']
    ?? 'Pet Care';

$serviceCategory = ucwords(
    str_replace('_', ' ', $serviceCategory)
);

$serviceDescription = trim(
    strip_tags(
        (string) (
            $service['short_description']
            ?? $service['description']
            ?? ''
        )
    )
);

if (mb_strlen($serviceDescription) > 130) {

    $serviceDescription = mb_substr(
        $serviceDescription,
        0,
        127
    ) . '...';
}

if ($serviceDescription === '') {

    $serviceDescription =
        'Discover thoughtful care for your beloved companion.';
}

$serviceIsFeatured = (int) (
    $service['is_featured'] ?? 0
) === 1;


/* =========================================================
   02. SERVICE AVAILABILITY
========================================================= */

$serviceIsActive = true;

if (isset($service['is_active'])) {

    $serviceIsActive =
        (int) $service['is_active'] === 1;

} elseif (isset($service['status'])) {

    $serviceIsActive =
        $service['status'] === 'active';
}


/* =========================================================
   03. SERVICE PRICING
========================================================= */

$servicePrice = null;

if (
    isset($service['price']) &&
    is_numeric($service['price']) &&
    (float) $service['price'] >= 0
) {

    $servicePrice = (float) $service['price'];

}


/* =========================================================
   04. SERVICE DURATION
========================================================= */

$serviceDuration = max(
    0,
    (int) ($service['duration_minutes'] ?? 0)
);

$serviceDurationLabel = '';

if ($serviceDuration > 0) {

    $hours = intdiv($serviceDuration, 60);

    $minutes = $serviceDuration % 60;

    if ($hours > 0) {

        $serviceDurationLabel = $hours . ' hr';

        if ($minutes > 0) {

            $serviceDurationLabel .=
                ' ' . $minutes . ' min';

        }

    } else {

        $serviceDurationLabel =
            $minutes . ' min';

    }
}


/* =========================================================
   05. SERVICE PHOTOGRAPHY
========================================================= */

$servicePlaceholder = asset(
    'images/placeholders/product-placeholder.svg'
);

$serviceImage = $servicePlaceholder;

$serviceImagePath =
    $service['image']
    ?? $service['image_path']
    ?? '';

if (is_string($serviceImagePath)) {

    $serviceImagePath = trim($serviceImagePath);

    if (
        $serviceImagePath !== '' &&
        strpos($serviceImagePath, '..') === false &&
        strpos($serviceImagePath, '\\') === false &&
        strpos($serviceImagePath, '//') !== 0 &&
        !preg_match(
            '/[\x00-\x1F\x7F]/',
            $serviceImagePath
        )
    ) {

        if (
            filter_var(
                $serviceImagePath,
                FILTER_VALIDATE_URL
            )
        ) {

            $scheme = strtolower(
                parse_url(
                    $serviceImagePath,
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

                $serviceImage = $serviceImagePath;

            }

        } elseif (
            strpos($serviceImagePath, 'uploads/') === 0 ||
            strpos($serviceImagePath, 'assets/') === 0
        ) {

            $serviceImage =
                BASE_URL . '/' . $serviceImagePath;

        } else {

            $serviceImage = asset(
                ltrim($serviceImagePath, '/')
            );

        }
    }
}


/* =========================================================
   06. SERVICE NAVIGATION
========================================================= */

$serviceDetailsUrl = url(
    'service_details',
    [
        'slug' => $serviceSlug
    ]
);

?>


<article
    class="service-card"
    data-service-card
    data-service-id="<?= $serviceId ?>"
>

    <!-- =============================================
         SERVICE IMAGE
    ============================================== -->

    <div class="service-card__media">

        <a
            href="<?= e($serviceDetailsUrl) ?>"
            class="service-card__image-link"
            aria-label="Learn more about <?= e($serviceName) ?>"
        >

            <img
                src="<?= e($serviceImage) ?>"
                alt="<?= e($serviceName) ?>"
                class="service-card__image"
                width="800"
                height="600"
                loading="lazy"
                decoding="async"
                data-fallback="<?= e($servicePlaceholder) ?>"
            >

            <span
                class="service-card__image-overlay"
                aria-hidden="true"
            ></span>

        </a>


        <?php if (!$serviceIsActive): ?>

            <span class="service-card__badge
                         service-card__badge--unavailable">
                Unavailable
            </span>

        <?php elseif ($serviceIsFeatured): ?>

            <span class="service-card__badge">

                <svg
                    viewBox="0 0 24 24"
                    width="15"
                    height="15"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.6"
                    aria-hidden="true"
                >
                    <path d="M12 2 15 9l7 3-7 3-3 7-3-7-7-3 7-3Z"/>
                </svg>

                Featured Service

            </span>

        <?php endif; ?>


        <!-- Floating decorative paw -->

        <span
            class="service-card__paw"
            aria-hidden="true"
        >

            <svg
                viewBox="0 0 24 24"
                width="26"
                height="26"
                fill="currentColor"
            >
                <ellipse cx="5" cy="8"
                    rx="2.5" ry="3.2"
                    transform="rotate(-25 5 8)"/>

                <ellipse cx="10" cy="5"
                    rx="2.5" ry="3.3"/>

                <ellipse cx="15" cy="5"
                    rx="2.5" ry="3.3"/>

                <ellipse cx="20" cy="8"
                    rx="2.5" ry="3.2"
                    transform="rotate(25 20 8)"/>

                <path d="M12 11
                    C8 11 3 17 5 20
                    C7 23 10 20 12 20
                    C14 20 17 23 19 20
                    C21 17 16 11 12 11Z"/>
            </svg>

        </span>

    </div>


    <!-- =============================================
         SERVICE INFORMATION
    ============================================== -->

    <div class="service-card__body">

        <span class="service-card__category">
            <?= e($serviceCategory) ?>
        </span>


        <h3 class="service-card__title">

            <a href="<?= e($serviceDetailsUrl) ?>">
                <?= e($serviceName) ?>
            </a>

        </h3>


        <p class="service-card__description">
            <?= e($serviceDescription) ?>
        </p>


        <!-- =========================================
             PRICE AND DURATION
        ========================================== -->

        <div class="service-card__details">

            <div class="service-card__pricing">

                <span class="service-card__detail-label">
                    Service price
                </span>

                <span class="service-card__price">

                    <?php if ($servicePrice === null): ?>

                        Enquire

                    <?php elseif ($servicePrice === 0.0): ?>

                        Free

                    <?php else: ?>

                        GH&#8373;
                        <?= number_format(
                            $servicePrice,
                            2
                        ) ?>

                    <?php endif; ?>

                </span>

            </div>


            <?php if ($serviceDurationLabel !== ''): ?>

                <div class="service-card__duration">

                    <span class="service-card__duration-icon">

                        <svg
                            viewBox="0 0 24 24"
                            width="21"
                            height="21"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3 2"/>
                        </svg>

                    </span>

                    <div>

                        <span class="service-card__detail-label">
                            Duration
                        </span>

                        <span class="service-card__duration-value">
                            <?= e($serviceDurationLabel) ?>
                        </span>

                    </div>

                </div>

            <?php endif; ?>

        </div>


        <!-- =========================================
             SERVICE ACTION
        ========================================== -->

        <div class="service-card__footer">

            <?php if ($serviceIsActive): ?>

                <a
                    href="<?= e($serviceDetailsUrl) ?>"
                    class="btn service-card__button"
                >

                    <span>Learn More</span>

                    <span class="service-card__button-icon">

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

            <?php else: ?>

                <button
                    type="button"
                    class="btn service-card__button
                           service-card__button--disabled"
                    disabled
                >
                    Currently Unavailable
                </button>

            <?php endif; ?>

        </div>

    </div>

</article>
