<?php
/**
 * =========================================================
 * brandenpets
 * HOMEPAGE HERO SLIDER
 * =========================================================
 */

$defaultSlides = [
    [
        'eyebrow' => 'A little more love for every paw',
        'title' => 'Happy Pets. Happier Homes.',
        'subtitle' => 'Premium nutrition, thoughtful care and everyday essentials for every member of your furry family.',
        'image' => asset('images/hero/hero1.jpg'),
        'button_text' => 'Explore Our Shop',
        'button_url' => url('shop'),
        'secondary_button_text' => 'Our Services',
        'secondary_button_url' => url('services'),
        'position' => 'center 45%'
    ],
    [
        'eyebrow' => 'Because they deserve the best',
        'title' => 'Look Good. Feel Even Better.',
        'subtitle' => 'Give your companions the attention they deserve with professional grooming, wellness and personalised pet care.',
        'image' => asset('images/hero/hero.png'),
        'button_text' => 'Explore Services',
        'button_url' => url('services'),
        'secondary_button_text' => 'Book an Appointment',
        'secondary_button_url' => url('appointments'),
        'position' => 'center 20%'
    ],
    [
        'eyebrow' => 'Thoughtfully chosen. Lovingly delivered.',
        'title' => 'Little Essentials. Big Happiness.',
        'subtitle' => 'Discover quality food, playful toys, comfortable accessories and everything your pets need to thrive.',
        'image' => asset('images/hero/hero3.png.avif'),
        'button_text' => 'Shop Now',
        'button_url' => url('shop'),
        'secondary_button_text' => 'Explore Pharmacy',
        'secondary_button_url' => url('pharmacy'),
        'position' => 'center 30%'
    ]
];


/* =========================================================
   01. SAFE IMAGE AND LINK RESOLUTION
========================================================= */

$resolveHeroImage = static function ($path, $fallback) {

    if (!is_string($path) || trim($path) === '') {
        return $fallback;
    }

    $path = trim($path);

    if (
        preg_match('/[\x00-\x1F\x7F]/', $path) ||
        strpos($path, '..') !== false ||
        strpos($path, '\\') !== false
    ) {
        return $fallback;
    }

    if (filter_var($path, FILTER_VALIDATE_URL)) {

        $scheme = strtolower(
            parse_url($path, PHP_URL_SCHEME) ?? ''
        );

        return in_array($scheme, ['http', 'https'], true)
            ? $path
            : $fallback;
    }

    if (strpos($path, '//') === 0) {
        return $fallback;
    }

    if (strpos($path, 'assets/') === 0) {
        return BASE_URL . '/' . $path;
    }

    if (strpos($path, 'uploads/') === 0) {
        return BASE_URL . '/' . $path;
    }

    return asset(ltrim($path, '/'));
};


$resolveHeroLink = static function ($link, $fallback) {

    if (!is_string($link) || trim($link) === '') {
        return $fallback;
    }

    $link = trim($link);

    if (
        preg_match('/[\x00-\x1F\x7F]/', $link) ||
        strpos($link, '\\') !== false ||
        strpos($link, '//') === 0
    ) {
        return $fallback;
    }

    if (preg_match('/^[a-z][a-z0-9_]*$/D', $link)) {
        return url($link);
    }

    if (strpos($link, '?page=') === 0) {
        return BASE_URL . '/' . $link;
    }

    if (filter_var($link, FILTER_VALIDATE_URL)) {

        $parts = parse_url($link);
        $base = parse_url(BASE_URL);

        if (
            strtolower($parts['scheme'] ?? '') ===
                strtolower($base['scheme'] ?? '') &&
            strtolower($parts['host'] ?? '') ===
                strtolower($base['host'] ?? '') &&
            ($parts['port'] ?? null) ===
                ($base['port'] ?? null) &&
            !isset($parts['user']) &&
            !isset($parts['pass'])
        ) {
            return $link;
        }
    }

    return $fallback;
};


/* =========================================================
   02. PREPARE DATABASE SLIDES
========================================================= */

$preparedSlides = [];

if (!empty($heroSlides) && is_array($heroSlides)) {

    foreach ($heroSlides as $index => $slide) {

        if (!is_array($slide)) {
            continue;
        }

        if (
            isset($slide['is_active']) &&
            (int) $slide['is_active'] !== 1
        ) {
            continue;
        }

        $title = trim(
            (string) ($slide['title'] ?? '')
        );

        if ($title === '') {
            continue;
        }

        $fallback = $defaultSlides[
            count($preparedSlides) % count($defaultSlides)
        ];

        $preparedSlides[] = [
            'eyebrow' => $slide['eyebrow']
                ?? $fallback['eyebrow'],

            'title' => $title,

            'subtitle' => $slide['subtitle']
                ?? $slide['description']
                ?? $fallback['subtitle'],

            'image' => $resolveHeroImage(
                $slide['image'] ?? $slide['image_path'] ?? '',
                $fallback['image']
            ),

            'button_text' => $slide['button_text']
                ?? $fallback['button_text'],

            'button_url' => $resolveHeroLink(
                $slide['button_url'] ?? '',
                $fallback['button_url']
            ),

            'secondary_button_text' =>
                $slide['secondary_button_text']
                ?? $fallback['secondary_button_text'],

            'secondary_button_url' => $resolveHeroLink(
                $slide['secondary_button_url'] ?? '',
                $fallback['secondary_button_url']
            ),

            'position' => $fallback['position']
        ];
    }
}

$slides = !empty($preparedSlides)
    ? $preparedSlides
    : $defaultSlides;

$slideCount = count($slides);
?>


<!-- =====================================================
     HOMEPAGE HERO
====================================================== -->

<section
    class="home-hero"
    id="home-hero"
    data-hero-slider
    data-autoplay="true"
    data-interval="6500"
    aria-label="Welcome to brandenpets"
    aria-roledescription="carousel"
>

    <!-- SVG clipping shape for the sculpted bottom edge -->

    <svg
        class="hero-shape-definitions"
        width="0"
        height="0"
        aria-hidden="true"
        focusable="false"
    >
        <defs>
            <clipPath
                id="pets-hero-shape"
                clipPathUnits="objectBoundingBox"
            >
                <path d="
                    M .020 0
                    H .980
                    Q 1 0 1 .040

                    V .765
                    Q 1 .800 .980 .800

                    H .640
                    Q .625 .800 .625 .830

                    V .845
                    Q .625 .875 .610 .875

                    H .575
                    Q .560 .875 .560 .905

                    C .560 .960 .535 1 .500 1
                    C .465 1 .440 .960 .440 .905

                    Q .440 .875 .425 .875
                    H .390

                    Q .375 .875 .375 .845
                    V .830

                    Q .375 .800 .360 .800
                    H .020

                    Q 0 .800 0 .765
                    V .040

                    Q 0 0 .020 0
                    Z
                "/>
            </clipPath>
        </defs>
    </svg>


    <!-- Clipped visual stage -->

    <div class="hero-stage">

        <div class="hero-slides" aria-live="off">

            <?php foreach ($slides as $index => $slide): ?>

                <article
                    class="hero-slide <?= $index === 0
                        ? 'is-active'
                        : '' ?>"
                    data-hero-slide
                    data-slide-index="<?= (int) $index ?>"
                    aria-roledescription="slide"
                    aria-label="<?= (int) ($index + 1) ?>
                        of <?= (int) $slideCount ?>"
                    aria-hidden="<?= $index === 0
                        ? 'false'
                        : 'true' ?>"
                    <?= $index !== 0 ? 'inert' : '' ?>
                >

                    <!-- Background photography -->

                    <div class="hero-slide__media">

                        <img
                            class="hero-slide__image"
                            src="<?= e($slide['image']) ?>"
                            alt=""
                            style="object-position:
                                <?= e($slide['position']) ?>;"
                            width="1920"
                            height="1080"
                            loading="<?= $index === 0
                                ? 'eager'
                                : 'lazy' ?>"
                            fetchpriority="<?= $index === 0
                                ? 'high'
                                : 'auto' ?>"
                            decoding="async"
                        >

                    </div>


                    <!-- Gradient overlay -->

                    <div
                        class="hero-slide__overlay"
                        aria-hidden="true"
                    ></div>


                    <!-- Text positioned over the image -->

                    <div class="hero-slide__inner container">

                        <div class="hero-slide__content">

                            <div class="hero-slide__eyebrow">

                                <svg
                                    viewBox="0 0 24 24"
                                    width="22"
                                    height="22"
                                    fill="currentColor"
                                    aria-hidden="true"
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

                                <span>
                                    <?= e($slide['eyebrow']) ?>
                                </span>

                            </div>


                            <?php if ($index === 0): ?>

                                <h1 class="hero-slide__title">
                                    <?= e($slide['title']) ?>
                                </h1>

                            <?php else: ?>

                                <h2 class="hero-slide__title">
                                    <?= e($slide['title']) ?>
                                </h2>

                            <?php endif; ?>


                            <p class="hero-slide__description">
                                <?= e($slide['subtitle']) ?>
                            </p>


                            <div class="hero-slide__actions">

                                <a
                                    href="<?= e(
                                        $slide['button_url']
                                    ) ?>"
                                    class="btn hero-btn
                                           hero-btn--primary"
                                >

                                    <span>
                                        <?= e(
                                            $slide['button_text']
                                        ) ?>
                                    </span>

                                    <span class="hero-btn__icon">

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
                                            <path d="M7 17 17 7"/>
                                            <path d="M7 7h10v10"/>
                                        </svg>

                                    </span>

                                </a>


                                <a
                                    href="<?= e(
                                        $slide[
                                            'secondary_button_url'
                                        ]
                                    ) ?>"
                                    class="btn hero-btn
                                           hero-btn--outline"
                                >

                                    <?= e(
                                        $slide[
                                            'secondary_button_text'
                                        ]
                                    ) ?>

                                </a>

                            </div>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </div>


    <!-- =================================================
         SLIDE CONTROLS
    ================================================== -->

    <?php if ($slideCount > 1): ?>

        <div class="hero-controls">

            <!-- Slide indicators -->

            <div
                class="hero-pagination"
                aria-label="Choose a slide"
            >

                <?php foreach ($slides as $index => $slide): ?>

                    <button
                        type="button"
                        class="hero-pagination__dot
                            <?= $index === 0
                                ? 'is-active'
                                : '' ?>"
                        data-hero-dot="<?= (int) $index ?>"
                        aria-label="Show slide
                            <?= (int) ($index + 1) ?>"
                        aria-current="<?= $index === 0
                            ? 'true'
                            : 'false' ?>"
                    >
                        <span></span>
                    </button>

                <?php endforeach; ?>

            </div>


            <!-- Previous, pause and next buttons -->

            <div class="hero-navigation">

                <button
                    type="button"
                    class="hero-navigation__button"
                    data-hero-prev
                    aria-label="Previous slide"
                >

                    <svg
                        viewBox="0 0 24 24"
                        width="24"
                        height="24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.4"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M20 12H4"/>
                        <path d="m11 5-7 7 7 7"/>
                    </svg>

                </button>


                <button
                    type="button"
                    class="hero-navigation__button
                           hero-navigation__pause"
                    data-hero-pause
                    aria-label="Pause slideshow"
                    aria-pressed="false"
                >

                    <svg
                        class="hero-icon-pause"
                        viewBox="0 0 24 24"
                        width="19"
                        height="19"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        aria-hidden="true"
                    >
                        <path d="M9 5v14M15 5v14"/>
                    </svg>

                    <svg
                        class="hero-icon-play"
                        viewBox="0 0 24 24"
                        width="19"
                        height="19"
                        fill="currentColor"
                        aria-hidden="true"
                        hidden
                    >
                        <path d="m8 5 12 7-12 7Z"/>
                    </svg>

                </button>


                <button
                    type="button"
                    class="hero-navigation__button"
                    data-hero-next
                    aria-label="Next slide"
                >

                    <svg
                        viewBox="0 0 24 24"
                        width="24"
                        height="24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.4"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M4 12h16"/>
                        <path d="m13 5 7 7-7 7"/>
                    </svg>

                </button>

            </div>

        </div>

    <?php endif; ?>


    <!-- =================================================
         SIGNATURE ROTATING SCROLL EMBLEM
    ================================================== -->

    <div class="hero-scroll-emblem">

        <svg
            class="hero-scroll-emblem__ring"
            viewBox="0 0 160 160"
            aria-hidden="true"
            focusable="false"
        >

            <defs>
                <path
                    id="hero-circular-text-path"
                    d="
                        M 80,80
                        m -59,0
                        a 59,59 0 1,1 118,0
                        a 59,59 0 1,1 -118,0
                    "
                />
            </defs>

            <text class="hero-scroll-emblem__text">

                <textPath
                    href="#hero-circular-text-path"
                    textLength="360"
                    lengthAdjust="spacing"
                >
                    CARE • COMFORT • COMPANIONSHIP •
                </textPath>

            </text>

        </svg>


        <a
            href="#our-story"
            class="hero-scroll-emblem__button"
            data-scroll-to="our-story"
            aria-label="Discover more about brandenpets"
        >

            <svg
                viewBox="0 0 40 40"
                width="36"
                height="36"
                fill="none"
                stroke="currentColor"
                stroke-width="1.2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M20 5v29"/>
                <path d="M7 20Q20 24 20 34"/>
                <path d="M33 20Q20 24 20 34"/>
            </svg>

        </a>

    </div>


    <!-- =================================================
         HERO BOTTOM BRAND HIGHLIGHTS
    ================================================== -->

    <div class="hero-bottom-details">

        <div class="hero-bottom-details__left">

            <span class="hero-bottom-details__label">
                Made for paws.
            </span>

            <span class="hero-bottom-details__caption">
                Designed for happier lives.
            </span>

        </div>


        <div class="hero-bottom-details__right">

            <div class="hero-highlight">

                <span class="hero-highlight__title">
                    Premium
                </span>

                <span class="hero-highlight__caption">
                    Pet essentials
                </span>

            </div>

            <span
                class="hero-highlight__divider"
                aria-hidden="true"
            ></span>

            <div class="hero-highlight">

                <span class="hero-highlight__title">
                    Personalised
                </span>

                <span class="hero-highlight__caption">
                    Care &amp; attention
                </span>

            </div>

        </div>

    </div>

    <span
        class="sr-only"
        data-hero-announcement
        aria-live="polite"
        aria-atomic="true"
    ></span>

</section>
