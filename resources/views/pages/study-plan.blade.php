@extends('layouts.app')

@section('title', 'My Study Plan')
@section('meta_description', 'A semester study plan with status tracking, save, print, and CSV export.')

@section('content')
    @php
        $initialCourses = count($initialPlan);
        $maxCourses = $studyPlan['max_courses'];
        $remainingCourses = max(0, $maxCourses - $initialCourses);
        $progress = $maxCourses > 0 ? min(100, round(($initialCourses / $maxCourses) * 100, 1)) : 0;
        $initialCodes = array_column($initialPlan, 'code');
        $availableCourses = array_values(array_filter(
            $recommendations,
            fn (array $course): bool => ! in_array($course['code'], $initialCodes, true),
        ));
        $priorityCounts = collect($studyPlan['statuses'])
            ->mapWithKeys(fn (string $status): array => [$status => collect($initialPlan)->where('status', $status)->count()])
            ->all();
        $mandatoryCount = collect($initialPlan)->where('category', 'mandatory')->count();
    @endphp

    <x-page-hero
        title="A semester you can defend."
        subtitle="Shape a load that makes sense academically and practically. Adjust the courses, track the status of each choice, and export a copy for your advisor conversation."
    >
        <x-slot:aside>
            <div class="study-plan-hero__actions">
                <x-button type="button" variant="secondary" icon="printer" data-plan-print>Print</x-button>
                <x-button type="button" variant="secondary" icon="download" data-plan-export>Export CSV</x-button>
            </div>
        </x-slot:aside>
    </x-page-hero>

    <section class="study-plan-summary" aria-label="Study plan summary">
        <div class="page-shell">
            <div class="study-plan-summary__grid">
                <div class="plan-summary-stat">
                    <p class="plan-summary-stat__label">Planned courses</p>
                    <p class="plan-summary-stat__value plan-summary-stat__value--accent">
                        <span data-summary-courses>{{ $initialCourses }}</span>
                    </p>
                    <p class="plan-summary-stat__meta">of {{ $maxCourses }} planning limit</p>
                </div>
                <div class="plan-summary-stat">
                    <p class="plan-summary-stat__label">Priority choices</p>
                    <p class="plan-summary-stat__value"><span data-summary-priority>{{ $priorityCounts['Priority'] ?? 0 }}</span></p>
                    <p class="plan-summary-stat__meta">Marked as priority</p>
                </div>
                <div class="plan-summary-stat">
                    <p class="plan-summary-stat__label">Remaining slots</p>
                    <p class="plan-summary-stat__value"><span data-summary-remaining>{{ $remainingCourses }}</span></p>
                    <p class="plan-summary-stat__meta">Before the {{ $maxCourses }}-course limit</p>
                </div>
                <div class="plan-summary-stat">
                    <p class="plan-summary-stat__label">Mandatory courses</p>
                    <p class="plan-summary-stat__value plan-summary-stat__value--accent"><span data-summary-mandatory>{{ $mandatoryCount }}</span></p>
                    <p class="plan-summary-stat__meta">Required by the curriculum</p>
                </div>
            </div>
        </div>
    </section>

    <section class="study-plan-body" aria-labelledby="plan-table-title">
        <div class="page-shell">
            <div class="study-plan-layout">
                <div class="plan-main">
                    <div class="plan-toolbar">
                        <p class="plan-toolbar__meta" data-plan-state aria-live="polite">
                            No unsaved changes.
                        </p>
                        <div class="plan-toolbar__actions">
                            <x-button type="button" variant="ghost" size="sm" icon="refresh" data-plan-reset>Reset plan</x-button>
                            <x-button type="button" variant="primary" size="sm" icon="save" data-plan-save>Save plan</x-button>
                        </div>
                    </div>

                    <div class="plan-table-panel">
                        <div class="plan-table-wrap">
                            <table class="plan-table">
                                <caption class="visually-hidden" id="plan-table-title">
                                    Semester study plan
                                </caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Course</th>
                                        <th scope="col">Code</th>
                                        <th scope="col">Semester</th>
                                        <th scope="col">Status</th>
                                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody data-plan-body>
                                    @foreach ($initialPlan as $course)
                                        <tr data-plan-row data-code="{{ $course['code'] }}">
                                            <td class="plan-table__course" data-label="Course">
                                                <div class="plan-course-cell">
                                                    <span class="plan-course-cell__index" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                                    <div>
                                                        <span class="plan-course-cell__name">{{ $course['name'] }}</span>
                                                        <span class="plan-course-cell__focus">{{ $course['focus'] }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td data-label="Code"><span class="plan-code">{{ $course['code'] }}</span></td>
                                            <td data-label="Semester"><span class="plan-sks">{{ $course['semester'] ? 'Semester '.$course['semester'] : '—' }}</span></td>
                                            <td data-label="Status">
                                                <select class="form-select status-select" aria-label="Status for {{ $course['name'] }}" data-plan-status>
                                                    @foreach ($studyPlan['statuses'] as $status)
                                                        <option value="{{ $status }}" @selected($course['status'] === $status)>{{ $status }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td class="plan-table__actions" data-label="Actions">
                                                <div class="plan-row-actions">
                                                    <button type="button" class="plan-remove" data-plan-remove aria-label="Remove {{ $course['name'] }} from the plan">
                                                        <x-icon name="trash" :size="14" />
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="plan-table__empty" data-plan-empty>
                            <div class="empty-state" style="border: 0; padding: 2rem 1rem;">
                                <span class="empty-state__icon"><x-icon name="book-open" :size="18" /></span>
                                <p class="body-copy--small">Your plan is empty. Add a recommended course from the sidebar to begin.</p>
                            </div>
                        </div>

                        <div class="plan-footer">
                            <p class="plan-footer__copy">
                                <span data-plan-count>{{ count($initialPlan) }} courses</span> ·
                                <span data-plan-note>No unsaved changes.</span>
                            </p>
                            <p class="plan-footer__total">Total <span data-plan-total>{{ count($initialPlan) }} courses</span></p>
                        </div>
                    </div>

                    <div class="plan-guidance-panel">
                        <div class="plan-guidance-panel__head">
                            <h2 class="plan-side__title">Guidance</h2>
                            <p class="plan-guidance-panel__meta">Checks to make before you save.</p>
                        </div>
                        <div class="plan-guidance">
                            @foreach ($studyPlan['guidance'] as $guidance)
                                <span class="plan-guidance__item">
                                    <x-icon name="check-circle" :size="12" />
                                    {{ $guidance }}
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <p class="print-only" style="margin-top: 1rem; color: #6f6f74; font-size: 0.75rem;">
                        Pathway · semester study plan · generated {{ now()->format('j F Y') }}.
                    </p>
                </div>

                <aside class="plan-sidebar" aria-label="Study plan details">
                    <div class="plan-side">
                        <div class="plan-side__head">
                            <h2 class="plan-side__title">Semester load</h2>
                            <span class="plan-side__value"><span data-side-courses>{{ $initialCourses }}</span>/{{ $maxCourses }} courses</span>
                        </div>
                        <p class="plan-side__copy">Keep the plan at or below {{ $maxCourses }} courses and leave room for project work.</p>
                        <div class="plan-side__meter">
                            <div
                                class="sks-meter"
                                role="progressbar"
                                aria-label="Planned courses"
                                aria-valuemin="0"
                                aria-valuemax="{{ $maxCourses }}"
                                aria-valuenow="{{ $initialCourses }}"
                                data-course-meter
                            >
                                <span class="sks-meter__fill" style="--sks-progress: {{ $progress }}%" data-course-fill></span>
                            </div>
                            <div class="plan-side__meter-meta">
                                <span>0 courses</span>
                                <span>{{ $maxCourses }} courses</span>
                            </div>
                        </div>
                    </div>

                    <div class="plan-side">
                        <div class="plan-side__head">
                            <h2 class="plan-side__title">Status mix</h2>
                            <span class="plan-side__value"><span data-status-count>{{ $initialCourses }}</span> courses</span>
                        </div>
                        <p class="plan-side__copy">The distribution of planned, priority, and backup choices.</p>
                        <div class="workload-bar" aria-hidden="true" data-status-bar></div>
                        <div class="plan-side__meter-meta">
                            <span>Planned · Priority · Backup</span>
                            <span>Status mix</span>
                        </div>
                    </div>

                    <div class="plan-side">
                        <div class="plan-side__head">
                            <h2 class="plan-side__title">Priority mix</h2>
                            <span class="plan-side__value"><span data-priority-count>{{ $priorityCounts['Priority'] ?? 0 }}</span> priority</span>
                        </div>
                        <div class="plan-priority-list">
                            @foreach ($studyPlan['statuses'] as $status)
                                <span class="plan-priority-item">
                                    {{ $status }}
                                    <strong data-priority-count-{{ strtolower($status) }}>{{ $priorityCounts[$status] ?? 0 }}</strong>
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <div class="plan-side">
                        <div class="plan-side__head">
                            <h2 class="plan-side__title">Add a course</h2>
                            <span class="plan-side__value"><span data-picker-count>{{ count($availableCourses) }}</span> available</span>
                        </div>
                        <p class="plan-side__copy">Courses come from the recommendation shortlist.</p>
                        <div class="course-picker" data-course-picker>
                            @forelse ($availableCourses as $course)
                                <div class="course-picker__item" data-picker-item data-code="{{ $course['code'] }}">
                                    <div class="course-picker__main">
                                        <p class="course-picker__name">{{ $course['name'] }}</p>
                                        <p class="course-picker__meta">{{ $course['code'] }} · {{ $course['focus'] }}</p>
                                    </div>
                                    <x-button
                                        type="button"
                                        variant="secondary"
                                        size="xs"
                                        icon="plus"
                                        data-picker-add="{{ $course['code'] }}"
                                    >
                                        Add
                                    </x-button>
                                </div>
                            @empty
                                <p class="course-picker__empty">All recommended courses are already in the plan.</p>
                            @endforelse
                        </div>
                    </div>

                </aside>
            </div>
        </div>
    </section>

    <div class="plan-dock" data-plan-dock hidden>
        <p class="plan-dock__text">
            <span class="plan-dock__dot" aria-hidden="true"></span>
            <span data-plan-dock-note>Unsaved study plan changes</span>
        </p>
        <div class="plan-dock__actions">
            <x-button type="button" variant="ghost" size="sm" data-plan-dock-reset>Reset</x-button>
            <x-button type="button" variant="primary" size="sm" icon="save" data-plan-dock-save>Save</x-button>
        </div>
    </div>
@endsection

@push('dialogs')
    <dialog class="app-dialog" id="reset-plan-dialog" aria-labelledby="reset-plan-dialog-title" data-reset-plan-dialog>
        <div class="dialog-panel">
            <div class="dialog-header">
                <div>
                    <h2 class="dialog-title" id="reset-plan-dialog-title">Reset the study plan?</h2>
                    <p class="dialog-description">This restores the last saved plan and removes any changes you have made since.</p>
                </div>
                <button type="button" class="dialog-close" aria-label="Close reset dialog" data-dialog-close>
                    <x-icon name="close" :size="18" />
                </button>
            </div>
            <div class="dialog-body">
                <p class="body-copy">This only resets your study plan.</p>
            </div>
            <div class="dialog-footer">
                <x-button type="button" variant="secondary" data-dialog-close>Keep my plan</x-button>
                <x-button type="button" variant="primary" icon="refresh" data-reset-plan-confirm>Reset plan</x-button>
            </div>
        </div>
    </dialog>
@endpush

@push('page-data')
    <x-json-data :data="[
        'recommendations' => $recommendations,
        'initialPlan' => $initialPlan,
        'studyPlan' => [
            'max_courses' => $studyPlan['max_courses'],
            'statuses' => $studyPlan['statuses'],
        ],
        'routes' => [
            'studyPlanUpdate' => route('study-plan.update'),
        ],
    ]" />
@endpush
