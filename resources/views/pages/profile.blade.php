@extends('layouts.app')

@section('title', 'Profile & Curriculum')
@section('meta_description', 'Choose your study program, map your curriculum, and record completed courses in one place.')
@section('body_class', 'page-profile page-curriculum-workspace')

@section('content')
    @php
        $defaults = $profile['defaults'];
        $counts = $curriculum['counts'];
        $nodesBySemester = collect($curriculum['nodes'])->groupBy('semester');
        $semesters = collect($curriculum['semesters']);
        $gradeOptions = array_keys($profile['grades']);
        $gradeLabel = fn (string $grade): string => match ($grade) {
            'N/G' => 'No grade',
            'N/A' => 'In progress',
            default => $grade,
        };
        $radius = 42;
        $circumference = 2 * M_PI * $radius;
        $progressOffset = $circumference * (1 - ($counts['progress'] / 100));
        $completedCount = collect($profile['completed_courses'])->count();
    @endphp

    <x-page-hero
        title="One place for your profile and your curriculum."
        subtitle="Choose your study program, mark the courses you have already taken, and watch the rest of your degree take shape."
    >
        <x-slot:aside>
            <div class="cw-hero">
                <div class="cw-hero__ring">
                    <svg viewBox="0 0 100 100" aria-hidden="true">
                        <circle class="cw-hero__track" cx="50" cy="50" r="{{ $radius }}" />
                        <circle
                            class="cw-hero__value"
                            cx="50"
                            cy="50"
                            r="{{ $radius }}"
                            style="stroke-dasharray: {{ $circumference }}; stroke-dashoffset: {{ $progressOffset }};"
                        />
                    </svg>
                    <div class="cw-hero__ring-label">
                        <strong data-curriculum-progress>{{ $counts['progress'] }}%</strong>
                        <span>recorded</span>
                    </div>
                </div>
                <dl class="cw-hero__stats">
                    <div>
                        <dt>Courses recorded</dt>
                        <dd><span data-curriculum-completed>{{ $counts['completed'] }}</span> / {{ $counts['courses'] }}</dd>
                    </div>
                    <div>
                        <dt>Elective slots</dt>
                        <dd><span data-curriculum-selected>{{ $counts['selected_electives'] }}</span> of {{ $counts['elective'] }}</dd>
                    </div>
                    <div>
                        <dt>Curriculum</dt>
                        <dd data-curriculum-program>{{ $curriculum['program'] }}</dd>
                    </div>
                </dl>
            </div>
        </x-slot:aside>
    </x-page-hero>

    <div class="page-shell cw-shell">
        <form class="cw-form" id="profile-form" data-profile-form>
            <section class="cw-toolbar" aria-labelledby="profile-details-title">
                <div class="cw-toolbar__intro">
                    <p class="cw-eyebrow">Profile setup</p>
                    <h2 id="profile-details-title">Set up your study profile.</h2>
                    <p>Your program sets the curriculum below. Semester and cohort year keep your progress aligned.</p>
                </div>

                <div class="cw-fields">
                    <div class="cw-field cw-field--half">
                        <label class="cw-label" for="profile-name">Full name</label>
                        <input
                            id="profile-name"
                            name="name"
                            type="text"
                            class="cw-control"
                            value="{{ $defaults['name'] }}"
                            placeholder="Your name"
                            autocomplete="name"
                        >
                    </div>

                    <div class="cw-field cw-field--half">
                        <label class="cw-label" for="study-program">Study program</label>
                        <select
                            id="study-program"
                            name="study_program_id"
                            class="cw-control cw-select"
                            aria-describedby="study-program-hint"
                            data-profile-program
                        >
                            <option value="" @selected(! $defaults['study_program_id'])>Choose a study program</option>
                            @foreach ($profile['programs'] as $program)
                                <option value="{{ $program['id'] }}" @selected($program['id'] === $defaults['study_program_id'])>
                                    {{ $program['name'] }}
                                </option>
                            @endforeach
                        </select>
                        <p class="cw-hint" id="study-program-hint">The curriculum updates as soon as you choose.</p>
                    </div>

                    <div class="cw-field">
                        <label class="cw-label" for="target-semester">Target semester</label>
                        <select id="target-semester" name="target_semester" class="cw-control cw-select" data-profile-target>
                            @foreach ($profile['semesters'] as $semester)
                                <option value="{{ $semester }}" @selected((string) $semester === (string) $defaults['target_semester'])>
                                    Semester {{ $semester }}
                                </option>
                            @endforeach
                        </select>
                    </div>


                    <div class="cw-field">
                        <label class="cw-label" for="profile-cohort-year">Cohort year</label>
                        <input
                            id="profile-cohort-year"
                            name="cohort_year"
                            type="number"
                            class="cw-control"
                            min="2000"
                            max="2100"
                            value="{{ $defaults['cohort_year'] }}"
                            placeholder="2024"
                        >
                    </div>

                    <div class="cw-field">
                        <label class="cw-label" for="profile-gpa">Current GPA</label>
                        <input
                            id="profile-gpa"
                            name="gpa"
                            type="number"
                            class="cw-control"
                            min="0"
                            max="4"
                            step="0.01"
                            value="{{ $defaults['gpa'] }}"
                            placeholder="3.50"
                            data-profile-gpa
                        >
                    </div>
                </div>
            </section>

            <section class="cw-board" aria-labelledby="curriculum-board-title">
                <header class="cw-board__head">
                    <div>
                        <p class="cw-eyebrow">Curriculum map</p>
                        <h2 id="curriculum-board-title" data-curriculum-title>{{ $curriculum['label'] }}</h2>
                        <p class="cw-board__subtitle" data-curriculum-subtitle>
                            {{ $curriculum['program'] }} · {{ $counts['courses'] }} course slots · {{ $counts['semesters'] }} semesters
                        </p>
                    </div>
                    <div class="cw-board__counts">
                        <span><strong data-curriculum-completed>{{ $counts['completed'] }}</strong> recorded</span>
                        <span><strong>{{ $counts['mandatory'] }}</strong> mandatory</span>
                        <span><strong>{{ $counts['elective'] }}</strong> elective</span>
                    </div>
                </header>

                <div class="cw-board__legend">
                    <span><span class="cw-dot cw-dot--done"></span> Recorded</span>
                    <span><span class="cw-dot cw-dot--empty"></span> Not yet</span>
                    <span><x-icon name="swap" :size="14" /> Replace an elective</span>
                    <p>Click a course to mark it taken. Click an elective slot to choose the actual course.</p>
                </div>

                <div class="cw-semesters" data-curriculum-board>
                    @foreach ($semesters as $semester)
                        @php
                            $semesterNodes = $nodesBySemester->get($semester['number'], collect());
                            $recorded = $semesterNodes->where('completed', true)->count();
                        @endphp
                        <section
                            @class(['cw-semester', 'is-current' => $semester['state'] === 'current', 'is-past' => $semester['state'] === 'past'])
                            data-semester="{{ $semester['number'] }}"
                        >
                            <header class="cw-semester__head">
                                <div>
                                    <h3>{{ $semester['label'] }}</h3>
                                    <span>{{ $semester['term'] }}</span>
                                </div>
                                <span class="cw-semester__count" data-semester-count>{{ $recorded }}/{{ $semesterNodes->count() }}</span>
                            </header>

                            <div class="cw-semester__courses">
                                @forelse ($semesterNodes as $node)
                                    <div
                                        @class([
                                            'cw-course',
                                            'is-completed' => $node['completed'],
                                            'is-elective' => $node['is_elective'],
                                            'has-selection' => $node['has_selection'],
                                        ])
                                        data-node-id="{{ $node['id'] }}"
                                        data-node-course-id="{{ $node['course_id'] }}"
                                    >
                                        <button
                                            type="button"
                                            class="cw-course__toggle"
                                            data-toggle-course
                                            aria-pressed="{{ $node['completed'] ? 'true' : 'false' }}"
                                        >
                                            <span class="cw-course__check"><x-icon name="check" :size="12" /></span>
                                            <span class="cw-course__copy">
                                                <span class="cw-course__name">{{ $node['name'] }}</span>
                                                @if ($node['is_elective'])
                                                    <span class="cw-course__meta">
                                                        <span class="cw-course__tag">
                                                            Elective{{ $node['slot_count'] > 1 ? ' '.$node['slot'].' of '.$node['slot_count'] : '' }}
                                                        </span>
                                                    </span>
                                                @endif
                                            </span>
                                        </button>
                                        @if ($node['is_elective'])
                                            <button
                                                type="button"
                                                class="cw-course__swap"
                                                data-swap-elective
                                                aria-label="Replace elective slot {{ $node['name'] }}"
                                                title="Replace elective slot"
                                            >
                                                <x-icon name="swap" :size="14" />
                                            </button>
                                        @endif
                                    </div>
                                @empty
                                    <p class="cw-semester__empty">No courses in this semester.</p>
                                @endforelse
                            </div>
                        </section>
                    @endforeach
                </div>

                <div class="cw-board-empty" data-curriculum-empty @if ($counts['courses'] > 0) hidden @endif>
                    <span class="cw-board-empty__icon"><x-icon name="graduation-cap" :size="22" /></span>
                    <div>
                        <h3>Choose a study program to open your curriculum.</h3>
                        <p>The curriculum map, elective slots, and progress follow the program selected above.</p>
                    </div>
                </div>
            </section>

            <div class="cw-lower">
                <section class="cw-panel cw-panel--courses" aria-labelledby="recorded-courses-title">
                    <header class="cw-panel__head">
                        <div>
                            <p class="cw-eyebrow">Your record</p>
                            <h2 id="recorded-courses-title">Recorded courses</h2>
                            <p>Courses you marked on the board appear here. Add transfer or cross-program courses with the search below.</p>
                        </div>
                        <span class="cw-panel__badge" data-course-count>{{ $completedCount }} {{ $completedCount === 1 ? 'course' : 'courses' }}</span>
                    </header>

                    <div class="cw-search">
                        <label class="cw-label" for="course-search">Add a course you have taken</label>
                        <div class="cw-combobox">
                            <span class="cw-combobox__icon"><x-icon name="search" :size="16" /></span>
                            <input
                                id="course-search"
                                type="text"
                                class="cw-control"
                                placeholder="Search by course name or code"
                                autocomplete="off"
                                role="combobox"
                                aria-autocomplete="list"
                                aria-expanded="false"
                                aria-controls="course-suggestions"
                                data-course-search
                            >
                            <div class="cw-suggestions" id="course-suggestions" role="listbox" aria-label="Course suggestions" hidden data-course-suggestions></div>
                        </div>
                        <p class="cw-hint">External courses are allowed. Courses already in your record are filtered out.</p>
                    </div>

                    <div class="cw-table-wrap">
                        <table class="cw-table">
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
                                    <tr
                                        data-course-id="{{ $course['course_id'] }}"
                                        data-curriculum-course-id="{{ $course['curriculum_course_id'] }}"
                                        data-course-code="{{ $course['code'] }}"
                                        data-course-name="{{ $course['name'] }}"
                                    >
                                        <td>
                                            <div class="cw-table__course">
                                                <span class="cw-table__name">{{ $course['name'] }}</span>
                                                @if (! $course['curriculum_course_id'])
                                                    <span class="cw-table__meta"><span class="cw-chip">External</span></span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <select class="cw-control cw-select cw-select--compact" aria-label="Semester for {{ $course['name'] }}" data-course-semester>
                                                @foreach ($profile['semesters'] as $semester)
                                                    <option value="{{ $semester }}" @selected($semester === $course['semester'])>{{ $semester }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select class="cw-control cw-select cw-select--compact" aria-label="Grade for {{ $course['name'] }}" data-course-grade>
                                                @foreach ($gradeOptions as $grade)
                                                    <option value="{{ $grade }}" @selected($grade === $course['grade'])>{{ $gradeLabel($grade) }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="cw-table__action">
                                            <button type="button" class="cw-icon-button" data-remove-course aria-label="Remove {{ $course['name'] }}">
                                                <x-icon name="trash" :size="14" />
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="cw-table__empty" data-course-empty @if ($completedCount > 0) hidden @endif>
                            <span><x-icon name="book-open" :size="20" /></span>
                            <p>No courses recorded yet. Click courses on the board or search above.</p>
                        </div>
                    </div>

                    <p class="cw-hint" data-course-total aria-live="polite">
                        {{ $completedCount }} {{ $completedCount === 1 ? 'course' : 'courses' }} · grades can be updated above.
                    </p>
                </section>

                <aside class="cw-panel cw-guide" aria-labelledby="curriculum-guide-title">
                    <p class="cw-eyebrow">How it works</p>
                    <h2 id="curriculum-guide-title">A curriculum you can read.</h2>
                    <ol class="cw-guide__steps">
                        <li>
                            <span>01</span>
                            <div>
                                <h3>Choose your program</h3>
                                <p>The board switches to that program’s active curriculum immediately.</p>
                            </div>
                        </li>
                        <li>
                            <span>02</span>
                            <div>
                                <h3>Mark what is done</h3>
                                <p>Each click records a course, its semester, and a grade you can refine.</p>
                            </div>
                        </li>
                        <li>
                            <span>03</span>
                            <div>
                                <h3>Replace elective slots</h3>
                                <p>Search the catalog to put a real course into a concentration or elective slot.</p>
                            </div>
                        </li>
                    </ol>
                    <div class="cw-guide__note">
                        <x-icon name="info" :size="16" />
                        <p>Changes stay in the browser until you save. The planner uses the saved record.</p>
                    </div>
                </aside>
            </div>

            <div class="cw-savebar">
                <p class="cw-savebar__status" data-save-status>All changes saved.</p>
                <div class="cw-savebar__actions">
                    <x-button type="button" variant="ghost" icon="trash" class="button-danger-text" data-reset-all>Reset all</x-button>
                    <x-button type="button" variant="ghost" icon="refresh" data-reset-profile>Reset changes</x-button>
                    <x-button type="submit" variant="primary" icon="save" data-save-profile>Save profile</x-button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('dialogs')
    <x-reset-all-dialog />
    <dialog class="cw-dialog" data-elective-dialog aria-labelledby="elective-dialog-title">
        <div class="cw-dialog__panel">
            <header class="cw-dialog__head">
                <div>
                    <p class="cw-eyebrow">Elective replacement</p>
                    <h2 id="elective-dialog-title" data-elective-title>Choose a course</h2>
                    <p data-elective-subtitle>Pick the actual course that fills this slot.</p>
                </div>
                <button type="button" class="cw-icon-button" data-dialog-close aria-label="Close elective search">
                    <x-icon name="close" :size="16" />
                </button>
            </header>

            <div class="cw-dialog__body">
                <div class="cw-combobox">
                    <span class="cw-combobox__icon"><x-icon name="search" :size="16" /></span>
                    <input
                        type="search"
                        class="cw-control"
                        placeholder="Search the course catalog"
                        autocomplete="off"
                        data-elective-search
                        aria-label="Search the course catalog"
                    >
                </div>
                <div class="cw-dialog__results" data-elective-results></div>
                <p class="cw-dialog__empty" data-elective-empty hidden>No matching course in the catalog. Try another name or code.</p>
            </div>

            <footer class="cw-dialog__foot">
                <button type="button" class="cw-text-button" data-elective-clear hidden>Use the placeholder slot</button>
                <x-button type="button" variant="ghost" data-dialog-close>Cancel</x-button>
            </footer>
        </div>
    </dialog>
@endpush

@push('page-data')
    <x-json-data :data="[
        'profile' => $profile,
        'curriculum' => $curriculum,
        'student' => $student,
        'routes' => [
            'profile' => route('profile.update'),
            'curriculum' => route('profile.curriculum'),
        ],
    ]" />
@endpush
