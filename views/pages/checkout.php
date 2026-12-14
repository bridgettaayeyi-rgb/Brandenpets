
<?php

/**
 * brandenpets — CHECKOUT
 */

$checkoutCustomer = $checkout['customer'] ?? [];
$checkoutCart = $checkout['cart'] ?? [];
$checkoutItems = $checkoutCart['items'] ?? [];

$deliveryEnabled = !empty($checkout['delivery_enabled']);
$pickupEnabled = !empty($checkout['pickup_enabled']);

$deliveryFeeValue = $checkout['delivery_fee'] ?? '';

$deliveryFeeValid = preg_match(
    '/^\d{1,10}(\.\d{1,2})?$/D',
    (string) $deliveryFeeValue
);

$deliveryEnabled = $deliveryEnabled && $deliveryFeeValid;

$deliveryFee = $deliveryEnabled
    ? (float) $deliveryFeeValue
    : 0;

$selectedMethod = $deliveryEnabled
    ? 'delivery'
    : ($pickupEnabled ? 'pickup' : '');

$subtotal = (float) ($checkoutCart['subtotal'] ?? 0);
$discount = (float) ($checkoutCart['discount'] ?? 0);
$cartTotal = (float) ($checkoutCart['total'] ?? 0);

$initialFee = $selectedMethod === 'delivery'
    ? $deliveryFee
    : 0;

$initialTotal = $cartTotal + $initialFee;

$checkoutAvailable = !empty($checkoutItems);

foreach ($checkoutItems as $item) {
    if (
        empty($item['is_available']) ||
        (int) $item['quantity'] < 1 ||
        (int) $item['quantity'] > 100
    ) {
        $checkoutAvailable = false;
        break;
    }
}

$paymentGateway = new PaymentGatewayClass();
$paymentConfigured = $paymentGateway->isConfigured();

$canSubmit = $checkoutAvailable
    && $selectedMethod !== ''
    && $paymentConfigured;

$money = static function ($amount) {
    return 'GH₵ ' . number_format((float) $amount, 2);
};

$placeholder = asset(
    'images/placeholders/product-placeholder.svg'
);

$checkoutImage = static function ($path) use ($placeholder) {

    if (!is_string($path) || trim($path) === '') {
        return $placeholder;
    }

    $path = ltrim(trim($path), '/');

    if (
        str_contains($path, '..') ||
        !preg_match('/^[a-zA-Z0-9_\/. -]+$/D', $path)
    ) {
        return $placeholder;
    }

    if (
        str_starts_with($path, 'assets/') ||
        str_starts_with($path, 'uploads/')
    ) {
        return BASE_URL . '/' . $path;
    }

    return asset($path);
};

?>

<div
    class="checkout-page"
    data-checkout-page
    data-cart-total="<?= e(number_format($cartTotal, 2, '.', '')) ?>"
    data-delivery-fee="<?= e(number_format($deliveryFee, 2, '.', '')) ?>"
    data-can-submit="<?= $canSubmit ? '1' : '0' ?>"
>

    <!-- CHECKOUT HEADER -->

    <section class="checkout-hero">

        <div class="container">

            <nav class="breadcrumbs" aria-label="Breadcrumb">

                <a href="<?= e(url('home')) ?>">Home</a>

                <span>/</span>

                <a href="<?= e(url('cart')) ?>">Shopping Cart</a>

                <span>/</span>

                <span>Checkout</span>

            </nav>

            <span class="checkout-eyebrow">
                THE FINAL LITTLE STEP
            </span>

            <h1>Almost home.</h1>

            <p>
                A little happiness is on its way
                to your furry companion.
            </p>

            <div class="checkout-progress">

                <a
                    href="<?= e(url('cart')) ?>"
                    class="checkout-step is-complete"
                >
                    <span>✓</span>
                    Shopping bag
                </a>

                <div class="checkout-step-line"></div>

                <div class="checkout-step is-current">
                    <span>2</span>
                    Checkout
                </div>

                <div class="checkout-step-line"></div>

                <div class="checkout-step">
                    <span>3</span>
                    Confirmation
                </div>

            </div>

        </div>

    </section>


    <!-- CHECKOUT CONTENT -->

    <section class="checkout-section">

        <div class="container">

            <?php if (!$paymentConfigured): ?>

                <div class="checkout-alert" role="alert">
                    Online payment is currently unavailable.
                    Please try again later or contact our team.
                </div>

            <?php endif; ?>

            <?php if (!$checkoutAvailable): ?>

                <div class="checkout-alert" role="alert">

                    Some items in your shopping bag
                    are no longer available.

                    <a href="<?= e(url('cart')) ?>">
                        Review your shopping bag.
                    </a>

                </div>

            <?php endif; ?>

            <?php if (!$deliveryEnabled && !$pickupEnabled): ?>

                <div class="checkout-alert" role="alert">
                    Delivery and pickup are currently unavailable.
                    Please contact our team.
                </div>

            <?php endif; ?>


            <form
                action="<?= e(url('place_order')) ?>"
                method="POST"
                class="checkout-layout"
                data-checkout-form
            >

                <?= Security::csrfField() ?>

                <div class="checkout-main">

                    <!-- CUSTOMER INFORMATION -->

                    <section class="checkout-card">

                        <div class="checkout-card__heading">

                            <span class="checkout-number">01</span>

                            <div>
                                <h2>Contact information</h2>
                                <p>Tell us who will receive your order.</p>
                            </div>

                        </div>

                        <div class="checkout-field checkout-address-picker">
                            <?php if (!empty($checkout['addresses'])): ?>
                                <label for="saved-address">Use a saved address</label>
                                <select id="saved-address" data-saved-address>
                                    <option value="">Enter details manually</option>
                                    <?php foreach ($checkout['addresses'] as $address): ?>
                                        <option value="<?= (int) $address['id'] ?>"
                                            data-recipient-name="<?= e($address['recipient_name']) ?>"
                                            data-recipient-phone="<?= e($address['phone']) ?>"
                                            data-delivery-address="<?= e(implode(', ', array_filter([
                                                $address['address_line'], $address['city'], $address['region'],
                                                $address['country'] ?? 'Ghana'
                                            ]))) ?>"
                                            data-digital-address="<?= e($address['digital_address'] ?? '') ?>">
                                            <?= e($address['address_line'] . ', ' . $address['city']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                            <a href="<?= e(url('account_addresses')) ?>">Manage delivery addresses</a>
                        </div>

                        <div class="checkout-fields">

                            <div class="checkout-field checkout-field--full">

                                <label>Account email</label>

                                <div class="checkout-readonly">

                                    <?= e($checkoutCustomer['email'] ?? '') ?>

                                </div>

                                <small>
                                    Payment will use your registered email.
                                </small>

                            </div>

                            <div class="checkout-field">

                                <label for="recipient_name">
                                    Recipient name *
                                </label>

                                <input
                                    type="text"
                                    id="recipient_name"
                                    name="recipient_name"
                                    value="<?= e($checkoutCustomer['name'] ?? '') ?>"
                                    autocomplete="name"
                                    maxlength="150"
                                    required
                                >

                            </div>

                            <div class="checkout-field">

                                <label for="recipient_phone">
                                    Phone number *
                                </label>

                                <input
                                    type="tel"
                                    id="recipient_phone"
                                    name="recipient_phone"
                                    value="<?= e($checkoutCustomer['phone'] ?? '') ?>"
                                    placeholder="0241234567"
                                    autocomplete="tel"
                                    pattern="\+?[0-9]{9,15}"
                                    maxlength="20"
                                    required
                                >

                                <small>
                                    Enter your number without spaces.
                                </small>

                            </div>

                        </div>

                    </section>


                    <!-- DELIVERY METHOD -->

                    <section class="checkout-card">

                        <div class="checkout-card__heading">

                            <span class="checkout-number">02</span>

                            <div>
                                <h2>How should we get it to you?</h2>
                                <p>Select your preferred fulfilment method.</p>
                            </div>

                        </div>

                        <div class="checkout-methods">

                            <?php if ($deliveryEnabled): ?>

                                <label class="checkout-method">

                                    <input
                                        type="radio"
                                        name="delivery_method"
                                        value="delivery"
                                        <?= $selectedMethod === 'delivery'
                                            ? 'checked' : '' ?>
                                        required
                                    >

                                    <span class="checkout-method__body">

                                        <svg
                                            width="28"
                                            height="28"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.5"
                                            aria-hidden="true"
                                        >
                                            <path d="M2 4h13v13H2z"/>
                                            <path d="M15 9h4l3 4v4h-7"/>
                                            <circle cx="6" cy="18" r="2"/>
                                            <circle cx="18" cy="18" r="2"/>
                                        </svg>

                                        <strong>Home delivery</strong>

                                        <small>
                                            Delivered to your doorstep
                                        </small>

                                        <b><?= e($money($deliveryFee)) ?></b>

                                    </span>

                                </label>

                            <?php endif; ?>


                            <?php if ($pickupEnabled): ?>

                                <label class="checkout-method">

                                    <input
                                        type="radio"
                                        name="delivery_method"
                                        value="pickup"
                                        <?= $selectedMethod === 'pickup'
                                            ? 'checked' : '' ?>
                                        required
                                    >

                                    <span class="checkout-method__body">

                                        <svg
                                            width="28"
                                            height="28"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.5"
                                            aria-hidden="true"
                                        >
                                            <path d="M3 9l2-6h14l2 6"/>
                                            <path d="M3 9h18v12H3z"/>
                                            <path d="M9 21v-8h6v8"/>
                                        </svg>

                                        <strong>Store pickup</strong>

                                        <small>
                                            Collect your order in person
                                        </small>

                                        <b>Free</b>

                                    </span>

                                </label>

                            <?php endif; ?>

                        </div>


                        <!-- DELIVERY ADDRESS -->

                        <div
                            class="checkout-address"
                            data-checkout-address
                            <?= $selectedMethod !== 'delivery'
                                ? 'hidden' : '' ?>
                        >

                            <div class="checkout-field">

                                <label for="delivery_address">
                                    Delivery address *
                                </label>

                                <textarea
                                    id="delivery_address"
                                    name="delivery_address"
                                    placeholder="House number, street, area, city and nearby landmark"
                                    maxlength="500"
                                    rows="4"
                                    autocomplete="street-address"
                                    <?= $selectedMethod === 'delivery'
                                        ? 'required' : 'disabled' ?>
                                ></textarea>

                            </div>

                            <div class="checkout-field">

                                <label for="digital_address">
                                    GhanaPost GPS address
                                    <small>(Optional)</small>
                                </label>

                                <input
                                    type="text"
                                    id="digital_address"
                                    name="digital_address"
                                    placeholder="GA-123-4567"
                                    maxlength="30"
                                    <?= $selectedMethod !== 'delivery'
                                        ? 'disabled' : '' ?>
                                >

                            </div>

                        </div>

                        <div
                            class="checkout-pickup-note"
                            data-checkout-pickup
                            <?= $selectedMethod !== 'pickup'
                                ? 'hidden' : '' ?>
                        >

                            <strong>Collect from our store</strong>

                            <p>
                                Contact our team for collection
                                arrangements before visiting.
                            </p>

                            <a href="<?= e(url('contact')) ?>">
                                Store contact information
                            </a>

                        </div>

                        <div class="checkout-field checkout-notes">

                            <label for="customer_notes">
                                Order instructions
                                <small>(Optional)</small>
                            </label>

                            <textarea
                                id="customer_notes"
                                name="customer_notes"
                                rows="3"
                                maxlength="1000"
                                placeholder="Anything else we should know?"
                            ></textarea>

                        </div>

                    </section>


                    <!-- PAYMENT -->

                    <section class="checkout-card">

                        <div class="checkout-card__heading">

                            <span class="checkout-number">03</span>

                            <div>
                                <h2>Payment method</h2>
                                <p>Safe and convenient online payment.</p>
                            </div>

                        </div>

                        <div class="checkout-payment">

                            <div class="checkout-payment__heading">

                                <span class="checkout-payment__dot"></span>

                                <strong>Paystack</strong>

                                <span class="checkout-payment__secure">
                                    Secure payment
                                </span>

                            </div>

                            <p>
                                You will be redirected to Paystack
                                to complete your payment using an
                                available payment method.
                            </p>

                            <div class="checkout-payment__methods">

                                <span>Mobile Money</span>
                                <span>Debit / Credit Card</span>

                            </div>

                        </div>

                        <p class="checkout-payment-note">
                            Your payment credentials are entered
                            on Paystack, not on brandenpets.
                        </p>

                    </section>

                </div>


                <!-- ORDER SUMMARY -->

                <aside class="checkout-summary">

                    <span class="checkout-eyebrow">
                        YOUR LITTLE TREASURES
                    </span>

                    <h2>Order summary</h2>

                    <div class="checkout-summary__items">

                        <?php foreach ($checkoutItems as $item): ?>

                            <article class="checkout-product">

                                <div class="checkout-product__image">

                                    <img
                                        src="<?= e($checkoutImage(
                                            $item['display_image'] ?? ''
                                        )) ?>"
                                        alt="<?= e($item['product_name']) ?>"
                                        data-fallback="<?= e($placeholder) ?>"
                                        loading="lazy"
                                    >

                                    <span>
                                        <?= (int) $item['quantity'] ?>
                                    </span>

                                </div>

                                <div class="checkout-product__details">

                                    <h3>
                                        <?= e($item['product_name']) ?>
                                    </h3>

                                    <?php if (!empty($item['variant_name'])): ?>

                                        <small>
                                            <?= e($item['variant_name']) ?>
                                        </small>

                                    <?php endif; ?>

                                    <small>
                                        <?= e($money($item['unit_price'])) ?>
                                        each
                                    </small>

                                </div>

                                <strong>
                                    <?= e($money($item['line_total'])) ?>
                                </strong>

                            </article>

                        <?php endforeach; ?>

                    </div>

                    <a
                        class="checkout-edit"
                        href="<?= e(url('cart')) ?>"
                    >
                        Edit shopping bag
                    </a>

                    <div class="checkout-totals">

                        <div class="checkout-total-row">

                            <span>Subtotal</span>

                            <strong><?= e($money($subtotal)) ?></strong>

                        </div>

                        <div class="checkout-total-row">

                            <span>Discount</span>

                            <strong class="checkout-discount">
                                − <?= e($money($discount)) ?>
                            </strong>

                        </div>

                        <div class="checkout-total-row">

                            <span>Delivery fee</span>

                            <strong data-checkout-delivery-fee>
                                <?= e($money($initialFee)) ?>
                            </strong>

                        </div>

                    </div>

                    <div class="checkout-grand-total">

                        <span>Total payable</span>

                        <strong data-checkout-total>
                            <?= e($money($initialTotal)) ?>
                        </strong>

                    </div>

                    <p class="checkout-payment-note">
                        Your final amount will be validated
                        before payment.
                    </p>

                    <button
                        type="submit"
                        class="checkout-pay-button"
                        data-checkout-submit
                        <?= (!$canSubmit || $initialTotal <= 0)
                            ? 'disabled' : '' ?>
                    >

                        <span data-checkout-button-label>
                            Continue to Payment
                        </span>

                        <span class="checkout-pay-button__arrow">
                            ↗
                        </span>

                    </button>

                    <div
                        class="checkout-submit-feedback"
                        data-checkout-feedback
                        role="status"
                        aria-live="polite"
                    ></div>

                    <div class="checkout-security">

                        <svg
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            aria-hidden="true"
                        >
                            <rect x="5" y="10" width="14"
                                height="11" rx="2"/>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                        </svg>

                        Protected payment via Paystack

                    </div>

                    <a
                        href="<?= e(url('cart')) ?>"
                        class="checkout-back"
                    >
                        ← Back to shopping bag
                    </a>

                </aside>

            </form>

        </div>

    </section>

</div>
