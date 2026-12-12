import { gsap } from 'gsap';

const numberTweens = new WeakMap();
const numberValues = new WeakMap();
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

gsap.defaults({ ease: 'power3.out' });

export { gsap };

export function prefersReducedMotion() {
    return reducedMotion.matches;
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

    numberTweens.get(element)?.kill();

    if (!Number.isFinite(target)) {
        element.textContent = String(value);

        return;
    }

    const current = Number.parseFloat((element.textContent ?? '').replace(/,/g, ''));
    const from = numberValues.get(element) ?? (Number.isFinite(current) ? current : 0);
    numberValues.set(element, target);

    const apply = (next) => {
        element.textContent = format ? format(next) : formatNumber(next, decimals);
    };

    if (prefersReducedMotion() || duration <= 0) {
        apply(target);

        return;
    }

    const proxy = { value: from };
    const tween = gsap.to(proxy, {
        value: target,
        duration: duration / 1000,
        ease: 'power3.out',
        overwrite: true,
        onUpdate: () => apply(proxy.value),
        onComplete: () => {
            numberTweens.delete(element);
            apply(target);
        },
    });

    numberTweens.set(element, tween);
}

export function confirmButton(button) {
    if (!button || prefersReducedMotion()) {
        return;
    }

    gsap.killTweensOf(button);
    gsap.set(button, { transition: 'none' });

    gsap.timeline({
        onComplete: () => {
            gsap.set(button, { clearProps: 'transform,boxShadow,transition' });
        },
    })
        .fromTo(button, { scale: 0.97 }, { scale: 1, duration: 0.34, ease: 'back.out(2)' })
        .fromTo(
            button,
            { boxShadow: '0 0 0 0 rgb(53 106 195 / 0.34)' },
            { boxShadow: '0 0 0 7px rgb(53 106 195 / 0)', duration: 0.5, ease: 'power2.out' },
            0,
        );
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

function initPathwayPreview() {
    const preview = document.querySelector('.pathway-preview__inner');
    const active = preview?.querySelector('.pathway-step--active');

    if (!preview || !active) {
        return;
    }

    window.requestAnimationFrame(() => {
        if (preview.scrollWidth <= preview.clientWidth) {
            return;
        }

        const left = active.getBoundingClientRect().left
            - preview.getBoundingClientRect().left
            + preview.scrollLeft
            - ((preview.clientWidth - active.offsetWidth) / 2);

        preview.scrollLeft = Math.max(0, left);
    });
}

export function initMotion() {
    initScrollChrome();
    initPathwayPreview();
}
