import { icon } from './icons';
import { gsap, prefersReducedMotion } from './motion';

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

export function initNavigation() {
    const toggle = document.querySelector('[data-menu-toggle]');
    const navigation = document.querySelector('[data-mobile-nav]');
    const header = document.querySelector('[data-site-header]');

    if (!toggle || !navigation || !header) {
        return;
    }

    const links = Array.from(navigation.querySelectorAll('.mobile-nav__link'));
    const meta = navigation.querySelector('.mobile-nav__meta');
    const animated = [navigation, ...links, meta].filter(Boolean);

    let isOpen = false;
    let timeline = null;

    const stopMotion = () => {
        timeline?.kill();
        timeline = null;
        gsap.killTweensOf(animated);
    };

    const focusableElements = () => Array.from(navigation.querySelectorAll(FOCUSABLE)).filter((element) => !element.hidden);

    const finishClose = () => {
        navigation.hidden = true;
        navigation.classList.remove('is-closing');
        gsap.set(animated, { clearProps: 'opacity,visibility,transform' });
    };

    const close = (returnFocus = false, immediate = false) => {
        if (!isOpen) {
            return;
        }

        isOpen = false;
        stopMotion();
        navigation.classList.remove('is-open');
        document.body.classList.remove('nav-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open navigation menu');
        toggle.innerHTML = icon('menu', 18);

        if (immediate || prefersReducedMotion()) {
            finishClose();
        } else {
            navigation.classList.add('is-closing');
            timeline = gsap.to(navigation, {
                autoAlpha: 0,
                y: -6,
                scaleY: 0.99,
                duration: 0.17,
                ease: 'power2.in',
                onComplete: finishClose,
            });
        }

        if (returnFocus) {
            toggle.focus();
        }
    };

    const open = () => {
        if (isOpen) {
            return;
        }

        isOpen = true;
        stopMotion();
        navigation.hidden = false;
        navigation.classList.remove('is-closing');
        document.body.classList.add('nav-open');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Close navigation menu');
        toggle.innerHTML = icon('close', 18);

        if (prefersReducedMotion()) {
            gsap.set(animated, { clearProps: 'opacity,visibility,transform' });
        } else {
            timeline = gsap.timeline();

            timeline.fromTo(
                navigation,
                { autoAlpha: 0, y: -8, scaleY: 0.985 },
                {
                    autoAlpha: 1,
                    y: 0,
                    scaleY: 1,
                    duration: 0.26,
                    ease: 'power3.out',
                    clearProps: 'opacity,visibility,transform',
                },
            );

            timeline.fromTo(
                links,
                { autoAlpha: 0, y: -5 },
                {
                    autoAlpha: 1,
                    y: 0,
                    duration: 0.34,
                    stagger: 0.035,
                    ease: 'power3.out',
                    clearProps: 'opacity,visibility,transform',
                },
                0.04,
            );

            if (meta) {
                timeline.fromTo(
                    meta,
                    { autoAlpha: 0, y: 6 },
                    {
                        autoAlpha: 1,
                        y: 0,
                        duration: 0.36,
                        ease: 'power3.out',
                        clearProps: 'opacity,visibility,transform',
                    },
                    0.19,
                );
            }
        }

        navigation.classList.add('is-open');

        const firstLink = focusableElements()[0];

        if (firstLink) {
            window.requestAnimationFrame(() => firstLink.focus());
        }
    };

    toggle.addEventListener('click', () => {
        if (isOpen) {
            close(true);
        } else {
            open();
        }
    });

    navigation.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => close(false));
    });

    document.addEventListener('keydown', (event) => {
        if (!isOpen) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            close(true);

            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const elements = focusableElements();

        if (elements.length === 0) {
            return;
        }

        const first = elements[0];
        const last = elements[elements.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (isOpen && !header.contains(event.target)) {
            close(false);
        }
    });

    const desktopQuery = window.matchMedia('(min-width: 80rem)');

    const handleDesktopChange = (event) => {
        if (event.matches) {
            close(false, true);
        }
    };

    if (typeof desktopQuery.addEventListener === 'function') {
        desktopQuery.addEventListener('change', handleDesktopChange);
    } else {
        desktopQuery.addListener(handleDesktopChange);
    }
}
