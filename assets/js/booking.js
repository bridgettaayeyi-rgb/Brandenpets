/*
 * Contribution declaration
 *
 * I contributed to the idea and project by doing the following.
 *
 * I specified that customers should see what happened after submitting a booking request.
 *
 * Code structure and execution. The booking script reads service, pet and schedule choices,
 * submits the form asynchronously and displays confirmation or an error. On success, it links to
 * the appointment returned by the server so customers can revisit their request.
 *
 * AI assistance. AI connected the booking success message to the individual appointment
 * confirmation page.
 *
 */

/* =========================================
   brandenpets
   SERVICES, TRAINING & APPOINTMENTS
========================================= */

(function () {
    'use strict';

    /* =====================================
       01. CATALOGUE INTERACTIONS
    ===================================== */

    function initCareCatalogue() {

        const catalogue = document.querySelector(
            '[data-care-catalogue]'
        );

        if (!catalogue) return;

        const app = window.PetsAndLocks;

        const dialog = catalogue.querySelector(
            '[data-care-tip-dialog]'
        );

        const content = catalogue.querySelector(
            '[data-care-tip-content]'
        );

        const closeButton = catalogue.querySelector(
            '[data-care-tip-close]'
        );

        if (!dialog || !content) return;

        let activeRequest = null;
        let requestVersion = 0;
        let previousFocus = null;
        let previousOverflow = null;


        /* =================================
           02. SAFE ELEMENT CREATION
        ================================= */

        function createElement(tag, className, text) {

            const element = document.createElement(tag);

            if (className) {
                element.className = className;
            }

            if (text !== undefined && text !== null) {
                element.textContent = String(text);
            }

            return element;
        }


        /* =================================
           03. SAFE MEDIA URLS
        ================================= */

        function getMediaUrl(path) {

            if (typeof path !== 'string') {
                return null;
            }

            const value = path.trim();

            if (!value) return null;

            const base = new URL(
                app.pageUrl('home'),
                window.location.href
            );

            base.search = '';
            base.hash = '';

            // Only permit local assets and uploads.
            if (
                /^(assets|uploads)\/[a-zA-Z0-9_./ -]+$/.test(value)
                && !value.includes('..')
            ) {
                return new URL(value, base).href;
            }

            return null;
        }


        /* =================================
           04. FORMAT RESOURCE DURATION
        ================================= */

        function formatDuration(seconds) {

            const duration = Number(seconds);

            if (!Number.isFinite(duration) || duration <= 0) {
                return '';
            }

            const minutes = Math.floor(duration / 60);
            const remainingSeconds = Math.floor(duration % 60);

            if (minutes === 0) {
                return `${remainingSeconds} sec`;
            }

            return `${minutes} min ${
                remainingSeconds
                    ? `${remainingSeconds} sec`
                    : ''
            }`.trim();
        }


        /* =================================
           05. LOADING STATE
        ================================= */

        function showLoading() {

            const wrapper = createElement(
                'div',
                'care-tip-loading'
            );

            const spinner = createElement(
                'div',
                'care-tip-spinner'
            );

            spinner.setAttribute('aria-hidden', 'true');

            const message = createElement(
                'p',
                '',
                'Loading your pet-care resource...'
            );

            wrapper.append(spinner, message);

            content.replaceChildren(wrapper);

            content.setAttribute('aria-busy', 'true');
        }


        /* =================================
           06. ERROR STATE
        ================================= */

        function showError(message, slug) {

            const wrapper = createElement(
                'div',
                'care-tip-error'
            );

            wrapper.setAttribute('role', 'alert');

            const heading = createElement(
                'h3',
                '',
                'Unable to load this resource'
            );

            const description = createElement(
                'p',
                '',
                message || 'Please try again in a moment.'
            );

            const retryButton = createElement(
                'button',
                'btn btn-primary',
                'Try Again'
            );

            retryButton.type = 'button';

            retryButton.addEventListener('click', function () {
                loadTip(slug);
            });

            wrapper.append(
                heading,
                description,
                retryButton
            );

            content.replaceChildren(wrapper);

            content.setAttribute('aria-busy', 'false');
        }


        /* =================================
           07. RENDER RESOURCE CONTENT
        ================================= */

        function renderTip(tip) {

            const article = createElement(
                'article',
                'care-tip-article'
            );

            const metadata = [
                tip.category,
                tip.species,
                formatDuration(tip.duration_seconds)
            ].filter(Boolean);

            if (metadata.length) {

                article.appendChild(
                    createElement(
                        'span',
                        'care-eyebrow',
                        metadata.join(' • ')
                    )
                );
            }

            article.appendChild(
                createElement(
                    'h2',
                    '',
                    tip.title || 'Pet Care Resource'
                )
            );


            /* Short description */

            if (tip.short_description) {

                article.appendChild(
                    createElement(
                        'p',
                        'care-tip-introduction',
                        tip.short_description
                    )
                );
            }


            /* Resource video */

            const videoUrl = getMediaUrl(tip.video_path);

            const thumbnailUrl = getMediaUrl(tip.thumbnail);

            if (videoUrl) {

                const video = document.createElement('video');

                video.controls = true;
                video.preload = 'metadata';
                video.playsInline = true;
                video.src = videoUrl;

                if (thumbnailUrl) {
                    video.poster = thumbnailUrl;
                }

                video.addEventListener('error', function () {

                    const message = createElement(
                        'p',
                        'care-tip-error',
                        'This video is currently unavailable.'
                    );

                    video.replaceWith(message);
                });

                article.appendChild(video);

            } else if (thumbnailUrl) {

                const image = document.createElement('img');

                image.src = thumbnailUrl;
                image.alt = tip.title || 'Pet care resource';
                image.loading = 'lazy';

                image.addEventListener('error', function () {
                    image.remove();
                });

                article.appendChild(image);
            }


            /* Article body */

            if (typeof tip.content === 'string') {

                const paragraphs = tip.content
                    .split(/\r?\n\s*\r?\n/)
                    .map(function (paragraph) {
                        return paragraph.trim();
                    })
                    .filter(Boolean);

                paragraphs.forEach(function (paragraph) {

                    const element = createElement(
                        'p',
                        'care-tip-paragraph',
                        paragraph
                    );

                    element.style.whiteSpace = 'pre-line';

                    article.appendChild(element);
                });
            }


            /* Unsupported video location */

            if (tip.video_path && !videoUrl) {

                article.appendChild(
                    createElement(
                        'p',
                        'care-tip-error',
                        'This video is not currently available for playback.'
                    )
                );
            }

            content.replaceChildren(article);

            content.setAttribute('aria-busy', 'false');
        }


        /* =================================
           08. OPEN RESOURCE DIALOG
        ================================= */

        function openDialog(trigger) {

            if (dialog.open) return;

            previousFocus = trigger || document.activeElement;

            previousOverflow = document.body.style.overflow;

            dialog.showModal();

            document.body.style.overflow = 'hidden';

            if (closeButton) {
                closeButton.focus();
            }
        }


        /* =================================
           09. CLOSE RESOURCE DIALOG
        ================================= */

        function closeDialog() {

            if (dialog.open) {
                dialog.close();
            }
        }

        dialog.addEventListener('close', function () {

            requestVersion++;

            if (activeRequest) {
                activeRequest.abort();
                activeRequest = null;
            }

            content.querySelectorAll('video').forEach(
                function (video) {
                    video.pause();
                    video.removeAttribute('src');
                    video.load();
                }
            );

            content.replaceChildren();

            content.setAttribute('aria-busy', 'false');

            if (previousOverflow !== null) {

                document.body.style.overflow = previousOverflow;

                previousOverflow = null;
            }

            if (previousFocus && previousFocus.isConnected) {

                previousFocus.focus();

                previousFocus = null;
            }
        });


        /* =================================
           10. FETCH RESOURCE FROM BACKEND
        ================================= */

        async function loadTip(slug, trigger) {

            if (!slug || typeof slug !== 'string') {
                return;
            }

            if (activeRequest) {
                activeRequest.abort();
            }

            const controller = new AbortController();

            activeRequest = controller;

            const currentVersion = ++requestVersion;

            openDialog(trigger);

            showLoading();

            try {

                if (!app || typeof app.request !== 'function') {

                    throw new Error(
                        'The resource service is unavailable.'
                    );
                }

                const response = await app.request(
                    'pet_care_tip',
                    {
                        method: 'GET',
                        parameters: {
                            slug: slug
                        },
                        signal: controller.signal
                    }
                );

                if (
                    currentVersion !== requestVersion
                    || controller.signal.aborted
                    || !dialog.open
                ) {
                    return;
                }

                if (!response.success || !response.tip) {

                    throw new Error(
                        'This resource could not be found.'
                    );
                }

                renderTip(response.tip);

            } catch (error) {

                if (
                    error.name === 'AbortError'
                    || controller.signal.aborted
                    || currentVersion !== requestVersion
                ) {
                    return;
                }

                showError(
                    'We could not retrieve this resource. Please try again.',
                    slug
                );

            } finally {

                if (activeRequest === controller) {
                    activeRequest = null;
                }
            }
        }


        /* =================================
           11. RESOURCE BUTTON EVENTS
        ================================= */

        catalogue.addEventListener('click', function (event) {

            const trigger = event.target.closest(
                '[data-care-tip]'
            );

            if (!trigger) return;

            event.preventDefault();

            const slug = trigger.dataset.tipSlug;

            if (slug) {
                loadTip(slug, trigger);
            }
        });


        /* Close button */

        if (closeButton) {

            closeButton.addEventListener('click', function () {
                closeDialog();
            });
        }


        /* Escape key */

        dialog.addEventListener('cancel', function (event) {

            event.preventDefault();

            closeDialog();
        });


        /* Click outside dialog */

        dialog.addEventListener('click', function (event) {

            if (event.target !== dialog) return;

            const bounds = dialog.getBoundingClientRect();

            const outside =
                event.clientX < bounds.left
                || event.clientX > bounds.right
                || event.clientY < bounds.top
                || event.clientY > bounds.bottom;

            if (outside) {
                closeDialog();
            }
        });
    }


    /* =====================================
       12. INITIALISATION
    ===================================== */

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initCareCatalogue
        );

    } else {

        initCareCatalogue();
    }

})();

/* =============================================
   brandenpets
   SERVICE & TRAINING DETAILS
   PHASE 5D.6
============================================= */

(function () {

    'use strict';

    /* =========================================
       01. INITIALISATION
    ========================================= */

    function initCareDetails() {

        const page = document.querySelector(
            '[data-care-detail]'
        );

        if (!page) return;

        const app = window.PetsAndLocks;

        if (!app || typeof app.request !== 'function') {

            console.error(
                'brandenpets application utilities are unavailable.'
            );

            return;
        }

        initSectionNavigation(page);

        initAvailability(page, app);

        initTrainingEnrollment(page, app);
    }


    /* =========================================
       02. SAFE ELEMENT CREATION
    ========================================= */

    function createElement(tag, className, text) {

        const element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        if (text !== undefined && text !== null) {
            element.textContent = String(text);
        }

        return element;
    }


    /* =========================================
       03. SECTION NAVIGATION
    ========================================= */

    function initSectionNavigation(page) {

        const links = Array.from(
            page.querySelectorAll(
                '.care-detail-section-links a'
            )
        );

        if (!links.length) return;

        const sections = links.map(function (link) {

            const id = link.getAttribute('href');

            if (!id || !id.startsWith('#')) {
                return null;
            }

            const section = document.getElementById(
                id.substring(1)
            );

            return section
                ? { link, section }
                : null;

        }).filter(Boolean);


        function setActive(activeLink) {

            links.forEach(function (link) {

                const active = link === activeLink;

                link.classList.toggle(
                    'is-active',
                    active
                );

                if (active) {

                    link.setAttribute(
                        'aria-current',
                        'location'
                    );

                } else {

                    link.removeAttribute(
                        'aria-current'
                    );
                }
            });
        }


        function updateActiveSection() {

            let active = sections[0];

            sections.forEach(function (item) {

                if (
                    item.section.getBoundingClientRect().top
                    <= 190
                ) {
                    active = item;
                }
            });

            if (active) {
                setActive(active.link);
            }
        }


        links.forEach(function (link) {

            link.addEventListener('click', function () {
                setActive(link);
            });
        });


        let ticking = false;

        window.addEventListener(
            'scroll',
            function () {

                if (ticking) return;

                ticking = true;

                window.requestAnimationFrame(function () {

                    updateActiveSection();

                    ticking = false;
                });
            },
            { passive: true }
        );

        updateActiveSection();
    }


    /* =========================================
       04. DATE FORMATTING
    ========================================= */

    function formatDate(value) {

        if (
            typeof value !== 'string'
            || !/^\d{4}-\d{2}-\d{2}$/.test(value)
        ) {
            return 'Date to be confirmed';
        }

        const date = new Date(
            value + 'T12:00:00Z'
        );

        if (Number.isNaN(date.getTime())) {
            return value;
        }

        return new Intl.DateTimeFormat(
            'en-GB',
            {
                weekday: 'short',
                day: 'numeric',
                month: 'short',
                year: 'numeric',
                timeZone: 'Africa/Accra'
            }
        ).format(date);
    }


    /* =========================================
       05. TIME FORMATTING
    ========================================= */

    function formatTime(value) {

        if (typeof value !== 'string') {
            return '';
        }

        const match = value.match(
            /^(\d{2}):(\d{2})(?::\d{2})?$/
        );

        if (!match) return '';

        const hours = Number(match[1]);

        const minutes = Number(match[2]);

        if (hours > 23 || minutes > 59) {
            return '';
        }

        const period = hours >= 12 ? 'PM' : 'AM';

        const displayHours = hours % 12 || 12;

        return `${displayHours}:${match[2]} ${period}`;
    }


    /* =========================================
       06. SERVICE AVAILABILITY
    ========================================= */

    function initAvailability(page, app) {

        const section = page.querySelector(
            '[data-care-availability]'
        );

        if (!section) return;

        const serviceId = Number(
            section.dataset.serviceId
        );

        const dateInput = section.querySelector(
            '[data-care-availability-date]'
        );

        const checkButton = section.querySelector(
            '[data-care-availability-check]'
        );

        const resetButton = section.querySelector(
            '[data-care-availability-reset]'
        );

        const results = section.querySelector(
            '[data-care-availability-results]'
        );

        if (
            !Number.isInteger(serviceId)
            || serviceId <= 0
            || !dateInput
            || !checkButton
            || !resetButton
            || !results
        ) {
            return;
        }

        let activeRequest = null;

        let requestVersion = 0;

        const originalButtonText =
            checkButton.textContent.trim();


        /* =====================================
           LOADING STATE
        ===================================== */

        function showLoading() {

            const wrapper = createElement(
                'div',
                'care-availability-loading'
            );

            const spinner = createElement(
                'span',
                'care-tip-spinner'
            );

            spinner.setAttribute(
                'aria-hidden',
                'true'
            );

            const message = createElement(
                'span',
                '',
                'Checking available appointments...'
            );

            wrapper.append(spinner, message);

            results.replaceChildren(wrapper);

            results.setAttribute(
                'aria-busy',
                'true'
            );
        }


        /* =====================================
           ERROR STATE
        ===================================== */

        function showError(message) {

            const error = createElement(
                'div',
                'care-availability-error',
                message
            );

            error.setAttribute('role', 'alert');

            results.replaceChildren(error);

            results.setAttribute(
                'aria-busy',
                'false'
            );
        }


        /* =====================================
           EMPTY STATE
        ===================================== */

        function showEmpty(selectedDate) {

            const wrapper = createElement(
                'div',
                'care-availability-empty'
            );

            const heading = createElement(
                'h3',
                '',
                'No available appointments'
            );

            const message = createElement(
                'p',
                '',
                selectedDate
                    ? 'There are no published slots for this date. Please choose another date.'
                    : 'There are currently no published appointment slots. Contact our team for assistance.'
            );

            wrapper.append(heading, message);

            results.replaceChildren(wrapper);

            results.setAttribute(
                'aria-busy',
                'false'
            );
        }


        /* =====================================
           RENDER APPOINTMENT SLOTS
        ===================================== */

        function renderSlots(slots, selectedDate) {

            const availableSlots = slots.filter(
                function (slot) {

                    if (!slot) return false;

                    const remaining = Number(
                        slot.remaining_places
                    );

                    const date = slot.date;

                    const time = slot.start_time;

                    if (
                        !Number.isInteger(remaining)
                        || remaining <= 0
                        || typeof date !== 'string'
                        || typeof time !== 'string'
                        || !/^\d{4}-\d{2}-\d{2}$/.test(date)
                        || !/^\d{2}:\d{2}$/.test(time)
                    ) {
                        return false;
                    }

                    if (
                        selectedDate
                        && date !== selectedDate
                    ) {
                        return false;
                    }

                    // Ghana uses UTC throughout the year.

                    const startsAt = Date.parse(
                        `${date}T${time}:00Z`
                    );

                    return Number.isFinite(startsAt)
                        && startsAt > Date.now();
                }
            );


            availableSlots.sort(function (a, b) {

                const first = `${a.date} ${a.start_time}`;

                const second = `${b.date} ${b.start_time}`;

                return first.localeCompare(second);
            });


            if (!availableSlots.length) {

                showEmpty(selectedDate);

                return;
            }

            const fragment =
                document.createDocumentFragment();


            availableSlots.forEach(function (slot) {

                const wrapper = createElement(
                    'div',
                    'care-availability-slot'
                );

                const information =
                    document.createElement('div');

                const date = createElement(
                    'strong',
                    '',
                    formatDate(slot.date)
                );

                const time = createElement(
                    'span',
                    '',
                    `${formatTime(slot.start_time)} – ${formatTime(slot.end_time)}`
                );

                information.append(date, time);

                const remaining = Number(
                    slot.remaining_places
                );

                const places = createElement(
                    'span',
                    'care-slot-places',
                    remaining === 1
                        ? '1 place'
                        : `${remaining} places`
                );

                wrapper.append(
                    information,
                    places
                );

                fragment.appendChild(wrapper);
            });

            results.replaceChildren(fragment);

            results.setAttribute(
                'aria-busy',
                'false'
            );
        }


        /* =====================================
           FETCH AVAILABILITY
        ===================================== */

        async function loadAvailability(
            selectedDate = ''
        ) {

            if (activeRequest) {
                activeRequest.abort();
            }

            const currentVersion = ++requestVersion;

            const controller = new AbortController();

            activeRequest = controller;

            checkButton.disabled = true;

            checkButton.textContent = 'Checking...';

            showLoading();

            try {

                const parameters = {
                    service_id: serviceId
                };

                if (selectedDate) {
                    parameters.date = selectedDate;
                }

                const response = await app.request(
                    'service_availability',
                    {
                        method: 'GET',
                        parameters: parameters,
                        signal: controller.signal
                    }
                );

                if (
                    controller.signal.aborted
                    || currentVersion !== requestVersion
                ) {
                    return;
                }

                if (
                    !response.success
                    || !Array.isArray(response.slots)
                ) {

                    throw new Error(
                        'Invalid availability response.'
                    );
                }

                renderSlots(
                    response.slots,
                    selectedDate
                );

            } catch (error) {

                if (
                    error.name === 'AbortError'
                    || controller.signal.aborted
                    || currentVersion !== requestVersion
                ) {
                    return;
                }

                showError(
                    'We could not retrieve appointment availability. Please try again.'
                );

            } finally {

                if (
                    currentVersion === requestVersion
                ) {

                    activeRequest = null;

                    checkButton.disabled = false;

                    checkButton.textContent =
                        originalButtonText;

                    results.setAttribute(
                        'aria-busy',
                        'false'
                    );
                }
            }
        }


        /* =====================================
           AVAILABILITY EVENTS
        ===================================== */

        checkButton.addEventListener(
            'click',
            function () {

                if (!dateInput.reportValidity()) {
                    return;
                }

                if (!dateInput.value) {

                    dateInput.focus();

                    showError(
                        'Please select a date first.'
                    );

                    return;
                }

                loadAvailability(dateInput.value);
            }
        );


        resetButton.addEventListener(
            'click',
            function () {

                dateInput.value = '';

                loadAvailability();
            }
        );


        dateInput.addEventListener(
            'change',
            function () {

                if (!dateInput.reportValidity()) {
                    return;
                }

                loadAvailability(dateInput.value);
            }
        );


        window.addEventListener(
            'pagehide',
            function () {

                if (activeRequest) {
                    activeRequest.abort();
                }
            }
        );
    }


    /* =========================================
       07. TRAINING ENROLMENT
    ========================================= */

    function initTrainingEnrollment(page, app) {

        const form = page.querySelector(
            '[data-training-enrollment-form]'
        );

        if (!form) return;

        const notes = form.querySelector(
            '[data-training-notes]'
        );

        const characterCount = form.querySelector(
            '[data-training-character-count]'
        );

        const feedback = form.querySelector(
            '[data-training-feedback]'
        );

        const submitButton = form.querySelector(
            '[data-training-submit]'
        );

        const submitLabel = form.querySelector(
            '[data-training-submit-label]'
        );

        if (
            !feedback
            || !submitButton
            || !submitLabel
        ) {
            return;
        }

        let submitting = false;

        let submitted = false;

        const originalLabel =
            submitLabel.textContent.trim();

        const maxNotesLength = 2000;


        /* =====================================
           CHARACTER COUNTER
        ===================================== */

        function updateCharacterCount() {

            if (!notes || !characterCount) {
                return;
            }

            const length = notes.value.length;

            characterCount.textContent =
                `${length} / ${maxNotesLength}`;

            characterCount.classList.toggle(
                'is-limit',
                length >= maxNotesLength
            );
        }

        if (notes) {

            notes.addEventListener(
                'input',
                updateCharacterCount
            );
        }

        updateCharacterCount();


        /* =====================================
           FORM FEEDBACK
        ===================================== */

        function clearFeedback() {

            feedback.hidden = true;

            feedback.replaceChildren();

            feedback.classList.remove(
                'is-success',
                'is-error'
            );
        }


        function showFeedback(message, type) {

            feedback.replaceChildren();

            feedback.classList.remove(
                'is-success',
                'is-error'
            );

            feedback.classList.add(
                type === 'success'
                    ? 'is-success'
                    : 'is-error'
            );

            feedback.textContent = message;

            feedback.hidden = false;
        }


        /* =====================================
           LOADING STATE
        ===================================== */

        function setLoading(loading) {

            submitting = loading;

            submitButton.disabled =
                loading || submitted;

            submitButton.classList.toggle(
                'is-loading',
                loading
            );

            submitLabel.textContent = loading
                ? 'Submitting your request...'
                : submitted
                    ? 'Request Submitted'
                    : originalLabel;

            form.setAttribute(
                'aria-busy',
                String(loading)
            );
        }


        /* =====================================
           SUCCESS STATE
        ===================================== */

        function showSuccess(response) {

            submitted = true;

            const message =
                typeof response.message === 'string'
                    ? response.message
                    : 'Your enrolment request has been submitted successfully.';

            showFeedback(message, 'success');

            const confirmation = createElement(
                'p',
                '',
                'Our team will review your request and confirm the training arrangements.'
            );

            feedback.appendChild(confirmation);

            const accountUrl = app.pageUrl(
                'account_training'
            );

            const accountLink = createElement(
                'a',
                'btn btn-outline',
                'View My Training ↗'
            );

            accountLink.href = accountUrl;

            feedback.appendChild(accountLink);


            // Prevent further edits after submission.

            form.querySelectorAll(
                'input, select, textarea'
            ).forEach(function (field) {

                field.disabled = true;
            });

            submitButton.disabled = true;

            submitLabel.textContent =
                'Request Submitted';
        }


        /* =====================================
           FORM VALIDATION
        ===================================== */

        function validateForm() {

            if (!form.reportValidity()) {
                return false;
            }

            const trainingId = form.querySelector(
                '[name="training_id"]'
            );

            const id = Number(
                trainingId ? trainingId.value : 0
            );

            if (
                !Number.isInteger(id)
                || id <= 0
            ) {

                showFeedback(
                    'The selected training programme is invalid.',
                    'error'
                );

                return false;
            }

            if (
                notes
                && notes.value.length > maxNotesLength
            ) {

                showFeedback(
                    'Additional information must not exceed 2,000 characters.',
                    'error'
                );

                notes.focus();

                return false;
            }

            return true;
        }


        /* =====================================
           SUBMIT ENROLMENT REQUEST
        ===================================== */

        form.addEventListener(
            'submit',
            async function (event) {

                event.preventDefault();

                if (submitting || submitted) {
                    return;
                }

                clearFeedback();

                if (!validateForm()) {
                    return;
                }

                const formData = new FormData(form);

                if (notes) {

                    formData.set(
                        'customer_notes',
                        notes.value.trim()
                    );
                }

                setLoading(true);

                try {

                    const response = await app.request(
                        'training_enroll',
                        {
                            method: 'POST',
                            data: formData
                        }
                    );

                    if (!response.success) {

                        throw new Error(
                            response.message
                            || 'Your enrolment request could not be submitted.'
                        );
                    }

                    showSuccess(response);

                } catch (error) {

                    showFeedback(
                        error.message
                        || 'We could not submit your request. Please try again.',
                        'error'
                    );

                } finally {

                    setLoading(false);
                }
            }
        );


        /* Enable only after JavaScript is ready. */

        submitButton.disabled = false;
    }


    /* =========================================
       08. START APPLICATION
    ========================================= */

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initCareDetails
        );

    } else {

        initCareDetails();
    }

})();

/* =============================================
   brandenpets
   APPOINTMENT BOOKING
   PHASE 5D.9
============================================= */

(function () {

    'use strict';


    /* =========================================
       01. INITIALISATION
    ========================================= */

    function initAppointmentBooking() {

        const page = document.querySelector(
            '[data-appointment-page]'
        );

        if (!page) return;

        const form = page.querySelector(
            '[data-appointment-form]'
        );

        if (!form) return;

        const app = window.PetsAndLocks;

        if (!app || typeof app.request !== 'function') {

            console.error(
                'Appointment booking utilities are unavailable.'
            );

            return;
        }

        const find = selector =>
            page.querySelector(selector);

        const findAll = selector =>
            Array.from(page.querySelectorAll(selector));


        /* =====================================
           02. DOM REFERENCES
        ===================================== */

        const service = find(
            '[data-appointment-service]'
        );

        const pet = find(
            '[data-appointment-pet]'
        );

        const date = find(
            '[data-appointment-date]'
        );

        const time = find(
            '[data-appointment-time]'
        );

        const availabilityId = find(
            '[data-appointment-availability-id]'
        );

        const modes = findAll(
            '[data-appointment-mode]'
        );

        const slotPanel = find(
            '[data-appointment-slot-panel]'
        );

        const slots = find(
            '[data-appointment-slots]'
        );

        const refresh = find(
            '[data-appointment-refresh]'
        );

        const timeHint = find(
            '[data-appointment-time-hint]'
        );

        const notes = find(
            '[data-appointment-notes]'
        );

        const characterCount = find(
            '[data-appointment-character-count]'
        );

        const feedback = find(
            '[data-appointment-feedback]'
        );

        const submit = find(
            '[data-appointment-submit]'
        );

        const submitLabel = find(
            '[data-appointment-submit-label]'
        );

        const preview = find(
            '[data-appointment-service-preview]'
        );

        const steps = findAll(
            '[data-booking-step]'
        );

        const availabilityRoute =
            page.dataset.availabilityRoute
            || 'service_availability';

        const historyUrl =
            page.dataset.historyUrl
            || app.pageUrl('account_appointments');

        const placeholder =
            page.dataset.placeholder || '';

        if (
            !service || !pet || !date || !time
            || !availabilityId || !slotPanel
            || !slots || !refresh || !submit
            || !submitLabel || !feedback
            || !modes.length
        ) {
            return;
        }


        /* =====================================
           03. APPLICATION STATE
        ===================================== */

        let activeRequest = null;

        let requestVersion = 0;

        let selectedSlot = null;

        let loadingSlots = false;

        let submitting = false;

        let submitted = false;

        const originalSubmitLabel =
            submitLabel.textContent.trim();

        const maxNotesLength = notes
            ? notes.maxLength > 0
                ? notes.maxLength
                : 2000
            : 2000;


        /* =====================================
           04. HELPER FUNCTIONS
        ===================================== */

        function createElement(
            tag,
            className,
            text
        ) {

            const element =
                document.createElement(tag);

            if (className) {
                element.className = className;
            }

            if (text !== undefined) {
                element.textContent = String(text);
            }

            return element;
        }


        function setText(selector, value) {

            const element = find(selector);

            if (element) {
                element.textContent = value;
            }
        }


        function setImage(selector, source) {

            const image = find(selector);

            if (!image) return;

            const nextSource = source || placeholder;

            if (
                image.getAttribute('src')
                !== nextSource
            ) {
                image.src = nextSource;
            }
        }


        function selectedService() {

            const option =
                service.options[service.selectedIndex];

            if (
                !option
                || !Number.isInteger(Number(option.value))
                || Number(option.value) <= 0
            ) {
                return null;
            }

            return option;
        }


        function currentMode() {

            const selected = modes.find(
                mode => mode.checked
            );

            return selected
                ? selected.value
                : 'slot';
        }


        function todayInGhana() {

            // Ghana uses UTC throughout the year.

            return new Date()
                .toISOString()
                .slice(0, 10);
        }


        function validDate(value) {

            if (
                typeof value !== 'string'
                || !/^\d{4}-\d{2}-\d{2}$/.test(value)
            ) {
                return false;
            }

            const parsed = new Date(
                value + 'T00:00:00Z'
            );

            return !Number.isNaN(parsed.getTime())
                && parsed.toISOString().slice(0, 10)
                    === value;
        }


        function validTime(value) {

            return typeof value === 'string'
                && /^([01]\d|2[0-3]):[0-5]\d$/
                    .test(value);
        }


        function isFuture(dateValue, timeValue) {

            if (
                !validDate(dateValue)
                || !validTime(timeValue)
            ) {
                return false;
            }

            const timestamp = Date.parse(
                `${dateValue}T${timeValue}:00Z`
            );

            return Number.isFinite(timestamp)
                && timestamp > Date.now();
        }


        function formatDate(value) {

            if (!validDate(value)) {
                return 'Not selected';
            }

            return new Intl.DateTimeFormat(
                'en-GB',
                {
                    weekday: 'short',
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric',
                    timeZone: 'Africa/Accra'
                }
            ).format(
                new Date(value + 'T12:00:00Z')
            );
        }


        function formatTime(value) {

            if (!validTime(value)) {
                return 'Not selected';
            }

            const parts = value.split(':');

            const hours = Number(parts[0]);

            const period = hours >= 12
                ? 'PM'
                : 'AM';

            return `${hours % 12 || 12}:${parts[1]} ${period}`;
        }


        /* =====================================
           05. SERVICE PREVIEW
        ===================================== */

        function updateServicePreview() {

            const option = selectedService();

            if (!option) {

                if (preview) {
                    preview.hidden = true;
                }

                return;
            }

            const data = option.dataset;

            if (preview) {
                preview.hidden = false;
            }

            setImage(
                '[data-appointment-preview-image]',
                data.image
            );

            setText(
                '[data-appointment-preview-category]',
                data.category || 'Pet Care'
            );

            setText(
                '[data-appointment-preview-name]',
                data.name || option.textContent.trim()
            );

            setText(
                '[data-appointment-preview-description]',
                data.description || ''
            );

            setText(
                '[data-appointment-preview-duration]',
                data.duration || 'To be confirmed'
            );

            setText(
                '[data-appointment-preview-price]',
                data.price || 'Price to be confirmed'
            );

            const detailsLink = find(
                '[data-appointment-preview-link]'
            );

            if (detailsLink) {

                detailsLink.href =
                    data.detailsUrl
                    || app.pageUrl('services');
            }
        }


        /* =====================================
           06. BOOKING SUMMARY
        ===================================== */

        function updateSummary() {

            const option = selectedService();

            const data = option
                ? option.dataset
                : {};

            const selectedPet =
                pet.options[pet.selectedIndex];

            setText(
                '[data-appointment-summary-service]',
                option
                    ? data.name || option.textContent.trim()
                    : 'No service selected'
            );

            setImage(
                '[data-appointment-summary-image]',
                data.image || placeholder
            );

            setText(
                '[data-appointment-summary-pet]',
                selectedPet && selectedPet.value
                    ? selectedPet.dataset.name
                        || selectedPet.textContent.trim()
                    : 'Not selected'
            );

            setText(
                '[data-appointment-summary-date]',
                formatDate(date.value)
            );

            setText(
                '[data-appointment-summary-time]',
                formatTime(time.value)
            );

            setText(
                '[data-appointment-summary-duration]',
                data.duration || '—'
            );

            setText(
                '[data-appointment-summary-price]',
                data.price || 'Select a service'
            );

            updateProgress();

            updateSubmitState();
        }


        /* =====================================
           07. SCHEDULE VALIDATION
        ===================================== */

        function scheduleIsValid() {

            if (
                !selectedService()
                || !isFuture(date.value, time.value)
            ) {
                return false;
            }

            if (currentMode() === 'custom') {
                return availabilityId.value === '';
            }

            return !loadingSlots
                && selectedSlot !== null
                && selectedSlot.serviceId
                    === Number(service.value)
                && selectedSlot.date === date.value
                && selectedSlot.time === time.value
                && String(selectedSlot.id)
                    === availabilityId.value;
        }


        /* =====================================
           08. PROGRESS INDICATOR
        ===================================== */

        function updateProgress() {

            let activeStep = 1;

            if (selectedService()) {
                activeStep = 2;
            }

            if (scheduleIsValid()) {
                activeStep = 3;
            }

            steps.forEach(function (step) {

                const number = Number(
                    step.dataset.bookingStep
                );

                const complete =
                    submitted || number < activeStep;

                const active =
                    !submitted && number === activeStep;

                step.classList.toggle(
                    'is-complete',
                    complete
                );

                step.classList.toggle(
                    'is-active',
                    active
                );

                if (active) {

                    step.setAttribute(
                        'aria-current',
                        'step'
                    );

                } else {

                    step.removeAttribute(
                        'aria-current'
                    );
                }

                const circle = step.querySelector(
                    ':scope > span'
                );

                if (circle) {

                    circle.textContent = complete
                        ? '✓'
                        : String(number).padStart(2, '0');
                }
            });
        }


        /* =====================================
           09. SUBMIT BUTTON STATE
        ===================================== */

        function updateSubmitState() {

            const notesValid =
                !notes
                || notes.value.length <= maxNotesLength;

            submit.disabled =
                submitting
                || submitted
                || !scheduleIsValid()
                || !notesValid;

            submit.classList.toggle(
                'is-loading',
                submitting
            );

            submitLabel.textContent = submitting
                ? 'Submitting your request...'
                : submitted
                    ? 'Request Submitted'
                    : originalSubmitLabel;

            form.setAttribute(
                'aria-busy',
                String(submitting)
            );
        }


        /* =====================================
           10. CLEAR SLOT SELECTION
        ===================================== */

        function clearSelectedSlot() {

            selectedSlot = null;

            availabilityId.value = '';

            time.value = '';

            slots.querySelectorAll(
                '[data-appointment-slot]'
            ).forEach(function (button) {

                button.classList.remove(
                    'is-selected'
                );

                button.setAttribute(
                    'aria-pressed',
                    'false'
                );
            });

            updateSummary();
        }


        /* =====================================
           11. AVAILABILITY REQUEST MANAGEMENT
        ===================================== */

        function cancelAvailabilityRequest() {

            requestVersion++;

            if (activeRequest) {

                activeRequest.abort();

                activeRequest = null;
            }

            loadingSlots = false;

            refresh.disabled = false;

            slots.setAttribute(
                'aria-busy',
                'false'
            );
        }


        /* =====================================
           12. SLOT DISPLAY STATES
        ===================================== */

        function showSlotMessage(
            heading,
            message
        ) {

            const wrapper = createElement(
                'div',
                'appointment-slot-empty'
            );

            const title = createElement(
                'strong',
                '',
                heading
            );

            const description = createElement(
                'p',
                '',
                message
            );

            wrapper.append(
                title,
                description
            );

            slots.replaceChildren(wrapper);
        }


        function showSlotLoading() {

            const wrapper = createElement(
                'div',
                'appointment-slot-loading'
            );

            const spinner = createElement(
                'span',
                'appointment-spinner'
            );

            spinner.setAttribute(
                'aria-hidden',
                'true'
            );

            const message = createElement(
                'span',
                '',
                'Checking available appointments...'
            );

            wrapper.append(spinner, message);

            slots.replaceChildren(wrapper);
        }


        function showSlotError(message) {

            const wrapper = createElement(
                'div',
                'appointment-slot-error',
                message
            );

            wrapper.setAttribute(
                'role',
                'alert'
            );

            slots.replaceChildren(wrapper);
        }


        /* =====================================
           13. RENDER AVAILABLE SLOTS
        ===================================== */

        function renderSlots(
            records,
            requestedDate
        ) {

            const available = records.filter(
                function (slot) {

                    if (!slot) return false;

                    const id = Number(slot.id);

                    const remaining = Number(
                        slot.remaining_places
                    );

                    return Number.isInteger(id)
                        && id > 0
                        && Number.isInteger(remaining)
                        && remaining > 0
                        && isFuture(
                            slot.date,
                            slot.start_time
                        )
                        && (
                            !requestedDate
                            || slot.date === requestedDate
                        );
                }
            );


            available.sort(function (a, b) {

                return (
                    `${a.date} ${a.start_time}`
                ).localeCompare(
                    `${b.date} ${b.start_time}`
                );
            });


            if (!available.length) {

                showSlotMessage(
                    'No available appointments',
                    'Choose another date or request a preferred time.'
                );

                return;
            }


            const fragment =
                document.createDocumentFragment();

            available.forEach(function (slot) {

                const button = createElement(
                    'button',
                    'appointment-slot'
                );

                button.type = 'button';

                button.setAttribute(
                    'data-appointment-slot',
                    ''
                );

                button.dataset.slotId =
                    String(slot.id);

                button.dataset.slotDate =
                    slot.date;

                button.dataset.slotTime =
                    slot.start_time;

                button.setAttribute(
                    'aria-pressed',
                    'false'
                );

                const timeLabel = createElement(
                    'strong',
                    '',
                    formatTime(slot.start_time)
                );

                const dateLabel = createElement(
                    'span',
                    '',
                    formatDate(slot.date)
                );

                const remaining = Number(
                    slot.remaining_places
                );

                const capacityLabel = createElement(
                    'small',
                    '',
                    remaining === 1
                        ? '1 place available'
                        : `${remaining} places available`
                );

                button.append(
                    timeLabel,
                    dateLabel,
                    capacityLabel
                );

                fragment.appendChild(button);
            });

            slots.replaceChildren(fragment);
        }


        /* =====================================
           14. RETRIEVE SERVICE AVAILABILITY
        ===================================== */

        async function loadAvailability() {

            cancelAvailabilityRequest();

            clearSelectedSlot();

            if (currentMode() !== 'slot') {
                return;
            }

            const option = selectedService();

            if (!option) {

                showSlotMessage(
                    'Select a service first',
                    'Available appointments will appear here.'
                );

                return;
            }

            const requestedDate = date.value;

            if (
                requestedDate
                && (
                    !validDate(requestedDate)
                    || requestedDate < todayInGhana()
                )
            ) {

                showSlotError(
                    'Please select a valid appointment date.'
                );

                return;
            }

            const serviceId = Number(option.value);

            const version = ++requestVersion;

            const controller = new AbortController();

            activeRequest = controller;

            loadingSlots = true;

            refresh.disabled = true;

            slots.setAttribute(
                'aria-busy',
                'true'
            );

            showSlotLoading();

            updateSubmitState();

            try {

                const parameters = {
                    service_id: serviceId
                };

                if (requestedDate) {
                    parameters.date = requestedDate;
                }

                const response = await app.request(
                    availabilityRoute,
                    {
                        method: 'GET',
                        parameters: parameters,
                        signal: controller.signal
                    }
                );

                if (
                    controller.signal.aborted
                    || version !== requestVersion
                    || Number(service.value) !== serviceId
                    || currentMode() !== 'slot'
                ) {
                    return;
                }

                if (
                    !response.success
                    || !Array.isArray(response.slots)
                    || Number(response.service_id)
                        !== serviceId
                ) {

                    throw new Error(
                        'Invalid availability response.'
                    );
                }

                renderSlots(
                    response.slots,
                    requestedDate
                );

            } catch (error) {

                if (
                    controller.signal.aborted
                    || error.name === 'AbortError'
                    || version !== requestVersion
                ) {
                    return;
                }

                showSlotError(
                    'Unable to retrieve availability. Please refresh and try again.'
                );

            } finally {

                if (version === requestVersion) {

                    activeRequest = null;

                    loadingSlots = false;

                    refresh.disabled = false;

                    slots.setAttribute(
                        'aria-busy',
                        'false'
                    );

                    updateSummary();
                }
            }
        }


        /* =====================================
           15. SELECT AN APPOINTMENT SLOT
        ===================================== */

        function selectSlot(button) {

            if (
                submitting
                || submitted
                || loadingSlots
                || currentMode() !== 'slot'
                || !selectedService()
            ) {
                return;
            }

            const id = Number(
                button.dataset.slotId
            );

            const slotDate =
                button.dataset.slotDate;

            const slotTime =
                button.dataset.slotTime;

            if (
                !Number.isInteger(id)
                || id <= 0
                || !isFuture(slotDate, slotTime)
            ) {

                showFeedback(
                    'This appointment slot is no longer valid. Please refresh availability.',
                    'error'
                );

                loadAvailability();

                return;
            }

            clearFeedback();

            slots.querySelectorAll(
                '[data-appointment-slot]'
            ).forEach(function (item) {

                const active = item === button;

                item.classList.toggle(
                    'is-selected',
                    active
                );

                item.setAttribute(
                    'aria-pressed',
                    String(active)
                );
            });

            selectedSlot = {
                id: id,
                serviceId: Number(service.value),
                date: slotDate,
                time: slotTime
            };

            availabilityId.value = String(id);

            date.value = slotDate;

            time.value = slotTime;

            updateSummary();
        }


        /* =====================================
           16. SWITCH SCHEDULING METHOD
        ===================================== */

        function updateSchedulingMode() {

            cancelAvailabilityRequest();

            clearSelectedSlot();

            const custom =
                currentMode() === 'custom';

            slotPanel.hidden = custom;

            time.readOnly = !custom;

            time.required = true;

            availabilityId.value = '';

            modes.forEach(function (mode) {

                const label = mode.closest(
                    '.appointment-method'
                );

                if (label) {

                    label.classList.toggle(
                        'is-selected',
                        mode.checked
                    );
                }
            });

            if (timeHint) {

                timeHint.textContent = custom
                    ? 'Enter your preferred time. Our team will confirm whether it is available.'
                    : 'Your preferred time will be filled automatically when you select a published slot.';
            }

            if (!custom) {
                loadAvailability();
            }

            updateSummary();
        }


        /* =====================================
           17. NOTES CHARACTER COUNTER
        ===================================== */

        function updateCharacterCount() {

            if (!notes) return;

            if (characterCount) {

                characterCount.textContent =
                    `${notes.value.length} / ${maxNotesLength}`;

                characterCount.classList.toggle(
                    'is-limit',
                    notes.value.length >= maxNotesLength
                );
            }

            updateSubmitState();
        }


        /* =====================================
           18. SUBMISSION FEEDBACK
        ===================================== */

        function clearFeedback() {

            feedback.hidden = true;

            feedback.replaceChildren();

            feedback.classList.remove(
                'is-success',
                'is-error'
            );
        }


        function showFeedback(message, type) {

            feedback.replaceChildren();

            feedback.classList.remove(
                'is-success',
                'is-error'
            );

            feedback.classList.add(
                type === 'success'
                    ? 'is-success'
                    : 'is-error'
            );

            feedback.textContent = message;

            feedback.hidden = false;
        }


        /* =====================================
           19. FORM VALIDATION
        ===================================== */

        function validateBooking() {

            date.min = todayInGhana();

            if (!form.reportValidity()) {
                return false;
            }

            if (!selectedService()) {

                showFeedback(
                    'Please select a service.',
                    'error'
                );

                service.focus();

                return false;
            }

            if (!validDate(date.value)) {

                showFeedback(
                    'Please select a valid appointment date.',
                    'error'
                );

                date.focus();

                return false;
            }

            if (
                !validTime(time.value)
                || !isFuture(date.value, time.value)
            ) {

                showFeedback(
                    'Please choose an appointment date and time in the future.',
                    'error'
                );

                if (currentMode() === 'custom') {
                    time.focus();
                } else {
                    refresh.focus();
                }

                return false;
            }

            if (!scheduleIsValid()) {

                showFeedback(
                    'Please select a valid appointment slot or request a preferred time.',
                    'error'
                );

                return false;
            }

            if (
                notes
                && notes.value.length > maxNotesLength
            ) {

                showFeedback(
                    `Additional information must not exceed ${maxNotesLength} characters.`,
                    'error'
                );

                notes.focus();

                return false;
            }

            return true;
        }


        /* =====================================
           20. LOCK FORM DURING SUBMISSION
        ===================================== */

        function setFormLocked(locked) {

            form.querySelectorAll(
                'input, select, textarea, button'
            ).forEach(function (field) {

                if (field === submit) {
                    return;
                }

                if (locked) {

                    field.dataset.bookingWasDisabled =
                        field.disabled ? '1' : '0';

                    field.disabled = true;

                } else {

                    field.disabled =
                        field.dataset.bookingWasDisabled
                        === '1';

                    delete field.dataset.bookingWasDisabled;
                }
            });
        }


        /* =====================================
           21. SUCCESSFUL BOOKING REQUEST
        ===================================== */

        function showSuccess(response) {

            submitted = true;

            const message =
                typeof response.message === 'string'
                    ? response.message
                    : 'Your appointment request has been submitted successfully.';

            showFeedback(
                message,
                'success'
            );

            const explanation = createElement(
                'p',
                '',
                'Your request is pending confirmation. Our team will review your preferred schedule and contact you with the final appointment details.'
            );

            feedback.appendChild(explanation);

            const historyLink = createElement(
                'a',
                'btn btn-outline',
                'View appointment request ↗'
            );

            historyLink.href = response.confirmation_url || historyUrl;

            feedback.appendChild(historyLink);

            updateProgress();

            updateSubmitState();

            feedback.setAttribute(
                'tabindex',
                '-1'
            );

            feedback.focus({
                preventScroll: true
            });

            feedback.scrollIntoView({
                behavior: window.matchMedia(
                    '(prefers-reduced-motion: reduce)'
                ).matches ? 'auto' : 'smooth',
                block: 'center'
            });
        }


        /* =====================================
           22. SUBMIT APPOINTMENT REQUEST
        ===================================== */

        async function submitBooking(event) {

            event.preventDefault();

            if (submitting || submitted) {
                return;
            }

            clearFeedback();

            if (!validateBooking()) {
                return;
            }

            // Collect data before disabling fields.

            const formData = new FormData(form);

            // This field is only used by the interface.

            formData.delete('schedule_mode');

            if (currentMode() === 'custom') {
                formData.delete('availability_id');
            }

            if (!pet.value) {
                formData.delete('pet_profile_id');
            }

            if (notes) {

                formData.set(
                    'customer_notes',
                    notes.value.trim()
                );
            }

            submitting = true;

            setFormLocked(true);

            updateSubmitState();

            try {

                const response = await app.request(
                    'book_appointment',
                    {
                        method: 'POST',
                        data: formData
                    }
                );

                if (!response.success) {

                    throw new Error(
                        response.message
                        || 'Your appointment request could not be submitted.'
                    );
                }

                showSuccess(response);

            } catch (error) {

                showFeedback(
                    error.message
                    || 'Unable to submit your appointment request. Please try again.',
                    'error'
                );

            } finally {

                submitting = false;

                if (!submitted) {
                    setFormLocked(false);
                }

                updateSubmitState();
            }
        }


        /* =====================================
           23. SERVICE SELECTION EVENTS
        ===================================== */

        service.addEventListener(
            'change',
            function () {

                clearFeedback();

                cancelAvailabilityRequest();

                clearSelectedSlot();

                updateServicePreview();

                updateSummary();

                if (currentMode() === 'slot') {
                    loadAvailability();
                }
            }
        );


        /* =====================================
           24. PET SELECTION EVENTS
        ===================================== */

        pet.addEventListener(
            'change',
            function () {

                clearFeedback();

                updateSummary();
            }
        );


        /* =====================================
           25. DATE AND TIME EVENTS
        ===================================== */

        date.addEventListener(
            'change',
            function () {

                clearFeedback();

                date.min = todayInGhana();

                if (currentMode() === 'slot') {

                    clearSelectedSlot();

                    loadAvailability();

                } else {

                    updateSummary();
                }
            }
        );


        time.addEventListener(
            'input',
            function () {

                clearFeedback();

                updateSummary();
            }
        );


        /* =====================================
           26. SCHEDULING METHOD EVENTS
        ===================================== */

        modes.forEach(function (mode) {

            mode.addEventListener(
                'change',
                function () {

                    clearFeedback();

                    updateSchedulingMode();
                }
            );
        });


        /* =====================================
           27. SLOT SELECTION EVENTS
        ===================================== */

        slots.addEventListener(
            'click',
            function (event) {

                const button = event.target.closest(
                    '[data-appointment-slot]'
                );

                if (
                    !button
                    || !slots.contains(button)
                    || button.disabled
                ) {
                    return;
                }

                selectSlot(button);
            }
        );


        refresh.addEventListener(
            'click',
            function () {

                if (submitting || submitted) {
                    return;
                }

                clearFeedback();

                loadAvailability();
            }
        );


        /* =====================================
           28. NOTES EVENTS
        ===================================== */

        if (notes) {

            notes.addEventListener(
                'input',
                function () {

                    clearFeedback();

                    updateCharacterCount();
                }
            );
        }


        /* =====================================
           29. FORM SUBMISSION EVENT
        ===================================== */

        form.addEventListener(
            'submit',
            submitBooking
        );


        /* =====================================
           30. PAGE LIFECYCLE
        ===================================== */

        window.addEventListener(
            'pagehide',
            function () {

                cancelAvailabilityRequest();
            }
        );


        window.addEventListener(
            'pageshow',
            function (event) {

                if (
                    !event.persisted
                    || submitting
                    || submitted
                ) {
                    return;
                }

                date.min = todayInGhana();

                if (currentMode() === 'slot') {

                    loadAvailability();

                } else {

                    updateSummary();
                }
            }
        );


        /* =====================================
           31. INITIAL PAGE STATE
        ===================================== */

        date.min = todayInGhana();

        updateServicePreview();

        updateCharacterCount();

        updateSchedulingMode();

        updateSummary();
    }


    /* =========================================
       32. START APPLICATION
    ========================================= */

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initAppointmentBooking
        );

    } else {

        initAppointmentBooking();
    }

})();

/* =============================================
   brandenpets
   PHASE 5E.5 — PET DETAILS & ENQUIRIES
============================================= */

(function () {

    'use strict';

    function initPetDetails() {

        const page = document.querySelector(
            '[data-pet-detail]'
        );

        const app = window.PetsAndLocks;

        if (!page || !app) {
            return;
        }

        const $ = (selector, root = page) =>
            root.querySelector(selector);

        const $$ = (selector, root = page) =>
            Array.from(root.querySelectorAll(selector));

        const placeholder = page.dataset.placeholder;

        const reducedMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches;


        /* =====================================
           01. PET PHOTOGRAPHY GALLERY
        ====================================== */

        const mainImage = $('[data-pet-main-image]');

        const thumbnails = $$('[data-pet-thumbnail]');

        const imageCounter = $('[data-pet-image-counter]');

        const expandButton = $('[data-pet-gallery-expand]');

        const dialog = $('[data-pet-gallery-dialog]');

        const dialogImage = $(
            '[data-pet-gallery-dialog-image]'
        );

        const dialogCounter = $(
            '[data-pet-gallery-dialog-counter]'
        );

        const closeButton = $('[data-pet-gallery-close]');

        const previousButton = $(
            '[data-pet-gallery-previous]'
        );

        const nextButton = $(
            '[data-pet-gallery-next]'
        );

        let currentImageIndex = 0;

        let previousBodyOverflow = '';

        let previousFocus = null;

        let imageRequestVersion = 0;


        /* =====================================
           02. COLLECT PHOTOGRAPHS
        ====================================== */

        function validMediaUrl(value) {

            if (!value) {
                return placeholder;
            }

            try {

                const parsed = new URL(
                    value,
                    window.location.href
                );

                if (
                    parsed.origin !== window.location.origin
                    || !['http:', 'https:'].includes(
                        parsed.protocol
                    )
                ) {
                    return placeholder;
                }

                return parsed.href;

            } catch (error) {

                return placeholder;
            }
        }

        const photographs = thumbnails.length

            ? thumbnails.map(function (thumbnail) {

                return {

                    url: validMediaUrl(
                        thumbnail.dataset.image
                    ),

                    alt: thumbnail.dataset.alt
                        || 'Pet photograph'
                };

            })

            : mainImage

                ? [{
                    url: validMediaUrl(mainImage.src),
                    alt: mainImage.alt || 'Pet photograph'
                }]

                : [];


        /* =====================================
           03. UPDATE IMAGE COUNTERS
        ====================================== */

        function updateImageCounters() {

            const counterText =
                `${currentImageIndex + 1} / ${photographs.length}`;

            if (imageCounter) {
                imageCounter.textContent = counterText;
            }

            if (dialogCounter) {
                dialogCounter.textContent = counterText;
            }
        }


        /* =====================================
           04. UPDATE PHOTOGRAPH
        ====================================== */

        function setImage(element, photograph) {

            if (!element || !photograph) {
                return;
            }

            element.alt = photograph.alt;

            element.onerror = function () {

                element.onerror = null;

                if (placeholder) {
                    element.src = placeholder;
                }
            };

            element.src = photograph.url;
        }

        function selectPhotograph(index) {

            if (!photographs.length) {
                return;
            }

            currentImageIndex = (

                index + photographs.length

            ) % photographs.length;

            const photograph =
                photographs[currentImageIndex];

            const requestVersion =
                ++imageRequestVersion;


            // Update thumbnail selection.

            thumbnails.forEach(function (thumbnail, i) {

                const selected =
                    i === currentImageIndex;

                thumbnail.classList.toggle(
                    'is-active',
                    selected
                );

                thumbnail.setAttribute(
                    'aria-pressed',
                    String(selected)
                );
            });


            // Preload the photograph before displaying it.

            if (mainImage) {

                mainImage.classList.add('is-changing');

                const preload = new Image();

                preload.onload = function () {

                    if (
                        requestVersion !== imageRequestVersion
                    ) {
                        return;
                    }

                    setImage(mainImage, photograph);

                    mainImage.classList.remove(
                        'is-changing'
                    );
                };

                preload.onerror = function () {

                    if (
                        requestVersion !== imageRequestVersion
                    ) {
                        return;
                    }

                    setImage(mainImage, {

                        url: placeholder,

                        alt: 'Pet photograph unavailable'
                    });

                    mainImage.classList.remove(
                        'is-changing'
                    );
                };

                preload.src = photograph.url;
            }


            // Update enlarged photograph.

            if (dialog && dialog.open) {

                setImage(
                    dialogImage,
                    photograph
                );
            }

            updateImageCounters();
        }


        /* =====================================
           05. THUMBNAIL INTERACTION
        ====================================== */

        thumbnails.forEach(function (thumbnail, index) {

            thumbnail.addEventListener(
                'click',
                function () {

                    selectPhotograph(index);
                }
            );

            thumbnail.addEventListener(
                'keydown',
                function (event) {

                    let nextIndex = index;

                    if (event.key === 'ArrowRight') {

                        nextIndex =
                            (index + 1) % thumbnails.length;

                    } else if (event.key === 'ArrowLeft') {

                        nextIndex = (

                            index - 1 + thumbnails.length

                        ) % thumbnails.length;

                    } else if (event.key === 'Home') {

                        nextIndex = 0;

                    } else if (event.key === 'End') {

                        nextIndex =
                            thumbnails.length - 1;

                    } else {

                        return;
                    }

                    event.preventDefault();

                    selectPhotograph(nextIndex);

                    thumbnails[nextIndex].focus();
                }
            );
        });


        /* =====================================
           06. OPEN PHOTOGRAPH LIGHTBOX
        ====================================== */

        function openGallery() {

            if (
                !dialog
                || !photographs.length
                || dialog.open
                || typeof dialog.showModal !== 'function'
            ) {
                return;
            }

            previousFocus = document.activeElement;

            previousBodyOverflow =
                document.body.style.overflow;

            setImage(

                dialogImage,

                photographs[currentImageIndex]
            );

            updateImageCounters();

            dialog.showModal();

            document.body.style.overflow = 'hidden';

            if (closeButton) {
                closeButton.focus();
            }
        }


        /* =====================================
           07. CLOSE PHOTOGRAPH LIGHTBOX
        ====================================== */

        function closeGallery() {

            if (dialog && dialog.open) {
                dialog.close();
            }
        }

        if (
            expandButton
            && dialog
            && typeof dialog.showModal === 'function'
            && photographs.length
        ) {

            expandButton.hidden = false;

            expandButton.addEventListener(
                'click',
                openGallery
            );
        }

        if (closeButton) {

            closeButton.addEventListener(
                'click',
                closeGallery
            );
        }

        if (dialog) {

            dialog.addEventListener(
                'close',
                function () {

                    document.body.style.overflow =
                        previousBodyOverflow;

                    if (
                        previousFocus
                        && previousFocus.isConnected
                    ) {
                        previousFocus.focus();
                    }

                    previousFocus = null;
                }
            );

            dialog.addEventListener(
                'click',
                function (event) {

                    if (event.target === dialog) {
                        closeGallery();
                    }
                }
            );
        }


        /* =====================================
           08. LIGHTBOX NAVIGATION
        ====================================== */

        if (previousButton) {

            previousButton.addEventListener(
                'click',
                function () {

                    selectPhotograph(
                        currentImageIndex - 1
                    );
                }
            );
        }

        if (nextButton) {

            nextButton.addEventListener(
                'click',
                function () {

                    selectPhotograph(
                        currentImageIndex + 1
                    );
                }
            );
        }

        if (dialog) {

            dialog.addEventListener(
                'keydown',
                function (event) {

                    if (photographs.length < 2) {
                        return;
                    }

                    if (event.key === 'ArrowLeft') {

                        event.preventDefault();

                        selectPhotograph(
                            currentImageIndex - 1
                        );
                    }

                    if (event.key === 'ArrowRight') {

                        event.preventDefault();

                        selectPhotograph(
                            currentImageIndex + 1
                        );
                    }
                }
            );
        }


        /* =====================================
           09. MOBILE SWIPE NAVIGATION
        ====================================== */

        function enableSwipe(element) {

            if (!element || photographs.length < 2) {
                return;
            }

            let startX = 0;

            let startY = 0;

            element.addEventListener(

                'touchstart',

                function (event) {

                    if (event.touches.length !== 1) {
                        startX = null;
                        return;
                    }

                    startX =
                        event.touches[0].clientX;

                    startY =
                        event.touches[0].clientY;
                },

                { passive: true }
            );

            element.addEventListener(

                'touchcancel',

                function () {
                    startX = null;
                },

                { passive: true }
            );

            element.addEventListener(

                'touchend',

                function (event) {

                    if (
                        startX === null
                        || !event.changedTouches.length
                    ) {
                        return;
                    }

                    const differenceX =

                        event.changedTouches[0].clientX
                        - startX;

                    const differenceY =

                        event.changedTouches[0].clientY
                        - startY;

                    startX = null;

                    if (

                        Math.abs(differenceX) < 60

                        || Math.abs(differenceX)
                            < Math.abs(differenceY) * 1.5

                    ) {
                        return;
                    }

                    selectPhotograph(

                        currentImageIndex
                        + (differenceX < 0 ? 1 : -1)
                    );
                },

                { passive: true }
            );
        }

        enableSwipe(mainImage);

        enableSwipe(dialogImage);


        /* =====================================
           10. SHARE PET PROFILE
        ====================================== */

        const shareButton = $('[data-pet-share]');

        const shareFeedback = $(
            '[data-pet-share-feedback]'
        );

        let shareFeedbackTimer = null;

        function showShareFeedback(message) {

            if (!shareFeedback) {
                return;
            }

            window.clearTimeout(
                shareFeedbackTimer
            );

            shareFeedback.textContent = message;

            shareFeedback.hidden = false;

            shareFeedbackTimer = window.setTimeout(

                function () {

                    shareFeedback.hidden = true;
                },

                5000
            );
        }

        function getShareUrl() {

            const petId = Number(page.dataset.petId);

            if (
                !Number.isSafeInteger(petId)
                || petId < 1
            ) {
                return null;
            }

            const shareUrl = new URL(
                window.location.href
            );

            shareUrl.search = '';

            shareUrl.hash = '';

            shareUrl.searchParams.set(
                'page',
                'pet_details'
            );

            shareUrl.searchParams.set(
                'id',
                String(petId)
            );

            return shareUrl.href;
        }

        async function copyProfileUrl(url) {

            if (navigator.clipboard && window.isSecureContext) {

                try {

                    await navigator.clipboard.writeText(url);

                    return true;

                } catch (error) {

                    // Continue to the clipboard fallback.
                }
            }

            const input = document.createElement(
                'textarea'
            );

            const previousElement =
                document.activeElement;

            input.value = url;

            input.setAttribute('readonly', '');

            input.style.position = 'fixed';

            input.style.left = '-9999px';

            document.body.appendChild(input);

            input.select();

            let copied = false;

            try {

                copied = document.execCommand('copy');

            } catch (error) {

                copied = false;

            } finally {

                input.remove();

                if (
                    previousElement
                    && previousElement.isConnected
                ) {
                    previousElement.focus();
                }
            }

            return copied;
        }

        if (shareButton) {

            shareButton.hidden = false;

            shareButton.addEventListener(

                'click',

                async function () {

                    const url = getShareUrl();

                    if (!url) {
                        return;
                    }

                    const heading = $('h1');

                    const title = heading

                        ? heading.textContent.trim()

                        : 'Meet our companion';

                    shareButton.disabled = true;

                    try {

                        if (
                            typeof navigator.share === 'function'
                        ) {

                            try {

                                await navigator.share({

                                    title: title,

                                    text: 'Discover this companion at brandenpets.',

                                    url: url
                                });

                                return;

                            } catch (error) {

                                if (
                                    error.name === 'AbortError'
                                ) {
                                    return;
                                }
                            }
                        }

                        const copied =
                            await copyProfileUrl(url);

                        showShareFeedback(

                            copied

                                ? 'Pet profile link copied!'

                                : 'Unable to copy automatically. Share this link: '
                                    + url
                        );

                    } finally {

                        shareButton.disabled = false;
                    }
                }
            );
        }


        /* =====================================
           11. ACTIVE SECTION NAVIGATION
        ====================================== */

        const sectionNavigation = $(
            '[data-pet-section-navigation]'
        );

        if (sectionNavigation) {

            const links = $$(
                'a[href^="#"]',
                sectionNavigation
            );

            const sections = links.map(function (link) {

                const id =
                    link.getAttribute('href').slice(1);

                return {

                    link: link,

                    section: document.getElementById(id)
                };

            }).filter(function (item) {

                return item.section;
            });

            let scrollScheduled = false;

            function updateActiveSection() {

                scrollScheduled = false;

                if (!sections.length) {
                    return;
                }

                const offset =
                    window.innerWidth <= 768 ? 125 : 170;

                let activeSection = sections[0];

                sections.forEach(function (item) {

                    if (

                        item.section
                            .getBoundingClientRect().top
                        <= offset

                    ) {

                        activeSection = item;
                    }
                });

                sections.forEach(function (item) {

                    const active =
                        item === activeSection;

                    item.link.classList.toggle(
                        'is-active',
                        active
                    );

                    if (active) {

                        item.link.setAttribute(
                            'aria-current',
                            'location'
                        );

                    } else {

                        item.link.removeAttribute(
                            'aria-current'
                        );
                    }
                });
            }

            window.addEventListener(

                'scroll',

                function () {

                    if (!scrollScheduled) {

                        scrollScheduled = true;

                        window.requestAnimationFrame(
                            updateActiveSection
                        );
                    }
                },

                { passive: true }
            );

            window.addEventListener(
                'resize',
                updateActiveSection
            );

            updateActiveSection();
        }


        /* =====================================
           12. PET ENQUIRY FORM
        ====================================== */

        const form = $('[data-pet-enquiry-form]');

        if (!form) {

            // Reserved and sold pets have no enquiry form.

            return;
        }

        const nameInput = form.elements.namedItem('name');

        const emailInput = form.elements.namedItem('email');

        const phoneInput = form.elements.namedItem('phone');

        const messageInput = $(
            '[data-pet-enquiry-message]',
            form
        );

        const consentInput =
            form.elements.namedItem('consent');

        const characterCount = $(
            '[data-pet-enquiry-character-count]',
            form
        );

        const feedback = $(
            '[data-pet-enquiry-feedback]',
            form
        );

        const submitButton = $(
            '[data-pet-enquiry-submit]',
            form
        );

        const submitLabel = $(
            '[data-pet-enquiry-submit-label]',
            form
        );

        if (
            !nameInput
            || !emailInput
            || !phoneInput
            || !messageInput
            || !consentInput
            || !submitButton
            || !feedback
        ) {
            return;
        }

        const originalLabel = submitLabel

            ? submitLabel.textContent.trim()

            : 'Submit Pet Enquiry';

        const maxMessageLength =
            messageInput.maxLength > 0

                ? messageInput.maxLength

                : 2000;

        let submitting = false;

        let submitted = false;

        let disabledStates = new Map();


        /* =====================================
           13. CHARACTER COUNT
        ====================================== */

        function updateCharacterCount() {

            if (!characterCount) {
                return;
            }

            const length = messageInput.value.length;

            characterCount.textContent =

                `${length} / ${maxMessageLength}`;

            characterCount.classList.toggle(

                'is-limit',

                length >= maxMessageLength
            );
        }

        messageInput.addEventListener(
            'input',
            updateCharacterCount
        );

        updateCharacterCount();


        /* =====================================
           14. NORMALISE PHONE NUMBER
        ====================================== */

        function normalisePhone(value) {

            return value.trim().replace(
                /[\s().-]/g,
                ''
            );
        }

        function validPhone(value) {

            return /^\+?[0-9]{9,15}$/.test(

                normalisePhone(value)
            );
        }

        phoneInput.addEventListener(

            'blur',

            function () {

                phoneInput.value = normalisePhone(
                    phoneInput.value
                );
            }
        );


        /* =====================================
           15. FORM VALIDATION
        ====================================== */

        function clearFieldErrors() {

            [
                nameInput,
                emailInput,
                phoneInput,
                messageInput,
                consentInput

            ].forEach(function (field) {

                field.removeAttribute('aria-invalid');

                field.setCustomValidity('');
            });
        }

        function invalidateField(field, message) {

            field.setAttribute(
                'aria-invalid',
                'true'
            );

            field.setCustomValidity(message);

            field.reportValidity();

            field.focus();

            return false;
        }

        function validateEnquiry() {

            clearFieldErrors();

            const name = nameInput.value.trim();

            const email = emailInput.value.trim();

            const message = messageInput.value.trim();

            if (!name) {

                return invalidateField(

                    nameInput,

                    'Please enter your full name.'
                );
            }

            if (!email || !emailInput.validity.valid) {

                return invalidateField(

                    emailInput,

                    'Please enter a valid email address.'
                );
            }

            if (!validPhone(phoneInput.value)) {

                return invalidateField(

                    phoneInput,

                    'Please enter a valid phone number.'
                );
            }

            if (!message) {

                return invalidateField(

                    messageInput,

                    'Please enter your enquiry message.'
                );
            }

            if (message.length > maxMessageLength) {

                return invalidateField(

                    messageInput,

                    `Your message must not exceed ${maxMessageLength} characters.`
                );
            }

            if (!consentInput.checked) {

                return invalidateField(

                    consentInput,

                    'Please agree to be contacted regarding this enquiry.'
                );
            }

            return form.reportValidity();
        }


        /* =====================================
           16. CLEAR ERRORS WHEN EDITING
        ====================================== */

        [
            nameInput,
            emailInput,
            phoneInput,
            messageInput,
            consentInput

        ].forEach(function (field) {

            function clearError() {

                field.removeAttribute('aria-invalid');

                field.setCustomValidity('');
            }

            field.addEventListener(
                'input',
                clearError
            );

            field.addEventListener(
                'change',
                clearError
            );
        });


        /* =====================================
           17. FORM FEEDBACK
        ====================================== */

        function clearFeedback() {

            feedback.hidden = true;

            feedback.replaceChildren();

            feedback.classList.remove(
                'is-success',
                'is-error'
            );
        }

        function showFeedback(type, message) {

            clearFeedback();

            feedback.classList.add(

                type === 'success'

                    ? 'is-success'

                    : 'is-error'
            );

            const paragraph = document.createElement(
                'p'
            );

            paragraph.textContent = message;

            feedback.appendChild(paragraph);

            feedback.hidden = false;

            feedback.setAttribute('tabindex', '-1');

            feedback.focus({
                preventScroll: true
            });

            feedback.scrollIntoView({

                behavior: reducedMotion

                    ? 'auto'

                    : 'smooth',

                block: 'nearest'
            });
        }


        /* =====================================
           18. LOCK AND UNLOCK FORM
        ====================================== */

        function lockForm() {

            disabledStates = new Map();

            Array.from(form.elements).forEach(

                function (element) {

                    disabledStates.set(
                        element,
                        element.disabled
                    );

                    element.disabled = true;
                }
            );

            form.setAttribute(
                'aria-busy',
                'true'
            );

            submitButton.classList.add(
                'is-loading'
            );

            if (submitLabel) {

                submitLabel.textContent =
                    'Submitting enquiry...';
            }
        }

        function unlockForm() {

            disabledStates.forEach(

                function (wasDisabled, element) {

                    element.disabled = wasDisabled;
                }
            );

            disabledStates.clear();

            form.removeAttribute('aria-busy');

            submitButton.classList.remove(
                'is-loading'
            );

            if (submitLabel) {

                submitLabel.textContent =
                    originalLabel;
            }
        }


        /* =====================================
           19. SUCCESSFUL ENQUIRY
        ====================================== */

        function handleSuccess(response) {

            submitted = true;

            form.removeAttribute('aria-busy');

            submitButton.classList.remove(
                'is-loading'
            );

            submitButton.disabled = true;

            if (submitLabel) {

                submitLabel.textContent =
                    'Enquiry Submitted ✓';
            }

            showFeedback(

                'success',

                typeof response.message === 'string'

                    ? response.message

                    : 'Your enquiry has been received. Our team will review it and contact you regarding the next steps.'
            );


            // Registered users can access their history.

            if (

                page.dataset.loggedIn === '1'

                && page.dataset.historyUrl

            ) {

                const historyLink =
                    document.createElement('a');

                historyLink.href =
                    page.dataset.historyUrl;

                historyLink.className =
                    'btn btn-outline';

                historyLink.textContent =
                    'View My Pet Enquiries ↗';

                feedback.appendChild(historyLink);

            } else {

                const guestMessage =
                    document.createElement('p');

                guestMessage.textContent =

                    'Our team will use the contact information you provided to follow up on your enquiry.';

                guestMessage.style.marginTop = '10px';

                feedback.appendChild(guestMessage);
            }
        }


        /* =====================================
           20. AJAX ENQUIRY SUBMISSION
        ====================================== */

        form.addEventListener(

            'submit',

            async function (event) {

                event.preventDefault();

                if (submitting || submitted) {
                    return;
                }

                clearFeedback();

                if (!validateEnquiry()) {
                    return;
                }

                const petId =
                    Number(page.dataset.petId);

                if (

                    !Number.isSafeInteger(petId)

                    || petId < 1

                ) {

                    showFeedback(

                        'error',

                        'This pet profile is invalid. Please return to the pet catalogue.'
                    );

                    return;
                }

                const data = new FormData(form);

                data.set(

                    'pet_listing_id',

                    String(petId)
                );

                data.set(

                    'name',

                    nameInput.value.trim()
                );

                data.set(

                    'email',

                    emailInput.value.trim()
                );

                data.set(

                    'phone',

                    normalisePhone(phoneInput.value)
                );

                data.set(

                    'message',

                    messageInput.value.trim()
                );

                data.set('consent', '1');

                submitting = true;

                lockForm();

                try {

                    const response = await app.request(

                        'pet_inquiry',

                        {

                            method: 'POST',

                            data: data
                        }
                    );

                    if (
                        !response
                        || response.success !== true
                    ) {

                        throw new Error(

                            response
                            && typeof response.message === 'string'

                                ? response.message

                                : 'Unable to submit your enquiry.'
                        );
                    }

                    handleSuccess(response);

                } catch (error) {

                    unlockForm();

                    showFeedback(

                        'error',

                        error.message

                            || 'Submission could not be confirmed. Contact our team before submitting again if you are unsure whether your enquiry was received.'
                    );

                } finally {

                    submitting = false;
                }
            }
        );


        /* =====================================
           21. ENABLE ENQUIRY FORM
        ====================================== */

        submitButton.disabled = false;

    }


    /* =========================================
       22. INITIALISATION
    ========================================== */

    if (document.readyState === 'loading') {

        document.addEventListener(

            'DOMContentLoaded',

            initPetDetails
        );

    } else {

        initPetDetails();
    }

})();


