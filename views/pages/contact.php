<?php

// ==============================================
// CONTACT & ASK OUR TEAM
// Phase 5F.9
// ==============================================

$source = $source ?? 'contact';
$subjects = $subjects ?? [];
$customer = $customer ?? null;
$canSubmit = $canSubmit ?? false;
$isLoggedIn = $isLoggedIn ?? false;
$contactInformation = $contactInformation ?? [];
$socialLinks = $socialLinks ?? [];
$teamMembers = $teamMembers ?? [];

$submitRoute = $submitRoute ?? 'submit_contact';
$faqRoute = $faqRoute ?? 'faq';
$helpCentreRoute = $helpCentreRoute ?? 'help_centre';

$teamMode = $source === 'ask_our_team';
$supportMode = $source === 'help_centre';

$banner = asset('images/information/contact-banner.jpg');
$supportImage = asset('images/information/contact-support.jpg');
$placeholder = asset('images/placeholders/product-placeholder.svg');

// ==============================================
// CONTACT INFORMATION
// ==============================================

$email = trim((string) ($contactInformation['email'] ?? ''));
$phone = trim((string) ($contactInformation['phone'] ?? ''));
$whatsapp = trim((string) ($contactInformation['whatsapp'] ?? ''));
$address = trim((string) ($contactInformation['address'] ?? ''));
$hours = trim((string) ($contactInformation['hours'] ?? ''));

$validEmail = filter_var($email, FILTER_VALIDATE_EMAIL);

$phoneNumber = preg_replace('/[\s().-]+/', '', $phone);

$validPhone = preg_match(
    '/^\+?[0-9]{9,15}$/D',
    $phoneNumber
);

$whatsappNumber = preg_replace(
    '/[\s().-]+/',
    '',
    $whatsapp
);

$whatsappNumber = ltrim($whatsappNumber, '+');

$validWhatsapp = preg_match(
    '/^[1-9][0-9]{8,14}$/D',
    $whatsappNumber
);

$whatsappUrl = $validWhatsapp
    ? 'https://wa.me/' . $whatsappNumber
    : null;

// ==============================================
// SAFE EXTERNAL URL HELPERS
// ==============================================

$safeExternalUrl = static function ($value) {

    if (!is_string($value)) {
        return null;
    }

    $value = trim($value);

    if (!filter_var($value, FILTER_VALIDATE_URL)) {
        return null;
    }

    $parts = parse_url($value);

    if (
        strtolower($parts['scheme'] ?? '') !== 'https' ||
        empty($parts['host']) ||
        isset($parts['user']) ||
        isset($parts['pass'])
    ) {
        return null;
    }

    return $value;
};

$mapEmbedUrl = $safeExternalUrl(
    $contactInformation['map_embed_url'] ?? ''
);

if ($mapEmbedUrl !== null) {

    $mapParts = parse_url($mapEmbedUrl);

    $mapHost = strtolower(
        $mapParts['host'] ?? ''
    );

    $mapPath = $mapParts['path'] ?? '';

    if (
        !in_array(
            $mapHost,
            ['www.google.com', 'maps.google.com'],
            true
        ) ||
        strpos($mapPath, '/maps/embed') !== 0
    ) {
        $mapEmbedUrl = null;
    }
}

$mapDirectionsUrl = $safeExternalUrl(
    $contactInformation['map_directions_url'] ?? ''
);

$validSocialLinks = [];

foreach ([
    'instagram' => 'Instagram',
    'facebook' => 'Facebook',
    'tiktok' => 'TikTok'
] as $platform => $label) {

    $socialUrl = $safeExternalUrl(
        $socialLinks[$platform] ?? ''
    );

    if ($socialUrl !== null) {
        $validSocialLinks[$platform] = [
            'label' => $label,
            'url' => $socialUrl
        ];
    }
}

// ==============================================
// SAFE LOCAL MEDIA
// ==============================================

$mediaUrl = static function ($path) use ($placeholder) {

    if (!is_string($path) || trim($path) === '') {
        return $placeholder;
    }

    $path = ltrim(trim($path), '/');

    if (
        strpos($path, '..') !== false ||
        !preg_match(
            '#^[a-zA-Z0-9_./ -]+$#D',
            $path
        )
    ) {
        return $placeholder;
    }

    if (
        strpos($path, 'assets/') === 0 ||
        strpos($path, 'uploads/') === 0
    ) {
        return BASE_URL . '/' . $path;
    }

    if (strpos($path, 'images/') === 0) {
        return asset($path);
    }

    return $placeholder;
};

// ==============================================
// DYNAMIC PAGE CONTENT
// ==============================================

$heroEyebrow = $teamMode
    ? 'REAL PEOPLE. THOUGHTFUL GUIDANCE.'
    : 'WE WOULD LOVE TO HEAR FROM YOU';

$heroTitle = $teamMode
    ? 'Good questions.'
    : 'Let’s start';

$heroAccent = $teamMode
    ? 'Better answers.'
    : 'a conversation.';

$heroDescription = $teamMode
    ? 'From choosing the right products to understanding your pet’s care needs, our team is here to help you make informed decisions.'
    : 'Have a question, need a little guidance or simply want to say hello? We are here to help you and your favourite companions.';

$formTitle = $teamMode
    ? 'Ask our team.'
    : ($supportMode
        ? 'How can we help?'
        : 'Send us a message.');

$selectedSubject = '';

if (
    isset($_GET['subject']) &&
    is_string($_GET['subject']) &&
    in_array($_GET['subject'], $subjects, true)
) {
    $selectedSubject = $_GET['subject'];
}

// ==============================================
// QUICK SUPPORT OPTIONS
// ==============================================

$supportTopics = [
    [
        'number' => '01',
        'title' => 'Products & shopping',
        'description' =>
            'Need help choosing a product, understanding availability or shopping for your pet?',
        'subject' => 'Product enquiry',
        'route' => 'shop',
        'label' => 'Explore our shop',
        'icon' => 'shopping'
    ],
    [
        'number' => '02',
        'title' => 'Orders & delivery',
        'description' =>
            'Get assistance with your purchases, delivery arrangements and order-related questions.',
        'subject' => 'Order and delivery assistance',
        'route' => 'help_centre',
        'label' => 'Get order assistance',
        'icon' => 'delivery'
    ],
    [
        'number' => '03',
        'title' => 'Services & appointments',
        'description' =>
            'Find out more about our services, appointment requests and available care options.',
        'subject' => 'Appointment assistance',
        'route' => 'services',
        'label' => 'Discover our services',
        'icon' => 'calendar'
    ],
    [
        'number' => '04',
        'title' => 'Training & pet care',
        'description' =>
            'Explore training opportunities and ask questions about everyday care for your companion.',
        'subject' => 'Training and pet care',
        'route' => 'training',
        'label' => 'Explore training',
        'icon' => 'heart'
    ],
    [
        'number' => '05',
        'title' => 'Finding a companion',
        'description' =>
            'Speak to our team about available pets and preparing for a new companion.',
        'subject' => 'Pet enquiry',
        'route' => 'pets',
        'label' => 'Meet our pets',
        'icon' => 'paw'
    ],
    [
        'number' => '06',
        'title' => 'Pharmacy assistance',
        'description' =>
            'Ask about pharmacy products, availability and professional approval requirements.',
        'subject' => 'Pharmacy assistance',
        'route' => 'pharmacy',
        'label' => 'Visit our pharmacy',
        'icon' => 'pharmacy'
    ]
];

$icons = [
    'shopping' =>
        '<path d="M3 3h2l2.5 12h11l3-9H6"/>
         <circle cx="9" cy="20" r="1"/>
         <circle cx="18" cy="20" r="1"/>',

    'delivery' =>
        '<rect x="2" y="5" width="13" height="12" rx="2"/>
         <path d="M15 9h4l3 4v4h-7"/>
         <circle cx="6" cy="18" r="2"/>
         <circle cx="18" cy="18" r="2"/>',

    'calendar' =>
        '<rect x="3" y="5" width="18" height="16" rx="2"/>
         <path d="M16 3v4M8 3v4M3 10h18"/>
         <path d="m9 15 2 2 4-4"/>',

    'heart' =>
        '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7
         10.9 4.6a5.5 5.5 0 0 0-7.8 7.8L12 21
         l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>',

    'paw' =>
        '<ellipse cx="6" cy="8" rx="2.2" ry="3"/>
         <ellipse cx="11" cy="5" rx="2.2" ry="3"/>
         <ellipse cx="16" cy="6" rx="2.2" ry="3"/>
         <ellipse cx="20" cy="11" rx="2" ry="2.7"/>
         <path d="M12 12c-3 0-7 4-7 7 0 2 2 3 4 2
         l3-1 3 1c2 1 4 0 4-2 0-3-4-7-7-7Z"/>',

    'pharmacy' =>
        '<rect x="3" y="5" width="18" height="16" rx="3"/>
         <path d="M8 5V3h8v2M12 10v7M8.5 13.5h7"/>'
];

?>

<main
    class="contact-page"
    data-contact-page
    data-source="<?= e($source) ?>"
    data-submit-route="<?= e($submitRoute) ?>"
>

    <!-- ==========================================
         01. CONTACT HERO
    =========================================== -->

    <section class="contact-hero">

        <img
            class="contact-hero__image"
            src="<?= e($banner) ?>"
            alt=""
            fetchpriority="high"
            data-fallback="<?= e($placeholder) ?>"
        >

        <div
            class="contact-hero__overlay"
            aria-hidden="true"
        ></div>

        <div class="container contact-hero__content">

            <nav
                class="breadcrumbs"
                aria-label="Breadcrumb"
            >
                <a href="<?= e(url('home')) ?>">
                    Home
                </a>

                <span aria-hidden="true">/</span>

                <?php if ($teamMode): ?>

                    <a href="<?= e(url('contact')) ?>">
                        Contact
                    </a>

                    <span aria-hidden="true">/</span>

                    <span aria-current="page">
                        Ask Our Team
                    </span>

                <?php else: ?>

                    <span aria-current="page">
                        Contact Us
                    </span>

                <?php endif; ?>

            </nav>

            <span class="information-eyebrow">
                <?= e($heroEyebrow) ?>
            </span>

            <h1>
                <?= e($heroTitle) ?>
                <em><?= e($heroAccent) ?></em>
            </h1>

            <p><?= e($heroDescription) ?></p>

            <div class="contact-hero__actions">

                <a
                    href="#contact-form-section"
                    class="btn btn-primary"
                >
                    <?= $teamMode
                        ? 'Ask a question'
                        : 'Send us a message' ?>

                    <span aria-hidden="true">→</span>
                </a>

                <a
                    href="#contact-information"
                    class="btn contact-hero__secondary"
                >
                    Find our contact details
                </a>

            </div>

        </div>

    </section>


    <!-- ==========================================
         02. CONTACT MODE NAVIGATION
    =========================================== -->

    <div class="container contact-navigation">

        <nav
            class="contact-tabs"
            aria-label="Contact options"
        >

            <a
                href="<?= e(url('contact')) ?>"
                class="contact-tab <?= !$teamMode
                    ? 'is-active'
                    : '' ?>"
                <?= !$teamMode
                    ? 'aria-current="page"'
                    : '' ?>
            >
                Contact Us
            </a>

            <a
                href="<?= e(url('ask_our_team')) ?>"
                class="contact-tab <?= $teamMode
                    ? 'is-active'
                    : '' ?>"
                <?= $teamMode
                    ? 'aria-current="page"'
                    : '' ?>
            >
                Ask Our Team
            </a>

            <a
                href="<?= e(url($helpCentreRoute)) ?>"
                class="contact-tab"
            >
                Help Centre
            </a>

            <a
                href="<?= e(url($faqRoute)) ?>"
                class="contact-tab"
            >
                FAQs
            </a>

        </nav>

    </div>


    <!-- ==========================================
         03. INTRODUCTION
    =========================================== -->

    <section class="container contact-introduction">

        <div class="contact-introduction__content">

            <span class="information-eyebrow">
                HERE FOR YOU
            </span>

            <h2>
                Every little question
                <em>matters to us.</em>
            </h2>

            <p>
                Caring for a pet comes with plenty of
                questions. Whether you are preparing
                for your first companion or looking
                for support with an existing order,
                we want to make finding help simple.
            </p>

        </div>

        <div class="contact-introduction__values">

            <article class="contact-value">

                <span>01</span>

                <div>
                    <h3>Personal support</h3>

                    <p>
                        Connect with real people who
                        can help with your enquiries.
                    </p>
                </div>

            </article>

            <article class="contact-value">

                <span>02</span>

                <div>
                    <h3>Thoughtful guidance</h3>

                    <p>
                        Make informed decisions about
                        products, services and pet care.
                    </p>
                </div>

            </article>

            <article class="contact-value">

                <span>03</span>

                <div>
                    <h3>Simple communication</h3>

                    <p>
                        Choose the available contact
                        method that works best for you.
                    </p>
                </div>

            </article>

        </div>

    </section>


    <!-- ==========================================
         04. CONTACT INFORMATION CARDS
    =========================================== -->

    <section
        class="contact-information-section"
        id="contact-information"
    >

        <div class="container">

            <div class="information-section-heading
                        information-section-heading--centred">

                <span class="information-eyebrow">
                    LET’S CONNECT
                </span>

                <h2>
                    Find us.
                    <em>Reach us.</em>
                </h2>

                <p>
                    Get in touch through our available
                    communication channels.
                </p>

            </div>

            <div class="contact-information-grid">

                <!-- PHONE -->

                <article class="contact-information-card">

                    <span class="contact-information-card__icon">

                        <svg
                            width="28"
                            height="28"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M22 16.9v3a2 2 0 0 1-2.2 2
                            19.8 19.8 0 0 1-8.6-3.1
                            19.5 19.5 0 0 1-6-6
                            19.8 19.8 0 0 1-3.1-8.7
                            A2 2 0 0 1 4.1 2h3
                            a2 2 0 0 1 2 1.7
                            c.1 1 .4 2 .7 2.9
                            a2 2 0 0 1-.5 2.1L8 10
                            a16 16 0 0 0 6 6l1.3-1.3
                            a2 2 0 0 1 2.1-.5
                            c.9.3 1.9.6 2.9.7
                            a2 2 0 0 1 1.7 2Z"/>
                        </svg>

                    </span>

                    <span class="contact-information-card__label">
                        GIVE US A CALL
                    </span>

                    <h3>Phone</h3>

                    <?php if ($validPhone): ?>

                        <a
                            class="contact-information-card__value"
                            href="tel:<?= e($phoneNumber) ?>"
                        >
                            <?= e($phone) ?>
                        </a>

                    <?php else: ?>

                        <p class="contact-information-card__value">
                            Phone details coming soon.
                        </p>

                    <?php endif; ?>

                    <p>
                        Speak directly with our team
                        during available business hours.
                    </p>

                </article>


                <!-- EMAIL -->

                <article class="contact-information-card">

                    <span class="contact-information-card__icon">

                        <svg
                            width="28"
                            height="28"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <rect
                                x="2"
                                y="4"
                                width="20"
                                height="16"
                                rx="3"
                            />
                            <path d="m2 7 10 7 10-7"/>
                        </svg>

                    </span>

                    <span class="contact-information-card__label">
                        DROP US A LINE
                    </span>

                    <h3>Email</h3>

                    <?php if ($validEmail): ?>

                        <a
                            class="contact-information-card__value"
                            href="mailto:<?= e($email) ?>"
                        >
                            <?= e($email) ?>
                        </a>

                    <?php else: ?>

                        <p class="contact-information-card__value">
                            Use our enquiry form.
                        </p>

                    <?php endif; ?>

                    <p>
                        Send your questions, feedback
                        and general enquiries.
                    </p>

                </article>


                <!-- WHATSAPP -->

                <article class="contact-information-card">

                    <span class="contact-information-card__icon">

                        <svg
                            width="28"
                            height="28"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M21 11.5a9 9 0 0 1-9 9
                            9.4 9.4 0 0 1-4-.9L3 21l1.4-5
                            a9 9 0 1 1 16.6-4.5Z"/>
                            <path d="M8 11h8M8 14h5"/>
                        </svg>

                    </span>

                    <span class="contact-information-card__label">
                        START A CHAT
                    </span>

                    <h3>WhatsApp</h3>

                    <?php if ($whatsappUrl): ?>

                        <a
                            class="contact-information-card__value"
                            href="<?= e($whatsappUrl) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Chat with our team ↗
                        </a>

                    <?php else: ?>

                        <p class="contact-information-card__value">
                            Currently unavailable.
                        </p>

                    <?php endif; ?>

                    <p>
                        Connect with us through
                        WhatsApp when available.
                    </p>

                </article>


                <!-- ADDRESS -->

                <article class="contact-information-card">

                    <span class="contact-information-card__icon">

                        <svg
                            width="28"
                            height="28"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M20 10c0 6-8 12-8 12
                            S4 16 4 10a8 8 0 1 1 16 0Z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>

                    </span>

                    <span class="contact-information-card__label">
                        COME FIND US
                    </span>

                    <h3>Our location</h3>

                    <p class="contact-information-card__value">

                        <?= $address !== ''
                            ? nl2br(e($address))
                            : 'Location details coming soon.' ?>

                    </p>

                    <?php if ($mapDirectionsUrl): ?>

                        <a
                            href="<?= e($mapDirectionsUrl) ?>"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="information-text-link"
                        >
                            Get directions ↗
                        </a>

                    <?php endif; ?>

                </article>

            </div>

        </div>

    </section>


    <!-- ==========================================
         05. CONTACT FORM
    =========================================== -->

    <section
        class="container contact-form-section"
        id="contact-form-section"
    >

        <div class="contact-form-layout">

            <div class="contact-form-card">

                <span class="information-eyebrow">
                    <?= $teamMode
                        ? 'ASK OUR TEAM'
                        : 'WE ARE LISTENING' ?>
                </span>

                <h2><?= e($formTitle) ?></h2>

                <p class="contact-form-description">
                    Tell us a little about what you need.
                    Include enough information for our
                    team to understand your enquiry.
                </p>

                <?php if (!$canSubmit): ?>

                    <div class="contact-form-notice">

                        <strong>
                            Customer account required
                        </strong>

                        <p>
                            Please use a customer account
                            or visit this page as a guest
                            to submit an enquiry.
                        </p>

                        <?php if ($isLoggedIn): ?>

                            <a
                                href="<?= e(url('admin')) ?>"
                                class="btn btn-outline"
                            >
                                Return to staff dashboard
                            </a>

                        <?php else: ?>

                            <a
                                href="<?= e(url('login')) ?>"
                                class="btn btn-outline"
                            >
                                Sign in
                            </a>

                        <?php endif; ?>

                    </div>

                <?php else: ?>

                    <?php if ($customer): ?>

                        <div class="contact-account-notice">

                            <span
                                class="contact-account-notice__icon"
                                aria-hidden="true"
                            >
                                ✓
                            </span>

                            <div>

                                <strong>
                                    Sending as
                                    <?= e($customer['name'] ?? '') ?>
                                </strong>

                                <p>
                                    Your account name and
                                    email will be used for
                                    this enquiry.
                                </p>

                            </div>

                        </div>

                    <?php else: ?>

                        <div class="contact-guest-notice">

                            <p>
                                You do not need an account
                                to contact us. Already a
                                customer?

                                <a href="<?= e(url('login')) ?>">
                                    Sign in
                                </a>

                            </p>

                        </div>

                    <?php endif; ?>

                    <form
                        class="contact-form"
                        method="POST"
                        action="<?= e(url($submitRoute)) ?>"
                        data-contact-form
                    >

                        <?= Security::csrfField() ?>

                        <input
                            type="hidden"
                            name="source"
                            value="<?= e($source) ?>"
                        >

                        <div class="contact-form-fields">

                            <!-- FULL NAME -->

                            <div class="contact-form-field">

                                <label for="contact-full-name">
                                    Full name
                                    <span aria-hidden="true">*</span>
                                </label>

                                <input
                                    type="text"
                                    id="contact-full-name"
                                    name="full_name"
                                    value="<?= e($customer['name'] ?? '') ?>"
                                    placeholder="Your full name"
                                    autocomplete="name"
                                    minlength="2"
                                    maxlength="150"
                                    required
                                    <?= $customer ? 'readonly' : '' ?>
                                    data-contact-field="full_name"
                                    aria-describedby="contact-name-error"
                                >

                                <small
                                    class="contact-field-error"
                                    id="contact-name-error"
                                    data-contact-error="full_name"
                                    hidden
                                ></small>

                            </div>


                            <!-- EMAIL -->

                            <div class="contact-form-field">

                                <label for="contact-email">
                                    Email address
                                    <span aria-hidden="true">*</span>
                                </label>

                                <input
                                    type="email"
                                    id="contact-email"
                                    name="email"
                                    value="<?= e($customer['email'] ?? '') ?>"
                                    placeholder="you@example.com"
                                    autocomplete="email"
                                    maxlength="255"
                                    required
                                    <?= $customer ? 'readonly' : '' ?>
                                    data-contact-field="email"
                                    aria-describedby="contact-email-error"
                                >

                                <small
                                    class="contact-field-error"
                                    id="contact-email-error"
                                    data-contact-error="email"
                                    hidden
                                ></small>

                            </div>


                            <!-- PHONE -->

                            <div class="contact-form-field
                                        contact-form-field--full">

                                <label for="contact-phone">
                                    Phone number
                                    <small>(optional)</small>
                                </label>

                                <input
                                    type="tel"
                                    id="contact-phone"
                                    name="phone"
                                    value="<?= e($customer['phone'] ?? '') ?>"
                                    placeholder="+233XXXXXXXXX"
                                    autocomplete="tel"
                                    maxlength="25"
                                    data-contact-field="phone"
                                    aria-describedby="contact-phone-hint contact-phone-error"
                                >

                                <small
                                    id="contact-phone-hint"
                                    class="contact-field-hint"
                                >
                                    Include your country
                                    code where appropriate.
                                </small>

                                <small
                                    class="contact-field-error"
                                    id="contact-phone-error"
                                    data-contact-error="phone"
                                    hidden
                                ></small>

                            </div>


                            <!-- SUBJECT -->

                            <div class="contact-form-field
                                        contact-form-field--full">

                                <label for="contact-subject">
                                    What can we help you with?
                                    <span aria-hidden="true">*</span>
                                </label>

                                <select
                                    id="contact-subject"
                                    name="subject"
                                    required
                                    data-contact-field="subject"
                                    aria-describedby="contact-subject-error"
                                >

                                    <option value="">
                                        Select an enquiry subject
                                    </option>

                                    <?php foreach ($subjects as $subject): ?>

                                        <?php if (!is_string($subject)) continue; ?>

                                        <option
                                            value="<?= e($subject) ?>"
                                            <?= $selectedSubject === $subject
                                                ? 'selected'
                                                : '' ?>
                                        >
                                            <?= e($subject) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <small
                                    class="contact-field-error"
                                    id="contact-subject-error"
                                    data-contact-error="subject"
                                    hidden
                                ></small>

                            </div>


                            <!-- MESSAGE -->

                            <div class="contact-form-field
                                        contact-form-field--full">

                                <label for="contact-message">
                                    Your message
                                    <span aria-hidden="true">*</span>
                                </label>

                                <textarea
                                    id="contact-message"
                                    name="message"
                                    rows="7"
                                    minlength="10"
                                    maxlength="3000"
                                    placeholder="Tell us how we can help..."
                                    required
                                    data-contact-field="message"
                                    data-contact-message
                                    aria-describedby="contact-message-count contact-message-error"
                                ></textarea>

                                <div class="contact-message-meta">

                                    <small class="contact-field-hint">
                                        Minimum 10 characters.
                                    </small>

                                    <small
                                        class="contact-character-count"
                                        id="contact-message-count"
                                        data-contact-character-count
                                    >
                                        0 / 3000
                                    </small>

                                </div>

                                <small
                                    class="contact-field-error"
                                    id="contact-message-error"
                                    data-contact-error="message"
                                    hidden
                                ></small>

                            </div>

                        </div>


                        <!-- PRIVACY NOTICE -->

                        <div class="contact-privacy-notice">

                            <svg
                                width="20"
                                height="20"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <rect
                                    x="4"
                                    y="10"
                                    width="16"
                                    height="11"
                                    rx="2"
                                />
                                <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                            </svg>

                            <p>
                                Your contact information
                                will be used to manage and
                                respond to your enquiry.
                                Please do not include
                                passwords, payment card
                                details or other sensitive
                                information.
                            </p>

                        </div>


                        <!-- SUBMISSION FEEDBACK -->

                        <div
                            class="contact-form-feedback"
                            data-contact-feedback
                            role="status"
                            aria-live="polite"
                            tabindex="-1"
                            hidden
                        ></div>


                        <!-- SUBMIT BUTTON -->

                        <button
                            type="submit"
                            class="btn btn-primary contact-submit"
                            data-contact-submit
                            disabled
                        >

                            <span data-contact-submit-label>

                                <?= $teamMode
                                    ? 'Send my question'
                                    : 'Send my message' ?>

                            </span>

                            <span aria-hidden="true">→</span>

                        </button>

                        <noscript>
                            <p class="contact-field-hint">
                                Please enable JavaScript
                                to submit your enquiry.
                            </p>
                        </noscript>

                    </form>

                <?php endif; ?>

            </div>


            <!-- ==================================
                 FORM SIDEBAR
            =================================== -->

            <aside class="contact-form-sidebar">

                <article class="contact-sidebar-card
                                contact-sidebar-card--image">

                    <img
                        src="<?= e($supportImage) ?>"
                        alt="Personal support for pet owners"
                        loading="lazy"
                        data-fallback="<?= e($placeholder) ?>"
                    >

                    <div class="contact-sidebar-image-caption">

                        <span aria-hidden="true">♡</span>

                        <div>

                            <strong>
                                Here for every little thing.
                            </strong>

                            <small>
                                Care beyond the ordinary.
                            </small>

                        </div>

                    </div>

                </article>


                <!-- BUSINESS HOURS -->

                <article class="contact-sidebar-card
                                contact-sidebar-card--cream">

                    <span class="information-eyebrow">
                        OUR AVAILABILITY
                    </span>

                    <h3>Business hours</h3>

                    <?php if ($hours !== ''): ?>

                        <div class="contact-business-hours">
                            <?= nl2br(e($hours)) ?>
                        </div>

                    <?php else: ?>

                        <p>
                            Business hours will be
                            published once confirmed.
                        </p>

                    <?php endif; ?>

                    <div class="contact-hours-note">

                        <span aria-hidden="true">i</span>

                        <p>
                            You can submit an online
                            enquiry at any time.
                            Responses are subject to
                            team availability.
                        </p>

                    </div>

                </article>


                <!-- WHAT HAPPENS NEXT -->

                <article class="contact-sidebar-card">

                    <span class="information-eyebrow">
                        AFTER YOU REACH OUT
                    </span>

                    <h3>What happens next?</h3>

                    <div class="contact-response-steps">

                        <div class="contact-response-step">

                            <span>01</span>

                            <div>
                                <strong>Message received</strong>

                                <p>
                                    Your enquiry is saved
                                    in our support system.
                                </p>
                            </div>

                        </div>

                        <div class="contact-response-step">

                            <span>02</span>

                            <div>
                                <strong>Team review</strong>

                                <p>
                                    Our support team
                                    reviews your enquiry.
                                </p>
                            </div>

                        </div>

                        <div class="contact-response-step">

                            <span>03</span>

                            <div>
                                <strong>Personal assistance</strong>

                                <p>
                                    Our team can respond
                                    using the contact
                                    information provided.
                                </p>
                            </div>

                        </div>

                    </div>

                </article>


                <!-- SELF-SERVICE SUPPORT -->

                <article class="contact-sidebar-card
                                contact-sidebar-card--dark">

                    <span class="information-eyebrow">
                        LOOKING FOR A QUICK ANSWER?
                    </span>

                    <h3>Help is closer than you think.</h3>

                    <p>
                        Explore frequently asked questions
                        and our customer support resources.
                    </p>

                    <a
                        href="<?= e(url($faqRoute)) ?>"
                        class="btn btn-outline"
                    >
                        Browse FAQs
                    </a>

                    <a
                        href="<?= e(url($helpCentreRoute)) ?>"
                        class="contact-sidebar-link"
                    >
                        Visit Help Centre
                        <span aria-hidden="true">→</span>
                    </a>

                </article>

            </aside>

        </div>

    </section>


    <!-- ==========================================
         06. QUICK SUPPORT TOPICS
    =========================================== -->

    <section class="contact-topics-section">

        <div class="container">

            <div class="information-section-heading
                        information-section-heading--centred">

                <span class="information-eyebrow">
                    FIND THE RIGHT SUPPORT
                </span>

                <h2>
                    How can we
                    <em>help you today?</em>
                </h2>

                <p>
                    Explore our support topics or select
                    an enquiry category to get started.
                </p>

            </div>

            <div class="contact-topics-grid">

                <?php foreach ($supportTopics as $topic): ?>

                    <article class="contact-topic-card">

                        <div class="contact-topic-card__top">

                            <span class="contact-topic-card__icon">

                                <svg
                                    width="28"
                                    height="28"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <?= $icons[$topic['icon']] ?>
                                </svg>

                            </span>

                            <span class="contact-topic-card__number">
                                <?= e($topic['number']) ?>
                            </span>

                        </div>

                        <h3><?= e($topic['title']) ?></h3>

                        <p><?= e($topic['description']) ?></p>

                        <div class="contact-topic-card__actions">

                            <a
                                href="<?= e(
                                    url('contact', [
                                        'source' => $source,
                                        'subject' => $topic['subject']
                                    ]) . '#contact-form-section'
                                ) ?>"
                                class="contact-topic-enquiry"
                                data-contact-topic="<?= e($topic['subject']) ?>"
                            >
                                Ask a question
                                <span aria-hidden="true">→</span>
                            </a>

                            <a
                                href="<?= e(url($topic['route'])) ?>"
                                class="information-text-link"
                            >
                                <?= e($topic['label']) ?>
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        </div>

    </section>


    <!-- ==========================================
         07. MEET THE TEAM
    =========================================== -->

    <?php if (!empty($teamMembers)): ?>

        <section class="container contact-team-section">

            <div class="information-section-heading">

                <div>

                    <span class="information-eyebrow">
                        THE PEOPLE BEHIND THE CARE
                    </span>

                    <h2>
                        Real people.
                        <em>Real care.</em>
                    </h2>

                    <p>
                        Meet some of the people behind
                        your experience with
                        <?= e(APP_NAME) ?>.
                    </p>

                </div>

                <a
                    href="<?= e(url('about')) ?>"
                    class="btn btn-outline"
                >
                    More about us
                </a>

            </div>

            <div class="contact-team-grid">

                <?php foreach (
                    array_slice($teamMembers, 0, 4)
                    as $member
                ): ?>

                    <?php

                    $memberName =
                        $member['name']
                        ?? $member['full_name']
                        ?? 'Team member';

                    $memberRole =
                        $member['position']
                        ?? $member['role']
                        ?? 'Our team';

                    $memberImage = $mediaUrl(
                        $member['image']
                        ?? $member['photo']
                        ?? $member['image_path']
                        ?? ''
                    );

                    ?>

                    <article class="contact-team-card">

                        <div class="contact-team-card__image">

                            <img
                                src="<?= e($memberImage) ?>"
                                alt="<?= e($memberName) ?>"
                                loading="lazy"
                                data-fallback="<?= e($placeholder) ?>"
                            >

                        </div>

                        <div class="contact-team-card__body">

                            <h3><?= e($memberName) ?></h3>

                            <p><?= e($memberRole) ?></p>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>


    <!-- ==========================================
         08. LOCATION & DIRECTIONS
    =========================================== -->

    <?php if (
        $address !== '' ||
        $mapEmbedUrl !== null ||
        $mapDirectionsUrl !== null
    ): ?>

        <section class="contact-location-section">

            <div class="container contact-location-layout">

                <div class="contact-location-content">

                    <span class="information-eyebrow">
                        FIND OUR LOCATION
                    </span>

                    <h2>
                        A little closer
                        <em>to home.</em>
                    </h2>

                    <p>
                        Find our business location and
                        available visiting information.
                    </p>

                    <?php if ($address !== ''): ?>

                        <div class="contact-location-address">

                            <strong>Our address</strong>

                            <address>
                                <?= nl2br(e($address)) ?>
                            </address>

                        </div>

                    <?php endif; ?>

                    <?php if ($hours !== ''): ?>

                        <div class="contact-location-hours">

                            <strong>Business hours</strong>

                            <p><?= nl2br(e($hours)) ?></p>

                        </div>

                    <?php endif; ?>

                    <?php if ($mapDirectionsUrl): ?>

                        <a
                            href="<?= e($mapDirectionsUrl) ?>"
                            class="btn btn-primary"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Get directions
                            <span aria-hidden="true">↗</span>
                        </a>

                    <?php endif; ?>

                </div>

                <div class="contact-location-map">

                    <?php if ($mapEmbedUrl): ?>

                        <iframe
                            src="<?= e($mapEmbedUrl) ?>"
                            title="<?= e(APP_NAME) ?> business location"
                            width="600"
                            height="450"
                            style="border:0"
                            loading="lazy"
                            referrerpolicy="no-referrer"
                            allowfullscreen
                        ></iframe>

                    <?php else: ?>

                        <div class="contact-map-placeholder">

                            <svg
                                width="52"
                                height="52"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.2"
                                aria-hidden="true"
                            >
                                <path d="M20 10c0 6-8 12-8 12
                                S4 16 4 10a8 8 0 1 1 16 0Z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>

                            <h3>Find our business</h3>

                            <?php if ($address !== ''): ?>

                                <p><?= nl2br(e($address)) ?></p>

                            <?php endif; ?>

                            <?php if ($mapDirectionsUrl): ?>

                                <a
                                    href="<?= e($mapDirectionsUrl) ?>"
                                    class="btn btn-outline"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    Open directions
                                </a>

                            <?php endif; ?>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- ==========================================
         09. SOCIAL MEDIA
    =========================================== -->

    <?php if (!empty($validSocialLinks)): ?>

        <section class="container contact-social-section">

            <div class="contact-social-layout">

                <div>

                    <span class="information-eyebrow">
                        STAY CONNECTED
                    </span>

                    <h2>
                        A little more
                        <em>of us.</em>
                    </h2>

                    <p>
                        Follow our journey, discover
                        pet-care inspiration and stay
                        connected with our community.
                    </p>

                </div>

                <div class="contact-social-links">

                    <?php foreach (
                        $validSocialLinks as $platform => $social
                    ): ?>

                        <a
                            href="<?= e($social['url']) ?>"
                            class="contact-social-link"
                            target="_blank"
                            rel="noopener noreferrer"
                        >

                            <span class="contact-social-link__icon">

                                <?php if ($platform === 'instagram'): ?>

                                    <svg
                                        width="24"
                                        height="24"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.6"
                                        aria-hidden="true"
                                    >
                                        <rect
                                            x="3"
                                            y="3"
                                            width="18"
                                            height="18"
                                            rx="5"
                                        />
                                        <circle
                                            cx="12"
                                            cy="12"
                                            r="4"
                                        />
                                        <circle
                                            cx="17.5"
                                            cy="6.5"
                                            r="0.8"
                                            fill="currentColor"
                                        />
                                    </svg>

                                <?php elseif ($platform === 'facebook'): ?>

                                    <svg
                                        width="24"
                                        height="24"
                                        viewBox="0 0 24 24"
                                        fill="currentColor"
                                        aria-hidden="true"
                                    >
                                        <path d="M14 21v-8h3l.5-4H14V7
                                        c0-1 .3-2 2-2h2V2
                                        h-3c-3 0-5 2-5 5v2H7v4h3v8Z"/>
                                    </svg>

                                <?php else: ?>

                                    <svg
                                        width="24"
                                        height="24"
                                        viewBox="0 0 24 24"
                                        fill="currentColor"
                                        aria-hidden="true"
                                    >
                                        <path d="M14 3h3c.3 2.6 1.7 4
                                        4 4.5v3a9 9 0 0 1-4-1.2V16
                                        a6 6 0 1 1-6-6h1v3h-1
                                        a3 3 0 1 0 3 3Z"/>
                                    </svg>

                                <?php endif; ?>

                            </span>

                            <strong>
                                <?= e($social['label']) ?>
                            </strong>

                            <span aria-hidden="true">↗</span>

                        </a>

                    <?php endforeach; ?>

                </div>

            </div>

        </section>

    <?php endif; ?>


    <!-- ==========================================
         10. VETERINARY CARE NOTICE
    =========================================== -->

    <section class="container contact-care-section">

        <div class="contact-care-notice">

            <span
                class="contact-care-notice__icon"
                aria-hidden="true"
            >
                !
            </span>

            <div>

                <h3>
                    Does your pet need urgent medical care?
                </h3>

                <p>
                    Our online enquiry form is not an
                    emergency veterinary service.
                    If your pet is seriously unwell,
                    injured or experiencing an emergency,
                    contact a qualified veterinarian
                    or emergency veterinary facility
                    immediately.
                </p>

            </div>

        </div>

    </section>


    <!-- ==========================================
         11. FINAL CALL TO ACTION
    =========================================== -->

    <section class="container contact-final-section">

        <div class="contact-final-cta">

            <div>

                <span class="information-eyebrow">
                    ALWAYS A LITTLE MORE CARE
                </span>

                <h2>
                    Better together,
                    one conversation at a time.
                </h2>

                <p>
                    From everyday essentials to life's
                    special moments with your pet,
                    we are here to help you find
                    the support you need.
                </p>

            </div>

            <div class="contact-final-cta__actions">

                <a
                    href="#contact-form-section"
                    class="btn btn-primary"
                >
                    Get in touch
                </a>

                <a
                    href="<?= e(url($helpCentreRoute)) ?>"
                    class="btn btn-outline"
                >
                    Explore Help Centre
                </a>

            </div>

        </div>

    </section>

</main>
