import { icon } from './icons';
import { prefersReducedMotion } from './motion';
import { addCourse, resolvePlan, savePlan } from './plan-store';
import { closeDialog, openDialog, toast } from './ui';
import { escapeHtml, getPageData } from './utils';

const MAX_COMPARE = 3;
const FILTER_EASING = 'cubic-bezier(0.16, 1, 0.3, 1)';

function confirmButton(button) {
    if (!button || prefersReducedMotion()) {
        return;
    }

    button.classList.remove('is-confirmed');
    void button.offsetWidth;
    button.classList.add('is-confirmed');
    window.setTimeout(() => button.classList.remove('is-confirmed'), 720);
}

export function initRecommendations() {
    const data = getPageData();
    const list = document.querySelector('[data-recommendation-list]');

    if (!data || !list) {
        return;
    }

    const courses = data.recommendations ?? [];
    const courseMap = new Map(courses.map((course) => [course.code, course]));
    const rows = Array.from(list.querySelectorAll('[data-recommendation]'));
    const filters = Array.from(document.querySelectorAll('[data-rec-filter]'));
    const count = document.querySelector('[data-rec-count]');
    const reset = document.querySelector('[data-rec-reset]');
    const tray = document.querySelector('[data-compare-tray]');
    const compareList = document.querySelector('[data-compare-list]');
    const compareOpen = document.querySelector('[data-compare-open]');
    const compareClear = document.querySelector('[data-compare-clear]');
    const compareDialog = document.querySelector('[data-compare-dialog]');
    const compareTable = document.querySelector('[data-compare-table]');
    const compareAddAll = document.querySelector('[data-compare-add-all]');
    const courseDialog = document.querySelector('[data-course-dialog]');
    const courseDialogTitle = document.querySelector('[data-course-dialog-title]');
    const courseDialogSubtitle = document.querySelector('[data-course-dialog-subtitle]');
    const courseDialogBody = document.querySelector('[data-course-dialog-body]');
    const courseDialogAdd = document.querySelector('[data-course-dialog-add]');

    let plan = resolvePlan(data);
    let activeFilter = 'all';
    let activeDialogCourse = null;
    const compare = new Set();

    const isInPlan = (code) => plan.some((entry) => entry.code === code);

    const renderAddButton = (button, code, labels = { add: 'Add to study plan', added: 'In study plan' }) => {
        if (!button) {
            return;
        }

        const course = courseMap.get(code);
        const inPlan = isInPlan(code);

        button.classList.toggle('button-primary', !inPlan);
        button.classList.toggle('button-secondary', inPlan);
        button.innerHTML = `${icon(inPlan ? 'check' : 'plus', 16)} ${inPlan ? labels.added : labels.add}`;
        button.setAttribute(
            'aria-label',
            inPlan
                ? `${course?.name ?? code} is already in your study plan`
                : `Add ${course?.name ?? code} to your study plan`,
        );
    };

    const syncAddButtons = () => {
        document.querySelectorAll('[data-add-to-plan]').forEach((button) => {
            renderAddButton(button, button.dataset.addToPlan);
        });

        if (courseDialogAdd && activeDialogCourse) {
            renderAddButton(courseDialogAdd, activeDialogCourse, { add: 'Add to plan', added: 'In plan' });
        }
    };

    const handleAdd = (code) => {
        const course = courseMap.get(code);

        if (!course) {
            return;
        }

        if (isInPlan(code)) {
            toast({
                title: 'Already in your study plan',
                message: `${course.name} is already in the plan. Adjust the load from the study plan page.`,
                tone: 'info',
            });

            return;
        }

        const result = addCourse(plan, code);

        if (!result.added) {
            return;
        }

        plan = result.plan;
        const saved = savePlan(plan);

        syncAddButtons();
        confirmButton(document.querySelector(`[data-add-to-plan="${code}"]`));

        if (courseDialogAdd && activeDialogCourse === code) {
            confirmButton(courseDialogAdd);
        }

        toast({
            title: 'Added to your study plan',
            message: `${course.name} · ${course.sks} SKS. ${saved ? 'Stored in this browser only.' : 'Local storage is unavailable, so this change is page-only.'}`,
            tone: saved ? 'default' : 'error',
        });
    };

    document.querySelectorAll('[data-add-to-plan]').forEach((button) => {
        button.addEventListener('click', () => handleAdd(button.dataset.addToPlan));
    });

    const applyFilter = (filterKey) => {
        activeFilter = filterKey;
        filters.forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.recFilter === filterKey));
        });

        const visibleRows = [];

        rows.forEach((row) => {
            const categories = (row.dataset.categories ?? '').split(/\s+/).filter(Boolean);
            const matches = filterKey === 'all' || categories.includes(filterKey);
            row.hidden = !matches;

            if (matches) {
                visibleRows.push(row);
            }
        });

        if (!prefersReducedMotion()) {
            visibleRows.forEach((row, index) => {
                (row.getAnimations?.() ?? []).forEach((animation) => animation.cancel());
                row.animate(
                    [
                        { opacity: 0, transform: 'translate3d(0, 8px, 0)' },
                        { opacity: 1, transform: 'translate3d(0, 0, 0)' },
                    ],
                    {
                        duration: 300,
                        delay: Math.min(index, 6) * 45,
                        easing: FILTER_EASING,
                        fill: 'both',
                    },
                );
            });
        }

        if (count) {
            count.textContent = `Showing ${visibleRows.length} of ${rows.length} recommendations`;
        }
    };

    filters.forEach((button) => {
        button.addEventListener('click', () => applyFilter(button.dataset.recFilter));
    });

    reset?.addEventListener('click', () => applyFilter('all'));

    const updateCompareTray = () => {
        if (!tray) {
            return;
        }

        tray.hidden = compare.size === 0;

        if (compareList) {
            compareList.innerHTML = Array.from(compare)
                .map((code) => {
                    const course = courseMap.get(code);

                    return `
                        <span class="compare-chip">
                            ${escapeHtml(course?.code ?? code)}
                            <button type="button" data-compare-remove="${escapeHtml(code)}" aria-label="Remove ${escapeHtml(course?.name ?? code)} from comparison">
                                ${icon('close', 12)}
                            </button>
                        </span>
                    `;
                })
                .join('');
        }

        if (compareOpen) {
            compareOpen.disabled = compare.size < 2;
            compareOpen.textContent = compare.size < 2 ? 'Select one more' : 'Compare selected';
        }

        document.querySelectorAll('[data-compare-course]').forEach((button) => {
            const selected = compare.has(button.dataset.compareCourse);
            button.setAttribute('aria-pressed', String(selected));
            button.classList.toggle('button-primary', selected);
            button.classList.toggle('button-secondary', !selected);
            button.innerHTML = `${icon('columns', 16)} ${selected ? 'Selected' : 'Compare'}`;
        });
    };

    document.querySelectorAll('[data-compare-course]').forEach((button) => {
        button.addEventListener('click', () => {
            const code = button.dataset.compareCourse;

            if (compare.has(code)) {
                compare.delete(code);
            } else if (compare.size >= MAX_COMPARE) {
                toast({
                    title: 'Compare up to three courses',
                    message: 'Remove a course from the comparison tray before adding another.',
                    tone: 'error',
                });

                return;
            } else {
                compare.add(code);
            }

            updateCompareTray();
        });
    });

    tray?.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-compare-remove]');

        if (!removeButton) {
            return;
        }

        compare.delete(removeButton.dataset.compareRemove);
        updateCompareTray();
    });

    compareClear?.addEventListener('click', () => {
        compare.clear();
        updateCompareTray();
    });

    const renderCompareTable = () => {
        if (!compareTable) {
            return;
        }

        const selected = Array.from(compare)
            .map((code) => courseMap.get(code))
            .filter(Boolean);

        if (selected.length === 0) {
            compareTable.innerHTML = '';
            return;
        }

        const header = `
            <thead>
                <tr>
                    <th scope="col">Attribute</th>
                    ${selected
                        .map(
                            (course) => `
                                <th scope="col">
                                    <span class="compare-course-head">
                                        <strong>${escapeHtml(course.name)}</strong>
                                        <span>${escapeHtml(course.code)}</span>
                                    </span>
                                </th>
                            `,
                        )
                        .join('')}
                </tr>
            </thead>
        `;

        const rows = [
            ['SKS', (course) => `${course.sks} SKS`],
            ['Priority', (course) => course.priority],
            ['Profile match', (course) => `${course.match}%`],
            ['Category', (course) => course.category_label],
            ['Offered', (course) => course.offered],
            ['Format', (course) => course.format],
            ['Prerequisite', (course) => course.prerequisite_summary],
            ['Focus', (course) => course.focus],
        ];

        const body = rows
            .map(
                ([label, render]) => `
                    <tr>
                        <th scope="row">${escapeHtml(label)}</th>
                        ${selected.map((course) => `<td>${escapeHtml(render(course))}</td>`).join('')}
                    </tr>
                `,
            )
            .join('');

        compareTable.innerHTML = `${header}<tbody>${body}</tbody>`;
    };

    compareOpen?.addEventListener('click', () => {
        if (compare.size < 2) {
            return;
        }

        renderCompareTable();
        openDialog(compareDialog);
    });

    compareAddAll?.addEventListener('click', () => {
        let added = 0;

        compare.forEach((code) => {
            if (!isInPlan(code)) {
                const result = addCourse(plan, code);

                if (result.added) {
                    plan = result.plan;
                    added += 1;
                }
            }
        });

        if (added === 0) {
            toast({
                title: 'Already in your plan',
                message: 'Every compared course is already in the study plan.',
                tone: 'info',
            });
        } else {
            const saved = savePlan(plan);
            syncAddButtons();
            toast({
                title: 'Added to your study plan',
                message: `${added} course${added === 1 ? '' : 's'} added. ${saved ? 'Stored in this browser only.' : 'Local storage is unavailable, so this change is page-only.'}`,
                tone: saved ? 'default' : 'error',
            });
        }

        closeDialog(compareDialog);
    });

    const openCourseDialog = (code) => {
        const course = courseMap.get(code);

        if (!course || !courseDialog) {
            return;
        }

        activeDialogCourse = code;

        if (courseDialogTitle) {
            courseDialogTitle.textContent = course.name;
        }

        if (courseDialogSubtitle) {
            courseDialogSubtitle.textContent = `${course.code} · ${course.category_label} · ${course.sks} SKS`;
        }

        if (courseDialogBody) {
            courseDialogBody.innerHTML = `
                <div class="dialog-course-summary">
                    <div class="dialog-course-summary__meta">
                        <span class="tag tag-code">${escapeHtml(course.code)}</span>
                        <span class="tag">${escapeHtml(course.category_label)}</span>
                        <span class="priority priority-${escapeHtml(course.priority.toLowerCase())}">
                            <span class="priority__dot" aria-hidden="true"></span>
                            ${escapeHtml(course.priority)} priority
                        </span>
                        <span class="tag">${course.sks} SKS</span>
                    </div>
                    <p class="dialog-course-summary__description">${escapeHtml(course.description)}</p>
                    <div class="dialog-course-summary__grid">
                        <div class="detail-block">
                            <p class="detail-block__title">Focus</p>
                            <p class="detail-block__copy">${escapeHtml(course.focus)}</p>
                        </div>
                        <div class="detail-block">
                            <p class="detail-block__title">Career relevance</p>
                            <p class="detail-block__copy">${escapeHtml(course.career_relevance)}</p>
                        </div>
                        <div class="detail-block">
                            <p class="detail-block__title">Offered</p>
                            <p class="detail-block__copy">${escapeHtml(course.offered)} · ${escapeHtml(course.format)}</p>
                        </div>
                        <div class="detail-block">
                            <p class="detail-block__title">Prerequisite</p>
                            <p class="detail-block__copy">${escapeHtml(course.prerequisite_summary)}</p>
                        </div>
                        <div class="detail-block">
                            <p class="detail-block__title">Next courses</p>
                            <div class="detail-inline-list">
                                ${course.next_courses.length > 0
                                    ? course.next_courses.map((nextCourse) => `<span class="tag">${escapeHtml(nextCourse)}</span>`).join('')
                                    : '<span class="tag">No mapped next course</span>'}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        renderAddButton(courseDialogAdd, code, { add: 'Add to plan', added: 'In plan' });
        openDialog(courseDialog);
    };

    document.querySelectorAll('[data-course-details]').forEach((button) => {
        button.addEventListener('click', () => openCourseDialog(button.dataset.courseDetails));
    });

    courseDialogAdd?.addEventListener('click', () => {
        if (activeDialogCourse) {
            handleAdd(activeDialogCourse);
        }
    });

    courseDialog?.addEventListener('close', () => {
        activeDialogCourse = null;
    });

    syncAddButtons();
    updateCompareTray();
    applyFilter(activeFilter);
}
