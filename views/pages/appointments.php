
<?php

// =============================================
// brandenpets
// APPOINTMENT BOOKING PAGE
// =============================================

$services = $services ?? [];
$pets = $pets ?? [];
$availability = $availability ?? [];

$selectedService = $selectedService ?? null;

$selectedServiceId = (int) (
    $selectedServiceId ?? $selectedService['id'] ?? 0
);

$isCustomer = Auth::isCustomer();

$today = date('Y-m-d');

$placeholder = asset(
    'images/placeholders/product-placeholder.svg'
);

$banner = asset(
    'images/services/appointment-banner.jpg'
);


// =============================================
// DISPLAY HELPERS
// =============================================

$formatPrice = static function ($service) {

    $price = $service['price'] ?? null;

    return match ($service['price_type'] ?? '') {

        'free' => 'Free',

        'fixed' => $price !== null
            ? 'GH₵ ' . number_format((float) $price, 2)
            : 'Contact us',

        'starting_from' => $price !== null
            ? 'From GH₵ ' . number_format((float) $price, 2)
            : 'Contact us',

        default => 'Price to be confirmed'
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


// Ensure the selected service is included in the list.

if ($selectedService && $selectedServiceId > 0) {

    $serviceIds = array_map(
        static fn($item) => (int) $item['id'],
        $services
    );

    if (!in_array($selectedServiceId, $serviceIds, true)) {
        array_unshift($services, $selectedService);
    }
}

$selectedImage = $mediaUrl(
    $selectedService['image'] ?? null
) ?? $placeholder;

$selectedPrice = $selectedService
    ? $formatPrice($selectedService)
    : 'Select a service';

$selectedDuration = $selectedService
    ? $formatDuration(
        $selectedService['duration_minutes'] ?? 0
    )
    : '—';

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

$canBook = $isCustomer && !empty($services);

?>

<main
    class="appointment-page"
    data-appointment-page
    data-availability-route="<?= e(
        $availabilityRoute ?? 'service_availability'
    ) ?>"
    data-history-url="<?= e(url(
        $historyRoute ?? 'account_appointments'
    )) ?>"
    data-today="<?= e($today) ?>"
    data-placeholder="<?= e($placeholder) ?>"
>

    <!-- =====================================
         01. APPOINTMENT HERO
    ====================================== -->

    <section class="appointment-hero">

        <img
            class="appointment-hero__image"
            src="<?= e($banner) ?>"
            alt="Professional and compassionate pet care"
            loading="eager"
        >

        <div class="appointment-hero__overlay"></div>

        <div class="container appointment-hero__content">

            <nav
                class="breadcrumbs"
                aria-label="Breadcrumb"
            >

                <a href="<?= e(url('home')) ?>">
                    Home
                </a>

                <span aria-hidden="true">/</span>

                <a href="<?= e(url('services')) ?>">
                    Services
                </a>

                <span aria-hidden="true">/</span>

                <span aria-current="page">
                    Book Appointment
                </span>

            </nav>

            <span class="care-eyebrow">
                Thoughtful care starts here
            </span>

            <h1>
                A little care.<br>
                A lot of love.
            </h1>

            <p>
                Schedule personalised care for your
                companion at a time that works for you.
            </p>

            <a
                href="#appointment-booking"
                class="btn btn-primary"
            >
                Plan Your Visit
                <span aria-hidden="true">↗</span>
            </a>

        </div>

    </section>


    <!-- =====================================
         02. INTRODUCTION
    ====================================== -->

    <section class="container appointment-introduction">

        <div>

            <span class="care-eyebrow">
                Let's take care of them
            </span>

            <h2>Book your appointment.</h2>

            <p>
                Choose a service, tell us about your pet
                and select your preferred schedule.
                Our team will take care of the rest.
            </p>

        </div>

        <a
            class="btn btn-outline"
            href="<?= e(url('account_appointments')) ?>"
        >
            My Appointments
            <span aria-hidden="true">↗</span>
        </a>

    </section>


    <!-- =====================================
         03. BOOKING PROGRESS
    ====================================== -->

    <div class="container appointment-progress">

        <div
            class="appointment-progress__step is-active"
            data-booking-step="1"
        >

            <span>01</span>

            <div>

                <strong>Choose Service</strong>

                <small>Find the right care</small>

            </div>

        </div>

        <div class="appointment-progress__line"></div>

        <div
            class="appointment-progress__step"
            data-booking-step="2"
        >

            <span>02</span>

            <div>

                <strong>Schedule Visit</strong>

                <small>Choose your preferred time</small>

            </div>

        </div>

        <div class="appointment-progress__line"></div>

        <div
            class="appointment-progress__step"
            data-booking-step="3"
        >

            <span>03</span>

            <div>

                <strong>Submit Request</strong>

                <small>Await confirmation</small>

            </div>

        </div>

    </div>


    <!-- =====================================
         04. BOOKING CONTENT
    ====================================== -->

    <section
        class="container appointment-booking"
        id="appointment-booking"
    >

        <?php if (!$isCustomer): ?>

            <div class="appointment-empty">

                <span aria-hidden="true">♡</span>

                <h2>A customer account is required</h2>

                <p>
                    Please use a customer account to
                    request an appointment.
                </p>

                <a
                    class="btn btn-primary"
                    href="<?= e(url('services')) ?>"
                >
                    Explore Our Services
                </a>

            </div>

        <?php elseif (empty($services)): ?>

            <div class="appointment-empty">

                <span aria-hidden="true">♡</span>

                <h2>No services available at the moment</h2>

                <p>
                    Please contact our team for assistance
                    with your pet-care requirements.
                </p>

                <a
                    class="btn btn-primary"
                    href="<?= e(url('contact')) ?>"
                >
                    Contact Our Team
                </a>

            </div>

        <?php else: ?>

            <form
                class="appointment-form"
                action="<?= e(url(
                    $bookingRoute ?? 'book_appointment'
                )) ?>"
                method="POST"
                data-appointment-form
            >

                <?= Security::csrfField() ?>

                <input
                    type="hidden"
                    name="availability_id"
                    value=""
                    data-appointment-availability-id
                >

                <div class="appointment-layout">

                    <div class="appointment-main">


                        <!-- =========================
                             05. SERVICE SELECTION
                        ========================== -->

                        <article class="appointment-card">

                            <div class="appointment-card__heading">

                                <span class="appointment-step-number">
                                    01
                                </span>

                                <div>

                                    <h2>Choose your service</h2>

                                    <p>
                                        What can we help your
                                        companion with?
                                    </p>

                                </div>

                            </div>

                            <div class="care-form-field">

                                <label for="appointment-service">
                                    Select a service *
                                </label>

                                <select
                                    name="service_id"
                                    id="appointment-service"
                                    data-appointment-service
                                    required
                                >

                                    <option value="">
                                        Choose a service
                                    </option>

                                    <?php foreach (
                                        $services as $item
                                    ): ?>

                                        <?php

                                        $itemId = (int) $item['id'];

                                        $itemImage = $mediaUrl(
                                            $item['image'] ?? null
                                        ) ?? $placeholder;

                                        ?>

                                        <option
                                            value="<?= $itemId ?>"

                                            data-name="<?= e(
                                                $item['name']
                                            ) ?>"

                                            data-price="<?= e(
                                                $formatPrice($item)
                                            ) ?>"

                                            data-price-type="<?= e(
                                                $item['price_type'] ?? ''
                                            ) ?>"

                                            data-duration="<?= e(
                                                $formatDuration(
                                                    $item['duration_minutes'] ?? 0
                                                )
                                            ) ?>"

                                            data-category="<?= e(
                                                $item['category'] ?? ''
                                            ) ?>"

                                            data-image="<?= e(
                                                $itemImage
                                            ) ?>"

                                            data-description="<?= e(
                                                $item['short_description'] ?? ''
                                            ) ?>"

                                            data-details-url="<?= e(
                                                url(
                                                    'service_details',
                                                    [
                                                        'slug' => $item['slug']
                                                    ]
                                                )
                                            ) ?>"

                                            <?= $itemId === $selectedServiceId
                                                ? 'selected'
                                                : '' ?>
                                        >

                                            <?= e($item['name']) ?>

                                            — <?= e($formatPrice($item)) ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                            </div>


                            <!-- Selected service preview -->

                            <div
                                class="appointment-service-preview"
                                data-appointment-service-preview
                                <?= !$selectedService ? 'hidden' : '' ?>
                            >

                                <img
                                    src="<?= e($selectedImage) ?>"
                                    alt=""
                                    data-appointment-preview-image
                                    data-fallback="<?= e($placeholder) ?>"
                                >

                                <div class="appointment-service-preview__body">

                                    <span
                                        class="care-eyebrow"
                                        data-appointment-preview-category
                                    >
                                        <?= e(
                                            $selectedService['category'] ?? ''
                                        ) ?>
                                    </span>

                                    <h3 data-appointment-preview-name>

                                        <?= e(
                                            $selectedService['name'] ?? ''
                                        ) ?>

                                    </h3>

                                    <p data-appointment-preview-description>

                                        <?= e(
                                            $selectedService['short_description'] ?? ''
                                        ) ?>

                                    </p>

                                    <div class="appointment-service-preview__facts">

                                        <span data-appointment-preview-duration>
                                            <?= e($selectedDuration) ?>
                                        </span>

                                        <strong data-appointment-preview-price>
                                            <?= e($selectedPrice) ?>
                                        </strong>

                                    </div>

                                    <a
                                        class="appointment-text-link"
                                        data-appointment-preview-link
                                        href="<?= e(
                                            $selectedService
                                                ? url(
                                                    'service_details',
                                                    [
                                                        'slug' =>
                                                            $selectedService['slug']
                                                    ]
                                                )
                                                : url('services')
                                        ) ?>"
                                    >
                                        View service details ↗
                                    </a>

                                </div>

                            </div>

                        </article>


                        <!-- =========================
                             06. PET SELECTION
                        ========================== -->

                        <article class="appointment-card">

                            <div class="appointment-card__heading">

                                <span class="appointment-step-number">
                                    02
                                </span>

                                <div>

                                    <h2>Tell us about your pet</h2>

                                    <p>
                                        Select a saved pet profile
                                        for more personalised care.
                                    </p>

                                </div>

                            </div>

                            <div class="care-form-field">

                                <label for="appointment-pet">
                                    Select your pet
                                    <span>(Optional)</span>
                                </label>

                                <select
                                    name="pet_profile_id"
                                    id="appointment-pet"
                                    data-appointment-pet
                                >

                                    <option value="">
                                        No pet selected
                                    </option>

                                    <?php foreach ($pets as $pet): ?>

                                        <option
                                            value="<?= (int) $pet['id'] ?>"
                                            data-name="<?= e(
                                                $pet['name'] ?? 'My pet'
                                            ) ?>"
                                        >

                                            <?= e(
                                                $pet['name'] ?? 'My pet'
                                            ) ?>

                                            <?php if (
                                                !empty($pet['species'])
                                            ): ?>

                                                — <?= e($pet['species']) ?>

                                            <?php endif; ?>

                                            <?php if (
                                                !empty($pet['breed'])
                                            ): ?>

                                                (<?= e($pet['breed']) ?>)

                                            <?php endif; ?>

                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <small>
                                    You can submit a request
                                    without selecting a pet profile.
                                </small>

                            </div>

                            <?php if (empty($pets)): ?>

                                <div class="appointment-pet-notice">

                                    <span aria-hidden="true">♡</span>

                                    <div>

                                        <strong>
                                            No pet profiles yet
                                        </strong>

                                        <p>
                                            Create a profile to help
                                            us understand your pet's
                                            individual needs.
                                        </p>

                                        <a
                                            class="appointment-text-link"
                                            href="<?= e(url('account_pets')) ?>"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            Add a Pet Profile ↗
                                        </a>

                                    </div>

                                </div>

                            <?php endif; ?>

                        </article>


                        <!-- =========================
                             07. APPOINTMENT SCHEDULE
                        ========================== -->

                        <article
                            class="appointment-card"
                            data-appointment-schedule
                        >

                            <div class="appointment-card__heading">

                                <span class="appointment-step-number">
                                    03
                                </span>

                                <div>

                                    <h2>Schedule your visit</h2>

                                    <p>
                                        Choose an available slot
                                        or request a preferred time.
                                    </p>

                                </div>

                            </div>


                            <!-- Booking method -->

                            <fieldset class="appointment-methods">

                                <legend>
                                    How would you like to schedule?
                                </legend>

                                <label class="appointment-method">

                                    <input
                                        type="radio"
                                        name="schedule_mode"
                                        value="slot"
                                        data-appointment-mode
                                        checked
                                    >

                                    <div>

                                        <strong>
                                            Available appointment
                                        </strong>

                                        <small>
                                            Choose a published slot
                                        </small>

                                    </div>

                                </label>

                                <label class="appointment-method">

                                    <input
                                        type="radio"
                                        name="schedule_mode"
                                        value="custom"
                                        data-appointment-mode
                                    >

                                    <div>

                                        <strong>
                                            Request another time
                                        </strong>

                                        <small>
                                            Suggest a preferred schedule
                                        </small>

                                    </div>

                                </label>

                            </fieldset>


                            <!-- Date selection -->

                            <div class="care-form-field">

                                <label for="appointment-date">
                                    Preferred date *
                                </label>

                                <input
                                    type="date"
                                    name="preferred_date"
                                    id="appointment-date"
                                    min="<?= e($today) ?>"
                                    data-appointment-date
                                    required
                                >

                                <small>
                                    All appointment times are
                                    displayed in Ghana time (GMT).
                                </small>

                            </div>


                            <!-- Published appointment slots -->

                            <div
                                class="appointment-slot-panel"
                                data-appointment-slot-panel
                            >

                                <div class="appointment-slot-heading">

                                    <h3>Available time slots</h3>

                                    <button
                                        type="button"
                                        class="appointment-text-link"
                                        data-appointment-refresh
                                    >
                                        Refresh availability
                                    </button>

                                </div>

                                <p class="appointment-slot-description">
                                    Select a date to check
                                    available appointment times.
                                </p>

                                <div
                                    class="appointment-slot-grid"
                                    data-appointment-slots
                                    aria-live="polite"
                                >

                                    <?php if (!$selectedService): ?>

                                        <div class="appointment-slot-empty">

                                            <strong>
                                                Select a service first
                                            </strong>

                                            <p>
                                                Available appointments
                                                will appear here.
                                            </p>

                                        </div>

                                    <?php elseif (
                                        empty($availableSlots)
                                    ): ?>

                                        <div class="appointment-slot-empty">

                                            <strong>
                                                No published slots
                                            </strong>

                                            <p>
                                                Choose another date
                                                or request a preferred time.
                                            </p>

                                        </div>

                                    <?php else: ?>

                                        <?php foreach (
                                            array_slice(
                                                $availableSlots,
                                                0,
                                                8
                                            ) as $slot
                                        ): ?>

                                            <button
                                                type="button"
                                                class="appointment-slot"
                                                data-appointment-slot

                                                data-slot-id="<?= (int) $slot['id'] ?>"

                                                data-slot-date="<?= e(
                                                    $slot['available_date']
                                                ) ?>"

                                                data-slot-time="<?= e(
                                                    substr(
                                                        $slot['start_time'],
                                                        0,
                                                        5
                                                    )
                                                ) ?>"

                                                aria-pressed="false"
                                            >

                                                <strong>

                                                    <?= e(date(
                                                        'g:i A',
                                                        strtotime(
                                                            $slot['start_time']
                                                        )
                                                    )) ?>

                                                </strong>

                                                <span>

                                                    <?= e(date(
                                                        'D, d M',
                                                        strtotime(
                                                            $slot['available_date']
                                                        )
                                                    )) ?>

                                                </span>

                                                <small>

                                                    <?= (int) $slot['remaining_places'] ?>
                                                    place(s)

                                                </small>

                                            </button>

                                        <?php endforeach; ?>

                                    <?php endif; ?>

                                </div>

                            </div>


                            <!-- Preferred time -->

                            <div
                                class="care-form-field"
                                data-appointment-time-field
                            >

                                <label for="appointment-time">
                                    Preferred time *
                                </label>

                                <input
                                    type="time"
                                    name="preferred_time"
                                    id="appointment-time"
                                    step="60"
                                    data-appointment-time
                                    readonly
                                    required
                                >

                                <small data-appointment-time-hint>

                                    Your preferred time will be
                                    filled automatically when
                                    you select a published slot.

                                </small>

                            </div>

                            <div class="appointment-schedule-notice">

                                <strong>
                                    Please note
                                </strong>

                                <p>
                                    Selecting a time does not
                                    guarantee an appointment.
                                    Our team will confirm your
                                    final schedule.
                                </p>

                            </div>

                        </article>


                        <!-- =========================
                             08. ADDITIONAL NOTES
                        ========================== -->

                        <article class="appointment-card">

                            <div class="appointment-card__heading">

                                <span class="appointment-step-number">
                                    04
                                </span>

                                <div>

                                    <h2>Anything else we should know?</h2>

                                    <p>
                                        Help us prepare for your
                                        companion's visit.
                                    </p>

                                </div>

                            </div>

                            <div class="care-form-field">

                                <label for="appointment-notes">
                                    Additional information
                                    <span>(Optional)</span>
                                </label>

                                <textarea
                                    name="customer_notes"
                                    id="appointment-notes"
                                    rows="6"
                                    maxlength="2000"
                                    placeholder="Tell us about your pet's needs, behaviour, special requirements or any concerns..."
                                    data-appointment-notes
                                ></textarea>

                                <small
                                    class="care-character-count"
                                    data-appointment-character-count
                                >
                                    0 / 2000
                                </small>

                            </div>

                        </article>

                    </div>


                    <!-- =============================
                         09. BOOKING SUMMARY
                    ============================== -->

                    <aside class="appointment-sidebar">

                        <div class="appointment-summary">

                            <span class="care-eyebrow">
                                Your upcoming visit
                            </span>

                            <h2>Booking summary</h2>

                            <div class="appointment-summary__image">

                                <img
                                    src="<?= e($selectedImage) ?>"
                                    alt=""
                                    data-appointment-summary-image
                                    data-fallback="<?= e($placeholder) ?>"
                                >

                            </div>

                            <div class="appointment-summary__service">

                                <small>Selected service</small>

                                <h3 data-appointment-summary-service>

                                    <?= e(
                                        $selectedService['name']
                                        ?? 'No service selected'
                                    ) ?>

                                </h3>

                            </div>

                            <div class="appointment-summary__details">

                                <div class="appointment-summary__row">

                                    <span>Pet</span>

                                    <strong data-appointment-summary-pet>
                                        Not selected
                                    </strong>

                                </div>

                                <div class="appointment-summary__row">

                                    <span>Date</span>

                                    <strong data-appointment-summary-date>
                                        Not selected
                                    </strong>

                                </div>

                                <div class="appointment-summary__row">

                                    <span>Time</span>

                                    <strong data-appointment-summary-time>
                                        Not selected
                                    </strong>

                                </div>

                                <div class="appointment-summary__row">

                                    <span>Duration</span>

                                    <strong data-appointment-summary-duration>

                                        <?= e($selectedDuration) ?>

                                    </strong>

                                </div>

                            </div>

                            <div class="appointment-summary__price">

                                <span>Estimated service price</span>

                                <strong data-appointment-summary-price>

                                    <?= e($selectedPrice) ?>

                                </strong>

                                <small>
                                    Final pricing is subject
                                    to service requirements.
                                </small>

                            </div>


                            <!-- Confirmation notice -->

                            <div class="appointment-summary__notice">

                                <span aria-hidden="true">ⓘ</span>

                                <div>

                                    <strong>
                                        Request now, confirm later
                                    </strong>

                                    <p>
                                        No payment is collected
                                        when submitting your
                                        appointment request.
                                    </p>

                                    <?php if (
                                        !empty($confirmationTime)
                                        && is_scalar($confirmationTime)
                                    ): ?>

                                        <p>
                                            Expected confirmation:
                                            <?= e(
                                                (string) $confirmationTime
                                            ) ?>
                                        </p>

                                    <?php endif; ?>

                                </div>

                            </div>


                            <!-- Submission feedback -->

                            <div
                                class="care-form-feedback"
                                data-appointment-feedback
                                role="status"
                                aria-live="polite"
                                hidden
                            ></div>


                            <!-- Submit -->

                            <button
                                type="submit"
                                class="btn btn-primary appointment-submit"
                                data-appointment-submit
                                disabled
                            >

                                <span data-appointment-submit-label>
                                    Submit Appointment Request
                                </span>

                                <span aria-hidden="true">↗</span>

                            </button>

                            <noscript>

                                <p>
                                    Please enable JavaScript
                                    to submit your appointment.
                                </p>

                            </noscript>

                            <a
                                class="appointment-summary__back"
                                href="<?= e(url('services')) ?>"
                            >
                                ← Continue exploring services
                            </a>

                        </div>


                        <!-- Help card -->

                        <div class="appointment-help-card">

                            <span class="care-eyebrow">
                                A helping hand
                            </span>

                            <h3>Need help booking?</h3>

                            <p>
                                Our team is happy to help you
                                choose the right service for
                                your companion.
                            </p>

                            <a
                                class="btn btn-outline"
                                href="<?= e(url('contact')) ?>"
                            >
                                Contact Our Team ↗
                            </a>

                        </div>

                    </aside>

                </div>

            </form>

        <?php endif; ?>

    </section>


    <!-- =====================================
         10. WHAT HAPPENS NEXT
    ====================================== -->

    <section class="appointment-next-section">

        <div class="container">

            <div class="appointment-section-heading">

                <span class="care-eyebrow">
                    Simple, thoughtful and convenient
                </span>

                <h2>What happens next?</h2>

                <p>
                    From your first request to your pet's
                    appointment, we're here for you.
                </p>

            </div>

            <div class="appointment-next-grid">

                <article class="appointment-next-card">

                    <span class="appointment-next-number">
                        01
                    </span>

                    <h3>Submit your request</h3>

                    <p>
                        Choose your service and share your
                        preferred appointment schedule.
                    </p>

                </article>

                <article class="appointment-next-card">

                    <span class="appointment-next-number">
                        02
                    </span>

                    <h3>Receive confirmation</h3>

                    <p>
                        Our team reviews your request,
                        confirms availability and finalises
                        the appointment details.
                    </p>

                </article>

                <article class="appointment-next-card">

                    <span class="appointment-next-number">
                        03
                    </span>

                    <h3>Get ready for your visit</h3>

                    <p>
                        Follow any preparation instructions
                        and attend your confirmed appointment.
                    </p>

                </article>

            </div>

        </div>

    </section>


    <!-- =====================================
         11. FINAL SUPPORT CTA
    ====================================== -->

    <section class="container appointment-final-section">

        <div class="appointment-final-cta">

            <div>

                <span class="care-eyebrow">
                    Always here for your companion
                </span>

                <h2>
                    Better care begins<br>
                    with a conversation.
                </h2>

                <p>
                    Have questions about our services
                    or your upcoming appointment?
                    We'd love to hear from you.
                </p>

            </div>

            <div class="appointment-final-actions">

                <a
                    class="btn btn-primary"
                    href="<?= e(url('contact')) ?>"
                >
                    Get in Touch ↗
                </a>

                <a
                    class="btn btn-outline"
                    href="<?= e(url('faq')) ?>"
                >
                    Explore FAQs
                </a>

            </div>

        </div>

    </section>

</main>
