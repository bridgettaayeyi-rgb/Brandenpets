
<?php

/**
 * =============================================
 * brandenpets
 * PHASE 5F.1 — ABOUT US
 * =============================================
 */

$settings = $settings ?? [];
$pageContent = $pageContent ?? [];
$teamContent = $teamContent ?? [];
$teamMembers = $teamMembers ?? [];
$featuredReviews = $featuredReviews ?? [];
$activeSection = $activeSection ?? '';

$placeholder = asset(
    'images/placeholders/product-placeholder.svg'
);


/* =============================================
   01. CONTENT HELPERS
============================================= */

$textValue = static function (
    $value,
    $fallback = ''
) {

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
) use (
    $pageContent,
    $textValue
) {

    return $textValue(
        $pageContent[$section][$field] ?? null,
        $fallback
    );
};


$mediaUrl = static function (
    $path,
    $fallback
) {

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


$safeExternalUrl = static function ($value) {

    if (
        !is_string($value)
        || !filter_var(
            $value,
            FILTER_VALIDATE_URL
        )
        || strtolower(
            parse_url($value, PHP_URL_SCHEME) ?? ''
        ) !== 'https'
    ) {
        return null;
    }

    return $value;
};


/* =============================================
   02. SECTION NAVIGATION
============================================= */

$sections = [

    'our_story' => 'Our Story',

    'mission_vision' => 'Mission & Vision',

    'value_proposition' => 'Why Choose Us',

    'how_we_work' => 'How We Work',

    'our_team' => 'Our Team'
];

if (!array_key_exists($activeSection, $sections)) {

    $activeSection = 'our_story';
}


/* =============================================
   03. PAGE PHOTOGRAPHS
============================================= */

$heroImage = $mediaUrl(

    $pageContent['hero']['image'] ?? null,

    asset('images/about/about-banner.jpg')
);

$storyImage = $mediaUrl(

    $pageContent['our_story']['image'] ?? null,

    asset('images/about/our-story.jpg')
);

$approachImage = $mediaUrl(

    $pageContent['value_proposition']['image'] ?? null,

    asset('images/about/our-approach.jpg')
);

$promiseImage = $mediaUrl(

    $pageContent['our_promise']['image'] ?? null,

    asset('images/about/our-promise.jpg')
);


/* =============================================
   04. CORE VALUES
============================================= */

$values = [

    [
        'number' => '01',
        'icon' => 'heart',
        'title' => 'Compassion',
        'description' =>
            'We place the wellbeing of animals at the heart of every decision.'
    ],

    [
        'number' => '02',
        'icon' => 'shield',
        'title' => 'Integrity',
        'description' =>
            'We believe in honest communication, responsible practices and transparency.'
    ],

    [
        'number' => '03',
        'icon' => 'award',
        'title' => 'Quality',
        'description' =>
            'We aim to provide thoughtful products and services that support everyday pet wellbeing.'
    ],

    [
        'number' => '04',
        'icon' => 'community',
        'title' => 'Community',
        'description' =>
            'We encourage learning, connection and responsible ownership among pet lovers.'
    ]
];


/* =============================================
   05. VALUE PROPOSITION
============================================= */

$advantages = [

    [
        'title' => 'Everything in one place',
        'description' =>
            'Discover pet essentials, companions, care services, pharmacy products and training through one platform.'
    ],

    [
        'title' => 'Care that puts pets first',
        'description' =>
            'Our approach prioritises animal wellbeing and informed ownership decisions.'
    ],

    [
        'title' => 'Support beyond the purchase',
        'description' =>
            'Access care information, training resources and assistance throughout your pet ownership journey.'
    ],

    [
        'title' => 'A more convenient experience',
        'description' =>
            'Browse products, request appointments and submit enquiries from wherever you are.'
    ]
];


/* =============================================
   06. CUSTOMER JOURNEY
============================================= */

$process = [

    [
        'number' => '01',
        'title' => 'Discover',
        'description' =>
            'Explore our products, pets, services and educational resources.'
    ],

    [
        'number' => '02',
        'title' => 'Connect',
        'description' =>
            'Choose what you need, submit an enquiry or request an appointment.'
    ],

    [
        'number' => '03',
        'title' => 'Receive support',
        'description' =>
            'Our team helps you understand the available options and next steps.'
    ],

    [
        'number' => '04',
        'title' => 'Grow together',
        'description' =>
            'Continue building a happy and healthy relationship with your companion.'
    ]
];


/* =============================================
   07. BUSINESS OFFERINGS
============================================= */

$offerings = [

    [
        'number' => '01',
        'title' => 'Pet Essentials',
        'description' =>
            'Food, accessories, grooming essentials and everyday supplies.',
        'route' => 'shop',
        'button' => 'Explore the Shop'
    ],

    [
        'number' => '02',
        'title' => 'Find a Companion',
        'description' =>
            'Meet available pets and learn more about their individual needs.',
        'route' => 'pets',
        'button' => 'Meet Our Pets'
    ],

    [
        'number' => '03',
        'title' => 'Pet Care Services',
        'description' =>
            'Discover services designed to support your pet’s everyday wellbeing.',
        'route' => 'services',
        'button' => 'Explore Services'
    ],

    [
        'number' => '04',
        'title' => 'Pet Pharmacy',
        'description' =>
            'Browse pet health products and request approval where required.',
        'route' => 'pharmacy',
        'button' => 'Visit Pharmacy'
    ],

    [
        'number' => '05',
        'title' => 'Training & Education',
        'description' =>
            'Build stronger relationships through learning and responsible ownership.',
        'route' => 'training',
        'button' => 'Discover Training'
    ],

    [
        'number' => '06',
        'title' => 'Our Community',
        'description' =>
            'Connect with other pet lovers and celebrate life with companions.',
        'route' => 'community',
        'button' => 'Join Our Community'
    ]
];


/* =============================================
   08. TEAM SECTION CONTENT
============================================= */

$teamSection = array_merge(

    $pageContent['our_team'] ?? [],

    array_filter(

        $teamContent['our_team'] ?? [],

        static function ($value) {

            return $value !== null
                && $value !== '';
        }
    )
);

$teamHeading = $textValue(

    $teamSection['heading'] ?? null,

    'The people behind the purpose.'
);

$teamDescription = $textValue(

    $teamSection['content'] ?? null,

    'Meet the people who help bring our commitment to pets and their owners to life.'
);

?>

<main
    class="about-page"
    data-about-page
    data-active-section="<?= e($activeSection) ?>"
>


    <!-- =====================================
         01. ABOUT HERO
    ====================================== -->

    <section class="about-hero">

        <img
            class="about-hero__image"
            src="<?= e($heroImage) ?>"
            alt=""
            data-fallback="<?= e($placeholder) ?>"
            fetchpriority="high"
        >

        <div
            class="about-hero__overlay"
            aria-hidden="true"
        ></div>

        <div class="container about-hero__content">

            <nav
                class="breadcrumbs"
                aria-label="Breadcrumb"
            >

                <a href="<?= e(url('home')) ?>">
                    Home
                </a>

                <span aria-hidden="true">/</span>

                <span aria-current="page">
                    About Us
                </span>

            </nav>

            <span class="information-eyebrow">

                <?= e($getContent(
                    'hero',
                    'subheading',
                    'OUR STORY. OUR PURPOSE.'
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

                    More than pets.

                    <em>Family.</em>

                <?php endif; ?>

            </h1>

            <p>

                <?= nl2br(e($getContent(
                    'hero',
                    'content',
                    'Creating a better world for pets and the people who love them.'
                ))) ?>

            </p>

            <div class="about-hero__actions">

                <a
                    href="#our_story"
                    class="btn btn-primary"
                >
                    Discover Our Story ↗
                </a>

                <a
                    href="#our_team"
                    class="btn about-hero__secondary"
                >
                    Meet Our Team
                </a>

            </div>

        </div>

        <div
            class="about-hero__signature"
            aria-hidden="true"
        >

            <span>ESTABLISHED WITH LOVE</span>

            <strong>
                <?= e($businessName) ?>
            </strong>

        </div>

    </section>


    <!-- =====================================
         02. ABOUT NAVIGATION
    ====================================== -->

    <div class="about-section-navigation">

        <nav
            class="container about-section-links"
            aria-label="About Us sections"
            data-about-navigation
        >

            <?php foreach (
                $sections as $key => $label
            ): ?>

                <a
                    href="#<?= e($key) ?>"
                    class="about-section-link
                    <?= $activeSection === $key
                        ? 'is-active'
                        : '' ?>"
                    data-about-section="<?= e($key) ?>"
                    <?= $activeSection === $key
                        ? 'aria-current="location"'
                        : '' ?>
                >

                    <?= e($label) ?>

                </a>

            <?php endforeach; ?>

        </nav>

    </div>


    <!-- =====================================
         03. OUR STORY
    ====================================== -->

    <section
        class="container about-story"
        id="our_story"
    >

        <div class="about-story__layout">

            <div class="about-story__visual">

                <div class="about-story__image">

                    <img
                        src="<?= e($storyImage) ?>"
                        alt="A pet owner spending time with a companion"
                        loading="lazy"
                        data-fallback="<?= e($placeholder) ?>"
                    >

                </div>

                <div class="about-story__image-caption">

                    <span aria-hidden="true">♡</span>

                    <div>

                        <strong>
                            A little more love.
                        </strong>

                        <small>
                            Every pet. Every day.
                        </small>

                    </div>

                </div>

            </div>

            <div class="about-story__content">

                <span class="information-eyebrow">

                    <?= e($getContent(
                        'our_story',
                        'subheading',
                        'WHO WE ARE'
                    )) ?>

                </span>

                <h2>

                    <?php if (!empty(
                        $pageContent['our_story']['heading']
                    )): ?>

                        <?= e($getContent(
                            'our_story',
                            'heading'
                        )) ?>

                    <?php else: ?>

                        It begins

                        <em>with love.</em>

                    <?php endif; ?>

                </h2>

                <?php if (!empty(
                    $pageContent['our_story']['content']
                )): ?>

                    <div class="about-rich-text">

                        <?= nl2br(e($getContent(
                            'our_story',
                            'content'
                        ))) ?>

                    </div>

                <?php else: ?>

                    <p class="about-story__lead">

                        At <?= e($businessName) ?>,
                        we believe that pets are more
                        than companions. They are an
                        important part of our lives.

                    </p>

                    <p>

                        Our purpose is to make pet
                        ownership more convenient,
                        informed and rewarding by
                        bringing pet essentials,
                        care services, training and
                        companion enquiries together
                        in one place.

                    </p>

                    <p>

                        Whether you are welcoming your
                        first pet or caring for a
                        lifelong companion, we want
                        to support you throughout
                        every stage of that journey.

                    </p>

                <?php endif; ?>

                <div class="about-story__signature">

                    <span class="about-signature-line"></span>

                    <div>

                        <strong>
                            <?= e($businessName) ?>
                        </strong>

                        <small>
                            Built around the love of pets.
                        </small>

                    </div>

                </div>

                <a
                    href="<?= e(url('shop')) ?>"
                    class="btn btn-outline"
                >
                    Explore Our World ↗
                </a>

            </div>

        </div>

    </section>


    <!-- =====================================
         04. MISSION AND VISION
    ====================================== -->

    <section
        class="about-purpose"
        id="mission_vision"
    >

        <div class="container">

            <div class="information-section-heading
                        information-section-heading--centred">

                <span class="information-eyebrow">

                    <?= e($getContent(
                        'mission_vision',
                        'subheading',
                        'DRIVEN BY PURPOSE'
                    )) ?>

                </span>

                <h2>

                    <?= e($getContent(
                        'mission_vision',
                        'heading',
                        'A purpose bigger than ourselves.'
                    )) ?>

                </h2>

                <p>

                    <?= nl2br(e($getContent(
                        'mission_vision',
                        'content',
                        'Our mission and vision guide the experience we aim to create for pets and their owners.'
                    ))) ?>

                </p>

            </div>

            <div class="about-purpose-grid">


                <!-- Mission -->

                <article class="about-purpose-card
                                about-purpose-card--mission">

                    <div class="about-purpose-card__top">

                        <span class="about-purpose-card__number">
                            01 / OUR PURPOSE
                        </span>

                        <div class="about-purpose-card__icon">

                            <svg
                                viewBox="0 0 48 48"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                aria-hidden="true"
                            >

                                <circle cx="24" cy="24" r="19"/>
                                <circle cx="24" cy="24" r="12"/>
                                <circle cx="24" cy="24" r="5"/>

                                <path d="M24 24L42 6"/>
                                <path d="M34 6h8v8"/>

                            </svg>

                        </div>

                    </div>

                    <h3>

                        <?= e($getContent(
                            'mission',
                            'heading',
                            'Our Mission'
                        )) ?>

                    </h3>

                    <p>

                        <?= nl2br(e($getContent(
                            'mission',
                            'content',
                            'To support responsible pet ownership by providing accessible pet essentials, thoughtful care services and reliable information that contribute to the wellbeing of pets.'
                        ))) ?>

                    </p>

                    <span class="about-purpose-card__decoration"
                          aria-hidden="true">
                        M
                    </span>

                </article>


                <!-- Vision -->

                <article class="about-purpose-card
                                about-purpose-card--vision">

                    <div class="about-purpose-card__top">

                        <span class="about-purpose-card__number">
                            02 / OUR FUTURE
                        </span>

                        <div class="about-purpose-card__icon">

                            <svg
                                viewBox="0 0 48 48"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                aria-hidden="true"
                            >

                                <path d="M3 24S11 10 24 10
                                         45 24 45 24
                                         37 38 24 38
                                         3 24 3 24Z"/>

                                <circle cx="24" cy="24" r="8"/>

                            </svg>

                        </div>

                    </div>

                    <h3>

                        <?= e($getContent(
                            'vision',
                            'heading',
                            'Our Vision'
                        )) ?>

                    </h3>

                    <p>

                        <?= nl2br(e($getContent(
                            'vision',
                            'content',
                            'To become a trusted destination for pet owners, recognised for promoting animal wellbeing, responsible ownership and meaningful connections between pets and people.'
                        ))) ?>

                    </p>

                    <span class="about-purpose-card__decoration"
                          aria-hidden="true">
                        V
                    </span>

                </article>

            </div>

        </div>

    </section>


    <!-- =====================================
         05. CORE VALUES
    ====================================== -->

    <section class="container about-values">

        <div class="information-section-heading
                    information-section-heading--centred">

            <span class="information-eyebrow">

                <?= e($getContent(
                    'core_values',
                    'subheading',
                    'WHAT WE BELIEVE IN'
                )) ?>

            </span>

            <h2>

                <?= e($getContent(
                    'core_values',
                    'heading',
                    'Values that guide us.'
                )) ?>

            </h2>

            <p>

                <?= nl2br(e($getContent(
                    'core_values',
                    'content',
                    'The principles behind the experience we want every pet and every customer to have.'
                ))) ?>

            </p>

        </div>

        <div class="about-values-grid">

            <?php foreach ($values as $value): ?>

                <article class="about-value-card">

                    <span class="about-value-card__number">

                        <?= e($value['number']) ?>

                    </span>

                    <div class="about-value-card__icon">

                        <svg
                            viewBox="0 0 48 48"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >

                            <?php switch ($value['icon']):

                                case 'heart': ?>

                                    <path d="M24 41L7 24
                                             C-5 10 13 1 24 15
                                             C35 1 53 10 41 24Z"/>

                                    <?php break; ?>

                                <?php case 'shield': ?>

                                    <path d="M24 4L41 11V23
                                             C41 34 33 41 24 45
                                             C15 41 7 34 7 23V11Z"/>

                                    <path d="M16 24L22 30L33 18"/>

                                    <?php break; ?>

                                <?php case 'award': ?>

                                    <circle cx="24" cy="18" r="13"/>

                                    <path d="M15 28L10 44
                                             L24 38L38 44L33 28"/>

                                    <path d="M18 18L22 22L30 14"/>

                                    <?php break; ?>

                                <?php case 'community': ?>

                                    <circle cx="24" cy="13" r="7"/>
                                    <circle cx="8" cy="21" r="5"/>
                                    <circle cx="40" cy="21" r="5"/>

                                    <path d="M11 43V34
                                             C11 20 37 20 37 34V43"/>

                                    <path d="M2 40V34
                                             C2 29 6 27 11 28"/>

                                    <path d="M46 40V34
                                             C46 29 42 27 37 28"/>

                                    <?php break; ?>

                            <?php endswitch; ?>

                        </svg>

                    </div>

                    <h3>
                        <?= e($value['title']) ?>
                    </h3>

                    <p>
                        <?= e($value['description']) ?>
                    </p>

                </article>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- =====================================
         06. WHY CHOOSE US
    ====================================== -->

    <section
        class="about-difference"
        id="value_proposition"
    >

        <div class="container about-difference__layout">

            <div class="about-difference__content">

                <span class="information-eyebrow">

                    <?= e($getContent(
                        'value_proposition',
                        'subheading',
                        'THE DIFFERENCE'
                    )) ?>

                </span>

                <h2>

                    <?php if (!empty(
                        $pageContent['value_proposition']['heading']
                    )): ?>

                        <?= e($getContent(
                            'value_proposition',
                            'heading'
                        )) ?>

                    <?php else: ?>

                        Care without

                        <em>compromise.</em>

                    <?php endif; ?>

                </h2>

                <p class="about-difference__description">

                    <?= nl2br(e($getContent(
                        'value_proposition',
                        'content',
                        'We bring together the essentials of pet ownership, making it easier to discover products, access services and make informed decisions.'
                    ))) ?>

                </p>

                <div class="about-advantages">

                    <?php foreach (
                        $advantages as $advantage
                    ): ?>

                        <div class="about-advantage">

                            <span class="about-advantage__icon"
                                  aria-hidden="true">
                                ✓
                            </span>

                            <div>

                                <h3>

                                    <?= e($advantage['title']) ?>

                                </h3>

                                <p>

                                    <?= e($advantage['description']) ?>

                                </p>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

                <a
                    href="<?= e(url('services')) ?>"
                    class="btn btn-primary"
                >
                    Discover Our Services ↗
                </a>

            </div>

            <div class="about-difference__visual">

                <img
                    src="<?= e($approachImage) ?>"
                    alt="A pet receiving attentive care"
                    loading="lazy"
                    data-fallback="<?= e($placeholder) ?>"
                >

                <div class="about-difference__quote">

                    <span aria-hidden="true">“</span>

                    <p>

                        Good care begins with
                        understanding.

                    </p>

                    <small>
                        OUR APPROACH
                    </small>

                </div>

            </div>

        </div>

    </section>


    <!-- =====================================
         07. HOW WE WORK
    ====================================== -->

    <section
        class="container about-process"
        id="how_we_work"
    >

        <div class="information-section-heading
                    information-section-heading--centred">

            <span class="information-eyebrow">

                <?= e($getContent(
                    'how_we_work',
                    'subheading',
                    'YOUR JOURNEY WITH US'
                )) ?>

            </span>

            <h2>

                <?= e($getContent(
                    'how_we_work',
                    'heading',
                    'Simple. Thoughtful. Personal.'
                )) ?>

            </h2>

            <p>

                <?= nl2br(e($getContent(
                    'how_we_work',
                    'content',
                    'From your first visit to the everyday moments that follow, we aim to make caring for your pet a little easier.'
                ))) ?>

            </p>

        </div>

        <div class="about-process-grid">

            <?php foreach ($process as $step): ?>

                <article class="about-process-card">

                    <div class="about-process-card__number">

                        <?= e($step['number']) ?>

                    </div>

                    <h3>
                        <?= e($step['title']) ?>
                    </h3>

                    <p>
                        <?= e($step['description']) ?>
                    </p>

                </article>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- =====================================
         08. PRODUCTS AND SERVICES
    ====================================== -->

    <section class="about-offerings">

        <div class="container">

            <div class="information-section-heading">

                <div>

                    <span class="information-eyebrow">

                        <?= e($getContent(
                            'offerings',
                            'subheading',
                            'EXPLORE OUR WORLD'
                        )) ?>

                    </span>

                    <h2>

                        <?= e($getContent(
                            'offerings',
                            'heading',
                            'Everything your pet needs.'
                        )) ?>

                    </h2>

                    <p>

                        <?= nl2br(e($getContent(
                            'offerings',
                            'content',
                            'One destination for the many little things that make life with pets special.'
                        ))) ?>

                    </p>

                </div>

            </div>

            <div class="about-offerings-grid">

                <?php foreach (
                    $offerings as $offering
                ): ?>

                    <article class="about-offering-card">

                        <div class="about-offering-card__top">

                            <span>
                                <?= e($offering['number']) ?>
                            </span>

                            <a
                                href="<?= e(url(
                                    $offering['route']
                                )) ?>"
                                class="about-offering-card__arrow"
                                aria-label="<?= e(
                                    $offering['button']
                                ) ?>"
                            >
                                ↗
                            </a>

                        </div>

                        <h3>

                            <?= e($offering['title']) ?>

                        </h3>

                        <p>

                            <?= e($offering['description']) ?>

                        </p>

                        <a
                            href="<?= e(url(
                                $offering['route']
                            )) ?>"
                            class="information-text-link"
                        >

                            <?= e($offering['button']) ?>

                            <span aria-hidden="true">→</span>

                        </a>

                    </article>

                <?php endforeach; ?>

            </div>

        </div>

    </section>


    <!-- =====================================
         09. OUR TEAM
    ====================================== -->

    <section
        class="about-team"
        id="our_team"
    >

        <div class="container">

            <div class="information-section-heading
                        information-section-heading--centred">

                <span class="information-eyebrow">

                    <?= e($textValue(
                        $teamSection['subheading'] ?? null,
                        'THE PEOPLE BEHIND THE PURPOSE'
                    )) ?>

                </span>

                <h2>
                    <?= e($teamHeading) ?>
                </h2>

                <p>
                    <?= nl2br(e($teamDescription)) ?>
                </p>

            </div>


            <?php if (!empty($teamMembers)): ?>

                <div class="about-team-grid">

                    <?php foreach (
                        $teamMembers as $member
                    ):

                        $memberName = $textValue(
                            $member['full_name'] ?? null,
                            'Team Member'
                        );

                        $memberRole = $textValue(
                            $member['job_title'] ?? null,
                            'Our Team'
                        );

                        $memberPhoto = $mediaUrl(
                            $member['photo'] ?? null,
                            ''
                        );

                        $biography = $textValue(
                            $member['biography'] ?? null
                        );

                        $qualifications = $textValue(
                            $member['qualifications'] ?? null
                        );

                        $specialisation = $textValue(
                            $member['specialisation'] ?? null
                        );

                        $linkedinUrl = $safeExternalUrl(
                            $member['linkedin_url'] ?? null
                        );

                        $memberId = (int) (
                            $member['id'] ?? 0
                        );

                        $nameParts = preg_split(
                            '/\s+/u',
                            $memberName,
                            -1,
                            PREG_SPLIT_NO_EMPTY
                        );

                        $initials = '';

                        foreach (
                            array_slice($nameParts, 0, 2)
                            as $part
                        ) {

                            $initials .= mb_strtoupper(
                                mb_substr($part, 0, 1)
                            );
                        }

                    ?>

                        <article
                            class="about-team-card"
                            data-team-member
                        >

                            <div class="about-team-card__photo">

                                <?php if ($memberPhoto !== ''): ?>

                                    <img
                                        src="<?= e($memberPhoto) ?>"
                                        alt="<?= e($memberName) ?>"
                                        loading="lazy"
                                        data-fallback="<?= e($placeholder) ?>"
                                    >

                                <?php else: ?>

                                    <div class="about-team-card__initials"
                                         aria-hidden="true">

                                        <?= e($initials) ?>

                                    </div>

                                <?php endif; ?>


                                <?php if ($linkedinUrl): ?>

                                    <a
                                        href="<?= e($linkedinUrl) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="about-team-card__social"
                                        aria-label="<?= e(
                                            $memberName . ' — LinkedIn'
                                        ) ?>"
                                    >
                                        in
                                    </a>

                                <?php endif; ?>

                            </div>

                            <div class="about-team-card__body">

                                <h3>

                                    <?= e($memberName) ?>

                                </h3>

                                <span class="about-team-card__role">

                                    <?= e($memberRole) ?>

                                </span>

                                <?php if (
                                    $specialisation !== ''
                                ): ?>

                                    <span class="about-team-card__specialisation">

                                        <?= e($specialisation) ?>

                                    </span>

                                <?php endif; ?>


                                <?php if (
                                    $biography !== ''
                                    || $qualifications !== ''
                                ): ?>

                                    <details
                                        class="about-team-card__details"
                                        id="team-member-<?= $memberId ?>"
                                    >

                                        <summary>

                                            Meet <?= e(
                                                $nameParts[0]
                                                ?? $memberName
                                            ) ?>

                                            <span aria-hidden="true">
                                                +
                                            </span>

                                        </summary>

                                        <div class="about-team-card__biography">

                                            <?php if (
                                                $biography !== ''
                                            ): ?>

                                                <p>

                                                    <?= nl2br(e(
                                                        $biography
                                                    )) ?>

                                                </p>

                                            <?php endif; ?>

                                            <?php if (
                                                $qualifications !== ''
                                            ): ?>

                                                <div class="about-team-card__qualifications">

                                                    <strong>
                                                        Qualifications
                                                    </strong>

                                                    <p>

                                                        <?= nl2br(e(
                                                            $qualifications
                                                        )) ?>

                                                    </p>

                                                </div>

                                            <?php endif; ?>

                                        </div>

                                    </details>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="about-team-empty">

                    <div class="about-team-empty__icon">

                        <svg
                            viewBox="0 0 48 48"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            aria-hidden="true"
                        >

                            <circle cx="24" cy="15" r="9"/>

                            <path d="M7 44V36
                                     C7 19 41 19 41 36V44"/>

                        </svg>

                    </div>

                    <h3>
                        Get to know our team.
                    </h3>

                    <p>

                        Team profiles will be available
                        here once they have been published.

                        In the meantime, you can contact
                        us directly.

                    </p>

                    <a
                        href="<?= e(url('contact')) ?>"
                        class="btn btn-outline"
                    >
                        Contact Our Team ↗
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </section>


    <!-- =====================================
         10. RESPONSIBLE PET OWNERSHIP
    ====================================== -->

    <section class="container about-promise">

        <div class="about-promise__layout">

            <div class="about-promise__visual">

                <img
                    src="<?= e($promiseImage) ?>"
                    alt="Pets enjoying a comfortable environment"
                    loading="lazy"
                    data-fallback="<?= e($placeholder) ?>"
                >

            </div>

            <div class="about-promise__content">

                <span class="information-eyebrow">

                    <?= e($getContent(
                        'our_promise',
                        'subheading',
                        'A LIFETIME OF LOVE'
                    )) ?>

                </span>

                <h2>

                    <?= e($getContent(
                        'our_promise',
                        'heading',
                        'Every paw deserves a good life.'
                    )) ?>

                </h2>

                <p>

                    <?= nl2br(e($getContent(
                        'our_promise',
                        'content',
                        'Welcoming a pet is a long-term commitment. We encourage every owner to consider the emotional, physical and financial responsibilities that come with caring for another living being.'
                    ))) ?>

                </p>

                <ul class="about-promise__list">

                    <li>
                        Appropriate nutrition and housing
                    </li>

                    <li>
                        Regular veterinary care
                    </li>

                    <li>
                        Exercise, training and socialisation
                    </li>

                    <li>
                        Patience and lifelong commitment
                    </li>

                </ul>

                <a
                    href="<?= e(url('training')) ?>"
                    class="btn btn-outline"
                >
                    Learn More About Pet Care ↗
                </a>

            </div>

        </div>

    </section>


    <!-- =====================================
         11. CUSTOMER TESTIMONIALS
    ====================================== -->

    <?php if (!empty($featuredReviews)): ?>

        <section class="about-testimonials">

            <div class="container">

                <div class="information-section-heading">

                    <div>

                        <span class="information-eyebrow">
                            KIND WORDS
                        </span>

                        <h2>
                            Loved by our community.
                        </h2>

                        <p>
                            Hear from customers who have
                            shared their experiences.
                        </p>

                    </div>

                    <a
                        href="<?= e(url('reviews')) ?>"
                        class="btn btn-outline"
                    >
                        Read All Reviews ↗
                    </a>

                </div>

                <div class="about-testimonials-grid">

                    <?php foreach (
                        array_slice($featuredReviews, 0, 4)
                        as $review
                    ): ?>

                        <?php include ROOT_PATH .
                            '/views/components/review_card.php'; ?>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- =====================================
         12. COMMUNITY INVITATION
    ====================================== -->

    <section class="container about-community">

        <div class="about-community__content">

            <div class="about-community__symbol"
                 aria-hidden="true">

                ♡

            </div>

            <div>

                <span class="information-eyebrow">
                    BETTER TOGETHER
                </span>

                <h2>
                    A community built around love.
                </h2>

                <p>

                    Connect with fellow pet lovers,
                    explore our gallery and discover
                    opportunities to become part of
                    our growing community.

                </p>

            </div>

            <div class="about-community__actions">

                <a
                    href="<?= e(url('community')) ?>"
                    class="btn btn-primary"
                >
                    Join Our Community ↗
                </a>

                <a
                    href="<?= e(url('gallery')) ?>"
                    class="information-text-link"
                >
                    Explore Our Gallery →
                </a>

            </div>

        </div>

    </section>


    <!-- =====================================
         13. FINAL CALL TO ACTION
    ====================================== -->

    <section class="container about-final-section">

        <div class="about-final-cta">

            <div class="about-final-cta__content">

                <span class="information-eyebrow">

                    <?= e($getContent(
                        'final_cta',
                        'subheading',
                        'LET US BE PART OF YOUR JOURNEY'
                    )) ?>

                </span>

                <h2>

                    <?= e($getContent(
                        'final_cta',
                        'heading',
                        'Your pet deserves the best.'
                    )) ?>

                </h2>

                <p>

                    <?= nl2br(e($getContent(
                        'final_cta',
                        'content',
                        'Whether you need everyday essentials, professional care or a little guidance, we are here to help.'
                    ))) ?>

                </p>

            </div>

            <div class="about-final-cta__actions">

                <a
                    href="<?= e(url('appointments')) ?>"
                    class="btn btn-primary"
                >
                    Book an Appointment ↗
                </a>

                <a
                    href="<?= e(url('contact')) ?>"
                    class="btn btn-outline"
                >
                    Contact Us
                </a>

            </div>

        </div>

    </section>

</main>
