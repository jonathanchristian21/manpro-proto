import { icon } from './icons';
import { prefersReducedMotion } from './motion';

const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
const CLOSE_DURATION = 180;

export function initNavigation() {
    const toggle = document.querySelector('[data-menu-toggle]');
    const navigation = document.querySelector('[data-mobile-nav]');
    const header = document.querySelector('[data-site-header]');

    if (!toggle || !navigation || !header) {
        return;
    }

    let isOpen = false;
    let closeTimer = null;

    const focusableElements = () => Array.from(navigation.querySelectorAll(FOCUSABLE)).filter((element) => !element.hidden);

    const finishClose = () => {
        closeTimer = null;
        navigation.hidden = true;
        navigation.classList.remove('is-closing');
    };

    const close = (returnFocus = false, immediate = false) => {
        if (!isOpen) {
            return;
        }

        isOpen = false;
        window.clearTimeout(closeTimer);
        navigation.classList.remove('is-open');
        document.body.classList.remove('nav-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open navigation menu');
        toggle.innerHTML = icon('menu', 18);

        if (immediate || prefersReducedMotion()) {
            finishClose();
        } else {
            navigation.classList.add('is-closing');
            closeTimer = window.setTimeout(finishClose, CLOSE_DURATION);
        }

        if (returnFocus) {
            toggle.focus();
        }
    };

    const open = () => {
        if (isOpen) {
            return;
        }

        window.clearTimeout(closeTimer);
        closeTimer = null;
        isOpen = true;
        navigation.hidden = false;
        navigation.classList.remove('is-closing');
        document.body.classList.add('nav-open');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Close navigation menu');
        toggle.innerHTML = icon('close', 18);

        // Force a style calculation so the entrance transition can play.
        void navigation.offsetWidth;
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
