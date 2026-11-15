import { icon } from './icons';
import { toast } from './ui';
import { escapeHtml, getPageData } from './utils';

const EXPERIENCE_ICONS = {
    Internship: 'briefcase',
    'MBKM participation': 'graduation-cap',
    Certification: 'badge-check',
    Project: 'layers',
};

const cloneEntries = (entries) => entries.map((entry) => ({ ...entry }));

export function initProfile() {
    const data = getPageData();
    const form = document.querySelector('[data-profile-form]');

    if (!data?.profile || !form) {
        return;
    }

    const profile = data.profile;
    const semesters = profile.semesters ?? [];
    const grades = Object.entries(profile.grades ?? {});
    const catalog = profile.course_catalog ?? [];
    const concentrations = profile.concentrations ?? {};
    const months = profile.experience_months ?? [];
    const defaultProgram = profile.defaults?.study_program ?? '';
    const defaultInterests = profile.selected_interests ?? [];
    const studentSemester = Number(data.student?.semester ?? profile.defaults?.current_semester ?? 5);

    const courseBody = form.querySelector('[data-completed-courses]');
    const courseEmpty = form.querySelector('[data-course-empty]');
    const courseTotal = form.querySelector('[data-course-total]');
    const courseSearch = form.querySelector('[data-course-search]');
    const suggestions = form.querySelector('[data-course-suggestions]');
    const interestsContainer = form.querySelector('[data-profile-interests]');
    const programSelect = form.querySelector('#study-program');
    const experienceList = form.querySelector('[data-experience-list]');
    const experiencePanel = form.querySelector('.add-experience-panel');
    const addExperienceButton = form.querySelector('[data-add-experience]');
    const resetButton = form.querySelector('[data-reset-profile]');
    const gpaInput = form.querySelector('[data-profile-gpa]');
    const sksInput = form.querySelector('[data-profile-sks]');
    const semesterSelect = form.querySelector('[data-profile-semester]');
    const snapshotGpa = document.querySelector('[data-snapshot-gpa]');
    const snapshotSemester = document.querySelector('[data-snapshot-semester]');
    const snapshotSks = document.querySelector('[data-snapshot-sks]');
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

    const initialCourses = cloneEntries(profile.completed_courses ?? []);
    const initialExperience = cloneEntries(profile.experience ?? []);

    let courses = cloneEntries(initialCourses);
    let experiences = cloneEntries(initialExperience);
    let filteredCatalog = [];
    let activeSuggestion = -1;
    let interestInputs = [];

    const semesterOptions = (selected) => semesters
        .map((semester) => `<option value="${semester}" ${String(semester) === String(selected) ? 'selected' : ''}>${semester}</option>`)
        .join('');

    const gradeOptions = (selected) => grades
        .map(([grade]) => `<option value="${escapeHtml(grade)}" ${grade === selected ? 'selected' : ''}>${escapeHtml(grade)}</option>`)
        .join('');

    const normalizeNumberInput = (input, { min, max, decimals = 0 }) => {
        if (!input) {
            return;
        }

        const raw = input.value.trim().replace(',', '.');

        if (raw === '') {
            return;
        }

        const parsed = Number.parseFloat(raw);

        if (!Number.isFinite(parsed)) {
            return;
        }

        const clamped = Math.min(max, Math.max(min, parsed));
        const formatted = decimals > 0 ? clamped.toFixed(decimals) : String(Math.round(clamped));

        if (input.value === formatted) {
            return;
        }

        input.value = formatted;
        input.classList.remove('is-adjusted');
        void input.offsetWidth;
        input.classList.add('is-adjusted');
        window.setTimeout(() => input.classList.remove('is-adjusted'), 340);
    };

    const updateSnapshot = () => {
        if (snapshotGpa) {
            const gpa = Number.parseFloat(gpaInput?.value ?? '');
            snapshotGpa.textContent = Number.isFinite(gpa) ? gpa.toFixed(2) : '—';
        }

        if (snapshotSemester && semesterSelect) {
            snapshotSemester.textContent = String(semesterSelect.value).padStart(2, '0');
        }

        if (snapshotSks) {
            const sks = Number.parseInt(sksInput?.value ?? '', 10);
            snapshotSks.textContent = Number.isFinite(sks) ? String(sks) : '—';
        }

        if (snapshotInterests) {
            snapshotInterests.textContent = interestInputs.filter((input) => input.checked).length;
        }
    };

    const renderInterestChips = (selected = []) => {
        if (!interestsContainer) {
            return;
        }

        const program = programSelect?.value ?? defaultProgram;
        const options = concentrations[program] ?? [];
        const selectedSet = new Set(selected);

        interestsContainer.innerHTML = options.length > 0
            ? options.map((interest) => `
                <label class="choice-chip">
                    <input
                        type="checkbox"
                        name="interests[]"
                        value="${escapeHtml(interest)}"
                        class="visually-hidden"
                        ${selectedSet.has(interest) ? 'checked' : ''}
                    >
                    ${icon('check', 12, 'chip-check')}
                    ${escapeHtml(interest)}
                </label>
            `).join('')
            : '<p class="form-hint">No concentrations are available for this program.</p>';

        interestInputs = Array.from(interestsContainer.querySelectorAll('input[name="interests[]"]'));
        updateSnapshot();
    };

    const renderCourses = (highlightCode = null) => {
        courseBody.innerHTML = courses.map((course) => `
            <tr data-course-code="${escapeHtml(course.code)}" data-sks="${course.sks}"${course.code === highlightCode ? ' class="is-new"' : ''}>
                <td>
                    <span class="course-cell__name">${escapeHtml(course.name)}</span>
                    <span class="course-cell__code">${escapeHtml(course.code)}</span>
                </td>
                <td class="numeric">${course.sks}</td>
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
            const totalSks = courses.reduce((total, course) => total + Number(course.sks), 0);
            const completedCount = courses.filter((course) => course.grade !== 'N/A').length;
            const inProgressCount = courses.length - completedCount;

            courseTotal.textContent = `${courses.length} courses · ${totalSks} SKS recorded · ${completedCount} completed, ${inProgressCount} in progress.`;
        }
    };

    const formatPeriod = (entry) => {
        if (entry.period) {
            return entry.period;
        }

        const start = `${entry.start_month ?? ''} ${entry.start_year ?? ''}`.trim();
        const end = `${entry.end_month ?? ''} ${entry.end_year ?? ''}`.trim();

        if (start === '' && end === '') {
            return '';
        }

        return start === end || end === '' ? start : `${start} – ${end}`;
    };

    const renderExperience = (entry, index, highlightIndex = null) => {
        const iconName = EXPERIENCE_ICONS[entry.type] ?? entry.icon ?? 'layers';
        const description = entry.description
            ? `<p class="experience-entry__description">${escapeHtml(entry.description)}</p>`
            : '';

        return `
            <article class="experience-entry${index === highlightIndex ? ' is-new' : ''}" data-experience-entry data-experience-index="${index}">
                <div class="experience-entry__main">
                    <span class="experience-entry__icon" aria-hidden="true">${icon(iconName, 14)}</span>
                    <div>
                        <p class="experience-entry__type">${escapeHtml(entry.type)}</p>
                        <h3 class="experience-entry__title">${escapeHtml(entry.title)}</h3>
                        <p class="experience-entry__meta">${escapeHtml(entry.organization)} · ${escapeHtml(formatPeriod(entry))}</p>
                        ${description}
                    </div>
                </div>
                <button type="button" class="experience-entry__remove" data-remove-experience aria-label="Remove ${escapeHtml(entry.title)}">
                    ${icon('trash', 14)}
                </button>
            </article>
        `;
    };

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
        const compactQuery = query.replace(/[^a-z0-9]/g, '');
        const tokens = query.split(/[^a-z0-9]+/).filter(Boolean);
        const existingCodes = new Set(courses.map((course) => course.code));
        const matching = query === ''
            ? []
            : catalog.filter((course) => {
                if (existingCodes.has(course.code)) {
                    return false;
                }

                const name = course.name.toLowerCase();
                const code = course.code.toLowerCase().replace(/[^a-z0-9]/g, '');

                return tokens.every((token) => name.includes(token))
                    || (compactQuery.length > 0 && code.includes(compactQuery));
            });

        filteredCatalog = matching.slice(0, 8);

        if (filteredCatalog.length === 0) {
            suggestions.innerHTML = `<p class="course-suggestion__empty">${query === '' ? 'Start typing a course name or code.' : 'No unadded courses match that search.'}</p>`;
            suggestions.hidden = false;
            courseSearch.setAttribute('aria-expanded', 'true');
            courseSearch.removeAttribute('aria-activedescendant');
            activeSuggestion = -1;

            return;
        }

        suggestions.innerHTML = filteredCatalog.map((course, index) => `
            <button
                type="button"
                class="course-suggestion"
                role="option"
                id="course-option-${escapeHtml(course.code)}"
                tabindex="-1"
                aria-selected="${index === 0 ? 'true' : 'false'}"
                data-course-option="${escapeHtml(course.code)}"
            >
                <span>${escapeHtml(course.name)}</span>
                <span class="course-suggestion__code">${escapeHtml(course.code)} · ${course.sks} SKS</span>
            </button>
        `).join('');

        suggestions.hidden = false;
        courseSearch.setAttribute('aria-expanded', 'true');
        setActiveSuggestion(0);
    };

    const addCourse = (code) => {
        const course = catalog.find((entry) => entry.code === code);

        if (!course) {
            return;
        }

        if (courses.some((entry) => entry.code === code)) {
            toast({
                title: 'Course already recorded',
                message: `${course.name} is already in your completed courses.`,
                tone: 'info',
            });
            closeSuggestions();

            return;
        }

        const currentSemester = Number.parseInt(semesterSelect?.value ?? '', 10);
        const isCurrentSemester = Number.isFinite(currentSemester) && currentSemester === studentSemester;

        courses = [
            ...courses,
            {
                ...course,
                semester: Number.isFinite(currentSemester) ? currentSemester : (semesters[0] ?? 1),
                grade: isCurrentSemester ? 'N/A' : (grades[0]?.[0] ?? 'A'),
            },
        ];

        renderCourses(code);
        closeSuggestions();
        courseSearch.value = '';
        courseSearch.focus();

        toast({
            title: 'Course added',
            message: `${course.name} · ${course.sks} SKS added to the course list.`,
            tone: 'default',
        });
    };

    courseSearch.addEventListener('input', openSuggestions);

    courseSearch.addEventListener('focus', () => {
        if (courseSearch.value.trim() !== '') {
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
                addCourse(filteredCatalog[activeSuggestion].code);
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

        const row = removeButton.closest('[data-course-code]');

        if (!row) {
            return;
        }

        const course = courses.find((entry) => entry.code === row.dataset.courseCode);
        courses = courses.filter((entry) => entry.code !== row.dataset.courseCode);
        renderCourses();

        toast({
            title: 'Course removed',
            message: `${course?.name ?? 'The course'} was removed from the course list.`,
            tone: 'info',
        });
    });

    courseBody.addEventListener('change', (event) => {
        const row = event.target.closest('[data-course-code]');

        if (!row) {
            return;
        }

        const course = courses.find((entry) => entry.code === row.dataset.courseCode);

        if (!course) {
            return;
        }

        if (event.target.matches('[data-course-semester]')) {
            course.semester = Number.parseInt(event.target.value, 10);
        }

        if (event.target.matches('[data-course-grade]')) {
            course.grade = event.target.value;
        }
    });

    const resetExperienceFields = () => {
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

        experienceTitle?.focus();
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
                icon: EXPERIENCE_ICONS[type] ?? 'layers',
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
        resetExperienceFields();

        toast({
            title: 'Experience added',
            message: `${title} was added to the profile.`,
            tone: 'default',
        });
    };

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
        if (event.key !== 'Enter' || event.target.tagName !== 'INPUT') {
            return;
        }

        event.preventDefault();
        addExperience();
    });

    programSelect?.addEventListener('change', () => {
        const options = concentrations[programSelect.value] ?? [];

        renderInterestChips(options.slice(0, 1));
    });

    interestsContainer?.addEventListener('change', (event) => {
        if (event.target.matches('input[name="interests[]"]')) {
            updateSnapshot();
        }
    });

    gpaInput?.addEventListener('input', updateSnapshot);
    gpaInput?.addEventListener('blur', () => {
        normalizeNumberInput(gpaInput, { min: 0, max: 4, decimals: 2 });
        updateSnapshot();
    });
    sksInput?.addEventListener('input', updateSnapshot);
    sksInput?.addEventListener('blur', () => {
        normalizeNumberInput(sksInput, { min: 0, max: 24 });
        updateSnapshot();
    });
    semesterSelect?.addEventListener('change', updateSnapshot);

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        updateSnapshot();

        toast({
            title: 'Profile saved',
            message: 'Your edits remain on this page only.',
            tone: 'default',
        });
    });

    resetButton?.addEventListener('click', () => {
        form.reset();

        if (programSelect) {
            programSelect.value = defaultProgram;
        }

        courses = cloneEntries(initialCourses);
        experiences = cloneEntries(initialExperience);
        renderCourses();
        renderExperiences();
        renderInterestChips(defaultInterests);
        updateSnapshot();
        closeSuggestions();

        toast({
            title: 'Profile reset',
            message: 'The profile has been restored.',
            tone: 'info',
        });
    });

    renderCourses();
    renderExperiences();
    renderInterestChips(defaultInterests);
    updateSnapshot();
}
