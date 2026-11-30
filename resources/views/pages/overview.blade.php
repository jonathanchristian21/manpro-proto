@extends('layouts.app')

@section('title', 'Overview')
@section('meta_description', 'An overview of your study program, curriculum progress, recommended courses, and semester pathway.')

@section('content')
    @php
        $semesters = collect($overview['semesters']);
        $maxCourses = max(1, (int) $semesters->max('total'));
        $plotLeft = 54;
        $plotRight = 536;
        $plotTop = 28;
        $plotBottom = 244;
        $barStep = ($plotRight - $plotLeft) / max(1, $semesters->count());
        $barWidth = 30;
        $gridStep = max(1, (int) ceil($maxCourses / 4));
        $gridValues = [];
        for ($value = 0; $value <= $maxCourses; $value += $gridStep) {
            $gridValues[] = $value;
        }
        if (end($gridValues) !== $maxCourses) {
            $gridValues[] = $maxCourses;
        }
        $plotY = fn (int $value): float => $plotBottom - (($value / $maxCourses) * ($plotBottom - $plotTop));
        $curriculumName = $overview['curriculum']?->name ?? 'Active curriculum';
    @endphp

    <section class="overview-hero">
        <div class="page-shell">
            <div class="overview-hero__grid">
                <div>
                    <h1 class="overview-hero__title">See the shape of your degree before you choose.</h1>
                    <p class="overview-hero__lede">
                        Pathway reads your study program's curriculum, your recorded courses, and your interests
                        to turn the whole degree into a plan you can actually follow.
                    </p>
                    <div class="overview-hero__actions">
                        <x-button href="{{ route('recommendations') }}" variant="primary" icon-after="arrow-right">
                            Explore recommendations
                        </x-button>
                        <x-button href="{{ route('pathways') }}" variant="secondary">
                            View course pathways
                        </x-button>
                    </div>
                    <div class="overview-hero__micro">
                        <span><x-icon name="database" :size="12" /> {{ $meta['record_count'] }}</span>
                        <span><x-icon name="calendar" :size="12" /> {{ $curriculumName }}</span>
                        <span><x-icon name="book-open" :size="12" /> {{ $overview['totalCourses'] }} curriculum courses</span>
                    </div>
                </div>

                <div class="overview-hero__visual">
                    <div class="overview-hero__visual-note">
                        <span>{{ $student['program_code'] }} · Semester {{ $student['semester'] }}</span>
                        <span>{{ $overview['completedCount'] }} of {{ $overview['totalCourses'] }} courses recorded</span>
                    </div>

                    <div class="sks-chart">
                        <div class="sks-chart__top">
                            <span class="sks-chart__title">Curriculum courses by semester</span>
                            <span class="sks-chart__period">{{ $curriculumName }}</span>
                        </div>

                        <div class="sks-chart__canvas">
                            <svg class="sks-chart__svg" viewBox="0 0 560 300" role="img" aria-labelledby="overview-chart-title overview-chart-desc">
                                <title id="overview-chart-title">Curriculum courses by semester</title>
                                <desc id="overview-chart-desc">
                                    @foreach ($semesters as $semester)
                                        Semester {{ $semester['semester'] }} has {{ $semester['total'] }} courses, {{ $semester['completed'] }} recorded.@if (! $loop->last) @endif
                                    @endforeach
                                </desc>

                                <g class="sks-chart__grid" aria-hidden="true">
                                    @foreach ($gridValues as $gridValue)
                                        <line x1="{{ $plotLeft }}" y1="{{ $plotY($gridValue) }}" x2="{{ $plotRight }}" y2="{{ $plotY($gridValue) }}" />
                                    @endforeach
                                </g>

                                <g class="sks-chart__axis" aria-hidden="true">
                                    @foreach ($gridValues as $gridValue)
                                        <text x="{{ $plotLeft - 10 }}" y="{{ $plotY($gridValue) + 3 }}" text-anchor="end">{{ $gridValue }}</text>
                                    @endforeach
                                    @foreach ($semesters as $index => $point)
                                        <text x="{{ $plotLeft + ($index * $barStep) + ($barStep / 2) }}" y="266" text-anchor="middle">S{{ $point['semester'] }}</text>
                                    @endforeach
                                    <text x="{{ $plotLeft - 10 }}" y="{{ $plotTop - 12 }}" text-anchor="end">Courses</text>
                                </g>

                                @foreach ($semesters as $index => $point)
                                    @php
                                        $barX = $plotLeft + ($index * $barStep) + (($barStep - $barWidth) / 2);
                                        $barY = $plotY($point['total']);
                                        $barHeight = max(2, $plotBottom - $barY);
                                    @endphp
                                    <g class="sks-chart__bar-group sks-chart__bar-group--{{ $point['state'] }}" style="--bar-index: {{ $index }};">
                                        <rect
                                            class="sks-chart__bar sks-chart__bar--{{ $point['state'] }}"
                                            x="{{ $barX }}"
                                            y="{{ $barY }}"
                                            width="{{ $barWidth }}"
                                            height="{{ $barHeight }}"
                                            rx="5"
                                        />
                                        <text class="sks-chart__value" x="{{ $barX + ($barWidth / 2) }}" y="{{ $barY - 7 }}" text-anchor="middle">
                                            {{ $point['completed'] }}/{{ $point['total'] }}
                                        </text>
                                    </g>
                                @endforeach
                            </svg>
                        </div>

                        <div class="sks-chart__legend">
                            <span class="sks-chart__legend-item">
                                <span class="sks-chart__swatch sks-chart__swatch--completed" aria-hidden="true"></span>
                                Past semester
                            </span>
                            <span class="sks-chart__legend-item">
                                <span class="sks-chart__swatch sks-chart__swatch--current" aria-hidden="true"></span>
                                Current semester
                            </span>
                            <span class="sks-chart__legend-item">
                                <span class="sks-chart__swatch sks-chart__swatch--planned" aria-hidden="true"></span>
                                Upcoming semester
                            </span>
                            <span class="sks-chart__legend-item">Label = recorded / curriculum courses</span>
                        </div>

                        <div class="sks-chart__insight">
                            <span class="sks-chart__insight-mark" aria-hidden="true"></span>
                            <p>
                                @if ($overview['completedCount'] > 0)
                                    <strong>{{ $overview['completedCount'] }} of {{ $overview['totalCourses'] }} curriculum courses are recorded.</strong>
                                    That is {{ $overview['progress'] }}% of {{ $curriculumName }}. Add more completed courses in your profile to sharpen the recommendations.
                                @else
                                    <strong>No completed courses recorded yet.</strong>
                                    Add your completed courses in the profile so the planner can skip them and recommend what comes next.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="academic-overview section-space" aria-labelledby="academic-overview-title">
        <div class="page-shell">
            <div class="academic-overview__head">
                <div>
                    <h2 class="section-title" id="academic-overview-title">A clear read on where you stand.</h2>
                </div>
                <p class="academic-overview__meta">
                    <span class="academic-overview__meta-dot" aria-hidden="true"></span>
                    {{ $student['program'] }} · {{ $academicYear['short'] }}
                </p>
            </div>

            <div class="academic-metrics">
                @foreach ($overview['metrics'] as $metric)
                    <x-metric
                        :label="$metric['label']"
                        :value="$metric['value']"
                        :unit="$metric['unit']"
                        :note="$metric['note']"
                        :progress="$metric['progress']"
                    />
                @endforeach
            </div>
        </div>
    </section>

    <section class="overview-recommendations" aria-labelledby="overview-recommendations-title">
        <div class="page-shell">
            <x-section-heading
                title="A shortlist tied to your curriculum."
                description="Courses are pulled from the active curriculum, filtered against what you have completed, and ranked by your interests and recorded coursework."
                heading-id="overview-recommendations-title"
            >
                <x-slot:aside>
                    <a href="{{ route('recommendations') }}" class="text-link">
                        All recommendations
                        <x-icon name="arrow-right" :size="15" />
                    </a>
                </x-slot:aside>
            </x-section-heading>

            <div class="preview-list">
                @forelse ($overview['recommendationPreview'] as $course)
                    <article class="preview-course">
                        <span class="preview-course__index" aria-hidden="true">0{{ $loop->iteration }}</span>
                        <div>
                            <div class="preview-course__meta">
                                <x-priority :priority="$course['priority']" />
                            </div>
                            <h3 class="preview-course__title">{{ $course['name'] }}</h3>
                            <p class="preview-course__copy">{{ $course['explanation'] }}</p>
                        </div>
                        <p class="preview-course__copy preview-course__focus">{{ $course['focus'] }}</p>
                        <div class="preview-course__aside">
                            <span class="preview-course__match">{{ $course['match'] }}% fit</span>
                            <a href="{{ route('recommendations') }}#{{ $course['code'] }}" class="text-link">
                                Details
                                <x-icon name="arrow-up-right" :size="14" />
                            </a>
                        </div>
                    </article>
                @empty
                    <p class="body-copy">No recommendations yet. Add your study program and completed courses in the profile, or confirm that the program has an active curriculum.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="overview-pathway" aria-labelledby="overview-pathway-title">
        <div class="page-shell">
            <x-section-heading
                title="Eight semesters, designed as a sequence."
                description="A curriculum reads best as a sequence. This compact view shows one representative course from each semester in your program."
                heading-id="overview-pathway-title"
            >
                <x-slot:aside>
                    <x-button href="{{ route('pathways') }}" variant="secondary" size="sm" icon-after="arrow-right">
                        Open pathway explorer
                    </x-button>
                </x-slot:aside>
            </x-section-heading>

            <div class="pathway-preview" style="margin-top: 2rem;">
                <div class="pathway-preview__inner scroll-x">
                    <div class="pathway-preview__track">
                        @foreach ($overview['previewPathway'] as $step)
                            <div @class(['pathway-step', 'pathway-step--active' => $step['semester'] === $student['semester']])>
                                <span class="pathway-step__semester">Semester {{ $step['semester'] }}</span>
                                <p class="pathway-step__name">{{ $step['name'] }}</p>
                                <span class="pathway-step__tone">
                                    {{ $step['semester'] === $student['semester'] ? 'Current semester' : ucfirst($step['tone']) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="overview-pathway__footer">
                <p class="overview-pathway__note">
                    <x-icon name="info" :size="12" />
                    {{ $student['cohort'] }} · {{ $curriculumName }} · {{ $overview['totalCourses'] }} courses.
                </p>
                <a href="{{ route('study-plan') }}" class="text-link">
                    Plan your next semester
                    <x-icon name="arrow-right" :size="15" />
                </a>
            </div>
        </div>
    </section>

    <section class="closing-cta" aria-labelledby="closing-cta-title">
        <div class="page-shell closing-cta__inner">
            <div>
                <h2 class="closing-cta__title" id="closing-cta-title">Turn a list of courses into a deliberate plan.</h2>
                <p class="closing-cta__copy">
                    Explore the recommendations, check how the curriculum sequences your courses, then shape a semester
                    plan that fits your goals and your week.
                </p>
            </div>
            <div>
                <div class="closing-cta__actions">
                    <x-button href="{{ route('study-plan') }}" variant="white" icon-after="arrow-right">
                        Open my study plan
                    </x-button>
                    <x-button href="{{ route('recommendations') }}" variant="on-dark">
                        Review recommendations
                    </x-button>
                </div>
                <p class="closing-cta__note">{{ $student['cohort'] }} · Semester {{ $student['semester'] }} · {{ $overview['totalCourses'] }} curriculum courses.</p>
            </div>

            <svg class="closing-cta__pattern" viewBox="0 0 520 520" fill="none" aria-hidden="true">
                <g stroke="rgb(255 255 255 / 0.14)" stroke-width="1">
                    <circle cx="260" cy="260" r="80" />
                    <circle cx="260" cy="260" r="140" />
                    <circle cx="260" cy="260" r="200" />
                    <circle cx="260" cy="260" r="250" />
                    <path d="M0 260h520" />
                    <path d="M260 0v520" />
                    <path d="M84 84 436 436" />
                    <path d="M436 84 84 436" />
                </g>
                <circle cx="260" cy="120" r="4" fill="rgb(255 255 255 / 0.55)" />
                <circle cx="400" cy="260" r="4" fill="rgb(255 255 255 / 0.55)" />
                <circle cx="260" cy="400" r="4" fill="rgb(255 255 255 / 0.55)" />
                <circle cx="120" cy="260" r="4" fill="rgb(255 255 255 / 0.55)" />
            </svg>
        </div>
    </section>
@endsection
