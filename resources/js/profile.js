import { icon } from './icons';
import { toast } from './ui';
import { escapeHtml, getPageData } from './utils';

const cloneEntries = (entries) => entries.map((entry) => ({ ...entry }));

const splitInterests = (value) => String(value ?? '')
    .split(',')
    .map((interest) => interest.trim())
    .filter(Boolean);

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export function initProfile() {
    const data = getPageData();
    const form = document.querySelector('[data-profile-form]');

    if (!data?.profile || !form) {
        return;
    }

    const profile = data.profile;
    const semesters = profile.semesters ?? [];
    const grades = Object.entries(profile.grades ?? {});
    const months = profile.experience_months ?? [];
    const catalogUrl = profile.catalog_url ?? '';

    const courseBody = form.querySelector('[data-completed-courses]');
    const courseEmpty = form.querySelector('[data-course-empty]');
    const courseTotal = form.querySelector('[data-course-total]');
    const courseSearch = form.querySelector('[data-course-search]');
    const suggestions = form.querySelector('[data-course-suggestions]');
    const interestsInput = form.querySelector('[data-profile-interests]');
    const programSelect = form.querySelector('#study-program');
    const experienceList = form.querySelector('[data-experience-list]');
    const experiencePanel = form.querySelector('[data-experience-panel]');
    const openExperienceButton = form.querySelector('[data-experience-open]');
    const cancelExperienceButton = form.querySelector('[data-experience-cancel]');
    const addExperienceButton = form.querySelector('[data-add-experience]');
    const resetButton = form.querySelector('[data-reset-profile]');
    const submitButton = form.querySelector('button[type="submit"]');
    const gpaInput = form.querySelector('[data-profile-gpa]');
    const semesterSelect = form.querySelector('[data-profile-semester]');
    const snapshotGpa = document.querySelector('[data-snapshot-gpa]');
    const snapshotSemester = document.querySelector('[data-snapshot-semester]');
    const snapshotCourses = document.querySelector('[data-snapshot-courses]');
    const snapshotInterests = document.querySelector('[data-snapshot-interests]');
    const experienceType = form.querySelector('[data-experience-type]');
    const experienceTitle = form.querySelector('[data-experience-title]');
    const experienceOrganization = form.querySelector('[data-experience-organization]');
    const experienceStartMonth = form.querySelector('[data-experience-start-month]');
    const experienceStartYear = form.querySelector('[data-experience-start-year]');
    const experienceEndMonth = form.querySelector('[data-experience-end-month]');
    const experienceEndYear = form.querySelector('[data-experience-end-year]');
    const experienceDescription = form.querySelector('[data-experience-description]');

    if (!courseBody || !courseSearch || !suggestions) {
        return;
    }

    let catalog = profile.catalog ?? [];
    let courses = cloneEntries(profile.completed_courses ?? []);
    let experiences = cloneEntries(profile.experience ?? []);
    let initialCourses = cloneEntries(courses);
    let initialExperiences = cloneEntries(experiences);
    let initialFields = readFields();
    let filteredCatalog = [];
    let activeSuggestion = -1;
    let saving = false;

    function readFields() {
        return {
            name: form.querySelector('#profile-name')?.value ?? '',
            study_program_id: programSelect?.value ?? '',
            current_semester: semesterSelect?.value ?? '1',
            academic_year: form.querySelector('#academic-year')?.value ?? '',
            cohort_year: form.querySelector('#profile-cohort-year')?.value ?? '',
            gpa: gpaInput?.value ?? '',
            interests: interestsInput?.value ?? '',
        };
    }

    const applyFields = (fields) => {
        form.querySelector('#profile-name').value = fields.name ?? '';
        programSelect.value = String(fields.study_program_id ?? '');
        semesterSelect.value = String(fields.current_semester ?? '1');
        form.querySelector('#academic-year').value = fields.academic_year ?? '';
        form.querySelector('#profile-cohort-year').value = fields.cohort_year ?? '';
        gpaInput.value = fields.gpa ?? '';
        interestsInput.value = fields.interests ?? '';
    };

    const semesterOptions = (selected) => semesters
        .map((semester) => `<option value="${semester}" ${String(semester) === String(selected) ? 'selected' : ''}>${semester}</option>`)
        .join('');

    const gradeOptions = (selected) => grades
        .map(([grade]) => `<option value="${escapeHtml(grade)}" ${grade === selected ? 'selected' : ''}>${grade === 'N/G' ? 'No grade' : escapeHtml(grade)}</option>`)
        .join('');

    const updateSnapshot = () => {
        if (snapshotGpa) {
            const gpa = Number.parseFloat(gpaInput?.value ?? '');
            snapshotGpa.textContent = Number.isFinite(gpa) ? gpa.toFixed(2) : '—';
        }

        if (snapshotSemester && semesterSelect) {
            snapshotSemester.textContent = String(semesterSelect.value).padStart(2, '0');
        }

        if (snapshotCourses) {
            snapshotCourses.textContent = courses.length;
        }

        if (snapshotInterests) {
            snapshotInterests.textContent = splitInterests(interestsInput?.value).length;
        }
    };

    const renderCourses = (highlightId = null) => {
        courseBody.innerHTML = courses.map((course) => `
            <tr data-course-id="${course.course_id}" data-course-code="${escapeHtml(course.code)}"${course.course_id === highlightId ? ' class="is-new"' : ''}>
                <td>
                    <span class="course-cell__name">${escapeHtml(course.name)}</span>
                </td>
                <td>
                    <select class="form-select semester-select" aria-label="Semester for ${escapeHtml(course.name)}" data-course-semester>
                        ${semesterOptions(course.semester)}
                    </select>
                </td>
                <td>
                    <select class="form-select grade-select" aria-label="Grade for ${escapeHtml(course.name)}" data-course-grade>
                        ${gradeOptions(course.grade)}
                    </select>
                </td>
                <td style="text-align: right;">
                    <button type="button" class="remove-course" data-remove-course aria-label="Remove ${escapeHtml(course.name)}">
                        ${icon('trash', 14)}
                    </button>
                </td>
            </tr>
        `).join('');

        if (courseEmpty) {
            courseEmpty.hidden = courses.length > 0;
        }

        if (courseTotal) {
            const completedCount = courses.filter((course) => course.grade !== 'N/A').length;
            const inProgressCount = courses.length - completedCount;

            courseTotal.textContent = `${courses.length} courses · ${completedCount} completed, ${inProgressCount} in progress.`;
        }

        updateSnapshot();
    };

    const formatPeriod = (entry) => {
        const start = `${entry.start_month ?? ''} ${entry.start_year ?? ''}`.trim();
        const end = `${entry.end_month ?? ''} ${entry.end_year ?? ''}`.trim();

        if (start === '' && end === '') {
            return '';
        }

        return start === end || end === '' ? start : `${start} – ${end}`;
    };

    const renderExperience = (entry, index, highlightIndex = null) => `
        <article class="experience-entry${index === highlightIndex ? ' is-new' : ''}" data-experience-entry data-experience-index="${index}">
            <div class="experience-entry__main">
                <span class="experience-entry__icon" aria-hidden="true">${icon('layers', 14)}</span>
                <div>
                    <p class="experience-entry__type">${escapeHtml(entry.type)}</p>
                    <h3 class="experience-entry__title">${escapeHtml(entry.title)}</h3>
                    <p class="experience-entry__meta">${escapeHtml(entry.organization)} · ${escapeHtml(formatPeriod(entry))}</p>
                    ${entry.description ? `<p class="experience-entry__description">${escapeHtml(entry.description)}</p>` : ''}
                </div>
            </div>
            <button type="button" class="experience-entry__remove" data-remove-experience aria-label="Remove ${escapeHtml(entry.title)}">
                ${icon('trash', 14)}
            </button>
        </article>
    `;

    const renderExperiences = (highlightIndex = null) => {
        if (!experienceList) {
            return;
        }

        experienceList.innerHTML = experiences.length > 0
            ? experiences.map((entry, index) => renderExperience(entry, index, highlightIndex)).join('')
            : '<p class="experience-empty">No experience entries yet. Add an internship, certification, project, or MBKM activity.</p>';
    };

    const closeSuggestions = () => {
        suggestions.hidden = true;
        suggestions.innerHTML = '';
        courseSearch.setAttribute('aria-expanded', 'false');
        courseSearch.removeAttribute('aria-activedescendant');
        filteredCatalog = [];
        activeSuggestion = -1;
    };

    const setActiveSuggestion = (index) => {
        const options = Array.from(suggestions.querySelectorAll('[data-course-option]'));

        if (options.length === 0) {
            return;
        }

        activeSuggestion = (index + options.length) % options.length;

        options.forEach((option, optionIndex) => {
            const isActive = optionIndex === activeSuggestion;
            option.classList.toggle('is-active', isActive);
            option.setAttribute('aria-selected', String(isActive));
        });

        courseSearch.setAttribute('aria-activedescendant', options[activeSuggestion].id);
        options[activeSuggestion].scrollIntoView({ block: 'nearest' });
    };

    const openSuggestions = () => {
        const query = courseSearch.value.trim().toLowerCase();
        const tokens = query.split(/[^a-z0-9]+/).filter(Boolean);
        const existingIds = new Set(courses.map((course) => Number(course.course_id)));
        const matching = catalog.filter((course) => {
            if (existingIds.has(Number(course.id))) {
                return false;
            }

            if (query === '') {
                return true;
            }

            const name = course.name.toLowerCase();

            return tokens.every((token) => name.includes(token));
        });

        filteredCatalog = matching.slice(0, 8);

        if (filteredCatalog.length === 0) {
            const message = query === ''
                ? (catalog.length === 0
                    ? 'No courses are available yet.'
                    : 'All available courses are already recorded.')
                : 'No unadded courses match that search.';

            suggestions.innerHTML = `<p class="course-suggestion__empty">${message}</p>`;
            suggestions.hidden = false;
            courseSearch.setAttribute('aria-expanded', 'true');
            courseSearch.removeAttribute('aria-activedescendant');
            activeSuggestion = -1;

            return;
        }

        suggestions.innerHTML = filteredCatalog.map((course, index) => {
            const meta = course.is_own_program
                ? ''
                : `<span class="course-suggestion__meta">${escapeHtml(course.program)}</span>`;

            return `
                <button
                    type="button"
                    class="course-suggestion"
                    role="option"
                    id="course-option-${course.id}"
                    tabindex="-1"
                    aria-selected="${index === 0 ? 'true' : 'false'}"
                    data-course-option="${course.id}"
                >
                    <span>${escapeHtml(course.name)}</span>${meta}
                </button>
            `;
        }).join('');

        suggestions.hidden = false;
        courseSearch.setAttribute('aria-expanded', 'true');
        setActiveSuggestion(0);
    };

    const addCourse = (courseId) => {
        const course = catalog.find((entry) => String(entry.id) === String(courseId));

        if (!course) {
            return;
        }

        if (courses.some((entry) => Number(entry.course_id) === Number(course.id))) {
            toast({
                title: 'Course already recorded',
                message: `${course.name} is already in your completed courses.`,
                tone: 'info',
            });
            closeSuggestions();

            return;
        }

        const currentSemester = Number.parseInt(semesterSelect?.value ?? '', 10);
        const recommendedSemester = Number.parseInt(course.semester, 10);
        const semester = Number.isFinite(recommendedSemester)
            ? recommendedSemester
            : (Number.isFinite(currentSemester) ? currentSemester : (semesters[0] ?? 1));
        const isCurrentSemester = Number.isFinite(currentSemester) && semester === currentSemester;

        courses = [
            ...courses,
            {
                course_id: course.id,
                code: course.code,
                name: course.name,
                semester,
                grade: isCurrentSemester ? 'N/A' : (grades[0]?.[0] ?? 'A'),
            },
        ];

        renderCourses(course.id);
        closeSuggestions();
        courseSearch.value = '';
        courseSearch.focus();

        toast({
            title: 'Course added',
            message: `${course.name} was added to your completed courses. Save the profile to keep it.`,
            tone: 'default',
        });
    };

    const loadCatalog = async (programId) => {
        catalog = [];
        closeSuggestions();

        if (!catalogUrl) {
            return;
        }

        try {
            const url = programId
                ? `${catalogUrl}?study_program=${encodeURIComponent(programId)}`
                : catalogUrl;
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            if (programSelect?.value === programId) {
                catalog = Array.isArray(payload.courses) ? payload.courses : [];

                if (document.activeElement === courseSearch) {
                    openSuggestions();
                }
            }
        } catch (error) {
            // The profile can still be saved if the catalog cannot be loaded.
        }
    };

    courseSearch.addEventListener('input', openSuggestions);

    courseSearch.addEventListener('click', () => {
        if (suggestions.hidden) {
            openSuggestions();
        }
    });

    courseSearch.addEventListener('keydown', (event) => {
        const isOpen = !suggestions.hidden;

        if (event.key === 'ArrowDown') {
            event.preventDefault();

            if (isOpen) {
                setActiveSuggestion(activeSuggestion + 1);
            } else {
                openSuggestions();
            }

            return;
        }

        if (event.key === 'ArrowUp') {
            event.preventDefault();

            if (isOpen) {
                setActiveSuggestion(activeSuggestion - 1);
            }

            return;
        }

        if (event.key === 'Enter') {
            event.preventDefault();

            if (!isOpen) {
                openSuggestions();

                return;
            }

            if (activeSuggestion >= 0 && filteredCatalog[activeSuggestion]) {
                addCourse(filteredCatalog[activeSuggestion].id);
            }

            return;
        }

        if (event.key === 'Escape' && isOpen) {
            event.preventDefault();
            closeSuggestions();
        }
    });

    suggestions.addEventListener('click', (event) => {
        const option = event.target.closest('[data-course-option]');

        if (!option) {
            return;
        }

        addCourse(option.dataset.courseOption);
    });

    document.addEventListener('click', (event) => {
        if (!suggestions.hidden && !event.target.closest('.course-combobox')) {
            closeSuggestions();
        }
    });

    courseBody.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-course]');

        if (!removeButton) {
            return;
        }

        const row = removeButton.closest('[data-course-id]');

        if (!row) {
            return;
        }

        const course = courses.find((entry) => String(entry.course_id) === row.dataset.courseId);
        courses = courses.filter((entry) => String(entry.course_id) !== row.dataset.courseId);
        renderCourses();

        toast({
            title: 'Course removed',
            message: `${course?.name ?? 'The course'} was removed from the course list.`,
            tone: 'info',
        });
    });

    courseBody.addEventListener('change', (event) => {
        const row = event.target.closest('[data-course-id]');

        if (!row) {
            return;
        }

        const course = courses.find((entry) => String(entry.course_id) === row.dataset.courseId);

        if (!course) {
            return;
        }

        if (event.target.matches('[data-course-semester]')) {
            course.semester = Number.parseInt(event.target.value, 10);
        }

        if (event.target.matches('[data-course-grade]')) {
            course.grade = event.target.value;
            renderCourses();
        }
    });

    const resetExperienceFields = (focus = true) => {
        if (experienceTitle) {
            experienceTitle.value = '';
        }

        if (experienceOrganization) {
            experienceOrganization.value = '';
        }

        [experienceStartMonth, experienceStartYear, experienceEndMonth, experienceEndYear].forEach((select) => {
            if (select) {
                select.value = '';
            }
        });

        if (experienceDescription) {
            experienceDescription.value = '';
        }

        if (focus) {
            experienceTitle?.focus();
        }
    };

    const openExperiencePanel = () => {
        if (!experiencePanel) {
            return;
        }

        experiencePanel.hidden = false;

        if (openExperienceButton) {
            openExperienceButton.hidden = true;
            openExperienceButton.setAttribute('aria-expanded', 'true');
        }

        experienceTitle?.focus();
    };

    const closeExperiencePanel = ({ reset = true, focus = true } = {}) => {
        if (!experiencePanel) {
            return;
        }

        experiencePanel.hidden = true;

        if (openExperienceButton) {
            openExperienceButton.hidden = false;
            openExperienceButton.setAttribute('aria-expanded', 'false');
        }

        if (reset) {
            resetExperienceFields(false);
        }

        if (focus) {
            openExperienceButton?.focus();
        }
    };

    const addExperience = () => {
        const title = experienceTitle?.value.trim() ?? '';
        const organization = experienceOrganization?.value.trim() ?? '';
        const startMonth = experienceStartMonth?.value ?? '';
        const startYear = experienceStartYear?.value ?? '';
        const endMonth = experienceEndMonth?.value ?? '';
        const endYear = experienceEndYear?.value ?? '';
        const description = experienceDescription?.value.trim() ?? '';
        const type = experienceType?.value ?? 'Project';

        if (title === '') {
            toast({
                title: 'Add a title',
                message: 'Give the experience a short title before adding it.',
                tone: 'error',
            });
            experienceTitle?.focus();

            return;
        }

        if (organization === '') {
            toast({
                title: 'Add an organisation',
                message: 'Name the company, campus, or course behind this experience.',
                tone: 'error',
            });
            experienceOrganization?.focus();

            return;
        }

        if (startMonth === '' || startYear === '' || endMonth === '' || endYear === '') {
            toast({
                title: 'Add a start and end date',
                message: 'Choose a month and year for both dates.',
                tone: 'error',
            });

            return;
        }

        const startKey = (Number(startYear) * 12) + months.indexOf(startMonth);
        const endKey = (Number(endYear) * 12) + months.indexOf(endMonth);

        if (!Number.isFinite(startKey) || !Number.isFinite(endKey) || endKey < startKey) {
            toast({
                title: 'Check the dates',
                message: 'The end date must be the same as or later than the start date.',
                tone: 'error',
            });

            return;
        }

        experiences = [
            ...experiences,
            {
                type,
                title,
                organization,
                start_month: startMonth,
                start_year: Number(startYear),
                end_month: endMonth,
                end_year: Number(endYear),
                description,
            },
        ];

        renderExperiences(experiences.length - 1);
        closeExperiencePanel();

        toast({
            title: 'Experience added',
            message: `${title} was added. Save the profile to keep it.`,
            tone: 'default',
        });
    };

    openExperienceButton?.addEventListener('click', openExperiencePanel);
    cancelExperienceButton?.addEventListener('click', () => closeExperiencePanel());
    addExperienceButton?.addEventListener('click', addExperience);

    experienceList?.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-experience]');

        if (!removeButton) {
            return;
        }

        const entry = removeButton.closest('[data-experience-index]');

        if (!entry) {
            return;
        }

        const index = Number.parseInt(entry.dataset.experienceIndex, 10);
        const removed = experiences[index];
        experiences = experiences.filter((_, entryIndex) => entryIndex !== index);
        renderExperiences();

        toast({
            title: 'Experience removed',
            message: `${removed?.title ?? 'The entry'} was removed from the profile.`,
            tone: 'info',
        });
    });

    experiencePanel?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeExperiencePanel();

            return;
        }

        if (event.key !== 'Enter' || event.target.tagName !== 'INPUT') {
            return;
        }

        event.preventDefault();
        addExperience();
    });

    programSelect?.addEventListener('change', async () => {
        await loadCatalog(programSelect.value);
        closeSuggestions();
    });

    interestsInput?.addEventListener('input', updateSnapshot);
    gpaInput?.addEventListener('input', updateSnapshot);
    gpaInput?.addEventListener('blur', () => {
        const value = Number.parseFloat(gpaInput.value);

        if (Number.isFinite(value)) {
            gpaInput.value = Math.min(4, Math.max(0, value)).toFixed(2);
        }

        updateSnapshot();
    });
    semesterSelect?.addEventListener('change', updateSnapshot);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (saving) {
            return;
        }

        saving = true;

        if (submitButton) {
            submitButton.disabled = true;
        }

        const payload = {
            name: form.querySelector('#profile-name')?.value.trim() || null,
            study_program_id: programSelect?.value ? Number(programSelect.value) : null,
            current_semester: Number(semesterSelect?.value),
            academic_year: form.querySelector('#academic-year')?.value || null,
            cohort_year: form.querySelector('#profile-cohort-year')?.value
                ? Number(form.querySelector('#profile-cohort-year').value)
                : null,
            gpa: gpaInput?.value !== '' ? Number(gpaInput.value) : null,
            interests: splitInterests(interestsInput?.value),
            goals: null,
            completed_courses: courses.map((course) => ({
                course_id: Number(course.course_id),
                semester: Number(course.semester),
                grade: course.grade,
            })),
            experiences: experiences.map((entry) => ({
                type: entry.type,
                title: entry.title,
                organization: entry.organization,
                start_month: entry.start_month,
                start_year: Number(entry.start_year),
                end_month: entry.end_month,
                end_year: Number(entry.end_year),
                description: entry.description || null,
            })),
        };

        try {
            const response = await fetch(data.routes?.profile ?? '/profile', {
                method: 'PUT',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify(payload),
            });

            if (!response.ok) {
                const error = await response.json().catch(() => null);
                const message = error?.errors
                    ? Object.values(error.errors).flat()[0]
                    : error?.message ?? 'The profile could not be saved.';

                toast({
                    title: 'Could not save the profile',
                    message,
                    tone: 'error',
                });

                return;
            }

            initialCourses = cloneEntries(courses);
            initialExperiences = cloneEntries(experiences);
            initialFields = readFields();
            updateSnapshot();

            toast({
                title: 'Profile saved',
                message: 'Your profile has been updated.',
                tone: 'default',
            });
        } catch (error) {
            toast({
                title: 'Could not save the profile',
                message: 'The server could not be reached. Please try again.',
                tone: 'error',
            });
        } finally {
            saving = false;

            if (submitButton) {
                submitButton.disabled = false;
            }
        }
    });

    resetButton?.addEventListener('click', () => {
        applyFields(initialFields);
        courses = cloneEntries(initialCourses);
        experiences = cloneEntries(initialExperiences);
        renderCourses();
        renderExperiences();
        closeExperiencePanel({ focus: false });
        closeSuggestions();
        loadCatalog(programSelect?.value);

        toast({
            title: 'Profile reset',
            message: 'The last saved profile has been restored.',
            tone: 'info',
        });
    });

    renderCourses();
    renderExperiences();
    updateSnapshot();
}
