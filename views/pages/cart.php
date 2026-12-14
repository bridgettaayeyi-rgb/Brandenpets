<?php

/**
 * brandenpets
 * SHOPPING CART
 */

$cartItems = $cart['items'] ?? [];
$cartCount = (int) ($cart['item_count'] ?? 0);
$cartSubtotal = $cart['subtotal'] ?? 0;
$cartDiscount = $cart['discount'] ?? 0;
$cartTotal = $cart['total'] ?? 0;
$cartPromotion = $cart['promotion'] ?? null;

$cartCanCheckout = !empty($cartItems);

foreach ($cartItems as $item) {
    if (
        empty($item['is_available']) ||
        (int) $item['quantity'] > 100
    ) {
        $cartCanCheckout = false;
        break;
    }
}

$cartMoney = static function ($amount) {
    return 'GH₵ ' . number_format((float) $amount, 2);
};

$cartPlaceholder = asset(
    'images/placeholders/product-placeholder.svg'
);

$cartImage = static function ($path) use ($cartPlaceholder) {

    if (!is_string($path) || trim($path) === '') {
        return $cartPlaceholder;
    }

    $path = ltrim(trim($path), '/');

    if (
        str_contains($path, '..') ||
        !preg_match('/^[a-zA-Z0-9_\/. -]+$/D', $path)
    ) {
        return $cartPlaceholder;
    }

    if (str_starts_with($path, 'assets/')) {
        return BASE_URL . '/' . $path;
    }

    if (str_starts_with($path, 'uploads/')) {
        return BASE_URL . '/' . $path;
    }

    return asset($path);
};

?>

<div class="cart-page" data-cart-page>

    <!-- PAGE INTRODUCTION -->

    <section class="cart-hero">

        <div class="container">

            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <a href="<?= e(url('home')) ?>">Home</a>
                <span>/</span>
                <a href="<?= e(url('shop')) ?>">Shop</a>
                <span>/</span>
                <span>Shopping Cart</span>
            </nav>

            <div class="cart-hero__content">

                <div>

                    <span class="cart-eyebrow">
                        A LITTLE SOMETHING FOR YOUR PET
                    </span>

                    <h1>Your shopping bag.</h1>

                    <p>
                        Happiness for your furry companion
                        is just a few steps away.
                    </p>

                </div>

                <div class="cart-hero__count">

                    <strong data-cart-page-count>
                        <?= $cartCount ?>
                    </strong>

                    <span>Items in your bag</span>

                </div>

            </div>

        </div>

    </section>


    <!-- CART CONTENT -->

    <section class="cart-section">

        <div class="container">

            <div
                class="cart-feedback"
                data-cart-feedback
                role="status"
                aria-live="polite"
                hidden
            ></div>

            <div
                class="cart-layout"
                data-cart-content
                <?= empty($cartItems) ? 'hidden' : '' ?>
            >

                <!-- CART ITEMS -->

                <div class="cart-products">

                    <div class="cart-products__heading">

                        <h2>Your items</h2>

                        <form
                            action="<?= e(url('cart_clear')) ?>"
                            method="POST"
                            data-cart-form="cart_clear"
                        >

                            <?= Security::csrfField() ?>

                            <button
                                type="submit"
                                class="cart-text-button"
                            >
                                Clear bag
                            </button>

                        </form>

                    </div>

                    <div
                        class="cart-items"
                        data-cart-items
                    >

                        <?php foreach ($cartItems as $item): ?>

                            <?php

                            $itemId = (int) $item['cart_item_id'];

                            $itemQuantity = (int) $item['quantity'];

                            $itemStock = max(
                                0,
                                (int) $item['available_stock']
                            );

                            $itemMax = min(100, $itemStock);

                            $itemAvailable =
                                !empty($item['is_available']);

                            $itemPurchasable =
                                !empty($item['is_purchasable']);

                            $itemRoute =
                                $item['product_type'] === 'pharmacy'
                                ? 'pharmacy_details'
                                : 'product_details';

                            $itemUrl = url($itemRoute, [
                                'id' => (int) $item['product_id']
                            ]);

                            ?>

                            <article
                                class="cart-item"
                                data-cart-item
                                data-item-id="<?= $itemId ?>"
                            >

                                <!-- PRODUCT IMAGE -->

                                <a
                                    class="cart-item__image"
                                    href="<?= e($itemUrl) ?>"
                                >

                                    <img
                                        src="<?= e($cartImage(
                                            $item['display_image']
                                        )) ?>"
                                        alt="<?= e($item['product_name']) ?>"
                                        data-fallback="<?= e($cartPlaceholder) ?>"
                                        loading="lazy"
                                    >

                                </a>


                                <!-- PRODUCT INFORMATION -->

                                <div class="cart-item__details">

                                    <span class="cart-item__sku">
                                        <?= e(
                                            $item['variant_sku']
                                            ?? $item['sku']
                                        ) ?>
                                    </span>

                                    <h3>

                                        <a href="<?= e($itemUrl) ?>">
                                            <?= e($item['product_name']) ?>
                                        </a>

                                    </h3>

                                    <?php if (!empty($item['variant_name'])): ?>

                                        <p class="cart-item__variant">

                                            <?= e($item['variant_name']) ?>

                                        </p>

                                    <?php endif; ?>

                                    <p class="cart-item__unit-price">

                                        <?= e($cartMoney(
                                            $item['unit_price']
                                        )) ?>

                                        <small>each</small>

                                    </p>

                                    <span class="cart-item__stock
                                        <?= $itemAvailable
                                            ? 'is-available'
                                            : 'is-unavailable' ?>"
                                    >

                                        <?php if ($itemAvailable): ?>

                                            In stock

                                        <?php elseif (
                                            $itemPurchasable &&
                                            $itemStock > 0
                                        ): ?>

                                            Only <?= $itemStock ?> available

                                        <?php else: ?>

                                            Currently unavailable

                                        <?php endif; ?>

                                    </span>

                                </div>


                                <!-- QUANTITY AND TOTAL -->

                                <div class="cart-item__actions">

                                    <strong class="cart-item__total">

                                        <?= e($cartMoney(
                                            $item['line_total']
                                        )) ?>

                                    </strong>

                                    <?php if (
                                        $itemPurchasable &&
                                        $itemMax > 0
                                    ): ?>

                                        <form
                                            action="<?= e(url('cart_update')) ?>"
                                            method="POST"
                                            class="cart-quantity-form"
                                            data-cart-form="cart_update"
                                        >

                                            <?= Security::csrfField() ?>

                                            <input
                                                type="hidden"
                                                name="item_id"
                                                value="<?= $itemId ?>"
                                            >

                                            <div class="quantity-control">

                                                <button
                                                    type="button"
                                                    data-quantity-minus
                                                    aria-label="Decrease quantity"
                                                >
                                                    −
                                                </button>

                                                <input
                                                    type="number"
                                                    name="quantity"
                                                    value="<?= $itemQuantity ?>"
                                                    min="1"
                                                    max="<?= $itemMax ?>"
                                                    aria-label="Product quantity"
                                                    required
                                                >

                                                <button
                                                    type="button"
                                                    data-quantity-plus
                                                    aria-label="Increase quantity"
                                                >
                                                    +
                                                </button>

                                            </div>

                                            <button
                                                type="submit"
                                                class="cart-update-button"
                                            >
                                                Update
                                            </button>

                                        </form>

                                    <?php endif; ?>

                                    <form
                                        action="<?= e(url('cart_remove')) ?>"
                                        method="POST"
                                        data-cart-form="cart_remove"
                                    >

                                        <?= Security::csrfField() ?>

                                        <input
                                            type="hidden"
                                            name="item_id"
                                            value="<?= $itemId ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="cart-remove-button"
                                        >

                                            <svg
                                                width="16"
                                                height="16"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.6"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                aria-hidden="true"
                                            >
                                                <path d="M3 6h18"/>
                                                <path d="M8 6V3h8v3"/>
                                                <path d="M19 6l-1 15H6L5 6"/>
                                                <path d="M10 10v7M14 10v7"/>
                                            </svg>

                                            Remove

                                        </button>

                                    </form>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                    <a
                        href="<?= e(url('shop')) ?>"
                        class="cart-continue"
                    >
                        ← Continue shopping
                    </a>

                </div>


                <!-- ORDER SUMMARY -->

                <aside class="cart-summary">

                    <span class="cart-eyebrow">
                        ALMOST YOURS
                    </span>

                    <h2>Order summary</h2>

                    <div class="cart-summary__rows">

                        <div class="cart-summary__row">

                            <span>Subtotal</span>

                            <strong data-cart-subtotal>
                                <?= e($cartMoney($cartSubtotal)) ?>
                            </strong>

                        </div>

                        <div class="cart-summary__row">

                            <span>Discount</span>

                            <strong
                                class="cart-discount"
                                data-cart-discount
                            >
                                − <?= e($cartMoney($cartDiscount)) ?>
                            </strong>

                        </div>

                        <div class="cart-summary__row">

                            <span>Delivery</span>

                            <small>Calculated at checkout</small>

                        </div>

                    </div>


                    <!-- COUPON -->

                    <div class="cart-coupon">

                        <h3>Have a discount code?</h3>

                        <?php if (!empty($cartPromotion)): ?>

                            <div class="cart-coupon__applied">

                                <span>

                                    ✓ <?= e(
                                        $cartPromotion['coupon_code']
                                        ?? 'Coupon applied'
                                    ) ?>

                                </span>

                                <form
                                    action="<?= e(url('remove_coupon')) ?>"
                                    method="POST"
                                    data-cart-form="remove_coupon"
                                >

                                    <?= Security::csrfField() ?>

                                    <button
                                        type="submit"
                                        class="cart-text-button"
                                    >
                                        Remove
                                    </button>

                                </form>

                            </div>

                        <?php else: ?>

                            <form
                                action="<?= e(url('apply_coupon')) ?>"
                                method="POST"
                                class="cart-coupon__form"
                                data-cart-form="apply_coupon"
                            >

                                <?= Security::csrfField() ?>

                                <input
                                    type="text"
                                    name="coupon_code"
                                    placeholder="Enter code"
                                    aria-label="Discount code"
                                    maxlength="50"
                                    required
                                >

                                <button type="submit">
                                    Apply
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>


                    <!-- TOTAL -->

                    <div class="cart-summary__total">

                        <span>Estimated total</span>

                        <strong data-cart-total>

                            <?= e($cartMoney($cartTotal)) ?>

                        </strong>

                    </div>


                    <?php if ($cartCanCheckout): ?>

                        <a
                            href="<?= e(url('checkout')) ?>"
                            class="cart-checkout-button"
                            data-cart-checkout
                        >

                            Proceed to Checkout

                            <span aria-hidden="true">↗</span>

                        </a>

                    <?php else: ?>

                        <button
                            class="cart-checkout-button"
                            type="button"
                            disabled
                        >
                            Checkout unavailable
                        </button>

                        <p class="cart-warning">
                            Update or remove unavailable items
                            before proceeding to checkout.
                        </p>

                    <?php endif; ?>


                    <div class="cart-secure">

                        <svg
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            aria-hidden="true"
                        >
                            <rect x="5" y="10" width="14"
                                height="11" rx="2"/>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                        </svg>

                        Secure checkout

                    </div>

                </aside>

            </div>


            <!-- EMPTY CART -->

            <div
                class="cart-empty"
                data-cart-empty
                <?= !empty($cartItems) ? 'hidden' : '' ?>
            >

                <div class="cart-empty__icon">

                    <svg
                        width="65"
                        height="65"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M4 7h16l1 14H3L4 7Z"/>
                        <path d="M8 9V6a4 4 0 0 1 8 0v3"/>
                    </svg>

                </div>

                <span class="cart-eyebrow">
                    SOMETHING IS MISSING
                </span>

                <h2>Your bag is feeling lonely.</h2>

                <p>
                    Discover thoughtful essentials, delicious
                    treats and little luxuries for your pet.
                </p>

                <a
                    href="<?= e(url('shop')) ?>"
                    class="cart-checkout-button"
                >

                    Explore the Shop

                    <span aria-hidden="true">↗</span>

                </a>

                <a
                    href="<?= e(url('wishlist')) ?>"
                    class="cart-continue"
                >
                    View your wishlist
                </a>

            </div>

        </div>

    </section>

</div>
