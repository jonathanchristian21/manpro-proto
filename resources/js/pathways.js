import { prefersReducedMotion } from './motion';
import { escapeHtml, getPageData } from './utils';

export function initPathways() {
    const data = getPageData();
    const canvas = document.querySelector('[data-pathway-canvas]');

    if (!data || !canvas) {
        return;
    }

    const nodeElements = Array.from(document.querySelectorAll('[data-pathway-node]'));
    const filterButtons = Array.from(document.querySelectorAll('[data-pathway-filter]'));
    const count = document.querySelector('[data-pathway-count]');
    const scroll = document.querySelector('[data-pathway-scroll]');
    const scrollFrame = document.querySelector('[data-pathway-scroll-frame]');
    const scrollHint = document.querySelector('[data-pathway-scroll-hint]');
    const detail = document.querySelector('[data-pathway-detail]');
    const detailCode = document.querySelector('[data-detail-code]');
    const detailTitle = document.querySelector('[data-detail-title]');
    const detailDescription = document.querySelector('[data-detail-description]');
    const detailSemester = document.querySelector('[data-detail-semester]');
    const detailNext = document.querySelector('[data-detail-next]');
    const detailLink = document.querySelector('[data-detail-link]');
    const nodes = data.pathways?.nodes ?? [];
    const nodeMap = new Map(nodes.map((node) => [node.id, node]));
    const recommendationCodes = new Set(data.recommendationCodes ?? []);

    let activeFilter = 'all';
    let selectedId = null;

    const matchesFilter = (node) => {
        if (activeFilter === 'all') {
            return true;
        }

        return (node.dataset.categories ?? '').split(/\s+/).filter(Boolean).includes(activeFilter);
    };

    const syncScrollHint = () => {
        if (!scroll || !scrollFrame) {
            return;
        }

        const remaining = scroll.scrollWidth - scroll.clientWidth - scroll.scrollLeft;
        scrollFrame.classList.toggle('can-scroll-right', remaining > 2);

        if (scrollHint) {
            scrollHint.hidden = remaining <= 2;
        }
    };

    const applyState = () => {
        const dimmed = new Map();

        nodeElements.forEach((node) => {
            const isMatch = matchesFilter(node);
            const isSelected = node.dataset.nodeId === selectedId;

            dimmed.set(node.dataset.nodeId, !isMatch);
            node.classList.toggle('is-dimmed', !isMatch);
            node.classList.toggle('is-selected', isSelected);
            node.setAttribute('aria-pressed', String(isSelected));
        });

        if (count) {
            const visible = nodeElements.filter((node) => !dimmed.get(node.dataset.nodeId)).length;
            count.textContent = activeFilter === 'all'
                ? `Showing all ${visible} courses`
                : `Showing ${visible} of ${nodeElements.length} courses`;
        }
    };

    const updateDetail = (id, animate = false) => {
        const node = nodeMap.get(id);

        if (!node || !detail) {
            return;
        }

        if (detailCode) {
            detailCode.textContent = '';
        }

        if (detailTitle) {
            detailTitle.textContent = node.name;
        }

        if (detailDescription) {
            detailDescription.textContent = node.description;
        }

        if (detailSemester) {
            detailSemester.textContent = `Semester ${node.semester}`;
            detailSemester.hidden = false;
        }

        if (detailNext) {
            detailNext.innerHTML = `<span class="tag">${escapeHtml(node.category_label)}</span>`;
        }

        if (detailLink) {
            const base = data.routes?.recommendations ?? '/recommendations';
            detailLink.href = recommendationCodes.has(node.code) ? `${base}#${encodeURIComponent(node.code)}` : base;
            detailLink.removeAttribute('aria-disabled');
            detailLink.removeAttribute('tabindex');
        }

        if (animate && !prefersReducedMotion()) {
            detail.animate(
                [
                    { opacity: 0.35, transform: 'translate3d(0, 6px, 0)' },
                    { opacity: 1, transform: 'translate3d(0, 0, 0)' },
                ],
                { duration: 280, easing: 'cubic-bezier(0.16, 1, 0.3, 1)' },
            );
        }
    };

    const resetSelection = () => {
        selectedId = null;
        applyState();

        if (detailCode) {
            detailCode.textContent = '';
        }

        if (detailTitle) {
            detailTitle.textContent = 'Select a course';
        }

        if (detailDescription) {
            detailDescription.textContent = 'Click a course in the map to see its curriculum context.';
        }

        if (detailSemester) {
            detailSemester.textContent = '';
            detailSemester.hidden = true;
        }

        if (detailNext) {
            detailNext.innerHTML = '<span class="tag">Select a course to see its category.</span>';
        }

        if (detailLink) {
            detailLink.href = data.routes?.recommendations ?? '/recommendations';
            detailLink.setAttribute('aria-disabled', 'true');
            detailLink.setAttribute('tabindex', '-1');
        }
    };

    const revealNode = (node) => {
        if (!scroll) {
            return;
        }

        const left = node.offsetLeft;
        const right = left + node.offsetWidth;
        const isOutside = left < scroll.scrollLeft + 8 || right > scroll.scrollLeft + scroll.clientWidth - 8;

        if (!isOutside) {
            return;
        }

        scroll.scrollTo({
            left: Math.max(0, left + (node.offsetWidth / 2) - (scroll.clientWidth / 2)),
            behavior: prefersReducedMotion() ? 'auto' : 'smooth',
        });
    };

    nodeElements.forEach((node) => {
        node.addEventListener('click', () => {
            selectedId = node.dataset.nodeId;
            applyState();
            updateDetail(selectedId, true);
            revealNode(node);
        });
    });

    canvas.addEventListener('click', (event) => {
        if (event.target.closest('[data-pathway-node]')) {
            return;
        }

        resetSelection();
    });

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activeFilter = button.dataset.pathwayFilter;
            filterButtons.forEach((filterButton) => {
                filterButton.setAttribute('aria-pressed', String(filterButton === button));
            });
            applyState();
        });
    });

    scroll?.addEventListener('scroll', syncScrollHint, { passive: true });
    window.addEventListener('resize', syncScrollHint);

    applyState();
    syncScrollHint();
}
