import { prefersReducedMotion } from './motion';

export function initFilterBars() {
    document.querySelectorAll('.filter-bar').forEach((bar) => {
        const active = () => bar.querySelector('.filter-button[aria-pressed="true"]');
        const indicator = document.createElement('span');

        indicator.className = 'filter-bar__glide';
        indicator.setAttribute('aria-hidden', 'true');
        bar.classList.add('is-enhanced');
        bar.prepend(indicator);

        let frame = null;
        let revealActive = false;

        const position = () => {
            frame = null;

            const button = active();
            const shouldReveal = revealActive;

            revealActive = false;

            if (!button) {
                indicator.style.opacity = '0';

                return;
            }

            indicator.style.opacity = '1';
            indicator.style.setProperty('--glide-x', `${button.offsetLeft}px`);
            indicator.style.setProperty('--glide-width', `${button.offsetWidth}px`);

            if (!shouldReveal) {
                return;
            }

            const left = button.offsetLeft;
            const right = left + button.offsetWidth;
            const padding = 8;

            if (left < bar.scrollLeft + padding || right > bar.scrollLeft + bar.clientWidth - padding) {
                bar.scrollTo({
                    left: Math.max(0, left - ((bar.clientWidth - button.offsetWidth) / 2)),
                    behavior: prefersReducedMotion() ? 'auto' : 'smooth',
                });
            }
        };

        const requestMove = (reveal = false) => {
            revealActive = revealActive || reveal;

            if (frame === null) {
                frame = window.requestAnimationFrame(position);
            }
        };

        const observer = new MutationObserver(() => requestMove(true));

        bar.querySelectorAll('.filter-button').forEach((button) => {
            observer.observe(button, { attributes: true, attributeFilter: ['aria-pressed'] });
        });

        bar.addEventListener('click', (event) => {
            if (event.target.closest('.filter-button')) {
                requestMove(true);
            }
        });

        bar.addEventListener('scroll', () => requestMove(), { passive: true });
        window.addEventListener('resize', () => requestMove(), { passive: true });
        window.addEventListener('pageshow', () => requestMove());

        if (document.fonts?.ready) {
            document.fonts.ready.then(() => requestMove()).catch(() => {});
        }

        requestMove();
    });
}
