
/**
 * =========================================================
 * brandenpets
 * SHOP, PRODUCT DETAILS AND PHARMACY INTERACTIONS
 * =========================================================
 */

(function () {

    'use strict';

    const pendingForms = new WeakSet();

    const pendingProducts = new Set();

    const currencyFormatter = new Intl.NumberFormat(
        'en-GH',
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );


    /* =====================================================
       01. SHARED UTILITIES
    ===================================================== */

    function getApp() {
        return window.PetsAndLocks;
    }

    function formatMoney(amount) {

        const value = Number(amount);

        return 'GH₵ ' + currencyFormatter.format(
            Number.isFinite(value) ? value : 0
        );
    }

    function notify(message, type = 'success') {

        const app = getApp();

        if (app && typeof app.toast === 'function') {

            app.toast(message, type);

        } else {

            window.alert(message);
        }
    }

    function getMessage(response, fallback) {

        return typeof response?.message === 'string'
            ? response.message
            : fallback;
    }

    function updateCounter(type, count) {

        if (
            count === null ||
            count === undefined ||
            count === ''
        ) {
            return;
        }

        const value = Number(count);

        if (
            !Number.isInteger(value) ||
            value < 0
        ) {
            return;
        }

        getApp()?.updateCounter(type, value);
    }


    /* =====================================================
       02. FORM REQUEST HANDLER
    ===================================================== */

    async function submitRequest(form) {

        const app = getApp();

        if (!app || typeof app.request !== 'function') {

            throw new Error(
                'Website services are unavailable. ' +
                'Please refresh the page.'
            );
        }

        const endpoint = new URL(
            form.action,
            window.location.href
        );

        if (
            endpoint.origin !==
            window.location.origin
        ) {
            throw new Error(
                'Invalid request destination.'
            );
        }

        const page = endpoint.searchParams.get('page');

        const allowedRoutes = [
            'cart_add',
            'wishlist_toggle',
            'pharmacy_request'
        ];

        if (!allowedRoutes.includes(page)) {

            throw new Error(
                'Invalid shop operation.'
            );
        }

        const formData = new FormData(form);

        const response = await app.request(
            page,
            {
                method: 'POST',
                data: formData
            }
        );

        if (
            !response ||
            response.success !== true
        ) {

            throw new Error(
                getMessage(
                    response,
                    'Unable to complete your request.'
                )
            );
        }

        return response;
    }


    /* =====================================================
       03. BUTTON LOADING STATES
    ===================================================== */

    function setLoading(button, loading, label) {

        if (!button) {
            return;
        }

        if (loading) {

            button.dataset.previousDisabled =
                button.disabled ? '1' : '0';

            button.dataset.previousContent =
                button.innerHTML;

            button.disabled = true;

            button.classList.add('is-loading');

            button.setAttribute(
                'aria-busy',
                'true'
            );

            const spinner =
                document.createElement('span');

            spinner.className = 'button-spinner';

            spinner.setAttribute(
                'aria-hidden',
                'true'
            );

            const text =
                document.createElement('span');

            text.textContent = label || 'Please wait...';

            button.replaceChildren(spinner, text);

        } else {

            if (
                button.dataset.previousContent !==
                undefined
            ) {

                button.innerHTML =
                    button.dataset.previousContent;
            }

            button.disabled =
                button.dataset.previousDisabled === '1';

            button.classList.remove('is-loading');

            button.removeAttribute('aria-busy');

            delete button.dataset.previousContent;

            delete button.dataset.previousDisabled;
        }
    }


    /* =====================================================
       04. PRODUCT IMAGE GALLERY
    ===================================================== */

    function initProductGallery() {

        document.querySelectorAll(
            '[data-product-details]'
        ).forEach(function (details) {

            const mainImage = details.querySelector(
                '[data-main-product-image]'
            );

            const thumbnails = details.querySelectorAll(
                '[data-product-thumbnail]'
            );

            if (!mainImage || !thumbnails.length) {
                return;
            }

            thumbnails.forEach(function (thumbnail) {

                thumbnail.addEventListener(
                    'click',
                    function () {

                        const image =
                            thumbnail.dataset.image;

                        if (!image) {
                            return;
                        }

                        thumbnails.forEach(function (item) {

                            item.classList.remove(
                                'is-active'
                            );

                            item.setAttribute(
                                'aria-pressed',
                                'false'
                            );
                        });

                        thumbnail.classList.add(
                            'is-active'
                        );

                        thumbnail.setAttribute(
                            'aria-pressed',
                            'true'
                        );

                        mainImage.classList.add(
                            'is-changing'
                        );

                        mainImage.src = image;

                        mainImage.classList.remove(
                            'is-changing'
                        );

                    }
                );
            });
        });
    }


    /* =====================================================
       05. PRODUCT VARIANTS
    ===================================================== */

    function updateVariant(details, variant) {

        const price = details.querySelector(
            '[data-product-price]'
        );

        const originalPrice = details.querySelector(
            '[data-product-original-price]'
        );

        const discount = details.querySelector(
            '[data-product-discount]'
        );

        const stock = details.querySelector(
            '[data-product-stock]'
        );

        const stockText = details.querySelector(
            '[data-product-stock-text]'
        );

        const quantity = details.querySelector(
            '[data-product-quantity]'
        );

        const purchaseButton = details.querySelector(
            '[data-add-to-cart]'
        );

        const purchaseLabel = details.querySelector(
            '[data-purchase-label]'
        );

        const variantPrice = Number(
            variant.dataset.price
        );

        const variantStock = Number(
            variant.dataset.stock
        );

        const validPrice =
            Number.isFinite(variantPrice) &&
            variantPrice > 0;

        const availableStock =
            Number.isInteger(variantStock) &&
            variantStock > 0;

        const canPurchase =
            details.dataset.canPurchase === '1' &&
            validPrice &&
            availableStock &&
            !variant.disabled;

        if (price) {

            price.textContent = validPrice
                ? formatMoney(variantPrice)
                : 'Price unavailable';
        }

        if (originalPrice) {
            originalPrice.hidden = true;
        }

        if (discount) {
            discount.hidden = true;
        }

        if (stock) {

            stock.classList.toggle(
                'is-available',
                availableStock
            );
        }

        if (stockText) {

            stockText.textContent = availableStock
                ? 'In stock'
                : 'Out of stock';
        }

        if (quantity) {

            quantity.disabled = !canPurchase;

            quantity.max = String(
                availableStock
                    ? Math.min(100, variantStock)
                    : 1
            );

            quantity.value = '1';

            quantity.dispatchEvent(
                new Event(
                    'change',
                    { bubbles: true }
                )
            );
        }

        if (purchaseButton) {

            const form = purchaseButton.closest('form');

            purchaseButton.disabled =
                !canPurchase ||
                pendingForms.has(form);
        }

        if (purchaseLabel) {

            purchaseLabel.textContent = canPurchase
                ? 'Add to Cart'
                : 'Unavailable';
        }
    }

    function initProductVariants() {

        document.querySelectorAll(
            '[data-product-details]'
        ).forEach(function (details) {

            const variants = details.querySelectorAll(
                '[data-product-variant]'
            );

            variants.forEach(function (variant) {

                variant.addEventListener(
                    'change',
                    function () {

                        if (variant.checked) {

                            updateVariant(
                                details,
                                variant
                            );
                        }
                    }
                );
            });

            const selected = details.querySelector(
                '[data-product-variant]:checked'
            );

            if (selected) {

                updateVariant(details, selected);
            }
        });
    }


    /* =====================================================
       06. VALIDATE PRODUCT QUANTITY
    ===================================================== */

    function validateQuantity(form) {

        const input = form.querySelector(
            '[name="quantity"]'
        );

        if (!input || input.disabled) {

            throw new Error(
                'Select an available product option.'
            );
        }

        const quantity = Number(input.value);

        const maximum = Math.min(
            100,
            Number(input.max || 100)
        );

        if (
            !Number.isInteger(quantity) ||
            quantity < 1 ||
            quantity > maximum
        ) {

            throw new Error(
                'Please enter a valid quantity.'
            );
        }
    }


    /* =====================================================
       07. ADD TO CART
    ===================================================== */

    async function handleAddToCart(form) {

        if (pendingForms.has(form)) {
            return;
        }

        const button = form.querySelector(
            '[data-add-to-cart]'
        );

        const productId = form.querySelector(
            '[name="product_id"]'
        )?.value;

        const variantId = form.querySelector(
            '[name="variant_id"]:checked'
        )?.value || '';

        const requestKey =
            'cart:' + productId + ':' + variantId;

        if (pendingProducts.has(requestKey)) {
            return;
        }

        try {

            validateQuantity(form);

            if (!form.reportValidity()) {
                return;
            }

        } catch (error) {

            notify(error.message, 'error');

            return;
        }

        pendingForms.add(form);

        pendingProducts.add(requestKey);

        const variants = Array.from(
            form.querySelectorAll(
                '[data-product-variant]'
            )
        );

        const previousVariantStates = variants.map(
            variant => variant.disabled
        );

        setLoading(button, true, 'Adding...');

        try {

            // Build FormData before locking the variants.

            const request = submitRequest(form);

            variants.forEach(function (variant) {
                variant.disabled = true;
            });

            const response = await request;

            updateCounter(
                'cart',
                response.cart?.item_count ??
                response.cart_count
            );

            notify(
                getMessage(
                    response,
                    'Product added to your cart.'
                )
            );

            document.dispatchEvent(
                new CustomEvent(
                    'petsandlocks:cart-updated',
                    {
                        detail: response.cart ?? null
                    }
                )
            );

        } catch (error) {

            notify(
                error.message ||
                'Unable to add this product.',
                'error'
            );

        } finally {

            variants.forEach(function (variant, index) {

                variant.disabled =
                    previousVariantStates[index];
            });

            pendingForms.delete(form);

            pendingProducts.delete(requestKey);

            setLoading(button, false);

        }
    }


    /* =====================================================
       08. WISHLIST BUTTON APPEARANCE
    ===================================================== */

    function updateWishlistButtons(
        productId,
        isWishlisted
    ) {

        document.querySelectorAll(
            '[data-wishlist-form]'
        ).forEach(function (form) {

            const id = form.querySelector(
                '[name="product_id"]'
            )?.value;

            if (String(id) !== String(productId)) {
                return;
            }

            const button = form.querySelector(
                '[data-wishlist-toggle]'
            );

            if (!button) {
                return;
            }

            button.classList.toggle(
                'is-wishlisted',
                isWishlisted
            );

            button.setAttribute(
                'aria-pressed',
                String(isWishlisted)
            );

            button.setAttribute(
                'aria-label',
                isWishlisted
                    ? 'Remove from wishlist'
                    : 'Save to wishlist'
            );

            button.querySelector('svg')?.setAttribute('fill', isWishlisted ? 'currentColor' : 'none');

            button.title = isWishlisted
                ? 'Remove from wishlist'
                : 'Save to wishlist';

            const label = button.querySelector(
                '[data-wishlist-label]'
            );

            if (label) {

                label.textContent = isWishlisted
                    ? 'Remove from Wishlist'
                    : 'Save to Wishlist';
            }
        });
    }


    /* =====================================================
       09. WISHLIST SUBMISSION
    ===================================================== */

    async function handleWishlist(form) {

        if (pendingForms.has(form)) {
            return;
        }

        const button = form.querySelector(
            '[data-wishlist-toggle]'
        );

        const productId = form.querySelector(
            '[name="product_id"]'
        )?.value;

        const requestKey = 'wishlist:' + productId;

        if (pendingProducts.has(requestKey)) {
            return;
        }

        pendingForms.add(form);

        pendingProducts.add(requestKey);

        setLoading(button, true, 'Saving...');

        let response = null;

        try {

            response = await submitRequest(form);

            updateCounter(
                'wishlist',
                response.wishlist_count ??
                response.wishlist?.item_count ??
                response.count
            );

            notify(
                getMessage(
                    response,
                    'Wishlist updated.'
                )
            );

        } catch (error) {

            notify(
                error.message ||
                'Unable to update your wishlist.',
                'error'
            );

        } finally {

            pendingForms.delete(form);

            pendingProducts.delete(requestKey);

            setLoading(button, false);
        }

        if (response) {

            const state =
                response.is_wishlisted ??
                response.isWishlisted ??
                response.added;

            if (
                state === true ||
                state === false ||
                state === 1 ||
                state === 0 ||
                state === '1' ||
                state === '0'
            ) {

                updateWishlistButtons(
                    productId,
                    state === true ||
                    state === 1 ||
                    state === '1'
                );
            }

            document.dispatchEvent(
                new CustomEvent(
                    'petsandlocks:wishlist-updated',
                    {
                        detail: {
                            productId: productId,
                            response: response
                        }
                    }
                )
            );
        }
    }


    /* =====================================================
       10. PHARMACY APPROVAL REQUESTS
    ===================================================== */

    async function handlePharmacyRequest(form) {

        if (pendingForms.has(form)) {
            return;
        }

        if (!form.reportValidity()) {
            return;
        }

        try {

            validateQuantity(form);

        } catch (error) {

            notify(error.message, 'error');

            return;
        }

        const button = form.querySelector(
            'button[type="submit"]'
        );

        const consent = form.querySelector(
            '[name="consent"]'
        );

        if (!consent || !consent.checked) {

            notify(
                'Please provide your consent.',
                'error'
            );

            return;
        }

        pendingForms.add(form);

        setLoading(
            button,
            true,
            'Submitting request...'
        );

        let submitted = false;

        try {

            const response = await submitRequest(form);

            submitted = true;

            form.reset();

            notify(
                getMessage(
                    response,
                    'Your request has been submitted.'
                )
            );

        } catch (error) {

            notify(
                error.message ||
                'Unable to submit your request.',
                'error'
            );

        } finally {

            pendingForms.delete(form);

            setLoading(button, false);
        }

        if (submitted) {

            button.disabled = true;

            button.textContent = 'Request Submitted';

            const confirmation =
                document.createElement('p');

            confirmation.className =
                'shop-request-confirmation';

            confirmation.setAttribute(
                'role',
                'status'
            );

            confirmation.textContent =
                'Your request has been received. ' +
                'Check your account for updates.';

            form.appendChild(confirmation);
        }
    }


    /* =====================================================
       11. CATALOGUE FILTER VALIDATION
    ===================================================== */

    function validateFilters(form) {

        const minimum =
            form.elements.namedItem('min_price');

        const maximum =
            form.elements.namedItem('max_price');

        if (!minimum || !maximum) {
            return true;
        }

        maximum.setCustomValidity('');

        const minValue = minimum.value.trim();

        const maxValue = maximum.value.trim();

        if (
            minValue !== '' &&
            maxValue !== '' &&
            Number(minValue) > Number(maxValue)
        ) {

            maximum.setCustomValidity(
                'Maximum price must be greater than ' +
                'or equal to minimum price.'
            );

            maximum.closest('details')?.setAttribute(
                'open',
                ''
            );

            maximum.reportValidity();

            return false;
        }

        return form.reportValidity();
    }


    /* =====================================================
       12. CATALOGUE SORTING
    ===================================================== */

    function initCatalogueFilters() {

        const form = document.querySelector(
            '[data-catalogue-filter-form]'
        );

        if (!form) {
            return;
        }

        const sort = form.elements.namedItem('sort');

        const minimum =
            form.elements.namedItem('min_price');

        const maximum =
            form.elements.namedItem('max_price');

        [minimum, maximum].forEach(function (input) {

            input?.addEventListener(
                'input',
                function () {

                    maximum?.setCustomValidity('');
                }
            );
        });

        form.addEventListener(
            'submit',
            function (event) {

                if (!validateFilters(form)) {

                    event.preventDefault();
                }
            }
        );

        if (sort) {

            sort.addEventListener(
                'change',
                function () {

                    if (validateFilters(form)) {

                        form.requestSubmit();
                    }
                }
            );
        }

        const filterPanel = document.querySelector(
            '[data-catalogue-filters]'
        );

        if (
            filterPanel &&
            window.matchMedia(
                '(max-width: 768px)'
            ).matches
        ) {

            const hasCategory = Boolean(
                form.elements.namedItem('category_id')?.value
            );

            const hasPrice = Boolean(
                minimum?.value || maximum?.value
            );

            filterPanel.open =
                hasCategory || hasPrice;
        }
    }


    /* =====================================================
       13. DELEGATED FORM EVENTS
    ===================================================== */

    function initShopForms() {

        document.addEventListener(
            'submit',
            function (event) {

                const form = event.target;

                if (!(form instanceof HTMLFormElement)) {
                    return;
                }

                if (
                    form.matches(
                        '[data-add-to-cart-form]'
                    )
                ) {

                    event.preventDefault();

                    handleAddToCart(form);

                } else if (
                    form.matches(
                        '[data-wishlist-form]'
                    )
                ) {

                    event.preventDefault();

                    handleWishlist(form);

                } else if (
                    form.matches(
                        '[data-pharmacy-request-form]'
                    )
                ) {

                    event.preventDefault();

                    handlePharmacyRequest(form);
                }
            }
        );
    }


    /* =====================================================
       14. INITIALISE SHOP FUNCTIONALITY
    ===================================================== */

    function initialiseShop() {

        if (
            document.documentElement.dataset
                .shopInitialised === '1'
        ) {
            return;
        }

        document.documentElement.dataset
            .shopInitialised = '1';

        initProductGallery();

        initProductVariants();

        initCatalogueFilters();

        initShopForms();

    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initialiseShop,
            { once: true }
        );

    } else {

        initialiseShop();
    }

})();

/* =====================================================
   WISHLIST PAGE OPERATIONS
===================================================== */

(function () {

    'use strict';

    const pendingForms = new WeakSet();

    let operationPending = false;

    function initialiseWishlist() {

        const page = document.querySelector(
            '[data-wishlist-page]'
        );

        if (!page || page.dataset.initialised === '1') {
            return;
        }

        page.dataset.initialised = '1';

        const app = window.PetsAndLocks;

        if (!app) {
            return;
        }

        const grid = page.querySelector(
            '[data-wishlist-grid]'
        );

        const content = page.querySelector(
            '[data-wishlist-content]'
        );

        const empty = page.querySelector(
            '[data-wishlist-empty]'
        );

        const countElement = page.querySelector(
            '[data-wishlist-page-count]'
        );


        /* =====================================
           UPDATE PAGE STATE
        ===================================== */

        function updatePage() {

            const count = grid.querySelectorAll(
                '[data-wishlist-item]'
            ).length;

            if (countElement) {
                countElement.textContent = count;
            }

            content.hidden = count === 0;

            empty.hidden = count !== 0;

            app.updateCounter('wishlist', count);
        }


        /* =====================================
           PROCESS WISHLIST OPERATIONS
        ===================================== */

        page.addEventListener(
            'submit',
            async function (event) {

                const form = event.target;

                if (!(form instanceof HTMLFormElement)) {
                    return;
                }

                let route = null;

                if (
                    form.matches(
                        '[data-wishlist-remove-form]'
                    )
                ) {
                    route = 'wishlist_remove';

                } else if (
                    form.matches(
                        '[data-wishlist-clear-form]'
                    )
                ) {
                    route = 'wishlist_clear';

                } else if (
                    form.matches(
                        '[data-wishlist-move-form]'
                    )
                ) {
                    route = 'wishlist_to_cart';
                }

                if (!route) {
                    return;
                }

                event.preventDefault();

                if (
                    operationPending ||
                    pendingForms.has(form)
                ) {
                    return;
                }

                if (route === 'wishlist_clear') {

                    const confirmed = window.confirm(
                        'Remove all saved products ' +
                        'from your wishlist?'
                    );

                    if (!confirmed) {
                        return;
                    }
                }

                const button = form.querySelector(
                    'button[type="submit"]'
                );

                const card = form.closest(
                    '[data-wishlist-item]'
                );

                const formData = new FormData(form);

                pendingForms.add(form);

                operationPending = true;

                if (button) {

                    button.disabled = true;

                    button.setAttribute(
                        'aria-busy',
                        'true'
                    );

                    button.classList.add('is-loading');
                }

                try {

                    const response = await app.request(
                        route,
                        {
                            method: 'POST',
                            data: formData
                        }
                    );

                    if (
                        !response ||
                        response.success !== true
                    ) {

                        throw new Error(
                            response?.message ||
                            'Unable to complete request.'
                        );
                    }


                    /* CLEAR ENTIRE WISHLIST */

                    if (route === 'wishlist_clear') {

                        grid.replaceChildren();

                    } else if (card) {

                        card.remove();
                    }


                    /* UPDATE CART COUNTER */

                    const cartCount =
                        response.cart?.item_count ??
                        response.cart_count;

                    if (
                        cartCount !== undefined &&
                        cartCount !== null &&
                        Number.isInteger(Number(cartCount)) &&
                        Number(cartCount) >= 0
                    ) {

                        app.updateCounter(
                            'cart',
                            Number(cartCount)
                        );

                    } else if (
                        route === 'wishlist_to_cart'
                    ) {

                        try {

                            const summary =
                                await app.request(
                                    'cart_summary'
                                );

                            const count =
                                summary.cart?.item_count ??
                                summary.item_count ??
                                summary.cart_count;

                            if (
                                count !== undefined &&
                                count !== null &&
                                Number.isInteger(Number(count)) &&
                                Number(count) >= 0
                            ) {

                                app.updateCounter(
                                    'cart',
                                    Number(count)
                                );
                            }

                        } catch (error) {

                            // The cart operation succeeded.
                            // Refreshing will restore the counter.
                        }
                    }

                    updatePage();

                    app.toast(
                        response.message ||
                        'Wishlist updated successfully.',
                        'success'
                    );

                    document.dispatchEvent(
                        new CustomEvent(
                            'petsandlocks:wishlist-updated',
                            {
                                detail: response
                            }
                        )
                    );

                } catch (error) {

                    app.toast(
                        error.message ||
                        'Unable to update your wishlist.',
                        'error'
                    );

                } finally {

                    pendingForms.delete(form);

                    operationPending = false;

                    if (button) {

                        button.disabled = false;

                        button.removeAttribute('aria-busy');

                        button.classList.remove('is-loading');
                    }
                }
            }
        );
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initialiseWishlist,
            { once: true }
        );

    } else {

        initialiseWishlist();
    }

})();

