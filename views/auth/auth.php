
<?php
/**
 * brandenpets
 * SINGLE AUTHENTICATION INTERFACE
 */

$authModes = [
    'login',
    'register',
    'forgot_password',
    'reset_password'
];

$authMode = $mode
    ?? $authMode
    ?? $_GET['page']
    ?? 'login';

if (!in_array($authMode, $authModes, true)) {
    $authMode = 'login';
}

$authErrors = $errors ?? [];
$authOld = $old ?? $oldInput ?? [];

$authErrors = is_array($authErrors)
    ? $authErrors
    : [];

$authOld = is_array($authOld)
    ? $authOld
    : [];

$authToken = $token ?? $_GET['token'] ?? '';

$authToken = is_string($authToken)
    ? $authToken
    : '';

$authTitles = [
    'login' => [
        'eyebrow' => 'WELCOME BACK',
        'title' => 'Hello again.',
        'description' =>
            'Sign in to your brandenpets account.'
    ],

    'register' => [
        'eyebrow' => 'JOIN OUR FAMILY',
        'title' => 'Let’s get acquainted.',
        'description' =>
            'Create an account and discover a world of pet care.'
    ],

    'forgot_password' => [
        'eyebrow' => 'ACCOUNT RECOVERY',
        'title' => 'Forgot your password?',
        'description' =>
            'Enter your email address to request a password reset link.'
    ],

    'reset_password' => [
        'eyebrow' => 'A FRESH START',
        'title' => 'Create a new password.',
        'description' =>
            'Choose a secure password for your account.'
    ]
];

$authHeading = $authTitles[$authMode];

$authValue = static function (
    $field
) use ($authOld) {

    $value = $authOld[$field] ?? '';

    return is_scalar($value)
        ? e((string) $value)
        : '';
};

$authError = static function (
    $field
) use ($authErrors) {

    $error = $authErrors[$field] ?? '';

    if (is_array($error)) {
        $error = reset($error);
    }

    if (is_string($error) && $error !== '') {

        echo '<span class="auth-field-error">'
            . e($error)
            . '</span>';
    }
};
?>

<div class="auth-page" data-auth-page>

    <div class="auth-shell">

        <!-- =================================
             LEFT: BRAND EXPERIENCE
        ================================== -->

        <aside class="auth-visual">

            <img
                class="auth-visual__image"
                src="<?= e(
                    asset('images/auth/auth-cover.jpg')
                ) ?>"
                alt="A loving moment between a pet and its owner"
            >

            <div class="auth-visual__overlay"></div>

            <div class="auth-visual__top">

                <span class="auth-brand-label">branden<span class="brand__accent">pets</span></span>

                <span class="auth-visual__tag">
                    MADE FOR PET LOVERS
                </span>

            </div>

            <div class="auth-visual__content">

                <span class="auth-visual__eyebrow">
                    MORE THAN A PET STORE
                </span>

                <h2>
                    Little paws.
                    <em>Big love.</em>
                </h2>

                <p>
                    Thoughtful care, happy companions
                    and everything in between.
                </p>

                <div class="auth-visual__features">

                    <span>Pet Essentials</span>
                    <span>Expert Care</span>
                    <span>Happy Pets</span>

                </div>

            </div>

        </aside>


        <!-- =================================
             RIGHT: AUTHENTICATION PANEL
        ================================== -->

        <section class="auth-panel">

            <div class="auth-panel__top">

                <a
                    href="<?= e(url('home')) ?>"
                    class="auth-back"
                >
                    <span aria-hidden="true">&#8592;</span>
                    Back to website
                </a>

                <?php if ($authMode === 'login'): ?>

                    <a
                        href="<?= e(url('register')) ?>"
                        class="auth-top-link"
                    >
                        Create account
                    </a>

                <?php else: ?>

                    <a
                        href="<?= e(url('login')) ?>"
                        class="auth-top-link"
                    >
                        Sign in
                    </a>

                <?php endif; ?>

            </div>


            <div class="auth-panel__body">

                <div class="auth-form-wrapper">

                    <!-- FORM HEADING -->

                    <div class="auth-heading">

                        <span class="auth-eyebrow">

                            <?= e(
                                $authHeading['eyebrow']
                            ) ?>

                        </span>

                        <h1>

                            <?= e(
                                $authHeading['title']
                            ) ?>

                        </h1>

                        <p>

                            <?= e(
                                $authHeading['description']
                            ) ?>

                        </p>

                    </div>


                    <!-- GENERAL ERRORS -->

                    <?php if (
                        !empty($error) &&
                        is_string($error)
                    ): ?>

                        <div
                            class="auth-alert auth-alert--error"
                            role="alert"
                        >
                            <?= e($error) ?>
                        </div>

                    <?php endif; ?>

                    <?php foreach (
                        ['general', 'form', 'message']
                        as $errorKey
                    ): ?>

                        <?php if (
                            !empty($authErrors[$errorKey]) &&
                            is_string($authErrors[$errorKey])
                        ): ?>

                            <div
                                class="auth-alert auth-alert--error"
                                role="alert"
                            >
                                <?= e(
                                    $authErrors[$errorKey]
                                ) ?>
                            </div>

                        <?php endif; ?>

                    <?php endforeach; ?>


                    <!-- =========================
                         LOGIN FORM
                    ========================== -->

                    <?php if ($authMode === 'login'): ?>

                        <form
                            action="<?= e(url('login')) ?>"
                            method="POST"
                            class="auth-form"
                            data-loading-form
                        >

                            <?= Security::csrfField() ?>

                            <div class="auth-field">

                                <label for="login-email">
                                    Email address
                                </label>

                                <input
                                    type="email"
                                    id="login-email"
                                    name="email"
                                    value="<?= $authValue('email') ?>"
                                    placeholder="you@example.com"
                                    autocomplete="email"
                                    maxlength="191"
                                    required
                                >

                                <?php $authError('email'); ?>

                            </div>


                            <div class="auth-field">

                                <div class="auth-field__heading">

                                    <label for="login-password">
                                        Password
                                    </label>

                                    <a href="<?= e(
                                        url('forgot_password')
                                    ) ?>">
                                        Forgot password?
                                    </a>

                                </div>

                                <div class="auth-password">

                                    <input
                                        type="password"
                                        id="login-password"
                                        name="password"
                                        placeholder="Enter your password"
                                        autocomplete="current-password"
                                        maxlength="72"
                                        required
                                    >

                                    <button
                                        type="button"
                                        data-auth-password-toggle
                                        aria-controls="login-password"
                                        aria-pressed="false"
                                        aria-label="Show password"
                                    >
                                        Show
                                    </button>

                                </div>

                                <?php $authError('password'); ?>

                            </div>


                            <button
                                type="submit"
                                class="auth-submit"
                                data-loading-text="Signing in..."
                            >

                                Sign In

                                <span aria-hidden="true">
                                    &#8599;
                                </span>

                            </button>

                        </form>


                        <div class="auth-divider">
                            <span>New to brandenpets?</span>
                        </div>

                        <a
                            href="<?= e(url('register')) ?>"
                            class="auth-secondary"
                        >
                            Create an Account
                        </a>


                    <!-- =========================
                         REGISTRATION FORM
                    ========================== -->

                    <?php elseif (
                        $authMode === 'register'
                    ): ?>

                        <form
                            action="<?= e(url('register')) ?>"
                            method="POST"
                            class="auth-form"
                            data-loading-form
                            data-auth-registration
                        >

                            <?= Security::csrfField() ?>

                            <div class="auth-field">

                                <label for="register-name">
                                    Full name
                                </label>

                                <input
                                    type="text"
                                    id="register-name"
                                    name="name"
                                    value="<?= $authValue('name') ?>"
                                    placeholder="Enter your full name"
                                    autocomplete="name"
                                    maxlength="150"
                                    required
                                >

                                <?php $authError('name'); ?>

                            </div>


                            <div class="auth-field">

                                <label for="register-email">
                                    Email address
                                </label>

                                <input
                                    type="email"
                                    id="register-email"
                                    name="email"
                                    value="<?= $authValue('email') ?>"
                                    placeholder="you@example.com"
                                    autocomplete="email"
                                    maxlength="191"
                                    required
                                >

                                <?php $authError('email'); ?>

                            </div>


                            <div class="auth-field">

                                <label for="register-phone">

                                    Phone number

                                    <small>(Optional)</small>

                                </label>

                                <input
                                    type="tel"
                                    id="register-phone"
                                    name="phone"
                                    value="<?= $authValue('phone') ?>"
                                    placeholder="+233 XX XXX XXXX"
                                    autocomplete="tel"
                                    maxlength="30"
                                >

                                <?php $authError('phone'); ?>

                            </div>


                            <div class="auth-field">

                                <label for="register-password">
                                    Password
                                </label>

                                <div class="auth-password">

                                    <input
                                        type="password"
                                        id="register-password"
                                        name="password"
                                        placeholder="At least 8 characters"
                                        autocomplete="new-password"
                                        minlength="8"
                                        maxlength="72"
                                        required
                                    >

                                    <button
                                        type="button"
                                        data-auth-password-toggle
                                        aria-controls="register-password"
                                        aria-pressed="false"
                                        aria-label="Show password"
                                    >
                                        Show
                                    </button>

                                </div>

                                <?php $authError('password'); ?>

                            </div>


                            <div class="auth-field">

                                <label for="register-confirmation">
                                    Confirm password
                                </label>

                                <div class="auth-password">

                                    <input
                                        type="password"
                                        id="register-confirmation"
                                        name="password_confirmation"
                                        placeholder="Repeat your password"
                                        autocomplete="new-password"
                                        minlength="8"
                                        maxlength="72"
                                        required
                                    >

                                    <button
                                        type="button"
                                        data-auth-password-toggle
                                        aria-controls="register-confirmation"
                                        aria-pressed="false"
                                        aria-label="Show password"
                                    >
                                        Show
                                    </button>

                                </div>

                                <?php
                                $authError(
                                    'password_confirmation'
                                );
                                ?>

                            </div>


                            <label class="auth-checkbox">

                                <input
                                    type="checkbox"
                                    name="accept_terms"
                                    value="1"
                                    required
                                >

                                <span>
                                    I agree to the brandenpets
                                    terms and conditions and
                                    privacy policy.
                                </span>

                            </label>

                            <?php $authError('accept_terms'); ?>


                            <button
                                type="submit"
                                class="auth-submit"
                                data-loading-text="Creating account..."
                            >

                                Create My Account

                                <span aria-hidden="true">
                                    &#8599;
                                </span>

                            </button>

                            <p class="auth-note">
                                You will be asked to sign in
                                after creating your account.
                            </p>

                        </form>

                        <p class="auth-switch">

                            Already have an account?

                            <a href="<?= e(url('login')) ?>">
                                Sign in
                            </a>

                        </p>


                    <!-- =========================
                         FORGOT PASSWORD FORM
                    ========================== -->

                    <?php elseif (
                        $authMode === 'forgot_password'
                    ): ?>

                        <form
                            action="<?= e(
                                url('forgot_password')
                            ) ?>"
                            method="POST"
                            class="auth-form"
                            data-loading-form
                        >

                            <?= Security::csrfField() ?>

                            <div class="auth-field">

                                <label for="forgot-email">
                                    Email address
                                </label>

                                <input
                                    type="email"
                                    id="forgot-email"
                                    name="email"
                                    value="<?= $authValue('email') ?>"
                                    placeholder="you@example.com"
                                    autocomplete="email"
                                    maxlength="191"
                                    required
                                >

                                <?php $authError('email'); ?>

                            </div>

                            <button
                                type="submit"
                                class="auth-submit"
                                data-loading-text="Sending request..."
                            >

                                Send Reset Link

                                <span aria-hidden="true">
                                    &#8599;
                                </span>

                            </button>

                        </form>

                        <p class="auth-switch">

                            Remember your password?

                            <a href="<?= e(url('login')) ?>">
                                Back to Sign In
                            </a>

                        </p>


                    <!-- =========================
                         RESET PASSWORD FORM
                    ========================== -->

                    <?php elseif (
                        $authMode === 'reset_password'
                    ): ?>

                        <?php if (
                            preg_match(
                                '/^[a-f0-9]{64}$/D',
                                $authToken
                            ) &&
                            ($validToken ?? true)
                        ): ?>

                            <form
                                action="<?= e(
                                    url('reset_password')
                                ) ?>"
                                method="POST"
                                class="auth-form"
                                data-loading-form
                                data-auth-registration
                            >

                                <?= Security::csrfField() ?>

                                <input
                                    type="hidden"
                                    name="token"
                                    value="<?= e($authToken) ?>"
                                >

                                <div class="auth-field">

                                    <label for="reset-password">
                                        New password
                                    </label>

                                    <div class="auth-password">

                                        <input
                                            type="password"
                                            id="reset-password"
                                            name="password"
                                            placeholder="At least 8 characters"
                                            autocomplete="new-password"
                                            minlength="8"
                                            maxlength="72"
                                            required
                                        >

                                        <button
                                            type="button"
                                            data-auth-password-toggle
                                            aria-controls="reset-password"
                                            aria-pressed="false"
                                            aria-label="Show password"
                                        >
                                            Show
                                        </button>

                                    </div>

                                    <?php $authError('password'); ?>

                                </div>


                                <div class="auth-field">

                                    <label for="reset-confirmation">
                                        Confirm new password
                                    </label>

                                    <div class="auth-password">

                                        <input
                                            type="password"
                                            id="reset-confirmation"
                                            name="password_confirmation"
                                            placeholder="Repeat your new password"
                                            autocomplete="new-password"
                                            minlength="8"
                                            maxlength="72"
                                            required
                                        >

                                        <button
                                            type="button"
                                            data-auth-password-toggle
                                            aria-controls="reset-confirmation"
                                            aria-pressed="false"
                                            aria-label="Show password"
                                        >
                                            Show
                                        </button>

                                    </div>

                                    <?php
                                    $authError(
                                        'password_confirmation'
                                    );
                                    ?>

                                </div>

                                <button
                                    type="submit"
                                    class="auth-submit"
                                    data-loading-text="Updating password..."
                                >

                                    Reset Password

                                    <span aria-hidden="true">
                                        &#8599;
                                    </span>

                                </button>

                            </form>

                        <?php else: ?>

                            <div
                                class="auth-alert auth-alert--error"
                                role="alert"
                            >

                                This password reset link is
                                invalid or expired.

                            </div>

                            <a
                                href="<?= e(
                                    url('forgot_password')
                                ) ?>"
                                class="auth-secondary"
                            >
                                Request a New Link
                            </a>

                        <?php endif; ?>

                        <p class="auth-switch">

                            <a href="<?= e(url('login')) ?>">
                                Back to Sign In
                            </a>

                        </p>

                    <?php endif; ?>

                </div>

            </div>


            <!-- PANEL FOOTER -->

            <div class="auth-panel__footer">

                <span>
                    &copy; <?= date('Y') ?> brandenpets
                </span>

                <a href="<?= e(url('help_centre')) ?>">
                    Need help?
                </a>

            </div>

        </section>

    </div>

</div>
