@extends('layouts.app')

@section('title', 'Overview')
@section('meta_description', 'An illustrative overview of Jonathan Santoso’s academic journey, recommended courses, and eight-semester pathway.')

@section('content')
    @php
        $graduationSks = (int) $meta['graduation_sks'];
        $sksSeries = [
            ['semester' => 1, 'value' => 20, 'state' => 'completed'],
            ['semester' => 2, 'value' => 40, 'state' => 'completed'],
            ['semester' => 3, 'value' => 59, 'state' => 'completed'],
            ['semester' => 4, 'value' => 79, 'state' => 'completed'],
            ['semester' => 5, 'value' => 97, 'state' => 'current'],
            ['semester' => 6, 'value' => 117, 'state' => 'planned'],
            ['semester' => 7, 'value' => 135, 'state' => 'planned'],
            ['semester' => 8, 'value' => 144, 'state' => 'planned'],
        ];
        $plotLeft = 54;
        $plotRight = 536;
        $plotTop = 28;
        $plotBottom = 244;
        $barStep = ($plotRight - $plotLeft) / count($sksSeries);
        $barWidth = 30;
        $gridValues = [0, 36, 72, 108, 144];
        $plotY = fn (int $value): float => $plotBottom - (($value / $graduationSks) * ($plotBottom - $plotTop));
    @endphp

    <section class="overview-hero">
        <div class="page-shell">
            <div class="overview-hero__grid">
                <div>
                    <span class="eyebrow">Academic intelligence</span>
                    <h1 class="overview-hero__title">See the shape of your degree before you choose.</h1>
                    <p class="overview-hero__lede">
                        Pathway turns curriculum structure, course relationships, and illustrative cohort patterns into
                        a calm, readable plan for what comes next.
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
                        <span><x-icon name="database" :size="12" /> {{ $meta['record_count'] }} illustrative records</span>
                        <span><x-icon name="calendar" :size="12" /> {{ $meta['data_period'] }}</span>
                        <span><x-icon name="info" :size="12" /> 144 SKS graduation requirement</span>
                    </div>
                </div>

                <div class="overview-hero__visual">
                    <div class="overview-hero__visual-note">
                        <span>BIS 2024 · Semester {{ $student['semester'] }}</span>
                        <span>79 of 144 SKS</span>
                    </div>

                    <div class="sks-chart">
                        <div class="sks-chart__top">
                            <span class="sks-chart__eyebrow">Cumulative SKS by semester</span>
                            <span class="sks-chart__period">2022–2026</span>
                        </div>

                        <div class="sks-chart__canvas">
                            <svg class="sks-chart__svg" viewBox="0 0 560 300" role="img" aria-labelledby="overview-sks-title overview-sks-desc">
                                <title id="overview-sks-title">Illustrative cumulative SKS by semester</title>
                                <desc id="overview-sks-desc">Cumulative SKS rises from 20 in semester 1 to 97 in semester 5, with a projected total of 144 SKS by semester 8.</desc>

                                <g class="sks-chart__grid" aria-hidden="true">
                                    @foreach ($gridValues as $gridValue)
                                        <line x1="{{ $plotLeft }}" y1="{{ $plotY($gridValue) }}" x2="{{ $plotRight }}" y2="{{ $plotY($gridValue) }}" />
                                    @endforeach
                                </g>

                                <g class="sks-chart__axis" aria-hidden="true">
                                    @foreach ($gridValues as $gridValue)
                                        <text x="{{ $plotLeft - 10 }}" y="{{ $plotY($gridValue) + 3 }}" text-anchor="end">{{ $gridValue }}</text>
                                    @endforeach
                                    @foreach ($sksSeries as $index => $point)
                                        <text x="{{ $plotLeft + ($index * $barStep) + ($barStep / 2) }}" y="266" text-anchor="middle">S{{ $point['semester'] }}</text>
                                    @endforeach
                                    <text x="{{ $plotLeft - 10 }}" y="{{ $plotTop - 12 }}" text-anchor="end">SKS</text>
                                </g>

                                @foreach ($sksSeries as $index => $point)
                                    @php
                                        $barX = $plotLeft + ($index * $barStep) + (($barStep - $barWidth) / 2);
                                        $barY = $plotY($point['value']);
                                        $barHeight = $plotBottom - $barY;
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
                                        <text class="sks-chart__value" x="{{ $barX + ($barWidth / 2) }}" y="{{ $barY - 7 }}" text-anchor="middle">{{ $point['value'] }}</text>
                                    </g>
                                @endforeach

                                <line class="sks-chart__target" x1="{{ $plotLeft }}" y1="{{ $plotY($graduationSks) }}" x2="{{ $plotRight }}" y2="{{ $plotY($graduationSks) }}" />
                            </svg>
                        </div>

                        <div class="sks-chart__legend">
                            <span class="sks-chart__legend-item">
                                <span class="sks-chart__swatch sks-chart__swatch--completed" aria-hidden="true"></span>
                                Completed
                            </span>
                            <span class="sks-chart__legend-item">
                                <span class="sks-chart__swatch sks-chart__swatch--current" aria-hidden="true"></span>
                                Current semester
                            </span>
                            <span class="sks-chart__legend-item">
                                <span class="sks-chart__swatch sks-chart__swatch--planned" aria-hidden="true"></span>
                                Projected
                            </span>
                            <span class="sks-chart__legend-item">
                                <span class="sks-chart__swatch sks-chart__swatch--target" aria-hidden="true"></span>
                                144 SKS graduation requirement
                            </span>
                        </div>

                        <div class="sks-chart__insight">
                            <span class="sks-chart__insight-mark" aria-hidden="true"></span>
                            <p>
                                <strong>Semester 5 brings you to 97 of 144 SKS.</strong>
                                That includes 18 SKS in progress. The semester 6 shortlist adds 20 SKS; the starting plan carries 14 of them.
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
                    <span class="eyebrow">At a glance</span>
                    <h2 class="section-title" id="academic-overview-title">A clear read on where you stand.</h2>
                </div>
                <p class="academic-overview__meta">
                    <span class="academic-overview__meta-dot" aria-hidden="true"></span>
                    Updated for {{ $academicYear['short'] }} · illustrative data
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
                eyebrow="Recommended next"
                title="Five courses, one coherent direction."
                description="Each recommendation is framed by prerequisite fit, profile alignment, and the way past cohorts sequenced their choices."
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
                @foreach ($recommendationPreview as $course)
                    <article class="preview-course">
                        <span class="preview-course__index" aria-hidden="true">0{{ $loop->iteration }}</span>
                        <div>
                            <div class="preview-course__meta">
                                <span class="tag tag-code">{{ $course['code'] }}</span>
                                <x-priority :priority="$course['priority']" />
                            </div>
                            <h3 class="preview-course__title">{{ $course['name'] }}</h3>
                            <p class="preview-course__copy">{{ $course['explanation'] }}</p>
                        </div>
                        <p class="preview-course__copy preview-course__focus">{{ $course['focus'] }}</p>
                        <div class="preview-course__aside">
                            <span class="preview-course__match">{{ $course['match'] }}% match</span>
                            <a href="{{ route('recommendations') }}#{{ $course['code'] }}" class="text-link">
                                Details
                                <x-icon name="arrow-up-right" :size="14" />
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="overview-pathway" aria-labelledby="overview-pathway-title">
        <div class="page-shell">
            <x-section-heading
                eyebrow="The long view"
                title="Eight semesters, designed as a sequence."
                description="A curriculum reads best as a connected path. This compact view shows the foundation, specialisation, and synthesis semesters at a glance."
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
                        @foreach ($previewPathway as $step)
                            <div @class(['pathway-step', 'pathway-step--active' => $step['semester'] === $student['semester']])>
                                <span class="pathway-step__semester">Semester {{ $step['semester'] }}</span>
                                <span class="pathway-step__code">{{ $step['code'] }}</span>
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
                    {{ $student['cohort'] }} curriculum sequence · 144 SKS to graduate.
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
                <span class="eyebrow">From insight to intent</span>
                <h2 class="closing-cta__title" id="closing-cta-title">Turn a list of courses into a deliberate plan.</h2>
                <p class="closing-cta__copy">
                    Explore the recommendations, trace the prerequisites, then shape a semester load that fits your
                    ambitions and your week.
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
                <p class="closing-cta__note">{{ $student['cohort'] }} · Semester {{ $student['semester'] }} · 144 SKS to graduate.</p>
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
