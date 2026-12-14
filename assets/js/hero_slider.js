
/* =========================================================
   brandenpets
   SIGNATURE HOMEPAGE HERO SLIDER

   Autoplay | Transitions | Swipe | Navigation
   Pagination | Accessibility
========================================================= */

(() => {
    'use strict';


    /* =====================================================
       01. HERO SLIDER CLASS
    ===================================================== */

    class HeroSlider {

        constructor(element) {

            this.element = element;

            this.slides = Array.from(
                element.querySelectorAll('[data-hero-slide]')
            );

            this.dots = Array.from(
                element.querySelectorAll('[data-hero-dot]')
            );

            this.previousButton = element.querySelector(
                '[data-hero-prev]'
            );

            this.nextButton = element.querySelector(
                '[data-hero-next]'
            );

            this.pauseButton = element.querySelector(
                '[data-hero-pause]'
            );

            this.announcement = element.querySelector(
                '[data-hero-announcement]'
            );

            this.stage = element.querySelector(
                '.hero-stage'
            );

            this.totalSlides = this.slides.length;

            this.currentIndex = 0;

            this.interval = Math.max(
                3000,
                Math.min(
                    Number(element.dataset.interval) || 6500,
                    30000
                )
            );

            this.autoplay =
                element.dataset.autoplay === 'true';

            this.reducedMotion = window.matchMedia(
                '(prefers-reduced-motion: reduce)'
            );

            this.hoverDevice = window.matchMedia(
                '(hover: hover) and (pointer: fine)'
            );

            this.transitionDuration = 1100;

            this.timer = null;
            this.transitionTimer = null;

            this.remainingTime = this.interval;
            this.startedAt = null;

            this.isTransitioning = false;
            this.isVisible = true;

            this.pauseReasons = new Set();

            this.touchStartX = 0;
            this.touchStartY = 0;
            this.touchEndX = 0;
            this.touchEndY = 0;

            this.touchStarted = false;

            this.minimumSwipeDistance = 55;

            if (this.totalSlides === 0) return;

            this.initialise();
        }


        /* =================================================
           02. INITIALISATION
        ================================================= */

        initialise() {

            this.element.style.setProperty(
                '--hero-interval',
                `${this.interval}ms`
            );

            this.element.classList.add(
                'is-initialised'
            );

            this.slides.forEach((slide, index) => {

                const active = index === 0;

                slide.classList.toggle(
                    'is-active',
                    active
                );

                slide.classList.remove('is-leaving');

                slide.setAttribute(
                    'aria-hidden',
                    String(!active)
                );

                slide.inert = !active;

            });

            this.updatePagination();

            if (this.totalSlides <= 1) {

                this.element.classList.add(
                    'hero--single-slide'
                );

                return;
            }

            if (!this.autoplay) {
                this.pauseReasons.add('manual');
            }

            if (this.reducedMotion.matches) {
                this.pauseReasons.add('reduced-motion');
            }

            if (document.hidden) {
                this.pauseReasons.add('document-hidden');
            }

            this.bindEvents();

            this.observeVisibility();

            this.updatePauseButton();

            this.preloadAdjacentImages();

            this.syncPlayback();
        }


        /* =================================================
           03. EVENT LISTENERS
        ================================================= */

        bindEvents() {

            this.previousButton?.addEventListener(
                'click',
                () => this.previous(true)
            );

            this.nextButton?.addEventListener(
                'click',
                () => this.next(true)
            );

            this.pauseButton?.addEventListener(
                'click',
                () => this.togglePlayback()
            );

            this.dots.forEach(dot => {

                dot.addEventListener('click', () => {

                    const index = Number(
                        dot.dataset.heroDot
                    );

                    if (Number.isInteger(index)) {
                        this.goTo(index, true);
                    }

                });

            });


            /* Pause when the mouse enters the hero. */

            this.element.addEventListener(
                'mouseenter',
                () => {

                    if (this.hoverDevice.matches) {
                        this.pause('hover');
                    }

                }
            );

            this.element.addEventListener(
                'mouseleave',
                () => this.resume('hover')
            );


            /* Pause while keyboard users interact. */

            this.element.addEventListener(
                'focusin',
                () => this.pause('focus')
            );

            this.element.addEventListener(
                'focusout',
                event => {

                    if (
                        !this.element.contains(
                            event.relatedTarget
                        )
                    ) {
                        this.resume('focus');
                    }

                }
            );


            /* Pause when the browser tab is inactive. */

            document.addEventListener(
                'visibilitychange',
                () => {

                    if (document.hidden) {
                        this.pause('document-hidden');
                    } else {
                        this.resume('document-hidden');
                    }

                }
            );


            /* Keyboard navigation. */

            this.element.addEventListener(
                'keydown',
                event => this.handleKeyboard(event)
            );


            /* Mobile swipe gestures. */

            this.bindTouchEvents();


            /* Respect accessibility preferences. */

            this.reducedMotion.addEventListener(
                'change',
                event => {

                    if (event.matches) {
                        this.pause('reduced-motion');
                    } else {
                        this.resume('reduced-motion');
                    }

                }
            );


            /* Handle switching between input devices. */

            this.hoverDevice.addEventListener(
                'change',
                event => {

                    if (!event.matches) {
                        this.resume('hover');
                    }

                }
            );
        }


        /* =================================================
           04. AUTOMATIC SLIDE PLAYBACK
        ================================================= */

        canAutoplay() {

            return (
                this.totalSlides > 1 &&
                this.pauseReasons.size === 0 &&
                !document.hidden &&
                this.isVisible
            );
        }


        startTimer() {

            if (
                !this.canAutoplay() ||
                this.timer !== null
            ) {
                return;
            }

            this.startedAt = performance.now();

            this.timer = window.setTimeout(() => {

                this.timer = null;
                this.startedAt = null;

                this.remainingTime = this.interval;

                this.next(false);

            }, this.remainingTime);
        }


        stopTimer(preserveRemaining = true) {

            if (this.timer !== null) {

                window.clearTimeout(this.timer);

                this.timer = null;

                if (
                    preserveRemaining &&
                    this.startedAt !== null
                ) {

                    const elapsed =
                        performance.now() - this.startedAt;

                    this.remainingTime = Math.max(
                        0,
                        this.remainingTime - elapsed
                    );

                }
            }

            this.startedAt = null;

            if (!preserveRemaining) {
                this.remainingTime = this.interval;
            }
        }


        syncPlayback() {

            const paused = !this.canAutoplay();

            this.element.classList.toggle(
                'is-paused',
                paused
            );

            if (paused) {

                this.stopTimer(true);

            } else {

                this.startTimer();

            }
        }


        /* =================================================
           05. PAUSE AND RESUME
        ================================================= */

        pause(reason = 'manual') {

            this.pauseReasons.add(reason);

            this.syncPlayback();

            this.updatePauseButton();
        }


        resume(reason = 'manual') {

            this.pauseReasons.delete(reason);

            this.syncPlayback();

            this.updatePauseButton();
        }


        togglePlayback() {

            const manuallyPaused =
                this.pauseReasons.has('manual') ||
                this.pauseReasons.has('reduced-motion');

            if (manuallyPaused) {

                /*
                 * Explicit playback is permitted even
                 * when reduced motion is enabled.
                 * CSS still disables motion effects.
                 */

                this.pauseReasons.delete('manual');

                this.pauseReasons.delete(
                    'reduced-motion'
                );

                this.autoplay = true;

                this.syncPlayback();

            } else {

                this.pause('manual');

            }

            this.updatePauseButton();
        }


        /* =================================================
           06. PAUSE / PLAY BUTTON STATE
        ================================================= */

        updatePauseButton() {

            if (!this.pauseButton) return;

            const paused =
                this.pauseReasons.has('manual') ||
                this.pauseReasons.has('reduced-motion');

            const pauseIcon =
                this.pauseButton.querySelector(
                    '.hero-icon-pause'
                );

            const playIcon =
                this.pauseButton.querySelector(
                    '.hero-icon-play'
                );

            if (pauseIcon) {
                pauseIcon.hidden = paused;
            }

            if (playIcon) {
                playIcon.hidden = !paused;
            }

            this.pauseButton.setAttribute(
                'aria-label',
                paused
                    ? 'Resume slideshow'
                    : 'Pause slideshow'
            );

            this.pauseButton.setAttribute(
                'aria-pressed',
                String(paused)
            );

            this.pauseButton.classList.toggle(
                'is-paused',
                paused
            );
        }


        /* =================================================
           07. NEXT AND PREVIOUS SLIDES
        ================================================= */

        next(manual = false) {

            const nextIndex =
                (this.currentIndex + 1) %
                this.totalSlides;

            this.goTo(nextIndex, manual);
        }


        previous(manual = false) {

            const previousIndex =
                (
                    this.currentIndex -
                    1 +
                    this.totalSlides
                ) % this.totalSlides;

            this.goTo(previousIndex, manual);
        }


        /* =================================================
           08. SYNCHRONIZED SLIDE TRANSITIONS
        ================================================= */

        goTo(index, manual = false) {

            if (
                this.totalSlides <= 1 ||
                !Number.isInteger(index)
            ) {
                return;
            }

            index = (
                (index % this.totalSlides) +
                this.totalSlides
            ) % this.totalSlides;

            if (index === this.currentIndex) {

                if (manual) {
                    this.restartTimer();
                }

                return;
            }

            /*
             * Finish an existing transition before
             * beginning another one.
             */

            if (this.isTransitioning) {
                this.finishTransition();
            }

            this.stopTimer(false);

            const outgoing =
                this.slides[this.currentIndex];

            const incoming =
                this.slides[index];

            /*
             * Do not hide a slide while keyboard
             * focus remains inside it.
             */

            if (
                outgoing.contains(
                    document.activeElement
                )
            ) {

                const focusTarget =
                    this.dots[index] ||
                    this.nextButton ||
                    this.previousButton;

                focusTarget?.focus({
                    preventScroll: true
                });
            }

            this.isTransitioning = true;

            this.element.classList.add(
                'is-transitioning'
            );


            /* Prepare the outgoing slide. */

            outgoing.classList.add('is-leaving');

            outgoing.classList.remove('is-active');

            outgoing.setAttribute(
                'aria-hidden',
                'true'
            );

            outgoing.inert = true;


            /* Prepare the incoming slide. */

            incoming.classList.remove('is-leaving');

            incoming.setAttribute(
                'aria-hidden',
                'false'
            );

            incoming.inert = false;


            /*
             * Activating the entire article changes
             * its image, heading, description and
             * buttons as one synchronized unit.
             */

            incoming.classList.add('is-active');

            this.currentIndex = index;

            this.updatePagination();

            this.preloadAdjacentImages();

            if (manual) {
                this.announceSlide();
            }


            /* Complete the visual transition. */

            const duration =
                this.reducedMotion.matches
                    ? 0
                    : this.transitionDuration;

            if (duration === 0) {

                this.finishTransition();

            } else {

                this.transitionTimer =
                    window.setTimeout(
                        () => this.finishTransition(),
                        duration
                    );

            }

            this.syncPlayback();

            this.element.dispatchEvent(
                new CustomEvent(
                    'petsandlocks:hero-change',
                    {
                        bubbles: true,

                        detail: {
                            index: this.currentIndex,
                            total: this.totalSlides,
                            manual
                        }
                    }
                )
            );
        }


        /* =================================================
           09. TRANSITION CLEANUP
        ================================================= */

        finishTransition() {

            if (this.transitionTimer !== null) {

                window.clearTimeout(
                    this.transitionTimer
                );

                this.transitionTimer = null;
            }

            this.slides.forEach((slide, index) => {

                const active =
                    index === this.currentIndex;

                slide.classList.remove('is-leaving');

                slide.classList.toggle(
                    'is-active',
                    active
                );

                slide.setAttribute(
                    'aria-hidden',
                    String(!active)
                );

                slide.inert = !active;

            });

            this.isTransitioning = false;

            this.element.classList.remove(
                'is-transitioning'
            );
        }


        /* =================================================
           10. PAGINATION INDICATORS
        ================================================= */

        updatePagination() {

            this.dots.forEach((dot, index) => {

                const active =
                    index === this.currentIndex;

                dot.classList.toggle(
                    'is-active',
                    active
                );

                dot.setAttribute(
                    'aria-current',
                    String(active)
                );

            });
        }


        restartTimer() {

            this.stopTimer(false);

            /*
             * Restart the CSS pagination progress
             * animation for the current slide.
             */

            const activeDot =
                this.dots[this.currentIndex];

            if (activeDot) {

                activeDot.classList.remove(
                    'is-active'
                );

                void activeDot.offsetWidth;

                activeDot.classList.add(
                    'is-active'
                );
            }

            this.syncPlayback();
        }


        /* =================================================
           11. KEYBOARD NAVIGATION
        ================================================= */

        handleKeyboard(event) {

            if (
                event.altKey ||
                event.ctrlKey ||
                event.metaKey
            ) {
                return;
            }

            const target = event.target;

            if (
                target.matches(
                    'input, textarea, select, ' +
                    '[contenteditable="true"]'
                )
            ) {
                return;
            }

            switch (event.key) {

                case 'ArrowLeft':

                    event.preventDefault();

                    this.previous(true);

                    break;


                case 'ArrowRight':

                    event.preventDefault();

                    this.next(true);

                    break;


                case 'Home':

                    event.preventDefault();

                    this.goTo(0, true);

                    break;


                case 'End':

                    event.preventDefault();

                    this.goTo(
                        this.totalSlides - 1,
                        true
                    );

                    break;

            }
        }


        /* =================================================
           12. MOBILE SWIPE GESTURES
        ================================================= */

        bindTouchEvents() {

            if (!this.stage) return;

            this.stage.addEventListener(
                'touchstart',
                event => {

                    if (event.touches.length !== 1) {
                        return;
                    }

                    if (
                        event.target.closest(
                            'a, button, input, select, textarea'
                        )
                    ) {
                        return;
                    }

                    const touch = event.touches[0];

                    this.touchStartX = touch.clientX;
                    this.touchStartY = touch.clientY;

                    this.touchEndX = touch.clientX;
                    this.touchEndY = touch.clientY;

                    this.touchStarted = true;

                    this.pause('touch');

                },
                { passive: true }
            );


            this.stage.addEventListener(
                'touchmove',
                event => {

                    if (!this.touchStarted) return;

                    if (event.touches.length !== 1) {

                        this.touchStarted = false;

                        this.resume('touch');

                        return;
                    }

                    const touch = event.touches[0];

                    this.touchEndX = touch.clientX;
                    this.touchEndY = touch.clientY;

                },
                { passive: true }
            );


            this.stage.addEventListener(
                'touchend',
                event => {

                    if (!this.touchStarted) return;

                    const touch =
                        event.changedTouches[0];

                    if (touch) {

                        this.touchEndX = touch.clientX;
                        this.touchEndY = touch.clientY;

                    }

                    this.handleSwipe();

                    this.touchStarted = false;

                    this.resume('touch');

                },
                { passive: true }
            );


            this.stage.addEventListener(
                'touchcancel',
                () => {

                    this.touchStarted = false;

                    this.resume('touch');

                },
                { passive: true }
            );
        }


        handleSwipe() {

            const horizontalDistance =
                this.touchEndX - this.touchStartX;

            const verticalDistance =
                this.touchEndY - this.touchStartY;

            /*
             * Ignore ordinary vertical page scrolling.
             */

            if (
                Math.abs(horizontalDistance) <
                    this.minimumSwipeDistance ||

                Math.abs(horizontalDistance) <
                    Math.abs(verticalDistance) * 1.4
            ) {
                return;
            }

            if (horizontalDistance < 0) {

                this.next(true);

            } else {

                this.previous(true);

            }
        }


        /* =================================================
           13. VIEWPORT VISIBILITY
        ================================================= */

        observeVisibility() {

            if (!('IntersectionObserver' in window)) {
                return;
            }

            this.observer = new IntersectionObserver(

                entries => {

                    entries.forEach(entry => {

                        this.isVisible =
                            entry.isIntersecting &&
                            entry.intersectionRatio >= 0.25;

                        if (this.isVisible) {

                            this.resume('offscreen');

                        } else {

                            this.pause('offscreen');

                        }

                    });

                },

                {
                    threshold: [0, 0.25, 0.5]
                }

            );

            this.observer.observe(this.element);
        }


        /* =================================================
           14. IMAGE PRELOADING
        ================================================= */

        preloadAdjacentImages() {

            if (this.totalSlides <= 1) return;

            const nextIndex =
                (this.currentIndex + 1) %
                this.totalSlides;

            const previousIndex =
                (
                    this.currentIndex -
                    1 +
                    this.totalSlides
                ) % this.totalSlides;

            const indexes = new Set([
                nextIndex,
                previousIndex
            ]);

            indexes.forEach(index => {

                const image =
                    this.slides[index]?.querySelector(
                        '.hero-slide__image'
                    );

                if (!image) return;

                /*
                 * Request adjacent photographs before
                 * their slides become visible.
                 */

                image.loading = 'eager';

            });
        }


        /* =================================================
           15. ACCESSIBILITY ANNOUNCEMENTS
        ================================================= */

        announceSlide() {

            if (!this.announcement) return;

            const activeSlide =
                this.slides[this.currentIndex];

            const title =
                activeSlide.querySelector(
                    '.hero-slide__title'
                )?.textContent.trim() || '';

            this.announcement.textContent =
                `Slide ${this.currentIndex + 1} ` +
                `of ${this.totalSlides}. ${title}`;

        }

    }


    /* =====================================================
       16. APPLICATION INITIALISATION
    ===================================================== */

    function initialiseHeroSliders() {

        const elements = document.querySelectorAll(
            '[data-hero-slider]'
        );

        if (!elements.length) return;

        const instances = [];

        elements.forEach(element => {

            if (
                element.dataset.sliderInitialised === 'true'
            ) {
                return;
            }

            const slides = element.querySelectorAll(
                '[data-hero-slide]'
            );

            if (!slides.length) return;

            const slider = new HeroSlider(element);

            element.dataset.sliderInitialised = 'true';

            instances.push(slider);

        });

        if (instances.length) {

            document.documentElement.classList.add(
                'hero-slider-ready'
            );

            window.PetsAndLocksHeroSliders = instances;

        }
    }


    /* =====================================================
       17. DOCUMENT READY
    ===================================================== */

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initialiseHeroSliders,
            { once: true }
        );

    } else {

        initialiseHeroSliders();

    }

})();

/* =========================================================
   END OF HERO SLIDER JAVASCRIPT
========================================================= */
