
<?php

/**
 * brandenpets — ORDER CONFIRMATION
 */

$orderData = $order['order'] ?? $order ?? [];

$orderItems = $order['items']
    ?? $orderData['items']
    ?? [];

$orderDelivery = $order['delivery']
    ?? $orderData['delivery']
    ?? [];

$orderId = (int) ($orderData['id'] ?? 0);

$orderNumber = $orderData['order_number'] ?? '';

$orderPaid = ($orderData['payment_status'] ?? '') === 'paid';

$orderMethod = $orderData['delivery_method'] ?? '';

$orderRecipient = $orderData['recipient_name'] ?? '';

$orderPhone = $orderData['recipient_phone'] ?? '';

$orderAddress = $orderData['delivery_address'] ?? '';

$orderDigitalAddress = $orderData['digital_address'] ?? '';

$orderSubtotal = $orderData['subtotal'] ?? 0;

$orderDiscount = $orderData['discount'] ?? 0;

$orderDeliveryFee = $orderData['delivery_fee'] ?? 0;

$orderTotal = $orderData['total_amount'] ?? 0;

$orderTracking = $orderDelivery['tracking_number'] ?? '';

$money = static function ($amount) {
    return 'GH₵ ' . number_format((float) $amount, 2);
};

$orderDate = '';

if (!empty($orderData['created_at'])) {

    $timestamp = strtotime($orderData['created_at']);

    if ($timestamp !== false) {
        $orderDate = date('d F Y', $timestamp);
    }
}

?>

<div class="confirmation-page">

    <section class="confirmation-section">

        <div class="container">

            <?php if (!$orderPaid || !$orderId): ?>

                <div class="confirmation-unavailable">

                    <h1>Order confirmation unavailable.</h1>

                    <p>
                        Visit your account to check the current
                        status of your order.
                    </p>

                    <a
                        href="<?= e(url('account_orders')) ?>"
                        class="confirmation-button"
                    >
                        View My Orders
                    </a>

                </div>

            <?php else: ?>

                <!-- SUCCESS MESSAGE -->

                <div class="confirmation-hero">

                    <div class="confirmation-decoration
                        confirmation-decoration--one"></div>

                    <div class="confirmation-decoration
                        confirmation-decoration--two"></div>

                    <div class="confirmation-success-icon">

                        <svg
                            width="55"
                            height="55"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path
                                class="confirmation-check"
                                d="M5 12l4 4L19 6"
                            />
                        </svg>

                    </div>

                    <span class="confirmation-eyebrow">
                        PAYMENT SUCCESSFUL
                    </span>

                    <h1>Good things are coming.</h1>

                    <p>
                        Thank you for shopping with brandenpets.
                        Your payment has been verified and your
                        order has been received.
                    </p>

                    <div class="confirmation-reference">

                        <span>ORDER REFERENCE</span>

                        <strong>
                            <?= e($orderNumber) ?>
                        </strong>

                    </div>

                </div>


                <!-- ORDER INFORMATION -->

                <div class="confirmation-layout">

                    <div class="confirmation-main">

                        <!-- ORDER DETAILS -->

                        <section class="confirmation-card">

                            <div class="confirmation-card__heading">

                                <span class="confirmation-eyebrow">
                                    THE LITTLE DETAILS
                                </span>

                                <h2>Your order information</h2>

                            </div>

                            <div class="confirmation-information">

                                <div>

                                    <span>Order number</span>

                                    <strong>
                                        <?= e($orderNumber) ?>
                                    </strong>

                                </div>

                                <?php if ($orderDate !== ''): ?>

                                    <div>

                                        <span>Order date</span>

                                        <strong>
                                            <?= e($orderDate) ?>
                                        </strong>

                                    </div>

                                <?php endif; ?>

                                <div>

                                    <span>Payment status</span>

                                    <strong class="confirmation-paid">
                                        ✓ Paid
                                    </strong>

                                </div>

                                <div>

                                    <span>Payment provider</span>

                                    <strong>Paystack</strong>

                                </div>

                                <div>

                                    <span>Recipient</span>

                                    <strong>
                                        <?= e($orderRecipient) ?>
                                    </strong>

                                </div>

                                <div>

                                    <span>Contact number</span>

                                    <strong>
                                        <?= e($orderPhone) ?>
                                    </strong>

                                </div>

                            </div>

                        </section>


                        <!-- DELIVERY OR PICKUP -->

                        <section class="confirmation-card">

                            <div class="confirmation-card__heading">

                                <span class="confirmation-eyebrow">
                                    GETTING IT TO YOU
                                </span>

                                <h2>
                                    <?= $orderMethod === 'delivery'
                                        ? 'Delivery information'
                                        : 'Collection information' ?>
                                </h2>

                            </div>

                            <?php if ($orderMethod === 'delivery'): ?>

                                <div class="confirmation-fulfilment">

                                    <div class="confirmation-fulfilment__icon">

                                        <svg
                                            width="30"
                                            height="30"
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

                                    </div>

                                    <div>

                                        <h3>Home delivery</h3>

                                        <p>
                                            <?= nl2br(e($orderAddress)) ?>
                                        </p>

                                        <?php if ($orderDigitalAddress): ?>

                                            <p>
                                                Digital address:
                                                <?= e($orderDigitalAddress) ?>
                                            </p>

                                        <?php endif; ?>

                                        <?php if ($orderTracking): ?>

                                            <div class="confirmation-tracking">

                                                <span>Tracking number</span>

                                                <strong>
                                                    <?= e($orderTracking) ?>
                                                </strong>

                                            </div>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            <?php elseif ($orderMethod === 'pickup'): ?>

                                <div class="confirmation-fulfilment">

                                    <div class="confirmation-fulfilment__icon">

                                        <svg
                                            width="30"
                                            height="30"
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

                                    </div>

                                    <div>

                                        <h3>Store pickup</h3>

                                        <p>
                                            Please check your order status
                                            and confirm collection arrangements
                                            with our team before visiting.
                                        </p>

                                        <a href="<?= e(url('contact')) ?>">
                                            Contact our team
                                        </a>

                                    </div>

                                </div>

                            <?php else: ?>

                                <p>
                                    View your order details for
                                    fulfilment information.
                                </p>

                            <?php endif; ?>

                        </section>


                        <!-- WHAT HAPPENS NEXT -->

                        <section class="confirmation-card">

                            <div class="confirmation-card__heading">

                                <span class="confirmation-eyebrow">
                                    FROM OUR HOME TO YOURS
                                </span>

                                <h2>What happens next?</h2>

                            </div>

                            <div class="confirmation-timeline">

                                <div class="confirmation-timeline__step
                                    is-complete">

                                    <span>✓</span>

                                    <div>
                                        <strong>Payment confirmed</strong>
                                        <p>
                                            Your payment has been
                                            successfully verified.
                                        </p>
                                    </div>

                                </div>

                                <div class="confirmation-timeline__step">

                                    <span>2</span>

                                    <div>
                                        <strong>Order preparation</strong>
                                        <p>
                                            Our team prepares your
                                            selected products.
                                        </p>
                                    </div>

                                </div>

                                <div class="confirmation-timeline__step">

                                    <span>3</span>

                                    <div>

                                        <strong>
                                            <?= $orderMethod === 'pickup'
                                                ? 'Ready for collection'
                                                : 'Delivery to your doorstep' ?>
                                        </strong>

                                        <p>
                                            Check My Orders for the
                                            latest fulfilment updates.
                                        </p>

                                    </div>

                                </div>

                            </div>

                        </section>

                    </div>


                    <!-- PAYMENT SUMMARY -->

                    <aside class="confirmation-summary">

                        <span class="confirmation-eyebrow">
                            YOUR LITTLE TREASURES
                        </span>

                        <h2>Order summary</h2>

                        <?php if (!empty($orderItems)): ?>

                            <div class="confirmation-products">

                                <?php foreach ($orderItems as $item): ?>

                                    <article class="confirmation-product">

                                        <div class="confirmation-product__quantity">

                                            <?= (int) ($item['quantity'] ?? 0) ?>

                                        </div>

                                        <div>

                                            <h3>
                                                <?= e($item['product_name'] ?? '') ?>
                                            </h3>

                                            <?php if (!empty($item['variant_name'])): ?>

                                                <small>
                                                    <?= e($item['variant_name']) ?>
                                                </small>

                                            <?php endif; ?>

                                            <small>
                                                <?= e($money(
                                                    $item['unit_price'] ?? 0
                                                )) ?>
                                                each
                                            </small>

                                        </div>

                                        <strong>
                                            <?= e($money(
                                                $item['total_price'] ?? 0
                                            )) ?>
                                        </strong>

                                    </article>

                                <?php endforeach; ?>

                            </div>

                        <?php endif; ?>

                        <div class="confirmation-totals">

                            <div>

                                <span>Subtotal</span>

                                <strong>
                                    <?= e($money($orderSubtotal)) ?>
                                </strong>

                            </div>

                            <div>

                                <span>Discount</span>

                                <strong class="confirmation-discount">
                                    − <?= e($money($orderDiscount)) ?>
                                </strong>

                            </div>

                            <div>

                                <span>Delivery fee</span>

                                <strong>
                                    <?= e($money($orderDeliveryFee)) ?>
                                </strong>

                            </div>

                        </div>

                        <div class="confirmation-grand-total">

                            <span>Total paid</span>

                            <strong>
                                <?= e($money($orderTotal)) ?>
                            </strong>

                        </div>

                        <div class="confirmation-payment-note">

                            <span>✓</span>

                            Payment verified through Paystack

                        </div>

                        <a
                            href="<?= e(url(
                                'account_order_details',
                                ['id' => $orderId]
                            )) ?>"
                            class="confirmation-button"
                        >
                            View Order Details
                            <span aria-hidden="true">↗</span>
                        </a>

                        <a
                            href="<?= e(url('shop')) ?>"
                            class="confirmation-button
                                confirmation-button--outline"
                        >
                            Continue Shopping
                            <span aria-hidden="true">↗</span>
                        </a>

                        <a
                            href="<?= e(url('account_orders')) ?>"
                            class="confirmation-orders-link"
                        >
                            View all my orders
                        </a>

                    </aside>

                </div>


                <!-- CUSTOMER SUPPORT -->

                <div class="confirmation-support">

                    <div>

                        <h3>Need a little help?</h3>

                        <p>
                            Our team is here for you and your pet.
                        </p>

                    </div>

                    <a href="<?= e(url('contact')) ?>">
                        Contact Us ↗
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </section>

</div>
