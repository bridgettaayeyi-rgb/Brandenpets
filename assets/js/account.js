
/* ==========================================
   brandenpets — CUSTOMER ACCOUNT
========================================== */

(function () {

    'use strict';

    const app = window.PetsAndLocks;
    const root = document.querySelector('[data-account-page]');

    if (!app || !root) return;

    const $ = (selector, parent = root) =>
        parent.querySelector(selector);

    const $$ = (selector, parent = root) =>
        Array.from(parent.querySelectorAll(selector));

    const pendingForms = new WeakSet();
    const dialogTriggers = new WeakMap();


    /* ==========================================
       1. SHARED FUNCTIONS
    ========================================== */

    function showFeedback(element, message, type = 'success') {

        if (!element) return;

        element.textContent = message;
        element.hidden = false;

        element.classList.remove('is-success', 'is-error');

        element.classList.add(
            type === 'error' ? 'is-error' : 'is-success'
        );
    }

    function clearFeedback(element) {

        if (!element) return;

        element.textContent = '';
        element.hidden = true;

        element.classList.remove('is-success', 'is-error');
    }

    function getFormFeedback(form) {

        let feedback = $(
            '[data-account-form-feedback], [data-account-feedback]',
            form
        );

        if (!feedback) {

            feedback = document.createElement('div');

            feedback.className = 'account-form-feedback';
            feedback.setAttribute('role', 'status');
            feedback.hidden = true;

            form.appendChild(feedback);
        }

        return feedback;
    }

    function getErrorMessage(error) {

        return error?.data?.message
            || error?.message
            || 'Something went wrong. Please try again.';
    }

    function getFormRoute(form) {

        const action = new URL(
            form.action,
            window.location.href
        );

        if (action.origin !== window.location.origin) {
            throw new Error('Invalid form destination.');
        }

        const route = action.searchParams.get('page');

        if (!route || !/^[a-z_]+$/.test(route)) {
            throw new Error('Invalid form route.');
        }

        return route;
    }

    async function submitAccountForm(form) {

        if (pendingForms.has(form)) return null;

        if (!form.reportValidity()) return null;

        const feedback = getFormFeedback(form);

        clearFeedback(feedback);

        const buttons = $$(
            'button[type="submit"], input[type="submit"]',
            form
        );

        const originalStates = buttons.map(
            button => button.disabled
        );

        pendingForms.add(form);

        try {

            const route = getFormRoute(form);
            const data = new FormData(form);

            buttons.forEach(button => {
                button.disabled = true;
            });

            form.setAttribute('aria-busy', 'true');

            const result = await app.request(route, {
                method: 'POST',
                data: data
            });

            if (!result || !result.success) {

                throw new Error(
                    result?.message || 'The request was unsuccessful.'
                );
            }

            showFeedback(
                feedback,
                result.message || 'Request completed successfully.'
            );

            return result;

        } catch (error) {

            showFeedback(
                feedback,
                getErrorMessage(error),
                'error'
            );

            return null;

        } finally {

            pendingForms.delete(form);

            form.removeAttribute('aria-busy');

            buttons.forEach((button, index) => {
                button.disabled = originalStates[index];
            });
        }
    }

    function refreshAccount() {
        window.location.reload();
    }

    function setFormValue(form, name, value) {

        const field = form.elements.namedItem(name);

        if (field) {
            field.value = value ?? '';
        }
    }

    function formatStatus(value) {

        return String(value || 'Unknown')
            .replace(/_/g, ' ')
            .replace(/\b\w/g, letter => letter.toUpperCase());
    }

    function formatDate(value) {

        if (!value) return 'Not specified';

        const match = String(value).match(
            /^(\d{4})-(\d{2})-(\d{2})/
        );

        if (!match) return String(value);

        const date = new Date(
            Number(match[1]),
            Number(match[2]) - 1,
            Number(match[3])
        );

        return new Intl.DateTimeFormat('en-GB', {
            day: 'numeric',
            month: 'short',
            year: 'numeric'
        }).format(date);
    }


    /* ==========================================
       2. ACCOUNT MOBILE NAVIGATION
    ========================================== */

    function initAccountNavigation() {

        const toggle = $('[data-account-menu-toggle]');
        const sidebar = $('[data-account-sidebar]');

        if (!toggle || !sidebar) return;

        const mobile = window.matchMedia(
            '(max-width: 900px)'
        );

        function setExpanded(expanded) {

            sidebar.classList.toggle(
                'is-collapsed',
                !expanded
            );

            toggle.setAttribute(
                'aria-expanded',
                String(expanded)
            );
        }

        function syncNavigation() {

            toggle.hidden = !mobile.matches;

            setExpanded(!mobile.matches);
        }

        toggle.addEventListener('click', () => {

            const expanded =
                toggle.getAttribute('aria-expanded') === 'true';

            setExpanded(!expanded);
        });

        mobile.addEventListener('change', syncNavigation);

        syncNavigation();
    }


    /* ==========================================
       3. NATIVE ACCOUNT DIALOGS
    ========================================== */

    function openAccountDialog(dialog, trigger = null) {

        if (!dialog || dialog.open) return;

        dialogTriggers.set(
            dialog,
            trigger || document.activeElement
        );

        dialog.showModal();
    }

    function closeAccountDialog(dialog) {

        if (!dialog || !dialog.open) return;

        const form = $('form', dialog);

        if (form && pendingForms.has(form)) return;

        dialog.close();
    }

    function initAccountDialogs() {

        $$('.account-dialog').forEach(dialog => {

            $$('[data-account-dialog-close]', dialog)
                .forEach(button => {

                    button.addEventListener('click', () => {
                        closeAccountDialog(dialog);
                    });
                });

            dialog.addEventListener('cancel', event => {

                const form = $('form', dialog);

                if (form && pendingForms.has(form)) {
                    event.preventDefault();
                }
            });

            dialog.addEventListener('close', () => {

                const trigger = dialogTriggers.get(dialog);

                if (trigger && trigger.isConnected) {
                    trigger.focus();
                }
            });

            dialog.addEventListener('click', event => {

                if (event.target !== dialog) return;

                const rect = dialog.getBoundingClientRect();

                const outside =
                    event.clientX < rect.left ||
                    event.clientX > rect.right ||
                    event.clientY < rect.top ||
                    event.clientY > rect.bottom;

                if (outside) {
                    closeAccountDialog(dialog);
                }
            });
        });
    }


    /* ==========================================
       4. IMAGE VALIDATION
    ========================================== */

    function validateImage(file) {

        if (!file) return '';

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!allowedTypes.includes(file.type)) {

            return 'Please select a JPG, PNG or WebP image.';
        }

        return '';
    }


    /* ==========================================
       5. PROFILE MANAGEMENT
    ========================================== */

    function initProfileManagement() {

        const imageInput = $('[data-profile-image-input]');
        const imageForm = $('[data-profile-image-form]');
        const removeForm = $('[data-profile-remove-form]');
        const profileForm = $('[data-account-profile-form]');

        const preview = $('[data-profile-preview]');
        const initial = $('[data-profile-initial]');

        let previewUrl = null;

        const originalImage = preview?.getAttribute('src') || '';

        const originalPreviewHidden = preview?.hidden;
        const originalInitialHidden = initial?.hidden;

        function restorePreview() {

            if (previewUrl) {

                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }

            if (preview) {

                if (originalImage) {
                    preview.src = originalImage;
                } else {
                    preview.removeAttribute('src');
                }

                preview.hidden = originalPreviewHidden;
            }

            if (initial) {
                initial.hidden = originalInitialHidden;
            }
        }

        if (imageInput) {

            imageInput.addEventListener('change', () => {

                restorePreview();

                const file = imageInput.files?.[0];

                imageInput.setCustomValidity('');

                if (!file) return;

                const error = validateImage(file);

                if (error) {

                    imageInput.value = '';

                    imageInput.setCustomValidity(error);
                    imageInput.reportValidity();

                    return;
                }

                if (preview) {

                    previewUrl = URL.createObjectURL(file);

                    preview.src = previewUrl;
                    preview.hidden = false;

                    if (initial) initial.hidden = true;
                }
            });
        }

        if (imageForm) {

            imageForm.addEventListener('reset', () => {

                restorePreview();

                imageInput?.setCustomValidity('');
            });

            imageForm.addEventListener('submit', event => {

                const file = imageInput?.files?.[0];

                if (!file) {

                    event.preventDefault();

                    app.toast(
                        'Please select a profile image.',
                        'error'
                    );

                    return;
                }

                const error = validateImage(file);

                if (error) {

                    event.preventDefault();

                    app.toast(error, 'error');
                }
            });
        }

        if (removeForm) {

            removeForm.addEventListener('submit', event => {

                if (!window.confirm(
                    'Remove your current profile picture?'
                )) {
                    event.preventDefault();
                }
            });
        }

        if (profileForm) {

            const phone = $('[data-account-phone]', profileForm);

            function validatePhone() {

                if (!phone) return true;

                phone.value = phone.value
                    .trim()
                    .replace(/[\s()-]/g, '');

                const valid =
                    phone.value === '' ||
                    /^\+?[0-9]{9,15}$/.test(phone.value);

                phone.setCustomValidity(
                    valid
                        ? ''
                        : 'Enter a valid phone number of 9–15 digits.'
                );

                return valid;
            }

            phone?.addEventListener('input', () => {
                phone.setCustomValidity('');
            });

            phone?.addEventListener('blur', validatePhone);

            profileForm.addEventListener('submit', event => {

                const name = profileForm.elements.namedItem('name');

                if (name) {
                    name.value = name.value.trim();
                }

                validatePhone();

                if (!profileForm.reportValidity()) {
                    event.preventDefault();
                }
            });
        }
    }


    /* ==========================================
       6. CREATE AND EDIT PET PROFILES
    ========================================== */

    function initPetProfileForm() {

        const dialog = $('[data-pet-form-dialog]');
        const form = $('[data-pet-profile-form]');

        if (!dialog || !form) return;

        const title = $('[data-pet-form-title]', dialog);
        const submit = $('[data-pet-form-submit]', form);

        const birthDate = $('[data-pet-birth-date]', form);
        const estimatedAge = $('[data-pet-estimated-age]', form);

        const photoGroup = $('[data-pet-create-photo]', form);

        const photoInput = $('input[name="photo"]', form);

        const editableFields = [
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
        ];

        function syncAgeFields() {

            if (!birthDate || !estimatedAge) return;

            estimatedAge.disabled = Boolean(birthDate.value);

            if (birthDate.value) {
                estimatedAge.value = '';
            }
        }

        function configureForm(mode, record = {}) {

            form.reset();

            clearFeedback(getFormFeedback(form));

            const editing = mode === 'edit';

            const route = editing
                ? form.dataset.updateRoute
                : form.dataset.createRoute;

            form.action = app.pageUrl(route);

            setFormValue(
                form,
                'pet_id',
                editing ? record.id : ''
            );

            if (title) {

                title.textContent = editing
                    ? 'Edit Pet Profile'
                    : 'Add a Pet';
            }

            if (submit) {

                submit.textContent = editing
                    ? 'Save Changes'
                    : 'Add Pet';

                submit.disabled = false;
            }

            if (photoGroup) {
                photoGroup.hidden = editing;
            }

            if (photoInput) {

                photoInput.disabled = editing;
                photoInput.value = '';
                photoInput.setCustomValidity('');
            }

            if (editing) {

                editableFields.forEach(field => {

                    setFormValue(
                        form,
                        field,
                        record[field]
                    );
                });
            }

            syncAgeFields();
        }

        $$('[data-pet-create]').forEach(button => {

            button.addEventListener('click', () => {

                configureForm('create');

                openAccountDialog(dialog, button);
            });
        });

        $$('[data-pet-edit]').forEach(button => {

            button.addEventListener('click', () => {

                try {

                    const record = JSON.parse(
                        button.dataset.petRecord || '{}'
                    );

                    if (!Number.isInteger(Number(record.id)) ||
                        Number(record.id) <= 0) {

                        throw new Error('Invalid pet profile.');
                    }

                    configureForm('edit', record);

                    openAccountDialog(dialog, button);

                } catch (error) {

                    app.toast(
                        'Unable to open this pet profile.',
                        'error'
                    );
                }
            });
        });

        birthDate?.addEventListener(
            'change',
            syncAgeFields
        );

        photoInput?.addEventListener('change', () => {

            const error = validateImage(
                photoInput.files?.[0]
            );

            photoInput.setCustomValidity(error);

            if (error) photoInput.reportValidity();
        });

        form.addEventListener('submit', async event => {

            event.preventDefault();

            if (pendingForms.has(form)) return;

            ['name', 'species', 'breed'].forEach(name => {

                const field = form.elements.namedItem(name);

                if (field) {
                    field.value = field.value.trim();
                }
            });

            syncAgeFields();

            const result = await submitAccountForm(form);

            if (result) refreshAccount();
        });
    }


    /* ==========================================
       7. PET PHOTO MANAGEMENT
    ========================================== */

    function initPetPhotoManagement() {

        const dialog = $('[data-pet-photo-dialog]');
        const form = $('[data-pet-photo-form]');

        if (!dialog || !form) return;

        const input = $('input[name="photo"]', form);

        $$('[data-pet-photo]').forEach(button => {

            button.addEventListener('click', () => {

                form.reset();

                clearFeedback(getFormFeedback(form));

                input?.setCustomValidity('');

                setFormValue(
                    form,
                    'pet_id',
                    button.dataset.petPhoto
                );

                openAccountDialog(dialog, button);
            });
        });

        input?.addEventListener('change', () => {

            const error = validateImage(
                input.files?.[0]
            );

            input.setCustomValidity(error);

            if (error) input.reportValidity();
        });

        form.addEventListener('submit', async event => {

            event.preventDefault();

            const result = await submitAccountForm(form);

            if (result) refreshAccount();
        });
    }


    /* ==========================================
       8. DELETE PET PROFILE
    ========================================== */

    function initPetDeletion() {

        const dialog = $('[data-pet-delete-dialog]');
        const form = $('[data-pet-delete-form]');

        if (!dialog || !form) return;

        const petName = $('[data-pet-delete-name]', dialog);

        $$('[data-pet-delete]').forEach(button => {

            button.addEventListener('click', () => {

                form.reset();

                clearFeedback(getFormFeedback(form));

                setFormValue(
                    form,
                    'pet_id',
                    button.dataset.petDelete
                );

                if (petName) {

                    petName.textContent =
                        button.dataset.petName || 'this pet';
                }

                openAccountDialog(dialog, button);
            });
        });

        form.addEventListener('submit', async event => {

            event.preventDefault();

            const result = await submitAccountForm(form);

            if (result) refreshAccount();
        });
    }


    /* ==========================================
       9. PET PROFILE DETAILS
    ========================================== */

    function createDetailList(records) {

        const list = document.createElement('dl');

        list.className = 'account-detail-list';

        records.forEach(([label, value]) => {

            const row = document.createElement('div');

            const term = document.createElement('dt');
            const description = document.createElement('dd');

            term.textContent = label;

            description.textContent =
                value === null ||
                value === undefined ||
                value === ''
                    ? 'Not specified'
                    : String(value);

            row.append(term, description);

            list.appendChild(row);
        });

        return list;
    }

    function renderPetHistory(
        container,
        title,
        records,
        nameField
    ) {

        const heading = document.createElement('h4');

        heading.textContent = title;

        container.appendChild(heading);

        if (!Array.isArray(records) || records.length === 0) {

            const message = document.createElement('p');

            message.textContent = 'No records available.';

            container.appendChild(message);

            return;
        }

        const list = document.createElement('div');

        list.className = 'account-activity-list';

        records.forEach(record => {

            const item = document.createElement('div');

            item.className = 'account-activity-card';

            const name = document.createElement('strong');

            name.textContent =
                record[nameField] || 'Pet-care activity';

            const details = document.createElement('small');

            details.textContent = [
                formatDate(
                    record.confirmed_date ||
                    record.preferred_date ||
                    record.created_at
                ),
                formatStatus(record.status)
            ].join(' · ');

            item.append(name, details);

            list.appendChild(item);
        });

        container.appendChild(list);
    }

    function initPetDetails() {

        const dialog = $('[data-pet-details-dialog]');

        const content = $('[data-pet-details-content]');

        if (!dialog || !content) return;

        let controller = null;
        let requestNumber = 0;

        $$('[data-pet-details]').forEach(button => {

            button.addEventListener('click', async () => {

                controller?.abort();

                controller = new AbortController();

                const currentRequest = ++requestNumber;

                content.textContent = 'Loading pet details...';

                openAccountDialog(dialog, button);

                try {

                    const result = await app.request(
                        'pet_profile_details',
                        {
                            parameters: {
                                id: button.dataset.petDetails
                            },
                            signal: controller.signal
                        }
                    );

                    if (currentRequest !== requestNumber) return;

                    if (!result.success || !result.details?.pet) {

                        throw new Error(
                            result.message ||
                            'Pet details could not be loaded.'
                        );
                    }

                    const details = result.details;
                    const pet = details.pet;

                    content.replaceChildren();

                    const heading = document.createElement('h3');

                    heading.textContent = pet.name || 'Pet Profile';

                    content.appendChild(heading);

                    content.appendChild(
                        createDetailList([
                            ['Species', pet.species],
                            ['Breed', pet.breed],
                            ['Sex', formatStatus(pet.sex)],
                            ['Date of birth', formatDate(pet.date_of_birth)],
                            [
                                'Age',
                                pet.age_months != null
                                    ? `${pet.age_months} months`
                                    : 'Not specified'
                            ],
                            [
                                'Weight',
                                pet.weight != null
                                    ? `${pet.weight} kg`
                                    : 'Not specified'
                            ],
                            ['Vaccination', pet.vaccination_status],
                            ['Allergies', pet.allergies],
                            ['Care notes', pet.care_notes]
                        ])
                    );

                    renderPetHistory(
                        content,
                        'Appointment History',
                        details.appointments,
                        'service_name'
                    );

                    renderPetHistory(
                        content,
                        'Training History',
                        details.training,
                        'training_title'
                    );

                } catch (error) {

                    if (
                        error.name === 'AbortError' ||
                        currentRequest !== requestNumber
                    ) return;

                    content.textContent = getErrorMessage(error);
                }
            });
        });

        dialog.addEventListener('close', () => {

            requestNumber++;

            controller?.abort();
        });
    }


    /* END OF PART A — CONTINUE WITH PART B */

    /* ==========================================
       PART B — ORDERS AND BOOKINGS
    ========================================== */

    /* 10. ORDER CANCELLATION */

    function initOrderCancellation() {

        const dialog = $('[data-order-cancel-dialog]');
        const form = $('[data-order-cancel-form]');

        if (!dialog || !form) return;

        $$('[data-order-cancel]').forEach(button => {

            button.addEventListener('click', () => {

                form.reset();

                clearFeedback(getFormFeedback(form));

                const orderId =
                    button.dataset.orderCancel ||
                    form.elements.namedItem('order_id')?.defaultValue;

                setFormValue(form, 'order_id', orderId);

                openAccountDialog(dialog, button);
            });
        });

        form.addEventListener('submit', async event => {

            event.preventDefault();

            if (pendingForms.has(form)) return;

            const reason = form.elements.namedItem('reason');

            if (reason) {

                reason.value = reason.value.trim();

                if (!reason.value) {

                    showFeedback(
                        getFormFeedback(form),
                        'Please provide a cancellation reason.',
                        'error'
                    );

                    return;
                }
            }

            const result = await submitAccountForm(form);

            if (result) {

                $$('button[type="submit"]', form)
                    .forEach(button => {
                        button.disabled = true;
                    });

                app.toast(
                    result.message ||
                    'Your cancellation request has been submitted.',
                    'success'
                );

                closeAccountDialog(dialog);

                $$('[data-order-cancel]').forEach(button => {
                    button.disabled = true;
                });

                showFeedback(
                    $('[data-account-feedback]'),
                    result.message ||
                    'Cancellation requested. Please await our team’s response.'
                );
            }
        });
    }


    /* 11. ORDER TRACKING */

    function initOrderTracking() {

        const resultContainer = $('[data-tracking-result]');

        if (!resultContainer) return;

        $$('[data-track-order]').forEach(button => {

            button.addEventListener('click', async () => {

                const trackingNumber =
                    button.dataset.trackOrder?.trim();

                if (!trackingNumber || button.disabled) return;

                button.disabled = true;

                resultContainer.hidden = false;

                resultContainer.textContent =
                    'Retrieving tracking information...';

                try {

                    const result = await app.request(
                        'track_order',
                        {
                            parameters: {
                                tracking_number: trackingNumber
                            }
                        }
                    );

                    if (!result.success || !result.tracking) {

                        throw new Error(
                            result.message ||
                            'Tracking information is unavailable.'
                        );
                    }

                    const tracking = result.tracking;

                    resultContainer.replaceChildren();

                    const heading = document.createElement('h4');

                    heading.textContent = 'Latest Delivery Information';

                    resultContainer.appendChild(heading);

                    resultContainer.appendChild(
                        createDetailList([
                            [
                                'Tracking number',
                                tracking.tracking_number ||
                                trackingNumber
                            ],
                            [
                                'Delivery status',
                                formatStatus(tracking.status)
                            ],
                            [
                                'Courier',
                                tracking.courier_name
                            ],
                            [
                                'Courier phone',
                                tracking.courier_phone
                            ],
                            [
                                'Estimated delivery',
                                formatDate(tracking.estimated_delivery)
                            ],
                            [
                                'Dispatched',
                                formatDate(tracking.dispatched_at)
                            ],
                            [
                                'Delivered',
                                formatDate(tracking.delivered_at)
                            ]
                        ])
                    );

                } catch (error) {

                    resultContainer.textContent =
                        getErrorMessage(error);

                } finally {

                    button.disabled = false;
                }
            });
        });
    }


    /* 12. PAYMENT RETRY */

    function initPaymentRetry() {

        $$('form[data-payment-retry]').forEach(form => {

            form.addEventListener('submit', async event => {

                event.preventDefault();

                if (pendingForms.has(form)) return;

                const result = await submitAccountForm(form);

                if (!result) return;

                const paymentUrl =
                    result.authorization_url ||
                    result.payment_url ||
                    result.data?.authorization_url ||
                    result.payment?.authorization_url;

                if (!paymentUrl) {

                    showFeedback(
                        getFormFeedback(form),
                        'Payment could not be opened. Please check your order status before retrying.',
                        'error'
                    );

                    return;
                }

                try {

                    const destination = new URL(paymentUrl);

                    const allowedHosts = [
                        'checkout.paystack.com'
                    ];

                    if (
                        destination.protocol !== 'https:' ||
                        !allowedHosts.includes(destination.hostname) ||
                        destination.username ||
                        destination.password ||
                        destination.port
                    ) {

                        throw new Error(
                            'Invalid payment destination.'
                        );
                    }

                    $$('button[type="submit"]', form)
                        .forEach(button => {
                            button.disabled = true;
                        });

                    window.location.assign(destination.href);

                } catch (error) {

                    showFeedback(
                        getFormFeedback(form),
                        getErrorMessage(error),
                        'error'
                    );
                }
            });
        });
    }


    /* 13. APPOINTMENTS AND TRAINING */

    function initBookingManagement() {

        const allowedRoutes = [
            'reschedule_appointment',
            'cancel_appointment',
            'training_cancel'
        ];

        $$('form[data-account-async-form], form[data-account-ajax]')
            .forEach(form => {

                let route;

                try {

                    route = getFormRoute(form);

                } catch (error) {

                    return;
                }

                if (!allowedRoutes.includes(route)) return;

                form.addEventListener('submit', async event => {

                    event.preventDefault();

                    if (pendingForms.has(form)) return;

                    const feedback = getFormFeedback(form);

                    clearFeedback(feedback);

                    const reason = form.elements.namedItem('reason');

                    if (reason) {

                        reason.value = reason.value.trim();

                        if (reason.required && !reason.value) {

                            showFeedback(
                                feedback,
                                'Please provide a reason.',
                                'error'
                            );

                            return;
                        }
                    }

                    if (route === 'reschedule_appointment') {

                        const date =
                            form.elements.namedItem('preferred_date');

                        const time =
                            form.elements.namedItem('preferred_time');

                        if (!date?.value || !time?.value) {

                            showFeedback(
                                feedback,
                                'Select your preferred date and time.',
                                'error'
                            );

                            return;
                        }

                        const selectedDate = new Date(
                            `${date.value}T${time.value}`
                        );

                        if (
                            Number.isNaN(selectedDate.getTime()) ||
                            selectedDate.getTime() <= Date.now()
                        ) {

                            showFeedback(
                                feedback,
                                'Please select a future date and time.',
                                'error'
                            );

                            return;
                        }
                    }

                    const confirmation =
                        form.dataset.accountConfirm;

                    if (
                        confirmation &&
                        !window.confirm(confirmation)
                    ) {

                        return;
                    }

                    const result = await submitAccountForm(form);

                    if (!result) return;

                    $$('button[type="submit"]', form)
                        .forEach(button => {
                            button.disabled = true;
                        });

                    app.toast(
                        result.message ||
                        'Your request has been submitted.',
                        'success'
                    );

                    refreshAccount();
                });
            });
    }


    /* END OF PART B */

    /* ==========================================
       PART C — NOTIFICATIONS AND SECURITY
    ========================================== */

    /* 14. NOTIFICATION MANAGEMENT */

    function initNotifications() {

        const panel = $('[data-notifications-panel]');

        if (!panel) return;

        const list = $('[data-notification-list]', panel);

        const feedback = $('[data-notification-feedback]', panel);

        const emptyState = $('[data-notifications-empty]', panel);

        const unreadTotal = $(
            '[data-notification-unread-total]',
            panel
        );

        const markAllButton = $(
            '[data-notification-operation="read_all"]',
            panel
        );

        let busy = false;

        function updateUnreadCount(count) {

            const value = Number(count);

            if (!Number.isFinite(value) || value < 0) return;

            if (unreadTotal) {

                unreadTotal.textContent = String(value);
            }

            app.updateCounter('notifications', value);

            if (markAllButton) {

                markAllButton.disabled = value === 0;
            }
        }

        function updateRecord(record, isRead) {

            if (!record) return;

            record.dataset.notificationRead =
                isRead ? '1' : '0';

            record.classList.toggle(
                'is-unread',
                !isRead
            );

            const dot = $(
                '[data-notification-unread-dot]',
                record
            );

            if (dot) dot.hidden = isRead;

            const toggle = $(
                '[data-notification-toggle]',
                record
            );

            if (toggle) {

                toggle.dataset.notificationOperation =
                    isRead ? 'unread' : 'read';

                toggle.textContent =
                    isRead ? 'Mark as Unread' : 'Mark as Read';
            }
        }

        function checkEmptyState() {

            if (!list || !emptyState) return;

            const hasRecords = Boolean(
                $('[data-notification-id]', list)
            );

            list.hidden = !hasRecords;

            emptyState.hidden = hasRecords;
        }

        async function performOperation(operation, record = null) {

            if (busy) return false;

            const allowedOperations = [
                'read',
                'unread',
                'read_all',
                'delete',
                'delete_read'
            ];

            if (!allowedOperations.includes(operation)) {

                return false;
            }

            const requiresId = [
                'read',
                'unread',
                'delete'
            ].includes(operation);

            const notificationId =
                record?.dataset.notificationId;

            if (
                requiresId &&
                !/^[1-9]\d*$/.test(notificationId || '')
            ) {

                return false;
            }

            busy = true;

            clearFeedback(feedback);

            const buttons = $$(
                '[data-notification-operation]',
                panel
            );

            const originalStates = buttons.map(
                button => button.disabled
            );

            buttons.forEach(button => {
                button.disabled = true;
            });

            panel.setAttribute('aria-busy', 'true');

            let unreadCount = null;

            try {

                const data = new FormData();

                data.append('operation', operation);

                if (requiresId) {

                    data.append(
                        'notification_id',
                        notificationId
                    );
                }

                const result = await app.request(
                    'notification_action',
                    {
                        method: 'POST',
                        data: data
                    }
                );

                if (!result.success) {

                    throw new Error(
                        result.message ||
                        'Notification could not be updated.'
                    );
                }

                switch (operation) {

                    case 'read':

                        updateRecord(record, true);

                        break;

                    case 'unread':

                        updateRecord(record, false);

                        break;

                    case 'read_all':

                        $$('[data-notification-id]', panel)
                            .forEach(item => {

                                updateRecord(item, true);
                            });

                        break;

                    case 'delete':

                        record?.remove();

                        break;

                    case 'delete_read':

                        $$(
                            '[data-notification-read="1"]',
                            panel
                        ).forEach(item => {

                            item.remove();
                        });

                        break;
                }

                if (result.unread_count != null) {

                    unreadCount = result.unread_count;

                } else if (operation === 'read_all') {

                    unreadCount = 0;
                }

                checkEmptyState();

                if (
                    operation === 'delete' ||
                    operation === 'delete_read'
                ) {

                    // Reload to retrieve any older records
                    // that were not initially displayed.

                    refreshAccount();

                } else {

                    showFeedback(
                        feedback,
                        result.message ||
                        'Notifications updated.'
                    );
                }

                return true;

            } catch (error) {

                showFeedback(
                    feedback,
                    getErrorMessage(error),
                    'error'
                );

                return false;

            } finally {

                busy = false;

                panel.removeAttribute('aria-busy');

                buttons.forEach((button, index) => {

                    if (button.isConnected) {

                        button.disabled =
                            originalStates[index];
                    }
                });

                if (unreadCount !== null) {

                    updateUnreadCount(unreadCount);
                }
            }
        }

        panel.addEventListener('click', async event => {

            const button = event.target.closest(
                '[data-notification-operation]'
            );

            if (button && panel.contains(button)) {

                event.preventDefault();

                if (busy || button.disabled) return;

                const operation =
                    button.dataset.notificationOperation;

                const record = button.closest(
                    '[data-notification-id]'
                );

                if (
                    operation === 'delete' &&
                    !window.confirm('Delete this notification?')
                ) {

                    return;
                }

                if (
                    operation === 'delete_read' &&
                    !window.confirm('Clear all read notifications?')
                ) {

                    return;
                }

                await performOperation(operation, record);

                return;
            }

            const link = event.target.closest(
                '[data-notification-open]'
            );

            if (!link || !panel.contains(link)) return;

            // Preserve normal browser behaviour for
            // opening links in another tab.

            if (
                event.ctrlKey ||
                event.metaKey ||
                event.shiftKey ||
                event.altKey
            ) {

                return;
            }

            const record = link.closest(
                '[data-notification-id]'
            );

            if (
                !record ||
                record.dataset.notificationRead === '1'
            ) {

                return;
            }

            event.preventDefault();

            if (busy) return;

            const success = await performOperation(
                'read',
                record
            );

            if (success) {

                window.location.assign(link.href);
            }
        });
    }


    /* ==========================================
       15. PASSWORD VISIBILITY
    ========================================== */

    function initPasswordVisibility() {

        $$('[data-account-password-toggle]')
            .forEach(button => {

                const input = document.getElementById(
                    button.dataset.accountPasswordToggle
                );

                if (!input || !root.contains(input)) return;

                const originalLabel =
                    button.getAttribute('aria-label') ||
                    'Show password';

                button.addEventListener('click', () => {

                    const visible = input.type === 'password';

                    input.type = visible
                        ? 'text'
                        : 'password';

                    button.setAttribute(
                        'aria-pressed',
                        String(visible)
                    );

                    button.setAttribute(
                        'aria-label',
                        visible
                            ? originalLabel.replace(/^Show/, 'Hide')
                            : originalLabel
                    );

                    const icon = document.createElement('i');

                    icon.setAttribute(
                        'data-lucide',
                        visible ? 'eye-off' : 'eye'
                    );

                    icon.setAttribute(
                        'aria-hidden',
                        'true'
                    );

                    button.replaceChildren(icon);

                    window.lucide?.createIcons();
                });
            });
    }


    /* ==========================================
       16. PASSWORD VALIDATION
    ========================================== */

    function initPasswordValidation() {

        const form = $('[data-account-password-form]');

        if (!form) return;

        const current = form.elements.namedItem(
            'current_password'
        );

        const password = $('[data-account-new-password]', form);

        const confirmation = $(
            '[data-account-password-confirmation]',
            form
        );

        const strength = $('[data-password-strength]', form);

        const strengthBar = $(
            '[data-password-strength-bar]',
            form
        );

        const strengthLabel = $(
            '[data-password-strength-label]',
            form
        );

        const matchFeedback = $(
            '[data-password-match-feedback]',
            form
        );

        const feedback = $(
            '[data-account-password-feedback]',
            form
        );

        if (!current || !password || !confirmation) return;

        function byteLength(value) {

            return new TextEncoder().encode(value).length;
        }

        function updateStrength() {

            if (!strength || !strengthBar || !strengthLabel) {

                return;
            }

            const value = password.value;

            strength.hidden = value.length === 0;

            let score = 0;

            if (value.length >= 8) score++;
            if (value.length >= 12) score++;
            if (/[a-z]/.test(value)) score++;
            if (/[A-Z]/.test(value)) score++;
            if (/[0-9]/.test(value)) score++;
            if (/[^a-zA-Z0-9]/.test(value)) score++;

            strengthBar.classList.remove(
                'is-weak',
                'is-medium',
                'is-strong'
            );

            if (value.length < 8 || score <= 2) {

                strengthBar.style.width = '30%';

                strengthBar.classList.add('is-weak');

                strengthLabel.textContent = 'Weak password';

            } else if (score <= 4) {

                strengthBar.style.width = '65%';

                strengthBar.classList.add('is-medium');

                strengthLabel.textContent = 'Moderate password';

            } else {

                strengthBar.style.width = '100%';

                strengthBar.classList.add('is-strong');

                strengthLabel.textContent =
                    'Strong by basic complexity checks';
            }
        }

        function validatePasswords() {

            password.setCustomValidity('');

            confirmation.setCustomValidity('');

            const bytes = byteLength(password.value);

            if (password.value && (bytes < 8 || bytes > 72)) {

                password.setCustomValidity(
                    'Password must contain between 8 and 72 bytes.'
                );

            } else if (
                password.value &&
                password.value === current.value
            ) {

                password.setCustomValidity(
                    'Your new password must differ from your current password.'
                );
            }

            const matches =
                password.value === confirmation.value;

            if (confirmation.value && !matches) {

                confirmation.setCustomValidity(
                    'Passwords do not match.'
                );
            }

            if (matchFeedback) {

                matchFeedback.hidden =
                    confirmation.value.length === 0;

                matchFeedback.textContent = matches
                    ? 'Passwords match.'
                    : 'Passwords do not match.';

                matchFeedback.classList.toggle(
                    'is-success',
                    matches
                );

                matchFeedback.classList.toggle(
                    'is-error',
                    !matches
                );
            }

            return form.checkValidity();
        }

        [current, password, confirmation].forEach(input => {

            input.addEventListener('input', () => {

                clearFeedback(feedback);

                updateStrength();

                validatePasswords();
            });
        });

        form.addEventListener('submit', event => {

            if (!validatePasswords()) {

                event.preventDefault();

                form.reportValidity();

                showFeedback(
                    feedback,
                    'Please correct the password requirements.',
                    'error'
                );

                return;
            }

            // Allow normal PHP submission.
            // AccountController handles the redirect.
        });

        form.addEventListener('reset', () => {

            password.setCustomValidity('');

            confirmation.setCustomValidity('');

            if (strength) strength.hidden = true;

            if (strengthBar) {

                strengthBar.style.width = '0';

                strengthBar.classList.remove(
                    'is-weak',
                    'is-medium',
                    'is-strong'
                );
            }

            if (matchFeedback) {

                matchFeedback.hidden = true;

                matchFeedback.textContent = '';
            }

            clearFeedback(feedback);

            $$('[data-account-password-toggle]', form)
                .forEach(button => {

                    const input = document.getElementById(
                        button.dataset.accountPasswordToggle
                    );

                    if (input?.type === 'text') {

                        button.click();
                    }
                });
        });
    }


    /* ==========================================
       17. INITIALISE CUSTOMER DASHBOARD
    ========================================== */

    function initAccount() {

        const initialisers = [
            initAccountNavigation,
            initAccountDialogs,
            initProfileManagement,
            initPetProfileForm,
            initPetPhotoManagement,
            initPetDeletion,
            initPetDetails,
            initOrderCancellation,
            initOrderTracking,
            initPaymentRetry,
            initBookingManagement,
            initNotifications,
            initPasswordVisibility,
            initPasswordValidation
        ];

        initialisers.forEach(initialise => {

            try {

                initialise();

            } catch (error) {

                console.error(
                    'Account initialisation failed:',
                    initialise.name,
                    error
                );
            }
        });

        window.lucide?.createIcons();
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initAccount,
            { once: true }
        );

    } else {

        initAccount();
    }

})();

/* ==========================================
   END OF CUSTOMER ACCOUNT JAVASCRIPT
========================================== */
