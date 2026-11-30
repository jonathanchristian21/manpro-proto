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

    const current = Number.parseFloat((element.textContent ?? '').replace(/,/g, ''));
    const from = numberValues.get(element) ?? (Number.isFinite(current) ? current : 0);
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

export function initMotion() {
    initScrollChrome();
}
