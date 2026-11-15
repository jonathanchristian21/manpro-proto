const REVEAL_SELECTORS = [
    '.section-intro',
    '.academic-overview__head',
    '.academic-metrics > .academic-metric',
    '.preview-list > .preview-course',
    '.recommendations-toolbar',
    '.recommendation-summary__grid > .summary-stat',
    '.recommendations-next',
    '.study-plan-summary__grid > .plan-summary-stat',
    '.plan-toolbar',
    '.plan-table-panel',
    '.plan-sidebar > .plan-side',
    '.pathway-explorer',
    '.pathway-lower > *',
    '.profile-aside > .profile-aside__panel',
    '.form-section',
    '.insight-section__intro',
    '.insight-section__visual',
    '.methodology__item',
    '.closing-cta__inner > *',
    '.site-footer__main > *',
];

const numberFrames = new WeakMap();
const numberValues = new WeakMap();

export function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function formatNumber(value, decimals) {
    return decimals > 0
        ? Number(value).toFixed(decimals)
        : String(Math.round(value));
}

export function animateNumber(element, value, { duration = 480, decimals = 0, format = null } = {}) {
    if (!element) {
        return;
    }

    const target = Number(value);

    if (!Number.isFinite(target)) {
        element.textContent = String(value);

        return;
    }

    const from = numberValues.get(element) ?? 0;
    numberValues.set(element, target);

    const apply = (current) => {
        element.textContent = format ? format(current) : formatNumber(current, decimals);
    };

    const previousFrame = numberFrames.get(element);

    if (previousFrame) {
        window.cancelAnimationFrame(previousFrame);
    }

    if (prefersReducedMotion() || duration <= 0) {
        apply(target);

        return;
    }

    const startedAt = performance.now();
    const easeOutCubic = (progress) => 1 - ((1 - progress) ** 3);

    const tick = (now) => {
        const progress = Math.min(1, (now - startedAt) / duration);
        apply(from + ((target - from) * easeOutCubic(progress)));

        if (progress < 1) {
            numberFrames.set(element, window.requestAnimationFrame(tick));
        } else {
            apply(target);
            numberFrames.delete(element);
        }
    };

    numberFrames.set(element, window.requestAnimationFrame(tick));
}

function initScrollChrome() {
    const header = document.querySelector('[data-site-header]');
    const progress = document.querySelector('[data-scroll-progress]');

    if (!header && !progress) {
        return;
    }

    let frame = null;

    const update = () => {
        frame = null;

        const scrollTop = window.scrollY || document.documentElement.scrollTop || 0;
        const scrollable = document.documentElement.scrollHeight - window.innerHeight;
        const ratio = scrollable > 0 ? Math.min(1, Math.max(0, scrollTop / scrollable)) : 0;

        header?.classList.toggle('is-scrolled', scrollTop > 8);
        progress?.style.setProperty('--scroll-progress', ratio.toFixed(4));
    };

    const requestUpdate = () => {
        if (frame !== null) {
            return;
        }

        frame = window.requestAnimationFrame(update);
    };

    window.addEventListener('scroll', requestUpdate, { passive: true });
    window.addEventListener('resize', requestUpdate, { passive: true });
    window.addEventListener('pageshow', requestUpdate);

    update();
}

function initReveal() {
    if (prefersReducedMotion() || typeof window.IntersectionObserver !== 'function') {
        return;
    }

    const groups = new Map();

    REVEAL_SELECTORS.forEach((selector) => {
        document.querySelectorAll(selector).forEach((element) => {
            if (element.closest('dialog, .print-only')) {
                return;
            }

            const parent = element.parentElement;

            if (!parent) {
                return;
            }

            if (!groups.has(parent)) {
                groups.set(parent, []);
            }

            groups.get(parent).push(element);
        });
    });

    if (groups.size === 0) {
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        },
        { rootMargin: '0px 0px -6% 0px', threshold: 0.08 },
    );

    groups.forEach((elements) => {
        elements.forEach((element, index) => {
            element.setAttribute('data-reveal', '');
            element.style.setProperty('--reveal-delay', `${Math.min(index, 5) * 60}ms`);
            observer.observe(element);
        });
    });
}

export function initMotion() {
    initScrollChrome();
    initReveal();
}
