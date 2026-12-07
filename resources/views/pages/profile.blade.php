@extends('layouts.app')

@section('title', 'Academic Profile')
@section('meta_description', 'Your study program, completed courses, interests, and experience used by the academic planner.')

@section('content')
    @php
        $defaults = $profile['defaults'];
        $completedCourses = collect($profile['completed_courses']);
        $completedCount = $completedCourses->filter(fn (array $course): bool => $course['grade'] !== 'N/A')->count();
        $inProgressCount = $completedCourses->filter(fn (array $course): bool => $course['grade'] === 'N/A')->count();
        $formatPeriod = function (array $entry): string {
            $start = trim(($entry['start_month'] ?? '').' '.($entry['start_year'] ?? ''));
            $end = trim(($entry['end_month'] ?? '').' '.($entry['end_year'] ?? ''));

            return $start === $end || $end === '' ? $start : $start.' – '.$end;
        };
    @endphp

    <x-page-hero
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
                <p class="profile-aside__copy">A complete profile gives the recommendation engine more context to work with.</p>
                <div class="readiness-meter" role="img" aria-label="Profile readiness: {{ $profile['readiness']['percent'] }} percent">
                    <span class="readiness-meter__fill" style="--readiness: {{ $profile['readiness']['percent'] }}%"></span>
                </div>
                <div class="readiness-list">
                    @foreach ($profile['readiness']['items'] as $item)
                        <span class="readiness-item">
                            <x-icon :name="$item['done'] ? 'check-circle' : 'info'" :size="12" />
                            {{ $item['label'] }}
                        </span>
                    @endforeach
                </div>
            </div>

            <div class="profile-aside__panel">
                <p class="profile-aside__title">Profile snapshot</p>
                <div class="profile-snapshot">
                    <div>
                        <p class="profile-snapshot__value" data-snapshot-gpa>{{ $defaults['gpa'] !== null ? number_format($defaults['gpa'], 2) : '—' }}</p>
                        <p class="profile-snapshot__label">Current GPA</p>
                    </div>
                    <div>
                        <p class="profile-snapshot__value" data-snapshot-semester>{{ str_pad((string) $defaults['current_semester'], 2, '0', STR_PAD_LEFT) }}</p>
                        <p class="profile-snapshot__label">Semester</p>
                    </div>
                    <div>
                        <p class="profile-snapshot__value" data-snapshot-courses>{{ $completedCourses->count() }}</p>
                        <p class="profile-snapshot__label">Completed courses</p>
                    </div>
                    <div>
                        <p class="profile-snapshot__value" data-snapshot-interests>{{ count($profile['interests']) }}</p>
                        <p class="profile-snapshot__label">Interests</p>
                    </div>
                </div>
            </div>

            <div class="profile-aside__panel">
                <p class="profile-aside__title">How this is used</p>
                <p class="profile-aside__copy">
                    Recommendations skip courses you have recorded, follow the active curriculum, and use your interests
                    to rank the remaining courses.
                </p>
                <div class="readiness-list">
                    <span class="readiness-item"><x-icon name="database" :size="12" /> Course history &amp; grades</span>
                    <span class="readiness-item"><x-icon name="target" :size="12" /> Interest alignment</span>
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

                <div class="form-grid form-grid--two">
                    <div class="field form-grid__full">
                        <label for="profile-name" class="form-label">Full name</label>
                        <input
                            id="profile-name"
                            name="name"
                            type="text"
                            class="form-control"
                            value="{{ $defaults['name'] }}"
                            placeholder="Your name"
                            autocomplete="name"
                        >
                        <p class="form-hint">Used for the header and advisor exports.</p>
                    </div>
                    <div class="field">
                        <label for="study-program" class="form-label">Study program</label>
                        <select id="study-program" name="study_program_id" class="form-control form-select" aria-describedby="study-program-hint">
                            <option value="" @selected(!$defaults['study_program_id'])>Choose your study program</option>
                            @foreach ($profile['programs'] as $program)
                                <option value="{{ $program['id'] }}" @selected($program['id'] === $defaults['study_program_id'])>
                                    {{ $program['name'] }}
                                </option>
                            @endforeach
                        </select>
                        <p class="form-hint" id="study-program-hint">
                            Save your study program to open recommendations.
                        </p>
                    </div>
                    <div class="field">
                        <label for="current-semester" class="form-label">Current semester</label>
                        <select id="current-semester" name="current_semester" class="form-control form-select" data-profile-semester>
                            @foreach ($profile['semesters'] as $semester)
                                <option value="{{ $semester }}" @selected((string) $semester === (string) $defaults['current_semester'])>
                                    Semester {{ $semester }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="academic-year" class="form-label">Academic year</label>
                        <select id="academic-year" name="academic_year" class="form-control form-select">
                            @foreach (config('pathway.profile.academic_years') as $year)
                                <option value="{{ $year }}" @selected($year === $defaults['academic_year'])>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="profile-cohort-year" class="form-label">Cohort year</label>
                        <input
                            id="profile-cohort-year"
                            name="cohort_year"
                            type="number"
                            class="form-control"
                            min="2000"
                            max="2100"
                            value="{{ $defaults['cohort_year'] }}"
                            placeholder="e.g. 2024"
                        >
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
                            value="{{ $defaults['gpa'] }}"
                            placeholder="3.50"
                            data-profile-gpa
                        >
                        <p class="form-hint">Optional. Leave blank if you do not want to record it.</p>
                    </div>
                </div>
            </section>

            <section class="form-section" aria-labelledby="profile-courses-title">
                <div class="form-section__head">
                    <span class="form-section__number" aria-hidden="true">02</span>
                    <div>
                        <h2 class="form-section__title" id="profile-courses-title">Completed courses</h2>
                        <p class="form-section__desc">Search courses from every study program and record the ones you have taken.</p>
                    </div>
                </div>

                <div class="field">
                    <label for="course-search" class="form-label">Add a completed course</label>
                    <div class="course-combobox">
                        <input
                            id="course-search"
                            type="text"
                            class="form-control"
                            placeholder="Search by course name"
                            autocomplete="off"
                            role="combobox"
                            aria-autocomplete="list"
                            aria-expanded="false"
                            aria-controls="course-suggestions"
                            data-course-search
                        >
                        <div class="course-suggestions" id="course-suggestions" role="listbox" aria-label="Course suggestions" hidden data-course-suggestions></div>
                    </div>
                    <p class="form-hint">Courses from other study programs can be added. Duplicate courses are ignored.</p>
                </div>

                <div class="completed-course-list table-scroll" style="margin-top: 1rem;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Course</th>
                                <th scope="col">Semester</th>
                                <th scope="col">Grade</th>
                                <th scope="col"><span class="visually-hidden">Remove</span></th>
                            </tr>
                        </thead>
                        <tbody data-completed-courses>
                            @foreach ($profile['completed_courses'] as $course)
                                <tr data-course-id="{{ $course['course_id'] }}" data-course-code="{{ $course['code'] }}">
                                    <td>
                                        <span class="course-cell__name">{{ $course['name'] }}</span>
                                    </td>
                                    <td>
                                        <select class="form-select semester-select" aria-label="Semester for {{ $course['name'] }}" data-course-semester>
                                            @foreach ($profile['semesters'] as $semester)
                                                <option value="{{ $semester }}" @selected($semester === $course['semester'])>{{ $semester }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select class="form-select grade-select" aria-label="Grade for {{ $course['name'] }}" data-course-grade>
                                            @foreach (array_keys($profile['grades']) as $grade)
                                                <option value="{{ $grade }}" @selected($grade === $course['grade'])>{{ $grade === 'N/G' ? 'No grade' : $grade }}</option>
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
                    {{ $completedCourses->count() }} courses · {{ $completedCount }} completed, {{ $inProgressCount }} in progress.
                </p>
                <p class="form-hint">N/A marks a course that is currently in progress.</p>
            </section>

            <section class="form-section" aria-labelledby="profile-interests-title">
                <div class="form-section__head">
                    <span class="form-section__number" aria-hidden="true">03</span>
                    <div>
                        <h2 class="form-section__title" id="profile-interests-title">Interests</h2>
                        <p class="form-section__desc">What do you want to go deeper into?</p>
                    </div>
                </div>

                <div class="field">
                    <label for="profile-interests" class="form-label">Interests</label>
                    <input
                        id="profile-interests"
                        name="interests"
                        type="text"
                        class="form-control"
                        value="{{ implode(', ', $profile['interests']) }}"
                        placeholder="e.g. data analytics, enterprise systems, product design"
                        data-profile-interests
                    >
                    <p class="form-hint">Separate interests with commas. These influence how recommended courses are ranked; they do not change curriculum requirements.</p>
                </div>
            </section>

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
                        <article class="experience-entry" data-experience-entry data-experience-index="{{ $loop->index }}">
                            <div class="experience-entry__main">
                                <span class="experience-entry__icon" aria-hidden="true">
                                    <x-icon name="layers" :size="14" />
                                </span>
                                <div>
                                    <p class="experience-entry__type">{{ $entry['type'] }}</p>
                                    <h3 class="experience-entry__title">{{ $entry['title'] }}</h3>
                                    <p class="experience-entry__meta">{{ $entry['organization'] }} · {{ $formatPeriod($entry) }}</p>
                                    @if ($entry['description'])
                                        <p class="experience-entry__description">{{ $entry['description'] }}</p>
                                    @endif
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

                <div class="experience-actions">
                    <x-button
                        type="button"
                        variant="secondary"
                        size="sm"
                        icon="plus"
                        aria-expanded="false"
                        aria-controls="add-experience-panel"
                        data-experience-open
                    >
                        Add experience
                    </x-button>
                </div>

                <div class="add-experience-panel" id="add-experience-panel" data-experience-panel hidden>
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
                    <div class="add-experience-panel__actions">
                        <x-button type="button" variant="ghost" size="sm" data-experience-cancel>
                            Cancel
                        </x-button>
                        <x-button type="button" variant="secondary" size="sm" icon="plus" data-add-experience>
                            Add entry
                        </x-button>
                    </div>
                </div>
            </section>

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
        'routes' => [
            'profile' => route('profile.update'),
        ],
    ]" />
@endpush
