import { prefersReducedMotion } from './motion';
import { escapeHtml, getPageData } from './utils';

export function initPathways() {
    const data = getPageData();
    const canvas = document.querySelector('[data-pathway-canvas]');

    if (!data || !canvas) {
        return;
    }

    const nodeElements = Array.from(document.querySelectorAll('[data-pathway-node]'));
    const connectionElements = Array.from(document.querySelectorAll('[data-connection-from]'));
    const filterButtons = Array.from(document.querySelectorAll('[data-pathway-filter]'));
    const count = document.querySelector('[data-pathway-count]');
    const scroll = document.querySelector('[data-pathway-scroll]');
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
    let selectedId = data.pathways?.selected_course ?? nodeElements.find((node) => node.classList.contains('is-selected'))?.dataset.nodeId;

    const matchesFilter = (node) => {
        if (activeFilter === 'all') {
            return true;
        }

        return (node.dataset.categories ?? '').split(/\s+/).filter(Boolean).includes(activeFilter);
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

        connectionElements.forEach((connection) => {
            const isDimmed = dimmed.get(connection.dataset.connectionFrom) || dimmed.get(connection.dataset.connectionTo);
            const isActive = !isDimmed
                && (connection.dataset.connectionFrom === selectedId || connection.dataset.connectionTo === selectedId);

            connection.classList.toggle('is-dimmed', Boolean(isDimmed));
            connection.classList.toggle('is-active', isActive);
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
            detailCode.textContent = node.code;
        }

        if (detailTitle) {
            detailTitle.textContent = node.name;
        }

        if (detailDescription) {
            detailDescription.textContent = node.description;
        }

        if (detailSemester) {
            detailSemester.textContent = `Semester ${node.semester}`;
        }

        if (detailNext) {
            detailNext.innerHTML = node.next_courses.length > 0
                ? node.next_courses.map((course) => `<span class="tag">${escapeHtml(course)}</span>`).join('')
                : '<span class="tag">Final project or professional practice</span>';
        }

        if (detailLink) {
            const base = data.routes?.recommendations ?? '/recommendations';
            detailLink.href = recommendationCodes.has(node.code) ? `${base}#${encodeURIComponent(node.code)}` : base;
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

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            activeFilter = button.dataset.pathwayFilter;
            filterButtons.forEach((filterButton) => {
                filterButton.setAttribute('aria-pressed', String(filterButton === button));
            });
            applyState();
        });
    });

    applyState();
    updateDetail(selectedId);

    if (scroll) {
        const selectedElement = nodeElements.find((node) => node.dataset.nodeId === selectedId);

        if (selectedElement) {
            scroll.scrollLeft = Math.max(
                0,
                selectedElement.offsetLeft - ((scroll.clientWidth - selectedElement.offsetWidth) / 2),
            );
        }
    }
}
