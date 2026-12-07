import { icon } from './icons';
import { prefersReducedMotion } from './motion';
import { addCourse, resolvePlan, savePlan } from './plan-store';
import { closeDialog, openDialog, toast } from './ui';
import { escapeHtml, getPageData } from './utils';

const MAX_COMPARE = 3;
const VISIBLE_LIMIT = 8;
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
    const setupDialog = document.querySelector('[data-recommendations-setup-dialog]');

    if (setupDialog) {
        setupDialog.addEventListener('close', () => {
            document.querySelector('[data-recommendations-profile-link]')?.focus();
        });
        openDialog(setupDialog);

        return;
    }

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
    const empty = document.querySelector('[data-rec-empty]');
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
    const planRoute = data.routes?.studyPlanUpdate ?? '/study-plan';

    let plan = resolvePlan(data);
    let activeFilter = 'all';
    let activeDialogCourse = null;
    const compare = new Set();
    const closed = new Set();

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

    const handleAdd = async (code) => {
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

        const previousPlan = plan;
        const result = addCourse(plan, code);

        if (!result.added) {
            return;
        }

        plan = result.plan;

        try {
            await savePlan(plan, planRoute);
        } catch (error) {
            plan = previousPlan;

            toast({
                title: 'Could not save the study plan',
                message: error.message,
                tone: 'error',
            });

            return;
        }

        syncAddButtons();
        confirmButton(document.querySelector(`[data-add-to-plan="${code}"]`));

        if (courseDialogAdd && activeDialogCourse === code) {
            confirmButton(courseDialogAdd);
        }

        toast({
            title: 'Added to your study plan',
            message: `${course.name} was added to your study plan.`,
            tone: 'default',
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

        const matchingRows = rows.filter((row) => {
            if (closed.has(row.dataset.code)) {
                return false;
            }

            if (filterKey === 'all') {
                return true;
            }

            const categories = (row.dataset.categories ?? '').split(/\s+/).filter(Boolean);

            return categories.includes(filterKey);
        });
        const visibleRows = matchingRows.slice(0, VISIBLE_LIMIT);
        const visibleSet = new Set(visibleRows);

        rows.forEach((row) => {
            row.hidden = !visibleSet.has(row);
        });

        if (empty) {
            empty.hidden = matchingRows.length > 0;
        }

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
            count.textContent = `Showing ${visibleRows.length} of ${matchingRows.length} open recommendations`;
        }
    };

    filters.forEach((button) => {
        button.addEventListener('click', () => applyFilter(button.dataset.recFilter));
    });

    reset?.addEventListener('click', () => {
        closed.clear();
        applyFilter('all');
    });

    document.querySelectorAll('[data-mark-closed]').forEach((button) => {
        button.addEventListener('click', () => {
            const row = button.closest('[data-recommendation]');

            if (!row) {
                return;
            }

            const course = courseMap.get(row.dataset.code);
            closed.add(row.dataset.code);
            compare.delete(row.dataset.code);
            updateCompareTray();
            applyFilter(activeFilter);

            toast({
                title: 'Class marked as not open',
                message: `${course?.name ?? 'The course'} was skipped. The next recommendation is shown.`,
                tone: 'info',
            });
        });
    });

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
                            ${escapeHtml(course?.name ?? code)}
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
                                    </span>
                                </th>
                            `,
                        )
                        .join('')}
                </tr>
            </thead>
        `;

        const rows = [
            ['Semester', (course) => `Semester ${course.semester}`],
            ['Priority', (course) => course.priority],
            ['Curriculum fit', (course) => `${course.match}%`],
            ['Category', (course) => course.category_label],
            ['Focus', (course) => course.focus],
            ['Signal', (course) => course.signal],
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

    compareAddAll?.addEventListener('click', async () => {
        const previousPlan = plan;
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

            closeDialog(compareDialog);

            return;
        }

        try {
            await savePlan(plan, planRoute);
        } catch (error) {
            plan = previousPlan;

            toast({
                title: 'Could not save the study plan',
                message: error.message,
                tone: 'error',
            });

            return;
        }

        syncAddButtons();

        toast({
            title: 'Added to your study plan',
            message: `${added} course${added === 1 ? '' : 's'} added to your study plan.`,
            tone: 'default',
        });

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
            courseDialogSubtitle.textContent = `${course.category_label} · Semester ${course.semester}`;
        }

        if (courseDialogBody) {
            courseDialogBody.innerHTML = `
                <div class="dialog-course-summary">
                    <div class="dialog-course-summary__meta">
                        <span class="tag">${escapeHtml(course.category_label)}</span>
                        <span class="priority priority-${escapeHtml(course.priority.toLowerCase())}">
                            <span class="priority__dot" aria-hidden="true"></span>
                            ${escapeHtml(course.priority)} priority
                        </span>
                        <span class="tag">Semester ${course.semester}</span>
                    </div>
                    <p class="dialog-course-summary__description">${escapeHtml(course.description)}</p>
                    <div class="dialog-course-summary__grid">
                        <div class="detail-block">
                            <p class="detail-block__title">Focus</p>
                            <p class="detail-block__copy">${escapeHtml(course.focus)}</p>
                        </div>
                        <div class="detail-block">
                            <p class="detail-block__title">Curriculum fit</p>
                            <p class="detail-block__copy">${course.match}% based on your profile and curriculum position.</p>
                        </div>
                        <div class="detail-block">
                            <p class="detail-block__title">Interest relevance</p>
                            <p class="detail-block__copy">${escapeHtml(course.career_relevance)}</p>
                        </div>
                        <div class="detail-block">
                            <p class="detail-block__title">Signal</p>
                            <p class="detail-block__copy">${escapeHtml(course.signal)}</p>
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
