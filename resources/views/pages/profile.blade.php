@extends('layouts.app')

@section('title', 'Academic Profile')
@section('meta_description', 'An academic profile for BIS 2024 with completed courses, concentrations, and experience.')

@section('content')
    @php
        $defaultProgram = $profile['defaults']['study_program'];
        $defaultConcentrations = $profile['concentrations'][$defaultProgram] ?? [];
        $completedCourses = collect($profile['completed_courses']);
        $completedCount = $completedCourses->filter(fn (array $course): bool => $course['grade'] !== 'N/A')->count();
        $inProgressCount = $completedCourses->filter(fn (array $course): bool => $course['grade'] === 'N/A')->count();
        $recordedSks = array_sum(array_column($profile['completed_courses'], 'sks'));
        $formatPeriod = function (array $entry): string {
            $start = $entry['start_month'].' '.$entry['start_year'];
            $end = $entry['end_month'].' '.$entry['end_year'];

            return $start === $end ? $start : $start.' – '.$end;
        };
    @endphp

    <x-page-hero
        eyebrow="Academic profile"
        title="The context behind every recommendation."
        subtitle="A useful recommendation starts with an honest picture of what you have studied, what you are curious about, and where you want to go."
    >
        <x-slot:aside>
            <div class="profile-illustration">
                <svg viewBox="0 0 360 240" role="img" aria-labelledby="profile-illustration-title">
                    <title id="profile-illustration-title">An academic planning illustration with books, a rising chart, and a graduation cap</title>
                    <rect x="1" y="1" width="358" height="238" rx="18" fill="var(--color-accent-soft)" stroke="var(--color-line)" />
                    <path d="M44 196h272" stroke="var(--color-line-strong)" stroke-width="1.5" stroke-linecap="round" />
                    <path d="M66 196v-34c0-4 3-7 7-7h40c4 0 7 3 7 7v34" fill="var(--color-paper)" stroke="var(--color-accent)" stroke-width="1.8" />
                    <path d="M66 162h54" stroke="var(--color-line-strong)" stroke-width="1.2" />
                    <path d="M78 174h30M78 183h20" stroke="var(--color-line-strong)" stroke-width="1.2" stroke-linecap="round" />
                    <path class="illustration-bar" d="M148 196v-42M174 196v-66M200 196v-30M226 196v-88" stroke="var(--color-accent)" stroke-width="12" stroke-linecap="round" opacity=".18" />
                    <path class="illustration-line" pathLength="1" d="M148 154l26-24 26 36 26-58" fill="none" stroke="var(--color-accent)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
                    <circle class="illustration-node" cx="148" cy="154" r="4" fill="var(--color-paper)" stroke="var(--color-accent)" stroke-width="2" />
                    <circle class="illustration-node" cx="174" cy="130" r="4" fill="var(--color-paper)" stroke="var(--color-accent)" stroke-width="2" />
                    <circle class="illustration-node" cx="200" cy="166" r="4" fill="var(--color-paper)" stroke="var(--color-accent)" stroke-width="2" />
                    <circle class="illustration-node" cx="226" cy="108" r="4" fill="var(--color-paper)" stroke="var(--color-accent)" stroke-width="2" />
                    <path d="M262 96l30-14 30 14-30 14Z" fill="var(--color-paper)" stroke="var(--color-accent)" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M272 101v13c0 4 9 7 20 7s20-3 20-7v-13" fill="none" stroke="var(--color-accent)" stroke-width="1.8" stroke-linecap="round" />
                    <path d="M322 96v20" stroke="var(--color-accent)" stroke-width="1.8" stroke-linecap="round" />
                    <path d="M60 214h240" stroke="var(--color-line)" stroke-width="1" stroke-linecap="round" />
                </svg>
            </div>
        </x-slot:aside>
    </x-page-hero>

    <div class="page-shell profile-layout">
        <aside class="profile-aside" aria-label="Profile summary">
            <div class="profile-aside__panel profile-aside__panel--accent">
                <p class="profile-aside__title">Profile readiness</p>
                <p class="profile-aside__copy">A complete profile gives the recommendation analysis more context to work with.</p>
                <div class="readiness-meter" role="img" aria-label="Profile readiness: 82 percent">
                    <span class="readiness-meter__fill" style="--readiness: 82%"></span>
                </div>
                <div class="readiness-list">
                    <span class="readiness-item"><x-icon name="check-circle" :size="12" /> Academic details complete</span>
                    <span class="readiness-item"><x-icon name="check-circle" :size="12" /> Completed courses recorded</span>
                    <span class="readiness-item"><x-icon name="check-circle" :size="12" /> Concentrations selected</span>
                    <span class="readiness-item"><x-icon name="info" :size="12" /> Add one more experience entry</span>
                </div>
            </div>

            <div class="profile-aside__panel">
                <p class="profile-aside__title">Profile snapshot</p>
                <div class="profile-snapshot">
                    <div>
                        <p class="profile-snapshot__value" data-snapshot-gpa>{{ number_format((float) $profile['defaults']['gpa'], 2) }}</p>
                        <p class="profile-snapshot__label">Current GPA</p>
                    </div>
                    <div>
                        <p class="profile-snapshot__value" data-snapshot-semester>{{ str_pad($profile['defaults']['current_semester'], 2, '0', STR_PAD_LEFT) }}</p>
                        <p class="profile-snapshot__label">Semester</p>
                    </div>
                    <div>
                        <p class="profile-snapshot__value" data-snapshot-sks>{{ $profile['defaults']['expected_sks'] }}</p>
                        <p class="profile-snapshot__label">Expected SKS</p>
                    </div>
                    <div>
                        <p class="profile-snapshot__value" data-snapshot-interests>{{ count($profile['selected_interests']) }}</p>
                        <p class="profile-snapshot__label">Concentrations</p>
                    </div>
                </div>
            </div>

            <div class="profile-aside__panel">
                <p class="profile-aside__title">How this is used</p>
                <p class="profile-aside__copy">
                    In a production platform, this context would inform prerequisite checks and cohort comparisons.
                </p>
                <div class="readiness-list">
                    <span class="readiness-item"><x-icon name="database" :size="12" /> Course history &amp; grades</span>
                    <span class="readiness-item"><x-icon name="target" :size="12" /> Concentration choices</span>
                    <span class="readiness-item"><x-icon name="route" :size="12" /> Curriculum sequencing</span>
                </div>
            </div>
        </aside>

        <form class="profile-form" id="profile-form" data-profile-form>
            <section class="form-section" aria-labelledby="profile-academic-title">
                <div class="form-section__head">
                    <span class="form-section__number" aria-hidden="true">01</span>
                    <div>
                        <h2 class="form-section__title" id="profile-academic-title">Academic details</h2>
                        <p class="form-section__desc">The basics that anchor your curriculum position.</p>
                    </div>
                </div>

                <div class="form-grid form-grid--three">
                    <div class="field">
                        <label for="study-program" class="form-label">Study program</label>
                        <select id="study-program" name="study_program" class="form-control form-select">
                            @foreach ($profile['programs'] as $program)
                                <option value="{{ $program }}" @selected($program === $defaultProgram)>{{ $program }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="current-semester" class="form-label">Current semester</label>
                        <select id="current-semester" name="current_semester" class="form-control form-select" data-profile-semester>
                            @foreach ($profile['semesters'] as $semester)
                                <option value="{{ $semester }}" @selected((string) $semester === $profile['defaults']['current_semester'])>
                                    Semester {{ $semester }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="academic-year" class="form-label">Academic year</label>
                        <select id="academic-year" name="academic_year" class="form-control form-select">
                            @foreach ($profile['academic_years'] as $year)
                                <option value="{{ $year }}" @selected($year === $profile['defaults']['academic_year'])>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="profile-gpa" class="form-label">Current GPA</label>
                        <input
                            id="profile-gpa"
                            name="gpa"
                            type="number"
                            class="form-control"
                            min="0"
                            max="4"
                            step="0.01"
                            value="{{ $profile['defaults']['gpa'] }}"
                            data-profile-gpa
                        >
                    </div>
                    <div class="field">
                        <label for="expected-sks" class="form-label">Expected SKS</label>
                        <input
                            id="expected-sks"
                            name="expected_sks"
                            type="number"
                            class="form-control"
                            min="0"
                            max="24"
                            step="1"
                            value="{{ $profile['defaults']['expected_sks'] }}"
                            data-profile-sks
                        >
                        <p class="form-hint">Maximum 24 SKS per semester.</p>
                    </div>
                    <div class="field">
                        <label for="profile-cohort" class="form-label">Cohort</label>
                        <input id="profile-cohort" name="cohort" type="text" class="form-control" value="{{ $student['cohort'] }}" readonly>
                        <p class="form-hint">Cohort is fixed for this profile.</p>
                    </div>
                </div>
            </section>

            <section class="form-section" aria-labelledby="profile-courses-title">
                <div class="form-section__head">
                    <span class="form-section__number" aria-hidden="true">02</span>
                    <div>
                        <h2 class="form-section__title" id="profile-courses-title">Completed courses</h2>
                        <p class="form-section__desc">Courses from semesters 1–4 are completed; semester 5 courses are in progress.</p>
                    </div>
                </div>

                <div class="field">
                    <label for="course-search" class="form-label">Add a completed course</label>
                    <div class="course-combobox">
                        <input
                            id="course-search"
                            type="text"
                            class="form-control"
                            placeholder="Search by course name or code"
                            autocomplete="off"
                            role="combobox"
                            aria-autocomplete="list"
                            aria-expanded="false"
                            aria-controls="course-suggestions"
                            data-course-search
                        >
                        <div class="course-suggestions" id="course-suggestions" role="listbox" aria-label="Course suggestions" hidden data-course-suggestions></div>
                    </div>
                    <p class="form-hint">Choose a course from the list to add it. Duplicate courses are ignored.</p>
                </div>

                <div class="completed-course-list table-scroll" style="margin-top: 1rem;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Course</th>
                                <th scope="col">SKS</th>
                                <th scope="col">Semester</th>
                                <th scope="col">Grade</th>
                                <th scope="col"><span class="visually-hidden">Remove</span></th>
                            </tr>
                        </thead>
                        <tbody data-completed-courses>
                            @foreach ($profile['completed_courses'] as $course)
                                <tr data-course-code="{{ $course['code'] }}" data-sks="{{ $course['sks'] }}">
                                    <td>
                                        <span class="course-cell__name">{{ $course['name'] }}</span>
                                        <span class="course-cell__code">{{ $course['code'] }}</span>
                                    </td>
                                    <td class="numeric">{{ $course['sks'] }}</td>
                                    <td>
                                        <select class="form-select semester-select" aria-label="Semester for {{ $course['name'] }}">
                                            @foreach ($profile['semesters'] as $semester)
                                                <option value="{{ $semester }}" @selected($semester === $course['semester'])>{{ $semester }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select class="form-select grade-select" aria-label="Grade for {{ $course['name'] }}">
                                            @foreach (array_keys($profile['grades']) as $grade)
                                                <option value="{{ $grade }}" @selected($grade === $course['grade'])>
                                                    {{ $grade }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td style="text-align: right;">
                                        <button type="button" class="remove-course" data-remove-course aria-label="Remove {{ $course['name'] }}">
                                            <x-icon name="trash" :size="14" />
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="course-table-empty" data-course-empty hidden>No completed courses yet. Search above to add your first course.</p>
                </div>
                <p class="form-hint" data-course-total aria-live="polite">
                    {{ count($profile['completed_courses']) }} courses · {{ $recordedSks }} SKS recorded · {{ $completedCount }} completed, {{ $inProgressCount }} in progress.
                </p>
                <p class="form-hint">N/A marks a course that is currently in progress this semester.</p>
            </section>

            <section class="form-section" aria-labelledby="profile-interests-title">
                <div class="form-section__head">
                    <span class="form-section__number" aria-hidden="true">03</span>
                    <div>
                        <h2 class="form-section__title" id="profile-interests-title">Interests</h2>
                        <p class="form-section__desc">Concentrations follow the study program selected above.</p>
                    </div>
                </div>

                <div class="chip-list" data-profile-interests>
                    @foreach ($defaultConcentrations as $interest)
                        <label class="choice-chip">
                            <input
                                type="checkbox"
                                name="interests[]"
                                value="{{ $interest }}"
                                class="visually-hidden"
                                @checked(in_array($interest, $profile['selected_interests'], true))
                            >
                            <x-icon name="check" :size="12" class="chip-check" />
                            {{ $interest }}
                        </label>
                    @endforeach
                </div>
                <p class="form-hint">Options update automatically when the study program changes. Courses from Business Intelligence and Enterprise Information System may be combined; a mixed selection is recorded as <strong>Umum</strong>.</p>
            </section>

            {{-- Career direction is temporarily hidden. Restore this section and renumber the following sections when needed. --}}
            {{--
            <section class="form-section" aria-labelledby="profile-career-title">
                <div class="form-section__head">
                    <span class="form-section__number" aria-hidden="true">04</span>
                    <div>
                        <h2 class="form-section__title" id="profile-career-title">Career direction</h2>
                        <p class="form-section__desc">A direction helps connect course choices to the work you want to do.</p>
                    </div>
                </div>

                <div class="form-grid form-grid--two">
                    <div class="field">
                        <label for="career-field" class="form-label">Preferred field</label>
                        <select id="career-field" name="career_field" class="form-control form-select">
                            @foreach ($profile['career_fields'] as $field)
                                <option value="{{ $field }}" @selected($field === $profile['default_career_field'])>{{ $field }}</option>
                            @endforeach
                        </select>
                        <p class="form-hint">Choose the broad area that feels most relevant right now.</p>
                    </div>
                    <div class="field">
                        <span class="form-label" id="target-roles-label">Target roles</span>
                        <div class="chip-list" role="group" aria-labelledby="target-roles-label">
                            @foreach ($profile['career_roles'] as $role)
                                <label class="choice-chip">
                                    <input
                                        type="checkbox"
                                        name="roles[]"
                                        value="{{ $role }}"
                                        class="visually-hidden"
                                        @checked(in_array($role, $profile['selected_roles'], true))
                                    >
                                    <x-icon name="check" :size="12" class="chip-check" />
                                    {{ $role }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
            --}}

            <section class="form-section" aria-labelledby="profile-experience-title">
                <div class="form-section__head">
                    <span class="form-section__number" aria-hidden="true">04</span>
                    <div>
                        <h2 class="form-section__title" id="profile-experience-title">Experience</h2>
                        <p class="form-section__desc">Internships, certifications, projects, or MBKM participation.</p>
                    </div>
                </div>

                <div class="experience-list" data-experience-list>
                    @foreach ($profile['experience'] as $entry)
                        <article class="experience-entry" data-experience-entry>
                            <div class="experience-entry__main">
                                <span class="experience-entry__icon" aria-hidden="true">
                                    <x-icon :name="$entry['icon']" :size="14" />
                                </span>
                                <div>
                                    <p class="experience-entry__type">{{ $entry['type'] }}</p>
                                    <h3 class="experience-entry__title">{{ $entry['title'] }}</h3>
                                    <p class="experience-entry__meta">{{ $entry['organization'] }} · {{ $formatPeriod($entry) }}</p>
                                    <p class="experience-entry__description">{{ $entry['description'] }}</p>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="experience-entry__remove"
                                data-remove-experience
                                aria-label="Remove {{ $entry['title'] }}"
                            >
                                <x-icon name="trash" :size="14" />
                            </button>
                        </article>
                    @endforeach
                </div>

                <div class="add-experience-panel">
                    <div class="add-experience-panel__grid">
                        <div class="field">
                            <label for="experience-type" class="form-label">Type</label>
                            <select id="experience-type" class="form-control form-select" data-experience-type>
                                @foreach ($profile['experience_types'] as $type)
                                    <option value="{{ $type }}">{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="experience-title" class="form-label">Title</label>
                            <input id="experience-title" type="text" class="form-control" placeholder="e.g. Data Analyst Intern" data-experience-title>
                        </div>
                        <div class="field form-grid__full">
                            <label for="experience-organization" class="form-label">Organisation</label>
                            <input id="experience-organization" type="text" class="form-control" placeholder="Company, campus, or course" data-experience-organization>
                        </div>
                        <div class="form-grid__full experience-dates">
                            <div>
                                <span class="form-label">Start date</span>
                                <div class="experience-date">
                                    <select class="form-control form-select" aria-label="Start month" data-experience-start-month>
                                        <option value="">Month</option>
                                        @foreach ($profile['experience_months'] as $month)
                                            <option value="{{ $month }}">{{ $month }}</option>
                                        @endforeach
                                    </select>
                                    <select class="form-control form-select" aria-label="Start year" data-experience-start-year>
                                        <option value="">Year</option>
                                        @foreach ($profile['experience_years'] as $year)
                                            <option value="{{ $year }}">{{ $year }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <span class="form-label">End date</span>
                                <div class="experience-date">
                                    <select class="form-control form-select" aria-label="End month" data-experience-end-month>
                                        <option value="">Month</option>
                                        @foreach ($profile['experience_months'] as $month)
                                            <option value="{{ $month }}">{{ $month }}</option>
                                        @endforeach
                                    </select>
                                    <select class="form-control form-select" aria-label="End year" data-experience-end-year>
                                        <option value="">Year</option>
                                        @foreach ($profile['experience_years'] as $year)
                                            <option value="{{ $year }}">{{ $year }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="field form-grid__full">
                            <label for="experience-description" class="form-label">Short description</label>
                            <input id="experience-description" type="text" class="form-control" placeholder="One sentence about what you did" data-experience-description>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: flex-end; margin-top: 0.8rem;">
                        <x-button type="button" variant="secondary" size="sm" icon="plus" data-add-experience>
                            Add entry
                        </x-button>
                    </div>
                </div>
            </section>

            {{-- Goals is temporarily hidden. Restore this section and renumber the following sections when needed. --}}
            {{--
            <section class="form-section" aria-labelledby="profile-goals-title">
                <div class="form-section__head">
                    <span class="form-section__number" aria-hidden="true">06</span>
                    <div>
                        <h2 class="form-section__title" id="profile-goals-title">Goals</h2>
                        <p class="form-section__desc">A short note about the direction you are working toward.</p>
                    </div>
                </div>

                <div class="field">
                    <label for="profile-goals" class="form-label">What are you working toward?</label>
                    <textarea id="profile-goals" name="goals" class="form-control form-textarea">{{ $profile['goals'] }}</textarea>
                    <p class="form-hint">This is context for the recommendation analysis, not an application essay.</p>
                </div>
            </section>
            --}}

            <div class="profile-actions">
                <div class="profile-actions__buttons">
                    <x-button type="button" variant="ghost" icon="refresh" data-reset-profile>Reset profile</x-button>
                    <x-button type="submit" variant="primary" icon="save">Save profile</x-button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('page-data')
    <x-json-data :data="[
        'profile' => $profile,
        'student' => $student,
    ]" />
@endpush
