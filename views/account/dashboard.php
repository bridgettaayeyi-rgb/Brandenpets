<?php

$activeTab = $activeTab ?? 'overview';
$customer = $customer ?? [];

$customerName = $customer['name'] ?? 'Customer';
$customerEmail = $customer['email'] ?? '';
$customerPhone = $customer['phone'] ?? '';

$unreadNotifications = (int) ($unreadNotifications ?? 0);

// ========================================
// SHARED DASHBOARD HELPERS
// ========================================

$accountMoney = static function ($amount) {
    return 'GH₵ ' . number_format((float) $amount, 2);
};

$accountDate = static function ($value, $format = 'd M Y') {

    if (empty($value)) {
        return 'Not specified';
    }

    $timestamp = strtotime((string) $value);

    return $timestamp !== false
        ? date($format, $timestamp)
        : 'Not specified';
};

$accountStatus = static function ($status) {

    $status = strtolower(trim((string) $status));

    $success = [
        'active', 'paid', 'completed',
        'delivered', 'approved', 'confirmed',
        'responded'
    ];

    $warning = [
        'pending', 'processing', 'in_progress',
        'awaiting_payment', 'rescheduled',
        'unread', 'reserved'
    ];

    $danger = [
        'cancelled', 'failed', 'rejected',
        'declined', 'suspended', 'expired'
    ];

    $type = 'neutral';

    if (in_array($status, $success, true)) {
        $type = 'success';
    } elseif (in_array($status, $warning, true)) {
        $type = 'warning';
    } elseif (in_array($status, $danger, true)) {
        $type = 'danger';
    }

    $label = $status !== ''
        ? ucwords(str_replace('_', ' ', $status))
        : 'Unknown';

    return '<span class="account-status account-status--'
        . e($type) . '">'
        . e($label)
        . '</span>';
};

$accountImage = static function ($path) {

    $path = trim((string) $path);

    if (
        $path === '' ||
        strpos($path, '..') !== false ||
        !preg_match(
            '~^(uploads|assets/images)/[a-zA-Z0-9_./-]+\.(jpg|jpeg|png|webp)$~i',
            $path
        )
    ) {
        return null;
    }

    return BASE_URL . '/' . $path;
};

$accountEmpty = static function (
    $icon,
    $title,
    $description,
    $link = null,
    $linkLabel = null
) {
    ?>

    <div class="account-empty">

        <div class="account-empty__icon">
            <i data-lucide="<?= e($icon) ?>"
               aria-hidden="true"></i>
        </div>

        <h3><?= e($title) ?></h3>

        <p><?= e($description) ?></p>

        <?php if ($link && $linkLabel): ?>

            <a href="<?= e($link) ?>"
               class="btn btn-primary">

                <?= e($linkLabel) ?>

            </a>

        <?php endif; ?>

    </div>

    <?php
};

?>

<?php if ($activeTab === 'overview'): ?>

    <?php

    $recentOrders = array_slice(
        $recentOrders ?? [],
        0,
        5
    );

    $upcomingAppointments = array_slice(
        $upcomingAppointments ?? [],
        0,
        5
    );

    $statistics = [

        [
            'label' => 'Total Orders',
            'value' => (int) ($orderCount ?? 0),
            'icon' => 'package',
            'route' => 'account_orders'
        ],

        [
            'label' => 'My Pets',
            'value' => (int) ($petCount ?? 0),
            'icon' => 'paw-print',
            'route' => 'account_pets'
        ],

        [
            'label' => 'Wishlist',
            'value' => (int) ($wishlistCount ?? 0),
            'icon' => 'heart',
            'route' => 'wishlist'
        ],

        [
            'label' => 'Unread Notifications',
            'value' => $unreadNotifications,
            'icon' => 'bell',
            'route' => 'account_notifications'
        ]

    ];

    ?>

    <!-- ========================================
         OVERVIEW: ACCOUNT STATISTICS
    ========================================= -->

    <div class="account-statistics">

        <?php foreach ($statistics as $stat): ?>

            <a class="account-stat-card"
               href="<?= e(url($stat['route'])) ?>">

                <div class="account-stat-card__icon">

                    <i data-lucide="<?= e($stat['icon']) ?>"
                       aria-hidden="true"></i>

                </div>

                <div class="account-stat-card__details">

                    <span><?= e($stat['label']) ?></span>

                    <strong
                        <?= $stat['route'] === 'account_notifications'
                            ? 'data-notifications-count'
                            : '' ?>
                    >
                        <?= $stat['value'] ?>
                    </strong>

                </div>

                <i data-lucide="arrow-up-right"
                   class="account-stat-card__arrow"
                   aria-hidden="true"></i>

            </a>

        <?php endforeach; ?>

    </div>


    <!-- ========================================
         OVERVIEW: QUICK ACTIONS
    ========================================= -->

    <section class="account-panel">

        <div class="account-panel__heading">

            <div>
                <h3>Quick Actions</h3>
                <p>Everything you need in one place.</p>
            </div>

        </div>

        <?php

        $quickActions = [

            [
                'label' => 'Shop Products',
                'description' => 'Explore pet essentials',
                'icon' => 'shopping-bag',
                'route' => 'shop'
            ],

            [
                'label' => 'Add a Pet',
                'description' => 'Manage your pet profiles',
                'icon' => 'paw-print',
                'route' => 'account_pets'
            ],

            [
                'label' => 'Book a Service',
                'description' => 'Schedule professional care',
                'icon' => 'calendar-plus',
                'route' => 'services'
            ],

            [
                'label' => 'Explore Training',
                'description' => 'Discover training programmes',
                'icon' => 'graduation-cap',
                'route' => 'training'
            ]

        ];

        ?>

        <div class="account-quick-grid">

            <?php foreach ($quickActions as $action): ?>

                <a class="account-quick-card"
                   href="<?= e(url($action['route'])) ?>">

                    <i data-lucide="<?= e($action['icon']) ?>"
                       aria-hidden="true"></i>

                    <div>
                        <strong>
                            <?= e($action['label']) ?>
                        </strong>

                        <small>
                            <?= e($action['description']) ?>
                        </small>
                    </div>

                    <i data-lucide="chevron-right"
                       aria-hidden="true"></i>

                </a>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- ========================================
         OVERVIEW: RECENT ORDERS
    ========================================= -->

    <section class="account-panel">

        <div class="account-panel__heading">

            <div>
                <h3>Recent Orders</h3>
                <p>Keep track of your latest purchases.</p>
            </div>

            <a href="<?= e(url('account_orders')) ?>"
               class="account-text-link">

                View All

                <i data-lucide="arrow-right"
                   aria-hidden="true"></i>

            </a>

        </div>

        <?php if (empty($recentOrders)): ?>

            <?php

            $accountEmpty(
                'package',
                'No orders yet',
                'Your recent purchases will appear here.',
                url('shop'),
                'Start Shopping'
            );

            ?>

        <?php else: ?>

            <div class="account-table-wrapper">

                <table class="account-table">

                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($recentOrders as $order): ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= e(
                                            $order['order_number']
                                            ?? '#' . $order['id']
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= e($accountDate(
                                        $order['created_at'] ?? null
                                    )) ?>
                                </td>

                                <td>
                                    <?= isset($order['total_amount'])
                                        ? e($accountMoney(
                                            $order['total_amount']
                                        ))
                                        : '—' ?>
                                </td>

                                <td>
                                    <?= $accountStatus(
                                        $order['order_status']
                                        ?? $order['status']
                                        ?? ''
                                    ) ?>
                                </td>

                                <td>

                                    <a class="account-text-link"
                                       href="<?= e(url(
                                           'account_order_details',
                                           ['id' => (int) $order['id']]
                                       )) ?>">

                                        View Details

                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>


    <!-- ========================================
         OVERVIEW: UPCOMING APPOINTMENTS
    ========================================= -->

    <section class="account-panel">

        <div class="account-panel__heading">

            <div>
                <h3>Upcoming Appointments</h3>
                <p>Your scheduled pet care services.</p>
            </div>

            <a href="<?= e(url('account_appointments')) ?>"
               class="account-text-link">

                View All

                <i data-lucide="arrow-right"
                   aria-hidden="true"></i>

            </a>

        </div>

        <?php if (empty($upcomingAppointments)): ?>

            <?php

            $accountEmpty(
                'calendar-days',
                'No upcoming appointments',
                'Book a professional service for your pet.',
                url('services'),
                'Explore Services'
            );

            ?>

        <?php else: ?>

            <div class="account-activity-list">

                <?php foreach (
                    $upcomingAppointments as $appointment
                ): ?>

                    <article class="account-activity-card">

                        <div class="account-activity-card__icon">

                            <i data-lucide="calendar-days"
                               aria-hidden="true"></i>

                        </div>

                        <div class="account-activity-card__details">

                            <h4>
                                <?= e(
                                    $appointment['service_name']
                                    ?? 'Pet Care Appointment'
                                ) ?>
                            </h4>

                            <p>
                                <?= e($accountDate(
                                    $appointment['appointment_date']
                                    ?? $appointment['preferred_date']
                                    ?? null
                                )) ?>
                            </p>

                            <?php if (
                                !empty($appointment['pet_name'])
                            ): ?>

                                <small>
                                    Pet:
                                    <?= e($appointment['pet_name']) ?>
                                </small>

                            <?php endif; ?>

                        </div>

                        <?= $accountStatus(
                            $appointment['status'] ?? ''
                        ) ?>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>


    <!-- ========================================
         OVERVIEW: CUSTOMER SUPPORT
    ========================================= -->

    <section class="account-support-banner">

        <div>

            <i data-lucide="headset"
               aria-hidden="true"></i>

            <h3>Need a helping hand?</h3>

            <p>
                Our team is here to assist you with
                your orders, appointments and pet care.
            </p>

        </div>

        <a href="<?= e(url('help_centre')) ?>"
           class="btn btn-outline">

            Visit Help Centre

        </a>

    </section>

<?php endif; ?>


<?php if ($activeTab === 'profile'): ?>

    <?php

    $profileImageUrl = $accountImage(
        $customer['profile_image'] ?? ''
    );

    $profileInitial = mb_strtoupper(
        mb_substr($customerName, 0, 1)
    );

    ?>

    <!-- ========================================
         PROFILE: PROFILE PICTURE
    ========================================= -->

    <section class="account-panel">

        <div class="account-panel__heading">

            <div>
                <h3>Profile Picture</h3>
                <p>Personalise your customer account.</p>
            </div>

        </div>

        <div class="account-profile-photo">

            <div class="account-profile-photo__preview">

                <img
                    src="<?= e(
                        $profileImageUrl
                        ?? asset('images/placeholders/product-placeholder.svg')
                    ) ?>"
                    alt="Profile picture"
                    data-profile-preview
                    <?= !$profileImageUrl ? 'hidden' : '' ?>
                >

                <span
                    data-profile-initial
                    <?= $profileImageUrl ? 'hidden' : '' ?>
                >
                    <?= e($profileInitial) ?>
                </span>

            </div>

            <div class="account-profile-photo__actions">

                <form
                    method="POST"
                    enctype="multipart/form-data"
                    action="<?= e(url('update_profile_image')) ?>"
                    data-profile-image-form
                >

                    <?= Security::csrfField() ?>

                    <label for="profile-image">
                        Choose a profile picture
                    </label>

                    <input
                        type="file"
                        id="profile-image"
                        name="profile_image"
                        accept="image/jpeg,image/png,image/webp"
                        data-profile-image-input
                        required
                    >

                    <small>
                        Supported formats: JPG, PNG and WebP.
                    </small>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >

                        <i data-lucide="upload"
                           aria-hidden="true"></i>

                        Upload Picture

                    </button>

                </form>

                <?php if ($profileImageUrl): ?>

                    <form
                        method="POST"
                        action="<?= e(url('remove_profile_image')) ?>"
                        data-profile-remove-form
                    >

                        <?= Security::csrfField() ?>

                        <button
                            type="submit"
                            class="btn btn-outline account-danger-button"
                        >

                            <i data-lucide="trash-2"
                               aria-hidden="true"></i>

                            Remove Picture

                        </button>

                    </form>

                <?php endif; ?>

            </div>

        </div>

    </section>


    <!-- ========================================
         PROFILE: PERSONAL INFORMATION
    ========================================= -->

    <section class="account-panel">

        <div class="account-panel__heading">

            <div>
                <h3>Personal Information</h3>
                <p>Keep your account details up to date.</p>
            </div>

        </div>

        <form
            method="POST"
            action="<?= e(url('update_profile')) ?>"
            class="account-form"
            data-account-profile-form
        >

            <?= Security::csrfField() ?>

            <div class="account-form-grid">

                <div class="account-field">

                    <label for="profile-name">
                        Full Name *
                    </label>

                    <input
                        type="text"
                        id="profile-name"
                        name="name"
                        value="<?= e($customerName) ?>"
                        maxlength="150"
                        autocomplete="name"
                        required
                    >

                </div>

                <div class="account-field">

                    <label for="profile-phone">
                        Phone Number
                    </label>

                    <input
                        type="tel"
                        id="profile-phone"
                        name="phone"
                        value="<?= e($customerPhone) ?>"
                        maxlength="16"
                        pattern="\+?[0-9]{9,15}"
                        autocomplete="tel"
                        placeholder="0241234567"
                        data-account-phone
                    >

                    <small>
                        Include your country code if applicable.
                    </small>

                </div>

                <div class="account-field account-field--full">

                    <label for="profile-email">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="profile-email"
                        value="<?= e($customerEmail) ?>"
                        autocomplete="email"
                        readonly
                    >

                    <small>
                        Contact support if you need assistance
                        changing your registered email address.
                    </small>

                </div>

            </div>

            <div class="account-form__actions">

                <button type="reset"
                        class="btn btn-outline">

                    Reset Changes

                </button>

                <button type="submit"
                        class="btn btn-primary">

                    Save Changes

                </button>

            </div>

        </form>

    </section>


    <!-- ========================================
         PROFILE: ACCOUNT INFORMATION
    ========================================= -->

    <section class="account-panel">

        <div class="account-panel__heading">

            <div>
                <h3>Account Information</h3>
                <p>Details about your membership.</p>
            </div>

        </div>

        <dl class="account-detail-list">

            <div>

                <dt>Account Type</dt>

                <dd>Customer</dd>

            </div>

            <div>

                <dt>Account Status</dt>

                <dd>
                    <?= $accountStatus(
                        $customer['status'] ?? ''
                    ) ?>
                </dd>

            </div>

            <div>

                <dt>Member Since</dt>

                <dd>
                    <?= e($accountDate(
                        $customer['created_at'] ?? null
                    )) ?>
                </dd>

            </div>

            <div>

                <dt>Last Login</dt>

                <dd>
                    <?= e($accountDate(
                        $customer['last_login'] ?? null,
                        'd M Y, g:i A'
                    )) ?>
                </dd>

            </div>

            <div>

                <dt>Email Verification</dt>

                <dd>

                    <?php if (
                        !empty($customer['email_verified_at'])
                    ): ?>

                        <span class="account-status account-status--success">
                            Verified
                        </span>

                    <?php else: ?>

                        <span class="account-status account-status--neutral">
                            Not Verified
                        </span>

                    <?php endif; ?>

                </dd>

            </div>

        </dl>

    </section>

    <section class="account-support-banner">

        <div>

            <i data-lucide="shield-check"
               aria-hidden="true"></i>

            <h3>Keep your account secure</h3>

            <p>
                Manage your password through
                your account security settings.
            </p>

        </div>

        <a href="<?= e(url('account_security')) ?>"
           class="btn btn-outline">

            Account Security

        </a>

    </section>

<?php endif; ?>

<!-- END OF PART A -->
<?php if (in_array($activeTab, ['pets', 'my_pets'], true)): ?>

<?php

$petRecords = $petProfiles ?? $pets ?? [];

$petFields = [
    'name' => [
        'label' => 'Pet Name',
        'maxlength' => 100,
        'required' => true
    ],
    'species' => [
        'label' => 'Species',
        'maxlength' => 100,
        'required' => true
    ],
    'breed' => [
        'label' => 'Breed',
        'maxlength' => 100,
        'required' => false
    ],
    'vaccination_status' => [
        'label' => 'Vaccination Status',
        'maxlength' => 255,
        'required' => false
    ]
];

?>

<section class="account-panel">

    <div class="account-panel__heading">

        <div>
            <h3>My Pet Profiles</h3>
            <p>Manage your pets and their care information.</p>
        </div>

        <button
            type="button"
            class="btn btn-primary"
            data-pet-create
        >
            <i data-lucide="plus"></i>
            Add a Pet
        </button>

    </div>

    <?php if (empty($petRecords)): ?>

        <?php

        $accountEmpty(
            'paw-print',
            'No pet profiles yet',
            'Add your first pet to personalise your pet care experience.'
        );

        ?>

    <?php else: ?>

        <div class="account-pet-grid">

            <?php foreach ($petRecords as $pet): ?>

                <?php

                $petId = (int) $pet['id'];

                $petPhoto = $accountImage(
                    $pet['photo'] ?? ''
                );

                $editablePet = array_intersect_key(
                    $pet,
                    array_flip([
                        'id',
                        'name',
                        'species',
                        'breed',
                        'date_of_birth',
                        'estimated_age_months',
                        'sex',
                        'weight',
                        'allergies',
                        'care_notes',
                        'vaccination_status'
                    ])
                );

                ?>

                <article class="account-pet-card">

                    <div class="account-pet-card__image">

                        <?php if ($petPhoto): ?>

                            <img
                                src="<?= e($petPhoto) ?>"
                                alt="<?= e($pet['name']) ?>"
                                loading="lazy"
                                data-fallback="<?= e(asset(
                                    'images/placeholders/product-placeholder.svg'
                                )) ?>"
                            >

                        <?php else: ?>

                            <i data-lucide="paw-print"></i>

                        <?php endif; ?>

                    </div>

                    <div class="account-pet-card__body">

                        <h3><?= e($pet['name']) ?></h3>

                        <p>
                            <?= e($pet['species']) ?>

                            <?php if (!empty($pet['breed'])): ?>

                                &middot;
                                <?= e($pet['breed']) ?>

                            <?php endif; ?>
                        </p>

                        <dl class="account-detail-list">

                            <div>
                                <dt>Sex</dt>
                                <dd>
                                    <?= e(ucfirst(
                                        $pet['sex'] ?? 'unknown'
                                    )) ?>
                                </dd>
                            </div>

                            <div>
                                <dt>Age</dt>
                                <dd>
                                    <?php if (isset($pet['age_months'])): ?>

                                        <?= (int) $pet['age_months'] ?>
                                        months

                                    <?php else: ?>

                                        Not specified

                                    <?php endif; ?>
                                </dd>
                            </div>

                            <div>
                                <dt>Weight</dt>
                                <dd>
                                    <?= isset($pet['weight'])
                                        ? e($pet['weight']) . ' kg'
                                        : 'Not specified' ?>
                                </dd>
                            </div>

                            <div>
                                <dt>Vaccination</dt>
                                <dd>
                                    <?= e(
                                        $pet['vaccination_status']
                                        ?: 'Not specified'
                                    ) ?>
                                </dd>
                            </div>

                        </dl>

                        <div class="account-pet-card__actions">

                            <button
                                type="button"
                                class="btn btn-primary"
                                data-pet-details="<?= $petId ?>"
                            >
                                View Details
                            </button>

                            <button
                                type="button"
                                class="btn btn-outline"
                                data-pet-edit
                                data-pet-record="<?= e(json_encode(
                                    $editablePet,
                                    JSON_INVALID_UTF8_SUBSTITUTE
                                )) ?>"
                            >
                                <i data-lucide="pencil"></i>
                                Edit
                            </button>

                            <button
                                type="button"
                                class="btn btn-outline"
                                data-pet-photo="<?= $petId ?>"
                            >
                                <i data-lucide="camera"></i>
                                Photo
                            </button>

                            <button
                                type="button"
                                class="btn btn-outline account-danger-button"
                                data-pet-delete="<?= $petId ?>"
                                data-pet-name="<?= e($pet['name']) ?>"
                            >
                                <i data-lucide="trash-2"></i>
                                Delete
                            </button>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>


<!-- CREATE AND EDIT PET DIALOG -->

<dialog
    class="account-dialog"
    data-pet-form-dialog
    aria-labelledby="pet-form-title"
>

    <div class="account-dialog__heading">

        <h3 id="pet-form-title" data-pet-form-title>
            Add a Pet
        </h3>

        <button
            type="button"
            data-account-dialog-close
            aria-label="Close"
        >
            <i data-lucide="x"></i>
        </button>

    </div>

    <form
        method="POST"
        enctype="multipart/form-data"
        action="<?= e(url('create_pet_profile')) ?>"
        class="account-form"
        data-pet-profile-form
        data-account-ajax
        data-create-route="create_pet_profile"
        data-update-route="update_pet_profile"
    >

        <?= Security::csrfField() ?>

        <input
            type="hidden"
            name="pet_id"
            value=""
        >

        <div class="account-form-grid">

            <?php foreach ($petFields as $field => $config): ?>

                <div class="account-field">

                    <label for="pet-<?= e($field) ?>">
                        <?= e($config['label']) ?>
                        <?= $config['required'] ? '*' : '' ?>
                    </label>

                    <input
                        type="text"
                        id="pet-<?= e($field) ?>"
                        name="<?= e($field) ?>"
                        maxlength="<?= (int) $config['maxlength'] ?>"
                        <?= $config['required'] ? 'required' : '' ?>
                    >

                </div>

            <?php endforeach; ?>

            <div class="account-field">

                <label for="pet-sex">Sex</label>

                <select id="pet-sex" name="sex">
                    <option value="unknown">Unknown</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                </select>

            </div>

            <div class="account-field">

                <label for="pet-weight">
                    Weight (kg)
                </label>

                <input
                    type="number"
                    id="pet-weight"
                    name="weight"
                    min="0.01"
                    max="9999.99"
                    step="0.01"
                >

            </div>

            <div class="account-field">

                <label for="pet-birth">
                    Date of Birth
                </label>

                <input
                    type="date"
                    id="pet-birth"
                    name="date_of_birth"
                    max="<?= e(date('Y-m-d')) ?>"
                    data-pet-birth-date
                >

            </div>

            <div class="account-field">

                <label for="pet-age">
                    Estimated Age (months)
                </label>

                <input
                    type="number"
                    id="pet-age"
                    name="estimated_age_months"
                    min="0"
                    max="2400"
                    step="1"
                    data-pet-estimated-age
                >

                <small>
                    Used when the date of birth is unknown.
                </small>

            </div>

            <div class="account-field account-field--full">

                <label for="pet-allergies">
                    Known Allergies
                </label>

                <textarea
                    id="pet-allergies"
                    name="allergies"
                    maxlength="2000"
                    rows="3"
                ></textarea>

            </div>

            <div class="account-field account-field--full">

                <label for="pet-care-notes">
                    Care Notes
                </label>

                <textarea
                    id="pet-care-notes"
                    name="care_notes"
                    maxlength="2000"
                    rows="4"
                ></textarea>

            </div>

            <div
                class="account-field account-field--full"
                data-pet-create-photo
            >

                <label for="pet-create-photo">
                    Pet Photograph
                </label>

                <input
                    type="file"
                    id="pet-create-photo"
                    name="photo"
                    accept="image/jpeg,image/png,image/webp"
                >

            </div>

        </div>

        <div
            class="account-form-feedback"
            data-account-form-feedback
            role="status"
            aria-live="polite"
            hidden
        ></div>

        <div class="account-form__actions">

            <button
                type="button"
                class="btn btn-outline"
                data-account-dialog-close
            >
                Cancel
            </button>

            <button
                type="submit"
                class="btn btn-primary"
                data-pet-form-submit
            >
                Save Pet
            </button>

        </div>

    </form>

</dialog>


<!-- UPDATE PET PHOTO DIALOG -->

<dialog
    class="account-dialog"
    data-pet-photo-dialog
    aria-labelledby="pet-photo-title"
>

    <div class="account-dialog__heading">

        <h3 id="pet-photo-title">
            Update Pet Photograph
        </h3>

        <button
            type="button"
            data-account-dialog-close
            aria-label="Close"
        >
            <i data-lucide="x"></i>
        </button>

    </div>

    <form
        method="POST"
        enctype="multipart/form-data"
        action="<?= e(url('update_pet_photo')) ?>"
        class="account-form"
        data-pet-photo-form
        data-account-ajax
    >

        <?= Security::csrfField() ?>

        <input type="hidden" name="pet_id">

        <div class="account-field">

            <label for="new-pet-photo">
                Choose Photograph
            </label>

            <input
                type="file"
                id="new-pet-photo"
                name="photo"
                accept="image/jpeg,image/png,image/webp"
                required
            >

        </div>

        <div
            data-account-form-feedback
            class="account-form-feedback"
            role="status"
            aria-live="polite"
            hidden
        ></div>

        <div class="account-form__actions">

            <button
                type="button"
                class="btn btn-outline"
                data-account-dialog-close
            >
                Cancel
            </button>

            <button type="submit" class="btn btn-primary">
                Upload Photograph
            </button>

        </div>

    </form>

</dialog>


<!-- PET DETAILS DIALOG -->

<dialog
    class="account-dialog"
    data-pet-details-dialog
    aria-labelledby="pet-details-title"
>

    <div class="account-dialog__heading">

        <h3 id="pet-details-title">Pet Details</h3>

        <button
            type="button"
            data-account-dialog-close
            aria-label="Close"
        >
            <i data-lucide="x"></i>
        </button>

    </div>

    <div
        data-pet-details-content
        aria-live="polite"
    ></div>

</dialog>


<!-- DELETE PET CONFIRMATION -->

<dialog
    class="account-dialog"
    data-pet-delete-dialog
    aria-labelledby="pet-delete-title"
>

    <div class="account-dialog__heading">

        <h3 id="pet-delete-title">Delete Pet Profile?</h3>

        <button
            type="button"
            data-account-dialog-close
            aria-label="Close"
        >
            <i data-lucide="x"></i>
        </button>

    </div>

    <p>
        Are you sure you want to delete
        <strong data-pet-delete-name></strong>?
        This action cannot be undone.
    </p>

    <p>
        Pets with active bookings or requests
        cannot be deleted.
    </p>

    <form
        method="POST"
        action="<?= e(url('delete_pet_profile')) ?>"
        data-pet-delete-form
        data-account-ajax
    >

        <?= Security::csrfField() ?>

        <input type="hidden" name="pet_id">

        <div
            class="account-form-feedback"
            data-account-form-feedback
            role="status"
            aria-live="polite"
            hidden
        ></div>

        <div class="account-form__actions">

            <button
                type="button"
                class="btn btn-outline"
                data-account-dialog-close
            >
                Keep Profile
            </button>

            <button
                type="submit"
                class="btn account-danger-button"
            >
                Delete Profile
            </button>

        </div>

    </form>

</dialog>

<?php endif; ?>

<!-- END OF PART B1 -->
<?php if (in_array($activeTab, ['orders', 'order_details'], true)): ?>

<?php

$orderRecords = $orders ?? [];

$selectedOrder = $selectedOrder ?? null;

$isOrderDetails = is_array($selectedOrder)
    && isset($selectedOrder['id']);

?>

<?php if (!$isOrderDetails): ?>

    <!-- ORDER HISTORY -->

    <section class="account-panel">

        <div class="account-panel__heading">

            <div>

                <h3>Order History</h3>

                <p>
                    View your purchases and their current status.
                </p>

            </div>

            <a
                href="<?= e(url('shop')) ?>"
                class="btn btn-primary"
            >
                Continue Shopping
            </a>

        </div>

        <?php if (empty($orderRecords)): ?>

            <?php

            $accountEmpty(
                'package',
                'No orders yet',
                'Your purchases will appear here once you place an order.',
                url('shop'),
                'Explore Shop'
            );

            ?>

        <?php else: ?>

            <div class="account-table-wrapper">

                <table class="account-table">

                    <thead>

                        <tr>
                            <th>Order</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($orderRecords as $record): ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= e($record['order_number']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= e($accountDate(
                                        $record['created_at']
                                    )) ?>
                                </td>

                                <td>
                                    <?= (int) (
                                        $record['total_items'] ?? 0
                                    ) ?>
                                </td>

                                <td>
                                    <?= e($accountMoney(
                                        $record['total_amount']
                                    )) ?>
                                </td>

                                <td>
                                    <?= $accountStatus(
                                        $record['payment_status']
                                    ) ?>
                                </td>

                                <td>
                                    <?= $accountStatus(
                                        $record['order_status']
                                    ) ?>
                                </td>

                                <td>

                                    <a
                                        class="account-text-link"
                                        href="<?= e(url(
                                            'account_order_details',
                                            ['id' => (int) $record['id']]
                                        )) ?>"
                                    >
                                        View Details
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <?php

            $currentOrderPage = max(
                1,
                (int) ($pagination['current_page'] ?? 1)
            );

            $totalOrderPages = max(
                1,
                (int) ($pagination['total_pages'] ?? 1)
            );

            ?>

            <?php if ($totalOrderPages > 1): ?>

                <nav
                    class="account-pagination"
                    aria-label="Order history pages"
                >

                    <?php if ($currentOrderPage > 1): ?>

                        <a
                            class="btn btn-outline"
                            href="<?= e(url(
                                'account_orders',
                                ['p' => $currentOrderPage - 1]
                            )) ?>"
                        >
                            Previous
                        </a>

                    <?php endif; ?>

                    <span>
                        Page <?= $currentOrderPage ?>
                        of <?= $totalOrderPages ?>
                    </span>

                    <?php if (
                        $currentOrderPage < $totalOrderPages
                    ): ?>

                        <a
                            class="btn btn-outline"
                            href="<?= e(url(
                                'account_orders',
                                ['p' => $currentOrderPage + 1]
                            )) ?>"
                        >
                            Next
                        </a>

                    <?php endif; ?>

                </nav>

            <?php endif; ?>

        <?php endif; ?>

    </section>

<?php else: ?>

    <?php

    $orderId = (int) $selectedOrder['id'];

    $orderItems = $selectedOrder['items'] ?? [];

    $orderHistory = $selectedOrder['history'] ?? [];

    $delivery = $selectedOrder['delivery'] ?? null;

    $canRequestCancellation = in_array(
        $selectedOrder['order_status'],
        ['pending', 'confirmed', 'processing'],
        true
    );

    $canRetryPayment =
        $selectedOrder['order_status'] === 'pending'
        && in_array(
            $selectedOrder['payment_status'],
            ['pending', 'failed'],
            true
        );

    ?>

    <!-- INDIVIDUAL ORDER DETAILS -->

    <a
        href="<?= e(url('account_orders')) ?>"
        class="account-text-link account-back-link"
    >
        <i data-lucide="arrow-left"></i>
        Back to My Orders
    </a>

    <section class="account-panel">

        <div class="account-panel__heading">

            <div>

                <h3>
                    <?= e($selectedOrder['order_number']) ?>
                </h3>

                <p>
                    Placed on
                    <?= e($accountDate(
                        $selectedOrder['created_at'],
                        'd M Y, g:i A'
                    )) ?>
                </p>

            </div>

            <?= $accountStatus(
                $selectedOrder['order_status']
            ) ?>

        </div>

        <dl class="account-detail-list">

            <div>
                <dt>Payment Status</dt>
                <dd>
                    <?= $accountStatus(
                        $selectedOrder['payment_status']
                    ) ?>
                </dd>
            </div>

            <div>
                <dt>Delivery Method</dt>
                <dd>
                    <?= e(ucfirst(
                        $selectedOrder['delivery_method']
                    )) ?>
                </dd>
            </div>

            <div>
                <dt>Order Total</dt>
                <dd>
                    <?= e($accountMoney(
                        $selectedOrder['total_amount']
                    )) ?>
                </dd>
            </div>

        </dl>

        <?php if ($canRetryPayment): ?>

            <form
                method="POST"
                action="<?= e(url('retry_payment')) ?>"
                data-account-ajax
                data-payment-retry
            >

                <?= Security::csrfField() ?>

                <input
                    type="hidden"
                    name="order_id"
                    value="<?= $orderId ?>"
                >

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    <i data-lucide="credit-card"></i>
                    Retry Payment
                </button>

                <div
                    data-account-form-feedback
                    role="status"
                    aria-live="polite"
                    hidden
                ></div>

            </form>

        <?php endif; ?>

    </section>


    <!-- PURCHASED PRODUCTS -->

    <section class="account-panel">

        <div class="account-panel__heading">

            <div>
                <h3>Purchased Items</h3>
                <p>Products included in this order.</p>
            </div>

        </div>

        <div class="account-order-items">

            <?php foreach ($orderItems as $item): ?>

                <article class="account-order-item">

                    <img
                        src="<?= e(
                            $accountImage(
                                $item['product_image'] ?? ''
                            )
                            ?? asset(
                                'images/placeholders/product-placeholder.svg'
                            )
                        ) ?>"
                        alt="<?= e($item['product_name']) ?>"
                        loading="lazy"
                        data-fallback="<?= e(asset(
                            'images/placeholders/product-placeholder.svg'
                        )) ?>"
                    >

                    <div class="account-order-item__details">

                        <h4>
                            <?= e($item['product_name']) ?>
                        </h4>

                        <?php if (!empty($item['variant_name'])): ?>

                            <p>
                                <?= e($item['variant_name']) ?>
                            </p>

                        <?php endif; ?>

                        <small>
                            Quantity:
                            <?= (int) $item['quantity'] ?>
                        </small>

                        <small>
                            Unit price:
                            <?= e($accountMoney(
                                $item['unit_price']
                            )) ?>
                        </small>

                    </div>

                    <strong>
                        <?= e($accountMoney(
                            $item['total_price']
                        )) ?>
                    </strong>

                </article>

            <?php endforeach; ?>

        </div>

        <dl class="account-order-totals">

            <div>
                <dt>Subtotal</dt>
                <dd>
                    <?= e($accountMoney(
                        $selectedOrder['subtotal']
                    )) ?>
                </dd>
            </div>

            <div>
                <dt>Discount</dt>
                <dd>
                    &minus; <?= e($accountMoney(
                        $selectedOrder['discount']
                    )) ?>
                </dd>
            </div>

            <div>
                <dt>Delivery Fee</dt>
                <dd>
                    <?= e($accountMoney(
                        $selectedOrder['delivery_fee']
                    )) ?>
                </dd>
            </div>

            <div class="account-order-total">
                <dt>Total</dt>
                <dd>
                    <?= e($accountMoney(
                        $selectedOrder['total_amount']
                    )) ?>
                </dd>
            </div>

        </dl>

    </section>


    <!-- RECIPIENT INFORMATION -->

    <section class="account-panel">

        <div class="account-panel__heading">
            <h3>Recipient Information</h3>
        </div>

        <dl class="account-detail-list">

            <div>
                <dt>Recipient</dt>
                <dd>
                    <?= e($selectedOrder['recipient_name']) ?>
                </dd>
            </div>

            <div>
                <dt>Phone</dt>
                <dd>
                    <?= e($selectedOrder['recipient_phone']) ?>
                </dd>
            </div>

            <?php if (
                $selectedOrder['delivery_method'] === 'delivery'
            ): ?>

                <div>
                    <dt>Delivery Address</dt>
                    <dd>
                        <?= e(
                            $selectedOrder['delivery_address']
                            ?? 'Not specified'
                        ) ?>
                    </dd>
                </div>

                <?php if (
                    !empty($selectedOrder['digital_address'])
                ): ?>

                    <div>
                        <dt>Digital Address</dt>
                        <dd>
                            <?= e(
                                $selectedOrder['digital_address']
                            ) ?>
                        </dd>
                    </div>

                <?php endif; ?>

            <?php else: ?>

                <div>
                    <dt>Collection</dt>
                    <dd>Store Pickup</dd>
                </div>

            <?php endif; ?>

        </dl>

    </section>


    <!-- DELIVERY TRACKING -->

    <section class="account-panel">

        <div class="account-panel__heading">
            <h3>Delivery Information</h3>
        </div>

        <?php if (
            $selectedOrder['delivery_method'] === 'pickup'
        ): ?>

            <p>
                This order is scheduled for store pickup.
                Contact our team for collection assistance.
            </p>

        <?php elseif (!$delivery): ?>

            <p>
                Delivery tracking information is not
                available yet.
            </p>

        <?php else: ?>

            <dl class="account-detail-list">

                <div>
                    <dt>Tracking Number</dt>
                    <dd>
                        <?= e($delivery['tracking_number']) ?>
                    </dd>
                </div>

                <div>
                    <dt>Delivery Status</dt>
                    <dd>
                        <?= $accountStatus(
                            $delivery['status']
                        ) ?>
                    </dd>
                </div>

                <div>
                    <dt>Courier</dt>
                    <dd>
                        <?= e(
                            $delivery['courier_name']
                            ?? 'Not assigned'
                        ) ?>
                    </dd>
                </div>

                <div>
                    <dt>Estimated Delivery</dt>
                    <dd>
                        <?= e($accountDate(
                            $delivery['estimated_delivery']
                            ?? null
                        )) ?>
                    </dd>
                </div>

            </dl>

            <button
                type="button"
                class="btn btn-outline"
                data-track-order="<?= e(
                    $delivery['tracking_number']
                ) ?>"
            >
                <i data-lucide="truck"></i>
                Refresh Tracking
            </button>

            <div
                class="account-tracking-result"
                data-tracking-result
                aria-live="polite"
                hidden
            ></div>

        <?php endif; ?>

    </section>


    <!-- ORDER STATUS HISTORY -->

    <section class="account-panel">

        <div class="account-panel__heading">
            <h3>Order Timeline</h3>
        </div>

        <?php if (empty($orderHistory)): ?>

            <p>No status updates available yet.</p>

        <?php else: ?>

            <ol class="account-timeline">

                <?php foreach ($orderHistory as $event): ?>

                    <li class="account-timeline__item">

                        <span
                            class="account-timeline__dot"
                            aria-hidden="true"
                        ></span>

                        <div>

                            <?= $accountStatus(
                                $event['new_status']
                            ) ?>

                            <p>
                                <?= e($accountDate(
                                    $event['created_at'],
                                    'd M Y, g:i A'
                                )) ?>
                            </p>

                        </div>

                    </li>

                <?php endforeach; ?>

            </ol>

        <?php endif; ?>

    </section>


    <!-- ORDER SUPPORT -->

    <section class="account-panel">

        <div class="account-panel__heading">
            <h3>Need Assistance?</h3>
        </div>

        <div class="account-form__actions">

            <a
                href="<?= e(url('contact', [
                    'subject' => 'Order and delivery assistance'
                ])) ?>"
                class="btn btn-outline"
            >
                Contact Support
            </a>

            <?php if ($canRequestCancellation): ?>

                <button
                    type="button"
                    class="btn btn-outline account-danger-button"
                    data-order-cancel
                >
                    Request Cancellation
                </button>

            <?php endif; ?>

        </div>

    </section>


    <!-- ORDER CANCELLATION DIALOG -->

    <?php if ($canRequestCancellation): ?>

        <dialog
            class="account-dialog"
            data-order-cancel-dialog
            aria-labelledby="order-cancel-title"
        >

            <div class="account-dialog__heading">

                <h3 id="order-cancel-title">
                    Request Order Cancellation
                </h3>

                <button
                    type="button"
                    data-account-dialog-close
                    aria-label="Close"
                >
                    <i data-lucide="x"></i>
                </button>

            </div>

            <p>
                Your request will be reviewed by our team.
                Submitting this form does not automatically
                cancel your order.
            </p>

            <form
                method="POST"
                action="<?= e(url('cancel_order')) ?>"
                class="account-form"
                data-order-cancel-form
                data-account-ajax
            >

                <?= Security::csrfField() ?>

                <input
                    type="hidden"
                    name="order_id"
                    value="<?= $orderId ?>"
                >

                <div class="account-field">

                    <label for="cancellation-reason">
                        Reason for Cancellation *
                    </label>

                    <textarea
                        id="cancellation-reason"
                        name="reason"
                        maxlength="500"
                        rows="4"
                        required
                    ></textarea>

                </div>

                <div
                    class="account-form-feedback"
                    data-account-form-feedback
                    role="status"
                    aria-live="polite"
                    hidden
                ></div>

                <div class="account-form__actions">

                    <button
                        type="button"
                        class="btn btn-outline"
                        data-account-dialog-close
                    >
                        Keep Order
                    </button>

                    <button
                        type="submit"
                        class="btn account-danger-button"
                    >
                        Submit Request
                    </button>

                </div>

            </form>

        </dialog>

    <?php endif; ?>

<?php endif; ?>
<?php endif; ?>

<?php if ($activeTab === 'appointments'): ?>

<section class="account-section">

    <div class="account-section-header">
        <div>
            <h2>My Appointments</h2>
            <p>Manage your pet-care appointments.</p>
        </div>

        <a href="<?= e(url('services')) ?>"
           class="btn btn-primary">
            <i data-lucide="calendar-plus"></i>
            Book Appointment
        </a>
    </div>

    <!-- STATUS FILTER -->

    <form method="GET"
          action="<?= e(BASE_URL . '/') ?>"
          class="account-filter">

        <input type="hidden"
               name="page"
               value="account_appointments">

        <label for="appointment-status">Status</label>

        <select name="status" id="appointment-status">

            <?php foreach ([
                '' => 'All appointments',
                'pending' => 'Pending',
                'confirmed' => 'Confirmed',
                'reschedule_requested' => 'Reschedule requested',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled',
                'declined' => 'Declined',
                'no_show' => 'Missed'
            ] as $value => $label): ?>

                <option value="<?= e($value) ?>"
                    <?= ($statusFilter ?? '') === $value
                        ? 'selected' : '' ?>>

                    <?= e($label) ?>

                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit" class="btn btn-outline">
            Filter
        </button>

    </form>

    <?php if (empty($appointments)): ?>

        <div class="account-empty-state">
            <i data-lucide="calendar-days"></i>
            <h3>No appointments found</h3>
            <p>Your appointment history will appear here.</p>

            <a href="<?= e(url('services')) ?>"
               class="btn btn-primary">
                Explore Services
            </a>
        </div>

    <?php else: ?>

        <div class="account-record-list">

            <?php foreach ($appointments as $appointment): ?>

                <?php
                $appointmentId = (int) $appointment['id'];
                $status = $appointment['status'];

                $confirmedSchedule = strtotime(
                    ($appointment['confirmed_date'] ?? '')
                    . ' '
                    . ($appointment['confirmed_time'] ?? '')
                );

                $canReschedule =
                    !empty($appointment['confirmed_date']) &&
                    !empty($appointment['confirmed_time']) &&
                    $confirmedSchedule > time() &&
                    in_array($status, [
                        'confirmed',
                        'reschedule_requested'
                    ], true);

                $canCancel =
                    $status === 'pending' || $canReschedule;
                ?>

                <article class="account-record-card">

                    <div class="account-record-header">

                        <div>
                            <span class="account-record-reference">
                                <?= e($appointment['appointment_number']) ?>
                            </span>

                            <h3>
                                <?= e($appointment['service_name']) ?>
                            </h3>
                        </div>

                        <span class="account-status"
                              data-status="<?= e($status) ?>">
                            <?= e(ucwords(str_replace('_', ' ', $status))) ?>
                        </span>

                    </div>

                    <div class="account-record-grid">

                        <div>
                            <span>Pet</span>
                            <strong>
                                <?= e($appointment['pet_name']
                                    ?? 'Not specified') ?>
                            </strong>
                        </div>

                        <div>
                            <span>Requested date</span>
                            <strong>
                                <?= e($appointment['preferred_date'] ?? '—') ?>
                            </strong>
                        </div>

                        <div>
                            <span>Requested time</span>
                            <strong>
                                <?= e(substr(
                                    $appointment['preferred_time'] ?? '',
                                    0,
                                    5
                                )) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Confirmed schedule</span>
                            <strong>
                                <?php if (!empty($appointment['confirmed_date'])): ?>

                                    <?= e($appointment['confirmed_date']) ?>
                                    <?= e(substr(
                                        $appointment['confirmed_time'] ?? '',
                                        0,
                                        5
                                    )) ?>

                                <?php else: ?>

                                    Not confirmed

                                <?php endif; ?>
                            </strong>
                        </div>

                        <div>
                            <span>Price</span>

                            <strong>
                                <?php
                                $appointmentPrice =
                                    $appointment['final_price']
                                    ?? $appointment['quoted_price']
                                    ?? null;
                                ?>

                                <?= $appointmentPrice !== null
                                    ? e('GH₵ ' . number_format(
                                        (float) $appointmentPrice, 2
                                    ))
                                    : 'Awaiting quotation' ?>
                            </strong>
                        </div>

                    </div>

                    <?php if (!empty($appointment['customer_notes'])): ?>

                        <div class="account-record-note">
                            <strong>Your notes</strong>
                            <p>
                                <?= nl2br(e($appointment['customer_notes'])) ?>
                            </p>
                        </div>

                    <?php endif; ?>

                    <?php if ($status === 'reschedule_requested'): ?>

                        <p class="account-notice">
                            Your original appointment remains reserved
                            until the new schedule is confirmed.
                        </p>

                    <?php endif; ?>

                    <?php if (!empty($appointment['cancellation_reason'])): ?>

                        <div class="account-record-note">
                            <strong>Cancellation reason</strong>
                            <p>
                                <?= e($appointment['cancellation_reason']) ?>
                            </p>
                        </div>

                    <?php endif; ?>

                    <div class="account-record-actions">

                        <?php if ($canReschedule): ?>

                            <details class="account-action-panel">

                                <summary>Request reschedule</summary>

                                <form method="POST"
                                      action="<?= e(url('reschedule_appointment')) ?>"
                                      data-account-async-form>

                                    <?= Security::csrfField() ?>

                                    <input type="hidden"
                                           name="appointment_id"
                                           value="<?= $appointmentId ?>">

                                    <label>
                                        New preferred date

                                        <input type="date"
                                               name="preferred_date"
                                               min="<?= date('Y-m-d') ?>"
                                               required>
                                    </label>

                                    <label>
                                        New preferred time

                                        <input type="time"
                                               name="preferred_time"
                                               required>
                                    </label>

                                    <label>
                                        Additional notes

                                        <textarea name="customer_notes"
                                                  maxlength="2000"
                                                  rows="3"></textarea>
                                    </label>

                                    <p data-account-feedback
                                       role="status"
                                       hidden></p>

                                    <button type="submit"
                                            class="btn btn-primary">
                                        Submit Request
                                    </button>

                                </form>

                            </details>

                        <?php endif; ?>

                        <?php if ($canCancel): ?>

                            <details class="account-action-panel">

                                <summary>Cancel appointment</summary>

                                <form method="POST"
                                      action="<?= e(url('cancel_appointment')) ?>"
                                      data-account-async-form
                                      data-account-confirm="Cancel this appointment?">

                                    <?= Security::csrfField() ?>

                                    <input type="hidden"
                                           name="appointment_id"
                                           value="<?= $appointmentId ?>">

                                    <label>
                                        Cancellation reason

                                        <textarea name="reason"
                                                  maxlength="500"
                                                  rows="3"
                                                  required></textarea>
                                    </label>

                                    <p data-account-feedback
                                       role="status"
                                       hidden></p>

                                    <button type="submit"
                                            class="btn btn-outline">
                                        Confirm Cancellation
                                    </button>

                                </form>

                            </details>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <!-- PAGINATION -->

    <?php if (
        !empty($pagination['has_previous']) ||
        !empty($pagination['has_next'])
    ): ?>

        <nav class="account-pagination"
             aria-label="Appointment pages">

            <?php if (!empty($pagination['has_previous'])): ?>

                <a href="<?= e(url('account_appointments', [
                    'status' => $statusFilter ?? '',
                    'p' => $pagination['current_page'] - 1
                ])) ?>"
                   class="btn btn-outline">
                    Previous
                </a>

            <?php endif; ?>

            <span>
                Page <?= (int) $pagination['current_page'] ?>
            </span>

            <?php if (!empty($pagination['has_next'])): ?>

                <a href="<?= e(url('account_appointments', [
                    'status' => $statusFilter ?? '',
                    'p' => $pagination['current_page'] + 1
                ])) ?>"
                   class="btn btn-outline">
                    Next
                </a>

            <?php endif; ?>

        </nav>

    <?php endif; ?>

</section>
<?php elseif ($activeTab === 'training'): ?>

<section class="account-section">

    <div class="account-section-header">
        <div>
            <h2>My Training</h2>
            <p>Manage your pet-care training enrolments.</p>
        </div>

        <a href="<?= e(url('training')) ?>"
           class="btn btn-primary">
            Explore Training
        </a>
    </div>

    <?php if (empty($enrollments)): ?>

        <div class="account-empty-state">
            <i data-lucide="graduation-cap"></i>
            <h3>No training enrolments yet</h3>
            <p>Discover programmes for you and your pets.</p>

            <a href="<?= e(url('training')) ?>"
               class="btn btn-primary">
                Browse Programmes
            </a>
        </div>

    <?php else: ?>

        <div class="account-record-list">

            <?php foreach ($enrollments as $enrollment): ?>

                <?php
                $status = $enrollment['status'];

                $meetingLink = $enrollment['meeting_link'] ?? '';

                $meetingParts = parse_url($meetingLink);

                $validMeetingLink =
                    filter_var($meetingLink, FILTER_VALIDATE_URL) &&
                    is_array($meetingParts) &&
                    ($meetingParts['scheme'] ?? '') === 'https' &&
                    !empty($meetingParts['host']) &&
                    !isset($meetingParts['user']) &&
                    !isset($meetingParts['pass']);

                $canJoin =
                    $validMeetingLink &&
                    in_array($status, [
                        'confirmed',
                        'in_progress'
                    ], true);
                ?>

                <article class="account-record-card">

                    <div class="account-record-header">

                        <div>
                            <span class="account-record-reference">
                                Enrolment #<?= (int) $enrollment['id'] ?>
                            </span>

                            <h3>
                                <?= e($enrollment['training_title']) ?>
                            </h3>
                        </div>

                        <span class="account-status"
                              data-status="<?= e($status) ?>">
                            <?= e(ucwords(str_replace('_', ' ', $status))) ?>
                        </span>

                    </div>

                    <div class="account-record-grid">

                        <div>
                            <span>Pet</span>
                            <strong>
                                <?= e($enrollment['pet_name']
                                    ?? 'Not specified') ?>
                            </strong>
                        </div>

                        <div>
                            <span>Training mode</span>
                            <strong>
                                <?= e(ucwords(str_replace(
                                    '_',
                                    ' ',
                                    $enrollment['mode'] ?? ''
                                ))) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Preferred date</span>
                            <strong>
                                <?= e($enrollment['preferred_date']
                                    ?? 'Flexible') ?>
                            </strong>
                        </div>

                        <div>
                            <span>Confirmed schedule</span>
                            <strong>
                                <?= e($enrollment['confirmed_date']
                                    ?? 'Awaiting confirmation') ?>

                                <?= e(substr(
                                    $enrollment['confirmed_time'] ?? '',
                                    0,
                                    5
                                )) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Programme fee</span>
                            <strong>
                                <?= isset($enrollment['agreed_price'])
                                    ? e('GH₵ ' . number_format(
                                        (float) $enrollment['agreed_price'],
                                        2
                                    ))
                                    : 'Not confirmed' ?>
                            </strong>
                        </div>

                        <?php if (!empty($enrollment['location'])): ?>

                            <div>
                                <span>Location</span>
                                <strong>
                                    <?= e($enrollment['location']) ?>
                                </strong>
                            </div>

                        <?php endif; ?>

                    </div>

                    <?php if (!empty($enrollment['customer_notes'])): ?>

                        <div class="account-record-note">
                            <strong>Your notes</strong>
                            <p>
                                <?= nl2br(e($enrollment['customer_notes'])) ?>
                            </p>
                        </div>

                    <?php endif; ?>

                    <div class="account-record-actions">

                        <?php if ($canJoin): ?>

                            <a href="<?= e($meetingLink) ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-primary">

                                <i data-lucide="video"></i>
                                Join Training

                            </a>

                        <?php endif; ?>

                        <?php if (in_array($status, [
                            'pending',
                            'confirmed'
                        ], true)): ?>

                            <form method="POST"
                                  action="<?= e(url('training_cancel')) ?>"
                                  data-account-async-form
                                  data-account-confirm="Cancel this training enrolment?">

                                <?= Security::csrfField() ?>

                                <input type="hidden"
                                       name="enrollment_id"
                                       value="<?= (int) $enrollment['id'] ?>">

                                <p data-account-feedback
                                   role="status"
                                   hidden></p>

                                <button type="submit"
                                        class="btn btn-outline">
                                    Cancel Enrolment
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>
<?php elseif ($activeTab === 'pharmacy'): ?>

<section class="account-section">

    <div class="account-section-header">

        <div>
            <h2>My Pharmacy Requests</h2>
            <p>Track requests requiring professional approval.</p>
        </div>

        <a href="<?= e(url('pharmacy')) ?>"
           class="btn btn-primary">
            Visit Pharmacy
        </a>

    </div>

    <div class="account-notice">
        <i data-lucide="shield-check"></i>

        Pharmacy approval does not automatically complete
        a purchase. Our team will guide you through the
        next steps.
    </div>

    <?php if (empty($requests)): ?>

        <div class="account-empty-state">

            <i data-lucide="pill"></i>

            <h3>No pharmacy requests</h3>

            <p>Your professional approval requests will appear here.</p>

            <a href="<?= e(url('pharmacy')) ?>"
               class="btn btn-primary">
                Browse Pharmacy
            </a>

        </div>

    <?php else: ?>

        <div class="account-record-list">

            <?php foreach ($requests as $request): ?>

                <?php
                $status = $request['status'];

                $pharmacyMessages = [
                    'pending' => 'Your request is awaiting professional review.',
                    'approved' => 'Your request has been approved. Contact our team for the next steps.',
                    'declined' => 'Your request was not approved. Contact our team for assistance.',
                    'expired' => 'Your approval is no longer valid.',
                    'fulfilled' => 'Your pharmacy request has been fulfilled.'
                ];
                ?>

                <article class="account-record-card">

                    <div class="account-record-header">

                        <div>

                            <span class="account-record-reference">
                                Request #<?= (int) $request['id'] ?>
                            </span>

                            <h3>
                                <?= e($request['product_name']) ?>
                            </h3>

                        </div>

                        <span class="account-status"
                              data-status="<?= e($status) ?>">

                            <?= e(ucwords(str_replace('_', ' ', $status))) ?>

                        </span>

                    </div>

                    <div class="account-record-grid">

                        <div>
                            <span>Requested quantity</span>
                            <strong>
                                <?= (int) $request['quantity'] ?>
                            </strong>
                        </div>

                        <div>
                            <span>Pet</span>
                            <strong>
                                <?= e($request['pet_name']
                                    ?? 'Not specified') ?>
                            </strong>
                        </div>

                        <div>
                            <span>Submitted on</span>
                            <strong>
                                <?= e(date(
                                    'd M Y',
                                    strtotime($request['created_at'])
                                )) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Reviewed on</span>
                            <strong>
                                <?= !empty($request['reviewed_at'])
                                    ? e(date(
                                        'd M Y',
                                        strtotime($request['reviewed_at'])
                                    ))
                                    : 'Awaiting review' ?>
                            </strong>
                        </div>

                        <?php if (!empty($request['expires_at'])): ?>

                            <div>
                                <span>Approval expiry</span>
                                <strong>
                                    <?= e(date(
                                        'd M Y, g:i A',
                                        strtotime($request['expires_at'])
                                    )) ?>
                                </strong>
                            </div>

                        <?php endif; ?>

                    </div>

                    <?php if (!empty($request['customer_message'])): ?>

                        <div class="account-record-note">

                            <strong>Your message</strong>

                            <p>
                                <?= nl2br(e($request['customer_message'])) ?>
                            </p>

                        </div>

                    <?php endif; ?>

                    <div class="account-notice">

                        <?= e($pharmacyMessages[$status]
                            ?? 'Contact our team for assistance.') ?>

                    </div>

                    <div class="account-record-actions">

                        <a href="<?= e(url('contact', [
                            'subject' => 'Pharmacy assistance'
                        ])) ?>"
                           class="btn btn-outline">

                            <i data-lucide="message-circle"></i>
                            Contact Our Team

                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>
<?php elseif ($activeTab === 'pet_inquiries'): ?>

<section class="account-section">

    <div class="account-section-header">

        <div>
            <h2>My Pet Enquiries</h2>
            <p>Track your enquiries and pet reservations.</p>
        </div>

        <a href="<?= e(url('pets')) ?>"
           class="btn btn-primary">
            Explore Pets
        </a>

    </div>

    <?php if (empty($inquiries)): ?>

        <div class="account-empty-state">

            <i data-lucide="paw-print"></i>

            <h3>No pet enquiries yet</h3>

            <p>Find your next companion and send us an enquiry.</p>

            <a href="<?= e(url('pets')) ?>"
               class="btn btn-primary">
                Meet Our Pets
            </a>

        </div>

    <?php else: ?>

        <div class="account-record-list">

            <?php foreach ($inquiries as $inquiry): ?>

                <?php
                $status = $inquiry['status'];

                $inquiryMessages = [
                    'pending' => 'Your enquiry is awaiting review.',
                    'responded' => 'Our team has responded to your enquiry.',
                    'approved' => 'Your enquiry has been approved. Contact our team to arrange the next steps.',
                    'declined' => 'Your enquiry could not be approved.',
                    'closed' => 'This enquiry has been closed.'
                ];
                ?>

                <article class="account-record-card">

                    <div class="account-record-header">

                        <div>

                            <span class="account-record-reference">
                                Enquiry #<?= (int) $inquiry['id'] ?>
                            </span>

                            <h3>
                                <?= e($inquiry['pet_name']) ?>
                            </h3>

                        </div>

                        <span class="account-status"
                              data-status="<?= e($status) ?>">

                            <?= e(ucwords(str_replace('_', ' ', $status))) ?>

                        </span>

                    </div>

                    <div class="account-record-grid">

                        <div>
                            <span>Species</span>
                            <strong>
                                <?= e(ucfirst($inquiry['species'] ?? '')) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Breed</span>
                            <strong>
                                <?= e($inquiry['breed'] ?? 'Not specified') ?>
                            </strong>
                        </div>

                        <div>
                            <span>Current listing price</span>
                            <strong>
                                <?= isset($inquiry['price'])
                                    ? e('GH₵ ' . number_format(
                                        (float) $inquiry['price'], 2
                                    ))
                                    : 'Contact us' ?>
                            </strong>
                        </div>

                        <div>
                            <span>Enquiry date</span>
                            <strong>
                                <?= e(date(
                                    'd M Y',
                                    strtotime($inquiry['created_at'])
                                )) ?>
                            </strong>
                        </div>

                        <div>
                            <span>Pet availability</span>
                            <strong>
                                <?= e(ucfirst(
                                    $inquiry['pet_status'] ?? 'Unknown'
                                )) ?>
                            </strong>
                        </div>

                    </div>

                    <div class="account-record-note">

                        <strong>Your enquiry</strong>

                        <p>
                            <?= nl2br(e($inquiry['message'])) ?>
                        </p>

                    </div>

                    <?php if (!empty($inquiry['admin_response'])): ?>

                        <div class="account-team-response">

                            <div class="account-response-heading">

                                <i data-lucide="message-circle"></i>

                                <strong>Response from our team</strong>

                            </div>

                            <p>
                                <?= nl2br(e($inquiry['admin_response'])) ?>
                            </p>

                            <?php if (!empty($inquiry['responded_at'])): ?>

                                <small>
                                    <?= e(date(
                                        'd M Y, g:i A',
                                        strtotime($inquiry['responded_at'])
                                    )) ?>
                                </small>

                            <?php endif; ?>

                        </div>

                    <?php endif; ?>

                    <div class="account-notice">

                        <?= e($inquiryMessages[$status]
                            ?? 'Contact our team for assistance.') ?>

                    </div>

                    <div class="account-record-actions">

                        <?php if (in_array(
                            $inquiry['pet_status'] ?? '',
                            ['available', 'reserved', 'sold'],
                            true
                        )): ?>

                            <a href="<?= e(url('pet_details', [
                                'id' => (int) $inquiry['pet_listing_id']
                            ])) ?>"
                               class="btn btn-outline">

                                View Pet

                            </a>

                        <?php endif; ?>

                        <a href="<?= e(url('contact', [
                            'subject' => 'Pet enquiry'
                        ])) ?>"
                           class="btn btn-outline">

                            Contact Our Team

                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>

<?php endif; ?>

<!-- END OF PART C -->
 <!-- ========================================
     PART D: NOTIFICATIONS AND SECURITY
========================================= -->

<?php if ($activeTab === 'addresses'): ?>
    <?php require __DIR__ . '/addresses.php'; ?>
<?php endif; ?>

<?php if ($activeTab === 'notifications'): ?>

<?php

$notificationRecords = $notifications ?? [];

$notificationIcons = [
    'order' => 'package',
    'payment' => 'credit-card',
    'appointment' => 'calendar-days',
    'training' => 'graduation-cap',
    'pet_inquiry' => 'paw-print',
    'pharmacy' => 'pill',
    'promotion' => 'tag',
    'account' => 'user-round',
    'support' => 'headset',
    'general' => 'bell'
];

$allowedNotificationRoutes = [
    'account',
    'account_profile',
    'account_orders',
    'account_order_details',
    'account_appointments',
    'account_training',
    'account_pharmacy',
    'account_pet_inquiries',
    'account_security',
    'account_notifications',
    'community',
    'reviews',
    'shop',
    'holiday_deals',
    'promotion_details',
    'help_centre'
];

$safeNotificationUrl = static function ($value)
    use ($allowedNotificationRoutes) {

    if (!is_string($value) || $value === '') {
        return null;
    }

    $parts = parse_url($value);
    $base = parse_url(BASE_URL);

    if (!is_array($parts) || !is_array($base)) {
        return null;
    }

    if (
        ($parts['scheme'] ?? '') !== ($base['scheme'] ?? '') ||
        ($parts['host'] ?? '') !== ($base['host'] ?? '') ||
        ($parts['port'] ?? null) !== ($base['port'] ?? null) ||
        isset($parts['user']) ||
        isset($parts['pass'])
    ) {
        return null;
    }

    parse_str($parts['query'] ?? '', $parameters);

    $route = $parameters['page'] ?? '';

    if (!in_array($route, $allowedNotificationRoutes, true)) {
        return null;
    }

    $safeParameters = [];

    if (
        isset($parameters['id']) &&
        is_string($parameters['id']) &&
        ctype_digit($parameters['id']) &&
        (int) $parameters['id'] > 0
    ) {
        $safeParameters['id'] = (int) $parameters['id'];
    }

    return url($route, $safeParameters);
};

?>

<section class="account-panel"
         data-notifications-panel>

    <div class="account-panel__heading">

        <div>

            <h3>Your Notifications</h3>

            <p>
                Stay updated on your orders, bookings
                and account activity.
            </p>

        </div>

        <span class="account-status account-status--warning">

            <span data-notification-unread-total>
                <?= $unreadNotifications ?>
            </span>

            unread

        </span>

    </div>

    <div class="account-notification-toolbar">

        <button
            type="button"
            class="btn btn-outline"
            data-notification-operation="read_all"
            <?= $unreadNotifications === 0 ? 'disabled' : '' ?>
        >
            <i data-lucide="check-check"></i>
            Mark All as Read
        </button>

        <button
            type="button"
            class="btn btn-outline account-danger-button"
            data-notification-operation="delete_read"
        >
            <i data-lucide="trash-2"></i>
            Clear Read
        </button>

    </div>

    <div
        class="account-form-feedback"
        data-notification-feedback
        role="status"
        aria-live="polite"
        hidden
    ></div>

    <?php if (empty($notificationRecords)): ?>

        <?php

        $accountEmpty(
            'bell',
            'No notifications yet',
            'Important updates about your account will appear here.'
        );

        ?>

    <?php else: ?>

        <div class="account-notification-list"
             data-notification-list>

            <?php foreach ($notificationRecords as $notification): ?>

                <?php

                $notificationId = (int) $notification['id'];

                $isRead = (int) $notification['is_read'] === 1;

                $notificationType =
                    $notification['type'] ?? 'general';

                $notificationIcon =
                    $notificationIcons[$notificationType]
                    ?? 'bell';

                $notificationUrl = $safeNotificationUrl(
                    $notification['action_url'] ?? ''
                );

                ?>

                <article
                    class="account-notification
                        <?= !$isRead ? 'is-unread' : '' ?>"
                    data-notification-id="<?= $notificationId ?>"
                    data-notification-read="<?= $isRead ? '1' : '0' ?>"
                >

                    <div class="account-notification__icon">

                        <i data-lucide="<?= e($notificationIcon) ?>"
                           aria-hidden="true"></i>

                    </div>

                    <div class="account-notification__body">

                        <div class="account-notification__heading">

                            <h4>
                                <?= e($notification['title']) ?>
                            </h4>

                            <span
                                class="account-unread-dot"
                                data-notification-unread-dot
                                aria-label="Unread notification"
                                <?= $isRead ? 'hidden' : '' ?>
                            ></span>

                        </div>

                        <p>
                            <?= nl2br(e($notification['message'])) ?>
                        </p>

                        <small>

                            <?= e($accountDate(
                                $notification['created_at'],
                                'd M Y, g:i A'
                            )) ?>

                            &middot;

                            <?= e(ucwords(str_replace(
                                '_',
                                ' ',
                                $notificationType
                            ))) ?>

                        </small>

                        <div class="account-notification__actions">

                            <?php if ($notificationUrl): ?>

                                <a
                                    href="<?= e($notificationUrl) ?>"
                                    class="account-text-link"
                                    data-notification-open
                                >
                                    View Details
                                    <i data-lucide="arrow-right"></i>
                                </a>

                            <?php endif; ?>

                            <button
                                type="button"
                                class="account-text-link"
                                data-notification-operation="<?= $isRead
                                    ? 'unread' : 'read' ?>"
                                data-notification-toggle
                            >

                                <?= $isRead
                                    ? 'Mark as Unread'
                                    : 'Mark as Read' ?>

                            </button>

                            <button
                                type="button"
                                class="account-text-link account-danger-button"
                                data-notification-operation="delete"
                            >
                                Delete
                            </button>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <div
        class="account-empty"
        data-notifications-empty
        hidden
    >

        <div class="account-empty__icon">
            <i data-lucide="bell"></i>
        </div>

        <h3>No notifications to display</h3>

        <p>New account updates will appear here.</p>

    </div>

</section>

<?php endif; ?>


<!-- ========================================
 ACCOUNT SECURITY
========================================= -->

<?php if ($activeTab === 'security'): ?>

<section class="account-panel">

    <div class="account-panel__heading">

        <div>

            <h3>Change Password</h3>

            <p>
                Protect your account with a strong,
                unique password.
            </p>

        </div>

        <i data-lucide="shield-check"
           aria-hidden="true"></i>

    </div>

    <form
        method="POST"
        action="<?= e(url('change_password')) ?>"
        class="account-form"
        data-account-password-form
    >

        <?= Security::csrfField() ?>

        <div class="account-field">

            <label for="current-password">
                Current Password *
            </label>

            <div class="account-password-input">

                <input
                    type="password"
                    id="current-password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                >

                <button
                    type="button"
                    data-account-password-toggle="current-password"
                    aria-label="Show current password"
                    aria-pressed="false"
                >
                    <i data-lucide="eye"></i>
                </button>

            </div>

        </div>

        <div class="account-field">

            <label for="new-password">
                New Password *
            </label>

            <div class="account-password-input">

                <input
                    type="password"
                    id="new-password"
                    name="password"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    aria-describedby="password-requirements"
                    data-account-new-password
                    required
                >

                <button
                    type="button"
                    data-account-password-toggle="new-password"
                    aria-label="Show new password"
                    aria-pressed="false"
                >
                    <i data-lucide="eye"></i>
                </button>

            </div>

            <div
                class="account-password-strength"
                data-password-strength
                hidden
            >

                <div class="account-password-strength__track">

                    <span data-password-strength-bar></span>

                </div>

                <small data-password-strength-label></small>

            </div>

        </div>

        <div class="account-field">

            <label for="confirm-new-password">
                Confirm New Password *
            </label>

            <div class="account-password-input">

                <input
                    type="password"
                    id="confirm-new-password"
                    name="password_confirmation"
                    minlength="8"
                    maxlength="72"
                    autocomplete="new-password"
                    data-account-password-confirmation
                    required
                >

                <button
                    type="button"
                    data-account-password-toggle="confirm-new-password"
                    aria-label="Show password confirmation"
                    aria-pressed="false"
                >
                    <i data-lucide="eye"></i>
                </button>

            </div>

            <small
                data-password-match-feedback
                aria-live="polite"
                hidden
            ></small>

        </div>

        <div class="account-notice"
             id="password-requirements">

            <strong>Password Requirements</strong>

            <ul>

                <li>Between 8 and 72 bytes.</li>

                <li>
                    Must be different from your current password.
                </li>

                <li>
                    New password and confirmation must match.
                </li>

            </ul>

            <p>
                For better security, use a long password
                with a combination of letters, numbers
                and symbols.
            </p>

        </div>

        <div
            class="account-form-feedback"
            data-account-password-feedback
            role="status"
            aria-live="polite"
            hidden
        ></div>

        <div class="account-form__actions">

            <button
                type="reset"
                class="btn btn-outline"
            >
                Clear
            </button>

            <button
                type="submit"
                class="btn btn-primary"
                data-account-password-submit
            >
                <i data-lucide="lock-keyhole"></i>
                Update Password
            </button>

        </div>

    </form>

</section>


<!-- ACCOUNT SECURITY INFORMATION -->

<section class="account-panel">

    <div class="account-panel__heading">

        <div>

            <h3>Security Information</h3>

            <p>Review your account security details.</p>

        </div>

    </div>

    <dl class="account-detail-list">

        <div>

            <dt>Registered Email</dt>

            <dd><?= e($customerEmail) ?></dd>

        </div>

        <div>

            <dt>Email Verification</dt>

            <dd>

                <?php if (!empty(
                    $customer['email_verified_at']
                )): ?>

                    <span class="account-status account-status--success">
                        Verified
                    </span>

                <?php else: ?>

                    <span class="account-status account-status--warning">
                        Not Verified
                    </span>

                <?php endif; ?>

            </dd>

        </div>

        <div>

            <dt>Account Status</dt>

            <dd>

                <?= $accountStatus(
                    $customer['status'] ?? ''
                ) ?>

            </dd>

        </div>

        <div>

            <dt>Last Login</dt>

            <dd>

                <?= e($accountDate(
                    $customer['last_login'] ?? null,
                    'd M Y, g:i A'
                )) ?>

            </dd>

        </div>

    </dl>

</section>


<!-- SECURITY ASSISTANCE -->

<section class="account-support-banner">

    <div>

        <i data-lucide="shield-alert"
           aria-hidden="true"></i>

        <h3>Concerned About Your Account?</h3>

        <p>
            Contact our support team if you notice
            unfamiliar activity or need assistance
            securing your account.
        </p>

    </div>

    <a
        href="<?= e(url('contact', [
            'subject' => 'Account assistance'
        ])) ?>"
        class="btn btn-outline"
    >
        Contact Support
    </a>

</section>


<!-- LOGOUT -->

<section class="account-panel">

    <div class="account-panel__heading">

        <div>

            <h3>Sign Out</h3>

            <p>
                End your current session securely.
            </p>

        </div>

    </div>

    <form
        method="POST"
        action="<?= e(url('logout')) ?>"
    >

        <?= Security::csrfField() ?>

        <button
            type="submit"
            class="btn btn-outline account-danger-button"
        >
            <i data-lucide="log-out"></i>
            Sign Out
        </button>

    </form>

</section>

<?php endif; ?>

<!-- END OF PART D -->
<!-- END OF CUSTOMER DASHBOARD -->