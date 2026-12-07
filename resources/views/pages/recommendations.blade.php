@extends('layouts.app')

@section('title', 'Recommendations')
@section('meta_description', 'Curriculum-based course recommendations with rationale, comparison, and a study plan.')

@section('content')
    <x-page-hero
        title="A shortlist with a reason behind every course."
        subtitle="Courses are pulled from your active curriculum, filtered against your completed courses, and ranked by your interests and recorded coursework."
    >
        <x-slot:aside>
            <div class="recommendations-hero__aside">
                <div class="recommendations-hero__note">
                    <strong>{{ $summary['model_note'] }}</strong>
                    Average curriculum fit: {{ $summary['profile_alignment'] }}. Always confirm course offerings with your advisor.
                </div>
                <div class="info-note">
                    <x-icon name="info" :size="14" />
                    <span>Adding a course saves it to your study plan.</span>
                </div>
            </div>
        </x-slot:aside>
    </x-page-hero>

    <section class="recommendation-summary" aria-label="Recommendation summary">
        <div class="page-shell">
            <div class="recommendation-summary__grid">
                <div class="summary-stat">
                    <p class="summary-stat__label">Target semester</p>
                    <p class="summary-stat__value">{{ $summary['target_semester'] }}</p>
                    <p class="summary-stat__meta">{{ $academicYear['target_short'] }}</p>
                </div>
                <div class="summary-stat">
                    <p class="summary-stat__label">Courses</p>
                    <p class="summary-stat__value">{{ str_pad($summary['total_courses'], 2, '0', STR_PAD_LEFT) }}</p>
                    <p class="summary-stat__meta">Ranked shortlist</p>
                </div>
                <div class="summary-stat">
                    <p class="summary-stat__label">Mandatory</p>
                    <p class="summary-stat__value summary-stat__value--accent">{{ $summary['mandatory_count'] }}</p>
                    <p class="summary-stat__meta">Required in the curriculum</p>
                </div>
                <div class="summary-stat">
                    <p class="summary-stat__label">Elective</p>
                    <p class="summary-stat__value summary-stat__value--accent">{{ $summary['elective_count'] }}</p>
                    <p class="summary-stat__meta">Optional or concentration courses</p>
                </div>
            </div>
        </div>
    </section>

    <section class="recommendations-body" aria-labelledby="recommendation-list-title">
        <div class="page-shell">
            <h2 class="visually-hidden" id="recommendation-list-title">Recommended courses</h2>

            @if ($completedCourse = session('completed_course'))
                <div class="recommendation-actions">
                    <p role="status">{{ $completedCourse['name'] }} was recorded as taken.</p>
                    @if ($completedCourse['undo_id'])
                        <form method="POST" action="{{ route('recommendations.undo-completed-course', $completedCourse['undo_id']) }}">
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="ghost" size="sm">Undo</x-button>
                        </form>
                    @endif
                </div>
            @elseif (session('recommendation_status'))
                <p role="status">{{ session('recommendation_status') }}</p>
            @endif

            <div class="recommendations-toolbar">
                <div class="filter-bar" role="group" aria-label="Filter recommendations">
                    @foreach ($filters as $filter)
                        <button
                            type="button"
                            class="filter-button"
                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            data-rec-filter="{{ $filter['key'] }}"
                        >
                            {{ $filter['label'] }}
                        </button>
                    @endforeach
                </div>
                <div class="recommendations-toolbar__actions">
                    <p class="recommendations-toolbar__meta" data-rec-count aria-live="polite">
                        Showing {{ count($recommendations) }} of {{ count($recommendations) }} recommendations
                    </p>
                    <x-button type="button" variant="ghost" size="sm" icon="refresh" data-rec-reset>Reset</x-button>
                </div>
            </div>

            <div class="recommendation-list" data-recommendation-list>
                @forelse ($recommendations as $course)
                    <article
                        class="recommendation-row"
                        id="course-{{ $course['course_id'] }}"
                        data-recommendation
                        data-code="{{ $course['code'] }}"
                        data-categories="{{ implode(' ', $course['categories']) }}"
                    >
                        <div class="recommendation-row__layout">
                            <div>
                                <div class="recommendation-row__meta">
                                    <span class="tag">{{ $course['category_label'] }}</span>
                                    <x-priority :priority="$course['priority']" />
                                    <span class="tag">Semester {{ $course['semester'] }}</span>
                                </div>
                                <h3 class="recommendation-row__title">{{ $course['name'] }}</h3>
                                <p class="recommendation-row__focus">
                                    <span>Focus</span>
                                    <strong>{{ $course['focus'] }}</strong>
                                    <span aria-hidden="true">·</span>
                                    <span>{{ $course['career_relevance'] }}</span>
                                </p>
                                <p class="recommendation-row__copy">{{ $course['explanation'] }}</p>
                            </div>

                            <div class="recommendation-row__aside">
                                <div class="recommendation-row__match">
                                    {{ $course['match'] }}%
                                    <span>curriculum fit</span>
                                </div>
                            </div>
                        </div>

                        <div class="recommendation-actions">
                            <x-button
                                type="button"
                                variant="primary"
                                size="sm"
                                icon="plus"
                                data-add-to-plan="{{ $course['code'] }}"
                            >
                                Add to study plan
                            </x-button>
                            <form method="POST" action="{{ route('recommendations.complete-course', $course['course_id']) }}">
                                @csrf
                                <x-button type="submit" variant="secondary" size="sm" aria-label="Mark {{ $course['name'] }} as already taken">
                                    Already taken
                                </x-button>
                            </form>
                            <x-button
                                type="button"
                                variant="secondary"
                                size="sm"
                                icon="columns"
                                aria-pressed="false"
                                data-compare-course="{{ $course['code'] }}"
                            >
                                Compare
                            </x-button>
                            <x-button
                                type="button"
                                variant="ghost"
                                size="sm"
                                icon="external-link"
                                data-course-details="{{ $course['code'] }}"
                            >
                                View details
                            </x-button>
                        </div>
                    </article>
                @empty
                    <p class="body-copy">
                        No recommendations are available. Check that the selected study program has an active curriculum and that you have not completed every remaining course.
                    </p>
                @endforelse
            </div>

            <div class="recommendations-next">
                <p class="recommendations-next__copy">
                    <strong>Ready to shape the semester?</strong>
                    Add courses to the study plan, adjust the load, and export a copy for a conversation with your advisor.
                </p>
                <div class="recommendations-next__actions">
                    <x-button href="{{ route('study-plan') }}" variant="dark" size="sm" icon-after="arrow-right">
                        Open study plan
                    </x-button>
                </div>
            </div>
        </div>
    </section>

    <div class="compare-tray" data-compare-tray hidden>
        <div class="compare-tray__main">
            <span class="compare-tray__label">Compare</span>
            <div class="compare-tray__list" data-compare-list></div>
        </div>
        <div class="compare-tray__actions">
            <x-button type="button" variant="ghost" size="xs" data-compare-clear>Clear</x-button>
            <x-button type="button" variant="dark" size="sm" data-compare-open disabled>Compare selected</x-button>
        </div>
    </div>
@endsection

@push('dialogs')
    <dialog class="app-dialog app-dialog--wide" id="compare-dialog" aria-labelledby="compare-dialog-title" data-compare-dialog>
        <div class="dialog-panel">
            <div class="dialog-header">
                <div>
                    <h2 class="dialog-title" id="compare-dialog-title">Compare courses</h2>
                    <p class="dialog-description">A side-by-side view of the course attributes.</p>
                </div>
                <button type="button" class="dialog-close" aria-label="Close comparison" data-dialog-close>
                    <x-icon name="close" :size="18" />
                </button>
            </div>
            <div class="dialog-body">
                <div class="table-scroll">
                    <table class="data-table compare-table" data-compare-table></table>
                </div>
            </div>
            <div class="dialog-footer">
                <x-button type="button" variant="secondary" data-dialog-close>Close</x-button>
                <x-button type="button" variant="primary" icon="plus" data-compare-add-all>Add all to plan</x-button>
            </div>
        </div>
    </dialog>

    <dialog class="app-dialog app-dialog--medium" id="course-dialog" aria-labelledby="course-dialog-title" data-course-dialog>
        <div class="dialog-panel">
            <div class="dialog-header">
                <div>
                    <h2 class="dialog-title" id="course-dialog-title" data-course-dialog-title>Course details</h2>
                    <p class="dialog-description" data-course-dialog-subtitle></p>
                </div>
                <button type="button" class="dialog-close" aria-label="Close course details" data-dialog-close>
                    <x-icon name="close" :size="18" />
                </button>
            </div>
            <div class="dialog-body" data-course-dialog-body></div>
            <div class="dialog-footer">
                <x-button type="button" variant="secondary" data-dialog-close>Close</x-button>
                <x-button type="button" variant="primary" icon="plus" data-course-dialog-add>Add to plan</x-button>
            </div>
        </div>
    </dialog>
@endpush

@push('page-data')
    <x-json-data :data="[
        'recommendations' => $recommendations,
        'initialPlan' => $initialPlan,
        'studyPlan' => [
            'max_courses' => config('pathway.study_plan.max_courses'),
            'statuses' => config('pathway.study_plan.statuses'),
        ],
        'routes' => [
            'studyPlan' => route('study-plan'),
            'studyPlanUpdate' => route('study-plan.update'),
        ],
    ]" />
@endpush
