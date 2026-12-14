
/* =========================================
   brandenpets — SHOPPING CART
========================================= */

(function () {

    'use strict';

    function initialiseCart() {

        const page = document.querySelector(
            '[data-cart-page]'
        );

        if (!page || page.dataset.initialised === '1') {
            return;
        }

        page.dataset.initialised = '1';

        const allowedActions = new Set([
            'cart_update',
            'cart_remove',
            'cart_clear',
            'apply_coupon',
            'remove_coupon'
        ]);

        const feedback = page.querySelector(
            '[data-cart-feedback]'
        );

        let pending = false;


        // DISPLAY FEEDBACK

        function showFeedback(message, isError = false) {

            if (!feedback) {
                return;
            }

            feedback.textContent = message;

            feedback.classList.toggle(
                'is-error',
                isError
            );

            feedback.hidden = false;

            if (isError) {
                feedback.scrollIntoView({
                    block: 'nearest'
                });
            }
        }


        // LOCK CART DURING SUBMISSION

        function lockCart() {

            const controls = Array.from(
                page.querySelectorAll(
                    'button, input, select'
                )
            );

            const previousStates = controls.map(
                control => ({
                    control,
                    disabled: control.disabled
                })
            );

            controls.forEach(control => {
                control.disabled = true;
            });

            page.classList.add('is-updating');
            page.setAttribute('aria-busy', 'true');

            return function unlockCart() {

                previousStates.forEach(state => {
                    state.control.disabled = state.disabled;
                });

                page.classList.remove('is-updating');
                page.removeAttribute('aria-busy');
            };
        }


        // PROCESS CART OPERATIONS

        page.addEventListener(
            'submit',
            async function (event) {

                const form = event.target;

                if (
                    !(form instanceof HTMLFormElement) ||
                    !form.matches('[data-cart-form]')
                ) {
                    return;
                }

                event.preventDefault();

                if (pending) {
                    return;
                }

                const action = form.dataset.cartForm;

                if (!allowedActions.has(action)) {
                    showFeedback(
                        'Invalid cart operation.',
                        true
                    );
                    return;
                }

                if (!form.reportValidity()) {
                    return;
                }

                if (
                    action === 'cart_clear' &&
                    !window.confirm(
                        'Remove all items from your shopping bag?'
                    )
                ) {
                    return;
                }

                const endpoint = new URL(
                    form.action,
                    window.location.href
                );

                if (
                    endpoint.origin !== window.location.origin ||
                    endpoint.searchParams.get('page') !== action
                ) {
                    showFeedback(
                        'Invalid request destination.',
                        true
                    );
                    return;
                }

                // Capture values before disabling inputs.

                const formData = new FormData(form);

                if (action === 'cart_update') {

                    const quantity = Number(
                        formData.get('quantity')
                    );

                    if (
                        !Number.isInteger(quantity) ||
                        quantity < 1 ||
                        quantity > 100
                    ) {
                        showFeedback(
                            'Enter a valid quantity.',
                            true
                        );
                        return;
                    }
                }

                if (action === 'apply_coupon') {

                    const code = String(
                        formData.get('coupon_code') || ''
                    ).trim().toUpperCase();

                    if (!code || code.length > 50) {

                        showFeedback(
                            'Enter a valid discount code.',
                            true
                        );

                        return;
                    }

                    formData.set('coupon_code', code);
                }

                pending = true;

                const unlock = lockCart();

                let navigating = false;

                try {

                    const response = await fetch(
                        endpoint.toString(),
                        {
                            method: 'POST',
                            body: formData,
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json'
                            }
                        }
                    );

                    // Handle an expired login session.

                    if (response.redirected) {

                        const destination = new URL(
                            response.url
                        );

                        if (
                            destination.origin ===
                                window.location.origin &&
                            destination.searchParams.get(
                                'page'
                            ) === 'login'
                        ) {

                            navigating = true;

                            window.location.assign(
                                destination.toString()
                            );

                            return;
                        }
                    }

                    const contentType =
                        response.headers.get('content-type') || '';

                    if (
                        !contentType.includes('application/json')
                    ) {

                        throw new Error(
                            'Unable to process your cart. Refresh the page and try again.'
                        );
                    }

                    const result = await response.json();

                    if (
                        !response.ok ||
                        result.success !== true
                    ) {

                        throw new Error(
                            result.message ||
                            'Unable to complete the request.'
                        );
                    }

                    const app = window.PetsAndLocks;

                    if (
                        app &&
                        typeof app.updateCounter === 'function' &&
                        result.cart
                    ) {

                        app.updateCounter(
                            'cart',
                            Number(result.cart.item_count)
                        );
                    }

                    showFeedback(
                        result.message ||
                        'Your shopping bag has been updated.'
                    );

                    // Reload from the authoritative server state.

                    navigating = true;

                    window.location.reload();

                } catch (error) {

                    showFeedback(
                        error.message ||
                        'Something went wrong. Please try again.',
                        true
                    );

                } finally {

                    if (!navigating) {

                        pending = false;

                        unlock();
                    }
                }
            }
        );


        // PREVENT CHECKOUT DURING CART CHANGES

        page.addEventListener(
            'click',
            function (event) {

                const checkout = event.target.closest(
                    '[data-cart-checkout]'
                );

                if (checkout && pending) {
                    event.preventDefault();
                }
            }
        );
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initialiseCart,
            { once: true }
        );

    } else {

        initialiseCart();
    }

})();

/* =========================================
   brandenpets — CHECKOUT INTERACTIONS
========================================= */

(function () {

    'use strict';

    function initialiseCheckout() {

        const page = document.querySelector(
            '[data-checkout-page]'
        );

        if (!page || page.dataset.initialised === '1') {
            return;
        }

        const form = page.querySelector(
            '[data-checkout-form]'
        );

        if (!form) {
            return;
        }

        page.dataset.initialised = '1';

        const addressSection = page.querySelector(
            '[data-checkout-address]'
        );

        const pickupSection = page.querySelector(
            '[data-checkout-pickup]'
        );

        const deliveryAddress = form.elements.namedItem(
            'delivery_address'
        );

        const digitalAddress = form.elements.namedItem(
            'digital_address'
        );

        const savedAddress = form.querySelector('[data-saved-address]');
        savedAddress?.addEventListener('change', () => {
            const address = savedAddress.selectedOptions[0];
            if (!address?.value) return;

            form.elements.namedItem('recipient_name').value = address.dataset.recipientName;
            form.elements.namedItem('recipient_phone').value = address.dataset.recipientPhone;
            deliveryAddress.value = address.dataset.deliveryAddress;
            digitalAddress.value = address.dataset.digitalAddress;
        });

        const feeDisplay = page.querySelector(
            '[data-checkout-delivery-fee]'
        );

        const totalDisplay = page.querySelector(
            '[data-checkout-total]'
        );

        const submitButton = page.querySelector(
            '[data-checkout-submit]'
        );

        const buttonLabel = page.querySelector(
            '[data-checkout-button-label]'
        );

        const feedback = page.querySelector(
            '[data-checkout-feedback]'
        );

        const cartTotal = Math.round(
            Number(page.dataset.cartTotal) * 100
        );

        const deliveryFee = Math.round(
            Number(page.dataset.deliveryFee) * 100
        );

        const canSubmit = page.dataset.canSubmit === '1';

        let submitting = false;

        let currentTotal = cartTotal;


        // FORMAT CURRENCY

        function formatMoney(pesewas) {

            return 'GH₵ ' + (pesewas / 100).toLocaleString(
                'en-GH',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );
        }


        // UPDATE DELIVERY METHOD

        function updateDelivery() {

            const selected = form.querySelector(
                'input[name="delivery_method"]:checked'
            );

            const method = selected
                ? selected.value
                : '';

            const isDelivery = method === 'delivery';

            const isPickup = method === 'pickup';

            if (addressSection) {
                addressSection.hidden = !isDelivery;
            }

            if (pickupSection) {
                pickupSection.hidden = !isPickup;
            }

            if (deliveryAddress) {
                deliveryAddress.required = isDelivery;
                deliveryAddress.disabled = !isDelivery;
            }

            if (digitalAddress) {
                digitalAddress.disabled = !isDelivery;
            }

            const fee = isDelivery ? deliveryFee : 0;

            currentTotal = cartTotal + fee;

            if (feeDisplay) {
                feeDisplay.textContent = formatMoney(fee);
            }

            if (totalDisplay) {
                totalDisplay.textContent =
                    formatMoney(currentTotal);
            }

            if (submitButton) {

                submitButton.disabled =
                    submitting ||
                    !canSubmit ||
                    (!isDelivery && !isPickup) ||
                    !Number.isFinite(currentTotal) ||
                    currentTotal <= 0;
            }

            if (feedback && !submitting) {

                feedback.textContent = currentTotal <= 0
                    ? 'Please contact our team for assistance with this order.'
                    : '';
            }
        }


        // DELIVERY METHOD SELECTION

        form.addEventListener('change', function (event) {

            if (event.target.name === 'delivery_method') {
                updateDelivery();
            }
        });


        // NORMALISE PHONE NUMBER

        const phone = form.elements.namedItem(
            'recipient_phone'
        );

        if (phone) {

            phone.addEventListener('input', function () {

                phone.value = phone.value.replace(
                    /[\s()-]/g,
                    ''
                );
            });
        }


        // SUBMIT ORDER

        form.addEventListener('submit', function (event) {

            if (
                submitting ||
                !canSubmit ||
                !Number.isFinite(currentTotal) ||
                currentTotal <= 0
            ) {
                event.preventDefault();
                return;
            }

            if (!form.reportValidity()) {
                event.preventDefault();
                return;
            }

            submitting = true;

            page.classList.add('is-submitting');

            if (submitButton) {
                submitButton.disabled = true;
            }

            if (buttonLabel) {
                buttonLabel.textContent =
                    'Preparing your payment...';
            }

            if (feedback) {

                feedback.textContent =
                    'Please wait while we prepare your order. ' +
                    'Do not refresh or submit again.';
            }

            /*
             * Allow normal browser submission.
             *
             * CheckoutController creates the order,
             * initializes payment and redirects
             * the customer to Paystack.
             *
             * Do not disable the form fields because
             * their values must be included in POST.
             */
        });


        // RESTORE PAGE AFTER BACK NAVIGATION

        window.addEventListener('pageshow', function () {

            submitting = false;

            page.classList.remove('is-submitting');

            if (buttonLabel) {
                buttonLabel.textContent =
                    'Continue to Payment';
            }

            updateDelivery();
        });

        updateDelivery();
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initialiseCheckout,
            { once: true }
        );

    } else {

        initialiseCheckout();
    }

})();

