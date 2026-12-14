
(function () {
    'use strict';

    // ==========================================
    // 1. SHARED HELPERS
    // ==========================================

    const $ = (selector, root = document) =>
        root.querySelector(selector);

    const $$ = (selector, root = document) =>
        Array.from(root.querySelectorAll(selector));

    const pendingForms = new WeakSet();

    let notificationPending = false;
    let previousFocus = null;
    let fieldCounter = 0;

    function refreshIcons() {
        window.lucide?.createIcons();
    }

    function pageUrl(page, parameters = {}) {
        const url = new URL(window.location.href);

        url.search = '';
        url.hash = '';

        url.searchParams.set('page', page);

        Object.entries(parameters).forEach(([key, value]) => {
            url.searchParams.set(key, String(value));
        });

        return url.toString();
    }

    function csrfToken() {
        return (
            $('meta[name="csrf-token"]')?.content ||
            $('input[name="csrf_token"]')?.value ||
            ''
        );
    }

    function parseJSON(value, fallback = null) {
        try {
            return JSON.parse(value);
        } catch {
            return fallback;
        }
    }

    function createElement(tag, className = '', text = '') {
        const element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        element.textContent = text;

        return element;
    }

    function validIdentifier(value) {
        return /^[a-z][a-z0-9_]{0,49}$/.test(value || '');
    }

    function validRecordId(value) {
        return /^[1-9]\d*$/.test(String(value || ''));
    }

    function errorMessage(error) {
        return error instanceof Error
            ? error.message
            : 'An unexpected error occurred.';
    }

    // ==========================================
    // 2. BACKEND REQUESTS
    // ==========================================

    async function request(page, data) {

        const token = csrfToken();

        if (!token) {
            throw new Error(
                'Security token missing. Refresh the page.'
            );
        }

        data.set('csrf_token', token);

        let response;

        try {
            response = await fetch(pageUrl(page), {
                method: 'POST',
                credentials: 'same-origin',
                redirect: 'error',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-Token': token
                },
                body: data
            });

        } catch {
            throw new Error(
                'Connection interrupted. Refresh and check the record before retrying.'
            );
        }

        let result;

        try {
            result = await response.json();

        } catch {
            throw new Error(
                'Unexpected server response. Check the record before retrying.'
            );
        }

        if (response.status === 401) {
            throw new Error(
                'Your session has expired. Please log in again.'
            );
        }

        if (response.status === 403) {
            throw new Error(
                result.message ||
                'You do not have permission for this operation.'
            );
        }

        if (!response.ok || result.success !== true) {

            const error = new Error(
                result.message ||
                'Unable to complete this operation.'
            );

            error.data = result;

            throw error;
        }

        return result;
    }

    // ==========================================
    // 3. FEEDBACK
    // ==========================================

    function showFeedback(element, message, type = 'error') {

        if (!element) {
            window.alert(message);
            return;
        }

        element.hidden = false;
        element.textContent = message;

        element.classList.remove(
            'is-error',
            'is-success',
            'is-warning'
        );

        element.classList.add(`is-${type}`);

        element.setAttribute(
            'role',
            type === 'error' ? 'alert' : 'status'
        );
    }

    function clearFeedback(element) {

        if (!element) return;

        element.hidden = true;
        element.textContent = '';

        element.classList.remove(
            'is-error',
            'is-success',
            'is-warning'
        );
    }

    function pageFeedback(message, type = 'error') {

        showFeedback(
            $('[data-admin-feedback]'),
            message,
            type
        );
    }

    // ==========================================
    // 4. MOBILE SIDEBAR
    // ==========================================

    function initialiseSidebar() {

        const sidebar = $(
            '[data-admin-sidebar], .admin-sidebar'
        );

        const toggle = $(
            '[data-admin-menu-toggle], ' +
            '[data-admin-sidebar-toggle], ' +
            '.admin-menu-toggle, .admin-mobile-toggle'
        );

        const overlay = $(
            '[data-admin-sidebar-overlay], ' +
            '.admin-sidebar-overlay'
        );

        if (!sidebar || !toggle) return;

        function setOpen(open) {

            sidebar.classList.toggle('is-open', open);

            toggle.setAttribute(
                'aria-expanded',
                String(open)
            );

            if (overlay) {
                overlay.hidden = !open;
                overlay.classList.toggle('is-active', open);
            }
        }

        setOpen(false);

        toggle.addEventListener('click', () => {
            setOpen(!sidebar.classList.contains('is-open'));
        });

        $$('[data-admin-sidebar-close]').forEach(button => {
            button.addEventListener('click', () => {
                setOpen(false);
                toggle.focus();
            });
        });

        sidebar.addEventListener('click', event => {
            if (event.target.closest('a')) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', event => {

            if (
                event.key === 'Escape' &&
                sidebar.classList.contains('is-open')
            ) {
                setOpen(false);
                toggle.focus();
            }
        });

        window.matchMedia('(min-width: 901px)')
            .addEventListener('change', event => {
                if (event.matches) setOpen(false);
            });
    }

    // ==========================================
    // 5. DIALOG MANAGEMENT
    // ==========================================

    function openDialog(dialog) {

        if (!dialog || dialog.open) return;

        previousFocus = document.activeElement;

        dialog.showModal();

        refreshIcons();
    }

    function closeDialog(dialog) {

        if (!dialog) return;

        const form = $('form', dialog);

        if (form && pendingForms.has(form)) {
            return;
        }

        dialog.close();
    }

    function initialiseDialogs() {

        $$('dialog').forEach(dialog => {

            dialog.addEventListener('cancel', event => {

                const form = $('form', dialog);

                if (form && pendingForms.has(form)) {
                    event.preventDefault();
                }
            });

            dialog.addEventListener('close', () => {

                if (previousFocus?.isConnected) {
                    previousFocus.focus();
                }

                previousFocus = null;
            });

            dialog.addEventListener('click', event => {

                if (event.target !== dialog) return;

                const bounds = dialog.getBoundingClientRect();

                const outside =
                    event.clientX < bounds.left ||
                    event.clientX > bounds.right ||
                    event.clientY < bounds.top ||
                    event.clientY > bounds.bottom;

                if (outside) {
                    closeDialog(dialog);
                }
            });
        });

        document.addEventListener('click', event => {

            const button = event.target.closest(
                '[data-admin-dialog-close], ' +
                '[data-admin-modal-close], ' +
                '.admin-dialog-close, .admin-modal-close'
            );

            if (!button) return;

            event.preventDefault();

            closeDialog(button.closest('dialog'));
        });
    }

    // ==========================================
    // 6. DYNAMIC FORM FIELD BUILDER
    // ==========================================

    function buildField(definition) {

        if (!definition || typeof definition !== 'object') {
            throw new Error('Invalid form field.');
        }

        const name = String(definition.name || '');

        if (!/^[a-zA-Z][a-zA-Z0-9_]*(\[\])?$/.test(name)) {
            throw new Error('Invalid field name.');
        }

        if (['csrf_token', 'module', 'operation'].includes(name)) {
            throw new Error('Reserved form field.');
        }

        const allowedTypes = [
            'text',
            'email',
            'tel',
            'number',
            'date',
            'datetime-local',
            'time',
            'url',
            'password',
            'file',
            'hidden',
            'textarea',
            'select',
            'checkbox'
        ];

        const type = definition.type || 'text';

        if (!allowedTypes.includes(type)) {
            throw new Error('Unsupported field type.');
        }

        const attributes = {
            ...definition,
            ...(definition.attributes || {})
        };

        const value = definition.value ?? '';

        const id = `admin-field-${++fieldCounter}`;

        let input;

        if (type === 'textarea') {

            input = document.createElement('textarea');
            input.rows = 4;
            input.value = String(value);

        } else if (type === 'select') {

            input = document.createElement('select');

            const options = attributes.options || {};

            const entries = Array.isArray(options)
                ? options.map(option => {

                    if (typeof option === 'object') {
                        return [option.value, option.label];
                    }

                    return [option, option];
                })
                : Object.entries(options);

            entries.forEach(([optionValue, label]) => {

                const option = document.createElement('option');

                option.value = String(optionValue);
                option.textContent = String(label);

                input.appendChild(option);
            });

            input.value = String(value);

            if (input.selectedIndex === -1) {

                const placeholder = document.createElement('option');

                placeholder.value = '';
                placeholder.textContent = 'Select an option';
                placeholder.disabled = true;
                placeholder.selected = true;

                input.prepend(placeholder);
            }

        } else {

            input = document.createElement('input');
            input.type = type;

            if (type === 'checkbox') {

                input.value = '1';

                input.checked = [
                    true, 1, '1'
                ].includes(value);

            } else if (type !== 'file') {

                input.value = String(value);
            }
        }

        input.name = name;
        input.id = id;

        // Only recognised HTML attributes are accepted.

        [
            'min',
            'max',
            'step',
            'minlength',
            'maxlength',
            'placeholder',
            'pattern',
            'accept',
            'autocomplete'
        ].forEach(attribute => {

            if (attributes[attribute] !== undefined) {

                input.setAttribute(
                    attribute,
                    String(attributes[attribute])
                );
            }
        });

        if (
            attributes.required === true ||
            attributes.required === 1 ||
            attributes.required === '1'
        ) {
            input.required = true;
        }

        if (attributes.readonly === true) {
            input.readOnly = true;
        }

        if (attributes.multiple === true && type === 'file') {
            input.multiple = true;
        }

        if (type === 'hidden') {
            return input;
        }

        const wrapper = createElement('div', 'admin-field');

        if (type === 'textarea' || type === 'file') {
            wrapper.classList.add('admin-field--full');
        }

        const label = createElement(
            'label',
            '',
            String(definition.label || name)
        );

        label.htmlFor = id;

        if (input.required) {
            label.append(' *');
        }

        wrapper.append(label, input);
        if (
            type === 'file' &&
            input.accept.includes('image/')
        ) {
            const preview = createElement(
                'div',
                'admin-upload-preview'
            );
        
            input.addEventListener('change', () => {
                preview.replaceChildren();
        
                Array.from(input.files || []).forEach(file => {
                    if (!file.type.startsWith('image/')) return;
        
                    const reader = new FileReader();
        
                    reader.onload = () => {
                        const image = document.createElement('img');
        
                        image.src = reader.result;
                        image.alt = file.name;
        
                        preview.appendChild(image);
                    };
        
                    reader.readAsDataURL(file);
                });
            });
        
            wrapper.appendChild(preview);
        }

        if (definition.help) {

            const help = createElement(
                'small',
                'admin-field-help',
                String(definition.help)
            );

            wrapper.appendChild(help);
        }

        return wrapper;
    }

    // ==========================================
    // 7. ADMINISTRATIVE ACTION FORMS
    // ==========================================

    function getActionConfiguration(button) {

        const payload = parseJSON(
            button.dataset.adminAction,
            {}
        ) || {};

        return {
            module:
                payload.module ||
                button.dataset.module ||
                button.dataset.adminModule,

            operation:
                payload.operation ||
                button.dataset.operation ||
                button.dataset.adminOperation,

            title:
                payload.title ||
                button.dataset.title ||
                button.dataset.adminTitle ||
                'Administrative Action',

            description:
                payload.description ||
                button.dataset.description ||
                button.dataset.adminDescription ||
                'Confirm the information before submitting.',

            fields:
                payload.fields ||
                parseJSON(
                    button.dataset.fields ||
                    button.dataset.adminFields,
                    []
                ),

            submitLabel:
                payload.submit_label ||
                button.dataset.submitLabel ||
                'Confirm'
        };
    }

    function openActionForm(button) {

        const dialog = $(
            '[data-admin-action-dialog], #admin-action-dialog'
        );

        if (!dialog) {
            pageFeedback('Administrative action dialog is missing.');
            return;
        }

        const form = $(
            '[data-admin-action-form], form',
            dialog
        );

        const fieldsContainer = $(
            '[data-admin-action-fields], ' +
            '[data-admin-form-fields]',
            dialog
        );

        const title = $(
            '[data-admin-action-title], h2',
            dialog
        );

        const description = $(
            '[data-admin-action-description]',
            dialog
        );

        const feedback = $(
            '[data-admin-form-feedback], ' +
            '[data-admin-action-feedback]',
            dialog
        );

        const submit = $('button[type="submit"]', dialog);

        if (!form || !fieldsContainer || !submit) {
            pageFeedback('Administrative form is incomplete.');
            return;
        }

        if (pendingForms.has(form)) return;

        try {

            const configuration =
                getActionConfiguration(button);

            if (
                !validIdentifier(configuration.module) ||
                !validIdentifier(configuration.operation) ||
                !Array.isArray(configuration.fields)
            ) {
                throw new Error(
                    'Invalid administrative action configuration.'
                );
            }

            form.reset();
            fieldsContainer.replaceChildren();
            clearFeedback(feedback);

            form.dataset.module = configuration.module;
            form.dataset.operation = configuration.operation;

            if (title) {
                title.textContent = configuration.title;
            }

            if (description) {
                description.textContent =
                    configuration.description;
            }

            configuration.fields.forEach(definition => {
                fieldsContainer.appendChild(
                    buildField(definition)
                );
            });

            submit.disabled = false;
            submit.textContent = configuration.submitLabel;

            openDialog(dialog);

        } catch (error) {
            pageFeedback(errorMessage(error));
        }
    }

    // ==========================================
    // 8. RECORD DETAILS
    // ==========================================

    function openRecordDetails(button) {

        const dialog = $(
            '[data-admin-details-dialog], #admin-details-dialog'
        );

        if (!dialog) {
            pageFeedback('Record details dialog is missing.');
            return;
        }

        const content = $(
            '[data-admin-details-content], ' +
            '[data-admin-details-fields]',
            dialog
        );

        const title = $(
            '[data-admin-details-title], h2',
            dialog
        );

        if (!content) {
            pageFeedback('Record details container is missing.');
            return;
        }

        const payload = parseJSON(
            button.dataset.adminDetails ||
            button.dataset.details,
            null
        );

        if (!payload || typeof payload !== 'object') {
            pageFeedback('Unable to read record details.');
            return;
        }

        const details = payload.details || payload;

        if (title) {

            title.textContent =
                payload.title ||
                button.dataset.title ||
                button.dataset.adminTitle ||
                'Record Details';
        }

        content.replaceChildren();

        const list = createElement(
            'dl',
            'admin-detail-list'
        );

        Object.entries(details).forEach(([label, value]) => {

            if (
                value !== null &&
                typeof value === 'object'
            ) {
                return;
            }

            const row = createElement(
                'div',
                'admin-detail-row'
            );

            const term = createElement(
                'dt',
                '',
                label
            );

            const description = createElement(
                'dd',
                '',
                value === null || value === ''
                    ? '—'
                    : String(value)
            );

            row.append(term, description);
            list.appendChild(row);
        });

        content.appendChild(list);

        openDialog(dialog);
    }

    // ==========================================
    // 9. ADDITIONAL FORM VALIDATION
    // ==========================================

    function validateForm(form) {

        if (!form.reportValidity()) {
            return false;
        }

        const value = name =>
            form.elements.namedItem(name)?.value || '';

        // Promotion dates.

        if (
            value('starts_at') &&
            value('ends_at') &&
            value('ends_at') < value('starts_at')
        ) {
            throw new Error(
                'The end date cannot precede the start date.'
            );
        }

        // Percentage discounts.

        if (
            value('discount_type') === 'percentage' &&
            (
                Number(value('discount_value')) <= 0 ||
                Number(value('discount_value')) > 100
            )
        ) {
            throw new Error(
                'Percentage discounts must be between 0.01 and 100.'
            );
        }

        // Service availability.

        if (
            value('start_time') &&
            value('end_time') &&
            value('end_time') <= value('start_time')
        ) {
            throw new Error(
                'End time must be later than start time.'
            );
        }

        // Password confirmation.

        if (
            form.elements.namedItem('password_confirmation') &&
            value('password') !== value('password_confirmation')
        ) {
            throw new Error('Passwords do not match.');
        }

        // Explicit confirmations.

        [
            'consent_confirmed',
            'sale_confirmed',
            'contact_confirmed'
        ].forEach(name => {

            if (
                form.elements.namedItem(name) &&
                value(name) !== '1'
            ) {
                throw new Error(
                    'The required confirmation has not been provided.'
                );
            }
        });

        // File types.

        $$('input[type="file"]', form).forEach(input => {

            const accepted = input.accept
                .split(',')
                .map(type => type.trim().toLowerCase())
                .filter(Boolean);

            Array.from(input.files || []).forEach(file => {

                const matches = accepted.some(type => {

                    if (type.startsWith('.')) {
                        return file.name.toLowerCase().endsWith(type);
                    }

                    if (type.endsWith('/*')) {
                        return file.type.startsWith(
                            type.slice(0, -1)
                        );
                    }

                    return file.type === type;
                });

                if (
                    accepted.length &&
                    file.type &&
                    !matches
                ) {
                    throw new Error(
                        `Unsupported file type: ${file.name}`
                    );
                }
            });
        });

        return true;
    }

    // ==========================================
    // 10. ADMINISTRATIVE FORM SUBMISSION
    // ==========================================

    async function submitAction(event) {

        const form = event.target;

        if (!form.matches(
            '[data-admin-action-form], ' +
            '[data-admin-action-dialog] form, ' +
            '#admin-action-dialog form'
        )) {
            return;
        }

        event.preventDefault();

        if (pendingForms.has(form)) return;

        const dialog = form.closest('dialog');

        const feedback = $(
            '[data-admin-form-feedback], ' +
            '[data-admin-action-feedback]',
            dialog || form
        );

        clearFeedback(feedback);

        let controls = [];
        let completed = false;

        const submit = $('button[type="submit"]', form);

        const originalLabel = submit?.textContent || 'Confirm';

        try {

            if (!validateForm(form)) return;

            const module = form.dataset.module;
            const operation = form.dataset.operation;

            if (
                !validIdentifier(module) ||
                !validIdentifier(operation)
            ) {
                throw new Error('Invalid administrative operation.');
            }

            // Capture data before disabling form controls.

            const data = new FormData(form);

            data.set('module', module);
            data.set('operation', operation);

            $$('input[type="checkbox"][name]', form)
                .forEach(input => {

                    if (
                        !input.checked &&
                        !input.disabled &&
                        !data.has(input.name)
                    ) {
                        data.set(input.name, '0');
                    }
                });

            pendingForms.add(form);

            controls = $$(
                'input, select, textarea, button',
                dialog || form
            ).filter(control => !control.disabled);

            controls.forEach(control => {
                control.disabled = true;
            });

            form.classList.add('is-submitting');
            form.setAttribute('aria-busy', 'true');

            if (submit) {
                submit.textContent = 'Processing...';
            }

            const result = await request(
                'admin_operation',
                data
            );

            if (module === 'payments' && operation === 'verify') {
                showFeedback(feedback, `${result.message} Local status: ${result.local_status || 'Unknown'}.${result.reconciliation_required ? ' Reconciliation required.' : ''}`, result.verified ? 'success' : 'warning');
                return;
            }
            if (module === 'refunds' && operation === 'check_eligibility') {
                showFeedback(feedback, `${result.eligible ? 'Eligible' : 'Not eligible'}. Original: ${result.currency} ${result.original_amount}; refunded: ${result.refunded_amount}; refundable: ${result.refundable_amount}.`, result.eligible ? 'success' : 'warning');
                return;
            }
            completed = true;

            showFeedback(
                feedback,
                result.message ||
                'Operation completed successfully.',
                'success'
            );

            if (submit) {
                submit.textContent = 'Completed';
            }

            // Reload the current module to display
            // authoritative records from the database.

            window.setTimeout(() => {
                window.location.reload();
            }, 900);

        } catch (error) {

            showFeedback(
                feedback,
                errorMessage(error),
                'error'
            );

        } finally {

            if (!completed) {

                pendingForms.delete(form);

                controls.forEach(control => {
                    control.disabled = false;
                });

                form.classList.remove('is-submitting');
                form.removeAttribute('aria-busy');

                if (submit) {
                    submit.textContent = originalLabel;
                }
            }
        }
    }

    // ==========================================
    // 11. ADMINISTRATIVE NOTIFICATIONS
    // ==========================================

    function initialiseNotificationPanel() {

        const toggle = $('[data-admin-notification-toggle]');

        const panel = $(
            '[data-admin-notification-panel], ' +
            '.admin-notification-panel'
        );

        if (!toggle || !panel) return;

        function setOpen(open) {

            panel.hidden = !open;

            toggle.setAttribute(
                'aria-expanded',
                String(open)
            );
        }

        toggle.addEventListener('click', () => {
            setOpen(panel.hidden);
        });

        document.addEventListener('click', event => {

            if (
                !panel.hidden &&
                !panel.contains(event.target) &&
                !toggle.contains(event.target)
            ) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', event => {

            if (event.key === 'Escape' && !panel.hidden) {
                setOpen(false);
                toggle.focus();
            }
        });
    }

    function updateNotificationCount(count) {

        const number = Number(count);

        if (!Number.isInteger(number) || number < 0) {
            return;
        }

        $$(
            '[data-admin-notification-count], ' +
            '[data-admin-unread-count]'
        ).forEach(element => {

            element.textContent = String(number);

            if (element.classList.contains(
                'admin-notification-count'
            )) {
                element.hidden = number === 0;
            }
        });
    }

    async function handleNotification(button) {

        if (notificationPending) return;

        const operation =
            button.dataset.adminNotificationOperation ||
            button.dataset.notificationOperation;

        const allowed = [
            'mark_read',
            'mark_unread',
            'mark_all_read',
            'delete'
        ];

        if (!allowed.includes(operation)) return;

        const record = button.closest(
            '[data-notification-id], ' +
            '[data-admin-notification-id]'
        );

        const id =
            button.dataset.notificationId ||
            button.dataset.adminNotificationId ||
            record?.dataset.notificationId ||
            record?.dataset.adminNotificationId;

        if (
            operation !== 'mark_all_read' &&
            !validRecordId(id)
        ) {
            pageFeedback('Invalid notification.');
            return;
        }

        if (
            operation === 'delete' &&
            !window.confirm('Delete this notification?')
        ) {
            return;
        }

        const feedback = $(
            '[data-admin-notification-feedback]'
        );

        const data = new FormData();

        data.set('operation', operation);

        if (id) {
            data.set('notification_id', id);
        }

        notificationPending = true;
        button.disabled = true;

        clearFeedback(feedback);

        try {

            const result = await request(
                'admin_notification',
                data
            );

            updateNotificationCount(
                result.unread_count
            );

            // Refresh to keep notification status,
            // action buttons and unread counts consistent.

            window.location.reload();

        } catch (error) {

            if (feedback) {

                showFeedback(
                    feedback,
                    errorMessage(error)
                );

            } else {

                pageFeedback(errorMessage(error));
            }

            notificationPending = false;
            button.disabled = false;
        }
    }

    // ==========================================
    // 12. EVENT DELEGATION
    // ==========================================

    function initialiseEvents() {

        document.addEventListener('click', event => {

            const actionButton = event.target.closest(
                '[data-admin-action], ' +
                '[data-admin-operation][data-admin-module]'
            );

            if (actionButton) {

                event.preventDefault();

                openActionForm(actionButton);

                return;
            }

            const detailsButton = event.target.closest(
                '[data-admin-details]'
            );

            if (detailsButton) {

                event.preventDefault();

                openRecordDetails(detailsButton);

                return;
            }

            const notificationButton = event.target.closest(
                '[data-admin-notification-operation], ' +
                '[data-notification-operation]'
            );

            if (notificationButton) {

                event.preventDefault();

                handleNotification(notificationButton);
            }
        });

        document.addEventListener(
            'submit',
            submitAction
        );
    }

    // ==========================================
    // 13. INITIALISATION
    // ==========================================

    function initialise() {

        initialiseSidebar();
        initialiseDialogs();
        initialiseNotificationPanel();
        initialiseEvents();

        refreshIcons();
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initialise
        );

    } else {

        initialise();
    }

})();
