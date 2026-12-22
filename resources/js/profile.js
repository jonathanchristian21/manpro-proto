import { requestJson } from './http';
import { icon } from './icons';
import { closeDialog, openDialog, toast } from './ui';
import { escapeHtml, getPageData } from './utils';

const MAX_SUGGESTIONS = 10;
const MAX_ELECTIVE_RESULTS = 40;

const clone = (value) => JSON.parse(JSON.stringify(value));
const gradeLabel = (grade) => (grade === 'N/A' ? 'In progress' : grade === 'N/G' ? 'No grade' : grade);

export function initProfile() {
    const data = getPageData();
    const form = document.querySelector('[data-profile-form]');

    if (!data?.profile || !data?.curriculum || !form) {
        return;
    }

    const profile = data.profile;
    const grades = Object.keys(profile.grades ?? {});
    const semesterOptions = profile.semesters ?? [];
    const routes = data.routes ?? {};
    const board = form.querySelector('[data-curriculum-board]');
    const emptyBoard = form.querySelector('[data-curriculum-empty]');
    const courseBody = form.querySelector('[data-completed-courses]');
    const courseEmpty = form.querySelector('[data-course-empty]');
    const courseCount = form.querySelector('[data-course-count]');
    const courseSearch = form.querySelector('[data-course-search]');
    const suggestions = form.querySelector('[data-course-suggestions]');
    const programSelect = form.querySelector('[data-profile-program]');
    const targetSelect = form.querySelector('[data-profile-target]');
    const resetButton = form.querySelector('[data-reset-profile]');
    const saveButton = form.querySelector('[data-save-profile]');
    const saveStatus = form.querySelector('[data-save-status]');
    const dialog = document.querySelector('[data-elective-dialog]');
    const dialogTitle = dialog?.querySelector('[data-elective-title]');
    const dialogSubtitle = dialog?.querySelector('[data-elective-subtitle]');
    const dialogSearch = dialog?.querySelector('[data-elective-search]');
    const dialogResults = dialog?.querySelector('[data-elective-results]');
    const dialogEmpty = dialog?.querySelector('[data-elective-empty]');
    const dialogClear = dialog?.querySelector('[data-elective-clear]');

    if (!board || !courseBody || !courseSearch || !suggestions) {
        return;
    }

    const state = {
        programId: profile.defaults.study_program_id ?? null,
        targetSemester: Number(profile.defaults.target_semester ?? 2),
        label: data.curriculum.label,
        program: data.curriculum.program,
        semesters: clone(data.curriculum.semesters ?? []),
        nodes: clone(data.curriculum.nodes ?? []),
        catalog: clone(profile.catalog ?? []),
        courses: (profile.completed_courses ?? []).map((course) => ({
            course_id: Number(course.course_id),
            curriculum_course_id: course.curriculum_course_id ? Number(course.curriculum_course_id) : null,
            code: course.code,
            name: course.name,
            semester: Number(course.semester),
            grade: course.grade,
        })),
        selections: new Map(
            (profile.elective_selections ?? []).map((selection) => [
                String(selection.curriculum_course_id),
                {
                    course_id: Number(selection.course_id),
                    code: selection.code,
                    name: selection.name,
                },
            ]),
        ),
        activeNodeId: null,
        dirty: false,
        saving: false,
        curriculumLoading: false,
        curriculumRequest: 0,
        suggestionIndex: -1,
    };

    const readFields = () => ({
        name: form.querySelector('#profile-name')?.value ?? '',
        study_program_id: programSelect?.value ?? '',
        target_semester: targetSelect?.value ?? '2',
        cohort_year: form.querySelector('#profile-cohort-year')?.value ?? '',
        gpa: form.querySelector('#profile-gpa')?.value ?? '',
    });

    const applyFields = (fields) => {
        form.querySelector('#profile-name').value = fields.name ?? '';
        programSelect.value = String(fields.study_program_id ?? '');
        targetSelect.value = String(fields.target_semester ?? '2');
        form.querySelector('#profile-cohort-year').value = fields.cohort_year ?? '';
        form.querySelector('#profile-gpa').value = fields.gpa ?? '';
    };

    let snapshot = captureSnapshot();

    function captureSnapshot() {
        return {
            fields: readFields(),
            programId: state.programId,
            targetSemester: state.targetSemester,
            label: state.label,
            program: state.program,
            semesters: clone(state.semesters),
            nodes: clone(state.nodes),
            catalog: clone(state.catalog),
            courses: clone(state.courses),
            selections: Array.from(state.selections.entries()).map(([key, value]) => [key, { ...value }]),
        };
    }

    const activeNodeIds = () => new Set(state.nodes.map((node) => String(node.id)));

    const selectionFor = (node) => state.selections.get(String(node.id));

    const placeholderDisplayName = (node) => {
        const baseName = node.placeholder_name ?? node.name;

        return node.is_elective && Number(node.slot_count) > 1
            ? `${baseName} ${node.slot}`
            : baseName;
    };

    const displayNameFor = (node) => selectionFor(node)?.name ?? placeholderDisplayName(node);

    const activeSelectionEntries = () => {
        const ids = activeNodeIds();

        return Array.from(state.selections.entries()).filter(([id]) => ids.has(String(id)));
    };

    const nodeById = (id) => state.nodes.find((node) => Number(node.id) === Number(id));

    const recordForNode = (node) => {
        const linked = state.courses.find(
            (course) => course.curriculum_course_id !== null && Number(course.curriculum_course_id) === Number(node.id),
        );

        if (linked) {
            return linked;
        }

        const selection = selectionFor(node);
        const targetCourseId = selection ? selection.course_id : (node.placeholder_course_id ?? node.course_id);
        const activeIds = activeNodeIds();

        return state.courses.find(
            (course) => Number(course.course_id) === Number(targetCourseId)
                && (course.curriculum_course_id === null || !activeIds.has(String(course.curriculum_course_id))),
        ) ?? null;
    };

    const defaultGrade = (semester) => (Number(semester) < Number(targetSelect.value || state.targetSemester) ? 'A' : 'N/A');

    const syncSemesterStates = (target) => {
        state.targetSemester = Number(target) || 1;
        state.semesters = state.semesters.map((semester) => {
            const number = Number(semester.number);

            return {
                ...semester,
                state: number < state.targetSemester ? 'past' : (number === state.targetSemester ? 'current' : 'planned'),
            };
        });
    };

    const markDirty = (dirty = true) => {
        state.dirty = dirty;
        updateSaveState();
    };

    const updateSaveState = () => {
        if (!saveStatus || !saveButton) {
            return;
        }

        saveStatus.textContent = state.saving ? 'Saving…' : (state.dirty ? 'Unsaved changes' : 'All changes saved.');
        saveStatus.dataset.state = state.saving ? 'saving' : (state.dirty ? 'dirty' : 'saved');
        saveButton.disabled = state.saving || state.curriculumLoading || !state.dirty;
    };

    const courseRecord = (courseId) => state.courses.find((course) => Number(course.course_id) === Number(courseId));

    const addCourseRecord = ({ course_id, code, name, semester, grade, curriculum_course_id = null, is_placeholder = false }) => {
        const slotId = curriculum_course_id !== null ? Number(curriculum_course_id) : null;

        if (!is_placeholder) {
            state.selections.forEach((selection, key) => {
                if (Number(selection.course_id) === Number(course_id) && Number(key) !== slotId) {
                    state.selections.delete(key);
                }
            });
        }

        state.courses = state.courses.filter((course) => {
            const sameSlot = slotId !== null
                && course.curriculum_course_id !== null
                && Number(course.curriculum_course_id) === slotId;

            if (sameSlot) {
                return false;
            }

            return is_placeholder || Number(course.course_id) !== Number(course_id);
        });

        state.courses.push({
            course_id: Number(course_id),
            curriculum_course_id: slotId,
            code,
            name,
            semester: Number(semester),
            grade,
        });
    };

    const removeCourseRecord = (record) => {
        state.courses = state.courses.filter((course) => course !== record);
    };

    const addFromNode = (node) => {
        const selection = selectionFor(node);
        const linked = state.courses.find(
            (course) => course.curriculum_course_id !== null && Number(course.curriculum_course_id) === Number(node.id),
        );

        addCourseRecord({
            course_id: selection?.course_id ?? node.placeholder_course_id ?? node.course_id,
            code: selection?.code ?? node.placeholder_code ?? node.code,
            name: selection?.name ?? placeholderDisplayName(node),
            semester: node.semester,
            grade: linked?.grade ?? defaultGrade(node.semester),
            curriculum_course_id: node.id,
            is_placeholder: !selection && node.is_elective,
        });
        markDirty();
        renderAll();
    };

    const toggleNode = (node) => {
        const record = recordForNode(node);

        if (record) {
            removeCourseRecord(record);
            markDirty();
            renderAll();
            return;
        }

        addFromNode(node);
    };

    const renderBoard = () => {
        if (state.nodes.length === 0) {
            board.hidden = true;
            board.innerHTML = '';

            if (emptyBoard) {
                emptyBoard.hidden = false;
            }

            return;
        }

        board.hidden = false;

        if (emptyBoard) {
            emptyBoard.hidden = true;
        }

        const nodesBySemester = new Map();

        state.nodes.forEach((node) => {
            const semester = Number(node.semester);
            const list = nodesBySemester.get(semester) ?? [];
            list.push(node);
            nodesBySemester.set(semester, list);
        });

        board.innerHTML = state.semesters.map((semester) => {
            const nodes = nodesBySemester.get(Number(semester.number)) ?? [];
            const completed = nodes.filter((node) => recordForNode(node) !== null).length;
            const classes = ['cw-semester', semester.state === 'current' ? 'is-current' : '', semester.state === 'past' ? 'is-past' : ''].filter(Boolean).join(' ');

            return `
                <section class="${classes}" data-semester="${semester.number}">
                    <header class="cw-semester__head">
                        <div>
                            <h3>${escapeHtml(semester.label)}</h3>
                            <span>${escapeHtml(semester.term)}</span>
                        </div>
                        <span class="cw-semester__count" data-semester-count>${completed}/${nodes.length}</span>
                    </header>
                    <div class="cw-semester__courses">
                        ${nodes.length === 0 ? '<p class="cw-semester__empty">No courses in this semester.</p>' : nodes.map(renderNode).join('')}
                    </div>
                </section>
            `;
        }).join('');
    };

    const renderNode = (node) => {
        const record = recordForNode(node);
        const selection = selectionFor(node);
        const name = displayNameFor(node);
        const slotLabel = node.is_elective
            ? `Elective${Number(node.slot_count) > 1 ? ` ${node.slot} of ${node.slot_count}` : ''}`
            : '';
        const classes = ['cw-course', record ? 'is-completed' : '', node.is_elective ? 'is-elective' : '', selection ? 'has-selection' : ''].filter(Boolean).join(' ');

        return `
            <div class="${classes}" data-node-id="${node.id}" data-node-course-id="${node.course_id}">
                <button type="button" class="cw-course__toggle" data-toggle-course aria-pressed="${record ? 'true' : 'false'}">
                    <span class="cw-course__check">${icon('check', 12)}</span>
                    <span class="cw-course__copy">
                        <span class="cw-course__name">${escapeHtml(name)}</span>
                        ${slotLabel ? `<span class="cw-course__meta"><span class="cw-course__tag">${escapeHtml(slotLabel)}</span></span>` : ''}
                    </span>
                </button>
                ${node.is_elective ? `
                    <button type="button" class="cw-course__swap" data-swap-elective aria-label="Choose or replace elective slot ${escapeHtml(name)}" title="Choose or replace elective slot">
                        ${icon('swap', 14)}
                    </button>
                ` : ''}
            </div>
        `;
    };

    const renderCourses = () => {
        const courses = [...state.courses].sort((first, second) => {
            if (Number(first.semester) !== Number(second.semester)) {
                return Number(first.semester) - Number(second.semester);
            }

            return String(first.name).localeCompare(String(second.name));
        });
        const activeIds = activeNodeIds();

        courseBody.innerHTML = courses.map((course) => {
            const isCurriculum = course.curriculum_course_id !== null && activeIds.has(String(course.curriculum_course_id));

            return `
                <tr
                    data-course-id="${course.course_id}"
                    data-curriculum-course-id="${course.curriculum_course_id ?? ''}"
                    data-course-code="${escapeHtml(course.code)}"
                    data-course-name="${escapeHtml(course.name)}"
                >
                    <td>
                        <div class="cw-table__course">
                            <span class="cw-table__name">${escapeHtml(course.name)}</span>
                            ${isCurriculum ? '' : '<span class="cw-table__meta"><span class="cw-chip">External</span></span>'}
                        </div>
                    </td>
                    <td>
                        <select class="cw-control cw-select cw-select--compact" aria-label="Semester for ${escapeHtml(course.name)}" data-course-semester>
                            ${semesterOptions.map((semester) => `<option value="${semester}" ${Number(semester) === Number(course.semester) ? 'selected' : ''}>${semester}</option>`).join('')}
                        </select>
                    </td>
                    <td>
                        <select class="cw-control cw-select cw-select--compact" aria-label="Grade for ${escapeHtml(course.name)}" data-course-grade>
                            ${grades.map((grade) => `<option value="${escapeHtml(grade)}" ${grade === course.grade ? 'selected' : ''}>${escapeHtml(gradeLabel(grade))}</option>`).join('')}
                        </select>
                    </td>
                    <td class="cw-table__action">
                        <button type="button" class="cw-icon-button" data-remove-course aria-label="Remove ${escapeHtml(course.name)}">
                            ${icon('trash', 14)}
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        if (courseEmpty) {
            courseEmpty.hidden = courses.length > 0;
        }

        if (courseCount) {
            courseCount.textContent = `${courses.length} ${courses.length === 1 ? 'course' : 'courses'}`;
        }

    };

    const updateStats = () => {
        const nodes = state.nodes;
        const completed = nodes.filter((node) => recordForNode(node) !== null).length;
        const selected = activeSelectionEntries().length;
        const progress = nodes.length > 0 ? Math.round((completed / nodes.length) * 100) : 0;

        document.querySelectorAll('[data-curriculum-completed]').forEach((element) => {
            element.textContent = String(completed);
        });

        document.querySelectorAll('[data-curriculum-progress]').forEach((element) => {
            element.textContent = `${progress}%`;
        });

        document.querySelectorAll('[data-curriculum-selected]').forEach((element) => {
            element.textContent = String(selected);
        });

        document.querySelectorAll('[data-curriculum-program]').forEach((element) => {
            element.textContent = state.program || 'Choose a study program';
        });

        form.querySelectorAll('[data-curriculum-title]').forEach((element) => {
            element.textContent = state.label || 'No study program selected';
        });

        const subtitle = form.querySelector('[data-curriculum-subtitle]');

        if (subtitle) {
            subtitle.textContent = `${state.program || 'Choose a study program'} · ${nodes.length} course slots · ${state.semesters.length} semesters`;
        }

        const radius = 42;
        const circumference = 2 * Math.PI * radius;

        document.querySelectorAll('.cw-hero__value').forEach((circle) => {
            circle.style.strokeDasharray = `${circumference}`;
            circle.style.strokeDashoffset = `${circumference * (1 - (progress / 100))}`;
        });

        updateSaveState();
    };

    const renderAll = () => {
        renderBoard();
        renderCourses();
        updateStats();
    };

    const hiddenCourseIds = () => {
        const ids = new Set(state.courses.map((course) => Number(course.course_id)));

        activeSelectionEntries().forEach(([, selection]) => {
            ids.add(Number(selection.course_id));
        });

        return ids;
    };

    const showSuggestions = (query) => {
        const term = query.trim().toLowerCase();
        const used = hiddenCourseIds();
        const results = state.catalog
            .filter((course) => !used.has(Number(course.id)) && !course.is_placeholder)
            .filter((course) => term === '' || `${course.name} ${course.code}`.toLowerCase().includes(term))
            .slice(0, MAX_SUGGESTIONS);

        state.suggestionIndex = -1;

        if (results.length === 0) {
            suggestions.hidden = true;
            suggestions.innerHTML = '';
            courseSearch.setAttribute('aria-expanded', 'false');

            return;
        }

        suggestions.innerHTML = results.map((course, index) => `
            <button type="button" class="cw-suggestion" role="option" data-course-id="${course.id}" data-index="${index}">
                <span class="cw-suggestion__name">${escapeHtml(course.name)}</span>
            </button>
        `).join('');
        suggestions.hidden = false;
        courseSearch.setAttribute('aria-expanded', 'true');
    };

    const hideSuggestions = () => {
        suggestions.hidden = true;
        courseSearch.setAttribute('aria-expanded', 'false');
        state.suggestionIndex = -1;
    };

    const moveSuggestion = (direction) => {
        const options = Array.from(suggestions.querySelectorAll('[data-course-id]'));

        if (options.length === 0) {
            return;
        }

        state.suggestionIndex = (state.suggestionIndex + direction + options.length) % options.length;
        options.forEach((option, index) => {
            option.classList.toggle('is-active', index === state.suggestionIndex);
        });
    };

    const addExternalCourse = (courseId) => {
        const course = state.catalog.find((entry) => Number(entry.id) === Number(courseId));

        if (!course) {
            return;
        }

        const node = state.nodes.find(
            (entry) => !entry.is_elective
                && Number(entry.placeholder_course_id ?? entry.course_id) === Number(course.id)
                && recordForNode(entry) === null,
        );
        const semester = node?.semester ?? course.semester ?? state.targetSemester;

        addCourseRecord({
            course_id: course.id,
            code: course.code,
            name: course.name,
            semester,
            grade: defaultGrade(semester),
            curriculum_course_id: node?.id ?? null,
        });

        courseSearch.value = '';
        hideSuggestions();
        markDirty();
        renderAll();
    };

    const openElectiveDialog = (node) => {
        if (!dialog || !dialogResults) {
            return;
        }

        state.activeNodeId = String(node.id);
        const selected = selectionFor(node);
        dialogTitle.textContent = selected
            ? `Replace ${selected.name}`
            : `Choose a replacement for ${placeholderDisplayName(node)}`;
        dialogSubtitle.textContent = `Semester ${node.semester} · Optional`;
        if (dialogClear) {
            dialogClear.hidden = !selected;
        }
        dialogSearch.value = '';
        renderElectiveResults(node, '');
        openDialog(dialog);
        window.setTimeout(() => dialogSearch?.focus(), 40);
    };

    const renderElectiveResults = (node, query) => {
        if (!dialogResults) {
            return;
        }

        const term = query.trim().toLowerCase();
        const current = selectionFor(node);
        const used = new Set(state.courses.map((course) => Number(course.course_id)));

        if (current) {
            used.delete(Number(current.course_id));
        }

        activeSelectionEntries().forEach(([slot, selection]) => {
            if (String(slot) !== String(node.id)) {
                used.add(Number(selection.course_id));
            }
        });

        const results = state.catalog
            .filter((course) => !used.has(Number(course.id)) && !course.is_placeholder)
            .filter((course) => term === '' || `${course.name} ${course.code}`.toLowerCase().includes(term))
            .slice(0, MAX_ELECTIVE_RESULTS);

        dialogResults.innerHTML = results.map((course) => `
            <button type="button" class="cw-result" data-elective-course="${course.id}">
                <span class="cw-result__name">${escapeHtml(course.name)}</span>
                <span class="cw-result__action">Choose</span>
            </button>
        `).join('');

        if (dialogEmpty) {
            dialogEmpty.hidden = results.length > 0;
        }
    };

    const chooseElective = (courseId) => {
        const node = nodeById(state.activeNodeId);
        const course = state.catalog.find((entry) => Number(entry.id) === Number(courseId));

        if (!node || !course) {
            return;
        }

        const linked = state.courses.find(
            (entry) => entry.curriculum_course_id !== null && Number(entry.curriculum_course_id) === Number(node.id),
        );
        const grade = linked?.grade ?? defaultGrade(node.semester);

        state.selections.set(String(node.id), {
            course_id: Number(course.id),
            code: course.code,
            name: course.name,
        });
        addCourseRecord({
            course_id: course.id,
            code: course.code,
            name: course.name,
            semester: node.semester,
            grade,
            curriculum_course_id: node.id,
        });

        markDirty();
        closeDialog(dialog);
        renderAll();
    };

    const clearElective = () => {
        const node = nodeById(state.activeNodeId);

        if (!node) {
            return;
        }

        const linked = state.courses.find(
            (entry) => entry.curriculum_course_id !== null && Number(entry.curriculum_course_id) === Number(node.id),
        );
        state.selections.delete(String(node.id));

        if (linked) {
            addCourseRecord({
                course_id: node.placeholder_course_id ?? node.course_id,
                code: node.placeholder_code ?? node.code,
                name: placeholderDisplayName(node),
                semester: linked.semester,
                grade: linked.grade,
                curriculum_course_id: node.id,
                is_placeholder: true,
            });
        }

        markDirty();
        closeDialog(dialog);
        renderAll();
    };

    const loadCurriculum = async (programId) => {
        const requestId = ++state.curriculumRequest;
        const url = new URL(routes.curriculum, window.location.origin);

        if (programId) {
            url.searchParams.set('study_program', programId);
        }

        state.curriculumLoading = true;
        updateSaveState();
        board.classList.add('is-loading');

        try {
            const payload = await requestJson(url.toString());

            if (requestId !== state.curriculumRequest) {
                return;
            }

            state.programId = programId ? Number(programId) : null;
            state.label = payload.curriculum.label;
            state.program = payload.curriculum.program;
            state.semesters = payload.curriculum.semesters ?? [];
            state.nodes = payload.curriculum.nodes ?? [];
            state.catalog = payload.catalog ?? [];
            syncSemesterStates(targetSelect?.value ?? state.targetSemester);
            markDirty();
            renderAll();
        } catch (error) {
            if (programSelect) {
                programSelect.value = state.programId ? String(state.programId) : '';
            }

            toast({
                title: 'Could not switch study program',
                message: error.message,
                tone: 'error',
            });
        } finally {
            if (requestId === state.curriculumRequest) {
                state.curriculumLoading = false;
                board.classList.remove('is-loading');
                updateSaveState();
            }
        }
    };

    const applySnapshot = () => {
        state.programId = snapshot.programId;
        state.targetSemester = snapshot.targetSemester;
        state.label = snapshot.label;
        state.program = snapshot.program;
        state.semesters = clone(snapshot.semesters);
        state.nodes = clone(snapshot.nodes);
        state.catalog = clone(snapshot.catalog);
        state.courses = clone(snapshot.courses);
        state.selections = new Map(snapshot.selections.map(([key, value]) => [key, { ...value }]));
        state.curriculumRequest += 1;
        state.curriculumLoading = false;
        board.classList.remove('is-loading');
        applyFields(snapshot.fields);
        markDirty(false);
        renderAll();
    };

    const save = async () => {
        if (state.saving || state.curriculumLoading) {
            return;
        }

        const fields = readFields();
        const activeIds = activeNodeIds();

        state.saving = true;
        updateSaveState();

        try {
            await requestJson(routes.profile, {
                method: 'PUT',
                body: JSON.stringify({
                    name: fields.name.trim() === '' ? null : fields.name.trim(),
                    study_program_id: fields.study_program_id ? Number(fields.study_program_id) : null,
                    target_semester: Number(fields.target_semester),
                    cohort_year: fields.cohort_year ? Number(fields.cohort_year) : null,
                    gpa: fields.gpa === '' ? null : Number(fields.gpa),
                    completed_courses: state.courses.map((course) => ({
                        course_id: Number(course.course_id),
                        curriculum_course_id: course.curriculum_course_id !== null && activeIds.has(String(course.curriculum_course_id))
                            ? Number(course.curriculum_course_id)
                            : null,
                        semester: Number(course.semester),
                        grade: course.grade,
                    })),
                    elective_selections: activeSelectionEntries().map(([slot, selection]) => ({
                        curriculum_course_id: Number(slot),
                        course_id: Number(selection.course_id),
                    })),
                }),
            });

            state.saving = false;
            syncSemesterStates(fields.target_semester);
            snapshot = captureSnapshot();
            markDirty(false);
            toast({
                title: 'Profile saved',
                message: 'Your curriculum, courses, and elective choices are now stored.',
                tone: 'default',
            });
        } catch (error) {
            state.saving = false;
            updateSaveState();

            const validationMessage = Object.values(error.payload?.errors ?? {})
                .flat()
                .find(Boolean);

            toast({
                title: 'Could not save profile',
                message: validationMessage ?? error.message,
                tone: 'error',
            });
        }
    };

    form.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-toggle-course]');

        if (toggle) {
            const node = nodeById(toggle.closest('[data-node-id]')?.dataset.nodeId);

            if (node) {
                toggleNode(node);
            }

            return;
        }

        const swap = event.target.closest('[data-swap-elective]');

        if (swap) {
            const node = nodeById(swap.closest('[data-node-id]')?.dataset.nodeId);

            if (node) {
                openElectiveDialog(node);
            }

            return;
        }

        const remove = event.target.closest('[data-remove-course]');

        if (remove) {
            const row = remove.closest('[data-course-id]');
            const record = state.courses.find(
                (course) => Number(course.course_id) === Number(row?.dataset.courseId)
                    && String(course.curriculum_course_id ?? '') === String(row?.dataset.curriculumCourseId ?? ''),
            );

            if (record) {
                removeCourseRecord(record);
                markDirty();
                renderAll();
            }
        }
    });

    form.addEventListener('change', (event) => {
        const row = event.target.closest('[data-course-id]');
        const record = row
            ? state.courses.find(
                (course) => Number(course.course_id) === Number(row.dataset.courseId)
                    && String(course.curriculum_course_id ?? '') === String(row.dataset.curriculumCourseId ?? ''),
            )
            : null;

        if (event.target.matches('[data-course-grade]') && record) {
            record.grade = event.target.value;
            markDirty();
            renderBoard();
            updateStats();
            return;
        }

        if (event.target.matches('[data-course-semester]') && record) {
            record.semester = Number(event.target.value);
            markDirty();
            renderCourses();
            return;
        }

        if (event.target === programSelect) {
            loadCurriculum(event.target.value);
            return;
        }

        if (event.target === targetSelect) {
            syncSemesterStates(event.target.value);
            renderBoard();
            markDirty();
            return;
        }

        markDirty();
    });

    form.addEventListener('input', (event) => {
        if (event.target === courseSearch) {
            showSuggestions(courseSearch.value);
            return;
        }

        if (event.target.matches('input, textarea')) {
            markDirty();
        }
    });

    courseSearch.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            moveSuggestion(1);
            return;
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();
            moveSuggestion(-1);
            return;
        }

        if (event.key === 'Enter') {
            const active = suggestions.querySelector('.cw-suggestion.is-active') ?? suggestions.querySelector('[data-course-id]');

            if (active) {
                event.preventDefault();
                addExternalCourse(active.dataset.courseId);
            }
        }

        if (event.key === 'Escape') {
            hideSuggestions();
        }
    });

    courseSearch.addEventListener('focus', () => {
        showSuggestions(courseSearch.value);
    });

    courseSearch.addEventListener('click', () => {
        showSuggestions(courseSearch.value);
    });

    courseSearch.addEventListener('blur', () => {
        window.setTimeout(() => {
            if (!suggestions.contains(document.activeElement)) {
                hideSuggestions();
            }
        }, 150);
    });

    suggestions.addEventListener('mousedown', (event) => {
        event.preventDefault();
    });

    suggestions.addEventListener('click', (event) => {
        const option = event.target.closest('[data-course-id]');

        if (option) {
            addExternalCourse(option.dataset.courseId);
        }
    });

    dialogSearch?.addEventListener('input', () => {
        const node = nodeById(state.activeNodeId);

        if (node) {
            renderElectiveResults(node, dialogSearch.value);
        }
    });

    dialogResults?.addEventListener('click', (event) => {
        const option = event.target.closest('[data-elective-course]');

        if (option) {
            chooseElective(option.dataset.electiveCourse);
        }
    });

    dialogClear?.addEventListener('click', clearElective);

    dialog?.addEventListener('close', () => {
        state.activeNodeId = null;
    });

    resetButton?.addEventListener('click', () => {
        applySnapshot();
        toast({
            title: 'Changes reset',
            message: 'The page is back to the last saved profile.',
            tone: 'info',
        });
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        save();
    });

    window.addEventListener('beforeunload', (event) => {
        if (!state.dirty) {
            return;
        }

        event.preventDefault();
        event.returnValue = '';
    });

    applyFields(snapshot.fields);
    renderAll();
}
