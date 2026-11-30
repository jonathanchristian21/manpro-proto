import { icon } from './icons';
import { animateNumber, prefersReducedMotion } from './motion';
import {
    addCourse,
    initialEntries,
    removeCourse,
    resolvePlan,
    savePlan,
    updateCourseStatus,
} from './plan-store';
import { closeDialog, openDialog, toast } from './ui';
import { csvCell, downloadFile, escapeHtml, getPageData, padNumber } from './utils';

export function initStudyPlan() {
    const data = getPageData();
    const body = document.querySelector('[data-plan-body]');

    if (!data || !body) {
        return;
    }

    const courseMap = new Map();

    (data.initialPlan ?? []).forEach((course) => {
        courseMap.set(course.code, course);
    });

    (data.recommendations ?? []).forEach((course) => {
        courseMap.set(course.code, course);
    });

    const recommendations = data.recommendations ?? [];
    const statuses = data.studyPlan?.statuses ?? ['Planned', 'Priority', 'Backup'];
    const maxCourses = Number(data.studyPlan?.max_courses ?? 8);
    const planRoute = data.routes?.studyPlanUpdate ?? '/study-plan';
    let startingPlan = initialEntries(data.initialPlan);
    const resetDialog = document.querySelector('[data-reset-plan-dialog]');
    const resetButton = document.querySelector('[data-plan-reset]');
    const resetConfirm = document.querySelector('[data-reset-plan-confirm]');
    const saveButton = document.querySelector('[data-plan-save]');
    const printButton = document.querySelector('[data-plan-print]');
    const exportButton = document.querySelector('[data-plan-export]');
    const picker = document.querySelector('[data-course-picker]');
    const pickerCount = document.querySelector('[data-picker-count]');
    const emptyState = document.querySelector('[data-plan-empty]');
    const planState = document.querySelector('[data-plan-state]');
    const planCount = document.querySelector('[data-plan-count]');
    const planNote = document.querySelector('[data-plan-note]');
    const planTotal = document.querySelector('[data-plan-total]');
    const summaryCourses = document.querySelector('[data-summary-courses]');
    const summaryPriority = document.querySelector('[data-summary-priority]');
    const summaryRemaining = document.querySelector('[data-summary-remaining]');
    const summaryMandatory = document.querySelector('[data-summary-mandatory]');
    const sideCourses = document.querySelector('[data-side-courses]');
    const courseMeter = document.querySelector('[data-course-meter]');
    const courseFill = document.querySelector('[data-course-fill]');
    const statusBar = document.querySelector('[data-status-bar]');
    const statusCount = document.querySelector('[data-status-count]');
    const priorityCount = document.querySelector('[data-priority-count]');
    const dock = document.querySelector('[data-plan-dock]');
    const dockNote = document.querySelector('[data-plan-dock-note]');
    const dockSave = document.querySelector('[data-plan-dock-save]');
    const dockReset = document.querySelector('[data-plan-dock-reset]');

    let plan = resolvePlan(data);
    let dirty = false;
    let saving = false;
    let saveFeedbackTimer = null;

    const entriesWithCourses = () => plan
        .map((entry) => ({ ...entry, course: courseMap.get(entry.code) }))
        .filter((entry) => Boolean(entry.course));

    const statusOptions = (selected) => statuses
        .map((status) => `<option value="${escapeHtml(status)}" ${status === selected ? 'selected' : ''}>${escapeHtml(status)}</option>`)
        .join('');

    const renderRows = (highlightCode = null) => {
        const entries = entriesWithCourses();

        body.innerHTML = entries
            .map(
                (entry, index) => `
                    <tr data-plan-row data-code="${escapeHtml(entry.code)}"${entry.code === highlightCode ? ' class="is-new"' : ''}>
                        <td class="plan-table__course" data-label="Course">
                            <div class="plan-course-cell">
                                <span class="plan-course-cell__index" aria-hidden="true">${padNumber(index + 1)}</span>
                                <div>
                                    <span class="plan-course-cell__name">${escapeHtml(entry.course.name)}</span>
                                    <span class="plan-course-cell__focus">${escapeHtml(entry.course.focus)}</span>
                                </div>
                            </div>
                        </td>
                        <td data-label="Code"><span class="plan-code">${escapeHtml(entry.code)}</span></td>
                        <td data-label="Semester"><span class="plan-sks">${entry.course.semester ? `Semester ${entry.course.semester}` : '—'}</span></td>
                        <td data-label="Status">
                            <select class="form-select status-select" aria-label="Status for ${escapeHtml(entry.course.name)}" data-plan-status>
                                ${statusOptions(entry.status)}
                            </select>
                        </td>
                        <td class="plan-table__actions" data-label="Actions">
                            <div class="plan-row-actions">
                                <button type="button" class="plan-remove" data-plan-remove aria-label="Remove ${escapeHtml(entry.course.name)} from the plan">
                                    ${icon('trash', 14)}
                                </button>
                            </div>
                        </td>
                    </tr>
                `,
            )
            .join('');

        emptyState?.classList.toggle('is-visible', entries.length === 0);
    };

    const renderPicker = (highlightCode = null) => {
        if (!picker) {
            return;
        }

        const available = recommendations.filter((course) => !plan.some((entry) => entry.code === course.code));

        picker.innerHTML = available.length > 0
            ? available
                .map(
                    (course) => `
                        <div class="course-picker__item${course.code === highlightCode ? ' is-new' : ''}" data-picker-item data-code="${escapeHtml(course.code)}">
                            <div class="course-picker__main">
                                <p class="course-picker__name">${escapeHtml(course.name)}</p>
                                <p class="course-picker__meta">${escapeHtml(course.code)} · ${escapeHtml(course.focus)}</p>
                            </div>
                            <button type="button" class="button button-secondary button-xs" data-picker-add="${escapeHtml(course.code)}">
                                ${icon('plus', 16)}
                                Add
                            </button>
                        </div>
                    `,
                )
                .join('')
            : '<p class="course-picker__empty">All recommended courses are already in the plan.</p>';

        if (pickerCount) {
            pickerCount.textContent = available.length;
        }
    };

    const updateDerived = () => {
        const entries = entriesWithCourses();
        const total = entries.length;
        const remaining = Math.max(0, maxCourses - total);
        const progress = maxCourses > 0 ? Math.min(100, Math.round((total / maxCourses) * 1000) / 10) : 0;
        const priorityCounts = Object.fromEntries(
            statuses.map((status) => [status, entries.filter((entry) => entry.status === status).length]),
        );

        animateNumber(summaryCourses, total);
        animateNumber(summaryPriority, priorityCounts.Priority ?? 0);
        animateNumber(summaryRemaining, remaining);
        animateNumber(summaryMandatory, entries.filter((entry) => entry.course?.category === 'mandatory').length);
        animateNumber(sideCourses, total);
        animateNumber(statusCount, total);
        animateNumber(priorityCount, priorityCounts.Priority ?? 0, { duration: 300 });

        statuses.forEach((status) => {
            const target = document.querySelector(`[data-priority-count-${status.toLowerCase()}]`);

            animateNumber(target, priorityCounts[status] ?? 0, { duration: 300 });
        });

        if (courseMeter) {
            const state = total > maxCourses
                ? 'over'
                : total >= maxCourses
                    ? 'full'
                    : total >= maxCourses * 0.9
                        ? 'near'
                        : 'normal';

            courseMeter.dataset.state = state;
            courseMeter.setAttribute('aria-valuenow', String(total));
            courseMeter.setAttribute('aria-valuemax', String(maxCourses));
        }

        if (courseFill) {
            courseFill.style.setProperty('--sks-progress', `${progress}%`);
        }

        if (statusBar) {
            const segments = statuses
                .filter((status) => (priorityCounts[status] ?? 0) > 0)
                .map((status) => {
                    const count = priorityCounts[status];
                    const tone = status === 'Planned' ? ' workload-bar__segment--medium' : status === 'Backup' ? ' workload-bar__segment--empty' : '';

                    return `<span class="workload-bar__segment${tone}" style="flex: ${count} 1 0"></span>`;
                })
                .join('');

            statusBar.innerHTML = segments || '<span class="workload-bar__segment workload-bar__segment--empty" style="flex: 1 1 0"></span>';
        }

        if (planCount) {
            planCount.textContent = `${total} course${total === 1 ? '' : 's'}`;
        }

        if (planTotal) {
            planTotal.textContent = `${total} course${total === 1 ? '' : 's'}`;
        }

        if (planNote) {
            planNote.textContent = dirty ? 'Unsaved changes.' : 'Plan saved.';
        }

        if (planState) {
            planState.dataset.state = dirty ? 'dirty' : 'saved';
            planState.textContent = dirty ? 'Unsaved changes · save to keep them.' : 'Plan saved.';
        }

        if (dock) {
            dock.hidden = !dirty;

            if (dockNote) {
                dockNote.textContent = total > maxCourses
                    ? `${total} courses is above the ${maxCourses}-course limit`
                    : 'Unsaved study plan changes';
            }
        }
    };

    const renderAll = (highlightCode = null) => {
        renderRows(highlightCode);
        renderPicker(highlightCode);
        updateDerived();
    };

    body.addEventListener('change', (event) => {
        const select = event.target.closest('[data-plan-status]');

        if (!select) {
            return;
        }

        const row = select.closest('[data-plan-row]');

        if (!row) {
            return;
        }

        plan = updateCourseStatus(plan, row.dataset.code, select.value);
        dirty = true;
        updateDerived();
    });

    body.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-plan-remove]');

        if (!removeButton) {
            return;
        }

        const row = removeButton.closest('[data-plan-row]');

        if (!row) {
            return;
        }

        const course = courseMap.get(row.dataset.code);
        const finishRemoval = () => {
            plan = removeCourse(plan, row.dataset.code);
            dirty = true;
            renderAll();

            toast({
                title: 'Removed from the study plan',
                message: `${course?.name ?? 'The course'} was removed. Save to keep this change.`,
                tone: 'info',
            });
        };

        if (prefersReducedMotion()) {
            finishRemoval();
        } else {
            row.classList.add('is-removing');
            window.setTimeout(finishRemoval, 200);
        }
    });

    picker?.addEventListener('click', (event) => {
        const addButton = event.target.closest('[data-picker-add]');

        if (!addButton) {
            return;
        }

        const code = addButton.dataset.pickerAdd;
        const course = courseMap.get(code);
        const result = addCourse(plan, code);

        if (!result.added) {
            return;
        }

        plan = result.plan;
        dirty = true;

        const nextTotal = entriesWithCourses().length;
        const overLimit = nextTotal > maxCourses;

        renderAll(code);

        toast({
            title: overLimit ? 'Added above the course limit' : 'Course added',
            message: overLimit
                ? `${course?.name ?? 'Course'} brings the plan to ${nextTotal} courses, above the ${maxCourses}-course limit. Save to keep it.`
                : `${course?.name ?? 'Course'} was added. Save to keep it.`,
            tone: overLimit ? 'error' : 'default',
        });
    });

    resetButton?.addEventListener('click', () => openDialog(resetDialog));

    resetConfirm?.addEventListener('click', () => {
        plan = startingPlan.map((entry) => ({ ...entry }));
        dirty = false;
        closeDialog(resetDialog);
        renderAll();

        toast({
            title: 'Study plan reset',
            message: 'The last saved plan has been restored.',
            tone: 'info',
        });
    });

    const persistPlan = async () => {
        if (saving) {
            return;
        }

        saving = true;

        if (saveButton) {
            saveButton.disabled = true;
        }

        try {
            await savePlan(plan, planRoute);
            startingPlan = plan.map((entry) => ({ ...entry }));
            dirty = false;
            updateDerived();

            if (saveButton) {
                saveButton.classList.add('is-confirmed');
                window.clearTimeout(saveFeedbackTimer);
                saveFeedbackTimer = window.setTimeout(() => saveButton.classList.remove('is-confirmed'), 720);
            }

            toast({
                title: 'Study plan saved',
                message: 'Your study plan has been saved.',
                tone: 'default',
            });
        } catch (error) {
            toast({
                title: 'Could not save the plan',
                message: error.message,
                tone: 'error',
            });
        } finally {
            saving = false;

            if (saveButton) {
                saveButton.disabled = false;
            }
        }
    };

    saveButton?.addEventListener('click', persistPlan);
    dockSave?.addEventListener('click', persistPlan);
    dockReset?.addEventListener('click', () => resetButton?.click());

    printButton?.addEventListener('click', () => window.print());

    exportButton?.addEventListener('click', () => {
        const entries = entriesWithCourses();

        if (entries.length === 0) {
            toast({
                title: 'Nothing to export',
                message: 'Add at least one course before exporting the plan.',
                tone: 'error',
            });

            return;
        }

        const header = ['Code', 'Course', 'Semester', 'Status', 'Focus'];
        const rows = entries.map((entry) => [
            entry.course.code,
            entry.course.name,
            entry.course.semester ? `Semester ${entry.course.semester}` : '',
            entry.status,
            entry.course.focus,
        ]);

        const csv = `\uFEFF${[header, ...rows].map((row) => row.map(csvCell).join(',')).join('\r\n')}`;

        downloadFile(csv, 'pathway-study-plan.csv', 'text/csv;charset=utf-8');

        toast({
            title: 'CSV exported',
            message: 'A copy of the study plan was downloaded.',
            tone: 'default',
        });
    });

    renderAll();
}
