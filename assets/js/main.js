/*
 * Contribution declaration
 *
 * I contributed to the idea and project by doing the following.
 *
 * I specified the expected shared navigation and checked the site locally.
 *
 * Code structure and execution. The script binds shared interactions to HTML data attributes. The
 * mobile drawer updates visibility and expanded state when opened or closed. Submenu buttons use
 * aria-controls to find the matching panel.
 *
 * AI assistance. AI repaired the mobile menu close and submenu selectors to match the rendered
 * header.
 */

/* =========================================================
   brandenpets
   GLOBAL JAVASCRIPT

   Navigation | Search | Modals | Notifications
   Forms | Accessibility | Responsive Interactions
========================================================= */

(() => {
    'use strict';

    /* =====================================================
       01. GLOBAL UTILITIES
    ===================================================== */

    const $ = (selector, parent = document) =>
        parent.querySelector(selector);

    const $$ = (selector, parent = document) =>
        Array.from(parent.querySelectorAll(selector));

    const reducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    );

    const desktopScreen = window.matchMedia(
        '(min-width: 1101px)'
    );

    const baseUrl =
        document.querySelector('meta[name="base-url"]')
            ?.content ||
        document.body?.dataset.baseUrl ||
        window.location.pathname;

    const csrfToken = () =>
        $('meta[name="csrf-token"]')?.content ||
        $('input[name="csrf_token"]')?.value ||
        '';

    const escapeHTML = (value) => {
        const element = document.createElement('div');
        element.textContent = String(value ?? '');
        return element.innerHTML;
    };

    function pageUrl(page, parameters = {}) {
        const url = new URL(baseUrl, window.location.origin);

        // Match PHP url(): use the directory URL before adding the query.
        // Apache DirectorySlash redirects can otherwise turn POST into GET.
        if (!url.pathname.endsWith('/')) {
            url.pathname += '/';
        }

        url.search = '';
        url.hash = '';

        url.searchParams.set('page', page);

        Object.entries(parameters).forEach(([key, value]) => {
            if (value !== null && value !== undefined) {
                url.searchParams.set(key, value);
            }
        });

        return url.toString();
    }

    function debounce(callback, delay = 300) {
        let timer;

        return (...args) => {
            clearTimeout(timer);

            timer = setTimeout(() => {
                callback(...args);
            }, delay);
        };
    }

    function setExpanded(element, expanded) {
        element?.setAttribute(
            'aria-expanded',
            String(expanded)
        );
    }

    function setHidden(element, hidden) {
        if (!element) return;

        element.hidden = hidden;

        element.setAttribute(
            'aria-hidden',
            String(hidden)
        );
    }

    function focusableElements(container) {
        if (!container) return [];

        return $$(
            'a[href], button:not([disabled]), ' +
            'input:not([disabled]), select:not([disabled]), ' +
            'textarea:not([disabled]), ' +
            '[tabindex]:not([tabindex="-1"])',
            container
        ).filter(element =>
            element.getClientRects().length > 0 &&
            !element.closest('[hidden]') &&
            !element.closest('[inert]')
        );
    }


    /* =====================================================
       02. BODY SCROLL LOCK
    ===================================================== */

    let previousOverflow = '';
    let previousPadding = '';

    const scrollLocks = new Set();

    function lockScroll(key) {
        if (scrollLocks.has(key)) return;

        if (scrollLocks.size === 0) {
            previousOverflow = document.body.style.overflow;
            previousPadding = document.body.style.paddingRight;

            const scrollbarWidth =
                window.innerWidth -
                document.documentElement.clientWidth;

            document.body.style.overflow = 'hidden';

            if (scrollbarWidth > 0) {
                const currentPadding = parseFloat(
                    getComputedStyle(document.body).paddingRight
                ) || 0;

                document.body.style.paddingRight =
                    `${currentPadding + scrollbarWidth}px`;
            }
        }

        scrollLocks.add(key);
    }

    function unlockScroll(key) {
        scrollLocks.delete(key);

        if (scrollLocks.size === 0) {
            document.body.style.overflow = previousOverflow;
            document.body.style.paddingRight = previousPadding;
        }
    }


    /* =====================================================
       03. ACCESSIBLE OVERLAY MANAGEMENT
    ===================================================== */

    let activeOverlay = null;
    let previousFocus = null;
    let inertElements = [];

    function restoreBackground() {
        inertElements.forEach(element => {
            element.inert = false;
        });

        inertElements = [];
    }

    function isolateOverlay(container, backdrop = null) {
        restoreBackground();

        function walk(parent) {
            Array.from(parent.children).forEach(child => {
                if (
                    child === container ||
                    child === backdrop
                ) {
                    return;
                }

                if (
                    child.contains(container) ||
                    (backdrop && child.contains(backdrop))
                ) {
                    walk(child);
                    return;
                }

                if (
                    !child.inert &&
                    !['SCRIPT', 'STYLE', 'LINK'].includes(
                        child.tagName
                    )
                ) {
                    child.inert = true;
                    inertElements.push(child);
                }
            });
        }

        walk(document.body);
    }

    function activateOverlay(
        container,
        closeCallback,
        key,
        backdrop = null
    ) {
        if (!container) return;

        if (activeOverlay) {
            activeOverlay.close();
        }

        previousFocus = document.activeElement;

        activeOverlay = {
            container,
            close: closeCallback,
            key
        };

        lockScroll(key);
        isolateOverlay(container, backdrop);

        container.setAttribute('role', 'dialog');
        container.setAttribute('aria-modal', 'true');

        requestAnimationFrame(() => {
            if (activeOverlay?.container !== container) {
                return;
            }

            const target =
                $('[data-autofocus]', container) ||
                focusableElements(container)[0];

            if (target) {
                target.focus();
            } else {
                container.setAttribute('tabindex', '-1');
                container.focus();
            }
        });
    }

    function deactivateOverlay(key) {
        if (activeOverlay?.key !== key) return;

        activeOverlay.container.removeAttribute('aria-modal');

        restoreBackground();
        unlockScroll(key);

        activeOverlay = null;

        if (
            previousFocus &&
            previousFocus.isConnected
        ) {
            previousFocus.focus();
        }

        previousFocus = null;
    }

    document.addEventListener('keydown', event => {
        if (!activeOverlay) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            activeOverlay.close();
            return;
        }

        if (event.key !== 'Tab') return;

        const elements = focusableElements(
            activeOverlay.container
        );

        if (!elements.length) {
            event.preventDefault();
            return;
        }

        const first = elements[0];
        const last = elements[elements.length - 1];

        if (
            event.shiftKey &&
            document.activeElement === first
        ) {
            event.preventDefault();
            last.focus();
        } else if (
            !event.shiftKey &&
            document.activeElement === last
        ) {
            event.preventDefault();
            first.focus();
        } else if (
            !activeOverlay.container.contains(
                document.activeElement
            )
        ) {
            event.preventDefault();
            first.focus();
        }
    });


    /* =====================================================
       04. STICKY HEADER
    ===================================================== */

    function initHeader() {
        const header = $('.site-header');

        if (!header) return;

        let ticking = false;

        const isOverlay = header.classList.contains(
            'site-header--overlay'
        );

        const spacer = document.createElement('div');

        spacer.className = 'header-scroll-spacer';
        spacer.setAttribute('aria-hidden', 'true');

        spacer.hidden = true;

        header.insertAdjacentElement('afterend', spacer);

        function updateHeader() {
            const shouldStick = window.scrollY > 100;

            const currentlySticky = header.classList.contains(
                'is-scrolled'
            );

            if (shouldStick !== currentlySticky) {
                if (shouldStick && !isOverlay) {
                    spacer.style.height =
                        `${header.offsetHeight}px`;

                    spacer.hidden = false;
                }

                header.classList.toggle(
                    'is-scrolled',
                    shouldStick
                );

                if (!shouldStick) {
                    spacer.hidden = true;
                }
            }

            ticking = false;
        }

        window.addEventListener(
            'scroll',
            () => {
                if (!ticking) {
                    requestAnimationFrame(updateHeader);
                    ticking = true;
                }
            },
            { passive: true }
        );

        window.addEventListener(
            'resize',
            debounce(() => {
                if (!spacer.hidden) {
                    spacer.style.height =
                        `${header.offsetHeight}px`;
                }
            }, 150)
        );

        updateHeader();
    }


    /* =====================================================
       05. DESKTOP DROPDOWNS
    ===================================================== */

    const dropdowns = [];

    function closeDropdowns(exception = null) {
        dropdowns.forEach(item => {
            if (item.toggle === exception) return;

            setExpanded(item.toggle, false);
            setHidden(item.menu, true);
        });
    }

    function initDropdowns() {
        const toggles = $$(
            '.nav-dropdown-toggle, ' +
            '.header-account__toggle, ' +
            '[data-dropdown-toggle]'
        );

        toggles.forEach(toggle => {
            const controlledId =
                toggle.getAttribute('aria-controls');

            const parent = toggle.closest(
                '.nav-item, .header-account'
            );

            const menu =
                (controlledId
                    ? document.getElementById(controlledId)
                    : null) ||
                parent?.querySelector(
                    '.header-dropdown, .nav-dropdown, ' +
                    '.account-dropdown'
                );

            if (!menu) return;

            dropdowns.push({ toggle, menu });

            setHidden(menu, true);
            setExpanded(toggle, false);

            toggle.addEventListener('click', event => {
                event.preventDefault();

                const isOpen = !menu.hidden;

                closeDropdowns();

                if (!isOpen) {
                    setHidden(menu, false);
                    setExpanded(toggle, true);
                }
            });

            toggle.addEventListener('keydown', event => {
                if (event.key !== 'ArrowDown') return;

                event.preventDefault();

                closeDropdowns(toggle);

                setHidden(menu, false);
                setExpanded(toggle, true);

                focusableElements(menu)[0]?.focus();
            });
        });

        document.addEventListener('click', event => {
            const inside = dropdowns.some(item =>
                item.toggle.contains(event.target) ||
                item.menu.contains(event.target)
            );

            if (!inside) closeDropdowns();
        });

        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;

            const open = dropdowns.find(
                item => !item.menu.hidden
            );

            if (open) {
                closeDropdowns();
                open.toggle.focus();
            }
        });
    }


    /* =====================================================
       06. MOBILE NAVIGATION DRAWER
    ===================================================== */

    function initMobileMenu() {
        const menu = $('.mobile-menu');

        const backdrop = $('.mobile-menu-backdrop');

        const toggles = $$(
            '.mobile-menu-toggle, [data-mobile-menu-open]'
        );

        if (!menu || !toggles.length) return;

        function openMenu() {
            if (activeOverlay?.key === 'mobile-menu') return;

            activeOverlay?.close();
            closeDropdowns();

            setHidden(menu, false);
            setHidden(backdrop, false);

            toggles.forEach(toggle =>
                setExpanded(toggle, true)
            );

            activateOverlay(
                menu,
                closeMenu,
                'mobile-menu',
                backdrop
            );
        }

        function closeMenu() {
            setHidden(menu, true);
            setHidden(backdrop, true);

            toggles.forEach(toggle =>
                setExpanded(toggle, false)
            );

            deactivateOverlay('mobile-menu');
        }

        toggles.forEach(toggle => {
            toggle.addEventListener('click', event => {
                event.preventDefault();

                if (menu.hidden) {
                    openMenu();
                } else {
                    closeMenu();
                }
            });
        });

        $$(
            '[data-close-mobile-menu], .mobile-menu-close',
            menu
        ).forEach(button => {
            button.addEventListener('click', closeMenu);
        });

        backdrop?.addEventListener('click', closeMenu);

        menu.addEventListener('click', event => {
            const link = event.target.closest('a[href]');

            if (link && link.getAttribute('href') !== '#') {
                closeMenu();
            }
        });

        desktopScreen.addEventListener('change', event => {
            if (event.matches) closeMenu();
        });

        setHidden(menu, true);
        setHidden(backdrop, true);

        initMobileSubmenus(menu);
    }


    /* =====================================================
       07. MOBILE EXPANDABLE SUBMENUS
    ===================================================== */

    function initMobileSubmenus(menu) {
        const toggles = $$('[data-mobile-dropdown], .mobile-nav-toggle', menu);

        toggles.forEach(toggle => {
            const id = toggle.getAttribute('aria-controls');

            const submenu =
                (id ? document.getElementById(id) : null) ||
                toggle.closest('.mobile-nav-item')
                    ?.querySelector('.mobile-nav-submenu');

            if (!submenu) return;

            setHidden(submenu, true);
            setExpanded(toggle, false);

            toggle.addEventListener('click', event => {
                event.preventDefault();

                const shouldOpen = submenu.hidden;

                setHidden(submenu, !shouldOpen);
                setExpanded(toggle, shouldOpen);

                toggle.closest('.mobile-nav-item')
                    ?.classList.toggle(
                        'is-expanded',
                        shouldOpen
                    );
            });
        });
    }


    /* =====================================================
       08. GLOBAL SEARCH OVERLAY
    ===================================================== */

    function initSearch() {
        const panel = $('.search-panel');

        if (!panel) return;

        const searchInput = $(
            'input[type="search"], input[name="search"], ' +
            'input[name="q"]',
            panel
        );

        const searchForm = $('form', panel);

        const openButtons = $$(
            '[data-search-open], ' +
            '[data-open-search], ' +
            '.header-search, .mobile-menu__search'
        );

        const closeButtons = $$(
            '[data-search-close], ' +
            '[data-close-search], .search-panel__close',
            panel
        );

        const backdrop = $('.search-panel__backdrop', panel);

        function openSearch() {
            if (activeOverlay?.key === 'search') return;

            activeOverlay?.close();
            closeDropdowns();

            setHidden(panel, false);

            openButtons.forEach(button =>
                setExpanded(button, true)
            );

            activateOverlay(
                panel,
                closeSearch,
                'search'
            );

            requestAnimationFrame(() => {
                searchInput?.focus();
            });
        }

        function closeSearch() {
            setHidden(panel, true);

            openButtons.forEach(button =>
                setExpanded(button, false)
            );

            deactivateOverlay('search');
        }

        openButtons.forEach(button => {
            button.addEventListener('click', event => {
                event.preventDefault();
                openSearch();
            });
        });

        closeButtons.forEach(button => {
            button.addEventListener('click', closeSearch);
        });

        backdrop?.addEventListener('click', closeSearch);

        searchForm?.addEventListener('submit', event => {
            if (!searchInput) return;

            const query = searchInput.value.trim();

            if (!query) {
                event.preventDefault();
                searchInput.focus();
                return;
            }

            searchInput.value = query;
        });

        document.addEventListener('keydown', event => {
            if (
                (event.metaKey || event.ctrlKey) &&
                event.key.toLowerCase() === 'k'
            ) {
                event.preventDefault();
                openSearch();
            }
        });

        setHidden(panel, true);
    }


    /* =====================================================
       09. SMOOTH SCROLLING
    ===================================================== */

    function scrollToElement(element) {
        if (!element) return;

        element.scrollIntoView({
            behavior: reducedMotion.matches
                ? 'instant'
                : 'smooth',
            block: 'start'
        });
    }

    function initSmoothScrolling() {
        document.addEventListener('click', event => {
            const trigger = event.target.closest(
                '[data-scroll-to], a[href^="#"]'
            );

            if (!trigger) return;

            const target =
                trigger.dataset.scrollTo ||
                trigger.getAttribute('href');

            if (!target || target === '#') return;

            const id = target.startsWith('#')
                ? target.substring(1)
                : target;

            const element = document.getElementById(id);

            if (!element) return;

            event.preventDefault();

            scrollToElement(element);
        });
    }


    /* =====================================================
       10. BACK TO TOP
    ===================================================== */

    function initBackToTop() {
        $$(
            '[data-back-to-top], .footer-back-to-top'
        ).forEach(button => {
            button.addEventListener('click', event => {
                event.preventDefault();

                window.scrollTo({
                    top: 0,
                    behavior: reducedMotion.matches
                        ? 'instant'
                        : 'smooth'
                });
            });
        });
    }


    /* =====================================================
       11. TOAST NOTIFICATIONS
    ===================================================== */

    const toastIcons = {
        success: `
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9"/>
                <path d="m8 12 3 3 5-6"/>
            </svg>
        `,
        error: `
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9"/>
                <path d="m9 9 6 6m0-6-6 6"/>
            </svg>
        `,
        warning: `
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2">
                <path d="M12 3 2 21h20L12 3Z"/>
                <path d="M12 9v5m0 3v1"/>
            </svg>
        `,
        info: `
            <svg viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 11v6m0-10v1"/>
            </svg>
        `
    };

    function getToastContainer() {
        let container = $('.toast-container');

        if (!container) {
            container = document.createElement('div');

            container.className = 'toast-container';

            container.setAttribute('aria-live', 'polite');
            container.setAttribute('aria-atomic', 'false');

            document.body.appendChild(container);
        }

        return container;
    }

    function showToast(
        message,
        type = 'success',
        title = '',
        duration = 5000
    ) {
        const allowedTypes = [
            'success',
            'error',
            'warning',
            'info'
        ];

        if (!allowedTypes.includes(type)) {
            type = 'info';
        }

        const defaultTitles = {
            success: 'Success',
            error: 'Something went wrong',
            warning: 'Please note',
            info: 'Information'
        };

        const container = getToastContainer();

        const toast = document.createElement('div');

        toast.className = `toast toast--${type}`;

        toast.setAttribute(
            'role',
            type === 'error' ? 'alert' : 'status'
        );

        duration = Math.max(
            3000,
            Math.min(Number(duration) || 5000, 30000)
        );

        toast.style.setProperty(
            '--toast-duration',
            `${duration}ms`
        );

        toast.innerHTML = `
            <div class="toast__icon" aria-hidden="true">
                ${toastIcons[type]}
            </div>

            <div class="toast__content">
                <strong>
                    ${escapeHTML(title || defaultTitles[type])}
                </strong>

                <p>${escapeHTML(message)}</p>
            </div>

            <button type="button"
                    class="toast__close"
                    aria-label="Dismiss notification">

                <svg viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2">
                    <path d="m6 6 12 12M18 6 6 18"/>
                </svg>
            </button>

            <div class="toast__progress"
                 aria-hidden="true"></div>
        `;

        container.appendChild(toast);

        let timer;
        let startedAt;
        let remaining = duration;
        let dismissed = false;

        const progress = $('.toast__progress', toast);

        function dismiss() {
            if (dismissed) return;

            dismissed = true;

            clearTimeout(timer);

            toast.classList.add('is-leaving');

            setTimeout(() => {
                toast.remove();
            }, reducedMotion.matches ? 0 : 220);
        }

        function startTimer() {
            clearTimeout(timer);

            startedAt = Date.now();

            timer = setTimeout(dismiss, remaining);

            if (progress) {
                progress.style.animationPlayState = 'running';
            }
        }

        function pauseTimer() {
            clearTimeout(timer);

            remaining = Math.max(
                0,
                remaining - (Date.now() - startedAt)
            );

            if (progress) {
                progress.style.animationPlayState = 'paused';
            }
        }

        $('.toast__close', toast)
            ?.addEventListener('click', dismiss);

        toast.addEventListener('mouseenter', pauseTimer);

        toast.addEventListener('mouseleave', () => {
            if (!toast.contains(document.activeElement)) {
                startTimer();
            }
        });

        toast.addEventListener('focusin', pauseTimer);

        toast.addEventListener('focusout', event => {
            if (
                !toast.contains(event.relatedTarget) &&
                !toast.matches(':hover')
            ) {
                startTimer();
            }
        });

        startTimer();

        return toast;
    }


    /* =====================================================
       12. FLASH MESSAGES
    ===================================================== */

    function initFlashMessages() {
        $$('.flash-message').forEach(message => {
            const close = $(
                '.flash-message__close, [data-flash-close]',
                message
            );

            close?.addEventListener('click', () => {
                message.remove();
            });
        });
    }


    /* =====================================================
       13. GENERIC ACCORDIONS
    ===================================================== */

    function initAccordions() {
        document.addEventListener('click', event => {
            const trigger = event.target.closest(
                '.accordion__trigger, [data-accordion-toggle]'
            );

            if (!trigger) return;

            const item = trigger.closest('.accordion__item');

            if (!item) return;

            const id = trigger.getAttribute('aria-controls');

            const content =
                (id ? document.getElementById(id) : null) ||
                $('.accordion__content', item);

            if (!content) return;

            const isOpen =
                trigger.getAttribute('aria-expanded') === 'true';

            const accordion = item.closest('.accordion');

            if (
                accordion &&
                accordion.dataset.multiple !== 'true' &&
                !isOpen
            ) {
                $$('.accordion__item', accordion)
                    .forEach(other => {
                        if (other === item) return;

                        setExpanded(
                            $('.accordion__trigger', other),
                            false
                        );

                        setHidden(
                            $('.accordion__content', other),
                            true
                        );

                        other.classList.remove('is-open');
                    });
            }

            setExpanded(trigger, !isOpen);
            setHidden(content, isOpen);

            item.classList.toggle('is-open', !isOpen);
        });

        $$('.accordion__item').forEach(item => {
            const trigger = $('.accordion__trigger', item);
            const content = $('.accordion__content', item);

            const open =
                trigger?.getAttribute('aria-expanded') === 'true';

            setExpanded(trigger, open);
            setHidden(content, !open);

            item.classList.toggle('is-open', open);
        });
    }


    /* =====================================================
       14. GENERIC MODALS
    ===================================================== */

    function openModal(id) {
        const modal = document.getElementById(id);

        if (!modal || !modal.classList.contains('modal')) {
            return;
        }

        if (activeOverlay?.key === `modal:${id}`) return;

        activeOverlay?.close();

        setHidden(modal, false);

        activateOverlay(
            modal,
            () => closeModal(id),
            `modal:${id}`
        );
    }

    function closeModal(id) {
        const modal = document.getElementById(id);

        if (!modal) return;

        setHidden(modal, true);

        deactivateOverlay(`modal:${id}`);
    }

    function initModals() {
        $$('.modal').forEach(modal => {
            setHidden(modal, true);
        });

        document.addEventListener('click', event => {
            const open = event.target.closest(
                '[data-modal-open]'
            );

            const close = event.target.closest(
                '[data-modal-close], .modal__backdrop'
            );

            if (open) {
                event.preventDefault();

                openModal(open.dataset.modalOpen);
            }

            if (close) {
                const modal = close.closest('.modal');

                if (modal?.id) {
                    event.preventDefault();
                    closeModal(modal.id);
                }
            }
        });
    }


    /* =====================================================
       15. QUANTITY SELECTORS
    ===================================================== */

    function initQuantityControls() {
        document.addEventListener('click', event => {
            const button = event.target.closest(
                '[data-quantity-minus], ' +
                '[data-quantity-plus], ' +
                '[data-quantity-action]'
            );

            if (!button) return;

            const control = button.closest('.quantity-control');

            if (!control) return;

            const input = $('input[type="number"]', control);

            if (!input || input.disabled) return;

            event.preventDefault();

            const minimum = input.min !== ''
                ? Number(input.min)
                : 1;

            const maximum = input.max !== ''
                ? Number(input.max)
                : 100;

            const step = Number(input.step) || 1;

            let value = Number(input.value);

            if (!Number.isFinite(value)) {
                value = minimum;
            }

            const increase =
                button.hasAttribute('data-quantity-plus') ||
                ['increase', 'plus'].includes(
                    button.dataset.quantityAction
                );

            value += increase ? step : -step;

            value = Math.max(
                minimum,
                Math.min(maximum, value)
            );

            input.value = value;

            input.dispatchEvent(
                new Event('input', { bubbles: true })
            );

            input.dispatchEvent(
                new Event('change', { bubbles: true })
            );

            updateQuantityButtons(control);
        });

        document.addEventListener('input', event => {
            const control = event.target.closest(
                '.quantity-control'
            );

            if (control) updateQuantityButtons(control);
        });

        $$('.quantity-control').forEach(
            updateQuantityButtons
        );
    }

    function updateQuantityButtons(control) {
        const input = $('input[type="number"]', control);

        if (!input) return;

        const value = Number(input.value);

        const minimum = input.min !== ''
            ? Number(input.min)
            : 1;

        const maximum = input.max !== ''
            ? Number(input.max)
            : 100;

        $$(
            '[data-quantity-minus], ' +
            '[data-quantity-action="decrease"], ' +
            '[data-quantity-action="minus"]',
            control
        ).forEach(button => {
            button.disabled =
                input.disabled || value <= minimum;
        });

        $$(
            '[data-quantity-plus], ' +
            '[data-quantity-action="increase"], ' +
            '[data-quantity-action="plus"]',
            control
        ).forEach(button => {
            button.disabled =
                input.disabled || value >= maximum;
        });
    }


    /* =====================================================
       16. PASSWORD VISIBILITY
    ===================================================== */

    function initPasswordToggles() {
        document.addEventListener('click', event => {
            const button = event.target.closest(
                '[data-password-toggle]'
            );

            if (!button) return;

            const id =
                button.dataset.passwordToggle ||
                button.getAttribute('aria-controls');

            const input =
                (id ? document.getElementById(id) : null) ||
                button.parentElement.querySelector('input');

            if (
                !input ||
                !['password', 'text'].includes(input.type)
            ) {
                return;
            }

            event.preventDefault();

            const show = input.type === 'password';

            input.type = show ? 'text' : 'password';

            button.setAttribute(
                'aria-pressed',
                String(show)
            );

            button.setAttribute(
                'aria-label',
                show ? 'Hide password' : 'Show password'
            );

            button.classList.toggle(
                'is-password-visible',
                show
            );

            const label = $('[data-password-label]', button);

            if (label) {
                label.textContent =
                    show ? 'Hide' : 'Show';
            }
        });
    }


    /* =====================================================
       17. BUTTON LOADING STATES
    ===================================================== */

    const loadingButtons = new WeakMap();

    function setButtonLoading(
        button,
        loading = true,
        label = 'Please wait...'
    ) {
        if (!button) return;

        if (loading) {
            if (loadingButtons.has(button)) return;

            loadingButtons.set(button, {
                html: button.innerHTML,
                disabled: button.disabled
            });

            button.disabled = true;

            button.classList.add('is-loading');

            button.setAttribute('aria-busy', 'true');

            button.innerHTML = `
                <span class="button-spinner"
                      aria-hidden="true"></span>
                <span>${escapeHTML(label)}</span>
            `;
        } else {
            const original = loadingButtons.get(button);

            if (!original) return;

            button.innerHTML = original.html;
            button.disabled = original.disabled;

            button.classList.remove('is-loading');

            button.removeAttribute('aria-busy');

            loadingButtons.delete(button);
        }
    }

    function initFormLoading() {
        document.addEventListener('submit', event => {
            const form = event.target;

            if (
                !(form instanceof HTMLFormElement) ||
                !form.matches('[data-loading-form]') ||
                event.defaultPrevented
            ) {
                return;
            }

            const button =
                event.submitter ||
                $('button[type="submit"]', form);

            if (!button) return;

            /*
             * Delay until the browser has collected
             * submitted form fields.
             */
            setTimeout(() => {
                if (!event.defaultPrevented) {
                    setButtonLoading(
                        button,
                        true,
                        button.dataset.loadingText ||
                        'Please wait...'
                    );
                }
            }, 0);
        });

        window.addEventListener('pageshow', () => {
            $$('.is-loading').forEach(button => {
                setButtonLoading(button, false);
            });
        });
    }


    /* =====================================================
       18. CONFIRMATION ACTIONS
    ===================================================== */

    function initConfirmations() {
        document.addEventListener('click', event => {
            const trigger = event.target.closest(
                '[data-confirm]'
            );

            if (!trigger) return;

            const message =
                trigger.dataset.confirm ||
                'Are you sure you want to continue?';

            if (!window.confirm(message)) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);

        document.addEventListener('submit', event => {
            const form = event.target;

            if (
                !(form instanceof HTMLFormElement) ||
                !form.hasAttribute('data-confirm')
            ) {
                return;
            }

            const message =
                form.dataset.confirm ||
                'Are you sure you want to continue?';

            if (!window.confirm(message)) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);
    }


    /* =====================================================
       19. REUSABLE AJAX REQUESTS
    ===================================================== */

    async function request(
        page,
        {
            method = 'GET',
            data = null,
            parameters = {},
            signal = undefined
        } = {}
    ) {
        method = method.toUpperCase();

        const headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };

        const options = {
            method,
            headers,
            credentials: 'same-origin',
            signal
        };

        if (method !== 'GET' && method !== 'HEAD') {
            const token = csrfToken();

            if (token) {
                headers['X-CSRF-Token'] = token;
            }

            const formData = new FormData();

            if (data instanceof FormData) {
                data.forEach((value, key) => {
                    formData.append(key, value);
                });
            } else if (data) {
                Object.entries(data).forEach(([key, value]) => {
                    if (value !== null && value !== undefined) {
                        formData.append(key, value);
                    }
                });
            }

            if (token && !formData.has('csrf_token')) {
                formData.append('csrf_token', token);
            }

            options.body = formData;
        }

        const response = await fetch(
            pageUrl(page, parameters),
            options
        );

        const contentType =
            response.headers.get('content-type') || '';

        if (!contentType.includes('application/json')) {
            throw new Error(
                'Unexpected server response. Please refresh and try again.'
            );
        }

        const result = await response.json();

        if (!response.ok) {
            const error = new Error(
                result.message ||
                'The request could not be completed.'
            );

            error.status = response.status;
            error.data = result;

            throw error;
        }

        return result;
    }


    /* =====================================================
       20. CART AND WISHLIST COUNTERS
    ===================================================== */

    function updateCounter(type, count) {
        if (!['cart', 'wishlist', 'notifications'].includes(type)) {
            return;
        }

        count = Math.max(
            0,
            Math.floor(Number(count) || 0)
        );

        const displayValue = count > 99
            ? '99+'
            : String(count);

        const counters = $$(
            `[data-${type}-count], ` +
            `[data-counter="${type}"]`
        );

        counters.forEach(counter => {
            counter.textContent = displayValue;

            counter.setAttribute(
                'aria-label',
                `${count} ${type} items`
            );

            counter.classList.remove('is-updated');

            void counter.offsetWidth;

            counter.classList.add('is-updated');

            setTimeout(() => {
                counter.classList.remove('is-updated');
            }, 500);
        });
    }


    /* =====================================================
       21. IMAGE ERROR HANDLING
    ===================================================== */

    function initImageFallbacks() {
        function handleError(image) {
            if (
                !(image instanceof HTMLImageElement) ||
                image.dataset.fallbackApplied === 'true'
            ) {
                return;
            }

            const fallback = image.dataset.fallback;

            if (!fallback) return;

            image.dataset.fallbackApplied = 'true';

            image.src = fallback;
        }

        document.addEventListener('error', event => {
            handleError(event.target);
        }, true);

        $$('img[data-fallback]').forEach(image => {
            if (image.complete && image.naturalWidth === 0) {
                handleError(image);
            }
        });
    }


    /* =====================================================
       22. SCROLL REVEAL ANIMATIONS
    ===================================================== */

    function initScrollReveal() {
        const elements = $$('[data-reveal]');

        if (
            !elements.length ||
            reducedMotion.matches ||
            !('IntersectionObserver' in window)
        ) {
            return;
        }

        const observer = new IntersectionObserver(
            entries => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;

                    entry.target.classList.add('is-revealed');

                    observer.unobserve(entry.target);
                });
            },
            {
                threshold: 0.1,
                rootMargin: '0px 0px -20px 0px'
            }
        );

        elements.forEach(element => {
            element.classList.add('reveal-ready');
            observer.observe(element);
        });

        reducedMotion.addEventListener('change', event => {
            if (event.matches) {
                observer.disconnect();

                elements.forEach(element => {
                    element.classList.add('is-revealed');
                });
            }
        });
    }


    /* =====================================================
       23. RESPONSIVE WINDOW BEHAVIOUR
    ===================================================== */

    function initResponsiveBehaviour() {
        desktopScreen.addEventListener('change', () => {
            closeDropdowns();
        });

        window.addEventListener(
            'resize',
            debounce(() => {
                document.dispatchEvent(
                    new CustomEvent('petsandlocks:resize', {
                        detail: {
                            width: window.innerWidth,
                            height: window.innerHeight,
                            desktop: desktopScreen.matches
                        }
                    })
                );
            }, 200)
        );
    }


    /* =====================================================
       24. GLOBAL APPLICATION INTERFACE

       Shared by shop.js, cart.js, booking.js,
       account.js and admin.js where loaded.
    ===================================================== */

    window.PetsAndLocks = {
        $,
        $$,
        pageUrl,
        csrfToken,
        escapeHTML,
        debounce,
        request,
        toast: showToast,
        openModal,
        closeModal,
        updateCounter,
        setButtonLoading,
        scrollToElement,
        updateQuantityButtons
    };


    /* =====================================================
       25. APPLICATION INITIALISATION
    ===================================================== */

    function initialise() {
        initHeader();
        initDropdowns();
        initMobileMenu();
        initSearch();
        initSmoothScrolling();
        initBackToTop();
        initFlashMessages();
        initAccordions();
        initModals();
        initQuantityControls();
        initPasswordToggles();
        initConfirmations();
        initFormLoading();
        initImageFallbacks();
        initScrollReveal();
        initResponsiveBehaviour();

        document.documentElement.classList.add('js-ready');

        document.dispatchEvent(
            new CustomEvent('petsandlocks:ready')
        );
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initialise,
            { once: true }
        );
    } else {
        initialise();
    }

})();

/* =========================================================
   END OF GLOBAL JAVASCRIPT
========================================================= */

/* =========================================================
   CUSTOMER REVIEW AVATAR HANDLING
========================================================= */

(() => {

    'use strict';

    function initialiseReviewAvatars() {

        document.querySelectorAll(
            '[data-review-avatar]'
        ).forEach(image => {

            if (
                image.dataset.avatarInitialised === 'true'
            ) {
                return;
            }

            image.dataset.avatarInitialised = 'true';

            function showImage() {

                image.classList.add('is-loaded');

            }

            function showInitials() {

                image.classList.remove('is-loaded');

                image.hidden = true;

            }

            image.addEventListener(
                'load',
                showImage,
                { once: true }
            );

            image.addEventListener(
                'error',
                showInitials,
                { once: true }
            );

            if (image.complete) {

                if (image.naturalWidth > 0) {

                    showImage();

                } else {

                    showInitials();

                }
            }

        });
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initialiseReviewAvatars,
            { once: true }
        );

    } else {

        initialiseReviewAvatars();

    }

})();

/* =========================================
   AUTHENTICATION INTERACTIONS
========================================= */

(function () {

    'use strict';

    function initialiseAuth() {

        const page = document.querySelector(
            '[data-auth-page]'
        );

        if (!page || page.dataset.initialised === '1') {
            return;
        }

        page.dataset.initialised = '1';


        // PASSWORD VISIBILITY

        page.querySelectorAll(
            '[data-auth-password-toggle]'
        ).forEach(function (button) {

            button.addEventListener(
                'click',
                function () {

                    const input = document.getElementById(
                        button.getAttribute('aria-controls')
                    );

                    if (!input) {
                        return;
                    }

                    const show =
                        input.type === 'password';

                    input.type = show
                        ? 'text'
                        : 'password';

                    button.textContent = show
                        ? 'Hide'
                        : 'Show';

                    button.setAttribute(
                        'aria-pressed',
                        String(show)
                    );

                    button.setAttribute(
                        'aria-label',
                        show
                            ? 'Hide password'
                            : 'Show password'
                    );
                }
            );
        });


        // PASSWORD CONFIRMATION

        page.querySelectorAll(
            '[data-auth-registration]'
        ).forEach(function (form) {

            const password = form.querySelector(
                '[name="password"]'
            );

            const confirmation = form.querySelector(
                '[name="password_confirmation"]'
            );

            if (!password || !confirmation) {
                return;
            }

            function validatePasswords() {

                const passwordBytes =
                    new TextEncoder()
                        .encode(password.value).length;

                password.setCustomValidity(
                    passwordBytes > 72
                        ? 'Password exceeds the allowed length.'
                        : ''
                );

                confirmation.setCustomValidity(
                    confirmation.value !== password.value
                        ? 'Passwords do not match.'
                        : ''
                );
            }

            password.addEventListener(
                'input',
                validatePasswords
            );

            confirmation.addEventListener(
                'input',
                validatePasswords
            );

            form.addEventListener(
                'submit',
                function (event) {

                    validatePasswords();

                    if (!form.reportValidity()) {

                        event.preventDefault();
                    }
                }
            );
        });
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initialiseAuth,
            { once: true }
        );

    } else {

        initialiseAuth();
    }

})();

/* ==================================================
   PHASE 5F.13 — INFORMATION & COMMUNITY
   PART A: SHARED FORM MANAGEMENT
================================================== */

(function () {

    'use strict';

    function initInformationForms() {

        const app = window.PetsAndLocks;

        if (!app || typeof app.request !== 'function') {
            return;
        }

        const allowedRoutes = new Set([
            'submit_review',
            'update_review',
            'delete_review',
            'join_community',
            'submit_contact'
        ]);

        const pendingForms = new WeakSet();
        const completedForms = new WeakSet();
        // ==========================================
        // IDENTIFY FORM ROUTE
        // ==========================================

        function getRoute(form) {

            try {

                const action = new URL(
                    form.action,
                    window.location.href
                );

                if (action.origin !== location.origin) {
                    return '';
                }

                return action.searchParams.get('page') || '';

            } catch (error) {

                return '';

            }

        }

        // ==========================================
        // FORM FEEDBACK
        // ==========================================

        function getFeedback(form) {

            let feedback = form.querySelector(
                '[data-information-feedback], ' +
                '[data-review-feedback], ' +
                '[data-community-feedback], [data-community-form-feedback], ' +
                '[data-contact-feedback], ' +
                '[data-form-feedback]'
            );

            if (!feedback) {

                feedback = document.createElement('div');

                feedback.className =
                    'information-form-feedback';

                feedback.dataset.informationFeedback = '';

                form.appendChild(feedback);

            }

            feedback.setAttribute('role', 'status');
            feedback.setAttribute('aria-live', 'polite');

            return feedback;

        }

        function showFeedback(form, message, type) {

            const feedback = getFeedback(form);

            feedback.hidden = false;

            feedback.classList.remove(
                'is-error',
                'is-success',
                'is-loading'
            );

            feedback.classList.add(
                'information-form-feedback',
                'is-' + type
            );

            feedback.textContent = message;

            feedback.setAttribute(
                'role',
                type === 'error' ? 'alert' : 'status'
            );

            return feedback;

        }

        // ==========================================
        // CHARACTER COUNTERS
        // ==========================================

        function updateCharacterCount(field) {

            const maximum = field.maxLength;

            if (maximum <= 0) {
                return;
            }

            const parent = field.parentElement;
            const form = field.closest('form');

            if (!parent) {
                return;
            }

            let counter = (form || parent).querySelector(
                '[data-character-count], ' +
                '[data-review-character-count], ' +
                '[data-community-character-count], ' +
                '[data-contact-character-count], ' +
                '.information-character-count'
            );

            if (!counter) {

                counter = document.createElement('small');

                counter.className =
                    'information-character-count';

                parent.appendChild(counter);

            }

            counter.textContent =
                Array.from(field.value).length + ' / ' + maximum;

            counter.classList.toggle(
                'is-limit',
                Array.from(field.value).length >= maximum
            );

        }

        // ==========================================
        // INPUT VALIDATION
        // ==========================================

        function validateForm(form) {

            const fields = Array.from(form.elements);

            for (const field of fields) {

                if (
                    field.disabled ||
                    !field.name ||
                    field.type === 'hidden' ||
                    field.type === 'submit'
                ) {
                    continue;
                }

                if (
                    field.required &&
                    (
                        field.tagName === 'TEXTAREA' ||
                        ['text', 'email', 'tel'].includes(
                            field.type
                        )
                    ) &&
                    !field.value.trim()
                ) {

                    field.focus();

                    showFeedback(
                        form,
                        'Please complete all required fields.',
                        'error'
                    );

                    return false;

                }

                if (
                    typeof field.value === 'string' &&
                    field.maxLength > 0 &&
                    field.value.length > field.maxLength
                ) {

                    field.focus();

                    showFeedback(
                        form,
                        'One or more fields exceed the allowed length.',
                        'error'
                    );

                    return false;

                }

            }

            if (!form.reportValidity()) {

                showFeedback(
                    form,
                    'Please check the highlighted fields.',
                    'error'
                );

                return false;

            }

            const route = getRoute(form);

            if (
                route === 'submit_review' ||
                route === 'update_review'
            ) {

                const rating = new FormData(form).get(
                    'rating'
                );

                if (!/^[1-5]$/.test(String(rating))) {

                    showFeedback(
                        form,
                        'Please select a rating from 1 to 5 stars.',
                        'error'
                    );

                    return false;

                }

            }

            return true;

        }

        // ==========================================
        // LOADING AND DUPLICATE PREVENTION
        // ==========================================

        function lockForm(form) {

            const controls = Array.from(
                form.querySelectorAll(
                    'input, select, textarea, button'
                )
            );

            const originalStates = controls.map(control => ({
                control,
                disabled: control.disabled
            }));

            controls.forEach(control => {

                if (control.type !== 'hidden') {
                    control.disabled = true;
                }

            });

            form.classList.add('is-submitting');

            form.setAttribute('aria-busy', 'true');

            return function unlock() {

                originalStates.forEach(item => {

                    item.control.disabled = item.disabled;

                });

                form.classList.remove('is-submitting');

                form.setAttribute('aria-busy', 'false');

            };

        }

        // ==========================================
        // AJAX FORM SUBMISSION
        // ==========================================

        async function submitForm(event) {

            const form = event.target;

            if (!(form instanceof HTMLFormElement)) {
                return;
            }

            const route = getRoute(form);

            if (
                form.method.toUpperCase() !== 'POST' ||
                !allowedRoutes.has(route)
            ) {
                return;
            }

            if (event.defaultPrevented) {
                return;
            }

            event.preventDefault();

            if (
                pendingForms.has(form) ||
                completedForms.has(form)
            ) {
                return;
            }

            if (!validateForm(form)) {
                return;
            }

            // Capture values before disabling controls.

            const data = new FormData(form);

            pendingForms.add(form);

            const unlock = lockForm(form);

            let successful = false;

            showFeedback(
                form,
                'Submitting your request. Please wait...',
                'loading'
            );

            try {

                const response = await app.request(route, {
                    method: 'POST',
                    data: data
                });

                if (!response || response.success !== true) {

                    throw new Error(
                        response?.message ||
                        'Unable to complete your request.'
                    );

                }

                successful = true;

                completedForms.add(form);

                const defaultMessages = {

                    submit_review:
                        'Your review has been submitted for moderation.',

                    update_review:
                        'Your review has been updated.',

                    delete_review:
                        'Your review has been deleted.',

                    join_community:
                        'Your community submission has been received.',

                    submit_contact:
                        'Your message has been received.'

                };

                const feedback = showFeedback(
                    form,
                    response.message ||
                    defaultMessages[route],
                    'success'
                );

                if (
                    [
                        'submit_review',
                        'update_review',
                        'delete_review'
                    ].includes(route)
                ) {

                    const refresh = document.createElement('a');

                    refresh.href = app.pageUrl('reviews') + '#my-reviews';

                    refresh.className =
                        'information-feedback-link';

                    refresh.textContent = 'Refresh my reviews';

                    feedback.appendChild(refresh);

                }

                if (route === 'submit_contact') {

                    const history = document.createElement('a');

                    history.href =
                        app.pageUrl('help_centre') +
                        '#help-history';

                    history.className =
                        'information-feedback-link';

                    history.textContent =
                        'Visit the Help Centre';

                    feedback.appendChild(history);

                }

            } catch (error) {
                const errors = error.data?.errors;
                if (errors && typeof errors === 'object') {
                    for (const [name, message] of Object.entries(errors)) {
                        const field = form.elements.namedItem(name);
                        if (!(field instanceof HTMLElement)) continue;
                        const target = Array.from(form.querySelectorAll('[data-contact-error], [data-review-error], [data-community-error]')).find(el => [el.dataset.contactError, el.dataset.reviewError, el.dataset.communityError].includes(name));
                        if (target) {
                            target.textContent = String(message);
                            target.hidden = false;
                            field.setAttribute('aria-invalid', 'true');
                            field.addEventListener('input', () => {
                                target.hidden = true;
                                field.removeAttribute('aria-invalid');
                            }, {once: true});
                        }
                    }
                }
                showFeedback(
                    form,
                    error.message ||
                    'Unable to confirm your submission. Check your history before trying again.',
                    'error'
                );

            } finally {

                pendingForms.delete(form);

                if (!successful) {

                    unlock();

                } else {

                    form.classList.remove('is-submitting');

                    form.classList.add('is-submitted');

                    form.setAttribute('aria-busy', 'false');

                }

            }

        }

        document.addEventListener(
            'submit',
            submitForm
        );

        document.querySelectorAll('form').forEach(form => {

            if (!allowedRoutes.has(getRoute(form))) {
                return;
            }

            form.querySelectorAll(
                'textarea[maxlength]'
            ).forEach(field => {

                updateCharacterCount(field);

                field.addEventListener('input', () => {

                    updateCharacterCount(field);

                });

            });

        });

    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initInformationForms
        );

    } else {

        initInformationForms();

    }

})();

/* ==================================================
   PART B — REVIEW INTERACTIONS (CORRECTED)
================================================== */

(function () {

    'use strict';

    function initReviews() {

        const root = document.querySelector(
            '[data-reviews-page]'
        );

        if (!root) return;

        const labels = {
            1: 'Very Poor',
            2: 'Poor',
            3: 'Average',
            4: 'Good',
            5: 'Excellent'
        };

        const forms = root.querySelectorAll(
            '[data-review-submit-form], ' +
            '[data-review-update-form]'
        );

        forms.forEach(form => {

            const type = form.querySelector(
                '[data-review-type]'
            );

            const submit = form.querySelector(
                '[data-review-submit]'
            );

            const stars = Array.from(
                form.querySelectorAll('[data-review-star]')
            );

            const ratingFeedback = form.querySelector(
                '[data-review-rating-feedback]'
            );

            const text = form.querySelector(
                '[data-review-text]'
            );

            // Conditional review fields

            function toggleFields(selector, active, requiredName) {

                const group = form.querySelector(selector);

                if (!group) return;

                group.hidden = !active;

                group.querySelectorAll('input').forEach(input => {

                    input.disabled = !active;

                    input.required =
                        active && input.name === requiredName;

                    if (!active) {
                        input.value = '';
                    }

                });

            }

            function updateType() {

                if (!type) return;

                toggleFields(
                    '[data-review-product-fields]',
                    type.value === 'product',
                    'product_id'
                );

                toggleFields(
                    '[data-review-service-fields]',
                    type.value === 'service',
                    'service_id'
                );

            }

            // Star ratings

            function renderRating(value) {

                stars.forEach(star => {

                    const label = star.closest(
                        '.reviews-rating-option'
                    );

                    label?.classList.toggle(
                        'is-active',
                        Number(star.value) <= value
                    );

                });

                if (ratingFeedback) {

                    ratingFeedback.textContent =
                        labels[value] ||
                        'Select a rating from 1 to 5.';

                }

            }

            function selectedRating() {

                return Number(
                    stars.find(star => star.checked)?.value || 0
                );

            }

            stars.forEach(star => {

                star.addEventListener('change', () => {

                    renderRating(selectedRating());

                    updateSubmit();

                });

                const label = star.closest(
                    '.reviews-rating-option'
                );

                label?.addEventListener('pointerenter', () => {

                    if (!star.disabled) {
                        renderRating(Number(star.value));
                    }

                });

                label?.addEventListener('pointerleave', () => {

                    renderRating(selectedRating());

                });

            });

            // Enable submission only when valid

            function updateSubmit() {

                if (!submit) return;

                if (
                    form.classList.contains('is-submitting') ||
                    form.classList.contains('is-submitted')
                ) {
                    return;
                }

                const length = text
                    ? text.value.trim().length
                    : 0;

                submit.disabled = !(
                    form.checkValidity() &&
                    selectedRating() >= 1 &&
                    selectedRating() <= 5 &&
                    length >= 10 &&
                    length <= 2000
                );

            }

            type?.addEventListener('change', () => {

                updateType();

                updateSubmit();

            });

            form.addEventListener('input', updateSubmit);

            form.addEventListener('change', updateSubmit);

            // Existing image preview markup

            const imageInput = form.querySelector(
                '[data-review-image-input]'
            );

            const preview = form.querySelector(
                '[data-review-image-preview]'
            );

            const previewImage = form.querySelector(
                '[data-review-preview-image]'
            );

            const removeImage = form.querySelector(
                '[data-review-remove-image]'
            );

            let objectUrl = null;

            function clearPreview() {

                if (objectUrl) {

                    URL.revokeObjectURL(objectUrl);

                    objectUrl = null;

                }

                previewImage?.removeAttribute('src');

                if (preview) preview.hidden = true;

            }

            imageInput?.addEventListener('change', () => {

                clearPreview();

                imageInput.setCustomValidity('');

                const file = imageInput.files?.[0];

                if (!file) {

                    updateSubmit();

                    return;

                }

                const allowed = [
                    'image/jpeg',
                    'image/png',
                    'image/webp'
                ];

                if (!allowed.includes(file.type)) {

                    imageInput.setCustomValidity(
                        'Please select a JPEG, PNG or WebP image.'
                    );

                    imageInput.reportValidity();

                    updateSubmit();

                    return;

                }

                if (preview && previewImage) {

                    objectUrl = URL.createObjectURL(file);

                    previewImage.src = objectUrl;

                    preview.hidden = false;

                }

                updateSubmit();

            });

            removeImage?.addEventListener('click', () => {

                if (!imageInput || imageInput.disabled) return;

                imageInput.value = '';

                imageInput.setCustomValidity('');

                clearPreview();

                updateSubmit();

            });

            window.addEventListener('pagehide', event => {

                if (!event.persisted) clearPreview();

            });

            updateType();

            renderRating(selectedRating());

            updateSubmit();

        });

        // ==========================================
        // DIALOG MANAGEMENT
        // ==========================================

        function openDialog(dialog) {

            if (
                !dialog ||
                dialog.open ||
                typeof dialog.showModal !== 'function'
            ) return;

            const previousFocus = document.activeElement;

            const previousOverflow =
                document.body.style.overflow;

            dialog.showModal();

            document.body.style.overflow = 'hidden';

            dialog.addEventListener('close', () => {

                document.body.style.overflow =
                    previousOverflow;

                previousFocus?.focus();

            }, { once: true });

        }

        root.querySelectorAll('dialog').forEach(dialog => {

            dialog.querySelectorAll(
                '[data-review-dialog-close]'
            ).forEach(button => {

                button.addEventListener('click', () => {

                    if (!dialog.querySelector('.is-submitting')) {

                        dialog.close();

                    }

                });

            });

            dialog.addEventListener('cancel', event => {

                if (dialog.querySelector('.is-submitting')) {

                    event.preventDefault();

                }

            });

            dialog.addEventListener('click', event => {

                if (
                    event.target === dialog &&
                    !dialog.querySelector('.is-submitting')
                ) {

                    const rect = dialog.getBoundingClientRect();

                    if (
                        event.clientX < rect.left ||
                        event.clientX > rect.right ||
                        event.clientY < rect.top ||
                        event.clientY > rect.bottom
                    ) {

                        dialog.close();

                    }

                }

            });

        });

        // ==========================================
        // EDIT REVIEW
        // ==========================================

        root.querySelectorAll(
            '[data-review-edit]'
        ).forEach(button => {

            button.addEventListener('click', () => {

                const id = button.dataset.reviewId;

                if (!/^[1-9]\d*$/.test(id || '')) return;

                const dialog = root.querySelector(
                    '[data-review-edit-dialog="' + id + '"]'
                );

                openDialog(dialog);

            });

        });

        // ==========================================
        // DELETE REVIEW
        // ==========================================

        const deleteDialog = root.querySelector(
            '[data-review-delete-dialog]'
        );

        const deleteForm = deleteDialog?.querySelector(
            '[data-review-delete-form]'
        );

        root.querySelectorAll(
            '[data-review-delete]'
        ).forEach(button => {

            button.addEventListener('click', () => {

                const id = button.dataset.reviewId;

                if (!/^[1-9]\d*$/.test(id || '')) return;

                if (!deleteForm) return;

                if (deleteForm.classList.contains('is-submitted')) {

                    window.location.reload();

                    return;

                }

                const input = deleteForm.querySelector(
                    '[data-delete-review-id]'
                );

                const submit = deleteForm.querySelector(
                    '[data-review-submit]'
                );

                const feedback = deleteForm.querySelector(
                    '[data-review-feedback]'
                );

                if (!input || !submit) return;

                input.value = id;

                submit.disabled = false;

                if (feedback) {

                    feedback.hidden = true;

                    feedback.textContent = '';

                }

                openDialog(deleteDialog);

            });

        });

        // ==========================================
        // REVIEW IMAGE LIGHTBOX
        // ==========================================

        const imageDialog = root.querySelector(
            '[data-review-image-dialog]'
        );

        const dialogImage = imageDialog?.querySelector(
            '[data-review-dialog-image]'
        );

        root.querySelectorAll(
            '[data-review-image]'
        ).forEach(button => {

            button.addEventListener('click', () => {

                if (!imageDialog || !dialogImage) return;

                try {

                    const source = new URL(
                        button.dataset.image,
                        location.href
                    );

                    if (
                        source.origin !== location.origin ||
                        !['http:', 'https:'].includes(source.protocol)
                    ) return;

                    dialogImage.src = source.href;

                    dialogImage.alt =
                        button.dataset.imageAlt ||
                        'Customer review photograph';

                    openDialog(imageDialog);

                } catch (error) {

                    return;

                }

            });

        });

        imageDialog?.addEventListener('close', () => {

            dialogImage?.removeAttribute('src');

        });

    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initReviews
        );

    } else {

        initReviews();

    }

})();

/* PART C — FAQ & HELP CENTRE LIVE SEARCH */
(() => {
    'use strict';
    function init() {
        const app = window.PetsAndLocks;
        const root = document.querySelector('[data-faq-page], [data-help-centre]');
        if (!app || !root) return;
        const help = root.hasAttribute('data-help-centre');
        const page = help ? 'help_centre' : 'faq';
        const q = selector => root.querySelector(selector);
        const form = q(help ? '[data-help-search-form]' : '[data-faq-filter-form]');
        const input = q(help ? '[data-help-search-input]' : '[data-faq-search-input]');
        const category = q(help ? '[data-help-category]' : '[data-faq-selected-category]');
        const featured = q('[data-faq-featured-filter]');
        const hero = q('[data-faq-hero-input]');
        const section = q(help ? '[data-help-search-results]' : '#faq-results');
        const results = q(help ? '[data-help-results-list]' : '[data-faq-results]');
        const summary = q(help ? '[data-help-results-summary]' : '[data-faq-results-count]');
        const feedback = q(help ? '[data-help-search-feedback]' : '[data-faq-search-feedback]');
        const tags = q('[data-faq-active-filters]');
        const clear = q('[data-faq-clear]');
        if (!form || !input || !results || !section) return;
        let controller, sequence = 0;
        const element = (tag, cls, value) => {
            const node = document.createElement(tag);
            if (cls) node.className = cls;
            if (value !== undefined) node.textContent = String(value);
            return node;
        };
        const filters = () => ({search: input.value.trim(), category: category?.value || '', featured: featured?.checked ? '1' : ''});
        const params = state => Object.fromEntries(Object.entries(state).filter(([,v]) => v));
        const href = state => app.pageUrl(page, params(state)) + (help ? '#help-search-results' : '#faq-results');
        function question(record) {
            const details = element('details', help ? 'help-question' : 'faq-item');
            const title = element('summary', help ? '' : 'faq-item__question');
            if (help) {
                const identity = element('div');
                identity.append(element('span','help-question__category',record.category || 'General'), element('strong','',record.question));
                title.append(identity, element('span','help-question__toggle'));
            } else {
                title.append(element('span','faq-item__question-text',record.question));
                const toggle = element('span','faq-item__toggle');
                toggle.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path class="faq-toggle-vertical" d="M12 5v14"/></svg>';
                title.append(toggle);
            }
            const answer = element('div',help ? 'help-question__answer' : 'faq-item__answer');
            const paragraph = element('p','',record.answer);
            paragraph.style.whiteSpace = 'pre-line';
            answer.append(paragraph); details.append(title,answer);
            return details;
        }
        function sync(state) {
            if (hero) hero.value = state.search;
            root.querySelectorAll('[data-faq-category]').forEach(link => {
                const active = link.dataset.faqCategory === state.category;
                link.classList.toggle('is-active',active);
                if (active) link.setAttribute('aria-current','true'); else link.removeAttribute('aria-current');
                link.href = href({...state,category:link.dataset.faqCategory});
            });
            if (clear) clear.hidden = !Object.values(state).some(Boolean);
            if (tags) {
                tags.replaceChildren();
                Object.entries(params(state)).forEach(([key,value]) => {
                    const link = element('a','faq-filter-tag', (key === 'featured' ? 'Featured' : value) + ' ×');
                    link.dataset.faqRemoveFilter = key; link.href = href({...state,[key]:''}); tags.append(link);
                });
                tags.hidden = !tags.childElementCount;
            }
        }
        function render(records,state,total) {
            results.replaceChildren();
            if (!records.length) {
                const empty = element('div',help ? 'help-empty-state' : 'faq-empty');
                empty.append(element('h3','','No matching questions'),element('p','','Try a different search or clear your filters.'));
                const reset = element('a','btn btn-outline','Clear search'); reset.href = href({}); reset.dataset.searchReset = ''; empty.append(reset); results.append(empty);
            } else if (help) records.forEach(record => results.append(question(record)));
            else {
                const groups = new Map();
                records.forEach(record => {const key = record.category || 'General'; if (!groups.has(key)) groups.set(key,[]); groups.get(key).push(record);});
                let index = 0;
                for (const [name,items] of groups) {
                    const group = element('section','faq-group'); group.dataset.faqGroup = '';
                    const heading = element('div','faq-group-heading'); const identity = element('div');
                    identity.append(element('span','faq-group-number',String(++index).padStart(2,'0')),element('h3','',name));
                    heading.append(identity,element('span','faq-group-count',`${items.length} question${items.length === 1 ? '' : 's'}`));
                    const list = element('div','faq-group-questions'); items.forEach(item => list.append(question(item))); group.append(heading,list); results.append(group);
                }
            }
            if (summary) summary.textContent = total > records.length ? `Showing ${records.length} of ${total} questions` : `${records.length} question${records.length === 1 ? '' : 's'} found`;
            sync(state);
        }
        async function search(scroll = false, historyMode = 'push') {
            const state = filters(); const id = ++sequence;
            controller?.abort(); controller = new AbortController();
            if (help && !Object.values(state).some(Boolean)) {
                section.hidden = true; results.replaceChildren(); results.setAttribute('aria-busy','false');
                if (feedback) feedback.hidden = true;
                if (historyMode !== 'none') history[historyMode + 'State'](null,'',app.pageUrl(page));
                return;
            }
            section.hidden = false; results.setAttribute('aria-busy','true');
            if (feedback) {feedback.hidden = false; feedback.classList.remove('is-error'); feedback.classList.add('is-loading'); feedback.textContent = 'Searching questions…';}
            if (scroll) app.scrollToElement(section);
            try {
                const response = await app.request(root.dataset.searchRoute || 'faq_search',{parameters:params(state),signal:controller.signal});
                if (id !== sequence) return;
                if (response.success !== true || !Array.isArray(response.faqs)) throw new Error(response.message || 'Search failed.');
                render(response.faqs,state,Number(response.total) || response.faqs.length);
                if (historyMode !== 'none') history[historyMode + 'State'](null,'',href(state));
                if (feedback) feedback.hidden = true;
            } catch (error) {
                if (id !== sequence || error.name === 'AbortError') return;
                if (feedback) {feedback.hidden = false; feedback.classList.add('is-error'); feedback.textContent = error.message || 'Search failed. Please try again.';}
                else app.toast(error.message || 'Search failed.','error');
            } finally {
                if (id === sequence) {results.setAttribute('aria-busy','false'); feedback?.classList.remove('is-loading');}
            }
        }
        let timer;
        const cancelTimer = () => clearTimeout(timer);
        const live = () => {cancelTimer(); controller?.abort(); ++sequence; timer = setTimeout(() => search(false,'replace'),350);};
        form.addEventListener('submit',event => {event.preventDefault(); cancelTimer(); search(true);});
        input.addEventListener('input',live);
        category?.addEventListener('change',() => {cancelTimer(); search();});
        featured?.addEventListener('change',() => {cancelTimer(); search();});
        q('[data-faq-hero-search]')?.addEventListener('submit',event => {event.preventDefault(); cancelTimer(); input.value = hero?.value || ''; search(true);});
        root.addEventListener('click',event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            const link = event.target.closest('[data-faq-category], [data-faq-remove-filter], [data-faq-clear], [data-faq-reset], [data-help-clear-search], [data-search-reset], .help-popular-searches a, .faq-hero-suggestions a');
            if (!link) return;
            event.preventDefault(); cancelTimer();
            if (link.hasAttribute('data-faq-category')) {if (category) category.value = link.dataset.faqCategory;}
            else if (link.dataset.faqRemoveFilter) {const key = link.dataset.faqRemoveFilter; if (key === 'search') input.value = ''; if (key === 'category' && category) category.value = ''; if (key === 'featured' && featured) featured.checked = false;}
            else if (link.matches('.help-popular-searches a, .faq-hero-suggestions a')) {const state = new URL(link.href).searchParams; input.value = state.get('search') || ''; if (category) category.value = state.get('category') || ''; if (featured) featured.checked = state.get('featured') === '1';}
            else {input.value = ''; if (category) category.value = ''; if (featured) featured.checked = false;}
            search(true);
        });
        window.addEventListener('popstate',() => {cancelTimer(); const state = new URLSearchParams(location.search); input.value = state.get('search') || ''; if (category) category.value = state.get('category') || ''; if (featured) featured.checked = state.get('featured') === '1'; search(false,'none');});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',init,{once:true}); else init();
})();

/* ==================================================
   PART D — INFORMATION SECTION NAVIGATION
================================================== */

(function () {

    'use strict';

    function initInformationNavigation() {

        const navigations = document.querySelectorAll(
            '.help-tabs, .about-tabs, [data-information-navigation]'
        );

        navigations.forEach(navigation => {

            const sections = [];

            navigation.querySelectorAll(
                'a[href^="#"]'
            ).forEach(link => {

                const id = link.getAttribute('href').slice(1);

                const section = document.getElementById(id);

                if (section) {

                    sections.push({
                        link,
                        section
                    });

                }

            });

            if (!sections.length) {
                return;
            }

            function activate(selected) {

                sections.forEach(item => {

                    const active = item === selected;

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

            sections.forEach(item => {

                item.link.addEventListener('click', () => {

                    activate(item);

                });

            });

            let scheduled = false;

            function updateNavigation() {

                scheduled = false;

                const offset = 180;

                let current = sections[0];

                sections.forEach(item => {

                    if (
                        item.section.getBoundingClientRect().top
                        <= offset
                    ) {

                        current = item;

                    }

                });

                activate(current);

            }

            window.addEventListener('scroll', () => {

                if (!scheduled) {

                    scheduled = true;

                    requestAnimationFrame(updateNavigation);

                }

            }, {
                passive: true
            });

            updateNavigation();

        });

    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initInformationNavigation
        );

    } else {

        initInformationNavigation();

    }

})();

/* ==================================================
   PART G — COMMUNITY AND GALLERY INTERACTIONS
================================================== */

(function () {

    'use strict';

    function initCommunity() {

        const root = document.querySelector(
            '[data-community-page]'
        );

        if (!root) return;

        /* ==========================================
           01. GALLERY LIGHTBOX
        ========================================== */

        const dialog = root.querySelector(
            '[data-gallery-dialog]'
        );

        const image = root.querySelector(
            '[data-gallery-dialog-image]'
        );

        const video = root.querySelector(
            '[data-gallery-dialog-video]'
        );

        const title = root.querySelector(
            '[data-gallery-dialog-title]'
        );

        const description = root.querySelector(
            '[data-gallery-dialog-description]'
        );

        const counter = root.querySelector(
            '[data-gallery-dialog-counter]'
        );

        const errorMessage = root.querySelector(
            '[data-gallery-dialog-error]'
        );

        const previous = root.querySelector(
            '[data-gallery-previous]'
        );

        const next = root.querySelector(
            '[data-gallery-next]'
        );

        const close = root.querySelector(
            '[data-gallery-dialog-close]'
        );

        let galleryItems = [];
        let currentIndex = 0;
        let previousFocus = null;
        let previousOverflow = '';

        function safeMediaUrl(value) {

            if (!value) return '';

            try {

                const source = new URL(
                    value,
                    window.location.href
                );

                if (
                    source.origin !== location.origin ||
                    !['http:', 'https:'].includes(source.protocol)
                ) {
                    return '';
                }

                return source.href;

            } catch (error) {

                return '';

            }

        }

        function clearMedia() {

            if (image) {

                image.hidden = true;
                image.removeAttribute('src');

            }

            if (video) {

                video.pause();
                video.hidden = true;
                video.removeAttribute('src');
                video.load();

            }

            if (errorMessage) {

                errorMessage.hidden = true;

            }

        }

        function showMediaError() {

            if (image) image.hidden = true;

            if (video) {

                video.pause();
                video.hidden = true;

            }

            if (errorMessage) {

                errorMessage.hidden = false;

            }

        }

        function renderGalleryItem() {

            const item = galleryItems[currentIndex];

            if (!item) return;

            clearMedia();

            const source = safeMediaUrl(
                item.dataset.gallerySource
            );

            const mediaType = item.dataset.galleryType;

            if (title) {

                title.textContent =
                    item.dataset.galleryTitle ||
                    'Community moment';

            }

            if (description) {

                description.textContent =
                    item.dataset.galleryDescription || '';

                description.hidden =
                    !description.textContent;

            }

            if (counter) {

                counter.textContent =
                    `${currentIndex + 1} / ${galleryItems.length}`;

            }

            if (previous) {

                previous.disabled = currentIndex === 0;

            }

            if (next) {

                next.disabled =
                    currentIndex === galleryItems.length - 1;

            }

            if (!source) {

                showMediaError();
                return;

            }

            if (mediaType === 'video' && video) {

                video.src = source;
                video.hidden = false;
                video.load();

            } else if (mediaType === 'image' && image) {

                image.alt =
                    item.dataset.galleryAlt ||
                    item.dataset.galleryTitle ||
                    'Community photograph';

                image.src = source;
                image.hidden = false;

            } else {

                showMediaError();

            }

        }

        function openGallery(button) {

            if (
                !dialog ||
                dialog.open ||
                typeof dialog.showModal !== 'function'
            ) return;

            const group = button.closest(
                '[data-gallery-group]'
            );

            if (!group) return;

            galleryItems = Array.from(
                group.querySelectorAll('[data-gallery-open]')
            );

            currentIndex = galleryItems.indexOf(button);

            if (currentIndex < 0) return;

            previousFocus = button;

            previousOverflow =
                document.body.style.overflow;

            dialog.showModal();

            document.body.style.overflow = 'hidden';

            renderGalleryItem();

            close?.focus();

        }

        function moveGallery(direction) {

            const newIndex = currentIndex + direction;

            if (
                newIndex < 0 ||
                newIndex >= galleryItems.length
            ) return;

            currentIndex = newIndex;

            renderGalleryItem();

        }

        root.addEventListener('click', event => {

            const button = event.target.closest(
                '[data-gallery-open]'
            );

            if (button) {
                event.preventDefault();
                openGallery(button);

            }

        });

        previous?.addEventListener('click', () => {

            moveGallery(-1);

        });

        next?.addEventListener('click', () => {

            moveGallery(1);

        });

        close?.addEventListener('click', () => {

            if (dialog?.open) dialog.close();

        });

        image?.addEventListener('error', () => {

            if (dialog?.open && !image.hidden) {

                showMediaError();

            }

        });

        video?.addEventListener('error', () => {

            if (dialog?.open && !video.hidden) {

                showMediaError();

            }

        });

        dialog?.addEventListener('keydown', event => {

            // Preserve native video keyboard controls.

            if (event.target.closest('video')) return;

            if (event.key === 'ArrowLeft') {

                event.preventDefault();
                moveGallery(-1);

            }

            if (event.key === 'ArrowRight') {

                event.preventDefault();
                moveGallery(1);

            }

        });

        dialog?.addEventListener('click', event => {

            if (event.target !== dialog) return;

            const rect = dialog.getBoundingClientRect();

            if (
                event.clientX < rect.left ||
                event.clientX > rect.right ||
                event.clientY < rect.top ||
                event.clientY > rect.bottom
            ) {

                dialog.close();

            }

        });

        dialog?.addEventListener('close', () => {

            clearMedia();

            document.body.style.overflow =
                previousOverflow;

            previousFocus?.focus();

            galleryItems = [];

        });

        /* ==========================================
           02. COMMUNITY SECTION NAVIGATION
        ========================================== */

        const navigation = root.querySelector(
            '[data-community-navigation]'
        );

        const navigationLinks = Array.from(
            navigation?.querySelectorAll('a[href^="#"]') || []
        );

        function activateSection(id) {

            navigationLinks.forEach(link => {

                const active =
                    link.getAttribute('href') === id;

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

                    link.removeAttribute('aria-current');

                }

            });

        }

        navigationLinks.forEach(link => {

            link.addEventListener('click', () => {

                activateSection(
                    link.getAttribute('href')
                );

            });

        });

        if (
            navigationLinks.length &&
            'IntersectionObserver' in window
        ) {

            const sections = navigationLinks
                .map(link => document.getElementById(
                    link.hash.substring(1)
                ))
                .filter(Boolean);

            const observer = new IntersectionObserver(
                entries => {

                    entries.forEach(entry => {

                        if (entry.isIntersecting) {

                            activateSection(
                                '#' + entry.target.id
                            );

                        }

                    });

                },
                {
                    rootMargin: '-20% 0px -60% 0px'
                }
            );

            sections.forEach(section => {

                observer.observe(section);

            });

        }

        /* ==========================================
           03. COMMUNITY APPLICATION FORM
        ========================================== */

        const form = root.querySelector(
            '[data-community-form]'
        );

        if (!form) return;

        const submissionType = form.querySelector(
            '[data-community-submission-type]'
        );

        const typeDescription = form.querySelector(
            '[data-community-type-description]'
        );

        const messageLabel = form.querySelector(
            '[data-community-message-label]'
        );

        const message = form.querySelector(
            '[data-community-message]'
        );

        const characterCount = form.querySelector(
            '[data-community-character-count]'
        );

        const submit = form.querySelector(
            '[data-community-submit]'
        );

        const phone = form.elements.namedItem('phone');

        const applicationTypes = {

            membership: {

                description:
                    'Connect with fellow pet lovers and become part of a community that celebrates responsible pet ownership.',

                label:
                    'Why would you like to join our community? *',

                placeholder:
                    'Tell us about yourself and your interest in our community...'

            },

            volunteering: {

                description:
                    'Support community activities, animal welfare initiatives and pet care awareness.',

                label:
                    'How would you like to volunteer? *',

                placeholder:
                    'Tell us about your skills, interests and availability...'

            },

            collaboration: {

                description:
                    'Share your creative ideas for working together and supporting our pet-loving community.',

                label:
                    'Tell us about your collaboration idea. *',

                placeholder:
                    'Describe your idea and how you would like us to collaborate...'

            },

            partnership: {

                description:
                    'Explore opportunities for organisations and businesses to work together.',

                label:
                    'Tell us about your proposed partnership. *',

                placeholder:
                    'Describe your organisation and the partnership you have in mind...'

            }

        };

        function updateApplicationType() {

            const selected =
                applicationTypes[submissionType?.value];

            if (!selected) return;

            if (typeDescription) {

                typeDescription.textContent =
                    selected.description;

            }

            if (messageLabel) {

                messageLabel.textContent =
                    selected.label;

            }

            if (message) {

                message.placeholder =
                    selected.placeholder;

            }

        }

        submissionType?.addEventListener(
            'change',
            updateApplicationType
        );

        /* ==========================================
           04. OPPORTUNITY CARD SELECTION
        ========================================== */

        root.querySelectorAll(
            '[data-community-select-type]'
        ).forEach(link => {

            link.addEventListener('click', event => {

                if (
                    event.ctrlKey ||
                    event.metaKey ||
                    event.shiftKey ||
                    event.altKey
                ) return;

                const type =
                    link.dataset.communitySelectType;

                if (
                    !applicationTypes[type] ||
                    !submissionType ||
                    submissionType.disabled ||
                    form.classList.contains('is-submitted') ||
                    form.classList.contains('is-submitting')
                ) return;

                event.preventDefault();

                submissionType.value = type;

                updateApplicationType();

                updateSubmit();

                const destination = root.querySelector(
                    '#join-community'
                );

                destination?.scrollIntoView({

                    behavior: window.matchMedia(
                        '(prefers-reduced-motion: reduce)'
                    ).matches ? 'auto' : 'smooth',

                    block: 'start'

                });

                submissionType.focus({
                    preventScroll: true
                });

                activateSection('#join-community');

            });

        });

        /* ==========================================
           05. CHARACTER COUNT AND VALIDATION
        ========================================== */

        function updateCharacterCount() {

            if (!message || !characterCount) return;

            const length = Array.from(
                message.value
            ).length;

            const maximum =
                message.maxLength > 0
                    ? message.maxLength
                    : 2000;

            characterCount.textContent =
                `${length} / ${maximum}`;

            characterCount.classList.toggle(
                'is-limit',
                length >= maximum
            );

        }

        function updateSubmit() {

            if (!submit) return;

            if (
                form.classList.contains('is-submitting') ||
                form.classList.contains('is-submitted')
            ) return;

            const messageLength = Array.from(
                message?.value.trim() || ''
            ).length;

            const name = form.elements.namedItem(
                'full_name'
            );

            const nameLength = Array.from(
                name?.value.trim() || ''
            ).length;

            submit.disabled = !(
                form.checkValidity() &&
                nameLength >= 2 &&
                nameLength <= 150 &&
                messageLength >= 10 &&
                messageLength <= 2000
            );

        }

        phone?.addEventListener('input', () => {

            phone.value = phone.value.replace(
                /[\s()-]/g,
                ''
            );

        });

        message?.addEventListener('input', () => {

            updateCharacterCount();

            updateSubmit();

        });

        form.addEventListener('input', updateSubmit);

        form.addEventListener('change', updateSubmit);

        form.addEventListener('reset', () => {

            requestAnimationFrame(() => {

                updateApplicationType();

                updateCharacterCount();

                updateSubmit();

            });

        });

        /* ==========================================
           06. INITIALISE
        ========================================== */

        updateApplicationType();

        updateCharacterCount();

        updateSubmit();

    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initCommunity
        );

    } else {

        initCommunity();

    }

})();

/* ==================================================
   PART H — CONTACT FORM INTERACTIONS
================================================== */

(function () {

    'use strict';

    function initContact() {

        const root = document.querySelector('[data-contact-page]');
        const app = window.PetsAndLocks;

        if (!root || typeof app?.request !== 'function') return;

        const form = root.querySelector('[data-contact-form]');

        if (!form) return;

        const submit = form.querySelector('[data-contact-submit]');
        const message = form.elements.namedItem('message');
        const name = form.elements.namedItem('full_name');
        const email = form.elements.namedItem('email');
        const phone = form.elements.namedItem('phone');
        const subject = form.elements.namedItem('subject');

        if (!submit || !message || !name || !email || !subject) return;

        function validateField(field) {

            if (!field) return true;
            field.setCustomValidity('');

            const value = field.value.trim();
            const length = Array.from(value).length;

            let error = '';

            switch (field.name) {

                case 'full_name':
                    if (length < 2 || length > 150) {
                        error = 'Enter a name between 2 and 150 characters.';
                    }
                    break;

                case 'email':
                    if (!value || !field.validity.valid) {
                        error = 'Enter a valid email address.';
                    }
                    break;

                case 'phone':
                    if (value && !/^\+?[0-9]{9,15}$/.test(value)) {
                        error = 'Enter a valid telephone number.';
                    }
                    break;

                case 'subject':
                    if (length < 3 || length > 200) {
                        error = 'Please select an enquiry subject.';
                    }
                    break;

                case 'message':
                    if (length < 10 || length > 3000) {
                        error = 'Enter a message between 10 and 3000 characters.';
                    }
                    break;

            }

            field.setCustomValidity(error);

            return !error;

        }

        function showFieldError(field) {

            if (!field) return;

            const error = form.querySelector(
                '[data-contact-error="' + field.name + '"]'
            );

            const valid = validateField(field);

            field.setAttribute('aria-invalid', String(!valid));

            if (error) {

                error.textContent = valid
                    ? ''
                    : field.validationMessage;

                error.hidden = valid;

            }

        }

        function updateSubmit() {

            if (
                form.classList.contains('is-submitting') ||
                form.classList.contains('is-submitted')
            ) return;

            const valid = [
                name, email, phone, subject, message
            ].map(validateField).every(Boolean);

            submit.disabled = !(valid && form.checkValidity());

        }

        [name, email, phone, subject, message]
            .filter(Boolean)
            .forEach(field => {

                field.addEventListener('blur', () => {
                    showFieldError(field);
                });

                field.addEventListener('input', () => {

                    if (field.name === 'phone') {

                        field.value = field.value.replace(
                            /[\s()-]/g, ''
                        );

                    }

                    if (field.getAttribute('aria-invalid') === 'true') {
                        showFieldError(field);
                    }

                    updateSubmit();

                });

                field.addEventListener('change', updateSubmit);

            });

        // Select enquiry subjects from support topic cards.

        root.querySelectorAll('[data-contact-topic]')
            .forEach(link => {

                link.addEventListener('click', event => {

                    if (
                        event.ctrlKey ||
                        event.metaKey ||
                        event.shiftKey ||
                        event.altKey ||
                        form.classList.contains('is-submitting') ||
                        form.classList.contains('is-submitted')
                    ) return;

                    const value = link.dataset.contactTopic;

                    const exists = Array.from(subject.options)
                        .some(option => option.value === value);

                    if (!exists) return;

                    event.preventDefault();

                    subject.value = value;

                    showFieldError(subject);
                    updateSubmit();

                    form.scrollIntoView({

                        behavior: matchMedia(
                            '(prefers-reduced-motion: reduce)'
                        ).matches ? 'auto' : 'smooth',

                        block: 'start'

                    });

                    subject.focus({ preventScroll: true });

                });

            });

        // Validate before the shared AJAX handler runs.

        form.addEventListener('submit', event => {

            const valid = [
                name, email, phone, subject, message
            ].map(validateField).every(Boolean);

            if (!valid || !form.checkValidity()) {

                event.preventDefault();

                [name, email, phone, subject, message]
                    .forEach(showFieldError);

                form.reportValidity();

            }

        });

        updateSubmit();

    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded', initContact
        );

    } else {

        initContact();

    }

})();


